<?php
/**
 * JSON-LD schema output.
 *
 * @package SEO_Studio_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SEO_Studio_WP_Schema {

    public static function init() {
        add_action( 'wp_head', array( __CLASS__, 'output' ), 5 );
    }

    public static function output() {
        $enabled = get_option( 'seo_studio_wp_schema_enabled', array() );
        if ( ! is_array( $enabled ) ) {
            $enabled = array();
        }
        $types = array( 'Organization', 'WebSite', 'BreadcrumbList', 'Hotel', 'LocalBusiness', 'FAQPage' );
        foreach ( $types as $type ) {
            if ( ! in_array( $type, $enabled, true ) && ! empty( $enabled ) ) {
                // If settings exist, respect them; otherwise emit Organization + BreadcrumbList.
                continue;
            }
            $json = self::build( $type );
            if ( null === $json ) {
                continue;
            }
            echo '<script type="application/ld+json">' . wp_json_encode( $json, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
        }
    }

    public static function build( $type ) {
        switch ( $type ) {
            case 'Organization':
                return array(
                    '@context' => 'https://schema.org',
                    '@type'    => 'Organization',
                    'name'     => get_bloginfo( 'name' ),
                    'url'      => home_url( '/' ),
                    'description' => get_bloginfo( 'description' ),
                );
            case 'WebSite':
                return array(
                    '@context' => 'https://schema.org',
                    '@type'    => 'WebSite',
                    'name'     => get_bloginfo( 'name' ),
                    'url'      => home_url( '/' ),
                    'potentialAction' => array(
                        '@type'       => 'SearchAction',
                        'target'      => array(
                            '@type'       => 'EntryPoint',
                            'urlTemplate' => home_url( '/?s={search_term_string}' ),
                        ),
                        'query-input' => 'required name=search_term_string',
                    ),
                );
            case 'BreadcrumbList':
                if ( ! is_singular() ) {
                    return null;
                }
                return array(
                    '@context' => 'https://schema.org',
                    '@type'    => 'BreadcrumbList',
                    'itemListElement' => array(
                        array(
                            '@type'    => 'ListItem',
                            'position' => 1,
                            'name'     => get_bloginfo( 'name' ),
                            'item'     => home_url( '/' ),
                        ),
                        array(
                            '@type'    => 'ListItem',
                            'position' => 2,
                            'name'     => get_the_title(),
                            'item'     => get_permalink(),
                        ),
                    ),
                );
            case 'Hotel':
            case 'LodgingBusiness':
                if ( ! is_singular() ) {
                    return null;
                }
                return array(
                    '@context' => 'https://schema.org',
                    '@type'    => 'Hotel',
                    'name'     => get_the_title(),
                    'url'      => get_permalink(),
                    'description' => get_the_excerpt(),
                );
            case 'LocalBusiness':
                return array(
                    '@context' => 'https://schema.org',
                    '@type'    => 'LocalBusiness',
                    'name'     => get_bloginfo( 'name' ),
                    'url'      => home_url( '/' ),
                );
            case 'FAQPage':
                $faqs = get_option( 'seo_studio_wp_faqs', array() );
                if ( empty( $faqs ) ) {
                    return null;
                }
                $entities = array();
                foreach ( $faqs as $faq ) {
                    $entities[] = array(
                        '@type'          => 'Question',
                        'name'           => isset( $faq['q'] ) ? $faq['q'] : '',
                        'acceptedAnswer' => array(
                            '@type' => 'Answer',
                            'text'  => isset( $faq['a'] ) ? $faq['a'] : '',
                        ),
                    );
                }
                return array(
                    '@context' => 'https://schema.org',
                    '@type'    => 'FAQPage',
                    'mainEntity' => $entities,
                );
            default:
                return null;
        }
    }

    /**
     * Basic validation against schema.org required fields.
     *
     * @param array $jsonld
     * @return array List of missing required fields (empty = valid).
     */
    public static function validate( $jsonld ) {
        $required = array(
            'Organization'     => array( 'name', 'url' ),
            'WebSite'          => array( 'name', 'url', 'potentialAction' ),
            'BreadcrumbList'   => array( 'itemListElement' ),
            'Hotel'            => array( 'name', 'url' ),
            'LocalBusiness'    => array( 'name', 'url' ),
            'FAQPage'          => array( 'mainEntity' ),
        );
        $type = isset( $jsonld['@type'] ) ? $jsonld['@type'] : '';
        if ( ! isset( $required[ $type ] ) ) {
            return array();
        }
        $missing = array();
        foreach ( $required[ $type ] as $field ) {
            if ( ! isset( $jsonld[ $field ] ) || '' === $jsonld[ $field ] ) {
                $missing[] = $field;
            }
        }
        return $missing;
    }
}
