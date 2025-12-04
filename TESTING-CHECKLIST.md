# Testing Checklist - Frontend Template Implementation

## Pre-Testing Setup

### Required WordPress Setup
- [ ] WordPress installed and running
- [ ] WooCommerce activated
- [ ] WooCommerce Subscriptions activated
- [ ] CF Store Upgrades Manager plugin activated
- [ ] At least one test subscription product created
- [ ] At least one test user account with active subscription

### Test Products Setup
1. **Create Parent Product** (Variable Subscription)
   - [ ] Product type: Variable Subscription
   - [ ] Add 3 variations: Monthly ($19), Annual ($149), Lifetime ($299)
   - [ ] Enable "CF Store Upgrades" on product edit page
   - [ ] Add upgrade paths: Monthly → Annual, Monthly → Lifetime

2. **Create Bundle Product** (Optional)
   - [ ] Product type: Simple Subscription or Bundle
   - [ ] Set `_is_bundle` meta = 'yes'
   - [ ] Price: $499/year
   - [ ] Add features in description using `<ul><li>` format

3. **Create Test User**
   - [ ] Register new user account
   - [ ] Purchase Monthly subscription ($19)
   - [ ] Verify subscription is active

4. **Create Upgrade Page**
   - [ ] Create new page: "Upgrade"
   - [ ] Add shortcode: `[store_upgrades]`
   - [ ] Publish page

---

## Test Cases

### 1. Login and Access Control

#### Test 1.1: Not Logged In
- [ ] Navigate to upgrade page
- [ ] **Expected**: Login form displayed
- [ ] **Verify**: "Please log in to view upgrade options" message
- [ ] **Verify**: WordPress login form rendered
- [ ] Login with test user
- [ ] **Expected**: Redirect back to upgrade page

#### Test 1.2: Logged In Without Subscriptions
- [ ] Login as user with no subscriptions
- [ ] Navigate to upgrade page
- [ ] **Expected**: "You have no active subscriptions" message
- [ ] **Verify**: No errors in console

#### Test 1.3: Access Other User's Subscription
- [ ] Manually craft URL with another user's subscription ID
- [ ] **Expected**: "Subscription not found or access denied" error
- [ ] **Verify**: Security prevents unauthorized access

---

### 2. Subscription List View

#### Test 2.1: Display User Subscriptions
- [ ] Login as user with active subscriptions
- [ ] Navigate to upgrade page (no URL params)
- [ ] **Expected**: List of all user's subscriptions displayed
- [ ] **Verify**: Each subscription shows:
  - Subscription ID
  - Product names
  - Upgrade button (if upgrades available)

#### Test 2.2: Upgrade Button Functionality
- [ ] Click "Upgrade" button on a subscription item
- [ ] **Expected**: Redirected to upgrade options view
- [ ] **Verify**: URL contains `switch-subscription`, `item`, `_wcsnonce` params
- [ ] **Verify**: Nonce is valid

---

### 3. Upgrade Options View - Data Loading

#### Test 3.1: Current Subscription Info
- [ ] View upgrade options for a subscription
- [ ] **Verify**: Current subscription info section displays:
  - [ ] "Upgrade Your Subscription" heading
  - [ ] "Current Plan: [Product Name]" text
  - [ ] Subscription ID shown
  - [ ] Next payment date shown
- [ ] **Verify**: All text properly escaped
- [ ] **Verify**: No HTML injection possible

#### Test 3.2: Upgrade Options Loaded
- [ ] **Verify**: Variation upgrades section displays (if configured)
- [ ] **Verify**: Bundle upgrades section displays (if configured)
- [ ] **Verify**: Section titles are correct
- [ ] **Verify**: Cards render in grid layout
- [ ] **Verify**: No PHP errors in logs

#### Test 3.3: No Upgrade Options Available
- [ ] Create product with no upgrade paths configured
- [ ] Purchase subscription
- [ ] Navigate to upgrade page
- [ ] **Expected**: "No upgrade options available" message
- [ ] **Verify**: Back button still displayed

---

### 4. Upgrade Card Display

#### Test 4.1: Card Content
For each upgrade card, verify:
- [ ] Plan title displays correctly
- [ ] Plan description shows (if product has short_description)
- [ ] Price displays with currency symbol
- [ ] "today" label shows next to price
- [ ] Tooltip icon (?) displays
- [ ] Recurring price shows (e.g., "Then $149/month")
- [ ] Feature list displays (if product description has lists)
- [ ] Upgrade button shows "Upgrade Now"

#### Test 4.2: Current Plan Highlighting
- [ ] User is on Annual plan
- [ ] View upgrades for that subscription
- [ ] **Verify**: Annual card has:
  - [ ] Green border
  - [ ] Light green background
  - [ ] "Current Plan" badge (top-right, green)
  - [ ] Disabled button showing "Your Current Plan"
  - [ ] Button is not clickable

#### Test 4.3: Bundle Card Styling
- [ ] View upgrade options with bundle available
- [ ] **Verify**: Bundle card has:
  - [ ] Orange "BUNDLE" badge (top-right)
  - [ ] Orange border color
  - [ ] Orange hover effects
  - [ ] "Upgrade to Bundle" button text

---

### 5. Price Breakdown Tooltip

#### Test 5.1: Desktop Tooltip
- [ ] Hover over (?) icon on desktop (>768px width)
- [ ] **Expected**: Tooltip appears above icon
- [ ] **Verify**: Tooltip contains:
  - [ ] "New Plan Price" row with amount
  - [ ] "Proration Credit" row (if applicable)
  - [ ] "Upgrade Discount" row (if discount configured)
  - [ ] "You Pay Today" row (bold, total)
- [ ] Move mouse away
- [ ] **Expected**: Tooltip disappears

#### Test 5.2: Mobile Tooltip
- [ ] Resize browser to <768px width
- [ ] Click (?) icon
- [ ] **Expected**: Tooltip appears and stays visible
- [ ] Click outside tooltip
- [ ] **Expected**: Tooltip disappears
- [ ] **Verify**: No layout breaking on small screens

#### Test 5.3: Price Calculations
Test with Monthly ($19) → Annual ($149) upgrade:
- [ ] Calculate expected proration: 
  - Assume 15 days remaining of 30-day cycle
  - Credit = $19 * (15/30) = $9.50
  - Price difference = $149 - $19 = $130
  - Prorated = $130 - $9.50 = $120.50
- [ ] **Verify**: Tooltip shows correct proration credit
- [ ] **Verify**: "You Pay Today" matches calculation
- [ ] **Verify**: No negative prices

#### Test 5.4: Discount Application
Configure 10% discount on upgrade:
- [ ] Tooltip shows discount row
- [ ] **Verify**: Discount amount calculated correctly
  - Base upgrade price * 10% = discount
- [ ] **Verify**: Final price includes discount
- [ ] **Verify**: Discount row highlighted (orange text)

---

### 6. Feature List Extraction

#### Test 6.1: HTML List Features
Product description contains:
```html
<ul>
  <li>Feature One</li>
  <li>Feature Two</li>
  <li>Feature Three</li>
</ul>
```
- [ ] **Verify**: Features extracted and displayed in card
- [ ] **Verify**: HTML tags stripped from feature text
- [ ] **Verify**: Each feature on separate line

#### Test 6.2: Plain Text Features
Product description is plain text with newlines:
```
Feature One
Feature Two
Feature Three
```
- [ ] **Verify**: Features extracted from newlines
- [ ] **Verify**: Empty lines ignored
- [ ] **Verify**: Max 5 features displayed

#### Test 6.3: No Features
Product has no description:
- [ ] **Verify**: No feature list shown
- [ ] **Verify**: Card still renders correctly
- [ ] **Verify**: No errors

---

### 7. Coupon Code Functionality

#### Test 7.1: Coupon Display
Set product meta: `_upgrade_coupon_code` = "SAVE20"
- [ ] **Verify**: Coupon code block appears in card
- [ ] **Verify**: Label shows "Special Offer Code:"
- [ ] **Verify**: Code "SAVE20" displays in monospace font
- [ ] **Verify**: Copy button displays

#### Test 7.2: Copy to Clipboard (Modern Browser)
- [ ] Click "Copy" button
- [ ] **Expected**: Button text changes to "Copied!"
- [ ] **Expected**: Button gets green background
- [ ] Wait 2 seconds
- [ ] **Expected**: Button reverts to "Copy"
- [ ] Paste in text field
- [ ] **Verify**: "SAVE20" was copied

#### Test 7.3: Copy Fallback (Older Browser)
- [ ] Test in browser without navigator.clipboard
- [ ] Click "Copy" button
- [ ] **Verify**: Fallback method executes
- [ ] **Verify**: Code still copies successfully

#### Test 7.4: No Coupon
Product has no `_upgrade_coupon_code` meta:
- [ ] **Verify**: Coupon block doesn't display
- [ ] **Verify**: No empty space or broken layout

---

### 8. URL Generation and Navigation

#### Test 8.1: Variation Upgrade URL
- [ ] Click "Upgrade Now" on Monthly → Annual card
- [ ] **Verify**: URL contains:
  - `add-to-cart=[variation_id]`
  - `switch-subscription=[subscription_id]`
  - `item=[item_id]`
  - `_wcsnonce=[valid_nonce]`
- [ ] **Verify**: URL is properly escaped
- [ ] **Verify**: All IDs are integers

#### Test 8.2: Bundle Upgrade URL
- [ ] Click "Upgrade to Bundle" button
- [ ] **Verify**: URL contains:
  - `add-to-cart=[bundle_id]`
  - `bundle-upgrade=1`
  - `bundle-subscription=[subscription_id]`
  - `bundle-item=[item_id]`
  - `_wcsnonce=[valid_nonce]`
- [ ] **Verify**: Different param structure than variation

#### Test 8.3: Back Button
- [ ] Click "← Back to Subscriptions" button
- [ ] **Expected**: Returns to subscription list view
- [ ] **Verify**: URL params cleared
- [ ] **Verify**: Subscription list displays

---

### 9. Responsive Design

#### Test 9.1: Desktop Layout (>768px)
- [ ] **Verify**: Cards display in grid (3 columns)
- [ ] **Verify**: Cards align properly
- [ ] **Verify**: Tooltips hover-activated
- [ ] **Verify**: All text readable
- [ ] **Verify**: Spacing looks good

#### Test 9.2: Tablet Layout (768px)
- [ ] Resize to exactly 768px
- [ ] **Verify**: Layout adjusts smoothly
- [ ] **Verify**: Cards still display well
- [ ] **Verify**: No horizontal scroll

#### Test 9.3: Mobile Layout (<768px)
- [ ] Resize to 375px (iPhone size)
- [ ] **Verify**: Cards stack vertically (1 column)
- [ ] **Verify**: Tooltips click-activated
- [ ] **Verify**: Text doesn't overflow
- [ ] **Verify**: Buttons full-width and tappable
- [ ] **Verify**: Feature lists readable
- [ ] **Verify**: Pricing clear

---

### 10. Action Hooks and Filters

#### Test 10.1: Template Data Filter
Add this to functions.php:
```php
add_filter('cf_upgrades_template_data_upgrade-options', function($data) {
    error_log('Template data: ' . print_r($data, true));
    return $data;
});
```
- [ ] Load upgrade page
- [ ] **Verify**: Data logged to debug.log
- [ ] **Verify**: All expected keys present

#### Test 10.2: Before Upgrade Button Hook
Add this to functions.php:
```php
add_action('cf_upgrades_before_upgrade_button', function($option, $subscription, $item) {
    echo '<p class="test-hook">HOOK FIRED</p>';
}, 10, 3);
```
- [ ] Load upgrade page
- [ ] **Verify**: "HOOK FIRED" appears before each button
- [ ] **Verify**: Hook receives all 3 parameters

#### Test 10.3: URL Filter
Add this to functions.php:
```php
add_filter('cf_upgrades_add_to_cart_url', function($url) {
    return add_query_arg('test', 'true', $url);
}, 10, 1);
```
- [ ] Load upgrade page
- [ ] **Verify**: All upgrade URLs include `&test=true`

---

### 11. Edge Cases

#### Test 11.1: Zero Price Upgrade
- [ ] Configure upgrade with 100% discount
- [ ] **Verify**: Price shows $0.00
- [ ] **Verify**: No negative prices
- [ ] **Verify**: Button still works

#### Test 11.2: Very Long Product Names
Product name = "This is an extremely long product name that should wrap properly without breaking the layout"
- [ ] **Verify**: Name wraps to multiple lines
- [ ] **Verify**: Card doesn't expand excessively
- [ ] **Verify**: Layout not broken

#### Test 11.3: Many Features (>5)
Product has 10 features in description:
- [ ] **Verify**: Only first 5 displayed
- [ ] **Verify**: No overflow
- [ ] **Verify**: Clean cutoff

#### Test 11.4: Special Characters
Product name = "Pro Plan™ – 10% Off!"
- [ ] **Verify**: Special characters display correctly
- [ ] **Verify**: HTML entities properly escaped
- [ ] **Verify**: No XSS vulnerability

#### Test 11.5: No Next Payment Date
Subscription has no next payment (cancelled):
- [ ] **Verify**: Gracefully handles missing date
- [ ] **Verify**: No PHP warnings
- [ ] **Verify**: Proration credit = 0

---

### 12. Performance

#### Test 12.1: Multiple Upgrades
Configure 10 upgrade options on one product:
- [ ] **Verify**: Page loads within 2 seconds
- [ ] **Verify**: All 10 cards render
- [ ] **Verify**: No memory issues
- [ ] **Verify**: Grid layout adjusts properly

#### Test 12.2: Database Queries
Install Query Monitor plugin:
- [ ] Load upgrade page
- [ ] **Verify**: < 50 database queries
- [ ] **Verify**: No N+1 query problems
- [ ] **Verify**: No duplicate queries

---

### 13. Security

#### Test 13.1: XSS Prevention
- [ ] Set product name to: `<script>alert('XSS')</script>`
- [ ] Load upgrade page
- [ ] **Verify**: Script doesn't execute
- [ ] **Verify**: Text displays as plain string

#### Test 13.2: SQL Injection
- [ ] Manually edit URL: `?switch-subscription=123' OR '1'='1`
- [ ] **Verify**: Error or no results
- [ ] **Verify**: No SQL errors in logs
- [ ] **Verify**: `absint()` sanitization working

#### Test 13.3: CSRF Protection
- [ ] Copy upgrade URL
- [ ] Open in incognito/private window
- [ ] **Verify**: Nonce validation fails
- [ ] **Verify**: Error message shown
- [ ] **Verify**: No unauthorized actions

---

### 14. Browser Compatibility

Test in multiple browsers:
- [ ] Chrome (latest)
- [ ] Firefox (latest)
- [ ] Safari (latest)
- [ ] Edge (latest)
- [ ] Chrome Mobile
- [ ] Safari iOS

For each browser verify:
- [ ] Cards render correctly
- [ ] Tooltips work
- [ ] Copy button works
- [ ] Buttons clickable
- [ ] No console errors
- [ ] CSS applies correctly

---

### 15. Integration with WooCommerce

#### Test 15.1: Add to Cart
- [ ] Click "Upgrade Now" button
- [ ] **Expected**: Item added to cart
- [ ] Navigate to cart
- [ ] **Verify**: Correct product in cart
- [ ] **Verify**: Switch metadata present

#### Test 15.2: Checkout Flow
- [ ] Complete upgrade purchase
- [ ] **Verify**: Payment processes
- [ ] **Verify**: Subscription updated
- [ ] **Verify**: Old variation cancelled/switched
- [ ] **Verify**: New variation active

---

## Success Criteria

All checkboxes above should be checked (✓) for implementation to be considered complete and production-ready.

### Critical Issues (Must Fix)
- Security vulnerabilities
- PHP errors/warnings
- Pricing calculation errors
- Data not loading

### High Priority (Should Fix)
- Responsive layout issues
- Browser compatibility problems
- Performance issues
- UX problems

### Medium Priority (Nice to Fix)
- Minor CSS issues
- Edge case handling
- Additional features

### Low Priority (Optional)
- Code optimization
- Additional hooks
- Documentation improvements

---

## Bug Reporting Template

```
### Bug Description
[Describe the issue]

### Steps to Reproduce
1. [Step 1]
2. [Step 2]
3. [Step 3]

### Expected Behavior
[What should happen]

### Actual Behavior
[What actually happens]

### Environment
- WordPress version: 
- WooCommerce version: 
- PHP version: 
- Browser: 

### Screenshots
[Attach screenshots if applicable]

### Error Logs
[Paste relevant error messages]
```
