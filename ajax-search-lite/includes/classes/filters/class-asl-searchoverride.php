<?php

use WPDRMS\ASL\Compatibility\ORM\CompatibilityOptions;
use WPDRMS\ASL\Search\SearchQuery;
use WPDRMS\ASL\Search\SearchQueryArgs;

if ( !defined('ABSPATH') ) {
	die('-1');
}

if ( !class_exists('WD_ASL_SearchOverride_Filter') ) {
	/**
	 * Class WD_ASL_SearchOverride_Filter
	 *
	 * Handles search override filters
	 *
	 * @class         WD_ASL_SearchOverride_Filter
	 * @version       1.0
	 * @package       AjaxSearchLite/Classes/Filters
	 * @category      Class
	 * @author        Ernest Marcinko
	 */
	class WD_ASL_SearchOverride_Filter extends WD_ASL_Filter_Abstract {

		/**
		 * The ranked matches of each query narrowed on this request, by spl_object_id() of the query
		 *
		 * @var array<int, int[]>
		 */
		private array $narrowed = array();

		/**
		 * Narrowed queries another search engine answered on posts_pre_query, by spl_object_id() of the query
		 *
		 * @var array<int, true>
		 */
		private array $answered_elsewhere = array();

		/**
		 * The longest list of matches ordered with FIELD(), which looks through the whole list for every match
		 */
		private const FIELD_MAX = 1000;

		public function handle() {}

		/**
		 * Checks and cancels the original search query made by WordPress, if required
		 *
		 * @param string   $query The SQL query
		 * @param WP_Query $wp_query The instance of WP_Query() for this query
		 * @return bool
		 */
		public function maybeCancelWPQuery( $query, $wp_query = null ) {
			// The query is narrowed instead, see narrowQuery()
			if ( !( $wp_query instanceof WP_Query ) || $this->keepsQueryFilters() ) {
				return $query;
			}
			if ( $this->checkSearchOverride(true, $wp_query) === true ) {
				$query = false;
			}
			return $query;
		}

		/**
		 * Runs the search for a results page query and keeps its ranked matches, so that
		 * narrowSearch() and narrowOrder() can narrow the query to them. Everything else the
		 * theme or other plugins add to the query (tax and meta queries, post__in, ordering,
		 * paging) still applies, unlike in the replace mode of override().
		 *
		 * @param WP_Query $wp_query
		 */
		public function narrowQuery( $wp_query = null ): void {
			if ( !( $wp_query instanceof WP_Query ) ) {
				return;
			}

			// Always first: a later query may get the same object id once this one is freed
			unset($this->narrowed[ spl_object_id($wp_query) ], $this->answered_elsewhere[ spl_object_id($wp_query) ]);

			if ( !$this->keepsQueryFilters() || $wp_query->get('suppress_filters') ) {
				return;
			}

			$check_override = $this->checkSearchOverride(false, $wp_query);
			if ( $check_override === false ) {
				return;
			}
			$s_data = $check_override[1];

			// all_results holds every match in ranked order whatever the paging, one post-processed row keeps it cheap
			$args = array(
				's'              => wp_unslash($_GET['s']), // phpcs:ignore
				'_ajax_search'   => false,
				'posts_per_page' => 1,
				'page'           => 1,
			);
			// For this search only: the order the request asks for, which narrowOrder() uses when WordPress does not know
			// it. "relevance" is the order set on the admin page, WooCommerce sends it with every search. It orders its
			// own product searches by the other three later: looking those up for every match would be lost work.
			$left_out = $wp_query->get('wc_query') === 'product_query' ?
				array( 'relevance', 'price', 'popularity', 'rating' ) : array( 'relevance' );
			if ( !in_array($wp_query->get('orderby'), $left_out, true) ) {
				add_filter('asl_query_args', array( $this, 'getAdditionalArgs' ), 10, 1);
			}
			if ( count($s_data) === 0 ) {
				$asl_query = new SearchQuery($args, 0);
			} else {
				$asl_query = new SearchQuery($args, 0, $s_data);
			}
			remove_filter('asl_query_args', array( $this, 'getAdditionalArgs' ), 10);

			$this->narrowed[ spl_object_id($wp_query) ] = array_values(
				array_unique(array_map('intval', wp_list_pluck($asl_query->all_results, 'id')))
			);

			/*
			 * WordPress reads the post type before posts_search, and "any" drops the types excluded from search.
			 * Set only when needed: themes print get_query_var('post_type') in their search forms.
			 */
			$post_type    = $wp_query->get('post_type');
			$search_types = $asl_query->args->post_type;
			if (
				count($search_types) > 0 &&
				(
					$post_type === 'asl_override' ||
					(
						in_array($post_type, array( '', 'any', array() ), true) &&
						count(array_diff($search_types, get_post_types(array( 'exclude_from_search' => false )))) > 0
					)
				)
			) {
				$wp_query->set('post_type', count($search_types) === 1 ? reset($search_types) : $search_types);
			}
		}

		/**
		 * Swaps WordPress's own search clause for the matches of a narrowed query
		 *
		 * @param string   $search
		 * @param WP_Query $wp_query
		 * @return string
		 */
		public function narrowSearch( $search, $wp_query = null ) {
			global $wpdb;

			if ( !( $wp_query instanceof WP_Query ) || !isset($this->narrowed[ spl_object_id($wp_query) ]) ) {
				return $search;
			}
			$ids = $this->narrowed[ spl_object_id($wp_query) ];
			if ( count($ids) === 0 ) {
				return ' AND 0 = 1';
			}

			return " AND {$wpdb->posts}.ID IN (" . implode(',', $ids) . ')';
		}

		/**
		 * Orders a narrowed query by the plugin's ranking, unless WordPress, the theme or another plugin orders it.
		 * posts_orderby and not posts_search_orderby: WordPress runs that one only when the query
		 * has a phrase, the forced post_type=asl_override queries have none.
		 *
		 * @param string   $orderby
		 * @param WP_Query $wp_query
		 * @return string
		 */
		public function narrowOrder( $orderby, $wp_query = null ) {
			global $wpdb;

			if ( !( $wp_query instanceof WP_Query ) ) {
				return $orderby;
			}
			$ids = $this->narrowed[ spl_object_id($wp_query) ] ?? array();
			if ( count($ids) === 0 ) {
				return $orderby;
			}
			$asked = $wp_query->get('orderby');
			if ( !empty($asked) && $asked !== 'relevance' && !$this->isDateFallback($orderby, $asked) ) {
				return $orderby;
			}

			return self::rankExpression("{$wpdb->posts}.ID", $ids);
		}

		/**
		 * Whether WordPress ordered the query by date only because it does not know the order asked for, such as a
		 * theme's "alphabetical", or "price" without WooCommerce. WooCommerce sets its own order later, on posts_clauses.
		 *
		 * @param mixed $orderby The ORDER BY clause
		 * @param mixed $asked   The orderby query var
		 */
		private function isDateFallback( $orderby, $asked ): bool {
			global $wpdb;
			return is_string($orderby) && is_string($asked) &&
				preg_match('/^\s*' . preg_quote($wpdb->posts, '/') . '\.post_date(\s+(ASC|DESC))?\s*$/iD', $orderby) === 1 &&
				count(array_intersect(array( 'date', 'post_date' ), explode(' ', urldecode($asked)))) === 0;
		}

		/**
		 * The SQL of a post's place in a ranked list of IDs.
		 *
		 * FIELD() compares every match with the whole list: 2 seconds at 30,000 matches, most of a minute at 100,000.
		 * INTERVAL() finds the ID in a sorted list with a binary search and ELT() picks its rank, 0.2 seconds at 100,000.
		 *
		 * @param string $column
		 * @param int[]  $ids Unique IDs, the best match first
		 */
		private static function rankExpression( string $column, array $ids ): string {
			if ( count($ids) <= self::FIELD_MAX ) {
				return "FIELD($column, " . implode(',', $ids) . ')';
			}
			asort($ids, SORT_NUMERIC);
			$ranks = array_map(static fn( $index ) => $index + 1, array_keys($ids));

			// + 0, as ELT() returns a string
			return "ELT(INTERVAL($column, " . implode(',', $ids) . '), ' . implode(',', $ranks) . ') + 0';
		}

		/**
		 * Search engines such as Relevanssi, SearchWP or ElasticPress answer the query on posts_pre_query,
		 * so WordPress never runs the narrowed SQL. override() then replaces their posts, as before.
		 *
		 * @param WP_Post[]|int[]|null $posts
		 * @param WP_Query             $wp_query
		 * @return WP_Post[]|int[]|null
		 */
		public function noteAnsweredElsewhere( $posts, $wp_query = null ) {
			if ( $posts !== null && $wp_query instanceof WP_Query && isset($this->narrowed[ spl_object_id($wp_query) ]) ) {
				$this->answered_elsewhere[ spl_object_id($wp_query) ] = true;
			}
			return $posts;
		}

		public function override( $posts, $wp_query = null ) {
			if ( !( $wp_query instanceof WP_Query ) ) {
				return $posts;
			}

			// The query is narrowed instead, see narrowQuery(), unless another engine answered it
			if ( $this->keepsQueryFilters() && !isset($this->answered_elsewhere[ spl_object_id($wp_query) ]) ) {
				return $posts;
			}

			$check_override = $this->checkSearchOverride(false, $wp_query);
			if ( $check_override === false ) {
				return $posts;
			} else {
				$_p_id  = $check_override[0];
				$s_data = $check_override[1];
			}

			$inst = wd_asl()->instances->get(0);
			$sd   = $inst['data'];

			$posts_per_page = $sd['results_per_page'];
			if ( $posts_per_page === 'auto' ) {
				$posts_per_page = get_option( 'posts_per_page' );
			}
			$posts_per_page = intval($posts_per_page) === 0 ? 1 : intval($posts_per_page);

			if ( isset($_GET['paged']) ) { // phpcs:ignore: WordPress.Security.NonceVerification.Recommended
				$paged = intval($_GET['paged']); // phpcs:ignore
			} elseif ( isset($wp_query->query_vars['paged']) ) {
				$paged = (int) $wp_query->query_vars['paged'];
			} else {
				$paged = 1;
			}
			$paged = $paged <= 0 ? 1 : $paged;

			$args = array(
				// It's dealt with in the query
				's'              => wp_unslash($_GET['s']), // phpcs:ignore
				'_ajax_search'   => false,
				'posts_per_page' => $posts_per_page,
				'page'           => $paged,
			);

			add_filter('asl_query_args', array( $this, 'getAdditionalArgs' ), 10, 1);

			if ( count($s_data) === 0 ) {
				$asl_query = new SearchQuery($args, 0);
			} else {
				$asl_query = new SearchQuery($args, 0, $s_data);
			}
			$res = $asl_query->posts;

			$wp_query->found_posts = $asl_query->found_posts;

			if ( ( $wp_query->found_posts / $posts_per_page ) > 1 ) {
				$wp_query->max_num_pages = ceil($wp_query->found_posts / $posts_per_page);
			} else {
				$wp_query->max_num_pages = 0;
			}

			return $res;
		}

		public function getAdditionalArgs( $args ) {
			global $wpdb;

			if ( !( $args instanceof SearchQueryArgs ) ) {
				return $args;
			}

			// WooCommerce or other custom Ordering
			if ( isset($_GET['orderby']) || isset($_GET['product_orderby']) ) { // phpcs:ignore
				// phpcs:ignore: WordPress.Security.NonceVerification.Recommended
				$o_by = sanitize_text_field( wp_unslash($_GET['orderby'] ?? $_GET['product_orderby'] ));
				$o_by = str_replace(' ', '', ( strtolower($o_by) ));
				if ( isset($_GET['order']) || isset($_GET['product_order']) ) { // phpcs:ignore
					// phpcs:ignore: WordPress.Security.NonceVerification.Recommended
					$o_way = sanitize_text_field( wp_unslash($_GET['order'] ?? $_GET['product_order']) );
				} elseif ( $o_by === 'price' || $o_by === 'product_price' ) {
					$o_way = 'ASC';
				} elseif ( $o_by === 'alphabetical' ) {
					$o_way = 'ASC';
				} else {
					$o_way = 'DESC';
				}
				$o_way = strtoupper($o_way);
				if ( $o_way !== 'DESC' && $o_way !== 'ASC' ) {
					$o_way = 'DESC';
				}
				switch ( $o_by ) {
					case 'id':
					case 'post_id':
					case 'product_id':
						$args['post_primary_order'] = "id $o_way";
						break;
					case 'popularity':
					case 'post_popularity':
					case 'product_popularity':
						$args['post_primary_order']          = "customfp $o_way";
						$args['post_primary_order_metatype'] = 'numeric';
						$args['_post_primary_order_metakey'] = 'total_sales';
						break;
					case 'rating':
					case 'post_rating':
					case 'product_rating':
						// Custom query args here
						$args['cpt_query']['fields']  = "(
                            SELECT
                                IF(AVG( $wpdb->commentmeta.meta_value ) IS NULL, 0, AVG( $wpdb->commentmeta.meta_value ))
                            FROM
                                $wpdb->comments
                                LEFT JOIN $wpdb->commentmeta ON($wpdb->comments.comment_ID = $wpdb->commentmeta.comment_id)
                            WHERE
                                $wpdb->posts.ID = $wpdb->comments.comment_post_ID
                                AND ( $wpdb->commentmeta.meta_key = 'rating' OR $wpdb->commentmeta.meta_key IS null )
                        ) as average_rating, ";
						$args['cpt_query']['orderby'] = "average_rating $o_way, ";

						// Force different field order for index table
						$args['post_primary_order'] = "average_rating $o_way";
						break;
					case 'date':
					case 'post_date':
					case 'product_date':
						$args['post_primary_order'] = "post_date $o_way";
						break;
					case 'name':
					case 'post_name':
					case 'product_name':
					case 'alphabetical':
					case 'reverse_alpha':
					case 'reverse_alphabetical':
						$args['post_primary_order'] = "post_title $o_way";
						break;
					case 'price':
					case 'product_price':
					case 'price-desc':
						$args['post_primary_order']          = "customfp $o_way";
						$args['post_primary_order_metatype'] = 'numeric';
						$args['_post_primary_order_metakey'] = '_price';
						break;
					case 'relevance':
						$args['post_primary_order'] = "relevance $o_way";
						break;
				}
			}

			return $args;
		}

		/**
		 * Checks if the default WordPress search query is executed right now, and if it needs an override.
		 * Also sets some cookie and request variables, if needed.
		 *
		 * @param bool     $check_only when true, only checks if the override should be initiated, no variable changes
		 * @param WP_Query $wp_query The instance of WP_Query() for this query
		 * @return array|bool
		 */
		public function checkSearchOverride( $check_only, $wp_query ) {
			// Check the search query, its phrase must be a string (not ?s[]=)
			if ( !$this->isSearch($wp_query) || ( isset($_GET['s']) && !is_string($_GET['s']) ) ) { // phpcs:ignore
				return false;
			}

			// Neither the URL nor the cookie can switch the override on, only the admin
			$sd = wd_asl()->instances->get(0)['data'];
			if ( !$sd['override_default_results'] ) {
				return false;
			}

			$s_data = array();
			// If get method is used, then the cookies are not present
			if ( isset($_GET['p_asl_data']) || isset($_GET['np_asl_data']) ) { // phpcs:ignore
				if ( $check_only ) {
					return true;
				}
				// phpcs:ignore: WordPress.Security.NonceVerification.Recommended
				$_p_data = sanitize_text_field( wp_unslash($_GET['p_asl_data'] ?? $_GET['np_asl_data']));
				if ( $_p_data == 1 ) { // phpcs:ignore
					// phpcs:ignore: WordPress.Security.NonceVerification.Recommended
					$s_data = $_GET;
				}

				/**
				 * At this point the asl_data cookie should hold the search data, if not, well then this
				 * is just a simple search query.
				 */
			} elseif (
				isset($_COOKIE['asl_data'], $_COOKIE['asl_phrase']) &&
				is_string($_COOKIE['asl_data']) &&
				$_COOKIE['asl_phrase'] === $_GET['s'] // phpcs:ignore
			) {
				if ( $check_only ) {
					return true;
				}
				// Values are validated where they are used (ASL_Helpers::toQueryArgs())
				parse_str(wp_unslash($_COOKIE['asl_data']), $s_data); // phpcs:ignore
				$_POST['np_asl_data'] = $_COOKIE['asl_data']; // phpcs:ignore
			} else {
				// Probably the search results page visited via URL, not triggered via search bar
				return array( 1, array() );
			}

			return array( 1, $s_data );
		}

		/**
		 * Whether the results page narrows WordPress's own query (on) or replaces it (off)
		 */
		private function keepsQueryFilters(): bool {
			return (bool) wd_asl()->instances->get(0)['data']['override_keep_query_filters'];
		}

		public function isSearch( $wp_query ) {
			$is_search  = true;
			$soft_check =
				defined('ELEMENTOR_VERSION') || // Elementor
				defined('ET_CORE') || // Divi
				CompatibilityOptions::instance()->query_soft_check->value;

			// This can't be a search query if none of this is set
			if ( !isset($wp_query, $wp_query->query_vars, $_GET['s']) || !is_string($_GET['s']) ) { // phpcs:ignore
				$is_search = false;
			} else {
				// Possible candidates for search below
				if ( $soft_check ) {
					// In soft check mode, it does not have to be the main query
					if ( !$wp_query->is_search() ) {
						$is_search = false;
					}
				} elseif ( !$wp_query->is_search() || !$wp_query->is_main_query() ) {
						$is_search = false;
				}
				if ( !$is_search && isset($wp_query->query_vars['aps_title']) ) {
					$is_search = true;
				}
			}

			// GEO directory search, do not override
			if ( $is_search && isset($_GET['geodir_search']) ) { // phpcs:ignore
				$is_search = false;
			}

			// Elementor or other forced override
			// On pre_get_posts (narrowQuery()) WordPress has not filled the post type yet
			if ( isset($wp_query->query_vars) && ( $wp_query->query_vars['post_type'] ?? '' ) === 'asl_override' ) {
				$is_search = true;
			}

			// Is this the admin area?
			if ( $is_search && is_admin() ) {
				$is_search = false;
			}

			// Possibility to add exceptions
			return apply_filters('asl_query_is_search', $is_search, $wp_query);
		}

		/**
		 * The link of a result on the results page, which asl_results_to_wp_obj() puts on the result's post object.
		 *
		 * Only that property of the object itself counts, and the link goes out cleaned for a URL.
		 *
		 * @param string|mixed $url
		 * @param mixed        $post the post object; page_link passes the post's ID
		 * @return string|mixed
		 */
		public function fixUrls( $url, $post = null ) {
			if ( !is_object($post) || !property_exists($post, 'asl_guid') || !is_string($post->asl_guid) ) {
				return $url;
			}
			$link = str_replace("'", '%27', esc_url_raw($post->asl_guid));
			return $link !== '' ? $link : $url;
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
