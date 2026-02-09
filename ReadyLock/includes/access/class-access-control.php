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
 * - Intercepts post meta access
 * - Decides if a meta key is locked
 * - Returns either actual value or locked message placeholder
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
        // Intercept all post meta reads
        add_filter('get_post_metadata', array($this, 'filter_get_post_metadata'), 10, 5);

        // Future: hide locked meta in REST responses explicitly (later).
        // add_filter('rest_prepare_post', ...);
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

        $meta_key = strtolower(trim($meta_key));
        if ($meta_key === '') {
            return $value;
        }

        // If lock system is disabled globally? (future option)
        // For now, we assume enabled.

        // Bypass rules
        if ($this->is_bypassed_user()) {
            return $value;
        }

        $context = array(
            'post_id'   => $object_id,
            'post_type' => (string) get_post_type($object_id),
        );

        $required_plans = $this->meta_lock->required_plans_for_meta($meta_key, $context);

        // Not locked
        if (!$required_plans) {
            return $value;
        }

        $user_id = get_current_user_id();
        if ($user_id > 0 && $this->plan_resolver->user_has_any_plan($user_id, $required_plans)) {
            // Has access
            return $value;
        }

        // Locked: short-circuit here. We MUST return something.
        if ($single) {
            return $this->render_locked_placeholder($meta_key);
        }

        // For multi meta, return empty array to avoid leakage.
        return array();
    }

    /**
     * Determine if current user bypasses all locks.
     */
    private function is_bypassed_user(): bool
    {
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

        if ($roles && $bypass_roles) {
            foreach ($roles as $r) {
                if (in_array($r, $bypass_roles, true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Render the locked message placeholder HTML.
     */
    private function render_locked_placeholder(string $meta_key): string
    {
        $context = array(
            'meta_key' => $meta_key,
        );

        // Use public renderer template
        return PublicSite::render_locked_message($context);
    }
}
