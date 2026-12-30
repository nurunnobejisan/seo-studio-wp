<?php
/**
 * Admin settings screen.
 *
 * @package SEO_Studio_WP
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SEO_Studio_WP_Admin {

    public static function init() {
        add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
        add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
    }

    public static function activate() {
        if ( false === get_option( 'seo_studio_wp_llms_sections' ) ) {
            update_option( 'seo_studio_wp_llms_sections', SEO_Studio_WP_Llms_Txt::default_sections() );
        }
    }

    public static function deactivate() {
        // Intentionally keep options so re-activation preserves config.
    }

    public static function menu() {
        add_options_page(
            'SEO Studio',
            'SEO Studio',
            'manage_options',
            'seo-studio-wp',
            array( __CLASS__, 'render' )
        );
    }

    public static function register_settings() {
        register_setting(
            'seo_studio_wp_group',
            'seo_studio_wp_llms_sections',
            array( 'sanitize_callback' => array( __CLASS__, 'sanitize_llms_sections' ) )
        );
        register_setting(
            'seo_studio_wp_group',
            'seo_studio_wp_llms_recent_count',
            array(
                'type'              => 'integer',
                'sanitize_callback' => array( __CLASS__, 'sanitize_recent_count' ),
            )
        );
        register_setting(
            'seo_studio_wp_group',
            'seo_studio_wp_schema_enabled',
            array( 'sanitize_callback' => array( __CLASS__, 'sanitize_schema_enabled' ) )
        );
        register_setting(
            'seo_studio_wp_group',
            'seo_studio_wp_faqs',
            array( 'sanitize_callback' => array( __CLASS__, 'sanitize_faqs' ) )
        );
        register_setting(
            'seo_studio_wp_group',
            'seo_studio_wp_api_key',
            array( 'sanitize_callback' => 'sanitize_text_field' )
        );
        register_setting(
            'seo_studio_wp_group',
            'seo_studio_wp_api_url',
            array( 'sanitize_callback' => 'esc_url_raw' )
        );
        register_setting(
            'seo_studio_wp_group',
            'seo_studio_wp_ai_crawlers',
            array( 'sanitize_callback' => array( __CLASS__, 'sanitize_ai_crawlers' ) )
        );
    }

    /**
     * Sanitize recent-post count for llms.txt (clamped 0..100).
     *
     * @param mixed $value Raw option value.
     * @return int
     */
    public static function sanitize_recent_count( $value ) {
        $count = absint( $value );
        return min( 100, $count );
    }

    /**
     * Sanitize llms.txt sections list.
     *
     * @param mixed $value Raw sections array.
     * @return array
     */
    public static function sanitize_llms_sections( $value ) {
        if ( ! is_array( $value ) ) {
            return array();
        }
        $clean = array();
        foreach ( $value as $section ) {
            if ( ! is_array( $section ) ) {
                continue;
            }
            $clean[] = array(
                'title'   => isset( $section['title'] ) ? sanitize_text_field( (string) $section['title'] ) : '',
                'content' => isset( $section['content'] ) ? sanitize_textarea_field( (string) $section['content'] ) : '',
            );
        }
        return $clean;
    }

    /**
     * Sanitize enabled JSON-LD schema types from comma-separated string or array.
     *
     * @param mixed $value Raw option value.
     * @return array
     */
    public static function sanitize_schema_enabled( $value ) {
        $allowed = array( 'Organization', 'BreadcrumbList', 'Hotel', 'LodgingBusiness', 'LocalBusiness', 'FAQPage' );
        $items   = is_array( $value ) ? $value : explode( ',', (string) $value );
        $clean   = array();
        foreach ( $items as $item ) {
            $type = sanitize_text_field( trim( (string) $item ) );
            if ( '' !== $type && in_array( $type, $allowed, true ) && ! in_array( $type, $clean, true ) ) {
                $clean[] = $type;
            }
        }
        return $clean;
    }

    /**
     * Sanitize FAQ entries.
     *
     * @param mixed $value Raw FAQ array.
     * @return array
     */
    public static function sanitize_faqs( $value ) {
        if ( ! is_array( $value ) ) {
            return array();
        }
        $clean = array();
        foreach ( $value as $faq ) {
            if ( ! is_array( $faq ) ) {
                continue;
            }
            $q = isset( $faq['q'] ) ? sanitize_text_field( (string) $faq['q'] ) : '';
            $a = isset( $faq['a'] ) ? sanitize_textarea_field( (string) $faq['a'] ) : '';
            if ( '' !== $q && '' !== $a ) {
                $clean[] = array( 'q' => $q, 'a' => $a );
            }
        }
        return $clean;
    }

    /**
     * Sanitize AI crawler policy map against known crawlers and allowed actions.
     *
     * @param mixed $value Raw policy map.
     * @return array
     */
    public static function sanitize_ai_crawlers( $value ) {
        if ( ! is_array( $value ) ) {
            return array();
        }
        $known = SEO_Studio_WP_Crawlers::known_crawlers();
        $clean = array();
        foreach ( $known as $agent => $label ) {
            $choice = isset( $value[ $agent ] ) ? sanitize_key( (string) $value[ $agent ] ) : 'default';
            if ( in_array( $choice, array( 'default', 'allow', 'block' ), true ) ) {
                $clean[ $agent ] = $choice;
            }
        }
        return $clean;
    }

    public static function render() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1>SEO Studio</h1>
            <form method="post" action="options.php">
                <?php settings_fields( 'seo_studio_wp_group' ); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="seo_studio_wp_llms_recent_count">Recent posts in llms.txt</label></th>
                        <td>
                            <input type="number" id="seo_studio_wp_llms_recent_count" name="seo_studio_wp_llms_recent_count" min="0" max="100" step="1" value="<?php echo esc_attr( get_option( 'seo_studio_wp_llms_recent_count', 10 ) ); ?>" />
                            <p class="description">How many recent posts llms.txt lists (0 to 100). Set 0 to leave the recent posts list out.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Enabled schema types (comma)</th>
                        <td><input type="text" name="seo_studio_wp_schema_enabled" value="<?php echo esc_attr( implode( ',', (array) get_option( 'seo_studio_wp_schema_enabled', array() ) ) ); ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row">SEO Studio API URL (optional)</th>
                        <td><input type="url" name="seo_studio_wp_api_url" value="<?php echo esc_attr( get_option( 'seo_studio_wp_api_url', '' ) ); ?>" placeholder="https://api.example.com" /></td>
                    </tr>
                    <tr>
                        <th scope="row">SEO Studio API key (optional)</th>
                        <td><input type="password" name="seo_studio_wp_api_key" value="<?php echo esc_attr( get_option( 'seo_studio_wp_api_key', '' ) ); ?>" /></td>
                    </tr>
                    <tr>
                        <th scope="row">AI crawler policy</th>
                        <td>
                            <?php
                            $policy = (array) get_option( 'seo_studio_wp_ai_crawlers', array() );
                            foreach ( SEO_Studio_WP_Crawlers::known_crawlers() as $agent => $label ) : ?>
                                <label>
                                    <?php echo esc_html( $agent ); ?>
                                    <select name="seo_studio_wp_ai_crawlers[<?php echo esc_attr( $agent ); ?>]">
                                        <?php
                                        $current = isset( $policy[ $agent ] ) ? $policy[ $agent ] : 'default';
                                        foreach ( array( 'default', 'allow', 'block' ) as $option_value ) :
                                        ?>
                                            <option value="<?php echo esc_attr( $option_value ); ?>"
                                                <?php selected( $current, $option_value ); ?>>
                                                <?php echo esc_html( $option_value ); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </label><br />
                            <?php endforeach; ?>
                            <p class="description">Only explicitly allowed or blocked crawlers are published in robots.txt.</p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
