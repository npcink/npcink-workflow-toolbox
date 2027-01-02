<?php
/**
 * Post editor entrypoint for fixed content-support flows.
 *
 * @package Npcink_Toolbox
 */

namespace Npcink_Toolbox;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/Toolbox_Asset_Paths.php';

final class Editor_Content_Support {

	use Toolbox_Asset_Paths;

	private Settings $settings;

	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	public function register_hooks(): void {
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue' ) );
	}

	public function enqueue(): void {
		if ( ! Rest_Controller::user_can_use_editor_support() ) {
			return;
		}
		if ( ! $this->is_supported_editor_post_type() ) {
			return;
		}

		$style_path  = $this->asset_path( 'assets/editor-content-support.css' );
		$script_path = $this->asset_path( 'assets/editor-content-support.js' );

		wp_enqueue_style(
			'npcink-toolbox-editor-content-support',
			NPCINK_TOOLBOX_URL . $style_path,
			array(),
			$this->asset_version( $style_path )
		);

		$format_path          = $this->asset_path( 'assets/editor-content-format.js' );
		$text_utils_path      = $this->asset_path( 'assets/editor-content-support/text-utils.js' );
		$internal_links_path  = $this->asset_path( 'assets/editor-content-support/internal-links.js' );
		$audio_part_path      = $this->asset_path( 'assets/editor-content-support/audio-preferences.js' );
		$related_reading_path = $this->asset_path( 'assets/editor-content-support/related-reading.js' );

		wp_enqueue_script(
			'npcink-toolbox-editor-content-format',
			NPCINK_TOOLBOX_URL . $format_path,
			array( 'wp-api-fetch', 'wp-blocks', 'wp-components', 'wp-data', 'wp-editor', 'wp-element', 'wp-block-editor', 'wp-i18n', 'wp-rich-text' ),
			$this->asset_version( $format_path ),
			true
		);
		wp_set_script_translations(
			'npcink-toolbox-editor-content-format',
			'npcink-workflow-toolbox',
			NPCINK_TOOLBOX_DIR . 'languages'
		);

		wp_enqueue_script(
			'npcink-toolbox-editor-content-support-text-utils',
			NPCINK_TOOLBOX_URL . $text_utils_path,
			array(),
			$this->asset_version( $text_utils_path ),
			true
		);

		wp_enqueue_script(
			'npcink-toolbox-editor-content-support-internal-links',
			NPCINK_TOOLBOX_URL . $internal_links_path,
			array( 'npcink-toolbox-editor-content-support-text-utils' ),
			$this->asset_version( $internal_links_path ),
			true
		);

		wp_enqueue_script(
			'npcink-toolbox-editor-content-support-related-reading',
			NPCINK_TOOLBOX_URL . $related_reading_path,
			array( 'npcink-toolbox-editor-content-support-internal-links' ),
			$this->asset_version( $related_reading_path ),
			true
		);

		wp_enqueue_script(
			'npcink-toolbox-editor-content-support-audio',
			NPCINK_TOOLBOX_URL . $audio_part_path,
			array( 'wp-i18n', 'wp-element', 'wp-components' ),
			$this->asset_version( $audio_part_path ),
			true
		);
		wp_set_script_translations(
			'npcink-toolbox-editor-content-support-audio',
			'npcink-workflow-toolbox',
			NPCINK_TOOLBOX_DIR . 'languages'
		);

		$writing_pack_dependencies = array();
		if ( ! Settings::cloud_feature_paused( 'source_drafting' ) ) {
			$writing_pack_path = $this->asset_path( 'assets/editor-content-support/writing-pack.js' );
			wp_enqueue_script(
				'npcink-toolbox-editor-content-support-writing-pack',
				NPCINK_TOOLBOX_URL . $writing_pack_path,
				array(),
				$this->asset_version( $writing_pack_path ),
				true
			);
			wp_set_script_translations(
				'npcink-toolbox-editor-content-support-writing-pack',
				'npcink-workflow-toolbox',
				NPCINK_TOOLBOX_DIR . 'languages'
			);
			$writing_pack_dependencies[] = 'npcink-toolbox-editor-content-support-writing-pack';
		}

		$credential_path = $this->asset_path( 'assets/article-credential-editor.js' );
		wp_enqueue_script(
			'npcink-toolbox-credential-editor',
			NPCINK_TOOLBOX_URL . $credential_path,
			array( 'wp-block-editor', 'wp-components', 'wp-data', 'wp-editor', 'wp-element', 'wp-i18n', 'wp-plugins', 'wp-rich-text' ),
			$this->asset_version( $credential_path ),
			true
		);
		wp_set_script_translations( 'npcink-toolbox-credential-editor', 'npcink-workflow-toolbox', NPCINK_TOOLBOX_DIR . 'languages' );
		wp_localize_script(
			'npcink-toolbox-credential-editor',
			'NpcinkArticleCredentialRules',
			array(
				'maxBytes' => Article_Credential_Rules::MAX_BYTES,
				'rules'    => Article_Credential_Rules::definitions(),
			)
		);

		wp_enqueue_script(
			'npcink-toolbox-editor-content-support',
			NPCINK_TOOLBOX_URL . $script_path,
			array_merge( array( 'npcink-toolbox-credential-editor', 'npcink-toolbox-editor-content-format', 'npcink-toolbox-editor-content-support-internal-links', 'npcink-toolbox-editor-content-support-related-reading', 'npcink-toolbox-editor-content-support-audio', 'wp-api-fetch', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-core-data', 'wp-data', 'wp-edit-post', 'wp-editor', 'wp-element', 'wp-hooks', 'wp-i18n', 'wp-plugins', 'wp-rich-text' ), $writing_pack_dependencies ),
			$this->asset_version( $script_path ),
			true
		);
		wp_set_script_translations(
			'npcink-toolbox-editor-content-support',
			'npcink-workflow-toolbox',
			NPCINK_TOOLBOX_DIR . 'languages'
		);

		$site_model = Editor_Site_Model::selection();
		wp_localize_script(
			'npcink-toolbox-editor-content-support',
			'NpcinkToolboxEditorSupport',
			array(
				'restUrl'                    => esc_url_raw( rest_url( Plugin::REST_NAMESPACE ) ),
				'coreRestUrl'                => esc_url_raw( rest_url( 'npcink-governance-core/v1' ) ),
				'adapterRestUrl'             => esc_url_raw( rest_url( 'npcink-openclaw-adapter/v1' ) ),
				'nonce'                      => wp_create_nonce( 'wp_rest' ),
				'adminUrl'                   => esc_url_raw( admin_url( 'admin.php?page=npcink-toolbox&toolbox_tab=tools' ) ),
				'canSearchSiteMedia'         => Provider_Image_Source_Service::can_search_site_media( $this->settings ),
				'cloudAddonSiteKnowledgeUrl' => esc_url_raw( admin_url( 'admin.php?page=npcink-cloud-addon&tab=site_knowledge' ) ),
				'coreAdminUrl'               => esc_url_raw( admin_url( 'admin.php?page=npcink-governance-core' ) ),
				'sourceDraftingAvailable'    => ! Settings::cloud_feature_paused( 'source_drafting' ),
				'siteModel'                  => $site_model,
				'editorServiceNotice'        => $site_model && 'disabled' !== $site_model
					/* translators: %s: site AI provider ID. */
					? sprintf( __( 'Related reading, formatting and FAQ use %s. Titles or body text may be sent to this service. Charges may apply.', 'npcink-workflow-toolbox' ), explode( '/', $site_model, 2 )[0] )
					: __( 'Ask the administrator to configure the editor AI service in Toolbox content preferences.', 'npcink-workflow-toolbox' ),
				'hostedEditor'               => Settings::has_hosted_editor() ? '1' : '0',
				'codeFormatPilot'            => Editor_Code_Format::enabled() ? '1' : '0',
				'canSubmitMetadataHandoff'   => current_user_can( Rest_Controller::default_capability_for_scope( 'cap.toolbox.workflow_suggest' ) ),
				'showRuntimeDiagnostics'     => $this->show_runtime_diagnostics(),
				'locale'                     => function_exists( 'determine_locale' ) ? determine_locale() : get_locale(),
			)
		);
	}

	private function show_runtime_diagnostics(): bool {
		return $this->settings->raw_responses_enabled();
	}

	/**
	 * The content-support sidebar ships for article-editing post types only;
	 * hosts can extend the allowlist (for example custom article post types)
	 * through this filter. Screens without a post type (widgets, site editor)
	 * never load the bundle.
	 */
	private function is_supported_editor_post_type(): bool {
		$screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$post_type = ( $screen && ! empty( $screen->post_type ) ) ? sanitize_key( (string) $screen->post_type ) : '';
		if ( '' === $post_type ) {
			return false;
		}

		$supported = apply_filters( 'npcink_toolbox_editor_supported_post_types', array( 'post', 'page' ) );
		$supported = array_map( 'sanitize_key', array_map( 'strval', (array) $supported ) );
		return in_array( $post_type, $supported, true );
	}
}
