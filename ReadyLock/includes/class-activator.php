<?php

declare(strict_types=1);

namespace ReadyLock\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Runs on plugin activation.
 * - Sets default options (idempotent)
 * - Registers capabilities (safe)
 * - Stores install metadata
 */
final class Activator
{
    /**
     * Main activation handler.
     */
    public static function activate(): void
    {
        self::set_install_meta();
        self::ensure_default_options();
        self::ensure_capabilities();
    }

    /**
     * Store install time / version.
     */
    private static function set_install_meta(): void
    {
        $installed_at_key = 'readylock_installed_at';
        $version_key      = 'readylock_version';

        if (get_option($installed_at_key, '') === '') {
            add_option($installed_at_key, (string) time(), '', false);
        }

        $current_version = defined('READYLOCK_VERSION') ? (string) READYLOCK_VERSION : '0.0.0';
        if (get_option($version_key, '') === '') {
            add_option($version_key, $current_version, '', false);
        } else {
            update_option($version_key, $current_version, false);
        }
    }

    /**
     * Ensure plugin options exist with safe defaults.
     */
    private static function ensure_default_options(): void
    {
        $option_key = 'readylock_options';

        $defaults = array(
            'general' => array(
                // If true, admins bypass all locks.
                'admin_bypass' => true,

                // Additional roles that bypass locks (slugs).
                'bypass_roles' => array(),

                // If true, hide locked meta in REST responses.
                // (We’ll implement later in AccessControl.)
                'rest_hide_locked_meta' => true,

                // If true, hide locked meta in wp-admin edit screen (read-only).
                // (We’ll implement later.)
                'admin_hide_locked_meta' => false,
            ),

            'locking' => array(
                /**
                 * List of meta keys available to lock (admin-defined catalog).
                 * Example: ['prompt_json', 'prompt_meta', 'rl_prompt_data']
                 */
                'meta_catalog' => array(),

                /**
                 * Active locks: each lock tells which meta keys are locked and for which plan(s).
                 * We’ll define the exact schema later in class-meta-lock.php
                 */
                'locks' => array(),
            ),

            'plans' => array(
                /**
                 * Plan definitions (internal). Later we map each plan to WooCommerce product(s).
                 * Schema later in WC plan mapper.
                 */
                'defined_plans' => array(),

                /**
                 * Plan → WooCommerce mapping (product_id, variation_id, etc.)
                 * Schema later in class-wc-plan-mapper.php
                 */
                'wc_mapping' => array(),
            ),

            'message' => array(
                // Message style preset (later will drive template/CSS).
                'style' => 'card',

                // Title shown when meta is locked.
                'title' => 'این بخش ویژه است',

                // Body shown when meta is locked.
                'body'  => 'برای مشاهده این بخش، باید اشتراک ویژه تهیه کنید.',

                // Button label.
                'cta_label' => 'خرید اشتراک',

                // Target: where to send user to buy (page url or WC product archive).
                'cta_url'   => '',

                // Optional: show login hint.
                'show_login_hint' => true,

                // Optional: custom HTML allowed? (kept false by default for safety)
                'allow_custom_html' => false,
            ),
        );

        $existing = get_option($option_key, null);

        if (!is_array($existing)) {
            add_option($option_key, $defaults, '', false);
            return;
        }

        // Merge defaults without overwriting existing values.
        $merged = self::array_deep_merge_defaults($existing, $defaults);

        // Only update if something is missing.
        if ($merged !== $existing) {
            update_option($option_key, $merged, false);
        }
    }

    /**
     * Register capabilities on activation (safe no-fatal).
     */
    private static function ensure_capabilities(): void
    {
        if (class_exists('ReadyLock\\Security\\Capabilities') && method_exists('ReadyLock\\Security\\Capabilities', 'register')) {
            \ReadyLock\Security\Capabilities::register();
        }
    }

    /**
     * Deep merge that keeps existing values, only fills missing keys from defaults.
     *
     * @param array $existing
     * @param array $defaults
     * @return array
     */
    private static function array_deep_merge_defaults(array $existing, array $defaults): array
    {
        foreach ($defaults as $key => $value) {
            if (!array_key_exists($key, $existing)) {
                $existing[$key] = $value;
                continue;
            }

            if (is_array($value) && is_array($existing[$key])) {
                $existing[$key] = self::array_deep_merge_defaults($existing[$key], $value);
            }
        }

        return $existing;
    }
}
