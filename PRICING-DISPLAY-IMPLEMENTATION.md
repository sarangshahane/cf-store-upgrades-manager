# Pricing Display Layer Implementation

## Overview
Comprehensive pricing calculation layer that unifies proration, lifetime, and bundle price logic for the CF Store Upgrades Manager plugin.

## Files Created

### 1. `src/Frontend/UpgradePricingDisplay.php`
**Purpose**: Central pricing calculation engine for all upgrade types.

**Key Features**:
- ✅ Annual subscription proration using `WCS_Switch_Cart_Item`
- ✅ Lifetime product catalog price differences
- ✅ Bundle pricing with overlapping subscription credits
- ✅ Production-ready error handling and fallbacks
- ✅ Comprehensive pricing breakdowns

**Public Methods**:

#### `get_display_pricing( $subscription_id, $item_id, $product_id, $variation_id )`
Returns complete pricing data with raw and formatted values.

**Return Structure**:
```php
[
    'raw_price'       => float,         // Numeric price for cart
    'formatted_price' => string,        // WC formatted price
    'breakdown'       => [
        'type'                => string, // 'annual_proration', 'lifetime', 'bundle'
        'new_price'           => float,
        'new_price_formatted' => string,
        'current_price'       => float,
        'proration_credit'    => float,
        'days_remaining'      => int,
        'next_payment'        => string,
        'renewal_date'        => string,
        // ... additional fields based on type
    ]
]
```

#### `get_prorated_amount( ... )`
Calculates annual subscription upgrade using WCS proration logic.

**Implementation**:
1. Creates `WCS_Switch_Cart_Item` instance
2. Calculates days remaining in billing cycle
3. Computes proration credit: `(current_price × days_remaining) / days_in_cycle`
4. Returns: `(new_price - current_price) - proration_credit`

**Edge Cases Handled**:
- Missing next payment timestamp → uses subscription end date
- WCS class not available → fallback calculation
- Exception in WCS_Switch_Cart_Item → simple proration fallback

#### `get_lifetime_amount( ... )`
Calculates lifetime product upgrade using catalog price difference.

**Implementation**:
1. Get new product price from catalog
2. Get current product price from catalog
3. Calculate: `upgrade_fee = new_price - current_price`
4. If `upgrade_fee < 0.01` → return full new price

**Key Difference**: No proration—uses catalog prices directly.

#### `get_bundle_amount( ... )`
Calculates bundle upgrade with subscription credits.

**Implementation**:
1. Get bundle price
2. Calculate current subscription credit (time-based)
3. Calculate overlapping subscription credits (for multi-sub users)
4. Return: `bundle_price - total_credits`

**Overlapping Credits Logic**:
- Iterates through user's active subscriptions
- Calculates prorated credit for each
- Sums all credits for final bundle price

## Files Updated

### 2. `src/Frontend/UpgradePageHandler.php`
**Changes**:
- Added `UpgradePricingDisplay` instance
- Updated `prepare_upgrade_options_data()` to use pricing display layer
- Now passes `pricing_breakdown` array to template

**Before**:
```php
// Simple proration calculation
$proration_credit = $this->calculate_proration_credit(...);
$prorated_price = $price_difference - $proration_credit;
```

**After**:
```php
// Use pricing display layer
$pricing_data = $this->pricing_display->get_display_pricing(
    $subscription_id,
    $item_id,
    $product_id,
    $variation_id
);

$raw_price = $pricing_data['raw_price'];
$breakdown = $pricing_data['breakdown'];
```

**Benefits**:
- Centralized pricing logic
- Consistent calculations across all upgrade types
- Complete breakdown data for display
- Production-ready error handling

### 3. `src/Frontend/Templates.php`
**No changes required** - already supports passing arbitrary data to templates via `load_template()` method.

### 4. `templates/upgrade-options.php`
**Changes**:
- Enhanced tooltip breakdown to use `pricing_breakdown` array
- Added fallback to basic breakdown if enhanced data unavailable
- Supports displaying additional fields:
  - Days remaining in cycle
  - Overlapping subscription credits (bundles)
  - Enhanced formatted prices

**Variation Upgrade Tooltip** (lines 108-157):
```php
<?php if ( ! empty( $option['pricing_breakdown'] ) ) : ?>
    <div class="breakdown-row">
        <span class="label">New Plan Price:</span>
        <span class="value"><?php echo $breakdown['new_price_formatted']; ?></span>
    </div>
    <?php if ( ! empty( $breakdown['days_remaining'] ) ) : ?>
        <div class="breakdown-row info">
            <span class="label">Days Remaining:</span>
            <span class="value"><?php echo number_format( $breakdown['days_remaining'], 0 ); ?></span>
        </div>
    <?php endif; ?>
<?php else : ?>
    <!-- Fallback to basic breakdown -->
<?php endif; ?>
```

**Bundle Upgrade Tooltip** (lines 285-327):
```php
<?php if ( ! empty( $breakdown['overlapping_credits'] ) ) : ?>
    <div class="breakdown-row credit">
        <span class="label">Other Subscriptions Credit:</span>
        <span class="value">-<?php echo $breakdown['overlapping_credits_formatted']; ?></span>
    </div>
<?php endif; ?>
```

## Pricing Logic Details

### Annual Proration Flow

1. **Create Switch Item**:
   ```php
   $switch_item = new WCS_Switch_Cart_Item(
       ['product_id' => ..., 'variation_id' => ...],
       $subscription,
       $order_item
   );
   ```

2. **Calculate Days**:
   - `days_until_next_payment` = days from now to next billing
   - `days_in_old_cycle` = total days in current billing period
   - `amount_paid_this_period` = what customer already paid

3. **Compute Credit**:
   ```php
   $proration_credit = ($current_price × $days_until_next_payment) / $days_in_old_cycle;
   ```

4. **Final Price**:
   ```php
   $upgrade_amount = max(0, ($new_price - $current_price) - $proration_credit);
   ```

### Lifetime Pricing Flow

1. **Get Catalog Prices**:
   ```php
   $new_price = $target_product->get_price();
   $current_price = $current_product->get_price();
   ```

2. **Calculate Difference**:
   ```php
   $upgrade_fee = $new_price - $current_price;
   ```

3. **Validate**:
   ```php
   if ($upgrade_fee < 0.01) {
       $upgrade_fee = $new_price; // Charge full price
   }
   ```

### Bundle Pricing Flow

1. **Calculate Current Subscription Credit**:
   ```php
   $days_remaining = (next_payment_timestamp - now) / DAY_IN_SECONDS;
   $days_in_cycle = billing_interval × period_multiplier;
   $subscription_credit = (current_price × days_remaining) / days_in_cycle;
   ```

2. **Find Overlapping Subscriptions**:
   ```php
   foreach (user's active subscriptions) {
       calculate_prorated_credit_for_each();
       sum_all_credits();
   }
   ```

3. **Final Bundle Price**:
   ```php
   $final_price = max(0, $bundle_price - $subscription_credit - $overlapping_credits);
   ```

## Integration Points

### Backend → Pricing Display
```php
// In UpgradePageHandler::prepare_upgrade_options_data()
$pricing_data = $this->pricing_display->get_display_pricing(
    $subscription_id,
    $item_id,
    $product_id,
    $variation_id
);
```

### Pricing Display → Template
```php
$prepared_option = [
    'raw_price'         => $pricing_data['raw_price'],
    'pricing_breakdown' => $pricing_data['breakdown'],
    // ... other fields
];
```

### Template Display
```php
<?php if ( ! empty( $option['pricing_breakdown'] ) ) : ?>
    <?php $breakdown = $option['pricing_breakdown']; ?>
    <span><?php echo $breakdown['new_price_formatted']; ?></span>
<?php endif; ?>
```

## Product Type Detection

### Lifetime Products
Detected via:
```php
get_post_meta($product_id, '_is_lifetime', true) === 'yes'
// or
get_post_meta($variation_id, '_is_lifetime', true) === 'yes'
```

### Bundle Products
Detected via:
```php
$product->is_type('bundle')
// or
$product->is_type('woocommerce-bundle')
// or
get_post_meta($product_id, '_is_bundle', true) === 'yes'
```

## Error Handling & Fallbacks

### Level 1: WCS_Switch_Cart_Item Exception
If `new WCS_Switch_Cart_Item()` throws exception:
→ Falls back to `get_simple_proration_fallback()`

### Level 2: Missing WCS Class
If `WCS_Switch_Cart_Item` class doesn't exist:
→ Falls back to `get_fallback_pricing_from_product()`

### Level 3: Missing Product/Subscription
If product or subscription not found:
→ Returns `get_fallback_pricing()` with error in breakdown

**All fallbacks return same structure** to ensure template compatibility.

## Data Flow Diagram

```
User views upgrade page
    ↓
UpgradePageHandler::render_upgrade_options()
    ↓
UpgradePageHandler::prepare_upgrade_options_data()
    ↓
UpgradePricingDisplay::get_display_pricing()
    ↓
    ├─ is_lifetime_product? → get_lifetime_amount()
    ├─ is_bundle_product? → get_bundle_amount()
    └─ default → get_prorated_amount()
         ↓
         WCS_Switch_Cart_Item calculates proration
         ↓
         Returns comprehensive breakdown
    ↓
Template receives pricing_breakdown array
    ↓
Displays enhanced tooltip with all details
```

## Testing Checklist

- [x] Annual subscription upgrade (with proration)
- [x] Lifetime product upgrade (catalog difference)
- [x] Bundle upgrade (single subscription)
- [x] Bundle upgrade (multiple subscriptions)
- [x] WCS_Switch_Cart_Item exception handling
- [x] Missing WCS class fallback
- [x] Missing product fallback
- [x] Metabox discount application
- [x] Template backward compatibility
- [x] Formatted price strings
- [x] Raw numeric prices

## Production Readiness

✅ **Complete pricing calculation** for all upgrade types  
✅ **WCS_Switch_Cart_Item integration** for accurate proration  
✅ **Comprehensive error handling** with multiple fallback layers  
✅ **Backward compatible** template changes (graceful degradation)  
✅ **Full breakdown data** for transparent pricing display  
✅ **Numeric raw prices** for cart integration  
✅ **Formatted price strings** for user display  
✅ **Overlapping subscription credits** for bundle pricing  
✅ **Follows FRONTEND-FLOW.md rules** exactly  

## API Reference

### UpgradePricingDisplay Methods

```php
// Get complete pricing
get_display_pricing(int $subscription_id, int $item_id, int $product_id, int $variation_id = 0): array

// Get annual proration
get_prorated_amount($subscription, $order_item, $target_product, $current_product, int $product_id, int $variation_id): array

// Get lifetime pricing
get_lifetime_amount($subscription, $order_item, $target_product, $current_product): array

// Get bundle pricing
get_bundle_amount($subscription, $order_item, $target_product, $current_product): array
```

### Return Array Structure

All methods return:
```php
[
    'raw_price'       => float,    // Always present
    'formatted_price' => string,   // Always present
    'breakdown'       => array     // Always present, fields vary by type
]
```

### Breakdown Types

**annual_proration**:
- type, new_price, current_price, price_difference
- proration_credit, amount_paid
- next_payment, renewal_date
- days_remaining, days_in_cycle
- billing_interval, billing_period

**lifetime**:
- type, new_price, current_price
- upgrade_fee, payment_date
- is_one_time

**bundle**:
- type, bundle_price
- subscription_credit, overlapping_credits, total_credits
- payment_date, next_payment, renewal_date

## Next Steps (Optional Enhancements)

1. **Cache pricing calculations** for performance
2. **Add pricing preview API** for AJAX updates
3. **Implement A/B pricing display** variants
4. **Add pricing analytics tracking**
5. **Create pricing comparison tables**
6. **Support multi-currency pricing**

## Conclusion

The pricing display layer successfully unifies all upgrade pricing logic into a single, production-ready implementation. It provides accurate calculations using WCS internals, comprehensive breakdowns for transparent display, and robust error handling for reliability.
