<?php

declare(strict_types=1);

namespace ReadyLock\Access;

use function ReadyLock\Helpers\opt;
use function ReadyLock\Helpers\sanitize_meta_keys;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Meta lock model (stored in options).
 *
 * Options schema (locking.locks):
 * [
 *   [
 *     'id'          => 'lock_xxx',           // string unique
 *     'enabled'     => true,                // bool
 *     'meta_keys'   => ['prompt_json'],      // array of meta keys to lock
 *     'required_plans' => ['vip','pro'],     // array of plan slugs (any-of)
 *     'scope'       => 'post_type',          // future: post_type / taxonomy / specific_posts
 *     'post_types'  => ['ready_prompt'],     // optional
 *     'note'        => 'Locks prompt JSON',  // optional
 *   ],
 * ]
 *
 * For phase-1:
 * - We support scope = 'global' (all post types) and 'post_type' (specific types).
 */
final class MetaLock
{
    /**
     * Get all locks from options (validated & normalized).
     *
     * @return array<int, array<string, mixed>>
     */
    public function get_locks(): array
    {
        $locks = opt('locking.locks', array());
        if (!is_array($locks)) {
            return array();
        }

        $out = array();

        foreach ($locks as $lock) {
            if (!is_array($lock)) {
                continue;
            }

            $normalized = $this->normalize_lock($lock);
            if ($normalized === null) {
                continue;
            }

            $out[] = $normalized;
        }

        return $out;
    }

    /**
     * Returns required plans for a meta key in a given context.
     * If multiple locks match, union of required plans is used (stricter).
     *
     * @param string               $meta_key
     * @param array<string, mixed> $context  Example: ['post_id'=>123,'post_type'=>'ready_prompt']
     * @return array<int, string>
     */
    public function required_plans_for_meta(string $meta_key, array $context = array()): array
    {
        $meta_key = strtolower(trim($meta_key));
        if ($meta_key === '') {
            return array();
        }

        $locks = $this->get_locks();
        if (!$locks) {
            return array();
        }

        $required = array();

        foreach ($locks as $lock) {
            if (empty($lock['enabled'])) {
                continue;
            }

            $meta_keys = isset($lock['meta_keys']) && is_array($lock['meta_keys']) ? $lock['meta_keys'] : array();
            if (!$meta_keys || !in_array($meta_key, $meta_keys, true)) {
                continue;
            }

            if (!$this->lock_matches_context($lock, $context)) {
                continue;
            }

            $plans = isset($lock['required_plans']) && is_array($lock['required_plans']) ? $lock['required_plans'] : array();
            foreach ($plans as $p) {
                $p = is_string($p) ? trim($p) : '';
                if ($p !== '') {
                    $required[] = $p;
                }
            }
        }

        $required = array_values(array_unique(array_map('strval', $required)));

        return $required;
    }

    /**
     * Check if this lock applies to current context.
     *
     * @param array<string, mixed> $lock
     * @param array<string, mixed> $context
     */
    private function lock_matches_context(array $lock, array $context): bool
    {
        $scope = isset($lock['scope']) && is_string($lock['scope']) ? $lock['scope'] : 'global';

        if ($scope === 'global') {
            return true;
        }

        if ($scope === 'post_type') {
            $post_type = isset($context['post_type']) && is_string($context['post_type']) ? $context['post_type'] : '';
            if ($post_type === '') {
                // try to infer from post_id
                if (!empty($context['post_id'])) {
                    $pt = get_post_type((int) $context['post_id']);
                    $post_type = is_string($pt) ? $pt : '';
                }
            }

            $allowed = isset($lock['post_types']) && is_array($lock['post_types']) ? $lock['post_types'] : array();
            $allowed = array_values(array_unique(array_filter(array_map('strval', $allowed))));

            if (!$allowed) {
                // If configured as post_type scope but no types set, treat as global for safety.
                return true;
            }

            return $post_type !== '' && in_array($post_type, $allowed, true);
        }

        // Unknown scopes: do not match (safe default).
        return false;
    }

    /**
     * Normalize and validate a lock entry.
     *
     * @param array<string, mixed> $lock
     * @return array<string, mixed>|null
     */
    private function normalize_lock(array $lock): ?array
    {
        $id = isset($lock['id']) && is_string($lock['id']) ? trim($lock['id']) : '';
        if ($id === '') {
            return null;
        }

        $enabled = isset($lock['enabled']) ? (bool) $lock['enabled'] : true;

        $meta_keys = array();
        if (isset($lock['meta_keys']) && is_array($lock['meta_keys'])) {
            $meta_keys = sanitize_meta_keys($lock['meta_keys']);
        }

        // A lock without meta keys is meaningless.
        if (!$meta_keys) {
            return null;
        }

        $required_plans = array();
        if (isset($lock['required_plans']) && is_array($lock['required_plans'])) {
            foreach ($lock['required_plans'] as $p) {
                $p = is_string($p) ? trim($p) : '';
                if ($p !== '') {
                    $required_plans[] = $p;
                }
            }
        }
        $required_plans = array_values(array_unique(array_map('strval', $required_plans)));

        // A lock without required plans would lock everyone permanently (bad).
        // So we reject it.
        if (!$required_plans) {
            return null;
        }

        $scope = isset($lock['scope']) && is_string($lock['scope']) ? trim($lock['scope']) : 'global';
        if (!in_array($scope, array('global', 'post_type'), true)) {
            $scope = 'global';
        }

        $post_types = array();
        if ($scope === 'post_type' && isset($lock['post_types']) && is_array($lock['post_types'])) {
            $post_types = array_values(array_unique(array_filter(array_map('sanitize_key', $lock['post_types']))));
        }

        $note = isset($lock['note']) && is_string($lock['note']) ? trim($lock['note']) : '';

        return array(
            'id'             => $id,
            'enabled'        => $enabled,
            'meta_keys'      => $meta_keys,
            'required_plans' => $required_plans,
            'scope'          => $scope,
            'post_types'     => $post_types,
            'note'           => $note,
        );
    }
}
