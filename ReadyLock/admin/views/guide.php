<?php

declare(strict_types=1);

use ReadyLock\Security\Capabilities;

if (!defined('ABSPATH')) {
    exit;
}

if (!Capabilities::can_manage()) {
    wp_die(__('You do not have permission to access this page.', 'readylock'));
}

?>

<h1><?php echo esc_html__('ReadyLock Guide (Step-by-step)', 'readylock'); ?></h1>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('1) پیش‌نیازها', 'readylock'); ?></h2>
    <ol>
        <li><?php echo esc_html__('ووکامرس باید فعال باشد.', 'readylock'); ?></li>
        <li><?php echo esc_html__('حداقل PHP 7.4', 'readylock'); ?></li>
        <li><?php echo esc_html__('HPOS سازگار است (اگر فعال باشد مشکلی نیست).', 'readylock'); ?></li>
    </ol>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('2) ساخت پلن‌ها (Plans)', 'readylock'); ?></h2>
    <ol>
        <li><?php echo esc_html__('در ووکامرس برای هر پلن یک محصول بسازید (مثلاً اشتراک VIP).', 'readylock'); ?></li>
        <li><?php echo esc_html__('به ReadyLock → Plans بروید.', 'readylock'); ?></li>
        <li><?php echo esc_html__('یک plan slug تعریف کنید (مثلاً vip) و product_id را مپ کنید.', 'readylock'); ?></li>
    </ol>
    <p class="readylock-muted">
        <?php echo esc_html__('نکته: کاربران با خرید محصول مپ شده، آن plan را خواهند داشت.', 'readylock'); ?>
    </p>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('3) تعریف Meta Catalog (کلیدهای قابل قفل شدن)', 'readylock'); ?></h2>
    <ol>
        <li><?php echo esc_html__('به ReadyLock → Meta Locks بروید.', 'readylock'); ?></li>
        <li><?php echo esc_html__('در بخش Meta Catalog کلیدهای متا را وارد کنید (هر خط یک کلید).', 'readylock'); ?></li>
        <li><?php echo esc_html__('Save کنید.', 'readylock'); ?></li>
    </ol>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('4) ساخت قفل‌ها (Locks)', 'readylock'); ?></h2>
    <ol>
        <li><?php echo esc_html__('در ReadyLock → Meta Locks بخش Locks را باز کنید.', 'readylock'); ?></li>
        <li><?php echo esc_html__('برای هر قفل: meta_keys + required_plans را مشخص کنید.', 'readylock'); ?></li>
        <li><?php echo esc_html__('اگر فقط روی پست تایپ خاص می‌خواهید: scope=post_type و post_types را پر کنید.', 'readylock'); ?></li>
        <li><?php echo esc_html__('Save locks کنید.', 'readylock'); ?></li>
    </ol>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('5) تنظیم پیام قفل (Locked Message)', 'readylock'); ?></h2>
    <ol>
        <li><?php echo esc_html__('به ReadyLock → Locked Message بروید.', 'readylock'); ?></li>
        <li><?php echo esc_html__('عنوان/متن/CTA را تنظیم کنید.', 'readylock'); ?></li>
        <li><?php echo esc_html__('Preview را چک کنید و ذخیره کنید.', 'readylock'); ?></li>
    </ol>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('6) تست سریع', 'readylock'); ?></h2>
    <ul>
        <li><?php echo esc_html__('یک کاربر عادی بسازید و بدون خرید وارد شوید: باید پیام قفل را ببیند.', 'readylock'); ?></li>
        <li><?php echo esc_html__('همان کاربر یک محصول پلن را بخرد: باید متای قفل‌شده را ببیند.', 'readylock'); ?></li>
        <li><?php echo esc_html__('ادمین همیشه bypass است (در Settings قابل تغییر).', 'readylock'); ?></li>
    </ul>
</div>
