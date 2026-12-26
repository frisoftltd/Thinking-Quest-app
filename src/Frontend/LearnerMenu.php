<?php
/**
 * 0.7.0: the one learner menu (My chapter, Tool Vault, My activities, My project, Examination,
 * My badges, Messages; Review work for teachers) and the "Continue where I left off" panel.
 *
 * Rendered on the server inside the chapter (no-JS fallback: a plain list at the top). On the
 * mapped lesson, assets/src/learner/workspace.js moves it to <body> as a fixed 220px sidebar;
 * at 960px or less it becomes a drawer opened by the "Menu" button. It replaces the 0.6.0 top
 * bar tabs, the activity sidebar (now a row) and, on the mapped lesson, Tutor's own course
 * sidebar ("Course lessons" in the menu opens Tutor's list). Parts that are not built yet say
 * "Opening soon" and are not links. Only used when Migration012 has finished.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

use Tangnest\ThinkingQuest\Data\ChapterRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class LearnerMenu {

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
			array( 'id' => 'home', 'group' => 'workspace', 'icon' => "\u{1F3E0}", 'label' => __( 'My chapter', 'tangnest-thinking-quest' ), 'href' => '#tq-home' ),
			array( 'id' => 'vault', 'group' => 'workspace', 'icon' => "\u{1F392}", 'label' => __( 'Tool Vault', 'tangnest-thinking-quest' ), 'href' => $o['content'] ? '#tq-vault' : '' ),
			array( 'id' => 'activities', 'group' => 'learning', 'icon' => "\u{1F9ED}", 'label' => __( 'My activities', 'tangnest-thinking-quest' ), 'href' => $o['content'] ? '#tq-activities' : '' ),
			array( 'id' => 'project', 'group' => 'learning', 'icon' => "\u{1F3F0}", 'label' => __( 'My project', 'tangnest-thinking-quest' ), 'href' => $o['project'] ? '#tq-project' : '' ),
			array( 'id' => 'exam', 'group' => 'learning', 'icon' => "\u{1F4DD}", 'label' => __( 'Examination', 'tangnest-thinking-quest' ), 'href' => '' ),
			array( 'id' => 'badges', 'group' => 'progress', 'icon' => "\u{1F3C5}", 'label' => __( 'My badges', 'tangnest-thinking-quest' ), 'href' => '' ),
			array( 'id' => 'messages', 'group' => 'progress', 'icon' => "\u{1F4AC}", 'label' => __( 'Messages', 'tangnest-thinking-quest' ), 'href' => '' ),
		);
		if ( $o['teacher'] ) {
			$items[] = array( 'id' => 'teacher', 'group' => 'teaching', 'icon' => "\u{1F469}\u{200D}\u{1F3EB}", 'label' => __( 'Review work', 'tangnest-thinking-quest' ), 'href' => $o['teacherOpen'] ? '#tq-teacher' : '' );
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
	 *     @type string $id      Chapter id (unique ids).
	 *     @type string $chapter "Chapter 1".
	 *     @type string $title   Chapter title.
	 *     @type array  $items   items().
	 *     @type string $back    Course page URL ('' = none).
	 *     @type bool   $lesson  On the mapped lesson ("Course lessons" opens Tutor's list).
	 * }
	 */
	public function render( $m ) {
		$nav_id = 'tq-nav-' . $m['id'];
		$groups = self::groups();
		$soon   = __( 'Opening soon', 'tangnest-thinking-quest' );
		?>
		<div class="tq-chapter tq-shell" data-tq-shell>
			<div class="tq-shell__bar">
				<button type="button" class="tq-shell__open" data-tq-nav-open aria-expanded="false" aria-controls="<?php echo esc_attr( $nav_id ); ?>">
					<svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
					<span><?php esc_html_e( 'Menu', 'tangnest-thinking-quest' ); ?></span>
				</button>
				<p class="tq-shell__title"><span class="tq-shell__chapter"><?php echo esc_html( $m['chapter'] ); ?></span> <span class="tq-shell__name"><?php echo esc_html( $m['title'] ); ?></span></p>
			</div>
			<nav class="tq-nav" id="<?php echo esc_attr( $nav_id ); ?>" aria-label="<?php esc_attr_e( 'Learner menu', 'tangnest-thinking-quest' ); ?>">
				<div class="tq-nav__head">
					<p class="tq-nav__brand"><span class="tq-nav__star" aria-hidden="true">✦</span> TANGNEST <span class="tq-nav__accent">THINKING QUEST</span></p>
					<button type="button" class="tq-nav__close" data-tq-nav-close aria-label="<?php esc_attr_e( 'Close menu', 'tangnest-thinking-quest' ); ?>">
						<svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><path d="M5 5l10 10M15 5L5 15" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
					</button>
				</div>
				<p class="tq-nav__chapter"><?php echo esc_html( $m['chapter'] ); ?> · <?php echo esc_html( $m['title'] ); ?></p>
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
					?>
					<li>
						<?php if ( '' !== $item['href'] ) : ?>
							<a class="tq-nav__link" href="<?php echo esc_attr( $item['href'] ); ?>" data-tq-nav="<?php echo esc_attr( $item['id'] ); ?>"<?php echo 'home' === $item['id'] ? ' aria-current="page"' : ''; ?>><span class="tq-nav__icon" aria-hidden="true"><?php echo esc_html( $item['icon'] ); ?></span><span class="tq-nav__label"><?php echo esc_html( $item['label'] ); ?></span></a>
						<?php else : ?>
							<span class="tq-nav__link tq-nav__link--soon" aria-disabled="true" data-tq-nav="<?php echo esc_attr( $item['id'] ); ?>"><span class="tq-nav__icon" aria-hidden="true"><?php echo esc_html( $item['icon'] ); ?></span><span class="tq-nav__label"><?php echo esc_html( $item['label'] ); ?></span><span class="tq-nav__soon"><span class="tq-sr">, </span><?php echo esc_html( $soon ); ?></span></span>
						<?php endif; ?>
					</li>
					<?php
				endforeach;
				if ( '' !== $current ) :
					echo '</ul>';
				endif;
				?>
				<div class="tq-nav__foot">
					<?php if ( '' !== $m['back'] ) : ?>
						<a class="tq-nav__foot-link" href="<?php echo esc_url( $m['back'] ); ?>"><span aria-hidden="true">← </span><?php esc_html_e( 'Back to course', 'tangnest-thinking-quest' ); ?></a>
					<?php endif; ?>
					<?php if ( $m['lesson'] ) : ?>
						<button type="button" class="tq-nav__foot-link" data-tq-course-lessons aria-expanded="false"><span aria-hidden="true">☰ </span><?php esc_html_e( 'Course lessons', 'tangnest-thinking-quest' ); ?></button>
					<?php endif; ?>
				</div>
			</nav>
			<div class="tq-shell__scrim" data-tq-nav-scrim hidden></div>
		</div>
		<?php
	}

	/**
	 * "Continue where I left off" and "Go to My Goal" on My chapter, with the chapter selector.
	 *
	 * @param array $h {
	 *     @type string     $id        Chapter id.
	 *     @type bool       $preview   Staff preview (nothing is saved, no resume).
	 *     @type string     $name      Learner's first name.
	 *     @type string     $resume    Hash of the saved place ('' = none).
	 *     @type string     $first     Hash of the first activity.
	 *     @type bool       $goal      The project is open (show "Go to My Goal").
	 *     @type array      $chapters  Chapters of the programme (normalised rows).
	 *     @type int        $current   This chapter's id.
	 * }
	 */
	public function resume_panel( $h ) {
		$select_id = 'tq-chapter-pick-' . $h['id'];
		?>
		<section class="tq-ws-hero" aria-labelledby="tq-ws-hero-title-<?php echo esc_attr( $h['id'] ); ?>">
			<div class="tq-ws-hero__text">
				<p class="tq-eyebrow">
					<?php
					if ( ! $h['preview'] && '' !== $h['name'] ) {
						/* translators: %s: learner's first name. */
						echo esc_html( sprintf( __( 'Welcome back, %s', 'tangnest-thinking-quest' ), $h['name'] ) );
					} else {
						esc_html_e( 'Your quest', 'tangnest-thinking-quest' );
					}
					?>
				</p>
				<h3 class="tq-ws-hero__title" id="tq-ws-hero-title-<?php echo esc_attr( $h['id'] ); ?>"><?php echo esc_html( '' !== $h['resume'] ? __( 'Pick up where you stopped', 'tangnest-thinking-quest' ) : __( 'Ready to start?', 'tangnest-thinking-quest' ) ); ?></h3>
				<p class="tq-ws-hero__line" data-tq-resume-line>
					<?php
					if ( $h['preview'] ) {
						esc_html_e( 'Preview: your place is not saved.', 'tangnest-thinking-quest' );
					} else {
						esc_html_e( 'Your place is saved on this website, not on this computer.', 'tangnest-thinking-quest' );
					}
					?>
				</p>
			</div>
			<div class="tq-ws-hero__actions">
				<?php if ( '' !== $h['first'] ) : ?>
					<a class="tq-btn tq-btn--cyan" data-tq-resume href="<?php echo esc_attr( '' !== $h['resume'] ? $h['resume'] : $h['first'] ); ?>"><?php echo esc_html( ( ! $h['preview'] && '' !== $h['resume'] ) ? __( 'Continue where I left off →', 'tangnest-thinking-quest' ) : __( 'Start Activity 1 →', 'tangnest-thinking-quest' ) ); ?></a>
				<?php endif; ?>
				<?php if ( $h['goal'] ) : ?>
					<a class="tq-btn tq-btn--secondary" data-tq-goal href="#tq-stage-1"><?php esc_html_e( 'Go to My Goal', 'tangnest-thinking-quest' ); ?></a>
				<?php endif; ?>
			</div>
			<?php if ( count( $h['chapters'] ) > 1 ) : ?>
				<div class="tq-ws-hero__pick">
					<label for="<?php echo esc_attr( $select_id ); ?>"><?php esc_html_e( 'Chapter', 'tangnest-thinking-quest' ); ?></label>
					<select id="<?php echo esc_attr( $select_id ); ?>" data-tq-chapter-pick aria-describedby="<?php echo esc_attr( $select_id ); ?>-note">
						<?php foreach ( $h['chapters'] as $chapter ) : ?>
							<?php $published = ChapterRepository::is_published( $chapter ); ?>
							<option value="<?php echo esc_attr( (string) $chapter['id'] ); ?>"<?php selected( (int) $chapter['id'], (int) $h['current'] ); ?><?php disabled( ! $published ); ?>>
								<?php
								echo esc_html(
									$published
										/* translators: 1: chapter number, 2: chapter title. */
										? sprintf( __( 'Chapter %1$d · %2$s', 'tangnest-thinking-quest' ), (int) $chapter['position'], $chapter['title'] )
										/* translators: %d: chapter number. */
										: sprintf( __( 'Chapter %d · Not published yet', 'tangnest-thinking-quest' ), (int) $chapter['position'] )
								);
								?>
							</option>
						<?php endforeach; ?>
					</select>
					<p class="tq-ws-hero__note" id="<?php echo esc_attr( $select_id ); ?>-note"><?php esc_html_e( 'The other chapters are not published yet.', 'tangnest-thinking-quest' ); ?></p>
				</div>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * Strings for workspace.js.
	 *
	 * @return array<string, mixed>
	 */
	public static function strings() {
		return array(
			'myActivities'     => __( 'My activities', 'tangnest-thinking-quest' ),
			'myActivitiesText' => __( 'Open any activity. Each one shows its steps, your status and what you need to do next.', 'tangnest-thinking-quest' ),
			/* translators: 1: activity number, 2: number of activities. */
			'activityOf'       => __( 'Activity %1$s of %2$s', 'tangnest-thinking-quest' ),
			'continue'         => __( 'Continue where I left off →', 'tangnest-thinking-quest' ),
			'start'            => __( 'Start Activity 1 →', 'tangnest-thinking-quest' ),
			'noteChanged'      => __( 'This activity was updated, so we opened its beginning. Your saved text is still here.', 'tangnest-thinking-quest' ),
			/* translators: %s: activity number. */
			'noteLocked'       => __( 'The place you left is locked for now. Here is your next step: Activity %s.', 'tangnest-thinking-quest' ),
			'noteProject'      => __( 'Your project is not open yet. Here is what you need to do first.', 'tangnest-thinking-quest' ),
			'noteMissing'      => __( 'The place you left is no longer available. Here is your next step.', 'tangnest-thinking-quest' ),
			'menu'             => __( 'Menu', 'tangnest-thinking-quest' ),
			/* translators: %s: chapter number, for example "Chapter 1". */
			'vaultEyebrow'     => __( '%s · Tool Vault', 'tangnest-thinking-quest' ),
			'vaultTryHere'     => __( 'Try it here', 'tangnest-thinking-quest' ),
			'vaultTryNote'     => __( 'Nothing you try here is saved.', 'tangnest-thinking-quest' ),
			'vaultConnected'   => __( 'The Drive For block is connected under When Started', 'tangnest-thinking-quest' ),
			'vaultNotRun'      => __( 'Nothing moves: Drive For is not connected under When Started, so it does not run.', 'tangnest-thinking-quest' ),
			'vaultDirection'   => __( 'Direction', 'tangnest-thinking-quest' ),
			'vaultDistance'    => __( 'Distance (mm)', 'tangnest-thinking-quest' ),
			'vaultAngle'       => __( 'Angle', 'tangnest-thinking-quest' ),
			/* translators: 1: smallest number, 2: largest number. */
			'vaultRange'       => __( 'Type a whole number from %1$s to %2$s.', 'tangnest-thinking-quest' ),
			'vaultMap'         => __( 'Map of your example', 'tangnest-thinking-quest' ),
			'thinkingTools'    => __( 'My thinking tools', 'tangnest-thinking-quest' ),
			'thinkingIntro'    => __( 'One idea and one question for each stage of your project.', 'tangnest-thinking-quest' ),
			/* translators: 1: stage number, 2: stage name. */
			'stageN'           => __( 'Stage %1$s · %2$s', 'tangnest-thinking-quest' ),
		);
	}
}
