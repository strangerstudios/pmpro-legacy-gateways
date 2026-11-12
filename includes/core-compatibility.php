<?php
/**
 * Code these gateways need from Paid Memberships Pro outside of their own classes.
 *
 * Paid Memberships Pro included this code until 4.0, when the gateways were removed.
 * This file is only loaded when this plugin loaded a gateway itself, so it never
 * runs alongside the copy in Paid Memberships Pro.
 *
 * @since 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Check the credentials of a gateway from this plugin when Paid Memberships Pro checks if setup is complete.
 *
 * @since 1.0
 *
 * @param bool $r Whether setup is complete.
 * @return bool
 */
function pmpro_legacy_gateways_is_ready( $r ) {
	global $pmpro_gateway_ready, $pmpro_pages_ready;

	// Paid Memberships Pro already found the gateway ready, or doesn't need one.
	if ( $pmpro_gateway_ready ) {
		return $r;
	}

	$gateway = get_option( 'pmpro_gateway' );
	if ( ! in_array( $gateway, pmpro_legacy_gateways_get_gateways(), true ) || ! class_exists( 'PMProGateway_' . $gateway ) ) {
		return $r;
	}

	$gateway_environment = get_option( 'pmpro_gateway_environment' );
	switch ( $gateway ) {
		case 'authorizenet':
			$pmpro_gateway_ready = $gateway_environment && get_option( 'pmpro_loginname' ) && get_option( 'pmpro_transactionkey' );
			break;
		case 'paypalwpp':
		case 'paypalexpress':
			$pmpro_gateway_ready = $gateway_environment && get_option( 'pmpro_gateway_email' ) && get_option( 'pmpro_apiusername' ) && get_option( 'pmpro_apipassword' ) && get_option( 'pmpro_apisignature' );
			break;
		case 'paypalstandard':
			$pmpro_gateway_ready = $gateway_environment && get_option( 'pmpro_gateway_email' );
			break;
		case 'payflowpro':
			$pmpro_gateway_ready = get_option( 'pmpro_payflow_partner' ) && get_option( 'pmpro_payflow_vendor' ) && get_option( 'pmpro_payflow_user' ) && get_option( 'pmpro_payflow_pwd' );
			break;
		case 'braintree':
			$pmpro_gateway_ready = $gateway_environment && get_option( 'pmpro_braintree_merchantid' ) && get_option( 'pmpro_braintree_publickey' ) && get_option( 'pmpro_braintree_privatekey' );
			break;
		case 'twocheckout':
			$pmpro_gateway_ready = $gateway_environment && get_option( 'pmpro_twocheckout_apiusername' ) && get_option( 'pmpro_twocheckout_apipassword' );
			break;
		case 'cybersource':
			$pmpro_gateway_ready = $gateway_environment && get_option( 'pmpro_cybersource_merchantid' ) && get_option( 'pmpro_cybersource_securitykey' );
			break;
	}
	$pmpro_gateway_ready = (bool) $pmpro_gateway_ready;

	return $pmpro_gateway_ready && $pmpro_pages_ready;
}
add_filter( 'pmpro_is_ready', 'pmpro_legacy_gateways_is_ready', 5 );

/**
 * Allow refunds for PayPal Express orders.
 *
 * @since 1.0
 *
 * @param array $gateways Gateways that support refunds.
 * @return array
 */
function pmpro_legacy_gateways_allowed_refunds_gateways( $gateways ) {
	if ( class_exists( 'PMProGateway_paypalexpress' ) && ! in_array( 'paypalexpress', $gateways, true ) ) {
		$gateways[] = 'paypalexpress';
	}
	return $gateways;
}
add_filter( 'pmpro_allowed_refunds_gateways', 'pmpro_legacy_gateways_allowed_refunds_gateways', 5 );

/**
 * Save user fields and terms of service consent before sending the member to PayPal Standard or 2Checkout.
 *
 * @since 1.0
 */
function pmpro_legacy_gateways_add_before_send_actions() {
	$actions = array(
		'paypalstandard' => 'pmpro_before_send_to_paypal_standard',
		'twocheckout'    => 'pmpro_before_send_to_twocheckout',
	);
	foreach ( $actions as $gateway => $action ) {
		if ( class_exists( 'PMProGateway_' . $gateway ) ) {
			add_action( $action, 'pmpro_after_checkout_update_consent', 10, 2 );
			add_action( $action, 'pmpro_after_checkout_save_fields', 20, 2 );
		}
	}
}
pmpro_legacy_gateways_add_before_send_actions();

/*
	Same thing as pmpro_checkout_level_extend_memberships() but when processed by the ipnhandler for PayPal standard.

	Keeps the name it had in Paid Memberships Pro, which loads it first when it still has it.
*/
if ( ! function_exists( 'pmpro_ipnhandler_level_extend_memberships' ) ) {
	function pmpro_ipnhandler_level_extend_memberships( $level, $user_id ) {
		global $pmpro_msg, $pmpro_msgt;

		// does this level expire? are they an existing user of this level?
		if ( ! empty( $level ) && ! empty( $level->expiration_number ) && pmpro_hasMembershipLevel( $level->id, $user_id ) ) {
			// get the current enddate of their membership
			$user_level = pmpro_getSpecificMembershipLevelForUser( $user_id, $level->id );

			// bail if their existing level doesn't have an end date
			if ( empty( $user_level ) || empty( $user_level->enddate ) ) {
				return $level;
			}

			// calculate days left
			$todays_date = current_time( 'timestamp' );
			$expiration_date = $user_level->enddate;
			$time_left = $expiration_date - $todays_date;

			// time left?
			if ( $time_left > 0 ) {
				// convert to days and add to the expiration date (assumes expiration was 1 year)
				$days_left = floor( $time_left / ( 60 * 60 * 24 ) );

				// figure out days based on period
				if ( $level->expiration_period == 'Day' ) {
					$total_days = $days_left + $level->expiration_number;
				} elseif ( $level->expiration_period == 'Week' ) {
					$total_days = $days_left + $level->expiration_number * 7;
				} elseif ( $level->expiration_period == 'Month' ) {
					$total_days = $days_left + $level->expiration_number * 30;
				} elseif ( $level->expiration_period == 'Year' ) {
					$total_days = $days_left + $level->expiration_number * 365;
				}

				// update number and period
				$level->expiration_number = $total_days;
				$level->expiration_period = 'Day';
			}
		}

		return $level;
	}
}
add_filter( 'pmpro_ipnhandler_level', 'pmpro_ipnhandler_level_extend_memberships', 10, 2 );

/**
 * Show the debug constants for these gateways in Site Health.
 *
 * @since 1.0
 *
 * @param array  $constants Constants to show in Site Health.
 * @param string $gateway   The current gateway.
 * @return array
 */
function pmpro_legacy_gateways_site_health_constants( $constants, $gateway ) {
	$gateway_constants = array(
		'authorizenet'   => array(
			'PMPRO_AUTHNET_SILENT_POST_DEBUG' => __( 'Authorize.net Silent Post Debug Mode', 'pmpro-legacy-gateways' ),
		),
		'braintree'      => array(
			'PMPRO_BRAINTREE_WEBHOOK_DEBUG' => __( 'Braintree Webhook Debug Mode', 'pmpro-legacy-gateways' ),
		),
		'paypalwpp'      => array(
			'PMPRO_IPN_DEBUG' => __( 'PayPal IPN Debug Mode', 'pmpro-legacy-gateways' ),
		),
		'paypalexpress'  => array(
			'PMPRO_IPN_DEBUG' => __( 'PayPal IPN Debug Mode', 'pmpro-legacy-gateways' ),
		),
		'paypalstandard' => array(
			'PMPRO_IPN_DEBUG' => __( 'PayPal IPN Debug Mode', 'pmpro-legacy-gateways' ),
		),
		'twocheckout'    => array(
			'PMPRO_INS_DEBUG' => __( '2Checkout INS Debug Mode', 'pmpro-legacy-gateways' ),
		),
	);

	if ( isset( $gateway_constants[ $gateway ] ) ) {
		$constants = array_merge( $constants, $gateway_constants[ $gateway ] );
	}

	return $constants;
}
add_filter( 'pmpro_site_health_constants', 'pmpro_legacy_gateways_site_health_constants', 5, 2 );

/**
 * Swap the PayPal button and the submit button when a discount code changes whether the checkout is free.
 *
 * @since 1.0
 *
 * @param string      $discount_code    The discount code.
 * @param int         $discount_code_id The discount code ID.
 * @param int         $level_id         The level ID.
 * @param object|bool $code_level       The level with the discount code applied, or false if the code is invalid.
 */
function pmpro_legacy_gateways_applydiscountcode_return_js( $discount_code, $discount_code_id, $level_id, $code_level ) {
	if ( empty( $code_level ) || ! in_array( pmpro_getGateway(), array( 'paypalexpress', 'paypalstandard' ), true ) ) {
		return;
	}
	?>
	jQuery('#pmpro_billing_address_fields').hide();
	jQuery('#pmpro_payment_information_fields').hide();
	<?php
	if ( pmpro_areLevelsFree( array( $code_level ) ) ) {
		?>
		jQuery('#pmpro_paypalexpress_checkout').hide();
		jQuery('#pmpro_submit_span').show();
		<?php
	} else {
		?>
		jQuery('#pmpro_submit_span').hide();
		jQuery('#pmpro_paypalexpress_checkout').show();
		<?php
	}
}
add_action( 'pmpro_applydiscountcode_return_js', 'pmpro_legacy_gateways_applydiscountcode_return_js', 5, 4 );

/**
 * Show PayPal Express as enabled on the Payment Settings page when the Add PayPal Express Add On offers it.
 *
 * @since 1.0
 *
 * @param string $gateway_status_html The status HTML.
 * @param string $gateway_slug        The gateway being shown.
 * @return string
 */
function pmpro_legacy_gateways_payment_settings_gateway_status_html( $gateway_status_html, $gateway_slug ) {
	if ( 'paypalexpress' !== $gateway_slug || ! function_exists( 'pmproappe_pmpro_valid_gateways' ) || 'paypalexpress' === get_option( 'pmpro_gateway' ) ) {
		return $gateway_status_html;
	}

	return '<span class="pmpro_tag pmpro_tag-has_icon pmpro_tag-info">' . esc_html__( 'Enabled (via Add On)', 'pmpro-legacy-gateways' ) . '</span> <span class="pmpro_tag pmpro_tag-has_icon pmpro_tag-error">' . esc_html__( 'Not Supported', 'pmpro-legacy-gateways' ) . '</span>';
}
add_filter( 'pmpro_payment_settings_gateway_status_html', 'pmpro_legacy_gateways_payment_settings_gateway_status_html', 10, 2 );

/**
 * Space out the PayPal Express option when checkout offers a choice of gateways.
 *
 * @since 1.0
 */
function pmpro_legacy_gateways_enqueue_styles() {
	if ( class_exists( 'PMProGateway_paypalexpress' ) ) {
		wp_add_inline_style( 'pmpro_frontend_base', '#pmpro_payment_method span.gateway_paypalexpress { margin-left: var(--pmpro--base--spacing--large); }' );
	}
}
add_action( 'wp_enqueue_scripts', 'pmpro_legacy_gateways_enqueue_styles', 20 );

/**
 * Warn on Paid Memberships Pro admin pages when levels, discount codes or the server don't work with the current gateway.
 *
 * @since 1.0
 */
function pmpro_legacy_gateways_admin_notices() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only; only checks which admin page is being viewed.
	$page = isset( $_REQUEST['page'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['page'] ) ) : '';
	if ( 0 !== strpos( $page, 'pmpro-' ) ) {
		return;
	}

	$gateway = get_option( 'pmpro_gateway' );
	$level_checks = array(
		'payflowpro'  => 'pmpro_legacy_gateways_check_level_for_payflow',
		'braintree'   => 'pmpro_legacy_gateways_check_level_for_braintree',
		'twocheckout' => 'pmpro_legacy_gateways_check_level_for_twocheckout',
	);
	if ( ! isset( $level_checks[ $gateway ] ) || ! class_exists( 'PMProGateway_' . $gateway ) ) {
		return;
	}
	$limits   = array(
		'payflowpro'  => __( 'Payflow does not support trial amounts.', 'pmpro-legacy-gateways' ),
		'braintree'   => __( 'Braintree does not support trial amounts or daily and weekly billing periods, and each recurring level needs a matching plan at Braintree.', 'pmpro-legacy-gateways' ),
		'twocheckout' => __( '2Checkout does not support custom trials.', 'pmpro-legacy-gateways' ),
	);
	$messages = array();

	// Levels.
	$levels = array();
	foreach ( pmpro_getAllLevels( true ) as $level ) {
		if ( ! call_user_func( $level_checks[ $gateway ], $level ) ) {
			$levels[] = $level->name;
		}
	}
	if ( ! empty( $levels ) ) {
		/* translators: 1: list of level names, 2: why the gateway doesn't support them */
		$message = sprintf( esc_html__( 'These membership levels won\'t work with your gateway: %1$s. %2$s', 'pmpro-legacy-gateways' ), esc_html( pmpro_legacy_gateways_list_names( $levels ) ), esc_html( $limits[ $gateway ] ) );
		if ( 'pmpro-membershiplevels' !== $page ) {
			$message .= ' <a href="' . esc_url( admin_url( 'admin.php?page=pmpro-membershiplevels' ) ) . '">' . esc_html__( 'Please edit your levels', 'pmpro-legacy-gateways' ) . '</a>.';
		}
		$messages[] = $message;
	}

	// Discount codes.
	global $wpdb;
	$codes = array();
	$discount_codes_levels = $wpdb->get_results( "SELECT dcl.*, dc.code FROM $wpdb->pmpro_discount_codes_levels dcl LEFT JOIN $wpdb->pmpro_discount_codes dc ON dcl.code_id = dc.id" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- Static query on PMPro tables; only $wpdb table names are interpolated.
	foreach ( $discount_codes_levels as $discount_code_level ) {
		if ( ! pmpro_legacy_gateways_check_discount_code_level( $discount_code_level, $gateway ) ) {
			$codes[] = $discount_code_level->code;
		}
	}
	$codes = array_values( array_unique( array_filter( $codes ) ) );
	if ( ! empty( $codes ) ) {
		/* translators: 1: list of discount codes, 2: why the gateway doesn't support them */
		$message = sprintf( esc_html__( 'These discount codes won\'t work with your gateway: %1$s. %2$s', 'pmpro-legacy-gateways' ), esc_html( pmpro_legacy_gateways_list_names( $codes ) ), esc_html( $limits[ $gateway ] ) );
		if ( 'pmpro-discountcodes' !== $page ) {
			$message .= ' <a href="' . esc_url( admin_url( 'admin.php?page=pmpro-discountcodes' ) ) . '">' . esc_html__( 'Please edit your discount codes', 'pmpro-legacy-gateways' ) . '</a>.';
		}
		$messages[] = $message;
	}

	// Braintree's PHP extensions.
	if ( 'braintree' === $gateway ) {
		foreach ( array( 'xmlwriter', 'SimpleXML', 'openssl', 'dom', 'hash', 'curl' ) as $module ) {
			if ( ! extension_loaded( $module ) ) {
				/* translators: 1: gateway name, 2: PHP extension */
				$messages[] = sprintf( esc_html__( 'The %1$s gateway depends on the %2$s PHP extension. Please enable it, or ask your hosting provider to enable it.', 'pmpro-legacy-gateways' ), 'Braintree', esc_html( $module ) );
				break;
			}
		}
	}

	foreach ( $messages as $message ) {
		echo '<div class="notice notice-error"><p>' . wp_kses_post( $message ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'pmpro_legacy_gateways_admin_notices' );

/**
 * List names for an admin notice, cut off after the first five.
 *
 * @since 1.0
 *
 * @param array $names Names to list.
 * @return string
 */
function pmpro_legacy_gateways_list_names( $names ) {
	if ( count( $names ) <= 5 ) {
		return implode( ', ', $names );
	}

	/* translators: 1: the first five names, 2: how many more there are */
	return sprintf( __( '%1$s and %2$d more', 'pmpro-legacy-gateways' ), implode( ', ', array_slice( $names, 0, 5 ) ), count( $names ) - 5 );
}

/**
 * Check a discount code's billing details for a level against the current gateway.
 *
 * @since 1.0
 *
 * @param object $discount_code_level A row from the discount codes levels table.
 * @param string $gateway             The gateway.
 * @return bool True if the gateway supports it.
 */
function pmpro_legacy_gateways_check_discount_code_level( $discount_code_level, $gateway ) {
	if ( 'payflowpro' === $gateway ) {
		return ! ( $discount_code_level->trial_amount > 0 );
	} elseif ( 'braintree' === $gateway ) {
		return ! ( $discount_code_level->trial_amount > 0 ||
			( $discount_code_level->cycle_number > 0 && ( $discount_code_level->cycle_period == 'Day' || $discount_code_level->cycle_period == 'Week' ) ) );
	} elseif ( 'twocheckout' === $gateway ) {
		return ! ( $discount_code_level->trial_amount > $discount_code_level->billing_amount );
	}
	return true;
}

/**
 * Check whether Payflow supports a level's billing details. Always true when Payflow isn't the current gateway.
 *
 * Payflow does not support:
 * - Trial amounts.
 *
 * Copied from pmpro_checkLevelForPayflowCompatibility() in Paid Memberships Pro 3.9.
 *
 * @since 1.0
 *
 * @param object|int|null $level The level or level ID, or null to check every level.
 * @return bool
 */
function pmpro_legacy_gateways_check_level_for_payflow($level = NULL)
{
	$gateway = get_option( "pmpro_gateway");
	if($gateway == "payflowpro")
	{
		global $wpdb;

		//check ALL the levels
		if(empty($level))
		{
			$sqlQuery = "SELECT * FROM $wpdb->pmpro_membership_levels ORDER BY id ASC";
			$levels = $wpdb->get_results($sqlQuery, OBJECT); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Static query; only the $wpdb table name is interpolated.
			if(!empty($levels))
			{
				foreach($levels as $level)
				{					
					if(!pmpro_legacy_gateways_check_level_for_payflow($level))
						return false;
				}
			}
		}
		else
		{
			//need to look it up?
			if(is_numeric($level))
				$level = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->pmpro_membership_levels WHERE id = %d LIMIT 1" , $level ) );

			//check this level
			if($level->trial_amount > 0)
			{
				return false;
			}
		}
	}

	return true;
}

/**
 * Check whether Braintree supports a level's billing details. Always true when Braintree isn't the current gateway.
 *
 * Braintree does not support:
 * - Trial amounts.
 * - Daily or weekly billing periods.
 * Recurring levels also need a plan at Braintree.
 *
 * Copied from pmpro_checkLevelForBraintreeCompatibility() in Paid Memberships Pro 3.9.
 *
 * @since 1.0
 *
 * @param object|int|null $level The level or level ID, or null to check every level.
 * @return bool
 */
function pmpro_legacy_gateways_check_level_for_braintree($level = NULL)
{
	$gateway = get_option( "pmpro_gateway");
	if($gateway == "braintree")
	{
		global $wpdb;

		//check ALL the levels
		if(empty($level))
		{
			$sqlQuery = "SELECT * FROM $wpdb->pmpro_membership_levels ORDER BY id ASC";
			$levels = $wpdb->get_results($sqlQuery, OBJECT); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Static query; only the $wpdb table name is interpolated.
			if(!empty($levels))
			{
				foreach($levels as $level)
				{
					if(!pmpro_legacy_gateways_check_level_for_braintree($level))
						return false;
				}
			}
		}
		else
		{
			//need to look it up?
			if(is_numeric($level))
				$level = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->pmpro_membership_levels WHERE id = %d LIMIT 1" , $level ) );

			//check this level
			if($level->trial_amount > 0 ||
			   ($level->cycle_number > 0 && ($level->cycle_period == "Day" || $level->cycle_period == "Week")))
			{
				return false;
			}
		
			//check for plan
			if(pmpro_isLevelRecurring($level) && class_exists('PMProGateway_braintree')) {
				if(!PMProGateway_braintree::checkLevelForPlan($level->id))
					return false;
			}
		}
	}

	return true;
}

/**
 * Check whether 2Checkout supports a level's billing details. Always true when 2Checkout isn't the current gateway.
 *
 * 2Checkout does not support:
 * - Custom trials.
 *
 * Copied from pmpro_checkLevelForTwoCheckoutCompatibility() in Paid Memberships Pro 3.9.
 *
 * @since 1.0
 *
 * @param object|int|null $level The level or level ID, or null to check every level.
 * @return bool
 */
function pmpro_legacy_gateways_check_level_for_twocheckout($level = NULL)
{
	$gateway = get_option( "pmpro_gateway");
	if($gateway == "twocheckout")
	{
		global $wpdb;

		//check ALL the levels
		if(empty($level))
		{
			$sqlQuery = "SELECT * FROM $wpdb->pmpro_membership_levels ORDER BY id ASC";
			$levels = $wpdb->get_results($sqlQuery, OBJECT); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- Static query; only the $wpdb table name is interpolated.
			if(!empty($levels))
			{
				foreach($levels as $level)
				{					
					if(!pmpro_legacy_gateways_check_level_for_twocheckout($level))
						return false;
				}
			}
		}
		else
		{
			//need to look it up?
			if(is_numeric($level))
				$level = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->pmpro_membership_levels WHERE id = %d LIMIT 1" , $level ) );

			//check this level
			if(pmpro_isLevelTrial($level))
			{
				return false;
			}
		}
	}

	return true;
}
