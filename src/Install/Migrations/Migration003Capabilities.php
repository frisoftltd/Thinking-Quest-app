<?php
/**
 * Gives tq_manage to the administrator role. tq_view_private_records is never given automatically.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Install\Migrations;

use Tangnest\ThinkingQuest\Access\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Migration003Capabilities implements Migration {

	public function up() {
		$role = get_role( 'administrator' );
		if ( $role && ! $role->has_cap( Capabilities::MANAGE ) ) {
			$role->add_cap( Capabilities::MANAGE );
		}
	}
}
