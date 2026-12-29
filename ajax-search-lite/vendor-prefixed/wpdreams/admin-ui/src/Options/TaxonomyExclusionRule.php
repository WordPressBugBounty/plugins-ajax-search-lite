<?php

namespace AjaxSearchLite\Vendor\WPDRMS\AdminUI\Options;

use JsonSerializable;

class TaxonomyExclusionRule implements JsonSerializable {
	public string $id;
	public string $taxonomy;

	/** @var int[] */
	public array $terms;

	public function __construct( array $data ) {
		$this->id       = (string) ( $data['id'] ?? '' );
		$this->taxonomy = self::cleanTaxonomy( $data['taxonomy'] ?? '' );
		$this->terms    = array_map( 'intval', (array) ( $data['terms'] ?? array() ) );
	}

	/**
	 * The name of a taxonomy. WooCommerce names an attribute in the shop's own alphabet (`pa_цвет`), and sanitize_key()
	 * leaves `pa_` of that. Letters beyond ASCII stay, up to the 32 bytes a taxonomy can have, and so do capitals. What
	 * means something in HTML, an address or SQL doesn't get through: such a name is cleaned as before.
	 *
	 * @param mixed $taxonomy The name.
	 */
	public static function cleanTaxonomy( $taxonomy ): string {
		$taxonomy = is_scalar( $taxonomy ) ? (string) $taxonomy : '';
		return strlen( $taxonomy ) <= 32 && preg_match( '/^(?:[A-Za-z0-9_-]|[^\x00-\x7F\p{Cc}])+$/uD', $taxonomy ) === 1
			? $taxonomy : sanitize_key( $taxonomy );
	}

	/** @return array{id: string, taxonomy: string, terms: int[]} */
	public function jsonSerialize(): array {
		return array(
			'id'       => $this->id,
			'taxonomy' => $this->taxonomy,
			'terms'    => $this->terms,
		);
	}
}
