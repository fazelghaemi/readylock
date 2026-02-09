<?php

declare(strict_types=1);

namespace ReadyLock\Integrations\WooCommerce;

use function ReadyLock\Helpers\opt;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WooCommerce Order Listener
 *
 * Listens to order status changes and refreshes user's "active plans" cache.
 */
final class OrderListener
{
    private const USER_META_ACTIVE_PLANS = '_readylock_active_plans';
    private const USER_META_LAST_REFRESH = '_readylock_plans_refreshed_at';

    public function register(): void
    {
        // When order is paid/completed
        add_action('woocommerce_order_status_completed', array($this, 'on_order_done'), 10, 1);
        add_action('woocommerce_order_status_processing', array($this, 'on_order_done'), 10, 1);

        // If order is refunded/cancelled, refresh too (for safety)
        add_action('woocommerce_order_status_refunded', array($this, 'on_order_done'), 10, 1);
        add_action('woocommerce_order_status_cancelled', array($this, 'on_order_done'), 10, 1);
        add_action('woocommerce_order_status_failed', array($this, 'on_order_done'), 10, 1);
    }

    /**
     * @param int $order_id
     */
    public function on_order_done(int $order_id): void
    {
        if ($order_id <= 0 || !function_exists('wc_get_order')) {
            return;
        }

        $order = wc_get_order($order_id);
        if (!$order || !is_object($order)) {
            return;
        }

        $user_id = (int) $order->get_user_id();
        if ($user_id <= 0) {
            return;
        }

        $plans = $this->resolve_plans_from_user_orders($user_id);

        update_user_meta($user_id, self::USER_META_ACTIVE_PLANS, $plans);
        update_user_meta($user_id, self::USER_META_LAST_REFRESH, (string) time());
    }

    /**
     * Resolve plans by scanning user's recent paid orders (same logic as PlanResolver for now).
     *
     * @return array<int, string>
     */
    private function resolve_plans_from_user_orders(int $user_id): array
    {
        if (!function_exists('wc_get_orders')) {
            return array();
        }

        $mapping = opt('plans.wc_mapping', array());
        if (!is_array($mapping) || empty($mapping)) {
            return array();
        }

        $plan_to_products = array();
        foreach ($mapping as $plan_slug => $conf) {
            if (!is_string($plan_slug) || !is_array($conf)) {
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
            if ($product_ids) {
                $plan_to_products[(string) $plan_slug] = $product_ids;
            }
        }

        if (!$plan_to_products) {
            return array();
        }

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

        $owned = array();

        foreach ($orders as $order) {
            if (!is_object($order) || !method_exists($order, 'get_items')) {
                continue;
            }

            foreach ((array) $order->get_items() as $item) {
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

        return array_values(array_unique(array_map('strval', $owned)));
    }
}
