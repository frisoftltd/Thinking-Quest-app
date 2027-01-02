<?php
/**
 * 0.8.0: the new Home markup (inside Tutor's learner dashboard, Kids mode).
 *
 * Everything is escaped here; every text is translatable. Course, chapter, activity and tool
 * names come from the panel (Tutor or the published chapter content), never from this file.
 * Styles: assets/src/styles/dashboard.css, all under [data-tutor-ui="kids"] .tq-dash.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend\Home;

use Tangnest\ThinkingQuest\Domain\LiveService;
use Tangnest\ThinkingQuest\Domain\DashboardRules;
use Tangnest\ThinkingQuest\Domain\HomeSummary;
use Tangnest\ThinkingQuest\Frontend\BadgeArt;
use Tangnest\ThinkingQuest\Frontend\BadgeStrings;
use Tangnest\ThinkingQuest\Frontend\LearnerMenu;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class HomeView {

	const IMG      = 'assets/img/castle-explorer.webp';
	const IMG_SMALL = 'assets/img/castle-explorer-800.webp';

	/** Extra line icons (24 x 24, stroke). */
	const ICONS = array(
		'lock'  => 'M6 11h12v10H6z M8 11V7a4 4 0 0 1 8 0v4',
		'check' => 'M5 12l5 5L20 7',
		'clock' => 'M12 3a9 9 0 1 0 0 18 9 9 0 1 0 0-18 M12 7v5l3 3',
		'edit'  => 'M4 20h4L19 9l-4-4L4 16z M14 6l4 4',
		'play'  => 'M8 5v14l11-7z',
		'compass' => 'M12 3a9 9 0 1 0 0 18 9 9 0 1 0 0-18 M15.5 8.5l-2 5-5 2 2-5z',
		'flag'    => 'M5 21V4 M5 4h11l-2.5 4 2.5 4H5',
		'layers' => 'M12 3l9 5-9 5-9-5z M3 12.5l9 5 9-5 M3 16.5l9 5 9-5',
		'book'  => 'M4 4h7a3 3 0 0 1 3 3v13a2 2 0 0 0-2-2H4z M20 4h-4a3 3 0 0 0-3 3',
		'star'  => 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z',
	);

	/**
	 * @param string $name Icon key (ours or LearnerMenu's).
	 * @param int    $size Size in px.
	 * @return string Safe HTML.
	 */
	public static function icon( $name, $size = 18 ) {
		if ( ! isset( self::ICONS[ $name ] ) ) {
			return LearnerMenu::icon( $name, $size );
		}
		$size = (int) $size;
		return '<svg class="tq-ic" aria-hidden="true" focusable="false" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' . esc_attr( self::ICONS[ $name ] ) . '"/></svg>';
	}

	/**
	 * The whole Home: course selector and the selected course's panel.
	 *
	 * @param array $v {
	 *     @type array  $courses   id => array( id, title, url ): the learner's courses (selector).
	 *     @type int    $course    Selected course id.
	 *     @type array  $panel     HomeProvider panel.
	 *     @type string $name      Learner's first name.
	 *     @type string $action    Dashboard address (the selector's form).
	 *     @type string $courses_url Tutor's "Courses" page.
	 *     @type string $rest      REST base address.
	 *     @type string $nonce     REST nonce.
	 * }
	 * @return string
	 */
	public function render( $v ) {
		$config = array(
			'restUrl' => (string) $v['rest'],
			'nonce'   => (string) $v['nonce'],
			'i18n'    => array(
				'loading' => __( 'Loading…', 'tangnest-thinking-quest' ),
				'failed'  => __( 'This course could not be loaded. Please try again.', 'tangnest-thinking-quest' ),
				// 0.15.0: the one-time message after a submit.
				/* translators: %s: activity title. */
				'sentOne'     => __( '%s submitted!', 'tangnest-thinking-quest' ),
				'sentOneText' => __( 'Waiting for teacher feedback.', 'tangnest-thinking-quest' ),
				'sentNext'    => __( 'You can continue with the next activity while you wait.', 'tangnest-thinking-quest' ),
				/* translators: %s: number of activities. */
				'sentAll'     => __( 'You\'ve submitted all %s activities!', 'tangnest-thinking-quest' ),
				'sentAllSub'  => __( 'Waiting for teacher feedback', 'tangnest-thinking-quest' ),
				/* translators: %s: number of activities. */
				'sentAllText' => __( 'My Project will unlock when your teacher verifies all %s activities.', 'tangnest-thinking-quest' ),
				'close'       => __( 'Close', 'tangnest-thinking-quest' ),
			),
			'refresh' => true, // 0.15.0: statuses refresh when the tab gets focus again.
		);
		ob_start();
		?>
		<div class="tq-dash" data-tq-dash data-tq-dash-config="<?php echo esc_attr( (string) wp_json_encode( $config ) ); ?>">
			<div class="tq-dash__bar">
				<form class="tq-dash__pick" method="get" action="<?php echo esc_url( $v['action'] ); ?>" data-tq-dash-form>
					<label class="tq-dash__label tq-dash-sr" for="tq-dash-course"><?php esc_html_e( 'My course', 'tangnest-thinking-quest' ); ?></label>
					<span class="tq-dash__book" aria-hidden="true"><?php echo self::icon( 'book', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
					<select class="tq-dash__select" id="tq-dash-course" name="tq_course" data-tq-dash-course>
						<?php foreach ( $v['courses'] as $course ) : ?>
							<option value="<?php echo esc_attr( (string) $course['id'] ); ?>"<?php selected( (int) $course['id'], (int) $v['course'] ); ?>><?php echo esc_html( $course['title'] ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="submit" class="tq-dash__go" data-tq-dash-go><?php esc_html_e( 'Show', 'tangnest-thinking-quest' ); ?></button>
				</form>
				<?php if ( '' !== (string) $v['courses_url'] ) : ?>
					<a class="tq-dash__mycourses" href="<?php echo esc_url( $v['courses_url'] ); ?>"><?php esc_html_e( 'My courses', 'tangnest-thinking-quest' ); ?><?php echo self::icon( 'chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
				<?php endif; ?>
			</div>
			<div class="tq-dash__panel" data-tq-dash-panel aria-live="polite" aria-busy="false">
				<?php echo $this->panel( $v['panel'], $v['name'], $v['action'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in panel(). ?>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * One course's panel (also sent by the REST route when the selector changes).
	 *
	 * @param array  $p      Panel.
	 * @param string $name   Learner's first name.
	 * @param string $action Dashboard address.
	 * @param array  $opts   0.8.4: 'pick' => false leaves out the chapter selector (staff preview:
	 *                       its form goes to the dashboard; the lesson's top bar has a selector).
	 * @return string
	 */
	public function panel( $p, $name, $action, $opts = array() ) {
		ob_start();
		if ( 'error' === $p['state'] ) {
			$this->error_state( $p, $action );
			return (string) ob_get_clean();
		}
		if ( 'quest' === $p['kind'] && count( $p['chapters'] ) > 1 && ( ! isset( $opts['pick'] ) || $opts['pick'] ) ) {
			$this->chapter_pick( $p, $action );
		}
		if ( 'empty' === $p['state'] ) {
			?>
			<section class="tq-dash-state" aria-labelledby="tq-dash-state-title">
				<h2 class="tq-dash-state__title" id="tq-dash-state-title"><?php esc_html_e( 'This chapter is not published yet.', 'tangnest-thinking-quest' ); ?></h2>
				<p><?php esc_html_e( 'Choose another chapter or open the course.', 'tangnest-thinking-quest' ); ?></p>
				<?php if ( '' !== (string) $p['course']['url'] ) : ?>
					<a class="tq-dash-btn" href="<?php echo esc_url( $p['course']['url'] ); ?>"><?php esc_html_e( 'Open the course', 'tangnest-thinking-quest' ); ?></a>
				<?php endif; ?>
			</section>
			<?php
			return (string) ob_get_clean();
		}
		$this->hero( $p, $name );
		$left  = array();
		$right = array();
		foreach ( $p['cards'] as $card ) {
			if ( 'vault' === $card['type'] ) {
				$right[] = $card;
			} else {
				$left[] = $card;
			}
		}
		?>
		<div class="tq-dash-grid<?php echo $right ? '' : ' tq-dash-grid--one'; ?>">
			<div class="tq-dash-col">
				<?php
				foreach ( $left as $card ) {
					$this->card( $card, $p );
				}
				?>
			</div>
			<?php if ( $right ) : ?>
				<div class="tq-dash-col tq-dash-col--side">
					<?php
					foreach ( $right as $card ) {
						$this->card( $card, $p );
					}
					?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * @param array  $p      Panel.
	 * @param string $action Dashboard address.
	 */
	private function chapter_pick( $p, $action ) {
		?>
		<form class="tq-dash__pick tq-dash__pick--chapter" method="get" action="<?php echo esc_url( $action ); ?>" data-tq-dash-form>
			<input type="hidden" name="tq_course" value="<?php echo esc_attr( (string) $p['course']['id'] ); ?>">
			<label class="tq-dash__label" for="tq-dash-chapter"><?php esc_html_e( 'Chapter', 'tangnest-thinking-quest' ); ?></label>
			<select class="tq-dash__select" id="tq-dash-chapter" name="tq_chapter" data-tq-dash-chapter>
				<?php foreach ( $p['chapters'] as $chapter ) : ?>
					<?php
					$label = $chapter['published']
						? $chapter['label']
						/* translators: %s: chapter name. */
						: sprintf( __( '%s · Not published yet', 'tangnest-thinking-quest' ), $chapter['label'] );
					?>
					<option value="<?php echo esc_attr( (string) $chapter['id'] ); ?>"<?php selected( $chapter['current'] ); ?><?php disabled( ! $chapter['published'] ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="tq-dash__go" data-tq-dash-go><?php esc_html_e( 'Show', 'tangnest-thinking-quest' ); ?></button>
		</form>
		<?php
	}

	/**
	 * @param array  $p      Panel.
	 * @param string $action Dashboard address.
	 */
	private function error_state( $p, $action ) {
		$retry = add_query_arg( 'tq_course', (int) $p['course']['id'], $action );
		?>
		<section class="tq-dash-state tq-dash-state--error" role="alert" aria-labelledby="tq-dash-state-title">
			<h2 class="tq-dash-state__title" id="tq-dash-state-title"><?php esc_html_e( 'This course could not be loaded.', 'tangnest-thinking-quest' ); ?></h2>
			<p><?php esc_html_e( 'Your work is safe. Try again, choose another course or open the course page.', 'tangnest-thinking-quest' ); ?></p>
			<p class="tq-dash-state__actions">
				<?php if ( (int) $p['course']['id'] > 0 ) : ?>
					<a class="tq-dash-btn" href="<?php echo esc_url( $retry ); ?>"><?php esc_html_e( 'Try again', 'tangnest-thinking-quest' ); ?></a>
				<?php endif; ?>
				<?php if ( '' !== (string) $p['course']['url'] ) : ?>
					<a class="tq-dash-btn tq-dash-btn--plain" href="<?php echo esc_url( $p['course']['url'] ); ?>"><?php esc_html_e( 'Open the course', 'tangnest-thinking-quest' ); ?></a>
				<?php endif; ?>
			</p>
		</section>
		<?php
	}

	/**
	 * @param array  $p    Panel.
	 * @param string $name First name.
	 */
	private function hero( $p, $name ) {
		$h       = $p['hero'];
		$quest   = 'chapter' === $h['progress_label'];
		$label   = $quest ? __( 'Chapter progress', 'tangnest-thinking-quest' ) : __( 'Course progress', 'tangnest-thinking-quest' );
		$percent = (int) $h['progress'];
		$button  = self::hero_button( $h['mode'] );
		$note    = '';
		if ( ! $quest && 'complete' === $h['mode'] ) {
			$note = __( 'You finished this course. Well done!', 'tangnest-thinking-quest' );
		} elseif ( ! $quest && 'empty' === $h['mode'] ) {
			$note = __( 'This course has no lessons yet.', 'tangnest-thinking-quest' );
		} elseif ( $quest && ! empty( $h['eligible'] ) ) {
			$note = __( 'Ready for Chapter 2! You have earned access to the Level 2 gateway.', 'tangnest-thinking-quest' ); // 0.13.0
		} elseif ( $quest && ! empty( $h['complete'] ) ) {
			$note = __( 'Every activity and project stage of this chapter is verified. Well done!', 'tangnest-thinking-quest' );
		}
		$greeting = '' !== (string) $name
			/* translators: %s: learner's first name. */
			? sprintf( __( 'Hi, %s!', 'tangnest-thinking-quest' ), $name )
			: __( 'Hi!', 'tangnest-thinking-quest' );
		?>
		<section class="tq-dash-hero" aria-labelledby="tq-dash-hero-title">
			<div class="tq-dash-hero__text">
				<p class="tq-dash-hero__eyebrow"><?php echo esc_html( '' !== (string) $h['eyebrow'] ? $h['eyebrow'] : $h['heading'] ); ?></p>
				<h2 class="tq-dash-hero__title" id="tq-dash-hero-title"><?php echo esc_html( $greeting ); ?></h2>
				<p class="tq-dash-hero__lead"><?php echo esc_html( self::hero_line( $h, $quest ) ); ?></p>
				<div class="tq-dash-hero__progress">
					<p class="tq-dash-hero__plabel" id="tq-dash-progress-label"><span><?php echo esc_html( $label ); ?></span> <b><?php echo esc_html( number_format_i18n( $percent ) . '%' ); ?></b></p>
					<div class="tq-dash-meter" role="progressbar" aria-labelledby="tq-dash-progress-label" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?php echo esc_attr( (string) $percent ); ?>"><span style="width:<?php echo esc_attr( (string) $percent ); ?>%"></span></div>
					<?php if ( $quest ) : ?>
						<p class="tq-dash-hero__count">
							<?php
							/* translators: 1: verified items, 2: all items of the chapter. */
							printf( esc_html__( '%1$d of %2$d verified', 'tangnest-thinking-quest' ), (int) $h['done'], (int) $h['total'] );
							?>
						</p>
					<?php elseif ( ! empty( $h['next'] ) && 'complete' !== $h['mode'] ) : ?>
						<p class="tq-dash-hero__count">
							<?php
							/* translators: %s: lesson, quiz or assignment title. */
							printf( esc_html__( 'Next: %s', 'tangnest-thinking-quest' ), esc_html( $h['next'] ) );
							?>
						</p>
					<?php endif; ?>
				</div>
				<?php $this->badge_row( $p ); // 0.12.0: earned diamonds only. ?>
				<?php if ( ! empty( $p['messages']['count'] ) ) : ?>
					<p class="tq-dash-hero__msgs"><a href="<?php echo esc_url( $p['messages']['url'] ); ?>" data-tq-hero-msgs><?php echo self::icon( 'mail', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span>
					<?php
					$n = (int) $p['messages']['count'];
					/* translators: %d: number of new messages. */
					echo esc_html( sprintf( _n( 'You have %d new message', 'You have %d new messages', $n, 'tangnest-thinking-quest' ), $n ) );
					?>
					</span></a></p>
				<?php endif; ?>
				<?php if ( '' !== $note ) : ?>
					<p class="tq-dash-hero__note" role="status"><?php echo self::icon( 'star', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php echo esc_html( $note ); ?></span></p>
				<?php endif; ?>
				<?php if ( '' !== (string) $h['url'] ) : ?>
					<a class="tq-dash-hero__btn" href="<?php echo esc_url( $h['url'] ); ?>" data-tq-dash-hero><span><?php echo esc_html( $button ); ?></span><?php echo self::icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
				<?php endif; ?>
			</div>
			<picture class="tq-dash-hero__art">
				<source media="(min-width: 801px)" srcset="<?php echo esc_url( TQ_PLUGIN_URL . self::IMG ); ?>" width="1650" height="550">
				<img src="<?php echo esc_url( TQ_PLUGIN_URL . self::IMG_SMALL ); ?>" width="800" height="267" alt="" fetchpriority="high">
			</picture>
		</section>
		<?php
		$this->celebration( $p ); // 0.12.0
	}

	/**
	 * 0.12.0: the earned badges of the chapter as small diamonds, each a link to My badges.
	 *
	 * @param array $p Panel.
	 */
	private function badge_row( $p ) {
		if ( empty( $p['badges']['earned'] ) ) {
			return;
		}
		$names = BadgeStrings::names();
		$url   = (string) $p['badges']['url'];
		echo '<ul class="tq-dash-hero__badges" aria-label="' . esc_attr__( 'My badges in this chapter', 'tangnest-thinking-quest' ) . '">';
		foreach ( $p['badges']['earned'] as $e ) {
			$name  = isset( $names[ $e['badge'] ] ) ? $names[ $e['badge'] ] : '';
			$label = '' !== (string) $e['awarded_at']
				/* translators: 1: badge name, 2: date. */
				? sprintf( __( '%1$s badge, earned %2$s', 'tangnest-thinking-quest' ), $name, wp_date( 'j F Y', (int) strtotime( (string) $e['awarded_at'] ) ) )
				/* translators: %s: badge name. */
				: sprintf( __( '%s badge (sample)', 'tangnest-thinking-quest' ), $name );
			echo '<li>';
			if ( '' !== $url ) {
				echo '<a class="tq-dash-hero__badge" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $label ) . '" title="' . esc_attr( $label ) . '">' . BadgeArt::svg( (string) $e['badge'], 48 ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped SVG.
			} else {
				echo '<span class="tq-dash-hero__badge">' . BadgeArt::svg( (string) $e['badge'], 48, $label ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped SVG.
			}
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * 0.12.0: "You earned the ... badge!" for the first badge the learner has not seen yet. The
	 * button marks every new badge seen (dashboard.js). No animation under reduced motion (CSS).
	 *
	 * @param array $p Panel.
	 */
	private function celebration( $p ) {
		if ( empty( $p['badges']['new'] ) ) {
			return;
		}
		$names = BadgeStrings::names();
		$first = $p['badges']['new'][0];
		$ids   = array();
		foreach ( $p['badges']['new'] as $e ) {
			$ids[] = (int) $e['id'];
		}
		$name = isset( $names[ $first['badge'] ] ) ? $names[ $first['badge'] ] : '';
		?>
		<section class="tq-dash-cele" data-tq-badge-cele="<?php echo esc_attr( implode( ',', $ids ) ); ?>" aria-labelledby="tq-dash-cele-title">
			<span class="tq-dash-cele__gem"><?php echo BadgeArt::svg( (string) $first['badge'], 72 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped SVG. ?></span>
			<div class="tq-dash-cele__text">
				<h2 class="tq-dash-cele__title" id="tq-dash-cele-title" tabindex="-1">
					<?php
					/* translators: %s: badge name. */
					echo esc_html( sprintf( __( 'You earned the %s badge!', 'tangnest-thinking-quest' ), $name ) );
					?>
				</h2>
				<p class="tq-dash-cele__actions">
					<button type="button" class="tq-dash-cele__btn" data-tq-badge-dismiss><?php esc_html_e( 'Great!', 'tangnest-thinking-quest' ); ?></button>
					<?php if ( '' !== (string) $p['badges']['url'] ) : ?>
						<a class="tq-dash-cele__link" href="<?php echo esc_url( $p['badges']['url'] ); ?>"><?php esc_html_e( 'See my badges', 'tangnest-thinking-quest' ); ?></a>
					<?php endif; ?>
				</p>
			</div>
		</section>
		<?php
	}

	/**
	 * The line under the greeting, from the learner's state.
	 *
	 * @param array $h     Hero.
	 * @param bool  $quest Thinking Quest course.
	 * @return string
	 */
	public static function hero_line( $h, $quest ) {
		if ( ! $quest ) {
			switch ( $h['mode'] ) {
				case 'complete':
					return __( 'You finished this course.', 'tangnest-thinking-quest' );
				case 'empty':
					return __( 'Lessons will appear here soon.', 'tangnest-thinking-quest' );
				case 'continue':
					return __( 'Pick up where you left off.', 'tangnest-thinking-quest' );
				default:
					return __( 'Let’s start your first lesson.', 'tangnest-thinking-quest' );
			}
		}
		switch ( $h['mode'] ) {
			case 'exam':
				return __( 'Your challenge is waiting for you.', 'tangnest-thinking-quest' ); // 0.13.0
			case DashboardRules::HERO_CONTINUE:
				return __( 'Pick up where you left off.', 'tangnest-thinking-quest' );
			case DashboardRules::HERO_REVIEW:
				return __( 'Your teacher asked you to improve some work.', 'tangnest-thinking-quest' );
			case DashboardRules::HERO_DONE:
				return ! empty( $h['complete'] ) ? __( 'You finished this chapter.', 'tangnest-thinking-quest' ) : __( 'Your work is with your teacher.', 'tangnest-thinking-quest' );
			default:
				return __( 'Let’s start your first activity.', 'tangnest-thinking-quest' );
		}
	}

	/**
	 * @param string $mode Hero mode.
	 * @return string
	 */
	public static function hero_button( $mode ) {
		switch ( $mode ) {
			case 'exam':
				return __( 'Continue your challenge', 'tangnest-thinking-quest' ); // 0.13.0
			case DashboardRules::HERO_CONTINUE:
			case 'continue':
				return __( 'Continue learning', 'tangnest-thinking-quest' );
			case DashboardRules::HERO_REVIEW:
				return __( 'Review my work', 'tangnest-thinking-quest' );
			case DashboardRules::HERO_DONE:
				return __( 'See my work', 'tangnest-thinking-quest' );
			case 'complete':
			case 'empty':
				return __( 'Open the course', 'tangnest-thinking-quest' );
			default:
				return __( 'Start learning', 'tangnest-thinking-quest' );
		}
	}

	/**
	 * @param array $card Card.
	 * @param array $p    Panel.
	 */
	private function card( $card, $p ) {
		switch ( $card['type'] ) {
			case 'activities':
				$this->card_activities( $card );
				break;
			case 'project':
				$this->card_project( $card );
				break;
			case 'exam':
				$this->card_exam( $card );
				break;
			case 'vault':
				$this->card_vault( $card );
				break;
			case 'topics':
				$this->card_topics( $card, $p );
				break;
			case 'live':
				$this->card_live( $card );
				break;
			case 'classroom':
				$this->card_classroom( $card ); // 0.17.0
				break;
		}
	}

	/**
	 * 0.17.0: "Your class": the learner's own classroom, teacher, weekly time and next class.
	 *
	 * @param array $c Card: info (ClassroomInfo::for_learner() or null).
	 */
	private function card_classroom( $c ) {
		$info = isset( $c['info'] ) && is_array( $c['info'] ) ? $c['info'] : null;
		?>
		<section class="tq-dash-card tq-dash-card--class" aria-labelledby="tq-dash-class-title">
			<header class="tq-dash-card__head">
				<h3 class="tq-dash-card__title" id="tq-dash-class-title"><?php echo self::icon( 'book', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Your class', 'tangnest-thinking-quest' ); ?></span></h3>
			</header>
			<?php if ( ! $info || '' === $info['teacher'] ) : ?>
				<?php if ( $info ) : ?>
					<p class="tq-dash-class__name"><?php echo esc_html( $info['classroom'] ); ?></p>
				<?php endif; ?>
				<p class="tq-dash-card__sub"><?php esc_html_e( 'Your teacher and class time will appear here soon.', 'tangnest-thinking-quest' ); ?></p>
			<?php else : ?>
				<p class="tq-dash-class__name"><?php echo esc_html( $info['classroom'] ); ?></p>
				<p class="tq-dash-card__sub">
					<?php
					/* translators: %s: teacher's name. */
					echo esc_html( sprintf( __( 'Teacher: %s', 'tangnest-thinking-quest' ), $info['teacher'] ) );
					?>
				</p>
				<p class="tq-dash-class__time"><?php echo esc_html( $info['time'] ); ?></p>
				<?php if ( ! empty( $info['next_session'] ) ) : ?>
					<?php $ts = strtotime( $info['next_session']['starts_at'] . ' UTC' ); ?>
					<p class="tq-dash-class__next">
						<?php
						/* translators: 1: weekday and date, 2: start time, 3: class title. */
						echo esc_html( sprintf( __( 'Next class: %1$s, %2$s · %3$s', 'tangnest-thinking-quest' ), LiveService::format( $ts, 'l j F' ), LiveService::format( $ts, 'H:i' ), $info['next_session']['title'] ) );
						?>
					</p>
				<?php endif; ?>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * 0.10.0: the Join control of a live class. One <a>: a link only while the class is open
	 * (10 minutes before the start until its end); otherwise "Opens at 16:50" or "Finished",
	 * without href. live.js / bell.js update it while the page stays open.
	 *
	 * @param array  $s       LiveService DTO.
	 * @param bool   $preview Read-only (staff preview, Student demo): never a link.
	 * @param string $class   Button classes.
	 * @return string Safe HTML.
	 */
	public static function join_button( $s, $preview, $class ) {
		$open = 'open' === $s['state'] && 'planned' === $s['status'] && '' !== $s['url'] && ! $preview;
		if ( 'cancelled' === $s['status'] ) {
			$label = __( 'Cancelled', 'tangnest-thinking-quest' );
		} elseif ( 'finished' === $s['state'] ) {
			$label = __( 'Finished', 'tangnest-thinking-quest' );
		} elseif ( 'before' === $s['state'] ) {
			/* translators: %s: time, e.g. 16:50. */
			$label = sprintf( __( 'Opens at %s', 'tangnest-thinking-quest' ), $s['opensAt'] );
		} else {
			$label = __( 'Join the class', 'tangnest-thinking-quest' );
		}
		$attrs = ' class="' . esc_attr( $class . ( $open ? '' : ' is-off' ) ) . '"';
		if ( ! $preview && 'planned' === $s['status'] ) {
			$attrs .= ' data-tq-join data-opens="' . esc_attr( (string) $s['opens'] ) . '" data-end="' . esc_attr( (string) $s['end'] ) . '" data-url="' . esc_attr( $s['url'] ) . '" data-opens-at="' . esc_attr( $s['opensAt'] ) . '"';
		}
		if ( $open ) {
			$attrs .= ' href="' . esc_url( $s['url'] ) . '" target="_blank" rel="noopener"';
		} else {
			$attrs .= ' aria-disabled="true"';
		}
		return '<a' . $attrs . '>' . self::icon( 'video', 18 ) . '<span>' . esc_html( $label ) . '</span></a>';
	}

	/**
	 * 0.10.0: "Next class" (a planned live class in the next 14 days).
	 *
	 * @param array $c Card: session (DTO), page (Live classes address), preview.
	 */
	private function card_live( $c ) {
		$s = $c['session'];
		/* translators: 1: weekday, 2: date, 3: start time, 4: end time. */
		$when = sprintf( __( '%1$s %2$s, %3$s to %4$s', 'tangnest-thinking-quest' ), $s['day'], $s['dateText'], $s['time'], $s['endTime'] );
		?>
		<section class="tq-dash-card tq-dash-card--live" aria-labelledby="tq-dash-live-title">
			<header class="tq-dash-card__head">
				<h3 class="tq-dash-card__title" id="tq-dash-live-title"><?php echo self::icon( 'video', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Next class', 'tangnest-thinking-quest' ); ?></span></h3>
			</header>
			<p class="tq-dash-live__when"><?php echo esc_html( $when ); ?></p>
			<p class="tq-dash-card__sub"><?php echo esc_html( $s['title'] ); ?></p>
			<div class="tq-dash-live__actions">
				<?php echo self::join_button( $s, ! empty( $c['preview'] ), 'tq-dash-btn' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in join_button(). ?>
				<?php if ( '' !== (string) $c['page'] && empty( $c['preview'] ) ) : ?>
					<a class="tq-dash-btn tq-dash-btn--line" href="<?php echo esc_url( $c['page'] ); ?>"><?php esc_html_e( 'All live classes', 'tangnest-thinking-quest' ); ?><?php echo self::icon( 'chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
				<?php endif; ?>
			</div>
		</section>
		<?php
	}

	/**
	 * @param string $status HomeSummary status.
	 * @return string Safe HTML.
	 */
	private static function pill( $status ) {
		$labels = array(
			HomeSummary::START     => array( 'play', __( 'Ready', 'tangnest-thinking-quest' ) ),
			HomeSummary::CONTINUE  => array( 'edit', __( 'In progress', 'tangnest-thinking-quest' ) ),
			HomeSummary::SUBMITTED => array( 'clock', __( 'Awaiting teacher', 'tangnest-thinking-quest' ) ), // 0.15.0
			HomeSummary::REVISE    => array( 'edit', __( 'Needs changes', 'tangnest-thinking-quest' ) ),
			HomeSummary::VERIFIED  => array( 'check', __( 'Verified', 'tangnest-thinking-quest' ) ),
			HomeSummary::LOCKED    => array( 'lock', __( 'Locked', 'tangnest-thinking-quest' ) ),
			HomeSummary::SOON      => array( 'clock', __( 'Coming soon', 'tangnest-thinking-quest' ) ),
			'done'                 => array( 'check', __( 'Done', 'tangnest-thinking-quest' ) ),
			'next'                 => array( 'play', __( 'Up next', 'tangnest-thinking-quest' ) ),
			'started'              => array( 'edit', __( 'Started', 'tangnest-thinking-quest' ) ),
			'todo'                 => array( 'book', __( 'Not started', 'tangnest-thinking-quest' ) ),
		);
		$l = isset( $labels[ $status ] ) ? $labels[ $status ] : $labels[ HomeSummary::START ];
		return '<span class="tq-dash-pill tq-dash-pill--' . esc_attr( $status ) . '">' . self::icon( $l[0], 15 ) . '<span>' . esc_html( $l[1] ) . '</span></span>';
	}

	/**
	 * @param array $c Card.
	 */
	private function card_activities( $c ) {
		?>
		<section class="tq-dash-card tq-dash-card--acts" aria-labelledby="tq-dash-acts-title">
			<header class="tq-dash-card__head">
				<h3 class="tq-dash-card__title" id="tq-dash-acts-title"><?php echo self::icon( 'compass', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'My activities', 'tangnest-thinking-quest' ); ?></span></h3>
				<span class="tq-dash-card__badge" data-tq-dash-counts>
					<?php
					if ( isset( $c['submitted'] ) ) {
						/* translators: 1: submitted activities, 2: verified activities, 3: activities. */
						printf( esc_html__( '%1$d of %3$d submitted · %2$d of %3$d verified', 'tangnest-thinking-quest' ), (int) $c['submitted'], (int) $c['verified'], (int) $c['total'] );
					} else {
						/* translators: 1: verified activities, 2: activities. */
						printf( esc_html__( '%1$d of %2$d verified', 'tangnest-thinking-quest' ), (int) $c['verified'], (int) $c['total'] );
					}
					?>
				</span>
			</header>
			<?php if ( isset( $c['lesson'] ) && '' !== (string) $c['lesson'] ) : ?>
				<p class="tq-dash-card__lesson"><?php echo esc_html( $c['lesson'] ); ?></p>
			<?php endif; ?>
			<p class="tq-dash-card__hint"><?php esc_html_e( 'Each activity opens when you submit the one before it.', 'tangnest-thinking-quest' ); ?></p>
			<ol class="tq-dash-rows">
				<?php foreach ( $c['rows'] as $row ) : ?>
					<?php
					/* translators: %d: activity number. */
					$number = sprintf( __( 'Activity %d', 'tangnest-thinking-quest' ), (int) $row['n'] );
					$sub    = $row['locked'] > 0
						/* translators: %d: number of the activity to submit first. */
						? sprintf( __( 'Opens when you submit Activity %d.', 'tangnest-thinking-quest' ), (int) $row['locked'] )
						: ''; // 0.8.1: open rows show the title only, like the pilot.
					$inner  = '<span class="tq-dash-row__n" aria-hidden="true">' . esc_html( (string) $row['n'] ) . '</span>'
						. '<span class="tq-dash-row__body"><small class="tq-dash-row__k">' . esc_html( $number ) . '</small>'
						. '<b class="tq-dash-row__t">' . esc_html( $row['title'] ) . '</b>'
						. ( '' !== (string) $sub ? '<span class="tq-dash-row__s">' . esc_html( $sub ) . '</span>' : '' ) . '</span>'
						. self::pill( $row['status'] );
					?>
					<li>
						<?php if ( '' !== (string) $row['url'] ) : ?>
							<a class="tq-dash-row tq-dash-row--<?php echo esc_attr( $row['status'] ); ?>" href="<?php echo esc_url( $row['url'] ); ?>" data-tq-dash-row="<?php echo esc_attr( $row['key'] ); ?>"><?php echo $inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?><?php echo self::icon( 'chevron', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
						<?php else : ?>
							<div class="tq-dash-row tq-dash-row--locked" aria-disabled="true" data-tq-dash-row="<?php echo esc_attr( $row['key'] ); ?>"><?php echo $inner; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?></div>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		</section>
		<?php
	}

	/**
	 * @param array $c Card.
	 */
	private function card_project( $c ) {
		$sub = implode( ' · ', array_filter( array( (string) $c['title'], (string) $c['text'] ), 'strlen' ) );
		?>
		<section class="tq-dash-card tq-dash-card--project" aria-labelledby="tq-dash-project-title">
			<header class="tq-dash-card__head">
				<h3 class="tq-dash-card__title" id="tq-dash-project-title"><?php echo self::icon( 'flag', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'My project', 'tangnest-thinking-quest' ); ?></span></h3>
				<?php echo $c['unlocked'] ? self::pill( $c['status'] ) : self::pill( HomeSummary::LOCKED ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pill(). ?>
			</header>
			<?php if ( '' !== $sub ) : ?>
				<p class="tq-dash-card__sub"><?php echo esc_html( $sub ); ?></p>
			<?php endif; ?>
			<?php
			$state = isset( $c['state'] ) ? (string) $c['state'] : '';
			$link  = isset( $c['link'] ) && is_array( $c['link'] ) ? $c['link'] : null;
			?>
			<?php if ( ! $c['unlocked'] && 'revise' === $state ) : ?>
				<p class="tq-dash-card__state tq-dash-card__state--revise" data-tq-project-state="revise"><b><?php esc_html_e( 'Your teacher asked for changes', 'tangnest-thinking-quest' ); ?></b></p>
				<?php if ( $link && '' !== (string) $link['url'] ) : ?>
					<a class="tq-dash-btn" href="<?php echo esc_url( $link['url'] ); ?>" data-tq-project-link>
						<?php
						/* translators: 1: activity number, 2: activity title. */
						$go = sprintf( __( 'Activity %1$d · %2$s', 'tangnest-thinking-quest' ), (int) $link['n'], (string) $link['title'] );
						echo esc_html( '' !== (string) $link['step'] ? $go . ' · ' . $link['step'] : $go );
						?>
						<?php echo self::icon( 'chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
				<?php endif; ?>
			<?php elseif ( ! $c['unlocked'] && 'waiting' === $state ) : ?>
				<p class="tq-dash-card__state" data-tq-project-state="waiting"><b><?php esc_html_e( 'Waiting for teacher feedback', 'tangnest-thinking-quest' ); ?></b></p>
				<p class="tq-dash-card__text">
					<?php
					/* translators: %d: number of activities. */
					printf( esc_html__( 'My Project will unlock when your teacher verifies all %d activities.', 'tangnest-thinking-quest' ), isset( $c['acts'] ) ? (int) $c['acts'] : 3 );
					?>
				</p>
			<?php elseif ( ! $c['unlocked'] ) : ?>
				<p class="tq-dash-card__text"<?php echo 'todo' === $state ? ' data-tq-project-state="todo"' : ''; ?>><?php esc_html_e( 'Your teacher needs to verify all your activities to unlock your project.', 'tangnest-thinking-quest' ); ?></p>
				<?php if ( 'todo' === $state && $link && '' !== (string) $link['url'] ) : ?>
					<a class="tq-dash-btn tq-dash-btn--line" href="<?php echo esc_url( $link['url'] ); ?>" data-tq-project-link>
						<?php
						/* translators: 1: activity number, 2: activity title. */
						echo esc_html( sprintf( __( 'Continue Activity %1$d · %2$s', 'tangnest-thinking-quest' ), (int) $link['n'], (string) $link['title'] ) );
						?>
						<?php echo self::icon( 'chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
				<?php endif; ?>
			<?php endif; ?>
			<?php if ( ! $c['unlocked'] ) : ?>
				<details class="tq-dash-unlock">
					<summary class="tq-dash-btn tq-dash-btn--line"><?php esc_html_e( 'How to unlock', 'tangnest-thinking-quest' ); ?></summary>
					<p><?php esc_html_e( 'Still to be verified:', 'tangnest-thinking-quest' ); ?></p>
					<ul class="tq-dash-unlock__list">
						<?php foreach ( $c['waits'] as $wait ) : ?>
							<li>
								<?php
								/* translators: 1: activity number, 2: activity title. */
								echo esc_html( sprintf( __( 'Activity %1$d · %2$s', 'tangnest-thinking-quest' ), (int) $wait['n'], $wait['title'] ) );
								?>
							</li>
						<?php endforeach; ?>
					</ul>
				</details>
			<?php else : ?>
				<?php
				$n   = (int) $c['counts']['submitted'];
				$m   = (int) $c['counts']['total'];
				$ver = (int) $c['counts']['verified'];
				?>
				<p class="tq-dash-split">
					<span><b>
						<?php
						/* translators: 1: submitted stages, 2: stages, 3: percent submitted. */
						printf( esc_html__( '%1$d of %2$d stages submitted (%3$d%%)', 'tangnest-thinking-quest' ), $n, $m, DashboardRules::percent( $n, $m ) );
						?>
					</b></span>
					<span>
						<?php
						/* translators: 1: verified stages, 2: stages. */
						printf( esc_html__( '%1$d of %2$d verified by your teacher', 'tangnest-thinking-quest' ), $ver, $m );
						?>
					</span>
				</p>
				<?php if ( 'ready' === $state ) : ?>
					<p class="tq-dash-card__state tq-dash-card__state--ready" data-tq-project-state="ready"><b><?php esc_html_e( 'Your project is ready!', 'tangnest-thinking-quest' ); ?></b></p>
				<?php endif; ?>
				<?php if ( '' !== (string) $c['url'] ) : ?>
					<a class="tq-dash-btn<?php echo 'ready' === $state ? '' : ' tq-dash-btn--line'; ?>" href="<?php echo esc_url( $c['url'] ); ?>"><?php echo 'ready' === $state ? esc_html__( 'Open My Project', 'tangnest-thinking-quest' ) : esc_html__( 'Open my project', 'tangnest-thinking-quest' ); ?><?php echo self::icon( 'chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
				<?php endif; ?>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * @param array $c Card.
	 */
	private function card_exam( $c ) {
		if ( isset( $c['exam'] ) && is_array( $c['exam'] ) && 'soon' !== $c['exam']['state'] ) {
			$this->card_exam_open( $c['exam'] ); // 0.13.0
			return;
		}
		$sub = implode( ' · ', array_filter( array( (string) $c['title'], (string) $c['text'] ), 'strlen' ) );
		?>
		<section class="tq-dash-card tq-dash-card--exam" aria-labelledby="tq-dash-exam-title">
			<header class="tq-dash-card__head">
				<h3 class="tq-dash-card__title" id="tq-dash-exam-title"><?php echo self::icon( 'clipboard', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Examination', 'tangnest-thinking-quest' ); ?></span></h3>
				<?php echo self::pill( HomeSummary::SOON ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pill(). ?>
			</header>
			<?php if ( '' !== $sub ) : ?>
				<p class="tq-dash-card__sub"><?php echo esc_html( $sub ); ?></p>
			<?php endif; ?>
			<p class="tq-dash-card__text"><?php esc_html_e( 'The examination is not open yet.', 'tangnest-thinking-quest' ); ?></p>
		</section>
		<?php
	}

	/**
	 * 0.13.0: the Examination card once the chapter has a challenge. Counts and the learner's own
	 * result only; never a question or a mark of another learner.
	 *
	 * @param array $e home_state().
	 */
	private function card_exam_open( $e ) {
		$state  = (string) $e['state'];
		$pill   = array(
			'preview'  => HomeSummary::START,
			'locked'   => HomeSummary::LOCKED,
			'ready'    => HomeSummary::START,
			'draft'    => HomeSummary::CONTINUE,
			'waiting'  => HomeSummary::SUBMITTED,
			'released' => ! empty( $e['passed'] ) ? 'done' : HomeSummary::CONTINUE,
		);
		$text   = '';
		$button = '';
		switch ( $state ) {
			case 'locked':
				$left = isset( $e['left'] ) ? $e['left'] : array( 'steps' => 0, 'stages' => 0 );
				/* translators: 1: activity steps still to be verified, 2: project stages still to be verified. */
				$text   = sprintf( __( 'Your challenge opens when all your work is verified. Still to go: %1$d activity steps and %2$d project stages.', 'tangnest-thinking-quest' ), (int) $left['steps'], (int) $left['stages'] );
				$button = __( 'How to unlock', 'tangnest-thinking-quest' );
				break;
			case 'ready':
			case 'preview':
				$text   = __( 'Your Level-Up Challenge is ready: 10 questions, 70/100 to pass.', 'tangnest-thinking-quest' );
				$button = __( 'Open the challenge', 'tangnest-thinking-quest' );
				break;
			case 'draft':
				$text   = __( 'Your answers are saved. Finish when you are ready.', 'tangnest-thinking-quest' );
				$button = __( 'Continue your challenge', 'tangnest-thinking-quest' );
				break;
			case 'waiting':
				$text   = __( 'Your challenge has been submitted! Your teacher will review your written answers.', 'tangnest-thinking-quest' );
				$button = __( 'View submitted answers', 'tangnest-thinking-quest' );
				break;
			case 'released':
				if ( ! empty( $e['passed'] ) ) {
					/* translators: %d: best score out of 100. */
					$text = sprintf( __( 'You passed the written challenge: %d/100.', 'tangnest-thinking-quest' ), (int) $e['best'] );
				} else {
					/* translators: %d: score out of 100. */
					$text = sprintf( __( 'Not yet: %d/100. Practise, then take another challenge.', 'tangnest-thinking-quest' ), (int) $e['total'] );
				}
				$button = __( 'See my result', 'tangnest-thinking-quest' );
				break;
		}
		?>
		<section class="tq-dash-card tq-dash-card--exam" aria-labelledby="tq-dash-exam-title" data-tq-exam-state="<?php echo esc_attr( $state ); ?>">
			<header class="tq-dash-card__head">
				<h3 class="tq-dash-card__title" id="tq-dash-exam-title"><?php echo self::icon( 'clipboard', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Examination', 'tangnest-thinking-quest' ); ?></span></h3>
				<?php echo self::pill( isset( $pill[ $state ] ) ? $pill[ $state ] : HomeSummary::START ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pill(). ?>
			</header>
			<p class="tq-dash-card__sub"><?php esc_html_e( 'Level-Up Challenge', 'tangnest-thinking-quest' ); ?></p>
			<p class="tq-dash-card__text"><?php echo esc_html( $text ); ?></p>
			<?php if ( ! empty( $e['eligible'] ) ) : ?>
				<p class="tq-dash-card__text tq-dash-card__ready"><?php echo self::icon( 'star', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?> <strong><?php esc_html_e( 'Ready for Chapter 2', 'tangnest-thinking-quest' ); ?></strong> · <?php esc_html_e( 'Chapter 2 is coming soon.', 'tangnest-thinking-quest' ); ?></p>
			<?php endif; ?>
			<?php if ( '' !== (string) $e['url'] && '' !== $button ) : ?>
				<a class="tq-dash-btn<?php echo ( 'draft' === $state || 'ready' === $state ) ? '' : ' tq-dash-btn--line'; ?>" href="<?php echo esc_url( $e['url'] ); ?>" data-tq-exam-link><?php echo esc_html( $button ); ?><?php echo self::icon( 'chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * @param array $c Card.
	 */
	private function card_vault( $c ) {
		?>
		<section class="tq-dash-card tq-dash-card--vault" aria-labelledby="tq-dash-vault-title">
			<header class="tq-dash-card__head">
				<h3 class="tq-dash-card__title" id="tq-dash-vault-title"><?php echo self::icon( 'layers', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Tool Vault', 'tangnest-thinking-quest' ); ?></span></h3>
			</header>
			<p class="tq-dash-card__sub"><?php esc_html_e( 'Explore your robot blocks.', 'tangnest-thinking-quest' ); ?></p>
			<?php if ( $c['chips'] ) : ?>
				<ul class="tq-dash-chips">
					<?php foreach ( array_values( $c['chips'] ) as $i => $chip ) : ?>
						<?php $tone = 'tq-dash-chip tq-dash-chip--' . ( (int) $i % 3 ); ?>
						<li>
							<?php if ( '' !== (string) $chip['url'] ) : ?>
								<a class="<?php echo esc_attr( $tone ); ?>" href="<?php echo esc_url( $chip['url'] ); ?>"><?php echo esc_html( $chip['name'] ); ?></a>
							<?php else : ?>
								<span class="<?php echo esc_attr( $tone ); ?>"><?php echo esc_html( $chip['name'] ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
			<?php if ( '' !== (string) $c['url'] ) : ?>
				<a class="tq-dash-btn tq-dash-btn--line" href="<?php echo esc_url( $c['url'] ); ?>"><?php esc_html_e( 'Open Tool Vault', 'tangnest-thinking-quest' ); ?><?php echo self::icon( 'chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
			<?php endif; ?>
		</section>
		<?php
	}

	/**
	 * @param array $c Card.
	 * @param array $p Panel.
	 */
	private function card_topics( $c, $p ) {
		?>
		<section class="tq-dash-card tq-dash-card--topics" aria-labelledby="tq-dash-topics-title">
			<header class="tq-dash-card__head">
				<h3 class="tq-dash-card__title" id="tq-dash-topics-title"><?php echo self::icon( 'book', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?><span><?php esc_html_e( 'Course topics', 'tangnest-thinking-quest' ); ?></span></h3>
			</header>
			<?php if ( $c['empty'] ) : ?>
				<p class="tq-dash-card__sub"><?php esc_html_e( 'This course has no lessons yet.', 'tangnest-thinking-quest' ); ?></p>
			<?php else : ?>
				<ol class="tq-dash-rows tq-dash-rows--topics">
					<?php foreach ( $c['topics'] as $i => $topic ) : ?>
						<li class="tq-dash-row tq-dash-row--topic">
							<span class="tq-dash-row__n" aria-hidden="true"><?php echo esc_html( (string) ( $i + 1 ) ); ?></span>
							<span class="tq-dash-row__body">
								<b class="tq-dash-row__t"><?php echo esc_html( $topic['title'] ); ?></b>
								<span class="tq-dash-row__s">
									<?php
									/* translators: 1: finished items, 2: items of the topic. */
									printf( esc_html__( '%1$d of %2$d done', 'tangnest-thinking-quest' ), (int) $topic['done'], (int) $topic['total'] );
									?>
								</span>
							</span>
							<?php echo self::pill( $topic['state'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pill(). ?>
						</li>
					<?php endforeach; ?>
				</ol>
				<?php if ( $c['more'] > 0 ) : ?>
					<p class="tq-dash-card__more">
						<?php
						/* translators: %d: number of further topics. */
						printf( esc_html( _n( 'And %d more topic on the course page.', 'And %d more topics on the course page.', (int) $c['more'], 'tangnest-thinking-quest' ) ), (int) $c['more'] );
						?>
					</p>
				<?php endif; ?>
			<?php endif; ?>
			<?php if ( '' !== (string) $c['url'] ) : ?>
				<a class="tq-dash-btn tq-dash-btn--line" href="<?php echo esc_url( $c['url'] ); ?>"><?php esc_html_e( 'Open the course page', 'tangnest-thinking-quest' ); ?><?php echo self::icon( 'chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
			<?php endif; ?>
		</section>
		<?php
	}
}
