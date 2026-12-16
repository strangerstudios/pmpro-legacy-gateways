=== Paid Memberships Pro - Legacy Gateways ===
Contributors: strangerstudios, paidmembershipspro
Tags: pmpro, paid memberships pro, gateways, paypal, authorize.net
Requires at least: 5.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPL-2.0+
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Keeps the deprecated payment gateways working after they are removed from Paid Memberships Pro.

== Description ==

This plugin requires Paid Memberships Pro.

Paid Memberships Pro deprecated these gateways and will remove them from the core plugin in version 4.0:

* Authorize.net
* Braintree
* CyberSource
* 2Checkout
* PayPal Express
* PayPal Standard
* PayPal Website Payments Pro
* PayPal Payflow Pro

Install this plugin to keep taking payments and processing renewals with one of these gateways after you update to Paid Memberships Pro 4.0. The gateways work exactly as they did in Paid Memberships Pro. The IPN, Silent Post, webhook and INS URLs set up at your gateway do not change.

While your version of Paid Memberships Pro still includes these gateways, it uses its own copies and this plugin does nothing.

These gateways only receive security fixes. We recommend moving to a supported gateway. Paid Memberships Pro 3.9 and later include a tool to migrate members from a deprecated gateway on the Payment Settings page.

PayPal is retiring the NVP/SOAP API that PayPal Express, PayPal Website Payments Pro and PayPal Payflow Pro use. Sites using those gateways should move to the PayPal Gateway Add On or another supported gateway.

== Installation ==

1. Upload the `pmpro-legacy-gateways` directory to the `/wp-content/plugins/` directory of your site.
1. Activate the plugin through the 'Plugins' menu in WordPress.

== Frequently Asked Questions ==

= I found a bug in the plugin. =

Please post it in the issues section of GitHub and we'll fix it as soon as we can. Thanks for helping. https://github.com/strangerstudios/pmpro-legacy-gateways/issues

== Changelog ==
= 1.0.3 - 2026-12-16 =
* SECURITY: PayPal Standard and 2Checkout orders are now always sent offsite to be paid. #9 (@dparker1005)
* SECURITY: Fixed 2Checkout payment notifications completing a checkout when they reported a lower amount or a different currency than the order. #7 (@dparker1005)
* BUG FIX: Fixed PayPal Standard completing a checkout again when PayPal sent the same payment notification more than once, which changed the membership again and re-sent the checkout emails. #6 (@dparker1005)

= 1.0.2 - 2026-12-09 =
* SECURITY: PayPal Standard checkouts are now only completed when the payment was made in the site's currency. #4 (@dparker1005, @kta1kri)
* SECURITY: A 2Checkout return now only completes the order it was paid for. Returns and notifications are refused when the sale was already used for another order or the order is not a 2Checkout order, and returns are also refused when the amount paid is less than the order total. #5 (@dparker1005, @kta1kri)

= 1.0.1 - 2026-12-08 =
* SECURITY: PayPal Standard checkouts now wait for PayPal to report the payment as completed before giving the membership, so pending payments such as eChecks no longer give access before the money clears. Reported by Yuli Heriyanto. #2 (@dparker1005)

= 1.0 - 2026-12-03 =
* Initial release with the Authorize.net, Braintree, CyberSource, 2Checkout, PayPal Express, PayPal Standard, PayPal Website Payments Pro and PayPal Payflow Pro gateways from Paid Memberships Pro 3.9.1.
