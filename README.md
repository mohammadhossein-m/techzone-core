# TechZone Core Features 🚀

A custom WordPress/WooCommerce plugin tailored for the **TechZone** e-commerce store, implementing custom business logic, conditional pricing rules, dynamic product tabs, secure custom meta fields, and dynamic administration controls.

---

## 🛠️ Features

### 1. Front-End Enhancements & Logic
- **Custom Guarantee Badge:** Displays a warranty notice on single product pages via `woocommerce_after_add_to_cart_button`.
- **Custom Add-to-Cart Button Text:** Dynamically alters the call-to-action button text using `woocommerce_product_single_add_to_cart_text`.
- **Conditional Fast Shipping Notice:** Displays an express delivery badge for high-tier products above a dynamic price threshold via `woocommerce_single_product_summary`.

### 2. Custom Meta Fields & Tabs
- **Dynamic Warranty Custom Field & Product Tab:**
  - Dedicated warranty input in WooCommerce product general data tab (`woocommerce_product_options_general_product_data`).
  - Role/capability checks (`current_user_can('edit_post')`) to enforce authorization.
  - Sanitization and unslashing (`wp_unslash` & `sanitize_text_field`).
  - Database optimization via `update_post_meta` / `delete_post_meta`.
  - Injects dynamic tab into product pages (`woocommerce_product_tabs`) with secure output escaping (`esc_html`) and fallback defaults.
- **Order Item Meta Integration:** Persists product warranty data into WooCommerce order items (`woocommerce_checkout_create_order_line_item`) to keep historical records permanent in admin order view.

### 3. Dynamic Store Settings (Admin Panel)
- **Custom Admin Menu:** Registered via `admin_menu` and `add_menu_page` with strict `manage_options` capability check.
- **Settings API Integration:** Options registered via `admin_init` and `register_setting` using `techzone_settings_group`.
- **Dynamic Fast Shipping Threshold:** Configurable minimum price threshold with `absint` data sanitization and formatted currency output.
- **Toggle Feature:** Checkbox to globally enable or disable the fast shipping badge across the store using `rest_sanitize_boolean` and `checked()` helper.

---

## 🔒 Security Best Practices

- Direct script access prevention using `ABSPATH`.
- Granular capability checks (`manage_options`, `current_user_can`).
- CSRF protection using WordPress nonce tokens (`settings_fields`).
- Strict data sanitization on input (`absint`, `sanitize_text_field`, `rest_sanitize_boolean`, `wp_unslash`).
- Safe output escaping on rendering (`esc_html`, `esc_attr`).

---

## 📦 Installation & Setup

1. Clone or place the `techzone-core` directory into your WordPress plugins directory: `wp-content/plugins/`.
2. Ensure **WooCommerce** is installed and active.
3. Activate **TechZone Core Features** from **WP Admin > Plugins**.
4. Configure warranty per product via edit screen, or manage storewide shipping rules from **TechZone Settings** in the WordPress admin menu.
