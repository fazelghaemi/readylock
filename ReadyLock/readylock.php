<?php
/**
 * Plugin Name: ReadyLock | ردی لاک
 * Plugin URI: https://readystudio.ir
 * Description: Locks selected post meta (including JSON prompt meta) behind WooCommerce-based plans for ReadyPrompt.
 * Version: 0.1.0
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

if (!defined('ABSPATH')) {
    exit;
}

// -----------------------------------------------------------------------------
// Constants
// -----------------------------------------------------------------------------

define('READYLOCK_VERSION', '0.1.0');

define('READYLOCK_PLUGIN_FILE', __FILE__);

define('READYLOCK_PLUGIN_DIR', plugin_dir_path(__FILE__));

define('READYLOCK_PLUGIN_URL', plugin_dir_url(__FILE__));

define('READYLOCK_BASENAME', plugin_basename(__FILE__));

// -----------------------------------------------------------------------------
// Minimal helpers (kept here only for safe bootstrap)
// -----------------------------------------------------------------------------

if (!function_exists('readylock_is_woocommerce_active')) {
    /**
     * Check if WooCommerce is active (network-safe).
     */
    function readylock_is_woocommerce_active(): bool
    {
        if (class_exists('WooCommerce')) {
            return true;
        }

        if (!function_exists('is_plugin_active')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        // Single-site
        if (function_exists('is_plugin_active') && is_plugin_active('woocommerce/woocommerce.php')) {
            return true;
        }

        // Multisite
        if (function_exists('is_plugin_active_for_network') && is_plugin_active_for_network('woocommerce/woocommerce.php')) {
            return true;
        }

        return false;
    }
}

if (!function_exists('readylock_admin_notice')) {
    /**
     * Admin notice helper.
     */
    function readylock_admin_notice(string $message, string $type = 'error'): void
    {
        if (!is_admin()) {
            return;
        }

        add_action('admin_notices', static function () use ($message, $type) {
            $type = in_array($type, array('error', 'warning', 'success', 'info'), true) ? $type : 'error';
            echo '<div class="notice notice-' . esc_attr($type) . '"><p>' . wp_kses_post($message) . '</p></div>';
        });
    }
}

if (!function_exists('readylock_environment_ok')) {
    /**
     * Environment checks.
     */
    function readylock_environment_ok(): bool
    {
        // PHP
        if (version_compare(PHP_VERSION, '7.4.0', '<')) {
            readylock_admin_notice('ReadyLock نیاز به PHP نسخه 7.4 یا بالاتر دارد.');
            return false;
        }

        // WooCommerce
        if (!readylock_is_woocommerce_active()) {
            readylock_admin_notice('برای کارکرد ReadyLock باید افزونه WooCommerce فعال باشد.', 'warning');
            return false;
        }

        return true;
    }
}

// -----------------------------------------------------------------------------
// WooCommerce HPOS compatibility
// -----------------------------------------------------------------------------
add_action('before_woocommerce_init', static function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        // HPOS (Custom Order Tables)
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            READYLOCK_PLUGIN_FILE,
            true
        );
    }
});

// -----------------------------------------------------------------------------
// i18n
// -----------------------------------------------------------------------------

add_action('init', static function () {
    load_plugin_textdomain('readylock', false, dirname(READYLOCK_BASENAME) . '/languages');
});

// -----------------------------------------------------------------------------
// Safe includes (no fatal during incremental development)
// -----------------------------------------------------------------------------

$readylock_files = array(
    READYLOCK_PLUGIN_DIR . 'includes/class-activator.php',
    READYLOCK_PLUGIN_DIR . 'includes/class-deactivator.php',
    READYLOCK_PLUGIN_DIR . 'includes/class-readylock.php',
);

foreach ($readylock_files as $file) {
    if (is_readable($file)) {
        require_once $file;
    }
}

// -----------------------------------------------------------------------------
// Hooks
// -----------------------------------------------------------------------------

register_activation_hook(__FILE__, static function () {
    if (!readylock_environment_ok()) {
        // Allow activation but do not proceed with heavy setup if env is not ok.
        return;
    }

    if (class_exists('ReadyLock\\Core\\Activator')) {
        ReadyLock\Core\Activator::activate();
    }
});

register_deactivation_hook(__FILE__, static function () {
    if (class_exists('ReadyLock\\Core\\Deactivator')) {
        ReadyLock\Core\Deactivator::deactivate();
    }
});

// -----------------------------------------------------------------------------
// Bootstrap
// -----------------------------------------------------------------------------

add_action('plugins_loaded', static function () {
    if (!readylock_environment_ok()) {
        return;
    }

    // During step-by-step development, this prevents fatal if core class is not ready yet.
    if (!class_exists('ReadyLock\\Core\\Plugin')) {
        readylock_admin_notice('ReadyLock هنوز به‌طور کامل نصب/کدنویسی نشده است (کلاس اصلی یافت نشد).', 'info');
        return;
    }

    ReadyLock\Core\Plugin::instance()->run();
}, 20);