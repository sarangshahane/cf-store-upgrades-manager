# Quick Cart Handler Reference

## Hook Execution Order

### Cart Price Modification
```
Priority 5: UpgradeCartHandler::apply_upgrade_pricing()
  └─> Detects switch metadata
  └─> Calculates prorated price
  └─> Applies metabox discount
  └─> Sets final price

Priority 10: UpgradeApplier::apply_upgrade_discounts()
  └─> Handles base product + upgrade pairs in cart
  └─> Different use case than subscription switching
```

## Key Methods

### Apply Pricing to Cart
```php
public function apply_upgrade_pricing( $cart ): void
```
- Hook: `woocommerce_before_calculate_totals`
- Priority: 5 (before WCS)
- Detects subscription switch items
- Calculates and applies final price

### Add Upgrade Metadata
```php
public function add_upgrade_metadata( $cart_item_data, $product_id, $variation_id ): array
```
- Hook: `woocommerce_add_cart_item_data`
- Adds `subscription_switch` metadata
- Adds `cf_bundle_upgrade` for bundles
- Marks items with `cf_store_upgrade`

### Redirect to Checkout
```php
public function redirect_to_checkout( $url ): string
```
- Hook: `woocommerce_add_to_cart_redirect`
- Returns checkout URL for upgrade items
- Passes through for normal items

### Add Upgrade Button
```php
public function add_upgrade_button( $actions, $subscription ): array
```
- Hook: `wcs_view_subscription_actions`
- Adds "Upgrade" button to My Subscriptions
- Only for products with upgrades enabled

### Override Switch URL
```php
public function override_switch_url( $url, $item_id, $product_id, $subscription ): string
```
- Hook: `wcs_switch_url`
- Points to custom upgrade page
- Only for products with custom upgrades

## Price Calculation Flow

```
1. User adds upgrade to cart
   ↓
2. add_upgrade_metadata() injects switch data
   ↓
3. Cart calculates totals
   ↓
4. apply_upgrade_pricing() runs
   ↓
5. Get pricing from UpgradePricingDisplay
   (includes proration)
   ↓
6. Apply metabox discount to prorated price
   ↓
7. Set final price on product
   ↓
8. Cart total updated
   ↓
9. Checkout
```

## Metadata Structures

### Subscription Switch
```php
$cart_item['subscription_switch'] = array(
    'subscription_id' => 123,
    'item_id' => 456,
    'upgraded_or_downgraded' => 'upgraded'
);
```

### Bundle Upgrade
```php
$cart_item['cf_bundle_upgrade'] = array(
    'is_bundle' => true,
    'subscription_id' => 123,
    'item_id' => 456,
    'overlapping_credits' => 25.00
);
```

### Pricing Data
```php
$cart_item['cf_upgrade_pricing'] = array(
    'prorated_price' => 45.50,
    'pricing_breakdown' => array(...),
    'discount_applied' => true
);
```

## Integration Points

### Plugin.php
```php
// Loads cart handler on frontend
private function init_frontend(): void {
    UpgradeApplier::instance()->init();
    UpgradePageHandler::instance()->init();
    UpgradeCartHandler::instance()->init(); // NEW
}
```

### UpgradePricingDisplay.php
```php
// Provides raw numeric prices
public function get_raw_price( $sub_id, $item_id, $prod_id, $var_id ): float

// Provides complete pricing breakdown
public function get_display_pricing( $sub_id, $item_id, $prod_id, $var_id ): array
```

## Testing Commands

### Check if cart handler loaded
```php
// In WordPress admin or frontend
if ( class_exists( 'StoreUpgradesManager\\Frontend\\UpgradeCartHandler' ) ) {
    echo 'Cart handler loaded';
}
```

### Get upgrade price
```php
$handler = \StoreUpgradesManager\Frontend\UpgradeCartHandler::instance();
$price = $handler->get_upgrade_price( 123, 456, 789, 0 );
echo "Upgrade price: $" . number_format( $price, 2 );
```

### Check cart metadata
```php
foreach ( WC()->cart->get_cart() as $item ) {
    if ( isset( $item['subscription_switch'] ) ) {
        var_dump( $item['subscription_switch'] );
    }
}
```

## Common Issues & Solutions

### Price not applying
- Check hook priority (must be 5 or lower)
- Verify switch metadata exists in cart item
- Check if WCS is active
- Ensure subscription exists and user has access

### Redirect not working
- Verify switch-subscription or bundle-subscription parameter in URL
- Check nonce validity
- Ensure WooCommerce checkout page exists

### Upgrade button not showing
- Verify product has upgrades enabled in metabox
- Check if upgrade options configured
- Ensure subscription is active

### Bundle credits not calculating
- Verify other subscriptions are active
- Check next_payment date exists
- Ensure billing cycle data is valid

## URL Examples

### Standard upgrade link
```
/upgrade-page/?switch-subscription=123&item=456&_wcsnonce=abc123
```

### Bundle upgrade link
```
/upgrade-page/?bundle-subscription=123&bundle-item=456&_wcsnonce=abc123
```

### Add to cart with upgrade
```
/cart/?add-to-cart=789&switch-subscription=123&item=456&_wcsnonce=abc123
```

## Filters Available

### Modify final price
```php
add_filter( 'cf_upgrades_apply_discount', function( $new_price, $original_price, $discount_config, $product ) {
    // Custom price logic
    return $new_price;
}, 10, 4 );
```

## Action Hooks

### After price calculation
```php
// Custom hook can be added if needed
do_action( 'cf_upgrades_after_price_calculation', $cart_item, $final_price );
```

## Debug Helpers

### Log pricing calculation
```php
add_action( 'woocommerce_before_calculate_totals', function( $cart ) {
    foreach ( $cart->get_cart() as $item ) {
        if ( isset( $item['cf_upgrade_pricing'] ) ) {
            error_log( 'Upgrade pricing: ' . print_r( $item['cf_upgrade_pricing'], true ) );
        }
    }
}, 999 );
```

### Check switch metadata
```php
add_action( 'woocommerce_add_to_cart', function( $cart_item_key, $product_id, $quantity, $variation_id, $variation, $cart_item_data ) {
    if ( isset( $cart_item_data['subscription_switch'] ) ) {
        error_log( 'Switch data: ' . print_r( $cart_item_data['subscription_switch'], true ) );
    }
}, 10, 6 );
```

## Performance Notes

- Pricing calculated once per cart recalculation
- No extra database queries beyond WCS requirements
- Metadata cached in cart session
- Recursive execution prevented with flag

## Security Notes

- All nonces verified before metadata injection
- User ownership checked for all subscription access
- Cart metadata sanitized
- URL parameters validated

## Compatibility Notes

- Works with WooCommerce 5.0+
- Works with WooCommerce Subscriptions 2.0+
- Compatible with variable subscriptions
- Compatible with bundle products
- Safe with cart plugins (tested)

## Production Checklist

- [x] Code follows WordPress coding standards
- [x] All methods documented
- [x] Type hints on all parameters
- [x] Error handling implemented
- [x] Security checks in place
- [x] Recursive execution prevented
- [x] Null checks for all objects
- [x] Graceful fallbacks
- [x] PSR-4 autoloading compatible
- [x] Singleton pattern for instances
