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

// لود ماژول‌های اختصاصی افزونه
require_once plugin_dir_path(__FILE__) . 'includes/admin-settings.php';
require_once plugin_dir_path(__FILE__) . 'includes/product-features.php';
require_once plugin_dir_path(__FILE__) . 'includes/cart-extras.php';
require_once plugin_dir_path(__FILE__) . 'includes/cpt-reviews.php';
require_once plugin_dir_path(__FILE__) . 'includes/database.php';
register_activation_hook(__FILE__, 'techzone_create_review_likes_table');
