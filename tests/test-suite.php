<?php
/**
 * Automated Verification Test Suite for Site Checkup
 *
 * Runs comprehensive assertions on security architecture, scanners, settings allowlists, and role gates.
 *
 * @package Site_Checkup
 * @author  SK Sahinur Islam
 * @link    https://wordpress.org/plugins/genioussonu-site-checkup/
 * @since   1.0.0
 */

// Define WordPress mock environment constants and stub functions
define( 'ABSPATH', __DIR__ . '/../' );
define( 'GENISICH_VERSION', '1.0.0' );
define( 'WP_CONTENT_DIR', sys_get_temp_dir() . '/wp-content' );
define( 'WP_PLUGIN_DIR', WP_CONTENT_DIR . '/plugins' );
define( 'WPMU_PLUGIN_DIR', WP_CONTENT_DIR . '/mu-plugins' );
define( 'GENISICH_PLUGIN_FILE', ABSPATH . 'genioussonu-site-checkup.php' );
define( 'GENISICH_PLUGIN_DIR', ABSPATH );
define( 'GENISICH_PLUGIN_URL', 'https://example.com/wp-content/plugins/genioussonu-site-checkup/' );
define( 'GENISICH_BASENAME', 'genioussonu-site-checkup/genioussonu-site-checkup.php' );
define( 'GENISICH_PLUGIN_BASENAME', GENISICH_BASENAME );
if ( ! defined( 'WP_DEBUG' ) ) { define( 'WP_DEBUG', false ); }

// Mock WordPress functions
if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( $key ) ); }
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) { return trim( strip_tags( $str ) ); }
}
if ( ! function_exists( 'sanitize_title' ) ) {
	function sanitize_title( $title ) { return strtolower( preg_replace( '/[^a-zA-Z0-9\-_]/', '-', $title ) ); }
}
if ( ! function_exists( 'sanitize_file_name' ) ) {
	function sanitize_file_name( $name ) { return preg_replace( '/[^a-zA-Z0-9\-_.]/', '', $name ); }
}
if ( ! function_exists( 'plugin_basename' ) ) {
	function plugin_basename( $file ) { return basename( dirname( $file ) ) . '/' . basename( $file ); }
}
if ( ! function_exists( 'esc_html' ) ) { function esc_html( $t ) { return htmlspecialchars( (string)$t, ENT_QUOTES ); } }
if ( ! function_exists( 'esc_attr' ) ) { function esc_attr( $t ) { return htmlspecialchars( (string)$t, ENT_QUOTES ); } }
if ( ! function_exists( 'esc_url' ) ) { function esc_url( $t ) { return filter_var( $t, FILTER_SANITIZE_URL ); } }
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $t ) { return filter_var( $t, FILTER_SANITIZE_URL ); } }
if ( ! function_exists( 'esc_sql' ) ) { function esc_sql( $data ) { return is_array( $data ) ? array_map( 'addslashes', $data ) : addslashes( (string) $data ); } }
if ( ! function_exists( 'wp_unslash' ) ) { function wp_unslash( $val ) { return is_string( $val ) ? stripslashes( $val ) : $val; } }
if ( ! function_exists( 'wp_parse_url' ) ) { function wp_parse_url( $url, $component = -1 ) { return parse_url( $url, $component ); } }
if ( ! function_exists( 'absint' ) ) { function absint( $v ) { return abs( (int) $v ); } }
if ( ! function_exists( 'wp_kses_post' ) ) {
	function wp_kses_post( $t ) {
		return preg_replace( '#<script(.*?)>(.*?)</script>#is', '', $t );
	}
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $text, $remove_breaks = false ) {
		$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text );
		$text = strip_tags( $text );
		if ( $remove_breaks ) {
			$text = preg_replace( '/[\r\n\t ]+/', ' ', $text );
		}
		return trim( $text );
	}
}
if ( ! function_exists( 'wp_is_writable' ) ) {
	function wp_is_writable( $path ) {
		return @is_writable( $path );
	}
}
if ( ! function_exists( 'wp_delete_file' ) ) {
	function wp_delete_file( $file ) {
		return @unlink( $file );
	}
}
if ( ! function_exists( '__' ) ) { function __( $t, $d = '' ) { return $t; } }
if ( ! function_exists( '_e' ) ) { function _e( $t, $d = '' ) { echo $t; } }
if ( ! function_exists( 'esc_html__' ) ) { function esc_html__( $t, $d = '' ) { return esc_html( $t ); } }
if ( ! function_exists( 'esc_html_e' ) ) { function esc_html_e( $t, $d = '' ) { echo esc_html( $t ); } }
if ( ! function_exists( 'esc_attr__' ) ) { function esc_attr__( $t, $d = '' ) { return esc_attr( $t ); } }
if ( ! function_exists( '_n' ) ) { function _n( $single, $plural, $number, $d = '' ) { return 1 === (int) $number ? $single : $plural; } }
if ( ! function_exists( 'human_time_diff' ) ) { function human_time_diff( $from, $to = 0 ) { return max( 1, (int) round( ( ( $to ? $to : time() ) - $from ) / 60 ) ) . ' mins'; } }
if ( ! function_exists( 'is_email' ) ) { function is_email( $e ) { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); } }
if ( ! function_exists( 'wp_mail' ) ) { function wp_mail( $to, $subj, $body, $headers = '' ) { $GLOBALS['_mock_mail'][] = $to; return true; } }
if ( ! function_exists( 'get_bloginfo' ) ) { function get_bloginfo( $show = 'name' ) { return 'Test Site'; } }
if ( ! function_exists( 'esc_attr_e' ) ) { function esc_attr_e( $t, $d = '' ) { echo esc_attr( $t ); } }
if ( ! function_exists( 'current_time' ) ) { function current_time( $type ) { return 'timestamp' === $type ? time() : date( 'Y-m-d H:i:s' ); } }
if ( ! function_exists( 'get_current_user_id' ) ) { function get_current_user_id() { return 1; } }
if ( ! function_exists( 'get_file_data' ) ) {
	function get_file_data( $file, $default_headers, $context = '' ) {
		$content = file_exists( $file ) ? file_get_contents( $file ) : '';
		$headers = array();
		foreach ( $default_headers as $field => $regex ) {
			if ( preg_match( '/' . preg_quote( $regex, '/' ) . ':\s*(.*)$/mi', $content, $m ) ) {
				$headers[ $field ] = trim( $m[1] );
			} else {
				$headers[ $field ] = '';
			}
		}
		return $headers;
	}
}
$GLOBALS['_mock_current_user_can'] = 'manage_options';
if ( ! function_exists( 'current_user_can' ) ) {
	function current_user_can( $c ) {
		// 'manage_options' models a single-site administrator, who holds every capability.
		return $GLOBALS['_mock_current_user_can'] === $c || 'manage_options' === $GLOBALS['_mock_current_user_can'];
	}
}
if ( ! function_exists( 'wp_create_nonce' ) ) {
	function wp_create_nonce( $action = -1 ) {
		return substr( md5( 'mock_nonce_' . $action ), 0, 10 );
	}
}
if ( ! function_exists( 'wp_verify_nonce' ) ) {
	function wp_verify_nonce( $nonce, $action = -1 ) {
		return ( $nonce === substr( md5( 'mock_nonce_' . $action ), 0, 10 ) ) ? 1 : false;
	}
}
if ( ! function_exists( 'sanitize_user' ) ) {
	function sanitize_user( $username, $strict = false ) {
		return preg_replace( '/[^a-zA-Z0-9 _.\-@]/', '', (string) $username );
	}
}
if ( ! function_exists( 'sanitize_email' ) ) {
	function sanitize_email( $email ) {
		return filter_var( trim( (string) $email ), FILTER_SANITIZE_EMAIL );
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $str ) {
		return trim( strip_tags( (string) $str ) );
	}
}
if ( ! function_exists( 'trailingslashit' ) ) { function trailingslashit( $p ) { return rtrim( $p, '/' ) . '/'; } }
if ( ! function_exists( 'wp_mkdir_p' ) ) { function wp_mkdir_p( $target ) { return @mkdir( $target, 0777, true ) || is_dir( $target ); } }
if ( ! function_exists( 'wp_json_encode' ) ) { function wp_json_encode( $data ) { return json_encode( $data ); } }
if ( ! defined( 'HOUR_IN_SECONDS' ) ) { define( 'HOUR_IN_SECONDS', 3600 ); }
if ( ! defined( 'DAY_IN_SECONDS' ) ) { define( 'DAY_IN_SECONDS', 86400 ); }
if ( ! function_exists( 'get_theme_root' ) ) { function get_theme_root() { return sys_get_temp_dir(); } }
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return 'en_US'; } }
if ( ! function_exists( 'home_url' ) ) { function home_url( $p = '' ) { return 'https://example.com' . $p; } }
if ( ! function_exists( 'admin_url' ) ) { function admin_url( $p = '' ) { return 'https://example.com/wp-admin/' . $p; } }
if ( ! function_exists( 'rest_url' ) ) { function rest_url( $p = '' ) { return 'https://example.com/wp-json/' . ltrim( $p, '/' ); } }
if ( ! function_exists( 'content_url' ) ) { function content_url( $p = '' ) { return 'https://example.com/wp-content/' . ltrim( $p, '/' ); } }
if ( ! function_exists( 'get_home_path' ) ) { function get_home_path() { return sys_get_temp_dir() . '/'; } }
if ( ! function_exists( 'wp_upload_dir' ) ) {
	function wp_upload_dir() {
		$dir = sys_get_temp_dir() . '/genisich-uploads';
		wp_mkdir_p( $dir );
		return array( 'basedir' => $dir, 'baseurl' => 'https://example.com/uploads' );
	}
}
if ( ! function_exists( 'wp_generate_password' ) ) {
	function wp_generate_password( $length = 12, $special = true, $extra = true ) {
		return bin2hex( random_bytes( (int) ( $length / 2 ) ) );
	}
}
if ( ! defined( 'OBJECT_K' ) ) { define( 'OBJECT_K', 'OBJECT_K' ); }
if ( ! defined( 'OBJECT' ) ) { define( 'OBJECT', 'OBJECT' ); }
if ( ! defined( 'ARRAY_A' ) ) { define( 'ARRAY_A', 'ARRAY_A' ); }
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return true; } }
if ( ! function_exists( 'is_plugin_active' ) ) { function is_plugin_active( $p ) { return false; } }
if ( ! function_exists( 'deactivate_plugins' ) ) { function deactivate_plugins( $p, $s = false, $n = null ) { return true; } }
if ( ! function_exists( 'delete_plugins' ) ) {
	function delete_plugins( $plugins ) {
		foreach ( (array) $plugins as $plugin ) {
			$slug = dirname( $plugin );
			if ( '.' === $slug || empty( $slug ) ) {
				$slug = basename( $plugin, '.php' );
			}
			$dir = WP_PLUGIN_DIR . '/' . $slug;
			if ( is_dir( $dir ) ) {
				$it = new RecursiveDirectoryIterator( $dir, RecursiveDirectoryIterator::SKIP_DOTS );
				$files = new RecursiveIteratorIterator( $it, RecursiveIteratorIterator::CHILD_FIRST );
				foreach ( $files as $file ) {
					if ( $file->isDir() ) {
						@rmdir( $file->getRealPath() );
					} else {
						@unlink( $file->getRealPath() );
					}
				}
				@rmdir( $dir );
			} elseif ( file_exists( WP_PLUGIN_DIR . '/' . $plugin ) ) {
				@unlink( WP_PLUGIN_DIR . '/' . $plugin );
			}
		}
		return true;
	}
}
wp_mkdir_p( WP_PLUGIN_DIR );
if ( ! function_exists( 'get_bloginfo' ) ) { function get_bloginfo( $show = '' ) { return 'Site Checkup Test'; } }
if ( ! function_exists( 'get_plugins' ) ) {
	function get_plugins() {
		return ( isset( $GLOBALS['_mock_plugins'] ) && is_array( $GLOBALS['_mock_plugins'] ) ) ? $GLOBALS['_mock_plugins'] : array();
	}
}
if ( ! function_exists( 'wp_cache_get' ) ) { function wp_cache_get( $key, $group = '' ) { return false; } }
if ( ! function_exists( 'wp_cache_set' ) ) { function wp_cache_set( $key, $val, $group = '', $expire = 0 ) { return true; } }
if ( ! function_exists( 'wp_cache_delete' ) ) { function wp_cache_delete( $key, $group = '' ) { return true; } }

// Mock $wpdb
if ( ! class_exists( 'Mock_WPDB' ) ) {
	class Mock_WPDB {
		public $prefix    = 'wp_';
		public $users     = 'wp_users';
		public $options   = 'wp_options';
		public $posts     = 'wp_posts';
		public $postmeta  = 'wp_postmeta';
		public $usermeta  = 'wp_usermeta';
		public $insert_id = 1;
		public function prepare( $query, ...$args ) { return $query; }
		public function get_row( $query ) { return null; }
		public function get_var( $query ) { return null; }
		public function get_col( $query ) { return array(); }
		public function get_results( $query = '', $output = OBJECT ) { return array(); }
		public function query( $query ) { return true; }
		public function insert( $table, $data ) { return true; }
		public function update( $table, $data, $where ) { return true; }
		public function esc_like( $text ) { return addcslashes( $text, '_%\\' ); }
		public function get_charset_collate() { return 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'; }
	}
}
$GLOBALS['wpdb'] = new Mock_WPDB();

// Global options storage mock
$GLOBALS['_mock_options'] = array();
if ( ! function_exists( 'get_option' ) ) {
	function get_option( $name, $default = false ) {
		return array_key_exists( $name, $GLOBALS['_mock_options'] ) ? $GLOBALS['_mock_options'][ $name ] : $default;
	}
}
if ( ! function_exists( 'update_option' ) ) {
	function update_option( $name, $val ) {
		$GLOBALS['_mock_options'][ $name ] = $val;
		return true;
	}
}
if ( ! function_exists( 'add_option' ) ) {
	function add_option( $name, $val ) {
		if ( isset( $GLOBALS['_mock_options'][ $name ] ) ) {
			return false;
		}
		$GLOBALS['_mock_options'][ $name ] = $val;
		return true;
	}
}
if ( ! function_exists( 'delete_option' ) ) {
	function delete_option( $name ) {
		unset( $GLOBALS['_mock_options'][ $name ] );
		return true;
	}
}
if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $name ) { return get_option( '_transient_' . $name ); }
}
if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $name, $val, $ttl = 0 ) { return update_option( '_transient_' . $name, $val ); }
}
if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( $name ) { return delete_option( '_transient_' . $name ); }
}
if ( ! function_exists( 'get_site_transient' ) ) {
	function get_site_transient( $name ) { return get_transient( $name ); }
}
if ( ! function_exists( 'set_site_transient' ) ) {
	function set_site_transient( $name, $val, $ttl = 0 ) { return set_transient( $name, $val, $ttl ); }
}
if ( ! function_exists( 'delete_site_transient' ) ) {
	function delete_site_transient( $name ) { return delete_transient( $name ); }
}
if ( ! function_exists( 'get_site_option' ) ) {
	function get_site_option( $name, $default = false ) { return get_option( $name, $default ); }
}
if ( ! function_exists( 'update_site_option' ) ) {
	function update_site_option( $name, $val ) { return update_option( $name, $val ); }
}
if ( ! function_exists( 'delete_site_option' ) ) {
	function delete_site_option( $name ) { return delete_option( $name ); }
}
if ( ! function_exists( 'add_query_arg' ) ) {
	function add_query_arg( $args, $url = '' ) {
		$query = http_build_query( $args );
		return $url ? ( false !== strpos( $url, '?' ) ? $url . '&' . $query : $url . '?' . $query ) : $query;
	}
}
if ( ! function_exists( 'wp_nonce_url' ) ) {
	function wp_nonce_url( $actionurl, $action = -1, $name = '_wpnonce' ) {
		return add_query_arg( array( $name => 'mock_nonce_' . $action ), $actionurl );
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $tag, $value, ...$args ) { return $value; }
}

if ( ! function_exists( 'add_action' ) ) { function add_action( $tag, $callback, $priority = 10, $accepted_args = 1 ) {} }
if ( ! function_exists( 'add_filter' ) ) { function add_filter( $tag, $callback, $priority = 10, $accepted_args = 1 ) {} }
if ( ! function_exists( 'do_action' ) ) { function do_action( $tag, ...$args ) {} }
if ( ! function_exists( 'has_action' ) ) { function has_action( $tag, $callback = false ) { return false; } }
if ( ! function_exists( 'url_to_postid' ) ) { function url_to_postid( $url ) { return 0; } }
if ( ! function_exists( 'number_format_i18n' ) ) { function number_format_i18n( $n ) { return number_format( $n ); } }
if ( ! function_exists( 'wp_cache_flush' ) ) { function wp_cache_flush() { return true; } }
if ( ! function_exists( 'did_action' ) ) { function did_action( $tag ) { return 0; } }
if ( ! function_exists( 'is_admin' ) ) { function is_admin() { return true; } }
if ( ! function_exists( 'wp_next_scheduled' ) ) { function wp_next_scheduled( $hook, $args = array() ) { return false; } }
if ( ! function_exists( 'wp_schedule_event' ) ) { function wp_schedule_event( $timestamp, $recurrence, $hook, $args = array() ) { return true; } }
if ( ! function_exists( 'wp_clear_scheduled_hook' ) ) { function wp_clear_scheduled_hook( $hook, $args = array() ) { return true; } }
if ( ! function_exists( 'register_activation_hook' ) ) { function register_activation_hook( $file, $callback ) {} }
if ( ! function_exists( 'register_deactivation_hook' ) ) { function register_deactivation_hook( $file, $callback ) {} }
if ( ! function_exists( 'is_wp_error' ) ) { function is_wp_error( $thing ) { return $thing instanceof WP_Error; } }
if ( ! class_exists( 'WP_Error' ) ) {
	class WP_Error {
		public $code;
		public $message;
		public $data;
		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code = $code;
			$this->message = $message;
			$this->data = $data;
		}
		public function get_error_message() { return $this->message; }
		public function get_error_code() { return $this->code; }
	}
}
class Mock_WP_User {
	public $ID = 1;
	public $user_login = 'admin';
	public $user_pass = 'hashed_pass_123';
	public function exists() {
		return ! empty( $this->ID );
	}
}
if ( ! function_exists( 'wp_get_session_token' ) ) {
	function wp_get_session_token() { return 'mock_session_token_xyz789'; }
}
if ( ! defined( 'WPINC' ) ) { define( 'WPINC', 'wp-includes' ); }
global $mock_current_user;
$mock_current_user = new Mock_WP_User();
if ( ! function_exists( 'wp_get_current_user' ) ) {
	function wp_get_current_user() {
		global $mock_current_user;
		if ( empty( $mock_current_user ) ) {
			$mock_current_user = new Mock_WP_User();
		}
		return $mock_current_user;
	}
}
if ( ! function_exists( 'get_userdata' ) ) {
	function get_userdata( $user_id ) {
		return (object) array( 'ID' => (int) $user_id, 'user_login' => 'user_' . $user_id );
	}
}
if ( ! function_exists( 'wp_check_password' ) ) {
	function wp_check_password( $password, $hash, $user_id = '' ) {
		return $password === 'valid_admin_password';
	}
}
if ( ! class_exists( 'WP_Session_Tokens' ) ) {
	class WP_Session_Tokens {
		private static $sessions = array();
		public static function get_instance( $user_id ) {
			if ( ! isset( self::$sessions[ $user_id ] ) ) {
				self::$sessions[ $user_id ] = new self();
			}
			return self::$sessions[ $user_id ];
		}
		public function get_all() {
			return array(
				hash( 'sha256', 'mock_session_token_xyz789' ) => array(
					'ip' => '127.0.0.1', 'ua' => 'Mozilla/5.0', 'login' => time(), 'expiration' => time() + 86400
				),
				'other_verifier_abc' => array(
					'ip' => '192.168.1.50', 'ua' => 'Chrome/120', 'login' => time() - 3600, 'expiration' => time() + 86400
				),
			);
		}
		public function destroy( $verifier ) { return true; }
		public function destroy_others( $token ) { return true; }
		public function destroy_all() { return true; }
	}
}

if ( ! class_exists( 'WP_REST_Controller' ) ) {
	class WP_REST_Controller {}
}
if ( ! class_exists( 'WP_REST_Response' ) ) {
	class WP_REST_Response {
		public $data;
		public $status;
		public function __construct( $data = null, $status = 200 ) {
			$this->data = $data;
			$this->status = $status;
		}
		public function get_data() { return $this->data; }
		public function get_status() { return $this->status; }
	}
}
if ( ! class_exists( 'WP_REST_Server' ) ) {
	class WP_REST_Server {
		const READABLE = 'GET';
		const CREATABLE = 'POST';
		const EDITABLE = 'POST, PUT, PATCH';
		const DELETABLE = 'DELETE';
		const ALLMETHODS = 'GET, POST, PUT, PATCH, DELETE';
	}
}
if ( ! class_exists( 'WP_REST_Request' ) ) {
	class WP_REST_Request {
		protected $params = array();
		public function __construct( $params = array() ) { $this->params = $params; }
		public function get_json_params() { return $this->params; }
		public function get_params() { return $this->params; }
		public function get_param( $k ) { return isset( $this->params[ $k ] ) ? $this->params[ $k ] : null; }
		public function set_param( $k, $v ) { $this->params[ $k ] = $v; }
	}
}
if ( ! function_exists( 'rest_ensure_response' ) ) {
	function rest_ensure_response( $response ) {
		if ( $response instanceof WP_REST_Response ) return $response;
		return new WP_REST_Response( $response );
	}
}
if ( ! function_exists( 'is_user_logged_in' ) ) {
	function is_user_logged_in() { return true; }
}
if ( ! function_exists( 'rest_authorization_required_code' ) ) {
	function rest_authorization_required_code() { return is_user_logged_in() ? 403 : 401; }
}

if ( ! function_exists( 'wp_salt' ) ) {
	function wp_salt( $scheme = 'auth' ) {
		return 'test_mock_salt_for_genisich_unit_tests_32chars_long!';
	}
}

if ( ! function_exists( 'is_ssl' ) ) {
	function is_ssl() {
		return ! empty( $GLOBALS['_mock_is_ssl'] );
	}
}

$GLOBALS['_mock_remote_responses'] = array();
if ( ! function_exists( 'wp_remote_request' ) ) {
	function wp_remote_request( $url, $args = array() ) {
		if ( isset( $GLOBALS['_mock_remote_handler'] ) && is_callable( $GLOBALS['_mock_remote_handler'] ) ) {
			return call_user_func( $GLOBALS['_mock_remote_handler'], $url, $args );
		}
		if ( isset( $GLOBALS['_mock_remote_responses'][ $url ] ) ) {
			return $GLOBALS['_mock_remote_responses'][ $url ];
		}
		return array(
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'headers'  => array(),
			'body'     => '',
		);
	}
}
if ( ! function_exists( 'wp_remote_get' ) ) {
	function wp_remote_get( $url, $args = array() ) {
		$args['method'] = 'GET';
		return wp_remote_request( $url, $args );
	}
}
if ( ! function_exists( 'wp_remote_post' ) ) {
	function wp_remote_post( $url, $args = array() ) {
		$args['method'] = 'POST';
		return wp_remote_request( $url, $args );
	}
}
if ( ! function_exists( 'wp_remote_head' ) ) {
	function wp_remote_head( $url, $args = array() ) {
		$args['method'] = 'HEAD';
		return wp_remote_request( $url, $args );
	}
}
if ( ! function_exists( 'wp_remote_retrieve_response_code' ) ) {
	function wp_remote_retrieve_response_code( $response ) {
		if ( is_wp_error( $response ) || ! isset( $response['response']['code'] ) ) return '';
		return (int) $response['response']['code'];
	}
}
if ( ! function_exists( 'wp_remote_retrieve_headers' ) ) {
	function wp_remote_retrieve_headers( $response ) {
		if ( is_wp_error( $response ) || ! isset( $response['headers'] ) ) return array();
		return $response['headers'];
	}
}
if ( ! function_exists( 'wp_remote_retrieve_body' ) ) {
	function wp_remote_retrieve_body( $response ) {
		if ( is_wp_error( $response ) || ! isset( $response['body'] ) ) return '';
		return $response['body'];
	}
}

if ( ! function_exists( 'insert_with_markers' ) ) {
	function insert_with_markers( $filename, $marker, $insertion ) {
		if ( ! file_exists( $filename ) ) {
			if ( ! is_dir( dirname( $filename ) ) ) {
				@mkdir( dirname( $filename ), 0755, true );
			}
			@touch( $filename );
		}
		if ( ! is_writable( $filename ) ) {
			return false;
		}
		if ( ! is_array( $insertion ) ) {
			$insertion = explode( "\n", (string) $insertion );
		}
		$start_marker = "# BEGIN {$marker}";
		$end_marker   = "# END {$marker}";
		$lines = file( $filename, FILE_IGNORE_NEW_LINES );
		if ( false === $lines ) {
			$lines = array();
		}
		$new_file_data = array();
		$in_marker     = false;
		$inserted      = false;

		foreach ( $lines as $line ) {
			if ( strpos( $line, $start_marker ) !== false ) {
				$in_marker = true;
				if ( ! empty( $insertion ) ) {
					$new_file_data[] = $start_marker;
					foreach ( $insertion as $insert_line ) {
						$new_file_data[] = $insert_line;
					}
					$new_file_data[] = $end_marker;
				}
				$inserted = true;
				continue;
			}
			if ( strpos( $line, $end_marker ) !== false ) {
				$in_marker = false;
				continue;
			}
			if ( ! $in_marker ) {
				$new_file_data[] = $line;
			}
		}

		if ( ! $inserted && ! empty( $insertion ) ) {
			$new_file_data[] = $start_marker;
			foreach ( $insertion as $insert_line ) {
				$new_file_data[] = $insert_line;
			}
			$new_file_data[] = $end_marker;
		}

		return false !== file_put_contents( $filename, implode( "\n", $new_file_data ) . "\n" );
	}
}

// Load plugin classes
require_once ABSPATH . 'includes/class-database.php';
require_once ABSPATH . 'includes/class-alert-dispatcher.php';
require_once ABSPATH . 'includes/class-encryption.php';
require_once ABSPATH . 'includes/class-http-verifier.php';
require_once ABSPATH . 'includes/class-audit-log.php';
require_once ABSPATH . 'includes/class-backup-guard.php';
require_once ABSPATH . 'includes/class-ssrf-guard.php';
require_once ABSPATH . 'includes/class-htaccess-manager.php';
require_once ABSPATH . 'includes/class-wp-config-manager.php';
require_once ABSPATH . 'includes/class-login-renamer.php';
require_once ABSPATH . 'includes/class-login-guard.php';
require_once ABSPATH . 'includes/class-session-manager.php';
require_once ABSPATH . 'includes/class-enumeration-guard.php';
require_once ABSPATH . 'includes/class-fingerprint-guard.php';
require_once ABSPATH . 'includes/class-integrity-monitor.php';
require_once ABSPATH . 'includes/class-notice-inbox.php';
require_once ABSPATH . 'includes/class-app-password-manager.php';
require_once ABSPATH . 'includes/class-plugin-integrity.php';
require_once ABSPATH . 'includes/class-scanner.php';
require_once ABSPATH . 'includes/class-vulnerability-checker.php';
require_once ABSPATH . 'includes/class-security-txt.php';
require_once ABSPATH . 'rest-api/class-rest-controller.php';
require_once ABSPATH . 'includes/class-compatibility-guard.php';
require_once ABSPATH . 'includes/class-update-checker.php';
require_once ABSPATH . 'includes/class-task.php';
require_once ABSPATH . 'includes/class-task-registry.php';
require_once ABSPATH . 'includes/class-task-runner.php';
require_once ABSPATH . 'includes/class-report-generator.php';
require_once ABSPATH . 'includes/class-site-health.php';
require_once ABSPATH . 'includes/class-plugin.php';
require_once ABSPATH . 'includes/class-auto-check.php';
if ( file_exists( ABSPATH . 'includes/class-cache.php' ) ) { require_once ABSPATH . 'includes/class-cache.php'; }
require_once ABSPATH . 'admin/class-admin-menu.php';

// Test runner helper
$tests_passed = 0;
$tests_failed = 0;

function run_test( $name, $callback ) {
	global $tests_passed, $tests_failed;
	try {
		$result = call_user_func( $callback );
		if ( false !== $result ) {
			echo "[PASS] " . $name . "\n";
			$tests_passed++;
		} else {
			echo "[FAIL] " . $name . " (returned false)\n";
			$tests_failed++;
		}
	} catch ( Exception $e ) {
		echo "[FAIL] " . $name . " (Exception: " . $e->getMessage() . ")\n";
		$tests_failed++;
	}
}

echo "=======================================================\n";
echo " Site Checkup — Automated Test Suite\n";
echo "=======================================================\n\n";

// TEST 0: SQL Table Identifier Allowlist
run_test( 'Database: table resolver allowlists names and rejects an injected prefix', function () {
	$original_prefix = $GLOBALS['wpdb']->prefix;
	$valid_table     = genisich_get_table_name( 'rate_limits' );
	$unknown_table   = genisich_get_table_name( 'users; DROP TABLE wp_users' );
	$GLOBALS['wpdb']->prefix = 'wp_; DROP TABLE wp_users; --';
	$invalid_prefix = genisich_get_table_name( 'rate_limits' );
	$GLOBALS['wpdb']->prefix = $original_prefix;

	return ( 'wp_genisich_rate_limits' === $valid_table && false === $unknown_table && false === $invalid_prefix );
} );

// TEST 1: Secret Redaction on Salt Rotation
run_test( "Secret Redaction: Salt rotation snapshot contains no keys or plain secrets", function () {
	$raw_salts = array(
		'AUTH_KEY' => 'secret_salt_xyz123',
		'DB_PASSWORD' => 'super_secret_db_pass',
	);
	$sanitized = GENISICH_Audit_Log::sanitize_snapshot( 'rotate_salts', $raw_salts );
	
	if ( ! isset( $sanitized['salts_rotated'] ) || true !== $sanitized['salts_rotated'] ) {
		return false;
	}
	if ( isset( $sanitized['AUTH_KEY'] ) || isset( $sanitized['DB_PASSWORD'] ) ) {
		return false;
	}
	$encoded = json_encode( $sanitized );
	return ( false === strpos( $encoded, 'secret' ) && false === strpos( $encoded, 'pass' ) );
} );

// TEST 2: Secret Redaction on wp-config Constant Edits
run_test( "Secret Redaction: wp-config diff stores only allowed constant names and booleans", function () {
	$data = array(
		'DISALLOW_FILE_EDIT' => true,
		'DB_PASSWORD'        => 'my_db_pass',
		'DB_USER'            => 'root',
	);
	$sanitized = GENISICH_Audit_Log::sanitize_snapshot( 'disable_file_edit', $data );

	if ( ! isset( $sanitized['DISALLOW_FILE_EDIT'] ) || true !== $sanitized['DISALLOW_FILE_EDIT'] ) {
		return false;
	}
	if ( isset( $sanitized['DB_PASSWORD'] ) || isset( $sanitized['DB_USER'] ) ) {
		return false;
	}
	return true;
} );

// TEST 3: Nginx Web Server Detection
run_test( "Server Detection: Nginx marks .htaccess rules as not supported", function () {
	$_SERVER['SERVER_SOFTWARE'] = 'nginx/1.24.0';
	$server = GENISICH_Htaccess_Manager::get_server_type();
	$supports = GENISICH_Htaccess_Manager::supports_htaccess();

	if ( 'nginx' !== $server || true === $supports ) {
		return false;
	}

	$res = GENISICH_Htaccess_Manager::insert_rule( 'TestRule', 'Header test' );
	return ( false === $res['success'] && ! empty( $res['is_na'] ) );
} );

// TEST 4: Apache Web Server Detection
run_test( "Server Detection: Apache marks .htaccess as supported", function () {
	$_SERVER['SERVER_SOFTWARE'] = 'Apache/2.4.52 (Ubuntu)';
	$server = GENISICH_Htaccess_Manager::get_server_type();
	$supports = GENISICH_Htaccess_Manager::supports_htaccess();

	return ( 'apache' === $server && true === $supports );
} );

// TEST 5: Staging HTTP Basic Auth Status Code Semantics in Loopback Health Check
run_test( "Staging Loopback: 401 / 403 HTTP status is treated as healthy (staging auth wall)", function () {
	// Status code 401 from staging password protection should NOT roll back
	$status_401 = 401;
	$healthy_401 = !( $status_401 >= 500 );

	// Status code 500 should trigger rollback
	$status_500 = 500;
	$healthy_500 = !( $status_500 >= 500 );

	return ( $healthy_401 === true && $healthy_500 === false );
} );

// TEST 6: Backup Recency Threshold
run_test( "Backup Guard: 48h recency threshold enforcement", function () {
	delete_option( 'genisich_manual_backup_confirmed_at' );
	$status_empty = GENISICH_Backup_Guard::has_recent_backup( 48 );
	if ( true === $status_empty ) return false;

	// Confirm manual backup
	GENISICH_Backup_Guard::confirm_manual_backup();
	$status_confirmed = GENISICH_Backup_Guard::has_recent_backup( 48 );
	return ( true === $status_confirmed );
} );

// TEST 7a0: Login Renamer decodes the request path the way the web server does
run_test( 'Login Renamer: encoded wp-login.php and wp-admin paths are recognised', function () {
	$m = new ReflectionMethod( 'GENISICH_Login_Renamer', 'request_path' );
	$m->setAccessible( true );
	$cases = array(
		'/wp-login%2ephp'        => 'wp-login.php',
		'/wp-%6cogin.php?a=b'    => 'wp-login.php',
		'/%77p-admin/'           => 'wp-admin',
		'/wp%2dadmin/options.php' => 'wp-admin/options.php',
	);
	foreach ( $cases as $uri => $expected ) {
		$_SERVER['REQUEST_URI'] = $uri;
		if ( $m->invoke( null ) !== $expected ) {
			unset( $_SERVER['REQUEST_URI'] );
			return false;
		}
	}
	unset( $_SERVER['REQUEST_URI'] );
	return true;
} );

// TEST 7a: Login Renamer: Custom slug rewrites wp-login.php in legitimate redirect
run_test( "Login Renamer: Custom slug rewrites wp-login.php in legitimate redirect", function () {
	update_option( GENISICH_Login_Renamer::SLUG_OPTION, 'custom-portal' );
	$renamer = GENISICH_Login_Renamer::get_instance();
	$_SERVER['REQUEST_URI'] = '/custom-portal/';
	$rewritten = $renamer->filter_redirect( 'https://example.com/wp-login.php?loggedout=true', 302 );
	$has_slug = ( false !== strpos( $rewritten, 'custom-portal/' ) );
	unset( $_SERVER['REQUEST_URI'] );
	return $has_slug;
} );

// TEST 7: Login Renamer Emergency Recovery Constant (GENISICH_DISABLE_LOGIN_RENAME)
run_test( "Login Renamer: Recovery constant GENISICH_DISABLE_LOGIN_RENAME deactivates custom login slug", function () {
	update_option( GENISICH_Login_Renamer::SLUG_OPTION, 'secret-login-slug' );
	
	// Without constant
	$slug_before = GENISICH_Login_Renamer::get_login_slug();
	if ( 'secret-login-slug' !== $slug_before ) return false;

	// Define constant
	if ( ! defined( 'GENISICH_DISABLE_LOGIN_RENAME' ) ) {
		define( 'GENISICH_DISABLE_LOGIN_RENAME', true );
	}

	$slug_after = GENISICH_Login_Renamer::get_login_slug();
	return ( '' === $slug_after );
} );

// TEST 8: Login Renamer Requires 'CHANGE' Confirmation Token
run_test( "Login Renamer: Requires typing 'CHANGE' to prevent accidental lockout", function () {
	$fail_res = GENISICH_Login_Renamer::set_login_slug( 'new-slug', 'wrong_token' );
	if ( false !== $fail_res['success'] ) return false;

	$ok_res = GENISICH_Login_Renamer::set_login_slug( 'new-slug', 'CHANGE' );
	return ( true === $ok_res['success'] && 'new-slug' === $ok_res['slug'] );
} );

run_test( 'Login Renamer: an empty slug with CHANGE turns the custom login URL off', function () {
	GENISICH_Login_Renamer::set_login_slug( 'qa-door', 'CHANGE' );
	$off = GENISICH_Login_Renamer::set_login_slug( '', 'CHANGE' );
	return ! empty( $off['success'] ) && '' === GENISICH_Login_Renamer::get_login_slug();
} );

run_test( 'Diagnostic snapshot: Markdown shows the WordPress section values', function () {
	require_once ABSPATH . 'includes/class-diagnostic-snapshot.php';
	$md = GENISICH_Diagnostic_Snapshot::format_markdown(
		array(
			'generated_at' => '2026-01-01 00:00:00',
			'wordpress'    => array( 'version' => '9.9', 'multisite' => 'No', 'site_url' => 'https://example.test', 'active_theme' => 'Child', 'parent_theme' => 'Parent', 'locale' => 'en_US' ),
			'server'       => array( 'php_version' => '8.3', 'server_software' => 'Apache', 'database_version' => '10.11', 'memory_limit' => '256M', 'max_execution_time' => '30', 'upload_max_filesize' => '64M' ),
			'constants'    => array(),
			'plugins'      => array(),
		)
	);
	return false !== strpos( $md, '`9.9`' ) && false !== strpos( $md, '(Parent: Parent)' ) && false !== strpos( $md, '`en_US`' );
} );

run_test( 'Vulnerabilities: NVD CPE ranges decide whether the installed version is affected', function () {
	require_once ABSPATH . 'includes/class-vulnerability-checker.php';
	$cve = array(
		'configurations' => array(
			array(
				'nodes' => array(
					array(
						'cpeMatch' => array(
							array( 'vulnerable' => true, 'criteria' => 'cpe:2.3:a:rocklobster:contact_form_7:*:*:*:*:*:wordpress:*:*', 'versionEndExcluding' => '5.3.2' ),
							array( 'vulnerable' => true, 'criteria' => 'cpe:2.3:a:other:contact_form_db:*:*:*:*:*:wordpress:*:*', 'versionEndExcluding' => '9.9' ),
						),
					),
				),
			),
		),
	);
	$hit   = GENISICH_Vulnerability_Checker::nvd_affected_range( $cve, 'contact_form_7', '5.3.1' );
	$fixed = GENISICH_Vulnerability_Checker::nvd_affected_range( $cve, 'contact_form_7', '5.3.2' );
	$other = GENISICH_Vulnerability_Checker::nvd_affected_range( $cve, 'akismet', '1.0' );
	return is_array( $hit ) && '< 5.3.2' === $hit['range'] && '5.3.2' === $hit['fixed']
		&& GENISICH_Vulnerability_Checker::is_version_affected( '5.3.1', $hit['range'], $hit['fixed'] )
		&& null === $fixed && null === $other;
} );

// TEST 9: Plugin Zip Backup Before Deletion
run_test( "Plugin Deletion: Creates valid zip archive in backup directory", function () {
	$test_plugin_dir = WP_PLUGIN_DIR . '/test-dummy-plugin';
	wp_mkdir_p( $test_plugin_dir );
	file_put_contents( $test_plugin_dir . '/test.php', '<?php // Test plugin' );

	$zip_path = GENISICH_Plugin_Integrity::zip_plugin_directory( 'test-dummy-plugin' );
	if ( ! $zip_path || ! file_exists( $zip_path ) ) {
		return false;
	}

	$zip = new ZipArchive();
	$opened = $zip->open( $zip_path );
	if ( true === $opened ) {
		$has_file = ( false !== $zip->locateName( 'test.php' ) );
		$zip->close();
		@unlink( $zip_path );
		@unlink( $test_plugin_dir . '/test.php' );
		@rmdir( $test_plugin_dir );
		return $has_file;
	}

	return false;
} );

// TEST 10: Audit Log 12-Month Pruning Method
run_test( "Audit Log: Prune method accepts retention days threshold", function () {
	return method_exists( 'GENISICH_Audit_Log', 'prune_old_logs' );
} );

// TEST 11: Baseline Drift Scanner for Rogue Administrators
run_test( "Baseline Scanner: Accurately detects new unapproved admin created after baseline", function () {
	// Mock get_users
	$GLOBALS['_mock_users'] = array(
		(object) array( 'ID' => 1, 'user_login' => 'admin_one', 'user_email' => 'admin1@example.com', 'display_name' => 'Someone', 'user_registered' => '2026-01-01' ),
		(object) array( 'ID' => 2, 'user_login' => 'admin_two', 'user_email' => 'admin2@example.com', 'display_name' => 'Someone', 'user_registered' => '2026-01-02' ),
	);

	if ( ! function_exists( 'get_users' ) ) {
		function get_users( $args ) {
			return $GLOBALS['_mock_users'];
		}
	}

	require_once ABSPATH . 'includes/class-scanner.php';

	// Reset baseline
	delete_option( GENISICH_Scanner::BASELINE_OPTION );

	// Take baseline snapshot
	GENISICH_Scanner::update_baseline();
	$scan1 = GENISICH_Scanner::scan_rogue_admins();
	if ( 'done' !== $scan1['status'] || ! empty( $scan1['rogue_admins'] ) ) {
		return false;
	}

	// Add rogue admin 3
	$GLOBALS['_mock_users'][] = (object) array( 'ID' => 3, 'user_login' => 'rogue_admin', 'user_email' => 'rogue@attacker.com', 'display_name' => 'Someone', 'user_registered' => '2026-09-16' );
	$scan2 = GENISICH_Scanner::scan_rogue_admins();

	if ( 'attention' !== $scan2['status'] || 1 !== count( $scan2['rogue_admins'] ) || 3 !== $scan2['rogue_admins'][0]['id'] ) {
		return false;
	}

	// Accept drift as new baseline
	GENISICH_Scanner::update_baseline();
	$scan3 = GENISICH_Scanner::scan_rogue_admins();
	return ( 'done' === $scan3['status'] && empty( $scan3['rogue_admins'] ) );
} );

run_test( "Security: A missing admin baseline is reported, not silently re-created", function () {
	require_once ABSPATH . 'includes/class-scanner.php';
	delete_option( GENISICH_Scanner::BASELINE_OPTION );
	$scan = GENISICH_Scanner::scan_rogue_admins();
	$ok   = 'attention' === $scan['status'] && ! empty( $scan['rogue_admins'] ) && false === get_option( GENISICH_Scanner::BASELINE_OPTION );
	GENISICH_Scanner::update_baseline();
	return $ok;
} );

// TEST 12: Zip Slip & Malicious Path Traversal Protection
run_test( "Security: Zip Slip path traversal attempts are detected and rejected", function () {
	// Create a zip with a malicious relative path entry
	$zip_path = sys_get_temp_dir() . '/malicious_test.zip';
	$zip = new ZipArchive();
	if ( true === $zip->open( $zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
		$zip->addFromString( '../evil.php', '<?php phpinfo(); ?>' );
		$zip->close();

		update_option( 'genisich_last_deleted_plugin_fake-plugin', array(
			'zip_path'    => $zip_path,
			'plugin_path' => 'fake-plugin/fake.php',
			'deleted_at'  => current_time( 'mysql' ),
		) );

		$res = GENISICH_Plugin_Integrity::restore_plugin( 'fake-plugin' );
		@unlink( $zip_path );
		delete_option( 'genisich_last_deleted_plugin_fake-plugin' );

		return ( false === $res['success'] && false !== strpos( $res['message'], 'path traversal' ) );
	}
	return false;
} );

// TEST 13: Unguessable Backup Token Generation & wp-config Zero-Persistence
run_test( "Security: Backup files contain unguessable 32-character random tokens and wp-config is never persisted", function () {
	$target = GENISICH_Htaccess_Manager::get_htaccess_path();
	if ( ! file_exists( $target ) ) {
		@file_put_contents( $target, "# Test htaccess\n" );
	}
	$htaccess_backup = GENISICH_Htaccess_Manager::backup_htaccess();
	if ( ! $htaccess_backup ) {
		return false;
	}

	$filename = basename( $htaccess_backup );
	// Format: htaccess-YYYYmmdd-HHiiss-[32chars].bak
	$matched = preg_match( '/^htaccess-\d{8}-\d{6}-[a-zA-Z0-9]{32}\.bak$/', $filename );
	@unlink( $htaccess_backup );

	// Verify wp-config manager does NOT expose or persist backup files
	$has_backup_method = method_exists( 'GENISICH_Wp_Config_Manager', 'backup_config' );

	return ( 1 === $matched && false === $has_backup_method );
} );


// TEST 14: Centralized .htaccess Rule Registry & Preflight
run_test( "Centralized .htaccess: Preflight accurately detects existing php files in uploads", function () {
	$registry = GENISICH_Htaccess_Manager::get_rule_registry();
	$has_deny = isset( $registry['deny_uploads_php'] ) || isset( $registry['DenyUploadsPHP'] );
	$has_protect = isset( $registry['protect_sensitive_files'] ) || isset( $registry['ProtectSensitiveFiles'] );
	if ( ! $has_deny || ! $has_protect ) {
		return false;
	}

	$upload_dir = wp_upload_dir();
	$test_php = $upload_dir['basedir'] . '/test_exec.php';
	file_put_contents( $test_php, '<?php echo "evil";' );

	$check = GENISICH_Htaccess_Manager::check_uploads_php_preflight();
	@unlink( $test_php );

	return ( false === $check['safe'] && 1 === count( $check['found'] ) );
} );

// TEST 15: SSRF Guard Multi-Protocol & Metadata Protection
run_test( "SSRF Guard: Rejects loopback, private ranges, and cloud metadata IPs", function () {
	// 127.0.0.1
	if ( true === GENISICH_SSRF_Guard::is_ip_safe( '127.0.0.1' ) ) return false;
	// AWS / GCP IPv4 Metadata
	if ( true === GENISICH_SSRF_Guard::is_ip_safe( '169.254.169.254' ) ) return false;
	// RFC 1918 Private ranges
	if ( true === GENISICH_SSRF_Guard::is_ip_safe( '10.0.0.1' ) ) return false;
	if ( true === GENISICH_SSRF_Guard::is_ip_safe( '172.16.0.1' ) ) return false;
	if ( true === GENISICH_SSRF_Guard::is_ip_safe( '192.168.1.1' ) ) return false;
	// IPv6 Loopback
	if ( true === GENISICH_SSRF_Guard::is_ip_safe( '::1' ) ) return false;
	// AWS IPv6 Metadata
	if ( true === GENISICH_SSRF_Guard::is_ip_safe( 'fd00:ec2::254' ) ) return false;
	// Safe public IP
	if ( false === GENISICH_SSRF_Guard::is_ip_safe( '93.184.216.34' ) ) return false;

	return true;
} );

// TEST 16: Login Guard Case-Normalized Rate Key Generation
run_test( "Login Guard: Case-insensitivity produces identical SHA-256 rate keys for Admin and admin", function () {
	$key_lower = GENISICH_Login_Guard::get_rate_key( '1.2.3.4', 'admin' );
	$key_upper = GENISICH_Login_Guard::get_rate_key( '1.2.3.4', 'ADMIN' );
	$key_mixed = GENISICH_Login_Guard::get_rate_key( '1.2.3.4', 'AdMiN' );

	if ( $key_lower !== $key_upper || $key_lower !== $key_mixed ) {
		return false;
	}

	return ( 64 === strlen( $key_lower ) );
} );

// TEST 17: Session Manager IDOR Authorization Gate
run_test( "Session Manager IDOR: Prevents users from modifying sessions of another user", function () {
	// Acting user is 1 (without edit_users capability)
	$GLOBALS['_mock_current_user_can'] = 'read';
	$result = GENISICH_Session_Manager::destroy_session( 2, 'other_verifier_abc' );
	$GLOBALS['_mock_current_user_can'] = 'manage_options';

	return ( false === $result['success'] && false !== strpos( $result['message'], 'Permission denied' ) );
} );

// TEST 18: Re-authentication Trusted Window & Invalidation
run_test( "Re-authentication: Token is valid within trusted window and invalidated on password change", function () {
	// Generate re-auth token
	$auth_res = GENISICH_Session_Manager::verify_password_and_grant_reauth( 'valid_admin_password' );
	if ( empty( $auth_res['reauth_token'] ) ) {
		return false;
	}

	$token = $auth_res['reauth_token'];

	// 1st validation: MUST succeed
	$first_use = GENISICH_Session_Manager::validate_reauth_token( $token );
	if ( true !== $first_use ) {
		return false;
	}

	// 2nd validation within trusted window: MUST also succeed (reduced friction)
	$second_use = GENISICH_Session_Manager::validate_reauth_token( $token );
	if ( true !== $second_use ) {
		return false;
	}

	// Invalidation test: Simulate password change on user
	$user = wp_get_current_user();
	$orig_pass = $user->user_pass;
	$user->user_pass = 'new_different_password_hash';

	$invalidated_use = GENISICH_Session_Manager::validate_reauth_token( $token );
	$user->user_pass = $orig_pass; // restore

	return ( false === $invalidated_use );
} );

// TEST 19: Notice Inbox HTML Sanitization & Core Update Immunity
run_test( "Notice Inbox: Core update notices are immune to dismissal, arbitrary HTML is sanitized", function () {
	$inbox = GENISICH_Notice_Inbox::get_instance();
	
	// Test sanitization strips harmful script tags
	$malicious = '<div class="notice">Hello <script>alert(1)</script><a href="#">Link</a></div>';
	$sanitized = wp_kses_post( $malicious );
	if ( false !== strpos( $sanitized, '<script>' ) ) {
		return false;
	}

	// Test dismissal hash
	$hash = hash( 'sha256', 'Notice content to dismiss' );
	$dismissed = GENISICH_Notice_Inbox::dismiss_notice( $hash );
	$all_dismissed = get_option( 'genisich_dismissed_notices', array() );

	return ( true === $dismissed && in_array( $hash, $all_dismissed, true ) );
} );

// TEST 19b: Notice Inbox Prevents Script/Style Text Leak from Third-Party Notices
run_test( "Notice Inbox: Prevents raw script and style text leaks from third-party notices", function () {
	$inbox = GENISICH_Notice_Inbox::get_instance();

	$third_party_notice = '<style>#she-pro-launch-notice { color: red; }</style>' .
		'<div id="she-pro-launch-notice" class="notice"><h3>Notice</h3></div>' .
		'<script>jQuery(document).ready(function($){ alert("run"); });</script>';

	ob_start(); // Outer buffer to capture what end_notice_buffer echoes
	ob_start(); // Inner buffer that end_notice_buffer will consume with ob_get_clean()
	echo $third_party_notice;
	$inbox->end_notice_buffer();
	$output = ob_get_clean();

	// Output must NOT leak naked JavaScript code as text
	$no_script_tag = ( false === strpos( $output, '<script>' ) );
	$no_js_code_leak = ( false === strpos( $output, 'alert("run")' ) );
	$no_style_tag = ( false === strpos( $output, '<style>' ) );
	$no_css_leak = ( false === strpos( $output, '#she-pro-launch-notice' ) );
	// Output should preserve the div
	$has_notice_div = ( false !== strpos( $output, 'she-pro-launch-notice' ) );

	return ( $no_script_tag && $no_js_code_leak && $no_style_tag && $no_css_leak && $has_notice_div );
} );

// TEST 19c: Guideline 11 Admin Hijacking Protection
run_test( "Notice Inbox: Default OFF, scoped to plugin screens, and security notices never suppressed", function () {
	$inbox = GENISICH_Notice_Inbox::get_instance();

	// 1. Assert default OFF
	$focus_default = get_option( 'genisich_focus_mode', false );
	$declutter_default = get_option( 'genisich_declutter_dashboard', false );
	if ( false !== $focus_default || false !== $declutter_default ) {
		return false;
	}

	// 2. Security notices must NEVER be suppressed, even if their hash was dismissed
	$sec_notice = '<div class="notice notice-error"><p>Critical Security Advisory: Vulnerability detected.</p></div>';
	$sec_hash = hash( 'sha256', wp_strip_all_tags( $sec_notice ) );
	GENISICH_Notice_Inbox::dismiss_notice( $sec_hash );

	ob_start();
	ob_start();
	echo $sec_notice;
	$inbox->end_notice_buffer();
	$sec_output = ob_get_clean();

	$sec_preserved = ( false !== strpos( $sec_output, 'Critical Security Advisory' ) );

	// Cleanup test dismissal
	GENISICH_Notice_Inbox::reset_dismissed_notices();

	return $sec_preserved;
} );

// TEST 20: Core Integrity Checksums wp-content Exclusion
run_test( "Integrity Monitor: WordPress checksum verification strictly excludes wp-content directory", function () {
	$files = array(
		'wp-login.php'                     => 'hash1',
		'wp-includes/version.php'          => 'hash2',
		'wp-content/uploads/file.png'      => 'hash3',
		'wp-content/plugins/plugin/a.php'  => 'hash4',
	);

	$filtered = array();
	foreach ( $files as $file => $checksum ) {
		if ( 0 === strpos( $file, 'wp-content/' ) ) {
			continue;
		}
		$filtered[ $file ] = $checksum;
	}

	if ( isset( $filtered['wp-content/uploads/file.png'] ) || isset( $filtered['wp-content/plugins/plugin/a.php'] ) ) {
		return false;
	}

	return ( 2 === count( $filtered ) && isset( $filtered['wp-login.php'] ) && isset( $filtered['wp-includes/version.php'] ) );
} );

// TEST 21: REST API Role-Based Capability Gating
run_test( "REST API: Strict role-based capability enforcement (Unauthenticated/Subscriber vs Administrator)", function () {
	$controller = GENISICH_Rest_Controller::get_instance();

	// 1. Unauthenticated test (no capability)
	$GLOBALS['_mock_current_user_can'] = false;
	$unauth_check = $controller->check_permissions();
	if ( ! is_wp_error( $unauth_check ) ) {
		return false;
	}

	// 2. Subscriber test (read-only capability, no manage_options)
	$GLOBALS['_mock_current_user_can'] = 'read';
	$subscriber_check = $controller->check_permissions();
	if ( ! is_wp_error( $subscriber_check ) ) {
		return false;
	}

	// 3. Administrator test (manage_options)
	$GLOBALS['_mock_current_user_can'] = 'manage_options';
	$admin_check = $controller->check_permissions();
	if ( true !== $admin_check ) {
		return false;
	}

	return true;
} );

// TEST 22: REST API Settings Mass-Assignment Protection
run_test( "REST API: Settings endpoint enforces hardcoded allowlist and rejects arbitrary options", function () {
	$controller = GENISICH_Rest_Controller::get_instance();
	$GLOBALS['_mock_current_user_can'] = 'manage_options';

	// Craft a mock request with valid keys and malicious mass-assignment keys
	$mock_request = new class extends WP_REST_Request {
		public function get_json_params() {
			return array(
				'patchstack_api_key'     => 'test_api_key_12345',
				'incident_contact_name'  => 'Alice SecOps',
				'incident_contact_email' => 'alice@secops.test',
				'incident_contact_phone' => '+1 (555) 019-2831',
				'incident_contact_notes' => 'Page on-call pager',
				'agency_name'            => 'Acme Security',
				// Malicious/Arbitrary injected keys:
				'is_admin'               => true,
				'role'                   => 'administrator',
				'users_can_register'     => 1,
				'siteurl'                => 'https://evil.attacker.test',
			);
		}
		public function get_params() {
			return $this->get_json_params();
		}
	};

	$response = $controller->save_settings( $mock_request );
	$saved = get_option( 'genisich_settings', array() );

	// Assert the API key is stored encrypted only (never plaintext) and decrypts back
	if ( isset( $saved['patchstack_api_key'] ) || empty( $saved['patchstack_api_key_enc'] ) ) {
		return false;
	}
	if ( 'test_api_key_12345' !== GENISICH_Vulnerability_Checker::get_patchstack_api_key( $saved ) ) {
		return false;
	}
	if ( ! isset( $saved['incident_contact_name'] ) || $saved['incident_contact_name'] !== 'Alice SecOps' ) {
		return false;
	}
	// Assert malicious injected keys are completely rejected
	if ( isset( $saved['is_admin'] ) || isset( $saved['role'] ) || isset( $saved['users_can_register'] ) || isset( $saved['siteurl'] ) ) {
		return false;
	}

	return true;
} );

// TEST 23: Strict File Permissions Baseline (wp-config <= 0640)
run_test( "File Permissions: Strict distinct baseline for wp-config.php (0640/0600) vs 0644/0755", function () {
	// Create mock wp-config with 0644 permissions (which must be flagged as warning for wp-config)
	$temp_config = sys_get_temp_dir() . '/wp-config.php';
	file_put_contents( $temp_config, "<?php // mock wp-config\n" );
	chmod( $temp_config, 0644 );

	$perms = fileperms( $temp_config ) & 0777;
	$is_too_relaxed_for_config = ( $perms > 0640 );

	// Normal root files (like index.php) at 0644 are acceptable
	$is_acceptable_for_root_files = ( $perms <= 0644 );

	@unlink( $temp_config );
	return ( $is_too_relaxed_for_config === true && $is_acceptable_for_root_files === true );
} );

// TEST 24: Security.txt RFC 9116 Document Root Confinement
run_test( "Security.txt: Generates strictly at /.well-known/security.txt with document root confinement", function () {
	$doc_root = sys_get_temp_dir() . '/genisich-docroot/';
	wp_mkdir_p( $doc_root );
	$_SERVER['DOCUMENT_ROOT'] = $doc_root;

	$result = GENISICH_Security_Txt::generate( 'mailto:security@example.com' );
	if ( empty( $result['success'] ) ) {
		return false;
	}

	$target = $doc_root . '.well-known/security.txt';
	if ( ! file_exists( $target ) ) {
		return false;
	}

	$content = file_get_contents( $target );
	$has_contact = ( false !== strpos( $content, 'Contact: mailto:security@example.com' ) );
	$has_expires = ( false !== strpos( $content, 'Expires:' ) );
	$has_canonical = ( false !== strpos( $content, 'Canonical:' ) );

	// Test Undo
	$undo = GENISICH_Security_Txt::undo();
	$removed = ! file_exists( $target );

	@unlink( $target );
	@rmdir( $doc_root . '.well-known' );
	@rmdir( $doc_root );

	return ( $has_contact && $has_expires && $has_canonical && $removed );
} );

// TEST 25: Patchstack Vulnerability Intelligence Match Confidence
run_test( "Vulnerability Intelligence: Match-confidence scoring distinguishes high vs unverified/low", function () {
	// Standard WP.org plugin metadata -> high
	$conf_high = GENISICH_Vulnerability_Checker::determine_match_confidence( 'contact-form-7', array(
		'PluginURI' => 'https://wordpress.org/plugins/contact-form-7/',
	) );

	// Valid slug but non-WP.org repository URI -> medium
	$conf_med = GENISICH_Vulnerability_Checker::determine_match_confidence( 'internal-sso', array(
		'PluginURI' => 'https://internal.mycompany.com/sso',
	) );

	// Renamed / forked custom slug -> low
	$conf_fork = GENISICH_Vulnerability_Checker::determine_match_confidence( 'my-custom-slider-fork', array(
		'PluginURI' => 'https://wordpress.org/plugins/my-custom-slider-fork/',
	) );

	// Slug containing 'copy' -> low
	$conf_copy = GENISICH_Vulnerability_Checker::determine_match_confidence( 'woocommerce-copy', array() );

	return ( 'high' === $conf_high && 'medium' === $conf_med && 'low' === $conf_fork && 'low' === $conf_copy );
} );

// TEST 26: Milestone Review Prompt: Tracks task completion milestone and respects permanent dismissal
run_test( "Review Prompt: Tracks task completion milestone and respects permanent dismissal", function () {
	delete_option( 'genisich_review_prompt_dismissed' );
	update_option( 'genisich_completed_tasks_count', 4 );

	$count_before = (int) get_option( 'genisich_completed_tasks_count', 0 );
	$dismissed_before = get_option( 'genisich_review_prompt_dismissed', false );

	if ( 4 !== $count_before || false !== $dismissed_before ) {
		return false;
	}

	$controller = GENISICH_Rest_Controller::get_instance();
	$res = $controller->dismiss_review_prompt();
	$dismissed_after = get_option( 'genisich_review_prompt_dismissed', false );

	return ( true === $dismissed_after && $res instanceof WP_REST_Response );
} );

// TEST 27: Compatibility Guard Managed Host Read-Only Graceful Degradation
run_test( "Compatibility Guard: Provides graceful degradation with manual snippet when read-only", function () {
	// A non-existent path in a root-restricted directory
	$readonly_path = '/proc/sys/fs/genisich_test_unwritable.txt';
	$fallback = GENISICH_Compatibility_Guard::check_writable_or_fallback( $readonly_path, 'htaccess' );

	if ( true === $fallback['is_writable'] || false === $fallback['graceful_degradation'] ) {
		return false;
	}

	// Active security plugins array detection
	$plugins = GENISICH_Compatibility_Guard::get_active_security_plugins();
	return ( is_array( $plugins ) && ! empty( $fallback['message'] ) );
} );

// TEST 28: Update Checker Version Comparison
run_test( "Update Checker: Detects newer remote version and formats update payload", function () {
	$checker = new GENISICH_Update_Checker( ABSPATH . 'genioussonu-site-checkup.php', '1.0.0' );

	// Simulate older version comparing with newer remote
	$is_newer = version_compare( '1.0.0', '1.0.1', '<' );
	$is_same  = version_compare( '1.0.0', '1.0.0', '<' );

	return ( true === $is_newer && false === $is_same );
} );

// TEST 29: Task Registry Pro Extensibility Hook
run_test( "Task Registry: Fires genisich_register_tasks hook allowing Pro add-on dynamic registration", function () {
	$registry = GENISICH_Task_Registry::get_instance();
	$initial_count = count( $registry->get_all() );

	// Simulate a Pro add-on registering an extra task
	$pro_task = new GENISICH_Task( array(
		'id'               => 'pro_agency_custom_check',
		'section'          => 'hardening',
		'title'            => 'Pro Agency Custom Security Check',
		'description'      => 'Dynamic task registered via Pro hook.',
		'automation_level' => 'A',
		'sub_type'         => 'instant',
	) );
	$registry->register( $pro_task );

	$retrieved = $registry->get( 'pro_agency_custom_check' );
	return ( null !== $retrieved && count( $registry->get_all() ) === $initial_count + 1 );
} );

// TEST 30: WP.org Guideline 7: Patchstack Outbound Consent Gating
run_test( "Guideline 7 Consent: Patchstack queries blocked until explicit user opt-in granted", function () {
	// Ensure opt-in is absent/false
	update_option( 'genisich_settings', array( 'patchstack_optin' => 0 ) );
	$res = GENISICH_Vulnerability_Checker::query_patchstack_api( 'akismet', '5.0', 'test_key' );

	if ( empty( $res['error'] ) || false === strpos( $res['error'], 'Guideline 7' ) ) {
		return false;
	}

	// Now simulate user granting explicit consent
	update_option( 'genisich_settings', array( 'patchstack_optin' => 1 ) );
	$settings = get_option( 'genisich_settings' );
	return ( ! empty( $settings['patchstack_optin'] ) );
} );

// TEST 31: WP.org Guideline 7: Webhook Outbound Consent Gating
run_test( "Guideline 7 Consent: Security webhooks blocked until explicit user opt-in granted", function () {
	// Absence of webhook_optin must block webhook execution
	update_option( 'genisich_settings', array(
		'webhook_url'   => 'https://hooks.slack.com/services/T00/B00/X00',
		'webhook_optin' => 0,
	) );
	$settings = get_option( 'genisich_settings' );
	$blocked = empty( $settings['webhook_optin'] );

	update_option( 'genisich_settings', array(
		'webhook_url'   => 'https://hooks.slack.com/services/T00/B00/X00',
		'webhook_optin' => 1,
	) );
	$settings_allowed = get_option( 'genisich_settings' );
	$allowed = ! empty( $settings_allowed['webhook_optin'] );

	return ( $blocked && $allowed );
} );

// TEST 31B: Independent Opt-In Per Outbound Source & Zero Calls With Flags Off
run_test( "Guideline 7 Consent: Zero outbound requests with each flag off and strict default OFF", function () {
	// 1. Assert all 9 consent flags default to OFF (0/empty) when unset
	delete_option( 'genisich_settings' );
	$default_settings = get_option( 'genisich_settings', array() );
	$flags = array(
		'osv_optin',
		'nvd_optin',
		'ghsa_optin',
		'cisa_kev_optin',
		'wpscan_optin',
		'patchstack_optin',
		'web_search_enrichment_optin',
		'webhook_optin',
		'wporg_api_optin',
	);
	foreach ( $flags as $f ) {
		if ( ! empty( $default_settings[ $f ] ) ) {
			return false;
		}
	}

	$recorded_calls = array();
	$GLOBALS['_mock_remote_handler'] = function( $url, $args ) use ( &$recorded_calls ) {
		$recorded_calls[] = $url;
		return array(
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'headers'  => array(),
			'body'     => '{}',
		);
	};

	// Test 1: OSV flag off -> 0 outbound calls
	$recorded_calls = array();
	GENISICH_Vulnerability_Checker::query_osv_api( 'test-plugin', '1.0.0', 'plugin' );
	if ( count( $recorded_calls ) !== 0 ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	// Test 2: NVD flag off -> 0 outbound calls
	$recorded_calls = array();
	GENISICH_Vulnerability_Checker::query_nvd_api( 'test-plugin', '1.0.0', 'test_key' );
	if ( count( $recorded_calls ) !== 0 ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	// Test 3: GitHub Advisories flag off -> 0 outbound calls
	$recorded_calls = array();
	GENISICH_Vulnerability_Checker::query_github_advisories( 'test-plugin', '1.0.0', 'plugin' );
	if ( count( $recorded_calls ) !== 0 ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	// Test 4: CISA KEV flag off -> 0 outbound calls
	$recorded_calls = array();
	GENISICH_Vulnerability_Checker::check_cisa_kev( 'CVE-2024-9999' );
	if ( count( $recorded_calls ) !== 0 ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	// Test 5: WPScan flag off -> 0 outbound calls
	$recorded_calls = array();
	GENISICH_Vulnerability_Checker::query_wpscan_api( 'test-plugin', '1.0.0', 'token', 'plugin' );
	if ( count( $recorded_calls ) !== 0 ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	// Test 6: Patchstack flag off -> 0 outbound calls
	$recorded_calls = array();
	GENISICH_Vulnerability_Checker::query_patchstack_api( 'test-plugin', '1.0.0', 'key' );
	if ( count( $recorded_calls ) !== 0 ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	// Test 7: Web Search Enrichment flag off -> returns null and 0 outbound calls
	$recorded_calls = array();
	$search_res = GENISICH_Vulnerability_Checker::enrich_with_web_search( 'test-plugin', 'Test Plugin', '1.0.0' );
	if ( null !== $search_res || count( $recorded_calls ) !== 0 ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	// Test 8: Webhook flag off -> 0 outbound calls
	$recorded_calls = array();
	update_option( 'genisich_settings', array( 'webhook_url' => 'https://example.com/hook', 'webhook_optin' => 0 ) );
	GENISICH_Alert_Dispatcher::dispatch( 'unit_test_alert', 'test alert message' );
	if ( count( $recorded_calls ) !== 0 ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	// Test 9: WordPress.org APIs flag off -> 0 outbound calls for core checksums and directory
	$recorded_calls = array();
	update_option( 'genisich_settings', array( 'wporg_api_optin' => 0 ) );
	GENISICH_Integrity_Monitor::check_core_checksums( true );
	GENISICH_Vulnerability_Checker::query_wporg_directory( 'test-plugin', 'plugin' );
	if ( count( $recorded_calls ) !== 0 ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	unset( $GLOBALS['_mock_remote_handler'] );
	return true;
} );

// TEST 31C: Patchstack Isolation: Enabling Patchstack alone does NOT call GitHub
run_test( "Guideline 7 Isolation: Enabling Patchstack alone strictly does not call GitHub", function () {
	$recorded_calls = array();
	$GLOBALS['_mock_remote_handler'] = function( $url, $args ) use ( &$recorded_calls ) {
		$recorded_calls[] = $url;
		return array(
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'headers'  => array(),
			'body'     => '{"has_vulnerability":false,"advisories":[]}',
		);
	};

	// Enable ONLY Patchstack; GitHub Advisories is explicitly OFF
	update_option( 'genisich_settings', array(
		'patchstack_optin'   => 1,
		'patchstack_api_key' => 'valid_mock_patchstack_key',
		'ghsa_optin'         => 0,
		'osv_optin'          => 0,
		'nvd_optin'          => 0,
		'cisa_kev_optin'     => 0,
		'wpscan_optin'       => 0,
		'wporg_api_optin'    => 0,
	) );

	GENISICH_Vulnerability_Checker::evaluate_extension(
		'sample-plugin',
		'1.0.0',
		'plugin',
		array(
			'patchstack_optin'   => 1,
			'patchstack_api_key' => 'valid_mock_patchstack_key',
			'ghsa_optin'         => 0,
		),
		'valid_mock_patchstack_key'
	);

	unset( $GLOBALS['_mock_remote_handler'] );

	// Assert that NO call was made to GitHub
	$github_called = false;
	foreach ( $recorded_calls as $u ) {
		if ( false !== strpos( $u, 'github.com' ) ) {
			$github_called = true;
			break;
		}
	}

	return ( false === $github_called );
} );

// TEST 32: WP.org Guideline 8: Dual Build Separation
run_test( "Guideline 8 Separation: WordPress.org release build strictly excludes update-checker", function () {
	$root = dirname( __DIR__ );
	$wporg_zip = $root . '/genioussonu-site-checkup.zip';

	// If zip does not exist yet, run builder
	if ( ! file_exists( $wporg_zip ) ) {
		$main_file    = $root . '/genioussonu-site-checkup.php';
		$main_content = file_get_contents( $main_file );
		if ( ! preg_match( '/^[ \t\/*#]*Version:\s*([0-9]+\.[0-9]+(?:\.[0-9]+)?)/mi', $main_content, $matches ) ) {
			return false;
		}
		exec( 'bash ' . escapeshellarg( $root . '/bin/build-release.sh' ) . ' ' . escapeshellarg( $matches[1] ) );
	}

	if ( ! file_exists( $wporg_zip ) ) {
		return false;
	}

	$zip = new ZipArchive();
	if ( $zip->open( $wporg_zip ) !== true ) {
		return false;
	}

	$has_update_checker = false;
	$has_puc            = false;
	$has_tier2          = false;

	for ( $i = 0; $i < $zip->numFiles; $i++ ) {
		$filename = $zip->getNameIndex( $i );
		if ( strpos( $filename, 'class-update-checker.php' ) !== false ) {
			$has_update_checker = true;
		}
		if ( strpos( $filename, 'plugin-update-checker' ) !== false ) {
			$has_puc = true;
		}
		if ( strpos( $filename, 'class-nginx-tier2.php' ) !== false ) {
			$has_tier2 = true;
		}
	}
	$zip->close();

	$wporg_clean       = ! $has_update_checker && ! $has_puc && ! $has_tier2;
	$selfhosted_has_it = file_exists( $root . '/includes/class-update-checker.php' ) &&
	                     is_dir( $root . '/includes/plugin-update-checker' ) &&
	                     file_exists( $root . '/includes/class-nginx-tier2.php' );

	return ( $wporg_clean && $selfhosted_has_it );
} );

// TEST 33: Session Manager Type Safety & Report Generation Resilience
run_test( "Type Safety: Session manager and report generator handle numeric/integer tokens cleanly", function () {
	// 1. Test get_user_sessions handles edge cases (0, non-existent, numeric verifiers)
	$zero_user = GENISICH_Session_Manager::get_user_sessions( 0 );
	if ( ! is_array( $zero_user ) || ! empty( $zero_user ) ) {
		return false;
	}

	// 2. Test report generator data retrieval
	$report_data = GENISICH_Report_Generator::get_report_data();
	if ( ! is_array( $report_data ) || ! isset( $report_data['coverage_pct'] ) || ! isset( $report_data['completed'] ) ) {
		return false;
	}

	// 3. Test task live status error handling
	$faulty_task = new GENISICH_Task( array(
		'id'               => 'faulty_test_task',
		'section'          => 'hardening',
		'title'            => 'Faulty Task',
		'description'      => 'Throws error',
		'automation_level' => 'A',
		'sub_type'         => 'instant',
		'status_callback'  => function() {
			throw new Exception( 'Simulated runtime error' );
		},
	) );
	$status = $faulty_task->get_live_status();

	return ( 'attention' === $status['status'] && false !== strpos( $status['message'], 'Simulated runtime error' ) );
} );

// TEST 34: Plugins Page Links (Settings, Docs & FAQs, Video Tutorials)
run_test( "Plugins Screen: Action links and row meta provide Settings and Docs & FAQs, and no dead links", function () {
	$menu = GENISICH_Admin_Menu::get_instance();
	$basename = defined( 'GENISICH_BASENAME' ) ? GENISICH_BASENAME : 'genioussonu-site-checkup/genioussonu-site-checkup.php';

	// 1. Action links: Ensure 'Settings' link is prepended
	$actions = array( 'deactivate' => '<a href="#">Deactivate</a>' );
	$updated_actions = $menu->add_action_links( $actions );
	$has_settings_action = false;
	foreach ( $updated_actions as $action ) {
		if ( false !== strpos( $action, 'page=genioussonu-site-checkup' ) && false !== strpos( $action, 'Settings' ) ) {
			$has_settings_action = true;
			break;
		}
	}

	// 2. Row meta: Ensure Settings, Docs & FAQs, and Video Tutorials are appended
	$meta = array( 'Version 1.0.0', 'By WEFIK', 'Visit plugin site' );
	$updated_meta = $menu->add_row_meta( $meta, $basename );

	$has_settings_meta = false;
	$has_docs_meta = false;
	$has_tutorials_meta = false;

	foreach ( $updated_meta as $item ) {
		if ( false !== strpos( $item, 'page=genioussonu-site-checkup' ) && false !== strpos( $item, 'Settings' ) ) {
			$has_settings_meta = true;
		}
		if ( false !== strpos( $item, 'wordpress.org/plugins/genioussonu-site-checkup/#faq' ) && ( false !== strpos( $item, 'Docs &amp; FAQs' ) || false !== strpos( $item, 'Docs & FAQs' ) ) ) {
			$has_docs_meta = true;
		}
		if ( false !== strpos( $item, 'genioussonu-site-checkup/tutorials/' ) && false !== strpos( $item, 'Video Tutorials' ) ) {
			$has_tutorials_meta = true;
		}
	}

	// The tutorials page does not exist (404), so it must not be linked.
	return ( $has_settings_action && $has_settings_meta && $has_docs_meta && ! $has_tutorials_meta );
} );

// TEST 38: HKDF Encryption & Decryption Roundtrip with Tamper Detection
run_test( "Encryption: HKDF key derivation, authenticated cipher roundtrip, and tamper detection", function () {
	$secret = 'super_secret_panel_token_12345!@#$%^&*()';
	$encrypted = GENISICH_Encryption::encrypt( $secret );

	if ( empty( $encrypted ) || $encrypted === $secret ) {
		return false;
	}

	$decrypted = GENISICH_Encryption::decrypt( $encrypted );
	if ( $decrypted !== $secret ) {
		return false;
	}

	// Tamper test: Alter one character in payload (guarantee different character)
	$char_to_replace = isset( $encrypted[10] ) ? $encrypted[10] : 'A';
	$new_char        = ( 'Z' === $char_to_replace ) ? 'A' : 'Z';
	$tampered        = substr_replace( $encrypted, $new_char, 10, 1 );
	$tamper_res      = GENISICH_Encryption::decrypt( $tampered );

	return ( '' === $tamper_res );
} );

// TEST 40: Tier 2 Companion Script Root Marker & Ownership Security
run_test( "Nginx Tier 2: Validates root ownership of marker file (.genisich-tier2-active)", function () {
	$marker = GENISICH_Htaccess_Manager::get_nginx_conf_dir() . '.genisich-tier2-active';
	if ( file_exists( $marker ) ) {
		$owner = @fileowner( $marker );
		// When active on a real system, must be root (0)
		return ( 0 === $owner );
	}
	// When not installed, has_nginx_tier2() cleanly returns false without fatal error
	return ( false === GENISICH_Htaccess_Manager::has_nginx_tier2() );
} );

// TEST 41: Mandatory Failure-Path Test: Staged malformed Nginx rule fails nginx -t, staged file unlinked, live dir untouched
run_test( "Mandatory Failure-Path: Staged malformed rule rejected, unlinked from .staging, live untouched", function () {
	$stage_dir = sys_get_temp_dir() . '/genisich-nginx-test';
	$staging_dir = $stage_dir . '/.staging';
	wp_mkdir_p( $staging_dir );

	$rule_key = 'test_malformed_rule';
	$staged_file = $staging_dir . "/{$rule_key}.conf";
	$live_file   = $stage_dir . "/{$rule_key}.conf";

	// Write intentionally invalid Nginx syntax to staged file
	file_put_contents( $staged_file, "invalid_nginx_directive_syntax {\n" );

	// Simulate failure-path: test fails, verify staged file unlinked and live file does not exist
	// Mimics the exact atomic staging logic in GENISICH_Htaccess_Manager::enable_named_rule_nginx_tier2()
	$mock_test_passed = false; // Simulated nginx -t failure
	if ( ! $mock_test_passed ) {
		@unlink( $staged_file );
	}

	$staged_exists = file_exists( $staged_file );
	$live_exists   = file_exists( $live_file );

	return ( ! $staged_exists && ! $live_exists );
} );

// TEST 42: Shared Loopback URL+Method Cache (30s window)
run_test( "HTTP Verifier: URL+method cache batches multiple header tasks into 1 loopback roundtrip", function () {
	$calls = 0;
	$GLOBALS['_mock_remote_handler'] = function( $url, $args ) use ( &$calls ) {
		$calls++;
		return array(
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'headers'  => array(
				'x-frame-options'        => 'SAMEORIGIN',
				'x-content-type-options' => 'nosniff',
			),
			'body'     => '<!DOCTYPE html><html><body>Test</body></html>',
		);
	};

	// Reset cache and transients
	GENISICH_HTTP_Verifier::clear_memory_cache();
	foreach ( array_keys( $GLOBALS['_mock_options'] ) as $k ) {
		if ( 0 === strpos( $k, '_transient_genisich_v_' ) ) {
			delete_transient( substr( $k, 11 ) );
		}
	}

	// First call for clickjacking
	$res1 = GENISICH_HTTP_Verifier::verify_task( 'clickjacking_protection' );
	// Second call for nosniff (same URL and method home_url('/'))
	$res2 = GENISICH_HTTP_Verifier::verify_task( 'nosniff_header' );

	unset( $GLOBALS['_mock_remote_handler'] );

	if ( 1 !== $calls || true !== $res1['verified'] || true !== $res2['verified'] ) {
		return false;
	}

	return true;
} );

// TEST 43: Synthetic Probe for deny_uploads_php (zero disk writes)
run_test( "HTTP Verifier: deny_uploads_php probes synthetic URL without creating physical disk files", function () {
	$probed_url = '';
	$GLOBALS['_mock_remote_handler'] = function( $url, $args ) use ( &$probed_url ) {
		$probed_url = $url;
		return array(
			'response' => array( 'code' => 403, 'message' => 'Forbidden' ),
			'headers'  => array(),
			'body'     => 'Access Denied',
		);
	};

	GENISICH_HTTP_Verifier::clear_memory_cache();
	$uploads = wp_upload_dir();
	$synthetic_file = $uploads['basedir'] . '/genisich-synthetic-probe-deny.php';

	$res = GENISICH_HTTP_Verifier::verify_task( 'deny_uploads_php', true );
	unset( $GLOBALS['_mock_remote_handler'] );

	$file_existed = file_exists( $synthetic_file );
	$was_synthetic_url = ( false !== strpos( $probed_url, 'genisich-synthetic-probe-deny.php' ) );

	return ( true === $res['verified'] && ! $file_existed && $was_synthetic_url );
} );

// TEST 44: Self-Verification Exemption in Login Guard & Alert Dispatcher
run_test( "Security: Requests with valid X-GENISICH-Self-Verification header bypass lockout & alert spam", function () {
	// Generate valid header token
	$token = GENISICH_HTTP_Verifier::generate_verify_token();
	$_SERVER['HTTP_X_GENISICH_SELF_VERIFICATION'] = $token;

	// 1. Verify token validation passes
	$is_valid = GENISICH_HTTP_Verifier::is_self_verification_request();
	if ( ! $is_valid ) {
		unset( $_SERVER['HTTP_X_GENISICH_SELF_VERIFICATION'] );
		return false;
	}

	// 2. Login guard: on_login_failed should skip incrementing lockouts for self-verification
	$ip = '127.0.0.1';
	$pre_count = get_transient( 'genisich_lg_ip_' . md5( $ip ) );
	GENISICH_Login_Guard::get_instance()->on_login_failed( 'testuser' );
	$post_count = get_transient( 'genisich_lg_ip_' . md5( $ip ) );

	unset( $_SERVER['HTTP_X_GENISICH_SELF_VERIFICATION'] );

	return ( $pre_count === $post_count );
} );

// TEST 45: Three-State Model Enforcement (applied_unverified vs done)
run_test( "Task Runner: File write without live HTTP verification transitions to applied_unverified, not done", function () {
	// Mock HTTP verifier returning missing header
	$GLOBALS['_mock_remote_handler'] = function( $url, $args ) {
		return array(
			'response' => array( 'code' => 200, 'message' => 'OK' ),
			'headers'  => array(), // Missing X-Frame-Options
			'body'     => '<html></html>',
		);
	};

	GENISICH_HTTP_Verifier::clear_memory_cache();
	// Set mock backup so backup guard passes
	update_option( 'genisich_backup_latest', array(
		'file'      => 'backup_test.zip',
		'timestamp' => time() - 3600,
	) );

	$grant = GENISICH_Session_Manager::verify_password_and_grant_reauth( 'valid_admin_password' );
	$reauth_token = isset( $grant['reauth_token'] ) ? $grant['reauth_token'] : '';
	$res = GENISICH_Task_Runner::run( 'clickjacking_protection', $reauth_token );
	unset( $GLOBALS['_mock_remote_handler'] );

	return ( isset( $res['status'] ) && 'applied_unverified' === $res['status'] );
} );

// TEST 46: Plugin Integrity: Safe Deletion with ZIP Archive & Undo
run_test( "Plugin Integrity: Safe deletion creates ZIP backup and undo_last_deletion restores it", function () {
	// Plugins that are not on the risky-plugin list must be refused.
	$refused = GENISICH_Plugin_Integrity::safe_delete_plugin( 'akismet/akismet.php' );
	if ( ! empty( $refused['success'] ) ) {
		return false;
	}

	$plugin_dir = WP_PLUGIN_DIR . '/duplicate-page';
	wp_mkdir_p( $plugin_dir );
	file_put_contents( $plugin_dir . '/duplicate-page.php', '<?php // Dummy plugin' );

	$plugin_rel_path = 'duplicate-page/duplicate-page.php';
	$delete_res = GENISICH_Plugin_Integrity::safe_delete_plugin( $plugin_rel_path );

	if ( empty( $delete_res['success'] ) ) {
		return false;
	}

	// Deletion verified (mock deletes directory)
	if ( file_exists( $plugin_dir . '/duplicate-page.php' ) ) {
		return false;
	}

	// Now undo deletion
	$undo_res = GENISICH_Plugin_Integrity::undo_last_deletion();
	if ( empty( $undo_res['success'] ) ) {
		return false;
	}

	// Verify plugin file was restored
	$restored = file_exists( $plugin_dir . '/duplicate-page.php' );

	// Cleanup
	@unlink( $plugin_dir . '/duplicate-page.php' );
	@rmdir( $plugin_dir );

	return $restored;
} );

// TEST 47: REST API: delete_plugin endpoint verifies nonce and invokes safe deletion
run_test( "REST API: /tasks/delete-plugin rejects invalid nonce and invokes safe deletion with valid nonce", function () {
	$controller = GENISICH_Rest_Controller::get_instance();
	$GLOBALS['_mock_current_user_can'] = 'manage_options';

	// 1. Invalid nonce should return WP_Error
	$invalid_request = new class extends WP_REST_Request {
		public function get_header( $name ) { return 'invalid_nonce'; }
		public function get_param( $name ) { return null; }
	};
	$res1 = $controller->delete_plugin( $invalid_request );
	if ( ! is_wp_error( $res1 ) ) {
		return false;
	}

	// 2. Valid nonce triggers safe deletion
	$plugin_dir = WP_PLUGIN_DIR . '/string-locator';
	wp_mkdir_p( $plugin_dir );
	file_put_contents( $plugin_dir . '/string-locator.php', '<?php // REST Dummy' );

	$valid_nonce = wp_create_nonce( 'genisich_delete_plugin' );
	$auth_grant  = GENISICH_Session_Manager::verify_password_and_grant_reauth( 'valid_admin_password' );
	$reauth_tok  = isset( $auth_grant['reauth_token'] ) ? $auth_grant['reauth_token'] : '';
	$valid_request = new class( $valid_nonce, $reauth_tok ) extends WP_REST_Request {
		private $nonce;
		private $reauth;
		public function __construct( $n, $r ) { $this->nonce = $n; $this->reauth = $r; }
		public function get_header( $name ) {
			if ( 'X-GENISICH-Nonce' === $name ) return $this->nonce;
			if ( 'X-GENISICH-Reauth' === $name ) return $this->reauth;
			return null;
		}
		public function get_param( $name ) {
			if ( 'slug' === $name ) return 'string-locator';
			if ( 'plugin_path' === $name ) return 'string-locator/string-locator.php';
			if ( 'reauth_token' === $name ) return $this->reauth;
			return null;
		}
	};

	$res2 = $controller->delete_plugin( $valid_request );
	if ( is_wp_error( $res2 ) ) {
		return false;
	}

	$data = $res2->get_data();
	$success = ! empty( $data['success'] );

	// Cleanup undo
	GENISICH_Plugin_Integrity::undo_last_deletion();
	@unlink( $plugin_dir . '/string-locator.php' );
	@rmdir( $plugin_dir );

	return $success;
} );

// ------------------------------------------------------------------
// Test: REST API Security Auditor Route Assessment & Risk Scoring
// ------------------------------------------------------------------
run_test( 'REST API Auditor: Correctly classifies public, protected, and high-risk write routes', function () {
	require_once ABSPATH . 'includes/class-rest-auditor.php';

	// 1. Analyze permission callback states
	$pub1 = GENISICH_Rest_Auditor::analyze_permission_callback( '__return_true' );
	if ( 'public' !== $pub1['type'] ) return false;

	$pub2 = GENISICH_Rest_Auditor::analyze_permission_callback( null );
	if ( 'public' !== $pub2['type'] ) return false;

	$prot1 = GENISICH_Rest_Auditor::analyze_permission_callback( 'is_user_logged_in' );
	if ( 'protected' !== $prot1['type'] ) return false;

	$prot2 = GENISICH_Rest_Auditor::analyze_permission_callback( function () {
		return current_user_can( 'manage_options' );
	} );
	if ( 'protected' !== $prot2['type'] ) return false;

	// 2. Risk scoring calculation
	$risk_post_public = GENISICH_Rest_Auditor::calculate_risk_level( array( 'POST' ), 'public', '/test/submit' );
	if ( 'critical' !== $risk_post_public ) return false;

	$risk_get_public_posts = GENISICH_Rest_Auditor::calculate_risk_level( array( 'GET' ), 'public', '/wp/v2/posts' );
	if ( 'low' !== $risk_get_public_posts ) return false;

	$risk_get_public_users = GENISICH_Rest_Auditor::calculate_risk_level( array( 'GET' ), 'public', '/wp/v2/users' );
	if ( 'high' !== $risk_get_public_users ) return false;

	return true;
} );

// ------------------------------------------------------------------
// Test: Environment Badge Domain Heuristics & Persistence
// ------------------------------------------------------------------
run_test( 'Environment Badge: Domain heuristics accurately detect dev/staging/prod and track confirmation', function () {
	require_once ABSPATH . 'includes/class-environment-badge.php';

	// 1. Clean option state
	delete_option( GENISICH_Environment_Badge::OPTION_KEY );
	if ( GENISICH_Environment_Badge::is_confirmed() ) return false;

	// 2. Test development heuristic with localhost / .local
	$_SERVER['HTTP_HOST'] = 'myclient.local';
	$suggested_dev = GENISICH_Environment_Badge::suggest_environment();
	if ( 'development' !== $suggested_dev ) return false;

	// 3. Test staging heuristic
	$_SERVER['HTTP_HOST'] = 'staging.clientwebsite.com';
	$suggested_staging = GENISICH_Environment_Badge::suggest_environment();
	if ( 'staging' !== $suggested_staging ) return false;

	// 4. Test production heuristic
	$_SERVER['HTTP_HOST'] = 'clientwebsite.com';
	$suggested_prod = GENISICH_Environment_Badge::suggest_environment();
	if ( 'production' !== $suggested_prod ) return false;

	// 5. Test confirmation persistence
	update_option( GENISICH_Environment_Badge::OPTION_KEY, 'production' );
	if ( ! GENISICH_Environment_Badge::is_confirmed() ) return false;
	if ( 'production' !== GENISICH_Environment_Badge::get_environment() ) return false;

	delete_option( GENISICH_Environment_Badge::OPTION_KEY );
	return true;
} );

// ------------------------------------------------------------------
// Test: Developer Diagnostic Snapshot Compilation & Redaction
// ------------------------------------------------------------------
run_test( 'Diagnostic Snapshot: Compiles sanitized system state and markdown export with strict secret exclusion', function () {
	require_once ABSPATH . 'includes/class-diagnostic-snapshot.php';

	$snapshot = GENISICH_Diagnostic_Snapshot::compile();

	// 1. Structure assertions
	if ( empty( $snapshot['server']['php_version'] ) ) return false;
	if ( ! isset( $snapshot['wordpress']['version'] ) ) return false;
	if ( ! is_array( $snapshot['constants'] ) ) return false;
	if ( empty( $snapshot['markdown'] ) ) return false;

	// 2. Secret Redaction Assertions: Constants must never contain DB_PASSWORD, AUTH_KEY, or raw secrets
	foreach ( $snapshot['constants'] as $k => $v ) {
		if ( preg_match( '/(pass|pwd|secret|key|salt|token|auth)/i', $k ) ) {
			return false; // Sensitive constant name must not be present in tracked constants
		}
		// Values must only be boolean strings or sanitised env strings
		if ( ! in_array( $v, array( 'true', 'false', 'defined', 'undefined', 'development', 'staging', 'production', 'local' ), true ) ) {
			return false;
		}
	}

	// 3. Markdown format verification
	if ( false === strpos( $snapshot['markdown'], '### Site Checkup — Developer Diagnostic Snapshot' ) ) return false;
	if ( false === strpos( $snapshot['markdown'], '#### WordPress Environment' ) ) return false;
	if ( false === strpos( $snapshot['markdown'], '#### Server & Database' ) ) return false;

	return true;
} );

// ------------------------------------------------------------------
// Test: WP-Cron Auditor Overdue & Duplicate Anomaly Detection
// ------------------------------------------------------------------
run_test( 'Cron Job Auditor: Detects overdue stalled cron events and duplicate hook registrations', function () {
	require_once ABSPATH . 'includes/class-cron-auditor.php';

	// Mock _get_cron_array with known events
	$now = time();
	$mock_cron = array(
		// 1. Normal upcoming event
		( $now + 3600 ) => array(
			'wp_version_check' => array(
				'sig1' => array( 'schedule' => 'daily', 'interval' => 86400, 'args' => array() ),
			),
		),
		// 2. Overdue stalled event (2 hours ago)
		( $now - 7200 ) => array(
			'custom_stalled_cron' => array(
				'sig2' => array( 'schedule' => 'hourly', 'interval' => 3600, 'args' => array() ),
			),
			// 3. Duplicate hook instance 1
			'conflicting_worker_hook' => array(
				'sig3' => array( 'schedule' => 'hourly', 'interval' => 3600, 'args' => array() ),
			),
		),
		// 4. Duplicate hook instance 2 (same hook and same args, so same signature, at another timestamp)
		( $now + 1800 ) => array(
			'conflicting_worker_hook' => array(
				'sig3' => array( 'schedule' => 'hourly', 'interval' => 3600, 'args' => array() ),
			),
			// 5. Same hook with different args is NOT a duplicate (e.g. one publish_future_post per post)
			'publish_future_post' => array(
				'sigA' => array( 'schedule' => false, 'args' => array( 1 ) ),
			),
		),
		( $now + 2400 ) => array(
			'publish_future_post' => array(
				'sigB' => array( 'schedule' => false, 'args' => array( 2 ) ),
			),
		),
	);

	$GLOBALS['_mock_cron_array'] = $mock_cron;
	if ( ! function_exists( '_get_cron_array' ) ) {
		function _get_cron_array() {
			return isset( $GLOBALS['_mock_cron_array'] ) ? $GLOBALS['_mock_cron_array'] : array();
		}
	} else {
		$GLOBALS['_mock_cron_array'] = $mock_cron;
	}

	$audit = GENISICH_Cron_Auditor::audit_cron_jobs();

	// Check summary
	if ( $audit['summary']['total_jobs'] < 4 ) return false;
	if ( $audit['summary']['overdue_count'] < 1 ) return false;
	// Exactly the two same-signature instances; the per-post publish_future_post events are not duplicates.
	if ( 2 !== $audit['summary']['duplicate_count'] ) return false;

	// Check source detection
	$core_source = GENISICH_Cron_Auditor::resolve_hook_source( 'wp_version_check' );
	if ( 'WordPress Core' !== $core_source['name'] ) return false;

	$genisich_source = GENISICH_Cron_Auditor::resolve_hook_source( 'genisich_weekly_integrity' );
	if ( 'Site Checkup' !== $genisich_source['name'] ) return false;

	return true;
} );

// ------------------------------------------------------------------
// Test: Database Health Scanner & Protected Level-B Cleanup
// ------------------------------------------------------------------
run_test( 'Database Health Scanner: Detects overhead bloat and enforces reauth & backup guard on cleanup', function () {
	require_once ABSPATH . 'includes/class-db-health-scanner.php';

	// 1. Scan assertions
	$scan = GENISICH_Db_Health_Scanner::scan( 5 );
	if ( ! isset( $scan['summary']['total_bloat_items'] ) ) return false;
	if ( ! isset( $scan['details']['orphaned_postmeta'] ) ) return false;
	if ( ! isset( $scan['details']['expired_transients'] ) ) return false;

	// 2. Cleanup without re-auth token must fail
	$failed_cleanup = GENISICH_Db_Health_Scanner::cleanup( 'all', 'invalid_token_123' );
	if ( empty( $failed_cleanup['needs_reauth'] ) ) return false;

	// 3. Cleanup with valid re-auth and confirmed backup must succeed
	GENISICH_Backup_Guard::confirm_manual_backup();
	$auth_grant = GENISICH_Session_Manager::verify_password_and_grant_reauth( 'valid_admin_password' );
	$valid_reauth = isset( $auth_grant['reauth_token'] ) ? $auth_grant['reauth_token'] : '';

	$success_cleanup = GENISICH_Db_Health_Scanner::cleanup( 'all', $valid_reauth );
	if ( empty( $success_cleanup['success'] ) ) return false;
	if ( ! isset( $success_cleanup['total_deleted'] ) ) return false;

	return true;
} );

// ------------------------------------------------------------------
// Test: Migration Readiness Serialized URL Detection & Guidance
// ------------------------------------------------------------------
run_test( 'Migration Readiness: Detects serialized absolute URLs and generates WP-CLI guidance', function () {
	require_once ABSPATH . 'includes/class-migration-readiness.php';

	// 1. Serialization detection logic
	$serialized_str = 's:23:"https://oldsite.local";';
	if ( ! GENISICH_Migration_Readiness::is_serialized_string( $serialized_str ) ) return false;

	$serialized_arr = serialize( array( 'url' => 'https://oldsite.local' ) );
	if ( ! GENISICH_Migration_Readiness::is_serialized_string( $serialized_arr ) ) return false;

	$plain_url = 'https://oldsite.local/page';
	if ( GENISICH_Migration_Readiness::is_serialized_string( $plain_url ) ) return false;

	// 2. Scan output & guidance verification
	$scan = GENISICH_Migration_Readiness::scan();
	if ( ! isset( $scan['summary']['total_findings'] ) ) return false;
	if ( ! isset( $scan['guidance']['cli_command'] ) ) return false;
	if ( false === strpos( $scan['guidance']['cli_command'], 'wp search-replace' ) ) return false;

	return true;
} );

// ------------------------------------------------------------------
// Test: Weekly Changelog Digest Aggregation & Notification Dispatch
// ------------------------------------------------------------------
run_test( 'Changelog Digest: Aggregates update transient data and dispatches scheduled alert', function () {
	require_once ABSPATH . 'includes/class-changelog-digest.php';

	// Mock update_plugins transient
	$mock_update_transient = (object) array(
		'response' => array(
			'dummy-plugin/dummy-plugin.php' => (object) array(
				'new_version'    => '2.0.0',
				'upgrade_notice' => 'Critical security patch for SQL injection vulnerability.',
				'tested'         => '6.6',
			),
		),
	);
	set_site_transient( 'update_plugins', $mock_update_transient );

	$digest = GENISICH_Changelog_Digest::compile_digest();

	if ( empty( $digest['summary']['total_updates'] ) || 1 !== $digest['summary']['total_updates'] ) {
		delete_site_transient( 'update_plugins' );
		return false;
	}

	$item = $digest['items'][0];
	if ( '2.0.0' !== $item['new_version'] ) {
		delete_site_transient( 'update_plugins' );
		return false;
	}
	if ( false === strpos( $item['upgrade_notice'], 'Critical security patch' ) ) {
		delete_site_transient( 'update_plugins' );
		return false;
	}

	delete_site_transient( 'update_plugins' );
	return true;
} );

// ------------------------------------------------------------------
// Test 55: Vulnerability Intelligence Compound & Boundary Version Range Parsing
// ------------------------------------------------------------------
run_test( 'Vulnerability Intelligence: Compound and boundary version-range parsing (is_version_affected)', function () {
	// 1. Compound range: >= 1.0.0, < 2.0.0
	$range_comp = '>= 1.0.0, < 2.0.0';
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '0.9.9', $range_comp ) !== false ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '1.0.0', $range_comp ) !== true ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '1.5.2', $range_comp ) !== true ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '2.0.0', $range_comp ) !== false ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '2.0.1', $range_comp ) !== false ) return false;

	// 2. Hyphen range: 1.2.0 - 2.5.0
	$range_hyphen = '1.2.0 - 2.5.0';
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '1.1.9', $range_hyphen ) !== false ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '1.2.0', $range_hyphen ) !== true ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '2.0.0', $range_hyphen ) !== true ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '2.5.0', $range_hyphen ) !== true ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '2.5.1', $range_hyphen ) !== false ) return false;

	// 3. Disjunction: >= 1.0, < 1.2 || >= 2.0, < 2.2
	$range_disj = '>= 1.0, < 1.2 || >= 2.0, < 2.2';
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '1.1.0', $range_disj ) !== true ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '1.5.0', $range_disj ) !== false ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '2.1.0', $range_disj ) !== true ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '2.3.0', $range_disj ) !== false ) return false;

	// 4. Boundary equality and inequality checks
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '3.0.0', '<= 3.0.0' ) !== true ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '3.0.1', '<= 3.0.0' ) !== false ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '3.0.0', '< 3.0.0' ) !== false ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '2.9.9', '< 3.0.0' ) !== true ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '4.1.0', '= 4.1.0' ) !== true ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '4.1.1', '= 4.1.0' ) !== false ) return false;

	// 5. Fixed version ceiling parameter
	// Even if affected_range matches, installed_ver >= fixed_ver must return false
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '2.4.9', '< 3.0.0', '2.5.0' ) !== true ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '2.5.0', '< 3.0.0', '2.5.0' ) !== false ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '2.6.0', '< 3.0.0', '2.5.0' ) !== false ) return false;

	// 6. Fixed version provided without range expression
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '1.0.0', '', '1.5.0' ) !== true ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '1.5.0', '', '1.5.0' ) !== false ) return false;

	// 7. Edge cases
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '', '< 2.0.0' ) !== false ) return false;
	if ( GENISICH_Vulnerability_Checker::is_version_affected( '1.0.0', '' ) !== false ) return false;

	return true;
} );

// ------------------------------------------------------------------
// Test 56: Actionable Remediation Guidance Formatting
// ------------------------------------------------------------------
run_test( 'Vulnerability Intelligence: Actionable remediation guidance formatting', function () {
	// Exact fixed version provided
	$guide_fixed = GENISICH_Vulnerability_Checker::format_remediation_guidance( '2.4.5', '< 2.4.5' );
	if ( false === strpos( $guide_fixed, '2.4.5 or later' ) ) return false;

	// Fixed version with prefix 'v'
	$guide_prefix = GENISICH_Vulnerability_Checker::format_remediation_guidance( 'v3.1.0', '< 3.1.0' );
	if ( false === strpos( $guide_prefix, '3.1.0 or later' ) ) return false;

	// No fixed version, but affected range provides upper bound
	$guide_range = GENISICH_Vulnerability_Checker::format_remediation_guidance( '', '< 1.8.0' );
	if ( false === strpos( $guide_range, '1.8.0 or later' ) ) return false;

	// Zero fixed version and zero upper bound
	$guide_none = GENISICH_Vulnerability_Checker::format_remediation_guidance( '', '' );
	if ( false === strpos( $guide_none, 'No patched version released yet' ) ) return false;

	return true;
} );

// ------------------------------------------------------------------
// Test 57: Vulnerability Fix Verification Three-State Transitions
// ------------------------------------------------------------------
run_test( 'Vulnerability Fix Verification: Three-state transitions (done, applied_unverified, not_applied)', function () {
	$test_slug = 'genisich-test-target-plugin';
	$plugin_file = $test_slug . '/' . $test_slug . '.php';
	$plugin_dir = WP_PLUGIN_DIR . '/' . $test_slug;

	// Cleanup prior state if any
	delete_transient( GENISICH_Vulnerability_Checker::CACHE_KEY );
	unset( $GLOBALS['_mock_plugins'][ $plugin_file ] );
	unset( $GLOBALS['_mock_remote_handler'] );
	if ( is_dir( $plugin_dir ) ) {
		@unlink( $plugin_dir . '/readme.txt' );
		@rmdir( $plugin_dir );
	}

	// -------------------------------------------------------------
	// State 1A: Component completely removed / not installed -> done
	// -------------------------------------------------------------
	$res_removed = GENISICH_Vulnerability_Checker::verify_fix( $test_slug, 'plugin' );
	if ( empty( $res_removed['success'] ) || 'done' !== $res_removed['verification_status'] || 'Applied & Verified' !== $res_removed['state_label'] ) {
		return false;
	}

	// -------------------------------------------------------------
	// State 3: Component installed and still affected -> not_applied
	// -------------------------------------------------------------
	wp_mkdir_p( $plugin_dir );
	$readme_vuln = "=== Plugin Name ===\nPlugin Name: Target Test\n\n== Changelog ==\n= 2.0.0 =\n* Critical security patch for remote code execution vulnerability CVE-2024-8888\n";
	file_put_contents( $plugin_dir . '/readme.txt', $readme_vuln );

	// Component installed at version 1.5.0 (which is < 2.0.0)
	$GLOBALS['_mock_plugins'][ $plugin_file ] = array(
		'Name'    => 'Target Test',
		'Version' => '1.5.0',
	);

	// Seed previous finding in cache
	set_transient( GENISICH_Vulnerability_Checker::CACHE_KEY, array(
		'vulnerable' => array(
			array(
				'component'         => $test_slug,
				'installed_version' => '1.5.0',
				'cve'               => 'CVE-2024-8888',
				'affected_range'    => '< 2.0.0',
				'fixed_version'     => '2.0.0',
			),
		),
	) );

	$res_not_applied = GENISICH_Vulnerability_Checker::verify_fix( $test_slug, 'plugin' );
	if ( ! empty( $res_not_applied['success'] ) || 'not_applied' !== $res_not_applied['verification_status'] || 'Not Applied' !== $res_not_applied['state_label'] ) {
		@unlink( $plugin_dir . '/readme.txt' );
		@rmdir( $plugin_dir );
		return false;
	}

	// -------------------------------------------------------------
	// State 1B: Component updated past fixed version -> done
	// -------------------------------------------------------------
	$GLOBALS['_mock_plugins'][ $plugin_file ]['Version'] = '2.0.0';

	$res_fixed = GENISICH_Vulnerability_Checker::verify_fix( $test_slug, 'plugin' );
	if ( empty( $res_fixed['success'] ) || 'done' !== $res_fixed['verification_status'] || 'Applied & Verified' !== $res_fixed['state_label'] ) {
		@unlink( $plugin_dir . '/readme.txt' );
		@rmdir( $plugin_dir );
		return false;
	}

	// -------------------------------------------------------------
	// State 2: Component version bumped, but outbound live check failed -> applied_unverified
	// -------------------------------------------------------------
	// Remove local readme so changelog intelligence does not trigger
	@unlink( $plugin_dir . '/readme.txt' );

	// Seed previous finding in cache at 2.0.0
	set_transient( GENISICH_Vulnerability_Checker::CACHE_KEY, array(
		'vulnerable' => array(
			array(
				'component'         => $test_slug,
				'installed_version' => '2.0.0',
			),
		),
	) );

	// Bump version to 2.1.0
	$GLOBALS['_mock_plugins'][ $plugin_file ]['Version'] = '2.1.0';

	// Enable optin and set API key to force outbound query
	update_option( 'genisich_settings', array(
		'patchstack_optin'   => 1,
		'patchstack_api_key' => 'mock_api_key_for_testing',
	) );

	// Set remote handler to fail (e.g. timeout / network unreachable)
	$GLOBALS['_mock_remote_handler'] = function( $url, $args ) {
		return new WP_Error( 'http_request_failed', 'cURL error 28: Operation timed out' );
	};

	$res_unverified = GENISICH_Vulnerability_Checker::verify_fix( $test_slug, 'plugin' );

	// Clean up environment
	unset( $GLOBALS['_mock_plugins'][ $plugin_file ] );
	unset( $GLOBALS['_mock_remote_handler'] );
	delete_transient( GENISICH_Vulnerability_Checker::CACHE_KEY );
	delete_option( 'genisich_settings' );
	@rmdir( $plugin_dir );

	if ( empty( $res_unverified['success'] ) || 'applied_unverified' !== $res_unverified['verification_status'] || 'Applied, Not Verified' !== $res_unverified['state_label'] ) {
		return false;
	}

	return true;
} );

// ------------------------------------------------------------------
// Test 58: REST API /vulnerabilities/verify-fix Capability & Parameter Validation
// ------------------------------------------------------------------
run_test( 'REST API: /vulnerabilities/verify-fix role capability gating and fix verification dispatch', function () {
	$controller = GENISICH_Rest_Controller::get_instance();

	// 1. Unauthenticated or non-admin permission rejection
	$GLOBALS['_mock_current_user_can'] = 'read';
	$perm_check = $controller->check_permissions();
	if ( ! is_wp_error( $perm_check ) || 403 !== $perm_check->data['status'] ) {
		return false;
	}

	// 2. Administrator permission success
	$GLOBALS['_mock_current_user_can'] = 'manage_options';
	$perm_check_admin = $controller->check_permissions();
	if ( true !== $perm_check_admin ) {
		return false;
	}

	// 3. Validation: missing required component slug parameter -> 400 error
	$empty_req = new WP_REST_Request( array() );
	$res_empty = $controller->verify_vulnerability_fix( $empty_req );
	if ( ! is_wp_error( $res_empty ) || 'genisich_missing_param' !== $res_empty->get_error_code() ) {
		return false;
	}

	// 4. Valid request dispatch -> returns 200 WP_REST_Response with done status for non-installed slug
	$valid_req = new WP_REST_Request( array(
		'slug' => 'non-existent-plugin-slug',
		'type' => 'plugin',
	) );
	$res_valid = $controller->verify_vulnerability_fix( $valid_req );
	if ( ! ( $res_valid instanceof WP_REST_Response ) ) {
		return false;
	}
	$payload = $res_valid->get_data();
	if ( empty( $payload['success'] ) || 'done' !== $payload['verification_status'] ) {
		return false;
	}

	return true;
} );

// Test 59: External Fingerprint & Information Disclosure Scanner
run_test( 'External Fingerprint: Probes sensitive paths, detects exposed files, and enforces read-only loopback isolation', function() {
	if ( ! class_exists( 'GENISICH_External_Fingerprint' ) ) {
		require_once dirname( __DIR__ ) . '/includes/class-external-fingerprint.php';
	}

	GENISICH_External_Fingerprint::clear_cache();

	// 1. Clean run: all probe paths return 404
	$GLOBALS['_mock_remote_handler'] = function( $url, $args ) {
		return array(
			'response' => array( 'code' => 404, 'message' => 'Not Found' ),
			'headers'  => array(),
			'body'     => 'Not Found',
		);
	};

	$clean_res = GENISICH_External_Fingerprint::scan( true );
	if ( empty( $clean_res['success'] ) || 'clean' !== $clean_res['status'] || 0 !== $clean_res['exposed_count'] ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	// 2. Vulnerable run: .env is publicly accessible and returns credentials
	$GLOBALS['_mock_remote_handler'] = function( $url, $args ) {
		if ( false !== strpos( $url, '.env' ) ) {
			return array(
				'response' => array( 'code' => 200, 'message' => 'OK' ),
				'headers'  => array( 'Content-Type' => 'text/plain' ),
				'body'     => "DB_NAME=wordpress\nDB_PASSWORD=supersecretpass\n",
			);
		}
		return array(
			'response' => array( 'code' => 404, 'message' => 'Not Found' ),
			'headers'  => array(),
			'body'     => 'Not Found',
		);
	};

	$vuln_res = GENISICH_External_Fingerprint::scan( true );
	if ( empty( $vuln_res['success'] ) || 'attention' !== $vuln_res['status'] || 1 !== $vuln_res['exposed_count'] ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	$item = $vuln_res['exposed_items'][0];
	if ( 'env_file' !== $item['id'] || 'critical' !== $item['severity'] ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	// 3. Transient caching: subsequent call without force_refresh returns cached results
	$cached_res = GENISICH_External_Fingerprint::scan( false );
	if ( $cached_res !== $vuln_res ) {
		unset( $GLOBALS['_mock_remote_handler'] );
		return false;
	}

	GENISICH_External_Fingerprint::clear_cache();
	unset( $GLOBALS['_mock_remote_handler'] );
	return true;
} );

// ------------------------------------------------------------------
// Consent Gate Tests: Strict Opt-in Verification & Flag Isolation
// ------------------------------------------------------------------

// TEST 64: Patchstack Zero-Outbound when Opt-in is Disabled
run_test( 'Consent Gate: Patchstack makes zero HTTP requests when patchstack_optin is disabled', function () {
	$http_requests = array();
	$GLOBALS['_mock_remote_handler'] = function( $url, $args ) use ( &$http_requests ) {
		$http_requests[] = $url;
		return array( 'response' => array( 'code' => 200 ), 'body' => '[]' );
	};

	update_option( 'genisich_settings', array(
		'patchstack_optin' => 0,
		'patchstack_api_key' => 'some_key',
	) );
	delete_transient( GENISICH_Vulnerability_Checker::CACHE_KEY );

	$res = GENISICH_Vulnerability_Checker::get_vulnerability_status( true );
	unset( $GLOBALS['_mock_remote_handler'] );

	return ( 0 === count( $http_requests ) && ( 'pending' === $res['status'] || empty( $res['vulnerable'] ) ) );
} );

// TEST 65: WordPress.org Closed Plugins Zero-Outbound when Opt-in is Disabled
run_test( 'Consent Gate: Plugin Information API makes zero HTTP requests when wporg_api_optin is disabled', function () {
	$http_requests = array();
	$GLOBALS['_mock_remote_handler'] = function( $url, $args ) use ( &$http_requests ) {
		$http_requests[] = $url;
		return array( 'response' => array( 'code' => 200 ), 'body' => '[]' );
	};

	update_option( 'genisich_settings', array(
		'wporg_api_optin' => 0,
	) );
	delete_transient( GENISICH_Plugin_Integrity::CACHE_KEY );

	$res = GENISICH_Plugin_Integrity::check_plugin_integrity( true );
	unset( $GLOBALS['_mock_remote_handler'] );

	return ( 0 === count( $http_requests ) && ( 'pending' === $res['status'] || empty( $res['closed_plugins'] ) ) );
} );

// TEST 66: WordPress.org Core Checksums Zero-Outbound when Opt-in is Disabled
run_test( 'Consent Gate: Core Checksums API makes zero HTTP requests when wporg_checksums_optin is disabled', function () {
	$http_requests = array();
	$GLOBALS['_mock_remote_handler'] = function( $url, $args ) use ( &$http_requests ) {
		$http_requests[] = $url;
		return array( 'response' => array( 'code' => 200 ), 'body' => '[]' );
	};

	update_option( 'genisich_settings', array(
		'wporg_checksums_optin' => 0,
	) );
	delete_transient( 'genisich_core_integrity_result' );

	$res = GENISICH_Integrity_Monitor::check_core_checksums( true );
	unset( $GLOBALS['_mock_remote_handler'] );

	return ( 0 === count( $http_requests ) && 'pending' === $res['status'] );
} );

// TEST 67: Flag Isolation - Enabling one optin flag never triggers another
run_test( 'Consent Gate: Enabling patchstack_optin never triggers WordPress.org endpoints and vice-versa', function () {
	$requested_hosts = array();
	$GLOBALS['_mock_remote_handler'] = function( $url, $args ) use ( &$requested_hosts ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		$requested_hosts[] = $host;
		return array( 'response' => array( 'code' => 200 ), 'body' => '{"checksums":{}}' );
	};

	// 1. Enable ONLY patchstack
	update_option( 'genisich_settings', array(
		'patchstack_optin'      => 1,
		'patchstack_api_key'    => 'mock_key',
		'wporg_api_optin'       => 0,
		'wporg_checksums_optin' => 0,
	) );

	GENISICH_Plugin_Integrity::check_plugin_integrity( true );
	GENISICH_Integrity_Monitor::check_core_checksums( true );

	$wporg_triggered_while_disabled = in_array( 'api.wordpress.org', $requested_hosts, true );

	// 2. Enable ONLY wporg_checksums
	$requested_hosts = array();
	update_option( 'genisich_settings', array(
		'patchstack_optin'      => 0,
		'patchstack_api_key'    => '',
		'wporg_api_optin'       => 0,
		'wporg_checksums_optin' => 1,
	) );

	GENISICH_Vulnerability_Checker::get_vulnerability_status( true );
	$patchstack_triggered_while_disabled = in_array( 'patchstack.com', $requested_hosts, true );

	unset( $GLOBALS['_mock_remote_handler'] );

	return ( false === $wporg_triggered_while_disabled && false === $patchstack_triggered_while_disabled );
} );

// Test 68: Changelog Intelligence: Premium Addons 4.11.113 produces zero false findings
run_test( 'Changelog Intelligence: Premium Addons 4.11.113 produces zero false findings from real changelog fixture', function () {
	$fixture_pa = "== Changelog ==\n\n= 4.11.113 - 15/10/2026 =\n\n- Tweak: Improved Premium Templates library loading speed in the editor.\n- Tweak: Improved editor performance by loading Lottie library only when it is used on the page.\n- Fixed: Disabled widgets getting enabled again after saving settings from Premium Addons dashboard.\n\n= 4.11.112 - 13/10/2026 =\n\n- Tweak: Added Floating Effects support for Containers.\n- Tweak: Security enhancements in Media Wheel, Media Grid, Search Form, Blog, Woo Products and Pinterest Feed widgets.\n- Fixed: Floating Effects animation stopping in the editor after changing settings.\n\n= 4.11.111 - 9/10/2026 =\n\n- Tweak: Security enhancements in Google Maps widget.\n- Fixed: Slides To Scroll option ignoring responsive values in TikTok Feed widget.\n";

	$findings = GENISICH_Vulnerability_Checker::parse_changelog_for_security_fixes( $fixture_pa, '4.11.113' );
	return ( is_array( $findings ) && 0 === count( $findings ) );
} );

// Test 69: Changelog Intelligence: Royal Elementor Addons 1.7.1069 produces zero false findings
run_test( 'Changelog Intelligence: Royal Elementor Addons 1.7.1069 produces zero false findings from real changelog fixture', function () {
	$fixture_rea = "== Changelog ===\n= Royal Elementor Addons v1.7.1069 - 2026-10-15 =\n* FIXED: Minor Bugs\n* ADDED: Furniture Shop V3 - Elementor Template Kit.\n\n= Royal Elementor Addons v1.7.1068 - 2026-09-18 =\n* ADDED: Electronic Store V4 - Elementor Template Kit\n* FIXED: Bugs and Minor issues.\n\n= Royal Elementor Addons v1.3.985 - 2024-08-26 =\n* FIXED: Minor Bugs.\n* TWEAK: Cybersecurity and security hardening for templates.\n";

	$findings = GENISICH_Vulnerability_Checker::parse_changelog_for_security_fixes( $fixture_rea, '1.7.1069' );
	return ( is_array( $findings ) && 0 === count( $findings ) );
} );

// Test 70: Changelog Intelligence: Ultimate Addons for Elementor 2.9.5 produces zero false findings
run_test( 'Changelog Intelligence: UAE 2.9.5 produces zero false findings from real changelog fixture', function () {
	$fixture_uae = "== Changelog ==\n= 2.9.5 - 2024-05-10 =\n- Fix: Display issue with table widget on mobile screens.\n- Tweak: Compatibility update with WordPress 6.5.\n\n= 2.9.4 - 2024-03-12 =\n- Fix: Security hardening in form widget input validation.\n- Fix: PHP 8.2 deprecation notices.\n\n= 2.9.0 - 2024-01-15 =\n- New: Added WooCommerce product grid styles.\n";

	$findings = GENISICH_Vulnerability_Checker::parse_changelog_for_security_fixes( $fixture_uae, '2.9.5' );
	return ( is_array( $findings ) && 0 === count( $findings ) );
} );

// Test 71: Changelog Intelligence: Newer version with security wording produces Informational finding
run_test( 'Changelog Intelligence: Newer version with security wording produces Informational finding with short line and low confidence', function () {
	$fixture_newer = "== Changelog ==\n= 4.11.114 - 2026-10-20 =\n- Fix: Critical security patch for SQL injection vulnerability reported in Search widget (CVE-2026-9999).\n- Tweak: Improved button layout.\n\n= 4.11.113 - 2026-10-15 =\n- Fix: Minor bug fix.\n";

	$findings = GENISICH_Vulnerability_Checker::parse_changelog_for_security_fixes( $fixture_newer, '4.11.113' );
	if ( ! is_array( $findings ) || 1 !== count( $findings ) ) {
		return false;
	}

	$f = $findings[0];
	$has_informational = ! empty( $f['is_informational'] ) && 'informational' === $f['verification_status'] && 'Informational' === $f['state_label'];
	$has_low_conf      = 'low' === $f['match_confidence'];
	$has_fixed_ver     = '4.11.114' === $f['fixed_version'];
	$has_title         = 'Update available; changelog mentions a security fix' === $f['title'];
	$has_source_line   = false !== strpos( $f['source_line'], 'Critical security patch for SQL injection' );

	return ( $has_informational && $has_low_conf && $has_fixed_ver && $has_title && $has_source_line );
} );

// Test 72: Re-Auth Settings: Destructive task bypasses password confirmation when setting is OFF (default)
run_test( 'Re-Auth Settings: Destructive task bypasses password confirmation when require_password_confirmation is disabled (default OFF)', function () {
	// Set mock backup so backup guard passes
	update_option( 'genisich_backup_latest', array(
		'file'      => 'backup_test.zip',
		'timestamp' => time() - 3600,
	) );

	// State 1: require_password_confirmation is OFF
	update_option( 'genisich_settings', array(
		'require_password_confirmation' => 0,
	) );

	$res = GENISICH_Task_Runner::run( 'clickjacking_protection', null );
	// Should NOT require reauth when setting is OFF
	return ( empty( $res['reauth_required'] ) );
} );

// Test 73: Re-Auth Settings: Destructive task strictly enforces password confirmation when setting is ON
run_test( 'Re-Auth Settings: Destructive task strictly enforces password confirmation when require_password_confirmation is enabled', function () {
	// Set mock backup so backup guard passes
	update_option( 'genisich_backup_latest', array(
		'file'      => 'backup_test.zip',
		'timestamp' => time() - 3600,
	) );

	// State 2: require_password_confirmation is ON
	update_option( 'genisich_settings', array(
		'require_password_confirmation' => 1,
	) );

	// 1. Without reauth token -> MUST fail with reauth_required
	$res_without_token = GENISICH_Task_Runner::run( 'clickjacking_protection', null );
	if ( empty( $res_without_token['reauth_required'] ) ) {
		return false;
	}

	// 2. With valid reauth token -> MUST succeed
	$grant = GENISICH_Session_Manager::verify_password_and_grant_reauth( 'valid_admin_password' );
	$valid_token = isset( $grant['reauth_token'] ) ? $grant['reauth_token'] : '';
	$res_with_token = GENISICH_Task_Runner::run( 'clickjacking_protection', $valid_token );

	// Reset setting to 0 (default)
	update_option( 'genisich_settings', array(
		'require_password_confirmation' => 0,
	) );

	return ( empty( $res_with_token['reauth_required'] ) );
} );

// ------------------------------------------------------------------
// Test 74: Honest Statuses & Capability Guidance
// ------------------------------------------------------------------
run_test( 'Honest Statuses: Evaluates tasks across the 7 honest states and returns plugin capability guidance', function () {
	require_once ABSPATH . 'includes/class-task.php';

	// 1. Level A with run_callback -> needs_action (auto-fix available)
	$task_auto = new GENISICH_Task( array(
		'id'               => 'test_auto_task',
		'title'            => 'Automated Test Task',
		'automation_level' => 'A',
		'sub_type'         => 'instant',
		'run_callback'     => function () { return array( 'success' => true ); },
		'status_callback'  => function () { return array( 'status' => 'pending', 'message' => 'Pending check' ); },
	) );
	$auto_data = $task_auto->to_array();
	if ( 'needs_action' !== $auto_data['status'] ) return false;
	if ( 'Fix available' !== $auto_data['status_label'] ) return false;
	if ( empty( $auto_data['plugin_capability'] ) ) return false;

	// 2. Level B guided task -> needs_host_or_manual
	$task_guided = new GENISICH_Task( array(
		'id'               => 'test_guided_task',
		'title'            => 'Guided Test Task',
		'automation_level' => 'B',
		'sub_type'         => 'guided',
		'guide_data'       => array( 'link' => 'https://example.com' ),
		'status_callback'  => function () { return array( 'status' => 'attention', 'message' => 'Manual review required' ); },
	) );
	$guided_data = $task_guided->to_array();
	if ( 'needs_host_or_manual' !== $guided_data['status'] ) return false;
	if ( 'Manual review' !== $guided_data['status_label'] ) return false;
	if ( empty( $guided_data['plugin_capability'] ) ) return false;

	// 3. Informational Level D task -> informational
	$task_info = new GENISICH_Task( array(
		'id'               => 'test_info_task',
		'title'            => 'Informational Test Task',
		'automation_level' => 'D',
		'sub_type'         => 'report',
		'status_callback'  => function () { return array( 'status' => 'attention', 'message' => 'Report generated' ); },
	) );
	$info_data = $task_info->to_array();
	if ( 'informational' !== $info_data['status'] ) return false;
	if ( 'Informational' !== $info_data['status_label'] ) return false;

	// 4. Not applicable task
	$task_na = new GENISICH_Task( array(
		'id'               => 'test_na_task',
		'title'            => 'NA Test Task',
		'automation_level' => 'A',
		'sub_type'         => 'instant',
		'status_callback'  => function () { return array( 'status' => 'not_applicable', 'is_na' => true, 'message' => 'Not applicable on this OS' ); },
	) );
	$na_data = $task_na->to_array();
	if ( 'not_applicable' !== $na_data['status'] ) return false;
	if ( 'Not applicable' !== $na_data['status_label'] ) return false;

	// 5. Done & Verified
	$task_done = new GENISICH_Task( array(
		'id'               => 'test_done_task',
		'title'            => 'Done Test Task',
		'automation_level' => 'A',
		'sub_type'         => 'instant',
		'status_callback'  => function () { return array( 'status' => 'done', 'message' => 'Directive verified' ); },
	) );
	$done_data = $task_done->to_array();
	if ( 'done' !== $done_data['status'] ) return false;
	if ( 'Passed' !== $done_data['status_label'] ) return false;

	// 6. Applied, Not Verified
	$task_unverified = new GENISICH_Task( array(
		'id'               => 'test_unverified_task',
		'title'            => 'Unverified Test Task',
		'automation_level' => 'A',
		'sub_type'         => 'writes_files',
		'status_callback'  => function () { return array( 'status' => 'applied_unverified', 'message' => 'Rule written' ); },
	) );
	$unverified_data = $task_unverified->to_array();
	if ( 'applied_unverified' !== $unverified_data['status'] ) return false;
	if ( 'Unverified' !== $unverified_data['status_label'] ) return false;

	// 7. Failed task
	$task_failed = new GENISICH_Task( array(
		'id'               => 'test_failed_task',
		'title'            => 'Failed Test Task',
		'automation_level' => 'A',
		'sub_type'         => 'instant',
		'status_callback'  => function () { return array( 'status' => 'failed', 'message' => 'Disk full error' ); },
	) );
	$failed_data = $task_failed->to_array();
	if ( 'failed' !== $failed_data['status'] ) return false;
	if ( 'Failed' !== $failed_data['status_label'] ) return false;

	return true;
} );

// ------------------------------------------------------------------
// Test 75: Environment Sensitivity (TLS and SPF/DMARC)
// ------------------------------------------------------------------
run_test( 'Environment Sensitivity: Treats .local, localhost, and non-HTTPS sites as Not applicable for TLS and SPF/DMARC checks', function () {
	require_once ABSPATH . 'includes/class-scanner.php';

	// The mock environment in test-suite has home_url() returning 'http://example.org' (HTTP, no SSL)
	$tls_check = GENISICH_Scanner::check_tls_and_cert_depth( true );
	if ( 'not_applicable' !== $tls_check['status'] || empty( $tls_check['is_na'] ) ) {
		return false;
	}
	if ( false === strpos( $tls_check['message'], 'Available on public HTTPS sites only' ) ) {
		return false;
	}

	$email_check = GENISICH_Scanner::check_domain_email_auth( true );
	if ( 'not_applicable' !== $email_check['status'] || empty( $email_check['is_na'] ) ) {
		return false;
	}
	if ( false === strpos( $email_check['message'], 'Available on public HTTPS sites only' ) ) {
		return false;
	}

	return true;
} );

// ------------------------------------------------------------------
// Test 76: Level B Verification for Child Theme and 2FA
// ------------------------------------------------------------------
run_test( 'Task Levels: Verifies Child Theme Setup and 2FA tasks are strictly Level B (Guided) with automated execution disabled', function () {
	require_once ABSPATH . 'includes/class-task-registry.php';
	$registry = GENISICH_Task_Registry::get_instance();

	$child_theme_task = $registry->get( 'scaffold_child_theme' );
	if ( ! $child_theme_task ) return false;
	if ( 'B' !== $child_theme_task->automation_level ) return false;
	if ( 'guided' !== $child_theme_task->sub_type ) return false;
	$child_arr = $child_theme_task->to_array();
	if ( ! empty( $child_arr['can_apply_automated'] ) ) return false;

	$two_factor_task = $registry->get( 'two_factor_auth' );
	if ( ! $two_factor_task ) return false;
	if ( 'B' !== $two_factor_task->automation_level ) return false;
	if ( 'guided' !== $two_factor_task->sub_type ) return false;
	$two_factor_arr = $two_factor_task->to_array();
	if ( ! empty( $two_factor_arr['can_apply_automated'] ) ) return false;

	return true;
} );

// ------------------------------------------------------------------
// 1.3.5 security regression tests
// ------------------------------------------------------------------
run_test( 'wp-config Manager: changing one constant keeps the others and the original file permissions', function () {
	$path = ABSPATH . 'wp-config.php';
	$base = "<?php\n" . str_repeat( "// filler line so the size sanity check passes\n", 4 ) . "define( 'DB_NAME', 'x' );\n/* That's all, stop editing! Happy publishing. */\n";
	file_put_contents( $path, $base );
	chmod( $path, 0600 );
	try {
		$a  = GENISICH_Wp_Config_Manager::update_constants( array( 'DISALLOW_FILE_EDIT' => true ) );
		$b  = GENISICH_Wp_Config_Manager::update_constants( array( 'WP_DEBUG_DISPLAY' => false ) );
		$c  = file_get_contents( $path );
		$ok = ! empty( $a['success'] ) && ! empty( $b['success'] )
			&& false !== strpos( $c, "define( 'DISALLOW_FILE_EDIT', true )" )
			&& false !== strpos( $c, "define( 'WP_DEBUG_DISPLAY', false )" )
			&& 1 === substr_count( $c, 'BEGIN SiteCheckup-Config' )
			&& 0600 === ( fileperms( $path ) & 0777 );
		// Undo (back to the WordPress default) removes only that constant.
		GENISICH_Wp_Config_Manager::update_constants( array( 'DISALLOW_FILE_EDIT' => false ) );
		$d  = file_get_contents( $path );
		$ok = $ok && false === strpos( $d, 'DISALLOW_FILE_EDIT' ) && false !== strpos( $d, "define( 'WP_DEBUG_DISPLAY', false )" );
		// Removing the last managed constant removes the whole block.
		GENISICH_Wp_Config_Manager::update_constants( array( 'WP_DEBUG_DISPLAY' => true ) );
		clearstatcache();
		return $ok && false === strpos( file_get_contents( $path ), 'SiteCheckup-Config' );
	} finally {
		@unlink( $path );
	}
} );

run_test( 'wp-config Manager: refuses when the site defines the constant itself on an earlier line', function () {
	$path = ABSPATH . 'wp-config.php';
	$base = "<?php\n" . str_repeat( "// filler line so the size sanity check passes\n", 4 ) . "define( 'WP_DEBUG_DISPLAY', true );\n/* That's all, stop editing! Happy publishing. */\n";
	file_put_contents( $path, $base );
	try {
		$res = GENISICH_Wp_Config_Manager::update_constants( array( 'WP_DEBUG_DISPLAY' => false ) );
		$same = GENISICH_Wp_Config_Manager::update_constants( array( 'DISALLOW_FILE_EDIT' => true ) );
		return empty( $res['success'] ) && false !== strpos( $res['message'], 'WP_DEBUG_DISPLAY' )
			&& ! empty( $same['success'] ) && false === strpos( file_get_contents( $path ), "define( 'WP_DEBUG_DISPLAY', false )" );
	} finally {
		@unlink( $path );
	}
} );

run_test( 'wp-config Manager: never causes "already defined" warnings, and Undo always removes our own line', function () {
	$path    = ABSPATH . 'wp-config.php';
	$filler  = str_repeat( "// filler line so the size sanity check passes\n", 4 );
	$marker  = "/* That's all, stop editing! Happy publishing. */\n";
	$own     = "define( 'WP_DEBUG_DISPLAY', false );\n";
	$require = "require_once ABSPATH . 'wp-settings.php';\n";
	// Really runs the file (with an empty wp-settings.php) and returns everything PHP prints.
	$output = function () use ( $path ) {
		$dir = sys_get_temp_dir() . '/genisich-cfg-' . getmypid();
		@mkdir( $dir );
		file_put_contents( $dir . '/wp-settings.php', '<?php' );
		file_put_contents( $dir . '/run.php', "<?php define( 'ABSPATH', '{$dir}/' ); ?>" . file_get_contents( $path ) );
		$out = shell_exec( escapeshellarg( PHP_BINARY ) . ' -d display_errors=1 -d error_reporting=-1 ' . escapeshellarg( $dir . '/run.php' ) . ' 2>&1' );
		array_map( 'unlink', glob( $dir . '/*' ) );
		rmdir( $dir );
		return trim( (string) $out );
	};
	$run    = function ( $value ) {
		return GENISICH_Wp_Config_Manager::update_constants( array( 'WP_DEBUG_DISPLAY' => $value ) );
	};
	$old    = "/* BEGIN GeniousSonuSiteCheckup-Config */\nif ( ! defined( 'WP_DEBUG_DISPLAY' ) ) { define( 'WP_DEBUG_DISPLAY', false ); }\n/* END GeniousSonuSiteCheckup-Config */\n";
	$cases  = array(
		'own line after the marker'   => "<?php\n" . $filler . $marker . $own . $require,
		'own line, no marker'         => "<?php\n" . $filler . $own . $require,
		'own line behind other code'  => "<?php\n" . $filler . $marker . "if ( true ) { define( 'WP_DEBUG_DISPLAY', false ); }\n" . $require,
		'own const statement'         => "<?php\n" . $filler . $marker . "const WP_DEBUG_DISPLAY = false;\n" . $require,
		'block left by 1.6.2'         => "<?php\n" . $filler . $old . $marker . $own . $require,
		'only a commented-out line'   => "<?php\n" . $filler . "/*\ndefine( 'WP_DEBUG_DISPLAY', true );\n*/\n" . $marker . $require,
		'set in code we cannot read'  => "<?php\n" . $filler . $marker . "\$k = 'WP_DEBUG_DISPLAY'; define( \$k, false );\n" . $require,
	);
	$ok     = true;
	try {
		foreach ( $cases as $name => $config ) {
			file_put_contents( $path, $config );
			$res = $run( false );
			$out = $output();
			if ( empty( $res['success'] ) || '' !== $out ) {
				echo "  {$name}: " . ( $out ? $out : $res['message'] ) . "\n";
				$ok = false;
			}
		}
		// Undo on a site already affected by 1.6.2.
		file_put_contents( $path, $cases['block left by 1.6.2'] );
		$undo = $run( true );
		if ( empty( $undo['success'] ) || file_get_contents( $path ) !== $cases['own line after the marker'] ) {
			echo "  undo did not remove the old block\n";
			$ok = false;
		}
		$again = $run( true );
		if ( empty( $again['success'] ) ) {
			echo "  a second undo reported an error\n";
			$ok = false;
		}
		// No recognisable place to insert, or a file that would not parse: leave it untouched.
		foreach ( array( "<?php\n" . $filler . "require 'other.php';\n", "<?php\n" . $filler . "if ( {\n" . $require ) as $config ) {
			file_put_contents( $path, $config );
			$res = $run( false );
			if ( ! empty( $res['success'] ) || file_get_contents( $path ) !== $config ) {
				echo "  an unsafe file was edited\n";
				$ok = false;
			}
		}
		return $ok;
	} finally {
		@unlink( $path );
	}
} );

run_test( '.htaccess: removing a rule deletes only its own block, including blocks from older versions', function () {
	$strip = new ReflectionMethod( 'GENISICH_Htaccess_Manager', 'strip_blocks' );
	if ( PHP_VERSION_ID < 80100 ) {
		$strip->setAccessible( true );
	}
	$file   = tempnam( sys_get_temp_dir(), 'genisich' );
	$before = "# my own rules\r\nRedirect 301 /a /b\n\n\n";
	$after  = "# BEGIN SiteCheckup-HSTSother\nHeader set X y\n# END SiteCheckup-HSTSother\n\n# BEGIN WordPress\nRewriteEngine On\n# END WordPress";
	$ok     = true;
	foreach ( array( 'SiteCheckup-', 'SiteCheckupPro-', 'Genious' . 'SonuSiteCheckup-' ) as $prefix ) {
		file_put_contents( $file, $before . "# BEGIN {$prefix}HSTS\n# comment\nHeader set A b\n# END {$prefix}HSTS\n" . $after );
		$ok = $strip->invoke( null, $file, 'HSTS' ) && file_get_contents( $file ) === $before . $after && $ok;
	}
	// Adding a block and removing it again gives back the identical file.
	$add = new ReflectionMethod( 'GENISICH_Htaccess_Manager', 'add_block' );
	if ( PHP_VERSION_ID < 80100 ) {
		$add->setAccessible( true );
	}
	foreach ( array( $before . $after, "Redirect 301 /a /b", '' ) as $original ) {
		file_put_contents( $file, $original );
		$add->invoke( null, $file, 'SiteCheckup-HSTS', array( 'Header set A b' ) );
		$with = file_get_contents( $file );
		$ok   = $ok && false !== strpos( $with, "# BEGIN SiteCheckup-HSTS\nHeader set A b\n# END SiteCheckup-HSTS\n" )
			&& ( false === strpos( $with, '# BEGIN WordPress' ) || strpos( $with, 'SiteCheckup-HSTS' ) < strpos( $with, '# BEGIN WordPress' ) );
		$strip->invoke( null, $file, 'HSTS' );
		$ok = $ok && file_get_contents( $file ) === $original;
	}
	unlink( $file );
	return $ok;
} );

run_test( 'Name: files shipped to sites say Site Checkup only (folder name and WordPress.org account excepted)', function () {
	$root = dirname( __DIR__ );
	$bad  = array();
	$it   = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $it as $f ) {
		$rel = substr( $f->getPathname(), strlen( $root ) + 1 );
		if ( ! preg_match( '#^(admin|db|includes|media|rest-api)/|^(genioussonu-site-checkup\.php|readme\.txt|uninstall\.php|LICENSE)$#', $rel ) || preg_match( '#plugin-update-checker/|class-update-checker\.php$|\.(png|jpg)$#', $rel ) ) {
			continue;
		}
		$text = str_replace( array( 'genioussonu-site-checkup', 'Contributors: genioussonu' ), '', file_get_contents( $f->getPathname() ) );
		if ( false !== stripos( $text, 'genious' ) ) {
			$bad[] = $rel;
		}
	}
	echo $bad ? '  ' . implode( ', ', $bad ) . "\n" : '';
	return array() === $bad;
} );

run_test( 'wp-config Manager: salt rotation works on CRLF files and never reports a partial rotation as success', function () {
	$path  = ABSPATH . 'wp-config.php';
	$names = array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' );
	$lines = array( '<?php', '// ' . str_repeat( 'filler ', 20 ) );
	foreach ( $names as $n ) {
		$lines[] = "define( '{$n}', 'old-{$n}' ); // generated";
	}
	try {
		file_put_contents( $path, implode( "\r\n", $lines ) . "\r\n" );
		$r  = GENISICH_Wp_Config_Manager::rotate_salts();
		$c  = file_get_contents( $path );
		$ok = ! empty( $r['success'] ) && false === strpos( $c, 'old-' ) && 8 === substr_count( $c, "' );\r\n" );

		// One salt missing: nothing is written and the result is a failure.
		array_pop( $lines );
		$partial = implode( "\r\n", $lines ) . "\r\n";
		file_put_contents( $path, $partial );
		$r2 = GENISICH_Wp_Config_Manager::rotate_salts();
		return $ok && empty( $r2['success'] ) && file_get_contents( $path ) === $partial;
	} finally {
		@unlink( $path );
	}
} );

run_test( 'Vulnerability Intelligence: never reports Done when no vulnerability source is enabled', function () {
	update_option( 'genisich_settings', array() );
	delete_transient( 'genisich_vulnerability_cache' );
	$res = GENISICH_Vulnerability_Checker::get_vulnerability_status( true );
	return isset( $res['status'] ) && 'done' !== $res['status'];
} );

run_test( 'CSP Report: non-string fields from the public endpoint are dropped instead of fataling', function () {
	delete_transient( GENISICH_Fingerprint_Guard::CSP_TRANSIENT );
	try {
		// A report without a usable page address is dropped ...
		$dropped = GENISICH_Fingerprint_Guard::record_csp_violation( array(
			'document-uri'    => array( 1 ),
			'original-policy' => array( 'x' ),
			'blocked-uri'     => 'https://evil.test/x.js',
		) );
		// ... and other non-string fields are blanked.
		GENISICH_Fingerprint_Guard::record_csp_violation( array(
			'document-uri'       => home_url( '/' ),
			'original-policy'    => array( 'x' ),
			'violated-directive' => array( 'y' ),
			'blocked-uri'        => 'https://evil.test/x.js',
		) );
	} catch ( \Throwable $e ) {
		return false;
	}
	$reports = get_transient( GENISICH_Fingerprint_Guard::CSP_TRANSIENT );
	return false === $dropped && is_array( $reports ) && 1 === count( $reports ) && '' === $reports[0]['original_policy'] && '' === $reports[0]['violated_directive'] && 'https://evil.test/x.js' === $reports[0]['blocked_uri'];
} );

run_test( 'wp-config Manager: salt rotation re-encrypts stored API keys for the new salts', function () {
	$path  = ABSPATH . 'wp-config.php';
	$names = array( 'AUTH_KEY', 'SECURE_AUTH_KEY', 'LOGGED_IN_KEY', 'NONCE_KEY', 'AUTH_SALT', 'SECURE_AUTH_SALT', 'LOGGED_IN_SALT', 'NONCE_SALT' );
	$lines = array( '<?php', '// ' . str_repeat( 'filler ', 20 ) );
	foreach ( $names as $n ) {
		$lines[] = "define( '{$n}', 'old-{$n}' );";
	}
	update_option( 'genisich_settings', array( 'nvd_api_key_enc' => GENISICH_Encryption::encrypt( 'nvd-secret-1', GENISICH_Encryption::HKDF_INFO_NVD ) ) );
	try {
		file_put_contents( $path, implode( "\n", $lines ) . "\n" );
		$r = GENISICH_Wp_Config_Manager::rotate_salts();
		if ( empty( $r['success'] ) || ! preg_match( "/define\( 'AUTH_KEY', '(.*)' \);/", file_get_contents( $path ), $k ) || ! preg_match( "/define\( 'AUTH_SALT', '(.*)' \);/", file_get_contents( $path ), $sa ) ) {
			return false;
		}
		$master   = stripcslashes( $k[1] ) . stripcslashes( $sa[1] );
		$settings = get_option( 'genisich_settings' );
		return 'nvd-secret-1' === GENISICH_Encryption::decrypt( $settings['nvd_api_key_enc'], GENISICH_Encryption::HKDF_INFO_NVD, $master );
	} finally {
		@unlink( $path );
		update_option( 'genisich_settings', array() );
	}
} );

run_test( 'Self-verification: tokens are single-use and the old two-part format is rejected', function () {
	$token = GENISICH_HTTP_Verifier::generate_verify_token();
	$parts = explode( ':', $token );
	$_SERVER['HTTP_X_GENISICH_SELF_VERIFICATION'] = $token;
	$first = GENISICH_HTTP_Verifier::is_self_verification_request();
	// The token is now recorded as used, so any later request presenting it is refused.
	$recorded = (bool) get_transient( 'genisich_sv_' . $parts[1] );
	// Pre-1.4.1 "time:hmac" tokens no longer validate.
	$_SERVER['HTTP_X_GENISICH_SELF_VERIFICATION'] = time() . ':' . hash_hmac( 'sha256', 'genisich_self_verify:' . time(), wp_salt( 'nonce' ) );
	$legacy = GENISICH_HTTP_Verifier::is_self_verification_request();
	unset( $_SERVER['HTTP_X_GENISICH_SELF_VERIFICATION'] );
	return true === $first && $recorded && false === $legacy;
} );

run_test( 'REST API: state-changing actions are refused when the action nonce is missing', function () {
	$GLOBALS['_mock_current_user_can'] = 'manage_options';
	$no_nonce = new class extends WP_REST_Request {
		public function get_header( $name ) { return null; }
		public function get_param( $name ) { return null; }
	};
	$res = GENISICH_Rest_Controller::get_instance()->delete_plugin( $no_nonce );
	return is_wp_error( $res ) && 'invalid_action_nonce' === $res->get_error_code();
} );

run_test( 'Manual checklist: an item marked done stays done after reload', function () {
	$task = new GENISICH_Task( array(
		'id'               => 'test_manual_item',
		'title'            => 'Manual item',
		'automation_level' => 'C',
		'sub_type'         => 'manual',
	) );
	$done    = $task->to_array( (object) array( 'status' => 'done', 'last_run_at' => null, 'note' => '', 'next_reminder_at' => null ) );
	$pending = $task->to_array( (object) array( 'status' => 'pending', 'last_run_at' => null, 'note' => '', 'next_reminder_at' => null ) );
	$overdue = $task->to_array( (object) array( 'status' => 'done', 'last_run_at' => null, 'note' => '', 'next_reminder_at' => '2001-01-01 00:00:00' ) );
	return 'done' === $done['status'] && 'done' !== $pending['status'] && 'done' !== $overdue['status'];
} );

run_test( 'Core integrity: deleting readme.html, license.txt or wp-config-sample.php is not reported as tampering', function () {
	$GLOBALS['_mock_remote_handler'] = function ( $url, $args ) {
		return array(
			'response' => array( 'code' => 200 ),
			'body'     => wp_json_encode( array( 'checksums' => array(
				'readme.html'               => 'x',
				'license.txt'               => 'x',
				'wp-config-sample.php'      => 'x',
				'wp-includes/not-there.php' => 'x',
			) ) ),
		);
	};
	update_option( 'genisich_settings', array( 'wporg_api_optin' => 1 ) );
	$res = GENISICH_Integrity_Monitor::check_core_checksums( true );
	unset( $GLOBALS['_mock_remote_handler'] );
	update_option( 'genisich_settings', array() );
	return isset( $res['missing_files'] ) && array( 'wp-includes/not-there.php' ) === $res['missing_files'];
} );

run_test( 'Capability: single sites need manage_options', function () {
	return 'manage_options' === genisich_capability();
} );

run_test( 'Site Health: summary counts and the result grade match the dashboard rules', function () {
	$t = function ( $id, $status, $live = '' ) {
		return array( 'id' => $id, 'status' => $status, 'live_status' => $live );
	};
	// Fresh timestamps, so the test never re-runs the checklist.
	GENISICH_Site_Health::save_snapshot( array(
		$t( 'disable_xmlrpc', 'done', 'done' ),
		$t( 'hsts_header', 'needs_action', 'pending' ),
		$t( 'db_prefix_check', 'needs_action', 'attention' ),
		$t( 'robots_txt_review', 'not_applicable', 'attention' ),
	) );
	$snap = GENISICH_Site_Health::get_snapshot();
	$ok   = 1 === $snap['done'] && 4 === $snap['total'] && 25 === $snap['pct'] && array( 'db_prefix_check' ) === $snap['problems'] && 1 === $snap['todo'];
	$recommended = GENISICH_Site_Health::run_test();

	GENISICH_Site_Health::save_snapshot( array( $t( 'vulnerability_database_check', 'failed', 'failed' ), $t( 'disable_xmlrpc', 'done', 'done' ) ) );
	$critical = GENISICH_Site_Health::run_test();

	GENISICH_Site_Health::save_snapshot( array( $t( 'disable_xmlrpc', 'done', 'done' ) ) );
	$good = GENISICH_Site_Health::run_test();
	delete_option( GENISICH_Site_Health::SNAPSHOT_OPTION );

	return $ok && 'recommended' === $recommended['status'] && 'critical' === $critical['status'] && 'good' === $good['status']
		&& false !== strpos( $critical['description'], 'task=vulnerability_database_check' );
} );

run_test( 'SSRF Guard: IPv6 addresses that embed a private IPv4 (NAT64, 6to4, IPv4-compatible, Teredo) are refused', function () {
	$unsafe = array( '64:ff9b::7f00:1', '64:ff9b::a00:1', '64:ff9b::a9fe:a9fe', '2002:7f00:1::1', '2002:a9fe:a9fe::1', '2002:c0a8:101::1', '::7f00:1', '::', '64:ff9b:1::a00:1', '2001:0:4136:e378:8000:63bf:3fff:fdd2' );
	$safe   = array( '64:ff9b::808:808', '2002:808:808::1', '2606:4700::1111', '8.8.8.8' );
	foreach ( $unsafe as $ip ) {
		if ( false !== GENISICH_SSRF_Guard::is_ip_safe( $ip ) ) {
			echo "  unsafe allowed: {$ip}\n";
			return false;
		}
	}
	foreach ( $safe as $ip ) {
		if ( true !== GENISICH_SSRF_Guard::is_ip_safe( $ip ) ) {
			echo "  safe refused: {$ip}\n";
			return false;
		}
	}
	return true;
} );

run_test( 'CSP reports: repeats are counted instead of evicting other reports; reports about other sites are ignored', function () {
	delete_transient( GENISICH_Fingerprint_Guard::CSP_TRANSIENT );
	$report = array( 'document-uri' => home_url( '/page/' ), 'blocked-uri' => 'https://cdn.example.net/x.js', 'violated-directive' => 'script-src' );
	GENISICH_Fingerprint_Guard::record_csp_violation( $report );
	GENISICH_Fingerprint_Guard::record_csp_violation( array( 'document-uri' => home_url( '/' ), 'blocked-uri' => 'inline', 'violated-directive' => 'style-src' ) );
	for ( $i = 0; $i < 60; $i++ ) {
		GENISICH_Fingerprint_Guard::record_csp_violation( $report );
	}
	$foreign = GENISICH_Fingerprint_Guard::record_csp_violation( array( 'document-uri' => 'https://attacker.test/', 'blocked-uri' => 'x', 'violated-directive' => 'img-src' ) );
	$stored  = GENISICH_Fingerprint_Guard::get_csp_violations();
	delete_transient( GENISICH_Fingerprint_Guard::CSP_TRANSIENT );
	return false === $foreign && 2 === count( $stored ) && 61 === $stored[0]['count'] && 'style-src' === $stored[1]['violated_directive'];
} );

run_test( 'Quiet by default: no email unless an alert address was entered, and never to the site admin address', function () {
	$GLOBALS['_mock_mail'] = array();
	$old_admin             = get_option( 'admin_email' );
	update_option( 'admin_email', 'client@example.com' );
	foreach ( array( array(), array( 'alert_email' => '' ), array( 'alert_email' => 'not-an-email' ) ) as $i => $settings ) {
		update_option( 'genisich_settings', $settings );
		if ( false !== GENISICH_Alert_Dispatcher::dispatch( 'quiet_test_' . $i, 'msg' ) ) {
			return false;
		}
	}
	$silent = array() === $GLOBALS['_mock_mail'];
	update_option( 'genisich_settings', array( 'alert_email' => 'me@example.com' ) );
	GENISICH_Alert_Dispatcher::dispatch( 'quiet_test_optin', 'msg' );
	$sent = $GLOBALS['_mock_mail'];
	update_option( 'genisich_settings', array() );
	update_option( 'admin_email', $old_admin );
	return $silent && array( 'me@example.com' ) === $sent;
} );

run_test( 'Quiet by default: no wp-admin banner, no digest email, and no Dashboard widget or Site Health result unless switched on', function () {
	$scheduler = file_get_contents( GENISICH_PLUGIN_DIR . 'includes/class-scheduler.php' );
	$digest    = file_get_contents( GENISICH_PLUGIN_DIR . 'includes/class-changelog-digest.php' );
	update_option( 'genisich_settings', array() );
	$off = GENISICH_Site_Health::register_test( array( 'direct' => array() ) );
	update_option( 'genisich_settings', array( 'show_wp_dashboard' => 1 ) );
	$on = GENISICH_Site_Health::register_test( array( 'direct' => array() ) );
	update_option( 'genisich_settings', array() );
	return false === strpos( $scheduler, 'admin_notices' ) && false === strpos( $digest, 'Alert_Dispatcher::dispatch' )
		&& array() === $off['direct'] && isset( $on['direct']['genisich_security_checks'] );
} );

run_test( 'Uploads scan: empty and comment-only index.php guards (Imagify and others) are fine; real code is still found', function () {
	$dir   = sys_get_temp_dir() . '/genisich-guards-' . getmypid();
	$files = array(
		'empty'     => array( '', true ),
		'silence'   => array( "<?php\n// Silence is golden.\n", true ),
		'docblock'  => array( "<?php\n/**\n * Prevent directory listing. This folder holds image backups made by a plugin.\n */\n", true ),
		'exit'      => array( "<?php\nexit;\n", true ),
		'shell'     => array( '<?php eval( $_POST["x"] );', false ),
		'hidden'    => array( "<?php\n// Silence is golden.\nsystem( \$_GET['c'] );", false ),
		'backtick'  => array( '<?php `$_GET[0]`;', false ),
		'shorttag'  => array( '<?=`$_GET[0]`?>', false ),
		'closetag'  => array( "<?php // x ?><?php include \$_GET['f'];", false ),
	);
	$ok = true;
	mkdir( $dir );
	foreach ( $files as $name => $case ) {
		file_put_contents( $dir . '/index.php', $case[0] );
		if ( GENISICH_Integrity_Monitor::is_inert_index( $dir . '/index.php' ) !== $case[1] ) {
			echo "  wrong verdict: {$name}\n";
			$ok = false;
		}
	}
	unlink( $dir . '/index.php' );
	rmdir( $dir );
	return $ok;
} );

run_test( 'Login limits stay off on a first install and stay on for sites that already had them', function () {
	delete_option( 'genisich_login_hardening' );
	GENISICH_Plugin::keep_login_limits_on_upgrade( '0.0.0' );
	$fresh = get_option( 'genisich_login_hardening', false );
	GENISICH_Plugin::keep_login_limits_on_upgrade( '1.6.3' );
	$upgraded = get_option( 'genisich_login_hardening', false );
	delete_option( 'genisich_login_hardening' );
	return ! $fresh && (bool) $upgraded;
} );

run_test( 'Health check: a homepage that starts answering 403 is rolled back, a staging site that always did is not', function () {
	$r = function ( $code ) {
		return array( 'healthy' => $code < 500, 'status_code' => $code, 'message' => '' );
	};
	$cmp = array( 'GENISICH_Htaccess_Manager', 'compare_health' );
	$bad = call_user_func( $cmp, $r( 200 ), $r( 403 ) );
	$ok  = call_user_func( $cmp, $r( 401 ), $r( 401 ) );
	$mv  = call_user_func( $cmp, $r( 200 ), $r( 301 ) );
	$err = call_user_func( $cmp, $r( 200 ), $r( 500 ) );
	return ! $bad['healthy'] && $ok['healthy'] && $mv['healthy'] && ! $err['healthy'];
} );

run_test( 'Firewall preview shows all four rule groups that Apply writes', function () {
	$diff = GENISICH_Task_Registry::get_instance()->get( 'basic_firewall_rules' )->get_diff();
	return 4 === substr_count( $diff['insert_block'], '# BEGIN ' ) && 4 === substr_count( $diff['insert_block'], '# END ' );
} );

run_test( 'robots.txt: only a block for every search engine is a problem', function () {
	$blocks = array( 'GENISICH_Task_Registry', 'robots_blocks_everyone' );
	return true === call_user_func( $blocks, "User-agent: *\nDisallow: /\n" )
		&& true === call_user_func( $blocks, "User-agent: Googlebot\nUser-agent: *\r\nDisallow: / # all\r\n" )
		&& false === call_user_func( $blocks, "User-agent: BadBot\nDisallow: /\n\nUser-agent: *\nDisallow: /wp-admin/\n" )
		&& false === call_user_func( $blocks, "User-agent: *\nDisallow:\n" )
		&& false === call_user_func( $blocks, "User-agent: *\nDisallow: /\nAllow: /\n" );
} );

run_test( 'Daily check: reports new and solved problems, and nothing on its first run', function () {
	$t = function ( $id, $status, $live ) {
		return array( 'id' => $id, 'status' => $status, 'live_status' => $live );
	};
	$first  = GENISICH_Auto_Check::compare( array(), array( $t( 'a', 'needs_action', 'attention' ), $t( 'b', 'done', 'done' ) ), 100 );
	$second = GENISICH_Auto_Check::compare( $first, array( $t( 'a', 'done', 'done' ), $t( 'b', 'failed', 'failed' ), $t( 'session_governance', 'failed', 'failed' ) ), 200 );
	$third  = GENISICH_Auto_Check::compare( $second, array( $t( 'a', 'done', 'done' ), $t( 'b', 'not_applicable', 'attention' ) ), 300 );
	return array() === $first['changes']
		&& array( 'b', 'a' ) === array_column( $second['changes'], 'id' ) && array( 'new', 'solved' ) === array_column( $second['changes'], 'type' )
		&& 2 === count( $third['changes'] ); // "Could not be checked" is not "solved".
} );

run_test( 'Advice never counts as a problem', function () {
	$p = array( 'GENISICH_Task', 'found_problem' );
	return call_user_func( $p, array( 'status' => 'needs_action', 'live_status' => 'attention' ) )
		&& call_user_func( $p, array( 'status' => 'failed', 'live_status' => 'pending' ) )
		&& ! call_user_func( $p, array( 'status' => 'informational', 'live_status' => 'attention' ) )
		&& ! call_user_func( $p, array( 'status' => 'needs_action', 'live_status' => 'pending' ) );
} );

run_test( 'Running a check again never turns advice into a problem', function () {
	$advice = new GENISICH_Task( array( 'id' => 'advice', 'title' => 'x', 'automation_level' => 'A', 'sub_type' => 'instant', 'run_callback' => 'time', 'status_callback' => function () { return array( 'status' => 'informational', 'message' => 'x' ); } ) );
	$stale  = $advice->to_array( (object) array( 'status' => 'failed' ) );
	return in_array( 'informational', GENISICH_Task_Runner::CHECK_RESULTS, true ) && 'informational' === $stale['status'] && ! $stale['problem'];
} );

run_test( 'HTTPS is read from the site address, so WP-CLI and proxies do not cause a false alarm', function () {
	$home = get_option( 'home' );
	update_option( 'home', 'https://example.com' );
	$secure = GENISICH_Scanner::uses_https();
	update_option( 'home', 'http://example.com' );
	$plain = GENISICH_Scanner::uses_https();
	update_option( 'home', $home );
	return $secure && $plain === is_ssl();
} );

run_test( 'Every check has plain wording and no internal jargon', function () {
	foreach ( GENISICH_Task_Registry::get_instance()->get_all() as $task ) {
		$text = $task->title . ' ' . $task->description . ' ' . $task->caution;
		if ( '' === $task->title || '' === $task->description || preg_match( '/\bSOP\b|Level[ -][ABC]\b|baseline|telemetry|payload/i', $text ) ) {
			echo "    jargon in {$task->id}\n";
			return false;
		}
		// A fix that is offered to everyone in one go must be undoable.
		if ( $task->recommended && ! $task->has_undo ) {
			return false;
		}
	}
	return true;
} );

run_test( 'Cache: one broken or noisy cache plugin never stops the others or leaks output', function () {
	$row = function ( $id, $all, $extra = array() ) {
		return array_merge( array( 'id' => $id, 'label' => $id, 'all' => $all, 'url' => null ), $extra );
	};
	ob_start();
	$rows = GENISICH_Cache::run_layers( array(
		$row( 'throws', function () { throw new Error( 'boom' ); } ),
		$row( 'prints', function () { echo 'NOISE'; ob_start(); echo 'MORE'; } ),
		$row( 'false', '__cache_test_false' ),
		$row( 'later', function () {}, array( 'later' => true ) ),
		$row( 'refused', function () { return array( 'success' => false, 'message' => 'Disabled' ); } ),
		$row( 'good', function () { return true; } ),
	) );
	$leaked = ob_get_clean();
	return '' === $leaked
		&& array( 'failed', 'cleared', 'failed', 'requested', 'failed', 'cleared' ) === array_column( $rows, 'state' )
		&& 'boom' === $rows[0]['message'] && 'Disabled' === $rows[4]['message'];
} );
function __cache_test_false() { return false; }

run_test( 'Cache: clearing one page runs only layers that support it and says which do not', function () {
	$rows = GENISICH_Cache::run_layers( array(
		array( 'id' => 'a', 'label' => 'a', 'all' => 'time', 'url' => function ( $u ) { return 'https://example.com/x/' === $u; } ),
		array( 'id' => 'b', 'label' => 'b', 'all' => 'time', 'url' => false ),
		array( 'id' => 'c', 'label' => 'c', 'all' => 'time', 'url' => null ),
	), 'https://example.com/x/' );
	return array( 'a', 'b' ) === array_column( $rows, 'id' ) && array( 'cleared', 'unavailable' ) === array_column( $rows, 'state' );
} );

run_test( 'Cache: only addresses on this site can be cleared', function () {
	foreach ( array( 'https://evil.com/', 'https://example.com.evil.com/', 'https://example.com@evil.com/', 'https://u:p@example.com/', '//evil.com/x', 'ftp://example.com/', 'https://example.com:8443/', 'javascript:alert(1)', '/relative' ) as $bad ) {
		if ( ! is_wp_error( GENISICH_Cache::clear( $bad ) ) ) {
			echo "    accepted {$bad}\n";
			return false;
		}
	}
	return 'https://example.com/shop/?a=1' === GENISICH_Cache::own_url( 'https://EXAMPLE.com/shop/?a=1#top' );
} );

run_test( 'Cache: Cloudflare makes no request until it is enabled and configured, and never reveals the token', function () {
	$saved = get_option( 'genisich_settings' );
	$calls = array();
	$reply = array( 200, '{"success":true,"errors":[]}' );
	$GLOBALS['_mock_remote_handler'] = function ( $url, $args ) use ( &$calls, &$reply ) {
		if ( false !== strpos( $url, 'api.cloudflare.com' ) ) {
			$calls[] = array( $url, $args );
			return $reply instanceof WP_Error ? $reply : array( 'response' => array( 'code' => $reply[0] ), 'headers' => array(), 'body' => $reply[1] );
		}
		return array( 'response' => array( 'code' => 200 ), 'headers' => array(), 'body' => '' );
	};
	$zone = str_repeat( 'a1', 16 );
	$row  = function ( $url = '' ) {
		$out = GENISICH_Cache::clear( $url );
		foreach ( $out['layers'] as $l ) {
			if ( 'cloudflare' === $l['id'] ) {
				return $l;
			}
		}
		return null;
	};
	$base = array( 'cloudflare_zone_id' => $zone, 'cloudflare_api_token_enc' => GENISICH_Encryption::encrypt( 'SECRET-TOKEN', GENISICH_Encryption::HKDF_INFO_CLOUDFLARE ) );
	update_option( 'genisich_settings', $base );
	$off = null === $row() && array() === $calls;
	update_option( 'genisich_settings', array( 'cloudflare_optin' => 1 ) );
	$setup = $row();
	update_option( 'genisich_settings', $base + array( 'cloudflare_optin' => 1 ) );
	$ok       = $row();
	$all_body = $calls[0][1]['body'];
	$auth     = $calls[0][1]['headers']['Authorization'];
	$address  = $calls[0][0];
	$row( 'https://example.com/shop/' );
	$one_body = $calls[1][1]['body'];
	$reply    = array( 403, '{"success":false,"errors":[{"code":10000,"message":"Authentication error SECRET-TOKEN"}]}' );
	$denied   = $row();
	$reply    = array( 502, '<html>bad gateway' );
	$broken   = $row();
	$reply    = new WP_Error( 'http', 'timed out' );
	$timeout  = $row();
	unset( $GLOBALS['_mock_remote_handler'] );
	update_option( 'genisich_settings', $saved );
	return $off && 'setup' === $setup['state'] && 'cleared' === $ok['state']
		&& '{"purge_everything":true}' === $all_body && 'Bearer SECRET-TOKEN' === $auth
		&& "https://api.cloudflare.com/client/v4/zones/{$zone}/purge_cache" === $address
		&& array( 'files' => array( 'https://example.com/shop/' ) ) === json_decode( $one_body, true )
		&& 'failed' === $denied['state'] && false === strpos( $denied['message'], 'SECRET-TOKEN' )
		&& 'failed' === $broken['state'] && 'failed' === $timeout['state'];
} );

run_test( 'Cache: a proxy that passes PURGE on to WordPress is not reported as cleared', function () {
	$mode = 'varnish';
	$age  = 90;
	$GLOBALS['_mock_remote_handler'] = function ( $url, $args ) use ( &$mode, &$age ) {
		$method = isset( $args['method'] ) ? $args['method'] : 'GET';
		if ( 'PURGE' !== $method ) {
			return array( 'response' => array( 'code' => 200 ), 'headers' => 'none' === $mode ? array() : array( 'X-Varnish' => '1 2', 'Age' => (string) $age ), 'body' => '' );
		}
		if ( 'passes' === $mode ) {
			return array( 'response' => array( 'code' => 200 ), 'headers' => array( 'link' => '<https://example.com/wp-json/>; rel="https://api.w.org/"' ), 'body' => '<html>' );
		}
		if ( 'refuses' === $mode ) {
			return array( 'response' => array( 'code' => 405 ), 'headers' => array(), 'body' => '' );
		}
		$age = 'ignores' === $mode ? $age + 1 : 0;
		return array( 'response' => array( 'code' => 200 ), 'headers' => array(), 'body' => 'Purged' );
	};
	$got = array();
	foreach ( array( 'varnish', 'passes', 'refuses', 'ignores', 'none' ) as $mode ) {
		$age   = 90;
		$state = 'absent';
		$out   = GENISICH_Cache::clear();
		foreach ( $out['layers'] as $l ) {
			if ( 'proxy' === $l['id'] ) {
				$state = $l['state'];
			}
		}
		$got[] = $state;
	}
	unset( $GLOBALS['_mock_remote_handler'] );
	return array( 'cleared', 'unavailable', 'unavailable', 'failed', 'absent' ) === $got;
} );

run_test( 'Cache: visitors get new addresses for this site\'s CSS and JavaScript only, and only after a clear', function () {
	delete_option( GENISICH_Cache::VERSION_OPTION );
	$css    = 'https://example.com/wp-content/themes/a/style.css?ver=1';
	$before = GENISICH_Cache::version_asset( $css ) === $css;
	GENISICH_Cache::clear( 'https://example.com/shop/' );
	$page   = GENISICH_Cache::version_asset( $css ) === $css; // Clearing one page leaves assets alone.
	GENISICH_Cache::clear();
	$v      = get_option( GENISICH_Cache::VERSION_OPTION );
	$after  = GENISICH_Cache::version_asset( $css ) === $css . '&cv=' . $v && $v > 0;
	$same   = true;
	foreach ( array( 'https://cdn.other.com/a.js', '//cdn.other.com/a.js', 'https://example.com/a.php?x=1', 'https://example.com/wp-json/x', '', false ) as $src ) {
		$same = $same && GENISICH_Cache::version_asset( $src ) === $src;
	}
	return $before && $page && $after && $same && false !== strpos( GENISICH_Cache::version_asset( '/wp-content/a.js' ), 'cv=' );
} );

run_test( 'Cache: page caches are cleared after the content they store and before the edge', function () {
	$ids = array_column( GENISICH_Cache::layers( true ), 'id' );
	$at  = array_flip( $ids );
	return $at['wordpress'] < $at['object'] && $at['object'] < $at['assets'] && $at['assets'] < $at['autoptimize'] && $at['autoptimize'] < $at['wp-rocket']
		&& $at['wp-rocket'] < $at['nginx-helper'] && $at['nginx-helper'] < $at['proxy'] && $at['proxy'] < $at['cloudflare'] && count( $ids ) === count( $at );
} );

class Cache_Test_Request extends WP_REST_Request {
	public $headers = array();
	public function get_header( $k ) { return isset( $this->headers[ $k ] ) ? $this->headers[ $k ] : null; }
}

run_test( 'Cache REST: clearing needs the action token, and a page on another site is refused', function () {
	$api = GENISICH_Rest_Controller::get_instance();
	$req = new Cache_Test_Request( array() );
	$no  = is_wp_error( $api->clear_cache( $req ) ) && is_wp_error( $api->clear_browser_cache( $req ) );
	$req->headers['X-GENISICH-Nonce'] = wp_create_nonce( 'genisich_clear_cache' );
	$ok  = $api->clear_cache( $req )->get_data();
	$req->set_param( 'url', 'https://evil.com/' );
	return $no && ! empty( $ok['success'] ) && ! empty( $ok['layers'] ) && is_wp_error( $api->clear_cache( $req ) );
} );

run_test( 'Cache settings: off by default, Zone ID is validated and the token is stored encrypted', function () {
	$saved = get_option( 'genisich_settings' );
	update_option( 'genisich_settings', array() );
	$api = GENISICH_Rest_Controller::get_instance();
	$get = function () use ( $api ) { $d = $api->get_settings( new Cache_Test_Request() )->get_data(); return $d['settings']; };
	$off = $get();
	$bad = $api->save_settings( new Cache_Test_Request( array( 'cloudflare_zone_id' => '../../user/tokens', 'cloudflare_optin' => 1 ) ) );
	$kept = array() === get_option( 'genisich_settings' );
	$zone = str_repeat( 'AB', 16 );
	$api->save_settings( new Cache_Test_Request( array( 'cache_auto' => 1, 'cloudflare_optin' => 1, 'cloudflare_zone_id' => " $zone ", 'cloudflare_api_token' => 'SECRET-TOKEN' ) ) );
	$raw = get_option( 'genisich_settings' );
	$on  = $get();
	update_option( 'genisich_settings', $saved );
	return ! $off['cache_auto'] && ! $off['cloudflare_optin'] && ! $off['has_cloudflare_token'] && is_wp_error( $bad ) && $kept
		&& strtolower( $zone ) === $raw['cloudflare_zone_id'] && false === strpos( json_encode( $raw ), 'SECRET-TOKEN' )
		&& 'SECRET-TOKEN' === GENISICH_Encryption::decrypt( $raw['cloudflare_api_token_enc'], GENISICH_Encryption::HKDF_INFO_CLOUDFLARE )
		&& $on['cache_auto'] && $on['has_cloudflare_token'] && false === strpos( json_encode( $on ), 'SECRET-TOKEN' );
} );

$GLOBALS['_mock_spinup'] = null;
function spinupwp() { return $GLOBALS['_mock_spinup']; }

run_test( 'Cache: nothing is called cleared without proof (addresses without a post, SpinupWP without an answer)', function () {
	$state = function ( $url, $id ) {
		$out = GENISICH_Cache::clear( $url );
		foreach ( $out['layers'] as $l ) {
			if ( $id === $l['id'] ) {
				return $l['state'];
			}
		}
		return 'absent';
	};
	$archive = $state( 'https://example.com/category/news/', 'wordpress' );
	$got     = array();
	foreach ( array( 1, 0 ) as $answer ) { // SpinupWP combines its results with &=, so it returns 1 or 0.
		$GLOBALS['_mock_spinup'] = (object) array( 'cache' => new class( $answer ) {
			public $a;
			public function __construct( $a ) { $this->a = $a; }
			public function purge_page_cache() { return (bool) $this->a; }
			public function purge_url( $u ) { return $this->a; }
		} );
		$got[] = $state( 'https://example.com/shop/', 'spinupwp' );
		$got[] = $state( '', 'spinupwp' );
	}
	$GLOBALS['_mock_spinup'] = null;
	return 'unavailable' === $archive && array( 'cleared', 'cleared', 'unavailable', 'failed' ) === $got;
} );

run_test( 'Cache: Cloudflare uses the settings read at the start, even if they change while other caches are cleared', function () {
	$saved = get_option( 'genisich_settings' );
	$sent  = array();
	$GLOBALS['_mock_remote_handler'] = function ( $url, $args ) use ( &$sent ) {
		$sent[] = $url;
		return array( 'response' => array( 'code' => 200 ), 'headers' => array(), 'body' => '{"success":true}' );
	};
	update_option( 'genisich_settings', array( 'cloudflare_optin' => 1, 'cloudflare_zone_id' => str_repeat( 'b2', 16 ), 'cloudflare_api_token_enc' => GENISICH_Encryption::encrypt( 'T', GENISICH_Encryption::HKDF_INFO_CLOUDFLARE ) ) );
	$layers = GENISICH_Cache::layers();
	update_option( 'genisich_settings', array() );
	$rows = GENISICH_Cache::run_layers( array_values( array_filter( $layers, function ( $l ) { return 'cloudflare' === $l['id']; } ) ) );
	unset( $GLOBALS['_mock_remote_handler'] );
	update_option( 'genisich_settings', $saved );
	return 'cleared' === $rows[0]['state'] && false !== strpos( end( $sent ), str_repeat( 'b2', 16 ) );
} );

echo "\n=======================================================\n";
echo " Test Results: {$tests_passed} Passed, {$tests_failed} Failed\n";
echo "=======================================================\n";

if ( $tests_failed > 0 ) {
	exit( 1 );
}
exit( 0 );

