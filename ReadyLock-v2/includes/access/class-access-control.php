<?php

declare(strict_types=1);

namespace ReadyLock\Access;

use ReadyLock\PublicSite\PublicSite;
use function ReadyLock\Helpers\current_user_roles;
use function ReadyLock\Helpers\is_admin_user;
use function ReadyLock\Helpers\opt;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Access Control layer:
 * - Intercepts post meta access (get_post_metadata)
 * - Blocks reading locked meta keys for users without required plan(s)
 * - Returns:
 *   - HTML placeholder (beautiful message card) ONLY in HTML front-end contexts
 *   - Empty/null values in REST/AJAX/JSON contexts to prevent JSON break or leakage
 *
 * Security/Leak rules:
 * - If locked and user has no access:
 *   - $single = true:
 *       - HTML context => return placeholder HTML
 *       - Data context (REST/AJAX/JSON/admin programmatic) => return '' (or null by policy)
 *   - $single = false:
 *       - Always return empty array to avoid partial leaks.
 *
 * Bypass:
 * - admin_bypass + admins
 * - bypass_roles list
 *
 * Extensibility:
 * - Filters for output behavior and bypass decision.
 */
final class AccessControl
{
    private PlanResolver $plan_resolver;
    private MetaLock $meta_lock;

    public function __construct()
    {
        $this->plan_resolver = new PlanResolver();
        $this->meta_lock     = new MetaLock();
    }

    public function register(): void
    {
        /**
         * get_post_metadata short-circuit filter.
         * @see wp-includes/meta.php
         */
        add_filter('get_post_metadata', array($this, 'filter_get_post_metadata'), 10, 5);
    }

    /**
     * Filter get_post_metadata.
     *
     * @param null|mixed $value     The value to return - a non-null value will short-circuit.
     * @param int        $object_id The post ID
     * @param string     $meta_key  The meta key
     * @param bool       $single    Whether to return only the first value
     * @param string     $meta_type The object type (post)
     * @return mixed
     */
    public function filter_get_post_metadata($value, int $object_id, string $meta_key, bool $single, string $meta_type)
    {
        // Only post meta
        if ($meta_type !== 'post') {
            return $value;
        }

        // Normalize meta key
        $meta_key = strtolower(trim($meta_key));
        if ($meta_key === '') {
            return $value;
        }

        // Allow developers to bypass for specific meta keys.
        $skip = apply_filters('readylock_skip_meta_protection', false, $object_id, $meta_key, $single);
        if ($skip === true) {
            return $value;
        }

        // Bypass rules (admins / chosen roles)
        if ($this->is_bypassed_user()) {
            return $value;
        }

        $post_type = (string) get_post_type($object_id);

        // Per-request cache for required plans
        static $required_cache = array(); // [post_type|meta_key] => array plans
        $cache_key = $post_type . '|' . $meta_key;

        if (array_key_exists($cache_key, $required_cache)) {
            $required_plans = $required_cache[$cache_key];
        } else {
            $required_plans = $this->meta_lock->required_plans_for_meta($meta_key, array(
                'post_id'   => $object_id,
                'post_type' => $post_type,
            ));
            $required_cache[$cache_key] = $required_plans;
        }

        // Not locked
        if (empty($required_plans)) {
            return $value;
        }

        // Determine if current user has access (cached)
        static $access_cache = array(); // [user_id|cache_key] => bool
        $user_id = (int) get_current_user_id();
        $access_key = $user_id . '|' . $cache_key;

        if (array_key_exists($access_key, $access_cache)) {
            $has_access = (bool) $access_cache[$access_key];
        } else {
            $has_access = ($user_id > 0) && $this->plan_resolver->user_has_any_plan($user_id, (array) $required_plans);
            $access_cache[$access_key] = $has_access;
        }

        // Has access => let WordPress handle normal meta retrieval
        if ($has_access) {
            return $value;
        }

        // Locked: decide output policy by context
        $context = $this->detect_context();

        /**
         * Filter: decide locked output mode.
         *
         * Modes:
         * - 'html' => return HTML placeholder for $single requests
         * - 'empty' => return empty string / empty array
         * - 'null' => return null (NOTE: returning null does NOT short-circuit get_post_meta, so NOT recommended)
         *
         * @param string $mode
         * @param array  $context
         * @param int    $post_id
         * @param string $meta_key
         * @param bool   $single
         * @param array  $required_plans
         */
        $mode = apply_filters(
            'readylock_locked_output_mode',
            $context['is_html'] ? 'html' : 'empty',
            $context,
            $object_id,
            $meta_key,
            $single,
            (array) $required_plans
        );

        if (!is_string($mode) || $mode === '') {
            $mode = $context['is_html'] ? 'html' : 'empty';
        }

        // Multi meta should never return HTML; safest is empty array
        if (!$single) {
            return array();
        }

        if ($mode === 'html' && $context['is_html']) {
            return $this->render_locked_placeholder($meta_key, $required_plans, $object_id);
        }

        // Default safe behavior: empty string (short-circuits and prevents leaks)
        if ($mode === 'null') {
            // WARNING: Returning null would NOT short-circuit and WordPress would fetch real meta.
            // So we harden it: still return empty string.
            return '';
        }

        return '';
    }

    /**
     * Determine request context safely.
     *
     * @return array{is_admin:bool,is_rest:bool,is_ajax:bool,is_json:bool,is_html:bool}
     */
    private function detect_context(): array
    {
        $is_admin = is_admin();

        // REST request: WP defines REST_REQUEST during REST dispatch.
        $is_rest = (defined('REST_REQUEST') && REST_REQUEST);

        // AJAX
        $is_ajax = function_exists('wp_doing_ajax') ? (bool) wp_doing_ajax() : (defined('DOING_AJAX') && DOING_AJAX);

        // JSON request: WordPress 5.0+ provides wp_is_json_request()
        $is_json = function_exists('wp_is_json_request') ? (bool) wp_is_json_request() : false;

        // Treat REST or AJAX or JSON as "data context" (never inject HTML)
        $is_html = (!$is_rest && !$is_ajax && !$is_json);

        /**
         * Filter: override detected context.
         *
         * @param array $context
         */
        $context = apply_filters('readylock_detected_context', array(
            'is_admin' => $is_admin,
            'is_rest'  => $is_rest,
            'is_ajax'  => $is_ajax,
            'is_json'  => $is_json,
            'is_html'  => $is_html,
        ));

        // Ensure structure
        if (!is_array($context)) {
            $context = array();
        }

        $context = array_merge(array(
            'is_admin' => $is_admin,
            'is_rest'  => $is_rest,
            'is_ajax'  => $is_ajax,
            'is_json'  => $is_json,
            'is_html'  => $is_html,
        ), $context);

        $context['is_admin'] = (bool) $context['is_admin'];
        $context['is_rest']  = (bool) $context['is_rest'];
        $context['is_ajax']  = (bool) $context['is_ajax'];
        $context['is_json']  = (bool) $context['is_json'];
        $context['is_html']  = (bool) $context['is_html'];

        // Hard safety: if REST/AJAX/JSON then force is_html=false
        if ($context['is_rest'] || $context['is_ajax'] || $context['is_json']) {
            $context['is_html'] = false;
        }

        return $context;
    }

    /**
     * Determine if current user bypasses all locks.
     */
    private function is_bypassed_user(): bool
    {
        // Allow full bypass via filter
        $forced = apply_filters('readylock_force_bypass', null);
        if ($forced === true) {
            return true;
        }
        if ($forced === false) {
            return false;
        }

        // Admin bypass
        $admin_bypass = (bool) opt('general.admin_bypass', true);
        if ($admin_bypass && is_admin_user()) {
            return true;
        }

        // Custom bypass roles
        $roles = current_user_roles();

        $bypass_roles = opt('general.bypass_roles', array());
        if (!is_array($bypass_roles)) {
            $bypass_roles = array();
        }
        $bypass_roles = array_values(array_unique(array_filter(array_map('strval', $bypass_roles))));

        if (!empty($roles) && !empty($bypass_roles)) {
            foreach ($roles as $r) {
                if (in_array($r, $bypass_roles, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Render the locked message placeholder HTML (front-end only).
     *
     * @param string $meta_key
     * @param array  $required_plans
     * @param int    $post_id
     */
    private function render_locked_placeholder(string $meta_key, array $required_plans, int $post_id): string
    {
        $context = array(
            'meta_key'        => $meta_key,
            'post_id'         => $post_id,
            'required_plans'  => array_values(array_unique(array_map('strval', $required_plans))),
        );

        /**
         * Filter: locked placeholder context passed to PublicSite renderer.
         *
         * @param array $context
         */
        $context = apply_filters('readylock_locked_message_context', $context);

        if (!is_array($context)) {
            $context = array(
                'meta_key' => $meta_key,
                'post_id'  => $post_id,
            );
        }

        return PublicSite::render_locked_message($context);
    }
}
