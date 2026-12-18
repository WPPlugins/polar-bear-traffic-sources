<?php
/**
 * Admin screens: dashboard, settings, CSV export, privacy policy text.
 *
 * @package PolarBearTrafficSources
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin UI.
 */
class PBCTST_Admin {

	const MENU_SLUG     = 'pbctst-dashboard';
	const SETTINGS_SLUG = 'pbctst-settings';

	/**
	 * Hook suffixes of our admin pages.
	 *
	 * @var string[]
	 */
	private static $hooks = array();

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_init', array( __CLASS__, 'privacy_policy' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_pbctst_export', array( __CLASS__, 'export_csv' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PBCTST_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'admin_footer_text', array( __CLASS__, 'footer_text' ) );
	}

	/**
	 * Capability required for all plugin screens.
	 *
	 * @return string
	 */
	public static function capability() {
		/** This filter is documented in includes/class-pbctst-stats.php */
		return apply_filters( 'pbctst_capability', 'manage_options' );
	}

	/**
	 * Register admin menu pages. Add-ons can add submenus under PBCTST_Admin::MENU_SLUG.
	 */
	public static function menu() {
		$cap = self::capability();

		self::$hooks[] = add_menu_page(
			__( 'Traffic Sources', 'polar-bear-traffic-sources' ),
			__( 'Traffic Sources', 'polar-bear-traffic-sources' ),
			$cap,
			self::MENU_SLUG,
			array( __CLASS__, 'render_dashboard' ),
			'dashicons-chart-area'
		);
		self::$hooks[] = add_submenu_page( self::MENU_SLUG, __( 'Traffic Sources', 'polar-bear-traffic-sources' ), __( 'Dashboard', 'polar-bear-traffic-sources' ), $cap, self::MENU_SLUG, array( __CLASS__, 'render_dashboard' ) );
		self::$hooks[] = add_submenu_page( self::MENU_SLUG, __( 'Traffic Sources Settings', 'polar-bear-traffic-sources' ), __( 'Settings', 'polar-bear-traffic-sources' ), 'manage_options', self::SETTINGS_SLUG, array( __CLASS__, 'render_settings' ) );

		/**
		 * Fires after the plugin's admin menu is registered.
		 *
		 * @param string $parent_slug Parent menu slug for add-on submenus.
		 */
		do_action( 'pbctst_admin_menu', self::MENU_SLUG );
	}

	/**
	 * Links on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) . '">' . esc_html__( 'Dashboard', 'polar-bear-traffic-sources' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ) ) . '">' . esc_html__( 'Settings', 'polar-bear-traffic-sources' ) . '</a>'
		);
		return $links;
	}

	/**
	 * Whether the current screen is one of ours.
	 *
	 * @return bool
	 */
	private static function is_our_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		return $screen && in_array( $screen->id, self::$hooks, true );
	}

	/**
	 * Credit line in the admin footer, on this plugin's screens only.
	 *
	 * @param string $text Default footer text.
	 * @return string
	 */
	public static function footer_text( $text ) {
		if ( ! self::is_our_screen() ) {
			return $text;
		}
		return sprintf(
			/* translators: 1: plugin name, 2: link to the developer's website. */
			esc_html__( '%1$s by %2$s', 'polar-bear-traffic-sources' ),
			'<strong>' . esc_html__( 'Polar Bear Traffic Sources', 'polar-bear-traffic-sources' ) . '</strong>',
			'<a href="' . esc_url( PBCTST_AUTHOR_URL ) . '" target="_blank" rel="noopener noreferrer">Polar Bear Creative</a>'
		);
	}

	/**
	 * Enqueue dashboard assets on our screens only.
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function assets( $hook ) {
		if ( ! in_array( $hook, self::$hooks, true ) ) {
			return;
		}
		wp_enqueue_style( 'pbctst-dashboard', PBCTST_URL . 'assets/css/dashboard.css', array(), PBCTST_VERSION );
		if ( false === strpos( $hook, self::MENU_SLUG ) ) {
			return;
		}
		wp_enqueue_script( 'pbctst-charts', PBCTST_URL . 'assets/js/charts.js', array(), PBCTST_VERSION, true );
		wp_enqueue_script( 'pbctst-dashboard', PBCTST_URL . 'assets/js/dashboard.js', array( 'pbctst-charts', 'wp-i18n' ), PBCTST_VERSION, true );
		wp_set_script_translations( 'pbctst-dashboard', 'polar-bear-traffic-sources' );
		wp_localize_script(
			'pbctst-dashboard',
			'PBCTST_ADMIN',
			array(
				'statsUrl'    => esc_url_raw( rest_url( 'pbctst/v1/stats' ) ),
				'nonce'       => wp_create_nonce( 'wp_rest' ),
				'exportUrl'   => esc_url_raw( wp_nonce_url( admin_url( 'admin-post.php?action=pbctst_export' ), 'pbctst_export' ) ),
				'settingsUrl' => esc_url_raw( admin_url( 'admin.php?page=' . self::SETTINGS_SLUG ) ),
				'today'       => current_time( 'Y-m-d' ),
				'channels'    => PBCTST_Classifier::channels(),
			)
		);
	}

	/**
	 * Dashboard page shell; the UI is rendered by assets/js/dashboard.js.
	 */
	public static function render_dashboard() {
		echo '<div class="wrap pbctst-wrap"><h1 class="screen-reader-text">' . esc_html__( 'Traffic Sources', 'polar-bear-traffic-sources' ) . '</h1>';
		echo '<div id="pbctst-app" class="pbctst-app"><div class="pbctst-loading">' . esc_html__( 'Loading…', 'polar-bear-traffic-sources' ) . '</div></div></div>';
	}

	/* ---------- Settings ---------- */

	/**
	 * Register the settings option.
	 */
	public static function register_settings() {
		register_setting(
			'pbctst_settings_group',
			'pbctst_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Sanitize settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize_settings( $input ) {
		$input = is_array( $input ) ? $input : array();
		$clean = array(
			'exclude_logged_in' => empty( $input['exclude_logged_in'] ) ? 0 : 1,
			'track_crawlers'    => empty( $input['track_crawlers'] ) ? 0 : 1,
			'retention_days'    => min( 3650, max( 7, isset( $input['retention_days'] ) ? absint( $input['retention_days'] ) : 395 ) ),
			'custom_rules'      => isset( $input['custom_rules'] ) ? sanitize_textarea_field( $input['custom_rules'] ) : '',
		);

		/**
		 * Filters sanitized settings. Add-ons sanitize and add their own keys here.
		 *
		 * @param array $clean Sanitized settings.
		 * @param array $input Raw input.
		 */
		return apply_filters( 'pbctst_sanitize_settings', $clean, $input );
	}

	/**
	 * Settings page.
	 */
	public static function render_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s        = pbctst_settings();
		$channels = implode( ', ', array_keys( PBCTST_Classifier::channels() ) );
		?>
		<div class="wrap pbctst-wrap">
			<div class="pbctst-app pbctst-settings">
				<header class="pbctst-header">
					<div>
						<h1 class="pbctst-title"><?php esc_html_e( 'Settings', 'polar-bear-traffic-sources' ); ?></h1>
						<p class="pbctst-sub"><?php esc_html_e( 'Everything is stored in your own WordPress database. No external services are contacted.', 'polar-bear-traffic-sources' ); ?></p>
					</div>
					<a class="pbctst-btn" href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ); ?>">&larr; <?php esc_html_e( 'Dashboard', 'polar-bear-traffic-sources' ); ?></a>
				</header>

				<?php settings_errors(); ?>

				<form method="post" action="options.php" class="pbctst-card pbctst-form">
					<?php settings_fields( 'pbctst_settings_group' ); ?>

					<label class="pbctst-check">
						<input type="checkbox" name="pbctst_settings[exclude_logged_in]" value="1" <?php checked( $s['exclude_logged_in'], 1 ); ?>>
						<span><strong><?php esc_html_e( 'Ignore logged-in users', 'polar-bear-traffic-sources' ); ?></strong><em><?php esc_html_e( "Your own visits and your team's won't be counted.", 'polar-bear-traffic-sources' ); ?></em></span>
					</label>

					<label class="pbctst-check">
						<input type="checkbox" name="pbctst_settings[track_crawlers]" value="1" <?php checked( $s['track_crawlers'], 1 ); ?>>
						<span><strong><?php esc_html_e( 'Log AI crawlers', 'polar-bear-traffic-sources' ); ?></strong><em><?php esc_html_e( 'GPTBot, ClaudeBot, PerplexityBot, ChatGPT-User and others, recorded server-side. Requests served entirely from a page cache or CDN never reach WordPress and cannot be counted.', 'polar-bear-traffic-sources' ); ?></em></span>
					</label>

					<label class="pbctst-field">
						<strong><?php esc_html_e( 'Keep data for', 'polar-bear-traffic-sources' ); ?></strong>
						<span><input type="number" min="7" max="3650" name="pbctst_settings[retention_days]" value="<?php echo esc_attr( $s['retention_days'] ); ?>"> <?php esc_html_e( 'days', 'polar-bear-traffic-sources' ); ?></span>
					</label>

					<label class="pbctst-field">
						<strong><?php esc_html_e( 'Custom source rules', 'polar-bear-traffic-sources' ); ?></strong>
						<em>
							<?php
							printf(
								/* translators: 1: rule format, 2: list of channel keys, 3: utm_source. */
								esc_html__( 'One per line: %1$s. Channels: %2$s. These override the built-in list and also match %3$s values.', 'polar-bear-traffic-sources' ),
								'<code>domain = channel / Source name</code>',
								'<code>' . esc_html( $channels ) . '</code>',
								'<code>utm_source</code>'
							);
							?>
						</em>
						<textarea name="pbctst_settings[custom_rules]" rows="7" spellcheck="false" placeholder="newsletter.example.com = email / Weekly newsletter&#10;forum.example.org = social / Example Forum&#10;chat.newai.example = ai / NewAI"><?php echo esc_textarea( $s['custom_rules'] ); ?></textarea>
					</label>

					<?php
					/**
					 * Fires inside the settings form, before the save button.
					 * Add-on fields should use names like pbctst_settings[your_key].
					 *
					 * @param array $settings Current settings.
					 */
					do_action( 'pbctst_settings_fields', $s );
					?>

					<p><button type="submit" class="pbctst-btn pbctst-btn-primary"><?php esc_html_e( 'Save settings', 'polar-bear-traffic-sources' ); ?></button></p>
				</form>

				<div class="pbctst-card pbctst-form">
					<strong><?php esc_html_e( 'Tips for better accuracy', 'polar-bear-traffic-sources' ); ?></strong>
					<ul class="pbctst-tips">
						<li>
							<?php
							printf(
								/* translators: %s: example UTM query string. */
								esc_html__( 'Messaging apps (Telegram, WhatsApp) and many mobile apps send no referrer, so those visits look like Direct. Add UTM tags to links you share, for example %s.', 'polar-bear-traffic-sources' ),
								'<code>?utm_source=telegram&amp;utm_medium=social</code>'
							);
							?>
						</li>
						<li>
							<?php
							printf(
								/* translators: %s: utm_source=chatgpt.com */
								esc_html__( 'ChatGPT adds %s to its links, so its visits are detected even from the mobile app.', 'polar-bear-traffic-sources' ),
								'<code>utm_source=chatgpt.com</code>'
							);
							?>
						</li>
						<li><?php esc_html_e( "Google's AI Overviews and AI Mode send visitors as regular Google traffic; they are counted under Organic Search, Google.", 'polar-bear-traffic-sources' ); ?></li>
					</ul>
				</div>
			</div>
		</div>
		<?php
	}

	/* ---------- Privacy ---------- */

	/**
	 * Suggested text for the site's privacy policy (Settings > Privacy).
	 */
	public static function privacy_policy() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$content  = '<p>' . esc_html__( 'This site uses Polar Bear Traffic Sources to measure where visitors come from. When you view a page, we record the page address, the website or app that referred you, campaign tags in the link (UTM parameters), and your device type (desktop, mobile or tablet).', 'polar-bear-traffic-sources' ) . '</p>';
		$content .= '<p>' . esc_html__( 'No cookies are set. Your IP address is not stored: it is combined with your browser user agent and a key that changes every day, then turned into a one-way hash that only lets us count unique visitors per day. The data is stored on this website only and is not shared with third parties.', 'polar-bear-traffic-sources' ) . '</p>';
		wp_add_privacy_policy_content( __( 'Polar Bear Traffic Sources', 'polar-bear-traffic-sources' ), wp_kses_post( wpautop( $content, false ) ) );
	}

	/* ---------- CSV export ---------- */

	/**
	 * Stream visits in the selected range as CSV.
	 */
	public static function export_csv() {
		if ( ! current_user_can( self::capability() ) ) {
			wp_die( esc_html__( 'You are not allowed to export this data.', 'polar-bear-traffic-sources' ), 403 );
		}
		check_admin_referer( 'pbctst_export' );

		list( $from, $to ) = PBCTST_Stats::resolve_range(
			isset( $_GET['from'] ) ? sanitize_text_field( wp_unslash( $_GET['from'] ) ) : '',
			isset( $_GET['to'] ) ? sanitize_text_field( wp_unslash( $_GET['to'] ) ) : ''
		);

		global $wpdb;
		$table = PBCTST_DB::sessions();

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="traffic-sources-' . $from . '-to-' . $to . '.csv"' );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Streaming to the output buffer, not the file system.
		$out = fopen( 'php://output', 'w' );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 BOM so Excel detects the encoding.
		fwrite( $out, "\xEF\xBB\xBF" );
		fputcsv( $out, array( 'started_at', 'channel', 'source', 'referrer_host', 'landing_path', 'utm_source', 'utm_medium', 'utm_campaign', 'device', 'pageviews' ) );

		$offset = 0;
		do {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table export.
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT started_at, channel, source, referrer_host, landing_path, utm_source, utm_medium, utm_campaign, device, pageviews FROM %i WHERE started_at BETWEEN %s AND %s ORDER BY id LIMIT %d OFFSET %d', $table, $from . ' 00:00:00', $to . ' 23:59:59', 2000, $offset ), ARRAY_N );
			foreach ( (array) $rows as $r ) {
				// Neutralise spreadsheet formulas in visitor-supplied values.
				fputcsv(
					$out,
					array_map(
						function ( $v ) {
							return preg_match( '/^[=+\-@\t\r]/', (string) $v ) ? "'" . $v : $v;
						},
						$r
					)
				);
			}
			$offset += 2000;
			$fetched = is_array( $rows ) ? count( $rows ) : 0;
		} while ( 2000 === $fetched );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Closing the output stream.
		fclose( $out );
		exit;
	}
}
