<?php

declare(strict_types=1);

use function ReadyLock\Helpers\opt;
use function ReadyLock\Helpers\get_cta_url;
use function ReadyLock\Helpers\allow_custom_html;
use function ReadyLock\Helpers\kses_message_html;

if (!defined('ABSPATH')) {
    exit;
}

// Context passed from renderer (optional)
$context = isset($context) && is_array($context) ? $context : array();

$title   = (string) opt('message.title', 'این بخش ویژه است');
$body    = (string) opt('message.body', 'برای مشاهده این بخش، باید اشتراک ویژه تهیه کنید.');
$cta     = (string) opt('message.cta_label', 'خرید اشتراک');
$cta_url = get_cta_url();

$show_login_hint = (bool) opt('message.show_login_hint', true);

$style = (string) opt('message.style', 'card');
$style = $style !== '' ? $style : 'card';

// Optional: if context contains explicit url or label, let it override
if (!empty($context['cta_url']) && is_string($context['cta_url'])) {
    $cta_url = esc_url_raw($context['cta_url']);
}
if (!empty($context['cta_label']) && is_string($context['cta_label'])) {
    $cta = (string) $context['cta_label'];
}

// Body sanitization
$body_html_allowed = allow_custom_html();
if ($body_html_allowed) {
    $body_rendered = kses_message_html($body);
} else {
    $body_rendered = esc_html($body);
}

?>
<div class="readylock readylock-style-<?php echo esc_attr($style); ?>">
    <div class="readylock-card" role="note" aria-label="<?php echo esc_attr($title); ?>">
        <div class="readylock-card__icon" aria-hidden="true">
            <span class="readylock-lock">🔒</span>
        </div>

        <div class="readylock-card__content">
            <h3 class="readylock-card__title"><?php echo esc_html($title); ?></h3>

            <div class="readylock-card__body">
                <?php if ($body_html_allowed): ?>
                    <?php echo $body_rendered; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php else: ?>
                    <p><?php echo $body_rendered; ?></p>
                <?php endif; ?>
            </div>

            <div class="readylock-card__actions">
                <a class="readylock-btn" href="<?php echo esc_url($cta_url); ?>">
                    <?php echo esc_html($cta); ?>
                </a>

                <?php if ($show_login_hint && !is_user_logged_in()): ?>
                    <a class="readylock-link" href="<?php echo esc_url(wp_login_url(get_permalink() ?: home_url('/'))); ?>">
                        <?php echo esc_html__('ورود به حساب کاربری', 'readylock'); ?>
                    </a>
                <?php endif; ?>
            </div>

            <?php if (!empty($context['meta_key']) && is_string($context['meta_key'])): ?>
                <div class="readylock-card__meta" aria-hidden="true">
                    <?php echo esc_html__('کلید قفل‌شده:', 'readylock'); ?>
                    <code><?php echo esc_html((string) $context['meta_key']); ?></code>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
