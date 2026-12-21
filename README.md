# jeevaaprocess.in

The WooCommerce shop for **Jeevaa Process**, Hosur (printing, signage and branding since 1975).
It is hosted on Hostinger: WordPress + WooCommerce, PHP 8.3.

## What's in this repo

| Path | What it is |
| --- | --- |
| `wp-content/themes/jeevaa/` | Custom classic theme (home page, shop, cart, checkout, tracking, footer). This is what runs on the live site. |
| `setup/setup.php` | One-time store settings: INR, India shipping zone (₹99 flat, free over ₹500, store pickup), Cash on Delivery, pages. |
| `setup/import.php` + `products-import.json` | One-time import of the 193 products, with sizes, prices and photos. Safe to rerun: products are matched on `_jp_source_id`. |
| `setup/pages.php` | Policy pages: shipping, returns and refunds, cancellation, terms, privacy, contact. |
| `setup/track-page.php` | Creates the Track your order page and renames store pickup. |
| `static-site/` | The original static design (reference only, not deployed). |

Run the setup scripts with WP-CLI from the site root, for example `wp eval-file setup/setup.php`.

## Deploying

The live theme is deployed from `main`. The server has a clone at `~/jp-repo`, which pulls over SSH with a read-only deploy key.

1. Commit and push to `main`.
2. On the hosting account, run `~/deploy-jeevaa.sh`. It pulls `main`, mirrors `wp-content/themes/jeevaa/` into
   `domains/jeevaaprocess.in/public_html/wp-content/themes/jeevaa/` with `rsync --delete`, and flushes the WordPress cache.

Bump `JP_VER` in `functions.php` and `Version` in `style.css` when CSS or JS changes, so browsers fetch the new files.

## Business rules in the theme (`functions.php`)

- Minimum order ₹499 (`JP_MIN_ORDER`).
- When free shipping applies, the paid flat rate is hidden.
- Phone number is required at checkout.
- Checkout has a "Preferred courier" choice (`jp_couriers()`).
- Trust points appear under cart totals and the payment box.

## Order tracking (ERP integration)

The customer sees the status and tracking in three places: **My account**, the **Track your order** page
(`/track-order/`, where they enter the order number plus the phone number or email used at checkout), and the order emails.

The ERP updates orders through the WooCommerce REST API (`PUT /wp-json/wc/v3/orders/<id>`):

```json
{
  "status": "completed",
  "meta_data": [
    { "key": "jp_courier",      "value": "DTDC" },
    { "key": "jp_tracking_no",  "value": "D12345678" },
    { "key": "jp_tracking_url", "value": "https://..." }
  ]
}
```

`jp_courier_pref` holds the courier the customer chose at checkout (read-only for the ERP).
Create API keys in WP Admin, under WooCommerce → Settings → Advanced → REST API. Never commit them.

## ERP "Online store" section

The ERP (erp.jeevaaprocess.in) runs the shop through the WooCommerce REST API (`/wp-json/wc/v3`): new-catalogue review
and publishing, products, stock, visibility, categories, orders with courier tracking, order notes, coupons, customers,
payment methods (UPI ID) and shipping charges. It signs in with a WooCommerce API key (Read/Write) that is entered in the
ERP once per computer and kept only in that browser.

`inc/erp-api.php` adds `POST /wp-json/wc-jeevaa/v1/media` (multipart `file`), which saves a product photo to the media
library for the ERP. The `wc-` namespace makes WooCommerce's API key authentication apply to it.

## Payments

- Cash on Delivery is on.
- UPI QR (plugin `upi-qr-code-payment-for-woocommerce`, gateway `wc-upi`) is set up but switched off until the shop's UPI ID is entered in WooCommerce → Settings → Payments.

---
Designed and developed by [Webapp Studio](https://www.webappstudio.in).

## New catalogue (setup/new-catalogue)

A supplier catalogue converted into Jeevaa's own catalogue and imported as hidden (draft) products under
the category "New catalogue", for review before publishing. The original 193 products are untouched.

1. `python3 -I setup/new-catalogue/build.py` turns `products.csv` into `products-jp.csv`:
   Jeevaa SKUs (`JP-<CAT>-<nnn>`, variations `-<nn>`), Jeevaa model codes instead of the supplier's
   model names, original descriptions, typo fixes. `sku-map.csv` lists old SKU → new SKU and names.
   The "Creator Platform" category (other people's artwork) is left out.
2. `wp eval-file ~/jp-repo/setup/new-catalogue/import.php` imports products (no images).
3. `wp eval-file ~/jp-repo/setup/new-catalogue/images.php` adds the photos; resumable, skips bad URLs.
4. After review: `publish.php` (all) or `publish.php "Pens"` (one subcategory).
5. To undo everything: `remove.php`.

Note: the photos still come from the supplier. Replace them with Jeevaa's own photos over time.
