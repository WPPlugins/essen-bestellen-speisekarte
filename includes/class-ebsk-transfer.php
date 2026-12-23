<?php
defined( 'ABSPATH' ) || exit;

/**
 * “Activate online ordering”: sends an enquiry together with the menu maintained in WordPress to
 * essen-bestellen.com, so the restaurant does not have to type its menu a second time.
 * Nothing is sent before an administrator fills in the form and presses the button.
 */
class EBSK_Transfer {
	const DONE   = 'ebsk_transfer_done';
	const NOTICE = 'ebsk_transfer_notice';

	public static function hooks() {
		add_action( 'admin_post_ebsk_transfer', array( __CLASS__, 'handle' ) );
	}

	public static function url() {
		return defined( 'EBSK_TRANSFER_URL' ) ? EBSK_TRANSFER_URL : 'https://essen-bestellen.com/api/v1/uebernahme';
	}

	/** What is sent: restaurant, contact, opening hours and the menu. No photos, no visitor data. */
	public static function payload( $contact ) {
		$d     = EBSK_Local::data();
		$karte = array();
		foreach ( $d['karte'] as $c ) {
			$dishes = array();
			foreach ( $c['gerichte'] as $g ) {
				$dishes[] = array(
					'name'            => $g['name'],
					'beschreibung'    => $g['beschreibung'],
					'preis'           => (int) $g['preis'],
					'varianten'       => $g['varianten'],
					'allergene'       => $g['allergene'],
					'zusatzstoffe'    => $g['zusatzstoffe'],
					'weitereHinweise' => $g['weitereHinweise'],
					'merkmale'        => $g['merkmale'],
				);
			}
			$karte[] = array(
				'name'     => $c['name'],
				'gerichte' => $dishes,
			);
		}
		return array(
			'quelle'      => 'wordpress',
			'website'     => home_url( '/' ),
			'datenschutz' => true,
			'restaurant'  => array(
				'name'    => $d['restaurant']['name'],
				'strasse' => $d['restaurant']['strasse'],
				'plz'     => $d['restaurant']['plz'],
				'ort'     => $d['restaurant']['ort'],
			),
			'kontakt'     => array(
				'name'    => $contact['name'],
				'email'   => $contact['email'],
				'telefon' => $contact['phone'],
			),
			'nachricht'   => $contact['message'],
			'oeffnung'    => array( 'wochenzeiten' => $d['oeffnung']['wochenzeiten'] ? (object) $d['oeffnung']['wochenzeiten'] : null ),
			'karte'       => $karte,
		);
	}

	public static function counts() {
		$d = EBSK_Local::data();
		$n = 0;
		foreach ( $d['karte'] as $c ) {
			$n += count( $c['gerichte'] );
		}
		return array( count( $d['karte'] ), $n );
	}

	public static function handle() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'essen-bestellen-speisekarte' ), 403 );
		}
		check_admin_referer( 'ebsk_transfer' );
		$contact = array(
			'name'    => isset( $_POST['ebsk_contact_name'] ) ? sanitize_text_field( wp_unslash( $_POST['ebsk_contact_name'] ) ) : '',
			'email'   => isset( $_POST['ebsk_contact_email'] ) ? sanitize_email( wp_unslash( $_POST['ebsk_contact_email'] ) ) : '',
			'phone'   => isset( $_POST['ebsk_contact_phone'] ) ? sanitize_text_field( wp_unslash( $_POST['ebsk_contact_phone'] ) ) : '',
			'message' => isset( $_POST['ebsk_contact_message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ebsk_contact_message'] ) ) : '',
		);
		$error = '';
		if ( empty( $_POST['ebsk_consent'] ) ) {
			$error = __( 'Please confirm that the data may be sent to essen-bestellen.com.', 'essen-bestellen-speisekarte' );
		} elseif ( '' === $contact['name'] || ! is_email( $contact['email'] ) || '' === $contact['phone'] ) {
			$error = __( 'Please enter your name, e-mail address and phone number.', 'essen-bestellen-speisekarte' );
		} else {
			$res = wp_remote_post(
				self::url(),
				array(
					'timeout'    => 15,
					'headers'    => array( 'Content-Type' => 'application/json' ),
					'user-agent' => 'essen-bestellen-speisekarte/' . EBSK_VERSION . '; WordPress',
					'body'       => wp_json_encode( self::payload( $contact ) ),
				)
			);
			if ( is_wp_error( $res ) ) {
				$error = $res->get_error_message();
			} elseif ( 201 !== (int) wp_remote_retrieve_response_code( $res ) ) {
				$body  = json_decode( wp_remote_retrieve_body( $res ), true );
				$error = is_array( $body ) && ! empty( $body['fehler'] ) ? sanitize_text_field( $body['fehler'] ) : sprintf( 'HTTP %d', (int) wp_remote_retrieve_response_code( $res ) );
			}
		}
		if ( $error ) {
			set_transient( self::NOTICE . get_current_user_id(), array( 'error' => $error, 'fields' => $contact ), 300 );
		} else {
			update_option( self::DONE, time(), false );
			set_transient( self::NOTICE . get_current_user_id(), array( 'ok' => 1 ), 300 );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=ebsk#ebsk-transfer' ) );
		exit;
	}

	/** The card on the settings page (stand-alone mode only). */
	public static function card() {
		$key    = self::NOTICE . get_current_user_id();
		$notice = get_transient( $key );
		delete_transient( $key );
		$f      = is_array( $notice ) && isset( $notice['fields'] ) ? $notice['fields'] : array();
		$user   = wp_get_current_user();
		$o      = EBSK_Options::all();
		$done   = (int) get_option( self::DONE );
		list( $cats, $dishes ) = self::counts();
		$val    = static function ( $k, $fallback ) use ( $f ) {
			return isset( $f[ $k ] ) ? $f[ $k ] : $fallback;
		};
		?>
		<div class="card" id="ebsk-transfer" style="max-width:52em">
			<h2 class="title"><?php esc_html_e( 'Take orders on your own website', 'essen-bestellen-speisekarte' ); ?></h2>
			<p><?php esc_html_e( 'With essen-bestellen.com your guests order directly from you – without commission per order. You get an ordering page, the order inbox for your kitchen, a view for drivers and online payment. This plugin then shows the menu from there and adds order buttons.', 'essen-bestellen-speisekarte' ); ?>
				<a href="https://essen-bestellen.com/partner?quelle=wordpress" target="_blank" rel="noopener"><?php esc_html_e( 'Learn more about online ordering', 'essen-bestellen-speisekarte' ); ?></a></p>
			<?php if ( is_array( $notice ) && ! empty( $notice['ok'] ) ) : ?>
				<p class="notice notice-success inline" style="padding:.6em .9em"><?php esc_html_e( 'Thank you – your enquiry and your menu have been sent. We will get in touch with you.', 'essen-bestellen-speisekarte' ); ?></p>
			<?php elseif ( is_array( $notice ) && ! empty( $notice['error'] ) ) : ?>
				<p class="notice notice-error inline" style="padding:.6em .9em"><?php /* translators: %s: error message */ echo esc_html( sprintf( __( 'Not sent: %s', 'essen-bestellen-speisekarte' ), $notice['error'] ) ); ?></p>
			<?php elseif ( $done ) : ?>
				<p class="description"><?php /* translators: %s: date */ echo esc_html( sprintf( __( 'You sent an enquiry on %s.', 'essen-bestellen-speisekarte' ), wp_date( get_option( 'date_format' ), $done ) ) ); ?></p>
			<?php endif; ?>
			<details <?php echo ( is_array( $notice ) && ! empty( $notice['error'] ) ) ? 'open' : ''; ?>>
				<summary style="cursor:pointer;font-weight:600;padding:.4em 0"><?php esc_html_e( 'Send a non-binding enquiry with my menu', 'essen-bestellen-speisekarte' ); ?></summary>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="ebsk_transfer">
					<?php wp_nonce_field( 'ebsk_transfer' ); ?>
					<p><?php /* translators: 1: number of categories, 2: number of dishes */ echo esc_html( sprintf( __( 'Your menu (%1$d categories, %2$d dishes), your opening hours and the restaurant address from the settings below are sent along, so nobody has to type them again. Photos are not sent.', 'essen-bestellen-speisekarte' ), $cats, $dishes ) ); ?></p>
					<table class="form-table" role="presentation">
						<tr><th scope="row"><label for="ebsk_contact_name"><?php esc_html_e( 'Your name', 'essen-bestellen-speisekarte' ); ?></label></th><td><input type="text" id="ebsk_contact_name" name="ebsk_contact_name" class="regular-text" required maxlength="120" value="<?php echo esc_attr( $val( 'name', $user->display_name ) ); ?>"></td></tr>
						<tr><th scope="row"><label for="ebsk_contact_email"><?php esc_html_e( 'E-mail', 'essen-bestellen-speisekarte' ); ?></label></th><td><input type="email" id="ebsk_contact_email" name="ebsk_contact_email" class="regular-text" required maxlength="200" value="<?php echo esc_attr( $val( 'email', $user->user_email ) ); ?>"></td></tr>
						<tr><th scope="row"><label for="ebsk_contact_phone"><?php esc_html_e( 'Phone', 'essen-bestellen-speisekarte' ); ?></label></th><td><input type="tel" id="ebsk_contact_phone" name="ebsk_contact_phone" class="regular-text" required maxlength="30" value="<?php echo esc_attr( $val( 'phone', $o['phone'] ) ); ?>"></td></tr>
						<tr><th scope="row"><label for="ebsk_contact_message"><?php esc_html_e( 'Message (optional)', 'essen-bestellen-speisekarte' ); ?></label></th><td><textarea id="ebsk_contact_message" name="ebsk_contact_message" rows="3" class="large-text" maxlength="2000"><?php echo esc_textarea( $val( 'message', '' ) ); ?></textarea></td></tr>
					</table>
					<p><label><input type="checkbox" name="ebsk_consent" value="1" required> <?php esc_html_e( 'I agree that these details and my menu are sent to essen-bestellen.com (VersaMedia UG) to answer my enquiry.', 'essen-bestellen-speisekarte' ); ?></label>
						<a href="https://essen-bestellen.com/datenschutz" target="_blank" rel="noopener"><?php esc_html_e( 'Privacy policy', 'essen-bestellen-speisekarte' ); ?></a></p>
					<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Send enquiry and menu', 'essen-bestellen-speisekarte' ); ?></button></p>
				</form>
			</details>
		</div>
		<?php
	}
}
