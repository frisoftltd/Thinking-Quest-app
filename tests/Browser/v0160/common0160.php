<?php
// 0.16.0 flow and worker: shared stand-ins and helpers. Synthetic data only (database tq160).
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return false; } }
if ( ! function_exists( 'wp_strip_all_tags' ) ) { function wp_strip_all_tags( $t ) { return trim( strip_tags( (string) $t ) ); } }
if ( ! function_exists( 'wp_enqueue_style' ) ) { function wp_enqueue_style( $h = '', $src = '' ) { $GLOBALS['enq'][] = 'css:' . $h; } }
if ( ! function_exists( 'esc_attr__' ) ) { function esc_attr__( $s ) { return htmlspecialchars( $s ); } }
if ( ! function_exists( 'checked' ) ) { function checked( $a, $b = true ) { if ( (string) $a === (string) $b ) { echo ' checked'; } } }
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $h, $v ) { return $v; } }
if ( ! function_exists( 'get_post_field' ) ) { function get_post_field( $f, $id ) { global $wpdb; return (string) $wpdb->get_var( 'SELECT ' . preg_replace( '/[^a-z_]/', '', $f ) . ' FROM wp_posts WHERE ID = ' . (int) $id ); } }
if ( ! function_exists( 'get_post_type' ) ) { function get_post_type( $id ) { global $wpdb; return (string) $wpdb->get_var( 'SELECT post_type FROM wp_posts WHERE ID = ' . (int) $id ); } }
if ( ! function_exists( 'get_the_title' ) ) { function get_the_title( $id ) { global $wpdb; return (string) $wpdb->get_var( 'SELECT post_title FROM wp_posts WHERE ID = ' . (int) $id ); } }
if ( ! function_exists( 'add_submenu_page' ) ) { function add_submenu_page() { return 'thinking-quest_page_classrooms'; } }
if ( ! defined( 'TQ_PLUGIN_URL' ) ) { define( 'TQ_PLUGIN_URL', 'https://example.test/wp-content/plugins/tq/' ); }
if ( ! defined( 'TQ_VERSION' ) ) { define( 'TQ_VERSION', '0.16.0-test' ); }

// Course 5 teachers: 30 (A), 31 (B), 33 (C), 34 (D), 35 (spare); 32 applied but is not approved.
// Course 6: 31. Course 7: 34 only. Courses 8 and 9: 30, 31, 33, 34.
$GLOBALS['instructors'] = array( 30 => array( 5, 8, 9 ), 31 => array( 5, 6, 8, 9 ), 32 => array( 5 ), 33 => array( 5, 8, 9 ), 34 => array( 5, 7, 8, 9 ), 35 => array( 5 ) );

function cr_svc() { return new \Tangnest\ThinkingQuest\Domain\ClassroomService( new \Tangnest\ThinkingQuest\Integration\TutorAdapter(), new \Tangnest\ThinkingQuest\Data\ClassroomRepository() ); }
function cr_op( $tag = '' ) { static $n = 0; $n++; return sprintf( 'op-%s-%04d-%s', getmypid(), $n, preg_replace( '/[^a-z0-9]/', '', strtolower( $tag ) ) ?: 'x' ); }
