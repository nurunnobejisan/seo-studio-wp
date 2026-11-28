<?php
/**
 * Bangla slug fixer.
 *
 * WordPress may produce an empty or mangled post_name for a Bangla-only
 * title. This filter keeps Bengali-script characters in the slug (WordPress
 * supports Unicode slugs), normalises whitespace to hyphens, and falls back
 * to a deterministic `bangla-<hash>` token when nothing readable remains.
 * No transliteration is invented: Bangla stays Bangla.
 *
 * @package SEO_Studio_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SEO_Studio_WP_Bangla_Slug {

    public static function init() {
        add_filter( 'sanitize_title', array( __CLASS__, 'sanitize' ), 5, 3 );
    }

    /**
     * Whether the string contains Bengali-script characters.
     *
     * @param string $value
     * @return bool
     */
    public static function has_bangla( $value ) {
        // Match the Bengali Unicode block, which is stable across PCRE versions.
        return (bool) preg_match( '/[\x{0980}-\x{09FF}]/u', (string) $value );
    }

    /**
     * Filter callback for sanitize_title.
     *
     * @param string $slug    WordPress candidate slug.
     * @param string $raw     Raw title before sanitisation.
     * @param string $context 'save' or 'query'.
     * @return string
     */
    public static function sanitize( $slug, $raw = '', $context = 'save' ) {
        if ( ! self::has_bangla( $raw ) ) {
            return $slug;
        }

        // Work from the raw title so an empty WP candidate can be repaired.
        $value = strtolower( trim( (string) $raw ) );
        $value = preg_replace( '/[\s_]+/u', '-', $value );
        // Keep letters, vowel marks and numbers (any script) plus hyphens.
        $value = preg_replace( '/[^\p{L}\p{M}\p{N}a-z0-9-]+/u', '', $value );
        $value = preg_replace( '/-+/', '-', $value );
        $value = trim( $value, '-' );

        if ( '' === $value ) {
            // Deterministic, non-fabricated fallback derived from the title.
            $value = 'bangla-' . substr( md5( (string) $raw ), 0, 8 );
        }
        return $value;
    }
}
