# Card Structure Patch Instructions

**Purpose:** Complete guide to rebuild NEW template cards to match OLD plugin exactly

---

## CRITICAL CARD STRUCTURE (FROM OLD PLUGIN)

### Full Card HTML Structure:

```html
<div class="cf-store-user-upgradables-item [disabled] cf-store-price-column cf-store-annual cf-store-{PRODUCT_ID}-{VARIATION_ID} [cf-store-current-plan] [cf-store-zero-amount-upgrade]" role="listitem">
    <div class="cf-store-price">
        <!-- Title Section -->
        <div class="cf-store-title-wrap">
            <div class="cf-store-header">{PRODUCT_NAME}</div>
        </div>
        
        <!-- Price Section -->
        <div class="cf-store-purchase-wrap">
            <h2 class="cf-store-purchase-cost ptable-price cf-store-h2">
                {PRORATED_PRICE}
            </h2>
            <!-- Tooltip (only if NOT current plan) -->
            {TOOLTIP_HTML}
        </div>
        
        <!-- Button Section -->
        <div class="cf-store-grey">
            <a href="{UPGRADE_URL}" class="cf-store-upgrade button [cf-store-disabled-link]">
                {BUTTON_TEXT}
            </a>
        </div>
        
        <!-- Divider -->
        <hr class="cf-store-divider">
        
        <!-- Renewal/Features Section -->
        <div class="cf-store-renewal">
            <ul class="cf-store-list">
                <li class="cf-store-list-item">{RENEWAL_TEXT_1}</li>
                <li class="cf-store-list-item">{RENEWAL_TEXT_2}</li>
                <li class="cf-store-list-item">{COUPON_HTML}</li>
            </ul>
        </div>
    </div>
</div>
```

---

## TOOLTIP STRUCTURE (FROM OLD PLUGIN)

```php
<?php
if ( ! $is_current_plan ) {
    echo wp_kses_post(
        CF_Store_Custom_Upgrade_Process_Utils::cf_help_tip(
            '<ul>
                <li>Price for Product: <strong>$' . number_format($pricing_data['price'], 0) . '</strong></li>
                <li>You Paid: <strong>$' . number_format($pricing_data['amount_paid'], 0) . '</strong> (on ' . $pricing_data['payment_date'] . ')</li>
                <li>Price Difference: <strong>$' . number_format($pricing_data['price_difference'], 0) . '</strong> ($' . number_format($pricing_data['price'], 0) . ' - $' . number_format($pricing_data['amount_paid'], 0) . ')</li>
                <li>Effective Upgrade Price: <strong>' . wp_kses_post( $pricing_data['prorated_upgrade_price'] ) . '</strong></li>
            </ul>'
        )
    ); 
}
?>
```

**Note:** `cf_help_tip()` function renders the `.bsf-tooltip` structure

---

## COUPON HTML (FROM OLD PLUGIN)

```php
Get additional <span class="cf-store-coupon--discount">30% OFF</span> on upgrade 
<span class="cf-store-coupon--code" data-coupon="UPGRADE30AN">Use: UPGRADE30AN</span>
```

---

## CLASS MAPPING (OLD → NEW REQUIREMENTS)

### Container Classes:
- ✅ `.cf-store-user-upgradables` (already fixed)
- ✅ `.cf-store-user-upgradables-container` (already fixed)
- ✅ `.cf-store-pricing-table` (already fixed)

### Card Classes:
- ❌ `.cf-store-upgrade-card` → ✅ `.cf-store-user-upgradables-item`
- ❌ (missing) → ✅ `.cf-store-price` (nested div)
- ❌ (missing) → ✅ `.cf-store-price-column`
- ❌ (missing) → ✅ `.cf-store-annual`
- ❌ (missing) → ✅ `.cf-store-{PRODUCT_ID}-{VARIATION_ID}`
- ❌ `.current-plan` → ✅ `.cf-store-current-plan`
- ❌ (missing) → ✅ `.disabled` (for current plan)
- ❌ (missing) → ✅ `.cf-store-zero-amount-upgrade` (for $0 upgrades)

### Title Section:
- ❌ (missing) → ✅ `.cf-store-title-wrap`
- ❌ `.plan-title` → ✅ `.cf-store-header`

### Price Section:
- ❌ `.price-container` → ✅ `.cf-store-purchase-wrap`
- ❌ `.price` → ✅ `.cf-store-h2` (also add `.cf-store-purchase-cost` and `.ptable-price`)

### Button Section:
- ❌ (missing) → ✅ `.cf-store-grey` (wrapper div)
- ❌ `.upgrade-button` → ✅ `.cf-store-upgrade` (keep `.button`)
- ❌ `.current-plan-button` → ✅ `.cf-store-disabled-link` (for disabled state)

### Divider:
- ❌ (missing) → ✅ `<hr class="cf-store-divider">`

### Renewal Section:
- ❌ `.recurring-price` → ✅ `.cf-store-renewal`
- ❌ `.upgrade-features` → ✅ `.cf-store-list`
- ❌ (missing) → ✅ `.cf-store-list-item` (on each `<li>`)

### Tooltip:
- ❌ `.cf-store-price-tooltip` → ✅ Use `cf_help_tip()` which generates `.bsf-tooltip`
- ❌ `.tooltip-icon` → ✅ `.bsf-exclamatory`
- ❌ `.tooltip-content` → ✅ `.bsf-tooltip-content`
- ❌ `.tooltip-breakdown` → ✅ `<ul>` with `<li>` items

### Coupon:
- ❌ `.coupon-code` → ✅ `.cf-store-coupon--code`
- ❌ (missing) → ✅ `.cf-store-coupon--discount`

---

## DATA VARIABLE MAPPING

### OLD Plugin Variables → NEW Plugin Data:

```php
// OLD: $pricing_data (from CF_Store_Custom_Upgrade_Process_Utils::get_product_pricing_data())
// NEW: $option['pricing_breakdown']

$pricing_data['price']                    → $option['pricing_breakdown']['new_price']
$pricing_data['amount_paid']              → $option['pricing_breakdown']['amount_paid']
$pricing_data['payment_date']             → $option['pricing_breakdown']['payment_date'] OR date_i18n('F j, Y')
$pricing_data['price_difference']         → $option['pricing_breakdown']['price_difference']
$pricing_data['prorated_upgrade_price']   → wc_price( $option['prorated_price'] )

// OLD: $renewal_texts (from CF_Store_Custom_Upgrade_Process_Utils::get_plans_renewal_list_text_array())
// NEW: Need to generate from $option data

$renewal_texts[0] → "$" . $option['upgrade_price'] . "/year subscription"
$renewal_texts[1] → "Renewal on " . $subscription->get_date('next_payment')
$renewal_texts[2] → Coupon code HTML (if applicable)
```

---

## IMPLEMENTATION STEPS

### Step 1: Fix Card Wrapper Classes
Replace:
```php
$card_classes = 'cf-store-upgrade-card';
if ( $is_current ) {
    $card_classes .= ' current-plan';
}
```

With:
```php
$buo_column_classes = array();
$buo_column_classes[] = 'cf-store-user-upgradables-item';
$buo_column_classes[] = 'cf-store-price-column';
$buo_column_classes[] = 'cf-store-annual';
$buo_column_classes[] = 'cf-store-' . (int) $option['product_id'] . '-' . (int) $upgrade_id;

if ( $is_current ) {
    $buo_column_classes[] = 'disabled';
    $buo_column_classes[] = 'cf-store-current-plan';
}

if ( $option['prorated_price'] < 0.01 ) {
    $buo_column_classes[] = 'cf-store-zero-amount-upgrade';
}
```

### Step 2: Add Nested `.cf-store-price` Div
Wrap all card content in:
```html
<div class="cf-store-price">
    <!-- all content here -->
</div>
```

### Step 3: Fix Title Section
Replace:
```html
<h3 class="plan-title"><?php echo esc_html( $option['name'] ); ?></h3>
```

With:
```html
<div class="cf-store-title-wrap">
    <div class="cf-store-header"><?php echo esc_html( $option['name'] ); ?></div>
</div>
```

### Step 4: Fix Price Section
Replace:
```html
<div class="price-container">
    <div class="price">
        <?php echo wp_kses_post( wc_price( $option['prorated_price'] ) ); ?>
    </div>
</div>
```

With:
```html
<div class="cf-store-purchase-wrap">
    <h2 class="cf-store-purchase-cost ptable-price cf-store-h2">
        <?php echo wp_kses_post( wc_price( $option['prorated_price'] ) ); ?>
    </h2>
    <?php if ( ! $is_current ) : ?>
        <!-- Tooltip here -->
    <?php endif; ?>
</div>
```

### Step 5: Fix Button Section
Replace:
```html
<a href="..." class="button upgrade-button">Upgrade Now</a>
```

With:
```html
<div class="cf-store-grey">
    <a href="<?php echo $is_current ? 'javascript:void(0);' : esc_url( $add_to_cart_url ); ?>" 
       class="cf-store-upgrade button <?php echo $is_current ? 'cf-store-disabled-link' : ''; ?>">
        <?php echo $is_current ? 'Current Plan' : 'Upgrade'; ?>
    </a>
</div>
```

### Step 6: Add Divider
Add after button section:
```html
<hr class="cf-store-divider">
```

### Step 7: Fix Renewal Section
Replace:
```html
<div class="recurring-price">
    <?php echo wp_kses_post( $option['price_string'] ); ?>
</div>
```

With:
```html
<div class="cf-store-renewal">
    <ul class="cf-store-list">
        <li class="cf-store-list-item"><?php echo wp_kses_post( $option['price_string'] ); ?></li>
        <li class="cf-store-list-item">Renewal on <?php echo $subscription->get_date_to_display('next_payment'); ?></li>
        <?php if ( ! empty( $option['coupon_code'] ) && ! $is_current ) : ?>
            <li class="cf-store-list-item">
                Get additional <span class="cf-store-coupon--discount">30% OFF</span> on upgrade 
                <span class="cf-store-coupon--code" data-coupon="<?php echo esc_attr( $option['coupon_code'] ); ?>">
                    Use: <?php echo esc_html( $option['coupon_code'] ); ?>
                </span>
            </li>
        <?php endif; ?>
    </ul>
</div>
```

---

## VERIFICATION CHECKLIST

After applying patches:

- [ ] Card has class `.cf-store-user-upgradables-item`
- [ ] Card has nested `.cf-store-price` div
- [ ] Title wrapped in `.cf-store-title-wrap` > `.cf-store-header`
- [ ] Price in `.cf-store-purchase-wrap` > `.cf-store-h2`
- [ ] Button wrapped in `.cf-store-grey`
- [ ] Button has `.cf-store-upgrade` class
- [ ] Divider `<hr class="cf-store-divider">` present
- [ ] Renewal section has `.cf-store-renewal`
- [ ] List has `.cf-store-list`
- [ ] List items have `.cf-store-list-item`
- [ ] Tooltip uses `.bsf-tooltip` structure
- [ ] Coupon uses `.cf-store-coupon--code`
- [ ] Current plan cards have `.disabled` and `.cf-store-current-plan`
- [ ] Current plan button has `.cf-store-disabled-link`

---

**Status:** Ready for implementation in template file

