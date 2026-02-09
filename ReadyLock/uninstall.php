<?php

/**
 * ReadyLock uninstall handler.
 *
 * IMPORTANT:
 * - Runs only on uninstall (not deactivation).
 * - Deletes plugin data only if "delete_data_on_uninstall" is enabled.
 */

if (!defined('ABSPATH')) {
    exit;
}

// Prevent direct access
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

$option_key = 'readylock_options';

// If options are not there, nothing to do.
$options = get_option($option_key, null);
if (!is_array($options)) {
    return;
}

// Default: DO NOT delete data unless explicitly enabled.
$delete_on_uninstall = false;
if (isset($options['general']['delete_data_on_uninstall'])) {
    $delete_on_uninstall = (bool) $options['general']['delete_data_on_uninstall'];
}

if (!$delete_on_uninstall) {
    return;
}

// Delete main options
delete_option($option_key);

// Delete install meta
delete_option('readylock_installed_at');
delete_option('readylock_version');

// Delete user meta caches
global $wpdb;

$meta_keys = array(
    '_readylock_active_plans',
    '_readylock_plans_refreshed_at',
);

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$placeholders = implode(',', array_fill(0, count($meta_keys), '%s'));
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->usermeta} WHERE meta_key IN ($placeholders)",
        $meta_keys
    )
);
