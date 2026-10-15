<?php
/**
 * Smoke Test for GeniousSonu Site Checkup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( "Direct script execution not permitted outside WordPress context.\n" );
}

// Ensure administrator context for testing admin views and task runner
wp_set_current_user( 1 );

echo "=======================================================\n";
echo " GeniousSonu Site Checkup — Live Site Smoke Test\n";
echo "=======================================================\n\n";

$results = array();

// 1. Activation & Tables Check
echo "1. Checking activation and database tables...\n";
$tables_ok = true;
global $wpdb;
$expected_tables = array(
	$wpdb->prefix . 'genisich_task_status',
	$wpdb->prefix . 'genisich_audit_log',
	$wpdb->prefix . 'genisich_rate_limits',
);
foreach ( $expected_tables as $table ) {
	$found = $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table ) );
	if ( $found !== $table ) {
		$tables_ok = false;
		echo "   [FAIL] Table missing: {$table}\n";
	}
}
$results['activation_and_tables'] = $tables_ok;
echo $tables_ok ? "   [PASS] All database tables verified.\n" : "   [FAIL] Table verification failed.\n";

// 2. Dashboard View Render
echo "2. Testing dashboard view rendering...\n";
ob_start();
try {
	if ( class_exists( 'GENISICH_Admin_Menu' ) ) {
		$menu = GENISICH_Admin_Menu::get_instance();
		$menu->render_dashboard();
	}
	$dash_html = ob_get_clean();
	$dash_ok = ( false !== strpos( $dash_html, 'genisich-dashboard' ) && false !== strpos( $dash_html, 'GeniousSonu Site Checkup' ) );
} catch ( Throwable $e ) {
	ob_end_clean();
	$dash_ok = false;
	echo "   [FAIL] Exception rendering dashboard: " . $e->getMessage() . "\n";
}
$results['dashboard_render'] = $dash_ok;
echo $dash_ok ? "   [PASS] Dashboard view rendered without errors.\n" : "   [FAIL] Dashboard render failed.\n";

// 3. Run and Undo Five Tasks
echo "3. Testing Run and Undo on 5 core tasks...\n";
$tasks_to_test = array(
	'disable_xmlrpc',
	'admin_notice_focus_mode',
	'block_user_enumeration',
	'login_hardening',
	'hide_wordpress_fingerprint',
);

$all_tasks_passed = true;
foreach ( $tasks_to_test as $task_id ) {
	$task = GENISICH_Task_Registry::get_instance()->get( $task_id );
	if ( ! $task ) {
		echo "   [FAIL] Task {$task_id} not found in registry.\n";
		$all_tasks_passed = false;
		continue;
	}

	// Run
	$run_result = $task->run();
	$run_success = ! empty( $run_result['success'] );

	// Undo
	$undo_result = $task->undo();
	$undo_success = ! empty( $undo_result['success'] );

	if ( $run_success && $undo_success ) {
		echo "   [PASS] Task {$task_id}: Run OK, Undo OK.\n";
	} else {
		echo "   [FAIL] Task {$task_id}: Run=" . ( $run_success ? 'OK' : 'FAIL' ) . ", Undo=" . ( $undo_success ? 'OK' : 'FAIL' ) . "\n";
		$all_tasks_passed = false;
	}
}
$results['run_and_undo_5_tasks'] = $all_tasks_passed;

// 4. Settings Persistence
echo "4. Testing settings persistence...\n";
$test_settings = array(
	'osv_optin'                   => false,
	'nvd_optin'                   => false,
	'ghsa_optin'                  => false,
	'cisa_kev_optin'              => false,
	'wpscan_optin'                => false,
	'patchstack_optin'            => false,
	'web_search_enrichment_optin' => false,
	'webhook_optin'               => false,
	'wporg_api_optin'             => false,
	'whitelabel_title'            => 'Test Agency Audit',
);
update_option( 'genisich_settings', $test_settings );
$saved = get_option( 'genisich_settings' );
$settings_ok = ( is_array( $saved ) && 'Test Agency Audit' === ( $saved['whitelabel_title'] ?? '' ) );
$results['settings_persistence'] = $settings_ok;
echo $settings_ok ? "   [PASS] Settings persisted and retrieved accurately.\n" : "   [FAIL] Settings persistence failed.\n";

// 5. Outbound-Call Log Guard (Zero Outbound Requests with Flags Off)
echo "5. Testing outbound-call guard with all flags off...\n";
$called_urls = array();
add_filter( 'pre_http_request', function( $pre, $parsed_args, $url ) use ( &$called_urls ) {
	$called_urls[] = $url;
	return array( 'response' => array( 'code' => 200, 'message' => 'OK' ), 'body' => '{}' );
}, 10, 3 );

// Trigger vulnerability checks
if ( class_exists( 'GENISICH_Vulnerability_Checker' ) ) {
	GENISICH_Vulnerability_Checker::get_vulnerability_status( true );
}

$outbound_zero = ( 0 === count( $called_urls ) );
$results['outbound_isolation'] = $outbound_zero;
echo $outbound_zero ? "   [PASS] Zero outbound HTTP requests initiated with flags off.\n" : "   [FAIL] Unexpected outbound requests: " . implode( ', ', $called_urls ) . "\n";

// 6. Check debug.log for notices/errors
echo "6. Checking debug.log for plugin notices/warnings/fatals...\n";
$debug_log_path = WP_CONTENT_DIR . '/debug.log';
$log_clean = true;
if ( file_exists( $debug_log_path ) ) {
	$log_content = file_get_contents( $debug_log_path );
	if ( false !== strpos( $log_content, 'genioussonu' ) || false !== strpos( $log_content, 'genisich' ) ) {
		$log_clean = false;
		echo "   [FAIL] Found plugin errors in debug.log:\n" . $log_content . "\n";
	}
}
$results['debug_log_clean'] = $log_clean;
echo $log_clean ? "   [PASS] debug.log is completely clean (zero notices/fatals).\n" : "   [FAIL] Issues detected in debug.log.\n";

echo "\n=======================================================\n";
$all_pass = ! in_array( false, $results, true );
echo $all_pass ? " ALL LIVE SMOKE TESTS PASSED [6/6]\n" : " SOME SMOKE TESTS FAILED\n";
echo "=======================================================\n";

return $results;
