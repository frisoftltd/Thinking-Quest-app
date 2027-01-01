<?php
/**
 * The learner menu and the white top bar (0.7.0; 0.7.1: the look of the Chapter 1 workspace
 * page: Tangnest logo, line icons, top bar with the learner's name, the chapter selector and,
 * for staff only, the Learner / Teacher switch).
 *
 * Rendered on the server inside the chapter (no-JS fallback: a plain list at the top). On the
 * mapped lesson, assets/src/learner/workspace.js moves the menu to <body> as a fixed 220px
 * sidebar; at 960px or less it becomes a drawer opened by the menu button in the top bar. Parts
 * that are not built yet say "Opening soon" and are not links. Only used when Migration012 has
 * finished.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Frontend\Home\DashboardChrome;
use Tangnest\ThinkingQuest\Frontend\Teacher\TeacherShell;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LearnerMenu {

	/**
	 * Line icons (24 x 24, stroke), drawn like the workspace page's.
	 */
	const ICONS = array(
		'grid'      => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
		'users'     => 'M16 21v-2a5 5 0 0 0-5-5H7a5 5 0 0 0-5 5v2 M13 7a4 4 0 1 1-8 0 4 4 0 1 1 8 0 M17 4q6 3 0 6 M18 14q4 1 4 6',
		'clipboard' => 'M9 5H4v16h16V5h-5 M9 3h6v4H9z M8 13l3 3 5-6',
		'folder'    => 'M2 6V4h8l3 3h9v13H2z M2 10h20',
		'doc'       => 'M5 3h10l4 4v14H5z M9 11h6 M9 15h4 M14 3v5h5',
		'medal'     => 'M18 9a6 6 0 1 1-12 0 6 6 0 1 1 12 0 M8 14l-2 8 6-3 6 3-2-8',
		'mail'      => 'M2 5h20v14H2z M2 6l10 7L22 6',
		'chart'     => 'M3 3v18h18 M8 16v-5 M13 16V5 M18 16V9',
		'arrow'     => 'M5 12h14m-6-6 6 6-6 6',
		'menu'      => 'M3 5h18 M3 12h18 M3 19h18',
		'back'      => 'M15 6l-6 6 6 6',
		'chevron'   => 'M9 5l7 7-7 7',
		'close'     => 'M6 6l12 12 M18 6L6 18',
		'video'     => 'M3 7h12v10H3z M15 10.5l6-3.5v10l-6-3.5', // 0.10.0
		'bell'      => 'M6 16V11a6 6 0 1 1 12 0v5l2 2H4z M10 20.5a2 2 0 0 0 4 0', // 0.10.0
		'calendar'  => 'M4 6h16v15H4z M4 10h16 M8 3v5 M16 3v5', // 0.10.0
	);

	/**
	 * An inline line icon (hidden from screen readers).
	 *
	 * @param string $name Key of ICONS.
	 * @param int    $size Width and height in px.
	 * @return string Safe HTML.
	 */
	public static function icon( $name, $size = 19 ) {
		$path = isset( self::ICONS[ $name ] ) ? self::ICONS[ $name ] : '';
		$size = (int) $size;
		return '<svg class="tq-ic" aria-hidden="true" focusable="false" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="' . esc_attr( $path ) . '"/></svg>';
	}

	/**
	 * The Tangnest mark (turquoise T with white wings).
	 *
	 * @return string Safe HTML.
	 */
	public static function logo_mark() {
		return '<svg class="tq-logo__mark" aria-hidden="true" focusable="false" width="35" height="38" viewBox="0 0 40 40"><path fill="#06d5d9" d="M0 3h40l-6 8H24v26l-8-6V11H6z"/><path fill="#fff" d="M5 15h7v7zM28 15h7l-7 7z"/></svg>';
	}

	/**
	 * Menu items in order. 'href' empty = "Opening soon" (not a link).
	 *
	 * @param array $o {
	 *     @type bool $content     Published content (Tool Vault, activities).
	 *     @type bool $project     The Final Project is open (schema 9, content version 2).
	 *     @type bool $teacher     Course instructor, or administrator with private access.
	 *     @type bool $teacherOpen The teacher may open Review work now.
	 * }
	 * @return array<int, array<string, string>>
	 */
	public static function items( $o ) {
		$items = array(
			array( 'id' => 'home', 'group' => 'workspace', 'icon' => 'grid', 'label' => __( 'My chapter', 'tangnest-thinking-quest' ), 'href' => '#tq-home' ),
			array( 'id' => 'vault', 'group' => 'workspace', 'icon' => 'doc', 'label' => __( 'Tool Vault', 'tangnest-thinking-quest' ), 'href' => $o['content'] ? '#tq-vault' : '' ),
			array( 'id' => 'activities', 'group' => 'learning', 'icon' => 'clipboard', 'label' => __( 'My activities', 'tangnest-thinking-quest' ), 'href' => $o['content'] ? '#tq-activities' : '' ),
			array( 'id' => 'project', 'group' => 'learning', 'icon' => 'folder', 'label' => __( 'My project', 'tangnest-thinking-quest' ), 'href' => $o['project'] ? '#tq-project' : '' ),
			array( 'id' => 'exam', 'group' => 'learning', 'icon' => 'chart', 'label' => __( 'Examination', 'tangnest-thinking-quest' ), 'href' => ! empty( $o['exam'] ) ? '#tq-exam' : '' ), // 0.13.0
			array( 'id' => 'badges', 'group' => 'progress', 'icon' => 'medal', 'label' => __( 'My badges', 'tangnest-thinking-quest' ), 'href' => '' ),
			array( 'id' => 'messages', 'group' => 'progress', 'icon' => 'mail', 'label' => __( 'Messages', 'tangnest-thinking-quest' ), 'href' => '' ),
		);
		if ( $o['teacher'] ) {
			$items[] = array( 'id' => 'teacher', 'group' => 'teaching', 'icon' => 'users', 'label' => __( 'Review work', 'tangnest-thinking-quest' ), 'href' => $o['teacherOpen'] ? '#tq-teacher' : '' );
		}
		return $items;
	}

	/**
	 * @return array<string, string>
	 */
	public static function groups() {
		return array(
			'workspace' => __( 'Workspace', 'tangnest-thinking-quest' ),
			'learning'  => __( 'My learning', 'tangnest-thinking-quest' ),
			'progress'  => __( 'Progress', 'tangnest-thinking-quest' ),
			'teaching'  => __( 'Teaching', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * The menu.
	 *
	 * @param array $m {
	 *     @type string $id     Chapter id (unique ids).
	 *     @type array  $items  items().
	 *     @type string $back   Course page URL ('' = none).
	 *     @type bool   $lesson On the mapped lesson ("Course lessons" opens Tutor's list).
	 *     @type string $dash   0.8.0: dashboard address for a learner who gets the new Home ('' = none;
	 *                          then CSS hides this menu and the top bar has "← Dashboard").
	 * }
	 */
	public function render( $m ) {
		if ( ! empty( $m['tshell'] ) && is_array( $m['tshell'] ) ) {
			( new Teacher\TeacherShell() )->render( $m['tshell'] ); // 0.9.0
			return;
		}
		if ( ! empty( $m['chrome'] ) && is_array( $m['chrome'] ) ) {
			$this->render_shell( $m );
			return;
		}
		$nav_id = 'tq-nav-' . $m['id'];
		$groups = self::groups();
		$soon   = __( 'Opening soon', 'tangnest-thinking-quest' );
		?>
		<div class="tq-chapter tq-shell<?php echo ! empty( $m['dash'] ) ? ' tq-shell--dash' : ''; ?>" data-tq-shell>
			<nav class="tq-nav" id="<?php echo esc_attr( $nav_id ); ?>" aria-label="<?php esc_attr_e( 'Learner menu', 'tangnest-thinking-quest' ); ?>">
				<div class="tq-nav__head">
					<p class="tq-logo"><?php echo self::logo_mark(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="tq-logo__text">Tangnest<small><?php esc_html_e( 'Thinking Quest', 'tangnest-thinking-quest' ); ?></small></span></p>
					<button type="button" class="tq-nav__close" data-tq-nav-close aria-label="<?php esc_attr_e( 'Close menu', 'tangnest-thinking-quest' ); ?>"><?php echo self::icon( 'close', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></button>
				</div>
				<?php
				$current = '';
				foreach ( $m['items'] as $item ) :
					if ( $item['group'] !== $current ) :
						if ( '' !== $current ) :
							echo '</ul>';
						endif;
						$current = $item['group'];
						?>
						<p class="tq-nav__cap" id="<?php echo esc_attr( $nav_id . '-' . $current ); ?>"><?php echo esc_html( $groups[ $current ] ); ?></p>
						<ul class="tq-nav__list" aria-labelledby="<?php echo esc_attr( $nav_id . '-' . $current ); ?>">
						<?php
					endif;
					$icon = self::icon( $item['icon'] );
					?>
					<li>
						<?php if ( '' !== $item['href'] ) : ?>
							<a class="tq-nav__link" href="<?php echo esc_attr( $item['href'] ); ?>" data-tq-nav="<?php echo esc_attr( $item['id'] ); ?>"<?php echo 'home' === $item['id'] ? ' aria-current="page"' : ''; ?>><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="tq-nav__label"><?php echo esc_html( $item['label'] ); ?></span></a>
						<?php else : ?>
							<span class="tq-nav__link tq-nav__link--soon" aria-disabled="true" data-tq-nav="<?php echo esc_attr( $item['id'] ); ?>"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="tq-nav__label"><?php echo esc_html( $item['label'] ); ?><span class="tq-nav__soon"><span class="tq-sr">, </span><?php echo esc_html( $soon ); ?></span></span></span>
						<?php endif; ?>
					</li>
					<?php
				endforeach;
				if ( '' !== $current ) :
					echo '</ul>';
				endif;
				?>
				<?php if ( '' !== $m['back'] || $m['lesson'] ) : ?>
					<div class="tq-nav__foot">
						<p class="tq-nav__cap"><?php esc_html_e( 'Course', 'tangnest-thinking-quest' ); ?></p>
						<?php if ( '' !== $m['back'] ) : ?>
							<a class="tq-nav__link tq-nav__foot-link" href="<?php echo esc_url( $m['back'] ); ?>"><?php echo self::icon( 'back' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="tq-nav__label"><?php esc_html_e( 'Back to course', 'tangnest-thinking-quest' ); ?></span></a>
						<?php endif; ?>
						<?php if ( $m['lesson'] ) : ?>
							<button type="button" class="tq-nav__link tq-nav__foot-link" data-tq-course-lessons aria-expanded="false"><?php echo self::icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="tq-nav__label"><?php esc_html_e( 'Course lessons', 'tangnest-thinking-quest' ); ?></span></button>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</nav>
			<div class="tq-shell__scrim" data-tq-nav-scrim hidden></div>
		</div>
		<?php
	}

	/**
	 * 0.8.3: the lesson page of a learner who gets Home: the dashboard's navy menu (1024px and
	 * wider) and its phone bar (narrower), from TutorDashboard::lesson_menu(). workspace.js moves
	 * this block to <body>, as it does with the 0.7.1 menu; lesson-shell.css draws it.
	 *
	 * @param array $m render() data with 'chrome' = TutorDashboard::lesson_menu().
	 */
	private function render_shell( $m ) {
		$c    = $m['chrome'];
		$view = new DashboardChrome();
		$base = array( 'lesson' => true, 'id' => (string) $m['id'] ) + ( isset( $c['labels'] ) ? (array) $c['labels'] : array() );
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in DashboardChrome; the logo is Tutor's own template output.
		echo '<div class="tq-chapter tq-shell tq-shell--ls" data-tq-shell>';
		echo '<div class="tq-ls tq-ls--side' . ( ! empty( $c['dark_logo'] ) ? ' tq-ls--logo' : '' ) . '">';
		echo $view->sidebar(
			$base + array(
				'logo'     => isset( $c['logo'] ) ? $c['logo'] : null,
				'home_url' => (string) $c['home_url'],
				'main'     => (array) $c['main'],
				'account'  => (array) $c['account'],
			)
		);
		echo '</div><div class="tq-ls tq-ls--phone">';
		echo $view->phone(
			$base + array(
				'bar'      => (array) $c['bar'],
				'more'     => (array) $c['more'],
				'account'  => (array) $c['more_acc'],
				'back_url' => (string) $c['back_url'],
				'more_svg' => (string) $c['more_svg'],
				'back_svg' => (string) $c['back_svg'],
			)
		);
		echo '</div></div>';
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * The white top bar: menu button (960px or less), the learner's name, the chapter selector
	 * and, for staff who may review, the Learner / Teacher switch. workspace.js copies it to the
	 * top of every screen.
	 *
	 * @param array $t {
	 *     @type string $id       Chapter id.
	 *     @type string $name     Name shown on the left.
	 *     @type array  $chapters Chapters of the programme (normalised rows).
	 *     @type int    $current  This chapter's id.
	 *     @type string $display  This chapter's display name (content home.php).
	 *     @type bool   $switch   Show the Learner / Teacher switch (staff who may open Review work).
	 *     @type string $dash     0.8.0: dashboard address ("← Dashboard" and "Course lessons"), or ''.
	 * }
	 */
	public function topbar( $t ) {
		$nav_id    = 'tq-nav-' . $t['id'];
		$select_id = 'tq-chapter-pick-' . $t['id'];
		$dash      = isset( $t['dash'] ) ? (string) $t['dash'] : '';
		if ( ! empty( $t['tshell'] ) && is_array( $t['tshell'] ) ) {
			( new Teacher\TeacherShell() )->topbar( $t ); // 0.9.0
			return;
		}
		if ( ! empty( $t['shell'] ) && is_array( $t['shell'] ) ) {
			$this->topbar_shell( $t, $select_id );
			return;
		}
		// With no dashboard address the output is byte for byte the 0.7.1 top bar.
		?>
		<header class="tq-tb<?php echo '' !== $dash ? ' tq-tb--dash' : ''; ?>" data-tq-topbar>
			<div class="tq-tb__who">
				<?php if ( '' !== $dash ) : ?><a class="tq-tb__dash" href="<?php echo esc_url( $dash ); ?>" data-tq-dash-back><?php echo self::icon( 'back', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Dashboard', 'tangnest-thinking-quest' ); ?></span></a>
				<?php endif; ?><?php if ( '' === $dash ) : ?><button type="button" class="tq-tb__menu" data-tq-nav-open aria-controls="<?php echo esc_attr( $nav_id ); ?>" aria-expanded="false"><?php echo self::icon( 'menu', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span class="tq-sr"><?php esc_html_e( 'Menu', 'tangnest-thinking-quest' ); ?></span></button>
<?php endif; ?>				<b class="tq-tb__name"><?php echo esc_html( $t['name'] ); ?></b>
			</div>
			<div class="tq-tb__tools">
				<?php if ( '' !== $dash ) : ?><button type="button" class="tq-tb__lessons" data-tq-course-lessons aria-expanded="false"><?php echo self::icon( 'menu', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Course lessons', 'tangnest-thinking-quest' ); ?></span></button>
				<?php endif; ?><select class="tq-tb__pick" id="<?php echo esc_attr( $select_id ); ?>" data-tq-chapter-pick aria-label="<?php esc_attr_e( 'Chapter', 'tangnest-thinking-quest' ); ?>">
					<?php foreach ( $t['chapters'] as $chapter ) : ?>
						<?php
						$published = ChapterRepository::is_published( $chapter );
						$is_this   = (int) $chapter['id'] === (int) $t['current'];
						$name      = ( $is_this && '' !== $t['display'] ) ? $t['display'] : (string) $chapter['title'];
						?>
						<option value="<?php echo esc_attr( (string) $chapter['id'] ); ?>"<?php selected( $is_this ); ?><?php disabled( ! $published ); ?>>
							<?php
							echo esc_html(
								$published
									/* translators: 1: chapter number, 2: chapter name. */
									? sprintf( __( 'Chapter %1$d · %2$s', 'tangnest-thinking-quest' ), (int) $chapter['position'], $name )
									/* translators: %d: chapter number. */
									: sprintf( __( 'Chapter %d · Not published yet', 'tangnest-thinking-quest' ), (int) $chapter['position'] )
							);
							?>
						</option>
					<?php endforeach; ?>
				</select>
				<?php if ( $t['switch'] ) : ?>
					<nav class="tq-tb__switch" aria-label="<?php esc_attr_e( 'View as', 'tangnest-thinking-quest' ); ?>">
						<a href="<?php echo isset( $t['learner'] ) ? esc_url( $t['learner'] ) : '#tq-home'; ?>" data-tq-switch="learner" aria-current="page"><?php esc_html_e( 'Learner', 'tangnest-thinking-quest' ); ?></a>
						<a href="#tq-teacher" data-tq-switch="teacher"><?php esc_html_e( 'Teacher', 'tangnest-thinking-quest' ); ?></a>
					</nav>
				<?php endif; ?>
			</div>
		</header>
		<?php
	}

	/**
	 * 0.8.3: the slim bar of the lesson page (Home learners): the chapter's name on the left;
	 * "Course lessons", the chapter selector, the first name and the initials disc on the right.
	 *
	 * 0.8.4: staff preview ('shell' => array( 'preview' => true, 'teacher' => URL or '' )) adds the
	 * Learner / Teacher switch (Teacher reloads the lesson in today's teacher view) and, right
	 * under the bar, the Preview note (workspace.js copies both to every screen).
	 * 0.9.3: the switch is one "Back to teacher view" link; the note says "Student demo:".
	 *
	 * @param array  $t         topbar() data with 'shell' => array( 'initials', 'preview', 'teacher' ).
	 * @param string $select_id Id of the chapter selector.
	 */
	private function topbar_shell( $t, $select_id ) {
		$title    = '';
		$initials = isset( $t['shell']['initials'] ) ? (string) $t['shell']['initials'] : '';
		$preview  = ! empty( $t['shell']['preview'] );
		$teacher  = $preview && isset( $t['shell']['teacher'] ) ? (string) $t['shell']['teacher'] : '';
		?>
		<header class="tq-tb tq-tb--shell<?php echo $preview ? ' tq-tb--preview' : ''; ?>" data-tq-topbar>
			<div class="tq-tb__who">
				<?php
				foreach ( $t['chapters'] as $chapter ) {
					if ( (int) $chapter['id'] === (int) $t['current'] ) {
						$name = '' !== $t['display'] ? $t['display'] : (string) $chapter['title'];
						/* translators: 1: chapter number, 2: chapter name. */
						$title = sprintf( __( 'Chapter %1$d · %2$s', 'tangnest-thinking-quest' ), (int) $chapter['position'], $name );
					}
				}
				?>
				<p class="tq-tb__title"><?php echo esc_html( $title ); ?></p>
			</div>
			<div class="tq-tb__tools">
				<button type="button" class="tq-tb__lessons" data-tq-course-lessons aria-expanded="false"><?php echo self::icon( 'menu', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Course lessons', 'tangnest-thinking-quest' ); ?></span></button>
				<select class="tq-tb__pick" id="<?php echo esc_attr( $select_id ); ?>" data-tq-chapter-pick aria-label="<?php esc_attr_e( 'Chapter', 'tangnest-thinking-quest' ); ?>">
					<?php foreach ( $t['chapters'] as $chapter ) : ?>
						<?php
						$published = ChapterRepository::is_published( $chapter );
						$is_this   = (int) $chapter['id'] === (int) $t['current'];
						$name      = ( $is_this && '' !== $t['display'] ) ? $t['display'] : (string) $chapter['title'];
						?>
						<option value="<?php echo esc_attr( (string) $chapter['id'] ); ?>"<?php selected( $is_this ); ?><?php disabled( ! $published ); ?>>
							<?php
							echo esc_html(
								$published
									/* translators: 1: chapter number, 2: chapter name. */
									? sprintf( __( 'Chapter %1$d · %2$s', 'tangnest-thinking-quest' ), (int) $chapter['position'], $name )
									/* translators: %d: chapter number. */
									: sprintf( __( 'Chapter %d · Not published yet', 'tangnest-thinking-quest' ), (int) $chapter['position'] )
							);
							?>
						</option>
					<?php endforeach; ?>
				</select>
<?php if ( '' !== $teacher ) : ?>
					<?php echo TeacherShell::demo_link( $teacher, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in TeacherShell. 0.9.3 ?>
<?php endif; ?>
				<?php echo NotificationBell::html( 'lesson' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in NotificationBell; '' when live classes are off. ?><span class="tq-tb__user"><b class="tq-tb__name"><?php echo esc_html( $t['name'] ); ?></b><?php if ( '' !== $initials ) : ?><span class="tq-tb__disc" aria-hidden="true"><?php echo esc_html( $initials ); ?></span><?php endif; ?></span>
			</div>
		</header>
<?php if ( $preview ) : ?>
			<p class="tq-ls-note" role="note" data-tq-pv-note><b><?php esc_html_e( 'Student demo:', 'tangnest-thinking-quest' ); ?></b> <?php esc_html_e( 'this is what a learner sees. Nothing you type is saved.', 'tangnest-thinking-quest' ); ?></p>
<?php endif; ?>
		<?php
	}

	/**
	 * Strings for workspace.js.
	 *
	 * @return array<string, mixed>
	 */
	public static function strings( $dash = false ) {
		$out = array(
			'continue'         => __( 'Continue where I left off', 'tangnest-thinking-quest' ),
			'explore'          => __( 'Explore the Tool Vault', 'tangnest-thinking-quest' ),
			'noteChanged'      => __( 'This activity was updated, so we opened its beginning. Your saved text is still here.', 'tangnest-thinking-quest' ),
			/* translators: %s: activity number. */
			'noteLocked'       => __( 'The place you left is locked for now. Here is your next step: Activity %s.', 'tangnest-thinking-quest' ),
			'noteProject'      => __( 'Your project is not open yet. Here is what you need to do first.', 'tangnest-thinking-quest' ),
			'noteMissing'      => __( 'The place you left is no longer available. Here is your next step.', 'tangnest-thinking-quest' ),
			'menu'             => __( 'Menu', 'tangnest-thinking-quest' ),
			/* translators: %s: chapter number, for example "Chapter 1". */
			'vaultEyebrow'     => __( 'My Coding Tools · %s', 'tangnest-thinking-quest' ),
			'vaultTryHere'     => __( 'Try it here:', 'tangnest-thinking-quest' ),
			'vaultConnected'   => __( 'The Drive For block is connected under When Started', 'tangnest-thinking-quest' ),
			'vaultNotRun'      => __( 'Nothing moves: Drive For is not connected under When Started, so it does not run.', 'tangnest-thinking-quest' ),
			'vaultDirection'   => __( 'Direction', 'tangnest-thinking-quest' ),
			'vaultDistance'    => __( 'Distance (mm)', 'tangnest-thinking-quest' ),
			'vaultAngle'       => __( 'Angle', 'tangnest-thinking-quest' ),
			/* translators: 1: smallest number, 2: largest number. */
			'vaultRange'       => __( 'Type a whole number from %1$s to %2$s.', 'tangnest-thinking-quest' ),
			'vaultMap'         => __( 'Map of your example', 'tangnest-thinking-quest' ),
			'thinkingTools'    => __( 'My thinking tools', 'tangnest-thinking-quest' ),
			'pills'            => WorkspaceHome::pill_labels(),
			/* translators: %s: activity number. */
			'lockReason'       => __( 'Submit Activity %s first', 'tangnest-thinking-quest' ),
			'projectWaits'     => __( 'You can submit once all 3 activities are verified', 'tangnest-thinking-quest' ),
			/* translators: 1: number verified, 2: number of parts. */
			'verifiedOf'       => __( '%1$s of %2$s verified', 'tangnest-thinking-quest' ),
		);
		if ( $dash ) {
			// 0.8.0: the lesson page of a learner who gets the new Home (absent otherwise, as in 0.7.1).
			$out['dashSaving']     = __( 'Saving your work before you leave…', 'tangnest-thinking-quest' );
			$out['dashFailed']     = __( 'Your latest work is not saved yet, so you stayed here. Your text is still on this page. Check your connection, then try again.', 'tangnest-thinking-quest' );
			$out['dashRetry']      = __( 'Try again', 'tangnest-thinking-quest' );
			// 0.8.3: after a failed save the link still works (no learner is kept on the page).
			$out['dashAnyway']     = __( 'Choose the link again to leave without saving.', 'tangnest-thinking-quest' );
			/* translators: %s: activity number. */
			$out['returnActivity'] = __( 'Return to Activity %s', 'tangnest-thinking-quest' );
			$out['returnProject']  = __( 'Return to my project', 'tangnest-thinking-quest' );
		}
		return $out;
	}
}
