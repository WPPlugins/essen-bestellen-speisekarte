<?php
defined( 'ABSPATH' ) || exit;

/** Shortcodes and blocks. Both use the same output. */
class EBSK_Blocks {
	public static function register() {
		add_shortcode( 'ebsk_speisekarte', array( 'EBSK_Render', 'menu' ) );
		add_shortcode( 'ebsk_oeffnungszeiten', array( 'EBSK_Render', 'hours' ) );
		add_shortcode( 'ebsk_bestellknopf', array( 'EBSK_Render', 'button' ) );
		add_shortcode( 'ebsk_bewertungen', array( 'EBSK_Render', 'reviews' ) );

		wp_register_script( 'ebsk-blocks', EBSK_URL . 'assets/js/blocks.js', array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-components' ), EBSK_VERSION, true );
		wp_register_style( 'ebsk', EBSK_URL . 'assets/css/frontend.css', array(), EBSK_VERSION );
		wp_add_inline_script(
			'ebsk-blocks',
			'window.ebskBlocks = ' . wp_json_encode(
				array(
					'display'    => __( 'Display', 'essen-bestellen-speisekarte' ),
					'category'   => __( 'Only this category (name, empty = all)', 'essen-bestellen-speisekarte' ),
					'images'     => __( 'Show photos', 'essen-bestellen-speisekarte' ),
					'filter'     => __( 'Show filter (vegetarian, vegan …)', 'essen-bestellen-speisekarte' ),
					'navigation' => __( 'Show links to the categories', 'essen-bestellen-speisekarte' ),
					'allergens'  => __( 'Show allergens and additives', 'essen-bestellen-speisekarte' ),
					'button'     => __( 'Show order button below the menu', 'essen-bestellen-speisekarte' ),
					'status'     => __( 'Show “open now”', 'essen-bestellen-speisekarte' ),
					'text'       => __( 'Text on the button (empty = “Order online”)', 'essen-bestellen-speisekarte' ),
					'count'      => __( 'Number of reviews', 'essen-bestellen-speisekarte' ),
				)
			) . ';',
			'before'
		);

		$bool = static function ( $default ) {
			return array( 'type' => 'boolean', 'default' => $default );
		};
		$on = static function ( $v ) {
			return $v ? '1' : '0';
		};
		$common = array(
			'api_version'     => 3,
			'category'        => 'widgets',
			'editor_script'   => 'ebsk-blocks',
			'style_handles'   => array( 'ebsk' ),
			'supports'        => array( 'html' => false, 'align' => array( 'wide', 'full' ) ),
		);

		register_block_type(
			'essen-bestellen/speisekarte',
			$common + array(
				'title'           => __( 'Menu', 'essen-bestellen-speisekarte' ),
				'description'     => __( 'Your menu with prices, allergens and labels.', 'essen-bestellen-speisekarte' ),
				'icon'            => 'food',
				'attributes'      => array(
					'kategorie'    => array( 'type' => 'string', 'default' => '' ),
					'bilder'       => $bool( true ),
					'filter'       => $bool( true ),
					'navigation'   => $bool( true ),
					'allergene'    => $bool( true ),
					'bestellknopf' => $bool( true ),
				),
				'render_callback' => static function ( $a ) use ( $on ) {
					return EBSK_Render::menu(
						array(
							'kategorie'    => isset( $a['kategorie'] ) ? $a['kategorie'] : '',
							'bilder'       => $on( ! empty( $a['bilder'] ) ),
							'filter'       => $on( ! empty( $a['filter'] ) ),
							'navigation'   => $on( ! empty( $a['navigation'] ) ),
							'allergene'    => $on( ! empty( $a['allergene'] ) ),
							'bestellknopf' => $on( ! empty( $a['bestellknopf'] ) ),
						)
					);
				},
			)
		);
		register_block_type(
			'essen-bestellen/oeffnungszeiten',
			$common + array(
				'title'           => __( 'Opening hours', 'essen-bestellen-speisekarte' ),
				'description'     => __( 'Opening hours with “open now” and special days.', 'essen-bestellen-speisekarte' ),
				'icon'            => 'clock',
				'attributes'      => array( 'status' => $bool( true ) ),
				'render_callback' => static function ( $a ) use ( $on ) {
					return EBSK_Render::hours( array( 'status' => $on( ! empty( $a['status'] ) ) ) );
				},
			)
		);
		register_block_type(
			'essen-bestellen/bestellknopf',
			$common + array(
				'title'           => __( 'Order button', 'essen-bestellen-speisekarte' ),
				'description'     => __( 'Button that leads to your online ordering page.', 'essen-bestellen-speisekarte' ),
				'icon'            => 'cart',
				'attributes'      => array( 'text' => array( 'type' => 'string', 'default' => '' ) ),
				'render_callback' => static function ( $a ) {
					return EBSK_Render::button( array( 'text' => isset( $a['text'] ) ? $a['text'] : '' ) );
				},
			)
		);
		register_block_type(
			'essen-bestellen/bewertungen',
			$common + array(
				'title'           => __( 'Guest reviews', 'essen-bestellen-speisekarte' ),
				'description'     => __( 'Reviews from guests who ordered via essen-bestellen.com.', 'essen-bestellen-speisekarte' ),
				'icon'            => 'star-filled',
				'attributes'      => array( 'anzahl' => array( 'type' => 'number', 'default' => 5 ) ),
				'render_callback' => static function ( $a ) {
					return EBSK_Render::reviews( array( 'anzahl' => isset( $a['anzahl'] ) ? (int) $a['anzahl'] : 5 ) );
				},
			)
		);
	}
}
