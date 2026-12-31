<?php
/**
 * Tangnest Thinking Quest 0.9.3: the dashboard home of a Tutor instructor who has no chapter to
 * review yet ("You are not assigned to a course yet"). Tutor loads this file in place of its
 * instructor dashboard/dashboard.php only when Integration\TutorDashboard decides so (filter
 * tutor_get_template_path); ?tq_tutor_home=1 still shows Tutor's own page.
 *
 * @package Tangnest\ThinkingQuest
 */

defined( 'ABSPATH' ) || exit;

do_action( 'tangnest_quest_dashboard_notice' );
