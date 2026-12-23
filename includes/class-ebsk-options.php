<?php
defined( 'ABSPATH' ) || exit;

/**
 * Plugin settings. One option row, never autoloaded secrets in the front end output.
 */
class EBSK_Options {
	const NAME = 'ebsk_options';
	const DAYS = array( 'mo', 'di', 'mi', 'do', 'fr', 'sa', 'so' );

	public static function defaults() {
		return array(
			'mode'            => 'local', // local | connected
			'api_key'         => '',
			'name'            => '',
			'street'          => '',
			'zip'             => '',
			'city'            => '',
			'phone'           => '',
			'order_url'       => '', // local mode: optional link for the order button
			'hours'           => array(), // day => "11:30-14:30, 17-22"
			'special'         => '', // lines "24.12.2026: 11-14" / "25.12.2026: geschlossen"
			'holiday_from'    => '',
			'holiday_to'      => '',
			'floating_button' => 0,
			'schema'          => 1,
			'color'           => '',
		);
	}

	public static function all() {
		$o = get_option( self::NAME, array() );
		return array_merge( self::defaults(), is_array( $o ) ? $o : array() );
	}

	public static function get( $key ) {
		$o = self::all();
		return isset( $o[ $key ] ) ? $o[ $key ] : null;
	}

	public static function connected() {
		return 'connected' === self::get( 'mode' ) && '' !== self::get( 'api_key' );
	}

	/** Address of the read interface. Can be overridden in wp-config.php for testing. */
	public static function api_url() {
		return defined( 'EBSK_API_URL' ) ? EBSK_API_URL : 'https://essen-bestellen.com/api/v1/karte';
	}

	public static function sanitize( $in ) {
		$old = self::all();
		$in  = is_array( $in ) ? $in : array();
		$out = self::defaults();

		$out['mode'] = ( isset( $in['mode'] ) && 'connected' === $in['mode'] ) ? 'connected' : 'local';

		// An empty key field keeps the stored key (the field never shows it in full).
		$key = isset( $in['api_key'] ) ? trim( sanitize_text_field( wp_unslash( $in['api_key'] ) ) ) : '';
		if ( '' === $key ) {
			$out['api_key'] = empty( $in['api_key_remove'] ) ? $old['api_key'] : '';
		} elseif ( preg_match( '/^eb_[A-Za-z0-9_-]{36}$/', $key ) ) {
			$out['api_key'] = $key;
		} else {
			$out['api_key'] = $old['api_key'];
			add_settings_error( self::NAME, 'key', __( 'The key does not have the expected form (it starts with “eb_”). It was not saved.', 'essen-bestellen-speisekarte' ) );
		}

		foreach ( array( 'name', 'street', 'zip', 'city', 'phone' ) as $f ) {
			$out[ $f ] = isset( $in[ $f ] ) ? sanitize_text_field( wp_unslash( $in[ $f ] ) ) : '';
		}
		$out['order_url'] = isset( $in['order_url'] ) ? esc_url_raw( trim( wp_unslash( $in['order_url'] ) ), array( 'http', 'https' ) ) : '';

		foreach ( self::DAYS as $d ) {
			$raw = isset( $in['hours'][ $d ] ) ? sanitize_text_field( wp_unslash( $in['hours'][ $d ] ) ) : '';
			if ( null === ebsk_parse_times( $raw ) ) {
				add_settings_error( self::NAME, 'hours_' . $d, sprintf( /* translators: %s: what the user typed */ __( 'Opening hours not understood: “%s”. Example: 11:30-14:30, 17-22', 'essen-bestellen-speisekarte' ), $raw ) );
				$raw = isset( $old['hours'][ $d ] ) ? $old['hours'][ $d ] : '';
			}
			$out['hours'][ $d ] = $raw;
		}
		$special = isset( $in['special'] ) ? sanitize_textarea_field( wp_unslash( $in['special'] ) ) : '';
		foreach ( preg_split( '/\R/', $special ) as $line ) {
			if ( '' !== trim( $line ) && null === ebsk_parse_special_line( $line ) ) {
				add_settings_error( self::NAME, 'special', sprintf( /* translators: %s: line typed by the user */ __( 'Special day not understood: “%s”. Example: 24.12.2026: 11-14', 'essen-bestellen-speisekarte' ), $line ) );
			}
		}
		$out['special'] = $special;
		foreach ( array( 'holiday_from', 'holiday_to' ) as $f ) {
			$v         = isset( $in[ $f ] ) ? sanitize_text_field( wp_unslash( $in[ $f ] ) ) : '';
			$out[ $f ] = preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ? $v : '';
		}

		$out['floating_button'] = empty( $in['floating_button'] ) ? 0 : 1;
		$out['schema']          = empty( $in['schema'] ) ? 0 : 1;
		$color                  = isset( $in['color'] ) ? sanitize_hex_color( wp_unslash( $in['color'] ) ) : '';
		$out['color']           = $color ? $color : '';

		EBSK_Remote::forget();
		return $out;
	}
}
