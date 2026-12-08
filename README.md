![](pmpro-legacy-gateways-banner.png)

# Paid Memberships Pro - Legacy Gateways #
[comment]: # (Generate badges from shields.io, only works for .org plugins to get other stats etc. We'd have to create our own endpoints for Premium plugins)

![License](https://img.shields.io/badge/license-GPL--2.0%2B-red.svg?style=flat-square)

### Welcome to the Paid Memberships Pro - Legacy Gateways GitHub Repository
Keeps the deprecated Authorize.net, Braintree, CyberSource, 2Checkout, PayPal Express, PayPal Standard, PayPal Website Payments Pro and PayPal Payflow Pro gateways working after they are removed from Paid Memberships Pro in version 4.0.

Read the [Legacy Gateways Add On page](https://www.paidmembershipspro.com/add-ons/pmpro-legacy-gateways/) for who needs it and how it works.

## Installation ##

1. Download the current development ZIP file directly: `https://github.com/strangerstudios/pmpro-legacy-gateways/archive/dev.zip`

**Please ensure that once installing this version of the plugin to remove `-dev` from the plugin's folder name.**

## Bugs ##
If you find an issue/bug, let us know by [creating a detailed GitHub issue](https://github.com/strangerstudios/pmpro-legacy-gateways/issues/new).

## Support ##
This is a developer's portal for Paid Memberships Pro - Legacy Gateways. We do not offer support on this channel. **Any support related questions should be directed to [paidmembershipspro.com/support/](https://www.paidmembershipspro.com/support/).**

## Contributing to Paid Memberships Pro - Legacy Gateways ##
We encourage and welcome any contribution to Paid Memberships Pro - Legacy Gateways. Please read the [guidelines for contributing](https://github.com/strangerstudios/pmpro-legacy-gateways/blob/dev/.github/CONTRIBUTING.md) to this repository.

There are various **ways to the help development** of Paid Memberships Pro - Legacy Gateways:

1. Report [bugs/issues](https://github.com/strangerstudios/pmpro-legacy-gateways/issues/new) on GitHub.
2. Work on any issues by submitting a Pull Request.

Here are some ways for **non-developers to contribute** to Paid Memberships Pro - Legacy Gateways:

1. Translate Paid Memberships Pro - Legacy Gateways into your own [language](https://www.paidmembershipspro.com/paid-memberships-pro-in-your-language/).
2. [Purchase a paid membership](https://paidmembershipspro.com/pricing) to help fund ongoing development and bug fixes.
3. Leave an honest review for [Paid Memberships Pro - Legacy Gateways](https://www.paidmembershipspro.com/submit-testimonial/).

## How it works ##

The plugin holds copies of the gateway classes, their libraries, their IPN/Silent Post/webhook/INS handlers and the Braintree JS, copied from Paid Memberships Pro 3.9.1 (`dev` @ 6cd63a5f6). The copies differ from core in three ways:

- File paths: each copy loads the base `PMProGateway` class from core and its own libraries, handlers and JS from this plugin.
- The text domain is `pmpro-legacy-gateways`.
- The CyberSource error message fix from core [#3958](https://github.com/strangerstudios/paid-memberships-pro/pull/3958) and the Braintree subscription error fix from core [#3982](https://github.com/strangerstudios/paid-memberships-pro/pull/3982) are included.

On `plugins_loaded`, the plugin:

1. Loads each gateway the site uses (`pmpro_get_undeprecated_gateways()` plus the current gateway), in core's order, unless the class already exists.
2. If it loaded any gateway, loads `includes/core-compatibility.php`: the code these gateways need from core outside their classes.
3. Registers the `ipnhandler`, `authnet_silent_post`, `braintree_webhook` and `twocheckout-ins` admin AJAX actions, unless something already handles them. The URLs set up at the gateways don't change.

While core still includes the gateways (3.x), core loads them first and this plugin does nothing. On 4.0, this plugin's copies load instead. Without Paid Memberships Pro 3.9+, it does nothing.

**Until 4.0 ships, a fix to one of these gateways in core must also be copied here.** On 3.x the core copy runs; on 4.0 this one does.

## Plan for Paid Memberships Pro 4.0 ##

### Next 3.9.x point release

- Release this plugin 1.0 in the license feed. It's free and needs no license.
- Core: show an admin notice when `pmpro_has_undeprecated_gateways()` is true and `PMPRO_LEGACY_GATEWAYS_VERSION` isn't defined. It has two actions: install/activate this plugin, or open the migration tool. For PayPal Express, Website Payments Pro and Payflow Pro, lead with migrating, since PayPal is retiring NVP/SOAP.
- No code is removed from core yet.

### Core 4.0

Prototyped on the core branch [`legacy-gateways-4.0-removal`](https://github.com/dparker1005/paid-memberships-pro/tree/legacy-gateways-4.0-removal), branched from `dev` @ 6cd63a5f6. It still needs to move to `v4.0`.

Remove:

- `classes/gateways/class.pmprogateway_{twocheckout,cybersource,paypalwpp,authorizenet,payflowpro,paypalstandard,braintree,paypalexpress}.php`
- `includes/lib/Braintree`, `includes/lib/CyberSource`, `includes/lib/Twocheckout`, `includes/lib/php-jwt` (only Website Payments Pro uses it)
- `services/ipnhandler.php`, `services/authnet-silent-post.php`, `services/braintree-webhook.php`, `services/twocheckout-ins.php`, and their 4 registrations in `includes/services.php`
- `js/pmpro-braintree.js`

Change `pmpro_check_for_deprecated_gateways()` to stop requiring the class files. It keeps updating `pmpro_undeprecated_gateways`, because this plugin and the core notice read it.

Also remove the gateway-specific code outside the gateways. This plugin adds it back in `includes/core-compatibility.php`:

| Removed from core | Added back by this plugin with |
|---|---|
| Credential checks in `pmpro_is_ready()` | `pmpro_is_ready` |
| `paypalexpress` in the default refund gateways | `pmpro_allowed_refunds_gateways` |
| `pmpro_before_send_to_paypal_standard` / `pmpro_before_send_to_twocheckout` actions in `includes/fields.php` and `includes/terms-of-service.php` | The same actions |
| `pmpro_ipnhandler_level_extend_memberships()` | The same function and filter |
| Gateway debug constants in Site Health | `pmpro_site_health_constants` |
| PayPal button JS in `services/applydiscountcode.php` | `pmpro_applydiscountcode_return_js` |
| Add PayPal Express status on the Payment Settings page | `pmpro_payment_settings_gateway_status_html` |
| PayPal Express label CSS in `css/frontend/base.css` | An inline style |
| `pmpro_checkLevelFor{Payflow,Braintree,TwoCheckout}Compatibility()` and the level, discount code and Braintree PHP extension warnings | Its own admin notices on Paid Memberships Pro pages, using `pmpro_legacy_gateways_check_level_for_*()` |

That file loads only when this plugin loaded a gateway itself, so it never runs alongside core's copy on 3.x.

Delete without a replacement: the legacy gateway keys in the Wisdom stats, and examples in comments and help text. `v4.0` already removed `pmpro_paypalexpress_session_vars_for_user_fields()` and the deprecated Braintree `pmpro_subscription_cancelled` action.

Keep in core. These have to work on sites without this plugin:

- the deprecated gateway list, the detection functions, the migration tool and its emails
- the fallback gateway names in `pmpro_get_gateway_nicename()` and the "PayPal" label in the orders list, for old orders
- the checkout review step: `pmpro_getGateway()` treating `review` as PayPal Express, and `$pmpro_review`
- old upgrade routines

Still to build:

- **Checkout:** refuse the checkout before the user account is created when the selected gateway's class is missing, with a clear message. Today it fails safely (no order, no membership), but it creates the WordPress user first and shows "Unknown error generating account".
- **Notice:** make the 3.9.x notice site-wide in 4.0. Without this plugin, checkouts *and* renewal notifications stop working for these gateways.
- **Minimum version:** warn when `PMPRO_LEGACY_GATEWAYS_VERSION` is older than the version 4.0 needs, so a 4.0 fix only needs a release of this plugin.
- **Migration tool:** cancelling the old subscription automatically needs this plugin active. Without it, the tool falls back to "cancel pending". Check the wording.
- **Multiple Memberships per User:** its levels page calls `pmpro_checkLevelForBraintreeCompatibility()`, `pmpro_checkLevelForPayflowCompatibility()` and `pmpro_checkLevelForTwoCheckoutCompatibility()`, which 4.0 removes.

## Translations ##

These strings only show on 4.0, when this plugin's copies run. Translations made for core's `paid-memberships-pro` text domain don't carry over, so these gateways show in English until the `pmpro-legacy-gateways` strings are translated. Regenerate `languages/` with the Generate Translations workflow.
