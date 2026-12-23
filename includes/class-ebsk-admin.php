<?php
defined( 'ABSPATH' ) || exit;

/** Admin: menu, settings page, fields of a dish and of a category. */
class EBSK_Admin {
	public static function hooks() {
		if ( ! is_admin() ) {
			return;
		}
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'settings' ) );
		add_action( 'add_meta_boxes_' . EBSK_Local::TYPE, array( __CLASS__, 'boxes' ) );
		add_action( 'save_post_' . EBSK_Local::TYPE, array( __CLASS__, 'save_dish' ) );
		add_action( EBSK_Local::TAX . '_add_form_fields', array( __CLASS__, 'term_add' ) );
		add_action( EBSK_Local::TAX . '_edit_form_fields', array( __CLASS__, 'term_edit' ) );
		add_action( 'created_' . EBSK_Local::TAX, array( __CLASS__, 'term_save' ) );
		add_action( 'edited_' . EBSK_Local::TAX, array( __CLASS__, 'term_save' ) );
		add_filter( 'parent_file', array( __CLASS__, 'parent_file' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( EBSK_FILE ), array( __CLASS__, 'links' ) );
		add_filter( 'manage_' . EBSK_Local::TYPE . '_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_' . EBSK_Local::TYPE . '_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	public static function menu() {
		add_menu_page( __( 'Menu', 'essen-bestellen-speisekarte' ), __( 'Speisekarte', 'essen-bestellen-speisekarte' ), 'manage_options', 'ebsk', array( __CLASS__, 'page' ), 'dashicons-food', 26 );
		if ( ! EBSK_Options::connected() ) {
			add_submenu_page( 'ebsk', __( 'Menu categories', 'essen-bestellen-speisekarte' ), __( 'Categories', 'essen-bestellen-speisekarte' ), 'manage_categories', 'edit-tags.php?taxonomy=' . EBSK_Local::TAX . '&post_type=' . EBSK_Local::TYPE );
		}
		add_submenu_page( 'ebsk', __( 'Settings', 'essen-bestellen-speisekarte' ), __( 'Settings', 'essen-bestellen-speisekarte' ), 'manage_options', 'ebsk', array( __CLASS__, 'page' ) );
	}

	public static function parent_file( $parent ) {
		$screen = get_current_screen();
		return $screen && EBSK_Local::TAX === $screen->taxonomy ? 'ebsk' : $parent;
	}

	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'admin.php?page=ebsk' ) ) . '">' . esc_html__( 'Settings', 'essen-bestellen-speisekarte' ) . '</a>' );
		return $links;
	}

	public static function settings() {
		register_setting( 'ebsk', EBSK_Options::NAME, array( 'type' => 'array', 'sanitize_callback' => array( 'EBSK_Options', 'sanitize' ) ) );
	}

	public static function columns( $cols ) {
		$new = array();
		foreach ( $cols as $k => $v ) {
			$new[ $k ] = $v;
			if ( 'title' === $k ) {
				$new['ebsk_price'] = __( 'Price', 'essen-bestellen-speisekarte' );
			}
		}
		return $new;
	}

	public static function column( $col, $id ) {
		if ( 'ebsk_price' !== $col ) {
			return;
		}
		$variants = EBSK_Local::variants( $id );
		if ( $variants ) {
			$parts = array();
			foreach ( $variants as $v ) {
				$parts[] = $v['name'] . ' ' . ebsk_money( $v['preis'] );
			}
			echo esc_html( implode( ' · ', $parts ) );
		} else {
			echo esc_html( ebsk_money( (int) get_post_meta( $id, '_ebsk_price', true ) ) );
		}
	}

	// ───────── Dish ─────────

	public static function boxes() {
		add_meta_box( 'ebsk_dish', __( 'Dish', 'essen-bestellen-speisekarte' ), array( __CLASS__, 'box_dish' ), EBSK_Local::TYPE, 'normal', 'high' );
		add_meta_box( 'ebsk_marks', __( 'Allergens, additives and labels', 'essen-bestellen-speisekarte' ), array( __CLASS__, 'box_marks' ), EBSK_Local::TYPE, 'normal', 'default' );
	}

	public static function box_dish( $post ) {
		wp_nonce_field( 'ebsk_dish', 'ebsk_dish_nonce' );
		$price    = (int) get_post_meta( $post->ID, '_ebsk_price', true );
		$variants = EBSK_Local::variants_text( EBSK_Local::variants( $post->ID ) );
		$sold     = get_post_meta( $post->ID, '_ebsk_soldout', true ) === wp_date( 'Y-m-d' );
		?>
		<p><label for="ebsk_desc"><strong><?php esc_html_e( 'Description', 'essen-bestellen-speisekarte' ); ?></strong></label><br>
			<textarea id="ebsk_desc" name="ebsk_desc" rows="2" class="large-text" maxlength="400"><?php echo esc_textarea( get_post_meta( $post->ID, '_ebsk_desc', true ) ); ?></textarea></p>
		<p><label for="ebsk_price"><strong><?php esc_html_e( 'Price in €', 'essen-bestellen-speisekarte' ); ?></strong></label><br>
			<input type="text" id="ebsk_price" name="ebsk_price" inputmode="decimal" class="small-text" style="width:8em" value="<?php echo esc_attr( $price ? number_format( $price / 100, 2, ',', '' ) : '' ); ?>" placeholder="8,50"></p>
		<p><label for="ebsk_variants"><strong><?php esc_html_e( 'Sizes with their own price (optional)', 'essen-bestellen-speisekarte' ); ?></strong></label><br>
			<textarea id="ebsk_variants" name="ebsk_variants" rows="3" class="large-text" placeholder="Klein = 8,50&#10;Groß = 10,50"><?php echo esc_textarea( $variants ); ?></textarea>
			<span class="description"><?php esc_html_e( 'One size per line: name = price. With sizes, the price above is not shown.', 'essen-bestellen-speisekarte' ); ?></span></p>
		<p><label><input type="checkbox" name="ebsk_soldout" value="1" <?php checked( $sold ); ?>> <?php esc_html_e( 'Sold out today (ends by itself tomorrow)', 'essen-bestellen-speisekarte' ); ?></label></p>
		<?php
	}

	private static function checks( $name, $choices, $chosen ) {
		echo '<p style="display:grid;grid-template-columns:repeat(auto-fill,minmax(13em,1fr));gap:.35em 1em;margin-top:.3em">';
		foreach ( $choices as $key => $label ) {
			echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $key ) . '" ' . checked( in_array( $key, $chosen, true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		echo '</p>';
	}

	public static function box_marks( $post ) {
		echo '<strong>' . esc_html__( 'Labels', 'essen-bestellen-speisekarte' ) . '</strong>';
		self::checks( 'ebsk_labels', EBSK_Data::labels(), (array) get_post_meta( $post->ID, '_ebsk_labels', true ) );
		echo '<strong>' . esc_html__( 'Allergens', 'essen-bestellen-speisekarte' ) . '</strong>';
		self::checks( 'ebsk_allergens', EBSK_Data::allergens(), (array) get_post_meta( $post->ID, '_ebsk_allergens', true ) );
		echo '<strong>' . esc_html__( 'Additives', 'essen-bestellen-speisekarte' ) . '</strong>';
		self::checks( 'ebsk_additives', EBSK_Data::additives(), (array) get_post_meta( $post->ID, '_ebsk_additives', true ) );
		?>
		<p><label for="ebsk_notes"><strong><?php esc_html_e( 'Other notes', 'essen-bestellen-speisekarte' ); ?></strong></label><br>
			<input type="text" id="ebsk_notes" name="ebsk_notes" class="large-text" maxlength="200" value="<?php echo esc_attr( get_post_meta( $post->ID, '_ebsk_notes', true ) ); ?>"></p>
		<p class="description"><?php esc_html_e( 'You are responsible for correct allergen information. The plugin only displays what you enter.', 'essen-bestellen-speisekarte' ); ?></p>
		<?php
	}

	public static function save_dish( $id ) {
		if ( ! isset( $_POST['ebsk_dish_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['ebsk_dish_nonce'] ), 'ebsk_dish' ) || ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		update_post_meta( $id, '_ebsk_desc', isset( $_POST['ebsk_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ebsk_desc'] ) ) : '' );
		$price = ebsk_parse_money( isset( $_POST['ebsk_price'] ) ? sanitize_text_field( wp_unslash( $_POST['ebsk_price'] ) ) : '' );
		update_post_meta( $id, '_ebsk_price', null === $price ? 0 : $price );
		update_post_meta( $id, '_ebsk_variants', EBSK_Local::parse_variants( isset( $_POST['ebsk_variants'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ebsk_variants'] ) ) : '' ) );
		update_post_meta( $id, '_ebsk_notes', isset( $_POST['ebsk_notes'] ) ? sanitize_text_field( wp_unslash( $_POST['ebsk_notes'] ) ) : '' );
		$lists = array(
			'labels'    => array_keys( EBSK_Data::labels() ),
			'allergens' => array_keys( EBSK_Data::allergens() ),
			'additives' => array_keys( EBSK_Data::additives() ),
		);
		foreach ( $lists as $field => $allowed ) {
			$in = isset( $_POST[ 'ebsk_' . $field ] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST[ 'ebsk_' . $field ] ) ) : array();
			update_post_meta( $id, '_ebsk_' . $field, array_values( array_intersect( $allowed, $in ) ) );
		}
		$today = wp_date( 'Y-m-d' );
		if ( ! empty( $_POST['ebsk_soldout'] ) ) {
			update_post_meta( $id, '_ebsk_soldout', $today );
		} else {
			delete_post_meta( $id, '_ebsk_soldout' );
		}
	}

	// ───────── Category ─────────

	public static function term_add() {
		wp_nonce_field( 'ebsk_term', 'ebsk_term_nonce' );
		echo '<div class="form-field"><label for="ebsk_pos">' . esc_html__( 'Position', 'essen-bestellen-speisekarte' ) . '</label><input type="number" id="ebsk_pos" name="ebsk_pos" value="0" min="0" step="1"><p>' . esc_html__( 'Categories are shown in this order, smallest number first.', 'essen-bestellen-speisekarte' ) . '</p></div>';
	}

	public static function term_edit( $term ) {
		wp_nonce_field( 'ebsk_term', 'ebsk_term_nonce' );
		echo '<tr class="form-field"><th scope="row"><label for="ebsk_pos">' . esc_html__( 'Position', 'essen-bestellen-speisekarte' ) . '</label></th><td><input type="number" id="ebsk_pos" name="ebsk_pos" value="' . esc_attr( (int) get_term_meta( $term->term_id, 'ebsk_pos', true ) ) . '" min="0" step="1"><p class="description">' . esc_html__( 'Categories are shown in this order, smallest number first.', 'essen-bestellen-speisekarte' ) . '</p></td></tr>';
	}

	public static function term_save( $term_id ) {
		if ( isset( $_POST['ebsk_pos'], $_POST['ebsk_term_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['ebsk_term_nonce'] ), 'ebsk_term' ) && current_user_can( 'manage_categories' ) ) {
			update_term_meta( $term_id, 'ebsk_pos', absint( $_POST['ebsk_pos'] ) );
		}
	}

	// ───────── Settings page ─────────

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$o    = EBSK_Options::all();
		$n    = EBSK_Options::NAME;
		$conn = EBSK_Options::connected();
		if ( $conn ) {
			// Fresh answer on the settings page, so a new key is checked at once.
			if ( isset( $_GET['settings-updated'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only flag set by WordPress after saving.
				EBSK_Remote::fetch();
			} else {
				EBSK_Remote::get();
			}
		}
		$state = EBSK_Remote::state();
		global $wp_locale;
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Speisekarte', 'essen-bestellen-speisekarte' ); ?></h1>
			<?php settings_errors( $n ); ?>
			<?php
			if ( ! $conn ) {
				EBSK_Transfer::card();
			}
			?>
			<form method="post" action="options.php">
				<?php settings_fields( 'ebsk' ); ?>

				<h2><?php esc_html_e( 'Where does the menu come from?', 'essen-bestellen-speisekarte' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Source', 'essen-bestellen-speisekarte' ); ?></th><td>
						<fieldset>
							<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[mode]" value="local" <?php checked( 'local', $o['mode'] ); ?>> <?php esc_html_e( 'I maintain the menu here in WordPress', 'essen-bestellen-speisekarte' ); ?></label><br>
							<label><input type="radio" name="<?php echo esc_attr( $n ); ?>[mode]" value="connected" <?php checked( 'connected', $o['mode'] ); ?>> <?php esc_html_e( 'From essen-bestellen.com, with online ordering', 'essen-bestellen-speisekarte' ); ?></label>
						</fieldset>
					</td></tr>
					<tr><th scope="row"><label for="ebsk_key"><?php esc_html_e( 'Key from essen-bestellen.com', 'essen-bestellen-speisekarte' ); ?></label></th><td>
						<input type="password" id="ebsk_key" name="<?php echo esc_attr( $n ); ?>[api_key]" value="" class="regular-text" autocomplete="off" placeholder="<?php echo esc_attr( $o['api_key'] ? substr( $o['api_key'], 0, 7 ) . '…' : 'eb_…' ); ?>">
						<?php if ( $o['api_key'] ) : ?>
							<label style="margin-left:1em"><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[api_key_remove]" value="1"> <?php esc_html_e( 'Remove the stored key', 'essen-bestellen-speisekarte' ); ?></label>
						<?php endif; ?>
						<p class="description"><?php esc_html_e( 'You find the key in your essen-bestellen.com account under “Eigene Website”. Leave the field empty to keep the stored key.', 'essen-bestellen-speisekarte' ); ?></p>
						<?php if ( $conn && $state['error'] ) : ?>
							<p class="notice notice-error inline" style="padding:.6em .9em"><?php /* translators: %s: error message */ echo esc_html( sprintf( __( 'Connection failed: %s', 'essen-bestellen-speisekarte' ), $state['error'] ) ); ?><?php echo $state['time'] ? ' ' . esc_html__( 'Your site keeps showing the last menu that was loaded.', 'essen-bestellen-speisekarte' ) : ''; ?></p>
						<?php elseif ( $conn && $state['time'] ) : ?>
							<p class="notice notice-success inline" style="padding:.6em .9em"><?php /* translators: 1: restaurant name, 2: date and time */ echo esc_html( sprintf( __( 'Connected with “%1$s”. Last update: %2$s.', 'essen-bestellen-speisekarte' ), $state['name'], wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $state['time'] ) ) ); ?></p>
						<?php elseif ( 'connected' === $o['mode'] && ! $o['api_key'] ) : ?>
							<p class="notice notice-warning inline" style="padding:.6em .9em"><?php esc_html_e( 'Please enter your key. Until then the menu maintained in WordPress is shown.', 'essen-bestellen-speisekarte' ); ?></p>
						<?php endif; ?>
					</td></tr>
				</table>


				<div <?php echo $conn ? 'hidden' : ''; ?>>
				<h2><?php esc_html_e( 'Your restaurant', 'essen-bestellen-speisekarte' ); ?></h2>
				<table class="form-table" role="presentation">
					<?php
					$fields = array(
						'name'   => __( 'Name', 'essen-bestellen-speisekarte' ),
						'street' => __( 'Street and number', 'essen-bestellen-speisekarte' ),
						'zip'    => __( 'Postcode', 'essen-bestellen-speisekarte' ),
						'city'   => __( 'Town', 'essen-bestellen-speisekarte' ),
						'phone'  => __( 'Phone', 'essen-bestellen-speisekarte' ),
					);
					foreach ( $fields as $f => $label ) :
						?>
						<tr><th scope="row"><label for="ebsk_<?php echo esc_attr( $f ); ?>"><?php echo esc_html( $label ); ?></label></th><td><input type="text" id="ebsk_<?php echo esc_attr( $f ); ?>" name="<?php echo esc_attr( $n . '[' . $f . ']' ); ?>" value="<?php echo esc_attr( $o[ $f ] ); ?>" class="regular-text"></td></tr>
					<?php endforeach; ?>
					<tr><th scope="row"><label for="ebsk_order_url"><?php esc_html_e( 'Link for the order button', 'essen-bestellen-speisekarte' ); ?></label></th><td><input type="url" id="ebsk_order_url" name="<?php echo esc_attr( $n ); ?>[order_url]" value="<?php echo esc_attr( $o['order_url'] ); ?>" class="regular-text" placeholder="https://"><p class="description"><?php esc_html_e( 'Optional. Without a link no order button is shown.', 'essen-bestellen-speisekarte' ); ?></p></td></tr>
				</table>

				<h2><?php esc_html_e( 'Opening hours', 'essen-bestellen-speisekarte' ); ?></h2>
				<p class="description"><?php esc_html_e( 'Example: 11:30-14:30, 17-22. Leave empty on your day off.', 'essen-bestellen-speisekarte' ); ?></p>
				<table class="form-table" role="presentation">
					<?php foreach ( EBSK_Options::DAYS as $i => $d ) : ?>
						<tr><th scope="row"><label for="ebsk_h_<?php echo esc_attr( $d ); ?>"><?php echo esc_html( $wp_locale->get_weekday( ( $i + 1 ) % 7 ) ); ?></label></th><td><input type="text" id="ebsk_h_<?php echo esc_attr( $d ); ?>" name="<?php echo esc_attr( $n . '[hours][' . $d . ']' ); ?>" value="<?php echo esc_attr( isset( $o['hours'][ $d ] ) ? $o['hours'][ $d ] : '' ); ?>" class="regular-text"></td></tr>
					<?php endforeach; ?>
					<tr><th scope="row"><label for="ebsk_special"><?php esc_html_e( 'Public holidays and special days', 'essen-bestellen-speisekarte' ); ?></label></th><td><textarea id="ebsk_special" name="<?php echo esc_attr( $n ); ?>[special]" rows="4" class="large-text code" placeholder="24.12.2026: 11-14&#10;25.12.2026: geschlossen"><?php echo esc_textarea( $o['special'] ); ?></textarea><p class="description"><?php esc_html_e( 'One day per line: date, colon, times or “geschlossen”.', 'essen-bestellen-speisekarte' ); ?></p></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Closed for holidays', 'essen-bestellen-speisekarte' ); ?></th><td><input type="date" name="<?php echo esc_attr( $n ); ?>[holiday_from]" value="<?php echo esc_attr( $o['holiday_from'] ); ?>" aria-label="<?php esc_attr_e( 'First day', 'essen-bestellen-speisekarte' ); ?>"> – <input type="date" name="<?php echo esc_attr( $n ); ?>[holiday_to]" value="<?php echo esc_attr( $o['holiday_to'] ); ?>" aria-label="<?php esc_attr_e( 'Last day', 'essen-bestellen-speisekarte' ); ?>"></td></tr>
				</table>
				</div>
				<?php if ( $conn ) : ?>
					<p class="description"><?php esc_html_e( 'Restaurant details and opening hours come from essen-bestellen.com. Change them there.', 'essen-bestellen-speisekarte' ); ?></p>
				<?php endif; ?>

				<h2><?php esc_html_e( 'Display', 'essen-bestellen-speisekarte' ); ?></h2>
				<table class="form-table" role="presentation">
					<tr><th scope="row"><?php esc_html_e( 'Order button', 'essen-bestellen-speisekarte' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[floating_button]" value="1" <?php checked( 1, $o['floating_button'] ); ?>> <?php esc_html_e( 'Show a floating “Order online” button on every page', 'essen-bestellen-speisekarte' ); ?></label></td></tr>
					<tr><th scope="row"><?php esc_html_e( 'Search engines', 'essen-bestellen-speisekarte' ); ?></th><td><label><input type="checkbox" name="<?php echo esc_attr( $n ); ?>[schema]" value="1" <?php checked( 1, $o['schema'] ); ?>> <?php esc_html_e( 'Add menu and opening hours as structured data (schema.org)', 'essen-bestellen-speisekarte' ); ?></label></td></tr>
					<tr><th scope="row"><label for="ebsk_color"><?php esc_html_e( 'Accent colour', 'essen-bestellen-speisekarte' ); ?></label></th><td><input type="text" id="ebsk_color" name="<?php echo esc_attr( $n ); ?>[color]" value="<?php echo esc_attr( $o['color'] ); ?>" class="small-text" style="width:8em" placeholder="#ce3922"><p class="description"><?php esc_html_e( 'Colour of buttons and labels, e.g. #ce3922. Empty = standard.', 'essen-bestellen-speisekarte' ); ?></p></td></tr>
				</table>
				<?php submit_button(); ?>
			</form>

			<h2><?php esc_html_e( 'How to show it on your site', 'essen-bestellen-speisekarte' ); ?></h2>
			<p><?php esc_html_e( 'In the block editor, add the blocks “Menu”, “Opening hours”, “Order button” or “Guest reviews”. Or use these shortcodes:', 'essen-bestellen-speisekarte' ); ?></p>
			<ul style="list-style:disc;margin-left:1.4em">
				<li><code>[ebsk_speisekarte]</code> – <?php esc_html_e( 'the whole menu', 'essen-bestellen-speisekarte' ); ?>; <code>[ebsk_speisekarte kategorie="Pizza" bilder="0"]</code></li>
				<li><code>[ebsk_oeffnungszeiten]</code></li>
				<li><code>[ebsk_bestellknopf text="Jetzt bestellen"]</code></li>
				<li><code>[ebsk_bewertungen anzahl="3"]</code></li>
			</ul>
		</div>
		<?php
	}
}
