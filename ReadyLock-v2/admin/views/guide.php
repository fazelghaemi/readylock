<?php

declare(strict_types=1);

use ReadyLock\Security\Capabilities;
use function ReadyLock\Helpers\opt;

if (!defined('ABSPATH')) {
    exit;
}

if (!Capabilities::can_manage()) {
    wp_die(__('You do not have permission to access this page.', 'readylock'));
}

$admin_bypass          = (bool) opt('general.admin_bypass', true);
$rest_hide_locked_meta = (bool) opt('general.rest_hide_locked_meta', true);

?>

<h1><?php echo esc_html__('Guide', 'readylock'); ?></h1>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('Overview', 'readylock'); ?></h2>
    <p class="readylock-muted">
        <?php echo esc_html__('ReadyLock locks selected post meta keys (including JSON prompt meta) behind WooCommerce-based plans.', 'readylock'); ?>
    </p>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('Step 1: Requirements', 'readylock'); ?></h2>
    <ol>
        <li><?php echo esc_html__('WooCommerce must be installed and active.', 'readylock'); ?></li>
        <li><?php echo esc_html__('PHP 7.4+ is required.', 'readylock'); ?></li>
        <li><?php echo esc_html__('For subscription-based plans, WooCommerce Subscriptions is recommended (optional).', 'readylock'); ?></li>
        <li><?php echo esc_html__('HPOS is supported. No extra action is required.', 'readylock'); ?></li>
    </ol>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('Step 2: Create products for plans (WooCommerce)', 'readylock'); ?></h2>
    <ol>
        <li><?php echo esc_html__('Create a WooCommerce product for each plan (e.g., VIP, PRO).', 'readylock'); ?></li>
        <li><?php echo esc_html__('Set product price and publish it.', 'readylock'); ?></li>
        <li><?php echo esc_html__('If you use subscriptions, create subscription products and ensure subscriptions are enabled.', 'readylock'); ?></li>
    </ol>
    <p class="readylock-muted">
        <?php echo esc_html__('Tip: It is best practice to keep a one-to-one mapping between a plan and a product.', 'readylock'); ?>
    </p>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('Step 3: Map plans to products (ReadyLock → Plans)', 'readylock'); ?></h2>
    <ol>
        <li><?php echo esc_html__('Open ReadyLock → Plans.', 'readylock'); ?></li>
        <li><?php echo esc_html__('Define plan slugs (e.g., vip, pro) and map them to WooCommerce product IDs.', 'readylock'); ?></li>
        <li><?php echo esc_html__('Save the mapping.', 'readylock'); ?></li>
    </ol>
    <p class="readylock-muted">
        <?php echo esc_html__('Users who buy a mapped product will be treated as having that plan.', 'readylock'); ?>
    </p>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('Step 4: Define which meta keys can be locked (Meta Catalog)', 'readylock'); ?></h2>
    <ol>
        <li><?php echo esc_html__('Open ReadyLock → Meta Locks.', 'readylock'); ?></li>
        <li><?php echo esc_html__('In "Meta Catalog", enter meta keys that you want to be selectable for locking (one per line).', 'readylock'); ?></li>
        <li><?php echo esc_html__('Save Meta Catalog.', 'readylock'); ?></li>
    </ol>
    <p class="readylock-muted">
        <?php echo esc_html__('Example meta keys: prompt_json, prompt_meta, ready_prompt_data', 'readylock'); ?>
    </p>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('Step 5: Create locks (ReadyLock → Meta Locks)', 'readylock'); ?></h2>
    <ol>
        <li><?php echo esc_html__('In the "Locks" section, define lock rules.', 'readylock'); ?></li>
        <li><?php echo esc_html__('Each lock must have: id, meta_keys, required_plans.', 'readylock'); ?></li>
        <li><?php echo esc_html__('Optional: limit a lock to specific post types using scope=post_type and post_types.', 'readylock'); ?></li>
        <li><?php echo esc_html__('Save Locks.', 'readylock'); ?></li>
    </ol>

    <details style="margin-top:12px;">
        <summary><?php echo esc_html__('Example lock JSON', 'readylock'); ?></summary>
        <pre style="background:rgba(0,0,0,0.03); border:1px solid rgba(0,0,0,0.08); padding:12px; border-radius:12px; overflow:auto; max-width:920px;">
[
  {
    "id": "lock_prompt_json",
    "enabled": true,
    "meta_keys": ["prompt_json"],
    "required_plans": ["vip"],
    "scope": "post_type",
    "post_types": ["ready_prompt"],
    "note": "Locks JSON prompt meta"
  }
]
        </pre>
    </details>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('Step 6: Customize the locked message (ReadyLock → Locked Message)', 'readylock'); ?></h2>
    <ol>
        <li><?php echo esc_html__('Open ReadyLock → Locked Message.', 'readylock'); ?></li>
        <li><?php echo esc_html__('Edit title, body, CTA label and URL.', 'readylock'); ?></li>
        <li><?php echo esc_html__('Check preview and save.', 'readylock'); ?></li>
    </ol>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('Important security notes', 'readylock'); ?></h2>
    <ul>
        <li>
            <?php echo esc_html__('REST API protection:', 'readylock'); ?>
            <strong><?php echo $rest_hide_locked_meta ? esc_html__('Enabled', 'readylock') : esc_html__('Disabled', 'readylock'); ?></strong>
            <span class="readylock-muted"><?php echo esc_html__('(Settings → Hide locked meta in REST)', 'readylock'); ?></span>
        </li>
        <li>
            <?php echo esc_html__('Admin bypass:', 'readylock'); ?>
            <strong><?php echo $admin_bypass ? esc_html__('Enabled', 'readylock') : esc_html__('Disabled', 'readylock'); ?></strong>
            <span class="readylock-muted"><?php echo esc_html__('(Settings → Admin bypass)', 'readylock'); ?></span>
        </li>
        <li><?php echo esc_html__('If your site uses aggressive caching, consider loading locked meta via AJAX (planned).', 'readylock'); ?></li>
        <li><?php echo esc_html__('Never expose locked meta keys via custom endpoints without access checks.', 'readylock'); ?></li>
    </ul>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('Testing checklist', 'readylock'); ?></h2>
    <ol>
        <li><?php echo esc_html__('Create a test post that contains the locked meta key (e.g., prompt_json).', 'readylock'); ?></li>
        <li><?php echo esc_html__('Visit the post as a guest (or a user without plan): you should NOT see the real meta value.', 'readylock'); ?></li>
        <li><?php echo esc_html__('Buy the mapped plan product with a test user.', 'readylock'); ?></li>
        <li><?php echo esc_html__('Re-visit the post: you should see the real meta value.', 'readylock'); ?></li>
        <li><?php echo esc_html__('Test REST: request the post endpoint and confirm locked meta is not present in meta field.', 'readylock'); ?></li>
    </ol>
</div>

<div class="readylock-card-admin">
    <h2><?php echo esc_html__('Troubleshooting', 'readylock'); ?></h2>
    <ul>
        <li>
            <strong><?php echo esc_html__('Locked meta still visible?', 'readylock'); ?></strong>
            <div class="readylock-muted">
                <?php echo esc_html__('Check that you used the correct meta_key in Meta Catalog and Locks. Make sure "required_plans" matches your Plan slugs.', 'readylock'); ?>
            </div>
        </li>
        <li>
            <strong><?php echo esc_html__('User bought plan but still locked?', 'readylock'); ?></strong>
            <div class="readylock-muted">
                <?php echo esc_html__('Ensure the correct product_id is mapped to the plan. If using subscriptions, ensure subscription status is active/trial.', 'readylock'); ?>
            </div>
        </li>
        <li>
            <strong><?php echo esc_html__('REST output breaks JSON?', 'readylock'); ?></strong>
            <div class="readylock-muted">
                <?php echo esc_html__('ReadyLock removes locked meta from REST output (it does not inject HTML). If you added custom endpoints, ensure they do not echo locked values.', 'readylock'); ?>
            </div>
        </li>
    </ul>
</div>
