<?php
/**
 * Runs when the plugin is deleted: removes its one saved option.
 *
 * @package ChatThing
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'chat_thing_settings' );
