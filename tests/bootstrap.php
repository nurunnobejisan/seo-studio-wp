<?php
/**
 * Minimal WordPress stubs for unit tests.
 *
 * These are not a WordPress install. They provide exactly the functions the
 * plugin calls so pure logic can be tested without a database or web server.
 * HTTP responses come from queued recorded fixtures; no network is used.
 *
 * @package SEO_Studio_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
    define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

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

class WP_Error {
    public $code;
    public $message;
    public function __construct( $code = '', $message = '' ) {
        $this->code = $code;
        $this->message = $message;
    }
    public function get_error_code() {
        return $this->code;
    }
    public function get_error_message() {
        return $this->message;
    }
}

class WP_Query {
    private $index = -1;
    public $args;
    public function __construct( $args = array() ) {
        $this->args = $args;
    }
    public function have_posts() {
        return $this->index + 1 < count( $GLOBALS['seo_studio_test_query_posts'] );
    }
    public function the_post() {
        $this->index++;
        $post = $GLOBALS['seo_studio_test_query_posts'][ $this->index ];
        $GLOBALS['seo_studio_test_current_post_id'] = is_object( $post ) && isset( $post->ID ) ? $post->ID : 0;
    }
}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
    $GLOBALS['seo_studio_test_actions'][] = array( $hook, $callback, $priority, $accepted_args );
}
function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
    $GLOBALS['seo_studio_test_filters'][] = array( $hook, $callback, $priority, $accepted_args );
}
function register_activation_hook( $file, $callback ) {}
function register_deactivation_hook( $file, $callback ) {}
function plugin_dir_path( $file ) {
    return dirname( $file ) . '/';
}
function plugin_dir_url( $file ) {
    return 'https://example.test/wp-content/plugins/seo-studio-wp/';
}

function get_option( $name, $default = false ) {
    return array_key_exists( $name, $GLOBALS['seo_studio_test_options'] )
        ? $GLOBALS['seo_studio_test_options'][ $name ]
        : $default;
}
function update_option( $name, $value ) {
    $GLOBALS['seo_studio_test_options'][ $name ] = $value;
    return true;
}
function register_setting( $group, $name, $args = array() ) {}
function settings_fields( $group ) {
    echo '<input type="hidden" name="option_page" value="' . esc_attr( $group ) . '" />';
}
function submit_button() {
    echo '<button type="submit">Save</button>';
}
function current_user_can( $capability ) {
    return (bool) $GLOBALS['seo_studio_test_current_user_can'];
}
function esc_attr( $value ) {
    return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}
function esc_html( $value ) {
    return htmlspecialchars( (string) $value, ENT_QUOTES, 'UTF-8' );
}
function sanitize_text_field( $value ) {
    return trim( strip_tags( (string) $value ) );
}
function selected( $a, $b, $echo = true ) {
    $out = ( (string) $a === (string) $b ) ? ' selected="selected"' : '';
    if ( $echo ) {
        echo $out;
    }
    return $out;
}

function get_bloginfo( $key = 'name' ) {
    if ( 'name' === $key ) {
        return 'Example Hotel';
    }
    return 'Bangla AI visibility test site';
}
function home_url( $path = '/' ) {
    return 'https://example.test' . $path;
}
function is_singular() {
    return true;
}
function get_the_title() {
    return 'Pan Pacific Sonargaon Dhaka';
}
function get_permalink( $post_id = 0 ) {
    if ( ! $post_id && isset( $GLOBALS['seo_studio_test_current_post_id'] ) ) {
        $post_id = $GLOBALS['seo_studio_test_current_post_id'];
    }
    return 'https://example.test/hotel/' . (int) $post_id;
}
function get_the_excerpt() {
    return 'A hotel in Dhaka.';
}
function wp_json_encode( $data ) {
    return json_encode( $data );
}
function wp_is_post_revision( $post_id ) {
    return false;
}
function wp_is_post_autosave( $post_id ) {
    return false;
}
function wp_reset_postdata() {}

function get_post( $post_id ) {
    return isset( $GLOBALS['seo_studio_test_posts'][ $post_id ] )
        ? $GLOBALS['seo_studio_test_posts'][ $post_id ]
        : null;
}
function update_post_meta( $post_id, $key, $value ) {
    $GLOBALS['seo_studio_test_meta'][ $post_id ][ $key ] = $value;
    return true;
}
function get_post_meta( $post_id, $key, $default = '' ) {
    return isset( $GLOBALS['seo_studio_test_meta'][ $post_id ][ $key ] )
        ? $GLOBALS['seo_studio_test_meta'][ $post_id ][ $key ]
        : $default;
}

function wp_remote_post( $url, $args = array() ) {
    $GLOBALS['seo_studio_test_http_requests'][] = array( $url, $args );
    return null === $GLOBALS['seo_studio_test_http']
        ? new WP_Error( 'no_fixture', 'No recorded response queued' )
        : $GLOBALS['seo_studio_test_http'];
}
function is_wp_error( $thing ) {
    return $thing instanceof WP_Error;
}
function wp_remote_retrieve_response_code( $response ) {
    return isset( $response['response']['code'] ) ? $response['response']['code'] : 0;
}
function wp_remote_retrieve_body( $response ) {
    return isset( $response['body'] ) ? $response['body'] : '';
}

function check_ajax_referer( $action, $query_arg = false ) {
    return true;
}
function wp_send_json( $data, $status_code = null ) {
    $GLOBALS['seo_studio_test_json'] = array( $data, $status_code );
}
function add_meta_box( $id, $title, $callback, $screen, $context = 'advanced' ) {
    $GLOBALS['seo_studio_test_actions'][] = array( 'meta_box', $id, $screen );
}
function wp_enqueue_script( $handle, $src = '', $deps = array(), $version = false, $footer = false ) {
    $GLOBALS['seo_studio_test_actions'][] = array( 'script', $handle, $src );
}
function wp_nonce_field( $action, $name ) {
    echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="test-nonce" />';
}
