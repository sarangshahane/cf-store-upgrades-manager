# Quick Reference: UTM Tracking & URL Builder

## For Developers: Quick Copy-Paste Examples

### Building Upgrade URLs

```php
use StoreUpgradesManager\Frontend\UrlBuilder;

$url_builder = UrlBuilder::instance();

// Variation upgrade
$url = $url_builder->build_upgrade_url(
    $subscription_id,  // 123
    $item_id,          // 456
    $product_id,       // 789
    $variation_id,     // 1011 (or 0 for simple product)
    'variation'        // type
);

// Bundle upgrade  
$url = $url_builder->build_upgrade_url(
    $subscription_id,  // 123
    $item_id,          // 456
    $bundle_id,        // 789
    $bundle_id,        // 789 (same as product_id for bundles)
    'bundle'           // type
);

// Upgrade options page (no add-to-cart)
$url = $url_builder->build_upgrade_options_url($subscription_id, $item_id);
```

### Working with UTM Parameters

```php
use StoreUpgradesManager\Frontend\UtmTracker;

$utm = UtmTracker::instance();

// Get all stored UTM params
$params = $utm->get_stored_utm_params();
// Returns: ['utm_source' => 'email', 'utm_campaign' => 'summer']

// Get specific param
$source = $utm->get_utm_param('utm_source');

// Add UTMs to any URL
$url = $utm->add_utm_to_url('https://example.com/checkout');

// Check if UTMs exist
if ($utm->has_stored_utm_params()) {
    // Do something
}

// Clear UTMs
$utm->clear_utm_params();
```

### Template Usage

```php
// In template files
use StoreUpgradesManager\Frontend\UrlBuilder;

$url_builder = UrlBuilder::instance();

// Generate upgrade URL
$upgrade_url = $url_builder->build_upgrade_url(
    $subscription->get_id(),
    $item->get_id(),
    $option['product_id'],
    $option['variation_id'],
    'variation'
);

// Output safely
echo '<a href="' . esc_url($upgrade_url) . '">Upgrade</a>';
```

### JavaScript Coupon Copy

```html
<!-- Automatic -->
<button class="cf-copy-coupon-btn" data-coupon="SAVE20">
    Copy Code
</button>

<script>
// Manual programmatic copy
CFCouponCopy.copyText('COUPON_CODE')
    .then(success => {
        console.log('Copied successfully!');
    })
    .catch(err => {
        console.error('Copy failed:', err);
    });
</script>
```

### Filters & Hooks

```php
// Modify upgrade URLs
add_filter('cf_upgrades_build_upgrade_url', function($url, $sub_id, $item_id, $prod_id, $var_id, $type) {
    // Add custom parameter
    return add_query_arg('custom', 'value', $url);
}, 10, 6);

// Modify add-to-cart URLs (automatically gets UTMs)
add_filter('cf_upgrades_add_to_cart_url', function($url) {
    // Modify URL
    return $url;
});

// Modify bundle URLs (automatically gets UTMs)
add_filter('cf_upgrades_bundle_add_to_cart_url', function($url) {
    // Modify URL
    return $url;
});
```

## File Locations

```
src/Frontend/
├── UrlBuilder.php       → URL generation
├── UtmTracker.php       → UTM tracking
├── UpgradePageHandler.php → Shortcode handler
└── ...

assets/js/
├── coupon-copy.js       → Clipboard functionality
├── frontend.js          → General frontend JS
└── admin.js             → Admin JS

templates/
└── upgrade-options.php  → Main upgrade UI
```

## Common Patterns

### Pattern 1: Generate Upgrade Link in My Account

```php
$url_builder = UrlBuilder::instance();
$upgrade_url = $url_builder->build_my_account_upgrade_url(
    $subscription->get_id(),
    $item->get_id()
);
```

### Pattern 2: Check if Current Page is Upgrade Request

```php
$url_builder = UrlBuilder::instance();

if ($url_builder->is_upgrade_request()) {
    $type = $url_builder->get_upgrade_type(); // 'variation', 'bundle', or 'none'
}
```

### Pattern 3: Parse Upgrade URL Parameters

```php
$url_builder = UrlBuilder::instance();

// From current request
$params = $url_builder->parse_upgrade_url();

// From specific URL
$params = $url_builder->parse_upgrade_url($some_url);

// Returns array with: switch-subscription, item, bundle-subscription, bundle-item, _wcsnonce
```

## Security Notes

✅ **Always use UrlBuilder** - Don't build URLs manually
✅ **Never output URLs unescaped** - Use `esc_url()` or `esc_url_raw()`
✅ **Subscription ownership validated** - UrlBuilder checks automatically
✅ **Fresh nonces generated** - New nonce for each URL
✅ **All IDs sanitized** - `absint()` applied automatically

## Debugging

```php
// Enable debug logging
add_action('wp', function() {
    $utm = UtmTracker::instance();
    error_log('Stored UTMs: ' . print_r($utm->get_stored_utm_params(), true));
});

// Test URL building
add_action('wp', function() {
    $url_builder = UrlBuilder::instance();
    $url = $url_builder->build_upgrade_url(123, 456, 789, 1011, 'variation');
    error_log('Generated URL: ' . $url);
});

// Check if request is upgrade
add_action('wp', function() {
    $url_builder = UrlBuilder::instance();
    error_log('Is upgrade request: ' . ($url_builder->is_upgrade_request() ? 'yes' : 'no'));
    error_log('Upgrade type: ' . $url_builder->get_upgrade_type());
});
```

## Testing URLs

```bash
# Test with UTM parameters
https://yoursite.com/upgrades/?utm_source=email&utm_campaign=test

# Test variation upgrade
https://yoursite.com/upgrades/?switch-subscription=123&item=456&_wcsnonce=abc123

# Test bundle upgrade  
https://yoursite.com/upgrades/?bundle-subscription=123&bundle-item=456&_wcsnonce=abc123
```

## Quick Troubleshooting

| Issue | Solution |
|-------|----------|
| UTM params not persisting | Check if sessions are working: `var_dump(session_id());` |
| URLs not generated | Verify user is logged in and owns subscription |
| Coupon copy fails | Check browser console, ensure jQuery loaded |
| "Headers already sent" | UtmTracker starts session safely, check for output before init |
| Nonce verification fails | Ensure WooCommerce Subscriptions is active |

## Performance Tips

- URLs are cached per-request (UrlBuilder is singleton)
- UTM session storage is minimal (5 params max)
- No database queries added
- JavaScript is lightweight (~4KB)

## Browser Support

- **Modern browsers**: Full Clipboard API support
- **Legacy browsers**: execCommand fallback
- **Mobile**: Touch-friendly, tested on iOS/Android
- **IE11**: Fallback method works

---

**Need Help?** Check:
1. IMPLEMENTATION-CHECKLIST.md - Full testing guide
2. UTM-URL-IMPLEMENTATION.md - Complete documentation
3. IMPLEMENTATION-SUMMARY-UTM.md - Feature overview
