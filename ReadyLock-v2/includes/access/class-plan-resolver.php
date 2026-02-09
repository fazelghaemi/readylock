<?php

declare(strict_types=1);

namespace ReadyLock\Access;

use function ReadyLock\Helpers\opt;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Resolves which plans are active for a given user.
 *
 * Current approach (WooCommerce core + optional WooCommerce Subscriptions):
 * - Admin maps plan slugs -> WooCommerce product IDs (in options: plans.wc_mapping)
 * - If WooCommerce Subscriptions is available, an "active" subscription containing a mapped product
 *   marks that plan as active (recommended path).
 * - Otherwise (or as a fallback), a completed/processing order containing a mapped product
 *   marks that plan as owned.
 *
 * Notes:
 * - We intentionally keep this class "read-only". Assigning expiry / membership meta should be handled
 *   by order/subscription listeners.
 * - Optional expiry support for one-time purchases:
 *   If user meta "readylock_plan_expiry_{plan_slug}" is set (unix timestamp), plan is active only if now < expiry.
 */
final class PlanResolver
{
    /**
     * Get list of active plan slugs for a user.
     *
     * @return array<int,string>
     */
    public function get_active_plans_for_user(int $user_id): array
    {
        if ($user_id <= 0) {
            return array();
        }

        $mapping = opt('plans.wc_mapping', array());
        if (!is_array($mapping) || empty($mapping)) {
            return array();
        }

        $plan_to_products = $this->build_plan_to_products($mapping);
        if (!$plan_to_products) {
            return array();
        }

        $active = array();

        // 1) WooCommerce Subscriptions (preferred, if available)
        $active_from_subs = $this->get_active_plans_from_subscriptions($user_id, $plan_to_products);
        if ($active_from_subs) {
            $active = array_merge($active, $active_from_subs);
        }

        // 2) WooCommerce core orders (fallback / one-time products)
        $active_from_orders = $this->get_active_plans_from_orders($user_id, $plan_to_products);
        if ($active_from_orders) {
            $active = array_merge($active, $active_from_orders);
        }

        $active = array_values(array_unique(array_map('strval', $active)));

        // 3) Apply optional expiry check for one-time plans.
        $active = array_values(array_filter($active, function (string $plan_slug) use ($user_id): bool {
            return !$this->is_plan_expired($user_id, $plan_slug);
        }));

        /**
         * Filter: modify resolved active plans for a user.
         *
         * @param array<int,string> $active
         * @param int              $user_id
         */
        $active = apply_filters('readylock_active_plans_for_user', $active, $user_id);

        return is_array($active) ? array_values(array_unique(array_map('strval', $active))) : array();
    }

    /**
     * Check if user has at least one of required plans.
     *
     * @param array<int,string> $required_plans
     */
    public function user_has_any_plan(int $user_id, array $required_plans): bool
    {
        if ($user_id <= 0 || empty($required_plans)) {
            return false;
        }

        $required_plans = array_values(array_filter(array_map('strval', $required_plans)));
        if (!$required_plans) {
            return false;
        }

        $active = $this->get_active_plans_for_user($user_id);
        if (!$active) {
            return false;
        }

        foreach ($required_plans as $plan) {
            if (in_array($plan, $active, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build normalized mapping: plan_slug => product_ids[]
     *
     * @param array<string,mixed> $mapping
     * @return array<string,array<int,int>>
     */
    private function build_plan_to_products(array $mapping): array
    {
        $plan_to_products = array();

        foreach ($mapping as $plan_slug => $conf) {
            if (!is_string($plan_slug) || $plan_slug === '') {
                continue;
            }
            if (!is_array($conf)) {
                continue;
            }

            $product_ids = array();

            if (isset($conf['product_ids']) && is_array($conf['product_ids'])) {
                foreach ($conf['product_ids'] as $pid) {
                    $pid = (int) $pid;
                    if ($pid > 0) {
                        $product_ids[] = $pid;
                    }
                }
            }

            $product_ids = array_values(array_unique($product_ids));
            if (!$product_ids) {
                continue;
            }

            $plan_to_products[$plan_slug] = $product_ids;
        }

        return $plan_to_products;
    }

    /**
     * Resolve active plans using WooCommerce orders (completed/processing by default).
     *
     * @param array<string,array<int,int>> $plan_to_products
     * @return array<int,string>
     */
    private function get_active_plans_from_orders(int $user_id, array $plan_to_products): array
    {
        if (!function_exists('wc_get_orders') || !function_exists('wc_get_order')) {
            return array();
        }

        $statuses = apply_filters(
            'readylock_plan_resolver_allowed_order_statuses',
            array('completed', 'processing'),
            $user_id
        );

        if (!is_array($statuses) || !$statuses) {
            $statuses = array('completed', 'processing');
        }

        // wc_get_orders is HPOS-safe.
        $order_ids = wc_get_orders(array(
            'customer_id' => $user_id,
            'status'      => $statuses,
            'return'      => 'ids',
            'limit'       => 50,
        ));

        if (empty($order_ids) || !is_array($order_ids)) {
            return array();
        }

        // Convert to a quick lookup from product_id => plan_slug(s)
        $product_to_plans = $this->invert_plan_map($plan_to_products);

        $owned = array();

        foreach ($order_ids as $order_id) {
            $order_id = (int) $order_id;
            if ($order_id <= 0) {
                continue;
            }

            $order = wc_get_order($order_id);
            if (!is_object($order) || !method_exists($order, 'get_items')) {
                continue;
            }

            $items = $order->get_items();
            if (empty($items)) {
                continue;
            }

            foreach ($items as $item) {
                if (!is_object($item) || !method_exists($item, 'get_product_id')) {
                    continue;
                }

                $product_id = (int) $item->get_product_id();
                if ($product_id <= 0) {
                    continue;
                }

                if (!isset($product_to_plans[$product_id])) {
                    continue;
                }

                foreach ($product_to_plans[$product_id] as $plan_slug) {
                    $owned[] = $plan_slug;
                }
            }
        }

        return array_values(array_unique(array_map('strval', $owned)));
    }

    /**
     * Resolve active plans using WooCommerce Subscriptions, if installed.
     *
     * @param array<string,array<int,int>> $plan_to_products
     * @return array<int,string>
     */
    private function get_active_plans_from_subscriptions(int $user_id, array $plan_to_products): array
    {
        // WooCommerce Subscriptions helper function (most reliable entry point).
        if (!function_exists('wcs_get_users_subscriptions')) {
            return array();
        }

        $allowed_statuses = apply_filters(
            'readylock_plan_resolver_allowed_subscription_statuses',
            array('active', 'trial'),
            $user_id
        );

        if (!is_array($allowed_statuses) || !$allowed_statuses) {
            $allowed_statuses = array('active', 'trial');
        }

        $subs = wcs_get_users_subscriptions($user_id);

        if (empty($subs) || !is_array($subs)) {
            return array();
        }

        $product_to_plans = $this->invert_plan_map($plan_to_products);

        $active = array();

        foreach ($subs as $sub) {
            // $sub is expected to be a WC_Subscription, but keep defensive checks.
            if (!is_object($sub) || !method_exists($sub, 'get_status') || !method_exists($sub, 'get_items')) {
                continue;
            }

            $status = (string) $sub->get_status();
            if (!in_array($status, $allowed_statuses, true)) {
                continue;
            }

            $items = $sub->get_items();
            if (empty($items)) {
                continue;
            }

            foreach ($items as $item) {
                if (!is_object($item) || !method_exists($item, 'get_product_id')) {
                    continue;
                }

                $product_id = (int) $item->get_product_id();
                if ($product_id <= 0) {
                    continue;
                }

                if (!isset($product_to_plans[$product_id])) {
                    continue;
                }

                foreach ($product_to_plans[$product_id] as $plan_slug) {
                    $active[] = $plan_slug;
                }
            }
        }

        return array_values(array_unique(array_map('strval', $active)));
    }

    /**
     * Optional expiry check for one-time plans.
     *
     * @return bool true if expired
     */
    private function is_plan_expired(int $user_id, string $plan_slug): bool
    {
        $plan_slug = trim($plan_slug);
        if ($plan_slug === '') {
            return false;
        }

        $meta_key = apply_filters(
            'readylock_plan_expiry_meta_key',
            'readylock_plan_expiry_' . $plan_slug,
            $user_id,
            $plan_slug
        );

        if (!is_string($meta_key) || $meta_key === '') {
            $meta_key = 'readylock_plan_expiry_' . $plan_slug;
        }

        $expiry = get_user_meta($user_id, $meta_key, true);
        if ($expiry === '' || $expiry === null) {
            // No expiry stored => treat as non-expiring.
            return false;
        }

        $expiry_ts = (int) $expiry;
        if ($expiry_ts <= 0) {
            return false;
        }

        return time() >= $expiry_ts;
    }

    /**
     * Invert map plan->products into product->plans (supports shared products).
     *
     * @param array<string,array<int,int>> $plan_to_products
     * @return array<int,array<int,string>>
     */
    private function invert_plan_map(array $plan_to_products): array
    {
        $product_to_plans = array();

        foreach ($plan_to_products as $plan_slug => $product_ids) {
            if (!is_string($plan_slug) || empty($product_ids)) {
                continue;
            }
            foreach ($product_ids as $pid) {
                $pid = (int) $pid;
                if ($pid <= 0) {
                    continue;
                }
                if (!isset($product_to_plans[$pid])) {
                    $product_to_plans[$pid] = array();
                }
                $product_to_plans[$pid][] = $plan_slug;
            }
        }

        // Normalize
        foreach ($product_to_plans as $pid => $slugs) {
            $product_to_plans[(int) $pid] = array_values(array_unique(array_map('strval', (array) $slugs)));
        }

        return $product_to_plans;
    }
}