<?php
/**
 * Site activity recorder.
 *
 * Optional and off by default. Adds a line to the activity log when someone changes something that matters:
 * plugins, themes, updates, staff accounts and roles, administrator sign-ins and a few key settings. It only
 * observes; it never blocks or alters an action. Customers and subscribers are never recorded.
 *
 * @package Site_Checkup
 * @author  SK Sahinur Islam
 * @link    https://wordpress.org/plugins/genioussonu-site-checkup/
 * @since   1.7.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class GENISICH_Site_Activity
 */
class GENISICH_Site_Activity {

	const LOG_ID = 'site_activity';

	/**
	 * Hook the recorder up, if it is switched on.
	 */
	public static function init() {
		$settings = get_option( 'genisich_settings', array() );
		if ( ! is_array( $settings ) || empty( $settings['record_activity'] ) ) {
			return;
		}
		add_action( 'activated_plugin', array( __CLASS__, 'plugin_activated' ) );
		add_action( 'deactivated_plugin', array( __CLASS__, 'plugin_deactivated' ) );
		add_action( 'delete_plugin', array( __CLASS__, 'plugin_deleted' ) );
		add_action( 'switch_theme', array( __CLASS__, 'theme_switched' ) );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'updated' ), 10, 2 );
		add_action( 'user_register', array( __CLASS__, 'user_added' ) );
		add_action( 'set_user_role', array( __CLASS__, 'role_changed' ), 10, 3 );
		add_action( 'delete_user', array( __CLASS__, 'user_deleted' ) );
		add_action( 'wp_login', array( __CLASS__, 'signed_in' ), 10, 2 );
		add_action( 'updated_option', array( __CLASS__, 'setting_changed' ), 10, 3 );
	}

	/**
	 * Settings worth recording, with the names people see in wp-admin.
	 *
	 * @return array<string,string>
	 */
	private static function watched_settings() {
		return array(
			'siteurl'            => __( 'WordPress Address', 'genioussonu-site-checkup' ),
			'home'               => __( 'Site Address', 'genioussonu-site-checkup' ),
			'admin_email'        => __( 'Administration Email Address', 'genioussonu-site-checkup' ),
			'users_can_register' => __( 'Anyone can register', 'genioussonu-site-checkup' ),
			'default_role'       => __( 'New User Default Role', 'genioussonu-site-checkup' ),
			'blog_public'        => __( 'Search engine visibility', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Add one line to the log.
	 *
	 * @param string $action  Short action name.
	 * @param string $message Sentence shown in the log.
	 */
	private static function record( $action, $message ) {
		if ( class_exists( 'GENISICH_Audit_Log' ) ) {
			GENISICH_Audit_Log::log( self::LOG_ID, $action, null, null, 'success', $message );
		}
	}

	/**
	 * A plugin's name, falling back to its file.
	 *
	 * @param string $file Plugin file relative to the plugins folder.
	 * @return string
	 */
	private static function plugin_name( $file ) {
		$path = trailingslashit( dirname( GENISICH_PLUGIN_DIR ) ) . $file;
		$data = is_readable( $path ) ? get_plugin_data( $path, false, false ) : array();
		return empty( $data['Name'] ) ? (string) $file : $data['Name'];
	}

	/**
	 * Whether an account can do more than read, so customers and subscribers are left out.
	 *
	 * @param WP_User|false $user User.
	 * @return bool
	 */
	private static function is_staff( $user ) {
		return $user instanceof WP_User && ( $user->has_cap( 'edit_posts' ) || $user->has_cap( 'manage_options' ) || $user->has_cap( 'manage_woocommerce' ) );
	}

	/**
	 * Plugin activated.
	 *
	 * @param string $file Plugin file.
	 */
	public static function plugin_activated( $file ) {
		/* translators: %s: plugin name */
		self::record( 'plugin_activated', sprintf( __( 'Activated the plugin %s.', 'genioussonu-site-checkup' ), self::plugin_name( $file ) ) );
	}

	/**
	 * Plugin deactivated.
	 *
	 * @param string $file Plugin file.
	 */
	public static function plugin_deactivated( $file ) {
		/* translators: %s: plugin name */
		self::record( 'plugin_deactivated', sprintf( __( 'Deactivated the plugin %s.', 'genioussonu-site-checkup' ), self::plugin_name( $file ) ) );
	}

	/**
	 * Plugin about to be deleted (its name can still be read).
	 *
	 * @param string $file Plugin file.
	 */
	public static function plugin_deleted( $file ) {
		/* translators: %s: plugin name */
		self::record( 'plugin_deleted', sprintf( __( 'Deleted the plugin %s.', 'genioussonu-site-checkup' ), self::plugin_name( $file ) ) );
	}

	/**
	 * Theme switched.
	 *
	 * @param string $name New theme name.
	 */
	public static function theme_switched( $name ) {
		/* translators: %s: theme name */
		self::record( 'theme_switched', sprintf( __( 'Switched the theme to %s.', 'genioussonu-site-checkup' ), $name ) );
	}

	/**
	 * Something was installed or updated.
	 *
	 * @param object $upgrader Upgrader (unused).
	 * @param array  $data     What was processed.
	 */
	public static function updated( $upgrader, $data ) {
		$type   = isset( $data['type'] ) ? $data['type'] : '';
		$action = isset( $data['action'] ) ? $data['action'] : '';
		if ( 'core' === $type ) {
			self::record( 'core_updated', __( 'Updated WordPress.', 'genioussonu-site-checkup' ) );
			return;
		}
		if ( ! in_array( $type, array( 'plugin', 'theme' ), true ) ) {
			return; // Translations.
		}
		if ( 'install' === $action ) {
			self::record( $type . '_installed', 'plugin' === $type ? __( 'Installed a plugin.', 'genioussonu-site-checkup' ) : __( 'Installed a theme.', 'genioussonu-site-checkup' ) );
			return;
		}
		$names = array();
		if ( 'plugin' === $type ) {
			$files = ! empty( $data['plugins'] ) ? (array) $data['plugins'] : ( empty( $data['plugin'] ) ? array() : array( $data['plugin'] ) );
			$names = array_map( array( __CLASS__, 'plugin_name' ), $files );
		} elseif ( ! empty( $data['themes'] ) || ! empty( $data['theme'] ) ) {
			$names = ! empty( $data['themes'] ) ? (array) $data['themes'] : array( $data['theme'] );
		}
		if ( $names ) {
			/* translators: %s: list of plugins or themes */
			self::record( $type . '_updated', sprintf( __( 'Updated %s.', 'genioussonu-site-checkup' ), implode( ', ', $names ) ) );
		}
	}

	/**
	 * New account.
	 *
	 * @param int $user_id User ID.
	 */
	public static function user_added( $user_id ) {
		$user = get_userdata( $user_id );
		if ( self::is_staff( $user ) ) {
			/* translators: 1: username, 2: role */
			self::record( 'user_added', sprintf( __( 'Added the account %1$s (%2$s).', 'genioussonu-site-checkup' ), $user->user_login, implode( ', ', $user->roles ) ) );
		}
	}

	/**
	 * Role changed.
	 *
	 * @param int      $user_id   User ID.
	 * @param string   $role      New role.
	 * @param string[] $old_roles Earlier roles; empty for a new account, which user_added() records.
	 */
	public static function role_changed( $user_id, $role, $old_roles ) {
		$user = get_userdata( $user_id );
		if ( ! $user || empty( $old_roles ) || in_array( $role, $old_roles, true ) ) {
			return;
		}
		$quiet = array( '', 'subscriber', 'customer' );
		if ( in_array( $role, $quiet, true ) && ! array_diff( $old_roles, $quiet ) ) {
			return;
		}
		/* translators: 1: username, 2: old role, 3: new role */
		self::record( 'role_changed', sprintf( __( 'Changed the role of %1$s from %2$s to %3$s.', 'genioussonu-site-checkup' ), $user->user_login, implode( ', ', $old_roles ), '' === $role ? __( 'none', 'genioussonu-site-checkup' ) : $role ) );
	}

	/**
	 * Account about to be deleted.
	 *
	 * @param int $user_id User ID.
	 */
	public static function user_deleted( $user_id ) {
		$user = get_userdata( $user_id );
		if ( self::is_staff( $user ) ) {
			/* translators: %s: username */
			self::record( 'user_deleted', sprintf( __( 'Deleted the account %s.', 'genioussonu-site-checkup' ), $user->user_login ) );
		}
	}

	/**
	 * Administrator signed in.
	 *
	 * @param string       $login Username.
	 * @param WP_User|null $user  User.
	 */
	public static function signed_in( $login, $user = null ) {
		if ( $user instanceof WP_User && $user->has_cap( 'manage_options' ) ) {
			/* translators: %s: username */
			self::record( 'signed_in', sprintf( __( 'Administrator %s signed in.', 'genioussonu-site-checkup' ), $login ) );
		}
	}

	/**
	 * One of the watched settings changed.
	 *
	 * @param string $option Option name.
	 * @param mixed  $old    Old value.
	 * @param mixed  $new    New value.
	 */
	public static function setting_changed( $option, $old, $new ) {
		if ( ! in_array( $option, array( 'siteurl', 'home', 'admin_email', 'users_can_register', 'default_role', 'blog_public' ), true ) || ! is_scalar( $old ) || ! is_scalar( $new ) ) {
			return;
		}
		$names = self::watched_settings();
		/* translators: 1: setting name, 2: old value, 3: new value */
		self::record( 'setting_changed', sprintf( __( 'Changed "%1$s" from "%2$s" to "%3$s".', 'genioussonu-site-checkup' ), $names[ $option ], $old, $new ) );
	}
}
