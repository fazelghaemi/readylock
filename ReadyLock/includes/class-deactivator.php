<?php

declare(strict_types=1);

namespace ReadyLock\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Runs on plugin deactivation.
 *
 * We do NOT delete data here (options/meta) to avoid data loss.
 * Data removal must be handled in uninstall.php only.
 */
final class Deactivator
{
    /**
     * Main deactivation handler.
     */
    public static function deactivate(): void
    {
        self::clear_scheduled_events();
    }

    /**
     * Clear any scheduled events (none yet, but kept for future use).
     */
    private static function clear_scheduled_events(): void
    {
        // Example placeholder:
        // $hook = 'readylock_cron_check_expirations';
        // $timestamp = wp_next_scheduled($hook);
        // while ($timestamp) {
        //     wp_unschedule_event($timestamp, $hook);
        //     $timestamp = wp_next_scheduled($hook);
        // }
    }
}
