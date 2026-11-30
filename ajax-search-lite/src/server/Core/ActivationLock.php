<?php

namespace WPDRMS\ASL\Core;

if ( !defined('ABSPATH') ) {
	die("You can't access this file directly.");
}

/**
 * One request runs an update's activation (#176, Ajax Search Pro's #778).
 *
 * WD_ASL_Init::safety_check() runs on every request: it reads asl_version and runs activate(), which
 * writes the new version only at its end. Without a lock, every request in an update's first moments
 * ran the whole activation at once. That is cheap while no table changes, but a release that alters the
 * statistics table would have each of those requests run its own ALTER on a possibly large table.
 *
 * A MySQL named lock, because it is atomic, covers every web server on the database, and goes away with
 * the connection if the request dies (a persistent connection keeps it until the worker recycles).
 * add_option() can't do this: it upserts, so both requests would "win".
 *
 * The activation hook needs no lock: it runs before WordPress adds the plugin to the active plugins, so
 * no other request runs this plugin then.
 */
final class ActivationLock {
	/**
	 * Whether this request holds the lock.
	 *
	 * @var bool
	 */
	private static bool $held = false;

	/**
	 * Whether this request may go through the version gate. An ordinary request reads the version it
	 * reads anyway and takes no lock. False means another request is running the activation now.
	 */
	public static function claim(): bool {
		if ( !self::updatePending() ) {
			return true;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$acquired = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', self::name()));
		if ( $acquired === '0' ) {
			return false;
		}
		// NULL: the server or a proxy in front of it refused the lock. An update must still run, so
		// this request runs it unlocked, as every version before this did.
		self::$held = $acquired === '1';

		// The version was read before the lock: another request may have finished in between.
		self::forgetCachedVersion();
		if ( !self::updatePending() ) {
			self::release();
		}
		return true;
	}

	public static function release(): void {
		if ( !self::$held ) {
			return;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query($wpdb->prepare('SELECT RELEASE_LOCK(%s)', self::name()));
		self::$held = false;
	}

	/**
	 * A lock's name is server-wide, and MySQL allows 64 characters. The plugin's tables use the base
	 * prefix, so one lock covers every site of a network.
	 */
	public static function name(): string {
		global $wpdb;
		return 'asl_activation_' . md5(DB_NAME . $wpdb->base_prefix);
	}

	private static function updatePending(): bool {
		return intval(get_option('asl_version', 0)) !== ASL_CURRENT_VERSION;
	}

	private static function forgetCachedVersion(): void {
		wp_cache_delete('alloptions', 'options');
		wp_cache_delete('notoptions', 'options');
		wp_cache_delete('asl_version', 'options');
	}
}
