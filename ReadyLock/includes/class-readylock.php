<?php

declare(strict_types=1);

namespace ReadyLock\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main plugin orchestrator.
 *
 * Keeps bootstrap thin and loads modules safely.
 */
final class Plugin
{
    private static ?self $instance = null;

    /** @var bool */
    private bool $ran = false;

    /**
     * Get singleton instance.
     */
    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Prevent direct construction.
     */
    private function __construct()
    {
    }

    /**
     * Prevent cloning.
     */
    private function __clone()
    {
    }

    /**
     * Prevent unserialize.
     */
    public function __wakeup()
    {
        // @phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
        throw new \RuntimeException('ReadyLock: unserialize is not allowed.');
    }

    /**
     * Main entry point.
     */
    public function run(): void
    {
        if ($this->ran) {
            return;
        }
        $this->ran = true;

        $this->includes();
        $this->register_hooks();
        $this->boot_modules();
    }

    /**
     * Safely include plugin files.
     *
     * Note: We do NOT rely on Composer autoload at this stage.
     */
    private function includes(): void
    {
        $files = array(
            // Helpers
            READYLOCK_PLUGIN_DIR . 'includes/helpers/functions.php',

            // Security / capabilities
            READYLOCK_PLUGIN_DIR . 'includes/security/class-capabilities.php',

            // Access control
            READYLOCK_PLUGIN_DIR . 'includes/access/class-plan-resolver.php',
            READYLOCK_PLUGIN_DIR . 'includes/access/class-meta-lock.php',
            READYLOCK_PLUGIN_DIR . 'includes/access/class-access-control.php',

            // WooCommerce integration
            READYLOCK_PLUGIN_DIR . 'includes/integrations/woocommerce/class-wc-plan-mapper.php',
            READYLOCK_PLUGIN_DIR . 'includes/integrations/woocommerce/class-wc-order-listener.php',

            // Admin settings
            READYLOCK_PLUGIN_DIR . 'includes/admin/class-admin-settings.php',

            // UI layers
            READYLOCK_PLUGIN_DIR . 'admin/class-admin.php',
            READYLOCK_PLUGIN_DIR . 'public/class-public.php',
        );

        foreach ($files as $file) {
            if (is_readable($file)) {
                require_once $file;
            }
        }
    }

    /**
     * Register common hooks.
     */
    private function register_hooks(): void
    {
        // Load assets late to let themes/plugins override if needed.
        add_action('init', array($this, 'on_init'), 5);
    }

    /**
     * init hook.
     */
    public function on_init(): void
    {
        // Placeholder for future: register endpoints, etc.
        if (class_exists('ReadyLock\\Security\\Capabilities')) {
            \ReadyLock\Security\Capabilities::register();
        }
    }

    /**
     * Boot modules (admin/public/access/woocommerce) safely.
     */
    private function boot_modules(): void
    {
        // Access control layer (front + REST filters later)
        if (class_exists('ReadyLock\\Access\\AccessControl')) {
            $access = new \ReadyLock\Access\AccessControl();
            if (method_exists($access, 'register')) {
                $access->register();
            }
        }

        // WooCommerce hooks (orders/subscriptions later)
        if (class_exists('ReadyLock\\Integrations\\WooCommerce\\OrderListener')) {
            $listener = new \ReadyLock\Integrations\WooCommerce\OrderListener();
            if (method_exists($listener, 'register')) {
                $listener->register();
            }
        }

        // Admin
        if (is_admin() && class_exists('ReadyLock\\Admin\\Admin')) {
            $admin = new \ReadyLock\Admin\Admin();
            if (method_exists($admin, 'register')) {
                $admin->register();
            }
        }

        // Public
        if (!is_admin() && class_exists('ReadyLock\\PublicSite\\PublicSite')) {
            $public = new \ReadyLock\PublicSite\PublicSite();
            if (method_exists($public, 'register')) {
                $public->register();
            }
        }
    }
}
