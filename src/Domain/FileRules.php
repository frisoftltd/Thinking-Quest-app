<?php
/**
 * Which evidence files are accepted (0.3.6). Plain PHP, no WordPress calls, so it can be unit
 * tested. The server decides from the file's name and its bytes; the browser's claimed type is
 * never used.
 *
 * - VEXcode VR projects: .vrblocks (Blocks) and .vrpython (Python). Any UTF-8 text without NUL
 *   bytes (VEX does not publish the format). Safari may save them as .vrblocks.txt or
 *   .vrpython.txt: accepted and stored with the right extension.
 * - Screenshots: .png (PNG signature) and .jpg / .jpeg (JPEG signature). Kept as uploaded.
 * - At most 5 MB, at least 1 byte.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class FileRules {

	const MAX_BYTES = 5242880; // 5 MB.

	/** Longest stored file name, in characters. */
	const MAX_NAME = 120;

	const ERROR_EMPTY = 'empty';
	const ERROR_SIZE  = 'size';
	const ERROR_TYPE  = 'type';

	const KIND_PROJECT = 'project';
	const KIND_IMAGE   = 'image';

	/** @var array<string, array{kind: string, mime: string}> Extension => what it is. */
	const TYPES = array(
		'vrblocks' => array(
			'kind' => self::KIND_PROJECT,
			'mime' => 'application/octet-stream',
		),
		'vrpython' => array(
			'kind' => self::KIND_PROJECT,
			'mime' => 'application/octet-stream',
		),
		'png'      => array(
			'kind' => self::KIND_IMAGE,
			'mime' => 'image/png',
		),
		'jpg'      => array(
			'kind' => self::KIND_IMAGE,
			'mime' => 'image/jpeg',
		),
		'jpeg'     => array(
			'kind' => self::KIND_IMAGE,
			'mime' => 'image/jpeg',
		),
		'webp'     => array( // 0.6.0
			'kind' => self::KIND_IMAGE,
			'mime' => 'image/webp',
		),
	);

	/** The file picker's accept list. */
	const ACCEPT = '.vrblocks,.vrpython,.png,.jpg,.jpeg,.webp,.txt';

	/**
	 * Cleans an uploaded file name and finds its type.
	 * "My Route.vrblocks.txt" -> name "My Route.vrblocks", extension "vrblocks".
	 *
	 * @param string $name File name sent by the browser.
	 * @return array{name: string, ext: string}|null Null when the type is not accepted.
	 */
	public static function normalise_name( $name ) {
		$name = (string) $name;
		// Keep only the last part of a path, drop control characters and trim.
		$name = preg_replace( '#^.*[\\\\/]#', '', $name );
		$name = preg_replace( '/[\x00-\x1F\x7F]/', '', (string) $name );
		$name = trim( (string) $name, " .\t" );
		if ( '' === $name || ! preg_match( '//u', $name ) ) {
			return null;
		}
		$lower = strtolower( $name );
		// Safari's "project.vrblocks.txt": store it with the project extension.
		if ( preg_match( '/\.(vrblocks|vrpython)\.txt$/', $lower ) ) {
			$name  = substr( $name, 0, -4 );
			$lower = substr( $lower, 0, -4 );
		}
		$dot = strrpos( $lower, '.' );
		if ( false === $dot ) {
			return null;
		}
		$ext  = substr( $lower, $dot + 1 );
		$base = substr( $name, 0, $dot );
		if ( ! isset( self::TYPES[ $ext ] ) ) {
			return null;
		}
		$base = trim( (string) preg_replace( '/[<>:"|?*]+/', '', $base ) );
		if ( '' === $base ) {
			$base = 'evidence';
		}
		$room = self::MAX_NAME - strlen( $ext ) - 1;
		if ( function_exists( 'mb_substr' ) ) {
			$base = mb_substr( $base, 0, $room, 'UTF-8' );
		} else {
			$base = substr( $base, 0, $room );
		}
		return array(
			'name' => $base . '.' . $ext,
			'ext'  => $ext,
		);
	}

	/**
	 * Checks a file.
	 *
	 * @param string      $name    File name sent by the browser.
	 * @param int         $size    Size in bytes.
	 * @param string|null $content The file's bytes (null when the size is already too big).
	 * @return array{ok: bool, error: string, name: string, ext: string, kind: string, mime: string}
	 */
	public static function check( $name, $size, $content ) {
		$out  = array(
			'ok'    => false,
			'error' => '',
			'name'  => '',
			'ext'   => '',
			'kind'  => '',
			'mime'  => '',
		);
		$size = (int) $size;
		if ( $size <= 0 ) {
			$out['error'] = self::ERROR_EMPTY;
			return $out;
		}
		if ( $size > self::MAX_BYTES ) {
			$out['error'] = self::ERROR_SIZE;
			return $out;
		}
		$clean = self::normalise_name( $name );
		if ( null === $clean || ! is_string( $content ) || strlen( $content ) !== $size ) {
			$out['error'] = self::ERROR_TYPE;
			return $out;
		}
		$type = self::TYPES[ $clean['ext'] ];
		if ( ! self::content_matches( $type['kind'], $clean['ext'], $content ) ) {
			$out['error'] = self::ERROR_TYPE;
			return $out;
		}
		$out['ok']   = true;
		$out['name'] = $clean['name'];
		$out['ext']  = $clean['ext'];
		$out['kind'] = $type['kind'];
		$out['mime'] = $type['mime'];
		return $out;
	}

	/**
	 * Do the bytes match the extension?
	 *
	 * @param string $kind    KIND_ constant.
	 * @param string $ext     Extension.
	 * @param string $content Bytes.
	 * @return bool
	 */
	public static function content_matches( $kind, $ext, $content ) {
		if ( self::KIND_PROJECT === $kind ) {
			return false === strpos( $content, "\0" ) && 1 === preg_match( '//u', $content );
		}
		if ( 'png' === $ext ) {
			return 0 === strncmp( $content, "\x89PNG\r\n\x1A\n", 8 );
		}
		if ( 'webp' === $ext ) {
			return strlen( $content ) >= 12 && 0 === strncmp( $content, 'RIFF', 4 ) && 'WEBP' === substr( $content, 8, 4 ); // 0.6.0
		}
		return 0 === strncmp( $content, "\xFF\xD8\xFF", 3 ); // jpg, jpeg.
	}
}
