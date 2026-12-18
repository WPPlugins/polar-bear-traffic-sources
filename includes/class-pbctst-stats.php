<?php
/**
 * Aggregated reports for the dashboard (admin-only REST endpoint).
 *
 * @package PolarBearTrafficSources
 */

defined( 'ABSPATH' ) || exit;

/**
 * Report builder.
 */
class PBCTST_Stats {

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Register the stats endpoint.
	 */
	public static function routes() {
		register_rest_route(
			'pbctst/v1',
			'/stats',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'endpoint' ),
				'permission_callback' => array( __CLASS__, 'can_view' ),
				'args'                => array(
					'from' => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'to'   => array(
						'type'              => 'string',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Who may see the reports.
	 *
	 * @return bool
	 */
	public static function can_view() {
		/**
		 * Filters the capability required to view reports.
		 *
		 * @param string $capability Capability. Default manage_options.
		 */
		return current_user_can( apply_filters( 'pbctst_capability', 'manage_options' ) );
	}

	/**
	 * Validate a Y-m-d date.
	 *
	 * @param mixed  $value    Input.
	 * @param string $fallback Fallback date.
	 * @return string
	 */
	public static function date_arg( $value, $fallback ) {
		$value = is_string( $value ) ? $value : '';
		$d     = DateTime::createFromFormat( '!Y-m-d', $value );
		return ( $d && $d->format( 'Y-m-d' ) === $value ) ? $value : $fallback;
	}

	/**
	 * Normalise a date range (ordered, not in the future, at most ~13 months).
	 *
	 * @param mixed $from From date.
	 * @param mixed $to   To date.
	 * @return array array( from, to )
	 */
	public static function resolve_range( $from, $to ) {
		$today = current_time( 'Y-m-d' );
		$from  = self::date_arg( $from, $today );
		$to    = self::date_arg( $to, $from );
		if ( $to < $from ) {
			list( $from, $to ) = array( $to, $from );
		}
		if ( $to > $today ) {
			$to = $today;
		}
		$min = gmdate( 'Y-m-d', strtotime( $to . ' -400 days' ) );
		if ( $from < $min ) {
			$from = $min;
		}
		if ( $from > $to ) {
			$from = $to;
		}
		return array( $from, $to );
	}

	/**
	 * Stats endpoint callback.
	 *
	 * @param WP_REST_Request $req Request.
	 * @return WP_REST_Response
	 */
	public static function endpoint( WP_REST_Request $req ) {
		list( $from, $to ) = self::resolve_range( $req->get_param( 'from' ), $req->get_param( 'to' ) );

		/**
		 * Filters the report sent to the dashboard. Add-ons can append data here
		 * and render it by listening to the "pbctst:rendered" DOM event.
		 *
		 * @param array  $report Report data.
		 * @param string $from   Range start (Y-m-d).
		 * @param string $to     Range end (Y-m-d).
		 */
		$report = apply_filters( 'pbctst_report', self::report( $from, $to ), $from, $to );

		$res = new WP_REST_Response( $report );
		$res->header( 'Cache-Control', 'no-store' );
		return $res;
	}

	/**
	 * Build the full report for a date range.
	 *
	 * @param string $from Y-m-d.
	 * @param string $to   Y-m-d.
	 * @return array
	 */
	public static function report( $from, $to ) {
		global $wpdb;
		$s      = PBCTST_DB::sessions();
		$c      = PBCTST_DB::crawlers();
		$hourly = ( $from === $to );
		$len    = $hourly ? 13 : 10; // Group by the first 13 characters (hour) or 10 (day) of the datetime.
		$start  = $from . ' 00:00:00';
		$end    = $to . ' 23:59:59';

		// Bucket keys.
		$days = array();
		$last = strtotime( $to );
		for ( $t = strtotime( $from ); $t <= $last; $t += DAY_IN_SECONDS ) {
			$days[] = gmdate( 'Y-m-d', $t );
		}
		$buckets = array();
		if ( $hourly ) {
			for ( $h = 0; $h < 24; $h++ ) {
				$buckets[] = $from . ' ' . str_pad( (string) $h, 2, '0', STR_PAD_LEFT );
			}
		} else {
			$buckets = $days;
		}
		$index = array_flip( $buckets );
		$zeros = array_fill( 0, count( $buckets ), 0 );

		// Previous period of the same length, for deltas.
		$prev_to   = gmdate( 'Y-m-d', strtotime( $from . ' -1 day' ) );
		$prev_from = gmdate( 'Y-m-d', strtotime( $from . ' -' . count( $days ) . ' days' ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
		$cur = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS sessions,
				COUNT(DISTINCT visitor_hash) AS visitors,
				COALESCE(SUM(pageviews), 0) AS pageviews,
				COALESCE(SUM(channel = 'ai'), 0) AS ai
			FROM %i WHERE started_at BETWEEN %s AND %s",
				$s,
				$start,
				$end
			),
			ARRAY_A
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
		$prev = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS sessions,
				COUNT(DISTINCT visitor_hash) AS visitors,
				COALESCE(SUM(pageviews), 0) AS pageviews,
				COALESCE(SUM(channel = 'ai'), 0) AS ai
			FROM %i WHERE started_at BETWEEN %s AND %s",
				$s,
				$prev_from . ' 00:00:00',
				$prev_to . ' 23:59:59'
			),
			ARRAY_A
		);

		// Time series: totals.
		$series = array(
			'visitors'  => $zeros,
			'sessions'  => $zeros,
			'pageviews' => $zeros,
			'ai'        => $zeros,
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
		$rows = (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT LEFT(started_at, %d) AS b, COUNT(*) AS s, COUNT(DISTINCT visitor_hash) AS v, SUM(pageviews) AS p, SUM(channel = 'ai') AS a
			FROM %i WHERE started_at BETWEEN %s AND %s GROUP BY b",
				$len,
				$s,
				$start,
				$end
			),
			ARRAY_A
		);
		foreach ( $rows as $r ) {
			if ( isset( $index[ $r['b'] ] ) ) {
				$i                         = $index[ $r['b'] ];
				$series['sessions'][ $i ]  = (int) $r['s'];
				$series['visitors'][ $i ]  = (int) $r['v'];
				$series['pageviews'][ $i ] = (int) $r['p'];
				$series['ai'][ $i ]        = (int) $r['a'];
			}
		}

		// Time series: per channel.
		$channel_series = array();
		foreach ( array_keys( PBCTST_Classifier::channels() ) as $key ) {
			$channel_series[ $key ] = $zeros;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT LEFT(started_at, %d) AS b, channel, COUNT(*) AS n FROM %i WHERE started_at BETWEEN %s AND %s GROUP BY b, channel', $len, $s, $start, $end ), ARRAY_A );
		foreach ( $rows as $r ) {
			if ( isset( $index[ $r['b'] ], $channel_series[ $r['channel'] ] ) ) {
				$channel_series[ $r['channel'] ][ $index[ $r['b'] ] ] = (int) $r['n'];
			}
		}

		// Time series: per AI assistant (top 6).
		$ai_series = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT LEFT(started_at, %d) AS b, source, COUNT(*) AS n FROM %i WHERE started_at BETWEEN %s AND %s AND channel = 'ai' GROUP BY b, source", $len, $s, $start, $end ), ARRAY_A );
		foreach ( $rows as $r ) {
			if ( ! isset( $ai_series[ $r['source'] ] ) ) {
				$ai_series[ $r['source'] ] = $zeros;
			}
			if ( isset( $index[ $r['b'] ] ) ) {
				$ai_series[ $r['source'] ][ $index[ $r['b'] ] ] = (int) $r['n'];
			}
		}
		uasort(
			$ai_series,
			function ( $a, $b ) {
				return array_sum( $b ) - array_sum( $a );
			}
		);
		$ai_series = array_slice( $ai_series, 0, 6, true );

		// Channel totals.
		$by_key = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT channel, COUNT(*) AS sessions, COUNT(DISTINCT visitor_hash) AS visitors, SUM(pageviews) AS pageviews FROM %i WHERE started_at BETWEEN %s AND %s GROUP BY channel', $s, $start, $end ), ARRAY_A ) as $r ) {
			$by_key[ $r['channel'] ] = $r;
		}
		$channels = array();
		foreach ( PBCTST_Classifier::channels() as $key => $label ) {
			$channels[] = array(
				'key'       => $key,
				'label'     => $label,
				'sessions'  => isset( $by_key[ $key ] ) ? (int) $by_key[ $key ]['sessions'] : 0,
				'visitors'  => isset( $by_key[ $key ] ) ? (int) $by_key[ $key ]['visitors'] : 0,
				'pageviews' => isset( $by_key[ $key ] ) ? (int) $by_key[ $key ]['pageviews'] : 0,
			);
		}

		// Sources within each channel.
		$sources = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT channel, source, COUNT(*) AS sessions, COUNT(DISTINCT visitor_hash) AS visitors FROM %i WHERE started_at BETWEEN %s AND %s AND channel <> 'direct' GROUP BY channel, source ORDER BY sessions DESC", $s, $start, $end ), ARRAY_A );
		foreach ( $rows as $r ) {
			if ( ! isset( $sources[ $r['channel'] ] ) ) {
				$sources[ $r['channel'] ] = array();
			}
			if ( count( $sources[ $r['channel'] ] ) < 25 ) {
				$sources[ $r['channel'] ][] = array(
					'name'     => '' !== $r['source'] ? $r['source'] : __( '(not set)', 'polar-bear-traffic-sources' ),
					'sessions' => (int) $r['sessions'],
					'visitors' => (int) $r['visitors'],
				);
			}
		}

		// Devices.
		$devices = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT device, COUNT(*) AS n FROM %i WHERE started_at BETWEEN %s AND %s GROUP BY device ORDER BY n DESC', $s, $start, $end ), ARRAY_A ) as $r ) {
			$devices[] = array(
				'name'     => '' !== $r['device'] ? $r['device'] : 'unknown',
				'sessions' => (int) $r['n'],
			);
		}

		// Landing pages: overall and per channel.
		$pages = array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
		$pages['all'] = self::ints( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT landing_path AS path, COUNT(*) AS sessions FROM %i WHERE started_at BETWEEN %s AND %s GROUP BY landing_path ORDER BY sessions DESC LIMIT 10', $s, $start, $end ), ARRAY_A ), array( 'sessions' ) );
		foreach ( $channels as $ch ) {
			if ( $ch['sessions'] > 0 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
				$pages[ $ch['key'] ] = self::ints( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT landing_path AS path, COUNT(*) AS sessions FROM %i WHERE started_at BETWEEN %s AND %s AND channel = %s GROUP BY landing_path ORDER BY sessions DESC LIMIT 10', $s, $start, $end, $ch['key'] ), ARRAY_A ), array( 'sessions' ) );
			}
		}

		// Campaigns (utm_campaign).
		$campaigns = self::ints(
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
			(array) $wpdb->get_results( $wpdb->prepare( "SELECT utm_campaign AS name, utm_source AS source, utm_medium AS medium, COUNT(*) AS sessions FROM %i WHERE started_at BETWEEN %s AND %s AND utm_campaign <> '' GROUP BY utm_campaign, utm_source, utm_medium ORDER BY sessions DESC LIMIT 10", $s, $start, $end ), ARRAY_A ),
			array( 'sessions' )
		);

		// Crawlers (daily granularity).
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
		$bots    = self::ints( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT bot, operator, kind, SUM(hits) AS hits, COUNT(DISTINCT path_hash) AS pages FROM %i WHERE day BETWEEN %s AND %s GROUP BY bot, operator, kind ORDER BY hits DESC', $c, $from, $to ), ARRAY_A ), array( 'hits', 'pages' ) );
		$cindex  = array_flip( $days );
		$czeros  = array_fill( 0, count( $days ), 0 );
		$cseries = array(
			'user'     => $czeros,
			'search'   => $czeros,
			'training' => $czeros,
			'engine'   => $czeros,
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT day, kind, SUM(hits) AS n FROM %i WHERE day BETWEEN %s AND %s GROUP BY day, kind', $c, $from, $to ), ARRAY_A ) as $r ) {
			if ( isset( $cseries[ $r['kind'] ], $cindex[ $r['day'] ] ) ) {
				$cseries[ $r['kind'] ][ $cindex[ $r['day'] ] ] = (int) $r['n'];
			}
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom tables, live report.
		$cpages = self::ints( (array) $wpdb->get_results( $wpdb->prepare( "SELECT path, SUM(hits) AS hits, COUNT(DISTINCT bot) AS bots FROM %i WHERE day BETWEEN %s AND %s AND kind <> 'engine' GROUP BY path_hash, path ORDER BY hits DESC LIMIT 10", $c, $from, $to ), ARRAY_A ), array( 'hits', 'bots' ) );

		$num = function ( $row ) {
			return array(
				'visitors'  => (int) ( isset( $row['visitors'] ) ? $row['visitors'] : 0 ),
				'sessions'  => (int) ( isset( $row['sessions'] ) ? $row['sessions'] : 0 ),
				'pageviews' => (int) ( isset( $row['pageviews'] ) ? $row['pageviews'] : 0 ),
				'ai'        => (int) ( isset( $row['ai'] ) ? $row['ai'] : 0 ),
			);
		};

		return array(
			'range'     => array(
				'from'      => $from,
				'to'        => $to,
				'hourly'    => $hourly,
				'buckets'   => $buckets,
				'prev_from' => $prev_from,
				'prev_to'   => $prev_to,
			),
			'totals'    => $num( $cur ),
			'previous'  => $num( $prev ),
			'series'    => array_merge(
				$series,
				array(
					'channels'   => $channel_series,
					'ai_sources' => (object) $ai_series,
				)
			),
			'channels'  => $channels,
			'sources'   => (object) $sources,
			'devices'   => $devices,
			'pages'     => $pages,
			'campaigns' => $campaigns,
			'crawlers'  => array(
				'bots'   => $bots,
				'days'   => $days,
				'series' => $cseries,
				'pages'  => $cpages,
			),
		);
	}

	/**
	 * Cast selected columns to integers.
	 *
	 * @param array $rows Rows.
	 * @param array $keys Column names.
	 * @return array
	 */
	private static function ints( $rows, $keys ) {
		foreach ( $rows as $i => $r ) {
			foreach ( $keys as $k ) {
				$rows[ $i ][ $k ] = (int) $r[ $k ];
			}
		}
		return $rows;
	}
}
