# CSS-HTML Selector Mismatch Report
**Date:** 2024-12-05  
**Analysis:** Auto-detected selector mismatches

---

## CRITICAL MISMATCHES DETECTED

### Category A: Container & Layout Classes

| NEW Template Class | OLD CSS Selector | Match Status | Action Required |
|-------------------|------------------|--------------|-----------------|
| `.cf-store-upgrade-options` | `.cf-store-user-upgradables` | ❌ MISMATCH | Rename to `.cf-store-user-upgradables` |
| `.cf-store-upgrade-cards` | `.cf-store-pricing-table` | ❌ MISMATCH | Rename to `.cf-store-pricing-table` |
| `.cf-store-upgrade-card` | `.cf-store-user-upgradables-item` + `.cf-store-price` | ❌ MISMATCH | Use nested structure |
| `.cf-store-upgrades-section` | NOT IN OLD CSS | ❌ MISSING | Add section or remove class |

### Category B: Card Component Classes

| NEW Template Class | OLD CSS Selector | Match Status | Action Required |
|-------------------|------------------|--------------|-----------------|
| `.plan-title` | `.cf-store-header` | ❌ MISMATCH | Rename to `.cf-store-header` |
| `.price-container` | `.cf-store-purchase-wrap` | ❌ MISMATCH | Rename to `.cf-store-purchase-wrap` |
| `.price` | `.cf-store-h2` + `.ptable-price` + `.cf-store-purchase-cost` | ❌ MISMATCH | Use `.cf-store-h2` class |
| `.upgrade-button` | `.cf-store-upgrade.button` | ⚠️ PARTIAL | Add `.cf-store-upgrade` class |
| `.current-plan-button` | `.cf-store-disabled-link` | ❌ MISMATCH | Use `.cf-store-disabled-link` |

### Category C: Tooltip Classes

| NEW Template Class | OLD CSS Selector | Match Status | Action Required |
|-------------------|------------------|--------------|-----------------|
| `.cf-store-price-tooltip` | `.bsf-tooltip` | ❌ MISMATCH | Rename to `.bsf-tooltip` |
| `.tooltip-icon` | `.bsf-exclamatory` | ❌ MISMATCH | Rename to `.bsf-exclamatory` |
| `.tooltip-content` | `.bsf-tooltip-content` | ⚠️ PARTIAL | Rename to `.bsf-tooltip-content` |
| `.tooltip-breakdown` | NOT IN OLD CSS | ❌ NEW | Keep (nested in bsf-tooltip-content) |

### Category D: Missing OLD Elements

| OLD CSS Selector | NEW Template | Status | Action Required |
|-----------------|--------------|--------|-----------------|
| `.cf-store-divider` (hr) | ❌ MISSING | NOT FOUND | Add `<hr class="cf-store-divider">` |
| `.cf-store-title-wrap` | ❌ MISSING | NOT FOUND | Add wrapper div |
| `.cf-store-renewal` | ⚠️ REPLACED | Uses `.recurring-price` | Rename to `.cf-store-renewal` |
| `.cf-store-list` | ⚠️ REPLACED | Uses `.upgrade-features` | Rename to `.cf-store-list` |
| `.cf-store-grey` (button wrapper) | ❌ MISSING | NOT FOUND | Add wrapper div |

### Category E: Coupon Classes

| NEW Template Class | OLD CSS Selector | Match Status | Action Required |
|-------------------|------------------|--------------|-----------------|
| `.coupon-code` | `.cf-store-coupon--code` | ❌ MISMATCH | Rename to `.cf-store-coupon--code` |
| `.coupon-code-block` | NOT IN OLD CSS | ❌ NEW | Remove or style separately |
| `.cf-copy-coupon-btn` | NOT IN OLD CSS | ✅ OK | Keep (JS functionality) |

### Category F: State & Modifier Classes

| NEW Template Class | OLD CSS Selector | Match Status | Action Required |
|-------------------|------------------|--------------|-----------------|
| `.current-plan` | `.cf-store-current-plan` | ⚠️ PARTIAL | Rename to `.cf-store-current-plan` |
| `.bundle-card` | NOT IN OLD CSS | ❌ NEW | Remove or add to CSS |
| `.bundle-badge` | NOT IN OLD CSS | ❌ NEW | Remove or add to CSS |

---

## SELECTOR BINDING TEST RESULTS

### A) Missing Selectors (CSS expects but template doesn't have)

```
.cf-store-user-upgradables          → Template uses .cf-store-upgrade-options ❌
.cf-store-pricing-table              → Template uses .cf-store-upgrade-cards ❌
.cf-store-user-upgradables-item      → Template uses .cf-store-upgrade-card ❌
.cf-store-price                      → Template doesn't nest this ❌
.cf-store-title-wrap                 → Template missing wrapper ❌
.cf-store-header                     → Template uses .plan-title ❌
.cf-store-purchase-wrap              → Template uses .price-container ❌
.cf-store-h2                         → Template uses .price ❌
.cf-store-upgrade                    → Template uses .upgrade-button only ❌
.cf-store-disabled-link              → Template uses .current-plan-button ❌
.cf-store-divider                    → Template missing <hr> ❌
.cf-store-renewal                    → Template uses .recurring-price ❌
.cf-store-list                       → Template uses .upgrade-features ❌
.cf-store-list-item                  → Template doesn't use ❌
.bsf-tooltip                         → Template uses .cf-store-price-tooltip ❌
.bsf-exclamatory                     → Template uses .tooltip-icon ❌
.cf-store-coupon--code               → Template uses .coupon-code ❌
```

### B) Unused Selectors (Template has but CSS doesn't style)

```
.cf-store-upgrade-options            → No CSS rules ❌
.cf-store-upgrade-cards              → No CSS rules ❌
.cf-store-upgrade-card               → No CSS rules ❌
.cf-store-upgrades-section           → No CSS rules ❌
.plan-title                          → No CSS rules ❌
.plan-description                    → No CSS rules ❌
.price-container                     → No CSS rules ❌
.price-label                         → No CSS rules ❌
.upgrade-features                    → No CSS rules ❌
.bundle-badge                        → No CSS rules ❌
.bundle-card                         → No CSS rules ❌
.coupon-code-block                   → No CSS rules ❌
.coupon-label                        → No CSS rules ❌
.tooltip-breakdown                   → No CSS rules ❌
.breakdown-row                       → No CSS rules ❌
```

### C) Elements Missing Required Classes

```
Main container:        Needs .cf-store-user-upgradables
Card grid:             Needs .cf-store-pricing-table
Individual card:       Needs .cf-store-user-upgradables-item
Card inner:            Needs .cf-store-price
Title wrapper:         Needs .cf-store-title-wrap
Plan name:             Needs .cf-store-header
Price wrapper:         Needs .cf-store-purchase-wrap
Price value:           Needs .cf-store-h2
Button wrapper:        Needs .cf-store-grey
Upgrade button:        Needs .cf-store-upgrade
Divider:               Needs <hr class="cf-store-divider">
Renewal section:       Needs .cf-store-renewal
Features list:         Needs .cf-store-list
List items:            Needs .cf-store-list-item with ::before
Tooltip:               Needs .bsf-tooltip
Tooltip icon:          Needs .bsf-exclamatory
Coupon code:           Needs .cf-store-coupon--code
```

---

## VISUAL DIFF CHECKLIST RESULTS

### Layout Structure
- ❌ Main container class wrong
- ❌ Grid layout class wrong
- ❌ Card structure flattened (missing nested .cf-store-price)
- ❌ Missing divider between sections

### Wrapper Classes
- ❌ Title wrapper missing (.cf-store-title-wrap)
- ❌ Purchase wrapper renamed
- ❌ Button wrapper missing (.cf-store-grey)

### Component Styling
- ❌ Price display class wrong (affects font size/weight)
- ❌ Button class incomplete
- ❌ Tooltip classes completely different
- ❌ Coupon badge class wrong

### Missing Elements
- ❌ No `<hr class="cf-store-divider">`
- ❌ No `.cf-store-grey` wrapper for buttons
- ❌ Renewal section structure simplified

---

## DECISION: PATCHING STRATEGY

**Chosen Approach:** **Rename NEW template classes to match OLD CSS**

**Reasoning:**
1. OLD CSS is already copied and production-ready (344 lines)
2. Renaming template classes = fewer changes than rewriting CSS
3. Maintains OLD plugin's proven visual design
4. Reduces maintenance burden

**Alternative Rejected:** Rewrite CSS to match NEW classes
- Would require rewriting 344 lines of CSS
- Risk of introducing visual regressions
- More work, same outcome

---

## PATCH PRIORITY

### Priority 1: CRITICAL (Breaks Layout)
1. ✅ Rename `.cf-store-upgrade-options` → `.cf-store-user-upgradables`
2. ✅ Rename `.cf-store-upgrade-cards` → `.cf-store-pricing-table`
3. ✅ Restructure card to use `.cf-store-user-upgradables-item` + `.cf-store-price`
4. ✅ Add missing `.cf-store-title-wrap`
5. ✅ Rename `.price-container` → `.cf-store-purchase-wrap`
6. ✅ Rename `.price` → `.cf-store-h2`

### Priority 2: HIGH (Affects Styling)
7. ✅ Add missing `<hr class="cf-store-divider">`
8. ✅ Rename `.plan-title` → `.cf-store-header`
9. ✅ Add `.cf-store-upgrade` to button classes
10. ✅ Add `.cf-store-grey` wrapper around buttons
11. ✅ Rename `.recurring-price` → `.cf-store-renewal`
12. ✅ Rename `.upgrade-features` → `.cf-store-list`
13. ✅ Ensure list items have `.cf-store-list-item`

### Priority 3: MEDIUM (Tooltip & Details)
14. ✅ Rename `.cf-store-price-tooltip` → `.bsf-tooltip`
15. ✅ Rename `.tooltip-icon` → `.bsf-exclamatory`
16. ✅ Rename `.tooltip-content` → `.bsf-tooltip-content`
17. ✅ Rebuild tooltip inner HTML to match OLD format

### Priority 4: LOW (Coupon & Polish)
18. ✅ Rename `.coupon-code` → `.cf-store-coupon--code`
19. ✅ Add discount percentage span `.cf-store-coupon--discount`
20. ✅ Remove/hide unstyled NEW classes (bundle-badge, etc.)

---

## EXECUTION PLAN

1. **Backup current template** ✅ (create .bak file)
2. **Apply structural patches** (Priority 1)
3. **Apply styling patches** (Priority 2)
4. **Apply detail patches** (Priority 3-4)
5. **Run verification tests**
6. **Generate final report**

---

**End of Mismatch Report**
