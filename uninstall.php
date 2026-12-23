<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Settings, the key and the cached copy of the menu are removed.
// Dishes and categories you entered stay in the database, so nothing is lost if you install the plugin again.
function ebsk_uninstall_site() {
	delete_option( 'ebsk_options' );
	delete_option( 'ebsk_remote_last' );
	delete_option( 'ebsk_remote_error' );
	delete_option( 'ebsk_transfer_done' );
	delete_transient( 'ebsk_remote' );
}

if ( is_multisite() ) {
	// Every site of a network has its own settings.
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $ebsk_site_id ) {
		switch_to_blog( $ebsk_site_id );
		ebsk_uninstall_site();
		restore_current_blog();
	}
} else {
	ebsk_uninstall_site();
}
