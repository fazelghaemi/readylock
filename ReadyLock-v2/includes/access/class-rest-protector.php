<?php

declare(strict_types=1);

namespace ReadyLock\Access;

use function ReadyLock\Helpers\current_user_roles;
use function ReadyLock\Helpers\is_admin_user;
use function ReadyLock\Helpers\opt;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * REST Protector
 *
 * Prevents leakage of locked post meta via WP REST API.
 *
 * Strategy:
 * - On init, automatically attach to all REST-prepared post types:
 *   add_filter("rest_prepare_{$post_type}", ...)
 * - In the handler, if response contains `meta`, remove locked keys for users without access.
 *
 * Notes:
 * - This only protects REST responses (wp-json). It does not affect direct DB access.
 * - Locked meta is determined using MetaLock rules.
 * - Access rules:
 *   - Admin bypass (general.admin_bypass) + bypass roles (general.bypass_roles)
 *   - PlanResolver: user has any required plan(s)
 */
final class RestProtector
{
    private PlanResolver $plan_resolver;
    private MetaLock $meta_lock;

    public function __construct()
    {
        $this->plan_resolver = new PlanResolver();
        $this->meta_lock     = new MetaLock();
    }

    /**
     * Register REST protection hooks.
     */
    public function register(): void
    {
        add_action('init', array($this, 'attach_rest_filters'), 20);
    }

    /**
     * Attach filters for all post types that are exposed in REST.
     */
    public function attach_rest_filters(): void
    {
        // Feature toggle
        $enabled = (bool) opt('general.rest_hide_locked_meta', true);
        if (!$enabled) {
            return;
        }

        // Bypass (admins/bypass roles should still see meta in REST)
        if ($this->is_bypassed_user()) {
            return;
        }

        $post_types = get_post_types(array('show_in_rest' => true), 'objects');

        if (empty($post_types) || !is_array($post_types)) {
            return;
        }

        foreach ($post_types as $type_obj) {
            if (!is_object($type_obj) || empty($type_obj->name)) {
                continue;
            }

            $type = (string) $type_obj->name;

            // Avoid double-hooks
            add_filter(
                'rest_prepare_' . $type,
                array($this, 'filter_rest_prepare_post_type'),
                10,
                3
            );
        }
    }

    /**
     * Filter the REST prepared response for a given post type.
     *
     * @param \WP_REST_Response $response
     * @param \WP_Post         $post
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function filter_rest_prepare_post_type($response, $post, $request)
    {
        if (!($response instanceof \WP_REST_Response)) {
            return $response;
        }

        // Feature toggle (in case options changed after init)
        $enabled = (bool) opt('general.rest_hide_locked_meta', true);
        if (!$enabled) {
            return $response;
        }

        // Bypass check (again, per-request)
        if ($this->is_bypassed_user()) {
            return $response;
        }

        if (!is_object($post) || empty($post->ID)) {
            return $response;
        }

        $post_id   = (int) $post->ID;
        $post_type = isset($post->post_type) ? (string) $post->post_type : (string) get_post_type($post_id);

        $data = $response->get_data();

        if (!is_array($data)) {
            return $response;
        }

        // REST meta usually lives here if register_meta with show_in_rest enabled.
        if (!isset($data['meta']) || !is_array($data['meta'])) {
            // Some setups expose meta elsewhere; we intentionally do not guess.
            return $response;
        }

        $meta = $data['meta'];

        // Determine current user access once
        $user_id = get_current_user_id();

        // Walk through meta keys and remove locked ones
        foreach (array_keys($meta) as $meta_key) {
            if (!is_string($meta_key)) {
                continue;
            }

            $key = strtolower(trim($meta_key));
            if ($key === '') {
                continue;
            }

            $required_plans = $this->meta_lock->required_plans_for_meta($key, array(
                'post_id'   => $post_id,
                'post_type' => $post_type,
            ));

            // Not locked
            if (!$required_plans) {
                continue;
            }

            // If user has any required plan => keep
            if ($user_id > 0 && $this->plan_resolver->user_has_any_plan($user_id, $required_plans)) {
                continue;
            }

            // Locked: remove from REST output (strongest anti-leak)
            unset($meta[$meta_key]);
        }

        $data['meta'] = $meta;
        $response->set_data($data);

        return $response;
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
}
