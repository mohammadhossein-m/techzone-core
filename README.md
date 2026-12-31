# 🚀 TechZone Core (WordPress Plugin)

> **TechZone Core** is a robust, modular, and performance-oriented WordPress extension developed to supercharge WooCommerce stores with custom product highlights, technical review workflows, and optimized interactions.

![WordPress](https://img.shields.io/badge/WordPress-6.x-blue?logo=wordpress)
![WooCommerce](https://img.shields.io/badge/WooCommerce-Compatible-purple?logo=woocommerce)
![PHP](https://img.shields.io/badge/PHP-7.4%2B%20%7C%208.x-777BB4?logo=php)
![Version](https://img.shields.io/badge/Release-v1.0.0-green)

---

## 📌 Key Architectural Highlights & Engineering Decisions

### 1. High-Performance Review Likes (Dedicated SQL Architecture)

- **Problem:** Storing user interactions/likes in WordPress `post_meta` leads to severe race conditions, metadata table bloat, and poor indexing at scale.
- **Solution:** Engineered a dedicated MySQL table (`wp_techzone_review_likes`) using `dbDelta()` upon plugin activation.
- **Integrity & Speed:** Enforced a composite `UNIQUE KEY (review_id, voter_identifier)` directly at the database engine level to mathematically prevent duplicate voting.
- **Hybrid Identity Tracking:** Uses WordPress `user_id` for authenticated members and falls back to cryptographically secure `UUID` tokens stored in `HttpOnly` cookies for guest users.

### 2. Custom Post Type & Flexible Shortcode Engine

- Implemented a dedicated Custom Post Type (`techzone_review`) linked seamlessly to WooCommerce products via custom metadata.
- Built the `[techzone_review]` shortcode using **PHP Output Buffering** (`ob_start` / `ob_get_clean`) ensuring zero output leaks.
- Supports dual resolution: by direct review ID (`id="123"`) or parent product ID (`product_id="15"`).
- **Conditional Asset Loading:** Dynamic asset registration (`wp_register_script`) to ensure CSS/JS bundles load _only_ when the review tab or shortcode is actively rendered.

### 3. WooCommerce Integrations & Business Logic

- **Dynamic Badges:** Threshold-driven logic for "Fast Shipping" badges based on product price, fully configurable from the admin dashboard.
- **Cart & Checkout Enhancements (`cart-extras.php`):** Custom dynamic notices, guarantee highlights, and checkout-level value messaging integrated directly via WooCommerce action hooks.
- **Dedicated Admin Panel (`admin-settings.php`):** Clean administrative settings powered by the WordPress Options API for real-time site-wide configuration.

### 4. Security First (Defense-in-Depth)

- **CSRF Mitigation:** Nonce verification across all AJAX endpoints (`check_ajax_referer`).
- **Input Sanitization:** Strict data sanitization via `absint()`, `sanitize_text_field()`, and array whitelisting.
- **SQL Injection Prevention:** 100% prepared queries using `$wpdb->prepare()`.
- **Output Escaping:** Strict contextual escaping using `esc_html()`, `esc_attr()`, and `wp_kses_post()`.

---

## 📁 Modular Directory Structure

```text
techzone-core/
├── assets/
│   ├── css/
│   │   └── techzone-admin.css
│   └── js/
│       └── techzone-review-like.js    # AJAX like handler with debounce/disable states
├── includes/
│   ├── admin-settings.php             # Settings API & admin panel management
│   ├── cart-extras.php                # WooCommerce cart & checkout business logic
│   ├── cpt-reviews.php                # Custom Post Type, Tabs & Shortcode renderers
│   ├── database.php                   # Custom SQL table migrations & secure queries
│   └── product-features.php           # Dynamic badges & product hook handlers
├── README.md                          # Engineering documentation
└── techzone-core.php                  # Main bootstrapper & activation lifecycle

```

## 💻 Installation & Setup

Clone this repository into your WordPress plugin directory:

```bash
   cd wp-content/plugins/
   git clone https://github.com/mohammadhossein-m/techzone-core.git
```

Activate the plugin via WordPress Admin > Plugins > Installed Plugins.
Upon activation, dbDelta() will automatically build the wp_techzone_review_likes table schema.

## 🏷️ Shortcode Usage

```text
[techzone_review id="REVIEW_POST_ID"]
[techzone_review product_id="WOOCOMMERCE_PRODUCT_ID"]
```

## 👨‍💻 Author

**Mohammadhossein Morad**  
Computer Engineering & WordPress Developer  
[![GitHub](https://img.shields.io/badge/GitHub-Profile-181717?logo=github)](https://github.com/mohammadhossein-m)
