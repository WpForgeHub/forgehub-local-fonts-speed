<?php
/**
 * Admin UI and Settings Page for ForgeHub Local Fonts & Speed.
 *
 * @package ForgeHub_Local_Fonts_Speed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_LFS_Admin
 */
class WPFH_LFS_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_LFS_Admin|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_LFS_Admin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register Settings > Local Fonts & Speed page.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_options_page(
			__( 'ForgeHub Local Fonts & Speed', 'forgehub-local-fonts-speed' ),
			__( 'Local Fonts & Speed', 'forgehub-local-fonts-speed' ),
			'manage_options',
			'forgehub-local-fonts-speed',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Register settings option group.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'wpfh_lfs_settings_group',
			WPFH_LFS_Settings::OPTION_NAME,
			array( 'WPFH_LFS_Settings', 'sanitize' )
		);
	}

	/**
	 * Enqueue admin CSS & JS with filemtime cache-busting on settings page only.
	 *
	 * @param string $hook Current admin screen hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		if ( 'settings_page_forgehub-local-fonts-speed' !== $hook ) {
			return;
		}

		$css_path = WPFH_LFS_PATH . 'assets/css/admin.css';
		$js_path  = WPFH_LFS_PATH . 'assets/js/admin.js';

		wp_enqueue_style(
			'wpfh-lfs-admin',
			WPFH_LFS_URL . 'assets/css/admin.css',
			array(),
			file_exists( $css_path ) ? (string) filemtime( $css_path ) : WPFH_LFS_VERSION
		);

		wp_enqueue_script(
			'wpfh-lfs-admin',
			WPFH_LFS_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			file_exists( $js_path ) ? (string) filemtime( $js_path ) : WPFH_LFS_VERSION,
			true
		);

		wp_localize_script(
			'wpfh-lfs-admin',
			'wpfhLfsData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'wpfh_lfs_nonce' ),
				'isPro'   => wpfh_lfs_is_pro(),
				'i18n'    => array(
					'clearing'     => __( 'Clearing local font cache...', 'forgehub-local-fonts-speed' ),
					'requestError' => __( 'Request failed. Please try again.', 'forgehub-local-fonts-speed' ),
					'presetDone'   => __( 'Recommended bloat-removal toggles applied. Click Save Settings to persist.', 'forgehub-local-fonts-speed' ),
				),
			)
		);
	}

	/**
	 * Render Settings > Local Fonts & Speed page.
	 *
	 * @return void
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = WPFH_LFS_Settings::get_all();
		$is_pro   = wpfh_lfs_is_pro();

		$bloat_keys = array(
			'disable_emojis',
			'disable_oembed',
			'disable_rsd',
			'disable_wlwmanifest',
			'disable_dashicons_guests',
			'disable_shortlink',
			'disable_rest_link',
		);
		$active_count = 0;
		foreach ( $bloat_keys as $k ) {
			if ( ! empty( $settings[ $k ] ) ) {
				++$active_count;
			}
		}
		?>
		<div class="wrap wpfh-lfs-wrap">
			<div class="wpfh-lfs-header">
				<div>
					<h1><?php esc_html_e( 'ForgeHub Local Fonts & Speed', 'forgehub-local-fonts-speed' ); ?></h1>
					<p class="wpfh-lfs-subtitle">
						<?php esc_html_e( 'Eliminate unnecessary frontend scripts and head bloat for faster PageSpeed, plus GDPR-compliant local Google Fonts hosting.', 'forgehub-local-fonts-speed' ); ?>
					</p>
				</div>
				<span class="wpfh-lfs-badge <?php echo $is_pro ? 'wpfh-lfs-badge-pro' : 'wpfh-lfs-badge-free'; ?>">
					<?php echo $is_pro ? esc_html__( 'Pro Active', 'forgehub-local-fonts-speed' ) : esc_html__( 'Free Edition', 'forgehub-local-fonts-speed' ); ?>
				</span>
			</div>

			<div class="wpfh-lfs-stats">
				<div class="wpfh-lfs-stat-box">
					<span class="wpfh-lfs-stat-value" id="wpfh-lfs-active-count"><?php echo esc_html( (string) $active_count ); ?> / <?php echo esc_html( (string) count( $bloat_keys ) ); ?></span>
					<span class="wpfh-lfs-stat-label"><?php esc_html_e( 'Bloat Removals Active', 'forgehub-local-fonts-speed' ); ?></span>
				</div>
				<div class="wpfh-lfs-stat-box">
					<span class="wpfh-lfs-stat-value"><?php echo ( $is_pro && ! empty( $settings['enable_local_fonts'] ) ) ? esc_html__( 'Local WOFF2', 'forgehub-local-fonts-speed' ) : esc_html__( 'Bloat Core', 'forgehub-local-fonts-speed' ); ?></span>
					<span class="wpfh-lfs-stat-label"><?php esc_html_e( 'Optimization Mode', 'forgehub-local-fonts-speed' ); ?></span>
				</div>
			</div>

			<form method="post" action="options.php" id="wpfh-lfs-settings-form">
				<?php settings_fields( 'wpfh_lfs_settings_group' ); ?>

				<div class="wpfh-lfs-card">
					<div class="wpfh-lfs-card-head">
						<h2><?php esc_html_e( 'Frontend Bloat Remover (Free Core)', 'forgehub-local-fonts-speed' ); ?></h2>
						<button type="button" class="button button-secondary" id="wpfh-lfs-recommended-btn">
							<?php esc_html_e( 'Apply Recommended Defaults', 'forgehub-local-fonts-speed' ); ?>
						</button>
					</div>
					<div id="wpfh-lfs-preset-status" class="wpfh-lfs-status" role="status" aria-live="polite"></div>

					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php esc_html_e( 'Emoji Scripts & Styles', 'forgehub-local-fonts-speed' ); ?></th>
							<td>
								<label class="wpfh-lfs-toggle">
									<input type="checkbox" class="wpfh-lfs-bloat-toggle" name="wpfh_lfs_settings[disable_emojis]" value="1" <?php checked( ! empty( $settings['disable_emojis'] ) ); ?> />
									<span><?php esc_html_e( 'Disable core emoji JS/CSS and emoji CDN DNS prefetch on frontend & admin', 'forgehub-local-fonts-speed' ); ?></span>
								</label>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'oEmbed Discovery & Script', 'forgehub-local-fonts-speed' ); ?></th>
							<td>
								<label class="wpfh-lfs-toggle">
									<input type="checkbox" class="wpfh-lfs-bloat-toggle" name="wpfh_lfs_settings[disable_oembed]" value="1" <?php checked( ! empty( $settings['disable_oembed'] ) ); ?> />
									<span><?php esc_html_e( 'Disable oEmbed discovery links, REST route, and wp-embed.min.js', 'forgehub-local-fonts-speed' ); ?></span>
								</label>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'RSD Link', 'forgehub-local-fonts-speed' ); ?></th>
							<td>
								<label class="wpfh-lfs-toggle">
									<input type="checkbox" class="wpfh-lfs-bloat-toggle" name="wpfh_lfs_settings[disable_rsd]" value="1" <?php checked( ! empty( $settings['disable_rsd'] ) ); ?> />
									<span><?php esc_html_e( 'Remove EditURI / RSD XML-RPC discovery link from HTML head', 'forgehub-local-fonts-speed' ); ?></span>
								</label>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'WLWManifest Link', 'forgehub-local-fonts-speed' ); ?></th>
							<td>
								<label class="wpfh-lfs-toggle">
									<input type="checkbox" class="wpfh-lfs-bloat-toggle" name="wpfh_lfs_settings[disable_wlwmanifest]" value="1" <?php checked( ! empty( $settings['disable_wlwmanifest'] ) ); ?> />
									<span><?php esc_html_e( 'Remove legacy Windows Live Writer manifest link from HTML head', 'forgehub-local-fonts-speed' ); ?></span>
								</label>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Frontend Dashicons (Guests)', 'forgehub-local-fonts-speed' ); ?></th>
							<td>
								<label class="wpfh-lfs-toggle">
									<input type="checkbox" class="wpfh-lfs-bloat-toggle" name="wpfh_lfs_settings[disable_dashicons_guests]" value="1" <?php checked( ! empty( $settings['disable_dashicons_guests'] ) ); ?> />
									<span><?php esc_html_e( 'Remove dashicons.min.css (~35 KB) on frontend for logged-out visitors', 'forgehub-local-fonts-speed' ); ?></span>
								</label>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'Shortlink & Generator Tags', 'forgehub-local-fonts-speed' ); ?></th>
							<td>
								<label class="wpfh-lfs-toggle">
									<input type="checkbox" class="wpfh-lfs-bloat-toggle" name="wpfh_lfs_settings[disable_shortlink]" value="1" <?php checked( ! empty( $settings['disable_shortlink'] ) ); ?> />
									<span><?php esc_html_e( 'Remove rel="shortlink" head tag, HTTP Link header, and generator meta tag', 'forgehub-local-fonts-speed' ); ?></span>
								</label>
							</td>
						</tr>

						<tr>
							<th scope="row"><?php esc_html_e( 'REST API Head Link (Optional)', 'forgehub-local-fonts-speed' ); ?></th>
							<td>
								<label class="wpfh-lfs-toggle">
									<input type="checkbox" class="wpfh-lfs-bloat-toggle" name="wpfh_lfs_settings[disable_rest_link]" value="1" <?php checked( ! empty( $settings['disable_rest_link'] ) ); ?> />
									<span><?php esc_html_e( 'Remove rel="https://api.w.org/" discovery link from HTML head and HTTP headers', 'forgehub-local-fonts-speed' ); ?></span>
								</label>
							</td>
						</tr>
					</table>
				</div>

				<?php
				/**
				 * Render Pro Local Google Fonts settings & cache management card when Pro is active.
				 */
				do_action( 'wpfh_lfs_render_pro_sections', $settings );
				?>

				<?php submit_button( __( 'Save Settings', 'forgehub-local-fonts-speed' ) ); ?>
			</form>

			<div class="wpfh-lfs-footer">
				<span>
					<?php
					printf(
						/* translators: %s: plugin version */
						esc_html__( 'ForgeHub Local Fonts & Speed v%s — Lightweight, Zero-Nag Performance.', 'forgehub-local-fonts-speed' ),
						esc_html( WPFH_LFS_VERSION )
					);
					?>
				</span>
				<?php if ( ! $is_pro ) : ?>
					<a href="<?php echo esc_url( wpfh_lfs_get_upgrade_url() ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Priority Support & Pro', 'forgehub-local-fonts-speed' ); ?>
					</a>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
