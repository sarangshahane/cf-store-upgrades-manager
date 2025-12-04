# Cart Handler Architecture Diagram

## Component Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    CF Store Upgrades Manager                 │
└─────────────────────────────────────────────────────────────┘
                              │
        ┌─────────────────────┼─────────────────────┐
        │                     │                     │
        ▼                     ▼                     ▼
┌──────────────┐    ┌──────────────────┐    ┌──────────────┐
│   Admin      │    │    Frontend      │    │   REST API   │
│  Subsystem   │    │   Subsystem      │    │  Subsystem   │
└──────────────┘    └──────────────────┘    └──────────────┘
                              │
        ┌─────────────────────┼─────────────────────┬─────────────┐
        │                     │                     │             │
        ▼                     ▼                     ▼             ▼
┌──────────────┐    ┌──────────────────┐   ┌─────────────┐  ┌──────────────┐
│   Upgrade    │    │  Upgrade Cart    │   │  Upgrade    │  │   Upgrade    │
│   Applier    │    │    Handler       │   │   Page      │  │   Pricing    │
│              │    │   [NEW]          │   │  Handler    │  │   Display    │
└──────────────┘    └──────────────────┘   └─────────────┘  └──────────────┘
```

## Data Flow - Cart Price Modification

```
┌─────────────────────┐
│   User Action       │
│   "Upgrade" button  │
└──────────┬──────────┘
           │
           ▼
┌─────────────────────────────────────────┐
│  UpgradePageHandler                     │
│  - Displays upgrade options             │
│  - Builds add-to-cart URL with params   │
└──────────┬──────────────────────────────┘
           │
           ▼
┌─────────────────────────────────────────┐
│  WooCommerce Add to Cart                │
│  - Product added to cart                │
└──────────┬──────────────────────────────┘
           │
           ▼
┌─────────────────────────────────────────┐
│  UpgradeCartHandler::add_upgrade_metadata│
│  - Detects switch-subscription param    │
│  - Adds subscription_switch metadata    │
│  - Adds cf_store_upgrade flag           │
│  - Adds bundle context if applicable    │
└──────────┬──────────────────────────────┘
           │
           ▼
┌─────────────────────────────────────────┐
│  Cart Calculation Triggered             │
│  woocommerce_before_calculate_totals    │
└──────────┬──────────────────────────────┘
           │
           ▼
┌─────────────────────────────────────────┐
│  UpgradeCartHandler::apply_upgrade_pricing│
│  Priority: 5 (before WCS)               │
└──────────┬──────────────────────────────┘
           │
           ├──► Detect switch metadata
           │
           ├──► Get subscription & item
           │
           ▼
┌─────────────────────────────────────────┐
│  UpgradePricingDisplay::get_display_pricing│
│  - Calculate base proration             │
│  - Use WCS_Switch_Cart_Item             │
│  - Return raw numeric price             │
└──────────┬──────────────────────────────┘
           │
           ▼
┌─────────────────────────────────────────┐
│  UpgradeCartHandler::apply_discount     │
│  - Apply metabox discount               │
│  - AFTER proration                      │
└──────────┬──────────────────────────────┘
           │
           ▼
┌─────────────────────────────────────────┐
│  Set Price on Cart Item                 │
│  $product->set_price($final_price)      │
└──────────┬──────────────────────────────┘
           │
           ▼
┌─────────────────────────────────────────┐
│  UpgradeCartHandler::redirect_to_checkout│
│  - Force redirect to checkout           │
└──────────┬──────────────────────────────┘
           │
           ▼
┌─────────────────────────────────────────┐
│  Checkout & Order Completion            │
│  - WCS processes subscription switch    │
└─────────────────────────────────────────┘
```

## Hook Execution Timeline

```
Time →

User Action
    │
    └─── Add to Cart
            │
            ├─── Hook: woocommerce_add_cart_item_data (priority 10)
            │    └─── UpgradeCartHandler::add_upgrade_metadata()
            │         └─── Metadata injected into cart item
            │
            └─── Cart Item Added to Session
                    │
                    └─── Cart Calculation Begins
                            │
                            ├─── Hook: woocommerce_before_calculate_totals (priority 5)
                            │    └─── UpgradeCartHandler::apply_upgrade_pricing()
                            │         ├─── Process each cart item
                            │         ├─── Get pricing from UpgradePricingDisplay
                            │         ├─── Apply discount
                            │         └─── Set final price
                            │
                            ├─── Hook: woocommerce_before_calculate_totals (priority 10+)
                            │    └─── WooCommerce Subscriptions hooks
                            │         └─── Our price already set, WCS respects it
                            │
                            └─── Cart Totals Calculated
                                    │
                                    └─── Hook: woocommerce_add_to_cart_redirect (priority 10)
                                         └─── UpgradeCartHandler::redirect_to_checkout()
                                              └─── Redirect to checkout page
```

## Pricing Calculation Layers

```
┌────────────────────────────────────────────────────┐
│  Layer 1: Base Product Prices                      │
│  - New product catalog price                       │
│  - Current subscription price                      │
│  - Price difference                                │
└─────────────────────┬──────────────────────────────┘
                      │
                      ▼
┌────────────────────────────────────────────────────┐
│  Layer 2: Time-Based Proration                     │
│  (UpgradePricingDisplay)                           │
│  - Calculate days remaining in cycle               │
│  - Calculate proration credit                      │
│  - Subtract credit from price difference           │
│  Result: Prorated upgrade price                    │
└─────────────────────┬──────────────────────────────┘
                      │
                      ▼
┌────────────────────────────────────────────────────┐
│  Layer 3: Metabox Discount                         │
│  (UpgradeCartHandler)                              │
│  - Apply percent or fixed discount                 │
│  - Discount applied to prorated price              │
│  Result: Final upgrade price                       │
└─────────────────────┬──────────────────────────────┘
                      │
                      ▼
┌────────────────────────────────────────────────────┐
│  Layer 4: Cart Price Assignment                    │
│  - Set price on WC_Product object                  │
│  - WooCommerce uses for cart totals                │
│  - Price persisted in cart session                 │
└────────────────────────────────────────────────────┘
```

## Bundle Upgrade Flow

```
┌────────────────────────────────────────┐
│  User has multiple active subscriptions│
│  - Subscription A: $50/year            │
│  - Subscription B: $30/year            │
└──────────────────┬─────────────────────┘
                   │
                   ▼
┌────────────────────────────────────────┐
│  User upgrades Subscription A to Bundle│
│  Bundle Price: $150 (one-time)         │
└──────────────────┬─────────────────────┘
                   │
                   ▼
┌────────────────────────────────────────┐
│  Credit Calculation                    │
│  UpgradePricingDisplay::get_bundle_amount│
└──────────────────┬─────────────────────┘
                   │
                   ├──► Calculate Subscription A credit
                   │    - Days remaining: 180
                   │    - Prorated credit: $24.66
                   │
                   ├──► Calculate Subscription B credit
                   │    - Days remaining: 90
                   │    - Prorated credit: $7.40
                   │
                   └──► Total Credits: $32.06
                            │
                            ▼
┌────────────────────────────────────────┐
│  Final Bundle Price                    │
│  $150 - $32.06 = $117.94               │
└────────────────────────────────────────┘
```

## Metadata Flow

```
URL Parameters
    │
    ├─── switch-subscription=123
    ├─── item=456
    └─── _wcsnonce=abc123
            │
            ▼
add_upgrade_metadata()
            │
            ├─── Verify nonce
            ├─── Verify subscription ownership
            └─── Build metadata
                    │
                    ▼
Cart Item Data
    │
    ├─── subscription_switch
    │    ├─── subscription_id: 123
    │    ├─── item_id: 456
    │    └─── upgraded_or_downgraded: 'upgraded'
    │
    ├─── cf_store_upgrade: true
    │
    └─── cf_upgrade_pricing (added by apply_upgrade_pricing)
         ├─── prorated_price: 45.50
         ├─── pricing_breakdown: {...}
         └─── discount_applied: true
```

## Class Relationships

```
Plugin
  │
  ├─── init_frontend()
  │     │
  │     ├─── UpgradeApplier::instance()->init()
  │     │     └─── Handles base + upgrade pairs
  │     │
  │     ├─── UpgradePageHandler::instance()->init()
  │     │     └─── Displays upgrade options page
  │     │
  │     └─── UpgradeCartHandler::instance()->init()
  │           └─── Handles cart modifications
  │                 │
  │                 ├─── Uses: UpgradeRepository
  │                 │           └─── Get upgrade configs
  │                 │
  │                 └─── Uses: UpgradePricingDisplay
  │                             └─── Calculate prices
  │
  └─── init_admin()
        └─── Admin subsystems
```

## Security Flow

```
User Request
    │
    ├─── URL contains switch-subscription param
    │
    ├─── Check: Nonce present?
    │    └─── No → Reject
    │
    ├─── Check: Nonce valid?
    │    └─── No → Reject
    │
    ├─── Check: User logged in?
    │    └─── No → Reject
    │
    ├─── Check: Subscription exists?
    │    └─── No → Reject
    │
    ├─── Check: User owns subscription?
    │    └─── No → Reject
    │
    └─── All checks passed
         └─── Process upgrade
```

## Error Handling Strategy

```
try {
    Process cart item
        │
        ├─── Check: WCS active?
        │    └─── No → Return early
        │
        ├─── Check: Product exists?
        │    └─── No → Return early
        │
        ├─── Check: Subscription exists?
        │    └─── No → Return early
        │
        ├─── Check: WCS_Switch_Cart_Item available?
        │    └─── No → Use fallback calculation
        │
        └─── Calculate pricing
                │
                └─── Catch exceptions
                     └─── Use simple proration fallback
} finally {
    Reset processing flag
}
```

## Integration Points

```
WooCommerce Core
    │
    ├─── Cart System
    │    ├─── woocommerce_add_cart_item_data
    │    ├─── woocommerce_before_calculate_totals
    │    └─── woocommerce_add_to_cart_redirect
    │
    └─── Product System
         └─── WC_Product::set_price()

WooCommerce Subscriptions
    │
    ├─── Switch System
    │    ├─── wcs_switch_url
    │    ├─── WCS_Switch_Cart_Item
    │    └─── Subscription switch metadata
    │
    └─── My Account
         └─── wcs_view_subscription_actions

CF Store Upgrades Manager
    │
    ├─── UpgradeRepository
    │    └─── Upgrade configurations
    │
    └─── UpgradePricingDisplay
         └─── Proration calculations
```

## Performance Optimization

```
Cart Calculation (Single Pass)
    │
    ├─── is_processing flag prevents recursion
    │
    ├─── did_action() check limits executions
    │
    ├─── Pricing calculated once per item
    │
    ├─── No additional DB queries
    │
    └─── Results cached in cart session
```

This architecture ensures:
- ✅ Clean separation of concerns
- ✅ Single responsibility principle
- ✅ Efficient execution
- ✅ Error resilience
- ✅ Security at every layer
- ✅ WooCommerce/WCS compatibility
