<?php
/**
 * 0.8.4: Home inside the lesson page for staff preview (setting on). It replaces My chapter
 * (WorkspaceHome) in that mode only: the slim top bar with the Preview note, then the learner
 * dashboard's Home panel (Frontend\Home\HomeView, the same QuestHomeProvider data a brand-new
 * learner gets), greeting the staff member by first name.
 *
 * dashboard.css draws Home under [data-tutor-ui="kids"]; staff may use Tutor's Modern mode, so
 * the panel's own wrapper carries that marker (nothing else on the page changes).
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Frontend;

use Tangnest\ThinkingQuest\Frontend\Home\HomeView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PreviewHome {

	/**
	 * @param array $h {
	 *     @type array  $top     LearnerMenu::topbar() data (slim bar, preview).
	 *     @type string $id      Chapter id.
	 *     @type array  $preview_home {
	 *         @type array  $panel  HomeProvider panel (links already in-page).
	 *         @type string $name   Staff member's first name.
	 *         @type string $action This lesson's address (the error state's "Try again").
	 *     }
	 * }
	 */
	public function render( $h ) {
		$p  = $h['preview_home'];
		$id = (string) $h['id'];
		( new LearnerMenu() )->topbar( $h['top'] );
		?>
		<div class="tq-pvh" data-tq-pv-home>
			<h2 class="tq-pvh__sr" id="tq-pvh-title-<?php echo esc_attr( $id ); ?>" tabindex="-1" data-tq-home-title><?php esc_html_e( 'Home', 'tangnest-thinking-quest' ); ?></h2>
			<div class="tq-pvh__kids" data-tutor-ui="kids">
				<div class="tq-dash tq-dash--preview">
					<div class="tq-dash__panel">
						<?php echo ( new HomeView() )->panel( $p['panel'], (string) $p['name'], (string) $p['action'], array( 'pick' => false ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in HomeView. ?>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
