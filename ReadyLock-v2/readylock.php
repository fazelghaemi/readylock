<?php
/**
 * Plugin Name: ReadyLock | ردی لاک
 * Plugin URI: https://readystudio.ir
 * Description: افزونه «ردی لاک» دسترسی به متاهای انتخابی (از جمله JSON پرامپت) را بر اساس پلن‌های خریداری‌شده در ووکامرس قفل می‌کند.
 * Version: 0.2.0
 * Author: فاضل قائمی | ردی استودیو
 * Author URI: https://readystudio.ir
 * Text Domain: readylock
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 9.0
 * License: GPL-2.0-or-later
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

// -----------------------------------------------------------------------------
// ثابت‌ها
// -----------------------------------------------------------------------------

if (!defined('READYLOCK_VERSION')) {
    define('READYLOCK_VERSION', '0.1.0');
}

if (!defined('READYLOCK_PLUGIN_FILE')) {
    define('READYLOCK_PLUGIN_FILE', __FILE__);
}

if (!defined('READYLOCK_PLUGIN_DIR')) {
    define('READYLOCK_PLUGIN_DIR', plugin_dir_path(__FILE__));
}

if (!defined('READYLOCK_PLUGIN_URL')) {
    define('READYLOCK_PLUGIN_URL', plugin_dir_url(__FILE__));
}

// -----------------------------------------------------------------------------
// توابع کمکی (داخل همین فایل برای سادگی بوت و جلوگیری از خطای early-load)
// -----------------------------------------------------------------------------

/**
 * بررسی فعال بودن ووکامرس (بدون ایجاد Fatal)
 */
function readylock_is_woocommerce_active(): bool
{
    return class_exists('WooCommerce') || function_exists('WC');
}

/**
 * نمایش نوتیس ادمین (کاملاً فارسی)
 *
 * @param string $message متن پیام
 * @param string $type نوع پیام: error|warning|success|info
 */
function readylock_admin_notice(string $message, string $type = 'error'): void
{
    if (!is_admin()) {
        return;
    }

    // فقط مدیران سایت
    if (!current_user_can('manage_options')) {
        return;
    }

    $type = in_array($type, array('error', 'warning', 'success', 'info'), true) ? $type : 'error';

    add_action('admin_notices', static function () use ($message, $type): void {
        echo '<div class="notice notice-' . esc_attr($type) . '"><p>';
        echo esc_html($message);
        echo '</p></div>';
    }, 10);
}

/**
 * بررسی اولیه محیط برای جلوگیری از اجرای ناقص
 */
function readylock_environment_ok(): bool
{
    // PHP
    if (version_compare(PHP_VERSION, '7.4.0', '<')) {
        readylock_admin_notice('افزونه ردی لاک به PHP نسخه ۷.۴ یا بالاتر نیاز دارد.', 'error');
        return false;
    }

    // ووکامرس (برای خرید پلن‌ها ضروری است)
    if (!readylock_is_woocommerce_active()) {
        readylock_admin_notice('برای کارکرد ردی لاک، افزونه ووکامرس باید نصب و فعال باشد.', 'warning');
        return false;
    }

    return true;
}

// -----------------------------------------------------------------------------
// بارگذاری امن فایل‌های هسته (بدون Fatal در صورت ناقص بودن ساختار)
// -----------------------------------------------------------------------------

$readylock_includes = array(
    READYLOCK_PLUGIN_DIR . 'includes/helpers/functions.php',
    READYLOCK_PLUGIN_DIR . 'includes/security/class-capabilities.php',
    READYLOCK_PLUGIN_DIR . 'includes/class-activator.php',
    READYLOCK_PLUGIN_DIR . 'includes/class-deactivator.php',
    READYLOCK_PLUGIN_DIR . 'includes/class-readylock.php',

    // ماژول‌های دسترسی
    READYLOCK_PLUGIN_DIR . 'includes/access/class-meta-lock.php',
    READYLOCK_PLUGIN_DIR . 'includes/access/class-plan-resolver.php',
    READYLOCK_PLUGIN_DIR . 'includes/access/class-access-control.php',
    READYLOCK_PLUGIN_DIR . 'includes/access/class-rest-protector.php',

    // بخش عمومی/ادمین
    READYLOCK_PLUGIN_DIR . 'public/class-publicsite.php',
    READYLOCK_PLUGIN_DIR . 'admin/class-admin.php',

    // یکپارچه‌سازی ووکامرس
    READYLOCK_PLUGIN_DIR . 'includes/integrations/woocommerce/class-wc-plan-mapper.php',
    READYLOCK_PLUGIN_DIR . 'includes/integrations/woocommerce/class-wc-order-listener.php',

    // تنظیمات ادمین
    READYLOCK_PLUGIN_DIR . 'includes/admin/class-admin-settings.php',
);

foreach ($readylock_includes as $file) {
    if (is_readable($file)) {
        require_once $file;
    } else {
        // فایل‌های optional را خطا نگیریم؛ اما اگر فایل‌های حیاتی نبودند، نوتیس بدهیم.
        // فایل‌های حیاتی: helpers + class-readylock
        $basename = basename((string) $file);

        if (in_array($basename, array('functions.php', 'class-readylock.php'), true)) {
            readylock_admin_notice(
                'ردی لاک: یک فایل ضروری پیدا نشد یا قابل خواندن نیست: ' . $basename,
                'error'
            );
        }
    }
}

// -----------------------------------------------------------------------------
// سازگاری رسمی با HPOS (Custom Order Tables) در ووکامرس
// -----------------------------------------------------------------------------

add_action('before_woocommerce_init', static function (): void {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            READYLOCK_PLUGIN_FILE,
            true
        );
    }
});

// -----------------------------------------------------------------------------
// اکتیو/دی‌اکتیو
// -----------------------------------------------------------------------------

register_activation_hook(__FILE__, static function (): void {
    if (class_exists('\ReadyLock\Activator')) {
        \ReadyLock\Activator::activate();
    }
});

register_deactivation_hook(__FILE__, static function (): void {
    if (class_exists('\ReadyLock\Deactivator')) {
        \ReadyLock\Deactivator::deactivate();
    }
});

// -----------------------------------------------------------------------------
// بوت افزونه
// -----------------------------------------------------------------------------

add_action('plugins_loaded', static function (): void {
    if (!readylock_environment_ok()) {
        return;
    }

    // کلاس اصلی باید وجود داشته باشد
    if (!class_exists('\ReadyLock\ReadyLock')) {
        readylock_admin_notice('ردی لاک هنوز به‌طور کامل آماده نشده است (کلاس اصلی افزونه یافت نشد).', 'error');
        return;
    }

    // اجرای هسته
    \ReadyLock\ReadyLock::instance()->run();
}, 20);
