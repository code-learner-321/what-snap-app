<?php
/**
 * License Settings Admin UI for What Snap App.
 *
 * @package What_Snap_App
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class What_Snap_App_License_Admin {

	/**
	 * Settings page slug.
	 */
	const MENU_SLUG = 'what-snap-app-license';

	/**
	 * Nonce action name.
	 */
	const NONCE_ACTION = 'what_snap_app_license_save_action';

	/**
	 * Nonce field name.
	 */
	const NONCE_FIELD = 'what_snap_app_license_nonce';

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Admin notice message after form submission.
	 *
	 * @var array|null
	 */
	private $action_notice = null;

	/**
	 * Return singleton instance.
	 *
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', [ $this, 'register_menu' ] );
		add_action( 'admin_init', [ $this, 'handle_form_submission' ] );
		add_action( 'admin_notices', [ $this, 'render_global_unlicensed_notice' ] );
	}

	/**
	 * Register the Settings -> What Snap App License submenu page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_options_page(
			__( 'What Snap App License', 'what-snap-app' ),
			__( 'What Snap App License', 'what-snap-app' ),
			'manage_options',
			self::MENU_SLUG,
			[ $this, 'render_page' ]
		);
	}

	/**
	 * Process license activation, update, or deactivation submissions.
	 *
	 * @return void
	 */
	public function handle_form_submission() {
		if ( ! isset( $_POST[ self::NONCE_FIELD ] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to manage this license.', 'what-snap-app' ) );
		}

		check_admin_referer( self::NONCE_ACTION, self::NONCE_FIELD );

		if ( isset( $_POST['what_snap_app_deactivate_license'] ) ) {
			delete_option( What_Snap_App_License::OPTION_KEY );
			What_Snap_App_License::clear_cache();
			$this->action_notice = [
				'type'    => 'info',
				'message' => __( 'License key deactivated and removed from this site.', 'what-snap-app' ),
			];
			return;
		}

		if ( isset( $_POST['what_snap_app_save_license'] ) ) {
			$submitted_key = isset( $_POST['what_snap_app_license_key'] )
				? sanitize_text_field( wp_unslash( $_POST['what_snap_app_license_key'] ) )
				: '';
			$submitted_key = trim( $submitted_key );

			$existing_key = trim( (string) get_option( What_Snap_App_License::OPTION_KEY, '' ) );

			// Accidental deletion protection: keep active key if empty textarea is submitted.
			if ( '' === $submitted_key && '' !== $existing_key && What_Snap_App_License::is_valid() ) {
				$this->action_notice = [
					'type'    => 'warning',
					'message' => __( 'Empty submission ignored. Your active license key was kept. Use "Deactivate & Remove Key" to remove it.', 'what-snap-app' ),
				];
				return;
			}

			update_option( What_Snap_App_License::OPTION_KEY, $submitted_key, false );
			What_Snap_App_License::clear_cache();

			$status = What_Snap_App_License::get_status();
			if ( ! empty( $status['valid'] ) ) {
				$this->action_notice = [
					'type'    => 'success',
					'message' => __( 'License activated successfully. All What Snap App features are now unlocked.', 'what-snap-app' ),
				];
			} else {
				$this->action_notice = [
					'type'    => 'error',
					'message' => sprintf(
						/* translators: %s: rejection reason */
						__( 'License key saved, but validation failed: %s', 'what-snap-app' ),
						$status['reason']
					),
				];
			}
		}
	}

	/**
	 * Mask a license token showing only the first 12 and last 12 characters.
	 *
	 * @param string $token Raw token.
	 * @return string
	 */
	private function mask_token( $token ) {
		$token = trim( (string) $token );
		$len   = strlen( $token );
		if ( 0 === $len ) {
			return '';
		}
		if ( $len <= 24 ) {
			return str_repeat( '•', $len );
		}
		$first = substr( $token, 0, 12 );
		$last  = substr( $token, -12 );
		$dots  = str_repeat( '•', min( 24, $len - 24 ) );
		return $first . $dots . $last;
	}

	/**
	 * Render the License Settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'what-snap-app' ) );
		}

		$raw_key    = trim( (string) get_option( What_Snap_App_License::OPTION_KEY, '' ) );
		$has_key    = '' !== $raw_key;
		$masked_key = $this->mask_token( $raw_key );
		$status     = What_Snap_App_License::get_status();
		$is_active  = ! empty( $status['valid'] );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'What Snap App License', 'what-snap-app' ); ?></h1>

			<?php if ( null !== $this->action_notice ) : ?>
				<div class="notice notice-<?php echo esc_attr( $this->action_notice['type'] ); ?> is-dismissible">
					<p><?php echo esc_html( $this->action_notice['message'] ); ?></p>
				</div>
			<?php endif; ?>

			<div style="background: #fff; border: 1px solid #c3c4c7; border-radius: 6px; padding: 20px; max-width: 780px; margin-top: 20px;">
				<h2 style="margin-top: 0;"><?php esc_html_e( 'License Diagnostic Status', 'what-snap-app' ); ?></h2>
				<table class="widefat striped" style="margin-bottom: 24px;">
					<tbody>
						<tr>
							<th style="width: 220px;"><?php esc_html_e( 'Block / Feature Status', 'what-snap-app' ); ?></th>
							<td>
								<?php if ( $is_active ) : ?>
									<span style="display: inline-block; padding: 3px 10px; border-radius: 12px; background: #edfaef; color: #007017; font-weight: 600;">
										<?php esc_html_e( 'Active', 'what-snap-app' ); ?>
									</span>
								<?php else : ?>
									<span style="display: inline-block; padding: 3px 10px; border-radius: 12px; background: #fcf0f1; color: #d63638; font-weight: 600;">
										<?php esc_html_e( 'Locked', 'what-snap-app' ); ?>
									</span>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th><?php esc_html_e( 'Expiry Date', 'what-snap-app' ); ?></th>
							<td><?php echo '' !== $status['expiry_dmy'] ? esc_html( $status['expiry_dmy'] ) : esc_html__( '—', 'what-snap-app' ); ?></td>
						</tr>
					</tbody>
				</table>

				<h2><?php esc_html_e( 'License Key', 'what-snap-app' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'options-general.php?page=' . self::MENU_SLUG ) ); ?>">
					<?php wp_nonce_field( self::NONCE_ACTION, self::NONCE_FIELD ); ?>

					<?php if ( $has_key ) : ?>
						<div id="what-snap-app-masked-wrap" style="margin-bottom: 10px;">
							<code id="what-snap-app-masked-display" style="display: block; padding: 10px 12px; background: #f6f7f7; border: 1px solid #dcdcde; border-radius: 4px; word-break: break-all; font-size: 13px;">
								<?php echo esc_html( $masked_key ); ?>
							</code>
						</div>
					<?php endif; ?>

					<div id="what-snap-app-raw-wrap" style="<?php echo $has_key ? 'display: none;' : ''; ?> margin-bottom: 10px;">
						<textarea
							id="what-snap-app-license-textarea"
							name="what_snap_app_license_key"
							rows="4"
							class="large-text code"
							placeholder="<?php esc_attr_e( 'Paste your What Snap App Ed25519 license token here...', 'what-snap-app' ); ?>"
						><?php echo esc_textarea( $raw_key ); ?></textarea>
					</div>

					<?php if ( $has_key ) : ?>
						<div style="display: flex; gap: 8px; align-items: center; margin-bottom: 16px;">
							<button type="button" id="what-snap-app-toggle-key" class="button button-secondary">
								<?php esc_html_e( 'Show Key', 'what-snap-app' ); ?>
							</button>
							<button type="button" id="what-snap-app-copy-key" class="button button-secondary">
								<?php esc_html_e( 'Copy', 'what-snap-app' ); ?>
							</button>
							<span id="what-snap-app-copy-feedback" style="color: #007017; font-size: 12px; display: none;">
								<?php esc_html_e( 'Copied!', 'what-snap-app' ); ?>
							</span>
						</div>
					<?php endif; ?>

					<div style="display: flex; gap: 10px; align-items: center; margin-top: 12px;">
						<button type="submit" name="what_snap_app_save_license" value="1" class="button button-primary">
							<?php esc_html_e( 'Save & Activate License', 'what-snap-app' ); ?>
						</button>

						<?php if ( $has_key ) : ?>
							<button
								type="submit"
								name="what_snap_app_deactivate_license"
								value="1"
								class="button button-link-delete"
								onclick="return confirm('<?php echo esc_js( __( 'Are you sure you want to deactivate and remove the license key?', 'what-snap-app' ) ); ?>');"
							>
								<?php esc_html_e( 'Deactivate & Remove Key', 'what-snap-app' ); ?>
							</button>
						<?php endif; ?>
					</div>
				</form>
			</div>
		</div>

		<?php if ( $has_key ) : ?>
			<script>
				document.addEventListener('DOMContentLoaded', function() {
					var toggleBtn = document.getElementById('what-snap-app-toggle-key');
					var copyBtn   = document.getElementById('what-snap-app-copy-key');
					var masked    = document.getElementById('what-snap-app-masked-wrap');
					var rawWrap   = document.getElementById('what-snap-app-raw-wrap');
					var textarea  = document.getElementById('what-snap-app-license-textarea');
					var feedback  = document.getElementById('what-snap-app-copy-feedback');

					if (toggleBtn && masked && rawWrap) {
						toggleBtn.addEventListener('click', function() {
							var isHidden = rawWrap.style.display === 'none';
							rawWrap.style.display = isHidden ? 'block' : 'none';
							masked.style.display  = isHidden ? 'none' : 'block';
							toggleBtn.textContent = isHidden
								? '<?php echo esc_js( __( 'Hide Key', 'what-snap-app' ) ); ?>'
								: '<?php echo esc_js( __( 'Show Key', 'what-snap-app' ) ); ?>';
						});
					}

					if (copyBtn && textarea) {
						copyBtn.addEventListener('click', function() {
							var val = textarea.value || '';
							if (navigator.clipboard && navigator.clipboard.writeText) {
								navigator.clipboard.writeText(val).then(function() {
									if (feedback) {
										feedback.style.display = 'inline';
										setTimeout(function() {
											feedback.style.display = 'none';
										}, 2000);
									}
								});
							} else {
								var wasHidden = rawWrap && rawWrap.style.display === 'none';
								if (wasHidden) {
									rawWrap.style.display = 'block';
								}
								textarea.select();
								document.execCommand('copy');
								if (wasHidden) {
									rawWrap.style.display = 'none';
								}
								if (feedback) {
									feedback.style.display = 'inline';
									setTimeout(function() {
										feedback.style.display = 'none';
									}, 2000);
								}
							}
						});
					}
				});
			</script>
		<?php endif; ?>
		<?php
	}

	/**
	 * Show a global dismissible warning notice on other admin screens when unlicensed.
	 *
	 * @return void
	 */
	public function render_global_unlicensed_notice() {
		if ( what_snap_app_is_licensed() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $screen && 'settings_page_' . self::MENU_SLUG === $screen->id ) {
			return;
		}

		$license_url = admin_url( 'options-general.php?page=' . self::MENU_SLUG );
		?>
		<div class="notice notice-warning is-dismissible">
			<p>
				<strong><?php esc_html_e( 'What Snap App:', 'what-snap-app' ); ?></strong>
				<?php esc_html_e( 'Your license is not active. Gutenberg blocks and Elementor widgets are currently locked (the Floating Side Button remains free to use).', 'what-snap-app' ); ?>
				<a href="<?php echo esc_url( $license_url ); ?>"><?php esc_html_e( 'Activate License →', 'what-snap-app' ); ?></a>
			</p>
		</div>
		<?php
	}
}
