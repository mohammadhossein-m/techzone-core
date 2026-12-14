<?php

/**
 * Plugin Name: TechZone Core Features
 * Description: قابلیت های فنی و سفارشی اختصاصی فروشگاه تک زون
 * Version: 1.0.0
 * Author: Mohammad Hossein
 */

// جلوگیری از دسترسی مستقیم امنیتی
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


// پیام ارسال سریع قبل از توضیح کوتاه
function techzone_fast_shipping_badge()
{
    global $product;

    // بررسی می‌کنیم که آبجکت محصول وجود داشته باشد
    if (! $product) {
        return;
    }

    // قیمت محصول را می‌گیریم
    $price = $product->get_price();

    // شرط: فقط اگر قیمت بیشتر از ۱۰ میلیون تومان (۱۰۰,۰۰۰,۰۰۰ ریال یا ۱۰,۰۰۰,۰۰۰ تومان بسته به واحد سایتت) بود
    if ($price >= 10000000) {
        echo '<div style="margin: 10px 0; padding: 8px 12px; background: #fff3cd; border: 1px solid #ffeeba; border-radius: 6px; color: #856404; font-size: 13px; font-weight: bold;">
                🚀 ارسال فوق‌سریع برای سفارش‌های بالای ۱۰ میلیون تک‌زون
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
    // چک می‌کنیم اگر مقداری ارسال شده بود، تمیزش کن (Sanitize) و ذخیره کن
    if (isset($_POST['_techzone_warranty_text'])) {
        $warranty_value = sanitize_text_field($_POST['_techzone_warranty_text']);
        update_post_meta($post_id, '_techzone_warranty_text', $warranty_value);
    }
}
add_action('woocommerce_process_product_meta', 'techzone_save_warranty_custom_field');
