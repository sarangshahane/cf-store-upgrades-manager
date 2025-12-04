# Quick Pricing Reference

## 🎯 Quick Start

```php
use StoreUpgradesManager\Frontend\UpgradePricingDisplay;

$pricing_display = UpgradePricingDisplay::instance();

$result = $pricing_display->get_display_pricing(
    $subscription_id,  // int
    $item_id,          // int
    $product_id,       // int
    $variation_id      // int (0 for simple products)
);

// Result contains:
// - $result['raw_price']         → float (for cart)
// - $result['formatted_price']   → string (for display)
// - $result['breakdown']         → array (detailed info)
```

## 📊 Breakdown Types

### Annual Proration
```php
$breakdown = [
    'type'                      => 'annual_proration',
    'new_price'                 => 99.00,
    'new_price_formatted'       => '$99.00',
    'current_price'             => 49.00,
    'current_price_formatted'   => '$49.00',
    'proration_credit'          => 25.00,
    'proration_credit_formatted' => '$25.00',
    'days_remaining'            => 180,
    'days_in_cycle'             => 365,
    'next_payment'              => '2025-06-01',
    'renewal_date'              => '2025-06-01',
];
```

### Lifetime
```php
$breakdown = [
    'type'                => 'lifetime',
    'new_price'           => 499.00,
    'new_price_formatted' => '$499.00',
    'current_price'       => 99.00,
    'upgrade_fee'         => 400.00,
    'upgrade_fee_formatted' => '$400.00',
    'payment_date'        => 'December 3, 2025',
    'is_one_time'         => true,
];
```

### Bundle
```php
$breakdown = [
    'type'                        => 'bundle',
    'bundle_price'                => 299.00,
    'bundle_price_formatted'      => '$299.00',
    'subscription_credit'         => 50.00,
    'subscription_credit_formatted' => '$50.00',
    'overlapping_credits'         => 30.00,
    'overlapping_credits_formatted' => '$30.00',
    'total_credits'               => 80.00,
    'total_credits_formatted'     => '$80.00',
];
```

## 🔧 Methods Overview

| Method | Purpose | Returns |
|--------|---------|---------|
| `get_display_pricing()` | Main entry point | Full pricing array |
| `get_prorated_amount()` | Annual subscriptions | Pricing array |
| `get_lifetime_amount()` | Lifetime products | Pricing array |
| `get_bundle_amount()` | Bundle products | Pricing array |

## 🎨 Template Usage

### Basic Display
```php
<div class="price">
    <?php echo $option['prorated_price']; ?>
</div>
```

### Enhanced Breakdown
```php
<?php if ( ! empty( $option['pricing_breakdown'] ) ) : ?>
    <?php $breakdown = $option['pricing_breakdown']; ?>
    
    <!-- Display type-specific fields -->
    <?php if ( $breakdown['type'] === 'annual_proration' ) : ?>
        Days Remaining: <?php echo $breakdown['days_remaining']; ?>
    <?php endif; ?>
<?php endif; ?>
```

## 🚨 Error Handling

All methods return same structure even on error:
```php
[
    'raw_price'       => 0.0,
    'formatted_price' => '$0.00',
    'breakdown'       => [
        'type'  => 'fallback',
        'error' => 'Product not found'
    ]
]
```

## 🏷️ Product Type Detection

### Mark as Lifetime
```php
update_post_meta($product_id, '_is_lifetime', 'yes');
// or
update_post_meta($variation_id, '_is_lifetime', 'yes');
```

### Mark as Bundle
```php
update_post_meta($product_id, '_is_bundle', 'yes');
// or use product type 'bundle'/'woocommerce-bundle'
```

## 📝 Common Patterns

### Get Price for Display
```php
$pricing = $pricing_display->get_display_pricing(...);
echo $pricing['formatted_price']; // "$75.00"
```

### Get Price for Cart
```php
$pricing = $pricing_display->get_display_pricing(...);
$cart_item['data']->set_price($pricing['raw_price']); // 75.00
```

### Check Pricing Type
```php
$pricing = $pricing_display->get_display_pricing(...);
if ($pricing['breakdown']['type'] === 'annual_proration') {
    // Show proration details
}
```

### Access Breakdown Data
```php
$breakdown = $pricing['breakdown'];
echo $breakdown['proration_credit_formatted']; // "$25.00"
echo $breakdown['days_remaining']; // 180
```

## ⚡ Performance Tips

1. **Cache Results**: Pricing calculations can be expensive
   ```php
   $cache_key = "pricing_{$subscription_id}_{$product_id}";
   $pricing = get_transient($cache_key);
   if (!$pricing) {
       $pricing = $pricing_display->get_display_pricing(...);
       set_transient($cache_key, $pricing, HOUR_IN_SECONDS);
   }
   ```

2. **Batch Requests**: Get pricing for multiple products at once
   ```php
   foreach ($upgrade_options as $option) {
       $option['pricing'] = $pricing_display->get_display_pricing(...);
   }
   ```

## 🔍 Debugging

### Enable WCS Debug Mode
```php
define('WCS_DEBUG', true);
```

### Check Breakdown
```php
$pricing = $pricing_display->get_display_pricing(...);
error_log(print_r($pricing['breakdown'], true));
```

### Verify Product Type
```php
$is_lifetime = get_post_meta($product_id, '_is_lifetime', true);
$is_bundle = get_post_meta($product_id, '_is_bundle', true);
error_log("Lifetime: $is_lifetime, Bundle: $is_bundle");
```

## 📚 Related Documentation

- `PRICING-DISPLAY-IMPLEMENTATION.md` - Full technical details
- `PRICING-LAYER-SUMMARY.md` - Implementation summary
- `FRONTEND-FLOW.md` - Frontend logic requirements
- `FRONTEND-IMPLEMENTATION.md` - Template implementation

## ✅ Validation Checklist

- [ ] WooCommerce Subscriptions installed and active
- [ ] Product has upgrade options configured
- [ ] Subscription is active with valid next payment
- [ ] Product types are marked correctly (_is_lifetime, _is_bundle)
- [ ] Metabox discounts are configured if needed
- [ ] Template has pricing_breakdown support

## 🎯 Key Features

✅ WCS_Switch_Cart_Item integration  
✅ Accurate per-day proration  
✅ Lifetime catalog pricing  
✅ Bundle subscription credits  
✅ Overlapping subscription detection  
✅ Complete error handling  
✅ Formatted & raw prices  
✅ Comprehensive breakdowns  
✅ Production-ready  
