<?php

declare(strict_types=1);

namespace ReadyLock;

use ReadyLock\Admin\Admin as AdminBootstrap;
use ReadyLock\Access\AccessControl;
use ReadyLock\Access\RestProtector;
use ReadyLock\PublicSite\PublicSite as PublicBootstrap;
use ReadyLock\Security\Capabilities;
use ReadyLock\Integrations\WooCommerce\OrderListener;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main plugin orchestrator.
 *
 * Responsibilities:
 * - Load translations
 * - Check environment requirements (PHP/WP/WooCommerce)
 * - Register core modules:
 *   - Capabilities (admin access)
 *   - Admin UI
 *   - Public UI
 *   - Meta access control (get_post_metadata)
 *   - REST API leak protection
 *   - WooCommerce listeners (orders/subscriptions cache refresh scaffold)
 *
 * Design goals:
 * - Safe incremental loading
 * - Fail gracefully (admin notice) if WooCommerce missing
 * - Avoid fatal errors on partial setups
 */
final class ReadyLock
{
    private static ?self $instance = null;

    private bool $booted = false;

    /** @var array<int, string> */
    private array $errors = array();

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct()
    {
        // no-op: use instance()
    }

    /**
     * Bootstrap plugin hooks.
     * This should be called from main plugin file (readylock.php).
     */
    public function run(): void
    {
        if ($this->booted) {
            return;
        }
        $this->booted = true;

        // Load i18n early but after plugins loaded
        add_action('plugins_loaded', array($this, 'load_textdomain'), 5);

        // Initialize after WP is ready and plugins are loaded
        add_action('plugins_loaded', array($this, 'init'), 20);

        // Admin notices for environment issues
        add_action('admin_notices', array($this, 'render_admin_notices'), 10);
    }

    /**
     * Load plugin translations.
     */
    public function load_textdomain(): void
    {
        // languages directory inside plugin
        load_plugin_textdomain(
            'readylock',
            false,
            dirname(plugin_basename(READYLOCK_PLUGIN_FILE)) . '/languages'
        );
    }

    /**
     * Initialize modules (only if environment is compatible).
     */
    public function init(): void
    {
        $this->errors = array();

        if (!$this->check_environment()) {
            return;
        }

        // Capabilities (role caps)
        Capabilities::register();

        // Public module (assets + renderer)
        $public = new PublicBootstrap();
        $public->register();

        // Access control for meta reads
        $access = new AccessControl();
        $access->register();

        // REST API leak protection
        $rest = new RestProtector();
        $rest->register();

        // Admin UI
        if (is_admin()) {
            $admin = new AdminBootstrap();
            $admin->register();
        }

        // WooCommerce listeners (keep behind WC presence)
        if ($this->is_woocommerce_active()) {
            $listener = new OrderListener();
            $listener->register();
        }

        /**
         * Action: ReadyLock fully initialized.
         */
        do_action('readylock_initialized');
    }

    /**
     * Check environment compatibility.
     */
    private function check_environment(): bool
    {
        // PHP requirement
        if (defined('PHP_VERSION') && version_compare(PHP_VERSION, '7.4.0', '<')) {
            $this->errors[] = __('ReadyLock requires PHP 7.4 or higher.', 'readylock');
        }

        // WordPress requirement (optional; keep soft)
        global $wp_version;
        if (is_string($wp_version) && version_compare($wp_version, '6.0', '<')) {
            $this->errors[] = __('ReadyLock requires WordPress 6.0 or higher.', 'readylock');
        }

        // WooCommerce requirement (hard for membership purchase)
        if (!$this->is_woocommerce_active()) {
            $this->errors[] = __('ReadyLock requires WooCommerce to be installed and active.', 'readylock');
        }

        // If we have errors, do not proceed with full init.
        return empty($this->errors);
    }

    /**
     * Whether WooCommerce is active.
     */
    private function is_woocommerce_active(): bool
    {
        return class_exists('\WooCommerce') || function_exists('WC');
    }

    /**
     * Render admin notices for environment issues.
     */
    public function render_admin_notices(): void
    {
        if (!is_admin()) {
            return;
        }

        if (empty($this->errors)) {
            return;
        }

        // Only admins should see environment errors
        if (!current_user_can('manage_options')) {
            return;
        }

        echo '<div class="notice notice-error"><p><strong>' .
            esc_html__('ReadyLock could not start:', 'readylock') .
            '</strong></p><ul>';

        foreach ($this->errors as $msg) {
            echo '<li>' . esc_html((string) $msg) . '</li>';
        }

        echo '</ul></div>';
    }
}
