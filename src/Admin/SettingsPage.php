<?php
/**
 * Admin menu "Thinking Quest" (tq_manage): Chapter 1 mapping, private-records access,
 * test panel switch, environment versions and the latest audit entries. On staging and
 * development sites only (wp_get_environment_type() is not "production"), the 0.4.0 test tool
 * marks a learner's submitted activities verified (or back), so the Final Project unlock can be
 * tested before teacher review exists (Phase 3).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Admin;

use Tangnest\ThinkingQuest\Access\Capabilities;
use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Data\FileStore;
use Tangnest\ThinkingQuest\Data\ItemRepository;
use Tangnest\ThinkingQuest\Data\PrivateContentRepository;
use Tangnest\ThinkingQuest\Domain\ActivityV3Validator;
use Tangnest\ThinkingQuest\Domain\ActivityVersion;
use Tangnest\ThinkingQuest\Domain\ItemRules;
use Tangnest\ThinkingQuest\Domain\MappingService;
use Tangnest\ThinkingQuest\Domain\PrivateContentValidator;
use Tangnest\ThinkingQuest\Domain\ResponseValidator;
use Tangnest\ThinkingQuest\Install\Migrator;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;
use Tangnest\ThinkingQuest\Settings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SettingsPage {

	const SLUG = 'tangnest-thinking-quest';

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var AuditLog */
	private $audit;

	/** @var MappingService */
	private $mapping;

	/** @var ItemRepository|null */
	private $items;

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, AuditLog $audit, MappingService $mapping, ?ItemRepository $items = null ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->audit    = $audit;
		$this->mapping  = $mapping;
		$this->items    = $items;
	}

	/**
	 * 0.4.0: the test tool exists only on sites that say they are not production
	 * (WP_ENVIRONMENT_TYPE staging, development or local). WordPress reports "production" when
	 * nothing is set, so a live site never shows it.
	 *
	 * @return bool
	 */
	public static function test_tools_on() {
		return function_exists( 'wp_get_environment_type' ) && 'production' !== wp_get_environment_type();
	}

	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_notices', array( $this, 'tutor_notice' ) );
		add_action( 'admin_post_tq_save_mapping', array( $this, 'handle_save_mapping' ) );
		add_action( 'admin_post_tq_remove_mapping', array( $this, 'handle_remove_mapping' ) );
		add_action( 'admin_post_tq_save_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_tq_save_home', array( $this, 'handle_save_home' ) ); // 0.8.0
		add_action( 'admin_post_tq_grant_private', array( $this, 'handle_grant_private' ) );
		add_action( 'admin_post_tq_revoke_private', array( $this, 'handle_revoke_private' ) );
		add_action( 'admin_post_tq_check_files', array( $this, 'handle_check_files' ) );
		add_action( 'admin_post_tq_test_activities', array( $this, 'handle_test_activities' ) );
		add_action( 'admin_post_tq_test_delete_activities', array( $this, 'handle_test_delete_activities' ) ); // 0.6.0
		add_action( 'admin_post_tq_save_robot', array( $this, 'handle_save_robot' ) ); // 0.15.0
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_robot_picker' ) ); // 0.15.0
	}

	/**
	 * 0.15.0: the Media Library picker for the Robot picture, on this page, administrators only.
	 *
	 * @param string $hook Admin page hook.
	 */
	public function enqueue_robot_picker( $hook ) {
		if ( 'toplevel_page_' . self::SLUG !== $hook || ! current_user_can( 'manage_options' ) || ! function_exists( 'wp_enqueue_media' ) ) {
			return;
		}
		wp_enqueue_media();
		wp_register_script( 'tq-robot-picture', false, array( 'jquery', 'media-editor' ), TQ_VERSION, true );
		wp_enqueue_script( 'tq-robot-picture' );
		$labels = array(
			'title'  => __( 'Robot picture', 'tangnest-thinking-quest' ),
			'button' => __( 'Use this picture', 'tangnest-thinking-quest' ),
		);
		wp_add_inline_script(
			'tq-robot-picture',
			'(function($,l){$(function(){var f;$("#tq-robot-choose").on("click",function(e){e.preventDefault();if(!f){f=wp.media({title:l.title,button:{text:l.button},library:{type:["image/png","image/webp"]},multiple:false});f.on("select",function(){var a=f.state().get("selection").first().toJSON();$("#tq-robot-id").val(a.id);$("#tq-robot-preview").attr("src",a.url).prop("hidden",false);$("#tq-robot-form").trigger("submit");});}f.open();});});})(jQuery,' . wp_json_encode( $labels ) . ');'
		);
	}

	public function menu() {
		add_menu_page(
			__( 'Thinking Quest', 'tangnest-thinking-quest' ),
			__( 'Thinking Quest', 'tangnest-thinking-quest' ),
			Capabilities::MANAGE,
			self::SLUG,
			array( $this, 'render' ),
			'dashicons-lightbulb',
			58
		);
	}

	/**
	 * Clear notice for administrators when Tutor LMS is missing or too old.
	 */
	public function tutor_notice() {
		if ( $this->adapter->is_available() ) {
			return;
		}
		if ( ! current_user_can( Capabilities::MANAGE ) && ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		$version = $this->adapter->version();
		if ( '' === $version ) {
			$message = __( 'Tangnest Thinking Quest needs Tutor LMS 4.0 or newer. Tutor LMS is not active, so all chapters are closed.', 'tangnest-thinking-quest' );
		} else {
			/* translators: %s: installed Tutor LMS version. */
			$message = sprintf( __( 'Tangnest Thinking Quest needs Tutor LMS 4.0 or newer (found %s). All chapters are closed until Tutor LMS is updated.', 'tangnest-thinking-quest' ), $version );
		}
		printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $message ) );
	}

	/* ------------------------------------------------------------------
	 * Screen
	 * ------------------------------------------------------------------ */

	public function render() {
		if ( ! current_user_can( Capabilities::MANAGE ) ) {
			wp_die( esc_html__( 'You are not allowed to open this page.', 'tangnest-thinking-quest' ), 403 );
		}

		$chapter = $this->first_chapter();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Thinking Quest', 'tangnest-thinking-quest' ); ?></h1>
			<?php $this->result_notice(); ?>

			<?php if ( ! $chapter ) : ?>
				<div class="notice notice-error inline"><p><?php esc_html_e( 'Chapter 1 was not found. The database setup may not have finished; reload this page.', 'tangnest-thinking-quest' ); ?></p></div>
			<?php else : ?>
				<?php $this->render_mapping( $chapter ); ?>
			<?php endif; ?>

			<?php $this->render_settings(); ?>
			<?php $this->render_home(); ?>
			<?php $this->render_robot(); ?>
			<?php $this->render_private_access(); ?>
			<?php $this->render_files(); ?>
			<?php $this->render_test_tools(); ?>
			<?php $this->render_environment(); ?>
			<?php $this->render_audit(); ?>
		</div>
		<?php
	}

	/**
	 * @return array|null
	 */
	private function first_chapter() {
		$all = $this->chapters->published(); // 0.7.0: never a placeholder chapter.
		return $all ? $all[0] : null;
	}

	/**
	 * @param array $chapter Chapter.
	 */
	private function render_mapping( $chapter ) {
		$available = $this->adapter->is_available();
		$courses   = $this->adapter->courses();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only course picker.
		$picked = isset( $_GET['tq_course'] ) ? absint( wp_unslash( $_GET['tq_course'] ) ) : $chapter['tutor_course_id'];
		$lessons = $picked ? $this->adapter->lessons_of_course( $picked ) : array();
		?>
		<h2>
			<?php
			/* translators: %s: chapter title. */
			printf( esc_html__( 'Chapter 1 mapping: %s', 'tangnest-thinking-quest' ), esc_html( $chapter['title'] ) );
			?>
		</h2>

		<p>
			<?php if ( ChapterRepository::is_mapped( $chapter ) ) : ?>
				<?php
				printf(
					/* translators: 1: course title, 2: course id, 3: lesson title, 4: lesson id. */
					esc_html__( 'Mapped to course "%1$s" (#%2$d), lesson "%3$s" (#%4$d).', 'tangnest-thinking-quest' ),
					esc_html( get_the_title( $chapter['tutor_course_id'] ) ),
					(int) $chapter['tutor_course_id'],
					esc_html( get_the_title( $chapter['tutor_lesson_id'] ) ),
					(int) $chapter['tutor_lesson_id']
				);
				?>
			<?php else : ?>
				<?php esc_html_e( 'Not mapped. Until it is mapped, only administrators can open the chapter.', 'tangnest-thinking-quest' ); ?>
			<?php endif; ?>
		</p>
		<?php if ( ChapterRepository::is_mapped( $chapter ) && Migrator::classrooms_ready() ) : ?>
			<p><a class="button" href="<?php echo esc_url( ClassroomsPage::url( array( 'course' => (int) $chapter['tutor_course_id'] ) ) ); ?>"><?php esc_html_e( 'Manage classrooms', 'tangnest-thinking-quest' ); ?></a></p>
		<?php endif; ?>

		<?php if ( ChapterRepository::is_mapped( $chapter ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="tq_remove_mapping">
				<input type="hidden" name="chapter_id" value="<?php echo esc_attr( (string) $chapter['id'] ); ?>">
				<?php wp_nonce_field( 'tq_remove_mapping' ); ?>
				<?php submit_button( __( 'Remove mapping', 'tangnest-thinking-quest' ), 'delete', 'submit', false ); ?>
			</form>
		<?php endif; ?>

		<?php if ( ! $available ) : ?>
			<p><em><?php esc_html_e( 'Tutor LMS 4.0 or newer is needed to choose a course and lesson.', 'tangnest-thinking-quest' ); ?></em></p>
			<?php return; ?>
		<?php endif; ?>

		<h3><?php esc_html_e( 'Step 1: choose a course', 'tangnest-thinking-quest' ); ?></h3>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
			<select name="tq_course">
				<option value="0"><?php esc_html_e( '— Choose a course —', 'tangnest-thinking-quest' ); ?></option>
				<?php foreach ( $courses as $id => $title ) : ?>
					<option value="<?php echo esc_attr( (string) $id ); ?>" <?php selected( $picked, $id ); ?>><?php echo esc_html( $title . ' (#' . $id . ')' ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Show lessons', 'tangnest-thinking-quest' ), 'secondary', '', false ); ?>
		</form>

		<?php if ( $picked ) : ?>
			<h3><?php esc_html_e( 'Step 2: choose a lesson of that course', 'tangnest-thinking-quest' ); ?></h3>
			<?php if ( ! $lessons ) : ?>
				<p><?php esc_html_e( 'This course has no lessons.', 'tangnest-thinking-quest' ); ?></p>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="tq_save_mapping">
					<input type="hidden" name="chapter_id" value="<?php echo esc_attr( (string) $chapter['id'] ); ?>">
					<input type="hidden" name="course_id" value="<?php echo esc_attr( (string) $picked ); ?>">
					<?php wp_nonce_field( 'tq_save_mapping' ); ?>
					<select name="lesson_id">
						<?php foreach ( $lessons as $id => $title ) : ?>
							<option value="<?php echo esc_attr( (string) $id ); ?>" <?php selected( $chapter['tutor_lesson_id'], $id ); ?>><?php echo esc_html( $title . ' (#' . $id . ')' ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php submit_button( __( 'Save mapping', 'tangnest-thinking-quest' ), 'primary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
		<?php endif; ?>
		<?php
	}

	private function render_settings() {
		?>
		<h2><?php esc_html_e( 'Display and testing', 'tangnest-thinking-quest' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tq_save_settings">
			<?php wp_nonce_field( 'tq_save_settings' ); ?>
			<label>
				<input type="checkbox" name="auto_show_in_lesson" value="1" <?php checked( Settings::auto_show_in_lesson() ); ?>>
				<?php esc_html_e( 'Show the chapter automatically in its mapped lesson', 'tangnest-thinking-quest' ); ?>
			</label>
			<p class="description"><?php esc_html_e( 'Adds the chapter at the end of the mapped lesson\'s content. It is never added twice: a lesson that already contains the Thinking Quest shortcode is left as it is.', 'tangnest-thinking-quest' ); ?></p>
			<label>
				<input type="checkbox" name="show_test_panel" value="1" <?php checked( Settings::show_test_panel() ); ?>>
				<?php esc_html_e( 'Show test panel', 'tangnest-thinking-quest' ); ?>
			</label>
			<p class="description"><?php esc_html_e( 'Shown on the chapter page to users who are allowed in. Keep it off on a live site.', 'tangnest-thinking-quest' ); ?></p>
			<?php submit_button( __( 'Save', 'tangnest-thinking-quest' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php
	}

	/** 0.15.0: the Robot picture (administrators only). */
	private function render_robot() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$id  = Settings::robot_picture();
		$set = $id > 0 && Settings::robot_picture_ok( $id );
		$url = Settings::robot_picture_url();
		?>
		<h2><?php esc_html_e( 'Robot picture', 'tangnest-thinking-quest' ); ?></h2>
		<form method="post" id="tq-robot-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tq_save_robot">
			<input type="hidden" name="robot_picture" id="tq-robot-id" value="<?php echo esc_attr( (string) ( $set ? $id : 0 ) ); ?>">
			<?php wp_nonce_field( 'tq_save_robot' ); ?>
			<p><img id="tq-robot-preview" src="<?php echo esc_url( $url ); ?>" alt="" width="64" height="64" style="background:#eef3f8;border-radius:8px"></p>
			<p class="description"><?php esc_html_e( 'Square, transparent background, front of the robot facing up.', 'tangnest-thinking-quest' ); ?> <?php esc_html_e( 'PNG or WebP. Without a picture, the plugin\'s own robot drawing is used.', 'tangnest-thinking-quest' ); ?></p>
			<p>
				<button type="button" class="button" id="tq-robot-choose"><?php esc_html_e( 'Choose from the Media Library', 'tangnest-thinking-quest' ); ?></button>
				<?php if ( $set ) : ?>
					<button type="submit" class="button" name="robot_remove" value="1"><?php esc_html_e( 'Remove', 'tangnest-thinking-quest' ); ?></button>
				<?php endif; ?>
			</p>
		</form>
		<?php
	}

	/**
	 * 0.8.0: Courses with a mapped, published chapter (always on the new Home): id => true.
	 *
	 * @return array<int, bool>
	 */
	private function quest_course_ids() {
		$out = array();
		foreach ( $this->chapters->all() as $chapter ) {
			if ( ChapterRepository::is_mapped( $chapter ) && ChapterRepository::is_published( $chapter ) ) {
				$out[ (int) $chapter['tutor_course_id'] ] = true;
			}
		}
		return $out;
	}

	/** 0.8.0: the "New Home dashboard" setting and its course list. */
	private function render_home() {
		$quest   = $this->quest_course_ids();
		$ticked  = array_flip( Settings::home_courses() );
		$courses = $this->adapter->all_published_courses();
		?>
		<h2 id="tq-home-settings"><?php esc_html_e( 'New Home dashboard', 'tangnest-thinking-quest' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tq_save_home">
			<?php wp_nonce_field( 'tq_save_home' ); ?>
			<label>
				<input type="checkbox" name="home_dashboard" value="1" <?php checked( Settings::home_dashboard() ); ?><?php disabled( ! Migrator::places_ready() ); ?>>
				<?php esc_html_e( 'Use the new Home dashboard for learners', 'tangnest-thinking-quest' ); ?>
			</label>
			<p class="description"><?php esc_html_e( 'Off by default. When on, a learner with a completed enrolment in a course of the list below gets Tutor\'s Kids mode as their default and the new Home on Tutor\'s learner dashboard. A learner who chooses Modern in Tutor\'s preferences keeps Modern and Tutor\'s own dashboard. Administrators and instructors are never changed. When off, everything is as in 0.7.1.', 'tangnest-thinking-quest' ); ?></p>
			<?php if ( ! Migrator::places_ready() ) : ?>
				<p class="description"><?php esc_html_e( 'Needs database schema 13. Reload this page; if this stays, check the PHP error log.', 'tangnest-thinking-quest' ); ?></p>
			<?php endif; ?>
			<fieldset>
				<legend><strong><?php esc_html_e( 'Courses that use the new Home', 'tangnest-thinking-quest' ); ?></strong></legend>
				<p class="description"><?php esc_html_e( 'Courses with a mapped, published Thinking Quest chapter are always in the list. Tick any other published Tutor course to open the new Home for its learners; no code change is needed.', 'tangnest-thinking-quest' ); ?></p>
				<?php if ( ! $courses ) : ?>
					<p><?php esc_html_e( 'No published Tutor course was found.', 'tangnest-thinking-quest' ); ?></p>
				<?php else : ?>
					<ul class="tq-home-courses">
						<?php foreach ( $courses as $id => $title ) : ?>
							<li>
								<label>
									<?php if ( isset( $quest[ $id ] ) ) : ?>
										<input type="checkbox" checked disabled>
										<?php echo esc_html( $title ); ?>
										<em><?php esc_html_e( '(Thinking Quest chapter: always included)', 'tangnest-thinking-quest' ); ?></em>
									<?php else : ?>
										<input type="checkbox" name="home_courses[]" value="<?php echo esc_attr( (string) $id ); ?>" <?php checked( isset( $ticked[ $id ] ) ); ?>>
										<?php echo esc_html( $title ); ?>
									<?php endif; ?>
								</label>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</fieldset>
			<?php if ( Migrator::live_ready() ) : ?>
				<?php $mailed = Settings::notify_email(); ?>
				<fieldset class="tq-notify-email">
					<legend><strong><?php esc_html_e( 'Live classes: e-mail copies', 'tangnest-thinking-quest' ); ?></strong></legend>
					<p class="description"><?php esc_html_e( 'Learners always see live class notifications under the bell. Tick a type to also send it to the learner by e-mail (off by default). Teachers and administrators get no notifications.', 'tangnest-thinking-quest' ); ?></p>
					<input type="hidden" name="tq_notify_present" value="1">
					<?php
					$types = array(
						'session_planned'   => __( 'A new live class is planned', 'tangnest-thinking-quest' ),
						'session_changed'   => __( 'The time or the link of a live class changed', 'tangnest-thinking-quest' ),
						'session_cancelled' => __( 'A live class is cancelled', 'tangnest-thinking-quest' ),
						'session_today'     => __( 'Reminder on the day of the class (07:00 site time)', 'tangnest-thinking-quest' ),
					);
					?>
					<?php foreach ( $types as $type => $label ) : ?>
						<label style="display:block;margin:4px 0"><input type="checkbox" name="notify_email[]" value="<?php echo esc_attr( $type ); ?>" <?php checked( in_array( $type, $mailed, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
					<?php endforeach; ?>
				</fieldset>
				<?php if ( Migrator::comms_ready() ) : ?>
					<fieldset class="tq-notify-email">
						<legend><strong><?php esc_html_e( 'Messages and discussions: e-mail copies', 'tangnest-thinking-quest' ); ?></strong></legend>
						<p class="description"><?php esc_html_e( 'These notifications always appear under the bell. Tick a type to also send it by e-mail (off by default).', 'tangnest-thinking-quest' ); ?></p>
						<?php
						$types = array(
							'message_new'   => __( 'A new private message (to the learner or the teacher)', 'tangnest-thinking-quest' ),
							'post_waiting'  => __( 'A learner\'s discussion post is waiting for approval (to the course teachers)', 'tangnest-thinking-quest' ),
							'post_approved' => __( 'A discussion post was approved (to its author)', 'tangnest-thinking-quest' ),
							'post_reply'    => __( 'A new reply to a discussion post (to the author and earlier repliers)', 'tangnest-thinking-quest' ),
						);
						?>
						<?php foreach ( $types as $type => $label ) : ?>
							<label style="display:block;margin:4px 0"><input type="checkbox" name="notify_email[]" value="<?php echo esc_attr( $type ); ?>" <?php checked( in_array( $type, $mailed, true ) ); ?>> <?php echo esc_html( $label ); ?></label>
						<?php endforeach; ?>
					</fieldset>
				<?php endif; ?>
				<?php if ( Migrator::badges_ready() ) : ?>
					<fieldset class="tq-notify-email">
						<legend><strong><?php esc_html_e( 'Thinking badges: e-mail copies', 'tangnest-thinking-quest' ); ?></strong></legend>
						<p class="description"><?php esc_html_e( 'These notifications always appear under the bell. Tick to also send them by e-mail (off by default).', 'tangnest-thinking-quest' ); ?></p>
						<label style="display:block;margin:4px 0"><input type="checkbox" name="notify_email[]" value="badge_awarded" <?php checked( in_array( 'badge_awarded', $mailed, true ) ); ?>> <?php esc_html_e( 'A teacher awarded a thinking badge (to the learner)', 'tangnest-thinking-quest' ); ?></label>
					</fieldset>
				<?php endif; ?>
				<?php if ( Migrator::exam_ready() ) : ?>
					<fieldset class="tq-notify-email">
						<legend><strong><?php esc_html_e( 'Examination: e-mail copies', 'tangnest-thinking-quest' ); ?></strong></legend>
						<p class="description"><?php esc_html_e( 'These notifications always appear under the bell. Tick to also send them by e-mail (off by default).', 'tangnest-thinking-quest' ); ?></p>
						<label style="display:block;margin:4px 0"><input type="checkbox" name="notify_email[]" value="exam_submitted" <?php checked( in_array( 'exam_submitted', $mailed, true ) ); ?>> <?php esc_html_e( 'A learner submitted the challenge (to the course teachers)', 'tangnest-thinking-quest' ); ?></label>
						<label style="display:block;margin:4px 0"><input type="checkbox" name="notify_email[]" value="exam_released" <?php checked( in_array( 'exam_released', $mailed, true ) ); ?>> <?php esc_html_e( 'A challenge result was released (to the learner)', 'tangnest-thinking-quest' ); ?></label>
					</fieldset>
				<?php endif; ?>
			<?php endif; ?>
			<?php submit_button( __( 'Save Home settings', 'tangnest-thinking-quest' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php
	}

	private function render_private_access() {
		$holders = Capabilities::private_access_holders();
		?>
		<h2><?php esc_html_e( 'Access to private learner records', 'tangnest-thinking-quest' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Administrators see other people\'s progress records only with this permission. Every grant, removal and record view is logged.', 'tangnest-thinking-quest' ); ?></p>
		<?php if ( ! $holders ) : ?>
			<p><?php esc_html_e( 'Nobody has this permission.', 'tangnest-thinking-quest' ); ?></p>
		<?php else : ?>
			<table class="widefat striped" style="max-width:640px">
				<tbody>
				<?php foreach ( $holders as $user ) : ?>
					<tr>
						<td><?php echo esc_html( $user->display_name . ' (' . $user->user_login . ', #' . $user->ID . ')' ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
								<input type="hidden" name="action" value="tq_revoke_private">
								<input type="hidden" name="user_id" value="<?php echo esc_attr( (string) $user->ID ); ?>">
								<?php wp_nonce_field( 'tq_revoke_private' ); ?>
								<?php submit_button( __( 'Remove', 'tangnest-thinking-quest' ), 'delete small', 'submit', false ); ?>
							</form>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:1em">
			<input type="hidden" name="action" value="tq_grant_private">
			<?php wp_nonce_field( 'tq_grant_private' ); ?>
			<label>
				<?php esc_html_e( 'Username, email or user ID', 'tangnest-thinking-quest' ); ?>
				<input type="text" name="user" class="regular-text" required>
			</label>
			<?php submit_button( __( 'Grant', 'tangnest-thinking-quest' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * 0.3.6: where evidence files are kept and whether the folder is protected.
	 */
	private function render_files() {
		$store  = new FileStore();
		$status = Migrator::files_ready() ? $store->check_protection() : '';
		$texts  = array(
			FileStore::PROTECTED_YES  => __( 'Protected: the folder cannot be opened from the web. Files are sent only to the learner, and after submission to the course instructor and permitted administrators.', 'tangnest-thinking-quest' ),
			FileStore::PROTECTED_NO   => __( 'NOT protected: the web server sends files from this folder directly (for example nginx, which ignores .htaccess). Set TQ_PRIVATE_DIR in wp-config.php to a folder outside the web root, or block this folder in the server configuration.', 'tangnest-thinking-quest' ),
			FileStore::PROTECTED_SKIP => __( 'Folder set by TQ_PRIVATE_DIR. Make sure it is outside the web root.', 'tangnest-thinking-quest' ),
			FileStore::PROTECTED_FAIL => __( 'Could not be checked (the folder could not be written, or the site could not reach itself). Check the folder permissions and try again.', 'tangnest-thinking-quest' ),
		);
		?>
		<h2><?php esc_html_e( 'Evidence files', 'tangnest-thinking-quest' ); ?></h2>
		<?php if ( '' === $status ) : ?>
			<p><?php esc_html_e( 'Available after the database update (schema 8).', 'tangnest-thinking-quest' ); ?></p>
		<?php else : ?>
			<p class="description">
				<?php
				/* translators: %s: folder path on the server. */
				printf( esc_html__( 'Folder: %s', 'tangnest-thinking-quest' ), '<code>' . esc_html( $store->base_dir() ) . '</code>' );
				?>
			</p>
			<div class="notice <?php echo esc_attr( FileStore::PROTECTED_NO === $status || FileStore::PROTECTED_FAIL === $status ? 'notice-error' : 'notice-success' ); ?> inline"><p><?php echo esc_html( $texts[ $status ] ); ?></p></div>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="tq_check_files">
				<?php wp_nonce_field( 'tq_check_files' ); ?>
				<?php submit_button( __( 'Check again', 'tangnest-thinking-quest' ), 'secondary', 'submit', false ); ?>
			</form>
		<?php endif; ?>
		<?php
	}

	/**
	 * 0.4.0 staging-only test tool: mark a learner's activities verified, or set them back.
	 */
	private function render_test_tools() {
		if ( ! self::test_tools_on() || ! $this->items || ! Migrator::work_ready() ) {
			return;
		}
		?>
		<h2><?php esc_html_e( 'Test tools (this site is not production)', 'tangnest-thinking-quest' ); ?></h2>
		<p class="description">
			<?php
			/* translators: %s: environment type, such as staging. */
			printf( esc_html__( 'Shown because the site environment is "%s". Use it to test the Final Project and the Teacher dashboard. "Submit all activities" submits the learner\'s draft or revision activities (a draft that is not complete is replaced by test text), so they wait for review. Only submitted activities can be marked verified; only verified activities can be set back to submitted. Every use is logged.', 'tangnest-thinking-quest' ), esc_html( wp_get_environment_type() ) );
			?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tq_test_activities">
			<?php wp_nonce_field( 'tq_test_activities' ); ?>
			<label>
				<?php esc_html_e( 'Learner user ID', 'tangnest-thinking-quest' ); ?>
				<input type="number" name="user_id" min="1" step="1" class="small-text" required>
			</label>
			<button type="submit" name="tq_mode" value="submit" class="button button-secondary"><?php esc_html_e( 'Submit all activities', 'tangnest-thinking-quest' ); ?></button>
			<button type="submit" name="tq_mode" value="verify" class="button button-secondary"><?php esc_html_e( 'Mark activities verified', 'tangnest-thinking-quest' ); ?></button>
			<button type="submit" name="tq_mode" value="reset" class="button button-secondary"><?php esc_html_e( 'Set back to submitted', 'tangnest-thinking-quest' ); ?></button>
		</form>
		<?php
		$this->render_delete_tool();
	}

	/**
	 * 0.6.0 staging-only test tool: delete one test learner's activity work in the mapped
	 * chapter, so the learner starts again on the redesigned activities.
	 */
	private function render_delete_tool() {
		if ( ! Migrator::activities_v3_ready() ) {
			return;
		}
		?>
		<h3><?php esc_html_e( 'Delete a test learner\'s activity work', 'tangnest-thinking-quest' ); ?></h3>
		<p class="description"><?php esc_html_e( 'Permanently deletes Activity 1, 2 and 3 of one learner in the mapped chapter: drafts, submissions (withdrawn ones too), teacher reviews and evidence files. Project stages, log entries, Tutor LMS data and other learners are kept. Only for a learner with a completed enrolment who is not an administrator, instructor or Thinking Quest manager. Every use is logged (counts only).', 'tangnest-thinking-quest' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tq_test_delete_activities">
			<?php wp_nonce_field( 'tq_test_delete_activities' ); ?>
			<p>
				<label>
					<?php esc_html_e( 'Learner user ID', 'tangnest-thinking-quest' ); ?>
					<input type="number" name="user_id" min="1" step="1" class="small-text" required>
				</label>
				<label>
					<?php esc_html_e( 'Type the user ID again', 'tangnest-thinking-quest' ); ?>
					<input type="number" name="user_id_again" min="1" step="1" class="small-text" required>
				</label>
			</p>
			<p>
				<label>
					<input type="checkbox" name="tq_confirm" value="1" required>
					<?php esc_html_e( 'I understand this permanently deletes this learner\'s activity work', 'tangnest-thinking-quest' ); ?>
				</label>
			</p>
			<button type="submit" class="button button-secondary"><?php esc_html_e( 'Delete this learner\'s activity work', 'tangnest-thinking-quest' ); ?></button>
		</form>
		<?php
	}

	private function render_environment() {
		global $wpdb;
		$db_server = method_exists( $wpdb, 'db_server_info' ) ? (string) $wpdb->db_server_info() : '';
		$lines     = array(
			'Tangnest Thinking Quest: ' . TQ_VERSION . ' (database schema ' . (int) get_option( Migrator::OPTION, 0 ) . '/' . Migrator::target_version() . ')',
			'WordPress: ' . get_bloginfo( 'version' ),
			'PHP: ' . PHP_VERSION,
			'Database: ' . ( '' !== $db_server ? $db_server : (string) $wpdb->db_version() ),
			'Tutor LMS: ' . ( '' !== $this->adapter->version() ? $this->adapter->version() : 'not active' ),
			'Tutor LMS Pro: ' . ( '' !== $this->adapter->pro_version() ? $this->adapter->pro_version() : 'not active' ),
			'Multisite: ' . ( is_multisite() ? 'yes' : 'no' ),
			'Evidence files: ' . ( Migrator::files_ready() ? ( new FileStore() )->check_protection() : 'not ready' ) . ', PHP upload limit ' . size_format( wp_max_upload_size() ),
			// 0.7.0: the two PHP settings behind that limit, and the private content upload.
			'PHP upload_max_filesize: ' . (string) ini_get( 'upload_max_filesize' ) . ', post_max_size: ' . (string) ini_get( 'post_max_size' ),
			'Private content: ' . ( Migrator::workspace_ready() ? $this->private_line() : 'not ready (schema 12)' ),
			// 0.8.0: the new Home.
			'New Home dashboard: ' . ( Settings::home_dashboard() ? 'on' : 'off' ) . ( Migrator::places_ready() ? '' : ' (needs schema 13)' ) . ', courses ' . ( count( $this->quest_course_ids() ) + count( array_diff( Settings::home_courses(), array_keys( $this->quest_course_ids() ) ) ) ) . ', tested with Tutor LMS 4.2.5',
			'Tutor LMS site learning mode: ' . ( '' !== $this->adapter->site_learning_mode() ? $this->adapter->site_learning_mode() : 'unknown' ) . ', Home override: ' . ( Settings::home_dashboard() && Migrator::places_ready() && $this->adapter->is_available() && is_readable( TQ_PLUGIN_DIR . 'templates/tutor/dashboard/student/dashboard.php' ) ? 'active (dashboard/student/dashboard, filter tutor_get_template_path 110)' : 'not active' ),
		);
		?>
		<h2><?php esc_html_e( 'Environment', 'tangnest-thinking-quest' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Copy these lines into your report.', 'tangnest-thinking-quest' ); ?></p>
		<textarea readonly rows="<?php echo esc_attr( (string) count( $lines ) ); ?>" class="large-text code" onclick="this.select()"><?php echo esc_textarea( implode( "\n", $lines ) ); ?></textarea>
		<?php
	}

	/**
	 * 0.7.0: upload limit and stored versions (counts only, never content).
	 *
	 * @return string
	 */
	private function private_line() {
		$counts = ( new PrivateContentRepository() )->counts();
		return 'upload limit ' . size_format( min( PrivateContentValidator::MAX_BYTES, max( 1, (int) wp_max_upload_size() ) ) ) . ', ' . (int) $counts['stored'] . ' stored version(s), ' . (int) $counts['pending'] . ' pending';
	}

	private function render_audit() {
		$rows = $this->audit->latest( 20 );
		?>
		<h2><?php esc_html_e( 'Latest log entries', 'tangnest-thinking-quest' ); ?></h2>
		<?php if ( ! $rows ) : ?>
			<p><?php esc_html_e( 'No entries yet.', 'tangnest-thinking-quest' ); ?></p>
			<?php return; ?>
		<?php endif; ?>
		<table class="widefat striped">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Time (UTC)', 'tangnest-thinking-quest' ); ?></th>
					<th><?php esc_html_e( 'User ID', 'tangnest-thinking-quest' ); ?></th>
					<th><?php esc_html_e( 'Action', 'tangnest-thinking-quest' ); ?></th>
					<th><?php esc_html_e( 'Object', 'tangnest-thinking-quest' ); ?></th>
					<th><?php esc_html_e( 'Old', 'tangnest-thinking-quest' ); ?></th>
					<th><?php esc_html_e( 'New', 'tangnest-thinking-quest' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( $row['created_at'] ); ?></td>
					<td><?php echo esc_html( $row['actor_id'] ); ?></td>
					<td><?php echo esc_html( $row['action'] ); ?></td>
					<td><?php echo esc_html( $row['object_type'] . ' #' . $row['object_id'] ); ?></td>
					<td><code><?php echo esc_html( (string) $row['old_value'] ); ?></code></td>
					<td><code><?php echo esc_html( (string) $row['new_value'] ); ?></code></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Notice after a form was handled (status in the redirect URL, message from a short-lived transient).
	 */
	private function result_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		if ( empty( $_GET['tq_result'] ) ) {
			return;
		}
		$key    = 'tq_admin_result_' . get_current_user_id();
		$result = get_transient( $key );
		delete_transient( $key );
		if ( ! is_array( $result ) || empty( $result['message'] ) ) {
			return;
		}
		$class = 'error' === $result['type'] ? 'notice-error' : 'notice-success';
		printf( '<div class="notice %1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $result['message'] ) );
	}

	/* ------------------------------------------------------------------
	 * Form handlers (admin-post.php)
	 * ------------------------------------------------------------------ */

	/**
	 * @param string $nonce_action Nonce action.
	 */
	private function guard( $nonce_action ) {
		if ( ! current_user_can( Capabilities::MANAGE ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tangnest-thinking-quest' ), 403 );
		}
		check_admin_referer( $nonce_action );
	}

	/**
	 * @param string $type    success|error.
	 * @param string $message Message.
	 * @param array  $args    Extra query args.
	 */
	private function finish( $type, $message, $args = array() ) {
		set_transient(
			'tq_admin_result_' . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
			),
			5 * MINUTE_IN_SECONDS
		);
		$url = add_query_arg( array_merge( array( 'page' => self::SLUG, 'tq_result' => '1' ), $args ), admin_url( 'admin.php' ) );
		wp_safe_redirect( $url );
		exit;
	}

	public function handle_save_mapping() {
		$this->guard( 'tq_save_mapping' );
		$chapter_id = isset( $_POST['chapter_id'] ) ? absint( wp_unslash( $_POST['chapter_id'] ) ) : 0;
		$course_id  = isset( $_POST['course_id'] ) ? absint( wp_unslash( $_POST['course_id'] ) ) : 0;
		$lesson_id  = isset( $_POST['lesson_id'] ) ? absint( wp_unslash( $_POST['lesson_id'] ) ) : 0;

		if ( 0 === $course_id || 0 === $lesson_id ) {
			$this->finish( 'error', __( 'Choose a course and a lesson.', 'tangnest-thinking-quest' ), array( 'tq_course' => $course_id ) );
		}

		$result = $this->mapping->save( $chapter_id, $course_id, $lesson_id, get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			$this->finish( 'error', $result->get_error_message(), array( 'tq_course' => $course_id ) );
		}

		$message = $result['changed']
			? __( 'Mapping saved.', 'tangnest-thinking-quest' )
			: __( 'Nothing changed: the chapter already had this mapping.', 'tangnest-thinking-quest' );
		$message .= ' ' . sprintf(
			/* translators: %d: number of learners. */
			_n(
				'%d learner had already completed this lesson before it was mapped; that mark was left as it is.',
				'%d learners had already completed this lesson before it was mapped; their marks were left as they are.',
				(int) $result['previous_completions'],
				'tangnest-thinking-quest'
			),
			(int) $result['previous_completions']
		);
		$this->finish( 'success', $message );
	}

	public function handle_remove_mapping() {
		$this->guard( 'tq_remove_mapping' );
		$chapter_id = isset( $_POST['chapter_id'] ) ? absint( wp_unslash( $_POST['chapter_id'] ) ) : 0;
		$result     = $this->mapping->save( $chapter_id, 0, 0, get_current_user_id() );
		if ( is_wp_error( $result ) ) {
			$this->finish( 'error', $result->get_error_message() );
		}
		$this->finish( 'success', __( 'Mapping removed.', 'tangnest-thinking-quest' ) );
	}

	public function handle_save_settings() {
		$this->guard( 'tq_save_settings' );
		$old = Settings::show_test_panel();
		$new = ! empty( $_POST['show_test_panel'] );
		if ( $old !== $new ) {
			Settings::set_show_test_panel( $new );
			$this->audit->log( get_current_user_id(), 'test_panel_changed', 'setting', 0, $old ? '1' : '0', $new ? '1' : '0' );
		}

		$old_auto = Settings::auto_show_in_lesson();
		$new_auto = ! empty( $_POST['auto_show_in_lesson'] );
		if ( $old_auto !== $new_auto ) {
			Settings::set_auto_show_in_lesson( $new_auto );
			$this->audit->log( get_current_user_id(), 'auto_show_changed', 'setting', 0, $old_auto ? '1' : '0', $new_auto ? '1' : '0' );
		}
		$this->finish( 'success', __( 'Settings saved.', 'tangnest-thinking-quest' ) );
	}

	/** 0.15.0: saves or removes the Robot picture (administrators only; PNG or WebP). */
	public function handle_save_robot() {
		$this->guard( 'tq_save_robot' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tangnest-thinking-quest' ), 403 );
		}
		$old = Settings::robot_picture();
		$new = ! empty( $_POST['robot_remove'] ) ? 0 : ( isset( $_POST['robot_picture'] ) ? absint( wp_unslash( $_POST['robot_picture'] ) ) : 0 );
		if ( $new > 0 && ! Settings::robot_picture_ok( $new ) ) {
			$this->finish( 'error', __( 'Choose a PNG or WebP picture from the Media Library.', 'tangnest-thinking-quest' ) );
		}
		if ( $old !== $new ) {
			Settings::set_robot_picture( $new );
			$this->audit->log( get_current_user_id(), 'robot_picture_changed', 'setting', 0, (string) $old, (string) $new );
		}
		$this->finish( 'success', $new > 0 ? __( 'Robot picture saved.', 'tangnest-thinking-quest' ) : __( 'Robot picture removed. The robot drawing is used.', 'tangnest-thinking-quest' ) );
	}

	/** 0.8.0: the "New Home dashboard" setting and its course list (each change logged). */
	public function handle_save_home() {
		$this->guard( 'tq_save_home' );
		$old = Settings::home_dashboard();
		$new = ! empty( $_POST['home_dashboard'] ) && Migrator::places_ready();
		if ( $old !== $new ) {
			Settings::set_home_dashboard( $new );
			$this->audit->log( get_current_user_id(), 'home_dashboard_changed', 'setting', 0, $old ? '1' : '0', $new ? '1' : '0' );
		}

		// Only published Tutor courses without a mapped, published chapter can be ticked.
		$posted    = isset( $_POST['home_courses'] ) && is_array( $_POST['home_courses'] ) ? array_map( 'absint', wp_unslash( $_POST['home_courses'] ) ) : array();
		$published = array_keys( $this->adapter->all_published_courses() );
		$quest     = $this->quest_course_ids();
		$keep      = array();
		foreach ( Settings::home_courses() as $id ) {
			// A ticked course that is no longer published keeps its tick (it is not shown here).
			if ( ! in_array( $id, $published, true ) ) {
				$keep[] = $id;
			}
		}
		foreach ( $posted as $id ) {
			if ( $id > 0 && in_array( $id, $published, true ) && ! isset( $quest[ $id ] ) ) {
				$keep[] = $id;
			}
		}
		$keep = array_values( array_unique( $keep ) );
		sort( $keep );
		$before = Settings::home_courses();
		if ( $before !== $keep ) {
			Settings::set_home_courses( $keep );
			$this->audit->log( get_current_user_id(), 'home_courses_changed', 'setting', 0, implode( ',', $before ), implode( ',', $keep ) );
		}
		// 0.10.0: e-mail copies of live class notifications (only when the fieldset was shown).
		if ( Migrator::live_ready() && ! empty( $_POST['tq_notify_present'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked the nonce.
			$types  = isset( $_POST['notify_email'] ) && is_array( $_POST['notify_email'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['notify_email'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$before = Settings::notify_email();
			Settings::set_notify_email( $types );
			if ( Settings::notify_email() !== $before ) {
				$this->audit->log( get_current_user_id(), 'notify_email_changed', 'setting', 0, implode( ',', $before ), implode( ',', Settings::notify_email() ) );
			}
		}
		$this->finish( 'success', __( 'Home settings saved.', 'tangnest-thinking-quest' ) );
	}

	/** 0.3.6: run the evidence folder protection check again. */
	public function handle_check_files() {
		$this->guard( 'tq_check_files' );
		( new FileStore() )->check_protection( true );
		$this->finish( 'success', __( 'Evidence folder checked.', 'tangnest-thinking-quest' ) );
	}

	/**
	 * 0.4.0 staging-only test tool. Logs the user id and the status change only.
	 */
	public function handle_test_activities() {
		$this->guard( 'tq_test_activities' );
		if ( ! self::test_tools_on() || ! $this->items || ! Migrator::work_ready() ) {
			wp_die( esc_html__( 'This test tool is not available on this site.', 'tangnest-thinking-quest' ), 403 );
		}
		$user_id = isset( $_POST['user_id'] ) ? absint( wp_unslash( $_POST['user_id'] ) ) : 0;
		$mode    = isset( $_POST['tq_mode'] ) ? sanitize_key( wp_unslash( $_POST['tq_mode'] ) ) : '';
		if ( ! in_array( $mode, array( 'submit', 'verify', 'reset' ), true ) ) {
			$this->finish( 'error', __( 'Choose an action.', 'tangnest-thinking-quest' ) );
		}
		if ( 0 === $user_id || ! get_userdata( $user_id ) ) {
			$this->finish( 'error', __( 'No user found with that ID.', 'tangnest-thinking-quest' ) );
		}
		if ( 'submit' === $mode ) {
			$this->test_submit_activities( $user_id );
		}
		$from    = 'verify' === $mode ? ItemRules::STATUS_SUBMITTED : ItemRules::STATUS_VERIFIED;
		$to      = 'verify' === $mode ? ItemRules::STATUS_VERIFIED : ItemRules::STATUS_SUBMITTED;
		$changed = $this->items->set_activity_status( $user_id, $from, $to );
		if ( $changed < 0 ) {
			$this->finish( 'error', __( 'The database could not be updated. Try again.', 'tangnest-thinking-quest' ) );
		}
		if ( $changed > 0 ) {
			$this->audit->log( get_current_user_id(), 'verify' === $mode ? 'test_activities_verified' : 'test_activities_reset', 'user', $user_id, $from, $to . ' x' . $changed );
		}
		if ( 0 === $changed ) {
			$this->finish(
				'error',
				'verify' === $mode
					? __( 'Nothing changed: this learner has no submitted activities.', 'tangnest-thinking-quest' )
					: __( 'Nothing changed: this learner has no verified activities.', 'tangnest-thinking-quest' )
			);
		}
		$this->finish(
			'success',
			sprintf(
				/* translators: 1: number of activities, 2: user ID. */
				_n( '%1$d activity changed for user #%2$d.', '%1$d activities changed for user #%2$d.', $changed, 'tangnest-thinking-quest' ),
				$changed,
				$user_id
			)
		);
	}

	/**
	 * Staging test tool (0.5.0): submits the learner's draft or revision activities so the
	 * Teacher dashboard has work to review. A draft that would not pass the submit check is
	 * replaced by fixed test text. Logged with ids and counts only. Ends the request.
	 *
	 * @param int $user_id Learner.
	 */
	private function test_submit_activities( $user_id ) {
		$validator = new ResponseValidator();
		$v3check   = new ActivityV3Validator();
		$content   = new ContentRepository();
		$done      = 0;
		foreach ( $this->items->submittable_activities( $user_id ) as $item ) {
			$chapter = $this->chapters->find( (int) $item['chapter_id'] );
			$old     = $chapter ? $content->published_for( $chapter ) : null;
			$new     = $chapter ? $content->activity_version_for( $chapter ) : null;
			// 0.6.0: the item's own version decides the shape (as the learner's screen does).
			$id       = ActivityVersion::effective( $item, $old ? $old['id'] : 0, $new ? $new['id'] : 0 );
			$version  = ( $new && $id === $new['id'] ) ? $new : ( $chapter ? $content->version( $chapter, $id ) : null );
			$activity = ContentRepository::is_v3( $version ) ? ContentRepository::activity( $version, $item['item_key'] ) : null;
			if ( $activity ) {
				$labels = isset( $version['content']['labels'] ) ? $version['content']['labels'] : array();
				$check  = $v3check->validate( null !== $item['draft'] ? $item['draft'] : array(), $activity, $labels, ActivityV3Validator::MODE_SUBMIT );
				$value  = $check['valid'] ? $check['value'] : self::test_v3_response( $activity, $labels );
			} else {
				$check = $validator->validate( null !== $item['draft'] ? $item['draft'] : array(), ResponseValidator::MODE_SUBMIT );
				$value = $check['valid'] ? $check['value'] : array(
					'answers'  => array( __( 'Test answer for staging (1).', 'tangnest-thinking-quest' ), __( 'Test answer for staging (2).', 'tangnest-thinking-quest' ) ),
					'evidence' => __( 'Test evidence for staging.', 'tangnest-thinking-quest' ),
					'route'    => array(),
				);
			}
			$result = $this->items->submit( $item['id'], $user_id, $item['lock_version'], ContentRepository::encode( $value ), 'test-' . wp_generate_uuid4(), (int) $id, array(), Migrator::activities_v3_ready() );
			if ( ItemRepository::SUBMIT_OK === $result ) {
				$done++;
			}
		}
		if ( 0 === $done ) {
			$this->finish( 'error', __( 'Nothing changed: this learner has no draft or revision activities. The learner must open the chapter once first.', 'tangnest-thinking-quest' ) );
		}
		$this->audit->log( get_current_user_id(), 'test_activities_submitted', 'user', $user_id, null, ItemRules::STATUS_SUBMITTED . ' x' . $done );
		$this->finish(
			'success',
			sprintf(
				/* translators: 1: number of activities, 2: user ID. */
				_n( '%1$d activity submitted for user #%2$d.', '%1$d activities submitted for user #%2$d.', $done, 'tangnest-thinking-quest' ),
				$done,
				$user_id
			)
		);
	}

	/**
	 * A complete version 3 test response (staging only): the first option of every choice and
	 * fixed test text. It says nothing about which answer is expected.
	 *
	 * @param array $activity Activity definition (version 3).
	 * @param array $labels   Shared labels.
	 * @return array
	 */
	public static function test_v3_response( $activity, $labels ) {
		$first = function ( $list ) {
			return isset( $list[0]['id'] ) ? (string) $list[0]['id'] : '';
		};
		$text  = __( 'Test answer for staging.', 'tangnest-thinking-quest' );
		$dir   = $first( isset( $labels['dirs'] ) ? $labels['dirs'] : array() );
		$test  = isset( $activity['test'] ) ? $activity['test'] : array();
		$value = ActivityV3Validator::empty_response( (string) $activity['flow'] );
		$value['match']   = $first( isset( $test['match'] ) ? $test['match'] : array() );
		$value['explain'] = $text;
		if ( ActivityV3Validator::FLOW_TURNS === $activity['flow'] ) {
			$value['p']    = array( $dir, $dir, $dir );
			$value['t']    = array( $dir, $dir, $dir );
			$value['why']  = array( $text, $text, $text );
			$value['pick'] = $first( isset( $activity['apply']['choices'] ) ? $activity['apply']['choices'] : array() );
			return $value;
		}
		if ( ActivityV3Validator::FLOW_GRID === $activity['flow'] ) {
			$value['point'] = '0,0';
			$value['pred']  = $dir;
		} else {
			$value['pred'] = $first( isset( $activity['predict']['options'] ) ? $activity['predict']['options'] : array() );
		}
		$value['reason'] = $text;
		$value['ran']    = true;
		$value['where']  = $first( isset( $test['where'] ) ? $test['where'] : array() );
		$value['face']   = $dir;
		$ops             = isset( $activity['apply']['ops'] ) ? (array) $activity['apply']['ops'] : array( 'drive_forward' );
		$value['blocks'] = array(
			array(
				'op' => (string) $ops[0],
				'v'  => 100,
			),
		);
		return $value;
	}

	/**
	 * 0.6.0 staging-only test tool: deletes one test learner's activity work in the mapped
	 * chapter (see ItemRepository::delete_activity_work). Every rule is checked here, on the
	 * server. Logged with ids and counts only. Ends the request.
	 */
	public function handle_test_delete_activities() {
		$this->guard( 'tq_test_delete_activities' );
		if ( ! self::test_tools_on() || ! $this->items || ! Migrator::activities_v3_ready() ) {
			wp_die( esc_html__( 'This test tool is not available on this site.', 'tangnest-thinking-quest' ), 403 );
		}
		$user_id = isset( $_POST['user_id'] ) ? absint( wp_unslash( $_POST['user_id'] ) ) : 0;
		$again   = isset( $_POST['user_id_again'] ) ? absint( wp_unslash( $_POST['user_id_again'] ) ) : 0;
		$confirm = isset( $_POST['tq_confirm'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['tq_confirm'] ) );
		if ( ! $confirm ) {
			$this->finish( 'error', __( 'Tick the box to confirm that the work is deleted permanently.', 'tangnest-thinking-quest' ) );
		}
		if ( 0 === $user_id || $user_id !== $again ) {
			$this->finish( 'error', __( 'The two user IDs are not the same. Nothing was deleted.', 'tangnest-thinking-quest' ) );
		}
		$user = get_userdata( $user_id );
		if ( ! $user ) {
			$this->finish( 'error', __( 'No user found with that ID.', 'tangnest-thinking-quest' ) );
		}
		$chapter = $this->first_chapter();
		if ( ! $chapter || ! ChapterRepository::is_mapped( $chapter ) ) {
			$this->finish( 'error', __( 'The chapter is not mapped to a course. Nothing was deleted.', 'tangnest-thinking-quest' ) );
		}
		$course = (int) $chapter['tutor_course_id'];
		if ( user_can( $user, 'manage_options' ) || user_can( $user, Capabilities::MANAGE ) || in_array( 'tutor_instructor', (array) $user->roles, true ) || $this->adapter->is_course_instructor( $user_id, $course ) ) {
			$this->finish( 'error', __( 'This tool only deletes the work of a learner, never of an administrator, instructor or Thinking Quest manager. Nothing was deleted.', 'tangnest-thinking-quest' ) );
		}
		if ( ! $this->adapter->is_enrolled( $course, $user_id ) ) {
			$this->finish( 'error', __( 'This user has no completed enrolment in the mapped course. Nothing was deleted.', 'tangnest-thinking-quest' ) );
		}
		$counts = $this->items->delete_activity_work( $user_id, (int) $chapter['id'] );
		if ( null === $counts ) {
			$this->finish( 'error', __( 'The database could not be updated. Nothing was deleted. Try again.', 'tangnest-thinking-quest' ) );
		}
		$store  = new FileStore();
		$failed = 0;
		foreach ( $counts['stored'] as $stored ) {
			$store->delete( $stored );
			$path = $store->path( $stored );
			if ( $path && file_exists( $path ) ) {
				$failed++;
			}
		}
		$summary = sprintf( 'items %d, submissions %d, reviews %d, files %d, file errors %d', $counts['items'], $counts['submissions'], $counts['reviews'], $counts['files'], $failed );
		$this->audit->log( get_current_user_id(), 'test_activities_deleted', 'user', $user_id, null, $summary );
		$this->finish(
			$failed ? 'error' : 'success',
			sprintf(
				/* translators: 1: user ID, 2: items, 3: submissions, 4: reviews, 5: files, 6: files that could not be deleted. */
				__( 'Activity work deleted for user #%1$d: %2$d activities, %3$d submissions, %4$d reviews, %5$d files (%6$d files could not be removed from the folder).', 'tangnest-thinking-quest' ),
				$user_id,
				$counts['items'],
				$counts['submissions'],
				$counts['reviews'],
				$counts['files'],
				$failed
			)
		);
	}

	public function handle_grant_private() {
		$this->guard( 'tq_grant_private' );
		$needle = isset( $_POST['user'] ) ? sanitize_text_field( wp_unslash( $_POST['user'] ) ) : '';
		$user   = $this->find_user( $needle );
		if ( ! $user ) {
			$this->finish( 'error', __( 'No user found with that username, email or ID.', 'tangnest-thinking-quest' ) );
		}
		if ( is_multisite() && ! is_user_member_of_blog( $user->ID ) ) {
			$this->finish( 'error', __( 'That user is not a member of this site.', 'tangnest-thinking-quest' ) );
		}
		if ( ! Capabilities::grant_private_access( $user->ID, get_current_user_id(), $this->audit ) ) {
			$this->finish( 'error', __( 'That user already has this permission.', 'tangnest-thinking-quest' ) );
		}
		/* translators: %s: user display name. */
		$this->finish( 'success', sprintf( __( 'Permission granted to %s.', 'tangnest-thinking-quest' ), $user->display_name ) );
	}

	public function handle_revoke_private() {
		$this->guard( 'tq_revoke_private' );
		$user_id = isset( $_POST['user_id'] ) ? absint( wp_unslash( $_POST['user_id'] ) ) : 0;
		if ( ! Capabilities::revoke_private_access( $user_id, get_current_user_id(), $this->audit ) ) {
			$this->finish( 'error', __( 'That user did not have this permission.', 'tangnest-thinking-quest' ) );
		}
		$this->finish( 'success', __( 'Permission removed.', 'tangnest-thinking-quest' ) );
	}

	/**
	 * @param string $needle Username, email or ID.
	 * @return \WP_User|null
	 */
	private function find_user( $needle ) {
		if ( '' === $needle ) {
			return null;
		}
		$user = false;
		if ( ctype_digit( $needle ) ) {
			$user = get_userdata( (int) $needle );
		}
		if ( ! $user && is_email( $needle ) ) {
			$user = get_user_by( 'email', $needle );
		}
		if ( ! $user ) {
			$user = get_user_by( 'login', $needle );
		}
		return $user instanceof \WP_User ? $user : null;
	}
}
