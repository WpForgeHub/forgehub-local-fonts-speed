<?php
/**
 * Frontend Bloat Remover (Free Core) for ForgeHub Local Fonts & Speed.
 *
 * Toggle-based removal of Emoji scripts, oEmbed discovery/JS, RSD link,
 * WLWManifest link, frontend Dashicons for guests, shortlink/generator tags,
 * and optional REST API head link.
 *
 * @package ForgeHub_Local_Fonts_Speed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_LFS_Bloat
 */
class WPFH_LFS_Bloat {

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_LFS_Bloat|null
	 */
	private static $instance = null;

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_LFS_Bloat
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
		add_action( 'init', array( $this, 'apply_optimizations' ), 1 );
	}

	/**
	 * Register active bloat removal hooks based on saved toggles.
	 *
	 * @return void
	 */
	public function apply_optimizations() {
		$settings = WPFH_LFS_Settings::get_all();

		if ( ! empty( $settings['disable_emojis'] ) ) {
			remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
			remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
			remove_action( 'wp_print_styles', 'print_emoji_styles' );
			remove_action( 'admin_print_styles', 'print_emoji_styles' );
			remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
			remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
			remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
			add_filter( 'tiny_mce_plugins', array( $this, 'disable_emojis_tinymce' ) );
			add_filter( 'wp_resource_hints', array( $this, 'disable_emojis_dns_prefetch' ), 10, 2 );
			add_filter( 'emoji_svg_url', '__return_false' );
		}

		if ( ! empty( $settings['disable_oembed'] ) ) {
			remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
			remove_action( 'wp_head', 'wp_oembed_add_host_js' );
			remove_action( 'rest_api_init', 'wp_oembed_register_route' );
			remove_filter( 'oembed_dataparse', 'wp_filter_oembed_result', 10 );
			add_filter( 'embed_oembed_discover', '__return_false' );
			add_filter( 'tiny_mce_plugins', array( $this, 'disable_embeds_tinymce' ) );
		}

		if ( ! empty( $settings['disable_rsd'] ) ) {
			remove_action( 'wp_head', 'rsd_link' );
		}

		if ( ! empty( $settings['disable_wlwmanifest'] ) ) {
			remove_action( 'wp_head', 'wlwmanifest_link' );
		}

		if ( ! empty( $settings['disable_dashicons_guests'] ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'deregister_guest_dashicons' ), 100 );
		}

		if ( ! empty( $settings['disable_shortlink'] ) ) {
			remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
			remove_action( 'template_redirect', 'wp_shortlink_header', 11 );
			remove_action( 'wp_head', 'wp_generator' );
		}

		if ( ! empty( $settings['disable_rest_link'] ) ) {
			remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
			remove_action( 'template_redirect', 'rest_output_link_header', 11 );
		}
	}

	/**
	 * Remove TinyMCE emoji plugin.
	 *
	 * @param array $plugins Registered TinyMCE plugins.
	 * @return array
	 */
	public function disable_emojis_tinymce( $plugins ) {
		if ( is_array( $plugins ) ) {
			return array_diff( $plugins, array( 'wpemoji' ) );
		}
		return array();
	}

	/**
	 * Remove TinyMCE oEmbed plugin.
	 *
	 * @param array $plugins Registered TinyMCE plugins.
	 * @return array
	 */
	public function disable_embeds_tinymce( $plugins ) {
		if ( is_array( $plugins ) ) {
			return array_diff( $plugins, array( 'wpembed' ) );
		}
		return array();
	}

	/**
	 * Remove emoji CDN hostname from DNS prefetch hints.
	 *
	 * @param array  $urls          Resource hint URLs.
	 * @param string $relation_type Hint relation type.
	 * @return array
	 */
	public function disable_emojis_dns_prefetch( $urls, $relation_type ) {
		if ( 'dns-prefetch' !== $relation_type ) {
			return $urls;
		}
		$filtered = array();
		foreach ( (array) $urls as $url ) {
			$href = is_array( $url ) && isset( $url['href'] ) ? (string) $url['href'] : (string) $url;
			if ( false === strpos( $href, 'images/core/emoji' ) ) {
				$filtered[] = $url;
			}
		}
		return $filtered;
	}

	/**
	 * Deregister frontend Dashicons for non-logged-in visitors.
	 *
	 * @return void
	 */
	public function deregister_guest_dashicons() {
		if ( ! is_user_logged_in() && ! is_admin() ) {
			wp_deregister_style( 'dashicons' );
		}
	}
}
