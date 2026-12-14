=== Fluid Pay for WooCommerce ===
Contributors: fluidpay
Tags: woocommerce, payments, credit card, ach, payment gateway
Requires at least: 6.9
Tested up to: 7.2
Requires PHP: 8.1
WC requires at least: 9.0
WC tested up to: 11.3
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept card and ACH payments in WooCommerce through Fluid Pay, with hosted fields, saved methods, refunds, and webhooks.

== Description ==

Fluid Pay for WooCommerce connects your store to Fluid Pay so customers can pay by credit card or ACH at checkout.

Features:

* Hosted tokenizer fields (card data does not touch your server)
* Credit card and ACH payment methods (WooCommerce Blocks checkout)
* Saved payment methods / vaulting
* Sale and authorize transaction modes
* Automatic surcharge / service fee / cash discount via Fluid Pay Calculate
* Refunds from the WooCommerce order screen
* Webhooks to sync settlement, void, and refund status
* WooCommerce Subscriptions renewal charges
* Sandbox and production environments
* High-Performance Order Storage (HPOS) compatible

A Fluid Pay merchant account is required. The plugin itself is free; payment processing is billed by Fluid Pay under your merchant agreement.

The JavaScript sources of the bundled `build/` files are included in the `src/` folder and are built with `npm install && npm run build`.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install the zip via Plugins → Add New → Upload.
2. Activate the plugin through the Plugins screen.
3. Go to WooCommerce → Settings → Payments → Fluid Pay (card gateway settings).
4. Enter your Fluid Pay API URL, API key, and public key for sandbox and/or production.
5. Enable the gateway and the card / ACH methods you want to offer.
6. Place a test order in sandbox mode before going live.

== Frequently Asked Questions ==

= Does this plugin support the classic shortcode checkout? =

No. Checkout requires the WooCommerce Blocks checkout. The payment fields also work on the pay for order, change subscription payment method and add payment method pages.

= Where do I find API credentials? =

In your Fluid Pay merchant dashboard. Use sandbox credentials for testing and production credentials for live charges.

= Are card numbers stored on my WordPress site? =

No. Card and ACH details are collected by the Fluid Pay hosted tokenizer. Your site only receives opaque payment tokens.

== External services ==

This plugin connects to the Fluid Pay payment gateway (https://www.fluidpay.com) to process payments. Fluid Pay is required for the plugin to work.

* **Tokenizer script** – On checkout, pay-for-order and add-payment-method pages the plugin loads `tokenizer.js` from the Fluid Pay host of the active environment (`https://app.fluidpay.com` or `https://sandbox.fluidpay.com`, or the API URL you configured). The card or bank account details the customer types in are sent directly to Fluid Pay and exchanged for a token; they never reach your server.
* **Payment API** – When an order is paid, refunded, captured or voided, and when a subscription renews, the plugin sends the order amounts and line items (product name, SKU, short description, quantity and price), billing and shipping address, customer email, the customer's IP address and the payment token to the Fluid Pay API.
* **Fee calculation** – While the customer is on checkout, the cart amounts, the billing state and the first digits of the card number (BIN) are sent to the Fluid Pay API to calculate surcharges, service fees and cash discounts.
* **Device fingerprint** – If a fingerprint public key is configured, the plugin loads Fluid Pay's device fingerprint library (`dfp.js`) from the same Fluid Pay host on checkout. It collects a device fingerprint of the customer's browser, which is encrypted with that key and sent to Fluid Pay with the transaction for fraud prevention.
* **Webhooks** – When you save the settings, or click Create / Recreate webhook, the plugin registers a webhook URL of your site with Fluid Pay, so Fluid Pay can report settlement, void and refund status changes back to your store. Test webhook asks Fluid Pay to send a test event to that URL.
* **Support reports** – Only when an administrator submits the support form in the plugin settings, the message, the attached files, and, if the administrator allows it, the plugin logs and WordPress/WooCommerce environment information are sent to Fluid Pay.

Use of the Fluid Pay service is governed by the merchant agreement between the store owner and Fluid Pay or their Fluid Pay partner.

Fluid Pay privacy policy: https://www.fluidpay.com/privacy-policy

== Changelog ==

= 1.0.0 =
* Initial release.
