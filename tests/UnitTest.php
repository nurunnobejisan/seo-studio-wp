<?php
/**
 * Standalone unit tests for SEO Studio WP core helpers with minimal WP stubs.
 */

define( 'ABSPATH', __DIR__ . '/../' );

// Minimal WordPress function stubs for CLI unit testing.
function add_action( $hook, $cb, $priority = 10, $args = 1 ) {}
function add_filter( $hook, $cb, $priority = 10, $args = 1 ) {}
function register_activation_hook( $file, $cb ) {}
function register_deactivation_hook( $file, $cb ) {}
function register_setting( $group, $name, $args = array() ) {}
function plugin_dir_path( $file ) { return dirname( $file ) . '/'; }
function plugin_dir_url( $file ) { return 'https://example.com/wp-content/plugins/seo-studio-wp/'; }
function get_option( $name, $default = false ) { return $default; }
function get_bloginfo( $show = '' ) {
    if ( 'name' === $show ) return 'Demo Hotel';
    if ( 'description' === $show ) return 'Boutique hotel in Dhaka';
    return '';
}
function home_url( $path = '/' ) { return 'https://example.com' . $path; }
function is_singular() { return true; }
function get_the_title() { return 'Deluxe Room'; }
function get_permalink() { return 'https://example.com/deluxe-room/'; }
function get_the_excerpt() { return 'Spacious room'; }
function absint( $val ) { return abs( (int) $val ); }
function sanitize_text_field( $str ) { return trim( strip_tags( (string) $str ) ); }
function sanitize_textarea_field( $str ) { return trim( strip_tags( (string) $str ) ); }
function sanitize_key( $key ) { return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ); }
function esc_url_raw( $url ) { return filter_var( trim( (string) $url ), FILTER_SANITIZE_URL ) ?: ''; }
function wp_json_encode( $data, $options = 0 ) { return json_encode( $data, $options ); }

require_once __DIR__ . '/../seo-studio-wp.php';

$failures = 0;
function assert_true( $cond, $msg ) {
    global $failures;
    if ( ! $cond ) {
        fwrite( STDERR, "FAIL: $msg\n" );
        $failures++;
    }
}

// 1. Bangla slug preservation
assert_true( SEO_Studio_WP_Bangla_Slug::has_bangla( 'ঢাকা হোটেল' ), 'detects Bangla script' );
assert_true( ! SEO_Studio_WP_Bangla_Slug::has_bangla( 'dhaka hotel' ), 'rejects ASCII-only' );
assert_true(
    'ঢাকা-ভ্রমণ-গাইড' === SEO_Studio_WP_Bangla_Slug::sanitize( '', 'ঢাকা ভ্রমণ গাইড!' ),
    'preserves Bangla words separated by hyphens'
);
assert_true(
    'ascii-slug' === SEO_Studio_WP_Bangla_Slug::sanitize( 'ascii-slug', 'ASCII Title' ),
    'leaves non-Bangla slugs untouched'
);

// 2. AI crawler policy determinism
$rules = SEO_Studio_WP_Crawlers::build( array( 'GPTBot' => 'allow', 'ClaudeBot' => 'block', 'CCBot' => 'default' ) );
assert_true(
    in_array( 'User-agent: GPTBot', $rules, true ) && in_array( 'Allow: /', $rules, true ),
    'allows GPTBot'
);
assert_true(
    in_array( 'User-agent: ClaudeBot', $rules, true ) && in_array( 'Disallow: /', $rules, true ),
    'blocks ClaudeBot'
);
assert_true(
    ! in_array( 'User-agent: CCBot', $rules, true ),
    'omits default crawler rules'
);

// 3. Schema build & validation
$org = SEO_Studio_WP_Schema::build( 'Organization' );
assert_true( is_array( $org ) && empty( SEO_Studio_WP_Schema::validate( $org ) ), 'validates Organization JSON-LD' );
assert_true( array( 'name' ) === SEO_Studio_WP_Schema::validate( array( '@type' => 'Hotel', 'url' => 'https://example.com' ) ), 'flags missing Hotel name' );
$website = SEO_Studio_WP_Schema::build( 'WebSite' );
assert_true( 'WebSite' === $website['@type'] && empty( SEO_Studio_WP_Schema::validate( $website ) ), 'builds and validates WebSite JSON-LD' );
assert_true( 'SearchAction' === $website['potentialAction']['@type'], 'WebSite carries a SearchAction' );

// 4. Audit response parser (never fabricates score)
$missing = SEO_Studio_WP_Audit::parse_response( '{}' );
assert_true( 'not measured' === $missing['status'] && null === $missing['score'], 'missing score is not measured' );
$measured = SEO_Studio_WP_Audit::parse_response( '{"score": 88.5}' );
assert_true( 'measured' === $measured['status'] && 88.5 === $measured['score'], 'numeric score is measured' );

// 5. Admin sanitizers
assert_true( 100 === SEO_Studio_WP_Admin::sanitize_recent_count( 999 ), 'clamps recent count to 100' );
assert_true(
    array( 'Organization', 'WebSite', 'FAQPage' ) === SEO_Studio_WP_Admin::sanitize_schema_enabled( 'Organization, WebSite, InvalidType, FAQPage' ),
    'filters allowed schema types'
);
assert_true(
    array( 'GPTBot' => 'allow' ) === array_intersect_assoc( array( 'GPTBot' => 'allow' ), SEO_Studio_WP_Admin::sanitize_ai_crawlers( array( 'GPTBot' => 'allow', 'UnknownBot' => 'block' ) ) ),
    'sanitizes known AI crawlers only'
);

if ( $failures > 0 ) {
    exit( 1 );
}
echo "All seo-studio-wp unit tests passed.\n";
