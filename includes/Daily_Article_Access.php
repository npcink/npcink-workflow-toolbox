<?php
/** Local public search and separate, development-only Cloud hooks. */
namespace Npcink_Toolbox;

use WordPress\AI\Experiments\AI_Workspace\AI_Workspace;
use WordPress\AI\Experiments\AI_Workspace\Turn_Context;
use Npcink_Abilities_Toolkit\Packages\Read_Definitions\Smart_Ask_Projection;

defined( 'ABSPATH' ) || exit;

final class Daily_Article_Access {
	public const OPTION                    = 'npcink119_daily';
	public const ABILITY                   = 'npcink-toolbox/search-public-articles';
	public const LOCAL_SEARCH              = 'npcink-toolbox/find-public-text';
	private const EXECUTOR                 = 'mcp-adapter/execute-ability';
	private ?\WP_REST_Request $editor      = null;
	private ?\WP_Ability $workspace_search = null;
	private ?string $expected              = null;
	private int $round_limit               = 3;
	private array $memo                    = array();
	private ?array $pending                = null;
	private array $fragments               = array();
	private string $status                 = '';

	private bool $site_grants = false;

	public static function pilot(): bool {
		return 'development' === wp_get_environment_type() && 'http://127.0.0.1:18020' === home_url()
			&& is_array( get_option( self::OPTION ) );
	}

	public static function register(): void {
		$self = new self();
		if ( self::pilot() ) {
			$self->register_pilot();
		} else {
			add_action( 'admin_init', array( Public_Article_Grants::class, 'register' ) );
			$grants = get_option( Public_Article_Grants::OPTION );
			if ( empty( $grants['workspace'] ) && empty( $grants['mcp'] ) ) {
				return;
			}
			$self->site_grants = true;
		}
		// The first selector call may precede lazy Abilities initialization.
		add_filter(
			'wpai_workspace_tool_candidates',
			static function ( $candidates ) use ( $self ) {
				if ( is_array( $candidates ) && $self->local_grant() && function_exists( 'wp_has_ability' )
					&& wp_has_ability( self::LOCAL_SEARCH ) && null !== $self->workspace_search
					&& wp_get_ability( self::LOCAL_SEARCH ) === $self->workspace_search ) {
					$candidates[ self::LOCAL_SEARCH ] = $self->site_grants ? 'edit_others_posts' : 'manage_options';
				}
				return $candidates;
			}
		);
		add_action( 'wp_abilities_api_init', array( $self, 'register_workspace_search' ), 90 );
		add_action( 'wp_abilities_api_init', array( $self, 'register_mcp' ), 90 );
	}

	private function register_pilot(): void {
		$self = $this;
		add_filter( 'rest_dispatch_request', array( $self, 'editor_input' ), PHP_INT_MAX, 2 );
		add_filter( 'rest_request_after_callbacks', array( $self, 'editor_done' ), PHP_INT_MIN, 3 );
		add_filter( 'wpai_preferred_text_models', array( $self, 'editor_models' ), PHP_INT_MAX );
		add_filter( 'pre_http_request', array( $self, 'editor_http' ), PHP_INT_MAX, 3 );
		add_filter( 'wpai_workspace_max_output_tokens', fn( $n ) => $self->workspace() ? min( 2048, $n ) : $n, PHP_INT_MAX );
		add_filter(
			'wpai_workspace_max_rounds',
			static function ( $n ) use ( $self ) {
				if ( ! $self->workspace() ) {
					return $n;
				}
				$self->round_limit = max( 1, min( 3, (int) $n ) );
				return $self->round_limit;
			},
			PHP_INT_MAX
		);
		add_filter( 'npcink_workspace_round_limit', fn( $limit ) => $self->workspace() ? $self->round_limit : $limit );
		add_filter( 'http_request_args', array( $self, 'authorize' ), PHP_INT_MAX, 2 );
		add_filter( 'npcink_workspace_search_candidates', array( $self, 'candidates' ), 10, 2 );
		add_filter(
			'npcink_workspace_public_match',
			static function ( $match, $id, $query ) use ( $self ) {
				return $self->workspace() ? $self->fragment( $id, $query, fn() => $self->workspace() ) : $match;
			},
			10,
			3
		);
		add_filter( 'npcink_workspace_search_status', fn( $status ) => $self->workspace() ? $self->status : $status );
	}

	private function paired( string $entry ): bool {
		$grant = get_option( self::OPTION );
		return is_array( $grant ) && true === ( $grant[ $entry ] ?? false )
			&& ( $grant['user'] ?? null ) === get_current_user_id() && get_current_user_id() > 0
			&& current_user_can( 'manage_options' ) && current_user_can( 'edit_posts' )
			&& ! defined( 'Npcink119Trial\\OWNER' );
	}

	private function allowed( string $entry ): bool {
		if ( $this->site_grants ) {
			return false;
		}
		return $this->paired( $entry )
			&& is_callable( array( 'Npcink_Cloud_Addon_Settings', 'is_site_knowledge_delivery_enabled' ) )
			&& \Npcink_Cloud_Addon_Settings::is_site_knowledge_delivery_enabled();
	}

	/** Explicit local grants never fall back to another grant after revocation. */
	private function local_results( string $entry ): bool {
		if ( $this->site_grants ) {
			return Public_Article_Grants::allows( $entry );
		}
		return $this->paired( $entry . '_public_results' )
			&& true === ( get_option( self::OPTION )['local_article_read'] ?? false )
			&& is_callable( array( Smart_Ask_Projection::class, 'public_match' ) );
	}

	private function mcp_grant( string $mode ): bool {
		if ( 'semantic' !== $mode && $this->independent( 'mcp' ) ) {
			return $this->local_results( 'mcp' ) && ( 'keyword' === $mode || $this->allowed( 'mcp' ) );
		}
		return $this->allowed( 'mcp' );
	}

	private function independent( string $entry ): bool {
		if ( $this->site_grants ) {
			return true;
		}
		$grant = get_option( self::OPTION );
		return is_array( $grant ) && ( array_key_exists( 'local_article_read', $grant )
			|| ( 'mcp' === $entry && array_key_exists( 'mcp_public_results', $grant ) ) );
	}

	private function workspace(): bool {
		return $this->allowed( 'workspace' ) && defined( 'NPCINK_WORKSPACE_READONLY_PILOT' ) && true === NPCINK_WORKSPACE_READONLY_PILOT
			&& defined( 'NPCINK_WORKSPACE_PUBLIC_READS' ) && true === NPCINK_WORKSPACE_PUBLIC_READS
			&& is_callable( array( 'Npcink_Cloud_WordPress_AI_Connector', 'in_workspace_turn' ) )
			&& is_callable( array( AI_Workspace::class, 'user_can_use' ) )
			&& AI_Workspace::user_can_use()
			&& is_callable( array( '\Npcink_Cloud_WordPress_AI_Connector', 'is_model_available' ) )
			&& \Npcink_Cloud_WordPress_AI_Connector::is_model_available( 'npcink-cloud-workspace-readonly' )
			&& \Npcink_Cloud_WordPress_AI_Connector::in_workspace_turn();
	}

	/** One fixed-size counter per site on the single 119 WP container; never stores queries. */
	private function reserve(): bool {
		if ( $this->site_grants ) {
			return Public_Article_Grants::reserve();
		}
		$path = sys_get_temp_dir() . '/npcink119-daily-rate';
		if ( is_link( $path ) || ( file_exists( $path ) && ! is_file( $path ) ) ) {
			return false;
		}
		$file = @fopen( $path, 'c+' );
		if ( ! $file ) {
			return false;
		}
		try {
			if ( ! flock( $file, LOCK_EX ) ) {
				return false;
			}
			$minute = intdiv( time(), 60 );
			$state  = json_decode( stream_get_contents( $file, 128 ), true );
			$count  = ( $state[0] ?? null ) === $minute ? $state[1] : 0;
			if ( $count >= 10 ) {
				return false;
			}
			$next = wp_json_encode( array( $minute, $count + 1 ) );
			return rewind( $file ) && ftruncate( $file, 0 ) && fwrite( $file, $next ) === strlen( $next ) && fflush( $file );
		} finally {
			fclose( $file );
		}
	}

	/** Only the explicit editor account, independently of MCP and Workspace. */
	/** @phpstan-impure The grant can be revoked during an anonymous read. */
	private function editor_allowed(): bool {
		$id = get_current_user_id();
		return $id > 0 && $id === ( get_option( self::OPTION )['editor_user'] ?? null )
			&& current_user_can( 'edit_posts' ) && ! defined( 'Npcink119Trial\OWNER' );
	}

	/** Runs after core REST permissions. Never forward editor buffers, stored context or private metadata. */
	public function editor_input( $result, $request ) {
		if ( null !== $result || 'POST' !== $request->get_method() || ! $this->editor_allowed()
			|| ! in_array( $request->get_route(), array( '/wp-abilities/v1/abilities/ai/title-generation/run', '/wp-abilities/v1/abilities/ai/summarization/run' ), true ) ) {
			return $result;
		}
		$input = $request->get_json_params()['input'] ?? null;
		$deny  = new \WP_Error( 'npcink_editor_public_only', '119 仅支持使用已发布文章的公开正文，请检查文章权限与连接。', array( 'status' => 403 ) );
		if ( ! function_exists( 'WordPress\\AI\\normalize_content' ) || ! function_exists( 'wp_get_ability' ) ) {
			return $deny;
		}
		$ability = wp_get_ability( str_ends_with( $request->get_route(), '/ai/summarization/run' ) ? 'ai/summarization' : 'ai/title-generation' );
		if ( ! is_callable( array( $ability, 'get_input_schema' ) ) ) {
			return $deny;
		}
		// The core abilities client adds the schema default; the REST fallback omits it.
		$clean = array();
		if ( is_array( $input ) && array_key_exists( 'length', $input ) && str_ends_with( $request->get_route(), '/ai/summarization/run' ) ) {
			$schema = $ability->get_input_schema();
			$enum   = $schema['properties']['length']['enum'] ?? null;
			if ( ! is_string( $input['length'] ) || ! is_array( $enum ) || ! in_array( $input['length'], $enum, true ) ) {
				return $deny;
			}
			$clean['length'] = $input['length'];
			unset( $input['length'] );
		}
		if ( $this->editor || ! is_array( $input ) || array_diff( array_keys( $input ), array( 'context', 'content' ) )
			|| ! is_string( $input['context'] ?? null ) || ! preg_match( '/^[1-9][0-9]{0,9}$/D', $input['context'] )
			|| ! is_string( $input['content'] ?? null ) || ! is_callable( array( Smart_Ask_Projection::class, 'public_article_text' ) ) ) {
			return $deny;
		}
		$id = (int) $input['context'];
		if ( 'post' !== get_post_type( $id ) || ! current_user_can( 'edit_post', $id ) ) {
			return $deny;
		}
		$text = Smart_Ask_Projection::public_article_text( $id );
		if ( ! is_string( $text ) || '' === trim( $text ) || strlen( $text ) > 40960 || ! $this->editor_allowed() ) {
			return $deny;
		}
		$clean['content'] = $text;
		$request->set_param( 'input', $clean );
		if ( ( $request->get_json_params()['input'] ?? null ) !== $clean ) {
			return $deny;
		}
		$this->editor   = $request;
		$this->expected = '<content>' . \WordPress\AI\normalize_content( $text ) . '</content>';
		return null;
	}

	public function editor_done( $response, $handler, $request ) {
		if ( $this->editor === $request ) {
			$this->editor   = null;
			$this->expected = null;
		}
		return $response;
	}

	public function editor_models( array $models ): array {
		$cloud = array( 'npcink-cloud', 'npcink-cloud-scene-text' );
		return $this->editor ? ( in_array( $cloud, $models, true ) ? array( $cloud ) : array() ) : $models;
	}

	/** No provider-direct fallback, including model discovery. Keep signed entitlement and receipt reads. */
	public function editor_http( $value, $args, $url ) {
		if ( ! $this->editor ) {
			return $value;
		}
		$base = 'http://127.0.0.1:18010/v1/';
		if ( ( 'GET' === $args['method'] && ( $base . 'entitlements/current' === explode( '?', $url )[0] || str_starts_with( $url, $base . 'runs/' ) ) )
			|| ( 'POST' === $args['method'] && $base . 'runtime/execute' === $url && isset( $args['headers']['X-Npcink-Workspace-Proof'] ) ) ) {
			return $value;
		}
		return new \WP_Error( 'npcink_editor_cloud_only', '119 编辑器只能使用已授权的 Cloud 连接。' );
	}

	public function authorize( array $args, string $url ): array {
		if ( ! is_array( $args['headers'] ?? null ) ) {
			return $args;
		}
		$key = $args['headers']['Idempotency-Key'] ?? '';
		if ( 'http://127.0.0.1:18010/v1/runtime/execute' !== $url || ! is_string( $key )
			|| ! is_string( $args['body'] ?? null ) || strlen( $args['body'] ) > 49152 ) {
			return $args;
		}
		$body   = json_decode( $args['body'], true );
		$op     = $body['input']['operation_contract'] ?? array();
		$grant  = get_option( self::OPTION );
		$domain = '';
		if ( $this->editor ) {
			if ( ! str_starts_with( $key, 'wp_ai_connector_' )
				|| ! $this->editor_allowed() || 'text_generation' !== ( $op['task'] ?? null ) || null === $this->expected
				|| $this->expected !== ( $op['request']['source_text'] ?? null ) ) {
				return $args;
			}
			$this->expected = null;
			$domain         = 'editor:';
		} elseif ( ! str_starts_with( $key, 'wp_ai_workspace_' ) || ! $this->workspace() || 'workspace_readonly' !== ( $op['task'] ?? null ) ) {
			return $args;
		}
		if ( preg_match( '/^[a-f0-9]{32}$/D', $grant['generation'] ?? '' ) && $this->reserve() ) {
			$secret                                      = wp_hash( 'npcink119-daily:' . $grant['generation'], 'auth', 'sha256' );
			$args['headers']['X-Npcink-Workspace-Proof'] = hash_hmac( 'sha256', $domain . hash( 'sha256', $key . "\n" . $args['body'] ), $secret );
		}
		return $args;
	}

	/** @phpstan-impure Permissions can change during any WordPress hook or HTTP request. */
	private static function still_authorized( callable $grant ): bool {
		return $grant();
	}

	private function lookup( string $query, string $entry, bool $reserved = false ): ?array {
		$grant = fn() => 'workspace' === $entry ? $this->workspace() : $this->allowed( 'mcp' );
		if ( ! class_exists( Native_Article_Search::class ) || ! self::still_authorized( $grant ) || '' === trim( $query ) || strlen( $query ) > 800 ) {
			return null;
		}
		$index = $entry . ':' . trim( $query );
		if ( ! array_key_exists( $index, $this->memo ) ) {
			$this->memo[ $index ] = ( $reserved || $this->reserve() ) ? ( new Native_Article_Search() )->public_matches( trim( $query ), $grant ) : null;
		}
		$found = $this->memo[ $index ];
		if ( null === $found || ! self::still_authorized( $grant ) ) {
			return null;
		}
		$rows = array();
		foreach ( $found['ids'] as $id ) {
			if ( ! self::still_authorized( $grant ) ) {
				return null;
			}
			$post = get_post( $id );
			if ( $post && 'post' === $post->post_type && 'publish' === $post->post_status && '' === $post->post_password
				&& is_post_publicly_viewable( $post ) && current_user_can( 'read_post', $id ) && get_permalink( $post ) ) {
				$rows[] = array(
					'id'    => $id,
					'title' => wp_strip_all_tags( $post->post_title ),
					'link'  => get_permalink( $post ),
				);
			}
		}
		if ( ! self::still_authorized( $grant ) ) {
			return null;
		}
		return array(
			'results'  => $rows,
			'degraded' => $found['degraded'],
		);
	}

	public function candidates( array $rows, array $args ): array {
		if ( ! $this->workspace() || ! is_string( $args['search'] ?? null ) || '' === trim( $args['search'] )
			|| 1 !== ( $args['page'] ?? 1 ) || ! is_array( $args['post_type'] ?? null ) || ! in_array( 'post', $args['post_type'] ?? array(), true ) ) {
			return $rows;
		}
		// Keep the native page intact: displaced keyword hits cannot be recovered on page two.
		$limit = $args['per_page'] ?? 5;
		if ( ! is_int( $limit ) || $limit < 1 ) {
			return array();
		}
		if ( count( $rows ) >= $limit ) {
			return array_slice( $rows, 0, $limit );
		}
		// Do not dispatch another paid search after a failed attempt in this turn.
		if ( 'unavailable' === $this->status && ! isset( $this->memo[ 'workspace:' . trim( $args['search'] ) ] ) ) {
			return $rows;
		}
		$found = $this->lookup( $args['search'], 'workspace' );
		if ( null === $found ) {
			$this->status = 'unavailable';
			return $rows;
		}
		if ( 'unavailable' !== $this->status && ( $found['degraded'] || '' === $this->status ) ) {
			$this->status = $found['degraded'] ? 'degraded' : 'available';
		}
		$ids = array_column( $rows, 'id' );
		foreach ( $found['results'] as $candidate ) {
			if ( ! in_array( $candidate['id'], $ids, true ) ) {
				$rows[] = $candidate;
				$ids[]  = $candidate['id'];
				if ( count( $rows ) >= $limit ) {
					break;
				}
			}
		}
		return $rows;
	}

	private function fragment( int $id, string $query, callable $grant ): ?string {
		if ( ! self::still_authorized( $grant ) ) {
			return null;
		}
		$post = get_post( $id );
		if ( ( ! self::still_authorized( $grant ) ) || ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password
			|| ! is_post_publicly_viewable( $post ) || ! current_user_can( 'read_post', $id ) || ! current_user_can( 'edit_post', $id )
			|| ! is_callable( array( Smart_Ask_Projection::class, 'public_match' ) ) ) {
			return null;
		}
		$key = implode( ':', array( get_current_blog_id(), get_current_user_id(), $id, $post->post_modified_gmt, $query ) );
		if ( ! array_key_exists( $key, $this->fragments ) ) {
			if ( count( $this->fragments ) >= 5 ) {
				return null; }
			$this->fragments[ $key ] = Smart_Ask_Projection::public_match( $id, $query );
		}
		return self::still_authorized( $grant ) ? $this->fragments[ $key ] : null;
	}

	private function search( string $query, string $mode, string $entry = 'mcp' ) {
		$independent = $this->independent( $entry );
		$grant       = fn() => ( 'semantic' === $mode || $independent === $this->independent( $entry ) )
			&& ( 'workspace' === $entry ? 'keyword' === $mode && $this->local_turn() : $this->mcp_grant( $mode ) );
		if ( ! self::still_authorized( $grant ) ) {
			return new \WP_Error( 'knowledge_denied', '当前会话未授权。' );
		}
		if ( 'semantic' === $mode ) {
			return $this->lookup( $query, 'mcp' ) ?? new \WP_Error( 'knowledge_unavailable', '查询受限或检索不可用，无法判断是否有匹配。' );
		}
		if ( ! $this->reserve() ) {
			return new \WP_Error( 'knowledge_limited', '查询次数已达上限。' );
		}
		global $wpdb;
		$posts = get_posts(
			array(
				's'                      => $query,
				'sentence'               => true,
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'has_password'           => false,
				'numberposts'            => 6,
				'orderby'                => 'relevance',
				'suppress_filters'       => false,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			)
		);
		if ( $wpdb->last_error || ! is_array( $posts ) ) {
			return new \WP_Error( 'keyword_unavailable', '本地查询失败。' );
		}
		if ( ! self::still_authorized( $grant ) ) {
			return new \WP_Error( 'knowledge_denied', '授权已撤销。' );
		}
		$rows    = array();
		$partial = count( $posts ) > 5;
		foreach ( array_slice( $posts, 0, 5 ) as $post ) {
			$id = $post->ID;
			if ( 'post' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password
				|| ! current_user_can( 'read_post', $id ) || ! current_user_can( 'edit_post', $id ) || ! is_post_publicly_viewable( $post ) || ! get_permalink( $post ) ) {
				continue;
			}
			$match   = $this->fragment( $id, $query, $grant );
			$partial = $partial || null === $match;
			$title   = wp_strip_all_tags( $post->post_title );
			if ( ( null === $match || '' === $match ) && false === stripos( $title, $query ) ) {
				continue; }
			$rows[ $id ] = array(
				'id'    => $id,
				'title' => $title,
				'link'  => get_permalink( $post ),
			);
			if ( null !== $match && '' !== $match ) {
				$rows[ $id ]['match'] = $match; }
		}
		if ( ! self::still_authorized( $grant ) ) {
			return new \WP_Error( 'knowledge_denied', '授权已撤销。' );
		}
		$cloud = 'hybrid' === $mode ? $this->lookup( $query, 'mcp', true ) : null;
		if ( $cloud ) {
			// Reserve space for both sources. A duplicate keeps the literal evidence.
			$ranked = array_slice( $rows, 0, 3, true );
			foreach ( $cloud['results'] as $row ) {
				$ranked[ $row['id'] ] = $rows[ $row['id'] ] ?? $row;
			}
			$rows    = $ranked + $rows;
			$partial = $partial || count( $rows ) > 5;
		}
		if ( ! self::still_authorized( $grant ) ) {
			return new \WP_Error( 'knowledge_denied', '授权已撤销。' ); }
		return array(
			'results'  => array_slice( array_values( $rows ), 0, 5 ),
			'partial'  => $partial,
			'semantic' => 'keyword' === $mode ? 'not_requested' : ( $cloud ? 'available' : 'unavailable' ),
			'degraded' => $cloud['degraded'] ?? false,
		);
	}

	/** Consent covers public fragments in Workspace history and its configured models. */
	private function local_grant(): bool {
		$permitted = $this->site_grants ? $this->local_results( 'workspace' ) : (
			( $this->independent( 'workspace' ) ? $this->local_results( 'workspace' ) : $this->allowed( 'workspace' ) )
			&& true === ( get_option( self::OPTION )['workspace_public_results'] ?? false )
			&& defined( 'NPCINK_WORKSPACE_READONLY_PILOT' ) && true === NPCINK_WORKSPACE_READONLY_PILOT
			&& defined( 'NPCINK_WORKSPACE_PUBLIC_READS' ) && true === NPCINK_WORKSPACE_PUBLIC_READS
		);
		return $permitted
			&& is_callable( array( AI_Workspace::class, 'user_can_use' ) ) && AI_Workspace::user_can_use()
			&& is_callable( array( Turn_Context::class, 'is_active' ) )
			&& is_callable( array( Smart_Ask_Projection::class, 'public_match' ) );
	}

	private function local_turn(): bool {
		return $this->local_grant() && Turn_Context::is_active();
	}

	/** Shared by local-only clients. The pilot's semantic results have a different shape. */
	private static function local_search_schema(): array {
		return array(
			'type'       => 'object',
			'required'   => array( 'results', 'partial', 'semantic', 'degraded' ),
			'properties' => array(
				'results'  => array(
					'type'        => 'array',
					'description' => '仅为当前授权范围内的候选。没有匹配不代表全站没有。',
					'maxItems'    => 5,
					'items'       => array(
						'type'       => 'object',
						'required'   => array( 'id', 'title', 'link' ),
						'properties' => array(
							'id'    => array( 'type' => 'integer' ),
							'title' => array( 'type' => 'string' ),
							'link'  => array( 'type' => 'string' ),
							'match' => array(
								'type'        => 'string',
								'description' => '匿名访问可见的正文片段，不是全文。仅标题命中时可能没有此字段。',
							),
						),
					),
				),
				'partial'  => array(
					'type'        => 'boolean',
					'description' => 'true 表示已知截断或片段读取不全，即使候选为空也不能判断为未命中。',
				),
				'semantic' => array(
					'type' => 'string',
					'enum' => array( 'not_requested' ),
				),
				'degraded' => array(
					'type' => 'boolean',
					'enum' => array( false ),
				),
			),
		);
	}

	/** The MCP ability is open-world. Never offer its paid modes as a closed read. */
	public function register_workspace_search(): void {
		$enabled = $this->site_grants ? ! empty( get_option( Public_Article_Grants::OPTION )['workspace'] ) && Public_Article_Grants::ready()
			: true === ( get_option( self::OPTION )['workspace_public_results'] ?? false );
		if ( ! $enabled || wp_has_ability( self::LOCAL_SEARCH ) ) {
			return;
		}
		$ability = wp_register_ability(
			self::LOCAL_SEARCH,
			array(
				'category'            => 'npcink-toolbox',
				'label'               => '查找公开文章原文',
				'description'         => '按连续短语查本站公开文章，最多五篇。match 是原文片段，不是全文；partial 表示候选截断或读取不全。仅本地检索，不调用 Cloud。结果交由工作区模型处理，模型可能收费。',
				'input_schema'        => array(
					'type'                 => 'object',
					'required'             => array( 'query' ),
					'additionalProperties' => false,
					'properties'           => array(
						'query' => array(
							'type'      => 'string',
							'minLength' => 1,
							'maxLength' => 128,
						),
					),
				),
				'output_schema'       => self::local_search_schema(),
				'meta'                => array(
					'show_in_rest' => false,
					'mcp'          => array( 'public' => false ),
					'annotations'  => array(
						'readonly'    => true,
						'destructive' => false,
						'open_world'  => false,
						'idempotent'  => false,
					),
				),
				'permission_callback' => fn() => $this->local_turn(),
				'execute_callback'    => function ( $args ) {
					$query = trim( $args['query'] );
					if ( '' === $query ) {
						return new \WP_Error( 'keyword_invalid', '请输入公开检索词。' );
					}
					return $this->search( $query, 'keyword', 'workspace' );
				},
			)
		);
		if ( $ability instanceof \WP_Ability ) {
			$this->workspace_search = $ability;
		}
	}

	public function register_mcp(): void {
		if ( wp_has_ability( self::ABILITY ) ) {
			return;
		}
		if ( $this->site_grants ) {
			if ( empty( get_option( Public_Article_Grants::OPTION )['mcp'] ) || ! Public_Article_Grants::ready() ) {
				return;
			}
		} else {
			$grant = get_option( self::OPTION );
			if ( true !== ( $grant['mcp'] ?? false ) && ( true !== ( $grant['local_article_read'] ?? false )
				|| true !== ( $grant['mcp_public_results'] ?? false ) || ! is_callable( array( Smart_Ask_Projection::class, 'public_match' ) ) ) ) {
				return;
			}
		}
		add_action(
			'wp_before_execute_ability',
			function ( $name, $input ) {
				if ( self::EXECUTOR === $name ) {
					$this->pending = null;
					if ( self::ABILITY !== ( $input['ability_name'] ?? null ) ) {
						return;
					}
					// A stdio server keeps the same PHP process across calls. Drop only
					// its runtime cache and resolve capabilities again, never flush shared storage.
					if ( defined( 'WP_CLI' ) && WP_CLI ) {
						$user = get_current_user_id();
						if ( ! wp_cache_supports( 'flush_runtime' ) || ! wp_cache_flush_runtime() ) {
							return;
						}
						wp_set_current_user( 0 );
						wp_set_current_user( $user );
					}
					$query           = $input['parameters']['query'] ?? null;
					$mode            = $input['parameters']['mode'] ?? 'semantic';
					$this->pending   = is_string( $query ) && '' !== trim( $query ) && in_array( $mode, array( 'keyword', 'semantic', 'hybrid' ), true )
						&& $this->mcp_grant( $mode ) ? array( $query, $mode, $this->independent( 'mcp' ) ) : null;
					$this->fragments = array();
					$this->memo      = array();
				}
			},
			10,
			2
		);
		add_action(
			'wp_after_execute_ability',
			function ( $name ) {
				if ( self::EXECUTOR === $name ) {
					$this->pending = null;
				}
			}
		);
		wp_register_ability(
			self::ABILITY,
			array(
				'category'            => 'npcink-toolbox',
				'label'               => '搜索公开文章',
				'description'         => $this->site_grants ? '指定 mode=keyword，按连续短语查本站当前用户可编辑的公开文章，不调用 Cloud。最多五篇候选，match 是可选原文片段，不是全文。空结果不代表全站没有。' : '只输入公开信息。仅有本地授权时必须显式指定 keyword。本地精确查词，semantic（默认）语义检索，hybrid 合并；后两者发送 Cloud，可能计费。最多五条候选，空结果不证明全站没有。match 仅为匿名正文片段，partial 表示已知截断或读取不全，不保证查全；semantic=unavailable 不是未命中，degraded 表示重排不可用。',
				'input_schema'        => array(
					'type'                 => 'object',
					'required'             => $this->site_grants ? array( 'query', 'mode' ) : array( 'query' ),
					'additionalProperties' => false,
					'properties'           => array(
						'query' => array(
							'type'      => 'string',
							'minLength' => 1,
							'maxLength' => 180,
						),
						'mode'  => array(
							'type' => 'string',
							'enum' => $this->site_grants ? array( 'keyword' ) : array( 'semantic', 'keyword', 'hybrid' ),
						),
					),
				),
				'output_schema'       => $this->site_grants ? self::local_search_schema() : array( 'type' => 'object' ),
				'meta'                => array(
					'show_in_rest' => false,
					'mcp'          => array( 'public' => true ),
					'annotations'  => array(
						'readonly'    => true,
						'destructive' => false,
						'open_world'  => true,
						'idempotent'  => false,
					),
				),
				'permission_callback' => fn( $args = null ) => is_array( $args )
					? ( ! array_key_exists( 'mode', $args ) || in_array( $args['mode'], array( 'keyword', 'semantic', 'hybrid' ), true ) )
						&& $this->mcp_grant( $args['mode'] ?? 'semantic' )
					: $this->allowed( 'mcp' ) || $this->local_results( 'mcp' ),
				'execute_callback'    => function ( $args ) {
					list( $query, $mode, $independent ) = $this->pending ?? array( null, null, null );
					$this->pending = null;
					if ( null === $query || $query !== ( $args['query'] ?? null ) || $mode !== ( $args['mode'] ?? 'semantic' )
						|| ( 'semantic' !== $mode && $independent !== $this->independent( 'mcp' ) ) || ! $this->mcp_grant( $mode ) ) {
						return new \WP_Error( 'knowledge_denied', '需要已授权的 MCP 调用。' );
					}
					try {
						return $this->search( trim( $query ), $mode );
					} finally {
						$this->fragments = array();
					}
				},
			)
		);
	}
}
