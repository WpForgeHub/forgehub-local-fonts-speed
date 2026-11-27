<?php
/**
 * Settings helper for ForgeHub Local Fonts & Speed.
 *
 * @package ForgeHub_Local_Fonts_Speed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_LFS_Settings
 */
class WPFH_LFS_Settings {

	/**
	 * Option name in wp_options.
	 *
	 * @var string
	 */
	const OPTION_NAME = 'wpfh_lfs_settings';

	/**
	 * Return default plugin settings.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		return array(
			'disable_emojis'           => 1,
			'disable_oembed'           => 1,
			'disable_rsd'              => 1,
			'disable_wlwmanifest'      => 1,
			'disable_dashicons_guests' => 1,
			'disable_shortlink'        => 1,
			'disable_rest_link'        => 0,
			'enable_local_fonts'       => 1,
			'font_display'             => 'swap',
			'strip_google_hints'       => 1,
		);
	}

	/**
	 * Return merged settings.
	 *
	 * @return array
	 */
	public static function get_all() {
		$saved = get_option( self::OPTION_NAME, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		return wp_parse_args( $saved, self::get_defaults() );
	}

	/**
	 * Sanitize settings payload before saving.
	 *
	 * @param array $input Raw submitted settings.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input            = is_array( $input ) ? $input : array();
		$allowed_displays = array( 'swap', 'optional', 'fallback', 'block', 'auto' );
		$font_display     = isset( $input['font_display'] ) ? sanitize_key( (string) $input['font_display'] ) : 'swap';
		if ( ! in_array( $font_display, $allowed_displays, true ) ) {
			$font_display = 'swap';
		}

		$sanitized = array(
			'disable_emojis'           => ! empty( $input['disable_emojis'] ) ? 1 : 0,
			'disable_oembed'           => ! empty( $input['disable_oembed'] ) ? 1 : 0,
			'disable_rsd'              => ! empty( $input['disable_rsd'] ) ? 1 : 0,
			'disable_wlwmanifest'      => ! empty( $input['disable_wlwmanifest'] ) ? 1 : 0,
			'disable_dashicons_guests' => ! empty( $input['disable_dashicons_guests'] ) ? 1 : 0,
			'disable_shortlink'        => ! empty( $input['disable_shortlink'] ) ? 1 : 0,
			'disable_rest_link'        => ! empty( $input['disable_rest_link'] ) ? 1 : 0,
			'enable_local_fonts'       => ! empty( $input['enable_local_fonts'] ) ? 1 : 0,
			'font_display'             => $font_display,
			'strip_google_hints'       => ! empty( $input['strip_google_hints'] ) ? 1 : 0,
		);

		$plugin = WPFH_Local_Fonts_Speed::get_instance();
		if ( $plugin && $plugin->get_review_nudge() ) {
			$plugin->get_review_nudge()->record_action();
		}

		return $sanitized;
	}
}
