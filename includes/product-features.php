<?php

if (!defined('ABSPATH')) {
    exit;
}


// ۱. اکشن: نمایش گارانتی زیر دکمه افزودن به سبد خرید
function techzone_show_guarantee()
{
    echo '<div style="margin-top: 15px; padding: 10px; background-color: #e8f5e9; border: 1px solid #4caf50; border-radius: 6px; color: #2e7d32; font-weight: bold;">
        گارانتی 18 ماهه اصالت کالا ویژه تک زون
    </div>';
}
add_action('woocommerce_after_add_to_cart_button', 'techzone_show_guarantee');

// ۲. فیلتر: تغییر متن دکمه افزودن به سبد خرید
function techzone_custom_cart_button_text($text)
{
    return 'خرید فوری این کالا';
}
add_filter('woocommerce_product_single_add_to_cart_text', 'techzone_custom_cart_button_text');


// پیام ارسال سریع قبل از توضیح کوتاه (کاملاً پویا و متصل به پنل تنظیمات)
function techzone_fast_shipping_badge()
{
    global $product;

    // بررسی می‌کنیم که آبجکت محصول وجود داشته باشد
    if (! $product) {
        return;
    }

    // ۱. بررسی وضعیت فعال بودن قابلیت از پنل تنظیمات
    $is_enabled = get_option('techzone_enable_fast_shipping', 'yes');

    // ۲. اگر مدیر در پنل تیک را برداشته بود، بلافاصله از تابع خارج شو
    if ($is_enabled !== 'yes') {
        return;
    }

    // ۳. خواندن حداقل قیمت از دیتابیس (اگر تنظیم نشده بود، پیش‌فرض ۱۰ میلیون)
    $min_price = get_option('techzone_fast_shipping_threshold', 15000000);

    // ۴. قیمت محصول را می‌گیریم
    $price = (float) $product->get_price();

    // ۵. مقایسه قیمت محصول با تنظیمات پویا
    if ($price >= $min_price) {
        // سه رقم سه رقم جدا کردن عدد برای نمایش زیبا (مثلاً ۲۰,۰۰۰,۰۰۰)
        $formatted_price = number_format($min_price);

        echo '<div style="margin: 10px 0; padding: 8px 12px; background: #fff3cd; border: 1px solid #ffeeba; border-radius: 6px; color: #856404; font-size: 13px; font-weight: bold;">
                🚀 ارسال فوق‌سریع برای سفارش‌های بالای ' . esc_html($formatted_price) . ' تومان تک‌زون
              </div>';
    }
}

add_action(
    'woocommerce_single_product_summary',
    'techzone_fast_shipping_badge',
    15
);


// ۱. ثبت تب جدید در صفحه محصول
function techzone_add_custom_product_tab($tabs)
{
    $tabs['techzone_warranty_tab'] = array(
        'title'    => 'گارانتی و خدمات تک‌زون', // نام تب
        'priority' => 50,                         // اولویت تب نسبت به توضیحات و نظرات
        'callback' => 'techzone_warranty_tab_content' // تابعی که محتوا را چاپ می‌کند
    );
    return $tabs;
}
add_filter('woocommerce_product_tabs', 'techzone_add_custom_product_tab');

// ۲. تابعی که محتوای داخل تب را نمایش می‌دهد
function techzone_warranty_tab_content()
{
    global $product;

    if (! $product) {
        return;
    }

    // گرفتن دیتای اختصاصی این محصول از جدول دیتابیس
    $warranty = get_post_meta($product->get_id(), '_techzone_warranty_text', true);

    echo '<h3>شرایط ضمانت و خدمات پس از فروش</h3>';

    // شرط: اگر برای این محصول گارانتی دستی تعریف شده بود همون رو نشون بده
    if (! empty($warranty)) {
        echo '<p style="color: #0073aa; font-weight: bold; font-size: 15px;">🛡️ ' . esc_html($warranty) . '</p>';
    } else {
        // متن پیش‌فرض برای محصولاتی که فیلدشون خالیه
        echo '<p>این کالا شامل ۷ روز ضمانت بازگشت وجه و گارانتی اصالت تک‌زون می‌باشد.</p>';
    }
}


// ۱. نمایش اینپوت اختصاصی در پنل ویرایش محصول
function techzone_add_warranty_custom_field()
{
    woocommerce_wp_text_input(array(
        'id'          => '_techzone_warranty_text',
        'label'       => 'مدت و شرایط گارانتی:',
        'placeholder' => 'مثال: ۱۸ ماه گارانتی شرکتی مدیاپردازش',
        'desc_tip'    => true,
        'description' => 'متن گارانتی که در تب اختصاصی محصول نمایش داده می‌شود.',
    ));
}
add_action('woocommerce_product_options_general_product_data', 'techzone_add_warranty_custom_field');

// ۲. ذخیره مقدار وارد شده در دیتابیس وردپرس موقع ذخیره محصول
function techzone_save_warranty_custom_field($post_id)
{
    // بررسی دسترسی: فقط کسی که اجازه ویرایش این محصول رو داره بتونه تغییر بده
    if (! current_user_can('edit_post', $post_id)) {
        return;
    }

    if (isset($_POST['_techzone_warranty_text'])) {
        // حذف اسلش‌های خودکار وردپرس و سپس ایمن‌سازی متن
        $warranty_value = sanitize_text_field(wp_unslash($_POST['_techzone_warranty_text']));

        // اگر متنی وارد شده بود ذخیره کن، اگر خالی شده بود از دیتابیس حذفش کن
        if (! empty($warranty_value)) {
            update_post_meta($post_id, '_techzone_warranty_text', $warranty_value);
        } else {
            delete_post_meta($post_id, '_techzone_warranty_text');
        }
    }
}
add_action('woocommerce_process_product_meta', 'techzone_save_warranty_custom_field');


// ۸. ذخیره گارانتی در جزئیات سفارش (Order Item Meta) هنگام تسویه‌حساب
function techzone_add_warranty_to_order_items($item, $cart_item_key, $values, $order)
{
    // دریافت آیدی محصولی که در این ردیف سفارش قرار دارد
    $product_id = $item->get_product_id();

    // خواندن متن گارانتی ذخیره‌شده برای این محصول
    $warranty = get_post_meta($product_id, '_techzone_warranty_text', true);

    // اگر گارانتی خالی نبود، آن را به عنوان متادیتا به آیتم سفارش اضافه کن
    if (! empty($warranty)) {
        // نام نمایشی فیلد در فاکتور و پنل سفارش، و مقدار آن
        $item->add_meta_data('گارانتی کالا', $warranty, true);
    }
}
add_action('woocommerce_checkout_create_order_line_item', 'techzone_add_warranty_to_order_items', 10, 4);


function techzone_show_product_features()
{
    // ۱. دسترسی به محصولی که کاربر الان در صفحه‌شه
    global $product;
    if (!$product) {
        return;
    }

    // ۲. لیست مزایای ثابت
    $features = [
        [
            'title' => 'گارانتی معتبر',
            'desc'  => '۱۸ ماهه شرکتی و اصالت کالا',
            'color' => '#16a34a',
        ],
        [
            'title' => 'روش ارسال',
            'desc'  => 'پست پیشتاز ویژه تک‌زون',
            'color' => '#0284c7',
        ],
        [
            'title' => 'ضمانت رضایت',
            'desc'  => '۷ روز مهلت تست و بازگشت وجه',
            'color' => '#ea580c',
        ],
    ];

    // ۳. شرط داینامیک: فقط در صورتی که قابلیت فعال باشد و قیمت محصول به سقف برسد
    $is_shipping_enabled = get_option('techzone_enable_fast_shipping', 'yes');
    $vip_threshold       = (float) get_option('techzone_fast_shipping_threshold', 15000000);

    if ($is_shipping_enabled === 'yes' && (float) $product->get_price() >= $vip_threshold) {
        $features[] = [
            'title' => 'خدمات VIP',
            'desc'  => 'ارسال رایگان + تست سلامت پیش از تحویل',
            'color' => '#9333ea',
        ];
    }

    // ۴. نمایش در خروجی
    echo '<div style="margin-top: 15px; padding: 12px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">';
    echo '<strong style="color: #1e293b; display: block; margin-bottom: 10px; font-size: 14px;">مزایای خرید از تک‌زون:</strong>';
    echo '<ul style="margin: 0; padding-right: 20px; font-size: 13px; line-height: 2.2;">';

    foreach ($features as $item) {
        echo '<li>';
        echo '<strong style="color: ' . esc_attr($item['color']) . ';">' . esc_html($item['title']) . ': </strong>';
        echo '<span style="color: #475569;">' . esc_html($item['desc']) . '</span>';
        echo '</li>';
    }

    echo '</ul>';
    echo '</div>';
}

add_action('woocommerce_after_add_to_cart_form', 'techzone_show_product_features');
