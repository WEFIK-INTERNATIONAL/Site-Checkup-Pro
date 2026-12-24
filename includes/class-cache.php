<?php
/**
 * Cache clearing.
 *
 * Clears every cache in front of the site through the published interface of whoever owns it: WordPress, PHP, the
 * installed cache plugin, the host, a reverse proxy and Cloudflare. Site Checkup adds no cache of its own, deletes
 * no folder by path and never edits .htaccess here.
 *
 * @package Site_Checkup
 * @author  SK Sahinur Islam
 * @link    https://wordpress.org/plugins/genioussonu-site-checkup/
 * @since   1.8.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class GENISICH_Cache
 */
class GENISICH_Cache {

	/** Time of the last full clear, added to this site's CSS and JavaScript addresses. */
	const VERSION_OPTION = 'genisich_asset_version';

	/** One-off event used by automatic clearing. */
	const AUTO_HOOK = 'genisich_auto_clear_cache';

	/** Response headers that show a cache in front of PHP. */
	const PROXY_HEADERS = array( 'x-varnish', 'x-proxy-cache', 'x-fastcgi-cache', 'x-nginx-cache', 'x-srcache-fetch-status' );

	/**
	 * Hook up the admin bar, asset addresses and, if enabled, automatic clearing.
	 */
	public static function init() {
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 90 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( self::AUTO_HOOK, array( __CLASS__, 'run_automatic' ) );

		if ( ! is_admin() && get_option( self::VERSION_OPTION ) ) {
			foreach ( array( 'style_loader_src', 'script_loader_src', 'script_module_loader_src' ) as $filter ) {
				add_filter( $filter, array( __CLASS__, 'version_asset' ), 20 );
			}
		}

		if ( ! empty( self::settings()['cache_auto'] ) ) {
			add_action( 'upgrader_process_complete', array( __CLASS__, 'schedule' ), 10, 0 );
			add_action( 'switch_theme', array( __CLASS__, 'schedule' ), 10, 0 );
			add_action( 'activated_plugin', array( __CLASS__, 'plugin_toggled' ) );
			add_action( 'deactivated_plugin', array( __CLASS__, 'plugin_toggled' ) );
		}
	}

	/**
	 * Saved settings.
	 *
	 * @return array
	 */
	private static function settings() {
		$settings = get_option( 'genisich_settings', array() );
		return is_array( $settings ) ? $settings : array();
	}

	/* ------------------------------------------------------------------ Clearing */

	/**
	 * Clear every cache, or one page.
	 *
	 * @param string $url    Address of one page on this site. Empty clears everything.
	 * @param string $source 'manual' or 'automatic', for the activity log.
	 * @return array|WP_Error Rows under 'layers', totals under 'cleared' and 'failed', and a summary in 'message'.
	 */
	public static function clear( $url = '', $source = 'manual' ) {
		if ( '' !== $url ) {
			$url = self::own_url( $url );
			if ( '' === $url ) {
				return new WP_Error( 'invalid_url', __( 'Only pages on this site can be cleared.', 'genioussonu-site-checkup' ), array( 'status' => 400 ) );
			}
		}

		ignore_user_abort( true ); // Closing the tab must not leave half of the layers cleared.
		$rows    = self::run_layers( self::layers(), $url );
		$count   = array_count_values( array_column( $rows, 'state' ) );
		$failed  = isset( $count['failed'] ) ? $count['failed'] : 0;
		$cleared = ( isset( $count['cleared'] ) ? $count['cleared'] : 0 ) + ( isset( $count['requested'] ) ? $count['requested'] : 0 );

		/* translators: %d: number of cache layers */
		$message = sprintf( _n( '%d cache layer cleared.', '%d cache layers cleared.', $cleared, 'genioussonu-site-checkup' ), $cleared );
		if ( $failed ) {
			/* translators: %d: number of cache layers */
			$message .= ' ' . sprintf( _n( '%d failed.', '%d failed.', $failed, 'genioussonu-site-checkup' ), $failed );
		}

		if ( class_exists( 'GENISICH_Audit_Log' ) ) {
			$detail = $message;
			if ( '' !== $url ) {
				$detail .= ' ' . $url;
			} elseif ( 'automatic' === $source ) {
				$detail .= ' ' . __( 'Automatic, after an update or a plugin or theme change.', 'genioussonu-site-checkup' );
			}
			foreach ( $rows as $row ) {
				if ( 'failed' === $row['state'] ) {
					$detail .= ' ' . $row['label'] . ': ' . $row['message'];
				}
			}
			GENISICH_Audit_Log::log( 'cache', 'cache_cleared', null, null, $failed ? 'failed' : 'success', $detail );
		}

		return array(
			'layers'  => $rows,
			'cleared' => $cleared,
			'failed'  => $failed,
			'message' => $message,
		);
	}

	/**
	 * Caches found on this site, without clearing anything.
	 *
	 * @return array[]
	 */
	public static function detected() {
		$rows = array();
		foreach ( self::layers() as $layer ) {
			$rows[] = array(
				'id'      => $layer['id'],
				'label'   => $layer['label'],
				'state'   => isset( $layer['setup'] ) ? 'setup' : 'present',
				'message' => isset( $layer['setup'] ) ? $layer['setup'] : '',
			);
		}
		return $rows;
	}

	/**
	 * Run layers in order. Each one is isolated: an exception, a false result or stray output in one never
	 * affects the next.
	 *
	 * @param array[] $layers Layers.
	 * @param string  $url    One page, or empty for everything.
	 * @return array[] Rows with id, label, state and message.
	 */
	public static function run_layers( array $layers, $url = '' ) {
		$rows = array();
		foreach ( $layers as $layer ) {
			$run = '' === $url ? $layer['all'] : $layer['url'];
			if ( null === $run ) {
				continue; // Has nothing to do with a single page.
			}
			$state   = 'cleared';
			$message = '';
			if ( isset( $layer['setup'] ) ) {
				$state   = 'setup';
				$message = $layer['setup'];
			} elseif ( false === $run ) {
				$state   = 'unavailable';
				$message = __( 'Clearing a single page is not supported. Clear all caches instead.', 'genioussonu-site-checkup' );
			} else {
				ob_start();
				$level = ob_get_level();
				try {
					$result = '' === $url ? call_user_func( $run ) : call_user_func( $run, $url );
				} catch ( \Throwable $e ) {
					$result = new WP_Error( 'exception', $e->getMessage() );
				}
				while ( ob_get_level() >= $level && ob_end_clean() ) {
					continue;
				}

				if ( is_wp_error( $result ) ) {
					$state   = 'failed';
					$message = $result->get_error_message();
				} elseif ( is_array( $result ) && isset( $result['state'] ) ) {
					$state   = $result['state'];
					$message = isset( $result['message'] ) ? $result['message'] : '';
				} elseif ( false === $result || ( is_array( $result ) && isset( $result['success'] ) && ! $result['success'] ) ) {
					$state   = 'failed';
					$message = is_array( $result ) && ! empty( $result['message'] ) ? $result['message'] : __( 'The cache provider reported an error.', 'genioussonu-site-checkup' );
				} elseif ( ! empty( $layer['later'] ) ) {
					$state = 'requested';
				}
			}
			$rows[] = array(
				'id'      => $layer['id'],
				'label'   => $layer['label'],
				'state'   => $state,
				'message' => wp_strip_all_tags( (string) $message ),
			);
		}
		return $rows;
	}

	/**
	 * Check that an address belongs to this site and return a clean copy.
	 *
	 * @param string $url Address.
	 * @return string Clean address, or an empty string.
	 */
	public static function own_url( $url ) {
		$url  = trim( (string) $url );
		$part = wp_parse_url( $url );
		$home = wp_parse_url( home_url( '/' ) );
		if ( ! is_array( $part ) || ! is_array( $home ) || empty( $part['host'] ) || empty( $part['scheme'] ) || isset( $part['user'] ) || isset( $part['pass'] ) ) {
			return '';
		}
		$port = function ( $p ) {
			return isset( $p['port'] ) ? (int) $p['port'] : 0;
		};
		if ( ! in_array( strtolower( $part['scheme'] ), array( 'http', 'https' ), true ) || strtolower( $part['host'] ) !== strtolower( $home['host'] ) || $port( $part ) !== $port( $home ) ) {
			return '';
		}
		// Rebuilt with the site's own scheme and host, so every provider looks up the address it stored.
		return esc_url_raw(
			$home['scheme'] . '://' . $home['host'] . ( $port( $home ) ? ':' . $port( $home ) : '' )
			. ( isset( $part['path'] ) ? $part['path'] : '/' ) . ( isset( $part['query'] ) ? '?' . $part['query'] : '' )
		);
	}

	/* -------------------------------------------------------------------- Layers */

	/**
	 * Cache layers from the origin to the edge. The order matters: a page rebuilt while this runs must not be able
	 * to put older content back into a layer that was already cleared.
	 *
	 * Each layer has an id, a label, 'all' (clears everything) and 'url' (clears one page; null when the layer
	 * holds no pages, false when its owner cannot clear a single one). 'later' marks owners that apply the
	 * request afterwards. 'setup' replaces clearing with what the administrator has to do first.
	 *
	 * @param bool $every Include layers that are not present. Used by tests.
	 * @return array[]
	 */
	public static function layers( $every = false ) {
		$layers = array_merge( self::core_layers(), self::plugin_layers(), self::server_layers() );
		$found  = array();
		$hosted = false;
		foreach ( $layers as $layer ) {
			if ( $every || $layer['on'] ) {
				$found[] = $layer;
				$hosted  = $hosted || ( ! empty( $layer['proxy'] ) && $layer['on'] );
			}
		}
		// When the host or its plugin clears its own proxy, asking that proxy again would only add a false failure.
		$proxy = $hosted ? null : self::proxy_layer();
		if ( $proxy || $every ) {
			$found[] = $proxy ? $proxy : array( 'id' => 'proxy' );
		}
		$cloudflare = self::cloudflare_layer();
		if ( $cloudflare || $every ) {
			$found[] = $cloudflare ? $cloudflare : array( 'id' => 'cloudflare' );
		}
		return $found;
	}

	/**
	 * WordPress and PHP.
	 *
	 * @return array[]
	 */
	private static function core_layers() {
		$external = function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache();
		$object   = isset( $GLOBALS['wp_object_cache'] ) ? $GLOBALS['wp_object_cache'] : null;
		$engine   = is_object( $object ) ? ( method_exists( $object, 'redis_status' ) ? 'Redis' : ( method_exists( $object, 'get_mc' ) ? 'Memcached' : '' ) ) : '';

		return array(
			array(
				'id'    => 'wordpress',
				'label' => __( 'WordPress cache', 'genioussonu-site-checkup' ),
				'on'    => true,
				'all'   => array( __CLASS__, 'clear_wordpress' ),
				'url'   => function ( $url ) {
					$id = url_to_postid( $url );
					if ( ! $id ) { // Archives and the blog page are not stored as one item.
						return self::whole_site_only();
					}
					clean_post_cache( $id );
				},
			),
			array(
				'id'    => 'object',
				/* translators: %s: Redis or Memcached */
				'label' => $engine ? sprintf( __( 'Object cache (%s)', 'genioussonu-site-checkup' ), $engine ) : __( 'Object cache', 'genioussonu-site-checkup' ),
				'on'    => $external,
				'all'   => 'wp_cache_flush',
				'url'   => null,
			),
			array(
				'id'    => 'opcache',
				'label' => 'OPcache',
				'on'    => function_exists( 'opcache_get_status' ) && function_exists( 'opcache_invalidate' ) && filter_var( ini_get( 'opcache.enable' ), FILTER_VALIDATE_BOOLEAN ),
				'all'   => array( __CLASS__, 'clear_opcache' ),
				'url'   => null,
			),
			array(
				'id'    => 'assets',
				'label' => __( 'Visitor CSS and JavaScript', 'genioussonu-site-checkup' ),
				'on'    => true,
				'all'   => function () {
					update_option( self::VERSION_OPTION, time() );
					return array(
						'state'   => 'cleared',
						'message' => __( 'Reloaded by visitors on their next page view.', 'genioussonu-site-checkup' ),
					);
				},
				'url'   => null,
			),
		);
	}

	/**
	 * Result for an address that its cache can only clear together with everything else.
	 *
	 * @return array
	 */
	private static function whole_site_only() {
		return array(
			'state'   => 'unavailable',
			'message' => __( 'This address cannot be cleared on its own. Clear all caches instead.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Cache plugins, generated files first. Calls were checked against each plugin's own source, or its
	 * documentation where the source is not public.
	 *
	 * @return array[]
	 */
	private static function plugin_layers() {
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public hooks of the named plugins.
		return array(
			array(
				'id'    => 'autoptimize',
				'label' => 'Autoptimize',
				'on'    => class_exists( 'autoptimizeCache' ),
				'all'   => function () {
					return autoptimizeCache::clearall();
				},
				'url'   => null,
			),
			array(
				'id'    => 'elementor',
				'label' => 'Elementor',
				'on'    => defined( 'ELEMENTOR_VERSION' ) && class_exists( '\Elementor\Plugin' ),
				'all'   => function () {
					\Elementor\Plugin::instance()->files_manager->clear_cache();
				},
				'url'   => null,
			),
			array(
				'id'    => 'wp-rocket',
				'label' => 'WP Rocket',
				'on'    => function_exists( 'rocket_clean_domain' ) && function_exists( 'rocket_clean_files' ),
				'all'   => function () {
					if ( function_exists( 'rocket_clean_minify' ) ) {
						rocket_clean_minify();
					}
					return rocket_clean_domain();
				},
				'url'   => function ( $url ) {
					rocket_clean_files( array( $url ) );
				},
			),
			array(
				'id'    => 'w3-total-cache',
				'label' => 'W3 Total Cache',
				'on'    => function_exists( 'w3tc_flush_all' ) && function_exists( 'w3tc_flush_url' ),
				'all'   => 'w3tc_flush_all',
				'url'   => 'w3tc_flush_url',
			),
			array(
				'id'    => 'wp-super-cache',
				'label' => 'WP Super Cache',
				'on'    => function_exists( 'wp_cache_clear_cache' ) && function_exists( 'prune_super_cache' ),
				'all'   => 'wp_cache_clear_cache',
				'url'   => function_exists( 'wpsc_delete_url_cache' ) ? function ( $url ) {
					return false === strpos( $url, '?' ) ? wpsc_delete_url_cache( $url ) : self::whole_site_only();
				} : false,
			),
			array(
				'id'    => 'litespeed',
				'label' => 'LiteSpeed Cache',
				'on'    => (bool) has_action( 'litespeed_purge_all' ),
				'later' => true,
				'all'   => function () {
					do_action( 'litespeed_purge_all' );
				},
				'url'   => function ( $url ) {
					do_action( 'litespeed_purge_url', $url );
				},
			),
			array(
				'id'    => 'wp-fastest-cache',
				'label' => 'WP Fastest Cache',
				'on'    => function_exists( 'wpfc_clear_all_cache' ),
				'all'   => function () {
					return wpfc_clear_all_cache( true );
				},
				'url'   => function_exists( 'wpfc_clear_cache_by_url' ) ? 'wpfc_clear_cache_by_url' : false,
			),
			array(
				'id'    => 'cache-enabler',
				'label' => 'Cache Enabler',
				'on'    => (bool) has_action( 'cache_enabler_clear_site_cache' ),
				'all'   => function () {
					do_action( 'cache_enabler_clear_site_cache' );
				},
				'url'   => function ( $url ) {
					do_action( 'cache_enabler_clear_page_cache_by_url', $url );
				},
			),
			array(
				'id'    => 'hummingbird',
				'label' => 'Hummingbird',
				'on'    => (bool) has_action( 'wphb_clear_page_cache' ),
				'all'   => function () {
					do_action( 'wphb_clear_page_cache' );
				},
				'url'   => function ( $url ) {
					$id = url_to_postid( $url );
					if ( ! $id ) { // Without a post, Hummingbird would clear the whole site.
						return self::whole_site_only();
					}
					do_action( 'wphb_clear_page_cache', $id );
				},
			),
			array(
				'id'    => 'wp-optimize',
				'label' => 'WP-Optimize',
				'on'    => class_exists( 'WPO_Page_Cache' ) && method_exists( 'WPO_Page_Cache', 'instance' ) && defined( 'WPO_CACHE_FILES_DIR' ),
				'all'   => function () {
					return WPO_Page_Cache::instance()->purge();
				},
				'url'   => function ( $url ) {
					WPO_Page_Cache::delete_cache_by_url( $url );
				},
			),
			array(
				'id'    => 'swift-performance',
				'label' => 'Swift Performance',
				'on'    => class_exists( 'Swift_Performance_Cache' ),
				'all'   => array( 'Swift_Performance_Cache', 'clear_all_cache' ),
				'url'   => array( 'Swift_Performance_Cache', 'clear_permalink_cache' ),
			),
			array(
				'id'    => 'powered-cache',
				'label' => 'Powered Cache',
				'on'    => function_exists( '\PoweredCache\Utils\powered_cache_flush' ) && function_exists( '\PoweredCache\Utils\delete_page_cache' ),
				'all'   => '\PoweredCache\Utils\powered_cache_flush',
				'url'   => function ( $url ) {
					\PoweredCache\Utils\delete_page_cache( $url ); // False only means that the page was not stored.
				},
			),
			array(
				'id'    => 'perfmatters',
				'label' => 'Perfmatters',
				'on'    => class_exists( '\Perfmatters\Cache\Purge' ) && method_exists( '\Perfmatters\Cache\Purge', 'clear' ),
				'all'   => array( '\Perfmatters\Cache\Purge', 'clear' ),
				'url'   => method_exists( '\Perfmatters\Cache\Purge', 'clear_url' ) ? array( '\Perfmatters\Cache\Purge', 'clear_url' ) : false,
			),
			array(
				'id'    => 'nitropack',
				'label' => 'NitroPack',
				'on'    => function_exists( 'nitropack_sdk_purge' ),
				'all'   => function () {
					return nitropack_sdk_purge();
				},
				'url'   => function ( $url ) {
					return nitropack_sdk_purge( $url );
				},
			),
			array(
				'id'    => 'super-page-cache',
				'label' => 'Super Page Cache',
				'on'    => class_exists( '\SPC\Modules\Cache_Controller' ) && method_exists( '\SPC\Modules\Cache_Controller', 'purge_all' ),
				'proxy' => true,
				'all'   => function () {
					$error = '';
					return \SPC\Modules\Cache_Controller::purge_all( false, false, false, $error ) ? true : new WP_Error( 'spc', $error ? $error : __( 'The cache provider reported an error.', 'genioussonu-site-checkup' ) );
				},
				'url'   => function ( $url ) {
					return \SPC\Modules\Cache_Controller::purge_urls( array( $url ), false );
				},
			),
		);
		// phpcs:enable
	}

	/**
	 * Hosts and server caches with their own interface.
	 *
	 * @return array[]
	 */
	private static function server_layers() {
		$kinsta = isset( $GLOBALS['kinsta_cache'] ) && is_object( $GLOBALS['kinsta_cache'] ) && ! empty( $GLOBALS['kinsta_cache']->kinsta_cache_purge ) ? $GLOBALS['kinsta_cache']->kinsta_cache_purge : null;
		$nginx  = isset( $GLOBALS['nginx_purger'] ) && is_object( $GLOBALS['nginx_purger'] ) ? $GLOBALS['nginx_purger'] : null;
		$spinup = function_exists( 'spinupwp' ) && is_object( spinupwp() ) && ! empty( spinupwp()->cache ) ? spinupwp()->cache : null;

		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Public hooks of the named hosts.
		$layers = array(
			array(
				'id'    => 'nginx-helper',
				'label' => 'Nginx Helper',
				'on'    => $nginx && method_exists( $nginx, 'purge_all' ),
				'later' => true,
				'all'   => array( $nginx, 'purge_all' ),
				'url'   => array( $nginx, 'purge_url' ),
			),
			array(
				'id'    => 'spinupwp',
				'label' => 'SpinupWP',
				'on'    => $spinup && method_exists( $spinup, 'purge_page_cache' ),
				'all'   => array( $spinup, 'purge_page_cache' ),
				'url'   => function ( $url ) use ( $spinup ) {
					return $spinup->purge_url( $url ) ? true : array(
						'state'   => 'unavailable',
						'message' => __( 'The server did not confirm that this page was cleared.', 'genioussonu-site-checkup' ),
					);
				},
			),
			array(
				'id'    => 'breeze',
				'label' => 'Breeze',
				'on'    => (bool) has_action( 'breeze_clear_all_cache' ),
				'later' => true,
				'all'   => function () {
					do_action( 'breeze_clear_all_cache' );
				},
				'url'   => false,
			),
			array(
				'id'    => 'siteground',
				'label' => 'SiteGround Speed Optimizer',
				'on'    => function_exists( 'sg_cachepress_purge_everything' ) && function_exists( 'sg_cachepress_purge_cache' ),
				'later' => true,
				'all'   => function () {
					sg_cachepress_purge_everything();
				},
				'url'   => function ( $url ) {
					sg_cachepress_purge_cache( $url );
				},
			),
			array(
				'id'    => 'kinsta',
				'label' => 'Kinsta',
				'on'    => $kinsta && method_exists( $kinsta, 'purge_complete_caches' ),
				'later' => true,
				'all'   => function () use ( $kinsta ) {
					$kinsta->purge_complete_caches();
				},
				'url'   => false,
			),
			array(
				'id'    => 'wp-engine',
				'label' => 'WP Engine',
				'on'    => class_exists( 'WpeCommon' ) && method_exists( 'WpeCommon', 'purge_varnish_cache' ),
				'later' => true,
				'all'   => function () {
					if ( method_exists( 'WpeCommon', 'purge_memcached' ) ) {
						WpeCommon::purge_memcached();
					}
					WpeCommon::purge_varnish_cache();
				},
				'url'   => function ( $url ) {
					$id = url_to_postid( $url );
					if ( ! $id ) { // Without a post, WP Engine would clear the whole site.
						return self::whole_site_only();
					}
					WpeCommon::purge_varnish_cache( $id );
				},
			),
			array(
				'id'    => 'pantheon',
				'label' => 'Pantheon',
				'on'    => function_exists( 'pantheon_wp_clear_edge_all' ) && function_exists( 'pantheon_clear_edge_all' ),
				'later' => true,
				'all'   => 'pantheon_wp_clear_edge_all',
				'url'   => false,
			),
			array(
				'id'    => 'pagely',
				'label' => 'Pagely',
				'on'    => class_exists( 'PagelyCachePurge' ) && method_exists( 'PagelyCachePurge', 'purgeAll' ),
				'later' => true,
				'all'   => function () {
					( new PagelyCachePurge() )->purgeAll();
				},
				'url'   => false,
			),
			array(
				'id'    => 'savvii',
				'label' => 'Savvii',
				'on'    => (bool) has_action( 'warpdrive_domain_flush' ),
				'later' => true,
				'all'   => function () {
					do_action( 'warpdrive_domain_flush' );
				},
				'url'   => false,
			),
			array(
				'id'    => 'wordpress-vip',
				'label' => 'WordPress VIP',
				'on'    => function_exists( 'wpvip_purge_edge_cache_for_site' ),
				'later' => true,
				'all'   => function () {
					return wpvip_purge_edge_cache_for_site();
				},
				'url'   => false,
			),
		);
		// phpcs:enable
		foreach ( $layers as $i => $layer ) {
			$layers[ $i ]['proxy'] = true;
		}
		return $layers;
	}

	/**
	 * Expired transients and the theme's cached patterns and styles. Transients that are still valid are kept:
	 * other plugins use them for work in progress, not only as a cache.
	 */
	public static function clear_wordpress() {
		if ( function_exists( 'delete_expired_transients' ) ) {
			delete_expired_transients( true );
		}
		if ( function_exists( 'wp_get_theme' ) ) {
			$theme = wp_get_theme();
			if ( is_object( $theme ) && method_exists( $theme, 'delete_pattern_cache' ) ) {
				$theme->delete_pattern_cache();
			}
		}
		if ( function_exists( 'wp_clean_theme_json_cache' ) ) {
			wp_clean_theme_json_cache();
		}
	}

	/**
	 * Drop this site's compiled PHP files. A full reset would also slow down other sites that share the server's
	 * PHP pool, so only files inside this installation are dropped.
	 *
	 * @return array
	 */
	public static function clear_opcache() {
		if ( in_array( PHP_SAPI, array( 'cli', 'phpdbg' ), true ) ) {
			return array(
				'state'   => 'unavailable',
				'message' => __( 'Not accessible from the command line. Clear the cache from wp-admin.', 'genioussonu-site-checkup' ),
			);
		}
		// Returns false, with a warning, when the host restricts it.
		$status = @opcache_get_status( true ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( ! is_array( $status ) || ! isset( $status['scripts'] ) ) {
			return array(
				'state'   => 'unavailable',
				'message' => __( 'Restricted by the server configuration.', 'genioussonu-site-checkup' ),
			);
		}
		$roots = array();
		foreach ( array( ABSPATH, WP_CONTENT_DIR, WP_PLUGIN_DIR ) as $dir ) {
			$roots[] = trailingslashit( $dir );
			$real    = realpath( $dir );
			if ( $real ) {
				$roots[] = trailingslashit( $real );
			}
		}
		$roots = array_diff( array_unique( $roots ), array( '/' ) );
		$count = 0;
		foreach ( array_keys( $status['scripts'] ) as $file ) {
			foreach ( $roots as $root ) {
				if ( 0 === strpos( $file, $root ) ) {
					$count += opcache_invalidate( $file, true ) ? 1 : 0;
					break;
				}
			}
		}
		return array(
			'state'   => 'cleared',
			/* translators: %s: number of files */
			'message' => sprintf( _n( '%s PHP file', '%s PHP files', $count, 'genioussonu-site-checkup' ), number_format_i18n( $count ) ),
		);
	}

	/* ------------------------------------------------------------- Reverse proxy */

	/**
	 * Send a request to this site, as a visitor would.
	 *
	 * @param string $method  HTTP method.
	 * @param string $url     Address.
	 * @param array  $headers Extra headers.
	 * @return array|WP_Error Array with 'code' and lowercase 'headers'.
	 */
	private static function request( $method, $url, array $headers = array() ) {
		$response = wp_remote_request(
			$url,
			array(
				'method'      => $method,
				'timeout'     => 5,
				'redirection' => 0,
				'sslverify'   => false, // This site's own address, which may use a self-signed certificate.
				'headers'     => $headers,
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$out = array();
		foreach ( wp_remote_retrieve_headers( $response ) as $name => $value ) {
			$out[ strtolower( $name ) ] = is_array( $value ) ? implode( ', ', $value ) : (string) $value;
		}
		return array(
			'code'    => (int) wp_remote_retrieve_response_code( $response ),
			'headers' => $out,
		);
	}

	/**
	 * Varnish or an Nginx cache in front of the site, recognised by its response headers.
	 *
	 * @return array|null
	 */
	private static function proxy_layer() {
		$seen = self::request( 'HEAD', home_url( '/' ) );
		if ( is_wp_error( $seen ) ) {
			return null;
		}
		$varnish = isset( $seen['headers']['x-varnish'] ) || ( isset( $seen['headers']['via'] ) && false !== stripos( $seen['headers']['via'], 'varnish' ) );
		if ( ! $varnish && ! array_intersect( self::PROXY_HEADERS, array_keys( $seen['headers'] ) ) ) {
			return null;
		}
		$age = isset( $seen['headers']['age'] ) ? (int) $seen['headers']['age'] : 0;
		return array(
			'id'    => 'proxy',
			'label' => $varnish ? 'Varnish' : __( 'Nginx cache', 'genioussonu-site-checkup' ),
			'on'    => true,
			'later' => true,
			'all'   => function () use ( $age ) {
				return self::purge_proxy( home_url( '/.*' ), 'regex', home_url( '/' ), $age );
			},
			'url'   => function ( $url ) {
				return self::purge_proxy( $url, 'exact', $url, 0 );
			},
		);
	}

	/**
	 * Send PURGE and check that a proxy, and not WordPress, answered it.
	 *
	 * @param string $url    Address or pattern to purge.
	 * @param string $method Value of X-Purge-Method, understood by common Varnish configurations.
	 * @param string $check  Page to look at afterwards.
	 * @param int    $age    Age of that page's stored copy before the purge, 0 if unknown.
	 * @return array|bool|WP_Error
	 */
	private static function purge_proxy( $url, $method, $check, $age ) {
		$answer = self::request( 'PURGE', $url, array( 'X-Purge-Method' => $method ) );
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		$link = isset( $answer['headers']['link'] ) ? $answer['headers']['link'] : '';
		if ( ! in_array( $answer['code'], array( 200, 204 ), true ) || false !== strpos( $link, 'api.w.org' ) || isset( $answer['headers']['x-pingback'] ) ) {
			return array(
				'state'   => 'unavailable',
				'message' => __( 'The server does not accept purge requests from this site. Contact the hosting provider.', 'genioussonu-site-checkup' ),
			);
		}
		if ( $age > 0 ) {
			$after = self::request( 'HEAD', $check );
			if ( ! is_wp_error( $after ) ) {
				$now = isset( $after['headers']['age'] ) ? (int) $after['headers']['age'] : 0;
				return $now < $age ? array( 'state' => 'cleared' ) : new WP_Error( 'proxy', __( 'The server accepted the request but still serves a stored copy.', 'genioussonu-site-checkup' ) );
			}
		}
		return true; // Accepted. The layer is marked 'later', so this is shown as requested.
	}

	/* ---------------------------------------------------------------- Cloudflare */

	/**
	 * Cloudflare, when enabled in Settings, or a pointer to Settings when the site is behind it.
	 *
	 * @return array|null
	 */
	private static function cloudflare_layer() {
		$settings = self::settings();
		$enabled  = ! empty( $settings['cloudflare_optin'] );
		if ( ! $enabled && empty( $_SERVER['HTTP_CF_RAY'] ) ) {
			return null;
		}
		if ( ! $enabled && class_exists( '\SPC\Modules\Cache_Controller' ) ) {
			return null; // Super Page Cache already clears Cloudflare.
		}
		$layer = array(
			'id'    => 'cloudflare',
			'label' => 'Cloudflare',
			'on'    => true,
			'all'   => function () use ( $settings ) {
				return self::purge_cloudflare( $settings, array( 'purge_everything' => true ) );
			},
			'url'   => function ( $url ) use ( $settings ) {
				return self::purge_cloudflare( $settings, array( 'files' => array( $url ) ) );
			},
		);
		if ( ! $enabled || empty( $settings['cloudflare_zone_id'] ) || empty( $settings['cloudflare_api_token_enc'] ) ) {
			$layer['setup'] = __( 'Add a Zone ID and API token in Settings to clear Cloudflare.', 'genioussonu-site-checkup' );
		}
		return $layer;
	}

	/**
	 * Call Cloudflare's purge endpoint.
	 *
	 * @param array $settings Settings as they were when clearing started.
	 * @param array $what     Request body.
	 * @return true|WP_Error
	 */
	private static function purge_cloudflare( array $settings, array $what ) {
		$token    = GENISICH_Encryption::decrypt( $settings['cloudflare_api_token_enc'], GENISICH_Encryption::HKDF_INFO_CLOUDFLARE );
		if ( ! $token ) {
			return new WP_Error( 'cloudflare', __( 'The saved API token cannot be read. Enter it again in Settings.', 'genioussonu-site-checkup' ) );
		}
		$response = wp_remote_post(
			'https://api.cloudflare.com/client/v4/zones/' . rawurlencode( $settings['cloudflare_zone_id'] ) . '/purge_cache',
			array(
				'timeout'     => 10,
				'redirection' => 0,
				'headers'     => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'        => wp_json_encode( $what ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'cloudflare', str_replace( $token, '***', $response->get_error_message() ) );
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 === $code && is_array( $body ) && ! empty( $body['success'] ) ) {
			return true;
		}
		if ( 401 === $code || 403 === $code ) {
			return new WP_Error( 'cloudflare', __( 'Access denied. The API token needs the Cache Purge permission for this zone.', 'genioussonu-site-checkup' ) );
		}
		if ( 429 === $code ) {
			return new WP_Error( 'cloudflare', __( 'Rate limit reached. Try again in a minute.', 'genioussonu-site-checkup' ) );
		}
		$reason = is_array( $body ) && ! empty( $body['errors'][0]['message'] ) && is_string( $body['errors'][0]['message'] ) ? str_replace( $token, '***', sanitize_text_field( $body['errors'][0]['message'] ) ) : '';
		/* translators: 1: HTTP status code, 2: reason */
		return new WP_Error( 'cloudflare', trim( sprintf( __( 'Cloudflare returned an error (HTTP %1$d). %2$s', 'genioussonu-site-checkup' ), $code, $reason ) ) );
	}

	/* --------------------------------------------------------------- Visitors */

	/**
	 * Give this site's CSS and JavaScript a new address after a clear, so browsers and CDNs fetch them again.
	 * Files on other hosts and addresses that are not .css or .js files are left alone.
	 *
	 * @param string $src Address.
	 * @return string
	 */
	public static function version_asset( $src ) {
		$version = (int) get_option( self::VERSION_OPTION );
		if ( ! $version || ! is_string( $src ) || '' === $src ) {
			return $src;
		}
		$host = strtolower( (string) wp_parse_url( $src, PHP_URL_HOST ) );
		$path = (string) wp_parse_url( $src, PHP_URL_PATH );
		$own  = array( '', strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) ), strtolower( (string) wp_parse_url( content_url(), PHP_URL_HOST ) ) );
		if ( ! in_array( $host, $own, true ) || ! preg_match( '/\.(css|m?js)$/i', $path ) ) {
			return $src;
		}
		return add_query_arg( array( 'cv' => $version ), $src );
	}

	/* -------------------------------------------------------------- Automatic */

	/**
	 * Clear once, in a separate request. In this one, a plugin that was just updated still has its old code loaded.
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::AUTO_HOOK ) ) {
			wp_schedule_single_event( time(), self::AUTO_HOOK );
		}
	}

	/**
	 * A plugin was activated or deactivated. Deactivating Site Checkup itself must not leave an event behind.
	 *
	 * @param string $file Plugin file.
	 */
	public static function plugin_toggled( $file ) {
		if ( GENISICH_BASENAME !== $file ) {
			self::schedule();
		}
	}

	/**
	 * Run the scheduled clear.
	 */
	public static function run_automatic() {
		self::clear( '', 'automatic' );
	}

	/* -------------------------------------------------------------- Admin bar */

	/**
	 * Whether the current user gets the admin bar control.
	 *
	 * @return bool
	 */
	private static function has_control() {
		return is_admin_bar_showing() && current_user_can( genisich_capability() );
	}

	/**
	 * Address of the published page being edited, or an empty string.
	 *
	 * @return string
	 */
	private static function edited_page() {
		$screen = is_admin() && function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$post   = $screen && 'post' === $screen->base ? get_post() : null;
		return $post && 'publish' === $post->post_status && is_post_type_viewable( $post->post_type ) ? (string) get_permalink( $post ) : '';
	}

	/**
	 * Add Clear Cache to the admin bar.
	 *
	 * @param WP_Admin_Bar $bar Admin bar.
	 */
	public static function admin_bar( $bar ) {
		if ( ! self::has_control() ) {
			return;
		}
		$tools = admin_url( 'admin.php?page=genioussonu-site-checkup#tools' );
		$bar->add_node(
			array(
				'id'    => 'genisich-cache',
				'title' => '<span class="ab-icon" aria-hidden="true"></span><span class="ab-label">' . esc_html__( 'Clear Cache', 'genioussonu-site-checkup' ) . '</span>',
				'href'  => $tools,
			)
		);
		$items = array( 'all' => array( __( 'Clear all caches', 'genioussonu-site-checkup' ), $tools ) );
		if ( ! is_admin() || self::edited_page() ) {
			$items['page'] = array( __( 'Clear this page', 'genioussonu-site-checkup' ), $tools );
		}
		$items['settings'] = array( __( 'Cache settings', 'genioussonu-site-checkup' ), admin_url( 'admin.php?page=genioussonu-site-checkup#settings' ) );
		foreach ( $items as $id => $item ) {
			$bar->add_node(
				array(
					'parent' => 'genisich-cache',
					'id'     => 'genisich-cache-' . $id,
					'title'  => esc_html( $item[0] ),
					'href'   => $item[1],
				)
			);
		}
	}

	/**
	 * Load the admin bar control for users who have it. Visitors never receive these files.
	 */
	public static function enqueue() {
		if ( ! self::has_control() ) {
			return;
		}
		wp_enqueue_style( 'genisich-cache-bar', GENISICH_PLUGIN_URL . 'admin/assets/css/cache-bar.css', array(), GENISICH_VERSION );
		wp_enqueue_script( 'genisich-cache-bar', GENISICH_PLUGIN_URL . 'admin/assets/js/cache-bar.js', array(), GENISICH_VERSION, true );
		wp_localize_script(
			'genisich-cache-bar',
			'genisichCacheBar',
			array(
				'rest'  => esc_url_raw( rest_url( 'genioussonu-site-checkup/v1/cache/' ) ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
				'key'   => wp_create_nonce( 'genisich_clear_cache' ),
				'page'  => self::edited_page(),
				'front' => is_admin() ? '' : '1',
				'text'  => array(
					'working'     => __( 'Clearing cache…', 'genioussonu-site-checkup' ),
					'done'        => __( 'Cache cleared', 'genioussonu-site-checkup' ),
					'errors'      => __( 'Cache cleared with errors', 'genioussonu-site-checkup' ),
					'error'       => __( 'Cache not cleared', 'genioussonu-site-checkup' ),
					'browser'     => __( 'This browser', 'genioussonu-site-checkup' ),
					'slow'        => __( 'Still in progress. Reload the page if it looks unchanged.', 'genioussonu-site-checkup' ),
					'reload'      => __( 'Reload page', 'genioussonu-site-checkup' ),
					'close'       => __( 'Close', 'genioussonu-site-checkup' ),
					'expired'     => __( 'Your session has expired. Reload the page and try again.', 'genioussonu-site-checkup' ),
					'network'     => __( 'The server did not respond. Check your connection and try again.', 'genioussonu-site-checkup' ),
					/* translators: %d: HTTP status code */
					'http'        => __( 'The request failed (HTTP %d).', 'genioussonu-site-checkup' ),
					'cleared'     => __( 'Cleared', 'genioussonu-site-checkup' ),
					'requested'   => __( 'Requested', 'genioussonu-site-checkup' ),
					'failed'      => __( 'Failed', 'genioussonu-site-checkup' ),
					'setup'       => __( 'Setup required', 'genioussonu-site-checkup' ),
					'unavailable' => __( 'Not available', 'genioussonu-site-checkup' ),
				),
			)
		);
	}
}
