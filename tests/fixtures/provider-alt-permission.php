<?php
/** Isolate ALT permission from other provider fixtures in this process. */
namespace Npcink_Toolbox;

function current_user_can( $capability, ...$args ): bool {
	if ( 'upload_files' === $capability ) {
		return ! empty( $GLOBALS['can_review_alt'] );
	}
	return function_exists( 'current_user_can' ) && \current_user_can( $capability, ...$args );
}
