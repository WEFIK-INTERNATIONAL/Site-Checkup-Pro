<?php
/**
 * WordPress Mock Bootstrap for GeniousSonu Site Checkup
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
if ( ! function_exists( 'is_email' ) ) { function is_email( $e ) { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); } }
if ( ! function_exists( 'wp_mail' ) ) { function wp_mail( $to, $subj, $body, $headers = '' ) { return true; } }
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
		return $GLOBALS['_mock_current_user_can'] === $c;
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
if ( ! function_exists( 'wp_json_encode' ) ) { function wp_json_encode( $data, $options = 0, $depth = 512 ) { return json_encode( $data, $options, $depth ); } }
if ( ! defined( 'HOUR_IN_SECONDS' ) ) { define( 'HOUR_IN_SECONDS', 3600 ); }
if ( ! defined( 'DAY_IN_SECONDS' ) ) { define( 'DAY_IN_SECONDS', 86400 ); }
if ( ! function_exists( 'get_theme_root' ) ) { function get_theme_root() { return sys_get_temp_dir(); } }
if ( ! function_exists( 'get_locale' ) ) { function get_locale() { return 'en_US'; } }
if ( ! function_exists( 'home_url' ) ) { function home_url( $p = '' ) { return 'https://example.com' . $p; } }
if ( ! function_exists( 'admin_url' ) ) { function admin_url( $p = '' ) { return 'https://example.com/wp-admin/' . $p; } }
if ( ! function_exists( 'wp_login_url' ) ) { function wp_login_url( $redirect = '', $force_reauth = false ) { return 'https://example.com/wp-login.php'; } }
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
		if ( function_exists( 'random_bytes' ) ) {
			return bin2hex( random_bytes( (int) ( $length / 2 ) ) );
		}
		return substr( hash( 'sha256', uniqid( (string) microtime( true ), true ) ), 0, $length );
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
if ( ! function_exists( 'get_bloginfo' ) ) { function get_bloginfo( $show = '' ) { return 'GeniousSonu Site Checkup Test'; } }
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

$GLOBALS['wp_filter'] = array();
if ( ! function_exists( 'add_action' ) ) {
	function add_action( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
		add_filter( $tag, $callback, $priority, $accepted_args );
	}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $tag, $callback, $priority = 10, $accepted_args = 1 ) {
		$GLOBALS['wp_filter'][ $tag ][] = $callback;
	}
}
if ( ! function_exists( 'has_filter' ) ) {
	function has_filter( $tag, $callback = false ) {
		if ( empty( $GLOBALS['wp_filter'][ $tag ] ) ) {
			return false;
		}
		if ( false === $callback ) {
			return true;
		}
		return in_array( $callback, $GLOBALS['wp_filter'][ $tag ], true );
	}
}
if ( ! function_exists( 'remove_filter' ) ) {
	function remove_filter( $tag, $callback, $priority = 10 ) {
		if ( ! empty( $GLOBALS['wp_filter'][ $tag ] ) ) {
			$idx = array_search( $callback, $GLOBALS['wp_filter'][ $tag ], true );
			if ( false !== $idx ) {
				unset( $GLOBALS['wp_filter'][ $tag ][ $idx ] );
				return true;
			}
		}
		return false;
	}
}
if ( ! function_exists( 'do_action' ) ) { function do_action( $tag, ...$args ) {} }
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
		public function __construct( $code = '', $message = '', $data = array() ) {
			$this->code = $code;
			$this->message = $message;
			$this->data = $data;
		}
		public function get_error_message() { return $this->message; }
		public function get_error_code() { return $this->code; }
		public function get_error_data( $code = '' ) { return $this->data; }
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
if ( ! class_exists( 'WP_User' ) ) {
	class WP_User extends Mock_WP_User {}
}
if ( ! class_exists( 'WP_Theme' ) ) {
	class WP_Theme {
		public function get( $header ) { return ''; }
		public function get_stylesheet() { return ''; }
		public function get_template() { return ''; }
		public function parent() { return false; }
		public function exists() { return true; }
	}
}
if ( ! class_exists( 'WP_Screen' ) ) {
	class WP_Screen {
		public $id = '';
		public $base = '';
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
if ( ! class_exists( 'WP_User_Meta_Session_Tokens' ) ) {
	class WP_User_Meta_Session_Tokens {
		/**
		 * User ID.
		 *
		 * @var int
		 */
		protected $user_id;
		public function __construct( $user_id = 0 ) {
			$this->user_id = $user_id;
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

if ( ! class_exists( 'WP_Session_Tokens' ) ) {
	class WP_Session_Tokens {
		private static $sessions = array();
		public static function get_instance( $user_id ) {
			if ( ! isset( self::$sessions[ $user_id ] ) ) {
				self::$sessions[ $user_id ] = new WP_User_Meta_Session_Tokens( $user_id );
			}
			return self::$sessions[ $user_id ];
		}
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
		protected $headers = array();
		protected $body = '';

		public function __construct( $params = array() ) { $this->params = $params; }
		public function get_json_params() { return $this->params; }
		public function get_params() { return $this->params; }
		public function get_param( $k ) { return isset( $this->params[ $k ] ) ? $this->params[ $k ] : null; }
		public function set_param( $k, $v ) { $this->params[ $k ] = $v; }
		public function get_header( $header ) {
			$header = strtolower( $header );
			return isset( $this->headers[ $header ] ) ? $this->headers[ $header ] : null;
		}
		public function get_headers() { return $this->headers; }
		public function set_header( $header, $value ) {
			$this->headers[ strtolower( $header ) ] = $value;
		}
		public function get_body() { return $this->body; }
		public function set_body( $body ) { $this->body = $body; }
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
require_once ABSPATH . 'includes/class-hosting-panel-bridge.php';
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
require_once ABSPATH . 'includes/class-staging-protection.php';
require_once ABSPATH . 'includes/class-plugin.php';
require_once ABSPATH . 'admin/class-admin-menu.php';

