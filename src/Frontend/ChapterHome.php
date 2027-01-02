<?php
/**
 * Chapter home (0.3.1, V1.5 layout): top bar, page header, hero and "My Chapter Progress",
 * the badge strip, Phase 1 activity rows and the Phase 2 / Phase 3 cards. Rendered on the
 * server from the published content and the learner's own items; assets/src/learner/work.js
 * opens the screens and keeps the status pills and the verified counts up to date.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

use Tangnest\ThinkingQuest\Data\ContentRepository;
use Tangnest\ThinkingQuest\Domain\ItemRules;
use Tangnest\ThinkingQuest\Domain\WorkService;
use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class ChapterHome {

	/**
	 * Status words (always shown with the colour).
	 *
	 * @return array<string, string>
	 */
	public static function state_labels() {
		return array(
			ItemRules::STATE_NOT_STARTED => __( 'Not started', 'tangnest-thinking-quest' ),
			ItemRules::STATUS_DRAFT      => __( 'Draft', 'tangnest-thinking-quest' ),
			ItemRules::STATUS_SUBMITTED  => __( 'Awaiting teacher', 'tangnest-thinking-quest' ),
			ItemRules::STATUS_REVISION   => __( 'Needs revision', 'tangnest-thinking-quest' ),
			ItemRules::STATUS_VERIFIED   => __( 'Verified', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * @param string $hash_key "activity-1" or "vault".
	 * @return string "#tq-activity-1" / "#tq-vault".
	 */
	public static function hash_for( $hash_key ) {
		return '#tq-' . $hash_key;
	}

	/**
	 * The five Thinking Badges (display only in this version).
	 *
	 * @return array<int, array{icon: string, name: string}>
	 */
	public static function badges() {
		return array(
			array( 'icon' => "\u{1F5FA}\u{FE0F}", 'name' => __( 'Strategic Planner', 'tangnest-thinking-quest' ) ),
			array( 'icon' => "\u{1F9E9}", 'name' => __( 'Algorithm Architect', 'tangnest-thinking-quest' ) ),
			array( 'icon' => "\u{1F50E}", 'name' => __( 'Evidence Detective', 'tangnest-thinking-quest' ) ),
			array( 'icon' => "\u{1F501}", 'name' => __( 'Problem Solver', 'tangnest-thinking-quest' ) ),
			array( 'icon' => "\u{1F4A1}", 'name' => __( 'Reflective Thinker', 'tangnest-thinking-quest' ) ),
		);
	}

	/**
	 * Top-bar text and options, shared by the home (PHP) and the screens (work.js).
	 *
	 * @param array $chapter      Chapter.
	 * @param bool  $show_teacher Course instructor or administrator.
	 * @param int   $total        Number of activities.
	 * @param bool  $has_content  Tool Vault available.
	 * @param bool  $teacher_open 0.5.0: the Teacher tab opens the dashboard (else "Opening soon").
	 * @return array<string, mixed>
	 */
	public static function topbar_config( $chapter, $show_teacher, $total, $has_content, $teacher_open = false ) {
		return array(
			'label'       => __( 'Thinking Quest sections', 'tangnest-thinking-quest' ),
			'chapter'     => (int) $chapter['position'] > 0
				/* translators: %d: chapter number. */
				? sprintf( __( 'Chapter %d', 'tangnest-thinking-quest' ), (int) $chapter['position'] )
				: __( 'Chapter', 'tangnest-thinking-quest' ),
			'vault'       => __( 'Tool Vault', 'tangnest-thinking-quest' ),
			'exam'        => __( 'Exam', 'tangnest-thinking-quest' ),
			'badges'      => __( 'Badges', 'tangnest-thinking-quest' ),
			'teacher'     => __( 'Teacher', 'tangnest-thinking-quest' ),
			'soon'        => __( 'Opening soon', 'tangnest-thinking-quest' ),
			/* translators: 1: number verified, 2: number of activities. */
			'verified'    => __( '%1$s / %2$s verified', 'tangnest-thinking-quest' ),
			'showTeacher' => (bool) $show_teacher,
			'teacherOpen' => (bool) $show_teacher && (bool) $teacher_open,
			'hasVault'    => (bool) $has_content,
			'total'       => (int) $total,
		);
	}

	/**
	 * 0.3.3: extra controls for the bar on the MAPPED lesson, where it replaces Tutor's top bar.
	 *
	 * @param string $course_url The course page ('' = no back button).
	 * @return array<string, string>
	 */
	public static function lesson_bar( $course_url ) {
		return array(
			'back'      => (string) $course_url,
			'backLabel' => __( 'Back to the course', 'tangnest-thinking-quest' ),
			'menuLabel' => __( 'Course content', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * The navy top bar on the home. work.js draws the same bar on the screens.
	 * On the mapped lesson ($lesson set) it also has, at the far left, a back button and, at
	 * 992px or less (CSS), a course-menu button that opens Tutor's course sidebar. There
	 * work.js moves the bar to <body> (0.3.4); this markup in the panel is the no-JS fallback.
	 *
	 * @param array<string, mixed>       $bar      topbar_config().
	 * @param int                        $verified Activities verified.
	 * @param array<string, string>|null $lesson   lesson_bar(), or null.
	 */
	public function topbar( $bar, $verified, $lesson = null ) {
		$classes = 'tq-topbar' . ( $bar['showTeacher'] ? ' tq-topbar--teacher' : '' ) . ( $lesson ? ' tq-topbar--lesson' : '' );
		?>
		<nav class="<?php echo esc_attr( $classes ); ?>" aria-label="<?php echo esc_attr( $bar['label'] ); ?>"<?php echo $lesson ? ' data-tq-lesson-bar' : ''; ?>>
			<?php if ( $lesson && '' !== $lesson['back'] ) : ?>
				<a class="tq-topbar__back" href="<?php echo esc_url( $lesson['back'] ); ?>" aria-label="<?php echo esc_attr( $lesson['backLabel'] ); ?>" title="<?php echo esc_attr( $lesson['backLabel'] ); ?>"><svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><path d="M12.5 4.5 7 10l5.5 5.5" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
			<?php endif; ?>
			<?php if ( $lesson ) : ?>
				<button type="button" class="tq-topbar__menu" data-tq-course-menu aria-label="<?php echo esc_attr( $lesson['menuLabel'] ); ?>" title="<?php echo esc_attr( $lesson['menuLabel'] ); ?>"><svg viewBox="0 0 20 20" width="20" height="20" aria-hidden="true" focusable="false"><path d="M3.5 5.5h13M3.5 10h13M3.5 14.5h13" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></button>
			<?php endif; ?>
			<p class="tq-topbar__brand"><span class="tq-topbar__star" aria-hidden="true">✦</span><span class="tq-topbar__brand-text"> TANGNEST <span class="tq-topbar__brand-accent">THINKING QUEST</span></span></p>
			<ul class="tq-topbar__tabs">
				<li><span class="tq-tab tq-tab--current" aria-current="page"><span aria-hidden="true">🏠 </span><?php echo esc_html( $bar['chapter'] ); ?></span></li>
				<li>
					<?php if ( $bar['hasVault'] ) : ?>
						<a class="tq-tab" href="<?php echo esc_attr( self::hash_for( 'vault' ) ); ?>"><span aria-hidden="true">🎒 </span><?php echo esc_html( $bar['vault'] ); ?></a>
					<?php else : ?>
						<?php $this->locked_tab( '🎒', $bar['vault'], $bar['soon'] ); ?>
					<?php endif; ?>
				</li>
				<li><?php $this->locked_tab( '📝', $bar['exam'], $bar['soon'] ); ?></li>
				<li><?php $this->locked_tab( '🏅', $bar['badges'], $bar['soon'] ); ?></li>
				<?php if ( $bar['showTeacher'] && ! empty( $bar['teacherOpen'] ) ) : ?>
					<li><a class="tq-tab" href="<?php echo esc_attr( self::hash_for( 'teacher' ) ); ?>" data-tq-teacher-tab><span aria-hidden="true">👩‍🏫 </span><?php echo esc_html( $bar['teacher'] ); ?></a></li>
				<?php elseif ( $bar['showTeacher'] ) : ?>
					<li><?php $this->locked_tab( '👩‍🏫', $bar['teacher'], $bar['soon'] ); ?></li>
				<?php endif; ?>
			</ul>
			<p class="tq-topbar__xp"><?php printf( esc_html( $bar['verified'] ), '<span data-tq-count="verified">' . (int) $verified . '</span>', (int) $bar['total'] ); ?></p>
		</nav>
		<?php
	}

	/**
	 * A tab that is not open yet: small lock, "Opening soon" as tooltip and for screen readers.
	 * aria-disabled (not disabled) keeps it reachable with the keyboard.
	 *
	 * @param string $icon  Emoji (decorative).
	 * @param string $label Tab name.
	 * @param string $soon  "Opening soon".
	 */
	private function locked_tab( $icon, $label, $soon ) {
		?>
		<button type="button" class="tq-tab tq-tab--locked" aria-disabled="true" title="<?php echo esc_attr( $soon ); ?>"><span aria-hidden="true"><?php echo esc_html( $icon ); ?> </span><?php echo esc_html( $label ); ?><svg class="tq-tab__lock" viewBox="0 0 16 16" width="13" height="13" aria-hidden="true" focusable="false"><path d="M4.75 7.25V5.5a3.25 3.25 0 0 1 6.5 0v1.75" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><rect x="3" y="7" width="10" height="7.5" rx="2" fill="currentColor"/></svg><span class="tq-tab__sr"><?php echo esc_html( ', ' . $soon ); ?></span></button>
		<?php
	}

	/**
	 * Everything between the top bar and "Signed in as".
	 *
	 * @param array $v {
	 *     @type array      $chapter   Chapter.
	 *     @type string     $programme Programme title.
	 *     @type array      $outline   ChapterOutline::for_slug().
	 *     @type array|null $content   Published content, or null (none, or database not ready).
	 *     @type array      $items     The learner's items (empty in preview).
	 *     @type bool       $preview   Preview for an unenrolled instructor or administrator.
	 *     @type string     $name      Learner's first name ('' in preview).
	 *     @type array      $bar       topbar_config().
	 *     @type array|null $lesson    lesson_bar() on the mapped lesson, else null (optional).
	 *     @type array|null $workspace 0.7.0: menu and resume panel (LearnerMenu), or null below schema 12.
	 * }
	 */
	public function render( $v ) {
		$chapter    = $v['chapter'];
		$outline    = $v['outline'];
		$content    = $v['content'];
		$items      = $v['items'];
		$preview    = $v['preview'];
		$activities = ( $content && isset( $content['activities'] ) && is_array( $content['activities'] ) ) ? $content['activities'] : array();
		$total      = $activities ? count( $activities ) : count( $outline['activities'] );
		$counts     = WorkService::counts( $items, $total );
		$id         = (string) $chapter['id'];
		// 0.4.0: the Final Project opens once content version 2 and schema 9 are in place.
		$project_on = $content && ContentRepository::stage_keys( $content ) && Migrator::project_ready();
		$project    = WorkService::project_summary( $items );

		// 0.7.0: with schema 12 the learner menu replaces the top bar; below 12, the 0.6.0 bar.
		$ws = ! empty( $v['workspace'] ) ? $v['workspace'] : null;
		if ( $ws ) {
			// 0.7.1: My chapter as on the Chapter 1 workspace page; the 0.6.0 sections below are
			// only for schema 11 and lower.
			( new LearnerMenu() )->render( $ws['menu'] );
			if ( ! empty( $ws['home']['preview_home'] ) ) {
				( new PreviewHome() )->render( $ws['home'] ); // 0.8.4: staff preview, Home inside the page.
			} else {
				( new WorkspaceHome() )->render( $ws['home'] );
			}
			return;
		}
		$this->topbar( $v['bar'], $counts['verified'], isset( $v['lesson'] ) ? $v['lesson'] : null );

		if ( $preview ) :
			?>
			<p class="tq-preview" role="note"><?php esc_html_e( 'Preview. Nothing you type is saved.', 'tangnest-thinking-quest' ); ?></p>
		<?php endif; ?>

		<header class="tq-pagehead">
			<div class="tq-pagehead__text">
				<p class="tq-eyebrow"><?php echo esc_html( $this->eyebrow( $v['programme'], $chapter ) ); ?></p>
				<h2 class="tq-chapter__title"><?php echo esc_html( $chapter['title'] ); ?></h2>
				<?php if ( '' !== $outline['tagline'] ) : ?>
					<p class="tq-pagehead__line"><?php echo esc_html( $outline['tagline'] ); ?></p>
				<?php endif; ?>
			</div>
			<?php if ( '' !== $outline['ages'] ) : ?>
				<span class="tq-pill tq-pill--purple"><?php echo esc_html( $outline['ages'] ); ?></span>
			<?php endif; ?>
		</header>

		<?php if ( $outline['start'] || $outline['progress'] ) : ?>
			<div class="tq-intro">
				<?php if ( $outline['start'] ) : ?>
					<section class="tq-start">
						<?php $this->grid_map( $id ); ?>
						<div class="tq-start__copy">
							<p class="tq-eyebrow"><?php echo esc_html( $outline['start']['eyebrow'] ); ?></p>
							<h3 class="tq-start__title"><?php echo implode( '<br>', array_map( 'esc_html', $outline['start']['lines'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each line escaped. ?></h3>
							<p class="tq-start__text"><?php echo esc_html( $outline['start']['text'] ); ?></p>
							<?php if ( ! empty( $activities[0]['key'] ) ) : ?>
								<p class="tq-start__actions"><a class="tq-btn tq-btn--cyan" href="<?php echo esc_attr( self::hash_for( $activities[0]['key'] ) ); ?>"><?php esc_html_e( 'Explore Activity 1 →', 'tangnest-thinking-quest' ); ?></a></p>
							<?php endif; ?>
						</div>
					</section>
				<?php endif; ?>
				<?php if ( $outline['progress'] ) : ?>
					<section class="tq-panel tq-progress" aria-labelledby="tq-progress-title-<?php echo esc_attr( $id ); ?>">
						<h3 class="tq-panel__title" id="tq-progress-title-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'My Chapter Progress', 'tangnest-thinking-quest' ); ?></h3>
						<ul class="tq-metrics">
							<li class="tq-metric"><strong><span data-tq-count="verified"><?php echo (int) $counts['verified']; ?></span>/<?php echo (int) $total; ?></strong><span><?php esc_html_e( 'Activities verified', 'tangnest-thinking-quest' ); ?></span></li>
							<li class="tq-metric"><strong>–</strong><span><?php esc_html_e( 'Exam submitted', 'tangnest-thinking-quest' ); ?></span></li>
							<li class="tq-metric"><strong><span data-tq-count="stages"><?php echo (int) $project['verified']; ?></span>/<?php echo (int) $project['total']; ?></strong><span><?php esc_html_e( 'Project stages verified', 'tangnest-thinking-quest' ); ?></span></li>
						</ul>
						<p class="tq-small"><?php echo esc_html( $outline['progress']['text'] ); ?></p>
						<p class="tq-soft-note"><?php echo esc_html( $outline['progress']['note'] ); ?></p>
					</section>
				<?php endif; ?>
			</div>

			<?php $this->badge_strip( $v['name'], $preview ); ?>
		<?php endif; ?>

		<?php if ( $activities || $outline['activities'] ) : ?>
			<section class="tq-phase tq-phase--learn">
				<div class="tq-sectionhead">
					<h3 class="tq-sectionhead__title"><?php esc_html_e( 'Phase 1 · Learn & Practice', 'tangnest-thinking-quest' ); ?></h3>
					<span class="tq-pill">
						<?php
						/* translators: %d: number of activities. */
						echo esc_html( sprintf( _n( '%d activity', '%d activities', $total, 'tangnest-thinking-quest' ), $total ) );
						?>
					</span>
				</div>
				<ol class="tq-rows">
					<?php
					if ( $activities ) {
						foreach ( $activities as $i => $activity ) {
							// 0.6.0: the title and goal of the version the learner's item uses.
							$key  = isset( $activity['key'] ) ? (string) $activity['key'] : '';
							$shown = isset( $v['versions'][ $key ] ) && is_array( $v['versions'][ $key ] ) ? array_merge( $activity, array_intersect_key( $v['versions'][ $key ], array_flip( array( 'title', 'goal', 'icon', 'type' ) ) ) ) : $activity;
							$this->activity_row( $i + 1, $shown, $items, $preview, isset( $v['locks'][ $key ] ) ? (int) $v['locks'][ $key ] : 0 );
						}
					} else {
						foreach ( $outline['activities'] as $i => $stop ) {
							$this->soon_row( $i + 1, $stop );
						}
					}
					?>
				</ol>
			</section>
		<?php endif; ?>

		<?php if ( $outline['project'] ) : ?>
			<section class="tq-phase tq-phase--project">
				<div class="tq-sectionhead">
					<h3 class="tq-sectionhead__title"><?php esc_html_e( 'Phase 2 · My Final Project', 'tangnest-thinking-quest' ); ?></h3>
					<span class="tq-pill tq-pill--purple"><?php echo esc_html( $outline['project']['pill'] ); ?></span>
				</div>
				<div class="tq-panel">
					<h4 class="tq-panel__title"><span aria-hidden="true"><?php echo esc_html( $outline['project']['icon'] ); ?> </span><?php echo esc_html( $outline['project']['title'] ); ?></h4>
					<p><?php echo esc_html( $outline['project']['text'] ); ?></p>
					<?php if ( ! $project_on ) : ?>
						<p class="tq-soft-note"><?php echo esc_html( $outline['project']['note'] ); ?></p>
						<p class="tq-panel__actions"><button type="button" class="tq-btn tq-btn--cyan" disabled><?php esc_html_e( 'Opening soon', 'tangnest-thinking-quest' ); ?></button></p>
					<?php elseif ( $project['unlocked'] ) : ?>
						<p class="tq-soft-note tq-soft-note--positive"><?php echo esc_html( $outline['project']['note_open'] ); ?></p>
						<p class="tq-panel__actions tq-project-actions">
							<a class="tq-btn tq-btn--cyan" href="<?php echo esc_attr( self::hash_for( 'project' ) ); ?>"><?php esc_html_e( 'Open My Final Project →', 'tangnest-thinking-quest' ); ?></a>
							<a class="tq-btn tq-btn--secondary" href="<?php echo esc_attr( self::hash_for( 'project' ) ); ?>"><?php esc_html_e( 'Explore project', 'tangnest-thinking-quest' ); ?></a>
						</p>
					<?php else : ?>
						<p class="tq-soft-note"><?php echo esc_html( $outline['project']['note_explore'] ); ?></p>
						<p class="tq-panel__actions tq-project-actions">
							<button type="button" class="tq-btn tq-btn--cyan" disabled><?php esc_html_e( 'Open My Final Project →', 'tangnest-thinking-quest' ); ?></button>
							<a class="tq-btn tq-btn--secondary" href="<?php echo esc_attr( self::hash_for( 'project' ) ); ?>"><?php esc_html_e( 'Explore project', 'tangnest-thinking-quest' ); ?></a>
						</p>
					<?php endif; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $outline['exam'] ) : ?>
			<section class="tq-phase tq-phase--exam">
				<div class="tq-sectionhead">
					<h3 class="tq-sectionhead__title"><?php esc_html_e( 'Phase 3 · Chapter Examination', 'tangnest-thinking-quest' ); ?></h3>
					<span class="tq-pill"><?php echo esc_html( $outline['exam']['pill'] ); ?></span>
				</div>
				<div class="tq-panel">
					<p><?php echo esc_html( $outline['exam']['text'] ); ?></p>
					<p class="tq-panel__actions"><button type="button" class="tq-btn tq-btn--cyan" disabled><?php esc_html_e( 'Opening soon', 'tangnest-thinking-quest' ); ?></button></p>
				</div>
			</section>
			<?php
		endif;
	}

	/**
	 * "Foundation Programme 2027 · Chapter 01" (shown in capitals by the CSS).
	 *
	 * @param string $programme Programme title.
	 * @param array  $chapter   Chapter.
	 * @return string
	 */
	private function eyebrow( $programme, $chapter ) {
		$position = (int) $chapter['position'];
		/* translators: %s: two-digit chapter number such as 01. */
		$number = $position > 0 ? sprintf( __( 'Chapter %s', 'tangnest-thinking-quest' ), str_pad( (string) $position, 2, '0', STR_PAD_LEFT ) ) : '';
		return trim( implode( ' · ', array_filter( array( trim( (string) $programme ), $number ) ) ) );
	}

	/**
	 * Decorative grid map beside the hero card (or under it on a narrow panel). Inline SVG,
	 * hidden from screen readers; the view box is the grid part only, so the route and the robot
	 * are always fully inside the drawing.
	 *
	 * @param string $id Chapter id, for a unique pattern id.
	 */
	private function grid_map( $id ) {
		$pattern = 'tq-grid-' . $id;
		?>
		<svg class="tq-start__map" viewBox="320 0 330 315" preserveAspectRatio="xMidYMid meet" aria-hidden="true" focusable="false">
			<defs><pattern id="<?php echo esc_attr( $pattern ); ?>" width="38" height="38" patternUnits="userSpaceOnUse"><path d="M38 0H0V38" stroke="#55c5cc" stroke-width="1" fill="none" opacity=".5"/></pattern></defs>
			<rect x="320" width="330" height="315" fill="url(#<?php echo esc_attr( $pattern ); ?>)"/>
			<path d="M360 250V160H460V88H560" stroke="#046772" stroke-width="12" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
			<rect x="535" y="60" width="48" height="48" rx="13" fill="#132241"/>
			<circle cx="547" cy="83" r="4" fill="#06d5d9"/><circle cx="572" cy="83" r="4" fill="#06d5d9"/>
		</svg>
		<?php
	}

	/**
	 * Navy "My Thinking Badges · 0/5" strip; five grey icons, display only.
	 *
	 * @param string $name    Learner's first name ('' in preview).
	 * @param bool   $preview Preview.
	 */
	private function badge_strip( $name, $preview ) {
		$level = __( 'Level 1 of 6', 'tangnest-thinking-quest' );
		$badges = self::badges();
		?>
		<section class="tq-badges">
			<div class="tq-badges__text">
				<p class="tq-eyebrow"><?php echo esc_html( ( ! $preview && '' !== $name ) ? $name . ' · ' . $level : $level ); ?></p>
				<h3 class="tq-badges__title">
					<?php
					/* translators: 1: badges earned, 2: number of badges. */
					echo esc_html( sprintf( __( 'My Thinking Badges · %1$d/%2$d', 'tangnest-thinking-quest' ), 0, count( $badges ) ) );
					?>
				</h3>
			</div>
			<ul class="tq-badges__list">
				<?php foreach ( $badges as $badge ) : ?>
					<li class="tq-medal" title="<?php echo esc_attr( $badge['name'] ); ?>">
						<span aria-hidden="true"><?php echo esc_html( $badge['icon'] ); ?></span>
						<span class="tq-sr">
							<?php
							/* translators: %s: badge name. */
							echo esc_html( sprintf( __( '%s (not earned yet)', 'tangnest-thinking-quest' ), $badge['name'] ) );
							?>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
		<?php
	}

	/**
	 * One Phase 1 row from the published content.
	 *
	 * @param int                  $number   1, 2, 3.
	 * @param array                $activity Activity content.
	 * @param array<string, array> $items    The learner's items.
	 * @param bool                 $preview  Preview (no status pill).
	 * @param int                  $locked   0.6.0: activity to submit first (0 = open).
	 */
	private function activity_row( $number, $activity, $items, $preview, $locked = 0 ) {
		$labels    = self::state_labels();
		$key       = (string) $activity['key'];
		$item      = isset( $items[ $key ] ) ? $items[ $key ] : null;
		$state     = $item ? ItemRules::display_state( $item['status'], null !== $item['draft'] ) : ItemRules::STATE_NOT_STARTED;
		$type      = (string) $activity['type'];
		$challenge = 'Thinking Challenge' === $type;
		?>
		<li class="tq-row">
			<span class="tq-row__num" aria-hidden="true"><?php echo (int) $number; ?></span>
			<span class="tq-row__icon" aria-hidden="true"><?php echo esc_html( (string) $activity['icon'] ); ?></span>
			<div class="tq-row__desc">
				<h4 class="tq-row__title"><?php echo esc_html( (string) $activity['title'] ); ?></h4>
				<p class="tq-row__goal"><?php echo esc_html( (string) $activity['goal'] ); ?></p>
				<?php if ( ! $preview && Migrator::activities_v3_ready() ) : ?>
					<p class="tq-row__lock" data-tq-lock="<?php echo esc_attr( $key ); ?>"<?php echo $locked ? '' : ' hidden'; ?>>
						<?php
						if ( $locked ) {
							/* translators: %s: activity number. */
							echo esc_html( sprintf( __( 'Locked: submit Activity %s first', 'tangnest-thinking-quest' ), $locked ) );
						}
						?>
					</p>
				<?php endif; ?>
				<span class="tq-tag<?php echo $challenge ? ' tq-tag--challenge' : ''; ?>"><?php echo esc_html( $type ); ?></span>
			</div>
			<div class="tq-row__right">
				<?php if ( ! $preview ) : ?>
					<span class="tq-status tq-status--<?php echo esc_attr( $state ); ?>" data-tq-status="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $labels[ $state ] ); ?></span>
				<?php endif; ?>
				<a class="tq-btn tq-btn--cyan tq-btn--sm" href="<?php echo esc_attr( self::hash_for( $key ) ); ?>"><?php esc_html_e( 'Open →', 'tangnest-thinking-quest' ); ?><span class="tq-sr"> <?php echo esc_html( (string) $activity['title'] ); ?></span></a>
			</div>
		</li>
		<?php
	}

	/**
	 * A Phase 1 row without content (nothing published, or the database update has not
	 * finished): plain text with "Opening soon".
	 *
	 * @param int   $number 1, 2, 3.
	 * @param array $stop   Outline activity.
	 */
	private function soon_row( $number, $stop ) {
		?>
		<li class="tq-row">
			<span class="tq-row__num" aria-hidden="true"><?php echo (int) $number; ?></span>
			<span class="tq-row__icon" aria-hidden="true"><?php echo esc_html( $stop['icon'] ); ?></span>
			<div class="tq-row__desc">
				<h4 class="tq-row__title"><?php echo esc_html( $stop['title'] ); ?></h4>
				<p class="tq-row__goal"><?php echo esc_html( $stop['text'] ); ?></p>
			</div>
			<div class="tq-row__right"><span class="tq-pill"><?php esc_html_e( 'Opening soon', 'tangnest-thinking-quest' ); ?></span></div>
		</li>
		<?php
	}

	/**
	 * Strings for work.js.
	 *
	 * @return array<string, mixed>
	 */
	public static function strings() {
		return array(
			'states'          => self::state_labels(),
			'activities'      => __( '← Activities', 'tangnest-thinking-quest' ),
			'back'            => __( '← Back', 'tangnest-thinking-quest' ),
			/* translators: %s: activity number. */
			'activityN'       => __( 'Activity %s', 'tangnest-thinking-quest' ),
			'next'            => __( 'Next Activity →', 'tangnest-thinking-quest' ),
			'overview'        => __( 'Return to Chapter Overview →', 'tangnest-thinking-quest' ),
			'nextLocked'      => __( 'Submit this activity to open the next one.', 'tangnest-thinking-quest' ),
			/* translators: 1: activity number, 2: number of activities, 3: activity type. */
			'kicker'          => __( 'Activity %1$s of %2$s · %3$s', 'tangnest-thinking-quest' ),
			'steps'           => __( 'Steps', 'tangnest-thinking-quest' ),
			'mission'         => __( 'Your mission', 'tangnest-thinking-quest' ),
			'officialLink'    => __( 'Official VEX Activity', 'tangnest-thinking-quest' ),
			'launchLink'      => __( 'Launch VEXcode VR', 'tangnest-thinking-quest' ),
			'newTab'          => __( '(opens in a new tab)', 'tangnest-thinking-quest' ),
			'learn'           => __( 'Learn the Idea', 'tangnest-thinking-quest' ),
			'thinking'        => __( 'My Thinking · Two Formative Questions', 'tangnest-thinking-quest' ),
			/* translators: 1: question number such as 1.1, 2: stage such as Predict. */
			'question'        => __( 'Question %1$s · %2$s', 'tangnest-thinking-quest' ),
			'thinkingIntro'   => __( 'Write before or after running VEXcode VR as indicated. Focus on what you think and what you actually observe.', 'tangnest-thinking-quest' ),
			/* translators: 1: question number such as 1.1, 2: stage such as Predict. */
			'questionTag'     => __( 'QUESTION %1$s · %2$s', 'tangnest-thinking-quest' ),
			'answerHint'      => __( 'Write a clear, short response...', 'tangnest-thinking-quest' ),
			'routeTitle'      => __( 'Try Your Robot Route', 'tangnest-thinking-quest' ),
			'routeNote'       => __( 'Plan some Drive For and Turn For movements, then see the route you predict. Run your actual robot program in VEXcode VR.', 'tangnest-thinking-quest' ),
			'buildRoute'      => __( 'Build a simple route', 'tangnest-thinking-quest' ),
			'routeFoot'       => __( 'The visualization uses a fixed starting point and headings. Use VEXcode VR for the actual activity evidence.', 'tangnest-thinking-quest' ),
			'startLine'       => __( 'Start: (0, 0), facing north. Add blocks and select Run.', 'tangnest-thinking-quest' ),
			'evidenceTitle'   => __( 'My Evidence & Reflection', 'tangnest-thinking-quest' ),
			'evidenceLabel'   => __( 'What did your VEXcode VR program show?', 'tangnest-thinking-quest' ),
			'evidenceHint'    => __( 'Expected... Observed... If different, I changed...', 'tangnest-thinking-quest' ),
			'evidenceNote'    => __( 'Your teacher will check the evidence you share and give you feedback on your robot\'s result.', 'tangnest-thinking-quest' ),
			// Evidence file (0.3.6).
			'fileHead'        => __( 'Evidence', 'tangnest-thinking-quest' ),
			'fileIntro'       => __( 'Attach your VEXcode VR project (.vrblocks or .vrpython) or a screenshot showing your robot\'s work.', 'tangnest-thinking-quest' ),
			'fileLabel'       => __( 'Choose a file to attach', 'tangnest-thinking-quest' ),
			'fileNone'        => __( 'No file selected yet', 'tangnest-thinking-quest' ),
			'fileUploading'   => __( 'Uploading…', 'tangnest-thinking-quest' ),
			'fileRemoving'    => __( 'Removing…', 'tangnest-thinking-quest' ),
			'fileRemove'      => __( 'Remove', 'tangnest-thinking-quest' ),
			/* translators: %s: file name. */
			'fileRemoveLabel' => __( 'Remove %s', 'tangnest-thinking-quest' ),
			/* translators: %s: file name. */
			'fileOpenLabel'   => __( 'Download %s', 'tangnest-thinking-quest' ),
			/* translators: %s: largest size such as 5 MB. */
			'fileTooBig'      => __( 'This file is too big. The largest file you can attach is %s.', 'tangnest-thinking-quest' ),
			'fileType'        => __( 'Only VEXcode VR projects (.vrblocks, .vrpython) and screenshots (.png, .jpg, .webp) can be attached.', 'tangnest-thinking-quest' ),
			'fileEmpty'       => __( 'This file is empty. Choose another file.', 'tangnest-thinking-quest' ),
			'fileFailed'      => __( 'The file could not be saved. Please try again.', 'tangnest-thinking-quest' ),
			'fileOffline'     => __( 'No connection. The file was not saved. Please try again.', 'tangnest-thinking-quest' ),
			'fileConflict'    => __( 'This activity was changed in another tab. Choose which text to keep, then attach the file again.', 'tangnest-thinking-quest' ),
			'fileOpenFailed'  => __( 'The file could not be opened. Please try again.', 'tangnest-thinking-quest' ),
			'saveDraft'       => __( 'Save draft', 'tangnest-thinking-quest' ),
			'submit'          => __( 'Submit for teacher review', 'tangnest-thinking-quest' ),
			'tryAgain'        => __( 'Try again', 'tangnest-thinking-quest' ),
			'saving'          => __( 'Saving…', 'tangnest-thinking-quest' ),
			/* translators: %s: local time such as 14:05. */
			'savedAt'         => __( 'Saved at %s', 'tangnest-thinking-quest' ),
			'notSaved'        => __( 'Not saved. Try again', 'tangnest-thinking-quest' ),
			'unsaved'         => __( 'Changes not saved yet', 'tangnest-thinking-quest' ),
			'offline'         => __( 'No connection. Your text is still here; we will keep trying.', 'tangnest-thinking-quest' ),
			'signIn'          => __( 'Please sign in again in a new tab, then press Try again.', 'tangnest-thinking-quest' ),
			'otherUser'       => __( 'A different account is signed in now. This text was not saved to it. Sign in again as yourself, then press Try again.', 'tangnest-thinking-quest' ),
			'gone'            => __( 'This activity is no longer available for your account. Copy your text before you leave.', 'tangnest-thinking-quest' ),
			'invalid'         => __( 'Some of your text could not be saved. Each box holds up to 5,000 characters.', 'tangnest-thinking-quest' ),
			'needAnswers'     => __( 'Answer both questions and write your evidence before you submit.', 'tangnest-thinking-quest' ),
			'leaveWarning'    => __( 'Some of your work is not saved yet.', 'tangnest-thinking-quest' ),
			'submittedTitle'  => __( 'Your activity has been submitted!', 'tangnest-thinking-quest' ),
			'submittedText'   => __( 'Your work is awaiting teacher review. You can move to the next activity.', 'tangnest-thinking-quest' ),
			'verifiedTitle'   => __( 'Your teacher has verified this activity.', 'tangnest-thinking-quest' ),
			'revisionTitle'   => __( 'Your teacher asked you to improve this activity.', 'tangnest-thinking-quest' ),
			'edit'            => __( 'Edit submitted responses', 'tangnest-thinking-quest' ),
			'editConfirm'     => __( 'You have already submitted this work. Do you want to edit your responses? The next button will be disabled until you submit again.', 'tangnest-thinking-quest' ),
			'editYes'         => __( 'Yes, edit my responses', 'tangnest-thinking-quest' ),
			'cancel'          => __( 'Cancel', 'tangnest-thinking-quest' ),
			'conflictTitle'   => __( 'This activity was changed in another tab or on another device.', 'tangnest-thinking-quest' ),
			'conflictText'    => __( 'Choose which text to keep. Nothing changes until you choose.', 'tangnest-thinking-quest' ),
			'keepMine'        => __( 'Keep what I wrote here', 'tangnest-thinking-quest' ),
			'useSaved'        => __( 'Use the saved version', 'tangnest-thinking-quest' ),
			'lockedElsewhere' => __( 'This activity was submitted in another tab or on another device. The submitted version is shown.', 'tangnest-thinking-quest' ),
			'unsavedBox'      => __( 'Text from this screen that was not saved', 'tangnest-thinking-quest' ),
			'preview'         => __( 'Preview: nothing is saved.', 'tangnest-thinking-quest' ),
			'loading'         => __( 'Loading…', 'tangnest-thinking-quest' ),
			'loadFailed'      => __( 'This activity could not be loaded. Please reload the page.', 'tangnest-thinking-quest' ),
			'answerLabel'     => __( 'My answer', 'tangnest-thinking-quest' ),
			'hint'            => __( 'Hint', 'tangnest-thinking-quest' ),
			// Route tool.
			'whenStarted'     => __( 'When Started', 'tangnest-thinking-quest' ),
			'blockType'       => __( 'Block type', 'tangnest-thinking-quest' ),
			'direction'       => __( 'Direction', 'tangnest-thinking-quest' ),
			'amount'          => __( 'Amount', 'tangnest-thinking-quest' ),
			'driveFor'        => __( 'Drive For', 'tangnest-thinking-quest' ),
			'turnFor'         => __( 'Turn For', 'tangnest-thinking-quest' ),
			'forward'         => __( 'forward', 'tangnest-thinking-quest' ),
			'reverse'         => __( 'reverse', 'tangnest-thinking-quest' ),
			'right'           => __( 'right', 'tangnest-thinking-quest' ),
			'left'            => __( 'left', 'tangnest-thinking-quest' ),
			'mm'              => __( 'mm', 'tangnest-thinking-quest' ),
			'degrees'         => __( 'degrees', 'tangnest-thinking-quest' ),
			'addBlock'        => __( '+ Add block', 'tangnest-thinking-quest' ),
			'runRoute'        => __( '▶ Run route', 'tangnest-thinking-quest' ),
			'clear'           => __( 'Clear', 'tangnest-thinking-quest' ),
			/* translators: %s: the label of one route block, with its direction and amount. */
			'removeBlock'     => __( 'Remove block: %s', 'tangnest-thinking-quest' ),
			'routeFull'       => __( 'The route can hold up to 20 blocks.', 'tangnest-thinking-quest' ),
			/* translators: 1: smallest whole number, 2: largest whole number. */
			'amountRange'     => __( 'Use a whole number from %1$s to %2$s.', 'tangnest-thinking-quest' ),
			'routeList'       => __( 'Route blocks', 'tangnest-thinking-quest' ),
			'routeDrawing'    => __( 'Drawing of the predicted route', 'tangnest-thinking-quest' ),
			'north'           => __( 'N ↑', 'tangnest-thinking-quest' ),
			'start'           => __( 'Start (0,0)', 'tangnest-thinking-quest' ),
			/* translators: %s: distance in mm. */
			'east'            => __( '%s mm east', 'tangnest-thinking-quest' ),
			/* translators: %s: distance in mm. */
			'west'            => __( '%s mm west', 'tangnest-thinking-quest' ),
			/* translators: %s: distance in mm. */
			'northOf'         => __( '%s mm north', 'tangnest-thinking-quest' ),
			/* translators: %s: distance in mm. */
			'southOf'         => __( '%s mm south', 'tangnest-thinking-quest' ),
			/* translators: 1: east/west part, 2: north/south part, 3: heading in degrees, 4: number of blocks. */
			'result'          => __( 'End position: (%1$s, %2$s), heading %3$s° clockwise from north. %4$s block(s).', 'tangnest-thinking-quest' ),
			// Tool Vault.
			'vaultBack'       => __( '← Activities', 'tangnest-thinking-quest' ),
			/* translators: %s: chapter label, for example "Chapter 1". Shown in capitals. */
			'vaultEyebrow'    => __( 'My Coding Tools · %s', 'tangnest-thinking-quest' ),
			'toolTry'         => __( 'Try it:', 'tangnest-thinking-quest' ),
			'toolWhy'         => __( 'Why?', 'tangnest-thinking-quest' ),
			// Final Project (0.4.0), V1.5 wording.
			'project'         => self::project_strings(),
			// 0.5.0: the teacher's feedback on the learner's screens (V1.5 feedback box).
			'reviewedTitle'   => __( 'Your teacher reviewed your work!', 'tangnest-thinking-quest' ),
			'suggestionTitle' => __( 'Your teacher has a suggestion', 'tangnest-thinking-quest' ),
			'reviseNote'      => __( 'You can improve your work and submit it again.', 'tangnest-thinking-quest' ),
			'stageVerified'   => __( 'Your teacher has verified this stage.', 'tangnest-thinking-quest' ),
			'stageRevision'   => __( 'Your teacher asked you to improve this stage.', 'tangnest-thinking-quest' ),
			'earlierComments' => __( 'Earlier teacher comments', 'tangnest-thinking-quest' ),
			'decisionNames'   => self::decision_names(),
			// 0.5.0: Teacher dashboard.
			'review'          => self::review_strings(),
			// 0.6.0: the redesigned activity screens (V4 wording).
			'act3'            => self::act3_strings(),
		);
	}

	/**
	 * Strings for the redesigned activity screens (0.6.0, activity3.js). The activity text
	 * itself comes from content version 3.
	 *
	 * @return array<string, mixed>
	 */
	public static function act3_strings() {
		return array(
			'sideTitle'       => __( 'Activities', 'tangnest-thinking-quest' ),
			'progressLabel'   => __( 'Activity steps done', 'tangnest-thinking-quest' ),
			/* translators: 1: activity number, 2: number of activities. Shown in capitals. */
			'eyebrow'         => __( 'Castle Crasher · Activity %1$s of %2$s', 'tangnest-thinking-quest' ),
			'steps'           => array(
				__( 'Predict', 'tangnest-thinking-quest' ),
				__( 'Test my prediction', 'tangnest-thinking-quest' ),
				__( 'Check my understanding', 'tangnest-thinking-quest' ),
			),
			'stepsLabel'      => __( 'Activity steps', 'tangnest-thinking-quest' ),
			'testsLabel'      => __( 'Tests', 'tangnest-thinking-quest' ),
			'done'            => __( '(done)', 'tangnest-thinking-quest' ),
			'testGate'        => __( 'Make all three predictions first.', 'tangnest-thinking-quest' ),
			'q1'              => __( 'Question 1 · Predict', 'tangnest-thinking-quest' ),
			'q2'              => __( 'Question 2 · Test my prediction', 'tangnest-thinking-quest' ),
			'q3'              => __( 'Question 3 · Check my understanding', 'tangnest-thinking-quest' ),
			'startNorth'      => __( 'Start facing north ↑', 'tangnest-thinking-quest' ),
			'reason'          => __( 'Why do you think so?', 'tangnest-thinking-quest' ),
			'placeholder'     => __( 'Write in your own words…', 'tangnest-thinking-quest' ),
			'choose'          => __( 'Choose…', 'tangnest-thinking-quest' ),
			'myPrediction'    => __( 'My prediction', 'tangnest-thinking-quest' ),
			'openVex'         => __( 'Open VEXcode VR', 'tangnest-thinking-quest' ),
			'official'        => __( 'Official VEX activity', 'tangnest-thinking-quest' ),
			'evidenceSummary' => __( 'Evidence · Optional', 'tangnest-thinking-quest' ),
			'evidenceIntro'   => __( 'Add a screenshot of your robot on the playground. Show where it stopped.', 'tangnest-thinking-quest' ),
			'evidenceTypes'   => __( 'PNG, JPG or WebP screenshot, or your VEXcode VR project. Up to 5 MB.', 'tangnest-thinking-quest' ),
			'testMy'          => __( 'Test my prediction →', 'tangnest-thinking-quest' ),
			'checkMy'         => __( 'Check my understanding →', 'tangnest-thinking-quest' ),
			'back'            => __( '← Back', 'tangnest-thinking-quest' ),
			'backPredict'     => __( '← Predict', 'tangnest-thinking-quest' ),
			'backTest'        => __( '← Test my prediction', 'tangnest-thinking-quest' ),
			'submitAct'       => __( 'Submit activity →', 'tangnest-thinking-quest' ),
			'nextAct'         => __( 'Next activity →', 'tangnest-thinking-quest' ),
			'sent'            => __( 'Submitted', 'tangnest-thinking-quest' ),
			'reviewEdit'      => __( 'Review or edit answers →', 'tangnest-thinking-quest' ),
			'sentWait'        => __( 'Your activity is submitted. Waiting for teacher review.', 'tangnest-thinking-quest' ),
			'editAnswers'     => __( 'Edit my answers', 'tangnest-thinking-quest' ),
			/* translators: %s: activity number. */
			'locked'          => __( 'Locked: submit Activity %s first', 'tangnest-thinking-quest' ),
			/* translators: %s: activity number. */
			'lockedText'      => __( 'This activity opens after you submit Activity %s.', 'tangnest-thinking-quest' ),
			/* translators: %s: activity number. */
			'lockedGo'        => __( 'Go to Activity %s →', 'tangnest-thinking-quest' ),
			'lockedSave'      => __( 'Submit the previous activity first. Nothing was saved here.', 'tangnest-thinking-quest' ),
			'seeWhere'        => __( '▷ See where it stops', 'tangnest-thinking-quest' ),
			'routePreview'    => __( 'Route preview', 'tangnest-thinking-quest' ),
			'routeFoot'       => __( 'Top view · Distances rounded to mm. Check the actual run in VR.', 'tangnest-thinking-quest' ),
			/* translators: 1: smallest whole number, 2: largest whole number. */
			'previewNeed'     => __( 'Choose the block and type a whole number from %1$s to %2$s.', 'tangnest-thinking-quest' ),
			/* translators: %s: heading in degrees. */
			'heading'         => __( 'Heading %s°', 'tangnest-thinking-quest' ),
			'atStart'         => __( 'At START', 'tangnest-thinking-quest' ),
			/* translators: %s: a place such as "200 mm east". */
			'ofStart'         => __( '%s of START', 'tangnest-thinking-quest' ),
			'startShort'      => __( 'Start', 'tangnest-thinking-quest' ),
			'startCaps'       => __( 'START', 'tangnest-thinking-quest' ),
			'northShort'      => __( 'N ↑', 'tangnest-thinking-quest' ),
			'northLong'       => __( '↑ North', 'tangnest-thinking-quest' ),
			/* translators: %s: block number. */
			'blockN'          => __( 'Block %s', 'tangnest-thinking-quest' ),
			'addBlock'        => __( '＋ Add block', 'tangnest-thinking-quest' ),
			'chooseBlock'     => __( 'Choose block', 'tangnest-thinking-quest' ),
			/* translators: %s: instruction number. */
			'instruction'     => __( 'Instruction %s', 'tangnest-thinking-quest' ),
			/* translators: %s: instruction number. */
			'value'           => __( 'Value for instruction %s', 'tangnest-thinking-quest' ),
			/* translators: %s: instruction number. */
			'moveUp'          => __( 'Move instruction %s up', 'tangnest-thinking-quest' ),
			/* translators: %s: instruction number. */
			'removeRow'       => __( 'Remove instruction %s', 'tangnest-thinking-quest' ),
			/* translators: 1: smallest whole number, 2: largest whole number. */
			'range'           => __( 'Use a whole number from %1$s to %2$s.', 'tangnest-thinking-quest' ),
			/* translators: %s: block number. */
			'finishBlock'     => __( 'Finish block %s to see the next move.', 'tangnest-thinking-quest' ),
			/* translators: %s: block number. */
			'afterBlock'      => __( 'After block %s', 'tangnest-thinking-quest' ),
			/* translators: %s: a direction such as "↑ North". */
			'facing'          => __( 'Facing %s', 'tangnest-thinking-quest' ),
			/* translators: 1: block number, 2: place, 3: direction. */
			'mapLabel'        => __( 'After block %1$s, the robot is %2$s, facing %3$s', 'tangnest-thinking-quest' ),
			'gridLabel'       => __( 'Grid: choose the square where you think the robot will stop. Use the arrow keys to move.', 'tangnest-thinking-quest' ),
			'noPoint'         => __( 'No square chosen yet', 'tangnest-thinking-quest' ),
			'reset'           => __( 'Reset', 'tangnest-thinking-quest' ),
			'practiceStart'   => __( 'Start facing north ↑.', 'tangnest-thinking-quest' ),
			'practiceReset'   => __( 'Reset · Heading 0°', 'tangnest-thinking-quest' ),
			/* translators: 1: block such as "Drive forward 100 mm", 2: heading in degrees. */
			'practiceInfo'    => __( '%1$s · Heading %2$s°', 'tangnest-thinking-quest' ),
			'practiceFar'     => __( 'Reset the mini demo to try again.', 'tangnest-thinking-quest' ),
			/* translators: %s: a direction such as "↑ North". */
			'facingNow'       => __( 'Facing %s', 'tangnest-thinking-quest' ),
			'compass'         => __( 'Compass', 'tangnest-thinking-quest' ),
			/* translators: %s: test number. */
			'testN'           => __( 'Test %s', 'tangnest-thinking-quest' ),
			'predictionShort' => __( 'Prediction', 'tangnest-thinking-quest' ),
			'resultShort'     => __( 'Result', 'tangnest-thinking-quest' ),
			'previewSubmit'   => __( 'Preview: nothing is saved and Submit is turned off.', 'tangnest-thinking-quest' ),
			// 0.15.0: blocks, practice, launch panel, automatic matching, missing work, sending.
			'robotUrl' => \Tangnest\ThinkingQuest\Settings::robot_picture_url(),
			'blocksTitle' => __( 'Blocks you\'ll use', 'tangnest-thinking-quest' ),
			'example' => __( 'Example', 'tangnest-thinking-quest' ),
			'yourProgram' => __( 'Your program', 'tangnest-thinking-quest' ),
			'or' => __( 'or', 'tangnest-thinking-quest' ),
			'whenStarted' => __( 'when started', 'tangnest-thinking-quest' ),
			'blockDrive' => __( 'drive', 'tangnest-thinking-quest' ),
			'blockTurn' => __( 'turn', 'tangnest-thinking-quest' ),
			'blockFor' => __( 'for', 'tangnest-thinking-quest' ),
			'dirForward' => __( 'forward', 'tangnest-thinking-quest' ),
			'dirReverse' => __( 'reverse', 'tangnest-thinking-quest' ),
			'dirLeft' => __( 'left', 'tangnest-thinking-quest' ),
			'dirRight' => __( 'right', 'tangnest-thinking-quest' ),
			'unitMm' => __( 'mm', 'tangnest-thinking-quest' ),
			'unitDeg' => __( 'degrees', 'tangnest-thinking-quest' ),
			'p1Intro' => __( 'Choose forward or reverse. Pick a distance. Try the block.', 'tangnest-thinking-quest' ),
			'direction' => __( 'Direction', 'tangnest-thinking-quest' ),
			'distance' => __( 'Distance', 'tangnest-thinking-quest' ),
			'tryBlock' => __( 'Try the block', 'tangnest-thinking-quest' ),
			'p1Foot' => __( 'Practice is not saved. Each try starts again at START.', 'tangnest-thinking-quest' ),
			'p2Intro' => __( 'The robot turns on the spot. Each turn starts where the last turn ended.', 'tangnest-thinking-quest' ),
			'p3Summary' => __( 'Practice here · Drive, turn and drive again', 'tangnest-thinking-quest' ),
			'p3Lead' => __( 'Where will your robot stop?', 'tangnest-thinking-quest' ),
			'p3Intro' => __( 'Pick a distance. Picture the next spot before you drive. Try a turn. Can you describe where the robot is now?', 'tangnest-thinking-quest' ),
			'turnLeft90' => __( 'Turn left 90°', 'tangnest-thinking-quest' ),
			'turnRight90' => __( 'Turn right 90°', 'tangnest-thinking-quest' ),
			/* translators: %s: distance in millimetres. */
			'driveMm' => __( 'Drive forward %s mm', 'tangnest-thinking-quest' ),
			'movesTitle' => __( 'Your moves', 'tangnest-thinking-quest' ),
			'noMoves' => __( 'No moves yet.', 'tangnest-thinking-quest' ),
			/* translators: 1: distance in millimetres, 2: direction word such as "north". */
			'moveDrive' => __( 'Drive forward %1$s mm %2$s', 'tangnest-thinking-quest' ),
			/* translators: %s: millimetres. */
			'scaleKey' => __( 'Each square is %s mm', 'tangnest-thinking-quest' ),
			'positionTitle' => __( 'Position from START', 'tangnest-thinking-quest' ),
			'facingTitle' => __( 'Facing', 'tangnest-thinking-quest' ),
			/* translators: %s: millimetres. */
			'posN' => __( '%s mm north', 'tangnest-thinking-quest' ),
			/* translators: %s: millimetres. */
			'posS' => __( '%s mm south', 'tangnest-thinking-quest' ),
			/* translators: %s: millimetres. */
			'posE' => __( '%s mm east', 'tangnest-thinking-quest' ),
			/* translators: %s: millimetres. */
			'posW' => __( '%s mm west', 'tangnest-thinking-quest' ),
			'and' => __( ' and ', 'tangnest-thinking-quest' ),
			/* translators: %s: an area such as "northeast". */
			'quadrant' => __( 'in the %s part of the map', 'tangnest-thinking-quest' ),
			/* translators: 1: a place, 2: a direction. */
			'live' => __( 'Position from START: %1$s. Facing %2$s.', 'tangnest-thinking-quest' ),
			/* translators: %s: where the robot is. */
			'practiceMap' => __( 'Practice map. %s', 'tangnest-thinking-quest' ),
			'tryItTitle' => __( 'Try it', 'tangnest-thinking-quest' ),
			'tryIt' => __( 'Start facing north. Drive 400 mm twice. Turn right 90°. Drive 200 mm. Before you try it, point to where you think the robot will stop.', 'tangnest-thinking-quest' ),
			'starter' => __( 'I think the robot will stop ___ mm ___ and ___ mm ___ from START. It will face ___.', 'tangnest-thinking-quest' ),
			'tryAfter' => __( 'Where did it stop? Which move changed the way it faced?', 'tangnest-thinking-quest' ),
			'predictLaunch' => __( 'Open VEXcode VR. Choose the Castle Crasher playground. Build the program shown here. Wait before you press Run. First, tell us what you think will happen.', 'tangnest-thinking-quest' ),
			'launchVex'    => __( 'Open VEXcode VR', 'tangnest-thinking-quest' ),
			'newTab' => __( 'Opens in a new tab. Come back here to answer.', 'tangnest-thinking-quest' ),
			'launchTitle' => __( 'Open Castle Crasher in VEXcode VR', 'tangnest-thinking-quest' ),
			'launchText' => __( 'Choose the Castle Crasher playground. Reset the playground. Keep your blocks.', 'tangnest-thinking-quest' ),
			'whatThink' => __( 'What do you think will happen?', 'tangnest-thinking-quest' ),
			'testRun' => __( 'Start facing north ↑. Connect the blocks under When started. Press Run once. Watch until the robot stops.', 'tangnest-thinking-quest' ),
			'testRunTurn' => __( 'Start facing north ↑. Run just this turn. Which way does the robot face now?', 'tangnest-thinking-quest' ),
			/* translators: %s: test number. */
			'testOf' => __( 'Test %s of 3', 'tangnest-thinking-quest' ),
			'sawTitle' => __( 'What did you see in VEXcode VR?', 'tangnest-thinking-quest' ),
			'checkGuide' => __( 'Choose your answer first. Then try it in VEXcode VR.', 'tangnest-thinking-quest' ),
			'kept' => __( 'Your first prediction is kept so you can compare.', 'tangnest-thinking-quest' ),
			/* translators: 1: test number, 2: a turn such as "Right 90°". */
			'mHead' => __( 'Test %1$s · %2$s', 'tangnest-thinking-quest' ),
			'mPred' => __( 'My prediction', 'tangnest-thinking-quest' ),
			'mSaw' => __( 'What I saw', 'tangnest-thinking-quest' ),
			'mMatched' => __( '✓ Matched', 'tangnest-thinking-quest' ),
			'mNot' => __( '≠ Not matched', 'tangnest-thinking-quest' ),
			'mWait' => __( '○ Waiting', 'tangnest-thinking-quest' ),
			/* translators: 1: tests with an observation, 2: matches. */
			'mRecorded' => __( '%1$s of 3 tests recorded · %2$s matched', 'tangnest-thinking-quest' ),
			/* translators: %s: matches. */
			'mDone' => __( '%s of 3 predictions matched what you saw.', 'tangnest-thinking-quest' ),
			'mDoneT' => __( '%s of 3 predictions matched what the learner saw.', 'tangnest-thinking-quest' ),
			'mCaption' => __( 'Your predictions and what you saw', 'tangnest-thinking-quest' ),
			'nSubmitOne' => __( 'One more step before you submit', 'tangnest-thinking-quest' ),
			/* translators: %s: number of things. */
			'nSubmitMany' => __( '%s things to finish before you submit', 'tangnest-thinking-quest' ),
			'nContinueOne' => __( 'One more step before you continue', 'tangnest-thinking-quest' ),
			/* translators: %s: number of things. */
			'nContinueMany' => __( '%s things to finish before you continue', 'tangnest-thinking-quest' ),
			'nNext' => __( 'Go to next missing answer', 'tangnest-thinking-quest' ),
			'nReady' => __( 'Ready to submit', 'tangnest-thinking-quest' ),
			'nReadyGo' => __( 'Ready to continue', 'tangnest-thinking-quest' ),
			'nReturn' => __( 'Return to Submit activity', 'tangnest-thinking-quest' ),
			'nContinue' => __( 'Continue', 'tangnest-thinking-quest' ),
			/* translators: %s: number of things. */
			'nLeft' => __( '%s left to finish', 'tangnest-thinking-quest' ),
			'nShow' => __( 'Show the list', 'tangnest-thinking-quest' ),
			'goPredict' => __( 'Go to Predict', 'tangnest-thinking-quest' ),
			'goTestStep' => __( 'Go to Test my prediction', 'tangnest-thinking-quest' ),
			'goCheck' => __( 'Go to Check my understanding', 'tangnest-thinking-quest' ),
			/* translators: %s: test number. */
			'goTest' => __( 'Go to Test %s', 'tangnest-thinking-quest' ),
			/* translators: %s: prediction number. */
			'goPrediction' => __( 'Go to prediction %s', 'tangnest-thinking-quest' ),
			'goBox' => __( 'Go to the checkbox', 'tangnest-thinking-quest' ),
			'writeMine' => __( 'Write my explanation', 'tangnest-thinking-quest' ),
			'sending' => __( 'Sending…', 'tangnest-thinking-quest' ),
			'sendFailed' => __( 'We couldn\'t send your activity. Please try again.', 'tangnest-thinking-quest' ),
			// 0.15.0: what the missing-work notice asks for. Never says that an answer is wrong.
			'needN' => array(
				'point' => __( 'Tap the square where you think the robot will stop.', 'tangnest-thinking-quest' ),
				'pred' => __( 'Choose where you think the robot will stop.', 'tangnest-thinking-quest' ),
				'predFace' => __( 'Choose which way you think the robot will face.', 'tangnest-thinking-quest' ),
				'reason' => __( 'Write why you think so.', 'tangnest-thinking-quest' ),
				/* translators: %s: the checkbox text. */
				'ran' => __( 'Run your program in VEXcode VR. Then tick “%s”', 'tangnest-thinking-quest' ),
				'where' => __( 'Choose where the robot stopped.', 'tangnest-thinking-quest' ),
				'face' => __( 'Choose which way the robot faced.', 'tangnest-thinking-quest' ),
				'match' => __( 'Choose whether the robot did what you thought.', 'tangnest-thinking-quest' ),
				/* translators: %s: the question. */
				'explain' => __( 'Answer this question: %s', 'tangnest-thinking-quest' ),
				'blocks' => __( 'Add your instructions.', 'tangnest-thinking-quest' ),
				/* translators: %s: instruction number. */
				'blockOp' => __( 'Choose a block for instruction %s.', 'tangnest-thinking-quest' ),
				/* translators: %s: instruction number. */
				'blockV' => __( 'Type a whole number for instruction %s.', 'tangnest-thinking-quest' ),
				/* translators: %s: prediction number. */
				'p' => __( 'Choose a direction for prediction %s.', 'tangnest-thinking-quest' ),
				/* translators: %s: prediction number. */
				'why' => __( 'Write why for prediction %s.', 'tangnest-thinking-quest' ),
				/* translators: %s: test number. */
				't' => __( 'Choose which way the robot faced after Test %s.', 'tangnest-thinking-quest' ),
				'pick' => __( 'Choose one Turn For block.', 'tangnest-thinking-quest' ),
			),
			// What a submission still needs. Never says that an answer is wrong.
			'need'            => array(
				'point'      => __( 'Before you submit: tap the square where you think the robot will stop.', 'tangnest-thinking-quest' ),
				'pred'       => __( 'Before you submit: choose where you think the robot will stop.', 'tangnest-thinking-quest' ),
				'predFace'   => __( 'Before you submit: choose which way you think the robot will face.', 'tangnest-thinking-quest' ),
				'reason'     => __( 'Before you submit: write why you think so.', 'tangnest-thinking-quest' ),
				'ran'        => __( 'Before you submit: tick the box when you have run the program in VEXcode VR.', 'tangnest-thinking-quest' ),
				'where'      => __( 'Before you submit: choose where the robot stopped.', 'tangnest-thinking-quest' ),
				'face'       => __( 'Before you submit: choose which way the robot faced.', 'tangnest-thinking-quest' ),
				'match'      => __( 'Before you submit: choose whether the robot did what you thought.', 'tangnest-thinking-quest' ),
				'matchTurns' => __( 'Before you submit: choose how many predictions matched what you saw.', 'tangnest-thinking-quest' ),
				'explain'    => __( 'Before you submit: answer the question about what you saw.', 'tangnest-thinking-quest' ),
				'blocks'     => __( 'Before you submit: add your instructions.', 'tangnest-thinking-quest' ),
				/* translators: %s: instruction number. */
				'blockOp'    => __( 'Before you submit: choose a block for instruction %s.', 'tangnest-thinking-quest' ),
				/* translators: %s: instruction number. */
				'blockV'     => __( 'Before you submit: type a whole number for instruction %s.', 'tangnest-thinking-quest' ),
				/* translators: %s: prediction number. */
				'p'          => __( 'Before you submit: choose a direction for prediction %s.', 'tangnest-thinking-quest' ),
				/* translators: %s: prediction number. */
				'why'        => __( 'Before you submit: write why for prediction %s.', 'tangnest-thinking-quest' ),
				/* translators: %s: test number. */
				't'          => __( 'Before you submit: choose which way the robot faced in test %s.', 'tangnest-thinking-quest' ),
				'pick'       => __( 'Before you submit: choose one Turn For block.', 'tangnest-thinking-quest' ),
			),
		);
	}

	/**
	 * Names of review decisions, as shown in the review history (0.5.0).
	 *
	 * @return array<string, string>
	 */
	public static function decision_names() {
		return array(
			'verified' => __( 'Verified', 'tangnest-thinking-quest' ),
			'revision' => __( 'Revision requested', 'tangnest-thinking-quest' ),
			'reopen'   => __( 'Reopened for revision', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * Words of the Teacher dashboard (0.5.0); V1.5 wording where V1.5 has it.
	 *
	 * @return array<string, mixed>
	 */
	public static function review_strings() {
		return array(
			/* translators: %s: chapter label, for example "Chapter 1". Shown in capitals. */
			'eyebrow'        => __( 'Teacher review · %s', 'tangnest-thinking-quest' ),
			'title'          => __( 'My Students & Reviews', 'tangnest-thinking-quest' ),
			'intro'          => __( 'Choose an item to see every learner’s work for it on one screen. Reviews are formative: there are no numerical marks.', 'tangnest-thinking-quest' ),
			'metricLearners' => __( 'Assigned learners', 'tangnest-thinking-quest' ),
			'metricWaiting'  => __( 'Items awaiting review', 'tangnest-thinking-quest' ),
			'metricVerified' => __( 'Items verified', 'tangnest-thinking-quest' ),
			'itemsTitle'     => __( 'Items', 'tangnest-thinking-quest' ),
			'chooseItem'     => __( 'Item to review', 'tangnest-thinking-quest' ),
			'learnGroup'     => __( 'Learn & Practice', 'tangnest-thinking-quest' ),
			'projectGroup'   => __( 'My Final Project', 'tangnest-thinking-quest' ),
			/* translators: %s: activity number. */
			'activityN'      => __( 'Activity %s', 'tangnest-thinking-quest' ),
			/* translators: %s: stage number. */
			'stageN'         => __( 'Stage %s', 'tangnest-thinking-quest' ),
			/* translators: 1: waiting, 2: verified, 3: not started. */
			'itemCounts'     => __( '%1$s waiting · %2$s verified · %3$s not started', 'tangnest-thinking-quest' ),
			/* translators: 1: item, e.g. "Activity 2" or "Stage 3", 2: number waiting. Short text for the phone item picker. */
			'itemShort'      => __( '%1$s · %2$s waiting', 'tangnest-thinking-quest' ),
			'activityReview' => __( 'Activity review', 'tangnest-thinking-quest' ),
			'projectReview'  => __( 'My Final Project review', 'tangnest-thinking-quest' ),
			'activityPill'   => __( 'Two formative questions', 'tangnest-thinking-quest' ),
			'stagePill'      => __( 'One project stage', 'tangnest-thinking-quest' ),
			'filtersLabel'   => __( 'Show', 'tangnest-thinking-quest' ),
			'filters'        => array(
				'waiting'     => __( 'Waiting for review', 'tangnest-thinking-quest' ),
				'revision'    => __( 'Revise requested', 'tangnest-thinking-quest' ),
				'verified'    => __( 'Verified', 'tangnest-thinking-quest' ),
				'all'         => __( 'All', 'tangnest-thinking-quest' ),
				'not_started' => __( 'Not started', 'tangnest-thinking-quest' ),
			),
			/* translators: 1: filter name, 2: number of learners. */
			'filterCount'    => __( '%1$s (%2$s)', 'tangnest-thinking-quest' ),
			'search'         => __( 'Search by learner name', 'tangnest-thinking-quest' ),
			'searchButton'   => __( 'Search', 'tangnest-thinking-quest' ),
			'clearSearch'    => __( 'Clear', 'tangnest-thinking-quest' ),
			/* translators: 1: first shown, 2: last shown, 3: total. */
			'showing'        => __( 'Showing %1$s–%2$s of %3$s', 'tangnest-thinking-quest' ),
			'caughtUp'       => __( 'All caught up on this item', 'tangnest-thinking-quest' ),
			/* translators: 1: item name, 2: number of learners waiting. */
			'nextItem'       => __( 'Next: %1$s · %2$s waiting →', 'tangnest-thinking-quest' ),
			'nothingWaiting' => __( 'Nothing else is waiting for review.', 'tangnest-thinking-quest' ),
			/* translators: %s: filter name, such as Verified. */
			'movedTo'        => __( 'Moved to %s.', 'tangnest-thinking-quest' ),
			'noneFound'      => __( 'No learners match.', 'tangnest-thinking-quest' ),
			'noLearners'     => __( 'No learners are enrolled in this course yet.', 'tangnest-thinking-quest' ),
			'previous'       => __( '← Previous', 'tangnest-thinking-quest' ),
			'next'           => __( 'Next →', 'tangnest-thinking-quest' ),
			/* translators: 1: page, 2: number of pages. */
			'pageOf'         => __( 'Page %1$s of %2$s', 'tangnest-thinking-quest' ),
			'loading'        => __( 'Loading…', 'tangnest-thinking-quest' ),
			'loadFailed'     => __( 'The review list could not be loaded. Check your connection and try again.', 'tangnest-thinking-quest' ),
			'tryAgain'       => __( 'Try again', 'tangnest-thinking-quest' ),
			'states'         => array(
				'submitted'   => __( 'Awaiting teacher', 'tangnest-thinking-quest' ),
				'revision'    => __( 'Needs revision', 'tangnest-thinking-quest' ),
				'verified'    => __( 'Verified', 'tangnest-thinking-quest' ),
				'not_started' => __( 'Not started', 'tangnest-thinking-quest' ),
			),
			'draftInProgress' => __( 'Draft in progress', 'tangnest-thinking-quest' ),
			/* translators: %s: date and time. */
			'submittedAt'    => __( 'Submitted %s', 'tangnest-thinking-quest' ),
			/* translators: %s: attempt number. */
			'attempt'        => __( 'Attempt %s', 'tangnest-thinking-quest' ),
			'openLearner'    => __( 'View learner →', 'tangnest-thinking-quest' ),
			'waitingTitle'   => __( 'Waiting for submission', 'tangnest-thinking-quest' ),
			'waitingText'    => __( 'This learner has not submitted this item yet.', 'tangnest-thinking-quest' ),
			'submission'     => __( 'Student submission', 'tangnest-thinking-quest' ),
			'notAnswered'    => __( 'Not answered', 'tangnest-thinking-quest' ),
			// 0.6.0: labels of a version 3 submission (no expected answers).
			'v3'             => array(
				'prediction' => __( 'Prediction', 'tangnest-thinking-quest' ),
				'result'     => __( 'Result', 'tangnest-thinking-quest' ),
				'why'        => __( 'Why', 'tangnest-thinking-quest' ),
				'facing'     => __( 'Facing', 'tangnest-thinking-quest' ),
				'ran'        => __( 'Ran the program in VEXcode VR', 'tangnest-thinking-quest' ),
				'yes'        => __( 'Yes', 'tangnest-thinking-quest' ),
			),
			'evidence'       => __( 'Evidence observation', 'tangnest-thinking-quest' ),
			'none'           => __( 'None', 'tangnest-thinking-quest' ),
			'stageResponse'  => __( 'Stage response', 'tangnest-thinking-quest' ),
			'route'          => __( 'Route blocks', 'tangnest-thinking-quest' ),
			'noRoute'        => __( 'No route blocks.', 'tangnest-thinking-quest' ),
			'evidenceFile'   => __( '⬇ Inspect attached evidence', 'tangnest-thinking-quest' ),
			/* translators: 1: experiment number, 2: file name. */
			'testFile'       => __( 'Experiment %1$s · %2$s', 'tangnest-thinking-quest' ),
			'fileFailed'     => __( 'The file could not be downloaded.', 'tangnest-thinking-quest' ),
			'conversation'   => __( 'Conversation on this item', 'tangnest-thinking-quest' ),
			'noComments'     => __( 'No comments yet.', 'tangnest-thinking-quest' ),
			'teacher'        => __( 'Teacher', 'tangnest-thinking-quest' ),
			'commentLabel'   => __( 'Teacher comment or question', 'tangnest-thinking-quest' ),
			'commentHint'    => __( 'Ask a specific question or provide actionable feedback...', 'tangnest-thinking-quest' ),
			'commentNote'    => __( 'Optional when you verify. Needed when you ask the learner to revise.', 'tangnest-thinking-quest' ),
			'verify'         => __( 'Verify', 'tangnest-thinking-quest' ),
			'revise'         => __( 'Ask to revise', 'tangnest-thinking-quest' ),
			'reopen'         => __( 'Reopen for revision', 'tangnest-thinking-quest' ),
			'reopenNote'     => __( 'Verified work is final for the learner. Reopen it only if it needs more work; your comment tells the learner why.', 'tangnest-thinking-quest' ),
			'reopenConfirm'  => __( 'Reopen and send', 'tangnest-thinking-quest' ),
			'cancel'         => __( 'Cancel', 'tangnest-thinking-quest' ),
			'needComment'    => __( 'Write a comment first: the learner needs to know what to improve.', 'tangnest-thinking-quest' ),
			'tooLong'        => __( 'The comment is too long.', 'tangnest-thinking-quest' ),
			'saving'         => __( 'Saving…', 'tangnest-thinking-quest' ),
			/* translators: %s: learner name. */
			'sharedVerified' => __( 'Verified. Review shared with %s.', 'tangnest-thinking-quest' ),
			/* translators: %s: learner name. */
			'sharedRevision' => __( 'Revision requested. Review shared with %s.', 'tangnest-thinking-quest' ),
			'conflict'       => __( 'Someone else changed this work (another teacher, or the learner). The latest version is shown; nothing was saved.', 'tangnest-thinking-quest' ),
			'notReviewable'  => __( 'This work can no longer be reviewed in this way. Its latest state is shown; nothing was saved.', 'tangnest-thinking-quest' ),
			'signIn'         => __( 'You seem to be signed out. Sign in again in another tab, then try again. Nothing was saved.', 'tangnest-thinking-quest' ),
			'gone'           => __( 'This work is no longer available to you.', 'tangnest-thinking-quest' ),
			'failed'         => __( 'The review could not be saved. Check your connection and try again.', 'tangnest-thinking-quest' ),
			'revisionWait'   => __( 'Waiting for the learner to improve and resubmit.', 'tangnest-thinking-quest' ),
			'learnerEyebrow' => __( 'Individual learner', 'tangnest-thinking-quest' ),
			/* translators: 1: learner name, 2: chapter label. */
			'learnerTitle'   => __( '%1$s — %2$s', 'tangnest-thinking-quest' ),
			'backToItems'    => __( '← All items', 'tangnest-thinking-quest' ),
			/* translators: %s: number of activities. */
			'learnSection'   => __( 'Learn & Practice · %s activities', 'tangnest-thinking-quest' ),
			/* translators: %s: number of stages. */
			'projectSection' => __( 'My Final Project · %s thinking stages', 'tangnest-thinking-quest' ),
			'metricActivities' => __( 'Activities verified', 'tangnest-thinking-quest' ),
			'metricStages'   => __( 'Project stages verified', 'tangnest-thinking-quest' ),
			'pagesLabel'     => __( 'Pages', 'tangnest-thinking-quest' ),
			'reviewRow'      => __( 'Review →', 'tangnest-thinking-quest' ),
			'hideRow'        => __( 'Close review', 'tangnest-thinking-quest' ),
			'leaveConfirm'   => __( 'Your comment has not been sent. Leave without sending it?', 'tangnest-thinking-quest' ),
			'leave'          => __( 'Leave', 'tangnest-thinking-quest' ),
			'stay'           => __( 'Stay', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * Words of the Final Project screens (0.4.0). The stage texts come from the content.
	 *
	 * @return array<string, mixed>
	 */
	public static function project_strings() {
		return array(
			'header'        => __( 'My Final Project', 'tangnest-thinking-quest' ),
			'headerMeta'    => __( 'Seven thinking stages', 'tangnest-thinking-quest' ),
			'stageMeta'     => __( 'Castle Explorer', 'tangnest-thinking-quest' ),
			'lockPreview'   => __( 'Preview mode: you may explore and save a draft, but the project cannot be submitted before all three activities are verified.', 'tangnest-thinking-quest' ),
			'lockFirst'     => __( 'Complete the three activities first.', 'tangnest-thinking-quest' ),
			'openStage'     => __( 'Open stage →', 'tangnest-thinking-quest' ),
			'progressTitle' => __( 'Project progress', 'tangnest-thinking-quest' ),
			/* translators: 1: number of verified stages, 2: "Project approved" or "Not yet approved". */
			'progressLine'  => __( '%1$s of 7 stages verified · %2$s', 'tangnest-thinking-quest' ),
			'approved'      => __( 'Project approved', 'tangnest-thinking-quest' ),
			'notApproved'   => __( 'Not yet approved', 'tangnest-thinking-quest' ),
			'progressNote'  => __( 'Teacher review, questions, and the final comment are inside each stage, not in a separate conversation feed.', 'tangnest-thinking-quest' ),
			'cardStates'    => array(
				ItemRules::STATE_NOT_STARTED => __( 'Draft', 'tangnest-thinking-quest' ),
				ItemRules::STATUS_DRAFT      => __( 'Draft', 'tangnest-thinking-quest' ),
				ItemRules::STATUS_SUBMITTED  => __( 'Not yet reviewed', 'tangnest-thinking-quest' ),
				ItemRules::STATUS_REVISION   => __( 'Edit & resubmit', 'tangnest-thinking-quest' ),
				ItemRules::STATUS_VERIFIED   => __( 'Reviewed', 'tangnest-thinking-quest' ),
			),
			'allStages'     => __( '← All 7 stages', 'tangnest-thinking-quest' ),
			'allShort'      => __( 'All stages', 'tangnest-thinking-quest' ),
			'nextStage'     => __( 'Next Thinking Stage →', 'tangnest-thinking-quest' ),
			/* translators: %s: stage name such as My Goal. */
			'submitted'     => __( '%s submitted!', 'tangnest-thinking-quest' ),
			'waiting'       => __( 'Waiting for review', 'tangnest-thinking-quest' ),
			'reviewNow'     => __( 'Your teacher can now review your work.', 'tangnest-thinking-quest' ),
			'reviewed'      => __( 'Your teacher reviewed your work!', 'tangnest-thinking-quest' ),
			'suggestion'    => __( 'Your teacher has a suggestion', 'tangnest-thinking-quest' ),
			'readReview'    => __( 'Read your review below.', 'tangnest-thinking-quest' ),
			/* translators: 1: stage number, 2: number of stages. Shown in capitals. */
			'stageOf'       => __( 'Stage %1$s of %2$s', 'tangnest-thinking-quest' ),
			'stageLock'     => __( 'Save a draft now. Your teacher needs to verify all three activities before you can submit project stages.', 'tangnest-thinking-quest' ),
			'submitStage'   => __( 'Submit stage', 'tangnest-thinking-quest' ),
			'editResponse'  => __( 'Edit response', 'tangnest-thinking-quest' ),
			'lockedReview'  => __( '🔒 Reviewed', 'tangnest-thinking-quest' ),
			// Route planner and algorithm builder.
			'drawPath'      => __( 'Draw my pathway', 'tangnest-thinking-quest' ),
			'routeControls' => __( 'Route controls', 'tangnest-thinking-quest' ),
			'savedPath'     => __( 'My saved pathway', 'tangnest-thinking-quest' ),
			'instructions'  => __( 'My instructions', 'tangnest-thinking-quest' ),
			'grid'          => __( '100 mm grid', 'tangnest-thinking-quest' ),
			'mapNote'       => __( 'Map estimates only. Test clearances in Castle Crasher.', 'tangnest-thinking-quest' ),
			'moves'         => array(
				__( '↑ Drive forward', 'tangnest-thinking-quest' ),
				__( '↓ Drive reverse', 'tangnest-thinking-quest' ),
				__( '↶ Turn left', 'tangnest-thinking-quest' ),
				__( '↷ Turn right', 'tangnest-thinking-quest' ),
				__( '⚑ Mark visit', 'tangnest-thinking-quest' ),
			),
			'colours'       => array(
				__( 'Red', 'tangnest-thinking-quest' ),
				__( 'Green', 'tangnest-thinking-quest' ),
				__( 'Blue', 'tangnest-thinking-quest' ),
				__( 'Purple', 'tangnest-thinking-quest' ),
				__( 'Amber', 'tangnest-thinking-quest' ),
				__( 'Navy', 'tangnest-thinking-quest' ),
			),
			'lineColour'    => __( 'Line colour', 'tangnest-thinking-quest' ),
			'amount'        => __( 'Movement amount', 'tangnest-thinking-quest' ),
			'mm'            => __( 'mm', 'tangnest-thinking-quest' ),
			'degrees'       => __( 'degrees', 'tangnest-thinking-quest' ),
			'stopHere'      => __( 'Stop here', 'tangnest-thinking-quest' ),
			'add'           => __( '+ Add', 'tangnest-thinking-quest' ),
			'markVisit'     => __( 'Mark visit', 'tangnest-thinking-quest' ),
			'update'        => __( 'Update step', 'tangnest-thinking-quest' ),
			'undo'          => __( 'Undo', 'tangnest-thinking-quest' ),
			'reset'         => __( 'Reset', 'tangnest-thinking-quest' ),
			'stepEdit'      => __( 'Edit', 'tangnest-thinking-quest' ),
			/* translators: 1: action such as Edit or Move up, 2: step number. */
			'stepLabel'     => __( '%1$s step %2$s', 'tangnest-thinking-quest' ),
			'stepActions'   => array(
				__( 'Edit', 'tangnest-thinking-quest' ),
				__( 'Move up', 'tangnest-thinking-quest' ),
				__( 'Move down', 'tangnest-thinking-quest' ),
				__( 'Delete', 'tangnest-thinking-quest' ),
			),
			'noSteps'       => __( 'No steps yet.', 'tangnest-thinking-quest' ),
			'clearSteps'    => __( 'Clear these steps?', 'tangnest-thinking-quest' ),
			'limitDrive'    => __( 'Enter a positive value up to 3000 mm', 'tangnest-thinking-quest' ),
			'limitTurn'     => __( 'Enter a positive value up to 360°', 'tangnest-thinking-quest' ),
			'stepsFull'     => __( 'You can add up to 40 steps.', 'tangnest-thinking-quest' ),
			/* translators: 1: heading in degrees, 2: number of marked visits. */
			'mapStatus'     => __( '2,000 × 2,000 mm · Heading %1$s° · %2$s visits marked', 'tangnest-thinking-quest' ),
			'mapOut'        => __( '⚠ Your route leaves the playground.', 'tangnest-thinking-quest' ),
			'mapAtStart'    => __( 'At the start', 'tangnest-thinking-quest' ),
			/* translators: %s: distance in mm. */
			'mapFrom'       => __( '%s mm from start', 'tangnest-thinking-quest' ),
			'mapDashed'     => __( 'Dashed lines mean reverse.', 'tangnest-thinking-quest' ),
			'mapStart'      => __( 'START', 'tangnest-thinking-quest' ),
			/* translators: %s: number of marked visits. */
			'mapLabel'      => __( 'Castle pathway, %s marked visits', 'tangnest-thinking-quest' ),
			// Experiments.
			'tipTitle'      => __( 'Test one part of your route at a time.', 'tangnest-thinking-quest' ),
			'tipText'       => __( 'Start with the first castle. Predict where you’ll stop, then run those blocks. If the robot misses, change just one distance or turn and test again. When it works, keep those blocks, add the next section and run from the start. Test the journey home too.', 'tangnest-thinking-quest' ),
			'seeAlgorithm'  => __( 'See my algorithm', 'tangnest-thinking-quest' ),
			'prompts'       => array(
				__( 'What am I testing?', 'tangnest-thinking-quest' ),
				__( 'What do I expect?', 'tangnest-thinking-quest' ),
				__( 'What actually happened?', 'tangnest-thinking-quest' ),
				__( 'What one thing will I change?', 'tangnest-thinking-quest' ),
			),
			'promptHints'   => array(
				__( 'The trip to my first castle', 'tangnest-thinking-quest' ),
				__( 'I expect the robot to stop…', 'tangnest-thinking-quest' ),
				__( 'I observed…', 'tangnest-thinking-quest' ),
				__( 'If it worked, leave this blank.', 'tangnest-thinking-quest' ),
			),
			'result'        => __( 'Result', 'tangnest-thinking-quest' ),
			'chooseResult'  => __( 'Choose result', 'tangnest-thinking-quest' ),
			'worked'        => __( 'Worked as expected', 'tangnest-thinking-quest' ),
			'improve'       => __( 'Needs improvement', 'tangnest-thinking-quest' ),
			'optional'      => __( 'Optional evidence', 'tangnest-thinking-quest' ),
			'saveTest'      => __( 'Save experiment', 'tangnest-thinking-quest' ),
			'removeTest'    => __( 'Remove', 'tangnest-thinking-quest' ),
			'removeAsk'     => __( 'Remove this experiment?', 'tangnest-thinking-quest' ),
			'editTest'      => __( 'Edit experiment', 'tangnest-thinking-quest' ),
			'addTest'       => __( '+ Add experiment', 'tangnest-thinking-quest' ),
			/* translators: %s: experiment number. */
			'testN'         => __( 'Experiment %s', 'tangnest-thinking-quest' ),
			/* translators: 1: test number, 2: result such as Worked as expected. */
			'testHead'      => __( 'Test %1$s · %2$s', 'tangnest-thinking-quest' ),
			'testDraft'     => __( 'Draft', 'tangnest-thinking-quest' ),
			'noChange'      => __( 'No change needed', 'tangnest-thinking-quest' ),
			'testIncomplete' => __( 'Complete your prediction, observation and result. If it needs improvement, describe one change.', 'tangnest-thinking-quest' ),
			'testsFull'     => __( 'You can add up to 10 experiments.', 'tangnest-thinking-quest' ),
			/* translators: %s: file name. */
			'download'      => __( 'Download %s', 'tangnest-thinking-quest' ),
			// Submit checks (V1.5 messages).
			'needText'      => __( 'Write your response first.', 'tangnest-thinking-quest' ),
			'needRoute'     => __( 'Draw your route with drive commands.', 'tangnest-thinking-quest' ),
			'needBlocks'    => __( 'Add your first block.', 'tangnest-thinking-quest' ),
			'needTests'     => __( 'Complete and save each experiment first.', 'tangnest-thinking-quest' ),
			'needWait'      => __( 'Wait for the file to finish saving.', 'tangnest-thinking-quest' ),
			'needFile'      => __( 'Upload your final .vrblocks file first.', 'tangnest-thinking-quest' ),
			// Stage 6 file.
			'finalHead'     => __( 'Upload My Final Project', 'tangnest-thinking-quest' ),
			'finalIntro'    => __( 'Upload your finished .vrblocks project.', 'tangnest-thinking-quest' ),
			'finalType'     => __( 'Choose a .vrblocks project file.', 'tangnest-thinking-quest' ),
			'ok'            => __( 'OK', 'tangnest-thinking-quest' ),
		);
	}
}
