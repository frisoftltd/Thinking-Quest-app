<?php
/**
 * A numbered migration. up() must be safe to run more than once.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

interface Migration {

	/**
	 * Apply the migration. Throw an exception on failure so the version is not raised.
	 */
	public function up();
}
