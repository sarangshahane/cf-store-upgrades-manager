# Template Structure Guide

## Visual Layout Hierarchy

```
┌─────────────────────────────────────────────────────────────┐
│  cf-store-upgrade-options (main container)                  │
│                                                              │
│  ┌────────────────────────────────────────────────────────┐ │
│  │ cf-store-current-subscription                          │ │
│  │  • Heading: "Upgrade Your Subscription"                │ │
│  │  • Current Plan: "Current Plan: [Product Name]"        │ │
│  │  • Subscription Details: "#ID | Next Payment: Date"    │ │
│  └────────────────────────────────────────────────────────┘ │
│                                                              │
│  ┌────────────────────────────────────────────────────────┐ │
│  │ variation-upgrades-section (if variations exist)       │ │
│  │                                                          │ │
│  │  Section Title: "Upgrade to a Higher Plan"             │ │
│  │                                                          │ │
│  │  ┌──────────┐  ┌──────────┐  ┌──────────┐            │ │
│  │  │  Card 1  │  │  Card 2  │  │  Card 3  │  (grid)    │ │
│  │  │          │  │          │  │          │            │ │
│  │  │  [Badge] │  │  [Badge] │  │          │            │ │
│  │  │  Title   │  │  Title   │  │  Title   │            │ │
│  │  │  Desc    │  │  Desc    │  │  Desc    │            │ │
│  │  │  $99 (?) │  │  $149 (?)│  │  $199 (?)│            │ │
│  │  │  /month  │  │  /month  │  │  /month  │            │ │
│  │  │  • Feat1 │  │  • Feat1 │  │  • Feat1 │            │ │
│  │  │  • Feat2 │  │  • Feat2 │  │  • Feat2 │            │ │
│  │  │  [Coupon]│  │  [Coupon]│  │  [Coupon]│            │ │
│  │  │  [Button]│  │ [Disabled]│ │  [Button]│            │ │
│  │  └──────────┘  └──────────┘  └──────────┘            │ │
│  └────────────────────────────────────────────────────────┘ │
│                                                              │
│  ┌────────────────────────────────────────────────────────┐ │
│  │ bundle-upgrades-section (if bundles exist)             │ │
│  │                                                          │ │
│  │  Section Title: "Upgrade to a Bundle"                  │ │
│  │  Description: "Get more value with bundles..."         │ │
│  │                                                          │ │
│  │  ┌──────────────┐  ┌──────────────┐                   │ │
│  │  │  Bundle 1    │  │  Bundle 2    │  (grid)           │ │
│  │  │              │  │              │                   │ │
│  │  │  [BUNDLE]    │  │  [BUNDLE]    │                   │ │
│  │  │  Title       │  │  Title       │                   │ │
│  │  │  Description │  │  Description │                   │ │
│  │  │  $499 (?)    │  │  $799 (?)    │                   │ │
│  │  │  /year       │  │  /year       │                   │ │
│  │  │  • Feature1  │  │  • Feature1  │                   │ │
│  │  │  • Feature2  │  │  • Feature2  │                   │ │
│  │  │  [Coupon]    │  │  [Coupon]    │                   │ │
│  │  │  [Button]    │  │  [Button]    │                   │ │
│  │  └──────────────┘  └──────────────┘                   │ │
│  └────────────────────────────────────────────────────────┘ │
│                                                              │
│  ┌────────────────────────────────────────────────────────┐ │
│  │ cf-store-back-link                                     │ │
│  │  [← Back to Subscriptions]                             │ │
│  └────────────────────────────────────────────────────────┘ │
└─────────────────────────────────────────────────────────────┘
```

## Card Anatomy

### Standard Upgrade Card
```
┌──────────────────────────────────────┐
│ [Current Plan Badge] (if applicable) │ ← Green badge, top-right
├──────────────────────────────────────┤
│ Plan Title (h3)                      │ ← Blue color, 22px
│ Short description text here...       │ ← Gray, 14px
├──────────────────────────────────────┤
│ $99 today (?)                        │ ← Large price, tooltip icon
│ Then $149/month                      │ ← Recurring info
├──────────────────────────────────────┤
│ Features:                            │
│  • Feature one                       │
│  • Feature two                       │
│  • Feature three                     │
├──────────────────────────────────────┤
│ ┌────────────────────────────────┐  │
│ │ Special Offer Code:             │  │ ← Dashed border box
│ │ [SAVE20] [Copy]                 │  │
│ └────────────────────────────────┘  │
├──────────────────────────────────────┤
│     [Upgrade Now] (button)           │ ← Blue, full-width
└──────────────────────────────────────┘
```

### Bundle Card
```
┌──────────────────────────────────────┐
│ [BUNDLE Badge]                       │ ← Orange badge, top-right
├──────────────────────────────────────┤
│ Bundle Title (h3)                    │ ← Blue color, 22px
│ Bundle description text...           │ ← Gray, 14px
├──────────────────────────────────────┤
│ $499 today (?)                       │ ← Large price, tooltip
│ Then $999/year                       │ ← Recurring info
├──────────────────────────────────────┤
│ Bundle Features:                     │
│  • Complete toolkit                  │
│  • All premium plugins               │
│  • Priority support                  │
├──────────────────────────────────────┤
│ ┌────────────────────────────────┐  │
│ │ Bundle Offer Code:              │  │
│ │ [BUNDLE50] [Copy]               │  │
│ └────────────────────────────────┘  │
├──────────────────────────────────────┤
│  [Upgrade to Bundle] (button)        │ ← Blue, full-width
└──────────────────────────────────────┘
```

## Tooltip Structure

```
Hover/Click on (?) icon:

┌─────────────────────────────────┐
│  Price Breakdown                │
├─────────────────────────────────┤
│  New Plan Price:         $149   │
│  Proration Credit:       -$20   │ ← Green
│  Upgrade Discount (10%): -$15   │ ← Orange
├─────────────────────────────────┤
│  You Pay Today:          $114   │ ← Bold
└─────────────────────────────────┘
         ▼ (arrow pointing to icon)
```

## CSS Class Reference

### Container Classes
- `.cf-store-upgrade-options` - Main wrapper
- `.cf-store-current-subscription` - Current plan info section
- `.cf-store-upgrades-section` - Section wrapper (variations or bundles)
- `.variation-upgrades-section` - Variations specific
- `.bundle-upgrades-section` - Bundles specific

### Card Classes
- `.cf-store-upgrade-cards` - Grid container
- `.cf-store-upgrade-card` - Individual card
- `.cf-store-upgrade-card.current-plan` - Current plan styling
- `.bundle-card` - Bundle-specific card

### Badge Classes
- `.current-plan-badge` - Green badge for current plan
- `.bundle-badge` - Orange badge for bundles

### Content Classes
- `.plan-title` - Product name
- `.plan-description` - Product description
- `.price-container` - Price wrapper
- `.price` - Main price display
- `.price-label` - "today" label
- `.recurring-price` - Recurring subscription info

### Feature Classes
- `.upgrade-features` - Feature list `<ul>`
- `.bundle-features` - Bundle-specific features

### Tooltip Classes
- `.cf-store-price-tooltip` - Tooltip wrapper
- `.tooltip-icon` - Question mark icon
- `.tooltip-content` - Popup content
- `.tooltip-breakdown` - Breakdown table
- `.breakdown-row` - Individual row
- `.breakdown-row.credit` - Credit row (green)
- `.breakdown-row.discount` - Discount row (orange)
- `.breakdown-row.total` - Total row (bold)

### Coupon Classes
- `.coupon-code-block` - Coupon wrapper
- `.coupon-label` - "Special Offer Code:" label
- `.coupon-code-wrapper` - Code + button wrapper
- `.coupon-code` - Code display (monospace)
- `.cf-copy-coupon-btn` - Copy button
- `.cf-copy-coupon-btn.copied` - Success state

### Button Classes
- `.upgrade-button` - Main upgrade button
- `.current-plan-button` - Disabled current plan button
- `.bundle-upgrade-button` - Bundle-specific button

### State Classes
- `.current-plan` - Applied to card when it's user's current plan
- `.copied` - Applied to copy button on success
- `.loading` - Applied to button during processing

## Color Palette

```css
Primary Blue:    #2271b1
Dark Blue:       #135e96
Success Green:   #4caf50
Light Green BG:  #f1f8f4
Orange:          #ff9800
Dark Orange:     #f57c00
Gray Text:       #666
Dark Gray:       #333
Border Gray:     #ddd
Light BG:        #f8f9fa
```

## Responsive Breakpoints

### Desktop (> 768px)
- Card grid: 3 columns (auto-fill, min 280px)
- Tooltips: hover-based
- Full layout width

### Mobile (≤ 768px)
- Card grid: 1 column
- Tooltips: click-based with toggle
- Subscription items: stacked layout
- Reduced padding and spacing

## Data Flow

```
UpgradePageHandler::render_upgrade_options()
         ↓
prepare_upgrade_options_data()
         ↓
[For each upgrade from repository]
    • Get product object
    • Calculate proration credit
    • Apply metabox discount
    • Extract features
    • Get coupon code
    • Determine if bundle
    • Build complete option array
         ↓
Separate into:
    • variation_upgrades[]
    • bundle_upgrades[]
         ↓
Templates::load_template('upgrade-options', $data)
         ↓
templates/upgrade-options.php
    • Renders current plan section
    • Loops variation_upgrades (if any)
    • Loops bundle_upgrades (if any)
    • Highlights current plan
    • Builds URLs with proper params
    • Displays all pricing and features
```

## URL Structure

### Variation Upgrade
```
/upgrades/?add-to-cart=123
          &switch-subscription=456
          &item=789
          &_wcsnonce=abc123
```

### Bundle Upgrade
```
/upgrades/?add-to-cart=123
          &bundle-upgrade=1
          &bundle-subscription=456
          &bundle-item=789
          &_wcsnonce=abc123
```

## Template Variables Flow

```php
// Passed to template
$subscription        → Full WC_Subscription object
$item                → WC_Order_Item_Product object
$product_id          → int (parent product)
$variation_id        → int (current variation, 0 if simple)
$current_product     → WC_Product object
$current_plan_id     → int (for highlighting)
$variation_upgrades  → array of prepared options
$bundle_upgrades     → array of prepared options
$is_bundle           → bool
$params              → array of URL params

// Each option in upgrades arrays contains
[
    'upgrade_id'       → ID for add-to-cart
    'name'             → Display name
    'prorated_price'   → Final calculated price
    'proration_credit' → Credit amount
    'discount_value'   → Discount amount
    'features'         → Array of strings
    'coupon_code'      → String or null
    'is_bundle'        → Boolean
    // ... and more
]
```
