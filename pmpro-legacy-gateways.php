<?php
/**
 * Plugin Name: Paid Memberships Pro - Legacy Gateways
 * Description: Keeps the deprecated Authorize.net, Braintree, CyberSource, 2Checkout, PayPal Express, PayPal Standard, PayPal Website Payments Pro and PayPal Payflow Pro gateways working after they are removed from Paid Memberships Pro.
 * Version: 1.0.1
 * Author: Paid Memberships Pro
 * Author URI: https://www.paidmembershipspro.com
 * Text Domain: pmpro-legacy-gateways
 * Domain Path: /languages
 * License: GPL-2.0+
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PMPRO_LEGACY_GATEWAYS_VERSION', '1.0.1' );
define( 'PMPRO_LEGACY_GATEWAYS_DIR', dirname( __FILE__ ) );
define( 'PMPRO_LEGACY_GATEWAYS_BASE_FILE', __FILE__ );

/**
 * Get the gateways included in this plugin.
 *
 * Listed in the order Paid Memberships Pro loaded them, which sets their order in the gateway dropdown.
 *
 * @since 1.0
 *
 * @return array Gateway slugs.
 */
function pmpro_legacy_gateways_get_gateways() {
	return array(
		'twocheckout',
		'cybersource',
		'paypalwpp',
		'authorizenet',
		'payflowpro',
		'paypalstandard',
		'braintree',
		'paypalexpress',
	);
}

/**
 * Get the gateway services included in this plugin.
 *
 * @since 1.0
 *
 * @return array Admin AJAX action => file in the services folder.
 */
function pmpro_legacy_gateways_get_services() {
	return array(
		'authnet_silent_post' => 'authnet-silent-post.php',
		'braintree_webhook'   => 'braintree-webhook.php',
		'ipnhandler'          => 'ipnhandler.php',
		'twocheckout-ins'     => 'twocheckout-ins.php',
	);
}

/**
 * Load the gateways and services that Paid Memberships Pro no longer loads itself.
 *
 * Paid Memberships Pro versions that still include these gateways load them first,
 * so this function does nothing on those versions.
 *
 * @since 1.0
 */
function pmpro_legacy_gateways_load() {
	// Paid Memberships Pro 3.9+ tracks which deprecated gateways a site uses.
	if ( ! function_exists( 'pmpro_get_undeprecated_gateways' ) ) {
		return;
	}

	// Load the same gateways Paid Memberships Pro did: any the site has used, plus the current gateway.
	$gateways_in_use   = pmpro_get_undeprecated_gateways();
	$gateways_in_use[] = get_option( 'pmpro_gateway' );
	$loaded_gateways   = array();
	foreach ( pmpro_legacy_gateways_get_gateways() as $gateway ) {
		if ( in_array( $gateway, $gateways_in_use, true ) && ! class_exists( 'PMProGateway_' . $gateway ) ) {
			require_once PMPRO_LEGACY_GATEWAYS_DIR . '/classes/gateways/class.pmprogateway_' . $gateway . '.php';
			$loaded_gateways[] = $gateway;
		}
	}

	// Paid Memberships Pro no longer has these gateways, so add the rest of the code they need.
	if ( ! empty( $loaded_gateways ) ) {
		require_once PMPRO_LEGACY_GATEWAYS_DIR . '/includes/core-compatibility.php';
	}

	// Keep the same URLs for the IPN, Silent Post, webhook and INS handlers set up at the gateways.
	foreach ( array_keys( pmpro_legacy_gateways_get_services() ) as $action ) {
		if ( ! has_action( 'wp_ajax_nopriv_' . $action ) ) {
			add_action( 'wp_ajax_nopriv_' . $action, 'pmpro_legacy_gateways_run_service' );
			add_action( 'wp_ajax_' . $action, 'pmpro_legacy_gateways_run_service' );
		}
	}
}
add_action( 'plugins_loaded', 'pmpro_legacy_gateways_load', 1 );

/**
 * Load the languages folder for translations.
 *
 * @since 1.0
 */
function pmpro_legacy_gateways_load_textdomain() {
	load_plugin_textdomain( 'pmpro-legacy-gateways', false, basename( dirname( __FILE__ ) ) . '/languages' );
}
add_action( 'plugins_loaded', 'pmpro_legacy_gateways_load_textdomain' );

/**
 * Run the gateway service for the current admin AJAX action.
 *
 * @since 1.0
 */
function pmpro_legacy_gateways_run_service() {
	$action   = str_replace( array( 'wp_ajax_nopriv_', 'wp_ajax_' ), '', current_action() );
	$services = pmpro_legacy_gateways_get_services();
	require_once PMPRO_LEGACY_GATEWAYS_DIR . '/services/' . $services[ $action ];
	exit;
}
