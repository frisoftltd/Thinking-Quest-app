<?php
/**
 * Where evidence files are kept (0.3.6).
 *
 * - Folder: the constant TQ_PRIVATE_DIR when it is set in wp-config.php (best: a folder outside
 *   the web root, the only sure protection on nginx), otherwise wp-content/uploads/tq-private.
 * - Deny files in the folder: .htaccess (Apache), web.config (IIS), index.php.
 * - Files get random names (32 hex characters) in random two-letter subfolders, without an
 *   extension, so a name can be neither guessed nor run.
 * - Files are only ever sent by FileController, after the access check.
 * - check_protection() asks the site for a test file in the folder once (settings page): a
 *   folder that answers with the file is reported as NOT protected.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class FileStore {

	const FOLDER          = 'tq-private';
	const PROBE_FILE      = 'tq-protection-check.txt';
	const PROBE_TRANSIENT = 'tq_files_protection';

	const PROTECTED_YES  = 'protected';
	const PROTECTED_NO   = 'open';
	const PROTECTED_SKIP = 'outside';
	const PROTECTED_FAIL = 'unknown';

	/**
	 * Absolute folder path, without a trailing slash.
	 *
	 * @return string
	 */
	public function base_dir() {
		if ( defined( 'TQ_PRIVATE_DIR' ) && is_string( TQ_PRIVATE_DIR ) && '' !== TQ_PRIVATE_DIR ) {
			return untrailingslashit( wp_normalize_path( TQ_PRIVATE_DIR ) );
		}
		$uploads = wp_upload_dir( null, false );
		return untrailingslashit( wp_normalize_path( $uploads['basedir'] ) ) . '/' . self::FOLDER;
	}

	/**
	 * The folder's web address when it sits in the uploads folder (for the protection check).
	 *
	 * @return string Empty when the folder is set by TQ_PRIVATE_DIR.
	 */
	public function base_url() {
		if ( defined( 'TQ_PRIVATE_DIR' ) && is_string( TQ_PRIVATE_DIR ) && '' !== TQ_PRIVATE_DIR ) {
			return '';
		}
		$uploads = wp_upload_dir( null, false );
		return untrailingslashit( $uploads['baseurl'] ) . '/' . self::FOLDER;
	}

	/**
	 * Creates the folder and its deny files when missing.
	 *
	 * @return bool
	 */
	public function ensure() {
		$dir = $this->base_dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			return false;
		}
		$files = array(
			'.htaccess'  => "# Tangnest Thinking Quest: evidence files are sent only by the plugin.\n"
				. "Options -Indexes\n"
				. "<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n"
				. "<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n",
			'web.config' => "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n\t<system.webServer>\n"
				. "\t\t<authorization>\n\t\t\t<deny users=\"*\" />\n\t\t</authorization>\n"
				. "\t\t<security>\n\t\t\t<authorization>\n\t\t\t\t<remove users=\"*\" roles=\"\" verbs=\"\" />\n"
				. "\t\t\t\t<add accessType=\"Deny\" users=\"*\" />\n\t\t\t</authorization>\n\t\t</security>\n"
				. "\t</system.webServer>\n</configuration>\n",
			'index.php'  => "<?php\n// Silence is golden.\n",
		);
		foreach ( $files as $name => $body ) {
			$path = $dir . '/' . $name;
			if ( ! file_exists( $path ) && false === file_put_contents( $path, $body ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				return false;
			}
		}
		return true;
	}

	/**
	 * Moves an uploaded file into the folder under a new random name.
	 *
	 * @param string $tmp_path PHP's temporary upload path.
	 * @return string|null Stored name ("ab/0123…") or null when it could not be stored.
	 */
	public function put( $tmp_path ) {
		if ( ! $this->ensure() ) {
			return null;
		}
		for ( $try = 0; $try < 3; $try++ ) {
			$hex    = bin2hex( random_bytes( 16 ) );
			$stored = substr( $hex, 0, 2 ) . '/' . $hex;
			$path   = $this->base_dir() . '/' . $stored;
			if ( file_exists( $path ) ) {
				continue;
			}
			$sub = dirname( $path );
			if ( ! wp_mkdir_p( $sub ) ) {
				return null;
			}
			if ( ! file_exists( $sub . '/index.php' ) ) {
				file_put_contents( $sub . '/index.php', "<?php\n// Silence is golden.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			}
			$moved = is_uploaded_file( $tmp_path ) ? move_uploaded_file( $tmp_path, $path ) : false;
			if ( ! $moved ) {
				return null;
			}
			@chmod( $path, 0640 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- not every host allows it.
			return $stored;
		}
		return null;
	}

	/**
	 * Absolute path of a stored file, or null for a name that is not one of ours.
	 *
	 * @param string $stored Stored name.
	 * @return string|null
	 */
	public function path( $stored ) {
		if ( ! self::valid_name( $stored ) ) {
			return null;
		}
		return $this->base_dir() . '/' . $stored;
	}

	/**
	 * @param string $stored Stored name.
	 * @return bool
	 */
	public static function valid_name( $stored ) {
		return 1 === preg_match( '#^([a-f0-9]{2})/\1[a-f0-9]{30}$#', (string) $stored );
	}

	/**
	 * Deletes a stored file (nothing happens for a name that is not one of ours).
	 *
	 * @param string $stored Stored name.
	 */
	public function delete( $stored ) {
		$path = $this->path( $stored );
		if ( $path && is_file( $path ) ) {
			wp_delete_file( $path );
		}
	}

	/**
	 * Is the folder protected from direct web access? Asks the site once for a test file and
	 * keeps the answer for 12 hours.
	 *
	 * @param bool $fresh Ask again now.
	 * @return string One of the PROTECTED_ constants.
	 */
	public function check_protection( $fresh = false ) {
		if ( ! $fresh ) {
			$cached = get_transient( self::PROBE_TRANSIENT );
			if ( is_string( $cached ) && '' !== $cached ) {
				return $cached;
			}
		}
		$url = $this->base_url();
		if ( '' === $url ) {
			$result = self::PROTECTED_SKIP;
		} elseif ( ! $this->ensure() ) {
			$result = self::PROTECTED_FAIL;
		} else {
			$token = bin2hex( random_bytes( 12 ) );
			$path  = $this->base_dir() . '/' . self::PROBE_FILE;
			if ( false === file_put_contents( $path, $token ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
				$result = self::PROTECTED_FAIL;
			} else {
				$response = wp_remote_get(
					$url . '/' . self::PROBE_FILE,
					array(
						'timeout'     => 5,
						'redirection' => 0,
					)
				);
				wp_delete_file( $path );
				if ( is_wp_error( $response ) ) {
					$result = self::PROTECTED_FAIL;
				} else {
					$open   = 200 === (int) wp_remote_retrieve_response_code( $response ) && false !== strpos( (string) wp_remote_retrieve_body( $response ), $token );
					$result = $open ? self::PROTECTED_NO : self::PROTECTED_YES;
				}
			}
		}
		set_transient( self::PROBE_TRANSIENT, $result, 12 * HOUR_IN_SECONDS );
		return $result;
	}
}
