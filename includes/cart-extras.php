<?php

if (!defined('ABSPATH')) {
    exit;
}



// ۱. نمایش فیلد یادداشت سفارشی محصول قبل از دکمه افزودن به سبد خرید
function techzone_add_custom_gift_note_field()
{
    echo '<div style="margin-top: 15px; margin-bottom: 15px; padding: 12px; background: #fff; border: 1px dashed #cbd5e1; border-radius: 6px;">';
    echo '<label for="techzone_gift_note" style="display: block; margin-bottom: 6px; font-weight: bold; font-size: 13px; color: #334155;">';
    echo esc_html('یادداشت دلخواه برای بسته‌بندی یا هدیه (اختیاری):');
    echo '</label>';
    echo '<input type="text" id="techzone_gift_note" name="techzone_gift_note" placeholder="مثلاً: تولدت مبارک یا با بسته‌بندی کادویی..." style="width: 100%; padding: 8px 10px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 13px;" maxlength="100">';
    echo '</div>';
}
add_action('woocommerce_before_add_to_cart_button', 'techzone_add_custom_gift_note_field');

// ۲. دریافت امن ورودی از فرم و ذخیره در داده‌های آیتم سبد خرید (Cart Item Data)
function techzone_save_gift_note_to_cart_item($cart_item_data, $product_id)
{
    // بررسی می‌کنیم آیا فیلد ما در اطلاعات ارسال‌شده (POST) وجود داره و خالی نیست یا نه
    if (isset($_POST['techzone_gift_note']) && !empty(trim($_POST['techzone_gift_note']))) {

        // نکته امنیتی مهم: پاک‌سازی رشته با تابع استاندارد وردپرس
        $clean_note = sanitize_text_field($_POST['techzone_gift_note']);

        // ذخیره مقدار پاک‌سازی شده داخل متادیتا سبد خرید
        $cart_item_data['techzone_gift_note'] = $clean_note;
    }

    return $cart_item_data;
}
add_filter('woocommerce_add_cart_item_data', 'techzone_save_gift_note_to_cart_item', 10, 2);

// نمایش یادداشت در سبد خرید و صفحه تسویه
function techzone_display_gift_note_in_cart($item_data, $cart_item)
{
    if (isset($cart_item['techzone_gift_note'])) {
        $item_data[] = [
            'key'     => 'یادداشت هدیه / بسته‌بندی',
            'value'   => esc_html($cart_item['techzone_gift_note']),
            'display' => '',
        ];
    }

    return $item_data;
}
add_filter('woocommerce_get_item_data', 'techzone_display_gift_note_in_cart', 10, 2);


// ذخیره یادداشت در اطلاعات دائمی سفارش (Order Item Meta)
function techzone_save_gift_note_to_order_item($item, $cart_item_key, $values, $order)
{
    if (isset($values['techzone_gift_note'])) {
        $item->add_meta_data('یادداشت هدیه / بسته‌بندی', $values['techzone_gift_note'], true);
    }
}
add_action('woocommerce_checkout_create_order_line_item', 'techzone_save_gift_note_to_order_item', 10, 4);
