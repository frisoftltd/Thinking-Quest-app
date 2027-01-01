<?php
/**
 * My chapter (0.7.1), as on the Chapter 1 workspace page: the white top bar, the navy hero with
 * the robot and castle drawing, the chapter progress card, the learning path (My activities,
 * My project, Examination) and the right column (teacher feedback, Thinking badges, next
 * chapter). Only with schema 12; below it ChapterHome renders the 0.6.0 home unchanged.
 *
 * The rules (pills, count, hero button, feedback) are in Domain\HomeSummary; workspace.js
 * repaints the pills, the count and the bar when the learner's work changes on the page.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

use Tangnest\ThinkingQuest\Domain\HomeSummary;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class WorkspaceHome {

	/**
	 * Pill text per status.
	 *
	 * @return array<string, string>
	 */
	public static function pill_labels() {
		return array(
			HomeSummary::START     => __( 'Start', 'tangnest-thinking-quest' ),
			HomeSummary::CONTINUE  => __( 'Continue', 'tangnest-thinking-quest' ),
			HomeSummary::SUBMITTED => __( 'Submitted', 'tangnest-thinking-quest' ),
			HomeSummary::REVISE    => __( 'Revise', 'tangnest-thinking-quest' ),
			HomeSummary::VERIFIED  => __( 'Verified', 'tangnest-thinking-quest' ),
			HomeSummary::LOCKED    => __( 'Locked', 'tangnest-thinking-quest' ),
			HomeSummary::SOON      => __( 'Opening soon', 'tangnest-thinking-quest' ),
		);
	}

	/**
	 * The robot, star, castle and dotted path (decorative).
	 *
	 * @return string Safe HTML.
	 */
	private static function art() {
		return '<svg class="tq-wh-hero__art" viewBox="0 0 320 208" aria-hidden="true" focusable="false"><defs><pattern id="tq-wh-dots" width="18" height="18" patternUnits="userSpaceOnUse"><circle cx="5" cy="5" r="1.4" fill="#395778"/></pattern></defs><rect width="320" height="208" fill="url(#tq-wh-dots)"/><path d="M90 163H210Q253 163 253 122" fill="none" stroke="#44e4dd" stroke-width="4" stroke-dasharray="7 8"/><g stroke="#10213e" stroke-width="3" stroke-linejoin="round"><path fill="#c0d9ff" d="M192 121V61h12v12h12V61h12v24h42V61h12v12h12V61h12v60z"/><path fill="#f2f7ff" d="M225 121V42h12v12h12V42h12v12h12V42h5v79z"/><path d="M249 42V12l30 10-30 10" fill="#ffd058" stroke="#ecb744"/><path fill="#162744" d="M239 121v-15a11 11 0 0 1 22 0v15zM204 91h9v12h-9zM285 91h9v12h-9zM245 70h9v12h-9z"/><path d="M67 90v-19" stroke="#bdeaff"/><circle cx="67" cy="67" r="7" fill="#ffd058"/><rect x="23" y="87" width="88" height="59" rx="18" fill="#18d2cf"/><rect x="33" y="97" width="68" height="38" rx="12" fill="#142e53"/><rect x="14" y="144" width="106" height="28" rx="14" fill="#c0d9ff"/><path d="M32 157H103" stroke="#35577b" stroke-linecap="round" stroke-width="9"/></g><path d="M53 111v8m28-8v8" stroke="#b7fdf4" stroke-width="7" stroke-linecap="round"/><path fill="#ffcd59" d="M146 35l5 16 15 5-15 5-5 16-5-16-15-5 15-5z"/></svg>';
	}

	/**
	 * A status pill.
	 *
	 * @param string $status HomeSummary constant.
	 * @return string Safe HTML.
	 */
	private static function pill( $status ) {
		$labels = self::pill_labels();
		$label  = isset( $labels[ $status ] ) ? $labels[ $status ] : '';
		return '<span class="tq-wh-tag tq-wh-tag--' . esc_attr( $status ) . '" data-tq-row-pill>' . esc_html( $label ) . '</span>';
	}

	/**
	 * Renders My chapter.
	 *
	 * @param array $h {
	 *     @type array  $top      LearnerMenu::topbar() data.
	 *     @type bool   $preview  Staff preview.
	 *     @type array  $hero     eyebrow, title, text, mode ('continue'|'vault'), resume (hash).
	 *     @type array  $counts   HomeSummary::counts().
	 *     @type array  $rows     Activity rows: key, n, title, sub, status, locked.
	 *     @type array  $project  title, text, status, waits, open.
	 *     @type array  $exam     title, text.
	 *     @type array  $feedback HomeSummary::feedback().
	 *     @type string $next     Next chapter text.
	 *     @type string $id       Chapter id.
	 * }
	 */
	public function render( $h ) {
		$id     = (string) $h['id'];
		$labels = self::pill_labels();
		$c      = $h['counts'];
		$pct    = $c['total'] > 0 ? round( 100 * $c['verified'] / $c['total'], 2 ) : 0;
		( new LearnerMenu() )->topbar( $h['top'] );
		?>
		<div class="tq-wh" data-tq-home>
			<?php if ( $h['preview'] ) : ?>
				<div class="tq-wh-box" role="note"><b><?php esc_html_e( 'Preview', 'tangnest-thinking-quest' ); ?></b><?php esc_html_e( 'Nothing you type is saved.', 'tangnest-thinking-quest' ); ?></div>
			<?php endif; ?>

			<section class="tq-wh-hero" aria-labelledby="tq-home-title-<?php echo esc_attr( $id ); ?>">
				<div class="tq-wh-hero__text">
					<p class="tq-wh-cap"><?php echo esc_html( $h['hero']['eyebrow'] ); ?></p>
					<h2 class="tq-wh-hero__title" id="tq-home-title-<?php echo esc_attr( $id ); ?>" tabindex="-1" data-tq-home-title><?php echo esc_html( $h['hero']['title'] ); ?></h2>
					<p class="tq-wh-hero__line"><?php echo esc_html( $h['hero']['text'] ); ?></p>
					<?php $resume = 'continue' === $h['hero']['mode']; ?>
					<a class="tq-wh-btn" data-tq-resume="<?php echo $resume ? 'place' : 'vault'; ?>" href="<?php echo esc_attr( $resume ? $h['hero']['resume'] : '#tq-vault' ); ?>"><span data-tq-resume-text><?php echo esc_html( $resume ? __( 'Continue where I left off', 'tangnest-thinking-quest' ) : __( 'Explore the Tool Vault', 'tangnest-thinking-quest' ) ); ?></span><?php echo LearnerMenu::icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></a>
				</div>
				<?php echo self::art(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			</section>

			<section class="tq-wh-card tq-wh-progress" aria-labelledby="tq-wh-progress-<?php echo esc_attr( $id ); ?>">
				<div class="tq-wh-between">
					<h3 class="tq-wh-progress__title" id="tq-wh-progress-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Chapter progress', 'tangnest-thinking-quest' ); ?></h3>
					<span class="tq-wh-tag tq-wh-tag--teal" data-tq-ws-count>
						<?php
						/* translators: 1: number verified, 2: number of parts. */
						echo esc_html( sprintf( __( '%1$s of %2$s verified', 'tangnest-thinking-quest' ), (int) $c['verified'], (int) $c['total'] ) );
						?>
					</span>
				</div>
				<div class="tq-wh-bar" data-tq-ws-bar role="progressbar" aria-labelledby="tq-wh-progress-<?php echo esc_attr( $id ); ?>" aria-valuemin="0" aria-valuemax="<?php echo (int) $c['total']; ?>" aria-valuenow="<?php echo (int) $c['verified']; ?>"><div style="width:<?php echo esc_attr( (string) $pct ); ?>%"></div></div>
				<small class="tq-wh-small">
					<?php
					$parts = array(
						/* translators: %d: number of activities. */
						sprintf( _n( '%d activity', '%d activities', (int) $c['activities'], 'tangnest-thinking-quest' ), (int) $c['activities'] ),
					);
					if ( $c['stages'] > 0 ) {
						/* translators: %d: number of project stages. */
						$parts[] = sprintf( _n( '%d project stage', '%d project stages', (int) $c['stages'], 'tangnest-thinking-quest' ), (int) $c['stages'] );
					}
					echo esc_html( implode( ' · ', $parts ) );
					?>
				</small>
			</section>

			<div class="tq-wh-split">
				<section class="tq-wh-card tq-wh-path" aria-labelledby="tq-wh-acts-<?php echo esc_attr( $id ); ?>">
					<p class="tq-wh-cap tq-wh-cap--teal"><?php esc_html_e( '01 · Learn and practise', 'tangnest-thinking-quest' ); ?></p>
					<h3 class="tq-wh-h2" id="tq-wh-acts-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'My activities', 'tangnest-thinking-quest' ); ?></h3>
					<ul class="tq-wh-rows">
						<?php foreach ( $h['rows'] as $i => $row ) : ?>
							<li>
								<a class="tq-wh-row" href="<?php echo esc_attr( ChapterHome::hash_for( $row['key'] ) ); ?>" data-tq-row="<?php echo esc_attr( $row['key'] ); ?>">
									<span class="tq-wh-pic tq-wh-pic--<?php echo esc_attr( array( 'teal', 'purple', 'gold' )[ $i % 3 ] ); ?>" aria-hidden="true"><?php echo esc_html( sprintf( '%02d', (int) $row['n'] ) ); ?></span>
									<span class="tq-wh-label"><?php echo esc_html( $row['title'] ); ?><small data-tq-row-sub data-tq-sub="<?php echo esc_attr( $row['sub'] ); ?>"><?php echo esc_html( HomeSummary::LOCKED === $row['status'] ? sprintf( /* translators: %s: activity number. */ __( 'Submit Activity %s first', 'tangnest-thinking-quest' ), (int) $row['locked'] ) : $row['sub'] ); ?></small></span>
									<?php echo self::pill( $row['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pill(). ?>
									<?php echo LearnerMenu::icon( 'chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
								</a>
							</li>
						<?php endforeach; ?>
					</ul>

					<h3 class="tq-wh-h2 tq-wh-h2--gap"><?php esc_html_e( '02 · My project', 'tangnest-thinking-quest' ); ?></h3>
					<ul class="tq-wh-rows">
						<li>
							<?php $p = $h['project']; ?>
							<?php if ( $p['open'] ) : ?>
								<a class="tq-wh-row" href="#tq-project" data-tq-row="project">
							<?php else : ?>
								<span class="tq-wh-row tq-wh-row--off" aria-disabled="true" data-tq-row="project">
							<?php endif; ?>
								<span class="tq-wh-pic tq-wh-pic--blue" aria-hidden="true"><?php echo LearnerMenu::icon( 'folder', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
								<span class="tq-wh-label"><?php echo esc_html( $p['title'] ); ?><small data-tq-row-sub data-tq-sub="<?php echo esc_attr( $p['text'] ); ?>"><?php echo esc_html( $p['waits'] ? __( 'You can submit once all 3 activities are verified', 'tangnest-thinking-quest' ) : $p['text'] ); ?></small></span>
								<?php echo self::pill( $p['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pill(). ?>
								<?php if ( $p['open'] ) : ?>
									<?php echo LearnerMenu::icon( 'chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
								</a>
							<?php else : ?>
								</span>
							<?php endif; ?>
						</li>
					</ul>

					<h3 class="tq-wh-h2 tq-wh-h2--gap"><?php esc_html_e( '03 · Examination', 'tangnest-thinking-quest' ); ?></h3>
					<ul class="tq-wh-rows">
						<li>
							<?php if ( empty( $h['exam']['open'] ) ) : ?><span class="tq-wh-row tq-wh-row--off" aria-disabled="true" data-tq-row="exam">
								<span class="tq-wh-pic tq-wh-pic--red" aria-hidden="true"><?php echo LearnerMenu::icon( 'doc', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
								<span class="tq-wh-label"><?php echo esc_html( $h['exam']['title'] ); ?><small><?php echo esc_html( $h['exam']['text'] ); ?></small></span>
								<?php echo self::pill( HomeSummary::SOON ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pill(). ?>
							</span><?php else : ?><a class="tq-wh-row" href="#tq-exam" data-tq-row="exam">
								<span class="tq-wh-pic tq-wh-pic--red" aria-hidden="true"><?php echo LearnerMenu::icon( 'doc', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?></span>
								<span class="tq-wh-label"><?php echo esc_html( $h['exam']['title'] ); ?><small><?php esc_html_e( 'Level-Up Challenge', 'tangnest-thinking-quest' ); ?></small></span>
								<?php echo LearnerMenu::icon( 'chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
							</a><?php endif; // 0.13.0: a link while the examination is on; the 0.12.0 row (byte-identical) otherwise. ?>

						</li>
					</ul>
				</section>

				<div class="tq-wh-side">
					<section class="tq-wh-card" aria-labelledby="tq-wh-fb-<?php echo esc_attr( $id ); ?>">
						<h3 class="tq-wh-h2" id="tq-wh-fb-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Teacher feedback', 'tangnest-thinking-quest' ); ?></h3>
						<?php if ( $h['feedback'] ) : ?>
							<ul class="tq-wh-rows">
								<?php foreach ( $h['feedback'] as $row ) : ?>
									<li>
										<a class="tq-wh-row tq-wh-row--fb" href="<?php echo esc_attr( ChapterHome::hash_for( $row['key'] ) ); ?>">
											<span class="tq-wh-label"><?php echo esc_html( $row['title'] ); ?><small><?php echo esc_html( __( 'Teacher', 'tangnest-thinking-quest' ) . ' · ' . $row['text'] ); ?></small></span>
											<?php echo LearnerMenu::icon( 'chevron', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
										</a>
									</li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<p class="tq-wh-muted"><?php esc_html_e( 'Your conversations will appear here.', 'tangnest-thinking-quest' ); ?></p>
						<?php endif; ?>
						<span class="tq-wh-flat" aria-disabled="true"><?php esc_html_e( 'All messages', 'tangnest-thinking-quest' ); ?> <?php echo LearnerMenu::icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?> <span class="tq-wh-tag tq-wh-tag--soon"><?php echo esc_html( $labels[ HomeSummary::SOON ] ); ?></span></span>
					</section>
					<section class="tq-wh-card" aria-labelledby="tq-wh-badges-<?php echo esc_attr( $id ); ?>">
						<h3 class="tq-wh-h2" id="tq-wh-badges-<?php echo esc_attr( $id ); ?>">
							<?php
							/* translators: 1: badges earned, 2: number of badges. */
							echo esc_html( sprintf( __( 'Thinking badges · %1$d/%2$d', 'tangnest-thinking-quest' ), 0, 5 ) );
							?>
						</h3>
						<div class="tq-wh-bar" aria-hidden="true"><div style="width:0%"></div></div>
						<span class="tq-wh-flat" aria-disabled="true"><?php esc_html_e( 'View badges', 'tangnest-thinking-quest' ); ?> <?php echo LearnerMenu::icon( 'arrow', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?> <span class="tq-wh-tag tq-wh-tag--soon"><?php echo esc_html( $labels[ HomeSummary::SOON ] ); ?></span></span>
					</section>
					<section class="tq-wh-card" aria-labelledby="tq-wh-next-<?php echo esc_attr( $id ); ?>">
						<h3 class="tq-wh-h3" id="tq-wh-next-<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Next chapter', 'tangnest-thinking-quest' ); ?></h3>
						<p class="tq-wh-text"><?php echo esc_html( $h['next'] ); ?></p>
					</section>
				</div>
			</div>
		</div>
		<?php
	}
}
