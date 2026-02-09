<?php

declare(strict_types=1);

namespace ReadyLock\Security;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Capabilities & roles strategy:
 * - We DO NOT create new roles by default (safe for existing sites).
 * - We add a capability to administrators (and optionally shop_manager).
 * - Later, admin UI can allow adding capability to other roles.
 *
 * Capability key: readylock_manage
 */
final class Capabilities
{
    public const CAP_MANAGE = 'readylock_manage';

    /**
     * Ensure capability exists on appropriate roles.
     * Called on init (and on activation).
     */
    public static function register(): void
    {
        // Administrator always gets it.
        self::grant_to_role('administrator', self::CAP_MANAGE);

        // Shop Manager usually manages WooCommerce products/plans, makes sense to grant.
        self::grant_to_role('shop_manager', self::CAP_MANAGE);

        // Note: We do not revoke caps here to avoid unexpected access loss.
        // Revocation (if needed) can be done via settings UI later.
    }

    /**
     * Grant cap to a role if role exists.
     */
    private static function grant_to_role(string $role_slug, string $cap): void
    {
        if (!function_exists('get_role')) {
            return;
        }

        $role = get_role($role_slug);
        if (!$role) {
            return;
        }

        if (!$role->has_cap($cap)) {
            $role->add_cap($cap);
        }
    }

    /**
     * Check if current user can manage ReadyLock.
     */
    public static function can_manage(): bool
    {
        return current_user_can(self::CAP_MANAGE) || current_user_can('manage_options');
    }
}
