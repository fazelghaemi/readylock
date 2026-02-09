<?php

declare(strict_types=1);

use ReadyLock\Admin\AdminSettings;
use ReadyLock\Security\Capabilities;
use function ReadyLock\Helpers\opt;

if (!defined('ABSPATH')) {
    exit;
}

if (!Capabilities::can_manage()) {
    wp_die(__('You do not have permission to access this page.', 'readylock'));
}

$admin_bypass           = (bool) opt('general.admin_bypass', true);
$rest_hide_locked_meta  = (bool) opt('general.rest_hide_locked_meta', true);
$admin_hide_locked_meta = (bool) opt('general.admin_hide_locked_meta', false);

$bypass_roles = opt('general.bypass_roles', array());
if (!is_array($bypass_roles)) {
    $bypass_roles = array();
}

// All editable roles list
global $wp_roles;
$all_roles = is_object($wp_roles) ? $wp_roles->roles : array();
$saved_flag = isset($_GET['rl_saved']) ? sanitize_text_field((string) $_GET['rl_saved']) : '';
?>

<h1><?php echo esc_html__('ReadyLock Settings', 'readylock'); ?></h1>

<?php if ($saved_flag === 'general'): ?>
    <div class="notice notice-success is-dismissible">
        <p><?php echo esc_html__('Settings saved.', 'readylock'); ?></p>
    </div>
<?php endif; ?>

<div class="readylock-card-admin">
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php AdminSettings::nonce_field(); ?>
        <input type="hidden" name="action" value="readylock_save_general" />

        <table class="form-table" role="presentation">
            <tbody>

            <tr>
                <th scope="row">
                    <label for="admin_bypass"><?php echo esc_html__('Admin bypass', 'readylock'); ?></label>
                </th>
                <td>
                    <label class="readylock-switch">
                        <input type="checkbox" id="admin_bypass" name="admin_bypass" value="1" <?php checked($admin_bypass); ?> />
                        <span class="readylock-slider"></span>
                    </label>
                    <p class="description">
                        <?php echo esc_html__('If enabled, admins can always see locked meta.', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="rest_hide_locked_meta"><?php echo esc_html__('Hide locked meta in REST', 'readylock'); ?></label>
                </th>
                <td>
                    <label class="readylock-switch">
                        <input type="checkbox" id="rest_hide_locked_meta" name="rest_hide_locked_meta" value="1" <?php checked($rest_hide_locked_meta); ?> />
                        <span class="readylock-slider"></span>
                    </label>
                    <p class="description">
                        <?php echo esc_html__('If enabled, locked meta will be removed/emptied in REST responses (implemented in later step).', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="admin_hide_locked_meta"><?php echo esc_html__('Hide locked meta in wp-admin editor', 'readylock'); ?></label>
                </th>
                <td>
                    <label class="readylock-switch">
                        <input type="checkbox" id="admin_hide_locked_meta" name="admin_hide_locked_meta" value="1" <?php checked($admin_hide_locked_meta); ?> />
                        <span class="readylock-slider"></span>
                    </label>
                    <p class="description">
                        <?php echo esc_html__('If enabled, locked meta will be hidden from edit screen for non-bypass users (later step).', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label><?php echo esc_html__('Bypass roles', 'readylock'); ?></label>
                </th>
                <td>
                    <div class="readylock-roles-grid">
                        <?php foreach ((array) $all_roles as $slug => $role): ?>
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
                    </div>

                    <p class="description">
                        <?php echo esc_html__('Selected roles can see locked meta without buying plans.', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            </tbody>
        </table>

        <p>
            <button class="button button-primary" type="submit">
                <?php echo esc_html__('Save settings', 'readylock'); ?>
            </button>
        </p>
    </form>
</div>
