Here is the plan created by qoder.

# Frontend Upgrade Logic Migration Plan

## 1. Files to Create (5)

| File | Purpose |
|------|---------|
| `includes/frontend/class-upgrade-page-handler.php` | Shortcode handler and template rendering logic |
| `includes/frontend/class-upgrade-pricing-display.php` | Frontend pricing calculation and formatting |
| `templates/upgrade-options.php` | Main upgrade UI template (plan cards, buttons) |
| `assets/css/upgrade-page.css` | Upgrade page styles (cards, tooltips, layout) |
| `assets/js/coupon-copy.js` | Coupon code clipboard functionality |

## 2. Files to Update (3)

| File | Changes Required |
|------|------------------|
| Main plugin file | Register shortcode, enqueue assets, hook frontend handlers |
| `includes/class-cart-price-modifier.php` | Port cart price override logic from old shortcodes class |
| `includes/class-utm-tracker.php` | Port UTM parameter preservation logic |

## 3. Data Sources Needed (5)

| Data Source | Source Location | Purpose |
|-------------|-----------------|---------|
| `$variation_id_map` | Utils class, 56 product mappings | Map variation IDs to plan names for display |
| `$upgrade_plans` | Utils class, 30+ upgrade paths | Determine which plans can upgrade to which |
| `$lifetime_plans` | Utils class, 12 variations | Identify lifetime products for special handling |
| `$woo_toolkit_plans` | Utils class, bundle IDs | Identify bundle products vs variations |
| Pricing calculation functions | Utils class methods | `get_product_pricing_data()`, `get_prorated_upgrade_price()` |

## 4. Frontend Responsibilities to Port (5)

| Responsibility | From Old Plugin | Key Details |
|----------------|-----------------|-------------|
| Shortcode registration | `CF_Store_Custom_Upgrade_Shortcodes::custom_upgrade()` | `[cf_store_custom_upgrade]` - handles login, params, template routing |
| Template rendering | `template-upgrades.php` | Renders plan cards, tooltips, pricing sections for variations and bundles |
| Upgrade button generation | `add_upgrade_button_for_single_items()` | Adds "Upgrade" button in My Account subscriptions table |
| URL parameter handling | Shortcode class | Detects `switch-subscription`, `item`, `bundle-subscription` params |
| Asset enqueuing | `enqueue_scripts()` | Load `public.css` and `coupon-copy.js` on upgrade page |

## 5. Cart/Checkout Responsibilities to Port (5)

| Responsibility | From Old Plugin | Key Details |
|----------------|-----------------|-------------|
| Cart price override | `modify_cart_item_price()` hook at priority 100 | Inject prorated upgrade price as numeric float (NOT formatted string) |
| Switch URL modification | `modify_subscription_switch_link_url()` | Point WCS switch links to custom upgrade page |
| Checkout redirect | `woocommerce_add_to_cart_redirect` filters | Force redirect to checkout for upgrades and bundles |
| Cart metadata injection | `inject_bundle_switch_context()` for bundles | Add `bundle_upgrade`, `subscription_switch` metadata |
| Cart subtotal display | `get_formatted_product_subtotal()` filter | Display upgrade pricing in cart with proper formatting |

## 6. Required Hooks (5)

| Hook | Priority | Handler Purpose |
|------|----------|-----------------|
| `woocommerce_before_calculate_totals` | 100 | Set cart item prices to prorated upgrade amounts |
| `woocommerce_add_to_cart_redirect` | 10 | Redirect upgrades directly to checkout |
| `woocommerce_my_subscriptions_actions` | 10 | Add "Upgrade" button in My Account subscriptions |
| `woocommerce_subscriptions_switch_url` | 12 | Override WCS switch URL to point to custom page |
| `woocommerce_cart_product_subtotal` | 20 | Display formatted upgrade price in cart |

## 7. Blocking Items (3)

| Blocker | Description | Resolution Required |
|---------|-------------|---------------------|
| Pricing calculation dependency | Frontend display requires Utils class pricing methods (`get_product_pricing_data()`, `get_prorated_upgrade_price()`) | Port or reference Utils pricing logic before frontend rendering |
| Cart price format constraint | Cart prices MUST be numeric floats, NOT formatted strings - impacts all price setting code | Ensure `get_prorated_upgrade_price()` called with `formatted_price = false` |
| WooCommerce settings integration | Upgrade page URL configured via WooCommerce > Settings > Products > CF Store Upgrades Page setting | Add settings field or use hardcoded page detection (`is_upgrades_page()`) |