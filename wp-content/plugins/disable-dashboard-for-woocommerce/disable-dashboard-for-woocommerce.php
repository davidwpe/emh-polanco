<?php

/**
 * Plugin Name: Disable Bloat for WordPress & WooCommerce
 * Plugin URI: https://rocksolidplugins.com/plugins/disable-bloat/
 * Description: All-in-One solution to speed up your WordPress & WooCommerce. Remove unnecessary features and make your site faster and cleaner.
 * Version: 4.6.1
 * Author: Disable Bloat
 * Developer: Disable Bloat
 * Author URI: https://rocksolidplugins.com/
 * Text Domain: disable-dashboard-for-woocommerce
 * Domain Path: /languages
 * Requires at least: 4.5
 * Tested up to: 7.1
 * Requires PHP: 5.6
 * WC requires at least: 4.0
 * WC tested up to: 11.2
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 */
if ( !defined( 'ABSPATH' ) ) {
    exit;
}
if ( !defined( 'WCBLOAT_VERSION' ) ) {
    define( 'WCBLOAT_VERSION', '4.6.1' );
}
if ( !defined( 'WCBLOAT_PLUGIN_FILE' ) ) {
    define( 'WCBLOAT_PLUGIN_FILE', __FILE__ );
}
if ( !defined( 'WCBLOAT_PLUGIN_BASENAME' ) ) {
    define( 'WCBLOAT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
}
// Whether this site is asked to opt in to Freemius (the "Allow & Continue / Skip" screen after activation).
// Decided once, the first time this version loads: a site that has never run the plugin is asked, a site that
// already ran it stays anonymous until an admin accepts the notice in disable-bloat-optin-notice.php. Multisite
// always stays anonymous.
if ( !function_exists( 'wcbloat_fs_optin_enabled' ) ) {
    function wcbloat_fs_optin_enabled() {
        $state = get_option( 'wcbloat_fs_optin' );
        if ( false === $state ) {
            global $wpdb;
            $accounts = get_option( 'fs_accounts' );
            $known = is_array( $accounts ) && isset( $accounts['plugin_data'] ) && is_array( $accounts['plugin_data'] ) && (isset( $accounts['plugin_data']['disable-dashboard-for-woocommerce'] ) || isset( $accounts['plugin_data']['disable-dashboard-for-woocommerce-pro'] ));
            $settings = $wpdb->get_var( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'wcbloat\\_%' LIMIT 1" );
            $state = ( is_multisite() || $known || !empty( $settings ) ? 'no' : 'yes' );
            add_option(
                'wcbloat_fs_optin',
                $state,
                '',
                false
            );
        }
        return 'yes' === $state;
    }

}
if ( function_exists( 'wcbloat_fs' ) ) {
    wcbloat_fs()->set_basename( false, __FILE__ );
} else {
    // DO NOT REMOVE THIS IF, IT IS ESSENTIAL FOR THE `function_exists` CALL ABOVE TO PROPERLY WORK.
    if ( !function_exists( 'wcbloat_fs' ) ) {
        // Actual Freemius integration snippet
        if ( !function_exists( 'wcbloat_fs' ) ) {
            // Create a helper function for easy SDK access.
            function wcbloat_fs() {
                global $wcbloat_fs;
                if ( !isset( $wcbloat_fs ) ) {
                    // Activate multisite network integration.
                    if ( !defined( 'WP_FS__PRODUCT_10157_MULTISITE' ) ) {
                        define( 'WP_FS__PRODUCT_10157_MULTISITE', true );
                    }
                    // Include Freemius SDK.
                    require_once dirname( __FILE__ ) . '/includes/freemius/start.php';
                    $wcbloat_fs = fs_dynamic_init( array(
                        'id'               => '10157',
                        'slug'             => 'disable-dashboard-for-woocommerce',
                        'premium_slug'     => 'disable-dashboard-for-woocommerce-pro',
                        'type'             => 'plugin',
                        'public_key'       => 'pk_16f665643a809fd13e01f8a3d1381',
                        'is_premium'       => false,
                        'premium_suffix'   => 'PRO',
                        'has_addons'       => false,
                        'has_paid_plans'   => true,
                        'menu'             => array_merge( 
                            // The opt-in screen is shown in place of the settings page, so Freemius has to know where that is
                            ( wcbloat_fs_optin_enabled() ? array(
                                'slug'   => 'disable-bloat',
                                'parent' => array(
                                    'slug' => 'options-general.php',
                                ),
                            ) : array() ),
                            array(
                                'contact' => false,
                                'support' => false,
                                'account' => false,
                                'pricing' => false,
                            )
                         ),
                        'pricing'          => false,
                        'anonymous_mode'   => !wcbloat_fs_optin_enabled(),
                        'is_live'          => true,
                        'is_org_compliant' => true,
                    ) );
                }
                return $wcbloat_fs;
            }

            // Init Freemius.
            wcbloat_fs();
            // Signal that SDK was initiated.
            do_action( 'wcbloat_fs_loaded' );
        }
        if ( function_exists( 'fs_override_i18n' ) && !wcbloat_fs_optin_enabled() ) {
            fs_override_i18n( array(
                'opt-in' => '',
            ), 'disable-dashboard-for-woocommerce' );
        }
        wcbloat_fs()->add_filter( 'default_to_anonymous_feedback', '__return_true' );
        wcbloat_fs()->add_filter( 'hide_freemius_powered_by', '__return_true' );
        wcbloat_fs()->add_filter( 'hide_billing_and_payments_info', '__return_true' );
        // Pricing and checkout stay inside WordPress (Freemius's own pricing page), so a coupon in the link
        // reaches the checkout. They used to be sent to the website.
        // Show annual prices per year on that page, not as a monthly equivalent
        wcbloat_fs()->add_filter( 'pricing/show_annual_in_monthly', '__return_false' );
        // Dress that page like the pricing table on rocksolidplugins.com (assets/css/rsp-pricing.css; CSS only)
        function wcbloat_pricing_css_path() {
            // plugin_basename() keeps the path inside the plugins folder when the plugin is symlinked
            return WP_PLUGIN_DIR . '/' . dirname( plugin_basename( __FILE__ ) ) . '/assets/css/rsp-pricing.css?v=' . WCBLOAT_VERSION;
        }

        wcbloat_fs()->add_filter( 'pricing/css_path', 'wcbloat_pricing_css_path' );
        // Opt-In Icon Customization
        function wcbloat_custom_plugin_icon() {
            return dirname( __FILE__ ) . '/assets/img/disable-dashboard-for-woocommerce.png';
        }

        wcbloat_fs()->add_filter( 'plugin_icon', 'wcbloat_custom_plugin_icon' );
        wcbloat_fs()->add_filter( 'show_deactivation_feedback_form', '__return_false' );
        wcbloat_fs()->override_i18n( array(
            'woot'    => __( 'Done' ),
            'yee-haw' => __( 'Done' ),
        ) );
        // Freemius END
        // load plugin text domain
        function wcbloat_init() {
            load_plugin_textdomain( 'disable-dashboard-for-woocommerce', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
        }

        // Load the text domain on init: loading it on plugins_loaded triggers _load_textdomain_just_in_time notices since WP 6.7
        add_action( 'init', 'wcbloat_init' );
        // Prefer the translations bundled in /languages over WordPress.org language packs, which WordPress
        // loads first and which are less complete. Locales without a bundled file keep using the language pack.
        // Since WP 6.5 the .l10n.php file next to the filtered .mo is tried first.
        function wcbloat_prefer_bundled_translations(  $mofile, $domain  ) {
            if ( 'disable-dashboard-for-woocommerce' !== $domain ) {
                return $mofile;
            }
            $bundled = __DIR__ . '/languages/' . basename( $mofile );
            return ( is_readable( $bundled ) ? $bundled : $mofile );
        }

        add_filter(
            'load_textdomain_mofile',
            'wcbloat_prefer_bundled_translations',
            10,
            2
        );
        // Links on Plugins screen
        function wcbloat_action_links(  $links  ) {
            $custom_links = ['<a href="' . admin_url( 'options-general.php?page=disable-bloat' ) . '">' . __( 'Settings' ) . '</a>'];
            $custom_links[] = '<a href="' . esc_url( wcbloat_fs()->pricing_url() ) . '"><b>' . __( 'Upgrade', 'disable-dashboard-for-woocommerce' ) . '</b></a>';
            return array_merge( $custom_links, $links );
        }

        add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'wcbloat_action_links' );
    }
    // Add CSS and JS to the plugin settings screens
    function wcbloat_custom_wp_admin_assets() {
        if ( function_exists( 'get_current_screen' ) ) {
            $screen = get_current_screen();
            if ( $screen && $screen->base === 'settings_page_disable-bloat' ) {
                wp_enqueue_style(
                    'wcbloat_wp_admin_css',
                    plugin_dir_url( __FILE__ ) . 'assets/css/disable-bloat-admin-style.css',
                    array(),
                    WCBLOAT_VERSION
                );
                wp_enqueue_script(
                    'wcbloat_wp_admin_js',
                    plugin_dir_url( __FILE__ ) . 'assets/js/disable-bloat-admin-settings.js',
                    array('jquery'),
                    WCBLOAT_VERSION,
                    true
                );
            }
        }
    }

    add_action( 'admin_enqueue_scripts', 'wcbloat_custom_wp_admin_assets' );
    // Include WooCommerce integration
    require_once 'includes/functions/disable-bloat-woocommerce.php';
    // Include functions files
    require_once 'includes/functions/disable-bloat-ai-crawlers.php';
    require_once 'includes/functions/disable-bloat-functions_free.php';
    // Include the feature registry (what each option does, PRO flags, setup wizard recommendations)
    require_once 'includes/functions/disable-bloat-feature-registry.php';
    // Include Options pages
    require_once 'includes/settings/class-disable-bloat-settings.php';
    // Include the setup wizard and the PRO upgrade prompts
    require_once 'includes/settings/class-disable-bloat-wizard.php';
    require_once 'includes/settings/class-disable-bloat-pro-upsell.php';
    // Ask existing sites once whether they want to opt in
    require_once 'includes/functions/disable-bloat-optin-notice.php';
    // Include the WordPress.org review notice
    require_once 'includes/functions/disable-bloat-review-notice.php';
    // News card on the settings page (same file in Bulletin and Easy Popups)
    require_once 'includes/functions/class-rsp-promo-card.php';
    // Include a list of database fields for export / batch delete
    require_once 'includes/functions/disable-bloat-option-names.php';
    // Include Uninstall Cleanup code
    require_once 'includes/functions/disable-bloat-uninstall-cleanup.php';
    // Compatibility with WooCommerce HPOS (Custom order tables) - only if WooCommmerce is active
    if ( wcbloat_is_woo_active() ) {
        add_action( 'before_woocommerce_init', function () {
            if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
                \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
            }
        } );
    }
    // MAIN PLUGIN FILE END
    // DO NOT REMOVE THE BRACKET BELOW, AS IT IS NEEDED FOR THE MECHANISM OF AUTO DEACTIVATING THE FREE VERSION DURING PRO ACTIVATION:
}