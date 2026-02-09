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
 * Phase-1 approach (WooCommerce core only):
 * - Admin maps plan slugs to WooCommerce product IDs (and optionally variations later).
 * - If user has at least one completed/processing order containing mapped product,
 *   we mark that plan as "owned".
 *
 * Later improvements:
 * - Support expiry durations
 * - Support Woo Subscriptions (active subscription check)
 * - Support plan levels and priority
 */
final class PlanResolver
{
    /**
     * Return list of plan slugs active for a user.
     *
     * @param int $user_id
     * @return array<int, string>
     */
    public function get_active_plans_for_user(int $user_id): array
    {
        if ($user_id <= 0) {
            return array();
        }

        // If WooCommerce is missing, no plans.
        if (!function_exists('wc_get_orders')) {
            return array();
        }

        $mapping = opt('plans.wc_mapping', array());
        if (!is_array($mapping) || empty($mapping)) {
            return array();
        }

        $owned = array();

        // Collect all product IDs we care about for quick matching.
        // Mapping schema (initial):
        // wc_mapping = [
        //   'pro' => ['product_ids' => [123, 124]],
        //   'vip' => ['product_ids' => [200]],
        // ]
        $plan_to_products = array();
        foreach ($mapping as $plan_slug => $conf) {
            if (!is_string($plan_slug)) {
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

        if (!$plan_to_products) {
            return array();
        }

        // Fetch user's orders (limit to recent ones to keep it fast).
        $orders = wc_get_orders(array(
            'customer_id' => $user_id,
            'limit'       => 50,
            'orderby'     => 'date',
            'order'       => 'DESC',
            'status'      => array('wc-completed', 'wc-processing'),
            'return'      => 'objects',
        ));

        if (empty($orders) || !is_array($orders)) {
            return array();
        }

        foreach ($orders as $order) {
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

                foreach ($plan_to_products as $plan_slug => $product_ids) {
                    if (in_array($product_id, $product_ids, true)) {
                        $owned[] = $plan_slug;
                    }
                }
            }
        }

        $owned = array_values(array_unique(array_map('strval', $owned)));

        return $owned;
    }

    /**
     * Check if user has at least one of required plans.
     *
     * @param int              $user_id
     * @param array<int,string> $required_plans
     */
    public function user_has_any_plan(int $user_id, array $required_plans): bool
    {
        $required_plans = array_values(array_unique(array_filter(array_map('strval', $required_plans))));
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
}
