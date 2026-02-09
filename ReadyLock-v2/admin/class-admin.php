<?php

declare(strict_types=1);

namespace ReadyLock\Admin;

use ReadyLock\Security\Capabilities;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin Bootstrap
 *
 * Registers admin menu pages + loads admin assets and views.
 */
final class Admin
{
    public const MENU_SLUG = 'readylock';

    /** @var string */
    private string $capability;

    public function __construct()
    {
        // Capability for managing plugin settings
        $this->capability = apply_filters('readylock_admin_capability', Capabilities::CAP_MANAGE);
        if (!is_string($this->capability) || $this->capability === '') {
            $this->capability = Capabilities::CAP_MANAGE;
        }
    }

    /**
     * Register admin hooks.
     */
    public function register(): void
    {
        add_action('admin_menu', array($this, 'register_menu'), 20);
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'), 20);
    }

    /**
     * Create admin menu pages.
     */
    public function register_menu(): void
    {
        if (!is_admin()) {
            return;
        }

        add_menu_page(
            __('ReadyLock', 'readylock'),
            __('ReadyLock', 'readylock'),
            $this->capability,
            self::MENU_SLUG,
            array($this, 'render_settings_page'),
            'dashicons-lock',
            58
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('Settings', 'readylock'),
            __('Settings', 'readylock'),
            $this->capability,
            self::MENU_SLUG,
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('Meta Locks', 'readylock'),
            __('Meta Locks', 'readylock'),
            $this->capability,
            'readylock-meta-locks',
            array($this, 'render_meta_locks_page')
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('Plans', 'readylock'),
            __('Plans', 'readylock'),
            $this->capability,
            'readylock-plans',
            array($this, 'render_plans_page')
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('Locked Message', 'readylock'),
            __('Locked Message', 'readylock'),
            $this->capability,
            'readylock-message',
            array($this, 'render_message_page')
        );

        // NEW: Guide page (step-by-step)
        add_submenu_page(
            self::MENU_SLUG,
            __('Guide', 'readylock'),
            __('Guide', 'readylock'),
            $this->capability,
            'readylock-guide',
            array($this, 'render_guide_page')
        );
    }

    /**
     * Enqueue admin assets only on ReadyLock pages.
     *
     * @param string $hook
     */
    public function enqueue_assets(string $hook): void
    {
        if (!$this->is_readylock_admin_screen()) {
            return;
        }

        $ver = defined('READYLOCK_VERSION') ? (string) READYLOCK_VERSION : '0.0.0';

        wp_enqueue_style(
            'readylock-admin',
            READYLOCK_PLUGIN_URL . 'admin/assets/css/admin.css',
            array(),
            $ver
        );

        wp_enqueue_script(
            'readylock-admin',
            READYLOCK_PLUGIN_URL . 'admin/assets/js/admin.js',
            array('jquery'),
            $ver,
            true
        );

        wp_localize_script(
            'readylock-admin',
            'ReadyLockAdmin',
            array(
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce'   => wp_create_nonce('readylock_admin_ajax'),
            )
        );
    }

    // -------------------------------------------------------------------------
    // Page renderers
    // -------------------------------------------------------------------------

    public function render_settings_page(): void
    {
        $this->wrap(function (): void {
            $this->render_view('settings-page.php');
        });
    }

    public function render_meta_locks_page(): void
    {
        $this->wrap(function (): void {
            $this->render_view('meta-locks.php');
        });
    }

    public function render_plans_page(): void
    {
        $this->wrap(function (): void {
            $this->render_view('plan-mapping.php');
        });
    }

    public function render_message_page(): void
    {
        $this->wrap(function (): void {
            $this->render_view('message-designer.php');
        });
    }

    public function render_guide_page(): void
    {
        $this->wrap(function (): void {
            $this->render_view('guide.php');
        });
    }

    // -------------------------------------------------------------------------
    // Internals
    // -------------------------------------------------------------------------

    /**
     * Admin wrapper layout.
     *
     * @param callable $content_fn
     */
    private function wrap(callable $content_fn): void
    {
        if (!Capabilities::can_manage()) {
            wp_die(esc_html__('You do not have permission to access this page.', 'readylock'));
        }

        echo '<div class="wrap readylock-wrap">';

        // Optional header block
        echo '<div style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">';
        echo '<span class="dashicons dashicons-lock" style="font-size:22px;line-height:1;"></span>';
        echo '<h1 style="margin:0;">' . esc_html__('ReadyLock', 'readylock') . '</h1>';
        echo '</div>';

        call_user_func($content_fn);

        echo '</div>';
    }

    /**
     * Render a view by filename under admin/views.
     */
    private function render_view(string $filename): void
    {
        $filename = trim($filename);
        if ($filename === '') {
            wp_die(esc_html__('Invalid view file.', 'readylock'));
        }

        $path = READYLOCK_PLUGIN_DIR . 'admin/views/' . $filename;

        if (!is_readable($path)) {
            wp_die(esc_html__('View not found:', 'readylock') . ' ' . esc_html($filename));
        }

        /** @noinspection PhpIncludeInspection */
        require $path;
    }

    /**
     * Check current admin screen belongs to ReadyLock.
     */
    private function is_readylock_admin_screen(): bool
    {
        if (!function_exists('get_current_screen')) {
            return false;
        }

        $screen = get_current_screen();
        if (!is_object($screen)) {
            return false;
        }

        $id = isset($screen->id) ? (string) $screen->id : '';

        // Common patterns:
        // - toplevel_page_readylock
        // - readylock_page_readylock-meta-locks
        // - readylock_page_readylock-plans
        // - readylock_page_readylock-message
        // - readylock_page_readylock-guide
        if (strpos($id, 'toplevel_page_readylock') !== false) {
            return true;
        }

        if (strpos($id, 'readylock_page_') !== false) {
            return true;
        }

        return false;
    }
}
