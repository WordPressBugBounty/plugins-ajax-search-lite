<?php
/**
 * Search behavior options
 *
 * @noinspection HtmlUnknownAttribute
 */

if ( !defined('ABSPATH') ) {
	die("You can't access this file directly.");
}
?>

<fieldset>
	<legend>
		<?php esc_html_e('Logic and matching', 'ajax-search-lite'); ?>
		<span class="asl_legend_docs">
			<a target="_blank" href="https://documentation.ajaxsearchlite.com/general-options/search-logic"><span class="fa fa-book"></span>
				<?php esc_html_e('Documentation', 'ajax-search-lite'); ?>
			</a>
		</span>
	</legend>
	<div class="item item-flex-nogrow" style="flex-wrap: wrap;">
		<?php
		/** @noinspection PhpUndefinedVariableInspection */
		new wpdreamsYesNo(
			'exactonly',
			__('Show exact matches only?', 'ajax-search-lite'),
			$sd['exactonly']
		);
		?>
		<div wd-enable-on="exactonly:1">
			<?php
			new wpdreamsCustomSelect(
				'exact_match_location',
				'..and match fields against the search phrase',
				array(
					'selects' => array(
						array(
							'option' => __('Anywhere', 'ajax-search-lite'),
							'value'  => 'anywhere',
						),
						array(
							'option' => __('Starting with phrase', 'ajax-search-lite'),
							'value'  => 'start',
						),
						array(
							'option' => __('Ending with phrase', 'ajax-search-lite'),
							'value'  => 'end',
						),
						array(
							'option' => __('Complete match', 'ajax-search-lite'),
							'value'  => 'full',
						),
					),
					'value'   => $sd['exact_match_location'],
				)
			);
			?>
		</div>
	</div>
	<div class="item" wd-show-on="exactonly:0">
		<?php
		new wpdreamsCustomSelect(
			'keyword_logic',
			__('Keyword (phrase) logic?', 'ajax-search-lite'),
			array(
				'selects' =>array(
					array(
						'option' => __('OR', 'ajax-search-lite'),
						'value'  => 'or',
					),
					array(
						'option' => __('OR with exact word matches', 'ajax-search-lite'),
						'value'  => 'orex',
					),
					array(
						'option' => __('AND', 'ajax-search-lite'),
						'value'  => 'and',
					),
					array(
						'option' => __('AND with exact word matches', 'ajax-search-lite'),
						'value'  => 'andex',
					),
				),
				'value'   =>strtolower( $sd['keyword_logic'] ),
			)
		);
		?>
		<div class="descMsg">
			<?php esc_html_e('This determines if the result should match either of the entered phrases (OR logic) or all of the entered phrases (AND logic).', 'ajax-search-lite'); ?>
		</div>
		<div class="kwLogicInfo infoMsg" wd-show-on="keyword_logic:orex,andex">
			<?php esc_html_e('Please note: For performance reasons exact word matching in the Lite version is only able to check space-separated words. Commas, dots, question marks etc.. are not considered as word separators.', 'ajax-search-lite'); ?>
		</div>
	</div>
</fieldset>
<fieldset>
	<legend>
		<?php esc_html_e('Mobile specific', 'ajax-search-lite'); ?>
	</legend>
	<div class="item">
		<?php
		new wpdreamsText(
			'mob_auto_focus_menu_selector',
			__('Auto focus when opening the navigation menu (jQuery selector)', 'ajax-search-lite'),
			$sd['mob_auto_focus_menu_selector']
		);
		?>
		<p class="descMsg">
			<?php esc_html_e('When the search is placed within a mobile navigation menu, you can define a jQuery selector of the opening menu item here - which when clicking auto focuses the search', 'ajax-search-lite'); ?>
		</p>
	</div>
</fieldset>
<fieldset>
	<legend>
		<?php esc_html_e('Trigger and redirection behavior', 'ajax-search-lite'); ?>
		<span class="asl_legend_docs">
			<a target="_blank" href="https://documentation.ajaxsearchlite.com/general-options/triggers-and-redirection-to-results-page"><span class="fa fa-book"></span>
				<?php esc_html_e('Documentation', 'ajax-search-lite'); ?>
			</a>
		</span>
	</legend>
	<div class="item">
		<?php
		new wpdreamsYesNo(
			'trigger_on_facet_change',
			__('Trigger search on facet change?', 'ajax-search-lite'),
			$sd['trigger_on_facet_change']
		);
		?>
		<p class="descMsg"><?php esc_html_e('Will trigger a search when the user clicks on a checkbox on the front-end.', 'ajax-search-lite'); ?></p>
	</div>
	<div class="item">
		<?php
		new wpdreamsYesNo(
			'triggerontype',
			__('Trigger search when typing?', 'ajax-search-lite'),
			$sd['triggerontype']
		);
		?>
	</div>
	<div class="item">
		<?php
		new wpdreamsYesNo(
			'trigger_update_href',
			__('Update the browser address bar with the last selected options?', 'ajax-search-lite'),
			$sd['trigger_update_href']
		);
		?>
		<p class="descMsg">
			<?php esc_html_e('The current state of the search and the filters is reflected in the address bar and remembered for the browser back/forward buttons.', 'ajax-search-lite'); ?>
		</p>
	</div>
	<div class="item">
		<?php
		new wpdreamsTextSmall(
			'charcount',
			__('Minimal character count to trigger search', 'ajax-search-lite'),
			$sd['charcount'],
		);
		?>
	</div>
	<div class="item">
		<?php
		new wpdreamsTextSmall(
			'maxresults',
			__('Max. results', 'ajax-search-lite'),
			$sd['maxresults'],
		);
		?>
	</div>
	<div class="item item-flex-nogrow" style="flex-wrap: wrap;">
		<?php
		new wpdreamsCustomSelect(
			'click_action',
			__('Action when clicking the magnifier icon', 'ajax-search-lite'),
			array(
				'selects' => array(
					array(
						'option' => __('Trigger live search', 'ajax-search-lite'),
						'value'  => 'ajax_search',
					),
					array(
						'option' => __('Redirec to: Results page', 'ajax-search-lite'),
						'value'  => 'results_page',
					),
					array(
						'option' => __('Redirec to: Woocommerce results page', 'ajax-search-lite'),
						'value'  => 'woo_results_page',
					),
					array(
						'option' => __('Redirec to: First matching result', 'ajax-search-lite'),
						'value'  => 'first_result',
					),
					array(
						'option' => __('Redirec to: Custom URL', 'ajax-search-lite'),
						'value'  => 'custom_url',
					),
					array(
						'option' => __('Do nothing', 'ajax-search-lite'),
						'value'  => 'nothing',
					),
				),
				'value'   => $sd['click_action'],
			)
		);
		?>
		<div wd-hide-on="click_action:ajax_search,nothing,same">
		<?php
		new wpdreamsCustomSelect(
			'click_action_location',
			' location: ',
			array(
				'selects' => array(
					array(
						'option' => 'Use same tab',
						'value'  => 'same',
					),
					array(
						'option' => 'Open new tab',
						'value'  => 'new',
					),
				),
				'value'   => $sd['click_action_location'],
			)
		);
		?>
		</div>
	</div>
	<div class="item item-flex-nogrow" style="flex-wrap: wrap;">
		<?php
		new wpdreamsCustomSelect(
			'return_action',
			__('Action when pressing the return key', 'ajax-search-lite'),
			array(
				'selects' => array(
					array(
						'option' => __('Trigger live search', 'ajax-search-lite'),
						'value'  => 'ajax_search',
					),
					array(
						'option' => __('Redirec to: Results page', 'ajax-search-lite'),
						'value'  => 'results_page',
					),
					array(
						'option' => __('Redirec to: Woocommerce results page', 'ajax-search-lite'),
						'value'  => 'woo_results_page',
					),
					array(
						'option' => __('Redirec to: First matching result', 'ajax-search-lite'),
						'value'  => 'first_result',
					),
					array(
						'option' => __('Redirec to: Custom URL', 'ajax-search-lite'),
						'value'  => 'custom_url',
					),
					array(
						'option' => __('Do nothing', 'ajax-search-lite'),
						'value'  => 'nothing',
					),
				),
				'value'   => $sd['return_action'],
			)
		);
		?>
		<div wd-hide-on="return_action:ajax_search,nothing,same">
		<?php
		new wpdreamsCustomSelect(
			'return_action_location',
			' location: ',
			array(
				'selects' => array(
					array(
						'option' => 'Use same tab',
						'value'  => 'same',
					),
					array(
						'option' => 'Open new tab',
						'value'  => 'new',
					),
				),
				'value'   => $sd['return_action_location'],
			)
		);
		?>
		</div>
	</div>
	<div class="item" wd-conditional-logic="or" wd-show-on="return_action:custom_url;click_action:custom_url">
		<?php
		new wpdreamsText('custom_redirect_url', __('Custom redirect URL', 'ajax-search-lite'), $sd['custom_redirect_url']);
		?>
	</div>
	<div class="item item-flex-nogrow" style="flex-wrap: wrap;">
		<?php
		new wpdreamsYesNo(
			'override_default_results',
			__('Override the default WordPress search results?', 'ajax-search-lite'),
			$sd['override_default_results']
		);
		?>
		<?php
		new wpdreamsCustomSelect(
			'override_method',
			' method ',
			array(
				'selects' =>array(
					array(
						'option' => 'Post',
						'value'  => 'post',
					),
					array(
						'option' => 'Get',
						'value'  => 'get',
					),
				),
				'value'   => $sd['override_method'],
			)
		);
		?>
		<div class="descMsg" style="min-width: 100%;flex-wrap: wrap;flex-basis: auto;flex-grow: 1;box-sizing: border-box;">
			<p><?php esc_html_e('Might not work with some Themes.', 'ajax-search-lite'); ?></p>
		</div>
		<div class="item" wd-disable-on="override_default_results:0">
			<?php
			new wpdreamsYesNo(
				'override_keep_query_filters',
				__("Keep the theme's and other plugins' filters on the results page?", 'ajax-search-lite'),
				$sd['override_keep_query_filters']
			);
			?>
			<p class="descMsg">
				<?php
				esc_html_e(
					"Narrows the results page's own query to the matches, so filters from the theme, WooCommerce and filter plugins keep working, and the page uses the theme's own results count. Turn it off to have the plugin build the results page itself, as before 4.14.10. Filters that load their results with their own AJAX request are not affected either way, and the counts some filter widgets show come from WordPress's own search, so they can differ from the results.",
					'ajax-search-lite'
				);
				?>
			</p>
		</div>
		<div class="item" wd-disable-on="override_default_results:0;override_keep_query_filters:1" wd-conditional-logic="or">
			<?php
			new wpdreamsTextSmall(
				'results_per_page',
				__('Results count per page?', 'ajax-search-lite'),
				$sd['results_per_page']
			);
			?>
			<p class="descMsg"><?php esc_html_e('The number of results per page, on the results page.', 'ajax-search-lite'); ?></p>
			<p class="errorMsg">
				<?php
				esc_html_e(
					'WARNING: This should be set to the same as the number of results originally displayed on the results page!
        Most themes use the system option found on the General Options -> Reading submenu, which is 10 by default.
        If you set it differently, or your theme has a different option for that, then set this option to the same value as well.',
					'ajax-search-lite'
				);
				?>
			</p>
		</div>
</fieldset>