<?php
/** Site administrator approval for the current WordPress profile, not a copy of it. */
namespace Npcink_Toolbox;

use Npcink_Cloud_Public_Site_Info as Profile;
use Npcink_Abilities_Toolkit\Packages\Read_Definitions\Smart_Ask_Projection;

defined( 'ABSPATH' ) || exit;

final class Public_Site_Info {
	public const OPTION   = 'npcink_toolbox_public_site_info';
	private const ENTRIES = array(
		'workspace' => 'WordPress AI Workspace',
		'smart_ask' => 'Smart Ask',
	);

	private const SCOPES = array(
		'workspace_relations'   => 'npcink_workspace_post_relations_allowed',
		'workspace_identifiers' => 'npcink_workspace_identifiers_allowed',
	);

	/** Read current-site storage without inheriting another entry's authorization. */
	private static function current_grants(): array {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- in-flight revocation.
		$raw   = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM $wpdb->options WHERE option_name = %s", self::OPTION ) );
		$grant = empty( $wpdb->last_error ) && is_string( $raw ) ? maybe_unserialize( $raw ) : null;
		return is_array( $grant ) ? $grant : array();
	}

	public static function register(): void {
		add_action(
			'admin_init',
			static function () {
				register_setting(
					self::OPTION,
					self::OPTION,
					array(
						'type'              => 'array',
						'sanitize_callback' => array( self::class, 'sanitize' ),
					)
				);
			}
		);
		foreach ( self::SCOPES as $entry => $hook ) {
			add_filter(
				$hook,
				static function ( $allowed, $reading = true ) use ( $entry ) {
					if ( 'workspace_relations' === $entry && true === $allowed ) {
						return true;
					}
					if ( empty( get_option( self::OPTION, array() )[ $entry ] )
						|| ( $reading && ( ! is_callable( array( 'Npcink_Cloud_WordPress_AI_Connector', 'using_workspace_model' ) )
							|| ! \Npcink_Cloud_WordPress_AI_Connector::using_workspace_model()
							|| ! \Npcink_Cloud_WordPress_AI_Connector::is_model_available( 'npcink-cloud-workspace-readonly' ) ) ) ) {
						return false;
					}
					$revision = self::scope_revision( $entry );
					return '' !== $revision && self::approved( $entry, $revision );
				},
				10,
				2
			);
		}
		foreach ( self::ENTRIES as $entry => $label ) {
			add_filter(
				'npcink_' . $entry . '_public_site_info_allowed',
				static function ( $allowed, $home, $fields, $revision = '' ) use ( $entry ) {
					return true === $allowed || ( '' !== $revision && self::approved( $entry, $revision ) );
				},
				10,
				4
			);
		}
	}

	private static function scope_revision( string $entry ): string {
		if ( ! self::active( 'workspace' ) || ! class_exists( Smart_Ask_Projection::class ) || ! Profile::current() ) {
			return '';
		}
		if ( 'workspace_relations' === $entry && is_callable( array( 'Npcink_Cloud_Workspace_Batch', 'relations_allowed' ) )
			&& in_array( 'for_workspace', get_class_methods( Smart_Ask_Projection::class ), true ) ) {
			return Profile::revision( array( $entry => 'public_post_categories_tags_v1' ) );
		}
		if ( 'workspace_identifiers' !== $entry || ! is_callable( array( 'Npcink_Cloud_Workspace_Batch', 'identifier_tool' ) )
			|| ! is_callable( array( Smart_Ask_Projection::class, 'public_identifier_sources' ) )
			|| ! is_callable( array( 'Npcink_Cloud_WordPress_AI_Connector', 'is_model_available' ) ) ) {
			return '';
		}
		// A newly reviewed source or a wider query must not inherit a previous grant.
		$scope = array();
		foreach ( Smart_Ask_Projection::public_identifier_sources() as $source ) {
			$scope[ $source ] = Smart_Ask_Projection::policy( $source );
		}
		return $scope ? Profile::revision( array( $entry => $scope ) ) : '';
	}

	private static function active( string $entry ): bool {
		if ( 'development' !== wp_get_environment_type() || ! current_user_can( 'manage_options' ) || ! class_exists( Profile::class ) ) {
			return false;
		}
		if ( 'workspace' === $entry || isset( self::SCOPES[ $entry ] ) ) {
			return defined( 'NPCINK_WORKSPACE_READONLY_PILOT' ) && true === NPCINK_WORKSPACE_READONLY_PILOT;
		}
		return 'smart_ask' === $entry && Smart_Ask_Evidence::enabled() && class_exists( Smart_Ask_Projection::class ) && in_array( 'set_public_profile', get_class_methods( Smart_Ask_Projection::class ), true );
	}

	public static function sanitize( $input ): array {
		$approved = array();
		foreach ( self::ENTRIES as $entry => $label ) {
			if ( isset( $input[ $entry ] ) ) {
				$facts = self::active( $entry ) ? Profile::current() : array();
				if ( $facts && Profile::revision( $facts ) === $input[ $entry ] ) {
					$approved[ $entry ] = $input[ $entry ];
				} else {
					add_settings_error( self::OPTION, 'site_info_changed', __( 'Could not enable sharing. Review the current details and connection, then try again.', 'npcink-workflow-toolbox' ) );
					return array();
				}
			}
		}
		foreach ( self::SCOPES as $entry => $hook ) {
			if ( ! isset( $input[ $entry ] ) ) {
				continue;
			}
			$revision = self::scope_revision( $entry );
			if ( '' === $revision || $revision !== $input[ $entry ] ) {
				add_settings_error( self::OPTION, 'site_info_changed', __( 'Could not enable sharing. Review the current details and connection, then try again.', 'npcink-workflow-toolbox' ) );
				return array();
			}
			$approved[ $entry ] = $revision;
		}
		return $approved;
	}

	private static function approved( string $entry, string $revision ): bool {
		return self::active( $entry )
			&& $revision === ( get_option( self::OPTION, array() )[ $entry ] ?? null )
			&& $revision === ( self::current_grants()[ $entry ] ?? null );
	}

	public static function smart_revision(): string {
		if ( ! self::active( 'smart_ask' ) || empty( get_option( self::OPTION, array() )['smart_ask'] ) ) {
			return '';
		}
		$facts    = Profile::current();
		$revision = Profile::revision( $facts );
		return $facts && self::approved( 'smart_ask', $revision ) ? $revision : '';
	}

	public static function smart_profile( array $raw ): array {
		if ( ! is_string( $raw['home_url'] ?? null ) || '' === self::smart_revision() ) {
			return array();
		}
		$data = array(
			'home_url' => trailingslashit( $raw['home_url'] ),
			'language' => $raw['language'] ?? null,
		);
		foreach ( array(
			'name'        => 'name',
			'description' => 'tagline',
		) as $source => $key ) {
			if ( is_string( $raw[ $source ] ?? null ) ) {
				$data[ $key ] = wp_specialchars_decode( $raw[ $source ], ENT_QUOTES );
			}
		}
		// Toolkit v1 omits date/time formats; do not expand the underlying MCP response.
		$data += array_intersect_key( Profile::current(), array_flip( array( 'date_format', 'time_format' ) ) );
		return Profile::project( 'smart_ask', $data );
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$entries = array_filter( self::ENTRIES, array( self::class, 'active' ), ARRAY_FILTER_USE_KEY );
		$saved   = self::current_grants();
		$facts   = $entries ? Profile::current() : array();
		if ( ! $facts && ! $saved ) {
			return;
		}
		$revision    = $facts ? Profile::revision( $facts ) : '';
		$relations   = self::scope_revision( 'workspace_relations' );
		$identifiers = self::scope_revision( 'workspace_identifiers' );
		$current     = array_fill_keys( array_keys( $entries ), $revision ) + array(
			'workspace_relations'   => $relations,
			'workspace_identifiers' => $identifiers,
		);
		$paused      = array();
		foreach ( array(
			'workspace'             => __( 'Workspace site details', 'npcink-workflow-toolbox' ),
			'smart_ask'             => __( 'Smart Ask site details', 'npcink-workflow-toolbox' ),
			'workspace_relations'   => __( 'Workspace category and tag assignments', 'npcink-workflow-toolbox' ),
			'workspace_identifiers' => __( 'Workspace content type and taxonomy identifiers', 'npcink-workflow-toolbox' ),
		) as $entry => $label ) {
			if ( isset( $saved[ $entry ] ) && ( empty( $current[ $entry ] ) || $saved[ $entry ] !== $current[ $entry ] ) ) {
				$paused[] = $label;
			}
		}
		$labels = array(
			'name'        => __( 'Site Title', 'npcink-workflow-toolbox' ),
			'tagline'     => __( 'Tagline', 'npcink-workflow-toolbox' ),
			'language'    => __( 'Site Language', 'npcink-workflow-toolbox' ),
			'date_format' => __( 'Date Format', 'npcink-workflow-toolbox' ),
			'time_format' => __( 'Time Format', 'npcink-workflow-toolbox' ),
		);
		?>
		<form method="post" action="options.php" id="npcink-public-site-info">
			<?php settings_fields( self::OPTION ); ?>
			<h2><?php esc_html_e( 'Public site details', 'npcink-workflow-toolbox' ); ?></h2>
			<input type="hidden" name="<?php echo esc_attr( self::OPTION ); ?>[save]" value="1" />
			<?php if ( $paused ) : ?>
				<p><?php esc_html_e( 'Paused permissions:', 'npcink-workflow-toolbox' ); ?> <?php echo esc_html( implode( ', ', $paused ) ); ?></p>
				<p><?php esc_html_e( 'Other permissions still apply. Paused permissions resume automatically if the approved details, scope and connection match again. To revoke them permanently, leave them unchecked and save.', 'npcink-workflow-toolbox' ); ?></p>
			<?php endif; ?>
			<?php if ( $facts ) : ?>
				<ul>
					<?php foreach ( $facts as $field => $value ) : ?>
						<li><?php echo esc_html( $labels[ $field ] . ': ' . ( '' === $value ? '—' : $value ) ); ?></li>
					<?php endforeach; ?>
				</ul>
				<p><?php esc_html_e( 'Select only if this site and these details are public. Selected tools may send them to Npcink Cloud and its models on administrator requests. Leave a permission unchecked and save to revoke it.', 'npcink-workflow-toolbox' ); ?></p>
				<?php foreach ( $entries as $entry => $label ) : ?>
					<label><input type="checkbox" name="<?php echo esc_attr( self::OPTION . '[' . $entry . ']' ); ?>" value="<?php echo esc_attr( $revision ); ?>" <?php checked( $revision, $saved[ $entry ] ?? '' ); ?> /> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
				<?php if ( '' !== $relations ) : ?>
					<p><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION . '[workspace_relations]' ); ?>" value="<?php echo esc_attr( $relations ); ?>" <?php checked( $relations, $saved['workspace_relations'] ?? '' ); ?> /> <?php esc_html_e( 'Allow WordPress AI Workspace to send category and tag assignments and counts for current and future public, password-free posts to Npcink Cloud and its models on administrator requests. This does not grant body access.', 'npcink-workflow-toolbox' ); ?></label></p>
				<?php endif; ?>
				<?php if ( '' !== $identifiers ) : ?>
					<p><label><input type="checkbox" name="<?php echo esc_attr( self::OPTION . '[workspace_identifiers]' ); ?>" value="<?php echo esc_attr( $identifiers ); ?>" <?php checked( $identifiers, $saved['workspace_identifiers'] ?? '' ); ?> /> <?php esc_html_e( 'Allow WordPress AI Workspace to send public content type identifiers and public taxonomy identifiers for posts and pages to Npcink Cloud and its models on administrator requests. This does not include post assignments or content.', 'npcink-workflow-toolbox' ); ?></label></p>
				<?php endif; ?>
			<?php else : ?>
				<p><?php esc_html_e( 'Sharing is unavailable. Save to clear previous permissions.', 'npcink-workflow-toolbox' ); ?></p>
			<?php endif; ?>
			<?php submit_button( __( 'Save sharing permissions', 'npcink-workflow-toolbox' ), 'secondary' ); ?>
		</form>
		<?php
	}
}
