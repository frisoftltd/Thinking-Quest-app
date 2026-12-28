<?php
/**
 * Tangnest Thinking Quest 0.8.2: the slim top bar (page title, first name, initials disc).
 * Tutor loads this file in place of its own dashboard/components/header.php only when
 * Integration\TutorDashboard decides so (filter tutor_get_template_path: a learner who gets
 * Home, on a Tutor dashboard page); everyone else keeps Tutor's template.
 *
 * @package Tangnest\ThinkingQuest
 */

defined( 'ABSPATH' ) || exit;

do_action( 'tangnest_quest_dashboard_header' );
