<?php
/**
 * Plugin Name:       ForgeHub Local Fonts & Speed
 * Plugin URI:        https://wpforgehub.com/product/local-fonts-speed/
 * Description:       Remove frontend bloat (Emoji, oEmbed, RSD, WLWManifest, guest Dashicons, shortlinks) in one click, plus Pro GDPR local Google Fonts hosting with font-display: swap.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            WPForgeHub
 * Author URI:        https://wpforgehub.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       forgehub-local-fonts-speed
 * Domain Path:       /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WPFH_LFS_VERSION', '1.0.0' );
define( 'WPFH_LFS_FILE', __FILE__ );
define( 'WPFH_LFS_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPFH_LFS_URL', plugin_dir_url( __FILE__ ) );

// <wpfh-pro-only>
/**
 * Freemius SDK helper wrapper (included only in the Pro build).
 *
 * @return object
 */
if ( ! function_exists( 'wpfh_lfs_fs' ) ) {
	function wpfh_lfs_fs() {
		global $wpfh_lfs_fs;

		if ( ! isset( $wpfh_lfs_fs ) ) {
			$fs_config = apply_filters(
				'wpfh_lfs_fs_config',
				array(
					'id'         => get_option( 'wpfh_lfs_fs_id', '' ),
					'public_key' => get_option( 'wpfh_lfs_fs_public_key', '' ),
				)
			);
			$force_pro = defined( 'WPFH_LFS_FORCE_PRO' ) && WPFH_LFS_FORCE_PRO;
			$fs_path   = WPFH_LFS_PATH . 'freemius/start.php';

			if ( ! $force_pro && ! empty( $fs_config['id'] ) && ! empty( $fs_config['public_key'] ) && file_exists( $fs_path ) ) {
				require_once $fs_path;
				$wpfh_lfs_fs = fs_dynamic_init(
					array(
						'id'             => (string) $fs_config['id'],
						'slug'           => 'forgehub-local-fonts-speed',
						'type'           => 'plugin',
						'public_key'     => (string) $fs_config['public_key'],
						'is_premium'     => false,
						'has_addons'     => false,
						'has_paid_plans' => true,
						'menu'           => array(
							'slug'       => 'forgehub-local-fonts-speed',
							'first-path' => 'options-general.php?page=forgehub-local-fonts-speed',
							'parent'     => array(
								'slug' => 'options-general.php',
							),
						),
					)
				);
				$wpfh_lfs_fs->add_action( 'after_uninstall', 'wpfh_lfs_uninstall_cleanup' );
			} else {
				$wpfh_lfs_fs = new class( $force_pro ) {
					private $force_pro;

					public function __construct( $force_pro = false ) {
						$this->force_pro = (bool) $force_pro;
					}

					public function can_use_premium_code() {
						if ( $this->force_pro ) {
							return true;
						}
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_can_use_premium_code__forgehub-local-fonts-speed', false );
					}

					public function is__premium_only() {
						return $this->can_use_premium_code();
					}

					public function is_plan( $plan ) {
						// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
						return (bool) apply_filters( 'fs_is_plan__forgehub-local-fonts-speed', false, $plan );
					}

					public function get_upgrade_url() {
						return 'https://wpforgehub.com/product/local-fonts-speed/#pricing';
					}
				};
			}
		}

		return $wpfh_lfs_fs;
	}

	wpfh_lfs_fs();
}

/**
 * Cleanup plugin data on uninstall (Pro build via after_uninstall hook).
 *
 * @return void
 */
function wpfh_lfs_uninstall_cleanup() {
	delete_option( 'wpfh_lfs_settings' );
	delete_option( 'wpfh_lfs_font_cache_index' );
	delete_option( 'wpfh_lfs_review_nudge' );
}
// </wpfh-pro-only>

/**
 * Return the canonical upgrade URL.
 *
 * @return string
 */
function wpfh_lfs_get_upgrade_url() {
	$url = 'https://wpforgehub.com/product/local-fonts-speed/#pricing';
	// <wpfh-pro-only>
	if ( function_exists( 'wpfh_lfs_fs' ) ) {
		$url = wpfh_lfs_fs()->get_upgrade_url();
	}
	// </wpfh-pro-only>
	return $url;
}

/**
 * Check whether Pro features are available and licensed.
 *
 * @return bool
 */
function wpfh_lfs_is_pro() {
	$is_pro = false;
	// <wpfh-pro-only>
	$is_pro = file_exists( WPFH_LFS_PATH . 'includes/pro/class-wpfh-lfs-pro.php' )
		&& function_exists( 'wpfh_lfs_fs' )
		&& wpfh_lfs_fs()->can_use_premium_code();
	// </wpfh-pro-only>
	return $is_pro;
}

/**
 * Main Plugin Bootstrap Class.
 */
final class WPFH_Local_Fonts_Speed {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_Local_Fonts_Speed|null
	 */
	private static $instance = null;

	/**
	 * Review nudge instance.
	 *
	 * @var WPFH_Review_Nudge|null
	 */
	private $review_nudge = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_Local_Fonts_Speed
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
		add_action( 'plugins_loaded', array( $this, 'init' ), 10 );
		add_filter( 'plugin_action_links_' . plugin_basename( WPFH_LFS_FILE ), array( $this, 'action_links' ) );
		register_activation_hook( WPFH_LFS_FILE, array( $this, 'on_activate' ) );
	}

	/**
	 * Initialize default options on first activation.
	 *
	 * @return void
	 */
	public function on_activate() {
		require_once WPFH_LFS_PATH . 'includes/class-wpfh-lfs-settings.php';
		if ( false === get_option( WPFH_LFS_Settings::OPTION_NAME, false ) ) {
			add_option( WPFH_LFS_Settings::OPTION_NAME, WPFH_LFS_Settings::get_defaults() );
		}
	}

	/**
	 * Initialize plugin modules.
	 *
	 * @return void
	 */
	public function init() {
		require_once WPFH_LFS_PATH . 'includes/class-wpfh-review-nudge.php';
		require_once WPFH_LFS_PATH . 'includes/class-wpfh-lfs-settings.php';
		require_once WPFH_LFS_PATH . 'includes/class-wpfh-lfs-bloat.php';
		require_once WPFH_LFS_PATH . 'includes/class-wpfh-lfs-admin.php';

		$this->review_nudge = new WPFH_Review_Nudge(
			array(
				'plugin_slug'   => 'forgehub-local-fonts-speed',
				'plugin_name'   => 'ForgeHub Local Fonts & Speed',
				'option_prefix' => 'wpfh_lfs',
				'github_url'    => 'https://github.com/WpForgeHub/forgehub-local-fonts-speed',
				'min_actions'   => 5,
				'min_days'      => 7,
				'trigger_mode'  => 'or',
				'screens'       => array( 'settings_page_forgehub-local-fonts-speed' ),
			)
		);
		$this->review_nudge->register();

		WPFH_LFS_Bloat::get_instance();
		WPFH_LFS_Admin::get_instance();

		// <wpfh-pro-only>
		if ( wpfh_lfs_is_pro() ) {
			$pro_file = WPFH_LFS_PATH . 'includes/pro/class-wpfh-lfs-pro.php';
			if ( file_exists( $pro_file ) ) {
				require_once $pro_file;
				WPFH_LFS_Pro::get_instance();
			}
		}
		// </wpfh-pro-only>
	}

	/**
	 * Return review nudge instance.
	 *
	 * @return WPFH_Review_Nudge|null
	 */
	public function get_review_nudge() {
		return $this->review_nudge;
	}

	/**
	 * Add Settings and calm Priority Support & Pro links to the Plugins screen.
	 *
	 * @param array $links Existing action links.
	 * @return array
	 */
	public function action_links( $links ) {
		$settings_url = admin_url( 'options-general.php?page=forgehub-local-fonts-speed' );
		$custom_links = array(
			'<a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Settings', 'forgehub-local-fonts-speed' ) . '</a>',
		);

		if ( ! wpfh_lfs_is_pro() ) {
			$custom_links[] = '<a href="' . esc_url( wpfh_lfs_get_upgrade_url() ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Priority Support & Pro', 'forgehub-local-fonts-speed' ) . '</a>';
		}

		return array_merge( $custom_links, $links );
	}
}

WPFH_Local_Fonts_Speed::get_instance();
