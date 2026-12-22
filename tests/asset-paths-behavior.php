<?php
/** Load the real resolver with both release files and development sources. */
define( 'ABSPATH', __DIR__ );
define( 'NPCINK_TOOLBOX_DIR', sys_get_temp_dir() . '/toolbox-assets-' . bin2hex( random_bytes( 8 ) ) . '/' );
require dirname( __DIR__ ) . '/includes/Toolbox_Asset_Paths.php';
function wp_get_environment_type() { return $GLOBALS['environment']; }
class AssetFixture {
	use Npcink_Toolbox\Toolbox_Asset_Paths;
	public static function resolve( $file ) {
		self::$resolved_asset_paths = array();
		return ( new self() )->asset_path( $file );
	}
}
if ( ! mkdir( NPCINK_TOOLBOX_DIR, 0700 ) ) exit( 1 );
try {
	foreach ( array( 'js', 'css' ) as $ext ) {
		$source = "admin.$ext";
		$min = "admin.min.$ext";
		touch( NPCINK_TOOLBOX_DIR . $min );
		$environment = 'development';
		if ( AssetFixture::resolve( $source ) !== $min ) throw new Exception( 'Missing source' );
		touch( NPCINK_TOOLBOX_DIR . $source );
		foreach ( array( 'development' => $source, 'local' => $source, 'production' => $min, 'staging' => $min ) as $environment => $expected ) {
			if ( AssetFixture::resolve( $source ) !== $expected ) throw new Exception( $environment );
		}
		unlink( NPCINK_TOOLBOX_DIR . $min );
		if ( AssetFixture::resolve( $source ) !== $source ) throw new Exception( 'Missing minified asset' );
	}
	define( 'SCRIPT_DEBUG', true );
	$environment = 'production';
	touch( NPCINK_TOOLBOX_DIR . $min );
	if ( AssetFixture::resolve( $source ) !== $source ) throw new Exception( 'Debug source' );
} finally {
	foreach ( glob( NPCINK_TOOLBOX_DIR . 'admin.*' ) as $path ) unlink( $path );
	rmdir( NPCINK_TOOLBOX_DIR );
}
echo "Toolbox asset environments passed.\n";
