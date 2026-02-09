<?php
/**
 * Plugin Name: ردی لاک | ReadyLock
 * Plugin URI: https://readystudio.ir
 * Description: قفل‌گذاری متای اختصاصی (مثل JSON پرامپت) و باز کردن دسترسی بر اساس پلن‌های ووکامرس.
 * Version: 0.2.0
 * Author: فاضل قائمی | ردی استودیو
 * Author URI: https://readystudio.ir
 * Text Domain: readylock
 * Domain Path: /languages
 *
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * WC requires at least: 7.0
 * WC tested up to: 9.0
 *
 * @package ReadyLock
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

/**
 * --------------------------------------------------------------------------
 * ثابت‌های اصلی افزونه
 * --------------------------------------------------------------------------
 */
define('READYLOCK_VERSION', '0.1.0');
define('READYLOCK_PLUGIN_FILE', __FILE__);
define('READYLOCK_PLUGIN_BASENAME', plugin_basename(__FILE__));
define('READYLOCK_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('READYLOCK_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * --------------------------------------------------------------------------
 * ترجمه افزونه
 * --------------------------------------------------------------------------
 */
function readylock_load_textdomain(): void
{
    // مسیر زبان‌ها: wp-content/plugins/ReadyLock/languages
    load_plugin_textdomain(
        'readylock',
        false,
        dirname(READYLOCK_PLUGIN_BASENAME) . '/languages'
    );
}
add_action('plugins_loaded', 'readylock_load_textdomain', 5);

/**
 * --------------------------------------------------------------------------
 * سازگاری با HPOS (High-Performance Order Storage)
 * --------------------------------------------------------------------------
 *
 * این اعلان باید قبل از init ووکامرس انجام شود.
 */
function readylock_declare_hpos_compatibility(): void
{
    if (!class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
        return;
    }

    // custom_order_tables نام feature مربوط به HPOS است.
    \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
        'custom_order_tables',
        READYLOCK_PLUGIN_FILE,
        true
    );
}
add_action('before_woocommerce_init', 'readylock_declare_hpos_compatibility');

/**
 * --------------------------------------------------------------------------
 * بررسی پیش‌نیازهای محیط
 * --------------------------------------------------------------------------
 */
function readylock_environment_ok(): bool
{
    // 1) PHP
    if (version_compare(PHP_VERSION, '7.4', '<')) {
        add_action('admin_notices', static function () {
            echo '<div class="notice notice-error"><p><strong>ردی لاک:</strong> '
                . esc_html__('برای اجرای افزونه، نسخه PHP باید حداقل 7.4 باشد.', 'readylock')
                . '</p></div>';
        });
        return false;
    }

    // 2) WordPress (اختیاری ولی بهتر است)
    global $wp_version;
    if (isset($wp_version) && is_string($wp_version) && version_compare($wp_version, '6.0', '<')) {
        add_action('admin_notices', static function () {
            echo '<div class="notice notice-error"><p><strong>ردی لاک:</strong> '
                . esc_html__('برای اجرای افزونه، نسخه وردپرس باید حداقل 6.0 باشد.', 'readylock')
                . '</p></div>';
        });
        return false;
    }

    // 3) WooCommerce (برای منو/ادمین هم لازم است چون ساختار پلن‌ها بر اساس ووکامرس است)
    if (!class_exists('WooCommerce') && !function_exists('WC')) {
        add_action('admin_notices', static function () {
            echo '<div class="notice notice-warning"><p><strong>ردی لاک:</strong> '
                . esc_html__('برای کارکرد افزونه، ووکامرس باید نصب و فعال باشد.', 'readylock')
                . '</p></div>';
        });
        return false;
    }

    return true;
}

/**
 * --------------------------------------------------------------------------
 * نمایش خطای لود نشدن هسته افزونه (کلاس اصلی)
 * --------------------------------------------------------------------------
 */
function readylock_core_missing_notice(string $details = ''): void
{
    add_action('admin_notices', static function () use ($details) {
        echo '<div class="notice notice-error"><p><strong>ردی لاک:</strong> ';
        echo esc_html__('ردی لاک هنوز به‌طور کامل آماده نشده است (کلاس اصلی افزونه یافت نشد).', 'readylock');

        if ($details !== '') {
            echo '<br/><span style="color:#6b7280;">' . esc_html($details) . '</span>';
        }

        echo '</p></div>';
    });
}

/**
 * --------------------------------------------------------------------------
 * بوت کردن افزونه
 * --------------------------------------------------------------------------
 */
function readylock_boot(): void
{
    // اگر پیش‌نیازها آماده نیست، بوت را متوقف کن (ولی پیام می‌دهیم)
    if (!readylock_environment_ok()) {
        return;
    }

    // 1) لود هسته (بدون Composer)
    $core_file = READYLOCK_PLUGIN_DIR . 'includes/class-readylock.php';

    if (!is_readable($core_file)) {
        readylock_core_missing_notice('فایل هسته یافت نشد: includes/class-readylock.php');
        return;
    }

    require_once $core_file;

    // 2) بررسی وجود کلاس اصلی
    $core_class = 'ReadyLock\\Core\\Plugin';

    if (!class_exists($core_class)) {
        readylock_core_missing_notice('کلاس مورد انتظار پیدا نشد: ' . $core_class);
        return;
    }

    // 3) اجرای افزونه
    try {
        /** @var class-string $core_class */
        $core_class::instance()->run();
    } catch (\Throwable $e) {
        // جلوگیری از سفید شدن صفحه + ارائه پیام قابل فهم
        readylock_core_missing_notice('خطای اجرای هسته: ' . $e->getMessage());
    }
}
add_action('plugins_loaded', 'readylock_boot', 20);

/**
 * --------------------------------------------------------------------------
 * اکشن لینک‌های سریع در لیست افزونه‌ها
 * --------------------------------------------------------------------------
 */
function readylock_plugin_action_links(array $links): array
{
    $settings_url = admin_url('admin.php?page=readylock');

    $custom = array(
        '<a href="' . esc_url($settings_url) . '">' . esc_html__('تنظیمات', 'readylock') . '</a>',
    );

    return array_merge($custom, $links);
}
add_filter('plugin_action_links_' . READYLOCK_PLUGIN_BASENAME, 'readylock_plugin_action_links');
