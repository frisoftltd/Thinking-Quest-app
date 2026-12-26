<?php
/**
 * 0.7.0: Thinking Quest → Private content (administrators only, tq_manage).
 *
 * 1. Upload: one .json file (at most 256 KB) for a published chapter. The file is read from
 *    PHP's temporary upload and that temporary file is deleted at once; it never goes through
 *    the Media Library or any folder WordPress serves. PrivateContentValidator checks it.
 * 2. Summary: counts, size and a short checksum (never text from the file). The checked file
 *    waits as a pending row for 30 minutes; Confirm stores it as the next version, Cancel
 *    deletes it. Expired pending rows are deleted.
 * 3. Delete all private content: typed confirmation; refused while saved work or an exam
 *    attempt uses a stored version.
 *
 * Errors name a location and a rule only. Nothing from the file goes to the audit log or the
 * PHP error log. Nothing changes for learners in 0.7.0: the exam and the new project stay closed.
 *
 * @package Tangnest\ThinkingQuest
 */

namespace Tangnest\ThinkingQuest\Admin;

use Tangnest\ThinkingQuest\Access\AccessService;
use Tangnest\ThinkingQuest\Access\Capabilities;
use Tangnest\ThinkingQuest\Data\AuditLog;
use Tangnest\ThinkingQuest\Data\ChapterRepository;
use Tangnest\ThinkingQuest\Data\PrivateContentRepository;
use Tangnest\ThinkingQuest\Domain\PrivateContentValidator;
use Tangnest\ThinkingQuest\Install\Migrator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class PrivateContentPage {

	const SLUG = 'tangnest-thinking-quest-private';

	/** WP-Cron hook that deletes expired pending uploads. */
	const PURGE_HOOK = 'tq_purge_private_pending';

	/** Words the administrator types to delete everything. */
	const DELETE_PHRASE = 'delete all private content';

	/** @var ChapterRepository */
	private $chapters;

	/** @var PrivateContentRepository */
	private $repo;

	/** @var AccessService */
	private $access;

	/** @var AuditLog */
	private $audit;

	public function __construct( ChapterRepository $chapters, PrivateContentRepository $repo, AccessService $access, AuditLog $audit ) {
		$this->chapters = $chapters;
		$this->repo     = $repo;
		$this->access   = $access;
		$this->audit    = $audit;
	}

	/**
	 * The purge runs on every kind of request (WP-Cron), so it is registered outside is_admin().
	 */
	public static function register_purge() {
		add_action(
			self::PURGE_HOOK,
			static function () {
				if ( Migrator::workspace_ready() ) {
					( new PrivateContentRepository() )->purge_expired();
				}
			}
		);
	}

	public function register() {
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_post_tq_private_upload', array( $this, 'handle_upload' ) );
		add_action( 'admin_post_tq_private_confirm', array( $this, 'handle_confirm' ) );
		add_action( 'admin_post_tq_private_cancel', array( $this, 'handle_cancel' ) );
		add_action( 'admin_post_tq_private_delete_all', array( $this, 'handle_delete_all' ) );
	}

	public function menu() {
		add_submenu_page(
			SettingsPage::SLUG,
			__( 'Private content', 'tangnest-thinking-quest' ),
			__( 'Private content', 'tangnest-thinking-quest' ),
			Capabilities::MANAGE,
			self::SLUG,
			array( $this, 'render' )
		);
	}

	/* ------------------------------------------------------------------
	 * Page
	 * ------------------------------------------------------------------ */

	public function render() {
		if ( ! $this->access->can_manage_private_content() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tangnest-thinking-quest' ), 403 );
		}
		?>
		<div class="wrap tq-private">
			<h1><?php esc_html_e( 'Private content', 'tangnest-thinking-quest' ); ?></h1>
			<?php
			if ( ! Migrator::workspace_ready() ) {
				printf(
					'<p>%s</p></div>',
					esc_html__( 'Available after the database update (schema 12).', 'tangnest-thinking-quest' )
				);
				return;
			}
			$this->repo->purge_expired();
			$this->result_notice();
			?>
			<p><?php esc_html_e( 'Upload the private chapter file (answers, marking criteria and teacher probes). It is kept in a private database table only: never in the Media Library or a public folder. Learners and teachers cannot read it.', 'tangnest-thinking-quest' ); ?></p>
			<p><strong><?php esc_html_e( 'Nothing changes for learners in this version. The examination and the new project stay closed, even after an upload.', 'tangnest-thinking-quest' ); ?></strong></p>
			<p><?php esc_html_e( 'The content is not encrypted in the database. Database backups contain it: keep them as private as the file itself.', 'tangnest-thinking-quest' ); ?></p>
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only; the row must belong to this user.
			$pending_id = isset( $_GET['tq_pending'] ) ? absint( wp_unslash( $_GET['tq_pending'] ) ) : 0;
			$pending    = $pending_id ? $this->repo->find_pending( $pending_id, get_current_user_id() ) : null;
			if ( $pending ) {
				$this->render_summary( $pending );
			} else {
				$this->render_upload();
			}
			$this->render_stored();
			$this->render_delete();
			?>
		</div>
		<?php
	}

	private function render_upload() {
		$chapters = $this->chapters->published();
		?>
		<h2><?php esc_html_e( '1. Check a file', 'tangnest-thinking-quest' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="tq_private_upload">
			<?php wp_nonce_field( 'tq_private_upload' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="tq-private-chapter"><?php esc_html_e( 'Chapter', 'tangnest-thinking-quest' ); ?></label></th>
					<td>
						<select name="chapter_id" id="tq-private-chapter" required>
							<?php foreach ( $chapters as $chapter ) : ?>
								<option value="<?php echo esc_attr( (string) $chapter['id'] ); ?>">
									<?php
									/* translators: 1: chapter number, 2: chapter title. */
									echo esc_html( sprintf( __( 'Chapter %1$d: %2$s', 'tangnest-thinking-quest' ), (int) $chapter['position'], $chapter['title'] ) );
									?>
								</option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="tq-private-file"><?php esc_html_e( 'File', 'tangnest-thinking-quest' ); ?></label></th>
					<td>
						<input type="file" name="tq_file" id="tq-private-file" accept=".json,application/json" required aria-describedby="tq-private-file-help">
						<p class="description" id="tq-private-file-help"><?php esc_html_e( 'One .json file, at most 256 KB. The next step shows a summary before anything is saved.', 'tangnest-thinking-quest' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Check file', 'tangnest-thinking-quest' ), 'primary', 'submit', false ); ?>
		</form>
		<?php
	}

	/**
	 * @param array $pending Pending row (no file).
	 */
	private function render_summary( $pending ) {
		$summary = json_decode( (string) $pending['summary'], true );
		$summary = is_array( $summary ) ? $summary : array();
		$chapter = $this->chapters->find( (int) $pending['chapter_id'] );
		$rows    = array(
			__( 'Chapter', 'tangnest-thinking-quest' )                 => $chapter ? sprintf( '%d: %s', (int) $chapter['position'], $chapter['title'] ) : '',
			__( 'File format version', 'tangnest-thinking-quest' )     => isset( $summary['version'] ) ? $summary['version'] : '',
			__( 'Activities', 'tangnest-thinking-quest' )              => isset( $summary['activities'] ) ? $summary['activities'] : 0,
			__( 'Project stages', 'tangnest-thinking-quest' )          => isset( $summary['stages'] ) ? $summary['stages'] : 0,
			__( 'Goal groups', 'tangnest-thinking-quest' )             => isset( $summary['goal_groups'] ) ? $summary['goal_groups'] : 0,
			__( 'Knowledge groups', 'tangnest-thinking-quest' )        => isset( $summary['knowledge_groups'] ) ? $summary['knowledge_groups'] : 0,
			__( 'Choices', 'tangnest-thinking-quest' )                 => isset( $summary['choices'] ) ? $summary['choices'] : 0,
			__( 'Castles on the map', 'tangnest-thinking-quest' )      => isset( $summary['castles'] ) ? $summary['castles'] : 0,
			__( 'Badges', 'tangnest-thinking-quest' )                  => isset( $summary['badges'] ) ? $summary['badges'] : 0,
			/* translators: 1: question slots, 2: versions in all. */
			__( 'Examination', 'tangnest-thinking-quest' )             => sprintf( __( '%1$d questions, %2$d versions', 'tangnest-thinking-quest' ), isset( $summary['exam_slots'] ) ? (int) $summary['exam_slots'] : 0, isset( $summary['exam_variants'] ) ? (int) $summary['exam_variants'] : 0 ),
			__( 'Total marks', 'tangnest-thinking-quest' )             => isset( $summary['exam_marks'] ) ? $summary['exam_marks'] : 0,
			/* translators: %d: number of written questions. */
			__( 'Written answers', 'tangnest-thinking-quest' )         => sprintf( __( '%d, worth 15 marks each', 'tangnest-thinking-quest' ), isset( $summary['written'] ) ? (int) $summary['written'] : 0 ),
			__( 'Pass mark', 'tangnest-thinking-quest' )               => isset( $summary['threshold'] ) ? $summary['threshold'] : 0,
			__( 'Size', 'tangnest-thinking-quest' )                    => size_format( (int) $pending['byte_size'] ),
			__( 'Checksum (first 12 characters)', 'tangnest-thinking-quest' ) => substr( (string) $pending['checksum'], 0, 12 ),
		);
		$id = (int) $pending['id'];
		?>
		<h2><?php esc_html_e( '2. Check the summary, then confirm', 'tangnest-thinking-quest' ); ?></h2>
		<p><?php esc_html_e( 'The file passed every check. Nothing is saved until you confirm. If you do nothing, it is deleted after 30 minutes.', 'tangnest-thinking-quest' ); ?></p>
		<table class="widefat striped tq-private__summary" style="max-width:640px">
			<tbody>
				<?php foreach ( $rows as $label => $value ) : ?>
					<tr><th scope="row"><?php echo esc_html( $label ); ?></th><td><?php echo esc_html( (string) $value ); ?></td></tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p><?php esc_html_e( 'Confirming adds a new version. Earlier versions, and everything that already uses them, stay as they are.', 'tangnest-thinking-quest' ); ?></p>
		<div style="display:flex;gap:12px;flex-wrap:wrap">
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="tq_private_confirm">
				<input type="hidden" name="pending_id" value="<?php echo esc_attr( (string) $id ); ?>">
				<?php wp_nonce_field( 'tq_private_confirm_' . $id ); ?>
				<?php submit_button( __( 'Confirm and store', 'tangnest-thinking-quest' ), 'primary', 'submit', false ); ?>
			</form>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="tq_private_cancel">
				<input type="hidden" name="pending_id" value="<?php echo esc_attr( (string) $id ); ?>">
				<?php wp_nonce_field( 'tq_private_cancel_' . $id ); ?>
				<?php submit_button( __( 'Cancel', 'tangnest-thinking-quest' ), 'secondary', 'submit', false ); ?>
			</form>
		</div>
		<?php
	}

	private function render_stored() {
		$rows = $this->repo->stored_list();
		?>
		<h2><?php esc_html_e( 'Stored versions', 'tangnest-thinking-quest' ); ?></h2>
		<?php if ( ! $rows ) : ?>
			<p><?php esc_html_e( 'No private content is stored.', 'tangnest-thinking-quest' ); ?></p>
			<?php return; ?>
		<?php endif; ?>
		<table class="widefat striped" style="max-width:900px">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Chapter', 'tangnest-thinking-quest' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Version', 'tangnest-thinking-quest' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Stored (UTC)', 'tangnest-thinking-quest' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Size', 'tangnest-thinking-quest' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Checksum', 'tangnest-thinking-quest' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $rows as $row ) : ?>
					<?php $chapter = $this->chapters->find( (int) $row['chapter_id'] ); ?>
					<tr>
						<td><?php echo esc_html( $chapter ? (string) (int) $chapter['position'] : '' ); ?></td>
						<td><?php echo esc_html( (string) (int) $row['version_no'] ); ?></td>
						<td><?php echo esc_html( (string) $row['created_at'] ); ?></td>
						<td><?php echo esc_html( size_format( (int) $row['byte_size'] ) ); ?></td>
						<td><code><?php echo esc_html( substr( (string) $row['checksum'], 0, 12 ) ); ?></code></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	private function render_delete() {
		?>
		<h2><?php esc_html_e( 'Delete all private content', 'tangnest-thinking-quest' ); ?></h2>
		<p><?php esc_html_e( 'Deletes every stored version and every pending upload. This cannot be undone. It is refused while saved work or an exam attempt uses a stored version.', 'tangnest-thinking-quest' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="tq_private_delete_all">
			<?php wp_nonce_field( 'tq_private_delete_all' ); ?>
			<p>
				<label for="tq-private-phrase">
					<?php
					/* translators: %s: the words to type. */
					printf( esc_html__( 'Type %s to confirm:', 'tangnest-thinking-quest' ), '<code>' . esc_html( self::DELETE_PHRASE ) . '</code>' );
					?>
				</label><br>
				<input type="text" name="tq_phrase" id="tq-private-phrase" class="regular-text" autocomplete="off" required>
			</p>
			<?php submit_button( __( 'Delete all private content', 'tangnest-thinking-quest' ), 'delete', 'submit', false ); ?>
		</form>
		<?php
	}

	/* ------------------------------------------------------------------
	 * Handlers (admin-post.php)
	 * ------------------------------------------------------------------ */

	public function handle_upload() {
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput,WordPress.Security.NonceVerification.Missing -- the upload array is checked field by field in check_upload(); the nonce is checked next.
		$file = isset( $_FILES['tq_file'] ) && is_array( $_FILES['tq_file'] ) ? $_FILES['tq_file'] : null;
		$nonce = isset( $_POST['_wpnonce'] ) ? (string) wp_unslash( $_POST['_wpnonce'] ) : '';
		// phpcs:enable
		$tmp = ( $file && isset( $file['tmp_name'] ) && is_string( $file['tmp_name'] ) ) ? $file['tmp_name'] : '';
		// guard() ends the request on a refusal (exit skips finally): delete the upload first.
		if ( ! current_user_can( Capabilities::MANAGE ) || ! $this->access->can_manage_private_content() || ! wp_verify_nonce( $nonce, 'tq_private_upload' ) || ! Migrator::workspace_ready() ) {
			$this->delete_temp( $tmp );
		}
		$this->guard( 'tq_private_upload' );
		try {
			$outcome = $this->check_upload( $file, $tmp );
		} finally {
			// Always, also when the check refused the file: the temporary upload is deleted.
			$this->delete_temp( $tmp );
		}
		$this->finish( $outcome[0], $outcome[1], isset( $outcome[2] ) ? $outcome[2] : array() );
	}

	/**
	 * Checks the upload and keeps it as pending. Returns array( type, message, query args ).
	 *
	 * @param array|null $file Upload array.
	 * @param string     $tmp  PHP temporary upload.
	 * @return array
	 */
	private function check_upload( $file, $tmp ) {
		$this->repo->purge_expired();

		$chapter_id = isset( $_POST['chapter_id'] ) ? absint( wp_unslash( $_POST['chapter_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checked the nonce.
		$chapter    = $chapter_id ? $this->chapters->find( $chapter_id ) : null;
		if ( ! $chapter || ! ChapterRepository::is_published( $chapter ) ) {
			return array( 'error', __( 'Choose a published chapter.', 'tangnest-thinking-quest' ) );
		}
		if ( ! $file || ! isset( $file['error'] ) ) {
			return array( 'error', __( 'No file was received.', 'tangnest-thinking-quest' ) );
		}
		$error = (int) $file['error'];
		if ( UPLOAD_ERR_INI_SIZE === $error || UPLOAD_ERR_FORM_SIZE === $error ) {
			return array( 'error', __( 'The file is larger than the server allows.', 'tangnest-thinking-quest' ) );
		}
		if ( UPLOAD_ERR_OK !== $error || '' === $tmp || ! is_uploaded_file( $tmp ) ) {
			return array( 'error', __( 'No file was received.', 'tangnest-thinking-quest' ) );
		}
		$name = isset( $file['name'] ) && is_string( $file['name'] ) ? strtolower( $file['name'] ) : '';
		if ( '.json' !== substr( $name, -5 ) ) {
			return array( 'error', __( 'Only a .json file is accepted.', 'tangnest-thinking-quest' ) );
		}
		$size = (int) filesize( $tmp );
		if ( $size <= 0 || $size > PrivateContentValidator::MAX_BYTES ) {
			return array( 'error', __( 'The file is empty or larger than 256 KB.', 'tangnest-thinking-quest' ) );
		}
		$bytes = (string) file_get_contents( $tmp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- PHP's own temporary upload.

		$decoded = PrivateContentValidator::decode( $bytes );
		$bytes   = '';
		if ( $decoded['errors'] ) {
			return $this->refusal( $decoded['errors'] );
		}
		$result = ( new PrivateContentValidator() )->validate( $decoded['data'], (int) $chapter['position'] );
		if ( ! $result['ok'] ) {
			return $this->refusal( $result['errors'] );
		}
		$json = (string) wp_json_encode( $decoded['data'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$same = $this->repo->stored_with_checksum( (int) $chapter['id'], hash( 'sha256', $json ) );
		if ( $same > 0 ) {
			/* translators: %d: version number. */
			return array( 'error', sprintf( __( 'This file is already stored as version %d. Nothing was changed.', 'tangnest-thinking-quest' ), $same ) );
		}
		$summary            = $result['summary'];
		$summary['version'] = (string) $decoded['data']['version'];
		$id                 = $this->repo->add_pending( (int) $chapter['id'], $json, $summary, get_current_user_id() );
		if ( ! $id ) {
			return array( 'error', __( 'The file could not be kept for checking. Nothing was saved.', 'tangnest-thinking-quest' ) );
		}
		if ( ! wp_next_scheduled( self::PURGE_HOOK ) ) {
			wp_schedule_single_event( time() + PrivateContentRepository::PENDING_MINUTES * 60 + 60, self::PURGE_HOOK );
		}
		return array( 'success', __( 'The file passed every check. Read the summary, then confirm.', 'tangnest-thinking-quest' ), array( 'tq_pending' => $id ) );
	}

	public function handle_confirm() {
		$id = isset( $_POST['pending_id'] ) ? absint( wp_unslash( $_POST['pending_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked next.
		$this->guard( 'tq_private_confirm_' . $id );
		$pending = $this->repo->find_pending( $id, get_current_user_id() );
		$version = $pending ? $this->repo->confirm( $id, get_current_user_id() ) : 0;
		if ( ! $version ) {
			$this->finish( 'error', __( 'This upload has expired or was already handled. Nothing was saved. Check the file again.', 'tangnest-thinking-quest' ) );
		}
		$this->audit->log(
			get_current_user_id(),
			'private_content_stored',
			'chapter',
			(int) $pending['chapter_id'],
			null,
			array(
				'version'  => $version,
				'checksum' => substr( (string) $pending['checksum'], 0, 12 ),
				'bytes'    => (int) $pending['byte_size'],
			)
		);
		/* translators: %d: version number. */
		$this->finish( 'success', sprintf( __( 'Stored as version %d. Nothing changes for learners in this version.', 'tangnest-thinking-quest' ), $version ) );
	}

	public function handle_cancel() {
		$id = isset( $_POST['pending_id'] ) ? absint( wp_unslash( $_POST['pending_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked next.
		$this->guard( 'tq_private_cancel_' . $id );
		$this->repo->cancel( $id, get_current_user_id() );
		$this->finish( 'success', __( 'The upload was cancelled and deleted.', 'tangnest-thinking-quest' ) );
	}

	public function handle_delete_all() {
		$this->guard( 'tq_private_delete_all' );
		$phrase = isset( $_POST['tq_phrase'] ) ? trim( (string) wp_unslash( $_POST['tq_phrase'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared to a fixed phrase only.
		if ( self::DELETE_PHRASE !== $phrase ) {
			$this->finish( 'error', __( 'The words did not match. Nothing was deleted.', 'tangnest-thinking-quest' ) );
		}
		$used = $this->repo->usage();
		if ( $used > 0 ) {
			/* translators: %d: number of records. */
			$this->finish( 'error', sprintf( __( 'Refused: %d saved records or exam attempts use a stored version. Nothing was deleted.', 'tangnest-thinking-quest' ), $used ) );
		}
		$done = $this->repo->delete_all();
		if ( $done < 0 ) {
			$this->finish( 'error', __( 'The private content could not be deleted.', 'tangnest-thinking-quest' ) );
		}
		$this->audit->log( get_current_user_id(), 'private_content_deleted', 'chapter', 0, null, array( 'rows' => $done ) );
		/* translators: %d: number of rows. */
		$this->finish( 'success', sprintf( __( 'All private content was deleted (%d rows).', 'tangnest-thinking-quest' ), $done ) );
	}

	/* ------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	/**
	 * @param string $nonce_action Nonce action.
	 */
	private function guard( $nonce_action ) {
		if ( ! current_user_can( Capabilities::MANAGE ) || ! $this->access->can_manage_private_content() ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'tangnest-thinking-quest' ), 403 );
		}
		check_admin_referer( $nonce_action );
		if ( ! Migrator::workspace_ready() ) {
			$this->finish( 'error', __( 'Available after the database update (schema 12).', 'tangnest-thinking-quest' ) );
		}
	}

	/**
	 * @param string $tmp PHP temporary upload ('' = nothing to delete).
	 */
	private function delete_temp( $tmp ) {
		if ( '' !== $tmp && is_string( $tmp ) && file_exists( $tmp ) ) {
			@unlink( $tmp ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged,WordPress.WP.AlternativeFunctions.unlink_unlink -- PHP removes it at the end of the request anyway.
		}
	}

	/**
	 * @param string[] $errors Location + rule texts (no values from the file).
	 * @return array
	 */
	private function refusal( $errors ) {
		$shown = array_slice( $errors, 0, 6 );
		$more  = count( $errors ) - count( $shown );
		/* translators: %s: list of problems (locations and rules only). */
		$text = sprintf( __( 'The file was refused. Nothing was saved. %s', 'tangnest-thinking-quest' ), implode( ' | ', $shown ) );
		if ( $more > 0 ) {
			/* translators: %d: number of further problems. */
			$text .= ' ' . sprintf( __( '(and %d more)', 'tangnest-thinking-quest' ), $more );
		}
		return array( 'error', $text );
	}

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
		printf( '<div class="notice %1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $result['message'] ) );
	}

	/**
	 * @param string $type    success|error.
	 * @param string $message Message (never text from the file).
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
		wp_safe_redirect( add_query_arg( array_merge( array( 'page' => self::SLUG, 'tq_result' => '1' ), $args ), admin_url( 'admin.php' ) ) );
		exit;
	}
}
