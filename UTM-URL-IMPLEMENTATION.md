# UTM Tracking & URL Builder Implementation

## Overview
This document describes the UTM tracking, URL builder, and helper utilities implementation for the CF Store Upgrades Manager plugin.

## Files Created

### 1. `src/Frontend/UtmTracker.php`
**Purpose**: Handles UTM parameter preservation across the upgrade flow.

**Key Features**:
- Captures UTM parameters (`utm_source`, `utm_medium`, `utm_campaign`, `utm_term`, `utm_content`) from incoming requests
- Stores UTM parameters in PHP session for persistence across page loads
- Automatically appends stored UTM parameters to upgrade URLs
- Integrates via WordPress filters: `cf_upgrades_add_to_cart_url` and `cf_upgrades_bundle_add_to_cart_url`

**Security Measures**:
- All UTM parameters are sanitized using `sanitize_text_field()`
- Session is only started if not already active and headers not sent
- Parameters are stored as arrays to prevent injection attacks

**Usage**:
```php
// Automatic - UTM tracker is initialized in UpgradePageHandler::init()
$utm_tracker = UtmTracker::instance();
$utm_tracker->init();

// Manual usage
$utm_params = $utm_tracker->get_stored_utm_params();
$url = $utm_tracker->add_utm_to_url( $base_url );
```

### 2. `src/Frontend/UrlBuilder.php`
**Purpose**: Builds secure upgrade URLs with proper parameters and nonces.

**Key Features**:
- `build_upgrade_url()` - Main method for building upgrade URLs
  - Parameters: subscription_id, item_id, product_id, variation_id, product_type
  - Supports both 'variation' and 'bundle' product types
  - Validates subscription ownership before generating URLs
  - Automatically includes UTM parameters
  - Returns escaped URLs via `esc_url_raw()`

- `build_upgrade_options_url()` - Builds URL for viewing upgrade options page
  - Used for "Upgrade" buttons in subscription list
  - No add-to-cart action, just displays options

- `build_my_account_upgrade_url()` - Generates URLs for My Account page upgrade buttons
  - Finds upgrade page URL from settings or via shortcode search

**Security Measures**:
- Validates subscription ownership: `validate_subscription_ownership()`
- Creates fresh nonces for each URL: `wp_create_nonce( 'wcs_switch_request' )`
- Escapes all URLs with `esc_url_raw()`
- Sanitizes all integer parameters with `absint()`
- Validates user is logged in before generating URLs

**Usage**:
```php
$url_builder = UrlBuilder::instance();

// Build upgrade URL for variation
$url = $url_builder->build_upgrade_url(
    $subscription_id,
    $item_id,
    $product_id,
    $variation_id,
    'variation'
);

// Build upgrade URL for bundle
$url = $url_builder->build_upgrade_url(
    $subscription_id,
    $item_id,
    $product_id,
    $bundle_id,
    'bundle'
);

// Check if current request is an upgrade
if ( $url_builder->is_upgrade_request() ) {
    $type = $url_builder->get_upgrade_type(); // 'variation', 'bundle', or 'none'
}
```

### 3. `assets/js/coupon-copy.js`
**Purpose**: Standalone JavaScript module for coupon code clipboard functionality.

**Key Features**:
- Modern Clipboard API support with fallback to `execCommand`
- Automatic feature detection
- Visual feedback (button changes to "Copied!" for 2 seconds)
- Error handling with "Failed" state
- jQuery-based event delegation for dynamic content
- Exposed globally as `window.CFCouponCopy`

**Usage**:
```javascript
// Automatic - binds to .cf-copy-coupon-btn buttons
// HTML: <button class="cf-copy-coupon-btn" data-coupon="SAVE20">Copy</button>

// Manual programmatic usage
CFCouponCopy.copyText('COUPON_CODE').then(success => {
    console.log('Copy successful:', success);
});
```

## Files Updated

### 4. `src/Frontend/UpgradePageHandler.php`
**Changes**:
- Added `UrlBuilder` and `UtmTracker` as class properties
- Initialized both helpers in constructor
- Called `$this->utm_tracker->init()` in `init()` method
- Replaced manual URL building with `$url_builder->build_upgrade_options_url()`
- Added coupon-copy.js to asset enqueue
- Deprecated old `build_upgrade_url()` method (now delegates to UrlBuilder)

### 5. `templates/upgrade-options.php`
**Changes**:
- Added `use StoreUpgradesManager\Frontend\UrlBuilder;` at top
- Instantiated `$url_builder` for use in template
- Replaced all `add_query_arg()` URL building with `$url_builder->build_upgrade_url()`
- URLs now include:
  - Proper security nonces
  - UTM parameter preservation
  - Subscription ownership validation
  - Proper escaping via esc_url_raw()

### 6. `src/Core/Plugin.php`
**Changes**:
- Added `use StoreUpgradesManager\Frontend\UtmTracker;` import

## Integration Points

### Filters Available
```php
// Modify upgrade URLs before output
add_filter( 'cf_upgrades_build_upgrade_url', function( $url, $subscription_id, $item_id, $product_id, $variation_id, $product_type ) {
    // Modify $url
    return $url;
}, 10, 6 );

// Modify upgrade options page URLs
add_filter( 'cf_upgrades_build_upgrade_options_url', function( $url, $subscription_id, $item_id, $is_bundle ) {
    // Modify $url
    return $url;
}, 10, 4 );

// Already existed - now automatically includes UTM params
add_filter( 'cf_upgrades_add_to_cart_url', 'my_custom_function' );
add_filter( 'cf_upgrades_bundle_add_to_cart_url', 'my_custom_function' );
```

## UTM Tracking Flow

1. **User arrives with UTM parameters**: `?utm_source=email&utm_campaign=summer`
2. **UtmTracker captures on `wp` hook**: Stores in `$_SESSION['cf_utm_params']`
3. **User browses to upgrade page**: UTM params persist in session
4. **Upgrade URL generated**: UrlBuilder calls UtmTracker to append stored UTMs
5. **User clicks upgrade button**: All original UTM params are preserved in cart/checkout
6. **Conversion tracked**: Attribution data flows through to order completion

## Security Checklist

✅ All URLs escaped with `esc_url_raw()`
✅ Subscription ownership validated before URL generation
✅ Fresh nonces created for each request
✅ Integer IDs sanitized with `absint()`
✅ UTM parameters sanitized with `sanitize_text_field()`
✅ Session started safely (checks `headers_sent()`)
✅ User login state verified
✅ Template uses UrlBuilder (no direct `add_query_arg`)

## Behavior Match with Previous Plugin

The implementation matches the behavior described in FRONTEND-FLOW.md:

1. **UTM Preservation**: ✅ Captured on first visit, stored in session, applied to all upgrade URLs
2. **URL Structure**: ✅ Maintains exact parameter structure for WCS compatibility
3. **Security**: ✅ Nonces, ownership validation, escaped output
4. **Coupon Copy**: ✅ Modern clipboard API with fallback, visual feedback
5. **Bundle vs Variation**: ✅ Different parameter sets (`bundle-subscription` vs `switch-subscription`)

## Testing Checklist

- [ ] UTM parameters persist across page loads
- [ ] Upgrade URLs include stored UTM parameters
- [ ] Subscription ownership validation prevents unauthorized access
- [ ] Coupon copy works in modern browsers (Chrome, Firefox, Safari)
- [ ] Coupon copy fallback works in older browsers
- [ ] Bundle upgrade URLs use correct parameter structure
- [ ] Variation upgrade URLs use correct parameter structure
- [ ] URLs are properly escaped in template output
- [ ] Nonces are validated on upgrade action
- [ ] Session doesn't cause header errors

## Future Enhancements

- Add option to clear UTM parameters after conversion
- Add admin UI to view/manage stored UTM parameters
- Add UTM parameter expiration (auto-clear after X days)
- Add analytics integration (Google Analytics, Facebook Pixel)
- Add option to customize which UTM parameters to track
