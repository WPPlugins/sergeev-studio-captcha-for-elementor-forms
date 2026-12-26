<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'sscef_options' );
delete_option( 'sscef_stats' );
delete_option( 'sscef_log' );
delete_transient( 'sscef_log_throttle' );
delete_transient( 'sscef_protected_forms' );

global $wpdb;
delete_metadata( 'user', 0, $wpdb->get_blog_prefix() . 'sscef_studio_hidden_until', '', true );
delete_metadata( 'user', 0, $wpdb->get_blog_prefix() . 'sscef_review_hidden_until', '', true );
