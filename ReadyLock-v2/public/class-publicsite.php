<?php

declare(strict_types=1);

namespace ReadyLock\PublicSite;

use function ReadyLock\Helpers\opt;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ماژول بخش عمومی (فرانت)
 * - بارگذاری استایل/اسکریپت
 * - رندر پیام قفل‌شده
 */
final class PublicSite
{
    public function register(): void
    {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'), 20);
    }

    /**
     * بارگذاری فایل‌های CSS/JS فرانت
     */
    public function enqueue_assets(): void
    {
        // فقط فرانت، نه ادمین
        if (is_admin()) {
            return;
        }

        $ver = defined('READYLOCK_VERSION') ? (string) READYLOCK_VERSION : '0.0.0';

        wp_enqueue_style(
            'readylock-public',
            READYLOCK_PLUGIN_URL . 'public/assets/css/public.css',
            array(),
            $ver
        );

        wp_enqueue_script(
            'readylock-public',
            READYLOCK_PLUGIN_URL . 'public/assets/js/public.js',
            array(),
            $ver,
            true
        );

        // داده‌های احتمالی برای آینده (AJAX render و ... )
        wp_localize_script(
            'readylock-public',
            'ReadyLockPublic',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('readylock_public_nonce'),
            )
        );
    }

    /**
     * رندر پیام قفل‌شده
     *
     * @param array<string,mixed> $context
     */
    public static function render_locked_message(array $context = array()): string
    {
        $context = is_array($context) ? $context : array();

        /**
         * امکان override قالب در قالب وردپرس:
         * - wp-content/themes/your-theme/readylock/locked-message.php
         * سپس مسیر public/templates/locked-message.php fallback می‌شود.
         */
        $template = self::locate_template('readylock/locked-message.php');

        if ($template === '') {
            $template = READYLOCK_PLUGIN_DIR . 'public/templates/locked-message.php';
        }

        if (!is_readable($template)) {
            // اگر قالب پیدا نشد، خروجی امن بدهیم
            return '<div class="readylock-lock-wrap"><div class="readylock-lock-card">🔒 این بخش ویژه است.</div></div>';
        }

        // متغیر context برای template
        ob_start();

        /** @noinspection PhpUnusedLocalVariableInspection */
        $context = apply_filters('readylock_locked_message_context_before_render', $context);

        /** @noinspection PhpIncludeInspection */
        require $template;

        $html = ob_get_clean();

        return is_string($html) ? $html : '';
    }

    /**
     * تلاش برای پیدا کردن فایل در قالب فعال
     */
    private static function locate_template(string $relative): string
    {
        $relative = trim($relative);
        if ($relative === '') {
            return '';
        }

        // locate_template پشتیبانی از child theme و parent theme را دارد
        if (function_exists('locate_template')) {
            $found = locate_template($relative, false, false);
            if (is_string($found) && $found !== '' && is_readable($found)) {
                return $found;
            }
        }

        return '';
    }
}
