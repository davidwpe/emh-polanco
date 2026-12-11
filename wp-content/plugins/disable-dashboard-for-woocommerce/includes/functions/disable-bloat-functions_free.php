<?php

if ( !defined( 'ABSPATH' ) ) {
  exit; // Exit if accessed directly
}

// True when a plugin checkbox option is switched on
if ( !function_exists( 'wcbloat_option_is_yes' ) ) {
  function wcbloat_option_is_yes( $option_name )
  {
      return get_option( $option_name ) === 'yes';
  }
}

// Short-circuits a WooCommerce option to 'no' (used for core options the plugin overrides without changing them)
if ( !function_exists( 'wcbloat_return_no' ) ) {
  function wcbloat_return_no()
  {
      return 'no';
  }
}

// Check if WooCommmerce is active and execute following code only if Woo is active
if ( wcbloat_is_woo_active() ) {
    /* Disable WooCommerce Admin completely: Disable WooCommerce Admin, Analytics tab, Notification bar
/***********************************************************************/
  if ( !empty( get_option( 'wcbloat_admin_disable', 'yes' ) ) && ( get_option( 'wcbloat_admin_disable', 'yes' ) === 'yes' ) ) {
      add_filter( 'woocommerce_admin_disabled', '__return_true' );

      // fix for WooCommerce Status Meta Box not showing (only write to the database when needed)
      add_action( 'admin_init', function () {
        foreach ( array( 'woocommerce_task_list_hidden', 'woocommerce_task_list_complete' ) as $wcbloat_task_list_option ) {
          if ( get_option( $wcbloat_task_list_option ) !== 'yes' ) {
              update_option( $wcbloat_task_list_option, 'yes' );
          }
        }
      } );
      // end fix

    function wcbloat_remove_reports_text()
    {
      ?>
            <script type="text/javascript">
                jQuery(document).ready(function($) {
                    if (window.location.search.includes('wc-reports')) {
                        $("strong:contains('WooCommerce 4.0')")
                            .parents('#message').remove();
                    }
                });
            </script>
      <?php
    }
      add_action( 'admin_head', 'wcbloat_remove_reports_text' );

      add_filter( 'woocommerce_admin_features', function ( array $features ): array {
          $features = [];
          return $features;
      }, 90 );
      add_action( 'admin_enqueue_scripts', function () {
          // The WooCommerce settings screens (e.g. the React Payments settings page) load their component styles
          // through wc-admin-app, so leave the stylesheet alone there. Deregistering would also drop every
          // stylesheet that depends on it, which is what broke components/style.css on the Payments screen.
          // Full React pages (WooCommerce > Home and other page=wc-admin screens) still render on WooCommerce 11+
          // even with woocommerce_admin_disabled, and are unstyled without wc-admin-app and its dependents.
          $wcbloat_page_controller = '\Automattic\WooCommerce\Admin\PageController';
        if ( class_exists( $wcbloat_page_controller ) ) {
          if ( method_exists( $wcbloat_page_controller, 'is_settings_page' ) && $wcbloat_page_controller::is_settings_page() ) {
              return;
          }
          if ( method_exists( $wcbloat_page_controller, 'is_admin_page' ) && $wcbloat_page_controller::is_admin_page() ) {
              return;
          }
        }
          $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
        if ( $screen && $screen->id === 'woocommerce_page_wc-settings' ) {
            return;
        }
          wp_dequeue_style( 'wc-admin-app' );
          wp_deregister_style( 'wc-admin-app' );
      }, 19 );

    function wcbloat_remove_header()
    {
      ?>
            <style>
                .woocommerce-layout__header {
                    display: none;
                }
            </style>
      <?php
    }
      add_action( 'admin_head', 'wcbloat_remove_header' );

      // Display incompatibility notice on Stripe configuration pages, but first check if offical Stripe plugin is active
    function wcbloat_stripe_incompatibility_admin_notice()
    {
      if ( !function_exists( 'is_plugin_active_for_network' ) ) {
        require_once( ABSPATH . '/wp-admin/includes/plugin.php' );
      }

        $stripe_plugin = 'woocommerce-gateway-stripe/woocommerce-gateway-stripe.php';

        // multisite && this plugin is network activated - Stripe must be network activated
      if ( is_multisite() && is_plugin_active_for_network( WCBLOAT_PLUGIN_BASENAME ) ) {
          $stripe_active = is_plugin_active_for_network( $stripe_plugin );
          // this plugin runs on a single site || is locally activated - Stripe can be network or locally activated
      } else {
          $stripe_active = is_plugin_active( $stripe_plugin );
      }

      if ( $stripe_active ) {
        if ( function_exists( 'get_current_screen' ) ) {
            $screen = get_current_screen();
            $section = isset( $_GET['section'] ) ? sanitize_text_field( wp_unslash( $_GET['section'] ) ) : '';
            $tab = isset( $_GET['tab'] ) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : '';

          if ( $screen && $screen->id === 'woocommerce_page_wc-settings' && strpos( $section, 'stripe' ) !== false && $tab === 'checkout' ) {
            /* translators: link to plugin configuration screen */
            $notice_text = sprintf( __( 'The WooCommerce Admin module is turned off. The Stripe plugin needs the WooCommerce Admin module to be on when setting up API keys. To do this, please temporarily enable the WooCommerce Admin in the <a href="%s">Disable Bloat plugin settings</a>. You can switch it back off after configuring Stripe API keys.', 'disable-dashboard-for-woocommerce' ), esc_url( admin_url( 'options-general.php?page=disable-bloat' ) ) );

            echo '<div class="notice notice-warning is-dismissible"><p>' . $notice_text . '</p></div>';
          }
        }
      }
    }

      add_action( 'admin_notices', 'wcbloat_stripe_incompatibility_admin_notice' );

      // Stripe notice END
  }

    // Choose which WooCommerce Admin features to disable

  if ( !empty( get_option( 'wcbloat_admin_disable' ) ) && ( get_option( 'wcbloat_admin_disable' ) == 'disable-wc-admin-features' ) ) {
      $disabled_features = get_option( 'wcbloat_admin_disable_features' );
    if ( !empty( $disabled_features ) && is_array( $disabled_features ) ) {
        add_filter( 'woocommerce_admin_get_feature_config', function ( $features ) use ( $disabled_features ) {

            $disabled_features_keys = array_flip( $disabled_features );

          foreach ( $features as $key => $value ) {
            if ( isset( $disabled_features_keys[$key] ) ) {
              $features[$key] = false;
            }
          }

            return $features;
        } );
    }
  }


    /* Marketing Hub
/***********************************************************************/

  if ( !empty( get_option( 'wcbloat_marketing_disable', 'yes' ) ) && ( get_option( 'wcbloat_marketing_disable', 'yes' ) === 'yes' ) ) {
      add_filter( 'woocommerce_marketing_menu_items', '__return_empty_array' );
      add_filter( 'woocommerce_admin_features', 'wcbloat_disable_features' );

    function wcbloat_disable_features( $features )
    {
      if ( !is_array( $features ) ) {
          return $features;
      }
        $marketing = array_search( 'marketing', $features, true );
      if ( $marketing !== false ) {
          unset( $features[$marketing] );
      }
        return array_values( $features );
    }

    /*
     * WooCommerce 11.1 deprecated "marketing" as a WooCommerce Admin feature, and the
     * Marketing menu and the Coupons move are now registered regardless of the features
     * list, so the filters above no longer remove anything. Remove the menu directly,
     * put Coupons back under WooCommerce and send direct visits to the coupons list.
     */
      add_action( 'admin_menu', 'wcbloat_remove_marketing_menu', 999 );
      add_filter( 'woocommerce_register_post_type_shop_coupon', 'wcbloat_coupons_under_woocommerce', 20 );
      add_filter( 'wc_admin_show_legacy_coupon_menu', '__return_false' );
      add_action( 'admin_head', 'wcbloat_coupons_menu_highlight', 100 );
      add_action( 'admin_init', 'wcbloat_redirect_marketing_page' );

    function wcbloat_remove_marketing_menu()
    {
        remove_menu_page( 'woocommerce-marketing' );
    }

    function wcbloat_coupons_under_woocommerce( $args )
    {
      if ( current_user_can( 'manage_woocommerce' ) ) {
          $args['show_in_menu'] = 'woocommerce';
      }
        return $args;
    }

    function wcbloat_coupons_menu_highlight()
    {
        global $parent_file, $submenu_file, $post_type;

      if ( 'shop_coupon' === $post_type ) {
          $parent_file  = 'woocommerce'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
          $submenu_file = 'edit.php?post_type=shop_coupon'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
      }
    }

    function wcbloat_redirect_marketing_page()
    {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $path = isset( $_GET['path'] ) ? sanitize_text_field( wp_unslash( $_GET['path'] ) ) : '';

      if ( 'woocommerce-marketing' === $page || ( 'wc-admin' === $page && 0 === strpos( $path, '/marketing' ) ) ) {
          wp_safe_redirect( admin_url( 'edit.php?post_type=shop_coupon' ) );
          exit;
      }
    }
  }



    // Fix for Select2 issue introduced after WooCommerce 8.1 release: https://github.com/woocommerce/woocommerce/issues/40151

  if ( ( !empty( get_option( 'wcbloat_admin_disable' ) ) &&
            ( get_option( 'wcbloat_admin_disable' ) == 'yes' || get_option( 'wcbloat_admin_disable' ) == 'disable-wc-admin-features' ) )
        ||
        ( !empty( get_option( 'wcbloat_marketing_disable' ) ) &&
            get_option( 'wcbloat_marketing_disable' ) == 'yes' )
    ) {
    function wcbloat_select2_fix_woo81()
    {
        echo '<style>
				  :root {
				--wp-admin-theme-color: #007cba;
			  }
				</style>';
    }
      add_action( 'admin_head', 'wcbloat_select2_fix_woo81' );
  }

    /* Connect your store to WooCommerce.com to receive extensions updates and support. message for WooCommerce.com plugins
/***********************************************************************/

  if ( !empty( get_option( 'wcbloat_wc_helper_disable', 'yes' ) ) && ( get_option( 'wcbloat_wc_helper_disable', 'yes' ) === 'yes' ) ) {
      add_filter( 'woocommerce_helper_suppress_admin_notices', '__return_true' );
  }

    /* Disable WooCommerce Scripts
/***********************************************************************/
  if ( !empty( get_option( 'wcbloat_wc_scripts_disable' ) ) && ( get_option( 'wcbloat_wc_scripts_disable' ) === 'yes' ) ) {
      add_action( 'wp_enqueue_scripts', 'wcbloat_disable_woocommerce_scripts', 99 );
  }

  function wcbloat_disable_woocommerce_scripts()
  {
    if ( function_exists( 'is_woocommerce' ) ) {
      if ( !is_woocommerce() && !is_cart() && !is_checkout() && !is_account_page() && !is_product() && !is_product_category() && !is_shop() ) {
        //Dequeue WooCommerce Styles
        wp_dequeue_style( 'woocommerce-general' );
        wp_dequeue_style( 'woocommerce-layout' );
        wp_dequeue_style( 'woocommerce-smallscreen' );
        wp_dequeue_style( 'woocommerce_frontend_styles' );
        wp_dequeue_style( 'woocommerce_fancybox_styles' );
        wp_dequeue_style( 'woocommerce_chosen_styles' );
        wp_dequeue_style( 'woocommerce_prettyPhoto_css' );
        //Dequeue WooCommerce Scripts
        wp_dequeue_script( 'wc_price_slider' );
        wp_dequeue_script( 'wc-single-product' );
        wp_dequeue_script( 'wc-add-to-cart' );
        wp_dequeue_script( 'wc-checkout' );
        wp_dequeue_script( 'wc-add-to-cart-variation' );
        wp_dequeue_script( 'wc-cart' );
        wp_dequeue_script( 'wc-chosen' );
        wp_dequeue_script( 'woocommerce' );
        wp_dequeue_script( 'prettyPhoto' );
        wp_dequeue_script( 'prettyPhoto-init' );
        wp_dequeue_script( 'jquery-blockui' );
        wp_dequeue_script( 'js-cookie' );
        // WooCommerce 10.3+ handle names (the old ones above are kept for older WooCommerce versions)
        wp_dequeue_script( 'wc-jquery-blockui' );
        wp_dequeue_script( 'wc-js-cookie' );
        wp_dequeue_script( 'jquery-placeholder' );
        wp_dequeue_script( 'fancybox' );
        wp_dequeue_script( 'jqueryui' );

        if ( !empty( get_option( 'wcbloat_wc_fragmentation_disable' ) ) && ( get_option( 'wcbloat_wc_fragmentation_disable' ) === 'yes' ) ) {
            wp_dequeue_script( 'wc-cart-fragments' );
        }
      }
    }
  }

    /* Disable WooCommerce Cart Fragments
/***********************************************************************/
  if ( !empty( get_option( 'wcbloat_wc_fragmentation_disable' ) ) && ( get_option( 'wcbloat_wc_fragmentation_disable' ) === 'yes' ) ) {
      add_action( 'wp_enqueue_scripts', 'wcbloat_disable_woocommerce_cart_fragments', 99 );
  }

  function wcbloat_disable_woocommerce_cart_fragments()
  {
    if ( function_exists( 'is_woocommerce' ) ) {
        wp_dequeue_script( 'wc-cart-fragments' );
    }
  }

    /* Disable WooCommerce Status Meta Box
/***********************************************************************/
  if ( !empty( get_option( 'wcbloat_wc_status_meta_box_disable' ) ) && ( get_option( 'wcbloat_wc_status_meta_box_disable' ) === 'yes' ) ) {
      // WooCommerce adds the box at priority 10
      add_action( 'wp_dashboard_setup', 'wcbloat_disable_woocommerce_status', 40 );
  }

  function wcbloat_disable_woocommerce_status()
  {
      remove_meta_box( 'woocommerce_dashboard_status', 'dashboard', 'normal' );
  }

    /* Disable WooCommerce Dashboard Setup Widget
/***********************************************************************/
  if ( !empty( get_option( 'disable_admin_dashboard_setup_widget' ) ) && ( get_option( 'disable_admin_dashboard_setup_widget' ) === 'yes' ) ) {
    function disable_admin_dashboard_setup_widget()
    {
        remove_meta_box( 'wc_admin_dashboard_setup', 'dashboard', 'normal' );
    }
      add_action( 'wp_dashboard_setup', 'disable_admin_dashboard_setup_widget', 40 );
  }

    /* Disable WooCommerce Marketplace Suggestions
/***********************************************************************/
  if ( !empty( get_option( 'wcbloat_wc_marketplace' ) ) && ( get_option( 'wcbloat_wc_marketplace' ) === 'yes' ) ) {
      add_filter( 'woocommerce_allow_marketplace_suggestions', '__return_false', 999 );
      // WooCommerce 9+: marketplace promotions (fetched from WooCommerce.com twice a day) and the
      // Settings > Advanced > WooCommerce.com "Show suggestions" switch, which also gates remote inbox
      // notifications, payment gateway suggestions, WooPayments promotions and free extension suggestions
      add_filter( 'woocommerce_marketplace_suppress_promotions', '__return_true' );
      add_filter( 'pre_option_woocommerce_show_marketplace_suggestions', 'wcbloat_return_no' );
  }

    /* Top-level "Payments" menu promoting WooPayments (WooCommerce 9.x+)
/***********************************************************************/
  if ( wcbloat_option_is_yes( 'wcbloat_wc_payments_menu_disable' ) ) {
      add_action( 'admin_menu', function () {
          // Only the promotional entries: when WooPayments is set up, it owns its own Payments menu and stays
          remove_menu_page( 'admin.php?page=wc-settings&tab=checkout&from=PAYMENTS_MENU_ITEM' );
          remove_menu_page( 'wc-admin&path=/payments/connect' );
          remove_menu_page( 'wc-admin&path=/wc-pay-welcome-page' );
      }, 999 );
  }

    /* WooCommerce usage tracking and remote logging
/***********************************************************************/
  if ( wcbloat_option_is_yes( 'wcbloat_wc_tracking_disable' ) ) {
      add_filter( 'woocommerce_apply_tracking', '__return_false' );
      add_filter( 'woocommerce_apply_user_tracking', '__return_false' );
      // Also stops the weekly WC_Tracker report and remote error logging, which both require tracking
      add_filter( 'pre_option_woocommerce_allow_tracking', 'wcbloat_return_no' );
  }

    /* "Live" / "Coming soon" site visibility badge in the admin bar (WooCommerce 9.1+)
/***********************************************************************/
  if ( wcbloat_option_is_yes( 'wcbloat_wc_visibility_badge_disable' ) ) {
      add_filter( 'pre_option_woocommerce_feature_site_visibility_badge_enabled', 'wcbloat_return_no' );
  }

    /* Shipping Label promo meta box on the order edit screen
/***********************************************************************/
  if ( wcbloat_option_is_yes( 'wcbloat_wc_shipping_label_banner_disable' ) ) {
      add_action( 'add_meta_boxes', function () {
          $screens = array( 'shop_order' );
        if ( function_exists( 'wc_get_page_screen_id' ) ) {
            $screens[] = wc_get_page_screen_id( 'shop-order' );
        }
        foreach ( array_unique( $screens ) as $screen ) {
            remove_meta_box( 'woocommerce-admin-print-label', $screen, 'normal' );
        }
      }, 99 );
  }

    /* Disable Extensions submenu
/***********************************************************************/
  if ( !empty( get_option( 'wcbloat_remove_addon_submenu' ) ) && ( get_option( 'wcbloat_remove_addon_submenu' ) === 'yes' ) ) {
      add_action( 'admin_menu', 'wcbloat_remove_admin_addon_submenu', 999 );
    function wcbloat_remove_admin_addon_submenu()
    {
        remove_submenu_page( 'woocommerce', 'wc-addons' );
        remove_submenu_page( 'woocommerce', 'wc-admin&path=/extensions' );
        remove_submenu_page( 'woocommerce', 'wc-addons&section=helper' );
    }
  }

    // Hide Discover other payment providers link on the WooCommerce Settings Payments screen

  if ( !empty( get_option( 'wcbloat_hide_payment_providers' ) ) && ( get_option( 'wcbloat_hide_payment_providers' ) === 'yes' ) ) {
    function wcbloat_hide_payment_providers()
    {
      ?>
            <style>
                /* WooCommerce 9.7+ React Payments settings: "More payment options" block */
                #experimental_wc_settings_payments_main .other-payment-gateways {
                    display: none;
                }
            </style>
            <script type="text/javascript">
                jQuery(document).ready(function($) {
                    if (window.location.search.includes('wc-settings&tab=checkout')) {
                        const wcBloatOtherPaymentMethods = document.querySelector('#settings-other-payment-methods');
                        if (wcBloatOtherPaymentMethods && wcBloatOtherPaymentMethods.parentElement && wcBloatOtherPaymentMethods.parentElement.parentElement) {
                            wcBloatOtherPaymentMethods.parentElement.parentElement.style.display = 'none';
                        }
                    }
                });
            </script>
      <?php
    }
      add_action( 'admin_head', 'wcbloat_hide_payment_providers' );
  }


    /* Disable WooCommerce Widgets
/***********************************************************************/
  if ( !empty( get_option( 'wcbloat_wc_widgets_disable' ) ) && ( get_option( 'wcbloat_wc_widgets_disable' ) === 'yes' ) ) {
      add_action( 'widgets_init', 'wcbloat_disable_woocommerce_widgets', 99 );
  }
  function wcbloat_disable_woocommerce_widgets()
  {

      unregister_widget( 'WC_Widget_Products' );
      unregister_widget( 'WC_Widget_Product_Categories' );
      unregister_widget( 'WC_Widget_Product_Tag_Cloud' );
      unregister_widget( 'WC_Widget_Cart' );
      unregister_widget( 'WC_Widget_Layered_Nav' );
      unregister_widget( 'WC_Widget_Layered_Nav_Filters' );
      unregister_widget( 'WC_Widget_Price_Filter' );
      unregister_widget( 'WC_Widget_Product_Search' );
      unregister_widget( 'WC_Widget_Recently_Viewed' );
      unregister_widget( 'WC_Widget_Recent_Reviews' );
      unregister_widget( 'WC_Widget_Top_Rated_Products' );
      unregister_widget( 'WC_Widget_Rating_Filter' );
      // WooCommerce Brands widgets (WooCommerce 9.6+)
      unregister_widget( 'WC_Widget_Brand_Description' );
      unregister_widget( 'WC_Widget_Brand_Nav' );
      unregister_widget( 'WC_Widget_Brand_Thumbnails' );
  }
    // execute only if Woo is active END
}

// Hide update notice for non-admin users

if ( !empty( get_option( 'wcbloat_wp_update_nag_disable' ) ) && ( get_option( 'wcbloat_wp_update_nag_disable' ) === 'yes' ) ) {

  function wcbloat_hide_wp_update_notice()
  {
    if ( !current_user_can( 'update_core' ) ) {
        remove_action( 'admin_notices', 'update_nag', 3 );
    }
  }
    add_action( 'admin_head', 'wcbloat_hide_wp_update_notice', 1 );
}

// Disable the built-in AI features (WordPress 7.0+): AI provider connectors and the core AI client
if ( wcbloat_option_is_yes( 'wcbloat_wp_ai_disable' ) ) {
    add_filter( 'wp_supports_ai', '__return_false' );
}

// Disable Autosave

if ( !empty( get_option( 'wcbloat_autosave_disable' ) ) && ( get_option( 'wcbloat_autosave_disable' ) === 'yes' ) ) {
    add_action( 'admin_init', 'wcbloat_autosave_disable_init' );
  function wcbloat_autosave_disable_init()
  {
      wp_deregister_script( 'autosave' );
  }
}


/* Disable Password Strength Meter
/***********************************************************************/
if ( !empty( get_option( 'wcbloat_password_meter_disable' ) ) && ( get_option( 'wcbloat_password_meter_disable' ) === 'yes' ) ) {
    add_action( 'wp_print_scripts', 'wcbloat_disable_password_strength_meter', 100 );
}

function wcbloat_disable_password_strength_meter()
{
    global $wp;

    $wp_check = isset( $wp->query_vars['lost-password'] ) || ( isset( $_GET['action'] ) && $_GET['action'] === 'lostpassword' ) || is_page( 'lost_password' );

    $wc_check = ( class_exists( 'WooCommerce' ) && ( is_account_page() || is_checkout() ) );

  if ( !$wp_check && !$wc_check ) {
    if ( wp_script_is( 'zxcvbn-async', 'enqueued' ) ) {
        wp_dequeue_script( 'zxcvbn-async' );
    }

    if ( wp_script_is( 'password-strength-meter', 'enqueued' ) ) {
        wp_dequeue_script( 'password-strength-meter' );
    }

    if ( wp_script_is( 'wc-password-strength-meter', 'enqueued' ) ) {
        wp_dequeue_script( 'wc-password-strength-meter' );
    }
  }
}

/**
 * Load comment script only when needed
 */

if ( !empty( get_option( 'wcbloat_load_comment_scripts_when_needed' ) ) && ( get_option( 'wcbloat_load_comment_scripts_when_needed' ) === 'yes' ) ) {
    add_filter( 'show_recent_comments_widget_style', '__return_false' );
    add_action( 'wp_print_scripts', 'wcbloat_optimize_comment_js_loading' );
}

// The comment reply script is only needed on a post with threaded comments open and at least one comment
function wcbloat_optimize_comment_js_loading()
{
  if ( is_singular() && comments_open() && get_comments_number() > 0 && get_option( 'thread_comments' ) === '1' ) {
      wp_enqueue_script( 'comment-reply' );
  } else {
      wp_dequeue_script( 'comment-reply' );
  }
}

/**
 * Prevent auto-linking URLs in comments
 */

if ( !empty( get_option( 'wcbloat_prevent_linking_url_comments' ) ) && ( get_option( 'wcbloat_prevent_linking_url_comments' ) === 'yes' ) ) {
    remove_filter( 'comment_text', 'make_clickable', 9 );
}

/**
 * Disable Dashicons
 */

if ( !empty( get_option( 'wcbloat_disable_dashicons' ) ) && ( get_option( 'wcbloat_disable_dashicons' ) === 'yes' ) ) {
  function wcbloat_disable_dashicons()
  {


      // Fix for Dokan plugin - user with role Dokan-seller (vendor) will still load dashicons script. Required by Dokan Vendor Dashboard

    if ( function_exists( 'dokan_is_user_seller' ) ) {
      if ( dokan_is_user_seller( get_current_user_id() ) ) {
        return;
      }
    }

      // End fix for Dokan plugin

      // Fix for Oxgen builder plugin

    if ( isset( $_GET['ct_builder'] ) && $_GET['ct_builder'] === 'true' ) {
        return;
    }

      // End fix for Oxygen

      // Fix for WCFM Marketplace plugin

    if ( function_exists( 'wcfm_is_vendor' ) ) {
      if ( wcfm_is_vendor() ) {
          return;
      }
    }

      // End fix for WCFM Marketplace plugin

      // Page builders (Beaver Builder, Elementor, Divi, Bricks) need Dashicons while editing

    if ( class_exists( 'FLBuilderModel' ) && method_exists( 'FLBuilderModel', 'is_builder_active' ) && FLBuilderModel::is_builder_active() ) {
        return;
    }
    if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->preview ) && \Elementor\Plugin::$instance->preview->is_preview_mode() ) {
        return;
    }
    if ( function_exists( 'et_fb_is_enabled' ) && et_fb_is_enabled() ) {
        return;
    }
    if ( function_exists( 'bricks_is_builder' ) && bricks_is_builder() ) {
        return;
    }

      // End page builders fix

    if ( !is_admin_bar_showing() && !is_customize_preview() ) {
        // Dequeue only (no deregister): stylesheets that depend on Dashicons keep loading, and Dashicons is
        // still printed when one of them needs it (e.g. Ninja Forms, Beaver Builder media modal)
        wp_dequeue_style( 'dashicons' );
    }
  }
    add_action( 'wp_print_styles', 'wcbloat_disable_dashicons', 100 );
}


/* Disable Jetpack promotions
/***********************************************************************/
if ( !empty( get_option( 'wcbloat_jetpack_disable' ) ) && ( get_option( 'wcbloat_jetpack_disable' ) === 'yes' ) ) {
    add_filter( 'jetpack_just_in_time_msgs', '__return_false', 20 );
    add_filter( 'jetpack_show_promotions', '__return_false', 20 );
}

// Disable Jetpack Blaze feature

if ( !empty( get_option( 'wcbloat_jetpack_blaze_disable' ) ) && ( get_option( 'wcbloat_jetpack_blaze_disable' ) === 'yes' ) ) {
    add_filter( 'jetpack_blaze_enabled', '__return_false' );
}

/* Disable SkyVerge Dashboard
/***********************************************************************/
if ( !empty( get_option( 'wcbloat_wc_skyverge_disable' ) ) && ( get_option( 'wcbloat_wc_skyverge_disable' ) === 'yes' ) ) {
    // remove SkyVerge support dashboard
    add_action( 'admin_menu', function () {
        remove_menu_page( 'skyverge' );
    }, 99 );

    // remove dashboard stylesheet
    add_action( 'admin_enqueue_scripts', function () {
        wp_dequeue_style( 'sv-wordpress-plugin-admin-menus' );
    }, 20 );
}

/* Disable Elementor Dashboard widget
/***********************************************************************/
if ( !empty( get_option( 'wcbloat_elementor_widget_disable' ) ) && ( get_option( 'wcbloat_elementor_widget_disable' ) === 'yes' ) ) {
  function disable_elementor_dashboard_overview_widget()
  {
      remove_meta_box( 'e-dashboard-overview', 'dashboard', 'normal' );
  }
    add_action( 'wp_dashboard_setup', 'disable_elementor_dashboard_overview_widget', 40 );
}

/**
 * Disable Gutenberg
 */

if ( !empty( get_option( 'wcbloat_disable_gutenberg' ) ) && ( get_option( 'wcbloat_disable_gutenberg' ) === 'yes' ) ) {
    add_filter( 'use_block_editor_for_post_type', '__return_false', 100 );

  function wcbloat_disable_gutenberg_hooks()
  {
      remove_action( 'admin_menu', 'gutenberg_menu' );
      remove_action( 'admin_init', 'gutenberg_redirect_demo' );

      remove_filter( 'wp_refresh_nonces', 'gutenberg_add_rest_nonce_to_heartbeat_response_headers' );
      remove_filter( 'get_edit_post_link', 'gutenberg_revisions_link_to_editor' );
      remove_filter( 'wp_prepare_revision_for_js', 'gutenberg_revisions_restore' );

      remove_action( 'rest_api_init', 'gutenberg_register_rest_routes' );
      remove_action( 'rest_api_init', 'gutenberg_add_taxonomy_visibility_field' );
      remove_filter( 'rest_request_after_callbacks', 'gutenberg_filter_oembed_result' );
      remove_filter( 'registered_post_type', 'gutenberg_register_post_prepare_functions' );

      remove_action( 'do_meta_boxes', 'gutenberg_meta_box_save', 1000 );
      remove_action( 'submitpost_box', 'gutenberg_intercept_meta_box_render' );
      remove_action( 'submitpage_box', 'gutenberg_intercept_meta_box_render' );
      remove_action( 'edit_page_form', 'gutenberg_intercept_meta_box_render' );
      remove_action( 'edit_form_advanced', 'gutenberg_intercept_meta_box_render' );
      remove_filter( 'redirect_post_location', 'gutenberg_meta_box_save_redirect' );
      remove_filter( 'filter_gutenberg_meta_boxes', 'gutenberg_filter_meta_boxes' );

      remove_action( 'admin_notices', 'gutenberg_build_files_notice' );
      remove_filter( 'body_class', 'gutenberg_add_responsive_body_class' );
      remove_filter( 'admin_url', 'gutenberg_modify_add_new_button_url' ); // old
      remove_action( 'admin_enqueue_scripts', 'gutenberg_check_if_classic_needs_warning_about_blocks' );
      remove_filter( 'register_post_type_args', 'gutenberg_filter_post_type_labels' );

      remove_action( 'admin_init', 'gutenberg_add_edit_link_filters' );
      remove_action( 'admin_print_scripts-edit.php', 'gutenberg_replace_default_add_new_button' );
      remove_filter( 'redirect_post_location', 'gutenberg_redirect_to_classic_editor_when_saving_posts' );
      remove_filter( 'display_post_states', 'gutenberg_add_gutenberg_post_state' );
      remove_action( 'edit_form_top', 'gutenberg_remember_classic_editor_when_saving_posts' );
  }

    add_action( 'after_setup_theme', 'wcbloat_disable_gutenberg_hooks' );
  function wcbloat_disable_gutenberg_wp_enqueue_scripts()
  {
      wp_dequeue_style( 'wp-block-library' );
  }

    add_action( 'wp_enqueue_scripts', 'wcbloat_disable_gutenberg_wp_enqueue_scripts', 100 );
}

// Disable Gutenberg Widget Block Editor

if ( !empty( get_option( 'wcbloat_disable_widget_block_editor' ) ) && ( get_option( 'wcbloat_disable_widget_block_editor' ) === 'yes' ) ) {
    add_filter( 'gutenberg_use_widgets_block_editor', '__return_false', 100 );
    add_filter( 'use_widgets_block_editor', '__return_false' );
  if ( !function_exists( 'wcbloat_disable_widget_block_editor_theme' ) ) :
    function wcbloat_disable_widget_block_editor_theme()
    {
        remove_theme_support( 'widgets-block-editor' );
    }
  endif;
    add_action( 'after_setup_theme', 'wcbloat_disable_widget_block_editor_theme' );
}

/**
 * Deactivate the Template Editor
 */

if ( !empty( get_option( 'wcbloat_disable_template_editor' ) ) && ( get_option( 'wcbloat_disable_template_editor' ) === 'yes' ) ) {
  function wcbloat_disable_template_editor()
  {
      // Block themes render every page from block templates; removing the support leaves WordPress without a
      // template to load and the whole front end comes out blank. Only classic themes can safely opt out.
    if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
        return;
    }
      remove_theme_support( 'block-templates' );
  }
    add_action( 'after_setup_theme', 'wcbloat_disable_template_editor', 999 );
}

// Remove the "Grow your business with WP Desk" widget

if ( !empty( get_option( 'wcbloat_wpdesk_disable_dashboard_widget' ) ) && ( get_option( 'wcbloat_wpdesk_disable_dashboard_widget' ) === 'yes' ) ) {

  function wcbloat_disable_wpdesk_dashboard_widgets()
  {
    if ( function_exists( 'get_current_screen' ) ) {
        $screen = get_current_screen();
      if ( !$screen ) {
        return;
      }

        remove_meta_box( 'flexible-checkout-fields', 'dashboard', 'normal' );
        remove_meta_box( 'flexible-invoices', 'dashboard', 'normal' );
        remove_meta_box( 'wpdesk_ltv_dashboard_widget', 'dashboard', 'normal' );
        remove_meta_box( 'flexible-product-fields', 'dashboard', 'normal' );
    }
  }

    add_action( 'wp_dashboard_setup', 'wcbloat_disable_wpdesk_dashboard_widgets', 20 );
}


// Remove the "Shipping Extensions" WooCommerce menu entry

if ( !empty( get_option( 'wcbloat_flexible_shipping_remove_menu' ) ) && ( get_option( 'wcbloat_flexible_shipping_remove_menu' ) === 'yes' ) ) {

  function wcbloat_disable_flexible_shipping_extensions_submenu()
  {
      remove_submenu_page( 'woocommerce', 'octolize-shipping-extensions' );
  }
    add_action( 'admin_menu', 'wcbloat_disable_flexible_shipping_extensions_submenu', 999 );
}

// Prevent Elementor from loading Google fonts in the frontend

if ( !empty( get_option( 'wcbloat_elementor_google_fonts' ) ) && ( get_option( 'wcbloat_elementor_google_fonts' ) === 'yes' ) ) {
    add_filter( 'elementor/frontend/print_google_fonts', '__return_false' );
}
