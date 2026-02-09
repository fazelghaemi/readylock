<?php

declare(strict_types=1);

namespace ReadyLock\Admin;

use ReadyLock\Security\Capabilities;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Admin bootstrap:
 * - Adds menu pages
 * - Enqueues admin assets
 * - Renders admin views (as PHP templates)
 */
final class Admin
{
    private const MENU_SLUG = 'readylock';

    public function register(): void
    {
        add_action('admin_menu', array($this, 'register_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    public function register_menu(): void
    {
        if (!Capabilities::can_manage()) {
            return;
        }

        $capability = Capabilities::CAP_MANAGE;

        // Main menu
        add_menu_page(
            __('ReadyLock', 'readylock'),
            __('ReadyLock', 'readylock'),
            $capability,
            self::MENU_SLUG,
            array($this, 'render_settings_page'),
            'dashicons-lock',
            58
        );
        
        // Submenus
        add_submenu_page(
            self::MENU_SLUG,
            __('Guide', 'readylock'),
            __('Guide', 'readylock'),
            $capability,
            'readylock-guide',
            array($this, 'render_guide_page')
        );
        
        add_submenu_page(
            self::MENU_SLUG,
            __('Settings', 'readylock'),
            __('Settings', 'readylock'),
            $capability,
            self::MENU_SLUG,
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('Meta Locks', 'readylock'),
            __('Meta Locks', 'readylock'),
            $capability,
            'readylock-meta-locks',
            array($this, 'render_meta_locks_page')
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('Plans', 'readylock'),
            __('Plans', 'readylock'),
            $capability,
            'readylock-plans',
            array($this, 'render_plan_mapping_page')
        );

        add_submenu_page(
            self::MENU_SLUG,
            __('Locked Message', 'readylock'),
            __('Locked Message', 'readylock'),
            $capability,
            'readylock-message',
            array($this, 'render_message_designer_page')
        );
    }

    /**
     * Enqueue admin assets only on plugin pages.
     */
    public function render_guide_page(): void
{
    $this->render_view('guide.php');
}

    public function enqueue_assets(string $hook_suffix): void
    {
        if (!Capabilities::can_manage()) {
            return;
        }

        // Our pages look like: toplevel_page_readylock, readylock_page_readylock-meta-locks, ...
        if (strpos($hook_suffix, 'readylock') === false) {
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
                'nonce'   => wp_create_nonce('readylock_admin'),
            )
        );
    }

    // -------------------------------------------------------------------------
    // Renderers
    // -------------------------------------------------------------------------

    public function render_settings_page(): void
    {
        $this->render_view('settings-page.php');
    }

    public function render_meta_locks_page(): void
    {
        $this->render_view('meta-locks.php');
    }

    public function render_plan_mapping_page(): void
    {
        $this->render_view('plan-mapping.php');
    }

    public function render_message_designer_page(): void
    {
        $this->render_view('message-designer.php');
    }

    private function render_view(string $file): void
    {
        if (!Capabilities::can_manage()) {
            wp_die(__('You do not have permission to access this page.', 'readylock'));
        }

        $path = READYLOCK_PLUGIN_DIR . 'admin/views/' . $file;

        if (!is_readable($path)) {
            echo '<div class="wrap"><h1>ReadyLock</h1><p>' .
                esc_html__('View file not found.', 'readylock') .
                '</p></div>';
            return;
        }

        echo '<div class="wrap readylock-wrap">';
        require $path;
        echo '</div>';
    }
}
