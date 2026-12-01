<?php
/**
 * llms.txt generator.
 *
 * @package SEO_Studio_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SEO_Studio_WP_Llms_Txt {

    public static function init() {
        add_action( 'save_post', array( __CLASS__, 'on_publish' ), 10, 3 );
        add_action( 'template_redirect', array( __CLASS__, 'serve' ) );
        add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
    }

    public static function query_vars( $vars ) {
        $vars[] = 'seo_studio_llms';
        return $vars;
    }

    /**
     * Build llms.txt content from configurable sections.
     *
     * @param array $sections Optional override; defaults to stored options.
     * @return string
     */
    public static function build( $sections = null ) {
        if ( null === $sections ) {
            $sections = get_option( 'seo_studio_wp_llms_sections', self::default_sections() );
        }
        $lines = array();
        $lines[] = '# ' . get_bloginfo( 'name' );
        $lines[] = '';
        $lines[] = '> ' . get_bloginfo( 'description' );
        $lines[] = '';

        foreach ( $sections as $section ) {
            $title = isset( $section['title'] ) ? $section['title'] : '';
            $content = isset( $section['content'] ) ? $section['content'] : '';
            if ( '' === trim( $title ) && '' === trim( $content ) ) {
                continue;
            }
            if ( '' !== trim( $title ) ) {
                $lines[] = '## ' . $title;
            }
            if ( '' !== trim( $content ) ) {
                $lines[] = $content;
            }
            $lines[] = '';
        }

        // Auto-append recent posts (configurable count).
        $count = (int) get_option( 'seo_studio_wp_llms_recent_count', 10 );
        if ( $count > 0 ) {
            $lines[] = '## Recent posts';
            $q = new WP_Query( array(
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => $count,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ) );
            while ( $q->have_posts() ) {
                $q->the_post();
                $lines[] = '- [' . get_the_title() . '](' . get_permalink() . ')';
            }
            wp_reset_postdata();
            $lines[] = '';
        }

        return implode( "\n", $lines );
    }

    public static function default_sections() {
        return array(
            array( 'title' => 'About', 'content' => 'This site is powered by SEO Studio.' ),
            array( 'title' => 'Contact', 'content' => 'Email: contact@example.com' ),
        );
    }

    public static function on_publish( $post_id, $post, $update ) {
        if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
            return;
        }
        if ( 'publish' !== $post->post_status ) {
            return;
        }
        update_option( 'seo_studio_wp_llms_txt', self::build() );
    }

    public static function serve() {
        if ( ! isset( $_SERVER['REQUEST_URI'] ) ) {
            return;
        }
        $request_uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
        $path        = wp_parse_url( $request_uri, PHP_URL_PATH );
        if ( '/llms.txt' !== $path ) {
            return;
        }
        $content = get_option( 'seo_studio_wp_llms_txt', '' );
        if ( '' === $content ) {
            $content = self::build();
            update_option( 'seo_studio_wp_llms_txt', $content );
        }
        header( 'Content-Type: text/plain; charset=utf-8' );
        echo $content;
        exit;
    }
}
