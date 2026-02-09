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

$mapping = opt('plans.wc_mapping', array());
if (!is_array($mapping)) {
    $mapping = array();
}

$mapping_json = wp_json_encode($mapping, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
if (!is_string($mapping_json) || $mapping_json === '') {
    $mapping_json = "{}";
}

?>

<h1><?php echo esc_html__('پلن‌ها (نگاشت پلن به محصولات ووکامرس)', 'readylock'); ?></h1>

<?php if ($saved_flag === 'plans'): ?>
    <div class="notice notice-success is-dismissible">
        <p><?php echo esc_html__('نگاشت پلن‌ها با موفقیت ذخیره شد.', 'readylock'); ?></p>
    </div>
<?php endif; ?>

<div class="readylock-card-admin">
    <h2 style="margin-top:0;"><?php echo esc_html__('تعریف پلن‌ها و اتصال به ووکامرس', 'readylock'); ?></h2>

    <p class="description">
        <?php echo esc_html__('در این بخش مشخص می‌کنید هر «پلن» (plan slug) به کدام محصول/محصولات ووکامرس وصل باشد.', 'readylock'); ?>
        <br/>
        <span class="readylock-muted">
            <?php echo esc_html__('کاربر اگر یکی از این محصولات را خریداری کند، آن پلن برای او فعال محسوب می‌شود.', 'readylock'); ?>
        </span>
    </p>

    <details style="margin:10px 0;">
        <summary><?php echo esc_html__('نمونه JSON آماده', 'readylock'); ?></summary>
        <pre style="background:rgba(0,0,0,0.03); border:1px solid rgba(0,0,0,0.08); padding:12px; border-radius:12px; overflow:auto; max-width:920px;">
{
  "vip": { "product_ids": [123] },
  "pro": { "product_ids": [200, 201] }
}
        </pre>
        <p class="readylock-muted" style="max-width:920px;margin-top:8px;">
            <?php echo esc_html__('مثال بالا یعنی: با خرید محصول ۱۲۳ پلن vip فعال می‌شود؛ و با خرید ۲۰۰ یا ۲۰۱ پلن pro فعال می‌شود.', 'readylock'); ?>
        </p>
    </details>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php AdminSettings::nonce_field(); ?>
        <input type="hidden" name="action" value="readylock_save_plans" />

        <textarea name="wc_mapping_json"
                  rows="14"
                  style="width:100%;max-width:920px;font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New', monospace; font-size:12px;"
                  placeholder='{}'><?php echo esc_textarea((string) $mapping_json); ?></textarea>

        <p class="readylock-muted" style="max-width:920px;">
            <?php echo esc_html__('نکته ۱: plan slug بهتر است فقط از حروف انگلیسی/عدد/ـ و _ تشکیل شود (مثلاً vip یا pro_plus).', 'readylock'); ?>
            <br/>
            <?php echo esc_html__('نکته ۲: product_ids فقط عدد هستند و باید مربوط به محصولات ووکامرس باشند.', 'readylock'); ?>
        </p>

        <p>
            <button class="button button-primary" type="submit">
                <?php echo esc_html__('ذخیره پلن‌ها', 'readylock'); ?>
            </button>
        </p>
    </form>
</div>

<div class="readylock-card-admin">
    <h3 style="margin-top:0;"><?php echo esc_html__('نگاشت‌های فعلی (نمایش)', 'readylock'); ?></h3>

    <?php if (!empty($mapping)): ?>
        <table class="widefat striped" style="max-width:920px;">
            <thead>
            <tr>
                <th><?php echo esc_html__('نام پلن (slug)', 'readylock'); ?></th>
                <th><?php echo esc_html__('شناسه محصولات ووکامرس', 'readylock'); ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($mapping as $slug => $conf): ?>
                <?php
                $slug = (string) $slug;
                $ids  = isset($conf['product_ids']) && is_array($conf['product_ids']) ? $conf['product_ids'] : array();
                $ids  = array_map('intval', $ids);
                $ids  = array_values(array_unique(array_filter($ids)));
                ?>
                <tr>
                    <td><code class="readylock-inline-code"><?php echo esc_html($slug); ?></code></td>
                    <td><?php echo esc_html(implode(', ', $ids)); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="readylock-muted"><?php echo esc_html__('هنوز نگاشتی ثبت نشده است.', 'readylock'); ?></p>
    <?php endif; ?>
</div>
