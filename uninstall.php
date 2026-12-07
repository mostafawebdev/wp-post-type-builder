<?php
/**
 * Runs when the plugin is deleted from the plugins screen.
 *
 * Definitions are the only thing the plugin stores, and they are stored in one
 * option. Deleting the plugin therefore deletes them; deactivating does not.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'typewright_definitions' );
delete_option( 'typewright_version' );
