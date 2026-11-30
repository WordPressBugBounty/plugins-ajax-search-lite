<?php /** @noinspection PhpIllegalPsrClassPathInspection */

namespace AjaxSearchLite\Vendor\WPDRMS\Utils;

if ( !defined('ABSPATH') ) {
	die("You can't access this file directly.");
}

class Script {
	public static function objectToInlineScript( $handle, $object_name, $data, $position = 'before', $safe_mode = false, $print = true ) {
		$data = apply_filters('wpdrms/utils/script/to_inline/data', $data, $handle, $object_name);

		// Taken from WP_Srcripts -> localize
		foreach ( (array) $data as $key => $value ) {
			if ( is_string($value) ) {
				$data[ $key ] = html_entity_decode($value, ENT_QUOTES, 'UTF-8');
			}
		}
		if ( $safe_mode ) {
			// If the inline script was merged or moved by a minify, the object may already exist, so keep the properties
			$script = "if ( typeof window.$object_name == 'undefined') { window.$object_name = {";
			$atts   = array();
			foreach ( (array) $data as $key => $value ) {
				if ( is_int($value) || is_float($value) || self::isPlainDecimal($value) ) {
					$atts[] = "$key: $value";
				} elseif ( is_bool($value) ) {
					if ( $value ) {
						$atts[] = "$key: true";
					} else {
						$atts[] = "$key: false";
					}
				} else {
					$atts[] = "$key: " . wp_json_encode($value);
				}
			}
			$script .= implode(', ', $atts);
			$script .= '}};';
		} else {
			$script = "window.$object_name = " . wp_json_encode( $data ) . ';';
		}
		if ( $print ) {
			wp_add_inline_script($handle, $script, $position);
		}
		return "<script type='text/javascript' id='" . $handle . '-js-' . $position . "'>" . $script . '</script>';
	}

	/**
	 * A string that may print bare in safe mode: a plain decimal ("1", "-2", "0.25"), which
	 * JavaScript reads as the number PHP sees. Any other string is_numeric() accepts stays a string:
	 * a nonce such as "0123e45678" printed bare is a legacy octal literal followed by "e", a
	 * SyntaxError that loses the whole inline script, and "1e5", "0123" or " 5" become another
	 * number or none (wpdreams/ajax-search-pro#771).
	 *
	 * @param mixed $value
	 */
	private static function isPlainDecimal( $value ): bool {
		return is_string($value) && preg_match('/^-?(0|[1-9][0-9]*)(\.[0-9]+)?$/D', $value) === 1;
	}
}
