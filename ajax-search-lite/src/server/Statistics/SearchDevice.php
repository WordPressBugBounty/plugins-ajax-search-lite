<?php

namespace WPDRMS\ASL\Statistics;

/**
 * The kind of device a search runs on, as the statistics store it: 1 desktop, 2 tablet, 3 phone.
 */
class SearchDevice {
	private const DESKTOP = 1;
	private const TABLET  = 2;
	private const PHONE   = 3;

	/**
	 * @param mixed $device A device name ("phone" and Ajax Search Pro's "mobile" are the same) or its number
	 * @return int|null null when it is neither
	 */
	private static function parse( $device ): ?int {
		if ( is_int($device) || ( is_string($device) && is_numeric($device) ) ) {
			return max(self::DESKTOP, min(self::PHONE, (int) $device));
		}
		$names = array(
			'desktop' => self::DESKTOP,
			'tablet'  => self::TABLET,
			'phone'   => self::PHONE,
			'mobile'  => self::PHONE,
		);
		return is_string($device) ? ( $names[ $device ] ?? null ) : null;
	}

	/**
	 * The device of a search the browser reports, a desktop when the report does not tell
	 *
	 * @param mixed $device
	 */
	public static function fromReport( $device ): int {
		return self::parse($device) ?? self::DESKTOP;
	}

	/**
	 * The device of a search in the current request: what is set for the search, else what the live search's
	 * script says, else what the user agent tells.
	 *
	 * @param mixed $device The device set for the search, usually none
	 */
	public static function fromRequest( $device = null ): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput -- parse() only knows a few names
		return self::parse($device) ?? self::parse($_POST['asl_device'] ?? null) ?? self::fromUserAgent();
	}

	/**
	 * Tells phones from tablets, which wp_is_mobile() does not. An iPad on iPadOS 13 or later presents itself as a Mac,
	 * so it is a desktop here.
	 */
	private static function fromUserAgent(): int {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- only looked at
		$user_agent = isset($_SERVER['HTTP_USER_AGENT']) && is_string($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '';
		// Before the tablets: Opera Mini names Android without "Mobile"
		if ( preg_match('/iPhone|iPod|BlackBerry|Opera Mini|Opera Mobi/i', $user_agent) === 1 ) {
			return self::PHONE;
		}
		// "Tablet PC" is a Windows feature that old browsers on desktops name too
		if ( preg_match('/iPad|Tablet(?! PC)|Kindle|Silk\/|Android(?!.*Mobile)/i', $user_agent) === 1 ) {
			return self::TABLET;
		}
		return stripos($user_agent, 'Mobile') !== false ? self::PHONE : self::DESKTOP;
	}
}
