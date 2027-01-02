<?php
/**
 * 0.16.0: Thinking Quest → Classrooms (administrators only, tq_manage).
 *
 * Course selector, the four counts (Enrolled learners, Assigned, Unassigned, Open seats), the
 * needs-teacher warning, the round text, the classroom list with filters and a learner search,
 * Create, Edit, roster, Assign in rounds of 5 (preview, then confirm), the named exception (with
 * a reason), Move (preview, then confirm), Remove, Change teacher (with the incoming teacher's
 * workload and open reviews), Pause new placements, Resume and Archive (empty classrooms only).
 *
 * Every write goes through ClassroomService (rights, nonce, course lock, one transaction,
 * operation id). Real names are shown on this screen only; events and logs hold ids.
 * Teachers still see the whole course in 0.16.0: the screen says so.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Admin;

use Tangnest\ThinkingQuest\Access\Capabilities;
use Tangnest\ThinkingQuest\Access\ClassScope;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Domain\ClassroomService;
use Tangnest\ThinkingQuest\Domain\PlacementRules;
use Tangnest\ThinkingQuest\Integration\TutorAdapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ClassroomsPage {

	const SLUG = 'tangnest-thinking-quest-classrooms';

	const CSS = 'assets/src/styles/classrooms-admin.css';

	/** Preview transient prefix (per administrator). */
	const PREVIEW = 'tq_cr_preview_';

	/** @var TutorAdapter */
	private $adapter;

	/** @var ChapterRepository */
	private $chapters;

	/** @var ClassroomService */
	private $service;

	/** @var string Page hook suffix. */
	private $hook = '';

	/** @var ClassScope|null 0.17.0 */
	private $classes;

	public function __construct( TutorAdapter $adapter, ChapterRepository $chapters, ClassroomService $service, ?ClassScope $classes = null ) {
		$this->adapter  = $adapter;
		$this->chapters = $chapters;
		$this->service  = $service;
		$this->classes  = $classes;
	}

	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ), 15 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		foreach ( array( 'create', 'edit', 'teacher', 'pause', 'resume', 'archive', 'assign', 'confirm', 'move', 'remove', 'switch' ) as $action ) {
			add_action( 'admin_post_tq_cr_' . $action, array( $this, 'handle_' . $action ) );
		}
	}

	public function menu() {
		$this->hook = (string) add_submenu_page(
			SettingsPage::SLUG,
			__( 'Classrooms', 'tangnest-thinking-quest' ),
			__( 'Classrooms', 'tangnest-thinking-quest' ),
			Capabilities::MANAGE,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * @param string $hook Admin page hook.
	 */
	public function enqueue( $hook ) {
		if ( '' !== $this->hook && $hook === $this->hook ) {
			wp_enqueue_style( 'tq-classrooms-admin', TQ_PLUGIN_URL . self::CSS, array(), TQ_VERSION );
		}
	}

	/**
	 * Address of this screen.
	 *
	 * @param array $args Query args.
	 * @return string
	 */
	public static function url( array $args = array() ) {
		return add_query_arg( array_merge( array( 'page' => self::SLUG ), $args ), admin_url( 'admin.php' ) );
	}

	/**
	 * Mapped, published Thinking Quest courses: id => title.
	 *
	 * @return array<int, string>
	 */
	private function courses() {
		$out = array();
		foreach ( $this->chapters->all() as $chapter ) {
			if ( ChapterRepository::is_mapped( $chapter ) && ChapterRepository::is_published( $chapter ) ) {
				$id         = (int) $chapter['tutor_course_id'];
				$out[ $id ] = (string) $this->adapter->course_title( $id );
			}
		}
		return $out;
	}

	/* ------------------------------------------------------------------
	 * Screen
	 * ------------------------------------------------------------------ */

	public function render() {
		if ( ! $this->service->can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to open this page.', 'tangnest-thinking-quest' ), 403 );
		}
		echo '<div class="wrap tq-cr">';
		echo '<h1>' . esc_html__( 'Classrooms', 'tangnest-thinking-quest' ) . '</h1>';
		if ( ! ClassroomService::ready() ) {
			echo '<p>' . esc_html__( 'Available after the database update (schema 21). Reload this page.', 'tangnest-thinking-quest' ) . '</p></div>';
			return;
		}
		$this->result_notice();
		$courses = $this->courses();
		$course  = $this->get_int( 'course' );
		if ( ! isset( $courses[ $course ] ) ) {
			$course = $courses ? (int) array_key_first( $courses ) : 0;
		}
		$this->render_course_picker( $courses, $course );
		if ( $course <= 0 ) {
			echo '<p>' . esc_html__( 'Map Chapter 1 to a Tutor course first (Thinking Quest → Chapter 1 mapping).', 'tangnest-thinking-quest' ) . '</p></div>';
			return;
		}
		$view = $this->get_key( 'view' );
		if ( 'access' !== $view && 'access_off' !== $view ) {
			$this->render_access_box( $course );
		}
		$data = $this->service->overview( $course );
		switch ( $view ) {
			case 'access':
				$this->render_access_check( $course ); // 0.17.0
				break;
			case 'access_off':
				$this->render_access_off( $course ); // 0.17.1
				break;
			case 'create':
				$this->render_form( $data, null );
				break;
			case 'edit':
				$room = $this->room_from_get( $data );
				$room ? $this->render_form( $data, $room ) : $this->render_list( $data );
				break;
			case 'roster':
				$room = $this->room_from_get( $data );
				$room ? $this->render_roster( $data, $room ) : $this->render_list( $data );
				break;
			case 'teacher':
				$room = $this->room_from_get( $data );
				$room ? $this->render_teacher( $data, $room ) : $this->render_list( $data );
				break;
			case 'move':
				$this->render_move( $data );
				break;
			case 'preview':
				$this->render_preview( $data );
				break;
			default:
				$this->render_list( $data );
		}
		echo '</div>';
	}

	/**
	 * @param array<int,string> $courses Courses.
	 * @param int               $course  Selected course.
	 */
	private function render_course_picker( array $courses, $course ) {
		if ( count( $courses ) < 2 ) {
			if ( $course > 0 ) {
				/* translators: %s: course title. */
				echo '<p class="tq-cr__course">' . esc_html( sprintf( __( 'Course: %s', 'tangnest-thinking-quest' ), $courses[ $course ] ) ) . '</p>';
			}
			return;
		}
		?>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="tq-cr__course">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
			<label for="tq-cr-course"><?php esc_html_e( 'Course', 'tangnest-thinking-quest' ); ?></label>
			<select id="tq-cr-course" name="course">
				<?php foreach ( $courses as $id => $title ) : ?>
					<option value="<?php echo esc_attr( (string) $id ); ?>"<?php selected( $course, $id ); ?>><?php echo esc_html( $title ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="button"><?php esc_html_e( 'Open', 'tangnest-thinking-quest' ); ?></button>
		</form>
		<?php
	}

	/**
	 * Counts, warnings, round text, actions, filters, list, assign, history.
	 *
	 * @param array $data Overview.
	 */
	private function render_list( array $data ) {
		$course = (int) $data['course_id'];
		$names  = $this->service->names( array_merge( array_keys( $data['placements'] ), $data['unassigned'], array_column( $data['rooms'], 'teacher_id' ) ) );
		$this->render_counts( $data );
		$this->render_needs_teacher( $data, $names );
		$this->render_round( $data, $names );
		?>
		<p class="tq-cr__actions">
			<a class="button button-primary" href="<?php echo esc_url( self::url( array( 'course' => $course, 'view' => 'create' ) ) ); ?>"><?php esc_html_e( 'Create classroom', 'tangnest-thinking-quest' ); ?></a>
			<a class="button" href="#tq-cr-assign"><?php esc_html_e( 'Assign learners', 'tangnest-thinking-quest' ); ?></a>
			<?php $this->add_teacher_links(); ?>
		</p>
		<?php
		$this->render_search( $data, $names );
		$this->render_table( $data, $names );
		$this->render_unassigned_reviews( $course ); // 0.17.0
		$this->render_assign( $data, $names );
		$this->render_history( $data, $names );
	}

	/* ------------------------------------------------------------------
	 * 0.17.0: "Teachers see only their own classrooms"
	 * ------------------------------------------------------------------ */

	/**
	 * The switch's state and its button (the check page turns it on).
	 *
	 * @param int $course Course.
	 */
	private function render_access_box( $course ) {
		if ( ! $this->classes || ! $this->classes->ready() ) {
			echo '<div class="notice notice-info inline tq-cr__scope"><p>' . esc_html__( 'Teachers still see every learner of the course. Classrooms do not limit what teachers can see yet.', 'tangnest-thinking-quest' ) . '</p></div>';
			return;
		}
		if ( $this->classes->is_on( $course ) ) {
			echo '<div class="notice notice-success inline tq-cr__scope"><p><strong>' . esc_html__( 'Teachers see only their own classrooms: On.', 'tangnest-thinking-quest' ) . '</strong> '
				. esc_html__( 'Each teacher sees the learners of the classrooms they lead. Administrators see every learner. Tutor LMS pages are not fully private: see the note below.', 'tangnest-thinking-quest' ) . '</p>';
			echo '<div class="tq-cr__switch">';
			$this->post_button( 'switch', array( 'course' => $course, 'on' => 0 ), __( 'Turn off', 'tangnest-thinking-quest' ), __( '"Teachers see only their own classrooms"', 'tangnest-thinking-quest' ), 'button' );
			echo '</div>';
			echo '<p class="description">' . esc_html__( 'Tutor LMS pages (Students, Quiz attempts, Assignments, Q&A, Analytics) are hidden from teachers and send them back to the Class overview, but Tutor itself does not know about classrooms: this is not full privacy inside Tutor.', 'tangnest-thinking-quest' ) . '</p></div>';
			return;
		}
		echo '<div class="notice notice-info inline tq-cr__scope"><p>' . esc_html__( 'Teachers see every learner of this course (Teachers see only their own classrooms: Off).', 'tangnest-thinking-quest' ) . '</p>';
		echo '<p><a class="button" href="' . esc_url( self::url( array( 'course' => $course, 'view' => 'access' ) ) ) . '">' . esc_html__( 'Check and turn on "Teachers see only their own classrooms"', 'tangnest-thinking-quest' ) . '</a></p></div>';
	}

	/**
	 * The check page before turning the switch on.
	 *
	 * @param int $course Course.
	 */
	private function render_access_check( $course ) {
		$check = $this->service->switch_check( $course );
		$names = $this->service->names( array_merge( $check['unassigned'], $check['idle'] ) );
		echo '<h2>' . esc_html__( 'Teachers see only their own classrooms', 'tangnest-thinking-quest' ) . '</h2>';
		if ( ! $check['ready'] ) {
			echo '<p>' . esc_html__( 'This is available after the database update (schema 22). Reload this page.', 'tangnest-thinking-quest' ) . '</p>';
			$this->back_link( $course );
			return;
		}
		if ( $check['on'] ) {
			echo '<p>' . esc_html__( 'This is already on for this course.', 'tangnest-thinking-quest' ) . '</p>';
			$this->back_link( $course );
			return;
		}
		echo '<p>' . esc_html__( 'When this is on, each teacher sees only the learners of the classrooms they lead: reviews, messages, files, badges, examinations, reports, live classes and new discussion topics. Administrators still see everyone. Learners are never blocked. You can turn it off again at any time; nothing is deleted.', 'tangnest-thinking-quest' ) . '</p>';

		$sections = array(
			array(
				/* translators: %d: number of learners. */
				sprintf( _n( '%d learner has no classroom. Only administrators will see their work.', '%d learners have no classroom. Only administrators will see their work.', count( $check['unassigned'] ), 'tangnest-thinking-quest' ), count( $check['unassigned'] ) ),
				array_map(
					static function ( $id ) use ( $names ) {
						return $names[ $id ] ?? '#' . $id;
					},
					$check['unassigned']
				),
			),
			array(
				/* translators: %d: number of classrooms. */
				sprintf( _n( '%d classroom has no teacher. Only administrators will see its learners.', '%d classrooms have no teacher. Only administrators will see their learners.', count( $check['no_teacher'] ), 'tangnest-thinking-quest' ), count( $check['no_teacher'] ) ),
				array_column( $check['no_teacher'], 'name' ),
			),
			array(
				/* translators: %d: number of instructors. */
				sprintf( _n( '%d instructor leads no classroom with learners and will see nobody.', '%d instructors lead no classroom with learners and will see nobody.', count( $check['idle'] ), 'tangnest-thinking-quest' ), count( $check['idle'] ) ),
				array_map(
					static function ( $id ) use ( $names ) {
						return $names[ $id ] ?? '#' . $id;
					},
					$check['idle']
				),
			),
		);
		echo '<div class="tq-cr__check">';
		foreach ( $sections as $i => $section ) {
			echo '<h3>' . esc_html( $section[0] ) . '</h3>';
			if ( $section[1] ) {
				$shown = array_slice( $section[1], 0, 50 );
				echo '<ul class="tq-cr__checklist">';
				foreach ( $shown as $name ) {
					echo '<li>' . esc_html( (string) $name ) . '</li>';
				}
				echo '</ul>';
				if ( count( $section[1] ) > count( $shown ) ) {
					/* translators: %d: number of names not shown. */
					echo '<p class="description">' . esc_html( sprintf( __( 'And %d more.', 'tangnest-thinking-quest' ), count( $section[1] ) - count( $shown ) ) ) . '</p>';
				}
			}
		}
		echo '</div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tq-cr__confirm">';
		echo '<input type="hidden" name="action" value="tq_cr_switch"><input type="hidden" name="course" value="' . esc_attr( (string) $course ) . '"><input type="hidden" name="on" value="1">';
		wp_nonce_field( ClassroomService::NONCE );
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Turn on "Teachers see only their own classrooms"', 'tangnest-thinking-quest' ) . '</button> ';
		echo '<a class="button" href="' . esc_url( self::url( array( 'course' => $course ) ) ) . '">' . esc_html__( 'Cancel', 'tangnest-thinking-quest' ) . '</a></p></form>';
	}

	/**
	 * The confirm page before turning the switch off (0.17.1). Nothing changes until "Turn off" here.
	 *
	 * @param int $course Course.
	 */
	private function render_access_off( $course ) {
		echo '<h2>' . esc_html__( 'Turn off "Teachers see only their own classrooms"?', 'tangnest-thinking-quest' ) . '</h2>';
		if ( ! $this->classes || ! $this->classes->ready() ) {
			echo '<p>' . esc_html__( 'This is available after the database update (schema 22). Reload this page.', 'tangnest-thinking-quest' ) . '</p>';
			$this->back_link( $course );
			return;
		}
		if ( ! $this->classes->is_on( $course ) ) {
			echo '<p>' . esc_html__( 'This is already off for this course.', 'tangnest-thinking-quest' ) . '</p>';
			$this->back_link( $course );
			return;
		}
		echo '<div class="tq-cr__check">';
		echo '<p>' . esc_html__( 'When you turn this off:', 'tangnest-thinking-quest' ) . '</p>';
		echo '<ul class="tq-cr__offlist">';
		echo '<li>' . esc_html__( 'Every instructor of the course sees all learners again: their reviews, messages, files, badges, examinations and reports.', 'tangnest-thinking-quest' ) . '</li>';
		echo '<li>' . esc_html__( 'Classroom discussion topics and classroom live classes, with their join links, become visible to the whole course.', 'tangnest-thinking-quest' ) . '</li>';
		echo '</ul>';
		echo '<p>' . esc_html__( 'Nothing is deleted. Classrooms and placements stay, and you can turn it on again later.', 'tangnest-thinking-quest' ) . '</p>';
		echo '</div>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tq-cr__confirm">';
		echo '<input type="hidden" name="action" value="tq_cr_switch"><input type="hidden" name="course" value="' . esc_attr( (string) $course ) . '"><input type="hidden" name="on" value="0"><input type="hidden" name="confirmed" value="1">';
		wp_nonce_field( ClassroomService::NONCE );
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Turn off', 'tangnest-thinking-quest' ) . '</button> ';
		echo '<a class="button" href="' . esc_url( self::url( array( 'course' => $course ) ) ) . '">' . esc_html__( 'Keep it on', 'tangnest-thinking-quest' ) . '</a></p></form>';
	}

	/**
	 * Open reviews of learners without a classroom (administrators handle them).
	 *
	 * @param int $course Course.
	 */
	private function render_unassigned_reviews( $course ) {
		$open = $this->service->unassigned_reviews( $course );
		echo '<h2 id="tq-cr-unassigned-reviews">' . esc_html__( 'Open reviews of learners without a classroom', 'tangnest-thinking-quest' ) . '</h2>';
		if ( ! $open ) {
			echo '<p>' . esc_html__( 'None.', 'tangnest-thinking-quest' ) . '</p>';
			return;
		}
		$names = $this->service->names( array_keys( $open ) );
		$base  = $this->teacher_url( $course );
		echo '<table class="widefat striped tq-cr__table"><thead><tr><th scope="col">' . esc_html__( 'Learner', 'tangnest-thinking-quest' ) . '</th><th scope="col">' . esc_html__( 'Open reviews', 'tangnest-thinking-quest' ) . '</th><th scope="col">' . esc_html__( 'Open', 'tangnest-thinking-quest' ) . '</th></tr></thead><tbody>';
		foreach ( $open as $id => $n ) {
			$name = $names[ $id ] ?? '#' . $id;
			echo '<tr><td data-label="' . esc_attr__( 'Learner', 'tangnest-thinking-quest' ) . '">' . esc_html( $name ) . '</td><td data-label="' . esc_attr__( 'Open reviews', 'tangnest-thinking-quest' ) . '">' . esc_html( number_format_i18n( $n ) ) . '</td><td data-label="' . esc_attr__( 'Open', 'tangnest-thinking-quest' ) . '">';
			if ( '' !== $base ) {
				/* translators: %s: learner's name. */
				echo '<a href="' . esc_url( $base . '#tq-learner-' . (int) $id ) . '">' . esc_html__( 'Review work', 'tangnest-thinking-quest' ) . '<span class="screen-reader-text"> ' . esc_html( sprintf( __( 'of %s', 'tangnest-thinking-quest' ), $name ) ) . '</span></a>';
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * The Teacher dashboard address of the course's first published chapter ('' = none).
	 *
	 * @param int $course Course.
	 * @return string
	 */
	private function teacher_url( $course ) {
		foreach ( $this->chapters->find_mapped_by_course( (int) $course ) as $chapter ) {
			if ( ChapterRepository::is_published( $chapter ) ) {
				$lesson = (string) $this->adapter->lesson_url( (int) $chapter['tutor_lesson_id'] );
				return '' !== $lesson ? add_query_arg( 'tq_view', 'teacher', $lesson ) : '';
			}
		}
		return '';
	}

	/**
	 * Turn the switch on (from the check page) or off (from the confirm page: 0.17.1).
	 * A "Turn off" without the confirm field only opens the confirm page and changes nothing.
	 */
	public function handle_switch() {
		$this->guard();
		$course = $this->post_int( 'course' );
		if ( 1 !== $this->post_int( 'on' ) && 1 !== $this->post_int( 'confirmed' ) ) {
			wp_safe_redirect( self::url( array( 'course' => $course, 'view' => 'access_off' ) ) );
			exit;
		}
		$r      = $this->service->set_switch( $course, 1 === $this->post_int( 'on' ), $this->nonce() );
		$this->finish( $r, array( 'course' => $course ) );
	}

	/**
	 * @param array $data Overview.
	 */
	private function render_counts( array $data ) {
		$boxes = array(
			array( __( 'Enrolled learners', 'tangnest-thinking-quest' ), $data['enrolled'] ),
			array( __( 'Assigned', 'tangnest-thinking-quest' ), $data['assigned'] ),
			array( __( 'Unassigned', 'tangnest-thinking-quest' ), count( $data['unassigned'] ) ),
			array( __( 'Open seats', 'tangnest-thinking-quest' ), $data['open_seats'] ),
		);
		echo '<ul class="tq-cr__counts">';
		foreach ( $boxes as $box ) {
			echo '<li><span class="tq-cr__num">' . esc_html( number_format_i18n( (int) $box[1] ) ) . '</span> <span class="tq-cr__label">' . esc_html( $box[0] ) . '</span></li>';
		}
		echo '</ul>';
		echo '<p class="description">' . esc_html__( 'Learners only: teachers, administrators and parents are not counted. Open seats are in classrooms that take learners now.', 'tangnest-thinking-quest' ) . '</p>';
	}

	/**
	 * @param array $data  Overview.
	 * @param array $names Names.
	 */
	private function render_needs_teacher( array $data, array $names ) {
		if ( ! $data['needs_teacher'] ) {
			return;
		}
		$list = array();
		foreach ( $data['needs_teacher'] as $room ) {
			$list[] = $room['name'];
		}
		echo '<div class="notice notice-warning inline"><p><strong>' . esc_html__( 'Needs teacher:', 'tangnest-thinking-quest' ) . '</strong> ' . esc_html( implode( ', ', $list ) ) . '. ' . esc_html__( 'No new learners go to these classrooms until a teacher is assigned. Use Change teacher.', 'tangnest-thinking-quest' ) . '</p></div>';
	}

	/**
	 * @param array $data  Overview.
	 * @param array $names Names.
	 */
	private function render_round( array $data, array $names ) {
		echo '<p class="tq-cr__round">' . esc_html( $this->round_text( $data['round'], $data['rooms'], $names ) ) . '</p>';
	}

	/**
	 * "Round 4 of 5 · VR 04 (teacher) next · 4 more to reach 20".
	 *
	 * @param array|null $round Round info.
	 * @param array[]    $rooms Rooms.
	 * @param array      $names Names.
	 * @return string
	 */
	private function round_text( $round, array $rooms, array $names ) {
		if ( null === $round ) {
			return __( 'No classroom can take learners now. Create a classroom, or make one ready for learners.', 'tangnest-thinking-quest' );
		}
		$room = $rooms[ $round['room_id'] ];
		$who  = $room['name'] . ( isset( $names[ $room['teacher_id'] ] ) ? ' (' . $names[ $room['teacher_id'] ] . ')' : '' );
		/* translators: 1: round, 2: rounds, 3: classroom and teacher, 4: learners, 5: size reached. */
		return sprintf( __( 'Round %1$d of %2$d · %3$s next · %4$d more to reach %5$d', 'tangnest-thinking-quest' ), $round['round'], $round['of'], $who, $round['more'], $round['reach'] );
	}

	private function add_teacher_links() {
		?>
		<span class="tq-cr__addteacher">
			<?php esc_html_e( 'Add teacher:', 'tangnest-thinking-quest' ); ?>
			<a href="<?php echo esc_url( admin_url( 'user-new.php' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'WordPress users (opens a new tab)', 'tangnest-thinking-quest' ); ?></a>
			·
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=tutor-instructors' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Tutor instructors (opens a new tab)', 'tangnest-thinking-quest' ); ?></a>
		</span>
		<?php
	}

	/**
	 * Filters (teacher, status, timetable) and the learner search.
	 *
	 * @param array $data  Overview.
	 * @param array $names Names.
	 */
	private function render_search( array $data, array $names ) {
		$f_teacher = $this->get_int( 'f_teacher' );
		$f_status  = $this->get_key( 'f_status' );
		$f_time    = $this->get_key( 'f_time' );
		$q         = $this->get_text( 'q' );
		$teachers  = array();
		foreach ( $data['rooms'] as $room ) {
			if ( $room['teacher_id'] && isset( $names[ $room['teacher_id'] ] ) ) {
				$teachers[ $room['teacher_id'] ] = $names[ $room['teacher_id'] ];
			}
		}
		?>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="tq-cr__filters">
			<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
			<input type="hidden" name="course" value="<?php echo esc_attr( (string) $data['course_id'] ); ?>">
			<label><?php esc_html_e( 'Teacher', 'tangnest-thinking-quest' ); ?>
				<select name="f_teacher">
					<option value="0"><?php esc_html_e( 'All', 'tangnest-thinking-quest' ); ?></option>
					<?php foreach ( $teachers as $id => $name ) : ?>
						<option value="<?php echo esc_attr( (string) $id ); ?>"<?php selected( $f_teacher, $id ); ?>><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Status', 'tangnest-thinking-quest' ); ?>
				<select name="f_status">
					<option value=""><?php esc_html_e( 'All but archived', 'tangnest-thinking-quest' ); ?></option>
					<?php foreach ( self::status_labels() as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>"<?php selected( $f_status, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label><?php esc_html_e( 'Timetable', 'tangnest-thinking-quest' ); ?>
				<select name="f_time">
					<option value=""><?php esc_html_e( 'All', 'tangnest-thinking-quest' ); ?></option>
					<option value="set"<?php selected( $f_time, 'set' ); ?>><?php esc_html_e( 'Weekly time set', 'tangnest-thinking-quest' ); ?></option>
					<option value="none"<?php selected( $f_time, 'none' ); ?>><?php esc_html_e( 'No time yet', 'tangnest-thinking-quest' ); ?></option>
				</select>
			</label>
			<label><?php esc_html_e( 'Find a learner', 'tangnest-thinking-quest' ); ?>
				<input type="search" name="q" value="<?php echo esc_attr( $q ); ?>">
			</label>
			<button type="submit" class="button"><?php esc_html_e( 'Filter', 'tangnest-thinking-quest' ); ?></button>
		</form>
		<?php
		if ( '' === $q ) {
			return;
		}
		$found = array();
		$all   = $this->service->names( array_keys( $this->service->learners( (int) $data['course_id'] ) ) );
		foreach ( $all as $id => $name ) {
			if ( false !== stripos( $name, $q ) ) {
				$room    = isset( $data['placements'][ $id ] ) ? $data['rooms'][ $data['placements'][ $id ] ] : null;
				$found[] = array( $name, $room );
			}
		}
		echo '<h2 class="screen-reader-text">' . esc_html__( 'Search result', 'tangnest-thinking-quest' ) . '</h2>';
		if ( ! $found ) {
			echo '<p class="tq-cr__found">' . esc_html__( 'No enrolled learner has this name.', 'tangnest-thinking-quest' ) . '</p>';
			return;
		}
		echo '<ul class="tq-cr__found">';
		foreach ( array_slice( $found, 0, 20 ) as $hit ) {
			echo '<li>' . esc_html( $hit[0] ) . ' — ';
			if ( $hit[1] ) {
				echo '<a href="' . esc_url( self::url( array( 'course' => $data['course_id'], 'view' => 'roster', 'room' => $hit[1]['id'] ) ) ) . '">' . esc_html( $hit[1]['name'] ) . '</a>';
			} else {
				esc_html_e( 'Unassigned', 'tangnest-thinking-quest' );
			}
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * @return array<string,string>
	 */
	private static function status_labels() {
		return array(
			'ready'         => __( 'Ready for learners', 'tangnest-thinking-quest' ),
			'active'        => __( 'Active', 'tangnest-thinking-quest' ),
			'full'          => __( 'Full', 'tangnest-thinking-quest' ),
			'paused'        => __( 'Paused', 'tangnest-thinking-quest' ),
			'needs_teacher' => __( 'Needs teacher', 'tangnest-thinking-quest' ),
			'draft'         => __( 'Draft', 'tangnest-thinking-quest' ),
			'archived'      => __( 'Archived', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * @param array $room Room.
	 * @return string
	 */
	private static function status_text( array $room ) {
		if ( 'full' === $room['status'] ) {
			return __( 'Full · 25/25', 'tangnest-thinking-quest' );
		}
		$labels = self::status_labels();
		return $labels[ $room['status'] ] ?? $room['status'];
	}

	/**
	 * @param array $room Room.
	 * @return string "Tuesday 16:00–17:00 (Kigali time)" or "No time yet".
	 */
	public static function time_text( array $room ) {
		return \Tangnest\ThinkingQuest\Frontend\Teacher\ClassroomBar::time_text( $room ); // 0.17.0: shared with the teacher bar.
	}

	/**
	 * The classroom list.
	 *
	 * @param array $data  Overview.
	 * @param array $names Names.
	 */
	private function render_table( array $data, array $names ) {
		$course    = (int) $data['course_id'];
		$f_teacher = $this->get_int( 'f_teacher' );
		$f_status  = $this->get_key( 'f_status' );
		$f_time    = $this->get_key( 'f_time' );
		$rows      = array();
		foreach ( $data['rooms'] as $room ) {
			if ( '' === $f_status && 'archived' === $room['status'] ) {
				continue;
			}
			if ( '' !== $f_status && $f_status !== $room['status'] ) {
				continue;
			}
			if ( $f_teacher > 0 && (int) $room['teacher_id'] !== $f_teacher ) {
				continue;
			}
			$has_time = ! empty( $room['weekday'] ) && '' !== $room['start_time'];
			if ( ( 'set' === $f_time && ! $has_time ) || ( 'none' === $f_time && $has_time ) ) {
				continue;
			}
			$rows[] = $room;
		}
		echo '<h2>' . esc_html__( 'Classrooms', 'tangnest-thinking-quest' ) . '</h2>';
		if ( ! $data['rooms'] ) {
			echo '<p>' . esc_html__( 'No classroom yet. Create the first classroom; it can start with one learner.', 'tangnest-thinking-quest' ) . '</p>';
			return;
		}
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No classroom matches these filters.', 'tangnest-thinking-quest' ) . '</p>';
			return;
		}
		?>
		<table class="widefat striped tq-cr__table">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Order', 'tangnest-thinking-quest' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Classroom', 'tangnest-thinking-quest' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Teacher', 'tangnest-thinking-quest' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Learners', 'tangnest-thinking-quest' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Status', 'tangnest-thinking-quest' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Weekly time', 'tangnest-thinking-quest' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Actions', 'tangnest-thinking-quest' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $rows as $room ) : ?>
				<tr>
					<td data-label="<?php esc_attr_e( 'Order', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( (string) $room['rotation_order'] ); ?></td>
					<th scope="row" data-label="<?php esc_attr_e( 'Classroom', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( $room['name'] ); ?></th>
					<td data-label="<?php esc_attr_e( 'Teacher', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( $room['teacher_id'] && isset( $names[ $room['teacher_id'] ] ) ? $names[ $room['teacher_id'] ] : __( 'No teacher', 'tangnest-thinking-quest' ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Learners', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( $room['count'] . ' / ' . PlacementRules::CAPACITY ); ?></td>
					<td data-label="<?php esc_attr_e( 'Status', 'tangnest-thinking-quest' ); ?>"><span class="tq-cr__status tq-cr__status--<?php echo esc_attr( $room['status'] ); ?>"><?php echo esc_html( self::status_text( $room ) ); ?></span></td>
					<td data-label="<?php esc_attr_e( 'Weekly time', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( self::time_text( $room ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Actions', 'tangnest-thinking-quest' ); ?>" class="tq-cr__rowactions">
						<?php $this->row_actions( $course, $room ); ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Open roster, Edit, Change teacher, Pause / Resume, Archive.
	 *
	 * @param int   $course Course.
	 * @param array $room   Room.
	 */
	private function row_actions( $course, array $room ) {
		/* translators: %s: classroom name. */
		$for = sprintf( __( 'for %s', 'tangnest-thinking-quest' ), $room['name'] );
		echo '<a class="button button-small" href="' . esc_url( self::url( array( 'course' => $course, 'view' => 'roster', 'room' => $room['id'] ) ) ) . '">' . esc_html__( 'Open roster', 'tangnest-thinking-quest' ) . '<span class="screen-reader-text"> ' . esc_html( $for ) . '</span></a> ';
		if ( 'archived' === $room['state'] ) {
			return;
		}
		echo '<a class="button button-small" href="' . esc_url( self::url( array( 'course' => $course, 'view' => 'edit', 'room' => $room['id'] ) ) ) . '">' . esc_html__( 'Edit', 'tangnest-thinking-quest' ) . '<span class="screen-reader-text"> ' . esc_html( $for ) . '</span></a> ';
		echo '<a class="button button-small" href="' . esc_url( self::url( array( 'course' => $course, 'view' => 'teacher', 'room' => $room['id'] ) ) ) . '">' . esc_html__( 'Change teacher', 'tangnest-thinking-quest' ) . '<span class="screen-reader-text"> ' . esc_html( $for ) . '</span></a> ';
		if ( PlacementRules::STATE_READY === $room['state'] ) {
			$this->post_button( 'pause', array( 'room' => $room['id'], 'course' => $course ), __( 'Pause new placements', 'tangnest-thinking-quest' ), $for );
		} elseif ( PlacementRules::STATE_PAUSED === $room['state'] ) {
			$this->post_button( 'resume', array( 'room' => $room['id'], 'course' => $course ), __( 'Resume', 'tangnest-thinking-quest' ), $for );
		}
		if ( 0 === (int) $room['count'] ) {
			$this->post_button( 'archive', array( 'room' => $room['id'], 'course' => $course ), __( 'Archive', 'tangnest-thinking-quest' ), $for );
		} else {
			echo '<span class="tq-cr__hint">' . esc_html__( 'Archive: empty it first', 'tangnest-thinking-quest' ) . '</span>';
		}
	}

	/**
	 * A small POST form with one button (nonce and a new operation id).
	 *
	 * @param string $action Handler suffix.
	 * @param array  $fields Hidden fields.
	 * @param string $label  Button text.
	 * @param string $sr     Screen-reader addition.
	 * @param string $class  Button class.
	 */
	private function post_button( $action, array $fields, $label, $sr = '', $class = 'button button-small' ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="tq-cr__inline">';
		echo '<input type="hidden" name="action" value="' . esc_attr( 'tq_cr_' . $action ) . '">';
		$this->op_field();
		foreach ( $fields as $k => $v ) {
			echo '<input type="hidden" name="' . esc_attr( $k ) . '" value="' . esc_attr( (string) $v ) . '">';
		}
		echo '<button type="submit" class="' . esc_attr( $class ) . '">' . esc_html( $label ) . ( '' !== $sr ? '<span class="screen-reader-text"> ' . esc_html( $sr ) . '</span>' : '' ) . '</button>';
		echo '</form> ';
	}

	private function op_field() {
		wp_nonce_field( ClassroomService::NONCE );
		echo '<input type="hidden" name="op" value="' . esc_attr( wp_generate_uuid4() ) . '">';
	}

	/**
	 * Unassigned learners: Select next N (rounds of 5) or the named exception.
	 *
	 * @param array $data  Overview.
	 * @param array $names Names.
	 */
	private function render_assign( array $data, array $names ) {
		$course = (int) $data['course_id'];
		$open   = array_filter(
			$data['rooms'],
			static function ( $r ) {
				return 'archived' !== $r['state'];
			}
		);
		?>
		<h2 id="tq-cr-assign" tabindex="-1"><?php esc_html_e( 'Assign learners', 'tangnest-thinking-quest' ); ?></h2>
		<?php if ( ! $data['unassigned'] ) : ?>
			<p><?php esc_html_e( 'Every enrolled learner has a classroom. New enrolments appear here.', 'tangnest-thinking-quest' ); ?></p>
			<?php return; ?>
		<?php endif; ?>
		<p><?php esc_html_e( 'Unassigned learners, in enrolment order. Assign in rounds of 5: each teacher gets five learners before the next one starts, and a classroom that fell behind catches up first. You see a preview before anything is saved.', 'tangnest-thinking-quest' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tq-cr__assign">
			<input type="hidden" name="action" value="tq_cr_assign">
			<input type="hidden" name="course" value="<?php echo esc_attr( (string) $course ); ?>">
			<input type="hidden" name="token" value="<?php echo esc_attr( $data['token'] ); ?>">
			<?php $this->op_field(); ?>
			<p class="tq-cr__next">
				<label for="tq-cr-n"><?php esc_html_e( 'Select next', 'tangnest-thinking-quest' ); ?></label>
				<input id="tq-cr-n" type="number" name="n" min="1" max="<?php echo esc_attr( (string) count( $data['unassigned'] ) ); ?>" value="<?php echo esc_attr( (string) min( PlacementRules::GROUP, count( $data['unassigned'] ) ) ); ?>">
				<button type="submit" name="do" value="next" class="button button-primary"><?php esc_html_e( 'Preview next learners', 'tangnest-thinking-quest' ); ?></button>
				<?php
				/* translators: 1: unassigned learners, 2: open seats. */
				echo '<span class="description">' . esc_html( sprintf( __( '%1$d unassigned · %2$d open seats', 'tangnest-thinking-quest' ), count( $data['unassigned'] ), $data['open_seats'] ) ) . '</span>';
				?>
			</p>
			<fieldset class="tq-cr__pick">
				<legend><?php esc_html_e( 'Or choose learners', 'tangnest-thinking-quest' ); ?></legend>
				<ol class="tq-cr__learners">
					<?php foreach ( $data['unassigned'] as $id ) : ?>
						<li><label><input type="checkbox" name="learners[]" value="<?php echo esc_attr( (string) $id ); ?>"> <?php echo esc_html( $names[ $id ] ?? ( '#' . $id ) ); ?></label></li>
					<?php endforeach; ?>
				</ol>
				<p><button type="submit" name="do" value="selected" class="button"><?php esc_html_e( 'Preview chosen learners in rounds of 5', 'tangnest-thinking-quest' ); ?></button></p>
			</fieldset>
			<?php if ( $open ) : ?>
				<fieldset class="tq-cr__exception">
					<legend><?php esc_html_e( 'Exception: put the chosen learners in one classroom', 'tangnest-thinking-quest' ); ?></legend>
					<p class="description"><?php esc_html_e( 'Only for a real timetable or support need. The limit of 25 still applies, the reason is saved, and nobody else is moved.', 'tangnest-thinking-quest' ); ?></p>
					<label for="tq-cr-exroom"><?php esc_html_e( 'Classroom', 'tangnest-thinking-quest' ); ?></label>
					<select id="tq-cr-exroom" name="room">
						<?php foreach ( $open as $room ) : ?>
							<option value="<?php echo esc_attr( (string) $room['id'] ); ?>">
								<?php
								/* translators: 1: classroom, 2: seats left. */
								echo esc_html( sprintf( __( '%1$s (%2$d seats left)', 'tangnest-thinking-quest' ), $room['name'], PlacementRules::seats_left( $room ) ) );
								?>
							</option>
						<?php endforeach; ?>
					</select>
					<label for="tq-cr-reason"><?php esc_html_e( 'Reason (required)', 'tangnest-thinking-quest' ); ?></label>
					<input id="tq-cr-reason" type="text" name="reason" maxlength="200" class="regular-text">
					<button type="submit" name="do" value="exception" class="button"><?php esc_html_e( 'Place chosen learners here', 'tangnest-thinking-quest' ); ?></button>
				</fieldset>
			<?php endif; ?>
		</form>
		<?php
	}

	/**
	 * Latest changes (names on screen only).
	 *
	 * @param array $data  Overview.
	 * @param array $names Names.
	 */
	private function render_history( array $data, array $names ) {
		$events = $this->service->repo()->events( (int) $data['course_id'], 20 );
		if ( ! $events ) {
			return;
		}
		$people = $this->service->names( array_merge( array_column( $events, 'learner_id' ), array_column( $events, 'actor_id' ), array_column( $events, 'old_teacher_id' ), array_column( $events, 'new_teacher_id' ) ) );
		$types  = array(
			'placed'           => __( 'Placed', 'tangnest-thinking-quest' ),
			'placed_exception' => __( 'Placed (exception)', 'tangnest-thinking-quest' ),
			'moved'            => __( 'Moved', 'tangnest-thinking-quest' ),
			'removed'          => __( 'Removed', 'tangnest-thinking-quest' ),
			'teacher_changed'  => __( 'Teacher changed', 'tangnest-thinking-quest' ),
			'paused'           => __( 'Paused', 'tangnest-thinking-quest' ),
			'resumed'          => __( 'Resumed', 'tangnest-thinking-quest' ),
			'archived'         => __( 'Archived', 'tangnest-thinking-quest' ),
			'created'          => __( 'Created', 'tangnest-thinking-quest' ),
			'updated'          => __( 'Edited', 'tangnest-thinking-quest' ),
			'enrolment_ended'  => __( 'Enrolment ended (seat freed, work kept)', 'tangnest-thinking-quest' ),
			'access_on'        => __( 'Teachers see only their own classrooms: turned on', 'tangnest-thinking-quest' ),
			'access_off'       => __( 'Teachers see only their own classrooms: turned off', 'tangnest-thinking-quest' ),
		);
		echo '<h2>' . esc_html__( 'Latest changes', 'tangnest-thinking-quest' ) . '</h2><table class="widefat striped tq-cr__table"><thead><tr><th scope="col">' . esc_html__( 'When (UTC)', 'tangnest-thinking-quest' ) . '</th><th scope="col">' . esc_html__( 'Change', 'tangnest-thinking-quest' ) . '</th><th scope="col">' . esc_html__( 'Classroom', 'tangnest-thinking-quest' ) . '</th><th scope="col">' . esc_html__( 'Learner or teacher', 'tangnest-thinking-quest' ) . '</th><th scope="col">' . esc_html__( 'Reason', 'tangnest-thinking-quest' ) . '</th></tr></thead><tbody>';
		foreach ( $events as $e ) {
			$room = isset( $data['rooms'][ (int) $e['classroom_id'] ] ) ? $data['rooms'][ (int) $e['classroom_id'] ]['name'] : '';
			$who  = (int) $e['learner_id'] > 0 ? ( $people[ (int) $e['learner_id'] ] ?? '#' . (int) $e['learner_id'] ) : ( (int) $e['new_teacher_id'] > 0 ? ( $people[ (int) $e['new_teacher_id'] ] ?? '' ) : '' );
			echo '<tr><td data-label="' . esc_attr__( 'When (UTC)', 'tangnest-thinking-quest' ) . '">' . esc_html( (string) $e['created_at'] ) . '</td><td data-label="' . esc_attr__( 'Change', 'tangnest-thinking-quest' ) . '">' . esc_html( $types[ $e['type'] ] ?? $e['type'] ) . '</td><td data-label="' . esc_attr__( 'Classroom', 'tangnest-thinking-quest' ) . '">' . esc_html( $room ) . '</td><td data-label="' . esc_attr__( 'Learner or teacher', 'tangnest-thinking-quest' ) . '">' . esc_html( $who ) . '</td><td data-label="' . esc_attr__( 'Reason', 'tangnest-thinking-quest' ) . '">' . esc_html( (string) $e['reason'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Create (null) or Edit a classroom.
	 *
	 * @param array      $data Overview.
	 * @param array|null $room Room.
	 */
	private function render_form( array $data, $room ) {
		$course   = (int) $data['course_id'];
		$teachers = $this->service->eligible_teachers( $course );
		$saved    = $this->take_form();
		$v        = array(
			'name'           => $room ? $room['name'] : PlacementRules::suggest_name( $this->service->repo()->names( $course ) ),
			'teacher_id'     => $room ? (int) $room['teacher_id'] : 0,
			'state'          => $room ? $room['state'] : PlacementRules::STATE_READY,
			'weekday'        => $room ? (int) $room['weekday'] : 0,
			'start_time'     => $room ? $room['start_time'] : '',
			'end_time'       => $room ? $room['end_time'] : '',
			'rotation_order' => $room ? (int) $room['rotation_order'] : $this->service->repo()->max_order( $course ) + 1,
		);
		if ( $saved ) {
			$v = array_merge( $v, array_intersect_key( $saved, $v ) );
		}
		$days = array( 1 => __( 'Monday', 'tangnest-thinking-quest' ), __( 'Tuesday', 'tangnest-thinking-quest' ), __( 'Wednesday', 'tangnest-thinking-quest' ), __( 'Thursday', 'tangnest-thinking-quest' ), __( 'Friday', 'tangnest-thinking-quest' ), __( 'Saturday', 'tangnest-thinking-quest' ), __( 'Sunday', 'tangnest-thinking-quest' ) );
		$this->back_link( $course );
		echo '<h2>' . esc_html( $room ? __( 'Edit classroom', 'tangnest-thinking-quest' ) : __( 'Create classroom', 'tangnest-thinking-quest' ) ) . '</h2>';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tq-cr__form">
			<input type="hidden" name="action" value="<?php echo esc_attr( $room ? 'tq_cr_edit' : 'tq_cr_create' ); ?>">
			<input type="hidden" name="course" value="<?php echo esc_attr( (string) $course ); ?>">
			<?php if ( $room ) : ?>
				<input type="hidden" name="room" value="<?php echo esc_attr( (string) $room['id'] ); ?>">
				<input type="hidden" name="version" value="<?php echo esc_attr( (string) $room['version'] ); ?>">
			<?php endif; ?>
			<?php $this->op_field(); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="tq-cr-name"><?php esc_html_e( 'Name', 'tangnest-thinking-quest' ); ?></label></th>
					<td><input id="tq-cr-name" name="name" type="text" maxlength="60" class="regular-text" required value="<?php echo esc_attr( (string) $v['name'] ); ?>"></td>
				</tr>
				<?php if ( ! $room ) : ?>
					<tr>
						<th scope="row"><label for="tq-cr-teacher"><?php esc_html_e( 'Teacher', 'tangnest-thinking-quest' ); ?></label></th>
						<td>
							<select id="tq-cr-teacher" name="teacher_id">
								<option value="0"><?php esc_html_e( 'No teacher yet', 'tangnest-thinking-quest' ); ?></option>
								<?php foreach ( $teachers as $id => $name ) : ?>
									<option value="<?php echo esc_attr( (string) $id ); ?>"<?php selected( (int) $v['teacher_id'], $id ); ?>><?php echo esc_html( $name ); ?></option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Only approved Tutor instructors of this course can lead a classroom. Someone missing?', 'tangnest-thinking-quest' ); ?> <?php $this->add_teacher_links(); ?></p>
						</td>
					</tr>
				<?php else : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Teacher', 'tangnest-thinking-quest' ); ?></th>
						<td><a href="<?php echo esc_url( self::url( array( 'course' => $course, 'view' => 'teacher', 'room' => $room['id'] ) ) ); ?>"><?php esc_html_e( 'Change teacher', 'tangnest-thinking-quest' ); ?></a></td>
					</tr>
				<?php endif; ?>
				<tr>
					<th scope="row"><?php esc_html_e( 'Size', 'tangnest-thinking-quest' ); ?></th>
					<td><strong><?php esc_html_e( 'Maximum 25 learners', 'tangnest-thinking-quest' ); ?></strong> <span class="description"><?php esc_html_e( '(fixed rule; a classroom can start with one learner)', 'tangnest-thinking-quest' ); ?></span></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Weekly time (Kigali time, optional)', 'tangnest-thinking-quest' ); ?></th>
					<td class="tq-cr__time">
						<label for="tq-cr-day"><?php esc_html_e( 'Day', 'tangnest-thinking-quest' ); ?></label>
						<select id="tq-cr-day" name="weekday">
							<option value=""><?php esc_html_e( 'Not known yet', 'tangnest-thinking-quest' ); ?></option>
							<?php foreach ( $days as $n => $day ) : ?>
								<option value="<?php echo esc_attr( (string) $n ); ?>"<?php selected( (int) $v['weekday'], $n ); ?>><?php echo esc_html( $day ); ?></option>
							<?php endforeach; ?>
						</select>
						<label for="tq-cr-start"><?php esc_html_e( 'Start', 'tangnest-thinking-quest' ); ?></label>
						<input id="tq-cr-start" type="time" name="start_time" value="<?php echo esc_attr( (string) $v['start_time'] ); ?>">
						<label for="tq-cr-end"><?php esc_html_e( 'End', 'tangnest-thinking-quest' ); ?></label>
						<input id="tq-cr-end" type="time" name="end_time" value="<?php echo esc_attr( (string) $v['end_time'] ); ?>">
						<p class="description"><?php esc_html_e( 'Plain text for people. Leave it empty when the time is not known yet. A meeting link is added later with Live classes.', 'tangnest-thinking-quest' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="tq-cr-order"><?php esc_html_e( 'Order in the rounds', 'tangnest-thinking-quest' ); ?></label></th>
					<td><input id="tq-cr-order" type="number" name="rotation_order" min="1" max="999" value="<?php echo esc_attr( (string) $v['rotation_order'] ); ?>"> <span class="description"><?php esc_html_e( '1 = first teacher (A), 2 = second (B), …', 'tangnest-thinking-quest' ); ?></span></td>
				</tr>
				<?php if ( ! $room || in_array( $room['state'], array( PlacementRules::STATE_DRAFT, PlacementRules::STATE_READY ), true ) ) : ?>
					<tr>
						<th scope="row"><?php esc_html_e( 'Status', 'tangnest-thinking-quest' ); ?></th>
						<td>
							<fieldset>
								<legend class="screen-reader-text"><?php esc_html_e( 'Status', 'tangnest-thinking-quest' ); ?></legend>
								<label><input type="radio" name="state" value="ready"<?php checked( $v['state'], 'ready' ); ?>> <?php esc_html_e( 'Ready for learners (needs a teacher)', 'tangnest-thinking-quest' ); ?></label><br>
								<label><input type="radio" name="state" value="draft"<?php checked( $v['state'], 'draft' ); ?>> <?php esc_html_e( 'Draft (takes no learners)', 'tangnest-thinking-quest' ); ?></label>
							</fieldset>
						</td>
					</tr>
				<?php endif; ?>
			</table>
			<p><button type="submit" class="button button-primary"><?php echo esc_html( $room ? __( 'Save classroom', 'tangnest-thinking-quest' ) : __( 'Create classroom', 'tangnest-thinking-quest' ) ); ?></button></p>
		</form>
		<?php
	}

	/**
	 * One classroom's learners with Move and Remove.
	 *
	 * @param array $data Overview.
	 * @param array $room Room.
	 */
	private function render_roster( array $data, array $room ) {
		$course  = (int) $data['course_id'];
		$roster  = $this->service->repo()->roster( (int) $room['id'] );
		$names   = $this->service->names( array_merge( $roster, array( $room['teacher_id'] ) ) );
		$targets = array_filter(
			$data['rooms'],
			static function ( $r ) use ( $room ) {
				return (int) $r['id'] !== (int) $room['id'] && 'archived' !== $r['state'];
			}
		);
		$this->back_link( $course );
		/* translators: %s: classroom name. */
		echo '<h2>' . esc_html( sprintf( __( 'Roster: %s', 'tangnest-thinking-quest' ), $room['name'] ) ) . '</h2>';
		$this->room_facts( $room, $names );
		if ( ! $roster ) {
			echo '<p>' . esc_html__( 'No learners in this classroom yet.', 'tangnest-thinking-quest' ) . '</p>';
			return;
		}
		?>
		<table class="widefat striped tq-cr__table">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Learner', 'tangnest-thinking-quest' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Move learner', 'tangnest-thinking-quest' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Remove', 'tangnest-thinking-quest' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $roster as $id ) : ?>
				<?php $name = $names[ $id ] ?? ( '#' . $id ); ?>
				<tr>
					<th scope="row" data-label="<?php esc_attr_e( 'Learner', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( $name ); ?></th>
					<td data-label="<?php esc_attr_e( 'Move learner', 'tangnest-thinking-quest' ); ?>">
						<?php if ( $targets ) : ?>
							<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="tq-cr__inline">
								<input type="hidden" name="page" value="<?php echo esc_attr( self::SLUG ); ?>">
								<input type="hidden" name="course" value="<?php echo esc_attr( (string) $course ); ?>">
								<input type="hidden" name="view" value="move">
								<input type="hidden" name="learner" value="<?php echo esc_attr( (string) $id ); ?>">
								<label class="screen-reader-text" for="tq-cr-to-<?php echo esc_attr( (string) $id ); ?>">
									<?php
									/* translators: %s: learner name. */
									echo esc_html( sprintf( __( 'Move %s to', 'tangnest-thinking-quest' ), $name ) );
									?>
								</label>
								<select id="tq-cr-to-<?php echo esc_attr( (string) $id ); ?>" name="to">
									<?php foreach ( $targets as $t ) : ?>
										<option value="<?php echo esc_attr( (string) $t['id'] ); ?>">
											<?php
											/* translators: 1: classroom, 2: learners. */
											echo esc_html( sprintf( __( '%1$s (%2$d/25)', 'tangnest-thinking-quest' ), $t['name'], $t['count'] ) );
											?>
										</option>
									<?php endforeach; ?>
								</select>
								<button type="submit" class="button button-small"><?php esc_html_e( 'Preview move', 'tangnest-thinking-quest' ); ?><span class="screen-reader-text"> <?php echo esc_html( $name ); ?></span></button>
							</form>
						<?php else : ?>
							<span class="tq-cr__hint"><?php esc_html_e( 'No other classroom', 'tangnest-thinking-quest' ); ?></span>
						<?php endif; ?>
					</td>
					<td data-label="<?php esc_attr_e( 'Remove', 'tangnest-thinking-quest' ); ?>">
						<?php $this->post_button( 'remove', array( 'course' => $course, 'learner' => $id, 'room' => $room['id'] ), __( 'Remove from classroom', 'tangnest-thinking-quest' ), $name ); ?>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Moving or removing a learner keeps all their work, messages, reviews, exam attempts and badges.', 'tangnest-thinking-quest' ); ?></p>
		<?php
	}

	/**
	 * Teacher, time, learners, status.
	 *
	 * @param array $room  Room.
	 * @param array $names Names.
	 */
	private function room_facts( array $room, array $names ) {
		echo '<ul class="tq-cr__facts">';
		echo '<li><strong>' . esc_html__( 'Teacher:', 'tangnest-thinking-quest' ) . '</strong> ' . esc_html( $room['teacher_id'] && isset( $names[ $room['teacher_id'] ] ) ? $names[ $room['teacher_id'] ] : __( 'No teacher', 'tangnest-thinking-quest' ) ) . '</li>';
		echo '<li><strong>' . esc_html__( 'Weekly time:', 'tangnest-thinking-quest' ) . '</strong> ' . esc_html( self::time_text( $room ) ) . '</li>';
		echo '<li><strong>' . esc_html__( 'Learners:', 'tangnest-thinking-quest' ) . '</strong> ' . esc_html( $room['count'] . ' / ' . PlacementRules::CAPACITY ) . '</li>';
		echo '<li><strong>' . esc_html__( 'Status:', 'tangnest-thinking-quest' ) . '</strong> ' . esc_html( self::status_text( $room ) ) . '</li>';
		echo '</ul>';
	}

	/**
	 * Move preview: old and new classroom, teachers, times and space, then Confirm.
	 *
	 * @param array $data Overview.
	 */
	private function render_move( array $data ) {
		$course  = (int) $data['course_id'];
		$learner = $this->get_int( 'learner' );
		$to      = $this->get_int( 'to' );
		$from    = $data['placements'][ $learner ] ?? 0;
		if ( ! $from || ! isset( $data['rooms'][ $to ] ) || $to === $from ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'This move is not possible any more. Open the roster again.', 'tangnest-thinking-quest' ) . '</p></div>';
			$this->render_list( $data );
			return;
		}
		$a     = $data['rooms'][ $from ];
		$b     = $data['rooms'][ $to ];
		$names = $this->service->names( array( $learner, $a['teacher_id'], $b['teacher_id'] ) );
		$this->back_link( $course, array( 'view' => 'roster', 'room' => $from ) );
		/* translators: %s: learner name. */
		echo '<h2>' . esc_html( sprintf( __( 'Move %s', 'tangnest-thinking-quest' ), $names[ $learner ] ?? '' ) ) . '</h2>';
		?>
		<div class="tq-cr__compare">
			<div><h3><?php esc_html_e( 'Now', 'tangnest-thinking-quest' ); ?>: <?php echo esc_html( $a['name'] ); ?></h3><?php $this->room_facts( $a, $names ); ?></div>
			<div><h3><?php esc_html_e( 'After the move', 'tangnest-thinking-quest' ); ?>: <?php echo esc_html( $b['name'] ); ?></h3><?php $this->room_facts( $b, $names ); ?>
				<?php
				/* translators: %d: seats. */
				echo '<p>' . esc_html( sprintf( _n( '%d seat left.', '%d seats left.', PlacementRules::seats_left( $b ), 'tangnest-thinking-quest' ), PlacementRules::seats_left( $b ) ) ) . '</p>';
				?>
			</div>
		</div>
		<?php if ( '' !== $b['blocked'] && PlacementRules::WHY_FULL !== $b['blocked'] ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'This classroom cannot take learners now (draft, paused or without a teacher).', 'tangnest-thinking-quest' ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'All work, messages, reviews, exam attempts and badges stay with the learner. No new enrolment or payment is made.', 'tangnest-thinking-quest' ); ?></p>
		<?php
		$this->post_button(
			'move',
			array(
				'course'  => $course,
				'learner' => $learner,
				'to'      => $to,
				'token'   => $data['token'],
			),
			__( 'Confirm move', 'tangnest-thinking-quest' ),
			'',
			'button button-primary'
		);
		echo '<a class="button" href="' . esc_url( self::url( array( 'course' => $course, 'view' => 'roster', 'room' => $from ) ) ) . '">' . esc_html__( 'Cancel', 'tangnest-thinking-quest' ) . '</a>';
	}

	/**
	 * Change teacher: candidates with their workload and open reviews.
	 *
	 * @param array $data Overview.
	 * @param array $room Room.
	 */
	private function render_teacher( array $data, array $room ) {
		$course   = (int) $data['course_id'];
		$teachers = $this->service->eligible_teachers( $course );
		$names    = $this->service->names( array( $room['teacher_id'] ) ) + $teachers;
		$open     = $this->service->room_open_reviews( $room );
		$this->back_link( $course );
		/* translators: %s: classroom name. */
		echo '<h2>' . esc_html( sprintf( __( 'Change teacher: %s', 'tangnest-thinking-quest' ), $room['name'] ) ) . '</h2>';
		$this->room_facts( $room, $names );
		/* translators: 1: learners, 2: open reviews. */
		echo '<p>' . esc_html( sprintf( __( 'Learners affected: %1$d. Work waiting for a review in this classroom: %2$d.', 'tangnest-thinking-quest' ), $room['count'], $open ) ) . '</p>';
		?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tq_cr_teacher">
			<input type="hidden" name="course" value="<?php echo esc_attr( (string) $course ); ?>">
			<input type="hidden" name="room" value="<?php echo esc_attr( (string) $room['id'] ); ?>">
			<input type="hidden" name="version" value="<?php echo esc_attr( (string) $room['version'] ); ?>">
			<?php $this->op_field(); ?>
			<fieldset>
				<legend><?php esc_html_e( 'New teacher', 'tangnest-thinking-quest' ); ?></legend>
				<table class="widefat striped tq-cr__table">
					<thead><tr>
						<th scope="col"><?php esc_html_e( 'Teacher', 'tangnest-thinking-quest' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Classrooms now', 'tangnest-thinking-quest' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Learners now', 'tangnest-thinking-quest' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Open reviews now', 'tangnest-thinking-quest' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Timetable', 'tangnest-thinking-quest' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $teachers as $id => $name ) : ?>
						<?php
						if ( (int) $id === (int) $room['teacher_id'] ) {
							continue;
						}
						$load    = $this->service->workload( $id );
						$overlap = $this->service->overlaps( $id, $room, (int) $room['id'] );
						?>
						<tr>
							<th scope="row" data-label="<?php esc_attr_e( 'Teacher', 'tangnest-thinking-quest' ); ?>"><label><input type="radio" name="teacher_id" value="<?php echo esc_attr( (string) $id ); ?>"> <?php echo esc_html( $name ); ?></label></th>
							<td data-label="<?php esc_attr_e( 'Classrooms now', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( (string) $load['classrooms'] ); ?></td>
							<td data-label="<?php esc_attr_e( 'Learners now', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( (string) $load['learners'] ); ?></td>
							<td data-label="<?php esc_attr_e( 'Open reviews now', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( (string) $load['open_reviews'] ); ?></td>
							<td data-label="<?php esc_attr_e( 'Timetable', 'tangnest-thinking-quest' ); ?>">
								<?php
								if ( $overlap ) {
									/* translators: %s: classroom names. */
									echo esc_html( sprintf( __( 'Overlaps with %s', 'tangnest-thinking-quest' ), implode( ', ', array_column( $overlap, 'name' ) ) ) );
								} else {
									esc_html_e( 'No overlap known', 'tangnest-thinking-quest' );
								}
								?>
							</td>
						</tr>
					<?php endforeach; ?>
					<?php if ( $room['teacher_id'] ) : ?>
						<tr>
							<th scope="row" data-label="<?php esc_attr_e( 'Teacher', 'tangnest-thinking-quest' ); ?>"><label><input type="radio" name="teacher_id" value="0"> <?php esc_html_e( 'No teacher (the classroom needs a teacher; no new learners)', 'tangnest-thinking-quest' ); ?></label></th>
							<td colspan="4"></td>
						</tr>
					<?php endif; ?>
					</tbody>
				</table>
			</fieldset>
			<p class="description"><?php esc_html_e( 'Only approved Tutor instructors of this course are listed.', 'tangnest-thinking-quest' ); ?> <?php $this->add_teacher_links(); ?></p>
			<p class="description"><?php echo esc_html( $this->classes && $this->classes->is_on( (int) $room['course_id'] ) ? __( 'Messages and reviews keep their original author and time. The new teacher sees the learners\' history and open reviews at once; the old teacher loses access at once.', 'tangnest-thinking-quest' ) : __( 'Messages and reviews keep their original author and time. While "Teachers see only their own classrooms" is off, every course instructor sees the whole course.', 'tangnest-thinking-quest' ) ); ?></p>
			<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Confirm teacher', 'tangnest-thinking-quest' ); ?></button></p>
		</form>
		<?php
	}

	/**
	 * Rounds preview: before and after counts, names, next teacher; Confirm or Cancel.
	 *
	 * @param array $data Overview.
	 */
	private function render_preview( array $data ) {
		$course  = (int) $data['course_id'];
		$preview = get_transient( self::PREVIEW . get_current_user_id() );
		if ( ! is_array( $preview ) || (int) $preview['course'] !== $course ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'This preview has expired. Make a new one.', 'tangnest-thinking-quest' ) . '</p></div>';
			$this->render_list( $data );
			return;
		}
		$plan  = $preview['plan'];
		$rooms = $data['rooms'];
		$names = $this->service->names( array_merge( array_keys( $plan['placements'] ), array_keys( $plan['unplaced'] ), array_column( $rooms, 'teacher_id' ) ) );
		$this->back_link( $course );
		echo '<h2>' . esc_html__( 'Preview: assign in rounds of 5', 'tangnest-thinking-quest' ) . '</h2>';
		if ( $preview['token'] !== $data['token'] ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The classrooms changed after this preview was made. Confirm will be refused; make a new preview.', 'tangnest-thinking-quest' ) . '</p></div>';
		}
		?>
		<table class="widefat striped tq-cr__table">
			<thead><tr>
				<th scope="col"><?php esc_html_e( 'Classroom', 'tangnest-thinking-quest' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Teacher', 'tangnest-thinking-quest' ); ?></th>
				<th scope="col"><?php esc_html_e( 'Before', 'tangnest-thinking-quest' ); ?></th>
				<th scope="col"><?php esc_html_e( 'After', 'tangnest-thinking-quest' ); ?></th>
			</tr></thead>
			<tbody>
			<?php foreach ( $rooms as $room ) : ?>
				<?php
				if ( ! isset( $plan['before'][ $room['id'] ] ) ) {
					continue;
				}
				$before = (int) $plan['before'][ $room['id'] ];
				$after  = (int) $plan['after'][ $room['id'] ];
				?>
				<tr<?php echo $after !== $before ? ' class="tq-cr__changed"' : ''; ?>>
					<th scope="row" data-label="<?php esc_attr_e( 'Classroom', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( $room['name'] ); ?></th>
					<td data-label="<?php esc_attr_e( 'Teacher', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( $names[ $room['teacher_id'] ] ?? __( 'No teacher', 'tangnest-thinking-quest' ) ); ?></td>
					<td data-label="<?php esc_attr_e( 'Before', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( $before . ' / 25' ); ?></td>
					<td data-label="<?php esc_attr_e( 'After', 'tangnest-thinking-quest' ); ?>"><?php echo esc_html( $after . ' / 25' ); ?><?php echo $after > $before ? ' <span class="tq-cr__plus">(+' . esc_html( (string) ( $after - $before ) ) . ')</span>' : ''; ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( $plan['placements'] ) : ?>
			<h3><?php esc_html_e( 'Learners to place', 'tangnest-thinking-quest' ); ?></h3>
			<ol class="tq-cr__plan">
				<?php foreach ( $plan['placements'] as $learner => $room_id ) : ?>
					<li><?php echo esc_html( ( $names[ $learner ] ?? '#' . $learner ) . ' → ' . ( $rooms[ $room_id ]['name'] ?? '' ) ); ?></li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
		<?php if ( $plan['unplaced'] ) : ?>
			<div class="notice notice-warning inline">
				<p><strong><?php esc_html_e( 'No seat for these learners. They stay in Unassigned:', 'tangnest-thinking-quest' ); ?></strong> <?php echo esc_html( implode( ', ', array_map( static function ( $id ) use ( $names ) { return $names[ $id ] ?? '#' . $id; }, array_keys( $plan['unplaced'] ) ) ) ); ?></p>
				<p><a href="<?php echo esc_url( self::url( array( 'course' => $course, 'view' => 'create' ) ) ); ?>"><?php esc_html_e( 'Create next classroom', 'tangnest-thinking-quest' ); ?></a></p>
			</div>
		<?php endif; ?>
		<?php
		$after_rooms = $rooms;
		foreach ( $after_rooms as $id => $r ) {
			if ( isset( $plan['after'][ $id ] ) ) {
				$after_rooms[ $id ]['count'] = (int) $plan['after'][ $id ];
			}
		}
		$active = array_filter(
			$after_rooms,
			static function ( $r ) {
				return 'archived' !== $r['state'];
			}
		);
		/* translators: %s: round text. */
		echo '<p class="tq-cr__round">' . esc_html( sprintf( __( 'After this: %s', 'tangnest-thinking-quest' ), $this->round_text( PlacementRules::round_info( $active ), $after_rooms, $names ) ) ) . '</p>';
		if ( $plan['placements'] ) :
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="tq-cr__inline">
				<input type="hidden" name="action" value="tq_cr_confirm">
				<input type="hidden" name="course" value="<?php echo esc_attr( (string) $course ); ?>">
				<input type="hidden" name="op" value="<?php echo esc_attr( (string) $preview['op'] ); ?>">
				<?php wp_nonce_field( ClassroomService::NONCE ); ?>
				<button type="submit" class="button button-primary">
					<?php
					/* translators: %d: learners. */
					echo esc_html( sprintf( _n( 'Confirm: place %d learner', 'Confirm: place %d learners', count( $plan['placements'] ), 'tangnest-thinking-quest' ), count( $plan['placements'] ) ) );
					?>
				</button>
			</form>
			<?php
		endif;
		echo ' <a class="button" href="' . esc_url( self::url( array( 'course' => $course ) ) ) . '">' . esc_html__( 'Cancel', 'tangnest-thinking-quest' ) . '</a>';
	}

	/**
	 * @param int   $course Course.
	 * @param array $args   Extra args.
	 */
	private function back_link( $course, array $args = array() ) {
		echo '<p><a href="' . esc_url( self::url( array_merge( array( 'course' => $course ), $args ) ) ) . '">← ' . esc_html__( 'Back to classrooms', 'tangnest-thinking-quest' ) . '</a></p>';
	}

	/**
	 * @param array $data Overview.
	 * @return array|null
	 */
	private function room_from_get( array $data ) {
		$id = $this->get_int( 'room' );
		return $data['rooms'][ $id ] ?? null;
	}

	/* ------------------------------------------------------------------
	 * Handlers (admin-post.php)
	 * ------------------------------------------------------------------ */

	public function handle_create() {
		$this->guard();
		$course = $this->post_int( 'course' );
		$fields = $this->form_fields( true );
		$r      = $this->service->create( $course, $fields, $this->post_text( 'op' ), $this->nonce() );
		if ( ! $r['ok'] ) {
			$this->keep_form( $fields );
			$this->finish( $r, array( 'course' => $course, 'view' => 'create' ) );
		}
		$this->finish( $r, array( 'course' => $course ) );
	}

	public function handle_edit() {
		$this->guard();
		$course = $this->post_int( 'course' );
		$room   = $this->post_int( 'room' );
		$r      = $this->service->edit( $room, $this->form_fields( false ), $this->post_int( 'version' ), $this->post_text( 'op' ), $this->nonce() );
		$this->finish( $r, $r['ok'] ? array( 'course' => $course ) : array( 'course' => $course, 'view' => 'edit', 'room' => $room ) );
	}

	public function handle_teacher() {
		$this->guard();
		$course  = $this->post_int( 'course' );
		$room    = $this->post_int( 'room' );
		$teacher = isset( $_POST['teacher_id'] ) ? $this->post_int( 'teacher_id' ) : -1; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in the service.
		if ( $teacher < 0 ) {
			$this->finish( array( 'ok' => false, 'message' => __( 'Choose the new teacher.', 'tangnest-thinking-quest' ), 'warnings' => array() ), array( 'course' => $course, 'view' => 'teacher', 'room' => $room ) );
		}
		$r = $this->service->change_teacher( $room, $teacher, $this->post_int( 'version' ), $this->post_text( 'op' ), $this->nonce() );
		$this->finish( $r, $r['ok'] ? array( 'course' => $course ) : array( 'course' => $course, 'view' => 'teacher', 'room' => $room ) );
	}

	public function handle_pause() {
		$this->guard();
		$this->finish( $this->service->set_paused( $this->post_int( 'room' ), true, $this->post_text( 'op' ), $this->nonce() ), array( 'course' => $this->post_int( 'course' ) ) );
	}

	public function handle_resume() {
		$this->guard();
		$this->finish( $this->service->set_paused( $this->post_int( 'room' ), false, $this->post_text( 'op' ), $this->nonce() ), array( 'course' => $this->post_int( 'course' ) ) );
	}

	public function handle_archive() {
		$this->guard();
		$this->finish( $this->service->archive( $this->post_int( 'room' ), $this->post_text( 'op' ), $this->nonce() ), array( 'course' => $this->post_int( 'course' ) ) );
	}

	/**
	 * Preview (next N or chosen) or the named exception.
	 */
	public function handle_assign() {
		$this->guard();
		$course = $this->post_int( 'course' );
		$do     = $this->post_text( 'do' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		$chosen = isset( $_POST['learners'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['learners'] ) ) : array();
		if ( 'exception' === $do ) {
			$r = $this->service->place_exception( $course, $this->post_int( 'room' ), $chosen, $this->post_text( 'reason' ), $this->post_text( 'op' ), $this->post_text( 'token' ), $this->nonce() );
			$this->finish( $r, array( 'course' => $course ) );
		}
		$learners = 'next' === $do ? $this->service->next_unassigned( $course, $this->post_int( 'n' ) ) : $chosen;
		if ( ! $learners ) {
			$this->finish( array( 'ok' => false, 'message' => __( 'Choose at least one learner.', 'tangnest-thinking-quest' ), 'warnings' => array() ), array( 'course' => $course ) );
		}
		$preview = $this->service->preview_rounds( $course, $learners );
		set_transient(
			self::PREVIEW . get_current_user_id(),
			array(
				'course' => $course,
				'op'     => ClassroomService::clean_operation( $this->post_text( 'op' ) ) ? $this->post_text( 'op' ) : wp_generate_uuid4(),
				'token'  => $preview['token'],
				'plan'   => $preview['plan'],
			),
			30 * MINUTE_IN_SECONDS
		);
		wp_safe_redirect( self::url( array( 'course' => $course, 'view' => 'preview' ) ) );
		exit;
	}

	public function handle_confirm() {
		$this->guard();
		$course  = $this->post_int( 'course' );
		$op      = $this->post_text( 'op' );
		$preview = get_transient( self::PREVIEW . get_current_user_id() );
		if ( ! is_array( $preview ) || (int) $preview['course'] !== $course || (string) $preview['op'] !== $op ) {
			$r = $this->service->repo()->operation_done( ClassroomService::clean_operation( $op ) )
				? array( 'ok' => true, 'message' => __( 'This change was already saved. Nothing was done twice.', 'tangnest-thinking-quest' ) )
				: array( 'ok' => false, 'message' => __( 'This preview has expired. Make a new one.', 'tangnest-thinking-quest' ) );
			$this->finish( $r, array( 'course' => $course ) );
		}
		$r = $this->service->confirm_rounds( $course, $op, $preview['token'], $preview['plan']['placements'], $this->nonce() );
		$this->finish( $r, array( 'course' => $course ) );
	}

	public function handle_move() {
		$this->guard();
		$course = $this->post_int( 'course' );
		$r      = $this->service->move( $course, $this->post_int( 'learner' ), $this->post_int( 'to' ), $this->post_text( 'op' ), $this->post_text( 'token' ), $this->nonce() );
		$back   = $r['ok'] ? array( 'course' => $course, 'view' => 'roster', 'room' => (int) $r['to'] ) : array( 'course' => $course );
		$this->finish( $r, $back );
	}

	public function handle_remove() {
		$this->guard();
		$course = $this->post_int( 'course' );
		$r      = $this->service->remove( $course, $this->post_int( 'learner' ), $this->post_text( 'op' ), $this->nonce() );
		$this->finish( $r, array( 'course' => $course, 'view' => 'roster', 'room' => $this->post_int( 'room' ) ) );
	}

	/* ------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	private function guard() {
		if ( ! $this->service->can_manage() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tangnest-thinking-quest' ), 403 );
		}
		check_admin_referer( ClassroomService::NONCE );
	}

	/** @return string */
	private function nonce() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- this is the nonce.
		return isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
	}

	/**
	 * @param bool $with_teacher Include the teacher (create only).
	 * @return array
	 */
	private function form_fields( $with_teacher ) {
		$f = array(
			'name'           => $this->post_text( 'name' ),
			'state'          => $this->post_text( 'state' ),
			'weekday'        => $this->post_text( 'weekday' ),
			'start_time'     => $this->post_text( 'start_time' ),
			'end_time'       => $this->post_text( 'end_time' ),
			'rotation_order' => $this->post_int( 'rotation_order' ),
		);
		if ( $with_teacher ) {
			$f['teacher_id'] = $this->post_int( 'teacher_id' );
		}
		return $f;
	}

	/**
	 * Keeps the create form's values for one redirect.
	 *
	 * @param array $fields Fields.
	 */
	private function keep_form( array $fields ) {
		set_transient( 'tq_cr_form_' . get_current_user_id(), $fields, 10 * MINUTE_IN_SECONDS );
	}

	/**
	 * @return array|null
	 */
	private function take_form() {
		$key = 'tq_cr_form_' . get_current_user_id();
		$v   = get_transient( $key );
		if ( is_array( $v ) ) {
			delete_transient( $key );
			return $v;
		}
		return null;
	}

	/**
	 * @param string $key Field.
	 * @return int
	 */
	private function post_int( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		return isset( $_POST[ $key ] ) ? absint( wp_unslash( $_POST[ $key ] ) ) : 0;
	}

	/**
	 * @param string $key Field.
	 * @return string
	 */
	private function post_text( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked in guard().
		return isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}

	/**
	 * @param string $key Query arg.
	 * @return int
	 */
	private function get_int( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		return isset( $_GET[ $key ] ) ? absint( wp_unslash( $_GET[ $key ] ) ) : 0;
	}

	/**
	 * @param string $key Query arg.
	 * @return string
	 */
	private function get_key( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		return isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ? sanitize_key( wp_unslash( $_GET[ $key ] ) ) : '';
	}

	/**
	 * @param string $key Query arg.
	 * @return string
	 */
	private function get_text( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		return isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	}

	private function result_notice() {
		if ( '' === $this->get_key( 'tq_result' ) ) {
			return;
		}
		$key    = 'tq_admin_result_' . get_current_user_id();
		$result = get_transient( $key );
		delete_transient( $key );
		if ( ! is_array( $result ) || empty( $result['message'] ) ) {
			return;
		}
		$class = 'error' === $result['type'] ? 'notice-error' : 'notice-success';
		echo '<div class="notice ' . esc_attr( $class ) . '" role="status"><p>' . esc_html( $result['message'] ) . '</p>';
		foreach ( (array) ( $result['warnings'] ?? array() ) as $w ) {
			echo '<p class="tq-cr__warn">' . esc_html( (string) $w ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * @param array $r    Service result.
	 * @param array $args Query args of the screen to return to.
	 */
	private function finish( array $r, array $args ) {
		set_transient(
			'tq_admin_result_' . get_current_user_id(),
			array(
				'type'     => ! empty( $r['ok'] ) ? 'success' : 'error',
				'message'  => (string) ( $r['message'] ?? '' ),
				'warnings' => (array) ( $r['warnings'] ?? array() ),
			),
			5 * MINUTE_IN_SECONDS
		);
		wp_safe_redirect( self::url( array_merge( $args, array( 'tq_result' => '1' ) ) ) );
		exit;
	}
}
