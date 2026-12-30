<?php

/**
 * TechZone Admin Settings
 * تنظیمات اختصاصی افزونه در پیشخوان وردپرس
 */

if (!defined('ABSPATH')) {
    exit;
}

// الف) افزودن منوی مستقل اختصاصی به سایدبار اصلی پیشخوان وردپرس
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

// ب) ثبت رسمی کلیدهای تنظیمات در سیستم هسته وردپرس (Settings API)
add_action('admin_init', 'techzone_register_custom_settings');
function techzone_register_custom_settings()
{
    register_setting(
        'techzone_settings_group',
        'techzone_fast_shipping_threshold',
        [
            'type'              => 'integer',
            'sanitize_callback' => 'absint',
            'default'           => 15000000,
        ]
    );

    register_setting(
        'techzone_settings_group',
        'techzone_enable_fast_shipping',
        [
            'type'              => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default'           => 'yes',
        ]
    );
}

// ج) رندر و چاپ ظاهر صفحه فرم تنظیمات
function techzone_render_settings_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $current_threshold = get_option('techzone_fast_shipping_threshold', 15000000);
    $is_enabled        = get_option('techzone_enable_fast_shipping', 'yes');
?>
    <div class="wrap" style="direction: rtl; font-family: tahoma, sans-serif;">
        <h1 style="margin-bottom: 20px;">⚙️ تنظیمات اختصاصی افزونه تک‌زون</h1>

        <form method="post" action="options.php">
            <?php
            settings_fields('techzone_settings_group');
            do_settings_sections('techzone_settings_group');
            ?>

            <table class="form-table" role="presentation" style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <tr>
                    <th scope="row">
                        <label for="techzone_enable_fast_shipping">فعال‌سازی بج ارسال سریع</label>
                    </th>
                    <td>
                        <input
                            type="hidden"
                            name="techzone_enable_fast_shipping"
                            value="no">
                        <input
                            type="checkbox"
                            id="techzone_enable_fast_shipping"
                            name="techzone_enable_fast_shipping"
                            value="yes"
                            <?php checked('yes', $is_enabled); ?>>
                        <span class="description">آیا بج ارسال سریع در صفحه محصولات و سبد خرید نمایش داده شود؟</span>
                    </td>
                </tr>

                <tr>
                    <th scope="row">
                        <label for="techzone_fast_shipping_threshold">حداقل مبلغ برای ارسال سریع (تومان)</label>
                    </th>
                    <td>
                        <input
                            type="number"
                            id="techzone_fast_shipping_threshold"
                            name="techzone_fast_shipping_threshold"
                            value="<?php echo esc_attr($current_threshold); ?>"
                            class="regular-text"
                            step="500000"
                            min="0">
                        <p class="description">محصولاتی که قیمت آن‌ها برابر یا بیشتر از این رقم باشد، نشان ارسال سریع دریافت می‌کنند.</p>
                    </td>
                </tr>
            </table>

            <?php submit_button('ذخیره تغییرات تک‌زون'); ?>
        </form>
    </div>
<?php
}
