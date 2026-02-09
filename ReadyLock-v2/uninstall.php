<?php

declare(strict_types=1);

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

/**
 * حذف داده‌های ردی لاک فقط در صورت فعال بودن گزینه «حذف داده‌ها هنگام حذف افزونه».
 *
 * نکته مهم:
 * - این فایل هنگام "Deactivate" اجرا نمی‌شود.
 * - فقط هنگام "Delete" افزونه اجرا می‌شود.
 */

$option_key = apply_filters('readylock_options_key', 'readylock_options');

$options = get_option($option_key, array());
if (!is_array($options)) {
    $options = array();
}

$general = isset($options['general']) && is_array($options['general']) ? $options['general'] : array();
$delete_on_uninstall = isset($general['delete_data_on_uninstall']) ? (bool) $general['delete_data_on_uninstall'] : false;

$delete_on_uninstall = (bool) apply_filters('readylock_delete_data_on_uninstall', $delete_on_uninstall, $options);

if (!$delete_on_uninstall) {
    // کاربر نخواسته دیتایی پاک شود
    return;
}

// -----------------------------------------------------------------------------
// 1) حذف تنظیمات اصلی افزونه
// -----------------------------------------------------------------------------

delete_option($option_key);
delete_site_option($option_key);

// -----------------------------------------------------------------------------
// 2) حذف متاهای کاربران مرتبط با ReadyLock
//    (کش‌ها و expiryهای احتمالی)
// -----------------------------------------------------------------------------

global $wpdb;

// حذف meta_keyهایی که با readylock_ شروع می‌شوند
// مثل: readylock_plan_expiry_vip ، readylock_cache_* و ...
$usermeta_table = $wpdb->usermeta;

// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$usermeta_table} WHERE meta_key LIKE %s",
        $wpdb->esc_like('readylock_') . '%'
    )
);

// همچنین اگر شما در آینده کلیدهای دیگری ثبت کردید، می‌توانید از فیلتر استفاده کنید
do_action('readylock_uninstall_cleanup_done');

// -----------------------------------------------------------------------------
// 3) پاکسازی transientهای احتمالی (اگر در آینده اضافه شد)
// -----------------------------------------------------------------------------

// نمونه:
// delete_transient('readylock_some_cache');
// delete_site_transient('readylock_some_cache');
