<?php

use WPDRMS\ASL\Search\SearchQuery;

if ( !defined('ABSPATH') ) {
	die('-1');
}

if ( !class_exists('WD_ASL_Search_Handler') ) {
	/**
	 * Class WD_ASL_Search_Handler
	 *
	 * This is the ajax search handler class
	 *
	 * @class         WD_ASL_Search_Handler
	 * @version       1.0
	 * @package       AjaxSearchLite/Classes/Ajax
	 * @category      Class
	 * @author        Ernest Marcinko
	 */
	class WD_ASL_Search_Handler extends WD_ASL_Handler_Abstract {

		/**
		 * More "more results" pages than any search has: intval() saturates at PHP_INT_MAX, and the engine
		 * multiplies the call number by the page size, which must stay an integer
		 */
		const MAX_CALL_NUM = 100000;

		/**
		 * Oversees and handles the search request
		 *
		 * @param bool $dont_group
		 * @return array|mixed|void
		 */
		public function handle( $dont_group = false ) {

			/**
			 * No sanitization here yet, we want the exact input and deal with it later on.
			 * The types are checked though: anything but a string phrase, or form data that is neither
			 * a string nor an array, counts as empty, instead of a TypeError on the typed query arguments
			 */
			$s       = isset($_POST['aslp']) && is_string($_POST['aslp']) ? wp_unslash($_POST['aslp']) : ''; // phpcs:ignore
			$options = array();
			if ( isset($_POST['options']) && is_array($_POST['options']) ) { // phpcs:ignore
				$options = $_POST['options']; // phpcs:ignore
			} elseif ( isset($_POST['options']) && is_string($_POST['options']) ) { // phpcs:ignore
				parse_str($_POST['options'], $options); // phpcs:ignore
			}

			$id          = 0;
			$call_num    = isset($_POST['asl_call_num']) && is_scalar($_POST['asl_call_num']) ? min(max(intval(wp_unslash($_POST['asl_call_num'])), 0), self::MAX_CALL_NUM) : 0; // phpcs:ignore
			$is_new_client = isset($_POST['asl_req_json']); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$instance    = wd_asl()->instances->get($id);
			$sd          = &$instance['data'];

			// Cache check — only for new JS clients that can parse JSON responses.
			if ( $is_new_client ) {
				$custom_output = apply_filters('asp/ajax/search/custom_output', '', $id, $s, $options, $call_num, '');
				if ( !empty($custom_output) ) {
					ASL_Helpers::prepareAjaxHeaders('application/json');
					print $custom_output; // phpcs:ignore
					die();
				}
			}

			$asl_query = new SearchQuery(
				array(
					's'            => $s,
					'_id'          => $id,
					'_ajax_search' => true,
					'_call_num'    => $call_num,
				),
				$id,
				$options
			);
			$results   = $asl_query->posts;

			if ( count($results) <= 0 && isset($sd['kw_suggestions']) && $sd['kw_suggestions'] ) {
				$results = $asl_query->kwSuggestions();
			} elseif ( count($results) > 0 ) {
				$results = SearchQuery::arrayOr(apply_filters('asl_only_non_keyword_results', $results, $id, $s, $asl_query->getArgs()), $results);
			}

			$results = SearchQuery::arrayOr(apply_filters('asl_ajax_results', $results, $id, $s, $sd), $results);

			do_action('asl_after_search', $s, $results, $id);

			$html_results = asl_generate_html_results( $results, $sd );

			// Override from hooks
			if ( isset($_POST['asl_get_as_array']) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
				return $results;
			}

			$html_results = apply_filters('asl_before_ajax_output', $html_results, $id, $results, $asl_query->getArgs());

			$args = $asl_query->getArgs();
			$lang = $args->_wpml_lang !== '' ? $args->_wpml_lang :
				( $args->_polylang_lang !== '' ? $args->_polylang_lang : '' );

			$response = array(
				'html'               => $html_results,
				'results_count'      => isset($results['keywords']) ? 0 : count($results),
				'full_results_count' => $asl_query->found_posts,
				'lang'               => $lang,
			);

			if ( $is_new_client ) {
				// SECURITY: signs what the browser reports when it serves this response from the cache
				$response['statistics_token'] = \WPDRMS\ASL\Statistics\CachedSearchToken::sign($s, (int) $asl_query->found_posts);
				// Allow cache/statistics services to hook in (new feature, new clients only).
				$response = SearchQuery::arrayOr(apply_filters('asp/ajax/search/response', $response, $id, $s, $options, $call_num, ''), $response);
				ASL_Helpers::prepareAjaxHeaders('application/json');
				print wp_json_encode($response); // phpcs:ignore
			} else {
				$final_output  = '___ASLSTART___' . $html_results . '___ASLEND___';
				$final_output .= '___ASLSTART_DATA___';
				$final_output .= wp_json_encode(
					array(
						'results_count'      => isset($results['keywords']) ? 0 : count($results),
						'full_results_count' => $asl_query->found_posts,
					)
				);
				$final_output .= '___ASLEND_DATA___';
				ASL_Helpers::prepareAjaxHeaders();
				print $final_output; // phpcs:ignore
			}
			die();
		}

		// ------------------------------------------------------------
		// ---------------- SINGLETON SPECIFIC --------------------
		// ------------------------------------------------------------
		/**
		 * Static instance storage
		 *
		 * @var self
		 */
		protected static $_instance;

		public static function getInstance() {
			if ( ! ( self::$_instance instanceof self ) ) {
				self::$_instance = new self();
			}

			return self::$_instance;
		}
	}
}
