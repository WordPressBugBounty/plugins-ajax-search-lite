<?php

namespace WPDRMS\ASL\Statistics;

/**
 * SECURITY: a search served from the results cache never reaches the server, so the browser reports it on
 * the public statistics/searches/add route, and everything in that report is the browser's word. Each search
 * response carries this token: the phrase and the number of results the server found, signed. A reported
 * search whose token does not match is still recorded, as a search that found nothing.
 *
 * A token is not single use: reporting a real search again counts it again, as searching again would.
 */
class CachedSearchToken {
	/**
	 * @param string $phrase        The phrase as the visitor typed it (unslashed)
	 * @param int    $found_results The number of results the search found
	 */
	public static function sign( string $phrase, int $found_results ): string {
		$data = implode(
			"\n",
			array(
				sanitize_text_field($phrase),
				$found_results,
				get_current_blog_id(),
			)
		);
		return substr(hash_hmac('sha256', $data, wp_salt('nonce')), 0, 32);
	}

	/**
	 * The reported searches, those without a matching token as searches that found nothing
	 *
	 * @param mixed $searches As posted: anything but a list of arrays is left for the recorder to skip
	 * @return mixed
	 */
	public static function verify( $searches ) {
		if ( !is_array($searches) ) {
			return $searches;
		}
		foreach ( $searches as $key => $search ) {
			if ( !is_array($search) ) {
				continue;
			}
			$token = $search['statistics_token'] ?? '';
			unset($search['statistics_token']);
			$phrase = isset($search['phrase']) && is_scalar($search['phrase']) ? (string) $search['phrase'] : '';
			$found  = isset($search['found_results']) && is_numeric($search['found_results']) ? intval($search['found_results']) : 0;
			if ( !is_string($token) || !hash_equals(self::sign($phrase, $found), $token) ) {
				$search['found_results'] = 0;
			}
			$searches[ $key ] = $search;
		}
		return $searches;
	}
}
