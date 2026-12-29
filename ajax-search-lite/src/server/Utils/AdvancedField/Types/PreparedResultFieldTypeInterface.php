<?php

namespace WPDRMS\ASL\Utils\AdvancedField\Types;

/**
 * A field type whose value is one of the result's own prepared fields ($result->content, ->title, ...): the
 * text the result shows, finished.
 *
 * Its content has had its one shortcode step, as on its own page: what a shortcode printed there is text
 * from then on, whoever wrote it. Its title never gets one, as on its own page. A value callback must not run
 * shortcodes on such a value. AdvancedFieldParser tells the value filters with the
 * AdvancedFieldParser::PREPARED_ARG field argument.
 */
interface PreparedResultFieldTypeInterface extends AdvancedFieldTypeInterface {
}
