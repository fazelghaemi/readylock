<?php

declare(strict_types=1);

namespace ReadyLock\Admin;

use ReadyLock\Security\Capabilities;
use function ReadyLock\Helpers\get_options;
use function ReadyLock\Helpers\update_options;
use function ReadyLock\Helpers\sanitize_meta_keys;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * مدیریت ذخیره تنظیمات ادمین (از طریق admin-post.php)
 *
 * اکشن‌ها:
 * - action=readylock_save_general
 * - action=readylock_save_meta_catalog
 * - action=readylock_save_locks
 * - action=readylock_save_plans
 * - action=readylock_save_message
 */
final class AdminSettings
{
    private const NONCE_FIELD  = '_readylock_nonce';
    private const NONCE_ACTION = 'readylock_admin_save';

    public static function boot(): void
    {
        if (!is_admin()) {
            return;
        }

        $self = new self();
        $self->register();
    }

    public function register(): void
    {
        add_action('admin_post_readylock_save_general', array($this, 'handle_save_general'));
        add_action('admin_post_readylock_save_meta_catalog', array($this, 'handle_save_meta_catalog'));
        add_action('admin_post_readylock_save_locks', array($this, 'handle_save_locks'));
        add_action('admin_post_readylock_save_plans', array($this, 'handle_save_plans'));
        add_action('admin_post_readylock_save_message', array($this, 'handle_save_message'));
    }

    // -------------------------------------------------------------------------
    // ذخیره تنظیمات عمومی
    // -------------------------------------------------------------------------

    public function handle_save_general(): void
    {
        $this->must_be_allowed();

        $options = get_options();

        $admin_bypass            = $this->post_bool('admin_bypass', true);
        $rest_hide_locked_meta   = $this->post_bool('rest_hide_locked_meta', true);
        $admin_hide_locked_meta  = $this->post_bool('admin_hide_locked_meta', false);

        // NEW: حذف داده‌ها هنگام حذف افزونه
        $delete_data_on_uninstall = $this->post_bool('delete_data_on_uninstall', false);

        $bypass_roles_raw = $this->post_array('bypass_roles');
        $bypass_roles     = $this->sanitize_role_slugs($bypass_roles_raw);

        $options['general'] = array_merge(
            isset($options['general']) && is_array($options['general']) ? $options['general'] : array(),
            array(
                'admin_bypass'            => $admin_bypass,
                'bypass_roles'            => $bypass_roles,
                'rest_hide_locked_meta'   => $rest_hide_locked_meta,
                'admin_hide_locked_meta'  => $admin_hide_locked_meta,
                'delete_data_on_uninstall' => $delete_data_on_uninstall,
            )
        );

        update_options($options);

        $this->redirect_back(array('rl_saved' => 'general'));
    }

    // -------------------------------------------------------------------------
    // ذخیره متا کاتالوگ
    // -------------------------------------------------------------------------

    public function handle_save_meta_catalog(): void
    {
        $this->must_be_allowed();

        $options = get_options();

        $raw_text = $this->post_string('meta_catalog_text', '');
        $raw_arr  = $this->post_array('meta_catalog');

        $keys = array();

        if ($raw_text !== '') {
            $chunks = preg_split('/[\\r\\n,]+/', $raw_text) ?: array();
            foreach ($chunks as $c) {
                $c = is_string($c) ? trim($c) : '';
                if ($c !== '') {
                    $keys[] = $c;
                }
            }
        } elseif (!empty($raw_arr)) {
            foreach ($raw_arr as $c) {
                if (is_string($c)) {
                    $keys[] = $c;
                }
            }
        }

        $keys = sanitize_meta_keys($keys);

        if (!isset($options['locking']) || !is_array($options['locking'])) {
            $options['locking'] = array();
        }

        $options['locking']['meta_catalog'] = $keys;

        update_options($options);

        $this->redirect_back(array('rl_saved' => 'meta_catalog'));
    }

    // -------------------------------------------------------------------------
    // ذخیره Locks
    // -------------------------------------------------------------------------

    public function handle_save_locks(): void
    {
        $this->must_be_allowed();

        $options = get_options();

        if (!isset($options['locking']) || !is_array($options['locking'])) {
            $options['locking'] = array();
        }

        $locks_json = $this->post_string('locks_json', '');
        $locks      = array();

        if ($locks_json !== '') {
            $decoded = json_decode($locks_json, true);

            if (is_array($decoded)) {
                foreach ($decoded as $lock) {
                    if (!is_array($lock)) {
                        continue;
                    }
                    $normalized = $this->normalize_lock_from_input($lock);
                    if ($normalized !== null) {
                        $locks[] = $normalized;
                    }
                }
            }
        } else {
            // فرم کلاسیک (فعلاً استفاده نمی‌کنیم، ولی برای آینده آماده است)
            $ids = $this->post_array('lock_id');

            foreach ($ids as $id) {
                if (!is_string($id)) {
                    continue;
                }
                $id = trim($id);
                if ($id === '') {
                    continue;
                }

                $enabled = $this->post_bool('enabled_' . $id, true);

                $meta_keys = $this->post_array('meta_keys_' . $id);
                $plans     = $this->post_array('required_plans_' . $id);

                $scope      = $this->post_string('scope_' . $id, 'global');
                $post_types = $this->post_array('post_types_' . $id);
                $note       = $this->post_string('note_' . $id, '');

                $normalized = $this->normalize_lock_from_input(array(
                    'id'             => $id,
                    'enabled'        => $enabled,
                    'meta_keys'      => $meta_keys,
                    'required_plans' => $plans,
                    'scope'          => $scope,
                    'post_types'     => $post_types,
                    'note'           => $note,
                ));

                if ($normalized !== null) {
                    $locks[] = $normalized;
                }
            }
        }

        $options['locking']['locks'] = $locks;
        update_options($options);

        $this->redirect_back(array('rl_saved' => 'locks'));
    }

    // -------------------------------------------------------------------------
    // ذخیره Plans و نگاشت به محصولات ووکامرس
    // -------------------------------------------------------------------------

    public function handle_save_plans(): void
    {
        $this->must_be_allowed();

        $options = get_options();

        if (!isset($options['plans']) || !is_array($options['plans'])) {
            $options['plans'] = array();
        }

        $mapping_json = $this->post_string('wc_mapping_json', '');
        $mapping      = array();

        if ($mapping_json !== '') {
            $decoded = json_decode($mapping_json, true);

            if (is_array($decoded)) {
                foreach ($decoded as $plan_slug => $conf) {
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

                    $mapping[sanitize_key($plan_slug)] = array(
                        'product_ids' => $product_ids,
                    );
                }
            }
        } else {
            // فرم کلاسیک (برای آینده)
            $plan_slugs = $this->post_array('plan_slug');

            foreach ($plan_slugs as $slug) {
                if (!is_string($slug)) {
                    continue;
                }
                $slug = sanitize_key($slug);
                if ($slug === '') {
                    continue;
                }

                $raw = $this->post_string('product_ids_' . $slug, '');
                $ids = array();

                if ($raw !== '') {
                    $chunks = preg_split('/[\\s,]+/', $raw) ?: array();
                    foreach ($chunks as $c) {
                        $pid = (int) trim((string) $c);
                        if ($pid > 0) {
                            $ids[] = $pid;
                        }
                    }
                }

                $ids = array_values(array_unique($ids));
                if (!$ids) {
                    continue;
                }

                $mapping[$slug] = array('product_ids' => $ids);
            }
        }

        $options['plans']['wc_mapping'] = $mapping;
        update_options($options);

        $this->redirect_back(array('rl_saved' => 'plans'));
    }

    // -------------------------------------------------------------------------
    // ذخیره پیام قفل‌شده
    // -------------------------------------------------------------------------

    public function handle_save_message(): void
    {
        $this->must_be_allowed();

        $options = get_options();

        $style             = $this->post_string('style', 'card');
        $title             = $this->post_string('title', 'این بخش ویژه است');
        $body              = $this->post_string('body', 'برای مشاهده این بخش، باید اشتراک ویژه تهیه کنید.');
        $cta_label         = $this->post_string('cta_label', 'خرید اشتراک');
        $cta_url           = $this->post_string('cta_url', '');
        $show_login_hint   = $this->post_bool('show_login_hint', true);
        $allow_custom_html = $this->post_bool('allow_custom_html', false);

        $style = in_array($style, array('card', 'minimal'), true) ? $style : 'card';

        $options['message'] = array_merge(
            isset($options['message']) && is_array($options['message']) ? $options['message'] : array(),
            array(
                'style'              => $style,
                'title'              => $title,
                'body'               => $body,
                'cta_label'          => $cta_label,
                'cta_url'            => esc_url_raw($cta_url),
                'show_login_hint'    => $show_login_hint,
                'allow_custom_html'  => $allow_custom_html,
            )
        );

        update_options($options);

        $this->redirect_back(array('rl_saved' => 'message'));
    }

    // -------------------------------------------------------------------------
    // ابزارها
    // -------------------------------------------------------------------------

    private function must_be_allowed(): void
    {
        if (!Capabilities::can_manage()) {
            wp_die(__('شما مجوز انجام این عملیات را ندارید.', 'readylock'));
        }

        $nonce = isset($_POST[self::NONCE_FIELD]) ? sanitize_text_field((string) wp_unslash($_POST[self::NONCE_FIELD])) : '';
        if ($nonce === '' || !wp_verify_nonce($nonce, self::NONCE_ACTION)) {
            wp_die(__('بررسی امنیتی ناموفق بود. لطفاً دوباره تلاش کنید.', 'readylock'));
        }
    }

    private function post_string(string $key, string $default = ''): string
    {
        if (!isset($_POST[$key])) {
            return $default;
        }

        $v = wp_unslash($_POST[$key]);

        if (is_array($v)) {
            return $default;
        }

        return sanitize_text_field((string) $v);
    }

    private function post_bool(string $key, bool $default = false): bool
    {
        if (!isset($_POST[$key])) {
            return $default;
        }

        $v = wp_unslash($_POST[$key]);

        if (is_array($v)) {
            return $default;
        }

        $v = (string) $v;

        return ($v === '1' || $v === 'true' || $v === 'yes' || $v === 'on');
    }

    /**
     * @return array<int, mixed>
     */
    private function post_array(string $key): array
    {
        if (!isset($_POST[$key])) {
            return array();
        }

        $v = wp_unslash($_POST[$key]);

        return is_array($v) ? $v : array();
    }

    /**
     * @param array<int, mixed> $roles
     * @return array<int, string>
     */
    private function sanitize_role_slugs(array $roles): array
    {
        $out = array();

        foreach ($roles as $r) {
            if (!is_string($r)) {
                continue;
            }
            $r = sanitize_key($r);
            if ($r !== '') {
                $out[] = $r;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * نرمال‌سازی Lock برای جلوگیری از قفل‌های ناقص/خطرناک
     *
     * @param array<string,mixed> $lock
     * @return array<string,mixed>|null
     */
    private function normalize_lock_from_input(array $lock): ?array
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

        // بدون meta_keys هیچ قفلی معنی ندارد
        if (!$meta_keys) {
            return null;
        }

        $required_plans = array();
        if (isset($lock['required_plans']) && is_array($lock['required_plans'])) {
            foreach ($lock['required_plans'] as $p) {
                if (!is_string($p)) {
                    continue;
                }
                $p = sanitize_key($p);
                if ($p !== '') {
                    $required_plans[] = $p;
                }
            }
        }
        $required_plans = array_values(array_unique($required_plans));

        // بدون پلن، قفل خطرناک است (ممکن است دائمی شود)
        if (!$required_plans) {
            return null;
        }

        $scope = isset($lock['scope']) && is_string($lock['scope']) ? trim($lock['scope']) : 'global';
        $scope = in_array($scope, array('global', 'post_type'), true) ? $scope : 'global';

        $post_types = array();
        if ($scope === 'post_type' && isset($lock['post_types']) && is_array($lock['post_types'])) {
            foreach ($lock['post_types'] as $pt) {
                if (!is_string($pt)) {
                    continue;
                }
                $pt = sanitize_key($pt);
                if ($pt !== '') {
                    $post_types[] = $pt;
                }
            }
            $post_types = array_values(array_unique($post_types));
        }

        $note = isset($lock['note']) && is_string($lock['note']) ? sanitize_text_field($lock['note']) : '';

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

    /**
     * ریدایرکت امن به صفحه قبلی + پارامتر وضعیت
     *
     * @param array<string,string> $args
     */
    private function redirect_back(array $args = array()): void
    {
        $ref = wp_get_referer();
        if (!$ref) {
            $ref = admin_url('admin.php?page=readylock');
        }

        $url = add_query_arg($args, $ref);

        wp_safe_redirect($url);
        exit;
    }

    /**
     * نانس فرم‌های ادمین
     */
    public static function nonce_field(): void
    {
        wp_nonce_field(self::NONCE_ACTION, self::NONCE_FIELD);
    }
}

// بوت خودکار در ادمین
AdminSettings::boot();
