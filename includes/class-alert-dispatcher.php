<?php
/**
* Event-Driven Alert Dispatcher & Webhook Router
 *
 * Dispatches notifications for security events via wp_mail and SSRF-hardened webhooks.
 *
 *
 * @package GeniousSonu_Site_Checkup
 * @author  SK Sahinur Islam <https://www.genioussonu.me/>
 * @link    https://github.com/GeniousSonu/
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class GENISICH_Alert_Dispatcher
 */
class GENISICH_Alert_Dispatcher {

	/**
	 * Dispatch a security alert to the channels an administrator switched on.
	 *
	 * Nothing is sent by default: email needs an address typed into Settings > Security alerts
	 * (never the site administration email, which is often a client's), and the webhook needs its opt-in.
	 *
	 * @param string $event_type Event key (e.g. 'rogue_admin', 'login_spike', 'uploads_php_detected').
	 * @param string $message    Human-readable description.
	 * @param array  $context    Contextual metadata.
	 * @return bool True if dispatched.
	 */
	public static function dispatch( $event_type, $message, array $context = array() ) {
		// Exclude internal self-verification probes from triggering alert notifications.
		if ( class_exists( 'GENISICH_HTTP_Verifier' ) && GENISICH_HTTP_Verifier::is_self_verification_request() ) {
			return false;
		}

		$settings        = get_option( 'genisich_alert_settings', array() ); // Pre-1.5 location of the webhook settings.
		$plugin_settings = get_option( 'genisich_settings', array() );
		$email_recipient = ! empty( $plugin_settings['alert_email'] ) ? sanitize_email( $plugin_settings['alert_email'] ) : '';
		$send_email      = (bool) is_email( $email_recipient );
		$webhook_optin   = ! empty( $plugin_settings['webhook_optin'] ) || ! empty( $settings['webhook_optin'] );
		$raw_webhook_url = ! empty( $plugin_settings['webhook_url'] ) ? $plugin_settings['webhook_url'] : ( ! empty( $settings['webhook_url'] ) ? $settings['webhook_url'] : '' );
		$send_webhook    = $webhook_optin && ! empty( $raw_webhook_url ) && class_exists( 'GENISICH_SSRF_Guard' );
		if ( ! $send_email && ! $send_webhook ) {
			return false;
		}

		// Throttle identical alerts to at most 1 every 15 minutes to prevent alert storms.
		$throttle_key = 'genisich_alert_throt_' . sanitize_key( $event_type );
		if ( get_transient( $throttle_key ) ) {
			return false;
		}
		set_transient( $throttle_key, true, 900 );

		$site_name = get_bloginfo( 'name' );
		$site_url  = home_url();

		// 1. Email notification via wp_mail
		$subject = sprintf( '[%1$s Security Alert] %2$s', $site_name, sanitize_text_field( $event_type ) );
		$body    = sprintf(
			"Site Checkup Security Alert\n" .
			"Website: %s (%s)\n" .
			"Time: %s\n" .
			"Event: %s\n\n" .
			"Message:\n%s\n\n" .
			"Context:\n%s\n\n" .
			"Please log in to your dashboard to inspect details.\n",
			$site_name,
			$site_url,
			current_time( 'mysql' ),
			strtoupper( $event_type ),
			$message,
			wp_json_encode( $context, JSON_PRETTY_PRINT )
		);

		if ( $send_email ) {
			wp_mail( $email_recipient, $subject, $body );
		}

		// 2. Webhook notification (SSRF-protected & WP.org Guideline 7 consent-gated)
		if ( $send_webhook ) {
			$webhook_url = esc_url_raw( $raw_webhook_url );
			$payload     = array(
				'event'     => sanitize_key( $event_type ),
				'site_name' => $site_name,
				'site_url'  => $site_url,
				'timestamp' => current_time( 'mysql' ),
				'message'   => sanitize_text_field( $message ),
				'context'   => $context,
			);

			GENISICH_SSRF_Guard::safe_remote_post(
				$webhook_url,
				array(
					'headers' => array( 'Content-Type' => 'application/json' ),
					'body'    => wp_json_encode( $payload ),
					'timeout' => 5,
				)
			);
		}

		return true;
	}
}
