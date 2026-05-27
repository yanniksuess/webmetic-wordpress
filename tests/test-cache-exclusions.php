<?php
/**
 * Smoke test for cache plugin exclusion callbacks.
 *
 * Run with: php tests/test-cache-exclusions.php
 */

// Minimal WordPress stubs so the class can load.
define( 'WPINC', true );
define( 'WEBMETIC_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
function add_option() {}
function get_option( $key, $default = '' ) { return $default; }
function add_filter() {}
function add_action() {}
function plugin_basename( $file ) { return $file; }

require_once WEBMETIC_PLUGIN_DIR . 'includes/class-webmetic-admin.php';
require_once WEBMETIC_PLUGIN_DIR . 'includes/class-webmetic.php';

$webmetic = new Webmetic();
$passed   = 0;
$failed   = 0;

function assert_test( $name, $condition ) {
    global $passed, $failed;
    if ( $condition ) {
        echo "  PASS  {$name}\n";
        $passed++;
    } else {
        echo "  FAIL  {$name}\n";
        $failed++;
    }
}

echo "Cache exclusion tests\n";
echo str_repeat( '-', 40 ) . "\n";

// 1. Array-based exclusion (WP Rocket, LiteSpeed, Perfmatters, SG Optimizer, FlyingPress)
$result = $webmetic->exclude_js_array( array() );
assert_test( 'exclude_js_array adds pattern to empty array', in_array( 't.webmetic.de/iav.js', $result, true ) );

$result = $webmetic->exclude_js_array( array( 'other-script.js' ) );
assert_test( 'exclude_js_array preserves existing entries', in_array( 'other-script.js', $result, true ) && in_array( 't.webmetic.de/iav.js', $result, true ) );

// 2. Autoptimize (comma-separated string)
$result = $webmetic->exclude_js_autoptimize( 'jquery.js' );
assert_test( 'exclude_js_autoptimize appends to string', strpos( $result, 't.webmetic.de/iav.js' ) !== false && strpos( $result, 'jquery.js' ) !== false );

$result = $webmetic->exclude_js_autoptimize( '' );
assert_test( 'exclude_js_autoptimize works with empty string', strpos( $result, 't.webmetic.de/iav.js' ) !== false );

// 3. W3 Total Cache (per-tag filter)
$result = $webmetic->exclude_js_w3tc( true, '<script src="https://t.webmetic.de/iav.js?id=123">', 'https://t.webmetic.de/iav.js?id=123' );
assert_test( 'exclude_js_w3tc returns false for webmetic', $result === false );

$result = $webmetic->exclude_js_w3tc( true, '<script src="https://example.com/app.js">', 'https://example.com/app.js' );
assert_test( 'exclude_js_w3tc passes through other scripts', $result === true );

// 4. Swift Performance (return false to exclude)
$result = $webmetic->exclude_js_swift( 'https://t.webmetic.de/iav.js?id=123' );
assert_test( 'exclude_js_swift returns false for webmetic', $result === false );

$result = $webmetic->exclude_js_swift( 'https://example.com/app.js' );
assert_test( 'exclude_js_swift passes through other scripts', $result === 'https://example.com/app.js' );

echo str_repeat( '-', 40 ) . "\n";
echo "{$passed} passed, {$failed} failed\n";
exit( $failed > 0 ? 1 : 0 );
