<?php
/**
 * 0.16.0: a classroom write that must stop; ClassroomService rolls the transaction back and
 * shows the message (screen text, never logged).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Domain;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ClassroomConflict extends \RuntimeException {

	/** @var string */
	public $reason;

	/**
	 * @param string $reason  Short code (stale, seats, full, placed, enrolment, ...).
	 * @param string $message Screen text.
	 */
	public function __construct( $reason, $message ) {
		parent::__construct( (string) $message );
		$this->reason = (string) $reason;
	}
}
