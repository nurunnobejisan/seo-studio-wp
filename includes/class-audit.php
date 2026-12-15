<?php
/**
 * Optional SEO Studio audit button.
 *
 * Disabled by default: the button only appears when both an API URL and a
 * key are configured. The key is read from the environment first, then from
 * a WordPress option set in Settings > SEO Studio. It is never read from a
 * request and never printed in the admin UI.
 *
 * Results are labelled. A missing or malformed score is reported as
 * "not measured" — the plugin never invents a number.
 *
 * @package SEO_Studio_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SEO_Studio_WP_Audit {

    public static function init() {
        add_action( 'add_meta_boxes', array( __CLASS__, 'meta_box' ) );
        add_action( 'admin_enqueue_scripts', array( __CLASS__, 'scripts' ) );
        add_action( 'wp_ajax_seo_studio_audit', array( __CLASS__, 'ajax' ) );
    }

    /** API key from env first, then saved option. Never from the request. */
    public static function api_key() {
        $env = getenv( 'SEO_STUDIO_API_KEY' );
        if ( is_string( $env ) && '' !== trim( $env ) ) {
            return trim( $env );
        }
        return (string) get_option( 'seo_studio_wp_api_key', '' );
    }

    public static function api_url() {
        return rtrim( (string) get_option( 'seo_studio_wp_api_url', '' ), '/' );
    }

    public static function is_configured() {
        return '' !== self::api_key() && '' !== self::api_url();
    }

    /**
     * Request payload for a post. Only a URL and an ID are sent.
     *
     * @param int $post_id
     * @return array|null
     */
    public static function build_request( $post_id ) {
        $post = get_post( (int) $post_id );
        if ( ! $post ) {
            return null;
        }
        return array(
            'url'     => get_permalink( (int) $post_id ),
            'post_id' => (int) $post_id,
        );
    }

    /**
     * Turn an upstream JSON body into a labelled result.
     *
     * @param string $body Raw response body.
     * @return array {status, score, raw}
     */
    public static function parse_response( $body ) {
        $data = json_decode( (string) $body, true );
        $score = null;
        if ( is_array( $data ) && isset( $data['score'] ) && is_numeric( $data['score'] ) ) {
            $score = (float) $data['score'];
        }
        return array(
            'status' => null === $score ? 'not measured' : 'measured',
            'score'  => $score,
            'raw'    => is_array( $data ) ? $data : null,
        );
    }

    /**
     * Run an audit and persist the labelled result on the post.
     *
     * @param int $post_id
     * @return array {status, score, raw}
     */
    public static function audit( $post_id ) {
        $request = self::build_request( $post_id );
        if ( ! self::is_configured() || null === $request ) {
            $result = array( 'status' => 'not measured', 'score' => null, 'raw' => null );
            update_post_meta( (int) $post_id, '_seo_studio_audit', $result );
            return $result;
        }

        $response = wp_remote_post(
            self::api_url() . '/v1/audit',
            array(
                'timeout' => 20,
                'headers' => array(
                    'Authorization' => 'Bearer ' . self::api_key(),
                    'Content-Type'  => 'application/json',
                ),
                'body' => wp_json_encode( $request ),
            )
        );

        if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
            $result = array( 'status' => 'not measured', 'score' => null, 'raw' => null );
        } else {
            $result = self::parse_response( wp_remote_retrieve_body( $response ) );
        }

        update_post_meta( (int) $post_id, '_seo_studio_audit', $result );
        return $result;
    }

    public static function meta_box() {
        if ( ! self::is_configured() ) {
            return;
        }
        add_meta_box(
            'seo_studio_audit',
            'SEO Studio audit',
            array( __CLASS__, 'render_meta_box' ),
            array( 'post', 'page' ),
            'side'
        );
    }

    public static function render_meta_box( $post ) {
        $saved = get_post_meta( $post->ID, '_seo_studio_audit', true );
        if ( ! is_array( $saved ) ) {
            $saved = array( 'status' => 'not measured', 'score' => null );
        }
        wp_nonce_field( 'seo_studio_audit', 'nonce' );
        echo '<p><button type="button" class="button" id="seo-studio-audit-run" data-post="'
            . esc_attr( (string) $post->ID ) . '">Run SEO Studio audit</button></p>';
        echo '<p>Status: ' . esc_html( (string) $saved['status'] ) . '</p>';
        if ( null !== $saved['score'] ) {
            echo '<p>Score: ' . esc_html( (string) $saved['score'] ) . '</p>';
        }
    }

    public static function scripts( $hook ) {
        if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || ! self::is_configured() ) {
            return;
        }
        wp_enqueue_script(
            'seo-studio-audit',
            SEO_STUDIO_WP_URL . 'assets/audit.js',
            array( 'jquery' ),
            SEO_STUDIO_WP_VERSION,
            true
        );
    }

    public static function ajax() {
        check_ajax_referer( 'seo_studio_audit', 'nonce' );
        $post_id = isset( $_POST['post_id'] ) ? absint( wp_unslash( $_POST['post_id'] ) ) : 0;
        if ( $post_id <= 0 || ! current_user_can( 'edit_post', $post_id ) ) {
            wp_send_json( array( 'status' => 'not measured', 'score' => null ), 403 );
            return;
        }
        wp_send_json( self::audit( $post_id ) );
    }
}
