<?php
defined( 'ABSPATH' ) || exit;

/**
 * Reads menu, opening hours and order address from essen-bestellen.com.
 * The answer is kept for a few minutes; if the service cannot be reached, the last good answer is shown.
 */
class EBSK_Remote {
	const CACHE   = 'ebsk_remote';
	const LAST    = 'ebsk_remote_last';
	const ERROR   = 'ebsk_remote_error';
	const SECONDS = 300;

	public static function get() {
		$c = get_transient( self::CACHE );
		if ( is_array( $c ) ) {
			return isset( $c['__failed'] ) ? self::last_data() : $c;
		}
		return self::fetch();
	}

	public static function fetch() {
		$last    = get_option( self::LAST );
		$headers = array(
			'Authorization' => 'Bearer ' . EBSK_Options::get( 'api_key' ),
			'Accept'        => 'application/json',
		);
		if ( is_array( $last ) && ! empty( $last['etag'] ) ) {
			$headers['If-None-Match'] = $last['etag'];
		}
		$res = wp_remote_get(
			EBSK_Options::api_url(),
			array(
				'timeout'    => 6,
				'headers'    => $headers,
				'user-agent' => 'essen-bestellen-speisekarte/' . EBSK_VERSION . '; WordPress',
			)
		);

		$error = '';
		if ( is_wp_error( $res ) ) {
			$error = $res->get_error_message();
		} else {
			$code = (int) wp_remote_retrieve_response_code( $res );
			if ( 304 === $code && is_array( $last ) ) {
				set_transient( self::CACHE, $last['data'], self::SECONDS );
				delete_option( self::ERROR );
				return $last['data'];
			}
			$body = json_decode( wp_remote_retrieve_body( $res ), true );
			if ( 200 === $code && is_array( $body ) && isset( $body['karte'], $body['restaurant'] ) && is_array( $body['karte'] ) ) {
				update_option(
					self::LAST,
					array(
						'etag' => (string) wp_remote_retrieve_header( $res, 'etag' ),
						'data' => $body,
						'time' => time(),
					),
					false
				);
				set_transient( self::CACHE, $body, self::SECONDS );
				delete_option( self::ERROR );
				return $body;
			}
			$error = is_array( $body ) && ! empty( $body['fehler'] ) ? sanitize_text_field( $body['fehler'] ) : sprintf( 'HTTP %d', $code );
			if ( 401 === $code || 403 === $code ) {
				// The key was switched off or renewed: an old copy must not stay online.
				delete_option( self::LAST );
			}
		}
		update_option( self::ERROR, array( 'text' => $error, 'time' => time() ), false );
		// Do not ask again on every page view while the service is unreachable.
		set_transient( self::CACHE, array( '__failed' => 1 ), 60 );
		return self::last_data();
	}

	private static function last_data() {
		$last = get_option( self::LAST );
		return is_array( $last ) && isset( $last['data'] ) ? $last['data'] : null;
	}

	/** For the settings page: time of the last good answer and the last error, if any. */
	public static function state() {
		$last = get_option( self::LAST );
		$err  = get_option( self::ERROR );
		return array(
			'time'  => is_array( $last ) ? (int) $last['time'] : 0,
			'name'  => is_array( $last ) && isset( $last['data']['restaurant']['name'] ) ? (string) $last['data']['restaurant']['name'] : '',
			'error' => is_array( $err ) ? (string) $err['text'] : '',
		);
	}

	public static function forget() {
		delete_transient( self::CACHE );
		delete_option( self::LAST );
		delete_option( self::ERROR );
	}
}
