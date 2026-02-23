<?php
/**
 * Uninstall Advanced Form Builder
 *
 * This file runs when the plugin is deleted from WordPress.
 * It removes all plugin data from the database.
 *
 * @package Advanced_Form_Builder
 * @since 3.0.0
 */

// Exit if not called from WordPress uninstall
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Global WordPress database object
global $wpdb;

// Get table names with WordPress prefix
$forms_table = $wpdb->prefix . 'afb_forms';
$entries_table = $wpdb->prefix . 'afb_entries';
$rate_limit_table = $wpdb->prefix . 'afb_rate_limit';

// Drop plugin tables
$wpdb->query("DROP TABLE IF EXISTS {$forms_table}");
$wpdb->query("DROP TABLE IF EXISTS {$entries_table}");
$wpdb->query("DROP TABLE IF EXISTS {$rate_limit_table}");

// Delete plugin options
delete_option('afb_recaptcha_site_key');
delete_option('afb_recaptcha_secret_key');
delete_option('afb_enable_global_recaptcha');
delete_option('afb_rate_limit_count');
delete_option('afb_rate_limit_window');
delete_option('afb_default_email_from');

// Clear any scheduled hooks
wp_clear_scheduled_hook('afb_cleanup_rate_limit');

// Cleanup complete
// No output should be generated during uninstall
