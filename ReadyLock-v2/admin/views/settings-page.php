<?php

declare(strict_types=1);

use ReadyLock\Admin\AdminSettings;
use ReadyLock\Security\Capabilities;
use function ReadyLock\Helpers\opt;

if (!defined('ABSPATH')) {
    exit;
}

if (!Capabilities::can_manage()) {
    wp_die(__('شما اجازه دسترسی به این صفحه را ندارید.', 'readylock'));
}

$saved_flag = isset($_GET['rl_saved']) ? sanitize_text_field((string) $_GET['rl_saved']) : '';

$admin_bypass           = (bool) opt('general.admin_bypass', true);
$rest_hide_locked_meta  = (bool) opt('general.rest_hide_locked_meta', true);
$admin_hide_locked_meta = (bool) opt('general.admin_hide_locked_meta', false);

// NEW: delete data on uninstall
$delete_data_on_uninstall = (bool) opt('general.delete_data_on_uninstall', false);

$bypass_roles = opt('general.bypass_roles', array());
if (!is_array($bypass_roles)) {
    $bypass_roles = array();
}

// فهرست نقش‌ها
global $wp_roles;
$all_roles = is_object($wp_roles) ? (array) $wp_roles->roles : array();

?>

<h1><?php echo esc_html__('تنظیمات ردی لاک', 'readylock'); ?></h1>

<?php if ($saved_flag === 'general'): ?>
    <div class="notice notice-success is-dismissible">
        <p><?php echo esc_html__('تنظیمات با موفقیت ذخیره شد.', 'readylock'); ?></p>
    </div>
<?php endif; ?>

<div class="readylock-card-admin">
    <h2 style="margin-top:0;"><?php echo esc_html__('تنظیمات اصلی', 'readylock'); ?></h2>
    <p class="readylock-muted" style="margin-top:-4px;">
        <?php echo esc_html__('این بخش رفتار کلی قفل‌گذاری، نقش‌های مجاز و امنیت خروجی (REST) را کنترل می‌کند.', 'readylock'); ?>
    </p>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php AdminSettings::nonce_field(); ?>
        <input type="hidden" name="action" value="readylock_save_general" />

        <table class="form-table" role="presentation">
            <tbody>

            <tr>
                <th scope="row">
                    <label for="admin_bypass"><?php echo esc_html__('عبور مدیر (Admin Bypass)', 'readylock'); ?></label>
                </th>
                <td>
                    <label class="readylock-switch">
                        <input type="checkbox" id="admin_bypass" name="admin_bypass" value="1" <?php checked($admin_bypass); ?> />
                        <span class="readylock-slider"></span>
                    </label>

                    <p class="description">
                        <?php echo esc_html__('اگر فعال باشد، مدیر سایت همیشه متاهای قفل‌شده را می‌بیند (حتی بدون خرید پلن).', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="rest_hide_locked_meta"><?php echo esc_html__('مخفی‌سازی متای قفل‌شده در REST API', 'readylock'); ?></label>
                </th>
                <td>
                    <label class="readylock-switch">
                        <input type="checkbox" id="rest_hide_locked_meta" name="rest_hide_locked_meta" value="1" <?php checked($rest_hide_locked_meta); ?> />
                        <span class="readylock-slider"></span>
                    </label>

                    <p class="description">
                        <?php echo esc_html__('اگر فعال باشد، متاهای قفل‌شده از خروجی API حذف می‌شوند تا نشتی اطلاعات رخ ندهد.', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="admin_hide_locked_meta"><?php echo esc_html__('مخفی‌سازی متای قفل‌شده در ویرایشگر مدیریت', 'readylock'); ?></label>
                </th>
                <td>
                    <label class="readylock-switch">
                        <input type="checkbox" id="admin_hide_locked_meta" name="admin_hide_locked_meta" value="1" <?php checked($admin_hide_locked_meta); ?> />
                        <span class="readylock-slider"></span>
                    </label>

                    <p class="description">
                        <?php echo esc_html__('اگر فعال باشد، کاربران غیرمجاز در پنل مدیریت (صفحه ویرایش) هم متاهای قفل‌شده را نمی‌بینند. (در فازهای بعدی کامل‌تر می‌شود)', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label><?php echo esc_html__('نقش‌های مجاز برای عبور (Bypass Roles)', 'readylock'); ?></label>
                </th>
                <td>
                    <div class="readylock-roles-grid">
                        <?php if (!empty($all_roles)): ?>
                            <?php foreach ($all_roles as $slug => $role): ?>
                                <?php
                                $slug = (string) $slug;
                                $name = isset($role['name']) ? (string) $role['name'] : $slug;
                                ?>
                                <label class="readylock-role-item">
                                    <input type="checkbox"
                                           name="bypass_roles[]"
                                           value="<?php echo esc_attr($slug); ?>"
                                        <?php checked(in_array($slug, $bypass_roles, true)); ?> />
                                    <span><?php echo esc_html($name); ?></span>
                                </label>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="readylock-muted"><?php echo esc_html__('نقشی یافت نشد.', 'readylock'); ?></p>
                        <?php endif; ?>
                    </div>

                    <p class="description">
                        <?php echo esc_html__('نقش‌هایی که اینجا انتخاب می‌شوند، بدون نیاز به خرید پلن، متاهای قفل‌شده را خواهند دید.', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            </tbody>
        </table>

        <hr/>

        <h2><?php echo esc_html__('پاکسازی داده‌ها', 'readylock'); ?></h2>
        <p class="readylock-muted">
            <?php echo esc_html__('این گزینه فقط هنگام «حذف کامل افزونه» (Uninstall) اثر می‌کند، نه غیرفعال‌سازی (Deactivate).', 'readylock'); ?>
        </p>

        <table class="form-table" role="presentation">
            <tbody>
            <tr>
                <th scope="row">
                    <label for="delete_data_on_uninstall"><?php echo esc_html__('حذف داده‌ها هنگام حذف افزونه', 'readylock'); ?></label>
                </th>
                <td>
                    <label class="readylock-switch">
                        <input type="checkbox" id="delete_data_on_uninstall" name="delete_data_on_uninstall" value="1" <?php checked($delete_data_on_uninstall); ?> />
                        <span class="readylock-slider"></span>
                    </label>

                    <p class="description">
                        <?php echo esc_html__('اگر فعال باشد، هنگام حذف افزونه، تنظیمات ردی لاک و کش‌های کاربر پاک می‌شوند. این کار برگشت‌ناپذیر است.', 'readylock'); ?>
                    </p>
                </td>
            </tr>
            </tbody>
        </table>

        <p>
            <button class="button button-primary" type="submit">
                <?php echo esc_html__('ذخیره تنظیمات', 'readylock'); ?>
            </button>
        </p>
    </form>
</div>
