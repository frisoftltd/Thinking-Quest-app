<?php
/**
 * 0.3.1: the seeded programme is called "Foundation Programme 2027", as in V1.5.
 *
 * Renames it only while it still has the default title from Migration002, so a title an
 * administrator changed is left alone. The slug does not change (shortcodes use it).
 * Running it twice changes nothing.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Data\Tables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration007ProgrammeTitle implements Migration {

	const OLD_TITLE = 'Beginner Programme';
	const NEW_TITLE = 'Foundation Programme 2027';

	public function up() {
		global $wpdb;
		$programmes = Tables::programmes();

		$result = $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$programmes} SET title = %s WHERE slug = %s AND title = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				self::NEW_TITLE,
				Migration002Seed::PROGRAMME_SLUG,
				self::OLD_TITLE
			)
		);
		if ( false === $result ) {
			throw new \RuntimeException( 'Programme title could not be updated.' );
		}
	}
}
