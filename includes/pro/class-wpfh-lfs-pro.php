<?php
/**
 * Pro Module: Local Google Fonts Hosting (WOFF2), font-display control, and cache management.
 *
 * @package ForgeHub_Local_Fonts_Speed
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WPFH_LFS_Pro
 */
final class WPFH_LFS_Pro {

	/**
	 * Option name storing localized font stylesheet metadata.
	 *
	 * @var string
	 */
	const MANIFEST_OPTION = 'wpfh_lfs_fonts_manifest';

	/**
	 * Subdirectory inside wp-content/uploads/.
	 *
	 * @var string
	 */
	const FONTS_SUBDIR = 'wpfh-fonts';

	/**
	 * Singleton instance.
	 *
	 * @var WPFH_LFS_Pro|null
	 */
	private static $instance = null;

	/**
	 * Pro settings array.
	 *
	 * @var array
	 */
	private $settings = array();

	/**
	 * Return singleton instance.
	 *
	 * @return WPFH_LFS_Pro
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
		$this->settings = WPFH_LFS_Settings::get_pro_all();

		if ( ! empty( $this->settings['enable_local_fonts'] ) ) {
			add_filter( 'style_loader_src', array( $this, 'filter_google_fonts_src' ), 999, 2 );
		}

		if ( ! empty( $this->settings['strip_google_hints'] ) ) {
			add_filter( 'wp_resource_hints', array( $this, 'strip_google_resource_hints' ), 99, 2 );
		}

		add_action( 'wpfh_lfs_render_pro_settings_section', array( $this, 'render_pro_settings_section' ) );
		add_action( 'wpfh_lfs_render_pro_cache_panel', array( $this, 'render_pro_cache_panel' ) );
		add_action( 'wp_ajax_wpfh_lfs_clear_font_cache', array( $this, 'ajax_clear_font_cache' ) );
		add_action( 'wp_ajax_wpfh_lfs_precache_font_url', array( $this, 'ajax_precache_font_url' ) );
	}

	/**
	 * Return filesystem directory path and public URL for /wp-content/uploads/wpfh-fonts/.
	 *
	 * @return array{dir:string,url:string}
	 */
	public function get_fonts_storage() {
		$uploads = wp_upload_dir();
		$dir     = trailingslashit( $uploads['basedir'] ) . self::FONTS_SUBDIR;
		$url     = trailingslashit( $uploads['baseurl'] ) . self::FONTS_SUBDIR;

		return array(
			'dir' => $dir,
			'url' => $url,
		);
	}

	/**
	 * Initialize and return WP_Filesystem instance.
	 *
	 * @return WP_Filesystem_Base|false
	 */
	private function get_filesystem() {
		global $wp_filesystem;

		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		if ( ! $wp_filesystem ) {
			WP_Filesystem();
		}

		return is_object( $wp_filesystem ) ? $wp_filesystem : false;
	}

	/**
	 * Ensure the local fonts directory exists and is writable.
	 *
	 * @return bool
	 */
	private function ensure_fonts_dir() {
		$storage = $this->get_fonts_storage();
		if ( ! file_exists( $storage['dir'] ) ) {
			if ( ! wp_mkdir_p( $storage['dir'] ) ) {
				return false;
			}
		}

		$fs = $this->get_filesystem();
		if ( $fs ) {
			$index_file = trailingslashit( $storage['dir'] ) . 'index.php';
			if ( ! file_exists( $index_file ) ) {
				$fs->put_contents( $index_file, "<?php\n// Silence is golden.\n", FS_CHMOD_FILE );
			}
		}

		return is_dir( $storage['dir'] );
	}

	/**
	 * Determine if a URL is a Google Fonts stylesheet URL.
	 *
	 * @param string $url Stylesheet URL.
	 * @return bool
	 */
	public function is_google_fonts_url( $url ) {
		if ( ! is_string( $url ) || '' === trim( $url ) ) {
			return false;
		}
		$normalized = $this->normalize_google_fonts_url( $url );
		$host       = wp_parse_url( $normalized, PHP_URL_HOST );
		$path       = (string) wp_parse_url( $normalized, PHP_URL_PATH );

		return ( 'fonts.googleapis.com' === strtolower( (string) $host ) )
			&& ( 0 === strpos( $path, '/css' ) );
	}

	/**
	 * Normalize protocol-relative Google Fonts URLs and decode HTML entities.
	 *
	 * @param string $url Raw stylesheet URL.
	 * @return string
	 */
	private function normalize_google_fonts_url( $url ) {
		$url = html_entity_decode( trim( (string) $url ), ENT_QUOTES, 'UTF-8' );
		if ( 0 === strpos( $url, '//' ) ) {
			$url = 'https:' . $url;
		}
		return $url;
	}

	/**
	 * Replace enqueued frontend fonts.googleapis.com stylesheet with local cached CSS.
	 *
	 * @param string $src    Stylesheet source URL.
	 * @param string $handle Stylesheet handle.
	 * @return string
	 */
	public function filter_google_fonts_src( $src, $handle ) {
		if ( is_admin() || ! $this->is_google_fonts_url( $src ) ) {
			return $src;
		}

		$result = $this->localize_google_fonts_stylesheet( $src, (string) $handle );
		if ( is_wp_error( $result ) || empty( $result['local_css_url'] ) ) {
			return $src;
		}

		return $result['local_css_url'];
	}

	/**
	 * Strip fonts.googleapis.com and fonts.gstatic.com from wp_resource_hints.
	 *
	 * @param array  $urls          Resource hint URLs.
	 * @param string $relation_type Relation type.
	 * @return array
	 */
	public function strip_google_resource_hints( $urls, $relation_type ) {
		if ( is_admin() || ! is_array( $urls ) ) {
			return $urls;
		}

		if ( ! in_array( $relation_type, array( 'dns-prefetch', 'preconnect' ), true ) ) {
			return $urls;
		}

		$filtered = array();
		foreach ( $urls as $url ) {
			$href = is_array( $url ) && isset( $url['href'] ) ? (string) $url['href'] : (string) $url;
			if ( false === stripos( $href, 'fonts.googleapis.com' ) && false === stripos( $href, 'fonts.gstatic.com' ) ) {
				$filtered[] = $url;
			}
		}

		return $filtered;
	}

	/**
	 * Fetch, parse, download WOFF2 files, rewrite @font-face CSS, and cache locally.
	 *
	 * @param string $remote_url   Google Fonts CSS URL.
	 * @param string $handle       Enqueued style handle.
	 * @param bool   $force_update Whether to bypass existing cache.
	 * @return array|WP_Error
	 */
	public function localize_google_fonts_stylesheet( $remote_url, $handle = 'manual', $force_update = false ) {
		$remote_url = $this->normalize_google_fonts_url( $remote_url );
		if ( ! $this->is_google_fonts_url( $remote_url ) ) {
			return new WP_Error(
				'wpfh_lfs_invalid_url',
				__( 'The URL must point to fonts.googleapis.com/css or fonts.googleapis.com/css2.', 'forgehub-local-fonts-speed' )
			);
		}

		if ( ! $this->ensure_fonts_dir() ) {
			return new WP_Error(
				'wpfh_lfs_dir_error',
				__( 'Unable to create /wp-content/uploads/wpfh-fonts/ directory.', 'forgehub-local-fonts-speed' )
			);
		}

		$fs = $this->get_filesystem();
		if ( ! $fs ) {
			return new WP_Error(
				'wpfh_lfs_fs_error',
				__( 'WordPress Filesystem API is unavailable.', 'forgehub-local-fonts-speed' )
			);
		}

		$storage      = $this->get_fonts_storage();
		$font_display = isset( $this->settings['font_display'] ) ? sanitize_key( $this->settings['font_display'] ) : 'swap';
		$cache_hash   = md5( $remote_url . '|' . $font_display );
		$css_filename = 'wpfh-gfonts-' . $cache_hash . '.css';
		$css_path     = trailingslashit( $storage['dir'] ) . $css_filename;
		$css_url      = trailingslashit( $storage['url'] ) . $css_filename;

		$manifest = $this->get_manifest();
		if ( ! $force_update && file_exists( $css_path ) && isset( $manifest[ $cache_hash ] ) ) {
			return $manifest[ $cache_hash ];
		}

		$response = wp_remote_get(
			$remote_url,
			array(
				'timeout'    => 15,
				'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$css  = (string) wp_remote_retrieve_body( $response );
		if ( 200 !== $code || '' === trim( $css ) ) {
			return new WP_Error(
				'wpfh_lfs_fetch_failed',
				/* translators: %d: HTTP status code */
				sprintf( __( 'Google Fonts returned HTTP %d.', 'forgehub-local-fonts-speed' ), $code )
			);
		}

		// Extract all font URLs (primarily .woff2 from fonts.gstatic.com).
		preg_match_all( '/url\(\s*[\'"]?(https:\/\/fonts\.gstatic\.com\/[^\'")]+)[\'"]?\s*\)/i', $css, $matches );
		$font_urls        = isset( $matches[1] ) ? array_values( array_unique( $matches[1] ) ) : array();
		$downloaded_files = array();
		$total_bytes      = 0;
		$local_css        = $css;

		foreach ( $font_urls as $font_url ) {
			$ext = pathinfo( (string) wp_parse_url( $font_url, PHP_URL_PATH ), PATHINFO_EXTENSION );
			$ext = sanitize_key( $ext );
			if ( ! in_array( $ext, array( 'woff2', 'woff', 'ttf' ), true ) ) {
				$ext = 'woff2';
			}

			$font_filename = 'font-' . md5( $font_url ) . '.' . $ext;
			$font_path     = trailingslashit( $storage['dir'] ) . $font_filename;
			$font_local    = trailingslashit( $storage['url'] ) . $font_filename;

			if ( ! file_exists( $font_path ) ) {
				$font_resp = wp_remote_get(
					$font_url,
					array(
						'timeout' => 15,
					)
				);
				if ( is_wp_error( $font_resp ) || 200 !== (int) wp_remote_retrieve_response_code( $font_resp ) ) {
					continue;
				}
				$font_body = wp_remote_retrieve_body( $font_resp );
				if ( '' === $font_body ) {
					continue;
				}
				if ( ! $fs->put_contents( $font_path, $font_body, FS_CHMOD_FILE ) ) {
					continue;
				}
			}

			$file_size          = file_exists( $font_path ) ? (int) filesize( $font_path ) : 0;
			$total_bytes       += $file_size;
			$downloaded_files[] = $font_filename;
			$local_css          = str_replace( $font_url, $font_local, $local_css );
		}

		// Enforce configured font-display strategy inside every @font-face block.
		$local_css = $this->apply_font_display( $local_css, $font_display );

		if ( ! $fs->put_contents( $css_path, $local_css, FS_CHMOD_FILE ) ) {
			return new WP_Error(
				'wpfh_lfs_css_write_failed',
				__( 'Failed to write local @font-face CSS file.', 'forgehub-local-fonts-speed' )
			);
		}

		$total_bytes += file_exists( $css_path ) ? (int) filesize( $css_path ) : 0;

		// Extract font families for readable manifest display.
		$families = array();
		if ( preg_match_all( '/font-family:\s*[\'"]?([^\'";]+)[\'"]?;/i', $local_css, $fam_matches ) ) {
			$families = array_values( array_unique( array_map( 'trim', $fam_matches[1] ) ) );
		}

		$entry = array(
			'hash'          => $cache_hash,
			'handle'        => sanitize_key( $handle ),
			'remote_url'    => esc_url_raw( $remote_url ),
			'local_css_url' => esc_url_raw( $css_url ),
			'css_file'      => $css_filename,
			'families'      => $families,
			'font_display'  => $font_display,
			'file_count'    => count( $downloaded_files ),
			'total_bytes'   => $total_bytes,
			'updated_at'    => gmdate( 'Y-m-d H:i:s' ),
		);

		$manifest[ $cache_hash ] = $entry;
		update_option( self::MANIFEST_OPTION, $manifest, false );

		return $entry;
	}

	/**
	 * Ensure every @font-face block contains the configured font-display property.
	 *
	 * @param string $css          Raw CSS content.
	 * @param string $font_display Desired font-display value.
	 * @return string
	 */
	public function apply_font_display( $css, $font_display = 'swap' ) {
		$allowed = array( 'swap', 'optional', 'fallback', 'auto', 'block' );
		if ( ! in_array( $font_display, $allowed, true ) ) {
			$font_display = 'swap';
		}

		return (string) preg_replace_callback(
			'/@font-face\s*\{([^}]*)\}/i',
			static function ( $m ) use ( $font_display ) {
				$body = $m[1];
				if ( preg_match( '/font-display\s*:\s*[^;]+;/i', $body ) ) {
					$body = preg_replace( '/font-display\s*:\s*[^;]+;/i', 'font-display: ' . $font_display . ';', $body );
				} else {
					$body = rtrim( $body ) . "\n  font-display: " . $font_display . ";\n";
				}
				return '@font-face {' . $body . '}';
			},
			$css
		);
	}

	/**
	 * Return saved local font cache manifest.
	 *
	 * @return array
	 */
	public function get_manifest() {
		$raw = get_option( self::MANIFEST_OPTION, array() );
		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * Delete all cached .woff2, .woff, .ttf, and .css files in /wp-content/uploads/wpfh-fonts/.
	 *
	 * @return int Number of deleted files.
	 */
	public function clear_cache() {
		$storage = $this->get_fonts_storage();
		$deleted = 0;

		if ( is_dir( $storage['dir'] ) ) {
			$patterns = array( '*.woff2', '*.woff', '*.ttf', '*.css' );
			foreach ( $patterns as $pattern ) {
				$files = glob( trailingslashit( $storage['dir'] ) . $pattern );
				if ( is_array( $files ) ) {
					foreach ( $files as $file ) {
						if ( is_file( $file ) ) {
							wp_delete_file( $file );
							++$deleted;
						}
					}
				}
			}
		}

		delete_option( self::MANIFEST_OPTION );
		return $deleted;
	}

	/**
	 * AJAX handler: Clear local font cache.
	 *
	 * @return void
	 */
	public function ajax_clear_font_cache() {
		check_ajax_referer( 'wpfh_lfs_pro_ajax', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'forgehub-local-fonts-speed' ) ), 403 );
		}

		$deleted = $this->clear_cache();

		wp_send_json_success(
			array(
				'deleted' => $deleted,
				'message' => sprintf(
					/* translators: %d: number of removed cached files */
					__( 'Cleared %d cached font/CSS file(s). New local copies will be generated automatically on the next page load.', 'forgehub-local-fonts-speed' ),
					(int) $deleted
				),
			)
		);
	}

	/**
	 * AJAX handler: Pre-cache a specific Google Fonts CSS URL from the admin panel.
	 *
	 * @return void
	 */
	public function ajax_precache_font_url() {
		check_ajax_referer( 'wpfh_lfs_pro_ajax', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'forgehub-local-fonts-speed' ) ), 403 );
		}

		$font_url = isset( $_POST['font_url'] ) ? esc_url_raw( wp_unslash( $_POST['font_url'] ) ) : '';
		$result   = $this->localize_google_fonts_stylesheet( $font_url, 'manual-precache', true );

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}

		$plugin = WPFH_LFS_Plugin::get_instance();
		if ( $plugin && $plugin->get_review_nudge() ) {
			$plugin->get_review_nudge()->record_success();
		}

		wp_send_json_success(
			array(
				'entry'   => $result,
				'message' => sprintf(
					/* translators: 1: font file count, 2: total size string */
					__( 'Localized %1$d WOFF2 font file(s) (%2$s) into /wp-content/uploads/wpfh-fonts/.', 'forgehub-local-fonts-speed' ),
					(int) $result['file_count'],
					size_format( (int) $result['total_bytes'] )
				),
			)
		);
	}

	/**
	 * Render Pro Local Google Fonts settings inside the main form.
	 *
	 * @return void
	 */
	public function render_pro_settings_section() {
		$pro      = WPFH_LFS_Settings::get_pro_all();
		$displays = WPFH_LFS_Settings::get_allowed_font_displays();
		?>
		<div class="wpfh-lfs-card wpfh-lfs-card-pro">
			<div class="wpfh-lfs-card-head">
				<div>
					<h2><?php esc_html_e( 'Local Google Fonts Hosting (Pro — GDPR & PageSpeed)', 'forgehub-local-fonts-speed' ); ?></h2>
					<p class="wpfh-lfs-desc">
						<?php esc_html_e( 'Automatically intercepts enqueued fonts.googleapis.com stylesheets, downloads WOFF2 files into /wp-content/uploads/wpfh-fonts/, and serves local @font-face CSS.', 'forgehub-local-fonts-speed' ); ?>
					</p>
				</div>
				<span class="wpfh-lfs-badge wpfh-lfs-badge-pro"><?php esc_html_e( 'GDPR Local', 'forgehub-local-fonts-speed' ); ?></span>
			</div>

			<div class="wpfh-lfs-toggle-list">
				<label class="wpfh-lfs-toggle-item" for="wpfh_lfs_enable_local_fonts">
					<span class="wpfh-lfs-toggle-control">
						<input
							type="checkbox"
							id="wpfh_lfs_enable_local_fonts"
							name="wpfh_lfs_pro_settings[enable_local_fonts]"
							value="1"
							<?php checked( ! empty( $pro['enable_local_fonts'] ) ); ?>
						/>
					</span>
					<span class="wpfh-lfs-toggle-text">
						<strong><?php esc_html_e( 'Host Google Fonts Locally (WOFF2)', 'forgehub-local-fonts-speed' ); ?></strong>
						<span class="wpfh-lfs-toggle-desc">
							<?php esc_html_e( 'Replaces remote fonts.googleapis.com CSS stylesheets with locally hosted @font-face stylesheets and WOFF2 files.', 'forgehub-local-fonts-speed' ); ?>
						</span>
					</span>
				</label>

				<label class="wpfh-lfs-toggle-item" for="wpfh_lfs_strip_google_hints">
					<span class="wpfh-lfs-toggle-control">
						<input
							type="checkbox"
							id="wpfh_lfs_strip_google_hints"
							name="wpfh_lfs_pro_settings[strip_google_hints]"
							value="1"
							<?php checked( ! empty( $pro['strip_google_hints'] ) ); ?>
						/>
					</span>
					<span class="wpfh-lfs-toggle-text">
						<strong><?php esc_html_e( 'Remove Google Fonts Preconnect & DNS-Prefetch Hints', 'forgehub-local-fonts-speed' ); ?></strong>
						<span class="wpfh-lfs-toggle-desc">
							<?php esc_html_e( 'Strips fonts.googleapis.com and fonts.gstatic.com resource hints so visitor browsers make zero requests to Google servers.', 'forgehub-local-fonts-speed' ); ?>
						</span>
					</span>
				</label>
			</div>

			<div class="wpfh-lfs-field-row">
				<label for="wpfh_lfs_font_display">
					<strong><?php esc_html_e( 'CSS font-display Strategy', 'forgehub-local-fonts-speed' ); ?></strong>
				</label>
				<select id="wpfh_lfs_font_display" name="wpfh_lfs_pro_settings[font_display]">
					<?php foreach ( $displays as $value => $label ) : ?>
						<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $pro['font_display'], $value ); ?>>
							<?php echo esc_html( $label ); ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
		<?php
	}

	/**
	 * Render Pro Local Font Cache Inspector & Pre-Cache panel.
	 *
	 * @return void
	 */
	public function render_pro_cache_panel() {
		$manifest    = $this->get_manifest();
		$storage     = $this->get_fonts_storage();
		$total_files = 0;
		$total_bytes = 0;

		foreach ( $manifest as $item ) {
			$total_files += isset( $item['file_count'] ) ? (int) $item['file_count'] : 0;
			$total_bytes += isset( $item['total_bytes'] ) ? (int) $item['total_bytes'] : 0;
		}
		?>
		<div class="wpfh-lfs-card wpfh-lfs-cache-card">
			<div class="wpfh-lfs-card-head">
				<div>
					<h2><?php esc_html_e( 'Local Font Cache & Pre-Cache Tool', 'forgehub-local-fonts-speed' ); ?></h2>
					<p class="wpfh-lfs-desc">
						<?php
						/* translators: %s: upload folder path */
						printf( esc_html__( 'Local storage directory: %s', 'forgehub-local-fonts-speed' ), '<code>' . esc_html( $storage['dir'] ) . '</code>' );
						?>
					</p>
				</div>
				<button type="button" class="button button-secondary" id="wpfh-lfs-clear-cache-btn">
					<?php esc_html_e( 'Clear Local Font Cache', 'forgehub-local-fonts-speed' ); ?>
				</button>
			</div>

			<div class="wpfh-lfs-stats-strip">
				<div class="wpfh-lfs-stat-box">
					<span class="wpfh-lfs-stat-label"><?php esc_html_e( 'Cached Stylesheets', 'forgehub-local-fonts-speed' ); ?></span>
					<strong class="wpfh-lfs-stat-value" id="wpfh-lfs-stat-sheets"><?php echo esc_html( (string) count( $manifest ) ); ?></strong>
				</div>
				<div class="wpfh-lfs-stat-box">
					<span class="wpfh-lfs-stat-label"><?php esc_html_e( 'Local WOFF2 Files', 'forgehub-local-fonts-speed' ); ?></span>
					<strong class="wpfh-lfs-stat-value" id="wpfh-lfs-stat-files"><?php echo esc_html( (string) $total_files ); ?></strong>
				</div>
				<div class="wpfh-lfs-stat-box">
					<span class="wpfh-lfs-stat-label"><?php esc_html_e( 'Total Disk Size', 'forgehub-local-fonts-speed' ); ?></span>
					<strong class="wpfh-lfs-stat-value" id="wpfh-lfs-stat-size"><?php echo esc_html( size_format( $total_bytes ) ); ?></strong>
				</div>
			</div>

			<div class="wpfh-lfs-precache-row">
				<label for="wpfh-lfs-precache-url" class="screen-reader-text">
					<?php esc_html_e( 'Google Fonts CSS URL', 'forgehub-local-fonts-speed' ); ?>
				</label>
				<input
					type="url"
					id="wpfh-lfs-precache-url"
					class="regular-text"
					placeholder="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap"
				/>
				<button type="button" class="button button-primary" id="wpfh-lfs-precache-btn">
					<?php esc_html_e( 'Download & Localize Now', 'forgehub-local-fonts-speed' ); ?>
				</button>
			</div>

			<div id="wpfh-lfs-cache-feedback" class="wpfh-lfs-feedback" aria-live="polite"></div>

			<?php if ( ! empty( $manifest ) ) : ?>
				<table class="widefat striped wpfh-lfs-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Font Families', 'forgehub-local-fonts-speed' ); ?></th>
							<th><?php esc_html_e( 'Handle', 'forgehub-local-fonts-speed' ); ?></th>
							<th><?php esc_html_e( 'Display', 'forgehub-local-fonts-speed' ); ?></th>
							<th><?php esc_html_e( 'WOFF2 Files', 'forgehub-local-fonts-speed' ); ?></th>
							<th><?php esc_html_e( 'Size', 'forgehub-local-fonts-speed' ); ?></th>
							<th><?php esc_html_e( 'Updated (UTC)', 'forgehub-local-fonts-speed' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $manifest as $entry ) : ?>
							<tr>
								<td>
									<strong><?php echo esc_html( ! empty( $entry['families'] ) ? implode( ', ', (array) $entry['families'] ) : __( 'Google Fonts', 'forgehub-local-fonts-speed' ) ); ?></strong>
									<div class="wpfh-lfs-muted-url"><?php echo esc_html( isset( $entry['css_file'] ) ? $entry['css_file'] : '' ); ?></div>
								</td>
								<td><code><?php echo esc_html( isset( $entry['handle'] ) ? $entry['handle'] : '' ); ?></code></td>
								<td><code><?php echo esc_html( isset( $entry['font_display'] ) ? $entry['font_display'] : 'swap' ); ?></code></td>
								<td><?php echo esc_html( (string) ( isset( $entry['file_count'] ) ? (int) $entry['file_count'] : 0 ) ); ?></td>
								<td><?php echo esc_html( size_format( isset( $entry['total_bytes'] ) ? (int) $entry['total_bytes'] : 0 ) ); ?></td>
								<td><?php echo esc_html( isset( $entry['updated_at'] ) ? $entry['updated_at'] : '' ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<p class="wpfh-lfs-empty-state">
					<?php esc_html_e( 'No local Google Fonts cached yet. Visit any frontend page using Google Fonts or paste a fonts.googleapis.com URL above to localize immediately.', 'forgehub-local-fonts-speed' ); ?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}
}
