#!/usr/bin/env python3
"""Generate public/docs/rahnamaye-modiriat-frooshgah.html — run from repo root."""
from __future__ import annotations

import html
from pathlib import Path

OUT = Path(__file__).resolve().parents[1] / "public/docs/rahnamaye-modiriat-frooshgah.html"


def esc(s: str) -> str:
    return html.escape(s, quote=True)


def admin_links(links: list[tuple[str, str]]) -> str:
    if not links:
        return ""
    parts = [
        '<div class="admin-links"><span class="admin-links-label">ورود به همان بخش در ادمین:</span>',
    ]
    for path, label in links:
        parts.append(
            f'<a class="admin-open" href="{esc(path)}" target="_blank" '
            f'rel="noopener noreferrer">{esc(label)}</a>'
        )
    parts.append("</div>")
    return "".join(parts)


def store_links(links: list[tuple[str, str]]) -> str:
    if not links:
        return ""
    parts = [
        '<div class="store-links"><span class="admin-links-label">مشاهده در فروشگاه (سایت):</span>',
    ]
    for path, label in links:
        parts.append(
            f'<a class="store-open" href="{esc(path)}" target="_blank" '
            f'rel="noopener noreferrer">{esc(label)}</a>'
        )
    parts.append("</div>")
    return "".join(parts)


SECTION_ADMIN_LINKS: dict[str, list[tuple[str, str]]] = {
    "intro": [("/admin", "داشبورد پنل")],
    "workflows": [
        ("/admin/shop-settings", "تنظیمات سایت"),
        ("/admin/payment-gateway-settings", "درگاه‌های پرداخت"),
        ("/admin/shipping-methods", "حمل و نقل"),
        ("/admin/shop-pages", "پیج‌بیلدر (صفحه اصلی)"),
        ("/admin/products", "محصولات"),
        ("/admin/product-excel-import", "ورود اکسل"),
        ("/admin/coupons", "کدهای تخفیف"),
        ("/admin/orders", "سفارش‌ها"),
        ("/admin/menus", "منوها"),
        ("/admin/blog-posts", "مقالات"),
        ("/admin/contact-messages", "صندوق تماس"),
    ],
    "pricing": [
        ("/admin/products", "قیمت محصولات"),
        ("/admin/shipping-methods", "هزینه ارسال"),
        ("/admin/coupons", "کوپن‌ها"),
        ("/admin/orders", "مبالغ سفارش"),
        ("/admin/payment-gateway-settings", "درگاه پرداخت"),
    ],
    "dashboard": [("/admin", "داشبورد")],
    "products": [
        ("/admin/products", "لیست محصولات"),
        ("/admin/products/create", "ایجاد محصول جدید"),
    ],
    "categories": [
        ("/admin/categories", "دسته‌بندی‌ها"),
        ("/admin/categories/create", "ایجاد دسته"),
    ],
    "brands": [
        ("/admin/brands", "برندها"),
        ("/admin/brands/create", "ایجاد برند"),
    ],
    "excel": [("/admin/product-excel-import", "ورود اکسل")],
    "shipping": [
        ("/admin/shipping-methods", "روش‌های ارسال"),
        ("/admin/shipping-methods/create", "ایجاد روش ارسال"),
    ],
    "coupons": [
        ("/admin/coupons", "کدهای تخفیف"),
        ("/admin/coupons/create", "ایجاد کوپن"),
    ],
    "orders": [
        ("/admin/orders", "سفارش‌ها"),
        ("/admin/payments", "پرداخت‌ها"),
    ],
    "menus": [
        ("/admin/menus", "مدیریت منو"),
        ("/admin/menus/create", "ایجاد منو"),
    ],
    "contact-returns-reviews": [
        ("/admin/contact-messages", "صندوق تماس"),
        ("/admin/return-requests", "مرجوعی‌ها"),
        ("/admin/product-reviews", "دیدگاه محصول"),
        ("/admin/product-questions", "پرسش محصول"),
    ],
    "marketing": [
        ("/admin/banners", "اسلایدر صفحه اصلی"),
        ("/admin/blog-posts", "مقالات"),
        ("/admin/blog-categories", "دسته‌های بلاگ"),
        ("/admin/blog-tags", "برچسب بلاگ"),
        ("/admin/blog-comments", "نظرات بلاگ"),
        ("/admin/shop-pages", "پیج‌بیلدر فروشگاه"),
    ],
    "widgets": [("/admin/shop-pages", "پیج‌بیلدر — چینش ویجت")],
    "seo": [
        ("/admin/products", "سئو محصول"),
        ("/admin/blog-posts", "سئو مقاله"),
    ],
    "media": [("/admin/media", "کتابخانهٔ رسانه")],
    "traffic": [("/admin/traffic-statistics", "آمار بازدید")],
    "shop-settings": [("/admin/shop-settings", "تنظیمات سایت")],
    "sms-gateways": [
        ("/admin/sms-settings", "تنظیمات پیامک"),
        ("/admin/payment-gateway-settings", "درگاه‌های پرداخت"),
    ],
    "system": [
        ("/admin/backups", "بک‌آپ"),
        ("/admin/error-logs", "آرشیو خطاها"),
        ("/admin/notification-settings", "اعلان‌ها"),
    ],
    "access": [
        ("/admin/users", "کاربران و مشتریان"),
        ("/admin/admin-roles", "نقش‌های دسترسی"),
    ],
    "storefront": [],
    "editor": [
        ("/admin/products/create", "ویرایشگر در محصول"),
        ("/admin/blog-posts/create", "ویرایشگر در مقاله"),
    ],
    "faq": [
        ("/admin/backups", "بک‌آپ"),
        ("/admin/error-logs", "لاگ خطا"),
        ("/admin/shop-pages", "پیج‌بیلدر"),
    ],
}

SECTION_STORE_LINKS: dict[str, list[tuple[str, str]]] = {
    "intro": [("/", "صفحه اصلی فروشگاه")],
    "storefront": [
        ("/", "صفحه اصلی"),
        ("/products", "همه محصولات"),
        ("/cart", "سبد خرید"),
        ("/login", "ورود مشتری"),
        ("/register", "ثبت‌نام"),
        ("/account", "حساب کاربری"),
    ],
    "shop-settings": [("/contact", "صفحه تماس")],
    "marketing": [("/", "صفحه اصلی (ویجت‌ها)")],
}


def field_table(rows: list[tuple]) -> str:
    """rows: (label, key, typ, required, desc)"""
    parts = [
        '<table class="fields"><thead><tr>',
        "<th>برچسب در ادمین</th><th>نام فنی</th><th>نوع</th><th>اجباری</th><th>توضیح و نکتهٔ عملی</th>",
        "</tr></thead><tbody>",
    ]
    for label, key, typ, req, desc in rows:
        parts.append(
            f"<tr><td>{esc(label)}</td><td><code>{esc(key)}</code></td>"
            f"<td>{esc(typ)}</td><td>{esc(req)}</td><td>{desc}</td></tr>"
        )
    parts.append("</tbody></table>")
    return "".join(parts)


def section(sid: str, title: str, keywords: str, body: str) -> str:
    nav = admin_links(SECTION_ADMIN_LINKS.get(sid, []))
    nav += store_links(SECTION_STORE_LINKS.get(sid, []))
    return (
        f'<section class="guide" id="{sid}" data-guide data-keywords="{esc(keywords)}">'
        f"<h2>{esc(title)}</h2>{nav}{body}</section>\n"
    )


SECTIONS: list[str] = []

# --- intro ---
SECTIONS.append(
    section(
        "intro",
        "مقدمه — برای چه کسی است؟",
        "شروع آموزش ورود ادمین RTL فارسی تیم کارمند",
        """
<p>این راهنما برای <strong>مدیر فروشگاه، محتواگذار، پشتیبانی و حسابداری</strong> نوشته شده تا بدون دانش فنی با پنل <strong>مدیریت فروشگاه بهار</strong> کار کنند.</p>
<ul class="compact">
<li>آدرس پنل: <span class="path">/admin</span> — رابط کاملاً فارسی و راست‌به‌چپ.</li>
<li>پس از ورود، منوی کناری همهٔ بخش‌ها را نشان می‌دهد (دسترسی‌ها به <em>نقش</em> وابسته است).</li>
<li>واحد پول در فروش: <strong>تومان</strong> (اعداد صحیح در فرم‌ها).</li>
<li>برای جستجوی سریع از کادر بالای صفحه استفاده کنید؛ می‌توانید نام منو، نام فیلد، یا کلمهٔ «قیمت» را تایپ کنید.</li>
<li>زیر عنوان هر بخش دکمهٔ <strong>ورود به همان بخش در ادمین</strong> است — در تب جدید باز می‌شود (اگر لاگین نیستید، ابتدا وارد <code>/admin</code> شوید).</li>
</ul>
<h3>ورود اولیه (محیط نمونه)</h3>
<p>در seed توسعه: ایمیل <code>admin@baharfc.local</code> و رمز <code>password</code> — در پروداکشن حتماً کاربر و نقش اختصاصی بسازید.</p>
""",
    )
)

SECTIONS.append(
    section(
        "workflows",
        "سناریوهای گام‌به‌گام (پرکاربرد)",
        "گام مرحله محصول سفارش صفحه اصلی کوپن منو بلاگ",
        """
<ol class="steps">
<li><strong>راه‌اندازی اولیه:</strong> تنظیمات سایت (نام، لوگو، تماس) → درگاه پرداخت (فعال + سندباکس/واقعی) → حمل و نقل → دسته و برند → حداقل یک محصول فعال.</li>
<li><strong>صفحهٔ اصلی:</strong> بازاریابی → پیج‌بیلدر → صفحهٔ نوع «صفحه اصلی» → وضعیت <em>منتشر شده</em> → ویجت اسلایدر + کاروسل محصول → ذخیره. یا اسلایدر از «اسلایدر صفحه اصلی».</li>
<li><strong>محصول ساده:</strong> فروشگاه → محصولات → ایجاد → نام، slug، قیمت عادی، تصویر، دسته، منتشر شده → ذخیره.</li>
<li><strong>محصول رنگی/سایزی:</strong> نوع «متغیر» → ذخیره → تب «تنوع‌ها» → برای هر ترکیب: عنوان، قیمت، موجودی، تصویر اختیاری.</li>
<li><strong>به‌روزرسانی انبوه قیمت:</strong> ورود اکسل → دانلود نمونه → ستون «قیمت» → آپلود.</li>
<li><strong>تخفیف:</strong> کدهای تخفیف → نوع درصدی یا ثابت → حداقل سفارش → تاریخ اعتبار شمسی.</li>
<li><strong>پردازش سفارش:</strong> سفارش‌ها → باز کردن → تغییر وضعیت (پرداخت‌شده → در حال پردازش → ارسال‌شده) → فاکتور.</li>
<li><strong>مقاله:</strong> مقالات → عنوان، slug، وضعیت منتشر شده، محتوا، سئو، تصویر شاخص.</li>
<li><strong>منوی هدر:</strong> مدیریت منو → slug برابر <code>header_main</code> → آیتم‌های منو (مگامنو برای سطح اول).</li>
<li><strong>پیام مشتری:</strong> صندوق تماس → خواندن → تغییر وضعیت + یادداشت داخلی.</li>
</ol>
""",
    )
)

SECTIONS.append(
    section(
        "pricing",
        "مرجع کامل قیمت و مبالغ سفارش",
        "قیمت تومان subtotal discount shipping total compare کوپن درصد ثابت واریانت",
        field_table(
            [
                ("قیمت عادی (محصول ساده)", "products.price", "عدد", "بله", "مبلغ فروش در ویترین و سبد."),
                ("قیمت قبل از تخفیف", "products.compare_at_price", "عدد", "خیر", "اگر بیشتر از قیمت عادی باشد خط‌خورده + درصد تخفیف محاسبه می‌شود."),
                ("قیمت واریانت", "product_variants.price", "عدد", "بله (هر واریانت)", "برای محصول متغیر؛ مشتری پس از انتخاب گزینه این قیمت را می‌بیند."),
                ("قیمت خط‌خورده واریانت", "product_variants.compare_at_price", "عدد", "خیر", "مثل محصول ساده، per-variant."),
                ("هزینه ارسال", "shipping_methods.price", "عدد", "بله", "به مبلغ نهایی checkout اضافه می‌شود."),
                ("مقدار کوپن درصدی", "coupons.value + percent", "۱–۱۰۰", "بله", "درصد از <code>subtotal</code> (جمع کالا قبل از ارسال)."),
                ("مقدار کوپن ثابت", "coupons.value + fixed", "تومان", "بله", "مبلغ ثابت کسر از سفارش."),
                ("حداقل سفارش کوپن", "coupons.min_order_amount", "تومان", "خیر", "اگر جمع کالا کمتر باشد کوپن اعمال نمی‌شود."),
                ("جمع کالا", "orders.subtotal", "تومان", "—", "ثبت‌شده در لحظهٔ خرید؛ تغییر بعدی قیمت محصول سفارش قدیمی را عوض نمی‌کند."),
                ("جمع تخفیف", "orders.discount_total", "تومان", "—", "ناشی از کوپن."),
                ("هزینه ارسال سفارش", "orders.shipping_total", "تومان", "—", "کپی از روش ارسال انتخاب‌شده."),
                ("مبلغ نهایی", "orders.total", "تومان", "—", "<span class=\"formula-inline\">subtotal − discount_total + shipping_total</span>"),
                ("ستون اکسل «قیمت»", "price", "تومان", "—", "نگاشت مستقیم در ورود اکسل."),
            ]
        )
        + "<p class=\"note\">در لیست سفارش‌ها و داشبورد، ستون مبلغ همان <code>total</code> است.</p>",
    )
)

SECTIONS.append(
    section(
        "dashboard",
        "داشبورد",
        "داشبورد فروش نمودار ویجت",
        """<span class="path">/admin</span>
<ul class="compact">
<li><strong>فروش (تومان):</strong> جمع سفارش‌های پرداخت‌شده در بازه.</li>
<li><strong>نمودار ۱۴ روز:</strong> روند فروش روزانه به تومان.</li>
<li><strong>آخرین سفارش‌ها:</strong> شماره، مشتری، مبلغ، تاریخ — کلیک برای جزئیات.</li>
<li>هشدار migration در صورت نبود migration روی سرور.</li>
</ul>""",
    )
)

SECTIONS.append(
    section(
        "products",
        "محصولات — تمام فیلدها",
        "محصول نام slug قیمت واریانت گالری SEO توضیحات",
        """<span class="path">/admin/products</span> — ایجاد: <span class="path">/admin/products/create</span>
"""
        + field_table(
            [
                ("نام محصول", "name", "متن", "بله", "عنوان نمایشی در سایت و گوگل."),
                ("نامک (پیوند یکتا)", "slug", "متن", "بله", "بخش آدرس URL؛ فقط لاتین/خط تیره؛ تکراری نباشد."),
                ("توضیح کوتاه", "short_description", "متن چندخطی", "خیر", "بالای صفحه محصول یا کارت‌ها."),
                ("توضیحات محصول", "description", "ویرایشگر غنی", "خیر", "HTML؛ تصویر قابل تغییر اندازه؛ اندازه و رنگ متن از تولبار."),
                ("منتشر شده (فعال)", "is_active", "سوئیچ", "خیر", "خاموش = محصول در سایت دیده نمی‌شود."),
                ("محصول ویژه", "is_featured", "سوئیچ", "خیر", "برای ویجت‌های «محصولات ویژه» در پیج‌بیلدر."),
                ("ترتیب نمایش", "sort_order", "عدد", "خیر", "عدد بزرگ‌تر = بالاتر در لیست‌های مرتب‌شده."),
                ("تصویر شاخص", "image_path", "کتابخانه رسانه", "خیر", "تصویر اصلی کارت محصول."),
                ("نوع محصول", "type", "لیست", "بله", "<code>simple</code> ساده؛ <code>variable</code> متغیر (سایز/رنگ)."),
                ("دستهٔ اصلی", "category_id", "انتخاب دسته", "خیر", "دستهٔ پیش‌فرض فیلتر و breadcrumbs."),
                ("برند", "brand_id", "انتخاب برند", "خیر", "اختیاری."),
                ("قیمت عادی (تومان)", "price", "عدد", "بله*", "برای ساده اجباری؛ برای متغیر پایهٔ پشتیبان تا انتخاب واریانت."),
                ("قیمت قبل از تخفیف", "compare_at_price", "عدد", "خیر", "قیمت خط‌خورده."),
            ]
        )
        + "<p class=\"note\">* برای متغیر واقعی، قیمت فروش را در تب واریانت‌ها تنظیم کنید.</p>"
        + "<h3>تب: گالری تصاویر</h3>"
        + field_table(
            [
                ("تصویر", "path", "رسانه", "بله", "هر ردیف یک تصویر اضافه در گالری محصول."),
                ("متن جایگزین (Alt)", "alt", "متن", "خیر", "سئو و دسترس‌پذیری."),
                ("ترتیب", "sort_order", "عدد", "خیر", "ترتیب نمایش در گالری."),
            ]
        )
        + "<h3>تب: تنوع‌ها (واریانت)</h3>"
        + field_table(
            [
                ("عنوان", "name", "متن", "بله", "مثلاً «سرمه‌ای — سایز M»."),
                ("SKU", "sku", "متن", "خیر", "کد انبار / اکسل."),
                ("تصویر این واریانت", "image_path", "رسانه", "خیر", "با تغییر رنگ در صفحه محصول عوض می‌شود."),
                ("قیمت (تومان)", "price", "عدد", "بله", "قیمت فروش این ترکیب."),
                ("قیمت خط‌خورده", "compare_at_price", "عدد", "خیر", "—"),
                ("موجودی", "stock", "عدد", "خیر", "صفر = ناموجود."),
                ("ترتیب", "sort_order", "عدد", "خیر", "—"),
                ("ویژگی‌ها", "options", "کلید-مقدار", "خیر", "مثلاً color، size."),
                ("فعال", "is_active", "سوئیچ", "خیر", "—"),
            ]
        ),
    )
)

SECTIONS.append(
    section(
        "categories",
        "دسته‌بندی‌ها",
        "دسته والد صفحه اصلی پیج بیلدر دسته",
        """<span class="path">/admin/categories</span>"""
        + field_table(
            [
                ("نام", "name", "متن", "بله", "—"),
                ("نامک", "slug", "متن", "بله", "آدرس دسته."),
                ("دسته والد", "parent_id", "انتخاب", "خیر", "برای درخت دسته‌ها."),
                ("ترتیب", "sort_order", "عدد", "خیر", "—"),
                ("توضیحات", "description", "متن", "خیر", "در صفحه دسته."),
                ("عنوان SEO", "meta_title", "متن", "خیر", "—"),
                ("توضیح SEO", "meta_description", "متن", "خیر", "—"),
                ("تصویر", "image_path", "رسانه", "خیر", "—"),
                ("نمایش در نوار دسته صفحه اصلی", "show_on_home", "سوئیچ", "خیر", "دایرهٔ دسته زیر اسلایدر."),
                ("برچسب دایره‌ای", "home_caption", "متن", "خیر", "Enter برای خط جدید؛ خالی = نام دسته."),
                ("فعال", "is_active", "سوئیچ", "خیر", "—"),
                ("صفحه اختصاصی پیج‌بیلدر", "storefront_page_enabled", "سوئیچ", "خیر", "چیدمان ویجت مخصوص این دسته."),
                ("وضعیت صفحه دسته", "storefront_page_status", "لیست", "خیر", "پیش‌نویس / منتشر شده."),
                ("ویجت‌های صفحه", "storefront_page_blocks", "سازنده", "خیر", "مثل پیج‌بیلدر اصلی."),
            ]
        ),
    )
)

SECTIONS.append(
    section(
        "brands",
        "برندها",
        "برند لوگو",
        """<span class="path">/admin/brands</span>"""
        + field_table(
            [
                ("نام برند", "name", "متن", "بله", "—"),
                ("نامک", "slug", "متن", "بله", "—"),
                ("توضیحات", "description", "متن", "خیر", "—"),
                ("لوگو", "logo_path", "رسانه", "خیر", "—"),
                ("فعال", "is_active", "سوئیچ", "خیر", "—"),
            ]
        ),
    )
)

SECTIONS.append(
    section(
        "excel",
        "ورود اکسل محصولات",
        "اکسل import قیمت موجودی code",
        """<span class="path">/admin/product-excel-import</span>
<p>ستون‌های فارسی رایج: <strong>قیمت</strong>، موجودی، عنوان، code، رنگ، سایز، دسته و… (فایل نمونه را دانلود کنید).</p>"""
        + field_table(
            [
                ("فایل اکسل", "file", "آپلود .xlsx", "بله", "فقط xlsx."),
                ("دسته پیش‌فرض", "default_category_id", "انتخاب", "خیر", "فقط وقتی ردیف جدید است و دسته در اکسل نیست."),
                ("ایجاد در صورت نبود code", "allow_create", "سوئیچ", "خیر", "پیش‌فرض روشن؛ ردیف جدید محصول/واریانت می‌سازد."),
            ]
        ),
    )
)

SECTIONS.append(
    section(
        "shipping",
        "حمل و نقل",
        "ارسال post پیک هزینه",
        """<span class="path">/admin/shipping-methods</span>"""
        + field_table(
            [
                ("نام", "name", "متن", "بله", "مثلاً پست پیشتاز."),
                ("شناسه", "slug", "متن", "بله", "لاتین یکتا؛ مثال post-pishtaz."),
                ("هزینه (تومان)", "price", "عدد", "بله", "مبلغ ثابت در checkout."),
                ("ترتیب", "sort_order", "عدد", "خیر", "—"),
                ("فعال", "is_active", "سوئیچ", "خیر", "—"),
            ]
        ),
    )
)

SECTIONS.append(
    section(
        "coupons",
        "کدهای تخفیف",
        "کوپن درصد ثابت",
        """<span class="path">/admin/coupons</span>"""
        + field_table(
            [
                ("کد", "code", "متن", "بله", "مشتری همین را در سبد وارد می‌کند."),
                ("نوع", "type", "لیست", "بله", "درصدی یا مبلغ ثابت."),
                ("مقدار", "value", "عدد", "بله", "۱–۱۰۰ برای درصد؛ تومان برای ثابت."),
                ("حداقل مبلغ سفارش", "min_order_amount", "عدد", "خیر", "۰ = بدون شرط."),
                ("سقف استفاده", "max_uses", "عدد", "خیر", "خالی = نامحدود."),
                ("شروع / پایان اعتبار", "starts_at / ends_at", "شمسی", "خیر", "خارج از بازه = نامعتبر."),
                ("فعال", "is_active", "سوئیچ", "خیر", "—"),
            ]
        ),
    )
)

SECTIONS.append(
    section(
        "orders",
        "سفارش‌ها و پرداخت‌ها",
        "سفارش وضعیت فاکتور پرداخت",
        """<p><span class="path">/admin/orders</span> — فقط ویرایش (ایجاد دستی از پنل محدود است).</p>"""
        + field_table(
            [
                ("وضعیت", "status", "لیست", "بله", "در انتظار پرداخت، پرداخت‌شده، در حال پردازش، ارسال‌شده، تحویل‌شده، لغو، ناموفق."),
                ("یادداشت مشتری", "customer_note", "متن", "—", "فقط خواندنی در پنل."),
            ]
        )
        + "<p>اقلام سفارش: قیمت واحد و تعداد در زمان خرید ذخیره شده‌اند. دکمه <strong>فاکتور</strong> برای چاپ.</p>"
        + '<p><span class="path">/admin/payments</span> — لیست تراکنش‌ها: ارجاع، سفارش، درگاه، وضعیت، مبلغ (تومان)، کد پیگیری.</p>',
    )
)

SECTIONS.append(
    section(
        "menus",
        "مدیریت منو",
        "منو header mega مگامنو",
        """<span class="path">/admin/menus</span>
<p>برای هدر اصلی معمولاً <code>slug = header_main</code>؛ دکمه بنفش هدر: <code>header_cta</code>.</p>"""
        + field_table(
            [
                ("نام منو", "name", "متن", "بله", "—"),
                ("شناسه (slug)", "slug", "متن", "بله", "یکتا؛ تعیین محل نمایش در قالب."),
                ("توضیح", "description", "متن", "خیر", "—"),
                ("فعال", "is_active", "سوئیچ", "خیر", "—"),
            ]
        )
        + "<h3>آیتم‌های منو (تب)</h3>"
        + field_table(
            [
                ("عنوان نمایشی", "label", "متن", "بله", "متن لینک."),
                ("نوع لینک", "item_type", "لیست", "بله", "صفحه آماده، دسته، محصول، مقاله، URL دلخواه."),
                ("دسته / محصول / مقاله", "category_id / …", "انتخاب", "شرطی", "بسته به نوع."),
                ("صفحه", "page_key", "لیست", "شرطی", "home، products، blog، cart، حساب و…"),
                ("پارامترهای آدرس", "query_params", "کلید-مقدار", "خیر", "برای صفحه محصولات."),
                ("آدرس کامل", "custom_url", "URL", "شرطی", "برای لینک دلخواه."),
                ("زیرمجموعه", "parent_id", "انتخاب", "خیر", "زیرمنو / ستون مگامنو."),
                ("مگامنو", "is_mega_menu", "سوئیچ", "خیر", "فقط سطح اول header_main."),
                ("ترتیب", "sort_order", "عدد", "خیر", "—"),
                ("جداکننده قبل از لینک", "show_divider_before", "سوئیچ", "خیر", "—"),
                ("تب جدید", "open_in_new_tab", "سوئیچ", "خیر", "—"),
            ]
        ),
    )
)

SECTIONS.append(
    section(
        "contact-returns-reviews",
        "تماس، مرجوعی، دیدگاه و پرسش محصول",
        "تماس مرجوعی نظر پرسش",
        """
<p><strong>صندوق تماس</strong> <span class="path">/admin/contact-messages</span> — فیلدهای پیام (نام، ایمیل، تلفن، موضوع، متن) فقط خواندنی؛ 
وضعیت (جدید/خوانده/بایگانی) و <code>admin_note</code> قابل ویرایش.</p>
<p><strong>مرجوعی‌ها</strong> <span class="path">/admin/return-requests</span> — دلیل مشتری ثابت؛ وضعیت و یادداشت مدیر.</p>
<p><strong>دیدگاه محصول</strong> — نام، امتیاز ۱–۵، متن، وضعیت تایید.</p>
<p><strong>پرسش محصول</strong> — پرسش مشتری + فیلد «پاسخ فروشگاه» (ذخیره به‌صورت پاسخ رسمی).</p>
""",
    )
)

SECTIONS.append(
    section(
        "marketing",
        "بازاریابی — بنر، بلاگ، پیج‌بیلدر",
        "اسلایدر بنر مقاله بلاگ پیج بیلدر ویجت کاروسل",
        """
<h3>اسلایدر صفحه اصلی</h3><span class="path">/admin/banners</span>"""
        + field_table(
            [
                ("عنوان", "title", "متن", "بله", "—"),
                ("زیرعنوان", "subtitle", "متن", "خیر", "—"),
                ("تصویر", "image_path", "رسانه", "خیر", "پیشنهاد ۱۳۸۸×۴۶۳."),
                ("یا آدرس تصویر", "image_url", "URL", "خیر", "اگر از رسانه استفاده نمی‌کنید."),
                ("لینک کلیک", "link_url", "URL", "خیر", "—"),
                ("ترتیب", "sort_order", "عدد", "خیر", "قابل جابه‌جایی در لیست."),
                ("فعال", "is_active", "سوئیچ", "خیر", "—"),
            ]
        )
        + """
<h3>مقالات</h3><span class="path">/admin/blog-posts</span>"""
        + field_table(
            [
                ("عنوان", "title", "متن", "بله", "—"),
                ("نامک", "slug", "متن", "بله", "آدرس مقاله."),
                ("وضعیت", "status", "لیست", "بله", "پیش‌نویس / منتشر / زمان‌بندی."),
                ("دسته", "blog_category_id", "انتخاب", "خیر", "—"),
                ("نویسنده", "author_id", "انتخاب", "خیر", "—"),
                ("تاریخ انتشار شمسی", "published_at", "تاریخ", "خیر", "برای زمان‌بندی آینده."),
                ("تصویر شاخص", "featured_image_path", "رسانه", "خیر", "—"),
                ("خلاصه", "excerpt", "متن", "خیر", "—"),
                ("محتوا", "body", "ویرایشگر", "بله", "—"),
                ("برچسب‌ها", "blogTags", "چندانتخابی", "خیر", "قابل ایجاد درجا."),
                ("امکان نظر", "allow_comments", "سوئیچ", "خیر", "—"),
                ("مطلب ویژه", "is_featured", "سوئیچ", "خیر", "—"),
            ]
        )
        + "<p>دسته‌های بلاگ، برچسب‌ها، و نظرات منوهای جدا در همان گروه بازاریابی دارند.</p>"
        + """
<h3>پیج‌بیلدر فروشگاه</h3><span class="path">/admin/shop-pages</span>"""
        + field_table(
            [
                ("عنوان", "title", "متن", "بله", "نام داخلی صفحه."),
                ("نوع صفحه", "type", "لیست", "بله", "صفحه اصلی، ثابت، دسته، بلاگ، فروشگاه، تماس."),
                ("وضعیت انتشار", "status", "لیست", "بله", "فقط «منتشر شده» در سایت."),
                ("صفحه اصلی فروشگاه", "is_home", "سوئیچ", "خیر", "فقط نوع home."),
                ("نامک URL", "slug", "متن", "شرطی", "صفحات ثابت: /page/slug."),
                ("دسته", "category_id", "انتخاب", "شرطی", "هر دسته یک صفحه."),
                ("زمان انتشار", "published_at", "شمسی", "خیر", "—"),
                ("توضیح متا", "meta_description", "متن", "خیر", "—"),
                ("ویجت‌ها", "blocks", "سازنده", "خیر", "جزئیات در بخش زیر."),
            ]
        ),
    )
)

SECTIONS.append(
    section(
        "widgets",
        "ویجت‌های پیج‌بیلدر (جزئیات)",
        "ویجت hero کاروسل grid پیشنهاد شگفت انگیز rich text",
        """
<p>در هر ویجت معمولاً زیربخش <strong>فاصله و استایل</strong> وجود دارد: margin/padding بالا و پایین (۰ تا ۹۶)، عرض (کانتینر / تمام‌عرض)، پس‌زمینه.</p>
<ul class="compact">
<li><strong>اسلایدر هیرو:</strong> منبع از بنرهای ادمین یا اسلاید دستی (عنوان، تصویر، لینک).</li>
<li><strong>کاروسل دسته:</strong> دسته‌های صفحه اصلی یا انتخاب دستی + حد تعداد.</li>
<li><strong>پیشنهاد شگفت‌انگیز:</strong> عنوان + حد محصول.</li>
<li><strong>کاروسل محصول:</strong> منبع (دسته، دستی، ویژه، جدید، شگفت‌انگیز) + سبک نمایش + عنوان/زیرعنوان + دکمه «بیشتر».</li>
<li><strong>شبکه محصول:</strong> مانند کاروسل با ستون‌های ۲/۳/۴.</li>
<li><strong>متن غنی:</strong> عنوان + بدنه HTML.</li>
<li><strong>خبرنامه:</strong> عنوان و زیرعنوان.</li>
<li><strong>بنر تصویری:</strong> تصویر + لینک + alt.</li>
<li><strong>صفحه دسته:</strong> سرصفحه دسته، لیست کاتالوگ، SEO.</li>
<li><strong>بلاگ:</strong> سرصفحه و لیست مقالات.</li>
<li><strong>فرم تماس:</strong> عنوان ویجت.</li>
</ul>
""",
    )
)

SECTIONS.append(
    section(
        "seo",
        "SEO Studio (محصول و مقاله)",
        "سئو متا canonical robots og",
        field_table(
            [
                ("کلمه کلیدی تمرکز", "focus_keyword", "متن", "خیر", "۲–۴ واژه؛ چراغ‌های تحلیل سئو."),
                ("کلمات کلیدی مرتبط", "meta_keywords", "متن", "خیر", "با ویرگول."),
                ("عنوان سئو", "meta_title", "متن", "خیر", "حدود ۴۰–۷۰ کاراکتر؛ خالی = عنوان اصلی."),
                ("توضیحات متا", "meta_description", "متن", "خیر", "حدود ۱۲۰–۱۶۰ کاراکتر."),
                ("عنوان اشتراک", "og_title", "متن", "خیر", "شبکه‌های اجتماعی."),
                ("توضیح اشتراک", "og_description", "متن", "خیر", "—"),
                ("تصویر OG", "og_image", "رسانه", "خیر", "—"),
                ("Canonical", "canonical_url", "URL", "خیر", "اختیاری."),
                ("Robots", "robots", "لیست", "خیر", "index/noindex و follow/nofollow."),
            ]
        ),
    )
)

SECTIONS.append(
    section(
        "media",
        "کتابخانهٔ رسانه",
        "رسانه آپلود alt تصویر",
        """
<span class="path">/admin/media</span>
<ul class="compact">
<li>جستجو، فیلتر نوع (تصویر، ویدیو، صوت، سند)، آپلود چندفایل.</li>
<li>پنل جزئیات: <strong>عنوان</strong>، <strong>Alt</strong>، <strong>زیرنویس</strong>، <strong>توضیح</strong> — برای سئو و دسترس‌پذیری مهم است.</li>
<li>همهٔ MediaPickerهای محصول، بنر و بلاگ از همین کتابخانه انتخاب می‌کنند.</li>
</ul>
""",
    )
)

SECTIONS.append(
    section(
        "traffic",
        "آمار بازدید",
        "آمار بازدید analytics CSV",
        """
<span class="path">/admin/traffic-statistics</span> — نیاز به مجوز <code>analytics.view</code>.
<p>بازهٔ تاریخ (از / تا) → اعمال. خروجی CSV. کارت‌های خلاصه و جداول پر بازدید (محصول، بلاگ، صفحات).</p>
""",
    )
)

SECTIONS.append(
    section(
        "shop-settings",
        "تنظیمات سایت — تمام فیلدها",
        "تنظیمات سایت لوگو موبایل جستجو فوتر تعمیر",
        """<span class="path">/admin/shop-settings</span> — دکمه «ذخیره تنظیمات» پایین فرم."""
        + field_table(
            [
                ("عنوان سایت", "site_name", "متن", "خیر", "هدر و عنوان مرورگر."),
                ("متن لوگو", "logo_wordmark", "متن", "خیر", "اگر تصویر لوگو ندارید."),
                ("لوگو", "logo_path", "رسانه", "خیر", "—"),
                ("توضیح کوتاه فروشگاه", "site_description", "متن", "خیر", "—"),
                ("توضیح SEO", "meta_description", "متن", "خیر", "پیش‌فرض متا سایت."),
                ("رنگ تأکید", "accent_color", "رنگ", "خیر", "برندینگ."),
                ("تلفن / ایمیل تماس", "contact_phone / contact_email", "متن", "خیر", "در فوتر و تماس."),
                ("نمایش فرم تماس", "contact_form_enabled", "سوئیچ", "خیر", "صفحه تماس با ما."),
                ("عنوان صفحه تماس", "contact_form_title", "متن", "خیر", "—"),
                ("متن بالای فرم", "contact_form_intro", "متن", "خیر", "—"),
                ("پیام پس از ارسال", "contact_form_success_message", "متن", "خیر", "—"),
                ("فیلد تلفن / اجباری", "contact_form_show_phone / require_phone", "سوئیچ", "خیر", "—"),
                ("فیلد موضوع / اجباری", "contact_form_show_subject / require_subject", "سوئیچ", "خیر", "—"),
                ("متن فوتر", "footer_text", "متن", "خیر", "—"),
                ("جستجو آیکون موبایل", "mobile_header_search_icon", "سوئیچ", "خیر", "—"),
                ("منوی پایین موبایل", "mobile_bottom_nav_enabled", "سوئیچ", "خیر", "نوار استیکی."),
                ("آیتم‌های منوی پایین", "mobile_bottom_nav_items", "چک‌لیست", "خیر", "خانه، دسته، جستجو، سبد، حساب."),
                ("placeholder جستجو موبایل", "mobile_search_placeholder", "متن", "خیر", "—"),
                ("جستجوهای پرتکرار", "mobile_search_show_popular + suggestions", "سوئیچ / برچسب", "خیر", "کلیک سریع در پنل جستجو."),
                ("گرید دسته در جستجو", "mobile_search_show_categories", "سوئیچ", "خیر", "تعداد و عنوان قابل تنظیم."),
                ("بنر تبلیغ پنل جستجو", "mobile_search_promo_*", "متن/لینک", "خیر", "badge، عنوان، دکمه، URL."),
                ("حالت در دست تعمیر", "maintenance_enabled", "سوئیچ", "خیر", "مشتریان سایت را نمی‌بینند؛ ادمین می‌بیند."),
                ("پیام تعمیر", "maintenance_message", "متن", "خیر", "—"),
            ]
        ),
    )
)

SECTIONS.append(
    section(
        "sms-gateways",
        "پیامک و درگاه پرداخت",
        "پیامک ippanel otp sms mellat parsian digipay snapp",
        """
<h3>تنظیمات پیامک</h3><span class="path">/admin/sms-settings</span>"""
        + field_table(
            [
                ("درایور", "sms_driver", "لیست", "خیر", "پیش‌فرض سرور، log، ippanel."),
                ("شماره خط", "sms_ippanel_from_number", "متن", "خیر", "از دکمه دریافت خطوط."),
                ("کلید API", "sms_ippanel_api_key", "رمز", "خیر", "خالی = بدون تغییر."),
                ("OTP ورود", "sms_otp_enabled + pattern", "سوئیچ/متن", "خیر", "کد ورود مشتری."),
                ("SMS پرداخت موفق", "sms_order_paid_*", "سوئیچ/پترن", "خیر", "متغیرهای سفارش و مبلغ."),
                ("SMS ارسال مرسوله", "sms_order_shipped_*", "سوئیچ/پترن", "خیر", "—"),
            ]
        )
        + """
<h3>درگاه‌های پرداخت</h3><span class="path">/admin/payment-gateway-settings</span>
<p>هر درگاه: سوئیچ «فعال در فروشگاه» + فیلدهای اختصاصی (ملت: ترمینال/کاربر/رمز؛ پارسیان: PIN؛ دیجی‌پی و اسنپ‌پی: کلیدها).</p>
<p>حالت <strong>سندباکس / واقعی</strong> از بالای صفحه — برای تست بدون بانک از سندباکس استفاده کنید.</p>
"""
    )
)

SECTIONS.append(
    section(
        "system",
        "بک‌آپ، خطاها، اعلان‌ها",
        "بکاپ backup خطا log",
        """
<p><strong>بک‌آپ</strong> <span class="path">/admin/backups</span> — دستی دیتابیس و فایل‌ها؛ زمان‌بندی در سرور (cron).</p>
<p><strong>آرشیو خطاها</strong> <span class="path">/admin/error-logs</span> — انتخاب روز، مشاهده و پاک‌سازی.</p>
<p><strong>اعلان‌ها</strong> — خلاصهٔ وضعیت ایمیل/پیامک (بدون فرم ویرایش).</p>
""",
    )
)

SECTIONS.append(
    section(
        "access",
        "کاربران، نقش‌ها و مجوزها",
        "نقش permission دسترسی کاربر ادمین users roles",
        """<p><span class="path">/admin/users</span></p>"""
        + field_table(
            [
                ("نام", "name", "متن", "بله", "—"),
                ("نام کاربری", "username", "متن", "خیر", "ورود با رمز."),
                ("موبایل", "phone", "متن", "خیر", "ورود OTP."),
                ("ایمیل", "email", "متن", "خیر", "—"),
                ("رمز عبور", "password", "رمز", "ایجاد", "در ویرایش خالی = بدون تغییر."),
                ("مدیر کل", "is_admin", "سوئیچ", "خیر", "دسترسی کامل پنل."),
                ("نقش کارمند", "admin_role_id", "انتخاب", "خیر", "مجوزهای محدود."),
                ("تأیید موبایل/ایمیل", "phone_verified_at / email_verified_at", "شمسی", "خیر", "—"),
            ]
        )
        + """<p><span class="path">/admin/admin-roles</span></p>"""
        + field_table(
            [
                ("نام نقش", "name", "متن", "بله", "مثلاً «کارشناس فروش»."),
                ("شناسه oneتا", "slug", "متن", "بله", "فقط a-z، عدد، _"),
                ("توضیح", "description", "متن", "خیر", "—"),
                ("مجوزها", "permissions", "چک‌لیست", "خیر", "فهرست زیر."),
            ]
        )
        + """
<h3>فهرست مجوزها (برای جستجو در همین صفحه)</h3>
<ul class="compact">
<li><strong>عمومی:</strong> panel.access ورود به پنل</li>
<li><strong>نقش و کاربر:</strong> roles.* ، users.*</li>
<li><strong>کاتالوگ:</strong> products.* ، categories.* ، brands.* ، product_reviews.moderate ، product_questions.moderate</li>
<li><strong>فروش:</strong> orders.* ، payments.* ، returns.* ، coupons.* ، shipping.view/update</li>
<li><strong>بازاریابی:</strong> banners.* ، blog_posts.* ، blog_categories.* ، blog_tags.* ، blog_comments.moderate ، menus.* ، shop_pages.*</li>
<li><strong>رسانه:</strong> media.view/upload/delete</li>
<li><strong>تنظیمات:</strong> settings.shop/sms/notifications/backups ، payment_gateways.* ، system.logs</li>
<li><strong>گزارش:</strong> analytics.view</li>
<li><strong>تماس:</strong> contact_messages.view/update/delete</li>
</ul>
<p><strong>مدیر کل</strong> (<code>is_admin</code>) نیاز به تیک مجوزها ندارد.</p>
""",
    )
)

SECTIONS.append(
    section(
        "storefront",
        "سمت مشتری — چه می‌بیند؟",
        "مشتری خرید سبد checkout otp ثبت نام",
        """
<ol class="steps">
<li>مرور دسته / جستجو / صفحه اصلی (پیج‌بیلدر).</li>
<li>صفحه محصول: انتخاب واریانت → قیمت به‌روز → افزودن به سبد.</li>
<li>سبد: تغییر تعداد، کوپن (مبلغ/درصد طبق قوانین ادمین).</li>
<li>ورود: OTP موبایل یا نام کاربری.</li>
<li>تسویه: آدرس، روش ارسال (هزینه ثابت از ادمین)، خلاصه subtotal/discount/shipping/total.</li>
<li>پرداخت: درگاه فعال → بازگشت به سایت → وضعیت سفارش.</li>
<li>حساب کاربری: سفارش‌ها، آدرس‌ها، فاکتور.</li>
</ol>
""",
    )
)

SECTIONS.append(
    section(
        "editor",
        "ویرایشگر متن",
        "ادیتور اندازه متن رنگ تصویر",
        """
<ul class="compact">
<li>برگه‌های محصول و مقاله: بولد، ایتالیک، رنگ، اندازه px (۱۰–۹۶)، لیست، جدول، لینک، تصویر از رسانه، تغییر اندازه تصویر.</li>
<li>پس از تغییر رنگ/اندازه، روی متن انتخاب‌شده اعمال کنید.</li>
</ul>
""",
    )
)

SECTIONS.append(
    section(
        "faq",
        "سوالات رایج و عیب‌یابی",
        "خطا 500 صفحه اصلی symlink کش",
        """
<ul class="compact">
<li><strong>صفحه اصلی ۵۰۰:</strong> often <code>npm run build</code> و وجود <code>public/build/manifest.json</code>؛ ویجت کاروسل نیاز به کامپوننت Blade دارد.</li>
<li><strong>تصویر نمی‌آید:</strong> <code>php artisan storage:link</code> یا <code>baharfc:post-deploy</code>.</li>
<li><strong>پرداخت تست:</strong> حالت سندباکس درگاه + سفارش آزمایشی.</li>
<li><strong>کوپن کار نمی‌کند:</strong> حداقل سفارش، تاریخ انقضا، سقف استفاده، حروف کد.</li>
<li><strong>قیمت در سایت غلط:</strong> برای متغیر، قیمت تب واریانت را چک کنید نه فقط محصول پایه.</li>
<li><strong>تغییرات تنظیمات سایت دیده نمی‌شود:</strong> ذخیره + پاک‌سازی کش در صورت نیاز.</li>
</ul>
""",
    )
)

TOC_ITEMS = [
    ("intro", "مقدمه"),
    ("workflows", "سناریوهای گام‌به‌گام"),
    ("pricing", "مرجع قیمت‌ها"),
    ("dashboard", "داشبورد"),
    ("products", "محصولات"),
    ("categories", "دسته‌ها"),
    ("brands", "برندها"),
    ("excel", "اکسل"),
    ("shipping", "حمل و نقل"),
    ("coupons", "کوپن"),
    ("orders", "سفارش و پرداخت"),
    ("menus", "منوها"),
    ("contact-returns-reviews", "تماس و نظرات"),
    ("marketing", "بازاریابی و بلاگ"),
    ("widgets", "ویجت‌های پیج‌بیلدر"),
    ("seo", "SEO"),
    ("media", "رسانه"),
    ("traffic", "آمار بازدید"),
    ("shop-settings", "تنظیمات سایت"),
    ("sms-gateways", "پیامک و درگاه"),
    ("system", "بک‌آپ و خطا"),
    ("access", "کاربران و نقش‌ها"),
    ("storefront", "سمت مشتری"),
    ("editor", "ویرایشگر"),
    ("faq", "سوالات رایج"),
]

toc_html = "<nav class=\"toc\" aria-label=\"فهرست\"><h2>فهرست کامل</h2><ul>"
for sid, title in TOC_ITEMS:
    toc_html += f'<li><a href="#{sid}">{esc(title)}</a></li>'
toc_html += "</ul></nav>"

CSS = """
:root{--bg:#f4f4f5;--card:#fff;--accent:#7c3aed;--accent-soft:#ede9fe;--text:#18181b;--muted:#52525b;--border:#e4e4e7;--price:#0f766e}
*{box-sizing:border-box}
body{margin:0;font-family:ui-sans-serif,system-ui,Tahoma,sans-serif;background:var(--bg);color:var(--text);line-height:1.7;font-size:15px}
header{background:linear-gradient(135deg,#5b21b6,#7c3aed);color:#fff;padding:1.75rem 1.25rem 2rem}
header h1{margin:0 0 .35rem;font-size:1.55rem}
header p{margin:0;opacity:.92;font-size:.95rem}
.search-wrap{max-width:56rem;margin:-1.25rem auto 0;padding:0 1rem;position:relative;z-index:2}
.search-wrap input{width:100%;padding:.9rem 1rem;border:1px solid var(--border);border-radius:.75rem;font-size:1rem;box-shadow:0 8px 24px rgba(0,0,0,.08)}
.search-meta{max-width:56rem;margin:.5rem auto 0;padding:0 1rem;font-size:.85rem;color:var(--muted)}
main{max-width:56rem;margin:1.25rem auto 3rem;padding:0 1rem}
nav.toc{background:var(--card);border:1px solid var(--border);border-radius:.75rem;padding:1rem 1.25rem;margin-bottom:1.25rem}
nav.toc h2{margin:0 0 .75rem;font-size:1rem}
nav.toc ul{margin:0;padding:0;list-style:none;columns:2;gap:1rem}
@media(max-width:720px){nav.toc ul{columns:1}}
nav.toc a{display:block;padding:.15rem 0;color:var(--accent);text-decoration:none;font-size:.88rem}
section.guide{background:var(--card);border:1px solid var(--border);border-radius:.75rem;padding:1.25rem 1.4rem;margin-bottom:1rem}
section.guide.hidden{display:none}
section.guide h2{margin:0 0 .85rem;font-size:1.2rem;color:var(--accent);border-bottom:1px solid var(--border);padding-bottom:.5rem}
section.guide h3{margin:1.1rem 0 .45rem;font-size:1.02rem}
.path{font-size:.8rem;color:var(--muted);direction:ltr;text-align:left;background:#fafafa;padding:.3rem .55rem;border-radius:.35rem;display:inline-block;margin:.25rem 0}
table.fields{width:100%;border-collapse:collapse;font-size:.86rem;margin:.65rem 0}
table.fields th,table.fields td{border:1px solid var(--border);padding:.45rem .55rem;text-align:right;vertical-align:top}
table.fields th{background:var(--accent-soft)}
table.fields code{font-size:.78rem;background:#f4f4f5;padding:.1rem .25rem;border-radius:3px}
ul.compact,ol.steps{margin:.4rem 0;padding-right:1.35rem}
p.note{font-size:.9rem;background:#fffbeb;border:1px solid #fde68a;border-radius:.5rem;padding:.55rem .75rem}
.formula-inline{font-family:ui-monospace,monospace;color:var(--price)}
mark.hit{background:#fef08a;padding:0 .1em;border-radius:2px}
.admin-links,.store-links{display:flex;flex-wrap:wrap;align-items:center;gap:.45rem .55rem;margin:0 0 1rem;padding:.65rem .75rem;border-radius:.5rem;font-size:.88rem}
.admin-links{background:#f5f3ff;border:1px solid #ddd6fe}
.store-links{background:#ecfdf5;border:1px solid #a7f3d0}
.admin-links-label{color:var(--muted);font-size:.82rem;margin-left:.25rem}
a.admin-open,a.store-open{display:inline-block;padding:.35rem .7rem;border-radius:.4rem;text-decoration:none;font-weight:600;font-size:.82rem}
a.admin-open{background:var(--accent);color:#fff}
a.admin-open:hover{filter:brightness(1.08)}
a.store-open{background:var(--price);color:#fff}
a.store-open:hover{filter:brightness(1.08)}
footer{text-align:center;color:var(--muted);font-size:.8rem;padding:2rem 1rem}
"""

JS = """
(() => {
  const input = document.getElementById('q')
  const meta = document.getElementById('meta')
  const sections = [...document.querySelectorAll('[data-guide]')]
  const originals = new Map(sections.map(el => [el, el.innerHTML]))
  const normalize = s => s.replace(/\\u200c/g,'').replace(/ي/g,'ی').replace(/ك/g,'ک').toLowerCase().trim()
  const clear = el => { el.innerHTML = originals.get(el) }
  const highlight = (el, terms) => {
    clear(el)
    let html = el.innerHTML
    terms.forEach(t => {
      if (t.length < 2) return
      const re = new RegExp('(' + t.replace(/[.*+?^${}()|[\\]\\\\]/g,'\\\\$&') + ')','gi')
      html = html.replace(re,'<mark class="hit">$1</mark>')
    })
    el.innerHTML = html
  }
  const score = (el, terms) => {
    const hay = normalize((el.dataset.keywords||'')+' '+el.textContent)
    return terms.reduce((n,t) => hay.includes(t) ? n+1 : n, 0)
  }
  const filter = () => {
    const terms = normalize(input.value) ? normalize(input.value).split(/\\s+/).filter(Boolean) : []
    let vis = 0
    sections.forEach(el => {
      clear(el)
      if (!terms.length) { el.classList.remove('hidden'); vis++; return }
      if (score(el, terms) > 0) { el.classList.remove('hidden'); highlight(el, terms); vis++ }
      else el.classList.add('hidden')
    })
    meta.textContent = !terms.length ? `${sections.length} بخش — جستجو روی عنوان، فیلد و توضیح`
      : vis ? `${vis} بخش مرتبط` : 'نتیجه‌ای نیست — عبارت دیگر امتحان کنید'
  }
  input.addEventListener('input', filter)
  filter()
})()
"""

HTML = f"""<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>راهنمای جامع کار با فروشگاه بهار — آموزش کامل ادمین</title>
<style>{CSS}</style>
</head>
<body>
<header>
<h1>راهنمای جامع کار با فروشگاه بهار</h1>
<p>آموزش کامل پنل مدیریت، توضیح تک‌تک فیلدها، قیمت‌گذاری و مسیر مشتری — قابل جستجو</p>
</header>
<div class="search-wrap"><input id="q" type="search" placeholder="جستجو: نام فیلد، منو، قیمت، کوپن، پیامک، پیج‌بیلدر…" autocomplete="off"></div>
<p class="search-meta" id="meta"></p>
<main>
{toc_html}
{"".join(SECTIONS)}
</main>
<footer>فروشگاه بهار — نسخهٔ راهنمای توسعه‌یافته — برای به‌روزرسانی: <code>python3 scripts/build-admin-training-html.py</code></footer>
<script>{JS}</script>
</body>
</html>
"""

def main() -> None:
    OUT.parent.mkdir(parents=True, exist_ok=True)
    OUT.write_text(HTML, encoding="utf-8")
    print(f"Wrote {OUT} ({len(HTML):,} bytes)")


if __name__ == "__main__":
    main()