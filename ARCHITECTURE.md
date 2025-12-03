
# ARCHITECTURE.md

# Store Upgrade Manager — Full Migration Architecture (Option B)

**Plugin Name:** Store Upgrade Manager  
**Plugin Slug:** `cf-store-upgrades-manager`  
**Namespace:** `StoreUpgradesManager`  
**Main plugin file:** `cf-store-upgrades-manager.php`  
**Version:** 0.0.1 (working document)  
**Author:** Sarang Shahane

---

## Table of Contents

1. Overview
2. Goals & Scope
3. High-Level Architecture
4. Directory & File Layout
5. Core Components & Responsibilities
6. Data Model (Product Meta)
7. Frontend Flow (Shortcode & Template)
8. Pricing & Proration Engine
9. Cart & Checkout Integration
10. Bundle Handling & Overlapping Subscriptions
11. REST API
12. Hooks & Filters (complete list)
13. Security, Validation & Sanitization
14. Migration plan from legacy plugin
15. Testing Strategy
16. Performance & Caching
17. Developer Guidelines & Extensibility
18. Release & Deployment Notes
19. Appendix — Example code snippets

---

## 1. Overview

This document describes the **full migration architecture** for the Store Upgrade Manager plugin, Option B — which includes the full frontend upgrade flow originally implemented by the legacy `cf-store-custom-upgrade-process` plugin. It preserves the old plugin's rich UX (upgrade page, proration, bundle handling), while replacing the legacy mapping with a modern, namespaced, meta-driven mapping UI that lives on the WooCommerce product edit screen.

Key aims:
- Preserve UX parity with legacy plugin (upgrade cards, tooltips, coupon copy, UTM forwarding).
- Replace static ID-matrix mapping with product-based Upgrade Paths editable in product editor.
- Keep backend storage in product meta (no custom DB tables).
- Use PSR-4 / namespaces and a trait-based singleton pattern.
- Maintain strong input validation, security, and test coverage.

---

## 2. Goals & Scope

**Included:**
- Admin metabox to map upgrade paths and set per-upgrade discount (percent/fixed).
- Select2-powered search for products & variations.
- Frontend upgrade page shortcode like `[cf_store_custom_upgrade]` with two modes:
  - Subscription discovery (list all user subscriptions)
  - Upgrade-options view for a selected subscription/item
- Full proration engine for annual/monthly upgrades and lifetime transformations (99-year trick).
- Bundle product support (overlap detection, credits, cancellation).
- UTM tracking across upgrade -> cart -> checkout -> thank you.
- Cart integration: set numeric floats for upgrade price, inject recurring metadata.
- Post-payment handlers (cancel overlap, activate bundle).
- REST endpoints for reading product upgrade mappings and validating payloads.

**Excluded (for v1):**
- Multi-tenant / multisite-specific optimizations (deferred).
- Large persistent caching layers (light request-level caching only).
- Advanced analytics dashboard (future enhancement).

---

## 3. High-Level Architecture

```
WordPress + WooCommerce + WooCommerce Subscriptions
              │
              ▼
Store Upgrade Manager (namespaced PHP)
├─ Admin (MetaBox, Saver, Assets)
├─ Data (Repository, Validators, Sanitize)
├─ Frontend (Shortcode, Templates, Pricing Display)
├─ Cart (Cart Price Modifier, Metadata injector)
├─ Bundle Handler (overlap credit, activation)
├─ REST (cf-upgrades/v1)
└─ Utils (UTM, Helpers, Proration Engine)
```

- Each major component follows **Single Responsibility**.
- **SingletonTrait** used for classes that need single instance.
- No custom DB tables — product meta only (`_cf_upgrades_enabled`, `_cf_upgrades_items`).

---

## 4. Directory & File Layout

```
cf-store-upgrades-manager/
├── cf-store-upgrades-manager.php        # Main plugin file
├── src/
│   ├── Traits/                          # SingletonTrait, other small traits
│   │   └── SingletonTrait.php
│   ├── Core/
│   │   └── Plugin.php
│   ├── Admin/
│   │   ├── ProductUpgradeMetaBox.php
│   │   ├── ProductUpgradeSaver.php
│   │   └── Assets.php
│   ├── Data/
│   │   ├── UpgradeRepository.php
│   │   ├── Validators.php
│   │   └── Sanitize.php
│   ├── Frontend/
│   │   ├── UpgradePageHandler.php
│   │   ├── UpgradePricingDisplay.php
│   │   └── Templates.php
│   ├── Cart/
│   │   └── CartPriceModifier.php
│   ├── Bundle/
│   │   └── BundleUpgradeHandler.php
│   ├── REST/
│   │   └── UpgradeRestController.php
│   └── Utils/
│       ├── ProrationEngine.php
│       └── UTMTracker.php
├── templates/
│   └── template-upgrades.php
├── assets/
│   ├── css/
│   │   └── upgrade-page.css
│   └── js/
│       └── coupon-copy.js
└── languages/
```

Note: PSR-4 autoloading is optional since you removed Composer. We'll use `require_once` bootstrapping in `cf-store-upgrades-manager.php` to load class files with mapped namespaces.

---

## 5. Core Components & Responsibilities

### Core\Plugin
- Bootstraps plugin constants.
- `load_files()` — require_once class files (use consistent order).
- Register activation/deactivation hooks (from main plugin file).
- Initialize subsystems on `plugins_loaded`.
- Provide `get_plugin_dir()`, `get_version()` utilities.

### Traits\SingletonTrait
Provides `instance()` returning single instance. Keep minimal and typed for PHP 8+.

### Admin\ProductUpgradeMetaBox
- Adds metabox on `add_meta_boxes` hook for `product` post type.
- Renders dynamic repeater with fields per upgrade item:
  - product selector (Select2) supporting variations
  - variation_id input (hidden/optional)
  - discount_type (`percent`|`fixed`)
  - discount_value (float)
  - sort_order
  - enabled checkbox for the product
- Enqueues Select2 and admin JS/CSS via Assets class.
- Must output matching `nonce` fields.

### Admin\ProductUpgradeSaver
- Hook: `save_post_product` with proper priority.
- Verifies nonce and `current_user_can('manage_woocommerce')`.
- Fetches `$_POST['cf_upgrades']` (structured array).
- Uses `Data\Sanitize` methods to sanitize each field.
- Validates via `Data\Validators::validate_item()` (static method returning `['valid'=>bool,'error'=>string|null]`).
- Stores sanitized array using `UpgradeRepository::save_for_product()`.

### Data\UpgradeRepository
- Wrapper around `get_post_meta` / `update_post_meta`.
- `get_for_product(int $product_id): array` — returns array or empty array.
- `save_for_product(int $product_id, array $items): bool`.
- `delete_for_product(int $product_id): bool`.
- Internally store meta keys `_cf_upgrades_enabled`, `_cf_upgrades_items` (serialized array).

### Data\Validators
- Static class with methods:
  - `validate_item(array $item, int $product_id): array` -> `['valid'=>bool,'error'=>string|null]`
  - Ensure `product_id` exists, `variation_id` valid child of product if provided.
  - Prevent self-referential mapping (if product_id === current product and variation_id null or matches).
  - Validate discount type, values, ranges (>0, sensible upper bound).
  - Prevent duplicates.

### Data\Sanitize
- Instance or static utility to normalize inputs:
  - `sanitize_product_id()`, `sanitize_variation_id()`, `sanitize_discount_type()`, `sanitize_discount_value()`.
- Return consistent types.

### Frontend\UpgradePageHandler
- Register shortcode `[cf_store_upgrade_manager]` (or keep legacy name `[cf_store_custom_upgrade]` for parity).
- Two modes:
  - No params: render user's subscriptions using WooCommerce templates + inject upgrade buttons.
  - With params: `switch-subscription`, `item`, `_wcsnonce` or `bundle` params -> render `template-upgrades.php` with plan cards.
- Enqueue frontend assets (CSS and coupon-copy.js) only when page setting matches plugin's upgrade page.
- Use `UpgradePricingDisplay` to get pricing data per option.

### Frontend\UpgradePricingDisplay
- High-level API used by templates:
  - `get_available_upgrades($subscription_id, $item_id): array`
  - `get_pricing_breakdown($subscription_id, $item_id, $upgrade_variation_id): array`
- Delegates heavy math to `Utils\ProrationEngine`.

### Frontend\Templates
- Helper to load `template-upgrades.php` and pass sanitized variables.
- Allow theme overrides by using `locate_template()` pattern:
  - `your-theme/store-upgrades-manager/template-upgrades.php`.

### Cart\CartPriceModifier
- Hook: `woocommerce_before_calculate_totals` (priority 100).
- For each cart item, check `subscription_switch` metadata or `bundle_upgrade` flag.
- If match, compute upgrade price (numeric float) and set `$cart_item['data']->set_price((float)$price)`.
- Inject recurring metadata (`recurring_price`, `recurring_interval`, `first_renewal`) for UI.
- Avoid double-application: set flag on cart item after applying.

### Bundle\BundleUpgradeHandler
- Detect bundle upgrade (`bundle-upgrade` param) and inject cart metadata appropriately.
- On `woocommerce_payment_complete`:
  - If order contains a bundle upgrade, locate overlapping subscriptions, cancel them, and activate bundle subscription (set `_is_bundle_subscription`).
  - Log actions.

### REST\UpgradeRestController
- Register routes under `cf-upgrades/v1`.
  - `GET /product/{id}` -> returns upgrade mapping (permission: `manage_woocommerce` or read for logged-in).
  - `POST /validate` -> validate mapping payload (permission: `manage_woocommerce`).
- Use `wp_send_json_success` / `wp_send_json_error`.

### Utils\ProrationEngine
- Port of legacy proration logic with clear interfaces:
  - `calculate_prorated_upgrade_price($subscription_id, $item_id, $new_product_id, $formatted=false): float|string`
  - `calculate_lifetime_upgrade_fee($current_product_id, $new_product_id): float`
  - Handle monthly vs yearly proration; fallback rules.
- Use `WCS_Switch_Cart_Item` or `WC_Subscriptions_Product` helpers where available.
- Must return numeric float when `formatted=false`.
- Expose `apply_discount($price, $discount_type, $discount_value)` helper.

### Utils\UTMTracker
- Capture UTM params on `init` and store in WC session.
- `append_utm_to_url($url)` helper used in building upgrade links.

---

## 6. Data Model (Product Meta)

Store upgrade configuration in post meta as:

- `_cf_upgrades_enabled` — `'yes'` | `'no'`
- `_cf_upgrades_items` — serialized array of items:
```php
[
  [
    'product_id'    => 12345,
    'variation_id'  => 0,            // 0 or null for simple product
    'discount_type' => 'percent',    // 'percent' or 'fixed'
    'discount_value'=> 20.0,         // percent (0-100) or fixed amount
    'sort_order'    => 10
  ],
  ...
]
```

Notes:
- Use `update_post_meta` and `get_post_meta` with single flag.
- Provide a filter `cf_upgrades_items_before_save` to allow third-party adjustments.

---

## 7. Frontend Flow (Shortcode & Template)

### 7.1 Shortcode behavior
Shortcode `[cf_store_upgrade_manager]` flows:

1. Check login — if not logged, show login form (wrapped `.cf-store-user--login-form`).
2. Detect params:
   - Standard: `?switch-subscription={sub_id}&item={item_id}&_wcsnonce={nonce}`
   - Bundle: `?bundle-subscription={sub_id}&bundle-item={item_id}`
3. If no params => show list of subscriptions with upgrade buttons (My Account view).
4. If params => render `template-upgrades.php` with `UpgradePricingDisplay` data.

### 7.2 Template behavior (`template-upgrades.php`)
- Two sections: Subscription Variations & Bundle Section.
- Each upgrade card displays:
  - Plan title
  - Prorated price (big)
  - Tooltip breakdown (price, amount_paid, price_difference, effective_price)
  - Upgrade button:
    - Adds `add-to-cart` param for variation/product
    - Includes `switch-subscription`, `item`, `_wcsnonce`, UTM params
- Coupon copy element uses `coupon-copy.js`.

### 7.3 Upgrade Button URL examples
**Variation upgrade**
```
/upgrades/?add-to-cart={variation_id}&switch-subscription={subscription_id}&item={item_id}&_wcsnonce={nonce}&{utm_params}
```
**Bundle upgrade**
```
/upgrades/?add-to-cart={bundle_variation_id}&bundle-upgrade=1&bundle-subscription={subscription_id}&bundle-item={item_id}&_wcsnonce={nonce}&{utm_params}
```

---

## 8. Pricing & Proration Engine

### 8.1 Rules
- **Annual → Annual**: prorate `(new_price - current_price) * (days_remaining / days_in_cycle)`.
- **Annual → Lifetime**: `lifetime_price - current_catalog_price_of_current_plan` (no proration).
- **Monthly special case**: if next payment has passed -> charge full new price; else use WCS helper for current period amount paid.
- **Bundle**: `prorated_price - overlapping credits`, ensure not negative.
- **Zero or negative effective price**: treat as $0 (no negative values).
- Always return numeric float for cart price application.

### 8.2 API
`ProrationEngine::get_prorated_price($subscription_id, $item_id, $target_variation_id, array $options = [])`

Options:
- `'formatted' => false` (default numeric)
- `'apply_discount' => true|false`
- `'discount_type'`, `'discount_value'` — override meta if present

### 8.3 Discount application
If an upgrade mapping defines a discount:
- For `percent`: subtract `(discount_value / 100) * price`
- For `fixed`: subtract `discount_value` from computed upgrade fee
- Apply discount after proration calculation.
- Respect minimum price clamp (≥ 0.0)

---

## 9. Cart & Checkout Integration

### 9.1 Cart Price Override
- Hook `woocommerce_before_calculate_totals` (priority 100).
- For cart items that contain `subscription_switch` metadata or `bundle_upgrade`:
  - Determine target upgrade product/variation.
  - Call `ProrationEngine::get_prorated_price(..., formatted=false)`.
  - Call `$cart_item['data']->set_price( (float) $price );`
  - Store `cf_upgrade_applied` flag in cart item to avoid re-calculation.

### 9.2 Redirect to Checkout
- Use `woocommerce_add_to_cart_redirect` filter to send users directly to checkout for upgrades.
- Provide `redirect_to_checkout` param or always redirect depending on settings.

### 9.3 Cart Metadata
- Add metadata:
  - `'subscription_switch' => ['subscription_id' => X, 'item_id' => Y]`
  - `'bundle_upgrade' => true`
  - `'bundle_upgrade_price' => 150.00`
  - `'recurring_price' => 299.00` (for new recurring product)
- Preserve metadata across checkout (store in order item meta).

### 9.4 Post-payment handling
- Hook `woocommerce_payment_complete` or `woocommerce_order_status_completed`.
- If order contains bundle upgrade:
  - Cancel overlapping subscriptions (change status to `cancelled` effective now).
  - Activate new bundle subscription (set `_is_bundle_subscription` meta).
- For WCS switch flows, let WCS handle subscription switch but ensure order item meta is present to track the upgrade.

---

## 10. Bundle Handling & Overlapping Subscriptions

### 10.1 Detecting Overlap
- For a bundle product, map bundled product IDs and detect user's subscriptions that contain those products.
- Overlap detection requires iterating user subscriptions via `wcs_get_users_subscriptions()` and checking line items.

### 10.2 Credit calculation
- Credit per overlapping subscription:
  - `credit = (subscription_recurring_price / period_days) * days_remaining`
  - Sum credits across overlaps and subtract from bundle prorated price.

### 10.3 Cancellation
- After successful payment, update overlapping subscriptions:
  - `wcs_cancel_subscription( $subscription_id );`
  - Add order note and record the cancellation action for reporting.

---

## 11. REST API

Route namespace: `cf-upgrades/v1`

### Endpoints

- `GET /product/{id}`
  - Returns upgrade mapping for product `id`.
  - Permission: `current_user_can('manage_woocommerce')` or product owner (adjustable).
  - Response: JSON `{ enabled: 'yes'|'no', items: [...] }`
- `POST /validate`
  - Validate mapping payload structure and fields.
  - Permission: `manage_woocommerce`.
  - Accepts mapping payload and returns `{ valid: true }` or `{ valid:false, errors: [...] }`.

Implementation notes:
- Use `register_rest_route()` in `UpgradeRestController`.
- Sanitize and escape all input/output.

---

## 12. Hooks & Filters (Selected)

**Actions**
- `plugins_loaded` — initialize plugin.
- `add_meta_boxes` — add product metabox.
- `save_post_product` — save metabox data.
- `wp_enqueue_scripts` / `admin_enqueue_scripts` — queue assets.
- `init` — capture UTM.
- `woocommerce_before_calculate_totals` — apply cart price overrides.
- `woocommerce_add_to_cart_redirect` — redirect to checkout.
- `woocommerce_payment_complete` — handle post-payment processing.
- `rest_api_init` — register REST routes.

**Filters**
- `cf_upgrades_items_before_save` — mutate data before saving.
- `cf_upgrades_apply_discount` — allow override of discount calculation.
- `cf_upgrades_rest_response` — modify REST output.
- `woocommerce_cart_product_subtotal` — display formatted upgrade price in cart.
- `woocommerce_subscriptions_can_item_be_switched_by_user` — allow bundle switchability.

---

## 13. Security, Validation & Sanitization

- All admin saves must verify nonce and `current_user_can('manage_woocommerce')`.
- Sanitize inputs: `absint()` for IDs, `sanitize_text_field()` for strings, `floatval()` for numeric.
- Validators must ensure:
  - Products exist (`get_post_type()` checks).
  - Variation belongs to parent product (`wc_get_product()` and `$product->get_type()`).
  - Discounts are within sane boundaries (`percent` 0-100, `fixed` >=0).
  - No self-mapping (product cannot map to itself or its own variation unless explicitly allowed by a flag).
- REST endpoints must have permission callbacks.
- Escape all outputs in templates using `esc_html`, `esc_attr`, `esc_url`, and `wp_kses_post` for allowed HTML.

---

## 14. Migration plan from legacy plugin

### 14.1 Goals
- Recreate frontend behaviour while moving mapping to product meta.
- Allow importing the legacy static `$upgrade_plans` matrix into product meta automatically.

### 14.2 Steps
1. **Scan legacy config** (if user provides old plugin files).
2. **Create an importer script** (WP-CLI or admin tool) to:
   - For each legacy mapping entry, map source product / variation to product meta `_cf_upgrades_items` for that product.
   - Preserve discount data where present (legacy may not contain discount; set defaults).
3. **Dry-run mode**: Preview changes before committing.
4. **Logging**: Create a migration log for traceability.
5. **Post-import audit**: Run test suite (manual checks) on sample subscriptions.

---

## 15. Testing Strategy

**Unit tests**
- Validators, Sanitize, ProrationEngine functions.

**Integration tests**
- Cart price override flows (use WP test helpers to simulate cart and subscriptions).
- REST routes.

**End-to-end tests**
- Simulate upgrade flow:
  - User with subscription visits upgrade page -> adds upgrade -> checkout -> payment -> subscription updated.
- Edge cases:
  - Same-day upgrades, zero-price upgrades, overlap with multiple subscriptions.

**Manual QA**
- Visual checks of `template-upgrades.php`.
- Copy coupon UI, tooltip behavior, UTM forwarding.

---

## 16. Performance & Caching

- Keep proration calculations per-request cached using static arrays keyed by `md5("{$subscription_id}-{$target_variation_id}-{$item_id}")`.
- Avoid heavy DB queries in loops; use `wcs_get_subscription()` and product object caching.
- Defer expensive operations (overlap detection) until payment completion where necessary.
- Consider object cache (transients) for repeated read-only lookups (e.g., variation map) in v2.

---

## 17. Developer Guidelines & Extensibility

- Keep small classes; single responsibility.
- Expose filters for critical behavior:
  - `cf_upgrades_items_before_save`
  - `cf_upgrades_proration_result`
  - `cf_upgrades_bundle_credit_calc`
- Follow PSR-like file & class naming conventions; even without Composer, follow folder mapping to namespaces.
- Document all hooks in code-level PHPDoc.

---

## 18. Release & Deployment Notes

- Ship languages (`languages/`) and ensure `load_plugin_textdomain()` is used for translation.
- Provide a single "import legacy mappings" admin tool and document usage.
- Test end-to-end with WC Subscriptions in a staging environment before production.
- Include a `README.md` summarizing user-facing steps.

---

## 19. Appendix — Example Code Snippets

### 19.1 Register shortcode (UpgradePageHandler)
```php
add_shortcode( 'cf_store_upgrade_manager', [ UpgradePageHandler::class, 'render_shortcode' ] );
```

### 19.2 Product meta storage example
```php
update_post_meta( $product_id, '_cf_upgrades_enabled', 'yes' );
update_post_meta( $product_id, '_cf_upgrades_items', $items_array );
```

### 19.3 Apply cart price (CartPriceModifier)
```php
public function apply_price( $cart ) {
    foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
        if ( isset( $cart_item['subscription_switch'] ) ) {
            $price = ProrationEngine::get_prorated_price( ... );
            $cart_item['data']->set_price( (float) $price );
            $cart_item['cf_upgrade_applied'] = true;
        }
    }
}
```

---

## Closing Notes

This architecture document aims to fully capture the legacy plugin's frontend capabilities while migrating the admin mapping into a modern, namespaced plugin. Option B intentionally retains feature parity (UX + pricing rules) and adds modularity, validation, and REST APIs to provide a maintainable, extendable solution.

When you’re ready I can:
- Generate **scaffold files** (metabox template, saver, proration engine) as patch-style Qoder quests,
- Or produce **low-usage Qoder quest prompts** to incrementally create or patch specific files (admin, frontend, cart) with minimal Qoder CPU usage.

Tell me which next step you prefer:
1. Generate patch-style Qoder quests for each changed file (admin + frontend + cart + rest).  
2. Produce full file contents you can paste in (plugin files).  
3. A prioritized sprint backlog with tasks + estimated dev hours.  
