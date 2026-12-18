<?php
/**
 * Collects visits (via a tiny JS beacon, so it works behind page caches)
 * and AI crawler hits (server side, crawlers do not run JavaScript).
 *
 * @package PolarBearTrafficSources
 */

defined( 'ABSPATH' ) || exit;

/**
 * Visit and crawler collector.
 */
class PBCTST_Collector {

	const SESSION_TIMEOUT = 1800; // 30 minutes, same as the tracker script.

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_action( 'template_redirect', array( __CLASS__, 'log_crawler' ), 1 );
	}

	/**
	 * Load the tracker script on the front end.
	 */
	public static function enqueue() {
		if ( is_preview() || is_customize_preview() ) {
			return;
		}
		if ( pbctst_settings()['exclude_logged_in'] && is_user_logged_in() ) {
			return;
		}
		wp_enqueue_script( 'pbctst-tracker', PBCTST_URL . 'assets/js/tracker.js', array(), PBCTST_VERSION, true );
		wp_localize_script( 'pbctst-tracker', 'PBCTST_CFG', array( 'endpoint' => esc_url_raw( rest_url( 'pbctst/v1/hit' ) ) ) );
	}

	/**
	 * Register the public beacon endpoint.
	 */
	public static function routes() {
		register_rest_route(
			'pbctst/v1',
			'/hit',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'hit' ),
				// Public by design: anonymous visitors report their own pageview. Input is validated in the callback.
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Empty 204 response.
	 *
	 * @return WP_REST_Response
	 */
	private static function done() {
		$res = new WP_REST_Response( null, 204 );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	/**
	 * Current user agent, sanitized.
	 *
	 * @return string
	 */
	private static function user_agent() {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return '';
		}
		return substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ), 0, 512 );
	}

	/**
	 * Best-effort client IP. Only used inside a one-way hash, never stored.
	 *
	 * @return string
	 */
	private static function client_ip() {
		foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ) as $key ) {
			if ( ! empty( $_SERVER[ $key ] ) ) {
				$parts = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) );
				$ip    = trim( $parts[0] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}
		return '';
	}

	/**
	 * Clean a URL path for storage: decoded (readable non-Latin slugs), no query string.
	 *
	 * @param string|null $path URL path.
	 * @return string
	 */
	public static function clean_path( $path ) {
		$path = rawurldecode( (string) $path );
		$path = sanitize_text_field( $path );
		$path = '' === $path ? '/' : $path;
		return function_exists( 'mb_substr' ) ? mb_substr( $path, 0, 250 ) : substr( $path, 0, 250 );
	}

	/**
	 * Anonymous daily visitor ID: hash of IP + user agent + a salt that changes
	 * every day. No cookies, raw IPs are never stored and visitors cannot be
	 * followed across days.
	 *
	 * @param string $day Y-m-d.
	 * @return string
	 */
	private static function visitor_hash( $day ) {
		return md5( wp_salt( 'nonce' ) . '|' . $day . '|' . self::client_ip() . '|' . self::user_agent() );
	}

	/**
	 * Beacon endpoint callback.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response
	 */
	public static function hit( WP_REST_Request $req ) {
		$data = json_decode( $req->get_body(), true );
		if ( ! is_array( $data ) || empty( $data['sid'] ) || empty( $data['url'] ) || ! is_string( $data['sid'] ) || ! is_string( $data['url'] ) ) {
			return self::done();
		}

		$ua = self::user_agent();
		if ( PBCTST_Classifier::is_bot( $ua ) ) {
			return self::done();
		}
		// REST requests ignore login cookies without a nonce, so check the cookie directly.
		if ( pbctst_settings()['exclude_logged_in'] && wp_validate_auth_cookie( '', 'logged_in' ) ) {
			return self::done();
		}

		$sid = $data['sid'];
		if ( ! preg_match( '/^[A-Za-z0-9]{8,32}$/', $sid ) ) {
			return self::done();
		}

		$url = esc_url_raw( substr( $data['url'], 0, 2048 ) );
		// Not esc_url_raw(): app referrers such as "android-app://com.google.android.gm" must keep their scheme. Only the host is stored.
		$referrer  = isset( $data['ref'] ) && is_string( $data['ref'] ) ? sanitize_text_field( substr( $data['ref'], 0, 2048 ) ) : '';
		$site_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		$page_host = (string) wp_parse_url( $url, PHP_URL_HOST );
		if ( '' === $url || PBCTST_Classifier::normalize_host( $page_host ) !== PBCTST_Classifier::normalize_host( $site_host ) ) {
			return self::done(); // Ignore beacons for other sites.
		}

		/**
		 * Filters whether this pageview should be recorded.
		 *
		 * @param bool  $track Whether to track.
		 * @param array $data  Beacon payload (sid, url, ref).
		 */
		if ( ! apply_filters( 'pbctst_should_track', true, $data ) ) {
			return self::done();
		}

		$path = self::clean_path( wp_parse_url( $url, PHP_URL_PATH ) );

		global $wpdb;
		$sessions = PBCTST_DB::sessions();
		$now      = current_time( 'mysql' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table, per-request lookup.
		$session = $wpdb->get_row( $wpdb->prepare( 'SELECT id, last_seen FROM %i WHERE session_key = %s', $sessions, $sid ) );

		if ( $session && ( strtotime( $now ) - strtotime( $session->last_seen ) ) < self::SESSION_TIMEOUT * 2 ) {
			$session_id = (int) $session->id;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table counter.
			$wpdb->query( $wpdb->prepare( 'UPDATE %i SET pageviews = pageviews + 1, last_seen = %s WHERE id = %d', $sessions, $now, $session_id ) );
		} else {
			if ( $session ) {
				$sid = substr( $sid, 0, 24 ) . wp_generate_password( 8, false ); // Stale key reused: start fresh.
			}
			$c   = PBCTST_Classifier::classify( $referrer, $url, $site_host );
			$row = array(
				'session_key'   => $sid,
				'visitor_hash'  => self::visitor_hash( substr( $now, 0, 10 ) ),
				'started_at'    => $now,
				'last_seen'     => $now,
				'channel'       => sanitize_key( $c['channel'] ),
				'source'        => sanitize_text_field( $c['source'] ),
				'referrer_host' => sanitize_text_field( $c['referrer_host'] ),
				'landing_path'  => $path,
				'utm_source'    => sanitize_text_field( $c['utm_source'] ),
				'utm_medium'    => sanitize_text_field( $c['utm_medium'] ),
				'utm_campaign'  => sanitize_text_field( $c['utm_campaign'] ),
				'device'        => PBCTST_Classifier::device( $ua, isset( $data['tp'] ) ? (int) $data['tp'] : 0 ),
				'pageviews'     => 1,
			);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table insert.
			$wpdb->insert( $sessions, $row );
			$session_id = (int) $wpdb->insert_id;
			if ( ! $session_id ) {
				return self::done();
			}

			/**
			 * Fires when a new visit (session) is recorded.
			 * The session key is also available in the browser as sessionStorage "pbctst_sid"
			 * and via the "pbctst:session" DOM event, so add-ons can link a visit to
			 * a later action (for example a checkout).
			 *
			 * @param int   $session_id Session row ID.
			 * @param array $row        Stored session data.
			 */
			do_action( 'pbctst_session_started', $session_id, $row );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- Custom table insert.
		$wpdb->insert(
			PBCTST_DB::pageviews(),
			array(
				'session_id' => $session_id,
				'viewed_at'  => $now,
				'path'       => $path,
			)
		);

		/**
		 * Fires after a pageview is recorded.
		 *
		 * @param int    $session_id Session row ID.
		 * @param string $path       Page path.
		 */
		do_action( 'pbctst_pageview', $session_id, $path );

		return self::done();
	}

	/**
	 * Find a session by the key the browser holds.
	 *
	 * @param string $session_key Session key (sessionStorage "pbctst_sid").
	 * @return array|null Session row.
	 */
	public static function get_session( $session_key ) {
		if ( ! is_string( $session_key ) || ! preg_match( '/^[A-Za-z0-9]{8,32}$/', $session_key ) ) {
			return null;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table lookup.
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE session_key = %s', PBCTST_DB::sessions(), $session_key ), ARRAY_A );
		return $row ? $row : null;
	}

	/**
	 * Record AI crawler requests (crawlers don't run JavaScript).
	 */
	public static function log_crawler() {
		if ( ! pbctst_settings()['track_crawlers'] || is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
			return;
		}
		$match = PBCTST_Classifier::match_crawler( self::user_agent() );
		if ( ! $match ) {
			return;
		}
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '/';
		$path = self::clean_path( wp_parse_url( $uri, PHP_URL_PATH ) );

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table upsert.
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (day, bot, operator, kind, path, path_hash, hits) VALUES (%s, %s, %s, %s, %s, %s, 1) ON DUPLICATE KEY UPDATE hits = hits + 1',
				PBCTST_DB::crawlers(),
				current_time( 'Y-m-d' ),
				substr( sanitize_text_field( $match[0] ), 0, 40 ),
				substr( sanitize_text_field( $match[1] ), 0, 40 ),
				sanitize_key( $match[2] ),
				$path,
				md5( $path )
			)
		);
	}
}
