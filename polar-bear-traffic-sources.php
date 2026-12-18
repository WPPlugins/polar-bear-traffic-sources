<?php
/**
 * Plugin Name:       Polar Bear Traffic Sources
 * Description:       See exactly where your visitors come from: AI assistants (ChatGPT, Perplexity, Gemini, Claude…), organic search, social networks, email, ads and referrals. Self-hosted, cookie-free, no third-party services.
 * Version:           1.0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Ali Behnia, Polar Bear Creative
 * Author URI:        https://polarbearcreative.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       polar-bear-traffic-sources
 *
 * @package PolarBearTrafficSources
 */

defined( 'ABSPATH' ) || exit;

define( 'PBCTST_VERSION', '1.0.1' );
define( 'PBCTST_DB_VERSION', '1' );
define( 'PBCTST_FILE', __FILE__ );
define( 'PBCTST_DIR', plugin_dir_path( __FILE__ ) );
define( 'PBCTST_URL', plugin_dir_url( __FILE__ ) );
define( 'PBCTST_AUTHOR_URL', 'https://polarbearcreative.com' );

require_once PBCTST_DIR . 'includes/class-pbctst-db.php';
require_once PBCTST_DIR . 'includes/class-pbctst-classifier.php';
require_once PBCTST_DIR . 'includes/class-pbctst-collector.php';
require_once PBCTST_DIR . 'includes/class-pbctst-stats.php';
require_once PBCTST_DIR . 'includes/class-pbctst-admin.php';

/**
 * Plugin settings merged with defaults.
 *
 * @return array
 */
function pbctst_settings() {
	/**
	 * Filters the default settings. Add-ons can register their own keys here.
	 *
	 * @param array $defaults Default settings.
	 */
	$defaults = apply_filters(
		'pbctst_default_settings',
		array(
			'exclude_logged_in' => 1,
			'track_crawlers'    => 1,
			'retention_days'    => 395,
			'custom_rules'      => '',
		)
	);
	$saved    = get_option( 'pbctst_settings', array() );
	return wp_parse_args( is_array( $saved ) ? $saved : array(), $defaults );
}

register_activation_hook( __FILE__, array( 'PBCTST_DB', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'PBCTST_DB', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'PBCTST_DB', 'maybe_upgrade' ) );
add_action( 'pbctst_daily_cleanup', array( 'PBCTST_DB', 'purge_old' ) );

PBCTST_Collector::init();
PBCTST_Stats::init();

if ( is_admin() ) {
	PBCTST_Admin::init();
}

/**
 * Fires once the plugin is loaded. Add-ons should hook in here.
 *
 * @param string $version Plugin version.
 */
do_action( 'pbctst_loaded', PBCTST_VERSION );
