# Frontend Entry Subsystem Documentation

## Overview

The frontend entry subsystem provides a complete user-facing upgrade experience through the `[store_upgrades]` shortcode. This implementation follows the routing logic specified in FRONTEND-FLOW.md.

## Files Added/Modified

### New Files Created

1. **src/Frontend/UpgradePageHandler.php**
   - Main shortcode handler
   - Manages routing logic and URL parameter parsing
   - Handles login checks, subscription listing, and upgrade options display

2. **assets/css/frontend.css**
   - Complete styling for upgrade pages
   - Responsive design for mobile/tablet
   - Login form, subscription list, and upgrade card styles

3. **assets/js/frontend.js**
   - Coupon copy functionality
   - Tooltip interactions
   - Loading states for upgrade buttons

4. **templates/upgrade-options.php**
   - Template for displaying upgrade options
   - Shows upgrade cards with pricing
   - Supports WooCommerce Subscriptions integration

### Modified Files

1. **src/Core/Plugin.php**
   - Added import for `UpgradePageHandler`
   - Initialize `UpgradePageHandler` in `init_frontend()` method

2. **src/Frontend/Templates.php**
   - Added `load_template()` method for safe template loading
   - Theme override support
   - Template data filtering

## Shortcode Usage

### Basic Shortcode

```
[store_upgrades]
```

Add this shortcode to any page where you want to display the upgrade interface.

### Routing Logic

The shortcode automatically handles three views:

#### 1. Login Form (Not Logged In)
- Displays when user is not authenticated
- Shows WordPress login form
- Redirects back to upgrade page after login

#### 2. Subscription List (No Parameters)
- Displays all user subscriptions
- Shows "Upgrade" button for products with upgrade options
- Each button links to upgrade options view

#### 3. Upgrade Options (With Parameters)
- **Regular Upgrade**: `?switch-subscription={sub_id}&item={item_id}&_wcsnonce={nonce}`
- **Bundle Upgrade**: `?bundle-subscription={sub_id}&bundle-item={item_id}&_wcsnonce={nonce}`

## URL Parameters

### Supported Parameters

| Parameter | Type | Description |
|-----------|------|-------------|
| `switch-subscription` | int | Subscription ID for regular upgrades |
| `item` | int | Subscription item ID for regular upgrades |
| `bundle-subscription` | int | Subscription ID for bundle upgrades |
| `bundle-item` | int | Subscription item ID for bundle upgrades |
| `_wcsnonce` | string | Security nonce for WooCommerce Subscriptions |

### Parameter Parsing

All parameters are sanitized using:
- `absint()` for numeric IDs
- `sanitize_text_field()` for nonce values

## Security Features

1. **Login Check**: Only logged-in users can view subscriptions and upgrade options
2. **Nonce Verification**: All upgrade requests verify WooCommerce Subscriptions nonce
3. **Ownership Verification**: Users can only view/upgrade their own subscriptions
4. **Sanitized Output**: All HTML output is escaped using `esc_html()`, `esc_url()`, `esc_attr()`

## Template System

### Theme Override Support

Templates can be overridden by placing them in your theme:

```
your-theme/
  ├── store-upgrades-manager/
  │   └── upgrade-options.php
  └── cf-store-upgrades-manager/
      └── upgrade-options.php
```

### Template Locations (Priority Order)

1. Theme directory: `{theme}/store-upgrades-manager/{template}.php`
2. Theme directory: `{theme}/cf-store-upgrades-manager/{template}.php`
3. Plugin directory: `{plugin}/templates/{template}.php`

### Available Template Variables

In `upgrade-options.php`:

- `$subscription` - WC_Subscription object
- `$item` - WC_Order_Item object
- `$product_id` - Current product ID
- `$variation_id` - Current variation ID (if applicable)
- `$upgrade_options` - Array of available upgrade options
- `$is_bundle` - Boolean indicating bundle upgrade
- `$params` - Sanitized URL parameters

## Upgrade Options Data Structure

Each upgrade option contains:

```php
array(
    'product_id'      => 123,
    'variation_id'    => 456,
    'product'         => WC_Product object,
    'discount_type'   => 'percent' or 'fixed',
    'discount_value'  => 20.0,
    'sort_order'      => 10,
)
```

## Hooks & Filters

### Actions

- `cf_upgrades_before_upgrade_button` - Before upgrade button in card
- `cf_upgrades_after_upgrade_options` - After all upgrade options

### Filters

- `cf_upgrades_template_data` - Modify template data before rendering
- `cf_upgrades_template_path` - Override template file path
- `cf_upgrades_add_to_cart_url` - Modify upgrade button URL

## Asset Enqueuing

Assets are conditionally loaded only on pages with the `[store_upgrades]` shortcode.

### CSS Dependencies
- None (standalone)

### JS Dependencies
- jQuery (WordPress core)

### Localized Data
```javascript
cfStoreUpgrades = {
    ajaxUrl: '/wp-admin/admin-ajax.php',
    nonce: 'generated-nonce'
}
```

## Integration with WooCommerce Subscriptions

The system integrates with:
- `wcs_get_users_subscriptions()` - Get user subscriptions
- `wcs_get_subscription()` - Get single subscription
- `WC_Subscriptions_Product::get_price_string()` - Display recurring price
- Nonce: `wcs_switch_request` - WooCommerce Subscriptions security

## Usage Example

### Step 1: Create Upgrade Page

1. Create new page: "Account Upgrades"
2. Add shortcode: `[store_upgrades]`
3. Publish page

### Step 2: Configure Upgrade Paths

1. Edit product in WooCommerce
2. Scroll to "CF Store Upgrades" metabox
3. Add upgrade products with discounts
4. Save product

### Step 3: User Flow

1. User logs in
2. Navigates to upgrade page
3. Sees list of their subscriptions
4. Clicks "Upgrade" on a subscription
5. Views available upgrade options
6. Clicks "Upgrade Now" to add to cart

## CSS Classes Reference

### Main Containers
- `.cf-store-upgrade-options` - Main wrapper
- `.cf-store-subscriptions-list` - Subscription list view
- `.cf-store-upgrade-cards` - Grid of upgrade cards

### Components
- `.cf-store-subscription-item` - Single subscription
- `.cf-store-upgrade-card` - Single upgrade option
- `.cf-store-user--login-form` - Login form wrapper
- `.cf-upgrade-button` - Upgrade action button
- `.cf-store-price-tooltip` - Price info tooltip

### States
- `.loading` - Loading state for buttons
- `.copied` - Success state for copy button
- `.active` - Active tooltip (mobile)

## JavaScript API

### Global Object: `CFStoreUpgrades`

```javascript
// Initialize all components
CFStoreUpgrades.init();

// Show loading overlay
CFStoreUpgrades.showLoading();

// Hide loading overlay
CFStoreUpgrades.hideLoading();
```

## Troubleshooting

### Shortcode Not Working

1. Check if user is logged in
2. Verify WooCommerce Subscriptions is active
3. Check for PHP errors in debug log
4. Ensure product has upgrade paths configured

### Assets Not Loading

1. Check if shortcode is present on page
2. Verify file paths in browser console
3. Check file permissions (644 for files)
4. Clear WordPress and browser cache

### Upgrade Options Not Showing

1. Verify product has `_cf_upgrades_enabled` meta set to 'yes'
2. Check `_cf_upgrades_items` meta contains valid data
3. Ensure upgrade products exist and are published
4. Check user has active subscription

## Performance Considerations

- Template caching uses theme's `locate_template()` function
- Upgrade options cached per product during request
- Assets only loaded on pages with shortcode
- Minimal database queries (uses WooCommerce cache)

## Extensibility

### Custom Template Variables

```php
add_filter( 'cf_upgrades_template_data', function( $data, $template_name ) {
    if ( 'upgrade-options' === $template_name ) {
        $data['custom_field'] = 'custom_value';
    }
    return $data;
}, 10, 2 );
```

### Custom Upgrade Button URL

```php
add_filter( 'cf_upgrades_add_to_cart_url', function( $url, $option, $subscription, $item ) {
    // Add custom parameters
    return add_query_arg( 'custom_param', 'value', $url );
}, 10, 4 );
```

### Additional Content After Options

```php
add_action( 'cf_upgrades_after_upgrade_options', function( $subscription, $item, $upgrade_options ) {
    echo '<div class="custom-content">Custom content here</div>';
}, 10, 3 );
```

## Future Enhancements

Potential additions (not yet implemented):
- UTM parameter tracking
- Proration calculation display
- Bundle overlap detection
- Cart price modifications
- Checkout redirect logic

These will be implemented in subsequent phases as described in FRONTEND-FLOW.md and ARCHITECTURE.md.
