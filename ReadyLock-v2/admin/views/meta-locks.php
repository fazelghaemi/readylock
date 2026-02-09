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

$locks_json = wp_json_encode($locks, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
if (!is_string($locks_json) || $locks_json === '') {
    $locks_json = "[]";
}

$meta_catalog_text = implode("\n", array_map('strval', $meta_catalog));

// شناسه‌های یکتا برای اتصال JS
$editor_id_locks = 'readylock_locks_json_editor';
$editor_id_meta  = 'readylock_meta_catalog_editor';

?>

<h1><?php echo esc_html__('قفل‌گذاری متاها (Meta Locks)', 'readylock'); ?></h1>

<?php if ($saved_flag === 'meta_catalog'): ?>
    <div class="notice notice-success is-dismissible">
        <p><?php echo esc_html__('لیست کلیدهای متا (کاتالوگ) با موفقیت ذخیره شد.', 'readylock'); ?></p>
    </div>
<?php elseif ($saved_flag === 'locks'): ?>
    <div class="notice notice-success is-dismissible">
        <p><?php echo esc_html__('قفل‌ها با موفقیت ذخیره شد.', 'readylock'); ?></p>
    </div>
<?php endif; ?>

<div class="readylock-card-admin">
    <h2 style="margin-top:0;"><?php echo esc_html__('۱) کاتالوگ متا (کلیدهای قابل قفل شدن)', 'readylock'); ?></h2>

    <p class="description">
        <?php echo esc_html__('اینجا مشخص می‌کنید کدام کلیدهای متا اجازه دارند در سیستم قفل‌گذاری انتخاب شوند.', 'readylock'); ?>
        <br/>
        <span class="readylock-muted">
            <?php echo esc_html__('هر خط یک کلید متا. مثال: prompt_json یا prompt_meta یا ready_prompt_data', 'readylock'); ?>
        </span>
    </p>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php AdminSettings::nonce_field(); ?>
        <input type="hidden" name="action" value="readylock_save_meta_catalog" />

        <div class="readylock-json-editor readylock-text-editor" data-rl-editor="text" data-rl-target="<?php echo esc_attr($editor_id_meta); ?>">
            <div class="readylock-json-toolbar">
                <div class="readylock-json-toolbar-left">
                    <span class="readylock-badge is-primary"><?php echo esc_html__('ادیتور', 'readylock'); ?></span>
                    <span class="readylock-muted"><?php echo esc_html__('کاتالوگ متا', 'readylock'); ?></span>
                </div>

                <div class="readylock-json-toolbar-right">
                    <button type="button" class="button readylock-btn" data-rl-action="trim-lines" data-rl-for="<?php echo esc_attr($editor_id_meta); ?>">
                        <?php echo esc_html__('مرتب‌سازی خطوط', 'readylock'); ?>
                    </button>
                    <button type="button" class="button readylock-btn" data-rl-action="copy" data-rl-for="<?php echo esc_attr($editor_id_meta); ?>">
                        <?php echo esc_html__('کپی', 'readylock'); ?>
                    </button>
                    <button type="button" class="button readylock-btn" data-rl-action="expand" data-rl-for="<?php echo esc_attr($editor_id_meta); ?>">
                        <?php echo esc_html__('تمام‌صفحه', 'readylock'); ?>
                    </button>
                </div>
            </div>

            <div class="readylock-json-body">
                <div class="readylock-json-linenos" aria-hidden="true"><pre>1</pre></div>

                <textarea
                    id="<?php echo esc_attr($editor_id_meta); ?>"
                    name="meta_catalog_text"
                    rows="12"
                    spellcheck="false"
                    autocapitalize="off"
                    autocomplete="off"
                    autocorrect="off"
                    placeholder="prompt_json&#10;prompt_meta&#10;ready_prompt_data"
                ><?php echo esc_textarea($meta_catalog_text); ?></textarea>
            </div>

            <div class="readylock-json-footer">
                <div class="readylock-json-status">
                    <span class="readylock-muted"><?php echo esc_html__('خطوط:', 'readylock'); ?></span>
                    <strong class="readylock-json-lines">—</strong>
                    <span class="readylock-muted" style="margin-right:10px;"><?php echo esc_html__('کاراکتر:', 'readylock'); ?></span>
                    <strong class="readylock-json-chars">—</strong>
                </div>

                <div class="readylock-muted">
                    <?php echo esc_html__('نکته: کلیدهای متا به‌صورت خودکار امن‌سازی می‌شوند (حروف کوچک، حذف فاصله و کاراکترهای غیرمجاز).', 'readylock'); ?>
                </div>
            </div>
        </div>

        <p style="margin-top:12px;">
            <button class="button button-primary" type="submit">
                <?php echo esc_html__('ذخیره کاتالوگ متا', 'readylock'); ?>
            </button>
        </p>
    </form>

    <hr/>

    <h3><?php echo esc_html__('کلیدهای ثبت‌شده (نمایش سریع)', 'readylock'); ?></h3>

    <?php if (!empty($meta_catalog)): ?>
        <div style="max-width:920px;">
            <?php foreach ($meta_catalog as $k): ?>
                <code class="readylock-inline-code"><?php echo esc_html((string) $k); ?></code>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="readylock-muted"><?php echo esc_html__('هنوز کلیدی ثبت نشده است.', 'readylock'); ?></p>
    <?php endif; ?>
</div>

<div class="readylock-card-admin">
    <h2 style="margin-top:0;"><?php echo esc_html__('۲) تعریف قفل‌ها (Locks)', 'readylock'); ?></h2>

    <p class="description">
        <?php echo esc_html__('اینجا مشخص می‌کنید کدام کلیدهای متا قفل شوند و داشتن کدام پلن‌ها باعث باز شدن قفل گردد.', 'readylock'); ?>
        <br/>
        <span class="readylock-muted">
            <?php echo esc_html__('این بخش یک ادیتور JSON حرفه‌ای دارد: فرمت‌کردن، اعتبارسنجی، نمایش خطا و…', 'readylock'); ?>
        </span>
    </p>

    <?php if (!empty($known_plan_slugs)): ?>
        <p class="readylock-muted" style="max-width:920px;">
            <?php echo esc_html__('نام پلن‌های موجود (از صفحه «پلن‌ها»):', 'readylock'); ?>
            <?php foreach ($known_plan_slugs as $slug): ?>
                <code class="readylock-inline-code"><?php echo esc_html((string) $slug); ?></code>
            <?php endforeach; ?>
        </p>
    <?php else: ?>
        <p class="readylock-muted" style="max-width:920px;">
            <?php echo esc_html__('هنوز هیچ پلنی به محصول ووکامرس مپ نشده است. پیشنهاد: ابتدا به «ReadyLock → پلن‌ها» بروید و پلن‌ها را تنظیم کنید.', 'readylock'); ?>
        </p>
    <?php endif; ?>

    <details style="margin:10px 0;">
        <summary><?php echo esc_html__('نمونه JSON آماده برای قفل', 'readylock'); ?></summary>

        <pre style="background:rgba(0,0,0,0.03); border:1px solid rgba(0,0,0,0.08); padding:12px; border-radius:12px; overflow:auto; max-width:920px;">
[
  {
    "id": "lock_prompt_json",
    "enabled": true,
    "meta_keys": ["prompt_json"],
    "required_plans": ["vip"],
    "scope": "post_type",
    "post_types": ["ready_prompt"],
    "note": "قفل کردن متای JSON پرامپت فقط روی پست‌تایپ ready_prompt"
  }
]
        </pre>

        <div class="readylock-muted" style="max-width:920px;">
            <p style="margin:8px 0 0;">
                <?php echo esc_html__('توضیح فیلدها:', 'readylock'); ?>
            </p>
            <ul style="margin-top:6px;">
                <li><code class="readylock-inline-code">id</code> <?php echo esc_html__('شناسه یکتا برای قفل', 'readylock'); ?></li>
                <li><code class="readylock-inline-code">enabled</code> <?php echo esc_html__('فعال/غیرفعال بودن قفل', 'readylock'); ?></li>
                <li><code class="readylock-inline-code">meta_keys</code> <?php echo esc_html__('لیست کلیدهای متا که قفل می‌شوند', 'readylock'); ?></li>
                <li><code class="readylock-inline-code">required_plans</code> <?php echo esc_html__('داشتن یکی از این پلن‌ها برای دسترسی کافی است', 'readylock'); ?></li>
                <li><code class="readylock-inline-code">scope</code> <?php echo esc_html__('دامنه اعمال قفل: global یا post_type', 'readylock'); ?></li>
                <li><code class="readylock-inline-code">post_types</code> <?php echo esc_html__('اگر scope=post_type باشد، فقط روی این پست‌تایپ‌ها اعمال می‌شود', 'readylock'); ?></li>
                <li><code class="readylock-inline-code">note</code> <?php echo esc_html__('یادداشت داخلی (اختیاری)', 'readylock'); ?></li>
            </ul>
        </div>
    </details>

    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php AdminSettings::nonce_field(); ?>
        <input type="hidden" name="action" value="readylock_save_locks" />

        <div class="readylock-json-editor" data-rl-editor="json" data-rl-target="<?php echo esc_attr($editor_id_locks); ?>">
            <div class="readylock-json-toolbar">
                <div class="readylock-json-toolbar-left">
                    <span class="readylock-badge is-primary"><?php echo esc_html__('ادیتور', 'readylock'); ?></span>
                    <span class="readylock-muted"><?php echo esc_html__('قفل‌ها (JSON)', 'readylock'); ?></span>
                    <span class="readylock-json-validity readylock-badge" data-rl-validity="unknown">
                        <?php echo esc_html__('وضعیت: نامشخص', 'readylock'); ?>
                    </span>
                </div>

                <div class="readylock-json-toolbar-right">
                    <button type="button" class="button readylock-btn" data-rl-action="format-json" data-rl-for="<?php echo esc_attr($editor_id_locks); ?>">
                        <?php echo esc_html__('فرمت JSON', 'readylock'); ?>
                    </button>
                    <button type="button" class="button readylock-btn" data-rl-action="validate-json" data-rl-for="<?php echo esc_attr($editor_id_locks); ?>">
                        <?php echo esc_html__('اعتبارسنجی', 'readylock'); ?>
                    </button>
                    <button type="button" class="button readylock-btn" data-rl-action="copy" data-rl-for="<?php echo esc_attr($editor_id_locks); ?>">
                        <?php echo esc_html__('کپی', 'readylock'); ?>
                    </button>
                    <button type="button" class="button readylock-btn" data-rl-action="expand" data-rl-for="<?php echo esc_attr($editor_id_locks); ?>">
                        <?php echo esc_html__('تمام‌صفحه', 'readylock'); ?>
                    </button>
                </div>
            </div>

            <div class="readylock-json-body">
                <div class="readylock-json-linenos" aria-hidden="true"><pre>1</pre></div>

                <textarea
                    id="<?php echo esc_attr($editor_id_locks); ?>"
                    name="locks_json"
                    rows="20"
                    spellcheck="false"
                    autocapitalize="off"
                    autocomplete="off"
                    autocorrect="off"
                    placeholder="[]"
                ><?php echo esc_textarea((string) $locks_json); ?></textarea>
            </div>

            <div class="readylock-json-error" role="alert" aria-live="polite" style="display:none;">
                <div class="readylock-json-error-title"><?php echo esc_html__('خطا در JSON', 'readylock'); ?></div>
                <div class="readylock-json-error-text">—</div>
            </div>

            <div class="readylock-json-footer">
                <div class="readylock-json-status">
                    <span class="readylock-muted"><?php echo esc_html__('خطوط:', 'readylock'); ?></span>
                    <strong class="readylock-json-lines">—</strong>
                    <span class="readylock-muted" style="margin-right:10px;"><?php echo esc_html__('کاراکتر:', 'readylock'); ?></span>
                    <strong class="readylock-json-chars">—</strong>
                </div>

                <div class="readylock-muted">
                    <?php echo esc_html__('قانون امنیتی: قفل‌هایی که meta_keys یا required_plans نداشته باشند ذخیره نمی‌شوند تا قفل اشتباه/دائمی ایجاد نشود.', 'readylock'); ?>
                </div>
            </div>
        </div>

        <p style="margin-top:12px;">
            <button class="button button-primary" type="submit">
                <?php echo esc_html__('ذخیره قفل‌ها', 'readylock'); ?>
            </button>
        </p>
    </form>
</div>

<div class="readylock-card-admin">
    <h2 style="margin-top:0;"><?php echo esc_html__('راهنمای سریع تنظیم درست', 'readylock'); ?></h2>

    <ol style="max-width:920px;">
        <li><?php echo esc_html__('اول در صفحه «پلن‌ها»، plan slugها را به product_idهای ووکامرس وصل کنید.', 'readylock'); ?></li>
        <li><?php echo esc_html__('سپس در «کاتالوگ متا» کلیدهایی که می‌خواهید قابل قفل شدن باشند را ثبت کنید.', 'readylock'); ?></li>
        <li><?php echo esc_html__('در «قفل‌ها»، برای همان meta_keyها قفل بسازید و required_plans را تعیین کنید.', 'readylock'); ?></li>
        <li><?php echo esc_html__('در نهایت پیام قفل را در «پیام قفل‌شده» شخصی‌سازی کنید.', 'readylock'); ?></li>
    </ol>

    <p class="readylock-muted" style="max-width:920px;">
        <?php echo esc_html__('در قدم بعد، با CSS/JS صفحه را تبدیل می‌کنیم به ادیتور حرفه‌ای: خط‌کشی، خط‌شمار، فرمت با یک کلیک، تشخیص خطا و…', 'readylock'); ?>
    </p>
</div>
