<?php
/**
 * Uninstall cleanup for ForgeHub Local Google Fonts & Bloat Remover (Free build).
 *
 * @package ForgeHub_Local_Fonts_Speed
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'wpfh_lfs_settings' );
delete_option( 'wpfh_lfs_pro_settings' );
delete_option( 'wpfh_lfs_fonts_manifest' );
delete_option( 'wpfh_lfs_review_nudge' );
