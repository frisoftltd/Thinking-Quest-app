<?php
/**
 * Plugin Name:       Tangnest Thinking Quest
 * Plugin URI:        https://github.com/frisoftltd/Thinking-Quest-app
 * Description:       Thinking Quest learning activities for Tutor LMS.
 * Version:           0.13.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Tangnest
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       tangnest-thinking-quest
 * Domain Path:       /languages
 */

namespace Tangnest\ThinkingQuest;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'TQ_VERSION', '0.13.0' );
define( 'TQ_GITHUB_REPO', 'frisoftltd/Thinking-Quest-app' );
define( 'TQ_PLUGIN_FILE', __FILE__ );
define( 'TQ_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'TQ_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'TQ_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Composer autoloader when present, otherwise a small PSR-4 loader for src/.
if ( file_exists( TQ_PLUGIN_DIR . 'vendor/autoload.php' ) ) {
	require_once TQ_PLUGIN_DIR . 'vendor/autoload.php';
} else {
	spl_autoload_register(
		static function ( $class ) {
			$prefix = __NAMESPACE__ . '\\';
			if ( strpos( $class, $prefix ) !== 0 ) {
				return;
			}
			$relative = substr( $class, strlen( $prefix ) );
			$file     = TQ_PLUGIN_DIR . 'src/' . str_replace( '\\', '/', $relative ) . '.php';
			if ( is_readable( $file ) ) {
				require_once $file;
			}
		}
	);
}

if ( is_admin() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	( new Update\GitHubUpdater( TQ_PLUGIN_FILE, TQ_GITHUB_REPO, TQ_VERSION ) )->register();
}

// Activation runs the same Migrator that also runs on load (Update Now skips activation).
register_activation_hook( __FILE__, array( Plugin::class, 'activate' ) );

// Pages, shortcodes and REST need the plugin on every request.
add_action( 'plugins_loaded', array( Plugin::class, 'boot' ) );
