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
        register_setting( 'seo_studio_wp_group', 'seo_studio_wp_llms_sections' );
        register_setting( 'seo_studio_wp_group', 'seo_studio_wp_llms_recent_count', array( 'type' => 'integer' ) );
        register_setting( 'seo_studio_wp_group', 'seo_studio_wp_schema_enabled' );
        register_setting( 'seo_studio_wp_group', 'seo_studio_wp_faqs' );
        register_setting( 'seo_studio_wp_group', 'seo_studio_wp_api_key' );
        register_setting( 'seo_studio_wp_group', 'seo_studio_wp_api_url' );
        register_setting( 'seo_studio_wp_group', 'seo_studio_wp_ai_crawlers' );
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
                        <th scope="row">Recent posts in llms.txt</th>
                        <td><input type="number" name="seo_studio_wp_llms_recent_count" value="<?php echo esc_attr( get_option( 'seo_studio_wp_llms_recent_count', 10 ) ); ?>" /></td>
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
