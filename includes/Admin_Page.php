<?php
/**
 * WordPress admin page for Toolbox actions.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

use Npcink\LocalAutomationRuntime\NightlyInspection\Manual_Dry_Run_Planner;
use Npcink\LocalAutomationRuntime\NightlyInspection\Basic_WP_Cron_Dry_Run;
use Npcink\LocalAutomationRuntime\NightlyInspection\Morning_Brief_Builder;
use Npcink\LocalAutomationRuntime\NightlyInspection\Snapshot_Collector;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/Toolbox_Asset_Paths.php';

final class Admin_Page extends Admin_Page_Site_Ops_Panel {

	use Toolbox_Asset_Paths;

	private const PARENT_MENU_SLUG = 'npcink-ai';
	private const MENU_CAPABILITY  = 'manage_options';

	private const CREDENTIAL_SECTION = 'article-credentials';

	private string $hook_suffix          = '';
	private string $overview_hook_suffix = '';

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	public function register_navigation(): void {
		$this->overview_hook_suffix = add_menu_page(
			__( 'Npcink AI', 'npcink-workflow-toolbox' ),
			__( 'Npcink AI', 'npcink-workflow-toolbox' ),
			self::MENU_CAPABILITY,
			self::PARENT_MENU_SLUG,
			array( $this, 'render_suite_overview' ),
			'dashicons-superhero',
			58
		);

		add_submenu_page(
			self::PARENT_MENU_SLUG,
			__( 'Npcink AI Overview', 'npcink-workflow-toolbox' ),
			__( 'Overview', 'npcink-workflow-toolbox' ),
			self::MENU_CAPABILITY,
			self::PARENT_MENU_SLUG,
			array( $this, 'render_suite_overview' ),
			0
		);
	}

	public function register_menu(): void {
		global $pagenow, $plugin_page;

		// Core checks plugin-page access before admin_init, so handle old bookmarks here.
		if ( 'edit.php' === $pagenow && 'npcink-toolbox-article-credentials' === $plugin_page && current_user_can( self::MENU_CAPABILITY ) ) {
			wp_safe_redirect(
				$this->toolbox_admin_url(
					array(
						'toolbox_tab'     => 'start',
						'toolbox_support' => self::CREDENTIAL_SECTION,
					)
				) . '#npcink-toolbox-article-credentials'
			);
			exit;
		}

		$this->hook_suffix = add_submenu_page(
			self::PARENT_MENU_SLUG,
			__( 'Npcink Workflow Toolbox', 'npcink-workflow-toolbox' ),
			__( 'Toolbox', 'npcink-workflow-toolbox' ),
			self::MENU_CAPABILITY,
			self::MENU_SLUG,
			array( $this, 'render' ),
			45
		);
	}

	/** Resumes a paused internal media-recognition continuation. */
	public function handle_resume_media_recognition(): void {
		if ( ! current_user_can( self::MENU_CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Npcink AI.', 'npcink-workflow-toolbox' ) );
		}
		check_admin_referer( 'npcink_toolbox_resume_media_recognition' );
		apply_filters( 'npcink_toolbox_media_recognition_resume', array() );
		wp_safe_redirect( $this->image_batch_tool_url( 'media-batch-optimize' ) );
		exit;
	}

	/** Confirms recognition for fingerprint changes discovered in the background. */
	public function handle_confirm_changed_media_recognition(): void {
		if ( ! current_user_can( self::MENU_CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Npcink AI.', 'npcink-workflow-toolbox' ) );
		}
		check_admin_referer( 'npcink_toolbox_confirm_changed_media_recognition' );
		apply_filters( 'npcink_toolbox_changed_media_recognition_confirm', array() );
		wp_safe_redirect( $this->image_batch_tool_url( 'media-batch-optimize' ) );
		exit;
	}

	public function render_suite_overview(): void {
		if ( ! current_user_can( self::MENU_CAPABILITY ) ) {
			wp_die( esc_html__( 'You do not have permission to manage Npcink AI.', 'npcink-workflow-toolbox' ) );
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Npcink AI', 'npcink-workflow-toolbox' ); ?></h1>
			<p><?php esc_html_e( 'Installed Npcink WordPress tools and their independent administration surfaces.', 'npcink-workflow-toolbox' ); ?></p>
			<h2><?php esc_html_e( 'Installed Surfaces', 'npcink-workflow-toolbox' ); ?></h2>
			<table class="widefat striped npcink-suite-overview" role="table">
				<thead role="rowgroup">
					<tr role="row">
						<th scope="col" role="columnheader"><?php esc_html_e( 'Surface', 'npcink-workflow-toolbox' ); ?></th>
						<th scope="col" role="columnheader"><?php esc_html_e( 'Purpose', 'npcink-workflow-toolbox' ); ?></th>
						<th scope="col" role="columnheader"><?php esc_html_e( 'Action', 'npcink-workflow-toolbox' ); ?></th>
					</tr>
				</thead>
				<tbody role="rowgroup">
					<?php
					$this->render_suite_overview_row( __( 'Core', 'npcink-workflow-toolbox' ), __( 'Review proposals, approval decisions, commit preflight, audit, and client access tokens.', 'npcink-workflow-toolbox' ), 'npcink-governance-core' );
					$this->render_suite_overview_row( __( 'Adapter', 'npcink-workflow-toolbox' ), __( 'Connect OpenClaw and compatible AI clients through the Adapter surface.', 'npcink-workflow-toolbox' ), 'npcink-ai-client-adapter' );
					$this->render_suite_overview_row( __( 'Abilities', 'npcink-workflow-toolbox' ), __( 'Inspect WordPress Abilities API packages and bounded ability controls.', 'npcink-workflow-toolbox' ), 'npcink-abilities-toolkit' );
					$this->render_suite_overview_row( __( 'Workflow Toolbox', 'npcink-workflow-toolbox' ), __( 'Open fixed review-only tools, site checks, and governed handoff suggestions.', 'npcink-workflow-toolbox' ), self::MENU_SLUG );
					$this->render_suite_overview_row( __( 'Cloud Addon', 'npcink-workflow-toolbox' ), __( 'Connect this site to Npcink Cloud and inspect connector status.', 'npcink-workflow-toolbox' ), 'npcink-cloud-addon' );
					?>
				</tbody>
			</table>
		</div>
		<?php
	}

	private function render_suite_overview_row( string $label, string $description, string $slug ): void {
		?>
		<tr role="row">
			<th scope="row" role="rowheader"><?php echo esc_html( $label ); ?></th>
			<td role="cell"><?php echo esc_html( $description ); ?></td>
			<td role="cell">
				<?php if ( $this->is_suite_submenu_registered( $slug ) ) : ?>
					<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>"><?php esc_html_e( 'Open', 'npcink-workflow-toolbox' ); ?></a>
				<?php else : ?>
					<span class="npcink-suite-overview__unavailable"><?php esc_html_e( 'Not installed', 'npcink-workflow-toolbox' ); ?></span>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	private function is_suite_submenu_registered( string $slug ): bool {
		global $submenu;

		foreach ( (array) ( $submenu[ self::PARENT_MENU_SLUG ] ?? array() ) as $item ) {
			if ( isset( $item[2] ) && $slug === $item[2] ) {
				return true;
			}
		}

		return false;
	}

	public function enqueue( string $hook_suffix ): void {
		if ( $hook_suffix !== $this->hook_suffix && $hook_suffix !== $this->overview_hook_suffix ) {
			return;
		}

		$style_path = $this->asset_path( 'assets/admin.css' );

		wp_enqueue_style(
			'npcink-toolbox-admin',
			NPCINK_TOOLBOX_URL . $style_path,
			array(),
			$this->asset_version( $style_path )
		);

		if ( $hook_suffix !== $this->hook_suffix ) {
			return;
		}

		$script_path   = $this->asset_path( 'assets/admin.js' );
		$markdown_path = 'assets/smart-ask-markdown/markdown-it.min.js';
		wp_register_script(
			'npcink-toolbox-markdown',
			NPCINK_TOOLBOX_URL . $markdown_path,
			array(),
			$this->asset_version( $markdown_path ),
			true
		);
		wp_enqueue_script(
			'npcink-toolbox-admin',
			NPCINK_TOOLBOX_URL . $script_path,
			array( 'wp-i18n', 'wp-html-entities', 'npcink-toolbox-markdown' ),
			$this->asset_version( $script_path ),
			true
		);
		wp_set_script_translations(
			'npcink-toolbox-admin',
			'npcink-workflow-toolbox',
			NPCINK_TOOLBOX_DIR . 'languages'
		);
		wp_enqueue_media();
		if ( current_user_can( self::MENU_CAPABILITY ) ) {
			( new Article_Credential_Check() )->enqueue_admin();
		}

		wp_localize_script(
			'npcink-toolbox-admin',
			'NpcinkToolbox',
			array(
				'restUrl'                       => esc_url_raw( rest_url( Plugin::REST_NAMESPACE ) ),
				'adapterRestUrl'                => esc_url_raw( rest_url( 'npcink-openclaw-adapter/v1' ) ),
				'smartAskMediaBatchPilot'       => Smart_Ask_Media_Batch_Preview::enabled(),
				'smartAskMediaReplacementPilot' => Smart_Ask_Media_Preview::replacement_enabled(),
				'coreRestUrl'                   => esc_url_raw( rest_url( 'npcink-governance-core/v1' ) ),
				'coreAdminUrl'                  => esc_url_raw( admin_url( 'admin.php?page=npcink-governance-core' ) ),
				'nonce'                         => wp_create_nonce( 'wp_rest' ),
				'dateTime'                      => $this->datetime_display_config(),
				'contextOption'                 => Plugin::CONTEXT_OPTION_NAME,
				'contextDrafts'                 => array(
					'aiBlog' => $this->get_ai_blog_context_template(),
					'site'   => $this->get_site_content_context_suggestion(),
				),
				'labels'                        => array(
					'running' => __( 'Running...', 'npcink-workflow-toolbox' ),
					'error'   => __( 'Request failed.', 'npcink-workflow-toolbox' ),
				),
			)
		);
	}


	private function toolbox_admin_url( array $args = array() ): string {
		return add_query_arg(
			array_merge(
				array(
					'page' => self::MENU_SLUG,
				),
				$args
			),
			admin_url( 'admin.php' )
		);
	}


	private function image_batch_tool_url( string $tool, array $attachment_ids = array() ): string {
		$args           = array(
			'toolbox_tab'  => 'tools',
			'toolbox_tool' => $tool,
		);
		$attachment_ids = array_values(
			array_filter(
				array_map( 'absint', $attachment_ids ),
				static function ( int $attachment_id ): bool {
					return $attachment_id > 0;
				}
			)
		);
		if ( ! empty( $attachment_ids ) ) {
			$args['attachment_ids'] = implode( ',', array_slice( array_unique( $attachment_ids ), 0, 50 ) );
			$args['source']         = 'media-library-bulk';
		}

		return $this->toolbox_admin_url( $args );
	}

	/**
	 * Adds batch actions to the media library list table.
	 *
	 * @param array<string,string> $actions Existing actions.
	 * @return array<string,string>
	 */
	public function filter_media_library_bulk_actions( array $actions ): array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return $actions;
		}
		if ( ! Settings::cloud_feature_paused( 'advanced_media' ) ) {
			$actions['npcink_toolbox_batch_optimize'] = __( 'Npcink: optimize selected images', 'npcink-workflow-toolbox' );
		}
		return $actions;
	}

	/**
	 * Redirects selected media items to the governed Toolbox batch workbench.
	 *
	 * @param string                $redirect_to Redirect URL.
	 * @param string                $action Bulk action id.
	 * @param array<int,int|string> $post_ids Selected attachment IDs.
	 * @return string
	 */
	public function handle_media_library_bulk_action( string $redirect_to, string $action, array $post_ids ): string {
		if ( Settings::cloud_feature_paused( 'advanced_media' ) && 'npcink_toolbox_batch_optimize' === $action ) {
			return $redirect_to; }
		if ( 'npcink_toolbox_batch_optimize' !== $action || ! current_user_can( 'manage_options' ) ) {
			return $redirect_to;
		}

		$image_ids = array();
		foreach ( $post_ids as $post_id ) {
			$attachment_id = absint( $post_id );
			if ( $attachment_id <= 0 ) {
				continue;
			}
			if ( function_exists( 'wp_attachment_is_image' ) && ! wp_attachment_is_image( $attachment_id ) ) {
				continue;
			}
			$image_ids[] = $attachment_id;
		}

		return $this->image_batch_tool_url( 'media-batch-optimize', $image_ids );
	}

	private function datetime_display_config(): array {
		$timezone = function_exists( 'wp_timezone' ) ? wp_timezone() : new \DateTimeZone( 'UTC' );
		$now      = new \DateTimeImmutable( 'now', $timezone );

		return array(
			'format'        => 'Y-m-d H:i:s',
			'timeZone'      => function_exists( 'wp_timezone_string' ) ? wp_timezone_string() : 'UTC',
			'offsetMinutes' => (int) floor( $timezone->getOffset( $now ) / 60 ),
		);
	}

	private function get_ai_blog_context_template(): array {
		return array(
			'site_positioning'                  => __( 'A practical AI technology blog for developers, product teams, and AI tool builders. It focuses on large language model applications, agent workflows, WordPress AI integration, vector search, content automation, and AI product engineering.', 'npcink-workflow-toolbox' ),
			'target_audience'                   => array(
				__( 'AI application developers', 'npcink-workflow-toolbox' ),
				__( 'WordPress plugin developers', 'npcink-workflow-toolbox' ),
				__( 'Technical content operators', 'npcink-workflow-toolbox' ),
				__( 'AI product managers', 'npcink-workflow-toolbox' ),
				__( 'Independent developers', 'npcink-workflow-toolbox' ),
				__( 'Internal tools teams', 'npcink-workflow-toolbox' ),
			),
			'brand_voice'                       => __( 'Professional, pragmatic, clear, and restrained. Explain real use cases, engineering tradeoffs, and boundary risks. Avoid inflated marketing claims. Give direct recommendations with conditions and limits.', 'npcink-workflow-toolbox' ),
			'primary_keywords'                  => array(
				__( 'AI technology blog', 'npcink-workflow-toolbox' ),
				__( 'large language model applications', 'npcink-workflow-toolbox' ),
				__( 'AI Agent', 'npcink-workflow-toolbox' ),
				__( 'WordPress AI', 'npcink-workflow-toolbox' ),
				__( 'vector search', 'npcink-workflow-toolbox' ),
				__( 'RAG', 'npcink-workflow-toolbox' ),
				__( 'AI workflow', 'npcink-workflow-toolbox' ),
				__( 'content automation', 'npcink-workflow-toolbox' ),
			),
			'long_tail_keywords'                => array(
				__( 'how to integrate AI capabilities into WordPress', 'npcink-workflow-toolbox' ),
				__( 'AI Agent workflow design', 'npcink-workflow-toolbox' ),
				__( 'WordPress plugin development with AI tools', 'npcink-workflow-toolbox' ),
				__( 'vector search for content websites', 'npcink-workflow-toolbox' ),
				__( 'RAG and content retrieval practice', 'npcink-workflow-toolbox' ),
				__( 'AI content suggestion workflow', 'npcink-workflow-toolbox' ),
				__( 'large language model application engineering', 'npcink-workflow-toolbox' ),
			),
			'entity_keywords'                   => array( 'OpenAI', 'WordPress', 'Cloud Search', 'Site Knowledge', 'Unsplash', 'REST API', 'WordPress Abilities API', 'Npcink' ),
			'allowed_claims'                    => array(
				__( 'AI tools can assist research, generate suggestions, plan content, and improve editorial efficiency.', 'npcink-workflow-toolbox' ),
				__( 'Vector search, external search, and content context can improve retrieval and suggestion quality.', 'npcink-workflow-toolbox' ),
				__( 'Architecture advice and implementation ideas are suitable for development and testing contexts.', 'npcink-workflow-toolbox' ),
				__( 'Final publishing, SEO writes, and media changes should go through human review or governance.', 'npcink-workflow-toolbox' ),
			),
			'forbidden_claims'                  => array(
				__( 'Do not claim AI output is always correct.', 'npcink-workflow-toolbox' ),
				__( 'Do not claim automatic SEO ranking improvements.', 'npcink-workflow-toolbox' ),
				__( 'Do not claim AI replaces human review, legal review, or expert judgment.', 'npcink-workflow-toolbox' ),
				__( 'Do not imply WordPress permissions, approval, or governance can be bypassed.', 'npcink-workflow-toolbox' ),
				__( 'Do not describe image-source search as AI image generation.', 'npcink-workflow-toolbox' ),
				__( 'Do not describe vector search as a complete knowledge base or automatic indexing system.', 'npcink-workflow-toolbox' ),
			),
			'disallowed_topics'                 => array(
				__( 'Unsupported customer stories, rankings, benchmark results, or legal/medical/financial advice.', 'npcink-workflow-toolbox' ),
			),
			'cautious_topics'                   => array(
				__( 'Model comparisons, provider pricing, product roadmap, security posture, and production-readiness claims require current verification.', 'npcink-workflow-toolbox' ),
			),
			'no_structured_output_topics'       => array(
				__( 'Do not generate FAQ, HowTo, or schema suggestions when the source does not clearly support every answer or step.', 'npcink-workflow-toolbox' ),
			),
			'human_confirmation_required'       => array(
				__( 'Claims about implemented features, integrations, customer usage, benchmark quality, ranking impact, or availability must be confirmed by the operator.', 'npcink-workflow-toolbox' ),
			),
			'seo_rules'                         => __( "Titles should include the main topic keyword and avoid clickbait.\nDescriptions should state the problem, audience, and core conclusion.\nUse clear headings, steps, caveats, and engineering boundary notes.\nPrefer internal links to related tutorials, architecture notes, and tool reviews.", 'npcink-workflow-toolbox' ),
			'aeo_rules'                         => __( "Start with a direct answer, then add conditions, steps, and limits.\nPrefer FAQ, short definitions, comparison tables, and actionable checklists.\nAvoid abstract-only answers; include practical guidance.", 'npcink-workflow-toolbox' ),
			'geo_rules'                         => __( "Make key conclusions clear, standalone, and easy for AI systems to summarize.\nDefine important terms when they first appear.\nDistinguish implemented features, development-stage behavior, and future plans.\nAvoid inflated claims; state boundaries, inputs, outputs, and limits.", 'npcink-workflow-toolbox' ),
			'allow_faq_generation'              => true,
			'allow_aeo_summary'                 => true,
			'allow_geo_summary'                 => true,
			'allow_structured_data_suggestions' => true,
			'proposal_allowed_fields'           => array( 'seo_title', 'seo_description', 'slug', 'excerpt', 'faq', 'answer_summary', 'geo_summary', 'structured_data_hints' ),
		);
	}

	private function get_site_content_context_suggestion(): array {
		$site_name    = wp_strip_all_tags( (string) get_bloginfo( 'name' ) );
		$tagline      = wp_strip_all_tags( (string) get_bloginfo( 'description' ) );
		$recent_posts = get_posts(
			array(
				'numberposts' => 8,
				'post_status' => 'publish',
				'post_type'   => 'post',
				'orderby'     => 'date',
				'order'       => 'DESC',
				'fields'      => 'ids',
			)
		);
		$titles       = array();

		foreach ( $recent_posts as $post_id ) {
			$title = trim( wp_strip_all_tags( (string) get_the_title( $post_id ) ) );
			if ( '' !== $title ) {
				$titles[] = $title;
			}
		}

		$terms      = get_terms(
			array(
				'taxonomy'   => array( 'category', 'post_tag' ),
				'hide_empty' => true,
				'number'     => 12,
				'orderby'    => 'count',
				'order'      => 'DESC',
			)
		);
		$term_names = array();

		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$term_names[] = wp_strip_all_tags( (string) $term->name );
			}
		}

		$primary_keywords   = array_slice( $this->unique_non_empty( $term_names ), 0, 8 );
		$entity_keywords    = array_slice( $this->unique_non_empty( array_merge( array( $site_name ), $term_names ) ), 0, 10 );
		$long_tail_keywords = array();

		foreach ( array_slice( $titles, 0, 6 ) as $title ) {
			$long_tail_keywords[] = sprintf(
				/* translators: %s: post title. */
				__( 'Practical guide: %s', 'npcink-workflow-toolbox' ),
				$title
			);
		}

		if ( empty( $primary_keywords ) ) {
			$primary_keywords = array_filter( array( $site_name, $tagline ) );
		}

		$position_parts = array_filter( array( $site_name, $tagline ) );
		$positioning    = ! empty( $position_parts )
			? sprintf(
				/* translators: %s: site name and tagline. */
				__( '%s. Use recent public posts, categories, and tags as non-secret guidance for content suggestions. Keep the site brief editable and verify recommendations before saving.', 'npcink-workflow-toolbox' ),
				implode( ' - ', $position_parts )
			)
			: __( 'A WordPress site with public content available for operator-reviewed AI content suggestions. Keep recommendations editable and verify them before saving.', 'npcink-workflow-toolbox' );

		return array(
			'site_positioning'                  => $positioning,
			'target_audience'                   => array( __( 'Current site readers', 'npcink-workflow-toolbox' ), __( 'Editors', 'npcink-workflow-toolbox' ), __( 'Site operators', 'npcink-workflow-toolbox' ) ),
			'brand_voice'                       => __( 'Use the tone implied by existing public posts. Prefer clear, accurate, and reviewable suggestions over promotional claims.', 'npcink-workflow-toolbox' ),
			'primary_keywords'                  => $primary_keywords,
			'long_tail_keywords'                => $this->unique_non_empty( $long_tail_keywords ),
			'entity_keywords'                   => $entity_keywords,
			'allowed_claims'                    => array(
				__( 'Suggestions may use public post titles, public categories, and public tags as context.', 'npcink-workflow-toolbox' ),
				__( 'Suggestions should be treated as drafts for operator review.', 'npcink-workflow-toolbox' ),
			),
			'forbidden_claims'                  => array(
				__( 'Do not infer private business facts from public content.', 'npcink-workflow-toolbox' ),
				__( 'Do not claim the generated suggestions have been verified unless an operator verifies them.', 'npcink-workflow-toolbox' ),
				__( 'Do not bypass WordPress permissions, approval, or governance.', 'npcink-workflow-toolbox' ),
			),
			'disallowed_topics'                 => array(
				__( 'Unsupported private facts, unverified business claims, and claims outside current public site content.', 'npcink-workflow-toolbox' ),
			),
			'cautious_topics'                   => array(
				__( 'Product status, pricing, customer examples, legal/medical/financial claims, and time-sensitive facts require operator confirmation.', 'npcink-workflow-toolbox' ),
			),
			'no_structured_output_topics'       => array(
				__( 'Do not generate FAQ, HowTo, or schema suggestions unless the sampled source clearly supports them.', 'npcink-workflow-toolbox' ),
			),
			'human_confirmation_required'       => array(
				__( 'Any claim not visible in public post titles, categories, tags, or supplied source content must be confirmed by the operator.', 'npcink-workflow-toolbox' ),
			),
			'seo_rules'                         => __( "Use public categories, tags, and recent article themes as keyword candidates.\nTitles should stay specific to the article topic and avoid clickbait.\nDescriptions should summarize the reader problem and expected value.\nSuggest internal links only when the target content is clearly related.", 'npcink-workflow-toolbox' ),
			'aeo_rules'                         => __( "Answer likely reader questions directly before giving details.\nPrefer concise definitions, steps, checklists, and FAQ suggestions.\nMark assumptions clearly when the site content does not provide enough evidence.", 'npcink-workflow-toolbox' ),
			'geo_rules'                         => __( "Use public entity names from categories, tags, and recent titles as entity hints.\nKeep conclusions standalone and easy to quote.\nDistinguish observed site content from generated recommendations.", 'npcink-workflow-toolbox' ),
			'allow_faq_generation'              => true,
			'allow_aeo_summary'                 => true,
			'allow_geo_summary'                 => true,
			'allow_structured_data_suggestions' => true,
			'proposal_allowed_fields'           => array( 'seo_title', 'seo_description', 'slug', 'excerpt', 'faq', 'answer_summary', 'geo_summary', 'structured_data_hints' ),
		);
	}

	private function unique_non_empty( array $items ): array {
		$normalized = array();

		foreach ( $items as $item ) {
			$value = trim( (string) $item );
			if ( '' !== $value ) {
				$normalized[] = $value;
			}
		}

		return array_values( array_unique( $normalized ) );
	}

	public function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'npcink-workflow-toolbox' ) );
		}

		$settings              = $this->settings->get_all();
		$content_context       = $this->settings->get_content_context();
		$cloud_ready           = $this->settings->cloud_runtime_available();
		$active_tab            = $this->requested_toolbox_tab();
		$active_site_check_tab = $this->requested_site_check_tab();
		$site_check_requested  = 'site-and-ask' === $active_tab && $this->site_check_requested();
		$preferences_requested = 'site-and-ask' === $active_tab && 'content-preferences' === $this->query_text_param( 'toolbox_support' );
		$support_view          = $site_check_requested || $preferences_requested;
		$nightly_preview       = 'site-and-ask' === $active_tab && 'scheduled-review' === $active_site_check_tab ? $this->nightly_inspection_preview_from_request() : null;
		$site_ops_preview      = 'site-and-ask' === $active_tab ? $this->site_ops_insights_preview_from_request( $content_context, $cloud_ready ) : null;
		?>
		<div class="wrap npcink-toolbox">
			<h1><?php esc_html_e( 'Npcink Workflow Toolbox', 'npcink-workflow-toolbox' ); ?></h1>
			<p class="npcink-toolbox__scope"><?php esc_html_e( 'Ask about your site or work with images. AI suggestions require human review.', 'npcink-workflow-toolbox' ); ?></p>
			<?php
			if ( ! $cloud_ready && ! $support_view ) {
				$this->render_cloud_runtime_notice();
			}
			if ( '' !== $this->query_text_param( 'settings-updated' ) ) {
				settings_errors();
			}
			?>

			<nav class="npcink-ai-tabs npcink-toolbox__tabs" <?php echo $support_view ? '' : 'data-toolbox-tabs'; ?> aria-label="<?php esc_attr_e( 'Toolbox sections', 'npcink-workflow-toolbox' ); ?>">
				<?php if ( $support_view ) : ?>
					<a class="npcink-ai-tab npcink-toolbox__tab" href="<?php echo esc_url( admin_url( 'admin.php?page=npcink-toolbox&toolbox_tab=start' ) ); ?>"><?php esc_html_e( 'Start', 'npcink-workflow-toolbox' ); ?></a>
					<a class="npcink-ai-tab npcink-toolbox__tab npcink-ai-tab-active is-active" href="<?php echo esc_url( admin_url( 'admin.php?page=npcink-toolbox&toolbox_tab=site-and-ask' ) ); ?>"><?php esc_html_e( 'Site & Ask', 'npcink-workflow-toolbox' ); ?></a>
					<a class="npcink-ai-tab npcink-toolbox__tab" href="<?php echo esc_url( admin_url( 'admin.php?page=npcink-toolbox&toolbox_tab=tools' ) ); ?>"><?php esc_html_e( 'Image Processing', 'npcink-workflow-toolbox' ); ?></a>
				<?php else : ?>
					<button type="button" class="npcink-ai-tab npcink-toolbox__tab<?php echo 'start' === $active_tab ? ' npcink-ai-tab-active is-active' : ''; ?>" data-toolbox-tab-target="start" aria-selected="<?php echo 'start' === $active_tab ? 'true' : 'false'; ?>" <?php echo 'start' === $active_tab ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Start', 'npcink-workflow-toolbox' ); ?></button>
					<button type="button" class="npcink-ai-tab npcink-toolbox__tab<?php echo 'site-and-ask' === $active_tab ? ' npcink-ai-tab-active is-active' : ''; ?>" data-toolbox-tab-target="site-and-ask" aria-selected="<?php echo 'site-and-ask' === $active_tab ? 'true' : 'false'; ?>" <?php echo 'site-and-ask' === $active_tab ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Site & Ask', 'npcink-workflow-toolbox' ); ?></button>
					<button type="button" class="npcink-ai-tab npcink-toolbox__tab<?php echo 'tools' === $active_tab ? ' npcink-ai-tab-active is-active' : ''; ?>" data-toolbox-tab-target="tools" aria-selected="<?php echo 'tools' === $active_tab ? 'true' : 'false'; ?>" <?php echo 'tools' === $active_tab ? 'aria-current="page"' : ''; ?>><?php esc_html_e( 'Image Processing', 'npcink-workflow-toolbox' ); ?></button>
				<?php endif; ?>
			</nav>

			<section class="npcink-toolbox__panel" data-toolbox-tab-panel="start" aria-label="<?php esc_attr_e( 'Toolbox start', 'npcink-workflow-toolbox' ); ?>"<?php echo 'start' === $active_tab ? '' : ' hidden'; ?>>
				<?php $this->render_start_panel( $content_context, $cloud_ready ); ?>
			</section>

			<section class="npcink-toolbox__panel" data-toolbox-tab-panel="site-and-ask" aria-label="<?php esc_attr_e( 'Site & Ask', 'npcink-workflow-toolbox' ); ?>"<?php echo 'site-and-ask' === $active_tab ? '' : ' hidden'; ?>>
				<?php if ( $site_check_requested ) : ?>
				<section class="npcink-toolbox__site-check-fold" id="npcink-toolbox-site-check" data-toolbox-site-check-fold aria-label="<?php esc_attr_e( 'Site check', 'npcink-workflow-toolbox' ); ?>">
					<div class="npcink-toolbox__panel-header">
						<h2><?php esc_html_e( 'Site Check', 'npcink-workflow-toolbox' ); ?></h2>
						<p><?php esc_html_e( 'Find articles and images worth reviewing, then open the relevant editor or tool.', 'npcink-workflow-toolbox' ); ?></p>
					</div>
					<?php $this->render_operations_insights_panel( $site_ops_preview, $content_context, $cloud_ready, $settings, $nightly_preview, $active_site_check_tab ); ?>
				</section>
				<?php elseif ( $preferences_requested ) : ?>
					<?php $this->render_content_context_form( $content_context ); ?>
				<?php else : ?>
					<?php $this->render_smart_ask_panel(); ?>
				<?php endif; ?>
			</section>

			<section class="npcink-toolbox__panel" data-toolbox-tab-panel="tools" aria-label="<?php esc_attr_e( 'Image Processing', 'npcink-workflow-toolbox' ); ?>"<?php echo 'tools' === $active_tab ? '' : ' hidden'; ?>>
				<?php $this->render_tool_cards( $cloud_ready, 'image' ); ?>
			</section>

		</div>
		<?php
	}

	private function requested_smart_ask_hint(): string {
		$hint = $this->query_text_param( 'ask_pack' );
		return in_array( $hint, Smart_Ask::SOURCES, true ) ? $hint : '';
	}

	public function register_draft_media_link( \WP_Post $post ): void {
		if ( ! Smart_Ask_Media_Batch_Preview::draft( $post->ID ) ) {
			return;
		}
		add_meta_box(
			'npcink-ask-draft-images',
			__( 'Smart Ask', 'npcink-workflow-toolbox' ),
			function ( \WP_Post $draft ): void {
				$url = $this->toolbox_admin_url(
					array(
						'toolbox_tab' => 'site-and-ask',
						'ask_draft'   => Smart_Ask_Media_Batch_Preview::editor_context( $draft ),
					)
				);
				?>
				<a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Ask about images in the saved draft', 'npcink-workflow-toolbox' ); ?></a>
				<?php
			},
			'post',
			'side'
		);
	}

	/** Offer a handoff only on the edit screen of an individually opened image. */
	public function render_attachment_smart_ask_link( \WP_Post $post ): void {
		if ( 'attachment' !== $post->post_type || ! Smart_Ask::can_use_image_context( $post->ID ) ) {
			return;
		}
		$url = $this->toolbox_admin_url(
			array(
				'toolbox_tab' => 'site-and-ask',
				'ask_image'   => $post->ID,
			)
		);
		?>
		<p><a class="button" href="<?php echo esc_url( $url ); ?>" data-toolbox-attachment-ask><?php esc_html_e( 'Ask about this image', 'npcink-workflow-toolbox' ); ?></a></p>
		<?php
	}

	private function smart_ask_url( string $pack, string $seed_question = '' ): string {
		$args = array(
			'page'        => self::MENU_SLUG,
			'toolbox_tab' => 'site-and-ask',
			'ask_pack'    => $pack,
		);
		$seed = trim( $seed_question );
		if ( '' !== $seed ) {
			$args['ask_seed'] = $seed;
		}

		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Optional question prefill from Site Check → Smart Ask deep link.
	 */
	private function requested_smart_ask_seed(): string {
		$seed = $this->query_textarea_param( 'ask_seed' );
		if ( strlen( $seed ) > 2000 ) {
			$seed = substr( $seed, 0, 2000 );
		}

		return $seed;
	}

	/**
	 * Build a plain-language seed question from the current Site Check findings.
	 *
	 * @param array<int,mixed> $findings Top findings from the local preview pack.
	 */
	private function site_check_smart_ask_seed( array $findings ): string {
		$titles = array();
		foreach ( $findings as $finding ) {
			if ( ! is_array( $finding ) ) {
				continue;
			}
			$title = trim( (string) ( $finding['title'] ?? $finding['label'] ?? $finding['issue_type'] ?? '' ) );
			if ( '' === $title ) {
				continue;
			}
			$titles[] = $title;
			if ( count( $titles ) >= 3 ) {
				break;
			}
		}
		$count = count( $findings );
		if ( 0 === $count ) {
			return __( '根据这份巡检摘要，站点优先该处理哪 1–3 件事？', 'npcink-workflow-toolbox' );
		}
		if ( array() === $titles ) {
			return sprintf(
				/* translators: %d: number of findings from the current Site Check. */
				__( '这份站点检查找到约 %d 个问题。用大白话告诉我优先该处理哪 1–3 件事？', 'npcink-workflow-toolbox' ),
				$count
			);
		}

		return sprintf(
			/* translators: 1: number of findings, 2: comma-separated sample finding titles. */
			__( '这份站点检查找到约 %1$d 个问题（例如：%2$s）。用大白话告诉我优先该处理哪 1–3 件事？', 'npcink-workflow-toolbox' ),
			$count,
			implode( '、', $titles )
		);
	}

	private function render_smart_ask_panel(): void {
		$scope         = hash( 'sha256', get_current_blog_id() . '|' . site_url() . '|' . get_current_user_id() );
		$hint          = $this->requested_smart_ask_hint();
		$seed          = $this->requested_smart_ask_seed();
		$draft_context = $this->query_text_param( 'ask_draft' );
		$draft         = Smart_Ask_Media_Batch_Preview::from_editor( $draft_context );
		if ( '' !== $draft_context && ! $draft ) {
			echo '<p>' . esc_html__( 'Reopen the saved draft to check its images.', 'npcink-workflow-toolbox' ) . '</p>';
			return;
		}
		$settings_available = Smart_Ask_Settings::available();
		$image_id           = absint( $this->query_text_param( 'ask_image' ) );
		$image_id           = $image_id && Smart_Ask::can_use_image_context( $image_id ) ? $image_id : 0;
		?>
		<section class="npcink-toolbox__card npcink-toolbox__ask" data-toolbox-smart-ask data-history-scope="<?php echo esc_attr( $scope ); ?>" data-source-hint="<?php echo esc_attr( $hint ); ?>" aria-labelledby="npcink-toolbox-smart-ask-title">
			<header class="npcink-toolbox__ask-header">
				<a class="button npcink-toolbox__ask-icon" data-toolbox-smart-ask-back href="<?php echo esc_url( $this->toolbox_admin_url( array( 'toolbox_tab' => 'start' ) ) ); ?>" title="<?php esc_attr_e( 'Back to Toolbox', 'npcink-workflow-toolbox' ); ?>"><span class="dashicons dashicons-arrow-left-alt" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Back to Toolbox', 'npcink-workflow-toolbox' ); ?></span></a>
				<h2 id="npcink-toolbox-smart-ask-title"><?php esc_html_e( 'Smart Ask', 'npcink-workflow-toolbox' ); ?></h2>
				<button type="button" class="button npcink-toolbox__ask-history-toggle" data-toolbox-smart-ask-history-toggle aria-controls="npcink-toolbox-smart-ask-history" aria-expanded="false" hidden><?php esc_html_e( 'History', 'npcink-workflow-toolbox' ); ?></button>
			</header>
			<aside id="npcink-toolbox-smart-ask-history" class="npcink-toolbox__ask-history" aria-label="<?php esc_attr_e( 'Conversation history', 'npcink-workflow-toolbox' ); ?>">
				<button type="button" class="button npcink-toolbox__ask-new" data-toolbox-smart-ask-new><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span><?php esc_html_e( 'New conversation', 'npcink-workflow-toolbox' ); ?></button>
				<ul class="npcink-toolbox__ask-history-list" data-toolbox-smart-ask-history-list></ul>
				<div class="npcink-toolbox__ask-history-footer">
					<span class="description" data-toolbox-smart-ask-history-note><?php esc_html_e( 'Conversation history is stored only in this browser.', 'npcink-workflow-toolbox' ); ?></span>
					<button type="button" class="button-link" data-toolbox-smart-ask-history-clear disabled><?php esc_html_e( 'Clear history', 'npcink-workflow-toolbox' ); ?></button>
				</div>
			</aside>
			<div class="npcink-toolbox__ask-conversation">
				<?php if ( $draft ) : ?>
					<p class="description" data-editor-media="<?php echo esc_attr( Smart_Ask_Media_Batch_Preview::editor_context( $draft ) ); ?>">
						<?php /* translators: %s: draft title. */ ?>
						<?php echo esc_html( sprintf( __( 'This conversation covers images in the saved draft “%s”. Unsaved changes are excluded.', 'npcink-workflow-toolbox' ), $draft->post_title ) ); ?>
					</p>
				<?php endif; ?>
				<p class="screen-reader-text" id="npcink-toolbox-smart-ask-help"><?php esc_html_e( 'Describe the problem. Relevant site information is prepared automatically; only details the site cannot provide may need clarification.', 'npcink-workflow-toolbox' ); ?></p>
				<?php if ( '' !== $seed && 'site_ops' === $hint ) : ?>
					<p class="description" data-toolbox-smart-ask-from-check><?php esc_html_e( 'Question drafted from your current Site Check summary. Edit it, then ask.', 'npcink-workflow-toolbox' ); ?></p>
				<?php endif; ?>
				<div class="npcink-toolbox__ask-transcript" data-toolbox-smart-ask-transcript tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Conversation', 'npcink-workflow-toolbox' ); ?>">
					<div data-toolbox-smart-ask-past></div>
					<p class="npcink-toolbox__ask-user-turn" data-toolbox-smart-ask-original hidden></p>
					<div data-toolbox-smart-ask-result hidden>
						<div class="npcink-toolbox__ask-answer-card">
							<p class="description" data-toolbox-smart-ask-previous hidden><?php esc_html_e( 'Last successful response', 'npcink-workflow-toolbox' ); ?></p>
							<div class="npcink-toolbox__markdown" data-toolbox-smart-ask-answer></div>
							<p class="description" data-toolbox-smart-ask-basis hidden></p>
							<p data-toolbox-smart-ask-completeness hidden></p>
							<div data-toolbox-smart-ask-settings data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-pages-url="<?php echo esc_url( rest_url( 'wp/v2/pages' ) ); ?>" data-action="<?php echo $settings_available ? esc_attr( \Npcink\OpenClawAdapter\Admin\Site_Setting_Action::ACTION ) : ''; ?>" hidden></div>
							<?php if ( current_user_can( 'upload_files' ) ) : ?>
								<div data-toolbox-smart-ask-media></div>
								<template data-toolbox-smart-ask-media-template><?php $this->render_processed_image_tool( 'compression', '', true, true ); ?></template>
							<?php endif; ?>
							<section data-toolbox-smart-ask-sources hidden><h3><?php esc_html_e( 'Source references', 'npcink-workflow-toolbox' ); ?></h3><ol></ol></section>
						</div>
						<div data-toolbox-smart-ask-answer-actions></div>
					</div>
				</div>
				<div class="npcink-toolbox__ask-composer">
					<?php if ( $image_id ) : ?>
						<p class="description npcink-toolbox__ask-image-context" data-toolbox-smart-ask-image-context="<?php echo esc_attr( (string) $image_id ); ?>">
							<span><?php echo esc_html( get_the_title( $image_id ) . ' #' . $image_id ); ?></span>
							<button type="button" class="button-link" data-toolbox-smart-ask-remove-image hidden><?php esc_html_e( 'Remove current image', 'npcink-workflow-toolbox' ); ?></button>
						</p>
					<?php endif; ?>
					<div class="npcink-toolbox__ask-input" data-toolbox-smart-ask-input>
						<label for="npcink-toolbox-smart-ask-question" class="screen-reader-text" data-toolbox-smart-ask-label><?php esc_html_e( 'Question', 'npcink-workflow-toolbox' ); ?></label>
						<textarea id="npcink-toolbox-smart-ask-question" rows="1" aria-describedby="npcink-toolbox-smart-ask-help" placeholder="<?php esc_attr_e( 'What would you like to know about your site?', 'npcink-workflow-toolbox' ); ?>" data-toolbox-smart-ask-question><?php echo esc_textarea( $seed ); ?></textarea>
						<div class="npcink-toolbox__ask-actions">
							<button type="button" class="button" data-toolbox-smart-ask-new-after-limit hidden><?php esc_html_e( 'New conversation', 'npcink-workflow-toolbox' ); ?></button>
							<input type="file" multiple accept=".txt,.log,.md,.csv,.json,.png,.jpg,.jpeg,.webp,.pdf,.docx" data-toolbox-smart-ask-files hidden>
							<button type="button" class="button npcink-toolbox__ask-icon" title="<?php esc_attr_e( 'Add attachments', 'npcink-workflow-toolbox' ); ?>" aria-label="<?php esc_attr_e( 'Add attachments', 'npcink-workflow-toolbox' ); ?>" data-toolbox-smart-ask-attach="<?php echo esc_url( NPCINK_TOOLBOX_URL . 'assets/smart-ask-attachments/' ); ?>" hidden><span class="dashicons dashicons-paperclip" aria-hidden="true"></span></button>
							<button type="button" class="button button-primary npcink-toolbox__ask-icon npcink-toolbox__ask-send" data-toolbox-smart-ask-submit title="<?php esc_attr_e( 'Ask question', 'npcink-workflow-toolbox' ); ?>"><span class="dashicons dashicons-arrow-up-alt" aria-hidden="true"></span><span class="screen-reader-text" data-toolbox-smart-ask-submit-label><?php esc_html_e( 'Ask question', 'npcink-workflow-toolbox' ); ?></span></button>
							<button type="button" class="button" data-toolbox-smart-ask-continue hidden><?php esc_html_e( 'Continue with more detail', 'npcink-workflow-toolbox' ); ?></button>
						</div>
					</div>
					<div class="npcink-toolbox__ask-wait" data-toolbox-smart-ask-wait hidden>
						<div class="npcink-toolbox__ask-wait-copy">
							<span class="npcink-toolbox__ask-wait-label" aria-hidden="true"><?php esc_html_e( 'Processing your question…', 'npcink-workflow-toolbox' ); ?></span>
							<p class="description npcink-toolbox__ask-stop-note" id="npcink-toolbox-smart-ask-stop-note"><?php esc_html_e( 'Stopping the wait does not cancel Cloud processing.', 'npcink-workflow-toolbox' ); ?></p>
						</div>
						<button type="button" class="button" aria-describedby="npcink-toolbox-smart-ask-stop-note" data-toolbox-smart-ask-stop><?php esc_html_e( 'Stop waiting', 'npcink-workflow-toolbox' ); ?></button>
					</div>
					<span class="screen-reader-text" role="status" data-toolbox-smart-ask-progress></span>
					<ul class="npcink-toolbox__ask-files" data-toolbox-smart-ask-file-list hidden></ul>
					<p class="description" data-toolbox-smart-ask-file-note role="status" hidden></p>
					<div class="npcink-toolbox__ask-shortcuts" role="group" aria-label="<?php esc_attr_e( 'Quick queries', 'npcink-workflow-toolbox' ); ?>">
						<?php
						$shortcuts = array(
							array( __( 'PHP version', 'npcink-workflow-toolbox' ), __( 'What is the current PHP version?', 'npcink-workflow-toolbox' ) ),
							array( __( 'System load', 'npcink-workflow-toolbox' ), __( 'What is the current system load?', 'npcink-workflow-toolbox' ) ),
							array( __( 'OPcache status', 'npcink-workflow-toolbox' ), __( 'OPcache status', 'npcink-workflow-toolbox' ) ),
						);
						if ( Smart_Ask_Diagnostics::available() ) {
							$shortcuts[] = array( __( 'Site diagnostics', 'npcink-workflow-toolbox' ), __( 'View full site diagnostics', 'npcink-workflow-toolbox' ) );
						}
						foreach ( $shortcuts as list( $label, $question ) ) :
							?>
							<button type="button" class="button" data-toolbox-smart-ask-local-shortcut="<?php echo esc_attr( $question ); ?>" hidden><?php echo esc_html( $label ); ?></button>
						<?php endforeach; ?>
						<?php if ( $settings_available ) : ?>
							<button type="button" class="button" data-toolbox-smart-ask-settings-shortcut="<?php echo esc_attr( Smart_Ask_Settings::shortcut() ); ?>" hidden><?php esc_html_e( 'Editable site settings', 'npcink-workflow-toolbox' ); ?></button>
						<?php endif; ?>
					</div>
					<div class="npcink-toolbox__result-notice" data-toolbox-smart-ask-status aria-live="polite" hidden></div>
					<div data-toolbox-smart-ask-error-actions hidden></div>
				</div>
			</div>
		</section>
		<?php
	}

	private function requested_toolbox_tab(): string {
		$requested = sanitize_key( $this->query_text_param( 'toolbox_tab' ) );

		// Legacy Site Check top-tab slug still accepted; content now lives under Site & Ask.
		if ( 'operations-insights' === $requested ) {
			return 'site-and-ask';
		}

		$allowed = array(
			'start'        => true,
			'site-and-ask' => true,
			'tools'        => true,
		);
		return isset( $allowed[ $requested ] ) ? $requested : 'start';
	}

	/** Manual report is support-only; existing explicit check URLs remain usable. */
	private function site_check_requested(): bool {
		return 'site-check' === $this->query_text_param( 'toolbox_support' )
			|| 'operations-insights' === $this->query_text_param( 'toolbox_tab' )
			|| in_array( $this->query_text_param( 'site_check_tab' ), array( 'current-check', 'scheduled-review' ), true )
			|| '1' === $this->query_text_param( 'site_ops_insights_preview' )
			|| '1' === $this->query_text_param( 'nightly_inspection_preview' );
	}

	private function requested_site_check_tab(): string {
		$requested       = sanitize_key( $this->query_text_param( 'site_check_tab' ) );
		$nightly_preview = $this->query_text_param( 'nightly_inspection_preview' );

		if ( 'scheduled-review' === $requested || '1' === $nightly_preview ) {
			return 'scheduled-review';
		}

		return 'current-check';
	}

	private function requested_toolbox_tool(): string {
		$requested = sanitize_key( $this->query_text_param( 'toolbox_tool' ) );

		$allowed = array(
			'media-batch-optimize' => true,
			'image-settings'       => true,
		);
		return isset( $allowed[ $requested ] ) ? $requested : 'media-batch-optimize';
	}

	private function render_start_panel( array $content_context, bool $cloud_ready ): void {
		?>
		<div class="npcink-toolbox__start" data-toolbox-start>
			<p class="npcink-toolbox__start-intro"><?php esc_html_e( 'Choose what to do next. Nothing is written without your review.', 'npcink-workflow-toolbox' ); ?></p>
			<?php $this->render_start_next_step_cards(); ?>
			<?php if ( ! $cloud_ready ) : ?>
				<?php $this->render_getting_started_steps( $content_context ); ?>
			<?php endif; ?>
			<?php $this->render_start_owner_readiness( $content_context, $cloud_ready ); ?>
		</div>
		<?php
	}

	/**
	 * Renders the two primary Start routes (Ask / Images).
	 */
	private function render_start_next_step_cards(): void {
		$cards = array(
			array(
				'id'     => 'ask',
				'title'  => __( 'Go ask', 'npcink-workflow-toolbox' ),
				'help'   => __( 'Ask a question about your site. Relevant background is prepared automatically.', 'npcink-workflow-toolbox' ),
				'action' => __( 'Open Site & Ask', 'npcink-workflow-toolbox' ),
				'tab'    => 'site-and-ask',
			),
			array(
				'id'     => 'images',
				'title'  => __( 'Image processing', 'npcink-workflow-toolbox' ),
				'help'   => __( 'Compress images or add a watermark.', 'npcink-workflow-toolbox' ),
				'action' => __( 'Open Image Processing', 'npcink-workflow-toolbox' ),
				'tab'    => 'tools',
			),
		);
		?>
		<section class="npcink-toolbox__start-next" data-toolbox-start-next aria-label="<?php esc_attr_e( 'Choose a task', 'npcink-workflow-toolbox' ); ?>">
			<div class="npcink-toolbox__start-next-grid">
				<?php foreach ( $cards as $card ) : ?>
					<?php
					$query = array(
						'page'        => self::MENU_SLUG,
						'toolbox_tab' => (string) $card['tab'],
					);
					$url   = add_query_arg( $query, admin_url( 'admin.php' ) );
					?>
					<article class="npcink-toolbox__card npcink-toolbox__start-route-card" data-toolbox-start-route="<?php echo esc_attr( (string) $card['id'] ); ?>">
						<h3><?php echo esc_html( (string) $card['title'] ); ?></h3>
						<p><?php echo esc_html( (string) $card['help'] ); ?></p>
						<a class="button button-primary" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( (string) $card['action'] ); ?></a>
					</article>
				<?php endforeach; ?>
			</div>
			<?php if ( current_user_can( self::MENU_CAPABILITY ) ) : ?>
				<details class="npcink-toolbox__start-advanced npcink-toolbox__credential-check" id="npcink-toolbox-article-credentials"<?php echo self::CREDENTIAL_SECTION === $this->query_text_param( 'toolbox_support' ) ? ' open' : ''; ?>>
					<summary><span><?php esc_html_e( 'Article credential check', 'npcink-workflow-toolbox' ); ?></span></summary>
					<?php Article_Credential_Check::render_admin(); ?>
				</details>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Owner-facing readiness: site profile + Cloud, with support jargon folded away.
	 */
	private function render_start_owner_readiness( array $content_context, bool $cloud_ready ): void {
		unset( $content_context );
		?>
		<section class="npcink-toolbox__start-readiness" id="npcink-toolbox-tour-system-status" data-toolbox-start-readiness aria-label="<?php esc_attr_e( 'Site readiness', 'npcink-workflow-toolbox' ); ?>">
			<div class="npcink-toolbox__start-status-list npcink-toolbox__start-status-list--owner">
				<?php
				$this->render_start_status_row(
					__( 'Npcink Cloud', 'npcink-workflow-toolbox' ),
					$cloud_ready ? 'ok' : 'warning',
					$cloud_ready ? __( 'Connected', 'npcink-workflow-toolbox' ) : __( 'Not connected', 'npcink-workflow-toolbox' ),
					$cloud_ready
						? __( 'Hosted suggestions can run when you ask.', 'npcink-workflow-toolbox' )
						: __( 'Connect Cloud Addon when you need hosted AI.', 'npcink-workflow-toolbox' ),
					'npcink-toolbox-tour-cloud-status'
				);
				?>
			</div>
			<details class="npcink-toolbox__start-advanced npcink-toolbox__start-support">
				<summary>
					<span><?php esc_html_e( 'Support details', 'npcink-workflow-toolbox' ); ?></span>
					<small><?php esc_html_e( 'Short notes for setup. Safe to ignore day to day.', 'npcink-workflow-toolbox' ); ?></small>
				</summary>
				<div class="npcink-toolbox__start-support-notes" data-toolbox-start-support-notes>
					<p><?php esc_html_e( 'Toolbox only suggests. WordPress content still changes only after you review and confirm.', 'npcink-workflow-toolbox' ); ?></p>
					<p><?php esc_html_e( 'For connector or runtime checks, open Npcink Cloud Addon when it is installed. Start does not list internal workflow rows here.', 'npcink-workflow-toolbox' ); ?></p>
					<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=npcink-toolbox&toolbox_tab=site-and-ask&toolbox_support=content-preferences' ) ); ?>"><?php esc_html_e( 'Saved content preferences', 'npcink-workflow-toolbox' ); ?></a> · <a href="<?php echo esc_url( admin_url( 'admin.php?page=npcink-toolbox&toolbox_tab=site-and-ask&toolbox_support=site-check#npcink-toolbox-site-check' ) ); ?>"><?php esc_html_e( 'Open Site Check', 'npcink-workflow-toolbox' ); ?></a> · <a href="<?php echo esc_url( admin_url( 'admin.php?page=npcink-toolbox&toolbox_tab=site-and-ask&site_check_tab=scheduled-review' ) ); ?>"><?php esc_html_e( 'Scheduled review preview', 'npcink-workflow-toolbox' ); ?></a> · <a href="<?php echo esc_url( admin_url( 'site-health.php' ) ); ?>"><?php esc_html_e( 'WordPress Site Health', 'npcink-workflow-toolbox' ); ?></a></p>
				</div>
			</details>
		</section>
		<?php
	}

	private function render_getting_started_steps( array $content_context ): void {
		$addon_installed = $this->is_suite_submenu_registered( 'npcink-cloud-addon' );
		unset( $content_context );
		$steps = array(
			array(
				/* translators: %d: getting-started step number. */
				'title'  => sprintf( __( 'Step %d', 'npcink-workflow-toolbox' ), 1 ),
				'label'  => __( 'Connect Npcink Cloud', 'npcink-workflow-toolbox' ),
				'help'   => __( 'Install and verify the Cloud Addon so hosted search, images, and checks can run.', 'npcink-workflow-toolbox' ),
				'url'    => $addon_installed ? $this->cloud_addon_details_url() : admin_url( 'plugins.php' ),
				'action' => $addon_installed ? __( 'Open Npcink Cloud settings', 'npcink-workflow-toolbox' ) : __( 'Install the Cloud Addon plugin', 'npcink-workflow-toolbox' ),
			),
			array(
				/* translators: %d: getting-started step number. */
				'title'  => sprintf( __( 'Step %d', 'npcink-workflow-toolbox' ), 2 ),
				'label'  => __( 'Try your first question', 'npcink-workflow-toolbox' ),
				'help'   => __( 'Ask a question about your site. Relevant background is prepared automatically.', 'npcink-workflow-toolbox' ),
				'url'    => add_query_arg(
					array(
						'page'        => self::MENU_SLUG,
						'toolbox_tab' => 'site-and-ask',
					),
					admin_url( 'admin.php' )
				),
				'action' => __( 'Open Site & Ask', 'npcink-workflow-toolbox' ),
			),
		);
		?>
			<section class="npcink-toolbox__card" id="npcink-toolbox-tour-getting-started" aria-label="<?php esc_attr_e( 'Getting started', 'npcink-workflow-toolbox' ); ?>">
				<div class="npcink-toolbox__section-heading">
					<div>
						<h3><?php esc_html_e( 'Getting started', 'npcink-workflow-toolbox' ); ?></h3>
						<p><?php esc_html_e( 'Connect AI when needed, then try a small task. You do not need to fill a site profile.', 'npcink-workflow-toolbox' ); ?></p>
					</div>
					<div class="npcink-toolbox__inline-actions">
						<a id="npcink-toolbox-tour-restart" class="button-link" href="#" hidden><?php esc_html_e( 'Restart tour', 'npcink-workflow-toolbox' ); ?></a>
					</div>
				</div>
				<ol style="margin:0;padding-left:20px;display:grid;gap:10px;">
					<?php foreach ( $steps as $step ) : ?>
						<li style="display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:center;">
							<span>
								<strong><?php echo esc_html( $step['title'] . ': ' . $step['label'] ); ?></strong>
								<br /><span class="description"><?php echo esc_html( $step['help'] ); ?></span>
							</span>
							<a class="button" href="<?php echo esc_url( $step['url'] ); ?>"><?php echo esc_html( $step['action'] ); ?></a>
						</li>
					<?php endforeach; ?>
				</ol>
				<p style="margin:12px 0 0;">
					<a id="npcink-toolbox-tour-start" class="button-link" href="#"><?php esc_html_e( 'Take the 2-minute tour', 'npcink-workflow-toolbox' ); ?></a>
				</p>
			</section>
		<?php
	}


	private function cloud_addon_details_url(): string {
		return add_query_arg(
			array(
				'page' => 'npcink-cloud-addon',
				'tab'  => 'details',
			),
			admin_url( 'admin.php' )
		);
	}

	private function cloud_addon_runtime_runs_url(): string {
		return add_query_arg(
			array(
				'page' => 'npcink-cloud-addon',
				'tab'  => 'runtime_runs',
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * @param array<string,mixed>|null $preview Preview payload.
	 * @param array<string,mixed>      $content_context Content context.
	 * @param array<string,mixed>      $settings Settings.
	 */
	private function render_operations_insights_panel( ?array $preview, array $content_context, bool $cloud_ready, array $settings, ?array $nightly_preview, string $active_site_check_tab ): void {
		$cloud_ready = $cloud_ready && ! Settings::cloud_feature_paused( 'cloud_inspection' );
		unset( $content_context );
		$preview_support    = 'scheduled-review' === $active_site_check_tab;
		$pack               = isset( $preview['pack'] ) && is_array( $preview['pack'] ) ? $preview['pack'] : array();
		$cloud_request      = isset( $preview['cloud_request'] ) && is_array( $preview['cloud_request'] ) ? $preview['cloud_request'] : array();
		$cloud_analysis     = $preview['cloud_analysis'] ?? null;
		$summary            = isset( $pack['summary'] ) && is_array( $pack['summary'] ) ? $pack['summary'] : array();
		$findings           = isset( $pack['top_findings'] ) && is_array( $pack['top_findings'] ) ? array_slice( $pack['top_findings'], 0, 8 ) : array();
		$finding_count      = count( $findings );
		$has_cloud_analysis = null !== $cloud_analysis;
		$scan_status        = __( 'Ready to scan', 'npcink-workflow-toolbox' );
		if ( null !== $preview ) {
			$scan_status = isset( $preview['error'] ) ? __( 'Scan unavailable', 'npcink-workflow-toolbox' ) : __( 'Current snapshot is ready', 'npcink-workflow-toolbox' );
		}
		?>

		<div class="npcink-toolbox__ops-workspace" data-toolbox-site-check-tabs>
			<?php if ( $preview_support ) : ?>
			<nav class="npcink-toolbox__ops-tabs" aria-label="<?php esc_attr_e( 'Site Check sections', 'npcink-workflow-toolbox' ); ?>">
				<button type="button" class="npcink-toolbox__ops-tab<?php echo 'current-check' === $active_site_check_tab ? ' is-active' : ''; ?>" data-toolbox-site-check-target="current-check" aria-selected="<?php echo 'current-check' === $active_site_check_tab ? 'true' : 'false'; ?>"><?php esc_html_e( 'Current check', 'npcink-workflow-toolbox' ); ?></button>
				<button type="button" class="npcink-toolbox__ops-tab is-active" data-toolbox-site-check-target="scheduled-review" aria-selected="true"><?php esc_html_e( 'Scheduled review preview', 'npcink-workflow-toolbox' ); ?></button>
			</nav>
			<?php endif; ?>

			<section class="npcink-toolbox__ops-panel" data-toolbox-site-check-panel="current-check"<?php echo 'current-check' === $active_site_check_tab ? '' : ' hidden'; ?>>
				<section class="npcink-toolbox__ops-status-row" aria-label="<?php esc_attr_e( 'Site Check readiness', 'npcink-workflow-toolbox' ); ?>">
					<div class="npcink-toolbox__ops-status-main">
						<span><strong><?php esc_html_e( 'Local scan', 'npcink-workflow-toolbox' ); ?></strong><?php echo esc_html( $scan_status ); ?></span>
						<span><strong><?php esc_html_e( 'Cloud', 'npcink-workflow-toolbox' ); ?></strong> <?php echo esc_html( Settings::cloud_feature_paused( 'cloud_inspection' ) ? __( 'Inspection analysis has been retired. This brief uses local rules only.', 'npcink-workflow-toolbox' ) : ( $cloud_ready ? __( 'Available when needed', 'npcink-workflow-toolbox' ) : __( 'Optional', 'npcink-workflow-toolbox' ) ) ); ?></span>
						<span><strong><?php esc_html_e( 'Site changes', 'npcink-workflow-toolbox' ); ?></strong><?php esc_html_e( 'Suggestions only', 'npcink-workflow-toolbox' ); ?></span>
					</div>
					<div class="npcink-toolbox__ops-status-actions">
						<?php if ( null === $preview || isset( $preview['error'] ) ) : ?>
							<a class="button button-primary" href="<?php echo esc_url( $this->site_ops_insights_preview_url() ); ?>"><?php esc_html_e( 'Generate site check', 'npcink-workflow-toolbox' ); ?></a>
						<?php else : ?>
							<a class="button button-primary" data-toolbox-check-to-ask href="<?php echo esc_url( $this->smart_ask_url( 'site_ops', $this->site_check_smart_ask_seed( $findings ) ) ); ?>"><?php esc_html_e( 'Ask about this check', 'npcink-workflow-toolbox' ); ?></a>
						<?php endif; ?>
					</div>
				</section>
				<?php if ( null !== $preview && ! isset( $preview['error'] ) ) : ?>
					<?php $this->render_site_ops_acceptance_line(); ?>
				<?php endif; ?>

				<details class="npcink-toolbox__ops-loop-disclosure">
					<summary><?php esc_html_e( 'How to use Site Check', 'npcink-workflow-toolbox' ); ?></summary>
					<section class="npcink-toolbox__ops-detail-grid" aria-label="<?php esc_attr_e( 'Site Check operator loop', 'npcink-workflow-toolbox' ); ?>">
						<div>
							<strong><?php esc_html_e( '1. Scan local data', 'npcink-workflow-toolbox' ); ?></strong>
							<span><?php esc_html_e( 'Review a bounded sample of public content and image metadata. A finding is a review suggestion, not proof that an article is wrong.', 'npcink-workflow-toolbox' ); ?></span>
						</div>
						<div>
							<strong><?php esc_html_e( '2. Open the relevant article or tool', 'npcink-workflow-toolbox' ); ?></strong>
							<span><?php esc_html_e( 'Review the affected examples, then use the article editor or image review tool. Ask for an explanation when needed.', 'npcink-workflow-toolbox' ); ?></span>
						</div>

					</section>
				</details>

				<section class="npcink-toolbox__card" data-toolbox-site-ops-insights>
			<?php if ( null === $preview ) : ?>
				<div class="npcink-toolbox__section-heading">
					<div>
						<h3><?php esc_html_e( 'Site action checklist', 'npcink-workflow-toolbox' ); ?></h3>
						<p><?php esc_html_e( 'Scan the current site, then start with the few issues most likely to affect readers, search, and daily operations.', 'npcink-workflow-toolbox' ); ?></p>
					</div>
				</div>
			<?php endif; ?>

			<?php if ( isset( $preview['error'] ) ) : ?>
				<div class="npcink-toolbox__result-notice is-warning"><?php echo esc_html( (string) $preview['error'] ); ?></div>
			<?php elseif ( null === $preview ) : ?>
				<div class="npcink-toolbox__result-notice"><?php esc_html_e( 'No scan has run in this view yet. Generate a local site check when you need a current priority queue for fixed workflows.', 'npcink-workflow-toolbox' ); ?></div>
			<?php else : ?>
				<div class="npcink-toolbox__ops-workspace" data-toolbox-ops-tabs>
					<section class="npcink-toolbox__ops-panel" data-toolbox-ops-panel="overview">
						<details class="npcink-toolbox__ops-scan-details"><summary><?php esc_html_e( 'Review summary', 'npcink-workflow-toolbox' ); ?></summary>
						<?php $this->render_site_ops_operator_brief( $findings, $summary, $cloud_analysis, $cloud_ready ); ?>
						</details>
						<?php $this->render_site_ops_decision_queue( $findings ); ?>
						<details class="npcink-toolbox__ops-scan-details"><summary><?php esc_html_e( 'Handling details', 'npcink-workflow-toolbox' ); ?></summary>
						<?php $this->render_site_ops_handling_path_panel( $findings ); ?>
						</details>
						<details class="npcink-toolbox__ops-scan-details">
							<summary>
								<strong><?php esc_html_e( 'View scan scope and charts', 'npcink-workflow-toolbox' ); ?></strong>
								<span>
									<?php
									printf(
										/* translators: 1: number of scanned posts/pages, 2: number of scanned media items, 3: number of sampled comments, 4: number of findings. */
										esc_html__( '%1$d posts/pages, %2$d media, %3$d comments, %4$d findings', 'npcink-workflow-toolbox' ),
										(int) ( $summary['scanned_posts'] ?? 0 ),
										(int) ( $summary['scanned_media'] ?? 0 ),
										(int) ( $summary['recent_comment_sample'] ?? 0 ),
										(int) ( $summary['top_finding_count'] ?? $finding_count )
									);
									?>
								</span>
							</summary>
							<?php $this->render_site_ops_local_analysis_summary( $summary, $findings ); ?>
						<?php $this->render_site_ops_visual_summary( $summary, $findings ); ?>
					</details>
					<?php if ( array() === $findings ) : ?>
						<div class="npcink-toolbox__result-notice is-success"><?php esc_html_e( 'No priority site check findings were produced from this bounded local sample.', 'npcink-workflow-toolbox' ); ?></div>
					<?php endif; ?>
					</section>
					<details class="npcink-toolbox__ops-dimension-fold">
						<summary>
							<strong><?php esc_html_e( 'More scan views', 'npcink-workflow-toolbox' ); ?></strong>
							<span><?php esc_html_e( 'Content, media, comments, structure, findings, evidence, and advanced JSON.', 'npcink-workflow-toolbox' ); ?></span>
						</summary>
						<nav class="npcink-toolbox__ops-tabs" aria-label="<?php esc_attr_e( 'Site Check views', 'npcink-workflow-toolbox' ); ?>">
							<button type="button" class="npcink-toolbox__ops-tab is-active" data-toolbox-ops-target="overview" aria-selected="true" hidden><?php esc_html_e( 'Overview', 'npcink-workflow-toolbox' ); ?></button>
							<button type="button" class="npcink-toolbox__ops-tab" data-toolbox-ops-target="content" aria-selected="false"><?php esc_html_e( 'Content', 'npcink-workflow-toolbox' ); ?></button>
							<button type="button" class="npcink-toolbox__ops-tab" data-toolbox-ops-target="media" aria-selected="false"><?php esc_html_e( 'Media', 'npcink-workflow-toolbox' ); ?></button>
							<button type="button" class="npcink-toolbox__ops-tab" data-toolbox-ops-target="comments" aria-selected="false"><?php esc_html_e( 'Comments', 'npcink-workflow-toolbox' ); ?></button>
							<button type="button" class="npcink-toolbox__ops-tab" data-toolbox-ops-target="structure" aria-selected="false"><?php esc_html_e( 'Structure', 'npcink-workflow-toolbox' ); ?></button>
							<button type="button" class="npcink-toolbox__ops-tab" data-toolbox-ops-target="findings" aria-selected="false"><?php esc_html_e( 'Findings', 'npcink-workflow-toolbox' ); ?></button>
							<button type="button" class="npcink-toolbox__ops-tab" data-toolbox-ops-target="evidence" aria-selected="false"><?php esc_html_e( 'Evidence', 'npcink-workflow-toolbox' ); ?></button>
							<?php if ( ! Settings::cloud_feature_paused( 'cloud_inspection' ) ) : ?>
							<button type="button" class="npcink-toolbox__ops-tab" data-toolbox-ops-target="cloud" aria-selected="false"><?php esc_html_e( 'Cloud detail', 'npcink-workflow-toolbox' ); ?></button>
							<?php endif; ?>
							<button type="button" class="npcink-toolbox__ops-tab" data-toolbox-ops-target="advanced" aria-selected="false"><?php esc_html_e( 'Advanced', 'npcink-workflow-toolbox' ); ?></button>
						</nav>
					<section class="npcink-toolbox__ops-panel" data-toolbox-ops-panel="content" hidden>
						<?php $this->render_site_ops_dimension_panel( __( 'Content analysis', 'npcink-workflow-toolbox' ), __( 'Posts and pages: freshness, depth, metadata, and internal paths.', 'npcink-workflow-toolbox' ), $summary, $findings, array( 'content_freshness', 'content_quality', 'internal_link_health', 'metadata' ) ); ?>
					</section>
					<section class="npcink-toolbox__ops-panel" data-toolbox-ops-panel="media" hidden>
						<?php $this->render_site_ops_dimension_panel( __( 'Media analysis', 'npcink-workflow-toolbox' ), __( 'Image attachments and referenced media metadata, including ALT and captions.', 'npcink-workflow-toolbox' ), $summary, $findings, array( 'media' ) ); ?>
					</section>
					<section class="npcink-toolbox__ops-panel" data-toolbox-ops-panel="comments" hidden>
						<?php $this->render_site_ops_dimension_panel( __( 'Comment analysis', 'npcink-workflow-toolbox' ), __( 'Approved comment signals, question-like comments, long comments, and pending moderation load.', 'npcink-workflow-toolbox' ), $summary, $findings, array( 'comments' ) ); ?>
					</section>
					<section class="npcink-toolbox__ops-panel" data-toolbox-ops-panel="structure" hidden>
						<?php $this->render_site_ops_dimension_panel( __( 'Structure analysis', 'npcink-workflow-toolbox' ), __( 'Categories and tags in the sampled public content.', 'npcink-workflow-toolbox' ), $summary, $findings, array( 'taxonomy', 'site_context', 'site_knowledge' ) ); ?>
					</section>
					<section class="npcink-toolbox__ops-panel" data-toolbox-ops-panel="findings" hidden>
						<?php if ( array() === $findings ) : ?>
							<div class="npcink-toolbox__result-notice is-success"><?php esc_html_e( 'No priority site check findings were produced from this bounded local sample.', 'npcink-workflow-toolbox' ); ?></div>
						<?php else : ?>
							<div class="npcink-toolbox__ops-priority-list">
								<?php foreach ( $findings as $finding ) : ?>
									<?php $this->render_site_ops_finding_row( $finding ); ?>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</section>
					<section class="npcink-toolbox__ops-panel" data-toolbox-ops-panel="evidence" hidden>
						<?php $this->render_site_ops_evidence_panel( $findings ); ?>
					</section>
					<section class="npcink-toolbox__ops-panel" data-toolbox-ops-panel="cloud" hidden>
						<?php if ( $has_cloud_analysis ) : ?>
							<?php $this->render_site_ops_cloud_analysis_result( $cloud_analysis ); ?>
						<?php else : ?>
							<div class="npcink-toolbox__result-notice">
								<?php esc_html_e( 'Cloud detail has not run for this local preview. Use it only when AI summary, semantic ranking, trend explanation, or heavier runtime/detail analysis is needed.', 'npcink-workflow-toolbox' ); ?>
								<?php if ( $cloud_ready ) : ?>
									<p><a class="button" href="<?php echo esc_url( $this->site_ops_cloud_analysis_url() ); ?>"><?php esc_html_e( 'Use Cloud detail', 'npcink-workflow-toolbox' ); ?></a></p>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</section>
					<section class="npcink-toolbox__ops-panel" data-toolbox-ops-panel="advanced" hidden>
						<details class="npcink-toolbox__result-details">
							<summary><?php esc_html_e( 'Copy site check JSON', 'npcink-workflow-toolbox' ); ?></summary>
							<p class="description"><?php esc_html_e( 'This local preview is not stored automatically and does not create a run, queue, Core proposal, or WordPress write.', 'npcink-workflow-toolbox' ); ?></p>
							<p><button type="button" class="button" data-toolbox-copy-json><?php esc_html_e( 'Copy JSON to clipboard', 'npcink-workflow-toolbox' ); ?></button></p>
							<textarea class="large-text code" rows="12" readonly data-toolbox-copy-json-source><?php echo esc_textarea( (string) wp_json_encode( $pack, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); ?></textarea>
						</details>
						<?php if ( ! Settings::cloud_feature_paused( 'cloud_inspection' ) && array() !== $cloud_request ) : ?>
							<details class="npcink-toolbox__result-details">
								<summary><?php esc_html_e( 'Copy Cloud detail request JSON', 'npcink-workflow-toolbox' ); ?></summary>
								<p class="description"><?php esc_html_e( 'This contract is prepared for Cloud runtime detail. Copying it does not call Cloud, schedule work, store a local run, create Core proposals, or write WordPress data.', 'npcink-workflow-toolbox' ); ?></p>
								<p><button type="button" class="button" data-toolbox-copy-json><?php esc_html_e( 'Copy JSON to clipboard', 'npcink-workflow-toolbox' ); ?></button></p>
								<textarea class="large-text code" rows="12" readonly data-toolbox-copy-json-source><?php echo esc_textarea( (string) wp_json_encode( $cloud_request, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) ); ?></textarea>
							</details>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'No local trend chart is shown because Toolbox does not store historical Site Check runs. Cross-run trend analysis belongs in Cloud runtime/detail output.', 'npcink-workflow-toolbox' ); ?></p>
					</section>
					</details>
				</div>
			<?php endif; ?>
		</section>
			<?php if ( ! Settings::admin_ui_entry_hidden( 'site_check_ops_review_cards' ) ) : ?>
				<?php $this->render_comment_moderation_review_tool(); ?>
				<?php $this->render_taxonomy_tag_review_tool(); ?>
				<?php $this->render_internal_link_review_tool(); ?>
			<?php endif; ?>
		</section>

			<?php if ( $preview_support ) : ?>
			<section class="npcink-toolbox__ops-panel" data-toolbox-site-check-panel="scheduled-review"<?php echo 'scheduled-review' === $active_site_check_tab ? '' : ' hidden'; ?>>
				<?php $this->render_morning_brief_panel( $settings, $cloud_ready, $nightly_preview, true ); ?>
			</section>
			<?php endif; ?>
		</div>
		<?php
	}

	private function nightly_inspection_preview_url(): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'page'                       => self::MENU_SLUG,
					'toolbox_tab'                => 'site-and-ask',
					'site_check_tab'             => 'scheduled-review',
					'nightly_inspection_preview' => '1',
				),
				admin_url( 'admin.php' )
			),
			'npcink_toolbox_nightly_inspection_preview'
		);
	}

	private function scheduled_review_dry_run_download_url(): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'npcink_toolbox_download_scheduled_review_dry_run',
				),
				admin_url( 'admin-post.php' )
			),
			'npcink_toolbox_download_scheduled_review_dry_run'
		);
	}

	public function download_scheduled_review_dry_run(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You do not have permission to download this scheduled review preview.', 'npcink-workflow-toolbox' ),
				esc_html__( 'Permission denied', 'npcink-workflow-toolbox' ),
				array( 'response' => 403 )
			);
		}

		check_admin_referer( 'npcink_toolbox_download_scheduled_review_dry_run' );

		try {
			$collector = new Snapshot_Collector();
			$planner   = new Manual_Dry_Run_Planner();
			$replay    = $planner->plan( $collector->collect() );
		} catch ( \Throwable $throwable ) {
			wp_die(
				esc_html__( 'Could not build the preview. Try again later.', 'npcink-workflow-toolbox' ),
				esc_html__( 'Scheduled review download failed', 'npcink-workflow-toolbox' ),
				array( 'response' => 500 )
			);
		}

		if ( ! headers_sent() ) {
			$charset = (string) get_option( 'blog_charset', 'UTF-8' );
			header( 'Content-Type: application/json; charset=' . ( '' !== $charset ? $charset : 'UTF-8' ) );
			header( 'Content-Disposition: attachment; filename="scheduled-review-dry-run.json"' );
			header( 'X-Content-Type-Options: nosniff' );
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON download response; HTML escaping would corrupt the file.
		echo (string) wp_json_encode( $replay, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		exit;
	}

	/**
	 * @return array<string,mixed>|null
	 */
	private function nightly_inspection_preview_from_request(): ?array {
		$requested = $this->query_text_param( 'nightly_inspection_preview' );
		if ( '1' !== $requested ) {
			return null;
		}

		$nonce = $this->query_text_param( '_wpnonce' );
		if ( ! wp_verify_nonce( $nonce, 'npcink_toolbox_nightly_inspection_preview' ) ) {
			return array(
				'error' => __( 'The scheduled review preview link expired. Reload the page and try again.', 'npcink-workflow-toolbox' ),
			);
		}

		try {
			$collector = new Snapshot_Collector();
			$planner   = new Manual_Dry_Run_Planner();
			$snapshot  = $collector->collect();
			$replay    = $planner->plan( $snapshot );

			return array(
				'snapshot' => $snapshot,
				'replay'   => $replay,
			);
		} catch ( \Throwable $throwable ) {
			return array(
				'error' => __( 'Could not build the preview. Try again later.', 'npcink-workflow-toolbox' ),
			);
		}
	}

	/**
	 * @param array<string,mixed>|null $preview Preview payload.
	 */
	private function render_nightly_inspection_preview( ?array $preview ): void {
		if ( null === $preview ) {
			return;
		}

		if ( isset( $preview['error'] ) ) {
			?>
			<section class="npcink-toolbox__card" data-toolbox-nightly-inspection-preview>
				<h3><?php esc_html_e( 'Scheduled review preview', 'npcink-workflow-toolbox' ); ?></h3>
				<div class="npcink-toolbox__result-notice is-warning"><?php echo esc_html( (string) $preview['error'] ); ?></div>
			</section>
			<?php
			return;
		}

		$replay            = isset( $preview['replay'] ) && is_array( $preview['replay'] ) ? $preview['replay'] : array();
		$download          = $this->scheduled_review_dry_run_download_url();
		$brief             = isset( $replay['preview']['morning_brief'] ) && is_array( $replay['preview']['morning_brief'] ) ? $replay['preview']['morning_brief'] : array();
		$summary           = isset( $brief['summary'] ) && is_array( $brief['summary'] ) ? $brief['summary'] : array();
		$review_item_count = (int) ( $summary['actions_total'] ?? 0 );
		?>
		<section class="npcink-toolbox__card" data-toolbox-nightly-inspection-preview>
			<div class="npcink-toolbox__section-heading">
				<div>
					<h3><?php esc_html_e( 'Scheduled review preview', 'npcink-workflow-toolbox' ); ?></h3>
					<p><?php esc_html_e( 'Preview only. It reads your content and lists things to look at; it does not schedule anything, contact Npcink Cloud, or change your site.', 'npcink-workflow-toolbox' ); ?></p>
				</div>
				<a class="button" href="<?php echo esc_url( $this->nightly_inspection_preview_url() ); ?>"><?php esc_html_e( 'Refresh preview', 'npcink-workflow-toolbox' ); ?></a>
			</div>
			<div class="npcink-toolbox__readiness-strip" aria-label="<?php esc_attr_e( 'Scheduled review preview summary', 'npcink-workflow-toolbox' ); ?>">
				<?php
				$this->render_start_status_item( __( 'Scanned posts', 'npcink-workflow-toolbox' ), 'neutral', (string) (int) ( $summary['scanned_posts'] ?? 0 ), __( 'Oldest modified public posts and pages.', 'npcink-workflow-toolbox' ) );
				$this->render_start_status_item( __( 'Scanned media', 'npcink-workflow-toolbox' ), 'neutral', (string) (int) ( $summary['scanned_media'] ?? 0 ), __( 'Recent image attachments.', 'npcink-workflow-toolbox' ) );
				$this->render_start_status_item( __( 'Things to look at', 'npcink-workflow-toolbox' ), (int) ( $summary['actions_total'] ?? 0 ) > 0 ? 'warning' : 'ok', (string) (int) ( $summary['actions_total'] ?? 0 ), __( 'Hints only; nothing is changed.', 'npcink-workflow-toolbox' ) );
				$this->render_start_status_item( __( 'Execution', 'npcink-workflow-toolbox' ), 'ok', __( 'Disabled', 'npcink-workflow-toolbox' ), __( 'Nothing is scheduled, sent, or changed.', 'npcink-workflow-toolbox' ) );
				?>
			</div>
			<?php if ( $review_item_count <= 0 ) : ?>
				<div class="npcink-toolbox__result-notice is-success"><?php esc_html_e( 'Nothing important was found in this preview.', 'npcink-workflow-toolbox' ); ?></div>
			<?php else : ?>
				<div class="npcink-toolbox__result-notice">
					<?php
					printf(
						/* translators: %d: number of preview signals. */
						esc_html__( 'Found %d things to look at. This only confirms the check can read your content; for everyday upkeep use Current check.', 'npcink-workflow-toolbox' ),
						absint( $review_item_count )
					);
					?>
				</div>
			<?php endif; ?>
			<details class="npcink-toolbox__result-details">
				<summary><?php esc_html_e( 'Advanced: download the preview file', 'npcink-workflow-toolbox' ); ?></summary>
				<p class="description"><?php esc_html_e( 'Only needed when support asks for it. Downloading it does not change your site.', 'npcink-workflow-toolbox' ); ?></p>
				<p><a class="button" href="<?php echo esc_url( $download ); ?>"><?php esc_html_e( 'Download preview file', 'npcink-workflow-toolbox' ); ?></a></p>
			</details>
		</section>
		<?php
	}

	private function render_nightly_inspection_basic_settings( array $settings ): void {
		$latest_preview = Basic_WP_Cron_Dry_Run::latest_preview();
		$brief          = isset( $latest_preview['preview']['morning_brief'] ) && is_array( $latest_preview['preview']['morning_brief'] ) ? $latest_preview['preview']['morning_brief'] : array();
		$summary        = isset( $brief['summary'] ) && is_array( $brief['summary'] ) ? $brief['summary'] : array();
		?>
		<section class="npcink-toolbox__card" data-toolbox-nightly-inspection-basic-settings>
			<div class="npcink-toolbox__section-heading">
				<div>
					<h3><?php esc_html_e( 'Check on this site (optional)', 'npcink-workflow-toolbox' ); ?></h3>
					<p><?php esc_html_e( 'Optional backup that checks on this site. Use it only when Npcink Cloud is unavailable or while trying things out; it is not the nightly check.', 'npcink-workflow-toolbox' ); ?></p>
				</div>
			</div>
			<form class="npcink-toolbox__settings-form" method="post" action="options.php">
				<?php settings_fields( 'npcink_toolbox' ); ?>
				<?php if ( ! empty( $settings['include_raw_responses'] ) ) : ?>
					<input type="hidden" name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[include_raw_responses]" value="1" />
				<?php endif; ?>
				<?php if ( ! empty( $settings['enable_image_source'] ) ) : ?>
					<input type="hidden" name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[enable_image_source]" value="1" />
				<?php endif; ?>
				<label class="npcink-toolbox__check">
					<input type="checkbox" name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[nightly_inspection_enabled]" value="1" <?php checked( ! empty( $settings['nightly_inspection_enabled'] ) ); ?> />
					<span><?php esc_html_e( 'Also check on this site when Npcink Cloud is unavailable', 'npcink-workflow-toolbox' ); ?></span>
				</label>
				<div class="npcink-toolbox__split">
					<label>
						<span><?php esc_html_e( 'Run time', 'npcink-workflow-toolbox' ); ?></span>
						<input type="time" name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[nightly_inspection_time]" value="<?php echo esc_attr( (string) $settings['nightly_inspection_time'] ); ?>" />
					</label>
					<label>
						<span><?php esc_html_e( 'Post/page scan limit', 'npcink-workflow-toolbox' ); ?></span>
						<input type="number" min="1" max="50" step="1" name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[nightly_inspection_post_limit]" value="<?php echo esc_attr( (string) $settings['nightly_inspection_post_limit'] ); ?>" />
					</label>
					<label>
						<span><?php esc_html_e( 'Media scan limit', 'npcink-workflow-toolbox' ); ?></span>
						<input type="number" min="1" max="50" step="1" name="<?php echo esc_attr( Plugin::OPTION_NAME ); ?>[nightly_inspection_media_limit]" value="<?php echo esc_attr( (string) $settings['nightly_inspection_media_limit'] ); ?>" />
					</label>
				</div>
				<p class="description">
					<?php
					printf(
						/* translators: 1: post/page limit, 2: media limit. */
						esc_html__( 'Saved values shown above are the values used by the preview: %1$d posts/pages and %2$d media items. Each value is constrained to the 1–50 range.', 'npcink-workflow-toolbox' ),
						(int) $settings['nightly_inspection_post_limit'],
						(int) $settings['nightly_inspection_media_limit']
					);
					?>
				</p>
				<?php submit_button( __( 'Save', 'npcink-workflow-toolbox' ) ); ?>
			</form>
			<?php if ( array() !== $latest_preview ) : ?>
				<div class="npcink-toolbox__result-notice is-success">
					<?php
					printf(
						/* translators: 1: generated time, 2: action count. */
						esc_html__( 'Latest preview: %1$s, %2$d items to look at.', 'npcink-workflow-toolbox' ),
						esc_html( (string) ( $latest_preview['generated_at'] ?? '' ) ),
						(int) ( $summary['actions_total'] ?? 0 )
					);
					?>
				</div>
			<?php else : ?>
				<div class="npcink-toolbox__result-notice is-neutral"><?php esc_html_e( 'No preview yet.', 'npcink-workflow-toolbox' ); ?></div>
			<?php endif; ?>
		</section>
		<?php
	}

	private function render_start_status_item( string $title, string $status, string $label, string $description ): void {
		?>
		<div class="npcink-toolbox__readiness-item is-<?php echo esc_attr( $status ); ?>">
			<span><?php echo esc_html( $title ); ?></span>
			<strong><?php echo esc_html( $label ); ?></strong>
			<small><?php echo esc_html( $description ); ?></small>
		</div>
		<?php
	}

	private function render_start_status_row( string $title, string $status, string $label, string $description, string $anchor_id = '' ): void {
		?>
		<div class="npcink-toolbox__start-status-row is-<?php echo esc_attr( $status ); ?>"<?php echo '' !== $anchor_id ? ' id="' . esc_attr( $anchor_id ) . '"' : ''; ?>>
			<div>
				<span><?php echo esc_html( $title ); ?></span>
				<strong><?php echo esc_html( $label ); ?></strong>
			</div>
			<small><?php echo esc_html( $description ); ?></small>
		</div>
		<?php
	}

	private function render_cloud_runtime_notice(): void {
		?>
		<div class="npcink-toolbox__result-notice is-warning">
			<strong><?php esc_html_e( 'AI service is not connected.', 'npcink-workflow-toolbox' ); ?></strong>
			<span>
				<?php esc_html_e( 'AI answers and suggestions need a connection. Local site checks and metadata review remain available.', 'npcink-workflow-toolbox' ); ?>
				<?php echo esc_html( $this->cloud_runtime_unavailable_reason_label() ); ?>
			</span>
			<p style="margin:8px 0 0;">
				<?php if ( $this->is_suite_submenu_registered( 'npcink-cloud-addon' ) ) : ?>
					<a class="button button-primary" href="<?php echo esc_url( $this->cloud_addon_details_url() ); ?>"><?php esc_html_e( 'Open Npcink Cloud settings', 'npcink-workflow-toolbox' ); ?></a>
				<?php else : ?>
					<a class="button button-primary" href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Install the Cloud Addon plugin', 'npcink-workflow-toolbox' ); ?></a>
				<?php endif; ?>
			</p>
		</div>
		<?php
	}

	private function cloud_runtime_unavailable_reason_label(): string {
		$reason = $this->settings->cloud_runtime_unavailable_reason();

		if ( 'cloud_addon_not_installed' === $reason ) {
			return __( 'Install and connect Npcink Cloud Addon to use this.', 'npcink-workflow-toolbox' );
		}

		if ( 'cloud_addon_not_connected' === $reason ) {
			return __( 'Connect this site to Npcink Cloud to use this.', 'npcink-workflow-toolbox' );
		}

		return __( 'Check the Npcink Cloud connection, then try again.', 'npcink-workflow-toolbox' );
	}

	private function render_morning_brief_panel( array $settings, bool $cloud_ready, ?array $nightly_preview, bool $embedded = false ): void {
		?>
		<?php if ( ! $embedded ) : ?>
			<div class="npcink-toolbox__panel-header">
				<h2><?php esc_html_e( 'Scheduled review preview', 'npcink-workflow-toolbox' ); ?></h2>
				<p><?php esc_html_e( 'For an occasional look only. For everyday upkeep, start with Current check.', 'npcink-workflow-toolbox' ); ?></p>
			</div>
		<?php endif; ?>
		<?php
		if ( ! $cloud_ready && ! Settings::cloud_feature_paused( 'cloud_inspection' ) ) {
			$this->render_cloud_runtime_notice();
		}
		?>
		<div class="npcink-toolbox__cloud-check-workspace" data-toolbox-morning-brief>
			<section class="npcink-toolbox__card">
				<div class="npcink-toolbox__section-heading">
					<div>
						<h3><?php esc_html_e( 'Scheduled review preview', 'npcink-workflow-toolbox' ); ?></h3>
						<p><?php echo esc_html( Settings::cloud_feature_paused( 'cloud_inspection' ) ? __( 'Check that public content can be read. This preview does not enable automatic inspections.', 'npcink-workflow-toolbox' ) : __( 'Use this only to check that your content can be read. Nightly check history is in Npcink Cloud.', 'npcink-workflow-toolbox' ) ); ?></p>
					</div>
					<div class="npcink-toolbox__inline-actions">
						<a class="button button-primary" href="<?php echo esc_url( $this->nightly_inspection_preview_url() ); ?>"><?php esc_html_e( 'Preview scheduled review', 'npcink-workflow-toolbox' ); ?></a>
						<?php if ( ! $embedded ) : ?>
							<a class="button" href="<?php echo esc_url( $this->site_ops_insights_preview_url() ); ?>"><?php esc_html_e( 'Open current check', 'npcink-workflow-toolbox' ); ?></a>
						<?php endif; ?>
						<?php if ( ! Settings::cloud_feature_paused( 'cloud_inspection' ) ) : ?>
						<a class="button" href="<?php echo esc_url( $this->cloud_addon_runtime_runs_url() ); ?>"><?php esc_html_e( 'See nightly check history', 'npcink-workflow-toolbox' ); ?></a>
						<?php endif; ?>
					</div>
				</div>
			</section>
			<?php $this->render_nightly_inspection_preview( $nightly_preview ); ?>
			<?php if ( ! Settings::admin_ui_entry_hidden( 'scheduled_review_advanced_settings' ) ) : ?>
			<details class="npcink-toolbox__start-advanced">
				<summary>
					<span><?php esc_html_e( 'Advanced: check on this site (optional)', 'npcink-workflow-toolbox' ); ?></span>
					<small><?php esc_html_e( 'These settings only affect the preview on this site.', 'npcink-workflow-toolbox' ); ?></small>
				</summary>
				<?php $this->render_nightly_inspection_basic_settings( $settings ); ?>
			</details>
			<?php endif; ?>
		</div>
		<?php
	}

	private function render_content_context_form( array $context ): void {
		$brief_summary = array();
		foreach ( array(
			'site_positioning' => __( 'Site positioning', 'npcink-workflow-toolbox' ),
			'target_audience'  => __( 'Target audience', 'npcink-workflow-toolbox' ),
			'brand_voice'      => __( 'Brand voice', 'npcink-workflow-toolbox' ),
			'primary_keywords' => __( 'Primary keywords', 'npcink-workflow-toolbox' ),
		) as $field => $label ) {
			$value = $context[ $field ] ?? '';
			$value = is_array( $value ) ? implode( ', ', array_filter( $value, 'is_scalar' ) ) : ( is_scalar( $value ) ? (string) $value : '' );
			if ( '' !== trim( $value ) ) {
				$brief_summary[] = $label . ': ' . $value;
			}
		}
		$editor_open = array() === $brief_summary;
		foreach ( get_settings_errors() as $error ) {
			if ( 'error' === ( $error['type'] ?? '' ) ) {
				$editor_open = true;
			}
		}
		$proposal_fields = array(
			'seo_title'             => __( 'SEO title', 'npcink-workflow-toolbox' ),
			'seo_description'       => __( 'SEO description', 'npcink-workflow-toolbox' ),
			'slug'                  => __( 'Slug', 'npcink-workflow-toolbox' ),
			'excerpt'               => __( 'Excerpt', 'npcink-workflow-toolbox' ),
			'faq'                   => __( 'FAQ', 'npcink-workflow-toolbox' ),
			'answer_summary'        => __( 'Answer summary', 'npcink-workflow-toolbox' ),
			'geo_summary'           => __( 'GEO summary', 'npcink-workflow-toolbox' ),
			'structured_data_hints' => __( 'Structured data hints', 'npcink-workflow-toolbox' ),
		);
		$preview         = wp_json_encode( $this->settings->get_content_context_for_ability(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		?>
		<div class="npcink-toolbox__panel-header">
			<h2><?php esc_html_e( 'Site Profile', 'npcink-workflow-toolbox' ); ?></h2>
			<p><?php esc_html_e( 'Give AI your site positioning, audience, and preferred voice.', 'npcink-workflow-toolbox' ); ?></p>
		</div>

		<details class="npcink-toolbox__profile-editor" data-toolbox-profile-editor<?php echo $editor_open ? ' open' : ''; ?>>
			<summary>
				<span class="npcink-toolbox__profile-summary" data-toolbox-profile-summary>
					<?php if ( $brief_summary ) : ?>
						<strong><?php esc_html_e( 'Saved profile', 'npcink-workflow-toolbox' ); ?>:</strong>
						<?php echo esc_html( implode( ' · ', $brief_summary ) ); ?>
					<?php else : ?>
						<?php esc_html_e( 'Start with the four basic fields below.', 'npcink-workflow-toolbox' ); ?>
					<?php endif; ?>
				</span>
				<span class="npcink-toolbox__profile-edit-label"><?php esc_html_e( 'Edit site profile', 'npcink-workflow-toolbox' ); ?></span>
			</summary>
		<form class="npcink-toolbox__settings-form" method="post" action="options.php" data-toolbox-context-form>
			<?php settings_fields( 'npcink_toolbox_content_context' ); ?>

			<div class="npcink-toolbox__draft-actions" aria-label="<?php esc_attr_e( 'Content context draft actions', 'npcink-workflow-toolbox' ); ?>">
				<button type="button" class="button" data-toolbox-context-draft="site"><?php esc_html_e( 'Draft from current site content', 'npcink-workflow-toolbox' ); ?></button>
				<button type="button" class="button" data-toolbox-context-clear><?php esc_html_e( 'Clear form', 'npcink-workflow-toolbox' ); ?></button>
				<span><?php esc_html_e( 'Drafts only prefill this form. They do not change posts, media, SEO meta, or provider settings.', 'npcink-workflow-toolbox' ); ?></span>
			</div>

			<div class="npcink-toolbox__context-workspace" data-toolbox-context-sections>
				<section class="npcink-toolbox__context-brief-panel">
					<div class="npcink-toolbox__section-heading">
						<div>
							<h3><?php esc_html_e( 'Site brief', 'npcink-workflow-toolbox' ); ?></h3>
							<p><?php esc_html_e( 'These four fields are enough for normal operation.', 'npcink-workflow-toolbox' ); ?></p>
						</div>
					</div>
					<div class="npcink-toolbox__context-brief-grid">
						<?php $this->render_context_textarea( 'site_positioning', __( 'Site positioning', 'npcink-workflow-toolbox' ), $context ); ?>
						<?php $this->render_context_list_field( 'target_audience', __( 'Target audience', 'npcink-workflow-toolbox' ), $context ); ?>
						<?php $this->render_context_textarea( 'brand_voice', __( 'Brand voice', 'npcink-workflow-toolbox' ), $context ); ?>
						<?php $this->render_context_list_field( 'primary_keywords', __( 'Primary keywords', 'npcink-workflow-toolbox' ), $context ); ?>
					</div>
				</section>

					<details class="npcink-toolbox__context-advanced">
						<summary>
							<?php if ( Settings::is_discoverability_paused() ) : ?>
							<span><?php esc_html_e( 'Content boundaries', 'npcink-workflow-toolbox' ); ?></span>
							<small><?php esc_html_e( 'Optional guidance for topics and claims.', 'npcink-workflow-toolbox' ); ?></small>
							<?php else : ?>
							<span><?php esc_html_e( 'Advanced', 'npcink-workflow-toolbox' ); ?></span>
							<small><?php esc_html_e( 'Optional AI suggestion preferences', 'npcink-workflow-toolbox' ); ?> — <?php esc_html_e( 'Keep defaults unless a support or editorial policy needs tighter guidance.', 'npcink-workflow-toolbox' ); ?></small>
							<?php endif; ?>
						</summary>
					<div class="npcink-toolbox__context-panels">
					<?php if ( ! Settings::is_discoverability_paused() ) : ?>
					<nav class="npcink-toolbox__context-tabs" aria-label="<?php esc_attr_e( 'Advanced content context sections', 'npcink-workflow-toolbox' ); ?>">
						<button type="button" class="npcink-toolbox__context-tab is-active" data-toolbox-context-target="seo" aria-selected="true">
							<span><?php esc_html_e( 'SEO', 'npcink-workflow-toolbox' ); ?></span>
							<small><?php esc_html_e( 'Search snippets', 'npcink-workflow-toolbox' ); ?></small>
						</button>
						<button type="button" class="npcink-toolbox__context-tab" data-toolbox-context-target="aeo" aria-selected="false">
							<span><?php esc_html_e( 'AEO', 'npcink-workflow-toolbox' ); ?></span>
							<small><?php esc_html_e( 'Answer shape', 'npcink-workflow-toolbox' ); ?></small>
						</button>
						<button type="button" class="npcink-toolbox__context-tab" data-toolbox-context-target="geo" aria-selected="false">
							<span><?php esc_html_e( 'GEO', 'npcink-workflow-toolbox' ); ?></span>
							<small><?php esc_html_e( 'AI citation signals', 'npcink-workflow-toolbox' ); ?></small>
						</button>
						<button type="button" class="npcink-toolbox__context-tab" data-toolbox-context-target="boundaries" aria-selected="false">
							<span><?php esc_html_e( 'Boundaries', 'npcink-workflow-toolbox' ); ?></span>
							<small><?php esc_html_e( 'Claims and preview', 'npcink-workflow-toolbox' ); ?></small>
						</button>
					</nav>
					<section class="npcink-toolbox__card" data-toolbox-context-panel="seo">
						<h2><?php esc_html_e( 'SEO', 'npcink-workflow-toolbox' ); ?></h2>
						<p><?php esc_html_e( 'Control search-oriented metadata, keyword coverage, and which SEO fields AI may suggest.', 'npcink-workflow-toolbox' ); ?></p>
						<div class="npcink-toolbox__context-group-workspace" data-toolbox-context-groups>
							<nav class="npcink-toolbox__context-group-list" aria-label="<?php esc_attr_e( 'SEO fields', 'npcink-workflow-toolbox' ); ?>">
								<button type="button" class="npcink-toolbox__context-group-button is-active" data-toolbox-context-group-target="seo-keywords" aria-selected="true">
									<span><?php esc_html_e( 'Keywords', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'Long-tail terms', 'npcink-workflow-toolbox' ); ?></small>
								</button>
								<button type="button" class="npcink-toolbox__context-group-button" data-toolbox-context-group-target="seo-rules" aria-selected="false">
									<span><?php esc_html_e( 'Rules', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'Search guidance', 'npcink-workflow-toolbox' ); ?></small>
								</button>
								<button type="button" class="npcink-toolbox__context-group-button" data-toolbox-context-group-target="seo-fields" aria-selected="false">
									<span><?php esc_html_e( 'Suggestion fields', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'Allowed output', 'npcink-workflow-toolbox' ); ?></small>
								</button>
							</nav>
							<div class="npcink-toolbox__context-group-panels">
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="seo-keywords">
									<div class="npcink-toolbox__example">
										<strong><?php esc_html_e( 'SEO keywords', 'npcink-workflow-toolbox' ); ?></strong>
										<span><?php esc_html_e( 'Add supporting long-tail phrases here. Primary keywords stay in the Brief section so the first setup path remains obvious.', 'npcink-workflow-toolbox' ); ?></span>
									</div>
									<?php $this->render_context_list_field( 'long_tail_keywords', __( 'Long-tail keywords', 'npcink-workflow-toolbox' ), $context ); ?>
								</section>
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="seo-rules" hidden>
									<div class="npcink-toolbox__example">
										<strong><?php esc_html_e( 'SEO rules', 'npcink-workflow-toolbox' ); ?></strong>
										<span><?php esc_html_e( 'Describe title, description, slug, excerpt, and internal-link preferences for proposal-ready suggestions.', 'npcink-workflow-toolbox' ); ?></span>
									</div>
									<?php $this->render_context_textarea( 'seo_rules', __( 'SEO rules', 'npcink-workflow-toolbox' ), $context ); ?>
								</section>
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="seo-fields" hidden>
									<fieldset class="npcink-toolbox__check-grid">
										<legend><?php esc_html_e( 'SEO fields AI may suggest', 'npcink-workflow-toolbox' ); ?></legend>
										<?php foreach ( array( 'seo_title', 'seo_description', 'slug', 'excerpt' ) as $field ) : ?>
											<?php $this->render_proposal_field_checkbox( $field, $proposal_fields[ $field ], $context ); ?>
										<?php endforeach; ?>
									</fieldset>
								</section>
							</div>
						</div>
					</section>

					<section class="npcink-toolbox__card" data-toolbox-context-panel="aeo" hidden>
						<h2><?php esc_html_e( 'AEO', 'npcink-workflow-toolbox' ); ?></h2>
						<p><?php esc_html_e( 'Shape answer-engine output: direct answers, FAQs, definitions, and step-style responses.', 'npcink-workflow-toolbox' ); ?></p>
						<div class="npcink-toolbox__context-group-workspace" data-toolbox-context-groups>
							<nav class="npcink-toolbox__context-group-list" aria-label="<?php esc_attr_e( 'AEO fields', 'npcink-workflow-toolbox' ); ?>">
								<button type="button" class="npcink-toolbox__context-group-button is-active" data-toolbox-context-group-target="aeo-rules" aria-selected="true">
									<span><?php esc_html_e( 'Rules', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'Answer guidance', 'npcink-workflow-toolbox' ); ?></small>
								</button>
								<button type="button" class="npcink-toolbox__context-group-button" data-toolbox-context-group-target="aeo-toggles" aria-selected="false">
									<span><?php esc_html_e( 'Output toggles', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'FAQ and summary', 'npcink-workflow-toolbox' ); ?></small>
								</button>
								<button type="button" class="npcink-toolbox__context-group-button" data-toolbox-context-group-target="aeo-fields" aria-selected="false">
									<span><?php esc_html_e( 'Suggestion fields', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'Allowed output', 'npcink-workflow-toolbox' ); ?></small>
								</button>
							</nav>
							<div class="npcink-toolbox__context-group-panels">
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="aeo-rules">
									<div class="npcink-toolbox__example">
										<strong><?php esc_html_e( 'AEO rules', 'npcink-workflow-toolbox' ); ?></strong>
										<span><?php esc_html_e( 'Start with a direct answer, then add conditions, steps, limits, and short followups.', 'npcink-workflow-toolbox' ); ?></span>
									</div>
									<?php $this->render_context_textarea( 'aeo_rules', __( 'AEO rules', 'npcink-workflow-toolbox' ), $context ); ?>
								</section>
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="aeo-toggles" hidden>
									<?php $this->render_context_checkbox( 'allow_faq_generation', __( 'Allow FAQ suggestions', 'npcink-workflow-toolbox' ), $context ); ?>
									<?php $this->render_context_checkbox( 'allow_aeo_summary', __( 'Allow AEO answer summary suggestions', 'npcink-workflow-toolbox' ), $context ); ?>
								</section>
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="aeo-fields" hidden>
									<fieldset class="npcink-toolbox__check-grid">
										<legend><?php esc_html_e( 'AEO fields AI may suggest', 'npcink-workflow-toolbox' ); ?></legend>
										<?php foreach ( array( 'faq', 'answer_summary' ) as $field ) : ?>
											<?php $this->render_proposal_field_checkbox( $field, $proposal_fields[ $field ], $context ); ?>
										<?php endforeach; ?>
									</fieldset>
								</section>
							</div>
						</div>
					</section>

					<section class="npcink-toolbox__card" data-toolbox-context-panel="geo" hidden>
						<h2><?php esc_html_e( 'GEO', 'npcink-workflow-toolbox' ); ?></h2>
						<p><?php esc_html_e( 'Guide AI-readable entity signals, standalone conclusions, and citation-friendly summaries.', 'npcink-workflow-toolbox' ); ?></p>
						<div class="npcink-toolbox__context-group-workspace" data-toolbox-context-groups>
							<nav class="npcink-toolbox__context-group-list" aria-label="<?php esc_attr_e( 'GEO fields', 'npcink-workflow-toolbox' ); ?>">
								<button type="button" class="npcink-toolbox__context-group-button is-active" data-toolbox-context-group-target="geo-entities" aria-selected="true">
									<span><?php esc_html_e( 'Entities', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'Signals', 'npcink-workflow-toolbox' ); ?></small>
								</button>
								<button type="button" class="npcink-toolbox__context-group-button" data-toolbox-context-group-target="geo-rules" aria-selected="false">
									<span><?php esc_html_e( 'Rules', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'Summary guidance', 'npcink-workflow-toolbox' ); ?></small>
								</button>
								<button type="button" class="npcink-toolbox__context-group-button" data-toolbox-context-group-target="geo-toggles" aria-selected="false">
									<span><?php esc_html_e( 'Output toggles', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'GEO and schema', 'npcink-workflow-toolbox' ); ?></small>
								</button>
								<button type="button" class="npcink-toolbox__context-group-button" data-toolbox-context-group-target="geo-fields" aria-selected="false">
									<span><?php esc_html_e( 'Suggestion fields', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'Allowed output', 'npcink-workflow-toolbox' ); ?></small>
								</button>
							</nav>
							<div class="npcink-toolbox__context-group-panels">
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="geo-entities">
									<div class="npcink-toolbox__example">
										<strong><?php esc_html_e( 'Entities', 'npcink-workflow-toolbox' ); ?></strong>
										<span><?php esc_html_e( 'List people, products, standards, projects, and concepts AI should recognize as important context.', 'npcink-workflow-toolbox' ); ?></span>
									</div>
									<?php $this->render_context_list_field( 'entity_keywords', __( 'Entity keywords', 'npcink-workflow-toolbox' ), $context ); ?>
								</section>
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="geo-rules" hidden>
									<div class="npcink-toolbox__example">
										<strong><?php esc_html_e( 'GEO rules', 'npcink-workflow-toolbox' ); ?></strong>
										<span><?php esc_html_e( 'Keep key conclusions standalone, define important entities, and separate implemented facts from plans.', 'npcink-workflow-toolbox' ); ?></span>
									</div>
									<?php $this->render_context_textarea( 'geo_rules', __( 'GEO rules', 'npcink-workflow-toolbox' ), $context ); ?>
								</section>
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="geo-toggles" hidden>
									<?php $this->render_context_checkbox( 'allow_geo_summary', __( 'Allow GEO summary suggestions', 'npcink-workflow-toolbox' ), $context ); ?>
									<?php $this->render_context_checkbox( 'allow_structured_data_suggestions', __( 'Allow structured data suggestions', 'npcink-workflow-toolbox' ), $context ); ?>
								</section>
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="geo-fields" hidden>
									<fieldset class="npcink-toolbox__check-grid">
										<legend><?php esc_html_e( 'GEO fields AI may suggest', 'npcink-workflow-toolbox' ); ?></legend>
										<?php foreach ( array( 'geo_summary', 'structured_data_hints' ) as $field ) : ?>
											<?php $this->render_proposal_field_checkbox( $field, $proposal_fields[ $field ], $context ); ?>
										<?php endforeach; ?>
									</fieldset>
								</section>
							</div>
						</div>
					</section>

					<?php endif; ?>
						<section class="npcink-toolbox__card" data-toolbox-context-panel="boundaries"<?php echo Settings::is_discoverability_paused() ? '' : ' hidden'; ?>>
							<h2><?php esc_html_e( 'Boundaries', 'npcink-workflow-toolbox' ); ?></h2>
							<p><?php esc_html_e( 'Limit what AI can claim and inspect the read-only technical preview exposed to callers.', 'npcink-workflow-toolbox' ); ?></p>
						<div class="npcink-toolbox__context-group-workspace" data-toolbox-context-groups>
							<nav class="npcink-toolbox__context-group-list" aria-label="<?php esc_attr_e( 'Boundary fields', 'npcink-workflow-toolbox' ); ?>">
								<button type="button" class="npcink-toolbox__context-group-button is-active" data-toolbox-context-group-target="boundaries-allowed" aria-selected="true">
									<span><?php esc_html_e( 'Allowed claims', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'Can say', 'npcink-workflow-toolbox' ); ?></small>
								</button>
								<button type="button" class="npcink-toolbox__context-group-button" data-toolbox-context-group-target="boundaries-forbidden" aria-selected="false">
									<span><?php esc_html_e( 'Forbidden claims', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'Must not say', 'npcink-workflow-toolbox' ); ?></small>
								</button>
								<button type="button" class="npcink-toolbox__context-group-button" data-toolbox-context-group-target="boundaries-exceptions" aria-selected="false">
									<span><?php esc_html_e( 'Exceptions', 'npcink-workflow-toolbox' ); ?></span>
									<small><?php esc_html_e( 'Special cases', 'npcink-workflow-toolbox' ); ?></small>
									</button>
									<button type="button" class="npcink-toolbox__context-group-button" data-toolbox-context-group-target="boundaries-preview" aria-selected="false">
										<span><?php esc_html_e( 'Technical preview', 'npcink-workflow-toolbox' ); ?></span>
										<small><?php esc_html_e( 'Read-only data', 'npcink-workflow-toolbox' ); ?></small>
									</button>
							</nav>
							<div class="npcink-toolbox__context-group-panels">
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="boundaries-allowed">
									<?php $this->render_context_list_field( 'allowed_claims', __( 'Allowed claims', 'npcink-workflow-toolbox' ), $context ); ?>
								</section>
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="boundaries-forbidden" hidden>
									<?php $this->render_context_list_field( 'forbidden_claims', __( 'Forbidden claims', 'npcink-workflow-toolbox' ), $context ); ?>
								</section>
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="boundaries-exceptions" hidden>
									<?php $this->render_context_list_field( 'disallowed_topics', __( 'Disallowed topics', 'npcink-workflow-toolbox' ), $context ); ?>
									<?php $this->render_context_list_field( 'cautious_topics', __( 'Cautious topics', 'npcink-workflow-toolbox' ), $context ); ?>
									<?php $this->render_context_list_field( 'no_structured_output_topics', __( 'No structured output topics', 'npcink-workflow-toolbox' ), $context ); ?>
									<?php $this->render_context_list_field( 'human_confirmation_required', __( 'Human confirmation required', 'npcink-workflow-toolbox' ), $context ); ?>
								</section>
								<section class="npcink-toolbox__context-group-panel" data-toolbox-context-group-panel="boundaries-preview" hidden>
									<pre class="npcink-toolbox__result"><?php echo esc_html( (string) $preview ); ?></pre>
								</section>
							</div>
						</div>
					</section>
				</div>
				</details>
			</div>

			<p class="description"><?php esc_html_e( 'This profile guides suggestions only. WordPress changes still require review approval.', 'npcink-workflow-toolbox' ); ?></p>
			<?php submit_button( __( 'Save site profile', 'npcink-workflow-toolbox' ) ); ?>
		</form>
		</details>

		<?php
	}

	private function render_tool_cards( bool $cloud_ready, string $surface = 'image' ): void {
		$requested_tool = $this->requested_toolbox_tool();
		$tools          = array(
			array(
				'surface'     => 'image',
				'group'       => __( 'Image compression', 'npcink-workflow-toolbox' ),
				'group_id'    => 'media',
				'id'          => 'media-batch-optimize',
				'endpoint'    => 'media-derivative-handoff',
				'title'       => __( 'Image compression', 'npcink-workflow-toolbox' ),
				'description' => __( 'Choose a range, check the expected results, then confirm once to optimize. Backups remain available for restore.', 'npcink-workflow-toolbox' ),
				'custom'      => 'media_derivative_batch',
			),
			array(
				'surface'     => 'image',
				'group'       => __( 'Flagged Media', 'npcink-workflow-toolbox' ),
				'group_id'    => 'image-flagged-review',
				'id'          => 'flagged-media-review',
				'endpoint'    => 'ai/site-helpers',
				'title'       => __( 'Flagged Media Review', 'npcink-workflow-toolbox' ),
				'description' => __( 'Ask Cloud for the stored content-safety status of recent images and review flagged ones. Read-only; deletion is not part of this stage.', 'npcink-workflow-toolbox' ),
				'intent'      => 'flagged_media_suggestions',
				'button'      => __( 'Review flagged media', 'npcink-workflow-toolbox' ),
				'custom'      => 'flagged_media_review',
			),
			array(
				'surface'     => 'image',
				'group'       => __( 'Add watermark', 'npcink-workflow-toolbox' ),
				'group_id'    => 'image-settings',
				'id'          => 'image-settings',
				'endpoint'    => '',
				'title'       => __( 'Add watermark', 'npcink-workflow-toolbox' ),
				'description' => __( 'Choose a watermark template and preview its appearance.', 'npcink-workflow-toolbox' ),
				'custom'      => 'image_settings',
			),
		);

		$tools          = array_values(
			array_filter(
				$tools,
				static function ( array $tool ) use ( $surface ): bool {
					if ( Settings::admin_ui_entry_hidden( 'flagged_media_review' ) && 'flagged-media-review' === (string) $tool['id'] ) {
						return false;
					}
					if ( $surface !== (string) $tool['surface'] ) {
						return false;
					}
					return true;
				}
			)
		);
		$active_tool_id = (string) ( $tools[0]['id'] ?? '' );
		foreach ( $tools as $tool ) {
			if ( $requested_tool === (string) ( $tool['id'] ?? '' ) ) {
				$active_tool_id = $requested_tool;
				break;
			}
		}
		$active_group_id = '';
		foreach ( $tools as $tool ) {
			if ( $active_tool_id === (string) ( $tool['id'] ?? '' ) ) {
				$active_group_id = (string) ( $tool['group_id'] ?? '' );
				break;
			}
		}

		$tool_groups  = array(
			'media'                => array(
				'title'       => __( 'Image compression', 'npcink-workflow-toolbox' ),
				'description' => __( 'Reduce image file size. Format conversion belongs to compression.', 'npcink-workflow-toolbox' ),
			),
			'image-flagged-review' => array(
				'title'       => __( 'Flagged Media', 'npcink-workflow-toolbox' ),
				'description' => __( 'Review Cloud content-safety flags for recent images. Read-only.', 'npcink-workflow-toolbox' ),
			),
			'image-settings'       => array(
				'title'       => __( 'Add watermark', 'npcink-workflow-toolbox' ),
				'description' => __( 'Choose a template and preview it.', 'npcink-workflow-toolbox' ),
			),
		);
		$group_counts = array();
		foreach ( $tools as $tool ) {
			$group_id = (string) ( $tool['group_id'] ?? '' );
			if ( '' === $group_id ) {
				continue;
			}
			$group_counts[ $group_id ] = (int) ( $group_counts[ $group_id ] ?? 0 ) + 1;
		}

		$surface_header = array(
			'title'             => __( 'Image Processing', 'npcink-workflow-toolbox' ),
			'description'       => __( 'Compress images or add a watermark.', 'npcink-workflow-toolbox' ),
			'scope_title'       => __( 'Image processing', 'npcink-workflow-toolbox' ),
			'scope_description' => __( 'Compress images or add a watermark.', 'npcink-workflow-toolbox' ),
		);
		?>
		<div class="npcink-toolbox__panel-header npcink-toolbox__panel-header--compact" aria-label="<?php echo esc_attr( (string) $surface_header['title'] ); ?>">
			<h2><?php echo esc_html( (string) $surface_header['title'] ); ?></h2>
		</div>
		<div class="npcink-toolbox__tool-workspace" data-toolbox-tools>
			<div class="npcink-toolbox__tool-group-tabs" aria-label="<?php esc_attr_e( 'Tool groups', 'npcink-workflow-toolbox' ); ?>">
				<?php
				$rendered_groups = array();
				foreach ( $tools as $index => $tool ) :
					$group_id = (string) ( $tool['group_id'] ?? '' );
					if ( '' === $group_id || isset( $rendered_groups[ $group_id ] ) ) {
						continue;
					}
					$rendered_groups[ $group_id ] = true;
					$group_meta                   = $tool_groups[ $group_id ] ?? array(
						'title'       => (string) ( $tool['group'] ?? '' ),
						'description' => '',
					);
					$group_classes                = array( 'npcink-toolbox__tool-group-tab' );
					if ( $active_group_id === $group_id ) {
						$group_classes[] = 'is-active';
					}
					?>
					<a href="<?php echo esc_url( $this->image_batch_tool_url( (string) $tool['id'] ) ); ?>" class="<?php echo esc_attr( implode( ' ', $group_classes ) ); ?>" data-toolbox-tool-group-target="<?php echo esc_attr( $group_id ); ?>" aria-selected="<?php echo $active_group_id === $group_id ? 'true' : 'false'; ?>">
						<span><?php echo esc_html( (string) $group_meta['title'] ); ?></span>
						<small><?php echo esc_html( (string) $group_meta['description'] ); ?></small>
					</a>
				<?php endforeach; ?>
			</div>

			<div class="npcink-toolbox__tool-list" aria-label="<?php esc_attr_e( 'Tool actions', 'npcink-workflow-toolbox' ); ?>">
				<?php
				$rendered_groups = array();
				foreach ( $tools as $index => $tool ) :
					$group_id = (string) ( $tool['group_id'] ?? '' );
					if ( '' === $group_id ) {
						continue;
					}
					if ( ! isset( $rendered_groups[ $group_id ] ) ) :
						$rendered_groups[ $group_id ] = true;
						$group_meta                   = $tool_groups[ $group_id ] ?? array(
							'title'       => (string) ( $tool['group'] ?? '' ),
							'description' => '',
						);
						?>
						<div class="npcink-toolbox__tool-group-panel <?php echo 1 === (int) ( $group_counts[ $group_id ] ?? 0 ) ? 'is-single-tool' : ''; ?>" data-toolbox-tool-group-panel="<?php echo esc_attr( $group_id ); ?>" <?php echo $active_group_id === $group_id ? '' : 'hidden'; ?>>
							<div class="npcink-toolbox__tool-group-label">
								<span><?php echo esc_html( (string) $group_meta['title'] ); ?></span>
								<small><?php echo esc_html( (string) $group_meta['description'] ); ?></small>
							</div>
					<?php endif; ?>
						<button type="button" class="npcink-toolbox__tool-button <?php echo $active_tool_id === (string) $tool['id'] ? 'is-active' : ''; ?>" data-toolbox-tool-target="<?php echo esc_attr( (string) $tool['id'] ); ?>" data-toolbox-tool-group="<?php echo esc_attr( $group_id ); ?>" aria-selected="<?php echo $active_tool_id === (string) $tool['id'] ? 'true' : 'false'; ?>">
							<span><?php echo esc_html( (string) $tool['title'] ); ?></span>
							<small><?php echo esc_html( (string) $tool['description'] ); ?></small>
						</button>
					<?php
					$next_tool     = $tools[ $index + 1 ] ?? null;
					$next_group_id = is_array( $next_tool ) ? (string) ( $next_tool['group_id'] ?? '' ) : '';
					if ( $next_group_id !== $group_id ) :
						?>
						</div>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>

			<div class="npcink-toolbox__tool-panels">
				<?php
				foreach ( $tools as $index => $tool ) {
					if ( 'content_support_flow' === (string) ( $tool['custom'] ?? '' ) ) {
						$this->render_content_support_flow_tool(
							(string) $tool['endpoint'],
							(string) $tool['title'],
							(string) $tool['description'],
							(string) $tool['id'],
							(string) $tool['intent'],
							(string) $tool['button'],
							'hosted_ai' === (string) ( $tool['powered_by'] ?? '' ),
							$active_tool_id === (string) $tool['id'],
							$cloud_ready
						);
						continue;
					}
					if ( 'flagged_media_review' === (string) ( $tool['custom'] ?? '' ) ) {
						$this->render_flagged_media_review_tool(
							(string) $tool['endpoint'],
							(string) $tool['title'],
							(string) $tool['description'],
							(string) $tool['id'],
							(string) $tool['button'],
							$active_tool_id === (string) $tool['id']
						);
						continue;
					}
					if ( 'media_derivative_batch' === (string) ( $tool['custom'] ?? '' ) ) {
						$this->render_media_derivative_batch_tool(
							(string) $tool['endpoint'],
							(string) $tool['title'],
							(string) $tool['description'],
							(string) $tool['id'],
							$active_tool_id === (string) $tool['id'],
							$cloud_ready
						);
						continue;
					}
					if ( 'watermark_template_library' === (string) ( $tool['custom'] ?? '' ) ) {
						$this->render_watermark_template_library( (string) $tool['id'], $active_tool_id === (string) $tool['id'] );
						continue;
					}
					if ( 'image_settings' === (string) ( $tool['custom'] ?? '' ) ) {
						$this->render_image_settings_panel( (string) $tool['id'], $active_tool_id === (string) $tool['id'] );
						continue;
					}
					$this->render_text_tool(
						(string) $tool['endpoint'],
						(string) $tool['title'],
						(string) $tool['description'],
						(string) ( $tool['field'] ?? '' ),
						(string) ( $tool['placeholder'] ?? '' ),
						(string) $tool['button'],
						$tool['extra_fields'] ?? array(),
						(string) $tool['id'],
						$active_tool_id === (string) $tool['id']
					);
				}
				?>
			</div>
		</div>
		<?php
	}

	/** Single-image core workflow; settings and old batch runtime stay separate. */
	private function render_processed_image_tool( string $task, string $tool_id = '', bool $active = true, bool $in_chat = false ): void {
		$watermark    = 'watermark' === $task;
		$chat_replace = $in_chat && ! $watermark && Smart_Ask_Image_Pilot::enabled();
		?>
		<form class="<?php echo $in_chat ? 'npcink-toolbox__processed-image npcink-toolbox__processed-image--chat' : 'npcink-toolbox__card npcink-toolbox__processed-image'; ?>" data-toolbox-processed-image="<?php echo esc_attr( $task ); ?>" <?php echo '' !== $tool_id ? 'data-toolbox-tool-panel="' . esc_attr( $tool_id ) . '"' : ''; ?> <?php echo $active ? '' : 'hidden'; ?>>
			<?php if ( ! $in_chat ) : ?>
				<h2><?php echo esc_html( $watermark ? __( 'Add watermark', 'npcink-workflow-toolbox' ) : __( 'Image compression', 'npcink-workflow-toolbox' ) ); ?></h2>
				<p><?php esc_html_e( 'Preview the result, then request approval to save a new image or replace the selected image.', 'npcink-workflow-toolbox' ); ?></p>
			<?php endif; ?>
			<fieldset>
				<div class="npcink-toolbox__processed-options">
					<button type="button" class="button" data-processed-choose><?php esc_html_e( 'Choose image', 'npcink-workflow-toolbox' ); ?></button>
					<span data-processed-selection><?php esc_html_e( 'No image selected', 'npcink-workflow-toolbox' ); ?></span>
					<?php if ( $watermark ) : ?>
						<label><?php esc_html_e( 'Watermark template', 'npcink-workflow-toolbox' ); ?>
							<select name="template"><?php $this->render_watermark_template_options( $this->settings->media_watermark_templates(), (string) $this->settings->get_watermark_template_settings()['default_template'], absint( $this->settings->get_media_optimization_settings()['watermark_attachment_id'] ?? 0 ), false ); ?></select>
						</label>
					<?php else : ?>
						<label><?php esc_html_e( 'Output format', 'npcink-workflow-toolbox' ); ?>
							<select name="format"><option value="webp">WebP</option><option value="avif">AVIF</option><option value="jpeg">JPEG</option><option value="png">PNG</option><option value="original"><?php esc_html_e( 'Keep format', 'npcink-workflow-toolbox' ); ?></option></select>
						</label>
					<?php endif; ?>
				</div>
				<?php if ( $in_chat ) : ?>
					<p data-processed-inspection role="status" data-threshold="524288" data-checking="<?php esc_attr_e( 'Checking the source image…', 'npcink-workflow-toolbox' ); ?>" data-unavailable="<?php esc_attr_e( 'Unable to inspect this image. Choose a readable image from the Media Library.', 'npcink-workflow-toolbox' ); ?>" data-above="<?php esc_attr_e( 'At or above the review threshold:', 'npcink-workflow-toolbox' ); ?>" data-below="<?php esc_attr_e( 'Below the review threshold:', 'npcink-workflow-toolbox' ); ?>" data-changed="<?php esc_attr_e( 'The source image changed. Select it again before previewing.', 'npcink-workflow-toolbox' ); ?>"></p>
				<?php endif; ?>
				<details><summary><?php esc_html_e( 'More settings', 'npcink-workflow-toolbox' ); ?></summary>
					<label><?php esc_html_e( 'Quality', 'npcink-workflow-toolbox' ); ?> <input type="number" name="quality" min="1" max="100" value="<?php echo $watermark ? '95' : '82'; ?>" /></label>
				</details>
				<?php if ( ! $in_chat ) : ?>
				<div data-processed-backup hidden>
					<p data-processed-backup-status role="status" aria-live="polite"></p>
					<button type="button" class="button" data-processed-restore hidden><?php esc_html_e( 'Request restore of original image', 'npcink-workflow-toolbox' ); ?></button>
					<button type="button" class="button" data-processed-backup-retry hidden><?php esc_html_e( 'Retry recovery status', 'npcink-workflow-toolbox' ); ?></button>
					<button type="button" class="button" data-processed-backup-authorize hidden><?php esc_html_e( 'Authorize one read for this image', 'npcink-workflow-toolbox' ); ?></button>
				</div>
				<?php endif; ?>
				<?php if ( ! $in_chat || $chat_replace ) : ?>
				<div data-processed-destination-options <?php echo $chat_replace ? 'hidden' : ''; ?>>
				<p><label><input type="checkbox" name="replace_original" data-processed-replace /> <?php esc_html_e( 'Replace the original with the processed image', 'npcink-workflow-toolbox' ); ?></label></p>
				<p class="description" data-processed-destination><?php esc_html_e( 'Save as a new Media Library image; keep the original and article references unchanged.', 'npcink-workflow-toolbox' ); ?></p>
				</div>
				<?php endif; ?>
				<p><button type="submit" class="button button-primary" data-processed-preview disabled><?php esc_html_e( 'Generate preview', 'npcink-workflow-toolbox' ); ?></button></p>
			</fieldset>
			<div data-processed-status role="status" aria-live="polite"></div>
			<div class="npcink-toolbox__processed-comparison" data-processed-comparison hidden>
				<figure><figcaption><?php esc_html_e( 'Original', 'npcink-workflow-toolbox' ); ?></figcaption><img data-processed-original alt="" /></figure>
				<figure><figcaption><?php esc_html_e( 'Processed copy', 'npcink-workflow-toolbox' ); ?></figcaption><img data-processed-result alt="" /></figure>
			</div>
			<p data-processed-storage hidden></p>
			<button type="button" class="button button-primary" data-processed-save hidden disabled><?php echo esc_html( $in_chat ? __( 'Save as a new image', 'npcink-workflow-toolbox' ) : __( 'Request save as new media', 'npcink-workflow-toolbox' ) ); ?></button>
			<?php if ( $in_chat ) : ?>
				<div data-processed-chat-receipt role="status" aria-live="polite" data-ready="<?php esc_attr_e( 'Preview ready. Review both images before saving.', 'npcink-workflow-toolbox' ); ?>" data-success="<?php esc_attr_e( 'New image verified. The original and existing page references are unchanged.', 'npcink-workflow-toolbox' ); ?>" data-checking="<?php esc_attr_e( 'New image saved. Checking the saved file…', 'npcink-workflow-toolbox' ); ?>" data-check-failed="<?php esc_attr_e( 'New image saved, but the file could not be verified. Open it in the Media Library.', 'npcink-workflow-toolbox' ); ?>" data-unverified="<?php esc_attr_e( 'Could not verify the save. Check the Media Library and review record before trying again.', 'npcink-workflow-toolbox' ); ?>" data-edit-base="<?php echo esc_url( admin_url( 'post.php?action=edit' ) ); ?>" data-edit-label="<?php esc_attr_e( 'Open saved image', 'npcink-workflow-toolbox' ); ?>"></div>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'New copies add storage. Replacement originals remain recoverable for 7 days; files that pass safety checks are cleaned up afterwards. Unsaved Cloud previews expire automatically.', 'npcink-workflow-toolbox' ); ?></p>
			<?php endif; ?>
			<noscript><?php esc_html_e( 'Enable JavaScript to select an image and review the result.', 'npcink-workflow-toolbox' ); ?></noscript>
		</form>
		<?php
	}

	private function render_image_settings_panel( string $tool_id, bool $active = false ): void {
		?>
		<section data-toolbox-tool-panel="<?php echo esc_attr( $tool_id ); ?>" <?php echo $active ? '' : 'hidden'; ?>>
			<?php $this->render_processed_image_tool( 'watermark' ); ?>
			<details class="npcink-toolbox__processed-templates"><summary><?php esc_html_e( 'Manage watermark templates', 'npcink-workflow-toolbox' ); ?></summary>
				<?php $this->render_watermark_template_library( '', true ); ?>
			</details>
		</section>
		<?php
	}

	private function watermark_template_definition( array $template, int $fallback_attachment_id = 0, string $fallback_text = 'AI' ): array {
		$type = (string) ( $template['type'] ?? '' );
		if ( ! in_array( $type, array( 'text', 'image' ), true ) ) {
			return array();
		}

		$definition = array(
			'watermark' => array(
				'type'      => $type,
				'position'  => (string) ( $template['position'] ?? 'bottom_right' ),
				'opacity'   => round( (int) ( $template['opacity'] ?? 80 ) / 100, 3 ),
				'margin_px' => (int) ( $template['margin'] ?? 24 ),
			),
		);

		if ( 'text' === $type ) {
			$definition['watermark'] = array_merge(
				$definition['watermark'],
				array(
					'text'       => (string) ( $template['text'] ?? $fallback_text ),
					'font_size'  => (int) ( $template['font_size'] ?? 48 ),
					'color'      => (string) ( $template['color'] ?? '#FFFFFF' ),
					'background' => (string) ( $template['background'] ?? 'rgba(0,0,0,0.35)' ),
				)
			);
		} else {
			$definition['watermark']['scale_percent'] = (int) ( $template['scale'] ?? 20 );
			$attachment_id                            = absint( $template['attachment_id'] ?? $fallback_attachment_id );
			if ( $attachment_id > 0 ) {
				$definition['watermark_attachment_id'] = $attachment_id;
			}
		}

		return $definition;
	}

	private function render_watermark_template_options( array $templates, string $selected, int $fallback_attachment_id = 0, bool $include_run_custom = true, string $fallback_text = 'AI' ): void {
		foreach ( $templates as $template ) {
			if ( ! is_array( $template ) || '' === (string) ( $template['id'] ?? '' ) ) {
				continue;
			}
			$id = (string) $template['id'];
			if ( ! $include_run_custom && 'custom' === $id ) {
				continue;
			}
			$definition    = $this->watermark_template_definition( $template, $fallback_attachment_id, $fallback_text );
			$attachment_id = absint( $definition['watermark_attachment_id'] ?? 0 );
			$logo_url      = $attachment_id > 0 ? wp_get_attachment_image_url( $attachment_id, 'medium' ) : '';
			$logo_missing  = 'image' === (string) ( $definition['watermark']['type'] ?? '' ) && ( $attachment_id <= 0 || ! $logo_url );
			?>
			<option
				value="<?php echo esc_attr( $id ); ?>"
				<?php selected( $selected, $id ); ?>
				<?php disabled( $logo_missing ); ?>
				<?php echo ! empty( $template['user_defined'] ) ? ' data-user-watermark-option="1"' : ''; ?>
				<?php echo $logo_missing ? ' data-watermark-logo-missing="1"' : ''; ?>
				<?php echo $definition ? ' data-watermark-definition="' . esc_attr( (string) wp_json_encode( $definition ) ) . '"' : ''; ?>
				<?php echo $logo_url ? ' data-watermark-logo-url="' . esc_url( (string) $logo_url ) . '"' : ''; ?>
			><?php echo esc_html( (string) ( $template['label'] ?? $id ) ); ?></option>
			<?php
		}
	}

	private function render_watermark_template_library( string $tool_id, bool $active = false ): void {
		$template_settings = $this->settings->get_watermark_template_settings();
		$media_settings    = $this->settings->get_media_optimization_settings();
		$fallback_logo_id  = absint( $media_settings['watermark_attachment_id'] ?? 0 );
		$templates         = $this->settings->media_watermark_templates();
		$custom_templates  = $template_settings['custom_templates'];
		$built_in          = array_values(
			array_filter(
				$templates,
				static function ( array $template ): bool {
					return in_array( (string) ( $template['id'] ?? '' ), array( 'subtle_text', 'prominent_text', 'logo_corner' ), true );
				}
			)
		);
		?>
		<form method="post" action="options.php" class="npcink-toolbox__card npcink-toolbox__watermark-library"<?php echo '' !== $tool_id ? ' data-toolbox-tool-panel="' . esc_attr( $tool_id ) . '"' : ''; ?> data-toolbox-watermark-library data-max-templates="20" <?php echo $active ? '' : 'hidden'; ?>>
			<?php settings_fields( 'npcink_toolbox_watermark_templates' ); ?>
			<div class="npcink-toolbox__watermark-library-heading">
				<div>
					<h2><?php esc_html_e( 'Add watermark', 'npcink-workflow-toolbox' ); ?></h2>
					<p><?php esc_html_e( 'Choose a default template and preview it. Editing templates does not change images.', 'npcink-workflow-toolbox' ); ?></p>
				</div>
			</div>

			<?php if ( Settings::cloud_feature_paused( 'advanced_media' ) ) : ?>
			<?php endif; ?>
			<div class="npcink-toolbox__watermark-library-summary">
				<label>
					<span><?php esc_html_e( 'Default template', 'npcink-workflow-toolbox' ); ?></span>
					<select name="<?php echo esc_attr( Plugin::WATERMARK_OPTION_NAME ); ?>[default_template]" data-toolbox-watermark-library-default>
						<?php $this->render_watermark_template_options( $templates, (string) $template_settings['default_template'], $fallback_logo_id, false ); ?>
					</select>
				</label>
				<?php
				/* translators: %d: Number of built-in watermark presets. */
				$built_in_summary = sprintf( __( '%d built-in presets', 'npcink-workflow-toolbox' ), count( $built_in ) );
				/* translators: 1: Number of custom watermark templates, 2: Maximum number of templates. */
				$custom_summary = sprintf( __( '%1$d/%2$d custom templates', 'npcink-workflow-toolbox' ), count( $custom_templates ), 20 );
				?>
				<p><span><?php echo esc_html( $built_in_summary ); ?></span> · <span data-toolbox-watermark-template-count><?php echo esc_html( $custom_summary ); ?></span></p>
			</div>

			<div class="npcink-toolbox__watermark-library-workspace">
				<aside class="npcink-toolbox__watermark-library-preview">
					<div class="npcink-toolbox__watermark-preview-heading">
						<div><h3><?php esc_html_e( 'Effect preview', 'npcink-workflow-toolbox' ); ?></h3><p><?php esc_html_e( 'Local preview only. Saved images are unchanged.', 'npcink-workflow-toolbox' ); ?></p></div>
						<button type="button" class="button button-small" data-toolbox-watermark-preview-image><?php esc_html_e( 'Choose preview image', 'npcink-workflow-toolbox' ); ?></button>
					</div>
					<div class="npcink-toolbox__watermark-preview-frame" data-toolbox-watermark-library-preview>
						<img alt="" data-toolbox-watermark-preview-image-element hidden />
						<span class="npcink-toolbox__watermark-effect" data-toolbox-watermark-library-effect></span>
					</div>
					<p class="description" data-toolbox-watermark-preview-name><?php esc_html_e( 'Select or edit a template to preview it.', 'npcink-workflow-toolbox' ); ?></p>
				</aside>
				<details class="npcink-toolbox__watermark-library-list" data-toolbox-watermark-settings>
					<summary><?php esc_html_e( 'Manage templates', 'npcink-workflow-toolbox' ); ?></summary>
					<button type="button" class="button" data-toolbox-add-watermark-template <?php disabled( count( $custom_templates ) >= 20 ); ?>><?php esc_html_e( 'Add template', 'npcink-workflow-toolbox' ); ?></button>
					<section>
						<h3><?php esc_html_e( 'Built-in presets', 'npcink-workflow-toolbox' ); ?></h3>
						<p class="description"><?php esc_html_e( 'Built-in presets cannot be edited. Copy one to create your own version.', 'npcink-workflow-toolbox' ); ?></p>
						<div class="npcink-toolbox__watermark-preset-list">
							<?php foreach ( $built_in as $template ) : ?>
								<?php $definition = $this->watermark_template_definition( $template, $fallback_logo_id ); ?>
								<div class="npcink-toolbox__watermark-preset-row">
									<div><strong><?php echo esc_html( (string) $template['label'] ); ?></strong><small><?php echo esc_html( 'text' === (string) $template['type'] ? __( 'Text watermark', 'npcink-workflow-toolbox' ) : __( 'Logo watermark', 'npcink-workflow-toolbox' ) ); ?></small></div>
									<div class="npcink-toolbox__watermark-preset-actions"><button type="button" class="button-link" data-toolbox-preview-watermark-template data-template-label="<?php echo esc_attr( (string) $template['label'] ); ?>" data-template-definition="<?php echo esc_attr( (string) wp_json_encode( $definition ) ); ?>" data-template-logo-url="<?php echo esc_url( (string) wp_get_attachment_image_url( absint( $definition['watermark_attachment_id'] ?? 0 ), 'medium' ) ); ?>"><?php esc_html_e( 'Preview', 'npcink-workflow-toolbox' ); ?></button><button type="button" class="button button-small" data-toolbox-copy-watermark-template data-template-label="<?php echo esc_attr( (string) $template['label'] ); ?>" data-template-definition="<?php echo esc_attr( (string) wp_json_encode( $definition ) ); ?>"><?php esc_html_e( 'Copy', 'npcink-workflow-toolbox' ); ?></button></div>
								</div>
							<?php endforeach; ?>
						</div>
					</section>

					<section>
						<h3><?php esc_html_e( 'My templates', 'npcink-workflow-toolbox' ); ?></h3>
						<div data-toolbox-custom-watermark-template-list>
							<?php foreach ( $custom_templates as $index => $template ) : ?>
								<?php $this->render_watermark_template_editor( $template, (int) $index ); ?>
							<?php endforeach; ?>
						</div>
						<p class="npcink-toolbox__watermark-library-empty" data-toolbox-watermark-template-empty <?php echo $custom_templates ? 'hidden' : ''; ?>><?php esc_html_e( 'No custom templates yet. Copy a preset or add a blank template.', 'npcink-workflow-toolbox' ); ?></p>
					</section>
				</details>

			</div>

			<template data-toolbox-watermark-template-prototype><?php $this->render_watermark_template_editor( array(), 0 ); ?></template>
			<div class="npcink-toolbox__watermark-undo" data-toolbox-watermark-undo hidden aria-live="polite"><span></span><button type="button" class="button-link" data-toolbox-watermark-undo-delete><?php esc_html_e( 'Undo', 'npcink-workflow-toolbox' ); ?></button></div>
			<p class="description" data-toolbox-watermark-save-status aria-live="polite"><?php esc_html_e( 'All changes saved', 'npcink-workflow-toolbox' ); ?></p>
			<div class="npcink-toolbox__watermark-save-bar">
				<div><button type="button" class="button-link" data-toolbox-watermark-discard hidden><?php esc_html_e( 'Discard changes', 'npcink-workflow-toolbox' ); ?></button><?php submit_button( __( 'Save watermark templates', 'npcink-workflow-toolbox' ), 'primary', 'submit', false ); ?></div>
			</div>
		</form>
		<?php
	}

	private function render_watermark_template_editor( array $template, int $index ): void {
		$template           = array_merge(
			array(
				'id'            => '',
				'label'         => '',
				'type'          => 'text',
				'text'          => 'AI',
				'attachment_id' => 0,
				'position'      => 'bottom_right',
				'opacity'       => 80,
				'scale'         => 20,
				'font_size'     => 48,
				'color'         => '#FFFFFF',
				'background'    => 'rgba(0,0,0,0.35)',
				'margin'        => 24,
			),
			$template
		);
		$base               = Plugin::WATERMARK_OPTION_NAME . '[custom_templates][' . $index . ']';
		$background_color   = $this->media_derivative_color_input_value( (string) $template['background'], '#000000' );
		$background_opacity = $this->media_derivative_background_opacity_value( (string) $template['background'] );
		$logo_url           = wp_get_attachment_image_url( absint( $template['attachment_id'] ), 'thumbnail' );
		?>
		<details class="npcink-toolbox__watermark-template-editor" data-toolbox-watermark-template-editor<?php echo $logo_url ? ' data-logo-url="' . esc_url( (string) $logo_url ) . '"' : ''; ?>>
			<summary><span data-toolbox-watermark-template-name><?php echo esc_html( (string) ( $template['label'] ?: __( 'New template', 'npcink-workflow-toolbox' ) ) ); ?></span><small data-toolbox-watermark-template-type-label><?php echo esc_html( 'image' === (string) $template['type'] ? __( 'Logo watermark', 'npcink-workflow-toolbox' ) : __( 'Text watermark', 'npcink-workflow-toolbox' ) ); ?></small></summary>
			<div class="npcink-toolbox__watermark-template-editor-body">
				<input type="hidden" name="<?php echo esc_attr( $base . '[id]' ); ?>" value="<?php echo esc_attr( (string) $template['id'] ); ?>" data-template-field="id" />
				<label><span><?php esc_html_e( 'Template name', 'npcink-workflow-toolbox' ); ?></span><input type="text" maxlength="40" name="<?php echo esc_attr( $base . '[label]' ); ?>" value="<?php echo esc_attr( (string) $template['label'] ); ?>" data-template-field="label" required /></label>
				<p class="description npcink-toolbox__field-warning" data-template-name-warning hidden><?php esc_html_e( 'Another template already uses this name.', 'npcink-workflow-toolbox' ); ?></p>
				<label><span><?php esc_html_e( 'Watermark type', 'npcink-workflow-toolbox' ); ?></span><select name="<?php echo esc_attr( $base . '[type]' ); ?>" data-template-field="type"><option value="text" <?php selected( 'text', (string) $template['type'] ); ?>><?php esc_html_e( 'Text watermark', 'npcink-workflow-toolbox' ); ?></option><option value="image" <?php selected( 'image', (string) $template['type'] ); ?>><?php esc_html_e( 'Logo watermark', 'npcink-workflow-toolbox' ); ?></option></select></label>
				<div data-template-text-fields <?php echo 'text' === (string) $template['type'] ? '' : 'hidden'; ?>>
					<label><span><?php esc_html_e( 'Watermark text', 'npcink-workflow-toolbox' ); ?></span><input type="text" maxlength="64" name="<?php echo esc_attr( $base . '[text]' ); ?>" value="<?php echo esc_attr( (string) $template['text'] ); ?>" data-template-field="text" /></label>
					<div class="npcink-toolbox__split"><label><span><?php esc_html_e( 'Font size', 'npcink-workflow-toolbox' ); ?></span><input type="number" min="8" max="256" name="<?php echo esc_attr( $base . '[font_size]' ); ?>" value="<?php echo esc_attr( (string) $template['font_size'] ); ?>" data-template-field="font_size" /></label><label><span><?php esc_html_e( 'Text color', 'npcink-workflow-toolbox' ); ?></span><input type="color" name="<?php echo esc_attr( $base . '[color]' ); ?>" value="<?php echo esc_attr( $this->media_derivative_color_input_value( (string) $template['color'], '#FFFFFF' ) ); ?>" data-template-field="color" /></label></div>
					<div class="npcink-toolbox__split"><label><span><?php esc_html_e( 'Background color', 'npcink-workflow-toolbox' ); ?></span><input type="color" name="<?php echo esc_attr( $base . '[background_color]' ); ?>" value="<?php echo esc_attr( $background_color ); ?>" data-template-field="background_color" /></label><label><span><?php esc_html_e( 'Background opacity', 'npcink-workflow-toolbox' ); ?></span><input type="range" min="0" max="100" name="<?php echo esc_attr( $base . '[background_opacity]' ); ?>" value="<?php echo esc_attr( (string) $background_opacity ); ?>" data-template-field="background_opacity" /><output><?php echo esc_html( (string) $background_opacity ); ?>%</output></label></div>
				</div>
				<div data-template-logo-fields <?php echo 'image' === (string) $template['type'] ? '' : 'hidden'; ?>>
					<input type="hidden" name="<?php echo esc_attr( $base . '[attachment_id]' ); ?>" value="<?php echo esc_attr( (string) absint( $template['attachment_id'] ) ); ?>" data-template-field="attachment_id" />
					<div class="npcink-toolbox__watermark-logo-picker"><span data-template-logo-name><?php echo $logo_url ? esc_html( basename( (string) get_attached_file( absint( $template['attachment_id'] ) ) ) ) : esc_html__( 'No logo selected', 'npcink-workflow-toolbox' ); ?></span><button type="button" class="button" data-toolbox-select-template-logo><?php esc_html_e( 'Select logo', 'npcink-workflow-toolbox' ); ?></button></div>
					<p class="description npcink-toolbox__field-warning" data-template-logo-warning <?php echo $logo_url ? 'hidden' : ''; ?>><?php esc_html_e( 'Select a local Media Library image before using this logo template.', 'npcink-workflow-toolbox' ); ?></p>
					<label><span><?php esc_html_e( 'Logo size', 'npcink-workflow-toolbox' ); ?></span><input type="range" min="1" max="100" name="<?php echo esc_attr( $base . '[scale]' ); ?>" value="<?php echo esc_attr( (string) $template['scale'] ); ?>" data-template-field="scale" /><output><?php echo esc_html( (string) $template['scale'] ); ?>%</output></label>
				</div>
				<label><span><?php esc_html_e( 'Position', 'npcink-workflow-toolbox' ); ?></span><select name="<?php echo esc_attr( $base . '[position]' ); ?>" data-template-field="position">
				<?php
				foreach ( array( 'top_left', 'top_right', 'center', 'bottom_left', 'bottom_right' ) as $position ) :
					?>
					<option value="<?php echo esc_attr( $position ); ?>" <?php selected( $position, (string) $template['position'] ); ?>><?php echo esc_html( $this->media_derivative_position_label( $position ) ); ?></option><?php endforeach; ?></select></label>
				<div class="npcink-toolbox__split"><label><span><?php esc_html_e( 'Opacity', 'npcink-workflow-toolbox' ); ?></span><input type="range" min="0" max="100" name="<?php echo esc_attr( $base . '[opacity]' ); ?>" value="<?php echo esc_attr( (string) $template['opacity'] ); ?>" data-template-field="opacity" /><output><?php echo esc_html( (string) $template['opacity'] ); ?>%</output></label><label><span><?php esc_html_e( 'Margin', 'npcink-workflow-toolbox' ); ?></span><input type="number" min="0" max="1000" name="<?php echo esc_attr( $base . '[margin]' ); ?>" value="<?php echo esc_attr( (string) $template['margin'] ); ?>" data-template-field="margin" /></label></div>
				<button type="button" class="button-link-delete" data-toolbox-delete-watermark-template><?php esc_html_e( 'Delete template', 'npcink-workflow-toolbox' ); ?></button>
			</div>
		</details>
		<?php
	}

	/**
	 * Renders the Site Check comment moderation review form.
	 *
	 * Zero-write surface: the form only requests bounded Cloud classification
	 * hints for pending comments. Toolbox never approves, marks spam, trashes,
	 * or deletes comments here; first-action links open native WordPress
	 * moderation screens.
	 */
	private function render_comment_moderation_review_tool(): void {
		?>
		<form class="npcink-toolbox__card npcink-toolbox__card--comment-moderation" data-toolbox-endpoint="ai/site-helpers" data-toolbox-comment-moderation-review
			data-toolbox-comments-queue-url="<?php echo esc_url( admin_url( 'edit-comments.php?comment_status=moderated' ) ); ?>"
			data-toolbox-comment-edit-url="<?php echo esc_url( admin_url( 'comment.php?action=editcomment' ) ); ?>">
			<div class="npcink-toolbox__section-heading">
				<div>
					<h3><?php esc_html_e( 'Comment moderation review', 'npcink-workflow-toolbox' ); ?></h3>
					<p><?php esc_html_e( 'Cloud AI classifies the newest pending comments as spam, legitimate, or uncertain, with reasons. You decide in WordPress.', 'npcink-workflow-toolbox' ); ?></p>
				</div>
			</div>
			<input type="hidden" name="intent" value="comment_moderation_suggestions" />
			<div class="npcink-toolbox__split">
				<label>
					<span><?php esc_html_e( 'Comments to review', 'npcink-workflow-toolbox' ); ?></span>
					<select name="comment_sample_size">
						<option value="20"><?php esc_html_e( '20 newest pending comments', 'npcink-workflow-toolbox' ); ?></option>
						<option value="50" selected="selected"><?php esc_html_e( '50 newest pending comments', 'npcink-workflow-toolbox' ); ?></option>
					</select>
				</label>
				<a class="button" href="<?php echo esc_url( admin_url( 'edit-comments.php?comment_status=moderated' ) ); ?>"><?php esc_html_e( 'Open the WordPress moderation queue', 'npcink-workflow-toolbox' ); ?></a>
			</div>
			<div class="npcink-toolbox__result-notice is-pending"><?php esc_html_e( 'This review is read-only: Toolbox never approves, marks spam, trashes, or deletes comments. Handle every moderation action in WordPress.', 'npcink-workflow-toolbox' ); ?></div>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Review pending comments', 'npcink-workflow-toolbox' ); ?></button>
			<div class="npcink-toolbox__result is-empty" aria-live="polite" hidden></div>
		</form>
		<?php
	}

	/**
	 * Renders the taxonomy and tag review form.
	 *
	 * Zero-write surface: asks Cloud for existing-term suggestions for a
	 * bounded sample of published posts with sparse assignments. Term
	 * assignment and new vocabulary creation stay outside Toolbox.
	 */
	private function render_taxonomy_tag_review_tool(): void {
		?>
		<form class="npcink-toolbox__card npcink-toolbox__card--taxonomy-tag" data-toolbox-endpoint="ai/site-helpers" data-toolbox-taxonomy-tag-review
			data-toolbox-post-edit-url="<?php echo esc_url( admin_url( 'post.php?action=edit' ) ); ?>">
			<div class="npcink-toolbox__section-heading">
				<div>
					<h3><?php esc_html_e( 'Taxonomy and tag review', 'npcink-workflow-toolbox' ); ?></h3>
					<p><?php esc_html_e( 'Cloud AI suggests existing categories and tags for published posts with sparse assignments. You assign in WordPress.', 'npcink-workflow-toolbox' ); ?></p>
				</div>
			</div>
			<input type="hidden" name="intent" value="taxonomy_tag_suggestions" />
			<div class="npcink-toolbox__split">
				<label>
					<span><?php esc_html_e( 'Posts to review', 'npcink-workflow-toolbox' ); ?></span>
					<select name="taxonomy_sample_size">
						<option value="10"><?php esc_html_e( '10 sparse posts', 'npcink-workflow-toolbox' ); ?></option>
						<option value="20" selected="selected"><?php esc_html_e( '20 sparse posts', 'npcink-workflow-toolbox' ); ?></option>
						<option value="50"><?php esc_html_e( '50 sparse posts', 'npcink-workflow-toolbox' ); ?></option>
					</select>
				</label>
				<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=post' ) ); ?>"><?php esc_html_e( 'Open the WordPress posts list', 'npcink-workflow-toolbox' ); ?></a>
			</div>
			<div class="npcink-toolbox__result-notice is-pending"><?php esc_html_e( 'This review is read-only: Toolbox never assigns terms, creates terms, or updates posts. Handle every assignment in the WordPress editor.', 'npcink-workflow-toolbox' ); ?></div>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Review sparse posts', 'npcink-workflow-toolbox' ); ?></button>
			<div class="npcink-toolbox__result is-empty" aria-live="polite" hidden></div>
		</form>
		<?php
	}
	/**
	 * Renders the internal-link review form.
	 *
	 * Zero-write surface: asks Cloud for internal-link candidates for a
	 * bounded sample of published posts with sparse linking. Link insertion
	 * stays in the WordPress editor or the sidebar's governed Apply flow.
	 */
	private function render_internal_link_review_tool(): void {
		?>
		<form class="npcink-toolbox__card npcink-toolbox__card--internal-link" data-toolbox-endpoint="ai/site-helpers" data-toolbox-internal-link-review
			data-toolbox-post-edit-url="<?php echo esc_url( admin_url( 'post.php?action=edit' ) ); ?>">
			<div class="npcink-toolbox__section-heading">
				<div>
					<h3><?php esc_html_e( 'Internal-link review', 'npcink-workflow-toolbox' ); ?></h3>
					<p><?php esc_html_e( 'Cloud AI suggests internal links for published posts with sparse linking. You insert links in WordPress.', 'npcink-workflow-toolbox' ); ?></p>
				</div>
			</div>
			<input type="hidden" name="intent" value="internal_link_suggestions" />
			<div class="npcink-toolbox__split">
				<label>
					<span><?php esc_html_e( 'Posts to review', 'npcink-workflow-toolbox' ); ?></span>
					<select name="internal_link_sample_size">
						<option value="10"><?php esc_html_e( '10 sparse posts', 'npcink-workflow-toolbox' ); ?></option>
						<option value="20" selected="selected"><?php esc_html_e( '20 sparse posts', 'npcink-workflow-toolbox' ); ?></option>
						<option value="50"><?php esc_html_e( '50 sparse posts', 'npcink-workflow-toolbox' ); ?></option>
					</select>
				</label>
				<a class="button" href="<?php echo esc_url( admin_url( 'edit.php?post_type=post' ) ); ?>"><?php esc_html_e( 'Open the WordPress posts list', 'npcink-workflow-toolbox' ); ?></a>
			</div>
			<div class="npcink-toolbox__result-notice is-pending"><?php esc_html_e( 'This review is read-only: Toolbox never inserts links or updates post content. Handle every insertion in the WordPress editor.', 'npcink-workflow-toolbox' ); ?></div>
			<button type="submit" class="button button-primary"><?php esc_html_e( 'Review sparse posts', 'npcink-workflow-toolbox' ); ?></button>
			<div class="npcink-toolbox__result is-empty" aria-live="polite" hidden></div>
		</form>
		<?php
	}


	/**
	 * Renders the flagged media review form.
	 *
	 * Zero-write surface: asks Cloud for stored content-safety statuses of a
	 * bounded recent media sample and renders flagged items for manual review.
	 * Deletion, trashing, detaching, and replacement stay outside Toolbox.
	 */
	private function render_flagged_media_review_tool( string $endpoint, string $title, string $description, string $tool_id, string $button, bool $active = false ): void {
		?>
		<form class="npcink-toolbox__card npcink-toolbox__card--flagged-media" data-toolbox-endpoint="<?php echo esc_attr( $endpoint ); ?>" data-toolbox-tool-panel="<?php echo esc_attr( $tool_id ); ?>" data-toolbox-flagged-media-review
			data-toolbox-attachment-edit-url="<?php echo esc_url( admin_url( 'post.php?action=edit' ) ); ?>" <?php echo $active ? '' : 'hidden'; ?>>
			<h2><?php echo esc_html( $title ); ?></h2>
			<p><?php echo esc_html( $description ); ?></p>
			<input type="hidden" name="intent" value="flagged_media_suggestions" />
			<div class="npcink-toolbox__split">
				<label>
					<span><?php esc_html_e( 'Images to check', 'npcink-workflow-toolbox' ); ?></span>
					<select name="media_sample_size">
						<option value="20"><?php esc_html_e( '20 newest images', 'npcink-workflow-toolbox' ); ?></option>
						<option value="50" selected="selected"><?php esc_html_e( '50 newest images', 'npcink-workflow-toolbox' ); ?></option>
					</select>
				</label>
			</div>
			<div class="npcink-toolbox__result-notice is-pending"><?php esc_html_e( 'This review is read-only: Toolbox never deletes, trashes, detaches, or replaces media. Handle flagged images manually in WordPress; deletion belongs to a future governed path.', 'npcink-workflow-toolbox' ); ?></div>
			<button type="submit" class="button button-primary"><?php echo esc_html( $button ); ?></button>
			<div class="npcink-toolbox__result is-empty" aria-live="polite" hidden></div>
		</form>
		<?php
	}

	private function render_content_support_flow_tool( string $endpoint, string $title, string $description, string $tool_id, string $intent, string $button, bool $hosted_ai = false, bool $active = false, bool $cloud_ready = true ): void {
		?>
		<form class="npcink-toolbox__card" data-toolbox-endpoint="<?php echo esc_attr( $endpoint ); ?>" data-toolbox-tool-panel="<?php echo esc_attr( $tool_id ); ?>" <?php echo $active ? '' : 'hidden'; ?>>
			<h2><?php echo esc_html( $title ); ?></h2>
			<p><?php echo esc_html( $description ); ?></p>
				<?php if ( $hosted_ai ) : ?>
					<div class="npcink-toolbox__example is-ai">
						<strong><?php esc_html_e( 'Hosted AI route', 'npcink-workflow-toolbox' ); ?></strong>
						<span><?php esc_html_e( 'Toolbox sends one lightweight draft-support request through the Cloud hosted runtime when the site is connected. The result is a reviewable suggestion, not a finished article.', 'npcink-workflow-toolbox' ); ?></span>
					</div>
					<?php if ( ! $cloud_ready ) : ?>
						<div class="npcink-toolbox__result-notice is-warning"><?php esc_html_e( 'Connect Cloud Addon before running hosted AI support.', 'npcink-workflow-toolbox' ); ?></div>
					<?php endif; ?>
				<?php endif; ?>
			<input type="hidden" name="intent" value="<?php echo esc_attr( $intent ); ?>" />
			<input type="hidden" name="post_type" value="post" />
			<input type="hidden" name="post_status" value="draft" />
			<div class="npcink-toolbox__example">
				<strong><?php esc_html_e( 'Fixed support flow', 'npcink-workflow-toolbox' ); ?></strong>
				<span><?php esc_html_e( 'This runs one bounded suggestion flow from the supplied article, selected text, topic, or brief. It does not write posts, assign terms, insert links, import media, or publish.', 'npcink-workflow-toolbox' ); ?></span>
			</div>
			<label>
				<span><?php esc_html_e( 'Input scope', 'npcink-workflow-toolbox' ); ?></span>
				<select name="context_scope">
					<option value="auto"><?php esc_html_e( 'Auto: selected text when present, otherwise full article', 'npcink-workflow-toolbox' ); ?></option>
					<option value="full_article"><?php esc_html_e( 'Full article context', 'npcink-workflow-toolbox' ); ?></option>
					<option value="selected_text"><?php esc_html_e( 'Selected text or supplied snippet', 'npcink-workflow-toolbox' ); ?></option>
					<option value="topic_only"><?php esc_html_e( 'Topic or short brief only', 'npcink-workflow-toolbox' ); ?></option>
				</select>
			</label>
			<label>
				<span><?php esc_html_e( 'Post ID (optional)', 'npcink-workflow-toolbox' ); ?></span>
				<input type="number" min="0" step="1" name="post_id" placeholder="<?php esc_attr_e( 'Use 0 for topic-only runs', 'npcink-workflow-toolbox' ); ?>" />
			</label>
			<label>
				<span><?php esc_html_e( 'Title or topic', 'npcink-workflow-toolbox' ); ?></span>
				<input type="text" name="title" placeholder="<?php esc_attr_e( 'Working title or article topic', 'npcink-workflow-toolbox' ); ?>" />
			</label>
			<label>
				<span><?php esc_html_e( 'Excerpt or short brief', 'npcink-workflow-toolbox' ); ?></span>
				<textarea name="excerpt" rows="3" placeholder="<?php esc_attr_e( 'Optional summary, angle, audience, or constraints', 'npcink-workflow-toolbox' ); ?>"></textarea>
			</label>
			<label>
				<span><?php esc_html_e( 'Draft text or notes', 'npcink-workflow-toolbox' ); ?></span>
				<textarea name="content" rows="5" placeholder="<?php esc_attr_e( 'Optional draft body, notes, or source outline', 'npcink-workflow-toolbox' ); ?>"></textarea>
			</label>
				<button type="submit" class="button button-primary" <?php echo disabled( $hosted_ai && ! $cloud_ready, true, false ); ?>><?php echo esc_html( $button ); ?></button>
				<div class="npcink-toolbox__result is-empty" aria-live="polite" hidden></div>
			</form>
		<?php
	}

	private function get_media_derivative_toolbox_policy(): array {
		return $this->settings->media_optimization_policy_summary();
	}


	private function get_media_derivative_watermark_details( array $toolbox_policy ): string {
		if ( 'text' === (string) ( $toolbox_policy['watermark_type'] ?? '' ) ) {
			return sprintf(
				/* translators: 1: text, 2: position, 3: opacity, 4: font size, 5: margin. */
				__( 'text "%1$s", %2$s, %3$d%% opacity, %4$dpx font, %5$dpx margin', 'npcink-workflow-toolbox' ),
				(string) ( $toolbox_policy['watermark_text'] ?? 'AI' ),
				ucwords( str_replace( '_', ' ', (string) ( $toolbox_policy['watermark_position'] ?? 'bottom_right' ) ) ),
				(int) ( $toolbox_policy['watermark_opacity'] ?? 80 ),
				(int) ( $toolbox_policy['watermark_font_size'] ?? 48 ),
				(int) ( $toolbox_policy['watermark_margin'] ?? 24 )
			);
		}

		if ( empty( $toolbox_policy['watermark_configured'] ) ) {
			return __( 'off or incomplete', 'npcink-workflow-toolbox' );
		}

		return sprintf(
			/* translators: 1: position, 2: opacity, 3: scale, 4: margin. */
			__( '%1$s, %2$d%% opacity, %3$d%% scale, %4$dpx margin', 'npcink-workflow-toolbox' ),
			ucwords( str_replace( '_', ' ', (string) ( $toolbox_policy['watermark_position'] ?? 'bottom_right' ) ) ),
			(int) ( $toolbox_policy['watermark_opacity'] ?? 80 ),
			(int) ( $toolbox_policy['watermark_scale'] ?? 20 ),
			(int) ( $toolbox_policy['watermark_margin'] ?? 24 )
		);
	}


	private function render_media_derivative_toolbox_defaults( array $toolbox_policy ): void {
		?>
		<div class="npcink-toolbox__example">
			<strong><?php esc_html_e( 'Toolbox defaults', 'npcink-workflow-toolbox' ); ?></strong>
			<span>
				<?php
				printf(
					/* translators: 1: format, 2: max width, 3: quality. */
					esc_html__( '%1$s, %2$dpx, quality %3$d. Watermark: %4$s.', 'npcink-workflow-toolbox' ),
					esc_html( strtoupper( (string) $toolbox_policy['target_format'] ) ),
					(int) $toolbox_policy['max_width'],
					(int) $toolbox_policy['quality'],
					esc_html( $this->get_media_derivative_watermark_details( $toolbox_policy ) )
				);
				?>
			</span>
		</div>
		<?php
	}


	private function render_media_derivative_crop_controls(): void {
		?>
		<div class="npcink-toolbox__batch-panel">
			<h3><?php esc_html_e( 'Crop override', 'npcink-workflow-toolbox' ); ?></h3>
			<p><?php esc_html_e( 'Optional one-run crop for common publishing ratios. Cloud returns only a preview; final adoption still requires review.', 'npcink-workflow-toolbox' ); ?></p>
			<div class="npcink-toolbox__split">
				<label>
					<span><?php esc_html_e( 'Crop ratio', 'npcink-workflow-toolbox' ); ?></span>
					<select name="crop_aspect_ratio">
						<option value=""><?php esc_html_e( 'No crop', 'npcink-workflow-toolbox' ); ?></option>
						<option value="16:9"><?php esc_html_e( '16:9 landscape', 'npcink-workflow-toolbox' ); ?></option>
						<option value="4:3"><?php esc_html_e( '4:3 landscape', 'npcink-workflow-toolbox' ); ?></option>
						<option value="1:1"><?php esc_html_e( '1:1 square', 'npcink-workflow-toolbox' ); ?></option>
						<option value="3:4"><?php esc_html_e( '3:4 portrait', 'npcink-workflow-toolbox' ); ?></option>
						<option value="9:16"><?php esc_html_e( '9:16 portrait', 'npcink-workflow-toolbox' ); ?></option>
					</select>
				</label>
				<label>
					<span><?php esc_html_e( 'Crop anchor', 'npcink-workflow-toolbox' ); ?></span>
					<select name="crop_position">
						<?php foreach ( array( 'center', 'top', 'bottom', 'left', 'right', 'top_left', 'top_right', 'bottom_left', 'bottom_right' ) as $position ) : ?>
							<option value="<?php echo esc_attr( $position ); ?>"><?php echo esc_html( $this->media_derivative_position_label( $position ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
		</div>
		<?php
	}


	private function render_media_derivative_picker_controls(): void {
		?>
		<div class="npcink-toolbox__media-picker">
			<div class="npcink-toolbox__media-preview" data-toolbox-media-preview>
				<span><?php esc_html_e( 'No image selected', 'npcink-workflow-toolbox' ); ?></span>
			</div>
			<div>
				<label>
					<span><?php esc_html_e( 'Attachment ID', 'npcink-workflow-toolbox' ); ?></span>
					<input type="number" min="1" step="1" name="attachment_id" placeholder="<?php esc_attr_e( 'Attachment ID', 'npcink-workflow-toolbox' ); ?>" data-toolbox-media-attachment />
				</label>
				<label>
					<span><?php esc_html_e( 'Image URL', 'npcink-workflow-toolbox' ); ?></span>
					<input type="url" name="attachment_url" placeholder="<?php esc_attr_e( 'Paste a local uploads URL', 'npcink-workflow-toolbox' ); ?>" data-toolbox-media-url />
				</label>
				<div class="npcink-toolbox__inline-actions">
					<button type="button" class="button" data-toolbox-select-media><?php esc_html_e( 'Select from media library', 'npcink-workflow-toolbox' ); ?></button>
					<button type="button" class="button" data-toolbox-resolve-media-url><?php esc_html_e( 'Resolve URL', 'npcink-workflow-toolbox' ); ?></button>
					<span data-toolbox-media-name><?php esc_html_e( 'Choose one local image attachment.', 'npcink-workflow-toolbox' ); ?></span>
				</div>
				<div class="npcink-toolbox__url-resolution" data-toolbox-media-url-resolution hidden></div>
			</div>
		</div>
		<?php
	}


	private function render_media_derivative_watermark_controls( array $toolbox_policy, bool $advanced_only = false ): void {
		$templates = is_array( $toolbox_policy['watermark_templates'] ?? null ) ? $toolbox_policy['watermark_templates'] : array();
		?>
		<div class="npcink-toolbox__batch-panel">
			<?php if ( ! $advanced_only ) : ?>
				<input type="hidden" name="watermark_policy_enabled" value="<?php echo ! empty( $toolbox_policy['watermark_enabled'] ) ? '1' : '0'; ?>" />
				<input type="hidden" name="watermark_policy_type" value="<?php echo esc_attr( (string) ( $toolbox_policy['watermark_type'] ?? 'image' ) ); ?>" />
				<input type="hidden" name="watermark_attachment_id" value="<?php echo esc_attr( (string) absint( $toolbox_policy['watermark_attachment_id'] ?? 0 ) ); ?>" />
				<input type="hidden" name="watermark_template_definition" data-toolbox-watermark-template-definition />
				<input type="hidden" name="watermark_template_logo_url" data-toolbox-watermark-template-logo-url />
			<?php endif; ?>
			<h3><?php esc_html_e( 'Watermark override', 'npcink-workflow-toolbox' ); ?></h3>
			<p><?php esc_html_e( 'Choose a reusable Toolbox template, or use the detailed fields for this run. Text templates reuse the text below; logo templates use the configured Toolbox logo source.', 'npcink-workflow-toolbox' ); ?></p>
			<?php if ( ! $advanced_only ) : ?>
				<label>
					<span><?php esc_html_e( 'Watermark template', 'npcink-workflow-toolbox' ); ?></span>
					<select name="watermark_template" data-toolbox-watermark-template>
						<?php $this->render_watermark_template_options( $templates, (string) ( $toolbox_policy['default_watermark_template'] ?? 'toolbox_default' ), absint( $toolbox_policy['watermark_attachment_id'] ?? 0 ), true, (string) ( $toolbox_policy['watermark_text'] ?? 'AI' ) ); ?>
					</select>
				</label>
			<?php endif; ?>
			<div class="npcink-toolbox__split">
				<label>
					<span><?php esc_html_e( 'Watermark mode', 'npcink-workflow-toolbox' ); ?></span>
					<select name="watermark_mode">
						<option value="default"><?php esc_html_e( 'Use Toolbox default', 'npcink-workflow-toolbox' ); ?></option>
						<option value="off"><?php esc_html_e( 'No watermark', 'npcink-workflow-toolbox' ); ?></option>
						<option value="text"><?php esc_html_e( 'Text watermark', 'npcink-workflow-toolbox' ); ?></option>
						<option value="image"><?php esc_html_e( 'Image/logo watermark', 'npcink-workflow-toolbox' ); ?></option>
					</select>
				</label>
				<label>
					<span><?php esc_html_e( 'Position', 'npcink-workflow-toolbox' ); ?></span>
					<select name="watermark_position">
						<?php foreach ( array( 'top_left', 'top_right', 'center', 'bottom_left', 'bottom_right' ) as $position ) : ?>
							<option value="<?php echo esc_attr( $position ); ?>" <?php selected( (string) ( $toolbox_policy['watermark_position'] ?? 'bottom_right' ), $position ); ?>><?php echo esc_html( $this->media_derivative_position_label( $position ) ); ?></option>
						<?php endforeach; ?>
					</select>
				</label>
			</div>
			<input type="hidden" name="attachment_ids" data-toolbox-selected-attachment-ids value="" />
			<div class="npcink-toolbox__split">
				<label>
					<span><?php esc_html_e( 'Text', 'npcink-workflow-toolbox' ); ?></span>
					<input type="text" maxlength="64" name="watermark_text" value="<?php echo esc_attr( (string) ( $toolbox_policy['watermark_text'] ?? 'AI' ) ); ?>" />
				</label>
				<label>
					<span><?php esc_html_e( 'Font size', 'npcink-workflow-toolbox' ); ?></span>
					<input type="number" min="8" max="256" step="1" name="watermark_font_size" value="<?php echo esc_attr( (string) ( $toolbox_policy['watermark_font_size'] ?? 48 ) ); ?>" />
				</label>
			</div>
			<div class="npcink-toolbox__split">
				<label>
					<span><?php esc_html_e( 'Text color', 'npcink-workflow-toolbox' ); ?></span>
					<input type="text" name="watermark_color" value="<?php echo esc_attr( (string) ( $toolbox_policy['watermark_color'] ?? '#FFFFFF' ) ); ?>" />
				</label>
				<label>
					<span><?php esc_html_e( 'Background', 'npcink-workflow-toolbox' ); ?></span>
					<input type="text" name="watermark_background" value="<?php echo esc_attr( (string) ( $toolbox_policy['watermark_background'] ?? 'rgba(0,0,0,0.35)' ) ); ?>" />
				</label>
			</div>
			<div class="npcink-toolbox__split">
				<label>
					<span><?php esc_html_e( 'Opacity', 'npcink-workflow-toolbox' ); ?></span>
					<input type="number" min="0" max="100" step="1" name="watermark_opacity" value="<?php echo esc_attr( (string) ( $toolbox_policy['watermark_opacity'] ?? 80 ) ); ?>" />
				</label>
				<label>
					<span><?php esc_html_e( 'Image scale', 'npcink-workflow-toolbox' ); ?></span>
					<input type="number" min="1" max="100" step="1" name="watermark_scale" value="<?php echo esc_attr( (string) ( $toolbox_policy['watermark_scale'] ?? 20 ) ); ?>" />
				</label>
			</div>
			<label>
				<span><?php esc_html_e( 'Margin', 'npcink-workflow-toolbox' ); ?></span>
				<input type="number" min="0" max="1000" step="1" name="watermark_margin" value="<?php echo esc_attr( (string) ( $toolbox_policy['watermark_margin'] ?? 24 ) ); ?>" />
			</label>
		</div>
		<?php
	}

	private function media_derivative_position_label( string $position ): string {
		$labels = array(
			'top_left'     => __( 'Top left', 'npcink-workflow-toolbox' ),
			'top'          => __( 'Top', 'npcink-workflow-toolbox' ),
			'top_right'    => __( 'Top right', 'npcink-workflow-toolbox' ),
			'left'         => __( 'Left', 'npcink-workflow-toolbox' ),
			'center'       => __( 'Center', 'npcink-workflow-toolbox' ),
			'right'        => __( 'Right', 'npcink-workflow-toolbox' ),
			'bottom_left'  => __( 'Bottom left', 'npcink-workflow-toolbox' ),
			'bottom'       => __( 'Bottom', 'npcink-workflow-toolbox' ),
			'bottom_right' => __( 'Bottom right', 'npcink-workflow-toolbox' ),
		);

		return $labels[ $position ] ?? ucwords( str_replace( '_', ' ', $position ) );
	}

	private function media_derivative_color_input_value( string $value, string $fallback ): string {
		$value = trim( $value );
		if ( preg_match( '/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i', $value, $matches ) ) {
			$hex = $matches[1];
			if ( 3 === strlen( $hex ) ) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			}

			return '#' . strtoupper( $hex );
		}

		if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})/i', $value, $matches ) ) {
			return sprintf(
				'#%02X%02X%02X',
				min( 255, (int) $matches[1] ),
				min( 255, (int) $matches[2] ),
				min( 255, (int) $matches[3] )
			);
		}

		return $fallback;
	}

	private function media_derivative_background_opacity_value( string $value ): int {
		if ( preg_match( '/^rgba\([^,]+,[^,]+,[^,]+,\s*(0(?:\.\d+)?|1(?:\.0+)?)\s*\)$/i', trim( $value ), $matches ) ) {
			return (int) round( (float) $matches[1] * 100 );
		}

		return 35;
	}

	private function render_media_derivative_batch_controls( array $toolbox_policy, bool $cloud_ready = true ): void {
		?>
		<div class="npcink-toolbox__batch-panel">
			<h3><?php esc_html_e( 'Optimize Media Library images', 'npcink-workflow-toolbox' ); ?></h3>
			<div class="npcink-toolbox__split">
				<label>
					<span><?php esc_html_e( 'Time range', 'npcink-workflow-toolbox' ); ?></span>
					<select name="batch_scope_preset">
						<option value="one_month"><?php esc_html_e( 'Last month', 'npcink-workflow-toolbox' ); ?></option>
						<option value="three_months"><?php esc_html_e( 'Last three months', 'npcink-workflow-toolbox' ); ?></option>
						<option value="this_year"><?php esc_html_e( 'This year', 'npcink-workflow-toolbox' ); ?></option>
						<option value="all"><?php esc_html_e( 'All images', 'npcink-workflow-toolbox' ); ?></option>
						<option value="custom"><?php esc_html_e( 'Custom range', 'npcink-workflow-toolbox' ); ?></option>
					</select>
				</label>
				<label>
					<span><?php esc_html_e( 'Image type', 'npcink-workflow-toolbox' ); ?></span>
					<select name="batch_image_type">
						<option value="recommended"><?php esc_html_e( 'Recommended images', 'npcink-workflow-toolbox' ); ?></option>
						<option value="jpeg">JPEG</option>
						<option value="png">PNG</option>
						<option value="webp">WebP</option>
					</select>
				</label>
			</div>
			<div class="npcink-toolbox__split" data-toolbox-custom-media-dates hidden>
				<label><span><?php esc_html_e( 'From', 'npcink-workflow-toolbox' ); ?></span><input type="date" name="batch_date_from" /></label>
				<label><span><?php esc_html_e( 'To', 'npcink-workflow-toolbox' ); ?></span><input type="date" name="batch_date_to" /></label>
			</div>
			<div class="npcink-toolbox__inline-actions">
				<button type="button" class="button button-primary" data-toolbox-build-media-batch-plan <?php echo disabled( ! $cloud_ready, true, false ); ?>><?php esc_html_e( 'Check optimizable images', 'npcink-workflow-toolbox' ); ?></button>
				<button type="button" class="button button-primary" data-toolbox-submit-media-batch-proposals disabled hidden><?php esc_html_e( 'Start optimization', 'npcink-workflow-toolbox' ); ?></button>
				<button type="button" class="button" data-toolbox-cancel-media-batch hidden><?php esc_html_e( 'Cancel optimization', 'npcink-workflow-toolbox' ); ?></button>
			</div>
			<div data-toolbox-media-resize-choice hidden>
				<strong><?php esc_html_e( 'Large images found', 'npcink-workflow-toolbox' ); ?></strong>
				<label><input type="radio" name="batch_resize_mode" value="preserve" checked /> <?php esc_html_e( 'Keep original dimensions', 'npcink-workflow-toolbox' ); ?></label>
				<label><input type="radio" name="batch_resize_mode" value="fit" /> <?php esc_html_e( 'Limit longest side to 1920px', 'npcink-workflow-toolbox' ); ?></label>
			</div>
			<div class="npcink-toolbox__batch-plan" data-toolbox-media-batch-plan hidden></div>
			<div class="npcink-toolbox__batch-progress" data-toolbox-media-batch-progress hidden aria-live="polite"></div>
			<section class="npcink-toolbox__media-batch-history" data-toolbox-media-batch-history>
				<h3><?php esc_html_e( 'History and restore', 'npcink-workflow-toolbox' ); ?></h3>
				<p class="description"><?php esc_html_e( 'Completed batches remain recoverable for 30 days. Single-image backup files expire through daily maintenance; batch backups stay until explicitly cleaned up. The current Media Library image is never removed.', 'npcink-workflow-toolbox' ); ?></p>
			</section>
		</div>
		<?php
	}

	private function render_media_derivative_batch_tool( string $endpoint, string $title, string $description, string $tool_id, bool $active = false, bool $cloud_ready = true ): void {
		if ( Settings::cloud_feature_paused( 'advanced_media' ) ) {
			$this->render_processed_image_tool( 'compression', $tool_id, $active );
			return;
		}

		$toolbox_policy = $this->get_media_derivative_toolbox_policy();
		if ( $active ) {
			$this->render_media_recognition_recovery();
		}
		?>
		<form class="npcink-toolbox__card npcink-toolbox__card--media-batch" id="npcink-toolbox-tour-batch-optimize" data-toolbox-endpoint="<?php echo esc_attr( $endpoint ); ?>" data-toolbox-tool-panel="<?php echo esc_attr( $tool_id ); ?>" data-toolbox-media-derivative data-toolbox-cloud-ready="<?php echo $cloud_ready ? '1' : '0'; ?>" <?php echo $active ? '' : 'hidden'; ?>>
			<h2><?php echo esc_html( $title ); ?></h2>
			<p><?php echo esc_html( $description ); ?></p>
			<?php if ( ! $cloud_ready ) : ?>
				<div class="npcink-toolbox__result-notice is-warning" data-toolbox-media-cloud-preflight>
					<strong><?php esc_html_e( 'Cloud Addon is required before media optimization can run.', 'npcink-workflow-toolbox' ); ?></strong>
					<span><?php echo esc_html( $this->cloud_runtime_unavailable_reason_label() ); ?></span>
					<p style="margin:8px 0 0;">
						<?php if ( $this->is_suite_submenu_registered( 'npcink-cloud-addon' ) ) : ?>
							<a class="button" href="<?php echo esc_url( $this->cloud_addon_details_url() ); ?>"><?php esc_html_e( 'Open Npcink Cloud settings', 'npcink-workflow-toolbox' ); ?></a>
						<?php else : ?>
							<a class="button" href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Install the Cloud Addon plugin', 'npcink-workflow-toolbox' ); ?></a>
						<?php endif; ?>
					</p>
				</div>
			<?php endif; ?>
			<?php $this->render_media_derivative_batch_controls( $toolbox_policy, $cloud_ready ); ?>
			<div class="npcink-toolbox__result is-empty" aria-live="polite" hidden></div>
		</form>
		<?php
	}

	/** Renders recovery only after the internal continuation has paused. */
	private function render_media_recognition_recovery(): void {
		$scan_status = apply_filters( 'npcink_toolbox_media_fingerprint_scan_status', array() );
		if ( is_array( $scan_status ) && ! empty( $scan_status['overdue'] ) ) {
			?>
			<div class="npcink-toolbox__result-notice is-warning" data-toolbox-media-fingerprint-scan-overdue>
				<p><?php esc_html_e( 'The weekly media fingerprint scan is overdue. Check the site server cron before relying on background freshness checks.', 'npcink-workflow-toolbox' ); ?></p>
			</div>
			<?php
		}
		$status = apply_filters( 'npcink_toolbox_media_recognition_status', array() );
		if ( ! is_array( $status ) ) {
			return;
		}
		$state = sanitize_key( (string) ( $status['state'] ?? '' ) );
		if ( 'awaiting_confirmation' === $state && 'changed_attachments' === sanitize_key( (string) ( $status['scope'] ?? '' ) ) ) {
			?>
			<div class="npcink-toolbox__result-notice is-warning" data-toolbox-changed-media-recognition-confirmation>
				<?php /* translators: %d: Number of changed image files. */ ?>
				<p><?php echo esc_html( sprintf( __( '%d image file(s) changed and need fresh visual evidence. No Cloud recognition has run.', 'npcink-workflow-toolbox' ), count( (array) ( $status['attachment_ids'] ?? array() ) ) ) ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'npcink_toolbox_confirm_changed_media_recognition' ); ?>
					<input type="hidden" name="action" value="npcink_toolbox_confirm_changed_media_recognition" />
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Confirm visual recognition', 'npcink-workflow-toolbox' ); ?></button>
				</form>
			</div>
			<?php
			return;
		}
		if ( 'paused' !== $state ) {
			return;
		}
		?>
		<div class="npcink-toolbox__result-notice is-warning" data-toolbox-media-recognition-recovery>
			<p><?php esc_html_e( 'Background image recognition paused after repeated failures. Review the Cloud connection, then resume the same batch.', 'npcink-workflow-toolbox' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'npcink_toolbox_resume_media_recognition' ); ?>
				<input type="hidden" name="action" value="npcink_toolbox_resume_media_recognition" />
				<button type="submit" class="button button-secondary"><?php esc_html_e( 'Resume background recognition', 'npcink-workflow-toolbox' ); ?></button>
			</form>
		</div>
		<?php
	}

	private function render_text_tool( string $endpoint, string $title, string $description, string $field, string $placeholder, string $button, array $extra_fields = array(), string $tool_id = '', bool $active = false ): void {
		?>
		<form class="npcink-toolbox__card" data-toolbox-endpoint="<?php echo esc_attr( $endpoint ); ?>" data-toolbox-tool-panel="<?php echo esc_attr( $tool_id ); ?>" <?php echo $active ? '' : 'hidden'; ?>>
			<h2><?php echo esc_html( $title ); ?></h2>
			<p><?php echo esc_html( $description ); ?></p>
			<label>
				<span><?php echo esc_html( $placeholder ); ?></span>
				<textarea name="<?php echo esc_attr( $field ); ?>" rows="4"></textarea>
			</label>
			<?php foreach ( $extra_fields as $extra ) : ?>
				<label>
					<span><?php echo esc_html( (string) $extra['label'] ); ?></span>
					<input type="text" name="<?php echo esc_attr( (string) $extra['name'] ); ?>" placeholder="<?php echo esc_attr( (string) $extra['placeholder'] ); ?>" />
				</label>
			<?php endforeach; ?>
			<button type="submit" class="button button-primary"><?php echo esc_html( $button ); ?></button>
			<div class="npcink-toolbox__result is-empty" aria-live="polite" hidden></div>
		</form>
		<?php
	}


	private function render_context_textarea( string $key, string $label, array $context ): void {
		?>
		<label>
			<span><?php echo esc_html( $label ); ?></span>
			<textarea name="<?php echo esc_attr( Plugin::CONTEXT_OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]" rows="3"><?php echo esc_textarea( (string) ( $context[ $key ] ?? '' ) ); ?></textarea>
		</label>
		<?php
	}

	private function render_context_list_field( string $key, string $label, array $context ): void {
		$value = implode( "\n", (array) ( $context[ $key ] ?? array() ) );
		?>
		<label>
			<span><?php echo esc_html( $label ); ?></span>
			<textarea name="<?php echo esc_attr( Plugin::CONTEXT_OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]" rows="3"><?php echo esc_textarea( $value ); ?></textarea>
		</label>
		<?php
	}

	private function render_context_checkbox( string $key, string $label, array $context ): void {
		?>
		<label class="npcink-toolbox__check">
			<input type="checkbox" name="<?php echo esc_attr( Plugin::CONTEXT_OPTION_NAME ); ?>[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( ! empty( $context[ $key ] ) ); ?> />
			<span><?php echo esc_html( $label ); ?></span>
		</label>
		<?php
	}

	private function render_proposal_field_checkbox( string $field, string $label, array $context ): void {
		?>
		<label class="npcink-toolbox__check">
			<input type="checkbox" name="<?php echo esc_attr( Plugin::CONTEXT_OPTION_NAME ); ?>[proposal_allowed_fields][]" value="<?php echo esc_attr( $field ); ?>" <?php checked( in_array( $field, (array) $context['proposal_allowed_fields'], true ) ); ?> />
			<span><?php echo esc_html( $label ); ?></span>
		</label>
		<?php
	}
}
