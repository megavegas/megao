# MegaO

MegaO is a WooCommerce SEO engine for ordinary WordPress themes. It prints titles, descriptions, canonical URLs, social tags, and structured data through WordPress and WooCommerce hooks, so the active theme keeps its own HTML.

The public repository is English. Persian, Arabic, and Hindi translations ship in `languages/`.

## What store managers get

- Search titles and descriptions for the home page, products, categories, and pages, with a preview on the product editor.
- Canonical URLs for filtered, sorted, and priced catalog views.
- Product schema that repeats the visible price, currency, SKU, brand, and stock. Ratings are included only when the product has reviews.
- Sitemaps for products, categories, pages, posts, and product images.
- `robots.txt` rules for cart, checkout, account, search, and catalog filters.
- `llms.txt` built from the store name, contact details, categories, and recently updated products.
- A 301 redirect when a published product or category slug changes.
- A catalog health check for short copy, missing images, empty alt text, missing SKU or price, and duplicate titles.

If Yoast SEO, Rank Math, All in One SEO, SEOPress, or The SEO Framework is active, MegaO stays in companion mode. Those plugins keep printing head tags. MegaO still stores its own product fields, runs the health check, and keeps saved redirects.

## Annual license

The storefront engine runs for one year after payment. The price is 100 USD.

- USDT on Tron (TRC20), address `TMqUY6x1kUetS8BvH7WApNWG3uZhvNLW36`
- DOGE on BNB Smart Chain (BEP20), address `0x7f77f7c060f74f8977aff5e3f0ca481c807342ac`

Send the exact invoice amount. Native Dogecoin does not arrive at the BNB Smart Chain address. Check the currency, network, and address before you send. A mismatch can permanently lose the funds.

Saved redirects keep working after the year ends. Titles, schema, sitemaps, and `llms.txt` wait for renewal.

## Install

1. Install and activate WooCommerce.
2. Copy this folder to `wp-content/plugins/megao`.
3. Activate MegaO.
4. Open MegaO → License and complete the annual payment.
5. Set the organization name, logo URL, and title templates in MegaO → Settings.

Requires WordPress 6.0, WooCommerce 7.0, and PHP 7.4.

## License

GPL-2.0-or-later.
