<?php
/**
 * Database schema, upgrades and data retention.
 *
 * @package PolarBearTrafficSources
 */

defined( 'ABSPATH' ) || exit;

/**
 * Database helper.
 */
class PBCTST_DB {

	/**
	 * Sessions table name.
	 *
	 * @return string
	 */
	public static function sessions() {
		global $wpdb;
		return $wpdb->prefix . 'pbctst_sessions';
	}

	/**
	 * Pageviews table name.
	 *
	 * @return string
	 */
	public static function pageviews() {
		global $wpdb;
		return $wpdb->prefix . 'pbctst_pageviews';
	}

	/**
	 * Crawler hits table name.
	 *
	 * @return string
	 */
	public static function crawlers() {
		global $wpdb;
		return $wpdb->prefix . 'pbctst_crawlers';
	}

	/**
	 * Activation: create tables and schedule cleanup.
	 */
	public static function activate() {
		self::install();
		if ( ! wp_next_scheduled( 'pbctst_daily_cleanup' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'pbctst_daily_cleanup' );
		}
	}

	/**
	 * Deactivation: stop scheduled cleanup. Data is kept until uninstall.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'pbctst_daily_cleanup' );
	}

	/**
	 * Run the installer when the schema version changes.
	 */
	public static function maybe_upgrade() {
		if ( get_option( 'pbctst_db_version' ) !== PBCTST_DB_VERSION ) {
			self::install();
		}
	}

	/**
	 * Create or update tables. Times are stored in the site's timezone so that
	 * "today" and daily grouping match what the site owner expects.
	 */
	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset  = $wpdb->get_charset_collate();
		$sessions = self::sessions();
		$views    = self::pageviews();
		$crawlers = self::crawlers();

		dbDelta(
			"CREATE TABLE {$sessions} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  session_key varchar(32) NOT NULL,
  visitor_hash char(32) NOT NULL,
  started_at datetime NOT NULL,
  last_seen datetime NOT NULL,
  channel varchar(16) NOT NULL,
  source varchar(64) NOT NULL DEFAULT '',
  referrer_host varchar(191) NOT NULL DEFAULT '',
  landing_path varchar(255) NOT NULL DEFAULT '',
  utm_source varchar(100) NOT NULL DEFAULT '',
  utm_medium varchar(100) NOT NULL DEFAULT '',
  utm_campaign varchar(150) NOT NULL DEFAULT '',
  device varchar(10) NOT NULL DEFAULT '',
  pageviews int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY  (id),
  UNIQUE KEY session_key (session_key),
  KEY started_at (started_at),
  KEY channel_started (channel,started_at)
) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$views} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  session_id bigint(20) unsigned NOT NULL,
  viewed_at datetime NOT NULL,
  path varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY  (id),
  KEY viewed_at (viewed_at),
  KEY session_id (session_id)
) {$charset};"
		);

		dbDelta(
			"CREATE TABLE {$crawlers} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  day date NOT NULL,
  bot varchar(40) NOT NULL,
  operator varchar(40) NOT NULL DEFAULT '',
  kind varchar(12) NOT NULL DEFAULT '',
  path varchar(255) NOT NULL DEFAULT '',
  path_hash char(32) NOT NULL,
  hits int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (id),
  UNIQUE KEY day_bot_path (day,bot,path_hash),
  KEY day (day)
) {$charset};"
		);

		update_option( 'pbctst_db_version', PBCTST_DB_VERSION, false );

		/**
		 * Fires after the plugin tables are created or updated.
		 */
		do_action( 'pbctst_installed' );
	}

	/**
	 * Delete data older than the retention window. Runs daily via WP-Cron.
	 */
	public static function purge_old() {
		global $wpdb;
		$days = max( 7, (int) pbctst_settings()['retention_days'] );
		$cut  = wp_date( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );

		$tables = array(
			array( self::pageviews(), 'viewed_at' ),
			array( self::sessions(), 'started_at' ),
			array( self::crawlers(), 'day' ),
		);
		foreach ( $tables as $t ) {
			// Delete in batches to avoid long table locks on busy sites.
			do {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Custom table maintenance.
				$deleted = $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE %i < %s LIMIT 5000', $t[0], $t[1], $cut ) );
			} while ( $deleted >= 5000 );
		}
	}
}
