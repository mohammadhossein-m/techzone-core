<?php

/**
 * سیستم پست‌تایپ اختصاصی بررسی‌های تخصصی، متاباکس، تب محصول و لایک ایجکس
 *
 * @package TechZone_Core
 */

if (!defined('ABSPATH')) {
    exit;
}

// -------------------------------------------------------------
// بخش پست‌تایپ اختصاصی (CPT): نقد و بررسی تخصصی محصولات
// -------------------------------------------------------------

// ثبت پست‌تایپ اختصاصی: بررسی تخصصی محصولات
function techzone_register_review_cpt()
{
    $labels = [
        'name'               => 'بررسی‌های تخصصی',
        'singular_name'      => 'بررسی تخصصی',
        'menu_name'          => 'بررسی‌های تخصصی',
        'add_new'            => 'افزودن بررسی جدید',
        'add_new_item'       => 'افزودن بررسی تخصصی جدید',
        'edit_item'          => 'ویرایش بررسی تخصصی',
        'new_item'           => 'بررسی جدید',
        'view_item'          => 'مشاهده بررسی',
        'search_items'       => 'جستجوی بررسی‌ها',
        'not_found'          => 'هیچ بررسی‌ای پیدا نشد',
        'not_found_in_trash' => 'هیچ بررسی‌ای در زباله‌دان پیدا نشد',
    ];

    $args = [
        'labels'             => $labels,
        'public'             => true,
        'has_archive'        => true,
        'menu_icon'          => 'dashicons-welcome-write-blog',
        'supports'           => ['title', 'editor', 'thumbnail', 'excerpt'],
        'show_in_rest'       => true, // برای فعال شدن ادیتور گوتنبرگ
    ];

    register_post_type('techzone_review', $args);
}
add_action('init', 'techzone_register_review_cpt');


// ==========================================
// ۱. ساخت و نمایش متاباکس انتخاب محصول
// ==========================================

// الف) به وردپرس می‌گیم این باکس رو به صفحه CPT ما اضافه کن
function techzone_add_review_product_metabox()
{
    add_meta_box(
        'techzone_review_product_box',         // شناسه یکتای باکس (ID)
        'محصول مرتبط با این بررسی',             // تایتل و عنوان باکس
        'techzone_render_review_product_box',  // نام تابعی که محتوای داخل باکس رو رسم می‌کنه
        'techzone_review',                     // روی چه پستی نمایش داده بشه؟ (همین CPT بررسی‌ها)
        'side',                                // کجا نمایش داده بشه؟ (side یعنی سایدبار سمت راست/چپ، مثل تصویر شاخص)
        'default'                              // اولویت نمایش
    );
}
// این اکشن مخصوص اضافه کردن باکس به صفحات ویرایش در مدیریت وردپرسه
add_action('add_meta_boxes', 'techzone_add_review_product_metabox');


// ب) تابعی که داخل باکس رو می‌سازه (فرم HTML و لیست محصولات)
function techzone_render_review_product_box($post)
{
    // ۱. بررسی امنیتی: ایجاد یک توکن نانس تا جلوی ارسال‌های مخرب گرفته بشه
    wp_nonce_field('techzone_save_review_product', 'techzone_review_nonce');

    // ۲. خواندن مقدار قبلاً ذخیره شده (اگر این پست قبلاً ذخیره شده باشه)
    $selected_product_id = get_post_meta($post->ID, '_techzone_related_product_id', true);

    // ۳. گرفتن لیست تمام محصولات منتشر شده از ووکامرس با یک کوئری ساده
    $products = wc_get_products([
        'status' => 'publish',
        'limit'  => -1, // تمام محصولات
    ]);

    echo '<label for="techzone_related_product_id" style="display:block; margin-bottom:8px; font-weight:bold;">انتخاب محصول:</label>';
    echo '<select name="techzone_related_product_id" id="techzone_related_product_id" style="width:100%; padding:6px;">';
    echo '<option value="">-- لطفاً یک محصول انتخاب کنید --</option>';

    // ۴. چرخیدن روی محصولات و ساخت گزینه‌های دراپ‌داون (Loop)
    foreach ($products as $product) {
        $product_id   = $product->get_id();
        $product_name = $product->get_name();

        // تابع selected مال وردپرسه: اگر این محصول قبلاً انتخاب شده بود، صفت selected رو اضافه می‌کنه
        $is_selected = selected($selected_product_id, $product_id, false);

        echo '<option value="' . esc_attr($product_id) . '" ' . $is_selected . '>';
        echo esc_html($product_name);
        echo '</option>';
    }

    echo '</select>';
}


// ==========================================
// ۲. ذخیره کردن محصول انتخاب‌شده در دیتابیس
// ==========================================
function techzone_save_review_product_meta($post_id)
{
    // ۱. بررسی امنیتی نانس: اگر نانس فرستاده نشده بود یا نامعتبر بود، کاری نکن
    if (!isset($_POST['techzone_review_nonce']) || !wp_verify_nonce($_POST['techzone_review_nonce'], 'techzone_save_review_product')) {
        return;
    }

    // ۲. جلوگیری از ذخیره در هنگام ذخیره خودکار (Autosave) وردپرس
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }

    // ۳. بررسی دسترسی کاربر: آیا کاربر فعلی اجازه ویرایش این پست رو داره؟
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }

    // ۴. دریافت داده، پاک‌سازی و ذخیره
    if (isset($_POST['techzone_related_product_id'])) {
        // چون ID محصول عدد صحیحه، با absint کاملاً امن و عدد مثبتش می‌کنیم
        $product_id = absint($_POST['techzone_related_product_id']);

        if ($product_id > 0) {
            update_post_meta($post_id, '_techzone_related_product_id', $product_id);
        } else {
            // اگر کاربر گزینه "لطفاً انتخاب کنید" رو زد، ارتباط قبلی پاک بشه
            delete_post_meta($post_id, '_techzone_related_product_id');
        }
    }
}
// این اکشن وردپرس هر بار که پستی ذخیره یا منتشر میشه اجرا میشه
add_action('save_post_techzone_review', 'techzone_save_review_product_meta');


// ==========================================
// ۳. اضافه کردن زبانه «بررسی تخصصی» به صفحه محصول
// ==========================================

// الف) اضافه کردن زبانه به لیست تب‌های ووکامرس
function techzone_add_review_tab($tabs)
{
    global $product;

    if (!$product) {
        return $tabs;
    }

    $product_id = $product->get_id();

    // جستجو در دیتابیس: آیا بررسی تخصصی متصل به این محصول داریم؟
    $review_query = new WP_Query([
        'post_type'      => 'techzone_review',
        'posts_per_page' => 1,
        'post_status'    => 'publish',
        'meta_query'     => [
            [
                'key'     => '_techzone_related_product_id',
                'value'   => $product_id,
                'compare' => '=',
            ],
        ],
    ]);

    // اگر بررسی تخصصی پیدا شد، تب جدید رو تعریف کن
    if ($review_query->have_posts()) {
        $tabs['techzone_custom_review'] = [
            'title'    => 'بررسی تخصصی',
            'priority' => 25, // اولویت نمایش: مثلا بعد از توضیحات (۱۰) و قبل از نظرات (۳۰)
            'callback' => 'techzone_render_review_tab_content',
        ];
    }

    // ریست کردن کوئری برای جلوگیری از تداخل در بقیه صفحه
    wp_reset_postdata();

    return $tabs;
}
add_filter('woocommerce_product_tabs', 'techzone_add_review_tab');


// ب) کشیدن و چاپ محتوای بررسی داخل زبانه
function techzone_render_review_tab_content()
{
    global $product;

    if (!$product) {
        return;
    }

    $product_id = $product->get_id();

    // دوباره همان پست بررسی متصل را می‌خوانیم
    $review_query = new WP_Query([
        'post_type'      => 'techzone_review',
        'posts_per_page' => 1,
        'post_status'    => 'publish',
        'meta_query'     => [
            [
                'key'     => '_techzone_related_product_id',
                'value'   => $product_id,
                'compare' => '=',
            ],
        ],
    ]);

    if ($review_query->have_posts()) {
        while ($review_query->have_posts()) {
            $review_query->the_post();

            $review_id = get_the_ID();
            // تعداد لایک‌های فعلی رو از جدول postmeta می‌خونیم؛ اگه هنوز ثبتی نباشه 0 می‌ذاریم
            $likes_count = (int) get_post_meta($review_id, '_techzone_review_likes', true);

            echo '<div class="techzone-product-review-content" style="line-height: 1.8; font-size: 15px;">';
            echo '<h3 style="margin-bottom: 15px;">' . esc_html(get_the_title()) . '</h3>';
            the_content();

            // --- بخش دکمه تعاملی لایک ---
            // ۱. بررسی وضعیت لایک کاربر از دیتابیس اختصاصی
            $has_liked = techzone_has_user_liked_review($review_id);
            $disabled_attr = $has_liked ? 'disabled' : '';
            $liked_text = $has_liked ? 'شما قبلاً این بررسی را پسندیده‌اید' : '👍 بله، مفید بود';

            echo '<div class="techzone-review-feedback" style="margin-top: 25px; padding-top: 15px; border-top: 1px dashed #ddd;">';
            echo '<p style="margin-bottom: 8px; font-weight: bold;">آیا این بررسی برای شما مفید بود؟</p>';
            echo '<button type="button" class="techzone-like-btn button" data-review-id="' . esc_attr($review_id) . '" ' . $disabled_attr . ' style="cursor: pointer;">';
            echo '<span class="like-btn-text">' . esc_html($liked_text) . '</span> (<span class="like-count">' . esc_html($likes_count) . '</span>)';
            echo '</button>';
            echo '<span class="techzone-like-message" style="margin-right: 10px; font-size: 13px; color: #2e7d32;"></span>';
            echo '</div>';
            // ---------------------------

            echo '</div>';
        }
        wp_reset_postdata();
    }
}


// --- ثبت اکشن‌های ای‌جکس برای کاربران لاگین و مهمان ---
add_action('wp_ajax_techzone_like_review', 'techzone_handle_review_like_ajax');
add_action('wp_ajax_nopriv_techzone_like_review', 'techzone_handle_review_like_ajax');

function techzone_handle_review_like_ajax()
{
    // ۱. بررسی امنیتی Nonce
    check_ajax_referer('techzone_like_nonce_action', 'security');

    // ۲. گرفتن و تمیزکاری شناسه بررسی
    $review_id = isset($_POST['review_id']) ? absint($_POST['review_id']) : 0;

    // بررسی اینکه آیا آیدی معتبره و واقعاً پست‌تایپ نقد و بررسیه؟
    if (! $review_id || get_post_type($review_id) !== 'techzone_review') {
        wp_send_json_error([
            'message' => 'شناسه بررسی نامعتبر است.',
        ]);
    }

    // ۳. دریافت شناسه یکتای رأی‌دهنده (کاربر لاگین یا کوکی مهمان)
    $voter_identifier = techzone_get_voter_identifier();

    // ۴. چک کردن در دیتابیس: آیا قبلاً لایک کرده؟
    if (techzone_has_user_liked_review($review_id, $voter_identifier)) {
        wp_send_json_error([
            'message' => 'شما قبلاً به این بررسی رأی داده‌اید.',
        ]);
    }

    // ۵. ثبت لایک در جدول اختصاصی دیتابیس
    $recorded = techzone_record_review_like($review_id, $voter_identifier);

    if (! $recorded) {
        wp_send_json_error([
            'message' => 'خطایی در ثبت رای رخ داد. لطفاً دوباره تلاش کنید.',
        ]);
    }

    // ۶. افزایش شمارنده کل لایک‌ها در post_meta
    $current_likes = (int) get_post_meta($review_id, '_techzone_review_likes', true);
    $new_likes     = $current_likes + 1;
    update_post_meta($review_id, '_techzone_review_likes', $new_likes);

    // ۷. ارسال پاسخ موفقیت‌آمیز به کلاینت
    wp_send_json_success([
        'new_likes' => $new_likes,
        'message'   => 'نظر شما با موفقیت ثبت شد، ممنون!',
    ]);
}

// --- لود کردن فایل جاوااسکریپت و ارسال اطلاعات Ajax به آن ---
add_action('wp_enqueue_scripts', 'techzone_enqueue_review_like_script');

function techzone_enqueue_review_like_script()
{
    // اسکریپت رو ثبت (Register) می‌کنیم تا هر جا لازم بود Enqueue بشه
    wp_register_script(
        'techzone-review-like',
        plugins_url('assets/js/techzone-review-like.js', dirname(__FILE__)),
        ['jquery'],
        '1.0.0',
        true
    );

    wp_localize_script(
        'techzone-review-like',
        'techzoneReviewAjax',
        [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('techzone_like_nonce_action'),
        ]
    );

    // اگر در صفحه تک‌محصول بود، حتما لودش کن
    if (is_product()) {
        wp_enqueue_script('techzone-review-like');
    }
}


// ==========================================
// ۴. ساخت شورت‌کد اختصاصی نقد و بررسی
// کاربرد: [techzone_review id="12"] یا [techzone_review product_id="350"]
// ==========================================

function techzone_render_review_shortcode($atts)
{
    // الف) تنظیم مقادیر پیش‌فرض با استاندارد وردپرس
    $atts = shortcode_atts(
        [
            'id'         => 0, // آیدی مستقیم پست نقد
            'product_id' => 0, // یا آیدی محصول ووکامرس
        ],
        $atts,
        'techzone_review'
    );

    $review_id  = absint($atts['id']);
    $product_id = absint($atts['product_id']);

    // ب) اگر آیدی محصول داده شده بود، آیدی نقد متصل بهش رو پیدا کن
    if (!$review_id && $product_id) {
        $found_reviews = get_posts([
            'post_type'      => 'techzone_review',
            'posts_per_page' => 1,
            'post_status'    => 'publish',
            'fields'         => 'ids',
            'meta_query'     => [
                [
                    'key'     => '_techzone_related_product_id',
                    'value'   => $product_id,
                    'compare' => '=',
                ],
            ],
        ]);

        if (!empty($found_reviews)) {
            $review_id = $found_reviews[0];
        }
    }

    // اگر باز هم نقدی پیدا نشد یا آیدی معتبر نبود
    if (!$review_id || get_post_type($review_id) !== 'techzone_review' || get_post_status($review_id) !== 'publish') {
        return ''; // خروجی خالی بده تا صفحه خراب نشه
    }

    // ج) شروع خروجی با بافر PHP (استاندارد شورت‌کدها)
    ob_start();

    // اطمینان از لود شدن اسکریپت لایک اگر در صفحه‌ای غیر از محصول باشیم
    wp_enqueue_script('techzone-review-like');

    $review_post = get_post($review_id);
    $likes_count = (int) get_post_meta($review_id, '_techzone_review_likes', true);
    $has_liked   = techzone_has_user_liked_review($review_id);
    $disabled    = $has_liked ? 'disabled' : '';
    $liked_text  = $has_liked ? 'شما قبلاً این بررسی را پسندیده‌اید' : '👍 بله، مفید بود';

?>
    <div class="techzone-shortcode-review" style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin: 20px 0; background: #fafafa;">
        <h3 style="margin-top: 0; color: #1e293b;"><?php echo esc_html($review_post->post_title); ?></h3>

        <div class="techzone-review-body" style="line-height: 1.8; color: #334155;">
            <?php echo wp_kses_post(apply_filters('the_content', $review_post->post_content)); ?>
        </div>

        <div class="techzone-review-feedback" style="margin-top: 20px; padding-top: 15px; border-top: 1px dashed #cbd5e1;">
            <p style="margin-bottom: 8px; font-weight: bold; font-size: 14px;">آیا این بررسی برای شما مفید بود؟</p>
            <button type="button" class="techzone-like-btn button" data-review-id="<?php echo esc_attr($review_id); ?>" <?php echo $disabled; ?> style="cursor: pointer;">
                <span class="like-btn-text"><?php echo esc_html($liked_text); ?></span> (<span class="like-count"><?php echo esc_html($likes_count); ?></span>)
            </button>
            <span class="techzone-like-message" style="margin-right: 10px; font-size: 13px; color: #2e7d32;"></span>
        </div>
    </div>
<?php

    return ob_get_clean();
}
add_shortcode('techzone_review', 'techzone_render_review_shortcode');
