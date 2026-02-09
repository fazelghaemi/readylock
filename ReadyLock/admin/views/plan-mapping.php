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

$saved_flag = isset($_GET['rl_saved']) ? sanitize_text_field((string) $_GET['rl_saved']) : '';

$mapping = opt('plans.wc_mapping', array());
if (!is_array($mapping)) {
    $mapping = array();
}

// Prettify JSON
$mapping_json = wp_json_encode($mapping, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
if (!is_string($mapping_json) || $mapping_json === '') {
    $mapping_json = "{}";
}

?>

<h1><?php echo esc_html__('Plans', 'readylock'); ?></h1>

<?php if ($saved_flag === 'plans'): ?>
    <div class="notice notice-success is-dismissible">
        <p><?php echo esc_html__('Plans mapping saved.', 'readylock'); ?></p>
    </div>
<?php endif; ?>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('Map plans to WooCommerce products', 'readylock'); ?></h2>

    <p class="description">
        <?php echo esc_html__('هر plan slug را به یک یا چند product_id ووکامرس مپ کن. کاربر اگر یکی از این محصولات را بخرد، آن plan را خواهد داشت.', 'readylock'); ?>
        <br/>
        <span class="readylock-muted">
            <?php echo esc_html__('پیشنهاد: برای هر پلن یک محصول مجزا بساز (مثلاً اشتراک VIP، اشتراک Pro).', 'readylock'); ?>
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
    </details>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php AdminSettings::nonce_field(); ?>
        <input type="hidden" name="action" value="readylock_save_plans" />

        <textarea name="wc_mapping_json"
                  rows="14"
                  style="width:100%;max-width:920px;font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New', monospace; font-size:12px;"
                  placeholder='{}'><?php echo esc_textarea((string) $mapping_json); ?></textarea>

        <p class="readylock-muted" style="max-width:920px;">
            <?php echo esc_html__('نکته: plan slug فقط حروف/عدد/ـ و _ باشد (مثلاً vip یا pro_plus). product_ids فقط عدد هستند.', 'readylock'); ?>
        </p>

        <p>
            <button class="button button-primary" type="submit">
                <?php echo esc_html__('Save plans', 'readylock'); ?>
            </button>
        </p>
    </form>
</div>

<div class="readylock-card-admin">
    <h3><?php echo esc_html__('Current mapping (read-only)', 'readylock'); ?></h3>

    <?php if (!empty($mapping)): ?>
        <table class="widefat striped" style="max-width:920px;">
            <thead>
            <tr>
                <th><?php echo esc_html__('Plan slug', 'readylock'); ?></th>
                <th><?php echo esc_html__('Product IDs', 'readylock'); ?></th>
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
        <p class="readylock-muted"><?php echo esc_html__('No mapping yet.', 'readylock'); ?></p>
    <?php endif; ?>
</div>
