# Quick Start Guide - Frontend Entry Subsystem

## Immediate Setup Steps

### 1. Create the Upgrade Page (2 minutes)

1. Go to **Pages → Add New** in WordPress admin
2. Title: "Manage Upgrades" (or any title you prefer)
3. In the content editor, add the shortcode:
   ```
   [store_upgrades]
   ```
4. Click **Publish**
5. Copy the page URL for later use

### 2. Configure a Product with Upgrades (3 minutes)

1. Go to **Products → All Products**
2. Edit any existing subscription product
3. Scroll down to the **CF Store Upgrades** metabox
4. Click **Add Upgrade Option**
5. Select an upgrade product from the dropdown
6. Set discount type (percent or fixed)
7. Enter discount value
8. Click **Update**

### 3. Test the Upgrade Flow (5 minutes)

#### Test 1: Login Form
1. Open your upgrade page in an incognito/private window
2. You should see the login form
3. ✅ Expected: WordPress login form displayed

#### Test 2: Subscription List
1. Log in as a user with subscriptions
2. Navigate to the upgrade page
3. ✅ Expected: List of subscriptions with "Upgrade" buttons

#### Test 3: Upgrade Options
1. Click an "Upgrade" button
2. ✅ Expected: Grid of upgrade cards with pricing
3. Click "Upgrade Now"
4. ✅ Expected: Redirect to WooCommerce cart/checkout

---

## Verification Checklist

### Quick Tests

Run these to verify everything works:

- [ ] Shortcode renders without PHP errors
- [ ] Login form displays for logged-out users
- [ ] Subscription list shows for logged-in users
- [ ] Upgrade options display with valid parameters
- [ ] CSS loads correctly (check browser console)
- [ ] JS loads correctly (check browser console)
- [ ] Upgrade buttons link to WooCommerce cart
- [ ] Mobile responsive design works

### Admin Tools Test

Access the test page at: **Tools → CF Upgrades Test**

This will show:
- System requirements check
- Shortcode registration status
- Template system verification
- Asset file existence

---

## Common Issues & Solutions

### Issue: Shortcode shows as plain text

**Solution:**
- Ensure the plugin is activated
- Check for PHP errors in debug log
- Verify PHP version is 8.0+

### Issue: "No subscriptions found" message

**Solutions:**
- User needs active subscriptions
- WooCommerce Subscriptions must be active
- Check subscription status in WooCommerce

### Issue: CSS/JS not loading

**Solutions:**
- Clear browser cache
- Clear WordPress cache
- Check file permissions (should be 644)
- Verify shortcode exists on the page

### Issue: Upgrade options not showing

**Solutions:**
- Product must have upgrades configured
- Check `_cf_upgrades_enabled` meta is set to 'yes'
- Verify upgrade products exist and are published
- Check user has active subscription for the product

---

## Sample URL Structures

### Subscription List View
```
https://yoursite.com/manage-upgrades/
```

### Upgrade Options View (Regular)
```
https://yoursite.com/manage-upgrades/?switch-subscription=123&item=456&_wcsnonce=abc123
```

### Upgrade Options View (Bundle)
```
https://yoursite.com/manage-upgrades/?bundle-subscription=123&bundle-item=456&_wcsnonce=abc123
```

---

## Testing with WP-CLI (Optional)

If you have WP-CLI installed:

```bash
# Check if shortcode is registered
wp eval "global \$shortcode_tags; var_dump(isset(\$shortcode_tags['store_upgrades']));"

# Get plugin version
wp eval "echo \StoreUpgradesManager\Core\Plugin::instance()->get_version();"

# Check if class exists
wp eval "echo class_exists('StoreUpgradesManager\Frontend\UpgradePageHandler') ? 'YES' : 'NO';"
```

---

## Browser Console Checks

### Check Assets Loaded

Open browser console (F12) and run:

```javascript
// Check if JS loaded
console.log(typeof CFStoreUpgrades);
// Expected: "object"

// Check localized data
console.log(cfStoreUpgrades);
// Expected: {ajaxUrl: "...", nonce: "..."}
```

### Check CSS Classes

```javascript
// Check if CSS classes exist
document.querySelector('.cf-store-upgrade-options');
// Expected: element or null (depending on view)
```

---

## File Permissions

Ensure these files have correct permissions:

```bash
chmod 644 assets/css/frontend.css
chmod 644 assets/js/frontend.js
chmod 644 templates/upgrade-options.php
chmod 644 src/Frontend/UpgradePageHandler.php
chmod 644 src/Frontend/Templates.php
```

---

## What to Check in Browser DevTools

### Network Tab
1. Look for `frontend.css` - should be 200 OK
2. Look for `frontend.js` - should be 200 OK
3. Check file sizes match expected

### Console Tab
1. Should have no JavaScript errors
2. `CFStoreUpgrades` should be defined
3. `cfStoreUpgrades` should contain ajax data

### Elements Tab
1. Check for classes: `.cf-store-upgrade-options`, `.cf-store-subscriptions-list`
2. Verify styles are applied
3. Check responsive breakpoints (resize window)

---

## Getting Help

### Debug Mode

Enable WordPress debug mode in `wp-config.php`:

```php
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
```

Then check `wp-content/debug.log` for errors.

### Useful Hooks for Debugging

Add to your theme's `functions.php`:

```php
// Log shortcode execution
add_action( 'init', function() {
    error_log( 'Store Upgrades shortcode registered: ' . 
        ( shortcode_exists( 'store_upgrades' ) ? 'YES' : 'NO' ) );
}, 20 );

// Log template loading
add_filter( 'cf_upgrades_template_data', function( $data, $template_name ) {
    error_log( 'Loading template: ' . $template_name );
    return $data;
}, 10, 2 );
```

---

## Next Steps After Setup

Once basic setup is complete:

1. **Configure More Products**
   - Add upgrade paths to all relevant products
   - Set appropriate discount levels
   - Test upgrade flow for each

2. **Customize Styling**
   - Override CSS in your theme
   - Adjust colors to match brand
   - Test responsive design

3. **Add to Navigation**
   - Add upgrade page to user account menu
   - Link from "My Account" page
   - Add to dashboard widgets

4. **Monitor Usage**
   - Track upgrade conversions
   - Monitor for errors
   - Gather user feedback

---

## Support Resources

- **Documentation**: See `FRONTEND-ENTRY.md` for complete docs
- **Implementation Details**: See `IMPLEMENTATION-SUMMARY.md`
- **Architecture**: See `ARCHITECTURE.md`
- **Flow Diagram**: See `FRONTEND-FLOW.md`

---

## Success Metrics

You'll know it's working when:

✅ Shortcode renders without errors  
✅ Login form shows for anonymous users  
✅ Subscriptions list shows for logged-in users  
✅ Upgrade cards display correctly  
✅ Upgrade buttons add items to cart  
✅ Styles look good on mobile  
✅ No JavaScript errors in console  
✅ Page loads quickly (< 2 seconds)  

---

**Setup Time:** ~10 minutes  
**Testing Time:** ~15 minutes  
**Total Time to Live:** ~25 minutes  

**Last Updated:** December 3, 2025
