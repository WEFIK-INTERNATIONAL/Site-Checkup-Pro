<?php
/**
* Two-Factor Authentication (2FA) Bridge
 *
 * Checks for known 2FA implementations and provides setup deep-links.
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
 * Class GENISICH_2fa_Bridge
 */
class GENISICH_2fa_Bridge {

	/**
	 * Recognized 2FA plugins and detection callbacks.
	 */
	public static function get_active_2fa_plugin() {
		if ( ! function_exists( 'is_plugin_active' ) && defined( 'ABSPATH' ) && file_exists( ABSPATH . 'wp-admin/includes/plugin.php' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$is_active_fn = function ( $plugin_file ) {
			return function_exists( 'is_plugin_active' ) ? is_plugin_active( $plugin_file ) : false;
		};

		$providers = array(
			'Wordfence Login Security'         => array(
				'is_active' => class_exists( 'wordfence' ) || $is_active_fn( 'wordfence-login-security/wordfence-login-security.php' ),
				'link'      => admin_url( 'admin.php?page=WFLS' ),
			),
			'WP 2FA'                           => array(
				'is_active' => defined( 'WP_2FA_VERSION' ) || $is_active_fn( 'wp-2fa/wp-2fa.php' ),
				'link'      => admin_url( 'admin.php?page=wp-2fa-policies' ),
			),
			'Two-Factor (WordPress Core Team)' => array(
				'is_active' => class_exists( 'Two_Factor_Core' ) || $is_active_fn( 'two-factor/two-factor.php' ),
				'link'      => admin_url( 'profile.php#two-factor' ),
			),
			'miniOrange 2-Factor'              => array(
				'is_active' => defined( 'MO_2_FACTOR_VERSION' ) || $is_active_fn( 'miniorange-2-factor-authentication/miniorange_2_factor_settings.php' ),
				'link'      => admin_url( 'admin.php?page=mo_2fa_settings' ),
			),
			'Solid Security 2FA'               => array(
				'is_active' => defined( 'ITSEC_CORE_DIR' ),
				'link'      => admin_url( 'admin.php?page=itsec' ),
			),
		);

		foreach ( $providers as $name => $data ) {
			if ( $data['is_active'] ) {
				return array(
					'name' => $name,
					'link' => $data['link'],
				);
			}
		}

		return null;
	}

	/**
	 * Get status of 2FA on the site.
	 *
	 * @return array
	 */
	/**
	 * Count administrators who have not set up two-factor login, for providers that expose this.
	 *
	 * @param string $provider Provider name from get_active_2fa_plugin().
	 * @return int|null Number of administrators without 2FA, or null when the provider cannot be asked.
	 */
	public static function count_admins_without_2fa( $provider ) {
		if ( 'Two-Factor (WordPress Core Team)' === $provider && is_callable( array( 'Two_Factor_Core', 'is_user_using_two_factor' ) ) ) {
			$uses_2fa = array( 'Two_Factor_Core', 'is_user_using_two_factor' );
		} elseif ( 'WP 2FA' === $provider && is_callable( array( '\WP2FA\Admin\Helpers\User_Helper', 'get_enabled_method_for_user' ) ) ) {
			$uses_2fa = function ( $user_id ) {
				return ! empty( \WP2FA\Admin\Helpers\User_Helper::get_enabled_method_for_user( get_user_by( 'id', $user_id ) ) );
			};
		} else {
			return null;
		}

		$missing = 0;
		foreach ( get_users(
			array(
				'role'   => 'administrator',
				'fields' => 'ID',
			)
		) as $admin_id ) {
			if ( ! call_user_func( $uses_2fa, (int) $admin_id ) ) {
				++$missing;
			}
		}
		return $missing;
	}

	public static function get_status() {
		$active_provider = self::get_active_2fa_plugin();

		if ( $active_provider ) {
			$missing = self::count_admins_without_2fa( $active_provider['name'] );
			if ( $missing ) {
				return array(
					'status'     => 'attention',
					'has_2fa'    => true,
					'provider'   => $active_provider['name'],
					'config_url' => $active_provider['link'],
					'message'    => sprintf(
						/* translators: 1: number of administrators, 2: provider name */
						_n( '%1$d administrator has not set up two-factor login in %2$s yet.', '%1$d administrators have not set up two-factor login in %2$s yet.', $missing, 'genioussonu-site-checkup' ),
						$missing,
						$active_provider['name']
					),
				);
			}
			if ( null === $missing ) {
				return array(
					'status'     => 'done',
					'has_2fa'    => true,
					'provider'   => $active_provider['name'],
					'config_url' => $active_provider['link'],
					'message'    => sprintf(
						/* translators: %s: provider name */
						__( 'Two-factor login is available via %s. Check in its settings that every administrator has enrolled; Site Checkup cannot see that for this plugin.', 'genioussonu-site-checkup' ),
						$active_provider['name']
					),
				);
			}
			return array(
				'status'     => 'done',
				'has_2fa'    => true,
				'provider'   => $active_provider['name'],
				'config_url' => $active_provider['link'],
				'message'    => sprintf(
					/* translators: %s: provider name */
					__( 'Two-factor login is active via %s and every administrator has set it up.', 'genioussonu-site-checkup' ),
					$active_provider['name']
				),
			);
		}

		return array(
			'status'      => 'needs_host_or_manual',
			'has_2fa'     => false,
			'provider'    => '',
			'install_url' => admin_url( 'plugin-install.php?s=two-factor&tab=search&type=term' ),
			'message'     => __( 'No active Two-Factor Authentication plugin detected.', 'genioussonu-site-checkup' ),
		);
	}
}
