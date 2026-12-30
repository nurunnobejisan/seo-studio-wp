<?php
/**
 * Plain-PHP test runner (no external test dependency).
 *
 * Run with: php tests/run.php
 *
 * @package SEO_Studio_WP
 */

require __DIR__ . '/bootstrap.php';
require dirname( __DIR__ ) . '/seo-studio-wp.php';

$GLOBALS['seo_studio_test_count'] = 0;
$GLOBALS['seo_studio_test_failures'] = array();

function ok( $name, $condition, $detail = '' ) {
    $GLOBALS['seo_studio_test_count']++;
    if ( $condition ) {
        echo '.';
        return;
    }
    echo 'F';
    $GLOBALS['seo_studio_test_failures'][] = $name . ( '' === $detail ? '' : ' — ' . $detail );
}

function same( $name, $expected, $actual ) {
    ok( $name, $expected === $actual, 'expected ' . var_export( $expected, true ) . ', got ' . var_export( $actual, true ) );
}

function contains( $name, $haystack, $needle ) {
    ok( $name, false !== strpos( (string) $haystack, (string) $needle ), 'missing ' . $needle );
}

function reset_state() {
    $GLOBALS['seo_studio_test_options'] = array();
    $GLOBALS['seo_studio_test_meta'] = array();
    $GLOBALS['seo_studio_test_actions'] = array();
    $GLOBALS['seo_studio_test_filters'] = array();
    $GLOBALS['seo_studio_test_posts'] = array();
    $GLOBALS['seo_studio_test_query_posts'] = array();
    $GLOBALS['seo_studio_test_current_post_id'] = 0;
    $GLOBALS['seo_studio_test_http'] = null;
    $GLOBALS['seo_studio_test_http_requests'] = array();
    $GLOBALS['seo_studio_test_current_user_can'] = true;
    $GLOBALS['seo_studio_test_json'] = null;
}

echo "\nSEO Studio WP tests\n";

/* ---- hook registration (captured before any reset) ---- */
$loaded_hooks = $GLOBALS['seo_studio_test_actions'];
$loaded_filters = array_column( $GLOBALS['seo_studio_test_filters'], 0 );
$loaded = array();
foreach ( $loaded_hooks as $entry ) {
    if ( 'plugins_loaded' === $entry[0] ) {
        $loaded[] = is_array( $entry[1] ) ? $entry[1][1] : 'unknown';
    }
}
same( 'plugins_loaded registers six modules', 6, count( $loaded ) );
ok( 'llms module registered', in_array( 'init', $loaded, true ) );

// Simulate WordPress firing plugins_loaded so module init() hooks register.
foreach ( $loaded_hooks as $entry ) {
    if ( 'plugins_loaded' === $entry[0] && is_array( $entry[1] ) ) {
        call_user_func( $entry[1] );
    }
}
$loaded_filters = array_column( $GLOBALS['seo_studio_test_filters'], 0 );
contains( 'crawlers filter registered', implode( ',', $loaded_filters ), 'robots_txt' );
contains( 'bangla slug filter registered', implode( ',', $loaded_filters ), 'sanitize_title' );

/* ---- llms.txt ---- */
reset_state();
$sections = SEO_Studio_WP_Llms_Txt::default_sections();
same( 'default sections count', 2, count( $sections ) );
same( 'default section title', 'About', $sections[0]['title'] );
$sections[] = array( 'title' => '', 'content' => '' );
$text = SEO_Studio_WP_Llms_Txt::build( $sections );
contains( 'llms has site name', $text, '# Example Hotel' );
contains( 'llms has description', $text, '> Bangla AI visibility test site' );
contains( 'llms has section', $text, '## About' );
contains( 'llms has recent posts', $text, '## Recent posts' );

reset_state();
$GLOBALS['seo_studio_test_query_posts'] = array( (object) array( 'ID' => 7 ) );
$GLOBALS['seo_studio_test_options']['seo_studio_wp_llms_recent_count'] = 3;
$text = SEO_Studio_WP_Llms_Txt::build( array() );
contains( 'llms recent post link', $text, '[Pan Pacific Sonargaon Dhaka](https://example.test/hotel/7)' );

reset_state();
$post = (object) array( 'ID' => 11, 'post_status' => 'publish' );
SEO_Studio_WP_Llms_Txt::on_publish( 11, $post, false );
ok( 'on_publish stores llms.txt', isset( $GLOBALS['seo_studio_test_options']['seo_studio_wp_llms_txt'] ) );
$draft = (object) array( 'ID' => 12, 'post_status' => 'draft' );
SEO_Studio_WP_Llms_Txt::on_publish( 12, $draft, true );
ok( 'draft does not overwrite llms.txt', ! isset( $GLOBALS['seo_studio_test_options'][12] ) );

/* ---- schema ---- */
reset_state();
$org = SEO_Studio_WP_Schema::build( 'Organization' );
same( 'organization type', 'Organization', $org['@type'] );
same( 'organization validates', array(), SEO_Studio_WP_Schema::validate( $org ) );
$bad = $org;
unset( $bad['name'] );
same( 'missing name reported', array( 'name' ), SEO_Studio_WP_Schema::validate( $bad ) );
same( 'faq without entries is null', null, SEO_Studio_WP_Schema::build( 'FAQPage' ) );
$website = SEO_Studio_WP_Schema::build( 'WebSite' );
same( 'website type', 'WebSite', $website['@type'] );
same( 'website validates', array(), SEO_Studio_WP_Schema::validate( $website ) );
same( 'website search action type', 'SearchAction', $website['potentialAction']['@type'] );
same( 'website search url template', 'https://example.test/?s={search_term_string}', $website['potentialAction']['target']['urlTemplate'] );
same( 'website search query input', 'required name=search_term_string', $website['potentialAction']['query-input'] );
$bad_website = $website;
unset( $bad_website['potentialAction'] );
same( 'missing search action reported', array( 'potentialAction' ), SEO_Studio_WP_Schema::validate( $bad_website ) );
$GLOBALS['seo_studio_test_options']['seo_studio_wp_faqs'] = array(
    array( 'q' => 'Best hotel in Gulshan?', 'a' => 'See our guide.' ),
);
$faq = SEO_Studio_WP_Schema::build( 'FAQPage' );
same( 'faq question count', 1, count( $faq['mainEntity'] ) );
$hotel = SEO_Studio_WP_Schema::build( 'Hotel' );
same( 'hotel type', 'Hotel', $hotel['@type'] );

reset_state();
$GLOBALS['seo_studio_test_options']['seo_studio_wp_schema_enabled'] = array( 'Organization' );
ob_start();
SEO_Studio_WP_Schema::output();
$out = ob_get_clean();
contains( 'schema output script', $out, 'application/ld+json' );
contains( 'schema output organization', $out, 'Organization' );
ok( 'schema output excludes unconfigured type', false === strpos( $out, 'BreadcrumbList' ) );

/* ---- crawler policy ---- */
reset_state();
$rules = SEO_Studio_WP_Crawlers::build(
    array( 'GPTBot' => 'allow', 'ClaudeBot' => 'block', 'Bytespider' => 'default' )
);
same( 'crawler rule lines', 6, count( $rules ) );
same( 'first agent', 'User-agent: GPTBot', $rules[0] );
same( 'allow rule', 'Allow: /', $rules[1] );
contains( 'blocked agent present', implode( "\n", $rules ), 'User-agent: ClaudeBot' );
contains( 'block rule present', implode( "\n", $rules ), 'Disallow: /' );
ok( 'default not published', false === strpos( implode( "\n", $rules ), 'Bytespider' ) );

reset_state();
$GLOBALS['seo_studio_test_options']['seo_studio_wp_ai_crawlers'] = array( 'GPTBot' => 'block' );
$filtered = SEO_Studio_WP_Crawlers::filter( "User-agent: *\nAllow: /", true );
contains( 'robots preserves existing', $filtered, 'User-agent: *' );
contains( 'robots appends policy', $filtered, 'SEO Studio AI crawler policy' );
contains( 'robots blocks GPTBot', $filtered, 'User-agent: GPTBot' );
same( 'robots unchanged on private', "User-agent: *\nAllow: /", SEO_Studio_WP_Crawlers::filter( "User-agent: *\nAllow: /", false ) );

/* ---- bangla slug ---- */
reset_state();
ok( 'detects bangla', SEO_Studio_WP_Bangla_Slug::has_bangla( 'বাংলাদেশের হোটেল' ) );
ok( 'no bangla in english', ! SEO_Studio_WP_Bangla_Slug::has_bangla( 'Best hotel in Dhaka' ) );
same(
    'bangla slug preserved',
    'বাংলাদেশের-হোটেল',
    SEO_Studio_WP_Bangla_Slug::sanitize( '', 'বাংলাদেশের   হোটেল', 'save' )
);
same(
    'bangla slug fallback',
    'bangla-' . substr( md5( '৳' ), 0, 8 ),
    SEO_Studio_WP_Bangla_Slug::sanitize( '', '৳', 'save' )
);
same( 'english slug untouched', 'best-hotel', SEO_Studio_WP_Bangla_Slug::sanitize( 'best-hotel', 'Best hotel', 'save' ) );

/* ---- audit ---- */
reset_state();
putenv( 'SEO_STUDIO_API_KEY=env-key' );
same( 'env key wins', 'env-key', SEO_Studio_WP_Audit::api_key() );
putenv( 'SEO_STUDIO_API_KEY' );
$GLOBALS['seo_studio_test_options']['seo_studio_wp_api_key'] = 'option-key';
same( 'option key fallback', 'option-key', SEO_Studio_WP_Audit::api_key() );
ok( 'not configured without url', ! SEO_Studio_WP_Audit::is_configured() );
$GLOBALS['seo_studio_test_options']['seo_studio_wp_api_url'] = 'https://api.example.test/';
ok( 'configured with url and key', SEO_Studio_WP_Audit::is_configured() );
same( 'url normalised', 'https://api.example.test', SEO_Studio_WP_Audit::api_url() );

$GLOBALS['seo_studio_test_posts'][5] = (object) array( 'ID' => 5 );
$request = SEO_Studio_WP_Audit::build_request( 5 );
same( 'request url', 'https://example.test/hotel/5', $request['url'] );
same( 'request id', 5, $request['post_id'] );
same( 'request has no key', false, array_key_exists( 'api_key', $request ) );
same( 'missing post request', null, SEO_Studio_WP_Audit::build_request( 999 ) );

$fixture = file_get_contents( __DIR__ . '/fixtures/audit_response.json' );
$parsed = SEO_Studio_WP_Audit::parse_response( $fixture );
same( 'fixture status', 'measured', $parsed['status'] );
same( 'fixture score', 87.0, $parsed['score'] );
$unmeasured = SEO_Studio_WP_Audit::parse_response( '{"status":"ok"}' );
same( 'missing score is not measured', 'not measured', $unmeasured['status'] );
same( 'missing score is null', null, $unmeasured['score'] );
$malformed = SEO_Studio_WP_Audit::parse_response( 'not json' );
same( 'malformed is not measured', 'not measured', $malformed['status'] );
same( 'malformed score is null', null, $malformed['score'] );
contains( 'malformed has reason', $malformed['reason'], 'invalid response body' );

$not_measured = SEO_Studio_WP_Audit::parse_response(
    file_get_contents( __DIR__ . '/fixtures/audit_not_measured.json' )
);
same( 'explicit not_measured wins', 'not measured', $not_measured['status'] );
same( 'explicit not_measured score null', null, $not_measured['score'] );
contains( 'upstream reason preserved', $not_measured['reason'], 'blocked private target' );
$zero_guard = SEO_Studio_WP_Audit::parse_response( '{"status":"not_measured","score":0}' );
same( 'not_measured never becomes zero', null, $zero_guard['score'] );
$out_of_range = SEO_Studio_WP_Audit::parse_response( '{"status":"measured","score":140}' );
same( 'out of range score is not measured', 'not measured', $out_of_range['status'] );
same( 'out of range score null', null, $out_of_range['score'] );

$GLOBALS['seo_studio_test_http'] = array(
    'response' => array( 'code' => 200 ),
    'body' => $fixture,
);
$result = SEO_Studio_WP_Audit::audit( 5 );
same( 'audit stored status', 'measured', $result['status'] );
same( 'audit stored score', 87.0, get_post_meta( 5, '_seo_studio_audit' )['score'] );
$sent = $GLOBALS['seo_studio_test_http_requests'][0];
same( 'audit endpoint', 'https://api.example.test/v1/audit', $sent[0] );
ok( 'key sent in header only', isset( $sent[1]['headers']['Authorization'] ) && false === strpos( $sent[1]['body'], 'option-key' ) );

reset_state();
$GLOBALS['seo_studio_test_posts'][5] = (object) array( 'ID' => 5 );
$GLOBALS['seo_studio_test_options']['seo_studio_wp_api_url'] = 'https://api.example.test';
$GLOBALS['seo_studio_test_options']['seo_studio_wp_api_key'] = 'option-key';
$result = SEO_Studio_WP_Audit::audit( 5 );
same( 'failed upstream is not measured', 'not measured', $result['status'] );
same( 'failed upstream score null', null, $result['score'] );
contains( 'failed upstream has reason', $result['reason'], 'upstream request failed' );

reset_state();
$GLOBALS['seo_studio_test_posts'][5] = (object) array( 'ID' => 5 );
$GLOBALS['seo_studio_test_options']['seo_studio_wp_api_url'] = 'https://api.example.test';
$GLOBALS['seo_studio_test_options']['seo_studio_wp_api_key'] = 'option-key';
$GLOBALS['seo_studio_test_http'] = array( 'response' => array( 'code' => 401 ), 'body' => '' );
$result = SEO_Studio_WP_Audit::audit( 5 );
same( '401 is not measured', 'not measured', $result['status'] );
same( '401 score null', null, $result['score'] );
contains( '401 reason is auth', $result['reason'], 'authentication failed (HTTP 401)' );

reset_state();
$GLOBALS['seo_studio_test_posts'][5] = (object) array( 'ID' => 5 );
$GLOBALS['seo_studio_test_options']['seo_studio_wp_api_url'] = 'https://api.example.test';
$GLOBALS['seo_studio_test_options']['seo_studio_wp_api_key'] = 'option-key';
$GLOBALS['seo_studio_test_http'] = array( 'response' => array( 'code' => 503 ), 'body' => '' );
$result = SEO_Studio_WP_Audit::audit( 5 );
same( '503 is not measured', 'not measured', $result['status'] );
contains( '503 reason is labelled', $result['reason'], 'upstream HTTP 503' );

reset_state();
$GLOBALS['seo_studio_test_posts'][5] = (object) array( 'ID' => 5 );
$GLOBALS['seo_studio_test_options']['seo_studio_wp_api_url'] = 'https://api.example.test';
$GLOBALS['seo_studio_test_options']['seo_studio_wp_api_key'] = 'option-key';
$GLOBALS['seo_studio_test_http'] = array( 'response' => array( 'code' => 200 ), 'body' => file_get_contents( __DIR__ . '/fixtures/audit_not_measured.json' ) );
$result = SEO_Studio_WP_Audit::audit( 5 );
same( 'endpoint not_measured is persisted', 'not measured', get_post_meta( 5, '_seo_studio_audit' )['status'] );
same( 'endpoint not_measured score null', null, $result['score'] );

reset_state();
$GLOBALS['seo_studio_test_meta'][5]['_seo_studio_audit'] = array(
    'status' => 'not measured',
    'score'  => null,
    'reason' => 'authentication failed (HTTP 401)',
);
ob_start();
SEO_Studio_WP_Audit::render_meta_box( (object) array( 'ID' => 5 ) );
$box = ob_get_clean();
contains( 'meta box shows reason', $box, 'authentication failed (HTTP 401)' );
contains( 'meta box never shows zero', $box, 'Status: not measured' );
ok( 'meta box has no invented score', false === strpos( $box, 'Score: 0' ) );

reset_state();
$GLOBALS['seo_studio_test_current_user_can'] = false;
SEO_Studio_WP_Audit::ajax();
same( 'ajax auth failure status', 'not measured', $GLOBALS['seo_studio_test_json'][0]['status'] );
same( 'ajax auth failure code', 403, $GLOBALS['seo_studio_test_json'][1] );
contains( 'ajax auth failure reason', $GLOBALS['seo_studio_test_json'][0]['reason'], 'insufficient capability' );

/* ---- admin screen ---- */
reset_state();
ob_start();
SEO_Studio_WP_Admin::render();
$admin = ob_get_clean();
contains( 'admin has crawler policy', $admin, 'AI crawler policy' );
contains( 'admin has api url', $admin, 'seo_studio_wp_api_url' );
contains( 'admin has key field', $admin, 'type="password"' );

echo "\n";
if ( empty( $GLOBALS['seo_studio_test_failures'] ) ) {
    echo 'All ' . $GLOBALS['seo_studio_test_count'] . " tests passed.\n";
    exit( 0 );
}
echo count( $GLOBALS['seo_studio_test_failures'] ) . ' of '
    . $GLOBALS['seo_studio_test_count'] . " tests failed:\n";
foreach ( $GLOBALS['seo_studio_test_failures'] as $failure ) {
    echo ' - ' . $failure . "\n";
}
exit( 1 );
