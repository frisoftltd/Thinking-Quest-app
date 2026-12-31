<?php
/**
 * Tangnest Thinking Quest 0.9.3: one course card on Tutor's learner Courses page (Home learners
 * and the Student demo). Tutor requires this file inside its course loop with $course_id set
 * (filter tutor_dashboard_course_card_template); Integration\TutorDashboard prints the card.
 *
 * @package Tangnest\ThinkingQuest
 */

defined( 'ABSPATH' ) || exit;

do_action( 'tangnest_quest_course_card', isset( $course_id ) ? (int) $course_id : (int) get_the_ID() );
