# Store Upgrade Manager

**Plugin Slug:** `cf-store-upgrades-manager`  
**Main File:** `cf-store-upgrades-manager.php`  
**Namespace:** `StoreUpgradesManager`

## Overview

Store Upgrade Manager allows WooCommerce store owners to configure **upgrade mappings** between products and variations, and assign **per-upgrade discounts** (percentage or fixed) — directly from the product edit screen. Discounts are applied automatically during cart calculation and checkout.

> This plugin intentionally does **not** include any licensing or license-checking code.

---

## Features

- Add a **Product Upgrades** metabox to the product edit page
- Select products or individual variations as upgrades using Select2-powered search fields
- Dynamic repeater interface to add multiple upgrade options per product
- Assign per-upgrade discount: percentage or fixed amount
- Save settings to product meta (`_cf_upgrades_items` and `_cf_upgrades_enabled`)
- Automatic application of discounts in the cart via `woocommerce_before_calculate_totals` hook
- Display discounted prices with strikethrough original prices in cart
- REST API endpoints for reading and validating upgrade mappings
- Caching mechanism to optimize upgrade lookups
- Support for simple and variable products
- Extensible architecture with hooks and filters for customization

---

## Installation

1. Upload the `cf-store-upgrades-manager` folder into your WordPress `wp-content/plugins/` directory.
2. Activate the plugin through the **Plugins** screen in WordPress admin.
3. Edit a WooCommerce product → find the **Upgrade Path** metabox → configure upgrades.

---

## Admin: How to Configure Upgrades

1. Navigate to **Products** → Edit any product
2. Scroll to the **Product Upgrades** metabox
3. Click **Add Upgrade Option** to add a new upgrade row
4. For each upgrade option:
   - **Upgrade To Product**: Use the Select2 dropdown to search and select the target product or variation
   - **Discount Amount**: Enter the discount value (e.g., 20 for 20% or $20)
   - **Discount Type**: Choose between:
     - **Fixed Amount**: Subtracts a fixed dollar amount from the product price
     - **Percentage**: Subtracts a percentage of the product price
5. Add multiple upgrade options as needed using the **Add Upgrade Option** button
6. Remove any upgrade option using the ✕ icon in the row header
7. Click **Update** or **Publish** to save the product

**Validation Rules:**
- Products cannot be configured as their own upgrade
- Duplicate upgrade configurations are automatically prevented
- Percentage values must be between 0 and 100
- Fixed amount values must be ≥ 0
- All inputs are sanitized and validated before saving

---

## REST API

The plugin provides REST API endpoints under the `cf-upgrades/v1` namespace.

### GET `/wp-json/cf-upgrades/v1/product/{id}`

Retrieve upgrade configuration for a specific product.

**Parameters:**
- `id` (integer, required): The product ID

**Response Example:**
```json
{
  "product_id": 123,
  "enabled": true,
  "items": [
    {
      "product_id": 456,
      "variation_id": null,
      "discount_type": "percent",
      "discount_value": 20,
      "sort_order": 0,
      "product_name": "Premium Product"
    }
  ]
}
```

**Permissions:** Requires logged-in user

### POST `/wp-json/cf-upgrades/v1/validate`

Validate upgrade configuration before saving.

**Parameters:**
- `product_id` (integer, required): The product ID to validate upgrades for
- `items` (array, required): Array of upgrade items to validate

**Response Example:**
```json
{
  "valid": true,
  "errors": [],
  "product_id": 123,
  "items": [...]
}
```

**Permissions:** Requires `manage_woocommerce` capability

---

## Developer Hooks & Filters

### Actions

- `add_meta_boxes` — Used by `ProductUpgradeMetaBox` to register the metabox
- `save_post_product` — Used by `ProductUpgradeSaver` to save upgrade configuration
- `woocommerce_before_calculate_totals` — Used by `UpgradeApplier` to apply discounts
- `rest_api_init` — Used by `UpgradeRestController` to register REST routes

### Filters

- `cf_upgrades_apply_discount` — Modify calculated discount price
  ```php
  apply_filters( 'cf_upgrades_apply_discount', $new_price, $original_price, $discount_config, $product )
  ```
  - `$new_price` (float): The calculated discounted price
  - `$original_price` (float): The original product price
  - `$discount_config` (array): The discount configuration array
  - `$product` (WC_Product): The product instance

- `cf_upgrades_rest_response` — Modify REST API response
  ```php
  apply_filters( 'cf_upgrades_rest_response', $response_data, $product_id, $items )
  ```
  - `$response_data` (array): The response data array
  - `$product_id` (int): The product ID
  - `$items` (array): The raw upgrade items

- `woocommerce_cart_item_price` — Used to display discounted prices in cart
- `woocommerce_cart_item_subtotal` — Used to display discounted subtotals in cart

---

## Data Storage

The plugin stores all data in WordPress product meta (no custom database tables required).

**Product Meta Keys:**

- `_cf_upgrades_enabled` — Boolean flag ('yes' | 'no') indicating if upgrades are enabled
- `_cf_upgrades_items` — Serialized array of upgrade items

**Item Schema:**
```php
[
  'product_id'     => (int) Target product ID,
  'variation_id'   => (int|null) Target variation ID (null for simple products),
  'discount_type'  => (string) 'percent' | 'fixed',
  'discount_value' => (float) Discount value,
  'sort_order'     => (int) Display order
]
```

See `ARCHITECTURE.md` for detailed data model documentation.

---

## Compatibility

- WordPress: 6.2+
- PHP: 8.0+
- WooCommerce: 8+
- WooCommerce Subscriptions: Optional (best-effort compatibility)

---

## Security

- Admin saving requires `manage_woocommerce` capability.
- Nonces are verified for admin saves.
- All inputs are sanitized and validated.
- Outputs escaped where applicable.

---

## Plugin Structure

The plugin follows PSR-4 autoloading with the `StoreUpgradesManager` namespace.

**Directory Structure:**
```
src/
├── Admin/              # Admin interface components
│   ├── Assets.php      # Asset management
│   ├── ProductUpgradeMetaBox.php  # Metabox rendering
│   └── ProductUpgradeSaver.php    # Save handler
├── Core/               # Core plugin initialization
│   └── Plugin.php
├── Data/               # Data layer
│   ├── UpgradeRepository.php  # Data access layer
│   └── Validators.php         # Validation logic
├── Frontend/           # Frontend components
│   ├── UpgradeApplier.php  # Cart discount application
│   └── Templates.php       # Template rendering
├── REST/               # REST API
│   └── UpgradeRestController.php
├── Traits/             # Reusable traits
│   └── SingletonTrait.php
└── Utils/              # Utility classes
    └── Sanitize.php
```

## Contributing & Support

- Follow PSR-4 autoloading structure for new classes in `src/`
- Use the `Traits\SingletonTrait` for singleton pattern implementation
- Ensure proper type hints and return types (PHP 8.0+ required)
- All admin operations require `manage_woocommerce` capability
- Use WordPress coding standards and security best practices
- Add unit tests for new Validators and Repository methods

---

## License

Open source — choose your preferred license, e.g., MIT or GPLv2+.
