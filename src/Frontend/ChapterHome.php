<?php
/**
 * Chapter home (0.3.0): progress, the three phases, the activity cards and the Tool Vault
 * card, rendered on the server from the published content and the learner's own items.
 * assets/src/learner/work.js opens the screens and keeps the labels and counts up to date.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

use Tangnest\ThinkingQuest\Content\ChapterOutline;
use Tangnest\ThinkingQuest\Domain\ItemRules;
use Tangnest\ThinkingQuest\Domain\WorkService;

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
	 * "Explore Activity 1 →" for the hero, or nothing when the chapter has no activities.
	 *
	 * @param array|null $content Published content.
	 */
	public function hero_button( $content ) {
		if ( empty( $content['activities'][0]['key'] ) ) {
			return;
		}
		?>
		<p class="tq-hero__actions"><a class="tq-btn tq-btn--primary" href="<?php echo esc_attr( self::hash_for( $content['activities'][0]['key'] ) ); ?>"><?php esc_html_e( 'Explore Activity 1 →', 'tangnest-thinking-quest' ); ?></a></p>
		<?php
	}

	/**
	 * @param array                $chapter Chapter.
	 * @param array                $content Published content.
	 * @param array<string, array> $items   The learner's items (empty in preview).
	 * @param bool                 $preview Preview for an unenrolled instructor or administrator.
	 */
	public function render( $chapter, $content, $items, $preview ) {
		$activities = isset( $content['activities'] ) && is_array( $content['activities'] ) ? $content['activities'] : array();
		$total      = count( $activities );
		$counts     = WorkService::counts( $items, $total );
		$labels     = self::state_labels();
		$outline    = ChapterOutline::for_slug( $chapter['slug'] );
		$later      = array();
		foreach ( $outline['stops'] as $stop ) {
			if ( ChapterOutline::TYPE_ACTIVITY !== $stop['type'] ) {
				$later[ $stop['type'] ] = $stop;
			}
		}

		if ( $preview ) :
			?>
			<p class="tq-preview" role="note"><?php esc_html_e( 'Preview. Nothing you type is saved.', 'tangnest-thinking-quest' ); ?></p>
		<?php endif; ?>

		<?php if ( $total > 0 ) : ?>
			<section class="tq-progress" aria-labelledby="tq-progress-title-<?php echo esc_attr( (string) $chapter['id'] ); ?>">
				<h3 class="tq-progress__title" id="tq-progress-title-<?php echo esc_attr( (string) $chapter['id'] ); ?>"><?php esc_html_e( 'My Chapter Progress', 'tangnest-thinking-quest' ); ?></h3>
				<div class="tq-progress__stats">
					<p class="tq-progress__stat tq-progress__stat--verified">
						<?php
						printf(
							/* translators: 1: number verified, 2: number of activities. */
							esc_html__( '%1$s/%2$s Activities verified', 'tangnest-thinking-quest' ),
							'<strong data-tq-count="verified">' . (int) $counts['verified'] . '</strong>',
							(int) $total
						);
						?>
					</p>
					<p class="tq-progress__stat tq-progress__stat--submitted">
						<?php
						printf(
							/* translators: 1: number submitted, 2: number of activities. */
							esc_html__( '%1$s/%2$s Activities submitted', 'tangnest-thinking-quest' ),
							'<strong data-tq-count="submitted">' . (int) $counts['submitted'] . '</strong>',
							(int) $total
						);
						?>
					</p>
				</div>
			</section>

			<section class="tq-vault-card">
				<span class="tq-stop__icon" aria-hidden="true">🧰</span>
				<h3 class="tq-vault-card__title"><a class="tq-stop__link" href="<?php echo esc_attr( self::hash_for( 'vault' ) ); ?>"><?php esc_html_e( 'Tool Vault', 'tangnest-thinking-quest' ); ?></a></h3>
				<p class="tq-vault-card__text"><?php esc_html_e( 'Explore the coding blocks you will use in this chapter.', 'tangnest-thinking-quest' ); ?></p>
			</section>

			<section class="tq-quest tq-phase tq-phase--learn">
				<h3 class="tq-quest__title tq-phase__title"><?php esc_html_e( 'Phase 1 · Learn & Practice', 'tangnest-thinking-quest' ); ?></h3>
				<ol class="tq-quest__list">
					<?php
					foreach ( $activities as $activity ) :
						$key   = (string) $activity['key'];
						$item  = isset( $items[ $key ] ) ? $items[ $key ] : null;
						$state = $item ? ItemRules::display_state( $item['status'], null !== $item['draft'] ) : ItemRules::STATE_NOT_STARTED;
						?>
						<li class="tq-stop tq-stop--activity tq-stop--link">
							<span class="tq-stop__icon" aria-hidden="true"><?php echo esc_html( (string) $activity['icon'] ); ?></span>
							<h4 class="tq-stop__title"><a class="tq-stop__link" href="<?php echo esc_attr( self::hash_for( $key ) ); ?>"><?php echo esc_html( (string) $activity['title'] ); ?></a></h4>
							<p class="tq-stop__text"><?php echo esc_html( (string) $activity['goal'] ); ?></p>
							<?php if ( ! $preview ) : ?>
								<p class="tq-stop__status"><span class="tq-status tq-status--<?php echo esc_attr( $state ); ?>" data-tq-status="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $labels[ $state ] ); ?></span></p>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ol>
			</section>

			<?php
			$phases = array(
				ChapterOutline::TYPE_PROJECT => __( 'Phase 2 · My Final Project', 'tangnest-thinking-quest' ),
				ChapterOutline::TYPE_EXAM    => __( 'Phase 3 · Chapter Examination', 'tangnest-thinking-quest' ),
			);
			foreach ( $phases as $type => $heading ) :
				if ( empty( $later[ $type ] ) ) {
					continue;
				}
				$stop = $later[ $type ];
				?>
				<section class="tq-quest tq-phase tq-phase--<?php echo esc_attr( $type ); ?>">
					<div class="tq-quest__head"><h3 class="tq-quest__title tq-phase__title"><?php echo esc_html( $heading ); ?></h3><span class="tq-pill"><?php esc_html_e( 'Opening soon', 'tangnest-thinking-quest' ); ?></span></div>
					<ol class="tq-quest__list">
						<li class="tq-stop tq-stop--<?php echo esc_attr( $type ); ?>"><span class="tq-stop__icon" aria-hidden="true"><?php echo esc_html( $stop['icon'] ); ?></span><h4 class="tq-stop__title"><?php echo esc_html( $stop['title'] ); ?></h4><p class="tq-stop__text"><?php echo esc_html( $stop['text'] ); ?></p></li>
					</ol>
				</section>
				<?php
			endforeach;
		endif;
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
			'routeTitle'      => __( 'Try Your Robot Route', 'tangnest-thinking-quest' ),
			'routeNote'       => __( 'This is a prediction to plan your thinking. The real program runs in VEXcode VR.', 'tangnest-thinking-quest' ),
			'evidenceTitle'   => __( 'My Evidence & Reflection', 'tangnest-thinking-quest' ),
			'evidenceLabel'   => __( 'What did your VEXcode VR program show?', 'tangnest-thinking-quest' ),
			'evidenceHint'    => __( 'Expected... Observed... If different, I changed...', 'tangnest-thinking-quest' ),
			'saveDraft'       => __( 'Save draft', 'tangnest-thinking-quest' ),
			'submit'          => __( 'Submit activity', 'tangnest-thinking-quest' ),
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
			/* translators: %s: a block such as "Drive For forward 200 mm". */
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
			'toolWhat'        => __( 'What it does', 'tangnest-thinking-quest' ),
			'toolTry'         => __( 'Try it', 'tangnest-thinking-quest' ),
			'toolWhy'         => __( 'Why it works', 'tangnest-thinking-quest' ),
		);
	}
}
