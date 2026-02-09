<?php

declare(strict_types=1);

use ReadyLock\Admin\AdminSettings;
use ReadyLock\Security\Capabilities;
use ReadyLock\PublicSite\PublicSite;
use function ReadyLock\Helpers\opt;

if (!defined('ABSPATH')) {
    exit;
}

if (!Capabilities::can_manage()) {
    wp_die(__('You do not have permission to access this page.', 'readylock'));
}

$saved_flag = isset($_GET['rl_saved']) ? sanitize_text_field((string) $_GET['rl_saved']) : '';

$style             = (string) opt('message.style', 'card');
$title             = (string) opt('message.title', 'این بخش ویژه است');
$body              = (string) opt('message.body', 'برای مشاهده این بخش، باید اشتراک ویژه تهیه کنید.');
$cta_label         = (string) opt('message.cta_label', 'خرید اشتراک');
$cta_url           = (string) opt('message.cta_url', '');
$show_login_hint   = (bool) opt('message.show_login_hint', true);
$allow_custom_html = (bool) opt('message.allow_custom_html', false);

$style = in_array($style, array('card', 'minimal'), true) ? $style : 'card';
?>

<h1><?php echo esc_html__('Locked Message', 'readylock'); ?></h1>

<?php if ($saved_flag === 'message'): ?>
    <div class="notice notice-success is-dismissible">
        <p><?php echo esc_html__('Message saved.', 'readylock'); ?></p>
    </div>
<?php endif; ?>

<div class="readylock-card-admin">
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php AdminSettings::nonce_field(); ?>
        <input type="hidden" name="action" value="readylock_save_message" />

        <table class="form-table" role="presentation">
            <tbody>

            <tr>
                <th scope="row">
                    <label for="style"><?php echo esc_html__('Style', 'readylock'); ?></label>
                </th>
                <td>
                    <select name="style" id="style">
                        <option value="card" <?php selected($style, 'card'); ?>>Card</option>
                        <option value="minimal" <?php selected($style, 'minimal'); ?>>Minimal</option>
                    </select>
                    <p class="description"><?php echo esc_html__('Choose a preset style.', 'readylock'); ?></p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="title"><?php echo esc_html__('Title', 'readylock'); ?></label>
                </th>
                <td>
                    <input type="text" class="regular-text" id="title" name="title"
                           value="<?php echo esc_attr($title); ?>" />
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="body"><?php echo esc_html__('Body', 'readylock'); ?></label>
                </th>
                <td>
                    <textarea id="body" name="body" rows="5" style="width:100%;max-width:920px;"><?php echo esc_textarea($body); ?></textarea>
                    <p class="description">
                        <?php echo esc_html__('Main text shown to users when meta is locked.', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="cta_label"><?php echo esc_html__('CTA label', 'readylock'); ?></label>
                </th>
                <td>
                    <input type="text" class="regular-text" id="cta_label" name="cta_label"
                           value="<?php echo esc_attr($cta_label); ?>" />
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="cta_url"><?php echo esc_html__('CTA URL', 'readylock'); ?></label>
                </th>
                <td>
                    <input type="url" class="large-text" id="cta_url" name="cta_url"
                           value="<?php echo esc_attr($cta_url); ?>"
                           placeholder="https://example.com/shop" />
                    <p class="description">
                        <?php echo esc_html__('If empty, it will fallback to WooCommerce shop page.', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="show_login_hint"><?php echo esc_html__('Show login hint', 'readylock'); ?></label>
                </th>
                <td>
                    <label class="readylock-switch">
                        <input type="checkbox" id="show_login_hint" name="show_login_hint" value="1" <?php checked($show_login_hint); ?> />
                        <span class="readylock-slider"></span>
                    </label>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="allow_custom_html"><?php echo esc_html__('Allow limited HTML', 'readylock'); ?></label>
                </th>
                <td>
                    <label class="readylock-switch">
                        <input type="checkbox" id="allow_custom_html" name="allow_custom_html" value="1" <?php checked($allow_custom_html); ?> />
                        <span class="readylock-slider"></span>
                    </label>
                    <p class="description">
                        <?php echo esc_html__('If enabled, limited HTML tags are allowed in Body (sanitized).', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            </tbody>
        </table>

        <p>
            <button class="button button-primary" type="submit">
                <?php echo esc_html__('Save message', 'readylock'); ?>
            </button>
        </p>
    </form>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('Preview', 'readylock'); ?></h2>
    <?php
    // Real preview using the same public template.
    echo PublicSite::render_locked_message(array(
        'meta_key'   => 'prompt_json',
        'cta_label'  => $cta_label,
        'cta_url'    => $cta_url,
    )); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    ?>
</div>
