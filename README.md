# Delivery Notes for WooCommerce

[![CI](https://github.com/OmarArgenes/delivery-notes-for-woocommerce/actions/workflows/ci.yml/badge.svg)](https://github.com/OmarArgenes/delivery-notes-for-woocommerce/actions/workflows/ci.yml)

A small, production-style WooCommerce plugin that adds an optional **"Delivery instructions"** field to the checkout and carries it through the whole order lifecycle.

## What it does

- **Checkout:** adds a textarea (max. 500 characters) after the order notes, protected by a **nonce**.
- **Validation:** rejects expired sessions and notes that are too long, with translatable error messages.
- **Storage:** saves the note through the **WooCommerce CRUD API** (`$order->update_meta_data()`), so it works with **High-Performance Order Storage (HPOS)**. Compatibility is declared with `FeaturesUtil::declare_compatibility()`.
- **Admin and emails:** shows the note under the shipping address and in order emails (HTML and plain text), always **escaped on output**.
- **REST API:** `GET /wp-json/delivery-notes/v1/orders/{id}` returns the note to users with the `edit_shop_orders` capability; anyone else gets a 401/403.
- **Graceful degradation:** shows an admin notice instead of fatal errors when WooCommerce is not active.

## Security and quality

| Concern | How it is handled |
|---|---|
| CSRF | `wp_nonce_field()` and `wp_verify_nonce()` before the order is created |
| Input | `wp_unslash()`, then `Note_Sanitizer::clean()`: strips tags and control characters, collapses whitespace, multibyte-safe truncation |
| Output | `esc_html()` / `esc_html__()` everywhere |
| Authorization | REST `permission_callback` with `current_user_can( 'edit_shop_orders' )`; route argument sanitized with `absint` |
| Standards | **WordPress Coding Standards** (WPCS 3) enforced in CI |
| Tests | **PHPUnit 10** unit tests for the sanitizing logic (HTML, control chars, emoji and accents, length limits) |
| CI | GitHub Actions on PHP 8.1, 8.2 and 8.3: syntax check, PHPCS and PHPUnit |

## Structure

```
delivery-notes-for-woocommerce.php   Plugin header, HPOS declaration, bootstrap
src/class-plugin.php                  Boots the plugin when WooCommerce is active
src/class-checkout-field.php          Render, validate, save, admin and email output
src/class-rest-controller.php         Read-only REST endpoint with permission check
src/class-note-sanitizer.php          Pure PHP sanitizing logic (unit tested)
tests/Unit/NoteSanitizerTest.php      PHPUnit tests
```

## Development

```bash
composer install
composer lint   # WordPress Coding Standards
composer test   # PHPUnit
```

## Install

Copy the folder to `wp-content/plugins/`, activate **Delivery Notes for WooCommerce** and place a test order.

## Author

**Omar Argenes Quispe**, WordPress/PHP developer and L2–L3 support engineer. [Portfolio](https://omar-argenes.netlify.app) · [LinkedIn](https://www.linkedin.com/in/omar-argenes-quispe-q-9b4803105)

License: GPL-2.0-or-later.
