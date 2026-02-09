<?php

declare(strict_types=1);

namespace ReadyLock\Helpers;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * IMPORTANT:
 * Keep helpers pure and side-effect free as much as possible.
 * No direct echo/print here.
 */

const OPTION_KEY = 'readylock_options';

/**
 * Get full ReadyLock options array.
 *
 * @return array<string, mixed>
 */
function get_options(): array
{
    $opt = get_option(OPTION_KEY, array());

    return is_array($opt) ? $opt : array();
}

/**
 * Update full options array (single write).
 *
 * @param array<string, mixed> $options
 */
function update_options(array $options): bool
{
    return (bool) update_option(OPTION_KEY, $options, false);
}

/**
 * Get an option by dot path: e.g. "message.title" or "general.admin_bypass".
 *
 * @param string $path
 * @param mixed  $default
 * @return mixed
 */
function opt(string $path, $default = null)
{
    $options = get_options();

    $segments = array_values(array_filter(explode('.', $path), 'strlen'));
    if (!$segments) {
        return $default;
    }

    $cursor = $options;
    foreach ($segments as $seg) {
        if (!is_array($cursor) || !array_key_exists($seg, $cursor)) {
            return $default;
        }
        $cursor = $cursor[$seg];
    }

    return $cursor;
}

/**
 * Set an option by dot path and persist.
 *
 * @param string $path
 * @param mixed  $value
 */
function set_opt(string $path, $value): bool
{
    $options  = get_options();
    $segments = array_values(array_filter(explode('.', $path), 'strlen'));
    if (!$segments) {
        return false;
    }

    $cursor =& $options;
    foreach ($segments as $i => $seg) {
        if ($i === count($segments) - 1) {
            $cursor[$seg] = $value;
            break;
        }

        if (!isset($cursor[$seg]) || !is_array($cursor[$seg])) {
            $cursor[$seg] = array();
        }
        $cursor =& $cursor[$seg];
    }

    return update_options($options);
}

/**
 * Sanitize a meta key safely.
 */
function sanitize_meta_key_strict(string $key): string
{
    // WP meta keys are typically lowercase alphanum + underscore.
    // But we allow dashes too because some plugins use them.
    $key = trim($key);
    $key = strtolower($key);

    // Remove invalid chars
    $key = preg_replace('/[^a-z0-9_\\-:]/', '', $key) ?? '';

    return $key;
}

/**
 * Sanitize array of meta keys.
 *
 * @param array<int, string> $keys
 * @return array<int, string>
 */
function sanitize_meta_keys(array $keys): array
{
    $out = array();

    foreach ($keys as $k) {
        if (!is_string($k)) {
            continue;
        }

        $k = sanitize_meta_key_strict($k);
        if ($k === '') {
            continue;
        }

        $out[] = $k;
    }

    // Unique & reindex
    $out = array_values(array_unique($out));

    return $out;
}

/**
 * Returns current user roles.
 *
 * @return array<int, string>
 */
function current_user_roles(): array
{
    if (!is_user_logged_in()) {
        return array();
    }

    $user = wp_get_current_user();
    if (!$user || empty($user->roles) || !is_array($user->roles)) {
        return array();
    }

    return array_values(array_unique(array_map('strval', $user->roles)));
}

/**
 * Checks if current user is admin.
 */
function is_admin_user(): bool
{
    return current_user_can('manage_options');
}

/**
 * Get buy/upgrade URL.
 * Priority:
 * 1) message.cta_url (admin custom)
 * 2) WooCommerce myaccount/subscriptions (later)
 * 3) WooCommerce shop page
 */
function get_cta_url(): string
{
    $custom = (string) opt('message.cta_url', '');
    $custom = trim($custom);

    if ($custom !== '') {
        return esc_url_raw($custom);
    }

    if (function_exists('wc_get_page_permalink')) {
        $shop = wc_get_page_permalink('shop');
        if (is_string($shop) && $shop !== '') {
            return esc_url_raw($shop);
        }
    }

    return esc_url_raw(home_url('/'));
}

/**
 * Is HTML allowed in locked message?
 * Default false for safety.
 */
function allow_custom_html(): bool
{
    return (bool) opt('message.allow_custom_html', false);
}

/**
 * KSES sanitizer for message body when HTML is allowed.
 */
function kses_message_html(string $html): string
{
    $allowed = array(
        'a' => array(
            'href'   => true,
            'title'  => true,
            'target' => true,
            'rel'    => true,
            'class'  => true,
        ),
        'strong' => array(),
        'em'     => array(),
        'br'     => array(),
        'p'      => array('class' => true),
        'span'   => array('class' => true),
        'ul'     => array('class' => true),
        'ol'     => array('class' => true),
        'li'     => array('class' => true),
        'code'   => array('class' => true),
    );

    return (string) wp_kses($html, $allowed);
}
