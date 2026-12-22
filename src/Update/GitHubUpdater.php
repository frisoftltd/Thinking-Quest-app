<?php
/**
 * Updates the plugin from GitHub releases.
 *
 * Only the .zip asset attached to the latest full release is used as the
 * package; GitHub's source-code zip is never offered.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Update;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class GitHubUpdater {

	const SLUG         = 'tangnest-thinking-quest';
	const CACHE_KEY    = 'tq_github_release';
	const ERROR_KEY    = 'tq_github_error';
	const CACHE_TTL    = 6 * HOUR_IN_SECONDS;
	const ERROR_TTL    = 15 * MINUTE_IN_SECONDS;
	const CHECK_ACTION = 'tq_check_updates';
	const NOTICE_ARG   = 'tq_checked';
	const LOG_PREFIX   = '[Tangnest Thinking Quest] ';

	/** @var string Absolute path of the main plugin file. */
	private $file;

	/** @var string Plugin basename, e.g. tangnest-thinking-quest/tangnest-thinking-quest.php. */
	private $basename;

	/** @var string owner/repo. */
	private $repo;

	/** @var string Installed version. */
	private $version;

	/** @var array|null|false Release fetched during this request (false = not fetched yet). */
	private $memo = false;

	public function __construct( $file, $repo, $version ) {
		$this->file     = $file;
		$this->basename = plugin_basename( $file );
		$this->repo     = $repo;
		$this->version  = $version;
	}

	public function register() {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'inject_update' ) );
		add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( $this, 'fix_source_folder' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( $this, 'after_update' ), 10, 2 );

		add_filter( 'plugin_action_links_' . $this->basename, array( $this, 'action_links' ) );
		add_filter( 'network_admin_plugin_action_links_' . $this->basename, array( $this, 'action_links' ) );
		add_action( 'admin_post_' . self::CHECK_ACTION, array( $this, 'handle_check' ) );
		add_action( 'admin_notices', array( $this, 'check_notice' ) );
		add_action( 'network_admin_notices', array( $this, 'check_notice' ) );
	}

	/* ------------------------------------------------------------------
	 * Release data
	 * ------------------------------------------------------------------ */

	/**
	 * Latest release, or null when unavailable.
	 *
	 * @return array|null { version, tag, package, url, notes, published }
	 */
	private function get_release() {
		if ( false !== $this->memo ) {
			return $this->memo;
		}

		$cached = get_site_transient( self::CACHE_KEY );
		if ( is_array( $cached ) && ! empty( $cached['package'] ) ) {
			$this->memo = $cached;
			return $cached;
		}

		// A recent error: wait before asking GitHub again.
		if ( get_site_transient( self::ERROR_KEY ) ) {
			$this->memo = null;
			return null;
		}

		$this->memo = $this->fetch_release();
		return $this->memo;
	}

	/**
	 * @return array|null
	 */
	private function fetch_release() {
		$url      = 'https://api.github.com/repos/' . $this->repo . '/releases/latest';
		$response = wp_remote_get(
			$url,
			array(
				'timeout' => 15,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'TangnestThinkingQuest/' . $this->version . '; ' . home_url( '/' ),
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $this->fail( 'GitHub request failed: ' . $response->get_error_message() );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			$reason = 404 === $code ? ' (no published release yet, or repository not found)' : '';
			return $this->fail( 'GitHub returned HTTP ' . $code . $reason . ' for ' . $url );
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['tag_name'] ) ) {
			return $this->fail( 'GitHub returned an unreadable release answer.' );
		}

		$release = array(
			'version'   => ltrim( (string) $data['tag_name'], 'vV' ),
			'tag'       => (string) $data['tag_name'],
			'package'   => $this->find_zip_asset( isset( $data['assets'] ) ? $data['assets'] : array() ),
			'url'       => isset( $data['html_url'] ) ? (string) $data['html_url'] : 'https://github.com/' . $this->repo,
			'notes'     => isset( $data['body'] ) ? (string) $data['body'] : '',
			'published' => isset( $data['published_at'] ) ? (string) $data['published_at'] : '',
		);

		// Do not cache a release whose zip is not attached yet (the workflow may still be running).
		if ( '' !== $release['package'] ) {
			set_site_transient( self::CACHE_KEY, $release, self::CACHE_TTL );
		}

		return $release;
	}

	/**
	 * URL of the release's .zip asset; prefers <slug>.zip. Empty string when none.
	 *
	 * @param array $assets Release assets from the GitHub API.
	 * @return string
	 */
	private function find_zip_asset( $assets ) {
		$fallback = '';
		foreach ( (array) $assets as $asset ) {
			if ( empty( $asset['name'] ) || empty( $asset['browser_download_url'] ) ) {
				continue;
			}
			if ( '.zip' !== strtolower( substr( $asset['name'], -4 ) ) ) {
				continue;
			}
			if ( self::SLUG . '.zip' === $asset['name'] ) {
				return (string) $asset['browser_download_url'];
			}
			if ( '' === $fallback ) {
				$fallback = (string) $asset['browser_download_url'];
			}
		}
		return $fallback;
	}

	/**
	 * Log an API error and pause requests for ERROR_TTL.
	 *
	 * @param string $message Error message.
	 * @return null
	 */
	private function fail( $message ) {
		error_log( self::LOG_PREFIX . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		set_site_transient( self::ERROR_KEY, time(), self::ERROR_TTL );
		return null;
	}

	/**
	 * @param array|null $release Release data.
	 * @return bool
	 */
	private function is_newer( $release ) {
		return is_array( $release )
			&& '' !== $release['package']
			&& version_compare( $release['version'], $this->version, '>' );
	}

	/* ------------------------------------------------------------------
	 * WordPress update hooks
	 * ------------------------------------------------------------------ */

	/**
	 * Adds this plugin to the update_plugins transient when a newer release exists.
	 *
	 * @param mixed $transient update_plugins transient value.
	 * @return mixed
	 */
	public function inject_update( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$release = $this->get_release();
		$item    = (object) array(
			'id'           => 'github.com/' . $this->repo,
			'slug'         => self::SLUG,
			'plugin'       => $this->basename,
			'new_version'  => is_array( $release ) ? $release['version'] : $this->version,
			'url'          => is_array( $release ) ? $release['url'] : 'https://github.com/' . $this->repo,
			'package'      => '',
			'requires_php' => '7.4',
			'icons'        => array(),
			'banners'      => array(),
		);

		if ( $this->is_newer( $release ) ) {
			$item->package = $release['package'];
			if ( ! isset( $transient->response ) || ! is_array( $transient->response ) ) {
				$transient->response = array();
			}
			$transient->response[ $this->basename ] = $item;
			unset( $transient->no_update[ $this->basename ] );
		} else {
			unset( $transient->response[ $this->basename ] );
			$item->new_version = $this->version;
			if ( ! isset( $transient->no_update ) || ! is_array( $transient->no_update ) ) {
				$transient->no_update = array();
			}
			$transient->no_update[ $this->basename ] = $item;
		}

		return $transient;
	}

	/**
	 * Fills the View details window. Responds only to plugin_information for our slug.
	 *
	 * @param false|object|array $result Default result.
	 * @param string             $action API action.
	 * @param object             $args   Request arguments.
	 * @return false|object|array|\WP_Error
	 */
	public function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! is_object( $args ) || empty( $args->slug ) || self::SLUG !== $args->slug ) {
			return $result;
		}

		$release = $this->get_release();
		if ( ! is_array( $release ) ) {
			return new \WP_Error( 'tq_no_release', __( 'Release details are not available right now. Please try again later.', 'tangnest-thinking-quest' ) );
		}

		$notes = '' !== trim( $release['notes'] )
			? wpautop( esc_html( $release['notes'] ) )
			: '<p>' . esc_html__( 'No release notes.', 'tangnest-thinking-quest' ) . '</p>';

		return (object) array(
			'name'          => 'Tangnest Thinking Quest',
			'slug'          => self::SLUG,
			'version'       => $release['version'],
			'author'        => 'Tangnest',
			'homepage'      => 'https://github.com/' . $this->repo,
			'requires'      => '6.0',
			'requires_php'  => '7.4',
			'last_updated'  => $release['published'],
			'download_link' => $release['package'],
			'sections'      => array(
				'description' => '<p>' . esc_html__( 'Thinking Quest learning activities for Tutor LMS.', 'tangnest-thinking-quest' ) . '</p>',
				'changelog'   => '<h4>' . esc_html( $release['tag'] ) . '</h4>' . $notes,
			),
		);
	}

	/**
	 * Makes sure the unpacked folder is named tangnest-thinking-quest, for this plugin only.
	 *
	 * @param string|\WP_Error $source        Unpacked source folder.
	 * @param string           $remote_source Parent folder of $source.
	 * @param \WP_Upgrader     $upgrader      Upgrader instance.
	 * @param array            $hook_extra    Extra arguments.
	 * @return string|\WP_Error
	 */
	public function fix_source_folder( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		global $wp_filesystem;

		if ( is_wp_error( $source ) || empty( $hook_extra['plugin'] ) || $this->basename !== $hook_extra['plugin'] ) {
			return $source;
		}
		if ( ! $wp_filesystem ) {
			return $source;
		}

		$main_file = basename( $this->file );
		if ( ! $wp_filesystem->exists( trailingslashit( $source ) . $main_file ) ) {
			return new \WP_Error( 'tq_bad_package', __( 'The update package does not contain the Tangnest Thinking Quest plugin.', 'tangnest-thinking-quest' ) );
		}

		$desired = trailingslashit( $remote_source ) . self::SLUG;
		if ( untrailingslashit( $source ) === $desired ) {
			return $source;
		}

		if ( $wp_filesystem->move( untrailingslashit( $source ), $desired, true ) ) {
			return trailingslashit( $desired );
		}

		return new \WP_Error( 'tq_rename_failed', __( 'Could not rename the update folder to tangnest-thinking-quest.', 'tangnest-thinking-quest' ) );
	}

	/**
	 * Resets OPcache after this plugin was updated.
	 *
	 * @param \WP_Upgrader $upgrader Upgrader instance.
	 * @param array        $options  Update details.
	 */
	public function after_update( $upgrader, $options ) {
		if ( empty( $options['type'] ) || 'plugin' !== $options['type'] || empty( $options['action'] ) || 'update' !== $options['action'] ) {
			return;
		}

		$plugins = array();
		if ( ! empty( $options['plugins'] ) ) {
			$plugins = (array) $options['plugins'];
		} elseif ( ! empty( $options['plugin'] ) ) {
			$plugins = array( $options['plugin'] );
		}
		if ( ! in_array( $this->basename, $plugins, true ) ) {
			return;
		}

		delete_site_transient( self::CACHE_KEY );
		if ( function_exists( 'opcache_reset' ) ) {
			@opcache_reset(); // phpcs:ignore WordPress.PHP.NoSilencedErrors -- may be restricted by opcache.restrict_api.
		}
	}

	/* ------------------------------------------------------------------
	 * Check for Updates link
	 * ------------------------------------------------------------------ */

	/**
	 * @param array $links Plugin row action links.
	 * @return array
	 */
	public function action_links( $links ) {
		if ( ! current_user_can( 'update_plugins' ) ) {
			return $links;
		}
		$url     = wp_nonce_url( admin_url( 'admin-post.php?action=' . self::CHECK_ACTION ), self::CHECK_ACTION );
		$links[] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Check for Updates', 'tangnest-thinking-quest' ) . '</a>';
		return $links;
	}

	public function handle_check() {
		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You are not allowed to update plugins.', 'tangnest-thinking-quest' ), 403 );
		}
		check_admin_referer( self::CHECK_ACTION );

		delete_site_transient( self::CACHE_KEY );
		delete_site_transient( self::ERROR_KEY );
		delete_site_transient( 'update_plugins' );
		$this->memo = false;

		if ( function_exists( 'wp_update_plugins' ) ) {
			wp_update_plugins();
		}

		$updates = get_site_transient( 'update_plugins' );
		if ( get_site_transient( self::ERROR_KEY ) ) {
			$status = 'error';
		} elseif ( is_object( $updates ) && isset( $updates->response[ $this->basename ] ) ) {
			$status = 'update';
		} else {
			$status = 'none';
		}

		$plugins_url = is_multisite() ? network_admin_url( 'plugins.php' ) : admin_url( 'plugins.php' );
		wp_safe_redirect( add_query_arg( self::NOTICE_ARG, $status, $plugins_url ) );
		exit;
	}

	public function check_notice() {
		if ( empty( $_GET[ self::NOTICE_ARG ] ) || ! current_user_can( 'update_plugins' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 0 !== strpos( $screen->id, 'plugins' ) ) {
			return;
		}

		$status = sanitize_key( wp_unslash( $_GET[ self::NOTICE_ARG ] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'error' === $status ) {
			$class   = 'notice-warning';
			$message = __( 'Tangnest Thinking Quest: update check done, but GitHub could not be reached. Details are in the PHP error log. The next try is in 15 minutes.', 'tangnest-thinking-quest' );
		} elseif ( 'update' === $status ) {
			$class   = 'notice-success';
			$message = __( 'Tangnest Thinking Quest: update check done. A new version is available.', 'tangnest-thinking-quest' );
		} else {
			$class   = 'notice-success';
			$message = __( 'Tangnest Thinking Quest: update check done. You have the latest version.', 'tangnest-thinking-quest' );
		}

		printf( '<div class="notice %1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
	}
}
