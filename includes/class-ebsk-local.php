<?php
defined( 'ABSPATH' ) || exit;

/** Stand-alone mode: dishes and categories are maintained in WordPress. */
class EBSK_Local {
	const TYPE = 'ebsk_dish';
	const TAX  = 'ebsk_category';

	public static function register() {
		register_post_type(
			self::TYPE,
			array(
				'labels'       => array(
					'name'               => __( 'Dishes', 'essen-bestellen-speisekarte' ),
					'singular_name'      => __( 'Dish', 'essen-bestellen-speisekarte' ),
					'add_new'            => __( 'Add dish', 'essen-bestellen-speisekarte' ),
					'add_new_item'       => __( 'Add dish', 'essen-bestellen-speisekarte' ),
					'edit_item'          => __( 'Edit dish', 'essen-bestellen-speisekarte' ),
					'search_items'       => __( 'Search dishes', 'essen-bestellen-speisekarte' ),
					'not_found'          => __( 'No dishes yet.', 'essen-bestellen-speisekarte' ),
					'all_items'          => __( 'Dishes', 'essen-bestellen-speisekarte' ),
					'featured_image'     => __( 'Photo of the dish', 'essen-bestellen-speisekarte' ),
					'set_featured_image' => __( 'Set photo', 'essen-bestellen-speisekarte' ),
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => EBSK_Options::connected() ? false : 'ebsk',
				'show_in_rest' => false,
				'supports'     => array( 'title', 'thumbnail', 'page-attributes' ),
				'rewrite'      => false,
			)
		);
		register_taxonomy(
			self::TAX,
			self::TYPE,
			array(
				'labels'            => array(
					'name'          => __( 'Menu categories', 'essen-bestellen-speisekarte' ),
					'singular_name' => __( 'Category', 'essen-bestellen-speisekarte' ),
					'add_new_item'  => __( 'Add category', 'essen-bestellen-speisekarte' ),
					'edit_item'     => __( 'Edit category', 'essen-bestellen-speisekarte' ),
					'menu_name'     => __( 'Categories', 'essen-bestellen-speisekarte' ),
				),
				'public'            => false,
				'show_ui'           => true,
				'show_admin_column' => true,
				'hierarchical'      => true,
				'rewrite'           => false,
				'show_in_rest'      => false,
			)
		);
	}

	/** Lines "Klein = 8,50" → [['name' => 'Klein', 'preis' => 850]]. Lines that are not understood are dropped. */
	public static function parse_variants( $text ) {
		$out = array();
		foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
			if ( preg_match( '/^(.+?)\s*[=:]\s*([^=:]+)$/u', trim( $line ), $m ) ) {
				$p = ebsk_parse_money( $m[2] );
				if ( null !== $p ) {
					$out[] = array(
						'name'  => sanitize_text_field( $m[1] ),
						'preis' => $p,
					);
				}
			}
		}
		return $out;
	}

	/** Stored sizes of a dish – always a clean list, also when nothing was saved yet. */
	public static function variants( $post_id ) {
		$raw = get_post_meta( $post_id, '_ebsk_variants', true );
		$out = array();
		foreach ( is_array( $raw ) ? $raw : array() as $v ) {
			if ( is_array( $v ) && isset( $v['name'], $v['preis'] ) ) {
				$out[] = array(
					'name'  => (string) $v['name'],
					'preis' => (int) $v['preis'],
				);
			}
		}
		return $out;
	}

	public static function variants_text( $variants ) {
		$lines = array();
		foreach ( $variants as $v ) {
			$lines[] = $v['name'] . ' = ' . number_format( $v['preis'] / 100, 2, ',', '' );
		}
		return implode( "\n", $lines );
	}

	public static function data() {
		$o     = EBSK_Options::all();
		$week  = array();
		$any   = false;
		foreach ( EBSK_Options::DAYS as $d ) {
			$raw = isset( $o['hours'][ $d ] ) ? $o['hours'][ $d ] : '';
			$any = $any || '' !== trim( $raw );
			$t   = ebsk_parse_times( $raw );
			$week[ $d ] = is_array( $t ) ? $t : array();
		}
		$special = array();
		$today   = wp_date( 'Y-m-d' );
		foreach ( preg_split( '/\R/', (string) $o['special'] ) as $line ) {
			$s = ebsk_parse_special_line( $line );
			if ( $s && $s['tag'] >= $today ) {
				$special[] = $s;
			}
		}
		usort( $special, static function ( $a, $b ) { return strcmp( $a['tag'], $b['tag'] ); } );
		$holiday = ( $o['holiday_from'] && $o['holiday_to'] && $o['holiday_to'] >= $today )
			? array( 'von' => $o['holiday_from'], 'bis' => $o['holiday_to'], 'laeuft' => $o['holiday_from'] <= $today )
			: null;

		$terms = get_terms( array( 'taxonomy' => self::TAX, 'hide_empty' => true ) );
		$terms = is_array( $terms ) ? $terms : array();
		usort(
			$terms,
			static function ( $a, $b ) {
				$pa = (int) get_term_meta( $a->term_id, 'ebsk_pos', true );
				$pb = (int) get_term_meta( $b->term_id, 'ebsk_pos', true );
				return $pa === $pb ? strcasecmp( $a->name, $b->name ) : $pa - $pb;
			}
		);
		$posts = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 500,
				'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			)
		);
		$by_term = array();
		$rest    = array();
		foreach ( $posts as $p ) {
			$ids = wp_get_object_terms( $p->ID, self::TAX, array( 'fields' => 'ids' ) );
			$d   = self::dish( $p, $today );
			if ( is_array( $ids ) && $ids ) {
				$by_term[ $ids[0] ][] = $d;
			} else {
				$rest[] = $d;
			}
		}
		$karte = array();
		foreach ( $terms as $t ) {
			if ( ! empty( $by_term[ $t->term_id ] ) ) {
				$karte[] = array(
					'id'              => 't' . $t->term_id,
					'name'            => $t->name,
					'zeiten'          => null,
					'jetztVerfuegbar' => true,
					'gerichte'        => $by_term[ $t->term_id ],
				);
			}
		}
		if ( $rest ) {
			$karte[] = array(
				'id'              => 't0',
				'name'            => $karte ? __( 'More dishes', 'essen-bestellen-speisekarte' ) : '',
				'zeiten'          => null,
				'jetztVerfuegbar' => true,
				'gerichte'        => $rest,
			);
		}

		return array(
			'version'     => 1,
			'restaurant'  => array(
				'name'      => $o['name'] ? $o['name'] : get_bloginfo( 'name' ),
				'strasse'   => $o['street'],
				'plz'       => $o['zip'],
				'ort'       => $o['city'],
				'telefon'   => $o['phone'],
				'kueche'    => array(),
				'logo'      => null,
				'titelbild' => null,
				'farbe'     => null,
			),
			'bestellung'  => array(
				'url'      => $o['order_url'],
				'moeglich' => '' !== $o['order_url'],
			),
			'oeffnung'    => array(
				'wochenzeiten' => $any ? $week : null,
				'sonderzeiten' => $special,
				'ferien'       => $holiday,
			),
			'karte'       => $karte,
			'bewertungen' => null,
			'gutscheine'  => array(),
			'treuebonus'  => null,
		);
	}

	private static function dish( $p, $today ) {
		$img = get_the_post_thumbnail_url( $p, 'medium' );
		return array(
			'id'              => 'p' . $p->ID,
			'name'            => get_the_title( $p ),
			'beschreibung'    => (string) get_post_meta( $p->ID, '_ebsk_desc', true ),
			'preis'           => (int) get_post_meta( $p->ID, '_ebsk_price', true ),
			'varianten'       => self::variants( $p->ID ),
			'extras'          => array(),
			'allergene'       => array_values( array_intersect( array_keys( EBSK_Data::allergens() ), (array) get_post_meta( $p->ID, '_ebsk_allergens', true ) ) ),
			'zusatzstoffe'    => array_values( array_intersect( array_keys( EBSK_Data::additives() ), (array) get_post_meta( $p->ID, '_ebsk_additives', true ) ) ),
			'weitereHinweise' => (string) get_post_meta( $p->ID, '_ebsk_notes', true ),
			'merkmale'        => array_values( array_intersect( array_keys( EBSK_Data::labels() ), (array) get_post_meta( $p->ID, '_ebsk_labels', true ) ) ),
			'bild'            => $img ? $img : null,
			'bildSymbol'      => false,
			'ausverkauft'     => get_post_meta( $p->ID, '_ebsk_soldout', true ) === $today,
		);
	}
}
