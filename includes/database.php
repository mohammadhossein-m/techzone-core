<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ایجاد جدول اختصاصی برای ثبت آرای نقد و بررسی‌ها
 */
function techzone_create_review_likes_table()
{
    global $wpdb;

    $table_name = $wpdb->prefix . 'techzone_review_likes';
    $charset_collate = $wpdb->get_charset_collate();

    // کوئری استاندارد ساخت جدول برای dbDelta
    $sql = "CREATE TABLE $table_name (
        id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
        review_id bigint(20) unsigned NOT NULL,
        voter_identifier varchar(100) NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY unique_vote (review_id, voter_identifier),
        KEY review_id (review_id)
    ) $charset_collate;";

    // تابع dbDelta در هسته وردپرس داخل این فایل قرار دارد
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
}

/**
 * دریافت یا ایجاد شناسه یکتای رأی‌دهنده (کاربر یا مهمان)
 *
 * @return string شناسه یکتا مانند user_1 یا guest_uuid
 */
function techzone_get_voter_identifier()
{
    // ۱. اگر کاربر وارد سایت شده باشد
    if (is_user_logged_in()) {
        return 'user_' . get_current_user_id();
    }

    // ۲. اگر کاربر مهمان است
    $cookie_name = 'techzone_voter_token';

    if (!empty($_COOKIE[$cookie_name])) {
        return 'guest_' . sanitize_text_field($_COOKIE[$cookie_name]);
    }

    // اگر کوکی نداشت، یک شناسه امن تصادفی براش می‌سازیم
    $token = wp_generate_uuid4();

    // تنظیم کوکی برای ۱ سال در سراسر سایت
    if (!headers_sent()) {
        setcookie($cookie_name, $token, time() + YEAR_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true);
    }

    return 'guest_' . $token;
}

/**
 * بررسی اینکه آیا کاربر قبلاً این نقد را لایک کرده است یا خیر
 *
 * @param int $review_id شناسه پست نقد
 * @param string $voter_identifier شناسه کاربر/مهمان
 * @return bool
 */
function techzone_has_user_liked_review($review_id, $voter_identifier = '')
{
    global $wpdb;

    if (empty($voter_identifier)) {
        $voter_identifier = techzone_get_voter_identifier();
    }

    $table_name = $wpdb->prefix . 'techzone_review_likes';

    // با get_var فقط یک مقدار (در اینجا تعداد رکوردها) رو می‌گیریم
    $query = $wpdb->prepare(
        "SELECT COUNT(*) FROM $table_name WHERE review_id = %d AND voter_identifier = %s",
        $review_id,
        $voter_identifier
    );

    $count = (int) $wpdb->get_var($query);

    return $count > 0;
}

/**
 * ثبت لایک جدید در دیتابیس
 *
 * @param int $review_id شناسه پست نقد
 * @param string $voter_identifier شناسه کاربر/مهمان
 * @return bool نتیجه ثبت (موفق یا ناموفق)
 */
function techzone_record_review_like($review_id, $voter_identifier = '')
{
    global $wpdb;

    if (empty($voter_identifier)) {
        $voter_identifier = techzone_get_voter_identifier();
    }

    $table_name = $wpdb->prefix . 'techzone_review_likes';

    // تلاش برای درج رکورد
    $result = $wpdb->insert(
        $table_name,
        [
            'review_id'        => $review_id,
            'voter_identifier' => $voter_identifier,
        ],
        [
            '%d', // نوع فیلد review_id عددی است
            '%s', // نوع فیلد voter_identifier رشته است
        ]
    );

    // اگر موفق بود خروجی عددی (تعداد ردیف ایجاد شده = ۱) و اگر شکست بخورد false است
    return false !== $result;
}
