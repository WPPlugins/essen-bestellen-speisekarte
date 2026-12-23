<?php
defined( 'ABSPATH' ) || exit;

/** Front end output: menu, opening hours, order button, reviews, structured data. */
class EBSK_Render {
	private static $menu_shown = false;

	public static function hooks() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'enqueue_block_assets', array( __CLASS__, 'assets' ) );
		add_action( 'wp_footer', array( __CLASS__, 'footer' ) );
	}

	public static function assets() {
		wp_register_style( 'ebsk', EBSK_URL . 'assets/css/frontend.css', array(), EBSK_VERSION );
		wp_register_script( 'ebsk', EBSK_URL . 'assets/js/frontend.js', array(), EBSK_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	private static function open( $class ) {
		wp_enqueue_style( 'ebsk' );
		$d     = EBSK_Data::get();
		$color = EBSK_Options::get( 'color' );
		if ( ! $color && $d && ! empty( $d['restaurant']['farbe'] ) ) {
			$color = sanitize_hex_color( $d['restaurant']['farbe'] );
		}
		return '<div class="ebsk ' . esc_attr( $class ) . '"' . ( $color ? ' style="--ebsk-accent:' . esc_attr( $color ) . '"' : '' ) . '>';
	}

	/** Shown to editors only, so visitors never see a set-up hint. */
	private static function hint( $text ) {
		return current_user_can( 'edit_posts' ) ? '<p class="ebsk-hint">' . esc_html( $text ) . '</p>' : '';
	}

	private static function no_data() {
		wp_enqueue_style( 'ebsk' );
		return self::hint(
			EBSK_Options::connected()
				? __( 'The menu could not be loaded from essen-bestellen.com. Please check the key under Speisekarte → Settings.', 'essen-bestellen-speisekarte' )
				: __( 'No dishes yet. Add them under Speisekarte → Dishes.', 'essen-bestellen-speisekarte' )
		);
	}

	public static function flag( $v ) {
		return ! in_array( strtolower( (string) $v ), array( '0', 'false', 'no', 'nein', 'off', '' ), true );
	}

	/** Surcharge of an extra or option: "+1,50 €", "from +1,50 €", "−2,00 €"; empty if free. */
	private static function surcharge( $o ) {
		$p = isset( $o['preis'] ) ? (int) $o['preis'] : 0;
		if ( 0 === $p ) {
			return '';
		}
		$t = ( $p > 0 ? '+' : "\u{2212}" ) . ebsk_money( abs( $p ) );
		/* translators: %s: surcharge, e.g. +1,50 € */
		return ! empty( $o['ab'] ) ? sprintf( __( 'from %s', 'essen-bestellen-speisekarte' ), $t ) : $t;
	}

	/** Extras and choices with a rule (toppings, sauces, sides …) of one dish, folded up below the description. */
	private static function choices_html( $g ) {
		$named = static function ( $list ) {
			return array_values( array_filter( (array) $list, static function ( $o ) { return is_array( $o ) && isset( $o['name'] ) && '' !== $o['name']; } ) );
		};
		$line  = static function ( $title, $rule, $options ) {
			$items = array();
			foreach ( $options as $o ) {
				$s       = self::surcharge( $o );
				$items[] = esc_html( $o['name'] ) . ( $s ? ' <span class="ebsk-choice-price">' . esc_html( $s ) . '</span>' : '' );
			}
			return '<p class="ebsk-choice"><strong>' . esc_html( $title ) . '</strong>' . ( $rule ? ' <span class="ebsk-choice-rule">(' . esc_html( $rule ) . ')</span>' : '' ) . ': ' . implode( ' · ', $items ) . '</p>';
		};
		$h = '';
		foreach ( $named( isset( $g['auswahl'] ) ? $g['auswahl'] : array() ) as $group ) {
			$options = $named( isset( $group['optionen'] ) ? $group['optionen'] : array() );
			if ( $options ) {
				$h .= $line( $group['name'], isset( $group['regel'] ) ? (string) $group['regel'] : '', $options );
			}
		}
		$extras = $named( isset( $g['extras'] ) ? $g['extras'] : array() );
		if ( $extras ) {
			$h .= $line( __( 'Extras', 'essen-bestellen-speisekarte' ), '', $extras );
		}
		return $h ? '<details class="ebsk-choices"><summary>' . esc_html__( 'Extras and options', 'essen-bestellen-speisekarte' ) . '</summary>' . $h . '</details>' : '';
	}

	public static function menu( $a ) {
		$a = shortcode_atts(
			array(
				'kategorie'    => '',
				'bilder'       => '1',
				'filter'       => '1',
				'navigation'   => '1',
				'allergene'    => '1',
				'bestellknopf' => '1',
			),
			(array) $a
		);
		$d = EBSK_Data::get();
		if ( ! $d || empty( $d['karte'] ) ) {
			return self::no_data();
		}
		$cats = $d['karte'];
		if ( '' !== trim( $a['kategorie'] ) ) {
			$want = array_map( 'trim', explode( ',', mb_strtolower( $a['kategorie'] ) ) );
			$cats = array_values( array_filter( $cats, static function ( $c ) use ( $want ) { return in_array( mb_strtolower( $c['name'] ), $want, true ); } ) );
			if ( ! $cats ) {
				return self::hint( __( 'No category with this name was found.', 'essen-bestellen-speisekarte' ) );
			}
		}
		self::$menu_shown = true;
		$labels    = EBSK_Data::labels();
		$allergens = EBSK_Data::allergens();
		$additives = EBSK_Data::additives();
		$url       = EBSK_Data::order_url();
		$now       = ebsk_now();

		$used = array();
		foreach ( $cats as $c ) {
			foreach ( $c['gerichte'] as $g ) {
				foreach ( (array) $g['merkmale'] as $m ) {
					$used[ $m ] = true;
				}
			}
		}

		$h = self::open( 'ebsk-menu' );
		if ( self::flag( $a['filter'] ) && $used ) {
			wp_enqueue_script( 'ebsk' );
			$h .= '<div class="ebsk-filter" role="group" aria-label="' . esc_attr__( 'Filter dishes', 'essen-bestellen-speisekarte' ) . '">';
			$h .= '<button type="button" class="ebsk-chip is-active" data-ebsk-filter="" aria-pressed="true">' . esc_html__( 'All', 'essen-bestellen-speisekarte' ) . '</button>';
			foreach ( $labels as $id => $name ) {
				if ( isset( $used[ $id ] ) || ( 'vegetarisch' === $id && isset( $used['vegan'] ) ) ) {
					$h .= '<button type="button" class="ebsk-chip" data-ebsk-filter="' . esc_attr( $id ) . '" aria-pressed="false">' . esc_html( $name ) . '</button>';
				}
			}
			$h .= '</div>';
		}
		if ( self::flag( $a['navigation'] ) && count( $cats ) > 1 ) {
			$h .= '<nav class="ebsk-nav" aria-label="' . esc_attr__( 'Menu categories', 'essen-bestellen-speisekarte' ) . '">';
			foreach ( $cats as $c ) {
				if ( '' !== $c['name'] ) {
					$h .= '<a href="#ebsk-' . esc_attr( $c['id'] ) . '">' . esc_html( $c['name'] ) . '</a>';
				}
			}
			$h .= '</nav>';
		}

		foreach ( $cats as $c ) {
			$h .= '<section class="ebsk-cat" id="ebsk-' . esc_attr( $c['id'] ) . '">';
			if ( '' !== $c['name'] ) {
				$h .= '<h3 class="ebsk-cat-name">' . esc_html( $c['name'] ) . '</h3>';
			}
			if ( ! empty( $c['zeiten']['text'] ) ) {
				$available = ebsk_category_now( $c['zeiten'], $now );
				/* translators: %s: days and times, e.g. "Mo–Fr 11:00–14:00 Uhr" */
				$h .= '<p class="ebsk-cat-times' . ( $available ? '' : ' is-off' ) . '">' . esc_html( sprintf( __( 'Only %s', 'essen-bestellen-speisekarte' ), $c['zeiten']['text'] ) ) . '</p>';
			}
			$h .= '<ul class="ebsk-dishes">';
			foreach ( $c['gerichte'] as $g ) {
				$marks = (array) $g['merkmale'];
				$sold  = ! empty( $g['ausverkauft'] );
				$h    .= '<li class="ebsk-dish' . ( $sold ? ' is-soldout' : '' ) . '" data-ebsk-labels="' . esc_attr( implode( ' ', $marks ) ) . '">';
				if ( self::flag( $a['bilder'] ) && ! empty( $g['bild'] ) ) {
					$h .= '<figure class="ebsk-dish-image"><img src="' . esc_url( $g['bild'] ) . '" alt="' . esc_attr( $g['name'] ) . '" loading="lazy" decoding="async" width="160" height="160">';
					if ( ! empty( $g['bildSymbol'] ) ) {
						$h .= '<figcaption>' . esc_html__( 'Symbolic image', 'essen-bestellen-speisekarte' ) . '</figcaption>';
					}
					$h .= '</figure>';
				}
				$h .= '<div class="ebsk-dish-body"><div class="ebsk-dish-head"><span class="ebsk-dish-name">' . esc_html( $g['name'] ) . '</span>';
				foreach ( $marks as $m ) {
					if ( isset( $labels[ $m ] ) ) {
						$h .= ' <span class="ebsk-label ebsk-label-' . esc_attr( $m ) . '">' . esc_html( $labels[ $m ] ) . '</span>';
					}
				}
				if ( $sold ) {
					$h .= ' <span class="ebsk-label ebsk-label-soldout">' . esc_html__( 'Sold out today', 'essen-bestellen-speisekarte' ) . '</span>';
				}
				$variants = array_values( array_filter( (array) $g['varianten'], static function ( $v ) { return is_array( $v ) && isset( $v['name'], $v['preis'] ); } ) );
				if ( ! $variants ) {
					$h .= '<span class="ebsk-dish-price">' . esc_html( ebsk_money( $g['preis'] ) ) . '</span>';
				}
				$h .= '</div>';
				if ( ! empty( $g['beschreibung'] ) ) {
					$h .= '<p class="ebsk-dish-desc">' . esc_html( $g['beschreibung'] ) . '</p>';
				}
				if ( $variants ) {
					$h .= '<ul class="ebsk-variants">';
					foreach ( $variants as $v ) {
						$h .= '<li><span>' . esc_html( $v['name'] ) . '</span><span class="ebsk-dish-price">' . esc_html( ebsk_money( $v['preis'] ) ) . '</span></li>';
					}
					$h .= '</ul>';
				}
				$h .= self::choices_html( $g );
				if ( self::flag( $a['allergene'] ) ) {
					$parts = array();
					$al    = array();
					foreach ( (array) $g['allergene'] as $x ) {
						$al[] = isset( $allergens[ $x ] ) ? $allergens[ $x ] : $x;
					}
					$ad = array();
					foreach ( (array) $g['zusatzstoffe'] as $x ) {
						$ad[] = isset( $additives[ $x ] ) ? $additives[ $x ] : $x;
					}
					if ( $al ) {
						/* translators: %s: list of allergens */
						$parts[] = sprintf( __( 'Allergens: %s', 'essen-bestellen-speisekarte' ), implode( ', ', $al ) );
					}
					if ( $ad ) {
						/* translators: %s: list of additives */
						$parts[] = sprintf( __( 'Additives: %s', 'essen-bestellen-speisekarte' ), implode( ', ', $ad ) );
					}
					if ( ! empty( $g['weitereHinweise'] ) ) {
						$parts[] = $g['weitereHinweise'];
					}
					if ( $parts ) {
						$h .= '<p class="ebsk-dish-allergens">' . esc_html( implode( ' · ', $parts ) ) . '</p>';
					}
				}
				$h .= '</div></li>';
			}
			$h .= '</ul></section>';
		}
		if ( self::flag( $a['bestellknopf'] ) && $url ) {
			$h .= '<p class="ebsk-menu-order">' . self::button_html( '' ) . '</p>';
		}
		return $h . '</div>';
	}

	private static function button_html( $text ) {
		$url = EBSK_Data::order_url();
		if ( ! $url ) {
			return '';
		}
		$text = '' !== $text ? $text : __( 'Order online', 'essen-bestellen-speisekarte' );
		return '<a class="ebsk-button" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $text ) . '</a>';
	}

	public static function button( $a ) {
		$a = shortcode_atts( array( 'text' => '' ), (array) $a );
		$b = self::button_html( sanitize_text_field( $a['text'] ) );
		if ( ! $b ) {
			wp_enqueue_style( 'ebsk' );
			return self::hint( __( 'No order address yet. Connect essen-bestellen.com or enter a link under Speisekarte → Settings.', 'essen-bestellen-speisekarte' ) );
		}
		return self::open( 'ebsk-button-wrap' ) . $b . '</div>';
	}

	/** "today at 17:00", "tomorrow at 11:00", "on Friday at 11:00", "on 05.01. at 11:00". */
	private static function next_text( $next ) {
		global $wp_locale;
		$time = $next['von'];
		if ( 0 === $next['in'] ) {
			/* translators: %s: time */
			return sprintf( __( 'opens today at %s', 'essen-bestellen-speisekarte' ), $time );
		}
		if ( 1 === $next['in'] ) {
			/* translators: %s: time */
			return sprintf( __( 'opens tomorrow at %s', 'essen-bestellen-speisekarte' ), $time );
		}
		$ts = strtotime( $next['tag'] . ' 12:00:00 UTC' );
		/* translators: 1: weekday or date, 2: time */
		return sprintf( __( 'opens on %1$s at %2$s', 'essen-bestellen-speisekarte' ), $next['in'] < 7 ? $wp_locale->get_weekday( (int) gmdate( 'w', $ts ) ) : gmdate( 'd.m.', $ts ), $time );
	}

	private static function times_text( $pairs ) {
		if ( ! $pairs ) {
			return __( 'Closed', 'essen-bestellen-speisekarte' );
		}
		$out = array();
		foreach ( $pairs as $p ) {
			$out[] = $p[0] . '–' . $p[1];
		}
		return implode( ', ', $out );
	}

	public static function hours( $a ) {
		global $wp_locale;
		$a = shortcode_atts( array( 'status' => '1' ), (array) $a );
		$d = EBSK_Data::get();
		$o = $d && isset( $d['oeffnung'] ) ? $d['oeffnung'] : null;
		if ( ! $o || empty( $o['wochenzeiten'] ) ) {
			wp_enqueue_style( 'ebsk' );
			return self::hint( __( 'No opening hours yet.', 'essen-bestellen-speisekarte' ) );
		}
		$now = ebsk_now();
		$h   = self::open( 'ebsk-hours' );
		if ( self::flag( $a['status'] ) ) {
			$s = ebsk_status( $o, $now );
			if ( null !== $s['open'] ) {
				$h .= '<p class="ebsk-status ' . ( $s['open'] ? 'is-open' : 'is-closed' ) . '">';
				$h .= esc_html( $s['open'] ? __( 'Open now', 'essen-bestellen-speisekarte' ) : __( 'Closed now', 'essen-bestellen-speisekarte' ) );
				if ( ! $s['open'] && $s['next'] ) {
					$h .= ' – ' . esc_html( self::next_text( $s['next'] ) );
				}
				$h .= '</p>';
			}
		}
		$today = (int) $now->format( 'N' ) - 1;
		$h    .= '<table class="ebsk-hours-table"><tbody>';
		foreach ( EBSK_Options::DAYS as $i => $day ) {
			$pairs = isset( $o['wochenzeiten'][ $day ] ) ? (array) $o['wochenzeiten'][ $day ] : array();
			$h    .= '<tr' . ( $i === $today ? ' class="is-today"' : '' ) . '><th scope="row">' . esc_html( $wp_locale->get_weekday( ( $i + 1 ) % 7 ) ) . '</th><td>' . esc_html( self::times_text( $pairs ) ) . '</td></tr>';
		}
		$h .= '</tbody></table>';
		if ( ! empty( $o['ferien']['von'] ) ) {
			/* translators: 1: first day, 2: last day */
			$h .= '<p class="ebsk-holiday">' . esc_html( sprintf( __( 'Closed for holidays from %1$s to %2$s.', 'essen-bestellen-speisekarte' ), self::date( $o['ferien']['von'] ), self::date( $o['ferien']['bis'] ) ) ) . '</p>';
		}
		$special = array_slice( (array) ( isset( $o['sonderzeiten'] ) ? $o['sonderzeiten'] : array() ), 0, 8 );
		if ( $special ) {
			$h .= '<p class="ebsk-special-title">' . esc_html__( 'Different hours', 'essen-bestellen-speisekarte' ) . '</p><table class="ebsk-hours-table ebsk-special"><tbody>';
			foreach ( $special as $s ) {
				$h .= '<tr><th scope="row">' . esc_html( self::date( $s['tag'] ) ) . '</th><td>' . esc_html( self::times_text( (array) $s['zeiten'] ) ) . '</td></tr>';
			}
			$h .= '</tbody></table>';
		}
		return $h . '</div>';
	}

	private static function date( $iso ) {
		$ts = strtotime( $iso . ' 12:00:00 UTC' );
		return $ts ? gmdate( 'd.m.Y', $ts ) : '';
	}

	public static function reviews( $a ) {
		$a = shortcode_atts( array( 'anzahl' => '5' ), (array) $a );
		$d = EBSK_Data::get();
		$b = $d && ! empty( $d['bewertungen'] ) ? $d['bewertungen'] : null;
		if ( ! $b || empty( $b['anzahl'] ) ) {
			wp_enqueue_style( 'ebsk' );
			return self::hint( __( 'No reviews yet. Reviews come from orders placed via essen-bestellen.com.', 'essen-bestellen-speisekarte' ) );
		}
		$h = self::open( 'ebsk-reviews' );
		/* translators: 1: average rating, 2: number of reviews */
		$h .= '<p class="ebsk-reviews-sum">' . self::stars( $b['schnitt'] ) . ' ' . esc_html( sprintf( _n( '%1$s out of 5 – %2$s review', '%1$s out of 5 – %2$s reviews', (int) $b['anzahl'], 'essen-bestellen-speisekarte' ), number_format_i18n( (float) $b['schnitt'], 1 ), number_format_i18n( (int) $b['anzahl'] ) ) ) . '</p>';
		$list = array_slice( (array) $b['neueste'], 0, max( 0, min( 10, (int) $a['anzahl'] ) ) );
		if ( $list ) {
			$h .= '<ul class="ebsk-reviews-list">';
			foreach ( $list as $r ) {
				$h .= '<li>' . self::stars( $r['sterne'] ) . ' <span class="ebsk-review-name">' . esc_html( $r['name'] ) . '</span>';
				if ( ! empty( $r['text'] ) ) {
					$h .= '<p>' . esc_html( $r['text'] ) . '</p>';
				}
				$h .= '</li>';
			}
			$h .= '</ul>';
		}
		return $h . '</div>';
	}

	private static function stars( $n ) {
		$n = max( 0, min( 5, (int) round( (float) $n ) ) );
		/* translators: %d: number of stars */
		return '<span class="ebsk-stars" role="img" aria-label="' . esc_attr( sprintf( __( '%d out of 5 stars', 'essen-bestellen-speisekarte' ), $n ) ) . '">' . str_repeat( '★', $n ) . str_repeat( '☆', 5 - $n ) . '</span>';
	}

	public static function footer() {
		if ( EBSK_Options::get( 'floating_button' ) && ! is_admin() ) {
			$b = self::button_html( '' );
			if ( $b ) {
				echo self::open( 'ebsk-floating' ) . $b . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts.
			}
		}
		if ( self::$menu_shown && EBSK_Options::get( 'schema' ) ) {
			$schema = self::schema();
			if ( $schema ) {
				echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON with tags encoded.
			}
		}
	}

	/** Restaurant with menu and opening hours for search engines (schema.org). */
	public static function schema() {
		$d = EBSK_Data::get();
		if ( ! $d || empty( $d['karte'] ) ) {
			return null;
		}
		$r        = $d['restaurant'];
		$sections = array();
		foreach ( $d['karte'] as $c ) {
			$items = array();
			foreach ( $c['gerichte'] as $g ) {
				$prices = array();
				foreach ( (array) $g['varianten'] as $v ) {
					if ( isset( $v['preis'] ) ) {
						$prices[] = (int) $v['preis'];
					}
				}
				$item = array(
					'@type'  => 'MenuItem',
					'name'   => $g['name'],
					'offers' => array(
						'@type'         => 'Offer',
						'price'         => number_format( ( $prices ? min( $prices ) : (int) $g['preis'] ) / 100, 2, '.', '' ),
						'priceCurrency' => 'EUR',
					),
				);
				if ( ! empty( $g['beschreibung'] ) ) {
					$item['description'] = $g['beschreibung'];
				}
				if ( ! empty( $g['bild'] ) ) {
					$item['image'] = $g['bild'];
				}
				$diet = array();
				if ( in_array( 'vegan', (array) $g['merkmale'], true ) ) {
					$diet[] = 'https://schema.org/VeganDiet';
				}
				if ( array_intersect( array( 'vegan', 'vegetarisch' ), (array) $g['merkmale'] ) ) {
					$diet[] = 'https://schema.org/VegetarianDiet';
				}
				if ( in_array( 'halal', (array) $g['merkmale'], true ) ) {
					$diet[] = 'https://schema.org/HalalDiet';
				}
				if ( $diet ) {
					$item['suitableForDiet'] = $diet;
				}
				$items[] = $item;
			}
			$sections[] = array(
				'@type'       => 'MenuSection',
				'name'        => '' !== $c['name'] ? $c['name'] : __( 'Menu', 'essen-bestellen-speisekarte' ),
				'hasMenuItem' => $items,
			);
		}
		$s = array(
			'@context' => 'https://schema.org',
			'@type'    => 'Restaurant',
			'name'     => $r['name'],
			'url'      => home_url( '/' ),
			'hasMenu'  => array(
				'@type'          => 'Menu',
				'hasMenuSection' => $sections,
			),
		);
		if ( ! empty( $r['strasse'] ) || ! empty( $r['ort'] ) ) {
			$s['address'] = array(
				'@type'           => 'PostalAddress',
				'streetAddress'   => $r['strasse'],
				'postalCode'      => $r['plz'],
				'addressLocality' => $r['ort'],
				'addressCountry'  => 'DE',
			);
		}
		if ( ! empty( $r['telefon'] ) ) {
			$s['telephone'] = $r['telefon'];
		}
		if ( ! empty( $r['kueche'] ) ) {
			$s['servesCuisine'] = $r['kueche'];
		}
		$names = array( 'mo' => 'Monday', 'di' => 'Tuesday', 'mi' => 'Wednesday', 'do' => 'Thursday', 'fr' => 'Friday', 'sa' => 'Saturday', 'so' => 'Sunday' );
		$spec  = array();
		foreach ( (array) ( isset( $d['oeffnung']['wochenzeiten'] ) ? $d['oeffnung']['wochenzeiten'] : array() ) as $day => $pairs ) {
			foreach ( (array) $pairs as $p ) {
				if ( isset( $names[ $day ] ) ) {
					$spec[] = array(
						'@type'     => 'OpeningHoursSpecification',
						'dayOfWeek' => 'https://schema.org/' . $names[ $day ],
						'opens'     => $p[0],
						'closes'    => $p[1],
					);
				}
			}
		}
		if ( $spec ) {
			$s['openingHoursSpecification'] = $spec;
		}
		if ( ! empty( $d['bewertungen']['anzahl'] ) ) {
			$s['aggregateRating'] = array(
				'@type'       => 'AggregateRating',
				'ratingValue' => (float) $d['bewertungen']['schnitt'],
				'reviewCount' => (int) $d['bewertungen']['anzahl'],
			);
		}
		$url = EBSK_Data::order_url();
		if ( $url ) {
			$s['potentialAction'] = array(
				'@type'  => 'OrderAction',
				'target' => $url,
			);
		}
		return $s;
	}
}
