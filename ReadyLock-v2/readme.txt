=== ReadyLock | ردی لاک ===
Contributors: readystudio
Tags: woocommerce, membership, content-lock, meta-lock, prompt, json
Requires at least: 6.0
Tested up to: 6.5
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Locks selected post meta (including JSON prompt meta) behind WooCommerce-based plans for ReadyPrompt / ردی پرامپت.

== Description ==

ReadyLock (ردی لاک) یک افزونه عضویت ویژه برای ووکامرس است که به جای قفل کردن فایل‌ها یا کل محتوا،
می‌تواند "متاهای خاص" را قفل کند.

این افزونه برای سناریوهای مشابه ردی پرامپت طراحی شده است:
- نمایش بخشی از پست/پرامپت (مثلاً عنوان و توضیح کوتاه) برای همه
- قفل کردن متای اصلی (مثلاً prompt_json یا هر متای سفارشی) فقط برای کاربران دارای اشتراک ویژه

ویژگی‌ها:
- تعریف لیست کلیدهای متا که قابل قفل شدن هستند (Meta Catalog)
- تعریف قفل‌ها برای meta_key های انتخابی و تعیین پلن‌های موردنیاز
- اتصال پلن‌ها به محصولات ووکامرس (Plan ↔ Product mapping)
- نمایش پیام قفل‌شده با UI زیبا و قابل کاستوم
- امکان bypass برای مدیران و نقش‌های انتخابی
- پایه‌ی قابل توسعه برای REST / Admin editor hiding / Subscriptions

== Installation ==

1. پوشه ReadyLock را در مسیر wp-content/plugins قرار دهید.
2. افزونه را از بخش Plugins فعال کنید.
3. مطمئن شوید WooCommerce فعال است.
4. از منوی ReadyLock:
   - ابتدا Plans را تنظیم کنید (Plan slug ها را به product_id ها مپ کنید)
   - سپس Meta Locks را تنظیم کنید:
     - Meta Catalog (کلیدهای متای قابل قفل شدن)
     - Locks (تعریف قفل‌ها)
   - پیام قفل را در Locked Message کاستوم کنید.

== Frequently Asked Questions ==

= آیا بدون WooCommerce کار می‌کند؟ =
خیر. ReadyLock برای خرید پلن‌ها به WooCommerce متکی است.

= آیا می‌تواند JSON را قفل کند؟ =
بله. هر meta_key که JSON یا متن پرامپت شما را نگه می‌دارد قابل قفل شدن است.

= آیا امکان ساخت UI گرافیکی کامل برای قفل‌ها هست؟ =
بله، در فاز بعدی UI انتخابی (بدون JSON editor) اضافه می‌شود.

== Changelog ==

= 0.1.0 =
- Initial skeleton + core access interception
- Admin pages (basic) + message template
- WooCommerce order listener (cache scaffold)

== Upgrade Notice ==

= 0.1.0 =
نسخه اولیه برای پیاده‌سازی قدم‌به‌قدم.
