# TechZone Core Features 🚀

A custom WordPress/WooCommerce plugin tailored for the **TechZone** e-commerce store, implementing custom business logic, conditional pricing rules, dynamic product tabs, and secure custom meta fields.

---

## 🛠️ Features

- **Custom Guarantee Badge:** Displays a warranty notice on single product pages via `woocommerce_after_add_to_cart_button`.
- **Custom Add-to-Cart Button Text:** Dynamically alters the call-to-action button text using `woocommerce_product_single_add_to_cart_text`.
- **Conditional Fast Shipping Notice:** Displays an express delivery badge for high-tier products priced at or above 10,000,000 Tomans.
- **Dynamic Warranty Custom Field & Product Tab:**
  - Adds a dedicated warranty input in the WooCommerce product general data tab (`woocommerce_product_options_general_product_data`).
  - Implements role/capability checks (`current_user_can('edit_post')`) to enforce authorization.
  - Sanitizes and unslashes input data safely (`wp_unslash` & `sanitize_text_field`).
  - Optimizes database records by updating meta or deleting empty entries (`update_post_meta` / `delete_post_meta`).
  - Injects a dynamic tab into single product pages (`woocommerce_product_tabs`) with secure output escaping (`esc_html`) and fallback defaults.

---

## 🔒 Security Best Practices

- Direct script access prevention using `ABSPATH`.
- Granular capability checks (`current_user_can`).
- Strict data sanitization on input (`sanitize_text_field`, `wp_unslash`) and output escaping (`esc_html`).

---

## 📦 Installation & Setup

1. Clone or place the `techzone-core` directory into your WordPress plugins directory: `wp-content/plugins/`.
2. Ensure **WooCommerce** is installed and active.
3. Activate **TechZone Core Features** from **WP Admin > Plugins**.
4. Configure the warranty field from any product edit screen under the General tab.
