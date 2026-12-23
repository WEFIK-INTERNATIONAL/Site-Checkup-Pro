<?php
/**
 * Changelog Digest
 *
 * Aggregates pending plugin and theme updates from WordPress update transients,
 * extracts available changelog notes, and shows them in the dashboard. Nothing is emailed.
 *
 * @package Site_Checkup
 * @author  SK Sahinur Islam
 * @link    https://wordpress.org/plugins/genioussonu-site-checkup/
 * @since   1.2.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class GENISICH_Changelog_Digest
 */
class GENISICH_Changelog_Digest {

	/**
	 * Compile live changelog digest from WordPress core update transients.
	 *
	 * @return array
	 */
	public static function compile_digest() {
		$plugin_updates = function_exists( 'get_site_transient' ) ? get_site_transient( 'update_plugins' ) : null;
		$theme_updates  = function_exists( 'get_site_transient' ) ? get_site_transient( 'update_themes' ) : null;

		$all_plugins  = function_exists( 'get_plugins' ) ? get_plugins() : array();
		$digest_items = array();

		// 1. Process plugin updates
		if ( is_object( $plugin_updates ) && ! empty( $plugin_updates->response ) && is_array( $plugin_updates->response ) ) {
			foreach ( $plugin_updates->response as $plugin_file => $update_data ) {
				$plugin_info    = isset( $all_plugins[ $plugin_file ] ) ? $all_plugins[ $plugin_file ] : array();
				$name           = ! empty( $plugin_info['Name'] ) ? $plugin_info['Name'] : $plugin_file;
				$cur_ver        = ! empty( $plugin_info['Version'] ) ? $plugin_info['Version'] : 'Unknown';
				$new_ver        = is_object( $update_data ) && isset( $update_data->new_version ) ? $update_data->new_version : ( is_array( $update_data ) && isset( $update_data['new_version'] ) ? $update_data['new_version'] : 'New' );
				$upgrade_notice = is_object( $update_data ) && isset( $update_data->upgrade_notice ) ? $update_data->upgrade_notice : '';

				$digest_items[] = array(
					'type'            => 'plugin',
					'name'            => sanitize_text_field( $name ),
					'file'            => sanitize_text_field( $plugin_file ),
					'current_version' => sanitize_text_field( $cur_ver ),
					'new_version'     => sanitize_text_field( $new_ver ),
					'upgrade_notice'  => sanitize_text_field( wp_strip_all_tags( (string) $upgrade_notice ) ),
					'tested_wp'       => is_object( $update_data ) && isset( $update_data->tested ) ? $update_data->tested : '',
				);
			}
		}

		// 2. Process theme updates
		if ( is_object( $theme_updates ) && ! empty( $theme_updates->response ) && is_array( $theme_updates->response ) ) {
			foreach ( $theme_updates->response as $theme_slug => $theme_data ) {
				$cur_ver = 'Unknown';
				if ( function_exists( 'wp_get_theme' ) ) {
					/** @var \WP_Theme $th */
					$th = wp_get_theme( $theme_slug );
					if ( $th instanceof \WP_Theme && $th->exists() ) {
						$cur_ver = (string) $th->get( 'Version' );
					}
				}
				$new_ver = is_array( $theme_data ) && isset( $theme_data['new_version'] ) ? $theme_data['new_version'] : ( is_object( $theme_data ) && isset( $theme_data->new_version ) ? $theme_data->new_version : 'New' );

				$digest_items[] = array(
					'type'            => 'theme',
					'name'            => ucfirst( sanitize_text_field( $theme_slug ) ),
					'file'            => sanitize_text_field( $theme_slug ),
					'current_version' => sanitize_text_field( $cur_ver ),
					'new_version'     => sanitize_text_field( $new_ver ),
					'upgrade_notice'  => '',
					'tested_wp'       => '',
				);
			}
		}

		return array(
			'summary' => array(
				'total_updates'   => count( $digest_items ),
				'has_updates'     => count( $digest_items ) > 0,
				'security_updates' => count( array_filter( $digest_items, array( __CLASS__, 'mentions_security' ) ) ),
				'last_checked_at' => current_time( 'mysql' ),
			),
			'items'   => $digest_items,
		);
	}

	/**
	 * Whether the author says that an update fixes a security problem.
	 *
	 * @param array $item Digest item.
	 * @return bool
	 */
	public static function mentions_security( $item ) {
		return (bool) preg_match( '/\b(security|vulnerab\w*|xss|csrf|sql injection|cve-\d+)/i', $item['upgrade_notice'] );
	}
}
