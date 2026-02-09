<?php

declare(strict_types=1);

namespace ReadyLock\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * هسته افزونه ردی لاک (ReadyLock)
 *
 * مسئولیت‌ها:
 * - لود امن فایل‌های افزونه (بدون اتکا به Composer)
 * - ثبت هوک‌های عمومی
 * - بوت کردن ماژول‌ها (Access / Woo / Admin / Public)
 * - جلوگیری از تداخل کلاس‌ها (خصوصاً PublicSite) در حالت توسعه مرحله‌ای
 *
 * نکته: چک‌های محیط (PHP/WooCommerce/...) در فایل readylock.php انجام می‌شود.
 */
final class Plugin
{
    private static ?self $instance = null;

    /**
     * جلوگیری از اجرای چندباره
     */
    private bool $ran = false;

    /**
     * ثبت خطاهای غیر-مرگبار هنگام include جهت نمایش تشخیصی (فقط برای ادمین‌ها)
     * @var array<int, string>
     */
    private array $diagnostics = array();

    /**
     * Singleton
     */
    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct()
    {
    }

    private function __clone()
    {
    }

    public function __wakeup()
    {
        // @phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
        throw new \RuntimeException('ردی لاک: unserialize مجاز نیست.');
    }

    /**
     * نقطه شروع افزونه بعد از plugins_loaded
     */
    public function run(): void
    {
        if ($this->ran) {
            return;
        }
        $this->ran = true;

        $this->includes();
        $this->register_hooks();
        $this->boot_modules();
    }

    // ---------------------------------------------------------------------
    // 1) Includes
    // ---------------------------------------------------------------------

    /**
     * لود امن فایل‌ها (require_once) با اولویت‌بندی صحیح
     */
    private function includes(): void
    {
        // 1) Helpers
        $this->require_if_readable(READYLOCK_PLUGIN_DIR . 'includes/helpers/functions.php');

        // 2) Security / Capabilities
        $this->require_if_readable(READYLOCK_PLUGIN_DIR . 'includes/security/class-capabilities.php');

        // 3) Access layer
        $this->require_if_readable(READYLOCK_PLUGIN_DIR . 'includes/access/class-plan-resolver.php');
        $this->require_if_readable(READYLOCK_PLUGIN_DIR . 'includes/access/class-meta-lock.php');
        $this->require_if_readable(READYLOCK_PLUGIN_DIR . 'includes/access/class-access-control.php');

        // 4) WooCommerce integration
        $this->require_if_readable(READYLOCK_PLUGIN_DIR . 'includes/integrations/woocommerce/class-wc-plan-mapper.php');
        $this->require_if_readable(READYLOCK_PLUGIN_DIR . 'includes/integrations/woocommerce/class-wc-order-listener.php');

        // 5) Admin settings (admin-post handlers و صفحه‌های تنظیمات)
        $this->require_if_readable(READYLOCK_PLUGIN_DIR . 'includes/admin/class-admin-settings.php');

        // 6) Admin UI layer (menu + enqueue admin assets + render views)
        $this->require_if_readable(READYLOCK_PLUGIN_DIR . 'admin/class-admin.php');

        // 7) Public UI layer (PublicSite)
        // ⚠️ جلوگیری از تداخل: ممکن است هر دو فایل class-public.php و class-publicsite.php وجود داشته باشند.
        // ما اولویت را به class-publicsite.php می‌دهیم (اگر وجود داشته باشد) و فقط در صورت نبودن/عدم تعریف کلاس، fallback می‌کنیم.
        $this->include_publicsite_safely();
    }

    /**
     * لود امن فایل PublicSite بدون ایجاد Fatal ناشی از تعریف دوباره کلاس
     */
    private function include_publicsite_safely(): void
    {
        $fqcn = 'ReadyLock\\PublicSite\\PublicSite';

        // اگر کلاس از قبل تعریف شده، هیچ فایلی را لود نمی‌کنیم.
        if (class_exists($fqcn, false)) {
            return;
        }

        $preferred = READYLOCK_PLUGIN_DIR . 'public/class-publicsite.php';
        $fallback  = READYLOCK_PLUGIN_DIR . 'public/class-public.php';

        if (is_readable($preferred)) {
            $this->require_if_readable($preferred);

            // اگر بعد از require هنوز کلاس وجود ندارد، fallback را امتحان می‌کنیم
            if (!class_exists($fqcn, false) && is_readable($fallback)) {
                $this->require_if_readable($fallback);
            }
            return;
        }

        // اگر preferred نبود، fallback
        if (is_readable($fallback)) {
            $this->require_if_readable($fallback);
            return;
        }

        // هیچکدام موجود نیستند
        $this->diag('فایل بخش عمومی (public) یافت نشد: public/class-publicsite.php یا public/class-public.php');
    }

    /**
     * require_once امن + ثبت پیام تشخیصی
     */
    private function require_if_readable(string $path): void
    {
        $path = (string) $path;

        if ($path === '') {
            $this->diag('مسیر فایل خالی است (require).');
            return;
        }

        if (!is_readable($path)) {
            $this->diag('فایل قابل خواندن نیست یا وجود ندارد: ' . $this->safe_path($path));
            return;
        }

        require_once $path;

        // توجه: اگر فایل include شد اما کلاس/تابع مورد انتظار داخلش نبود، در boot_modules مشخص می‌کنیم.
    }

    /**
     * امن‌سازی مسیر برای نمایش در notice (بدون لو دادن مسیر کامل سرور در محیط‌های حساس)
     */
    private function safe_path(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $base = str_replace('\\', '/', (string) READYLOCK_PLUGIN_DIR);

        if ($base !== '' && strpos($path, $base) === 0) {
            return 'READYLOCK_PLUGIN_DIR' . substr($path, strlen($base) - 1);
        }

        return basename($path);
    }

    /**
     * ثبت پیام تشخیصی
     */
    private function diag(string $message): void
    {
        $message = trim($message);
        if ($message !== '') {
            $this->diagnostics[] = $message;
        }
    }

    // ---------------------------------------------------------------------
    // 2) Hooks
    // ---------------------------------------------------------------------

    /**
     * ثبت هوک‌های عمومی افزونه
     */
    private function register_hooks(): void
    {
        // ثبت Capabilities در init زودهنگام
        add_action('init', array($this, 'on_init'), 5);

        // نمایش پیام‌های تشخیصی فقط برای ادمین‌ها (اگر مشکلی وجود داشته باشد)
        add_action('admin_notices', array($this, 'render_diagnostics'), 20);
    }

    /**
     * init hook
     */
    public function on_init(): void
    {
        // ثبت قابلیت‌ها
        if (class_exists('ReadyLock\\Security\\Capabilities')) {
            \ReadyLock\Security\Capabilities::register();
        } else {
            $this->diag('کلاس قابلیت‌ها یافت نشد: includes/security/class-capabilities.php');
        }
    }

    /**
     * نمایش نواقص و پیام‌های تشخیصی در ادمین (فقط برای افرادی که دسترسی مدیریت دارند)
     */
    public function render_diagnostics(): void
    {
        if (!is_admin()) {
            return;
        }

        // فقط برای ادمین‌ها/مدیران
        if (function_exists('current_user_can') && !current_user_can('manage_options')) {
            return;
        }

        // اگر هیچ خطایی نداریم، چیزی نمایش نمی‌دهیم
        if (empty($this->diagnostics)) {
            return;
        }

        echo '<div class="notice notice-warning" style="border-left-color:#f59e0b;">';
        echo '<p><strong>ردی لاک:</strong> برخی بخش‌ها کامل لود نشده‌اند یا فایل‌هایی یافت نشدند.</p>';
        echo '<ul style="margin:8px 0 0; padding-right:18px;">';
        foreach ($this->diagnostics as $msg) {
            echo '<li>' . esc_html($msg) . '</li>';
        }
        echo '</ul>';
        echo '<p style="margin-top:10px;">اگر تازه در حال ساخت مرحله‌ای هستید، این پیام طبیعی است. در غیر این صورت مسیر نصب افزونه و وجود فایل‌ها را بررسی کنید.</p>';
        echo '</div>';
    }

    // ---------------------------------------------------------------------
    // 3) Boot Modules
    // ---------------------------------------------------------------------

    /**
     * بوت کردن ماژول‌ها با بررسی وجود کلاس‌ها
     */
    private function boot_modules(): void
    {
        $this->boot_access_layer();
        $this->boot_woocommerce_layer();
        $this->boot_admin_layer();
        $this->boot_public_layer();

        // اگر در نهایت هیچ ماژولی بالا نیامد، یک پیام تشخیصی قوی‌تر ثبت کنیم
        $this->post_boot_sanity_check();
    }

    /**
     * Access Control
     */
    private function boot_access_layer(): void
    {
        $fqcn = 'ReadyLock\\Access\\AccessControl';

        if (!class_exists($fqcn)) {
            $this->diag('کلاس کنترل دسترسی یافت نشد: includes/access/class-access-control.php');
            return;
        }

        $access = new \ReadyLock\Access\AccessControl();
        if (method_exists($access, 'register')) {
            $access->register();
        } else {
            $this->diag('متد register در AccessControl وجود ندارد.');
        }
    }

    /**
     * WooCommerce hooks
     */
    private function boot_woocommerce_layer(): void
    {
        // اگر ووکامرس فعال نباشد، readylock.php جلوی run را می‌گیرد؛ اما اینجا هم محافظت می‌کنیم.
        if (!function_exists('WC') && !class_exists('WooCommerce')) {
            $this->diag('ووکامرس فعال نیست یا در دسترس نیست؛ بخش پلن‌ها/سفارش‌ها بوت نشد.');
            return;
        }

        $fqcn = 'ReadyLock\\Integrations\\WooCommerce\\OrderListener';
        if (!class_exists($fqcn)) {
            $this->diag('کلاس شنونده سفارش ووکامرس یافت نشد: includes/integrations/woocommerce/class-wc-order-listener.php');
            return;
        }

        $listener = new \ReadyLock\Integrations\WooCommerce\OrderListener();
        if (method_exists($listener, 'register')) {
            $listener->register();
        } else {
            $this->diag('متد register در OrderListener وجود ندارد.');
        }
    }

    /**
     * Admin UI
     */
    private function boot_admin_layer(): void
    {
        if (!is_admin()) {
            return;
        }

        $fqcn = 'ReadyLock\\Admin\\Admin';
        if (!class_exists($fqcn)) {
            $this->diag('کلاس مدیریت (Admin) یافت نشد: admin/class-admin.php');
            return;
        }

        $admin = new \ReadyLock\Admin\Admin();
        if (method_exists($admin, 'register')) {
            $admin->register();
        } else {
            $this->diag('متد register در Admin وجود ندارد.');
        }
    }

    /**
     * Public UI
     */
    private function boot_public_layer(): void
    {
        if (is_admin()) {
            return;
        }

        $fqcn = 'ReadyLock\\PublicSite\\PublicSite';
        if (!class_exists($fqcn)) {
            $this->diag('کلاس بخش عمومی (PublicSite) یافت نشد. یکی از فایل‌های public باید تعریفش کند.');
            return;
        }

        $public = new \ReadyLock\PublicSite\PublicSite();
        if (method_exists($public, 'register')) {
            $public->register();
        } else {
            $this->diag('متد register در PublicSite وجود ندارد.');
        }
    }

    /**
     * بررسی نهایی بعد از بوت برای جلوگیری از «هیچ‌چیز نمایش داده نمی‌شود» بدون دلیل
     */
    private function post_boot_sanity_check(): void
    {
        // اگر در ادمین هستیم اما Admin کلاس بالا نیامده => منو نمی‌آید
        if (is_admin()) {
            if (!class_exists('ReadyLock\\Admin\\Admin')) {
                $this->diag('در ادمین هستید ولی ماژول Admin بوت نشده؛ احتمالاً فایل admin/class-admin.php مشکل دارد یا لود نشده.');
            }
        }

        // اگر AccessControl نبود، عملاً قفل‌گذاری انجام نمی‌شود
        if (!class_exists('ReadyLock\\Access\\AccessControl')) {
            $this->diag('کنترل دسترسی (AccessControl) بوت نشده؛ قفل‌گذاری متاها فعال نخواهد شد.');
        }
    }
}
