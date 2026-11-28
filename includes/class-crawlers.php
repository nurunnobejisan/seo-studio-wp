<?php
/**
 * AI crawler control via a virtual robots.txt policy.
 *
 * The plugin does not claim to detect crawlers. It publishes an explicit,
 * machine-readable policy so site owners can choose which AI crawlers are
 * welcome. Rules are deterministic: one User-agent block per configured
 * crawler, with Disallow: / for "block" and Allow: / for "allow".
 *
 * @package SEO_Studio_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SEO_Studio_WP_Crawlers {

    /** Crawlers tracked by the settings screen. */
    public static function known_crawlers() {
        return array(
            'GPTBot'           => 'OpenAI',
            'OAI-SearchBot'    => 'OpenAI search',
            'ClaudeBot'        => 'Anthropic',
            'Claude-Web'       => 'Anthropic web',
            'PerplexityBot'    => 'Perplexity',
            'Google-Extended'  => 'Google AI training',
            'Applebot-Extended' => 'Apple AI training',
            'CCBot'            => 'Common Crawl',
            'Bytespider'       => 'ByteDance',
            'meta-externalagent' => 'Meta AI',
        );
    }

    public static function init() {
        add_filter( 'robots_txt', array( __CLASS__, 'filter' ), 10, 2 );
    }

    /**
     * Build deterministic robots rules from a policy map.
     *
     * @param array $policy Map of User-agent => 'allow' | 'block' | 'default'.
     * @return array Lines of robots.txt (no trailing newline).
     */
    public static function build( $policy ) {
        if ( ! is_array( $policy ) ) {
            $policy = array();
        }
        $known = self::known_crawlers();
        $lines = array();
        foreach ( $known as $agent => $label ) {
            $choice = isset( $policy[ $agent ] ) ? $policy[ $agent ] : 'default';
            if ( 'allow' !== $choice && 'block' !== $choice ) {
                // 'default' or unknown values are intentionally omitted:
                // no invented rule is published for a crawler we did not set.
                continue;
            }
            $lines[] = 'User-agent: ' . $agent;
            $lines[] = 'allow' === $choice ? 'Allow: /' : 'Disallow: /';
            $lines[] = '';
        }
        return $lines;
    }

    /**
     * Append the configured policy to WordPress robots.txt output.
     *
     * @param string $output Existing robots.txt content.
     * @param bool   $public Whether the site is public (WP passes this).
     * @return string
     */
    public static function filter( $output, $public = true ) {
        if ( ! $public ) {
            return $output;
        }
        $policy = get_option( 'seo_studio_wp_ai_crawlers', array() );
        $rules  = self::build( $policy );
        if ( empty( $rules ) ) {
            return $output;
        }
        $separator = ( '' === trim( (string) $output ) ) ? '' : "\n\n";
        return rtrim( (string) $output ) . $separator
            . "# SEO Studio AI crawler policy\n"
            . implode( "\n", $rules );
    }
}
