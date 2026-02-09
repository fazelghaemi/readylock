<?php

declare(strict_types=1);

namespace ReadyLock\Integrations\WooCommerce;

use function ReadyLock\Helpers\opt;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plan <-> WooCommerce Products mapper.
 *
 * Stored in options: plans.wc_mapping
 *
 * Schema (phase-1):
 * [
 *   'vip' => [
 *     'product_ids' => [123, 124]
 *   ],
 *   'pro' => [
 *     'product_ids' => [200]
 *   ]
 * ]
 *
 * Later:
 * - variations
 * - durations
 * - subscription products
 */
final class PlanMapper
{
    /**
     * Get mapping normalized.
     *
     * @return array<string, array{product_ids: array<int,int>}>
     */
    public function get_mapping(): array
    {
        $raw = opt('plans.wc_mapping', array());
        if (!is_array($raw) || empty($raw)) {
            return array();
        }

        $out = array();

        foreach ($raw as $plan_slug => $conf) {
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

            $out[$plan_slug] = array(
                'product_ids' => $product_ids,
            );
        }

        return $out;
    }

    /**
     * Return product ids for a plan slug.
     *
     * @return array<int,int>
     */
    public function get_products_for_plan(string $plan_slug): array
    {
        $plan_slug = sanitize_key($plan_slug);
        if ($plan_slug === '') {
            return array();
        }

        $map = $this->get_mapping();

        return isset($map[$plan_slug]) ? $map[$plan_slug]['product_ids'] : array();
    }

    /**
     * Validate product IDs exist (best-effort).
     *
     * @param array<int,int> $product_ids
     * @return array<int,int> valid ids
     */
    public function validate_products_exist(array $product_ids): array
    {
        if (!function_exists('wc_get_product')) {
            return array();
        }

        $valid = array();

        foreach ($product_ids as $pid) {
            $pid = (int) $pid;
            if ($pid <= 0) {
                continue;
            }

            $p = wc_get_product($pid);
            if ($p) {
                $valid[] = $pid;
            }
        }

        return array_values(array_unique($valid));
    }
}
