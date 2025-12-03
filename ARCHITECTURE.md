# ARCHITECTURE.md

# Store Upgrade Manager — Architecture & Implementation Plan

This document describes the architecture and implementation plan for **Store Upgrade Manager** (slug: `cf-store-upgrades-manager`), a WooCommerce plugin that enables store owners to map upgrade options (products/variations) and assign per-upgrade discounts on the product edit screen.

**Namespace:** `StoreUpgradesManager`  
**Main plugin file:** `cf-store-upgrades-manager.php`

---

## Goals

- Provide store owners an intuitive admin UI for creating upgrade paths.
- Store upgrade configuration in product meta (no custom DB tables).
- Apply upgrades and discounts reliably during cart and checkout.
- Support subscription product upgrades (WooCommerce Subscriptions) as a use case.
- Fully modern PHP 8+, PSR-4 style, and trait-based singleton pattern.

---

## High-Level Directory Structure

```
src/
├── Traits/
│   └── SingletonTrait.php
├── Core/
│   └── Plugin.php
├── Admin/
│   ├── ProductUpgradeMetaBox.php
│   ├── ProductUpgradeSaver.php
│   └── Assets.php
├── Data/
│   ├── UpgradeRepository.php
│   └── Validators.php
├── Frontend/
│   ├── UpgradeApplier.php
│   └── Templates.php
├── REST/
│   └── UpgradeRestController.php
└── Utils/
    └── Sanitize.php
```

---

## Design Principles

1. **Single Responsibility** — each class has one job:
   - MetaBox: render fields
   - Saver: validate & persist
   - Repository: read/write product meta
   - Validator: validation rules
   - Applier: apply changes to cart prices
   - REST controller: serve mappings externally

2. **Trait-based instance creation** — `Traits\SingletonTrait` used by classes needing a single instance.

3. **Type safety** — scalar types and return types used widely.

4. **Security** — nonces, capability checks, sanitization at every input boundary.

5. **No custom DB** — keep data in product meta for compatibility and export/import friendliness.

---

## Detailed Components

### Core\Plugin
- Bootstrapper for the plugin.
- Responsibilities:
  - Define constants
  - Register autoload (via Composer `autoload` => `psr-4` mapping for `src/`)
  - Initialize Admin, Frontend, REST subsystems
  - Register activation hook to initialize default options (if needed)

### Traits\SingletonTrait
- Provides `instance()` method returning a single instance.
- Example pattern:
```php
trait SingletonTrait {{
    private static ?self $instance = null;

    public static function instance(): static {{
        if (null === self::$instance) {{
            self::$instance = new static();
        }}
        return self::$instance;
    }}

    private function __construct() {{}}
}}
```

### Admin\ProductUpgradeMetaBox
- Adds a metabox to product edit screen using `add_meta_box`.
- Renders a dynamic repeater with Select2 controls for searching products/variations.
- Loads admin assets (Select2, JS to handle repeaters).

### Admin\ProductUpgradeSaver
- Hook into `save_post_product`.
- Verifies nonce and capabilities.
- Validates each upgrade item via `Data\Validators`.
- Stores sanitized data in `_cf_upgrades_items` and `_cf_upgrades_enabled`.

### Data\UpgradeRepository
- Wrapper around `get_post_meta` / `update_post_meta`.
- Methods:
  - `get_for_product(int $product_id): array`
  - `save_for_product(int $product_id, array $items): bool`
  - `delete_for_product(int $product_id): bool`

### Data\Validators
- Validates:
  - `product_id` & `variation_id` exist and are valid
  - `discount_type` ∈ {{percent,fixed}}
  - `discount_value` within allowed range
  - No self-referential mapping
  - No duplicate entries

### Frontend\UpgradeApplier
- Hook into `woocommerce_before_calculate_totals`.
- For each cart item, check if product has upgrades configured.
- If the cart contains an eligible upgrade pair (base product + upgrade), modify the upgrade item's price following discount rules.
- Ensure to set `$cart_item['data']->set_price()` safely and avoid double application.

Edge cases:
- Subscriptions: when working with WC Subscriptions, ensure recurring totals are adjusted properly by using subscription-specific hooks (if WC Subscriptions is present).
- Taxes: maintain correct tax calculations by working with set_price and letting WC recompute taxes.

### REST\UpgradeRestController
- Route namespace: `cf-upgrades/v1`
- Example routes:
  - `GET /wp-json/cf-upgrades/v1/product/{id}` — returns upgrade mapping
  - `POST /wp-json/cf-upgrades/v1/validate` — validate mapping payload (admin-protected)
- Permissions:
  - Read: `read` for logged-in users or `manage_woocommerce` for admin endpoints.
- Response shape: JSON with sanitized values.

---

## Data Model (Product Meta)

Meta keys:
- `_cf_upgrades_enabled` (string: 'yes'/'no')
- `_cf_upgrades_items` (array/JSON)

Item schema:
```php
[
  'product_id' => (int),
  'variation_id' => (int|null),
  'discount_type' => 'percent'|'fixed',
  'discount_value' => (float),
  'sort_order' => (int)
]
```

---

## Hooks & Filters

Important hooks:
- `add_meta_boxes` — add product metabox
- `save_post_product` — save product meta
- `woocommerce_before_calculate_totals` — apply discounts in cart
- `woocommerce_cart_calculate_fees` — (optional) add fee-based adjustments
- REST: `rest_api_init` — register routes

Filters for extensibility:
- `cf_upgrades_items_before_save` — allow modification before persistence
- `cf_upgrades_apply_discount` — allow customization of discount calculation
- `cf_upgrades_rest_response` — modify REST output

---

## Security Checklist

- Admin saves require `current_user_can('manage_woocommerce')`
- All AJAX/REST actions use nonces or permission callbacks
- Sanitize all inputs with `absint`, `floatval`, `wp_kses_post`, `sanitize_text_field` as appropriate
- Escape outputs in admin render
- Avoid exposing internal IDs without capability checks

---

## Migration & Import/Export

- Import/Export via product meta export tools (no custom tables).
- Provide a small importer for legacy export formats (if required).

---

## Testing Strategy

- Unit tests for Validators and Repository (use PHPUnit)
- Integration tests for cart discount logic with WooCommerce core
- Manual E2E testing with different product variations and subscription types
- Test scenarios:
  - Multiple upgrade items
  - Self-selection prevention
  - Subscription upgrade calculation
  - Tax recomputation

---

## Estimated Implementation Phases

1. **Scaffold & Core** (1 week)
2. **Admin UI & Saver** (1–2 weeks)
3. **Repository & Validators** (1 week)
4. **Frontend Cart Logic** (1 week)
5. **REST API & Integration** (1 week)
6. **Testing, Polish & Docs** (1–2 weeks)

---

## Notes

- Keep classes small and focused.
- Keep product meta design flexible to support future fields (e.g., pro-rating flags).
- Document hooks and filters for integrators.
