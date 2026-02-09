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
    wp_die(__('شما اجازه دسترسی به این صفحه را ندارید.', 'readylock'));
}

$saved_flag = isset($_GET['rl_saved']) ? sanitize_text_field((string) $_GET['rl_saved']) : '';

$style             = (string) opt('message.style', 'card');
$title             = (string) opt('message.title', __('این بخش ویژه است', 'readylock'));
$body              = (string) opt('message.body', __('برای مشاهده این بخش، باید اشتراک ویژه تهیه کنید.', 'readylock'));
$cta_label         = (string) opt('message.cta_label', __('خرید اشتراک', 'readylock'));
$cta_url           = (string) opt('message.cta_url', '');
$show_login_hint   = (bool) opt('message.show_login_hint', true);
$allow_custom_html = (bool) opt('message.allow_custom_html', false);

$style = in_array($style, array('card', 'minimal'), true) ? $style : 'card';

?>

<h1><?php echo esc_html__('پیام قفل‌شده (ظاهر و متن)', 'readylock'); ?></h1>

<?php if ($saved_flag === 'message'): ?>
    <div class="notice notice-success is-dismissible">
        <p><?php echo esc_html__('پیام با موفقیت ذخیره شد.', 'readylock'); ?></p>
    </div>
<?php endif; ?>

<div class="readylock-card-admin">
    <h2 style="margin-top:0;"><?php echo esc_html__('تنظیم پیام نمایش داده‌شده به کاربر', 'readylock'); ?></h2>

    <p class="readylock-muted" style="margin-top:-4px;max-width:920px;">
        <?php echo esc_html__('هر زمان کاربر به متای قفل‌شده دسترسی نداشته باشد، این پیام نمایش داده می‌شود. می‌توانید متن، CTA و سبک نمایش را تغییر دهید.', 'readylock'); ?>
    </p>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php AdminSettings::nonce_field(); ?>
        <input type="hidden" name="action" value="readylock_save_message" />

        <table class="form-table" role="presentation">
            <tbody>

            <tr>
                <th scope="row">
                    <label for="style"><?php echo esc_html__('سبک نمایش', 'readylock'); ?></label>
                </th>
                <td>
                    <select name="style" id="style">
                        <option value="card" <?php selected($style, 'card'); ?>><?php echo esc_html__('کارت (پیشنهادی)', 'readylock'); ?></option>
                        <option value="minimal" <?php selected($style, 'minimal'); ?>><?php echo esc_html__('حداقلی', 'readylock'); ?></option>
                    </select>
                    <p class="description">
                        <?php echo esc_html__('سبک ظاهری پیام قفل. (در فاز بعد تنظیم رنگ/آیکن/انیمیشن هم اضافه می‌شود)', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="title"><?php echo esc_html__('عنوان', 'readylock'); ?></label>
                </th>
                <td>
                    <input type="text" class="regular-text" id="title" name="title"
                           value="<?php echo esc_attr($title); ?>" />
                    <p class="description">
                        <?php echo esc_html__('عنوان کوتاه پیام. مثال: «این بخش ویژه است»', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="body"><?php echo esc_html__('متن پیام', 'readylock'); ?></label>
                </th>
                <td>
                    <textarea id="body" name="body" rows="6" style="width:100%;max-width:920px;"><?php echo esc_textarea($body); ?></textarea>
                    <p class="description">
                        <?php echo esc_html__('متن اصلی پیام. می‌توانید مزیت اشتراک را هم توضیح دهید یا کاربر را راهنمایی کنید.', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="cta_label"><?php echo esc_html__('متن دکمه (CTA)', 'readylock'); ?></label>
                </th>
                <td>
                    <input type="text" class="regular-text" id="cta_label" name="cta_label"
                           value="<?php echo esc_attr($cta_label); ?>" />
                    <p class="description">
                        <?php echo esc_html__('متن دکمه اقدام. مثال: «خرید اشتراک»', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="cta_url"><?php echo esc_html__('لینک دکمه', 'readylock'); ?></label>
                </th>
                <td>
                    <input type="url" class="large-text" id="cta_url" name="cta_url"
                           value="<?php echo esc_attr($cta_url); ?>"
                           placeholder="<?php echo esc_attr__('اگر خالی باشد، صفحه فروشگاه ووکامرس استفاده می‌شود.', 'readylock'); ?>" />
                    <p class="description">
                        <?php echo esc_html__('اگر خالی باشد، افزونه به‌صورت خودکار لینک فروشگاه ووکامرس را استفاده می‌کند.', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="show_login_hint"><?php echo esc_html__('نمایش راهنمای ورود', 'readylock'); ?></label>
                </th>
                <td>
                    <label class="readylock-switch">
                        <input type="checkbox" id="show_login_hint" name="show_login_hint" value="1" <?php checked($show_login_hint); ?> />
                        <span class="readylock-slider"></span>
                    </label>
                    <p class="description">
                        <?php echo esc_html__('اگر کاربر وارد نشده باشد، یک لینک «ورود» هم نمایش داده می‌شود.', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="allow_custom_html"><?php echo esc_html__('اجازه HTML محدود در متن', 'readylock'); ?></label>
                </th>
                <td>
                    <label class="readylock-switch">
                        <input type="checkbox" id="allow_custom_html" name="allow_custom_html" value="1" <?php checked($allow_custom_html); ?> />
                        <span class="readylock-slider"></span>
                    </label>
                    <p class="description">
                        <?php echo esc_html__('اگر فعال باشد، در «متن پیام» اجازه تعداد محدودی تگ HTML (به‌صورت امن‌سازی‌شده) داده می‌شود.', 'readylock'); ?>
                    </p>
                </td>
            </tr>

            </tbody>
        </table>

        <p>
            <button class="button button-primary" type="submit">
                <?php echo esc_html__('ذخیره پیام', 'readylock'); ?>
            </button>
        </p>
    </form>
</div>

<div class="readylock-card-admin">
    <h2 style="margin-top:0;"><?php echo esc_html__('پیش‌نمایش', 'readylock'); ?></h2>
    <p class="readylock-muted" style="max-width:920px;margin-top:-6px;">
        <?php echo esc_html__('این پیش‌نمایش دقیقاً با همان تمپلیت فرانت ساخته می‌شود؛ بنابراین نتیجه نهایی نزدیک به چیزی است که کاربر می‌بیند.', 'readylock'); ?>
    </p>

    <?php
    echo PublicSite::render_locked_message(array(
        'meta_key'   => 'prompt_json',
        'cta_label'  => $cta_label,
        'cta_url'    => $cta_url,
    )); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    ?>
</div>
