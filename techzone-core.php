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


// پیام ارسال سریع قبل از توضیح کوتاه (کاملاً پویا و متصل به پنل تنظیمات)
function techzone_fast_shipping_badge()
{
    global $product;

    // بررسی می‌کنیم که آبجکت محصول وجود داشته باشد
    if (! $product) {
        return;
    }

    // ۱. بررسی وضعیت فعال بودن قابلیت از پنل تنظیمات
    $is_enabled = get_option('techzone_fast_shipping_enable', 1);

    // ۲. اگر مدیر در پنل تیک را برداشته بود، بلافاصله از تابع خارج شو
    if (! $is_enabled) {
        return;
    }

    // ۳. خواندن حداقل قیمت از دیتابیس (اگر تنظیم نشده بود، پیش‌فرض ۱۰ میلیون)
    $min_price = get_option('techzone_fast_shipping_min_price', 10000000);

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



// ۹. ایجاد منوی تنظیمات اختصاصی تک‌زون در پیشخوان وردپرس
add_action('admin_menu', 'techzone_register_settings_menu');

function techzone_register_settings_menu()
{
    add_menu_page(
        'تنظیمات تک‌زون',
        'تنظیمات تک‌زون',
        'manage_options',
        'techzone-settings',
        'techzone_render_settings_page',
        'dashicons-admin-generic',
        58
    );
}

// ثبت فیلد تنظیمات در دیتابیس وردپرس (Settings API)
add_action('admin_init', 'techzone_register_custom_settings');

function techzone_register_custom_settings()
{
    // ۱. ثبت فیلد کف قیمت ارسال سریع (عددی)
    register_setting(
        'techzone_settings_group',             // گروه تنظیمات
        'techzone_fast_shipping_min_price',   // نام کلید در جدول wp_options
        array(
            'type'              => 'integer',
            'sanitize_callback' => 'absint',   // امنیت: فقط عدد صحیح مثبت بپذیرد
            'default'           => 10000000,   // مقدار پیش‌فرض: ۱۰ میلیون تومان
        )
    );

    // ۲. ثبت فیلد وضعیت روشن/خاموش بودن ارسال سریع (بولیَن - بله/خیر)
    register_setting(
        'techzone_settings_group',             // در همان گروه تنظیمات ذخیره می‌شود
        'techzone_fast_shipping_enable',      // نام کلید وضعیت در دیتابیس
        array(
            'type'              => 'boolean',
            'sanitize_callback' => 'rest_sanitize_boolean', // امنیت: تبدیل ورودی به true یا false استاندارد
            'default'           => 1,                       // مقدار پیش‌فرض: روشن (فعال)
        )
    );
}


// نمایش محتوای صفحه و فرم تنظیمات
function techzone_render_settings_page()
{
    // دریافت مقدار فعلی از دیتابیس (اگر نبود، مقدار پیش‌فرض ۱۰ میلیون)
    $current_min_price = get_option('techzone_fast_shipping_min_price', 10000000);
?>
    <div class="wrap">
        <h1>تنظیمات اختصاصی فروشگاه تک‌زون</h1>
        <p>پیکربندی قوانین خودکار فروشگاه و ارسال سفارش‌ها</p>

        <!-- پیام موفقیت‌آمیز بودن ذخیره توسط وردپرس -->
        <?php settings_errors(); ?>

        <form method="post" action="options.php">
            <?php
            // تولید فیلدهای امنیتی مخفی (Nonces) و گروه تنظیمات به صورت خودکار توسط وردپرس
            settings_fields('techzone_settings_group');
            ?>

            <table class="form-table" role="presentation">
                <tbody>
                    <tr>
                        <th scope="row">
                            <label for="techzone_fast_shipping_min_price">حداقل مبلغ برای ارسال سریع (تومان)</label>
                        </th>
                        <td>
                            <input
                                name="techzone_fast_shipping_min_price"
                                type="number"
                                id="techzone_fast_shipping_min_price"
                                value="<?php echo esc_attr($current_min_price); ?>"
                                class="regular-text"
                                step="100000" />
                            <p class="description">محصولاتی که قیمت آن‌ها برابر یا بیشتر از این مقدار باشد، نشان «ارسال سریع» را دریافت می‌کنند.</p>
                        </td>
                    </tr>
                    <!-- ردیف چک‌باکس فعال/غیرفعال‌سازی ارسال سریع -->
                    <tr>
                        <th scope="row">
                            <label for="techzone_fast_shipping_enable">وضعیت سرویس ارسال سریع</label>
                        </th>
                        <td>
                            <?php
                            // دریافت وضعیت فعلی از دیتابیس (پیش‌فرض 1 یعنی فعال)
                            $is_enabled = get_option('techzone_fast_shipping_enable', 1);
                            ?>
                            <label>
                                <input
                                    type="checkbox"
                                    id="techzone_fast_shipping_enable"
                                    name="techzone_fast_shipping_enable"
                                    value="1"
                                    <?php checked(1, $is_enabled); // اگر در دیتابیس 1 بود تیک بزن 
                                    ?> />
                                فعال‌سازی نمایش نشان و پیام ارسال سریع در سایت
                            </label>
                            <p class="description">با برداشتن این تیک، بدون حذف تنظیمات قیمت، نمایش این قابلیت موقتاً خاموش می‌شود.</p>
                        </td>
                    </tr>

                </tbody>
            </table>

            <?php
            // دکمه استاندارد ذخیره وردپرس
            submit_button('ذخیره تنظیمات');
            ?>
        </form>
    </div>
<?php
}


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

    // ۳. شرط داینامیک: اگر قیمت محصول بالای ۱۰ میلیون تومان (۱۰۰۰۰۰۰۰) بود
    if ((float) $product->get_price() >= 10000000) {
        // با دستور [] به انتهای آرایه یک عضو جدید اضافه می‌کنیم (Push)
        $features[] = [
            'title' => 'خدمات VIP',
            'desc'  => 'ارسال رایگان + تست سلامت پیش از تحویل',
            'color' => '#9333ea', // رنگ بنفش ویژه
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
