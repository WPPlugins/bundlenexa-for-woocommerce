=== BundleNexa for WooCommerce ===
Contributors: devmehedihasan
Tags: woocommerce, bundles, quantity discounts, product bundles, discounts
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Create product bundles and quantity-break offers for WooCommerce with discounts, variable products, scheduling, popups, and countdowns.

== Description ==

Floating button positions include top-left, top-center, top-right, middle-left, middle-right, bottom-left, bottom-center, and bottom-right.

BundleNexa for WooCommerce lets store managers build conversion-focused bundle offers directly from the WordPress admin dashboard. Each campaign can be displayed on selected product pages or all product pages and can use simple or variable WooCommerce products.

Campaign types:

* Product Bundle — each offer tier can contain its own products and quantities, with an optional trigger product.
* Quantity Break — Buy 1, Buy 2, Buy 3 and similar offers for the same product, including a separate variation selection for each included unit.

Each offer tier supports:

* Custom offer title.
* Quantity.
* No discount, percentage discount, or fixed discount.
* Custom badge such as “Save 10%”, “Best Value”, or “2 + 1 Free”.
* Optional offer image.
* Product components and per-component quantities for product bundles.

Front-end controls include In Page, Pop Up and Floating display styles, popup animation/delay, campaign title/subheading, CTA text, countdown timer, scheduling, optional free shipping, product images, savings/total visibility, and appearance colors/radius.

The plugin adds real WooCommerce cart line items, applies the bundle discount proportionally across those lines, validates stock and variations server-side, groups bundle lines for removal, and stores bundle metadata on orders.

== Features ==

* Tier-specific product bundle builder.
* Same-product quantity breaks.
* Simple and variable product support.
* Separate variation selection for each quantity-break unit.
* Tier-specific products and quantities.
* Percentage, fixed and no-discount offers.
* Custom offer badges and images.
* Specific product or all-product campaign triggers.
* Optional inclusion of the trigger product.
* In Page, Pop Up and Floating display styles.
* Popup animation and delay.
* Campaign title, subheading, CTA and floating-button text.
* Countdown timer and start/end scheduling.
* Optional bundle free shipping.
* Front-end appearance customization from the admin dashboard.
* Shortcode: `[wcsb_campaign id="123"]`.
* Real WooCommerce cart items and proportional discount pricing.
* Bundle group removal to prevent partial discounted bundles.
* Bundle metadata on WooCommerce orders.
* HPOS compatibility declaration.
* Local plugin assets with WordPress/WooCommerce libraries.
* No tracking, telemetry, external CDN assets or remote executable code.

== Installation ==

1. Install and activate WooCommerce.
2. Upload the `bundlenexa-for-woocommerce` folder to `/wp-content/plugins/`, or install the ZIP through Plugins > Add New > Upload Plugin.
3. Activate BundleNexa for WooCommerce.
4. Go to WooCommerce > Bundle Offers.
5. Add a new campaign, configure the trigger products and offers, then Publish it.

== Frequently Asked Questions ==

= Does this work with variable products? =

Yes. Customers can select required variation attributes before adding a bundle. Quantity-break campaigns can select a different variation for each unit in the tier.

= Are bundle products real WooCommerce cart items? =

Yes. Each component is added as a normal WooCommerce cart line with bundle metadata and its calculated discounted unit price.

= Does the plugin contact any third-party server? =

No. Version 1.0.0 does not send data to external services and does not load JavaScript, CSS, fonts or images from third-party CDNs.

= What happens if one bundle item is removed from the cart? =

The remaining items belonging to the same bundle group are removed as well, preventing a partial discounted bundle from remaining in the cart.

= How does free shipping work? =

When enabled for a campaign, shipping rates for a WooCommerce shipping package containing that bundle are set to zero. Stores with complex split-package shipping rules should test this behavior with their shipping extensions.

== Privacy ==

BundleNexa for WooCommerce does not collect, transmit or track personal data. It does not contact external servers. Bundle metadata is stored with cart/order data as needed for WooCommerce order processing.

== Screenshots ==

1. Campaign builder with display and trigger settings.
2. Product bundle configuration and preview.
3. Quantity-break tier configuration.
4. Front-end in-page bundle card.
5. Popup and floating bundle display options.

== Changelog ==

= 1.0.0 =
* Initial public release.
* Added product-bundle and quantity-break campaigns.
* Added variable product support.
* Added in-page, popup and floating displays.
* Added scheduling and countdown support.
* Added cart pricing, order metadata and optional free shipping.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
