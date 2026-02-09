<?php

declare(strict_types=1);

use function ReadyLock\Helpers\opt;
use function ReadyLock\Helpers\cta_url;

if (!defined('ABSPATH')) {
    exit;
}

$style             = (string) opt('message.style', 'card');
$title             = (string) opt('message.title', 'این بخش ویژه است');
$body              = (string) opt('message.body', 'برای مشاهده این بخش، باید اشتراک ویژه تهیه کنید.');
$cta_label         = (string) opt('message.cta_label', 'خرید اشتراک');
$cta_url_opt       = (string) opt('message.cta_url', '');
$show_login_hint   = (bool) opt('message.show_login_hint', true);
$allow_custom_html = (bool) opt('message.allow_custom_html', false);

$style = in_array($style, array('card', 'minimal'), true) ? $style : 'card';

// CTA: اگر ادمین لینک نداده باشد، به‌صورت هوشمند fallback می‌گیریم
$url = $cta_url_opt !== '' ? $cta_url_opt : cta_url();

// برخی contextها از renderer می‌توانند label/url را override کنند
if (isset($context) && is_array($context)) {
    if (!empty($context['cta_label']) && is_string($context['cta_label'])) {
        $cta_label = (string) $context['cta_label'];
    }
    if (!empty($context['cta_url']) && is_string($context['cta_url'])) {
        $url = (string) $context['cta_url'];
    }
}

$title = trim($title);
$body  = trim($body);

if ($title === '') {
    $title = 'این بخش ویژه است';
}
if ($body === '') {
    $body = 'برای مشاهده این بخش، باید اشتراک ویژه تهیه کنید.';
}
if ($cta_label === '') {
    $cta_label = 'خرید اشتراک';
}

// امن‌سازی URL
$url = esc_url($url);

// اگر اجازه HTML محدود داده شده باشد، فقط تگ‌های امن را قبول می‌کنیم
$body_output = '';
if ($allow_custom_html) {
    $allowed = array(
        'a'      => array('href' => true, 'title' => true, 'target' => true, 'rel' => true),
        'strong' => array(),
        'b'      => array(),
        'em'     => array(),
        'i'      => array(),
        'br'     => array(),
        'p'      => array(),
        'ul'     => array(),
        'ol'     => array(),
        'li'     => array(),
        'span'   => array(),
    );

    $body_output = wp_kses($body, $allowed);
} else {
    $body_output = esc_html($body);
}

// وضعیت ورود
$is_logged_in = is_user_logged_in();

// لینک ورود
$login_url = wp_login_url((string) get_permalink());
$login_url = esc_url($login_url);

?>
<div class="readylock-lock-wrap readylock-style-<?php echo esc_attr($style); ?>">
    <div class="readylock-lock-card" role="status" aria-live="polite">
        <div class="readylock-lock-icon" aria-hidden="true">🔒</div>

        <div class="readylock-lock-content">
            <div class="readylock-lock-title">
                <?php echo esc_html($title); ?>
            </div>

            <div class="readylock-lock-body">
                <?php
                // اگر allow_custom_html خاموش باشد، body_output قبلاً esc_html شده است
                // اگر روشن باشد، با wp_kses امن شده است
                echo $body_output; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                ?>
            </div>

            <div class="readylock-lock-actions">
                <a class="readylock-lock-cta button button-primary" href="<?php echo esc_url($url); ?>">
                    <?php echo esc_html($cta_label); ?>
                </a>

                <?php if ($show_login_hint && !$is_logged_in): ?>
                    <a class="readylock-lock-login" href="<?php echo esc_url($login_url); ?>">
                        <?php echo esc_html__('ورود به حساب کاربری', 'readylock'); ?>
                    </a>
                <?php endif; ?>
            </div>

            <?php if (isset($context['meta_key']) && is_string($context['meta_key']) && $context['meta_key'] !== ''): ?>
                <div class="readylock-lock-footnote">
                    <?php echo esc_html('این بخش فقط برای اعضای ویژه قابل مشاهده است.'); ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
