<?php

namespace WPDRMS\ASL\Maintenance;

use WPDRMS\ASL\Analytics\ORM\AnalyticsOptions;
use WPDRMS\ASL\Cache\FileHybridCache;
use WPDRMS\ASL\Cache\ORM\CacheOptions;
use WPDRMS\ASL\Cache\ResultsCacheService;
use WPDRMS\ASL\Statistics\ORM\StatisticsOptions;
use WPDRMS\ASL\Statistics\StatisticsService;

if ( !defined('ABSPATH') ) {
	die("You can't access this file directly.");
}

/**
 * What the plugin stores under the same names as Ajax Search Pro: the analytics, cache and statistics settings, the
 * results cache and the recorded searches. An upgrade to Pro takes them over, so Reset and Wipe leave them alone
 * while Pro is installed, active or not.
 */
class SharedData {
	private const OPTIONS = array(
		'asp_analytics_options',
		'asp_search_cache_options',
		'asp_search_statistics',
	);

	private const CRON_HOOKS = array(
		'asp/cache/retention',
		'asp/statistics/retention',
	);

	/**
	 * Deletes the settings, the defaults apply from here on
	 */
	public static function removeSettings(): void {
		if ( self::usedByPro() ) {
			return;
		}
		foreach ( self::OPTIONS as $option ) {
			delete_site_option($option);
		}
		AnalyticsOptions::instance()->load();
		CacheOptions::instance()->load();
		StatisticsOptions::instance()->load();
	}

	/**
	 * Deletes the results cache and the recorded searches
	 */
	public static function removeData(): void {
		if ( self::usedByPro() ) {
			return;
		}
		// The table and the files: the files stay behind when the cache type was changed to the database later
		( new FileHybridCache(wd_asl()->cache_path, ResultsCacheService::RESULTS_CACHE_DIR) )->destroy();
		StatisticsService::instance()->dropTables();
		foreach ( self::CRON_HOOKS as $hook ) {
			wp_clear_scheduled_hook($hook);
		}
	}

	private static function usedByPro(): bool {
		if ( defined('ASP_PATH') ) {
			return true;
		}
		// Not loaded in a REST request
		if ( !function_exists('get_plugins') ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( array_keys(get_plugins()) as $file ) {
			// The folder may have another name
			if ( basename( (string) $file) === 'ajax-search-pro.php' ) {
				return true;
			}
		}
		return false;
	}
}
