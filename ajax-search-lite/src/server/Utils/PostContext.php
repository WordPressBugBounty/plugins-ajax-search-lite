<?php

namespace WPDRMS\ASL\Utils;

use WP_Post;

if ( !defined('ABSPATH') ) {
	die("You can't access this file directly.");
}

/**
 * Runs a search result's text through `the_content` the way its own page would.
 *
 * A post's page runs `the_content` with that post as the global post, and plugins decide by the current
 * post whether its shortcodes may run: bbPress keeps the shortcodes of forum topics and replies, which any
 * registered user can publish, literal (`bbp_pre_do_shortcode_tag()` reads `get_post_type()`). A search
 * request has no such post, so results set it for the time of the pass.
 *
 * Only the global post is set, not the rest of setup_postdata(): its `the_post` action has side effects
 * (WooCommerce replaces the global product on it), and the request's own loop expects them untouched.
 */
class PostContext {
	/**
	 * Calls $callback with $post as the global post, then puts the request's global post back, or none.
	 *
	 * @template T
	 * @param WP_Post       $post     the result
	 * @param callable(): T $callback what runs as that post
	 * @return T
	 */
	public static function run( WP_Post $post, callable $callback ) {
		$had_post = array_key_exists('post', $GLOBALS);
		$previous = $had_post ? $GLOBALS['post'] : null;

		$GLOBALS['post'] = $post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		try {
			return $callback();
		} finally {
			if ( $had_post ) {
				$GLOBALS['post'] = $previous; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			} else {
				unset($GLOBALS['post']);
			}
		}
	}

	/**
	 * Whether the shortcodes in a post may run in the results: its author can edit posts, the users WordPress
	 * lets place shortcodes. A post by anyone else (a forum participant, a front-end submission, no author)
	 * is handled as if shortcodes were removed.
	 *
	 * @param WP_Post $post the result
	 */
	public static function authorMayRunShortcodes( WP_Post $post ): bool {
		$author = (int) $post->post_author;
		return $author > 0 && user_can($author, 'edit_posts');
	}
}
