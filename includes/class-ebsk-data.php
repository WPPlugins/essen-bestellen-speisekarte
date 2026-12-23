<?php
defined( 'ABSPATH' ) || exit;

/** One data shape for both modes – the one essen-bestellen.com delivers (see docs of /api/v1/karte). */
class EBSK_Data {
	private static $cache = false;

	public static function get() {
		if ( false === self::$cache ) {
			self::$cache = EBSK_Options::connected() ? EBSK_Remote::get() : EBSK_Local::data();
		}
		return self::$cache;
	}

	public static function reset() {
		self::$cache = false;
	}

	public static function order_url() {
		$d = self::get();
		$u = $d && ! empty( $d['bestellung']['url'] ) ? $d['bestellung']['url'] : '';
		return wp_http_validate_url( $u ) ? $u : '';
	}

	/** The 14 allergens that must be declared and the usual additives, keyed by the stored German word. */
	public static function allergens() {
		return array(
			'Gluten'         => __( 'Gluten', 'essen-bestellen-speisekarte' ),
			'Krebstiere'     => __( 'Crustaceans', 'essen-bestellen-speisekarte' ),
			'Eier'           => __( 'Eggs', 'essen-bestellen-speisekarte' ),
			'Fisch'          => __( 'Fish', 'essen-bestellen-speisekarte' ),
			'Erdnüsse'       => __( 'Peanuts', 'essen-bestellen-speisekarte' ),
			'Soja'           => __( 'Soy', 'essen-bestellen-speisekarte' ),
			'Milch'          => __( 'Milk', 'essen-bestellen-speisekarte' ),
			'Schalenfrüchte' => __( 'Tree nuts', 'essen-bestellen-speisekarte' ),
			'Sellerie'       => __( 'Celery', 'essen-bestellen-speisekarte' ),
			'Senf'           => __( 'Mustard', 'essen-bestellen-speisekarte' ),
			'Sesam'          => __( 'Sesame', 'essen-bestellen-speisekarte' ),
			'Sulfite'        => __( 'Sulphites', 'essen-bestellen-speisekarte' ),
			'Lupinen'        => __( 'Lupin', 'essen-bestellen-speisekarte' ),
			'Weichtiere'     => __( 'Molluscs', 'essen-bestellen-speisekarte' ),
		);
	}

	public static function additives() {
		return array(
			'Farbstoff'            => __( 'Colouring', 'essen-bestellen-speisekarte' ),
			'Konservierungsstoff'  => __( 'Preservative', 'essen-bestellen-speisekarte' ),
			'Antioxidationsmittel' => __( 'Antioxidant', 'essen-bestellen-speisekarte' ),
			'Geschmacksverstärker' => __( 'Flavour enhancer', 'essen-bestellen-speisekarte' ),
			'geschwefelt'          => __( 'Sulphured', 'essen-bestellen-speisekarte' ),
			'geschwärzt'           => __( 'Blackened', 'essen-bestellen-speisekarte' ),
			'Phosphat'             => __( 'Phosphate', 'essen-bestellen-speisekarte' ),
			'Süßungsmittel'        => __( 'Sweetener', 'essen-bestellen-speisekarte' ),
			'koffeinhaltig'        => __( 'Contains caffeine', 'essen-bestellen-speisekarte' ),
			'chininhaltig'         => __( 'Contains quinine', 'essen-bestellen-speisekarte' ),
		);
	}

	public static function labels() {
		return array(
			'vegetarisch' => __( 'Vegetarian', 'essen-bestellen-speisekarte' ),
			'vegan'       => __( 'Vegan', 'essen-bestellen-speisekarte' ),
			'halal'       => __( 'Halal', 'essen-bestellen-speisekarte' ),
			'scharf'      => __( 'Spicy', 'essen-bestellen-speisekarte' ),
		);
	}
}
