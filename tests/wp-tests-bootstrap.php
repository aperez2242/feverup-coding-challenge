<?php
/**
 * Bootstrap for WordPress plugin tests.
 */

// WP version to use for the test suite.
// Update this when upgrading WordPress in your project.
define( 'WP_TESTS_WP_VERSION', '6.7.2' );

// 1. Ensure WordPress core exists
$_wp_dir = '/tmp/wordpress';
if ( ! file_exists( "{$_wp_dir}/wp-settings.php" ) ) {
    echo "Downloading WordPress core build (v" . WP_TESTS_WP_VERSION . ")...\n";
    @mkdir( $_wp_dir, 0777, true );
    $exit_code = null;
    system( "svn co --quiet https://core.svn.wordpress.org/tags/" . WP_TESTS_WP_VERSION . "/ {$_wp_dir}", $exit_code );
    if ( $exit_code !== 0 || ! file_exists( "{$_wp_dir}/wp-settings.php" ) ) {
        echo "ERROR: Failed to checkout WordPress core from SVN. Check network and version number.\n";
        exit( 1 );
    }
}

// 2. Ensure WordPress test library exists
$_tests_dir = '/tmp/wordpress-tests-lib';
if ( ! file_exists( "{$_tests_dir}/includes/functions.php" ) ) {
    echo "Installing WordPress test library (v" . WP_TESTS_WP_VERSION . ")...\n";
    $exit_code = null;
    system( "svn co --quiet https://develop.svn.wordpress.org/tags/" . WP_TESTS_WP_VERSION . "/tests/phpunit/includes/ {$_tests_dir}/includes", $exit_code );
    if ( $exit_code !== 0 || ! file_exists( "{$_tests_dir}/includes/functions.php" ) ) {
        echo "ERROR: Failed to checkout WordPress test library from SVN.\n";
        exit( 1 );
    }
    system( "svn co --quiet https://develop.svn.wordpress.org/tags/" . WP_TESTS_WP_VERSION . "/tests/phpunit/data/ {$_tests_dir}/data" );
}

// 3. Load the Yoast PHPUnit Polyfills if available
if ( file_exists( '/root/.composer/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php' ) ) {
    require_once '/root/.composer/vendor/yoast/phpunit-polyfills/phpunitpolyfills-autoload.php';
}

// 4. Load WordPress test functions
require_once $_tests_dir . '/includes/functions.php';

// 5. Load the plugin under test *before* WP bootstrap
tests_add_filter( 'muplugins_loaded', function () {
    require dirname( __FILE__ ) . '/wp-content/plugins/pokemon-cpt/pokemon-cpt.php';
} );

// 6. Now load the WordPress testing environment
require_once $_tests_dir . '/includes/bootstrap.php';