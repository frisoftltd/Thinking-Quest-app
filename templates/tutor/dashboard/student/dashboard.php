<?php
/**
 * Tangnest Thinking Quest 0.8.0: the learner dashboard home ("Home") for learners who get the
 * new Home. Tutor loads this file in place of its own dashboard/student/dashboard.php only when
 * Integration\TutorDashboard decides so (filter tutor_get_template_path); everyone else keeps
 * Tutor's template. Tutor's hooks and its profile and instructor notices are kept.
 *
 * @package Tangnest\ThinkingQuest
 */

defined( 'ABSPATH' ) || exit;

do_action( 'tangnest_quest_dashboard_home' );
