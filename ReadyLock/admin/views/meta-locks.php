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

$meta_catalog = opt('locking.meta_catalog', array());
if (!is_array($meta_catalog)) {
    $meta_catalog = array();
}

$locks = opt('locking.locks', array());
if (!is_array($locks)) {
    $locks = array();
}

$plans_mapping = opt('plans.wc_mapping', array());
if (!is_array($plans_mapping)) {
    $plans_mapping = array();
}

$known_plan_slugs = array_keys($plans_mapping);
sort($known_plan_slugs);

// Prettify JSON for textarea
$locks_json = wp_json_encode($locks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
if (!is_string($locks_json) || $locks_json === '') {
    $locks_json = "[]";
}

// Meta catalog as lines
$meta_catalog_text = implode("\n", array_map('strval', $meta_catalog));
?>

<h1><?php echo esc_html__('Meta Locks', 'readylock'); ?></h1>

<?php if ($saved_flag === 'meta_catalog'): ?>
    <div class="notice notice-success is-dismissible">
        <p><?php echo esc_html__('Meta catalog saved.', 'readylock'); ?></p>
    </div>
<?php elseif ($saved_flag === 'locks'): ?>
    <div class="notice notice-success is-dismissible">
        <p><?php echo esc_html__('Locks saved.', 'readylock'); ?></p>
    </div>
<?php endif; ?>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('1) Meta Catalog (کلیدهای قابل قفل شدن)', 'readylock'); ?></h2>

    <p class="description">
        <?php echo esc_html__('کلیدهای متایی که می‌خواهید قابلیت قفل شدن داشته باشند را اینجا وارد کنید (هر خط یک کلید).', 'readylock'); ?>
        <br/>
        <span class="readylock-muted">
            <?php echo esc_html__('مثال: prompt_json یا ready_prompt_data یا prompt_meta', 'readylock'); ?>
        </span>
    </p>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php AdminSettings::nonce_field(); ?>
        <input type="hidden" name="action" value="readylock_save_meta_catalog" />

        <textarea name="meta_catalog_text"
                  rows="10"
                  style="width:100%;max-width:920px;font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New', monospace; font-size:12px;"
                  placeholder="prompt_json&#10;prompt_meta&#10;ready_prompt_data"><?php echo esc_textarea($meta_catalog_text); ?></textarea>

        <p>
            <button class="button button-primary" type="submit">
                <?php echo esc_html__('Save meta catalog', 'readylock'); ?>
            </button>
        </p>
    </form>

    <hr/>

    <h3><?php echo esc_html__('کلیدهای فعلی', 'readylock'); ?></h3>
    <?php if (!empty($meta_catalog)): ?>
        <p class="readylock-muted">
            <?php foreach ($meta_catalog as $k): ?>
                <code class="readylock-inline-code"><?php echo esc_html((string) $k); ?></code>
            <?php endforeach; ?>
        </p>
    <?php else: ?>
        <p class="readylock-muted"><?php echo esc_html__('هنوز کلیدی ثبت نشده است.', 'readylock'); ?></p>
    <?php endif; ?>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('2) Locks (تعریف قفل‌ها)', 'readylock'); ?></h2>

    <p class="description">
        <?php echo esc_html__('فعلاً قفل‌ها را با JSON تعریف می‌کنیم (در مراحل بعد UI گرافیکی انتخابی هم می‌سازیم).', 'readylock'); ?>
        <br/>
        <span class="readylock-muted">
            <?php echo esc_html__('هر قفل: meta_keys + required_plans (any-of) + scope اختیاری.', 'readylock'); ?>
        </span>
    </p>

    <?php if (!empty($known_plan_slugs)): ?>
        <p class="readylock-muted">
            <?php echo esc_html__('Plan slugs موجود (از صفحه Plans):', 'readylock'); ?>
            <?php foreach ($known_plan_slugs as $slug): ?>
                <code class="readylock-inline-code"><?php echo esc_html((string) $slug); ?></code>
            <?php endforeach; ?>
        </p>
    <?php else: ?>
        <p class="readylock-muted">
            <?php echo esc_html__('هنوز هیچ Plan به محصولات ووکامرس مپ نشده. بهتره اول صفحه Plans رو تنظیم کنی.', 'readylock'); ?>
        </p>
    <?php endif; ?>

    <details style="margin:10px 0;">
        <summary><?php echo esc_html__('نمونه JSON آماده', 'readylock'); ?></summary>
        <pre style="background:rgba(0,0,0,0.03); border:1px solid rgba(0,0,0,0.08); padding:12px; border-radius:12px; overflow:auto; max-width:920px;">
[
  {
    "id": "lock_prompt_json",
    "enabled": true,
    "meta_keys": ["prompt_json"],
    "required_plans": ["vip"],
    "scope": "post_type",
    "post_types": ["ready_prompt"],
    "note": "Locks JSON prompt meta for ReadyPrompt post type"
  }
]
        </pre>
    </details>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php AdminSettings::nonce_field(); ?>
        <input type="hidden" name="action" value="readylock_save_locks" />

        <textarea name="locks_json"
                  rows="18"
                  style="width:100%;max-width:920px;font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, 'Liberation Mono', 'Courier New', monospace; font-size:12px;"
                  placeholder='[]'><?php echo esc_textarea((string) $locks_json); ?></textarea>

        <p class="readylock-muted" style="max-width:920px;">
            <?php echo esc_html__('نکته: اگر required_plans خالی باشد یا meta_keys خالی باشد، آن قفل ذخیره نمی‌شود (برای جلوگیری از قفل دائمی).', 'readylock'); ?>
        </p>

        <p>
            <button class="button button-primary" type="submit">
                <?php echo esc_html__('Save locks', 'readylock'); ?>
            </button>
        </p>
    </form>
</div>
