# AGENT.md

This file provides guidance to Qoder when working with the **Store Upgrade Manager** repository (plugin slug: `cf-store-upgrades-manager`).

## Purpose

The agent helps generate and update plugin artifacts for Store Upgrade Manager — a WooCommerce plugin that allows store owners to configure product & variation upgrade mappings and assign per-upgrade discounts from the product edit screen.

**Important constraints**
- **No licensing functionality** included.
- PHP 8+ with strict types.
- Modern, namespaced code using the `StoreUpgradesManager` namespace (no vendor namespace).
- Use a trait-based instance creation (e.g. `Traits\SingletonTrait`).
- Clear separation: Admin UI, Data repository, Validation, Frontend discount logic, REST API.
- Use WordPress & WooCommerce APIs (avoid custom direct DB queries when possible).

---

## Agent Responsibilities

- Generate plugin skeleton and files using the namespace `StoreUpgradesManager`.
- Create admin metabox rendering and saving logic.
- Create repository classes to read/write upgrade mappings as product post meta.
- Create validators for upgrade selections and discount values.
- Create frontend price adjustment logic (hooks into WooCommerce cart).
- Create optional REST endpoint(s) under `wp-json/cf-upgrades/v1/`.
- Produce `README.md` and `ARCHITECTURE.md` updates when requested.
- Provide tasks to patch single files (diff/patch mode) rather than regenerating entire repo.

---

## Commands / Tasks

- `generate-plugin` — Create plugin header, autoload config (composer), basic classes.
- `generate-admin-ui` — Create metabox, assets, Select2 integration, saving logic.
- `generate-repository` — Create `UpgradeRepository` and `Validators`.
- `generate-frontend` — Create `UpgradeApplier` which modifies cart totals.
- `generate-rest` — Create REST controller `UpgradeRestController`.
- `generate-docs` — Update `README.md` and `ARCHITECTURE.md`.
- `patch:<file>` — Modify only a specific file (e.g. `patch:src/Admin/ProductUpgradeMetaBox.php`).

---

## Files & Structure the Agent Generates

```
cf-store-upgrades-manager/
├── cf-store-upgrades-manager.php
├── readme.md
├── AGENT.md
├── ARCHITECTURE.md
├── composer.json
├── src/
│   ├── Traits/
│   │   └── SingletonTrait.php
│   ├── Core/
│   │   └── Plugin.php
│   ├── Admin/
│   │   ├── ProductUpgradeMetaBox.php
│   │   ├── ProductUpgradeSaver.php
│   │   └── Assets.php
│   ├── Data/
│   │   ├── UpgradeRepository.php
│   │   └── Validators.php
│   ├── Frontend/
│   │   ├── UpgradeApplier.php
│   │   └── Templates.php
│   ├── REST/
│   │   └── UpgradeRestController.php
│   └── Utils/
│       └── Sanitize.php
└── assets/
    ├── css/
    └── js/
```

---

## Meta Keys / Data Shape

Store upgrade mappings in product post meta:

- `_cf_upgrades_enabled` (string: 'yes'|'no')
- `_cf_upgrades_items` (array - serialized JSON):
  - Each item:
    - `product_id` (int)
    - `variation_id` (int|null)
    - `discount_type` ('percent'|'fixed')
    - `discount_value` (float)
    - `sort_order` (int)

Example storage (JSON-serializable):
```php
[
  [
    'product_id' => 123,
    'variation_id' => 0,
    'discount_type' => 'percent',
    'discount_value' => 20.0,
    'sort_order' => 0
  ],
  ...
]
```

---

## Security & Validation Rules for the Agent to Enforce

- Use `current_user_can('manage_woocommerce')` for admin save actions.
- Always verify admin nonces on save.
- Prevent self-selection (product cannot be its own upgrade).
- Prevent duplicate identical upgrade entries.
- Discount validation:
  - Percent: 0 < value <= 100
  - Fixed: value >= 0 and <= product price (sensible check)
- Sanitize values before saving.

---

## REST API (Optional)

**Route**: `GET /wp-json/cf-upgrades/v1/product/{id}`  
Returns the upgrade mapping for a product (public read).

Auth considerations:
- Public read allowed for logged-in users or with appropriate capability hook.
- No sensitive data returned.

---

## Qoder Best Practices

- Provide patch updates, not full re-generation when modifying single features.
- Keep generated files minimal — skeletons & interfaces — to let developers fill business logic.
- When asked to generate code, prefer short focused prompts (e.g., “Generate only the Validator class”).
