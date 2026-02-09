<?php

declare(strict_types=1);

namespace ReadyLock\PublicSite;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Public bootstrap:
 * - Enqueues public assets
 * - Provides helper for rendering locked message UI
 *
 * Note: Actual lock logic will be in AccessControl (includes/access).
 */
final class PublicSite
{
    public function register(): void
    {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    public function enqueue_assets(): void
    {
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

        // Light localization (extend later for dynamic messages)
        wp_localize_script(
            'readylock-public',
            'ReadyLockPublic',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
            )
        );
    }

    /**
     * Render locked message template.
     *
     * @param array<string, mixed> $context
     */
    public static function render_locked_message(array $context = array()): string
    {
        $template = READYLOCK_PLUGIN_DIR . 'public/templates/locked-message.php';

        if (!is_readable($template)) {
            return '<div class="readylock-locked-message">Locked</div>';
        }

        ob_start();
        /** @noinspection PhpIncludeInspection */
        require $template;
        return (string) ob_get_clean();
    }
}
