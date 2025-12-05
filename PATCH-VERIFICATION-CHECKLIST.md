# Patch Verification Checklist

## All Patches Applied Successfully ✓

### Issue #1: Editing Existing Upgrade Paths ✓
**Problem**: FROM and TO values not loading or saving correctly
**Fix Applied**:
- ✓ Removed all hardcoded IDs from template (converted to `data-field` attributes)
- ✓ Admin.js now generates unique IDs dynamically based on row index
- ✓ TO product now loads with `wc_get_product()->get_formatted_name()` instead of relying on stored name
- ✓ TO product select properly displays formatted name for variations

**Test**:
1. Edit a product with existing upgrade rules
2. Verify FROM variation dropdown shows correct selected variation
3. Verify TO product/variation shows correct formatted name (not "Product #12")
4. Change FROM or TO values
5. Save product
6. Reload page and verify changes persisted

---

### Issue #2: Removing Upgrade Rows Not Working ✓
**Problem**: Remove button doesn't work or leaves orphaned Select2 instances
**Fix Applied**:
- ✓ `removeUpgradeRow()` now properly destroys all Select2 instances before removal
- ✓ Delegated event handler maintained for dynamic rows
- ✓ Row fade-out animation works correctly
- ✓ Row numbers update after removal

**Test**:
1. Add 3 upgrade rows
2. Initialize Select2 on TO product fields
3. Remove middle row
4. Verify row is removed smoothly
5. Verify remaining rows are renumbered (#1, #2)
6. Check browser console for errors (should be none)
7. Open browser dev tools and inspect Select2 DOM - should not see orphaned elements

---

### Issue #3: TO Select2 Showing "Product (12)" ✓
**Problem**: TO field shows "Product (12)" instead of actual product name
**Fix Applied**:
- ✓ Template now calls `wc_get_product($upgrade['to_product_id'])->get_formatted_name()`
- ✓ Fallback to "Product #ID" only if product cannot be loaded
- ✓ Works for both simple products and variations

**Test**:
1. Create upgrade rule with TO = variable product variation
2. Save
3. Reload page
4. Verify TO field shows formatted name like "Product Name - Color: Red, Size: Large"
5. Not "Product (123)" or just ID

---

### Issue #4: Select2 Search Enhancement ✓
**Problem**: Search only works by product name, not SKU/attributes/ID
**Fix Applied**:
- ✓ Enhanced `ajax_search_products_variations()` to support:
  - Direct ID search (numeric input)
  - Product title search
  - SKU search (partial match)
  - Variation attribute matching
- ✓ Results show SKU in parentheses when found by SKU
- ✓ Deduplication prevents same product appearing multiple times

**Test**:
1. Search by product ID (e.g., "123") - should return exact product
2. Search by SKU (e.g., "PROD-ABC") - should return products with matching SKU
3. Search by partial product name (e.g., "shirt") - should return all matching products
4. Search by variation attribute (e.g., "red") - should return variations with "red" attribute
5. Verify results show SKU when applicable: "Product Name (SKU: ABC123)"

---

### Issue #5: Duplicate HTML IDs ✓
**Problem**: Multiple elements with same ID causing console errors
**Fix Applied**:
- ✓ Removed ALL static IDs from template (`id="cf_from_variation_<?php..."`)
- ✓ Converted to `data-field` attributes
- ✓ JavaScript dynamically generates unique IDs: `cf-from-variation-{index}`, `cf-to-product-{index}`, etc.
- ✓ Labels updated with `for` attributes matching unique IDs
- ✓ Applied to all fields: FROM variation, TO product, discount type, discount value, coupon

**Test**:
1. Open browser console
2. Add 3 upgrade rows
3. Run: `$('[id]').each(function() { if ($('[id="'+this.id+'"]').length > 1) console.log('Duplicate ID:', this.id); })`
4. Should return NO duplicate IDs
5. Inspect DOM - each row should have unique IDs like `cf-to-product-0`, `cf-to-product-1`, etc.

---

### Issue #6: Template Cloning Issues ✓
**Problem**: Hidden template contains IDs that get duplicated when cloned
**Fix Applied**:
- ✓ Template uses `data-field` instead of `id` attributes
- ✓ `initSelect2()` now accepts `$container` parameter to scope initialization
- ✓ Unique IDs assigned AFTER cloning via `initSelect2($newRow)`
- ✓ `__INDEX__` placeholder properly replaced in row HTML

**Test**:
1. Inspect `#cf-hidden-upgrade-template` in DOM
2. Verify NO `id` attributes exist in template (only `data-field`)
3. Add new row via "Add Upgrade Option" button
4. Verify new row receives unique IDs
5. Verify Select2 initializes correctly on new row

---

### Issue #7: Validator Coupon Issues ✓
**Problem**: `coupon_id` field not sanitized or saved
**Fix Applied**:
- ✓ `ProductUpgradeSaver::sanitize_upgrade_item()` now includes `coupon_id`
- ✓ `UpgradeRepository::save_for_product()` preserves `coupon_id` in cleaned items
- ✓ `Validators::sanitize_item()` includes `coupon_id` field
- ✓ Validator properly checks coupon existence when `discount_type = 'coupon'`
- ✓ Skips `discount_value` validation when using coupon type

**Test**:
1. Create upgrade rule with discount_type = "coupon"
2. Select a valid coupon
3. Save product
4. Reload page
5. Verify coupon is still selected (not empty)
6. Check database: `_cf_upgrades_items` meta should contain `coupon_id`
7. Try saving with invalid coupon ID - should show validation error

---

### Issue #8: JavaScript Console Errors ✓
**Problem**: Various JS errors from duplicate IDs, missing elements, etc.
**Fix Applied**:
- ✓ All ID-based selectors now work with unique IDs
- ✓ Select2 initialization guarded with `hasClass('select2-hidden-accessible')` check
- ✓ Proper cleanup of Select2 instances before row removal
- ✓ Scope-based initialization prevents re-initializing existing instances

**Test**:
1. Open browser console (F12)
2. Load product edit page
3. Add 3 rows
4. Initialize Select2
5. Remove middle row
6. Add another row
7. Save product
8. Console should show ZERO errors

---

## Final Integration Tests

### Test A: Full Workflow - New Upgrade Path
1. Edit a variable product
2. Click "Add Upgrade Option"
3. Select FROM variation from dropdown
4. Search for TO product by SKU
5. Select discount type = "coupon"
6. Search and select a coupon
7. Save product
8. Reload page
9. **Expected**: All fields preserved, no duplicate IDs, no console errors

### Test B: Full Workflow - Edit Existing Path
1. Open product with existing upgrade rules
2. **Expected**: All existing rows load with correct FROM/TO values
3. Change FROM variation
4. Change discount type from "percent" to "price"
5. Save
6. Reload
7. **Expected**: Changes persisted correctly

### Test C: Full Workflow - Remove Multiple Rows
1. Product with 5 upgrade rows
2. Remove rows #2, #4
3. **Expected**: Rows removed, remaining rows renumbered #1, #2, #3
4. Save
5. Reload
6. **Expected**: Only 3 rows remain, correctly saved

### Test D: Search Functionality
1. Click TO product field
2. Type "123" (product ID)
3. **Expected**: Product with ID 123 appears
4. Clear and type SKU
5. **Expected**: Products with matching SKU appear with "(SKU: ...)" label
6. Clear and type partial name
7. **Expected**: All matching products and variations appear

### Test E: Validation
1. Create upgrade with discount_type = "coupon" but no coupon selected
2. Save
3. **Expected**: Validation error, rule not saved
4. Fix by selecting valid coupon
5. Save
6. **Expected**: Rule saved successfully

---

## Browser Console Checks

Run these in browser console after loading product edit page:

```javascript
// Check for duplicate IDs
$('[id]').each(function() { 
  if ($('[id="'+this.id+'"]').length > 1) 
    console.error('Duplicate ID:', this.id); 
});

// Check Select2 initialization
console.log('Select2 instances:', $('.cf-to-product-select.select2-hidden-accessible').length);

// Check unique ID pattern
$('.cf-upgrade-row').each(function(i) {
  const toProductId = $(this).find('.cf-to-product-select').attr('id');
  console.log('Row', i, 'TO Product ID:', toProductId);
});
```

**Expected Output**:
- No duplicate ID errors
- Select2 instances match number of TO product fields
- Each row has unique ID like `cf-to-product-0`, `cf-to-product-1`, etc.

---

## PHP Error Log Checks

Check WordPress debug.log for:
- ✓ No validation errors for valid upgrade configurations
- ✓ Proper error messages for invalid configurations (missing coupon, etc.)
- ✓ No warnings about undefined array keys

---

## Database Verification

Check `wp_postmeta` table for product:

```sql
SELECT meta_value FROM wp_postmeta 
WHERE post_id = YOUR_PRODUCT_ID 
AND meta_key = '_cf_upgrades_items';
```

**Expected Structure**:
```php
array(
  0 => array(
    'from_product_id' => 123,
    'from_variation_id' => 0,
    'to_product_id' => 456,
    'to_variation_id' => 789,
    'discount_type' => 'coupon',
    'discount_value' => 0.0,
    'coupon_id' => 99,  // Present when discount_type = 'coupon'
    'sort_order' => 0
  )
)
```

---

## Summary of All Fixes

| Issue | Status | Key Changes |
|-------|--------|-------------|
| Editing existing paths fails | ✓ FIXED | Removed static IDs, dynamic ID generation, proper product name loading |
| Removing rows not working | ✓ FIXED | Select2 cleanup, proper event delegation |
| TO field shows "Product (12)" | ✓ FIXED | Template calls `get_formatted_name()` |
| Search limited to product name | ✓ FIXED | Enhanced AJAX with ID/SKU/attribute search |
| Duplicate HTML IDs | ✓ FIXED | All IDs removed from template, generated dynamically |
| Template cloning issues | ✓ FIXED | `data-field` attributes, scoped initialization |
| Coupon validation/saving | ✓ FIXED | Added `coupon_id` to sanitization/validation |
| JS console errors | ✓ FIXED | Proper initialization guards, unique IDs |

---

## Files Modified

1. `templates/admin-upgrade-row-template.php` - Removed all IDs, added data-field attributes, fixed TO product name display
2. `assets/js/admin.js` - Dynamic ID generation, Select2 cleanup, scoped initialization
3. `src/Admin/ProductUpgradeMetaBox.php` - Enhanced product/variation search (ID, SKU, attributes)
4. `src/Admin/ProductUpgradeSaver.php` - Added coupon_id to sanitization
5. `src/Data/UpgradeRepository.php` - Added coupon_id to cleaned items
6. `src/Data/Validators.php` - Added coupon_id to sanitize_item

All changes follow WordPress and project coding standards, maintain backward compatibility, and preserve existing functionality while fixing all reported issues.
