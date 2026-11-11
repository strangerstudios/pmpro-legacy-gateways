# Paid Memberships Pro - Legacy Gateways

Keeps the 8 deprecated gateways working after Paid Memberships Pro 4.0 removes them from core: 2Checkout, CyberSource, PayPal Website Payments Pro, Authorize.net, PayPal Payflow Pro, PayPal Standard, Braintree and PayPal Express.

## How it works

The plugin holds copies of the gateway classes, their libraries, their IPN/Silent Post/webhook/INS handlers and the Braintree JS, copied from core 3.9.1 (`dev` @ 6cd63a5f6). The only edits are file paths: each copy loads the base `PMProGateway` class from core and its own libraries, handlers and JS from this plugin.

On `plugins_loaded`, the plugin:

1. Loads each gateway the site uses (`pmpro_get_undeprecated_gateways()` plus the current gateway), in core's order, unless the class already exists.
2. Registers the `ipnhandler`, `authnet_silent_post`, `braintree_webhook` and `twocheckout-ins` admin AJAX actions, unless something already handles them. The URLs set up at the gateways don't change.

While core still includes the gateways (3.x), core loads them first and this plugin does nothing. On 4.0, this plugin's copies load instead. Without PMPro 3.9+, it does nothing.

**Until 4.0 ships, a fix to one of these gateways in core must also be copied here.** On 3.x the core copy runs; on 4.0 this one does.

## Plan

### Next 3.9.x point release

- Release this plugin 1.0 in the license feed. It's free and needs no license.
- Core: show an admin notice when `pmpro_has_undeprecated_gateways()` is true and `PMPRO_LEGACY_GATEWAYS_VERSION` isn't defined. It has two actions: install/activate this plugin, or open the migration tool. For PayPal Express, Website Payments Pro and Payflow Pro, lead with migrating, since PayPal is retiring NVP/SOAP.
- No code is removed from core yet.

### Core 4.0

Prototyped on the local core branch `legacy-gateways-4.0-removal` (812bdf2a0, branched from `dev` @ 6cd63a5f6).

Remove:

- `classes/gateways/class.pmprogateway_{twocheckout,cybersource,paypalwpp,authorizenet,payflowpro,paypalstandard,braintree,paypalexpress}.php`
- `includes/lib/Braintree`, `includes/lib/CyberSource`, `includes/lib/Twocheckout`, `includes/lib/php-jwt` (only Website Payments Pro uses it)
- `services/ipnhandler.php`, `services/authnet-silent-post.php`, `services/braintree-webhook.php`, `services/twocheckout-ins.php`, and their 4 registrations in `includes/services.php`
- `js/pmpro-braintree.js`

Change:

- `pmpro_check_for_deprecated_gateways()`: stop requiring the class files. Keep updating `pmpro_undeprecated_gateways`, because this plugin reads it.
- `adminpages/functions.php` and `adminpages/admin_header.php`: wrap the two direct `PMProGateway_braintree::` calls in `class_exists()`. Without the guard, a site still set to Braintree gets a fatal error in the admin.

Still to build (not in the prototype):

- **Checkout:** refuse the checkout before the user account is created when the selected gateway's class is missing, with a clear message. Today it fails safely (no order, no membership), but it creates the WordPress user first and shows "Unknown error generating account".
- **Notice:** make the 3.9.x notice site-wide in 4.0. Without this plugin, checkouts *and* renewal notifications stop working for these gateways.
- **Migration tool:** cancelling the old subscription automatically needs this plugin active. Without it, the tool falls back to "cancel pending". Check the wording.

Keep in core. These are small and harmless without this plugin, and this plugin relies on them:

- the deprecated gateway list, the detection functions, the migration tool and its emails
- gateway nicenames in `pmpro_get_gateway_nicename()` (old orders)
- per-gateway credential checks in `pmpro_is_ready()`
- `pmpro_getGateway()` treating `review` as PayPal Express
- `paypalexpress` in the default `pmpro_allowed_refunds_gateways`
- the `pmpro_before_send_to_paypal_standard` / `pmpro_before_send_to_twocheckout` hooks in `includes/fields.php` and `includes/terms-of-service.php`
- the PayPal button JS in `services/applydiscountcode.php`
- the Braintree / 2Checkout level compatibility warnings
- `pmpro_ipnhandler_level_extend_memberships`
- the PayPal Express label CSS in `css/frontend/base.css`
- the deprecated Braintree `pmpro_subscription_cancelled` action
- old upgrade routines

Moving any of these into this plugin would require this plugin to know which core version provides what. If core ever drops one, ship a release of this plugin that adds it first.

## Open decisions

- **Text domain.** The copied files still use `paid-memberships-pro`, so they stay identical to core and use core's translations. Once core 4.0 drops these strings, translations for them disappear. Before 4.0, either switch these files to `pmpro-legacy-gateways` and carry over core's translations, or accept English-only text for these gateways.
- **Pre-existing bugs copied as-is.** `PMProGateway_cybersource::charge()` calls `sprintf( '...: %' )`, which throws a fatal error on PHP 8 whenever the CyberSource request fails. It does the same in core today. Fix it in core and here together.
