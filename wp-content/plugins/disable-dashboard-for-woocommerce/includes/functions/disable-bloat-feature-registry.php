<?php

if ( !defined( 'ABSPATH' ) ) {
  exit; // Exit if accessed directly
}

// Is this the PRO build? UI code uses this wrapper so the free experience can be previewed on a PRO build
// (add_filter( 'wcbloat_is_pro', '__return_false' )). Code that must be stripped from the free build keeps
// calling wcbloat_fs()->is__premium_only() directly, which the Freemius preprocessor needs to see.
if ( !function_exists( 'wcbloat_is_pro' ) ) {
  function wcbloat_is_pro()
  {
      return (bool) apply_filters( 'wcbloat_is_pro', wcbloat_fs()->is__premium_only() );
  }
}

// Link to the PRO sales page, tagged with the place it was clicked from
if ( !function_exists( 'wcbloat_upgrade_url' ) ) {
  function wcbloat_upgrade_url( $campaign )
  {
      return add_query_arg(
        array(
          'utm_source'   => 'plugin',
          'utm_medium'   => 'settings',
          'utm_campaign' => 'disable-bloat',
          'utm_content'  => rawurlencode( $campaign ),
        ),
        'https://rocksolidplugins.com/plugins/disable-bloat/'
      );
  }
}

/* Feature registry and setup wizard logic.
/* Everything below builds translated strings, so it may only be called on or after `init`
/* (nothing here runs at file load).
/***********************************************************************/

// Wizard groups (slug => label), in display order
if ( !function_exists( 'wcbloat_wizard_groups' ) ) {
  function wcbloat_wizard_groups()
  {
    return array(
      'woo_admin' => __( 'WooCommerce admin', 'disable-dashboard-for-woocommerce' ),
      'woo_store' => __( 'WooCommerce storefront speed', 'disable-dashboard-for-woocommerce' ),
      'wp_admin'  => __( 'WordPress admin clean-up', 'disable-dashboard-for-woocommerce' ),
      'speed'     => __( 'Site speed', 'disable-dashboard-for-woocommerce' ),
      'security'  => __( 'Security and updates', 'disable-dashboard-for-woocommerce' ),
      'editor'    => __( 'Block editor', 'disable-dashboard-for-woocommerce' ),
      'plugins'   => __( 'Other plugins', 'disable-dashboard-for-woocommerce' ),
    );
  }
}

// Every user-facing on/off optimization, keyed by option name.
// Left out on purpose: wcbloat_admin_disable_features (list depends on the WooCommerce version and is unused
// while WooCommerce Admin is off), wcbloat_wp_sidebar_widgets_disable (which widgets a theme uses can't be
// guessed), wcbloat_third_party_notices_keep (text) and wcbloat_uninstall_cleanup (not an optimization).
if ( !function_exists( 'wcbloat_feature_registry' ) ) {
  function wcbloat_feature_registry()
  {
    return array(

      /* WooCommerce tab: admin */
      'wcbloat_admin_disable' => array(
        'title'    => __( 'WooCommerce Admin', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Switches off the WooCommerce Home screen, Analytics and activity panel, so WooCommerce admin pages load much faster.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'balanced',
        'not'      => array( 'woo_features' => array( 'analytics', 'app', 'woopayments' ) ),
        'requires' => 'woocommerce',
        'caution'  => __( 'WooCommerce Analytics and the Home screen will no longer be available.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_marketing_disable' => array(
        'title'    => __( 'Marketing Hub', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the WooCommerce Marketing menu and its promotions, while Coupons stay available under WooCommerce.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'safe',
        'not'      => array( 'woo_features' => array( 'marketing' ) ),
        'requires' => 'woocommerce',
      ),
      'wcbloat_wc_helper_disable' => array(
        'title'    => __( 'WooCommerce.com notice', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Hides the recurring notice asking you to connect your store to WooCommerce.com.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'balanced',
        'requires' => 'woocommerce',
        'caution'  => __( 'If you bought extensions on WooCommerce.com, keep your store connected so they still get updates.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wc_marketplace' => array(
        'title'    => __( 'Marketplace Suggestions', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Stops WooCommerce showing extension adverts on your product and order screens and fetching them from WooCommerce.com.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'woocommerce',
      ),
      'wcbloat_remove_addon_submenu' => array(
        'title'    => __( 'Extensions & My Subscriptions submenus', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the Extensions marketplace and My Subscriptions entries from the WooCommerce menu, so the menu only shows what you use.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'balanced',
        'requires' => 'woocommerce',
        'caution'  => __( 'You need the My Subscriptions screen to connect paid WooCommerce.com extensions for updates.', 'disable-dashboard-for-woocommerce' ),
      ),
      'woocommerce_settings_shipping_recommendations_hidden' => array(
        'title'    => __( 'Recommended shipping solutions metabox', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Hides the box advertising shipping extensions on the WooCommerce shipping settings.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'woocommerce',
      ),
      'woocommerce_setting_payments_recommendations_hidden' => array(
        'title'    => __( 'Recommended payments solutions metabox', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Hides the box advertising payment providers on the WooCommerce payment settings.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'woocommerce',
      ),
      'wcbloat_hide_payment_providers' => array(
        'title'    => __( 'Hide marketplace link on the Payments Settings screen', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Hides the link to more paid payment extensions below your payment methods.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'woocommerce',
      ),
      'wcbloat_wc_payments_menu_disable' => array(
        'title'    => __( 'Payments menu', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the extra Payments menu item that advertises WooPayments, while your payment settings stay where they are.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'woocommerce',
      ),
      'woocommerce_merchant_email_notifications' => array(
        'title'    => __( 'Disable WooCommerce guide emails', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Stops WooCommerce sending you emails with store setup tips.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        // Core WooCommerce option: 'no' switches the guide emails off
        'value'    => 'no',
        'level'    => 'safe',
        'requires' => 'woocommerce',
      ),
      'wcbloat_hide_woo_mobile_footer_text' => array(
        'title'    => __( 'Remove the "Get the app" footer from emails', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the WooCommerce mobile app advert from the bottom of your new order emails.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'woocommerce',
      ),
      'wcbloat_wc_status_meta_box_disable' => array(
        'title'    => __( 'WooCommerce Status Meta Box', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the WooCommerce sales summary box from the WordPress dashboard, so the dashboard loads faster.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'balanced',
        'not'      => array( 'woo_features' => array( 'analytics' ) ),
        'requires' => 'woocommerce',
      ),
      'disable_admin_dashboard_setup_widget' => array(
        'title'    => __( 'WooCommerce Dashboard Setup Widget', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the WooCommerce setup checklist from the WordPress dashboard.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'woocommerce',
      ),
      'woocommerce_feature_product_block_editor_enabled' => array(
        'title'    => __( 'Disable new WooCommerce product editor', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Keeps the familiar product edit screen instead of the experimental block-based product editor.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        // Core WooCommerce option: 'no' switches the new editor off (off is already the WooCommerce default)
        'value'    => 'no',
        'level'    => null,
        'requires' => 'woocommerce',
      ),
      'wcbloat_wc_blocks_backend_disable' => array(
        'title'    => __( 'WooCommerce Blocks (back-end)', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Stops WooCommerce block files loading in the editor, so editing pages and posts is faster.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'balanced',
        'not'      => array( 'woo_features' => array( 'blocks' ) ),
        'requires' => 'woocommerce',
        'caution'  => __( 'WooCommerce blocks can no longer be added in the editor.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wc_tracking_disable' => array(
        'title'    => __( 'Usage tracking and remote logging', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Stops WooCommerce sending usage data and error logs about your store to WooCommerce.com.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'woocommerce',
      ),
      'wcbloat_wc_visibility_badge_disable' => array(
        'title'    => __( 'Store visibility badge', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the "Live" or "Coming soon" label next to your site name in the admin bar.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'max',
        'requires' => 'woocommerce',
        'caution'  => __( 'You will no longer see at a glance whether your store is in Coming soon mode.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wc_shipping_label_banner_disable' => array(
        'title'    => __( 'Shipping Label meta box', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the WooCommerce Shipping advert from the order edit screen.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_admin',
        'value'    => 'yes',
        'level'    => 'safe',
        'not'      => array( 'woo_features' => array( 'shipping_labels' ) ),
        'requires' => 'woocommerce',
      ),

      /* WooCommerce tab: storefront */
      'wcbloat_wc_widgets_disable' => array(
        'title'    => __( 'WooCommerce Widgets', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Unloads the WooCommerce sidebar widgets you do not use, which takes some load off every page.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_store',
        'value'    => 'yes',
        'level'    => 'balanced',
        'not'      => array( 'site_features' => array( 'widgets' ) ),
        'requires' => 'woocommerce',
        'caution'  => __( 'WooCommerce widgets such as product filters disappear from sidebars.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wc_scripts_disable' => array(
        'title'    => __( 'WooCommerce scripts and styles', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Loads WooCommerce files only on shop, product, cart, checkout and account pages, so your other pages are lighter.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_store',
        'value'    => 'yes',
        'level'    => 'max',
        'requires' => 'woocommerce',
        'caution'  => __( 'Products shown on other pages, such as your homepage, may lose their shop styling.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wc_fragmentation_disable' => array(
        'title'    => __( 'WooCommerce Cart Fragments', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Stops the cart checking for updates in the background on every page, which saves a server request per page view.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'main',
        'group'    => 'woo_store',
        'value'    => 'yes',
        'level'    => 'max',
        'requires' => 'woocommerce',
        'caution'  => __( 'A mini cart in your header may show an outdated total until the page is reloaded.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wc_blocks_frontend_disable' => array(
        'title'    => __( 'WooCommerce Blocks (front-end)', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Stops about 200 KB of WooCommerce block styles loading on pages that do not use them, while cart and checkout keep theirs.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'main',
        'group'    => 'woo_store',
        'value'    => 'yes',
        'level'    => 'max',
        'not'      => array( 'woo_features' => array( 'blocks' ) ),
        'requires' => 'woocommerce',
        'caution'  => __( 'WooCommerce blocks outside cart and checkout, such as a mini cart, will look broken.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wc_stripe_scripts_disable' => array(
        'title'    => __( 'Stripe scripts', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Stops Stripe loading its payment button scripts on every product page, so product pages load faster.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'main',
        'group'    => 'woo_store',
        'value'    => 'yes',
        'level'    => 'balanced',
        'requires' => 'stripe',
        'caution'  => __( 'Apple Pay and Google Pay buttons no longer show on product pages, only in cart and checkout.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wc_order_attribution_disable' => array(
        'title'    => __( 'Order Attribution tracking', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes two tracking scripts and their cookies from every page of your store.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'main',
        'group'    => 'woo_store',
        'value'    => 'yes',
        'level'    => 'balanced',
        'not'      => array( 'woo_features' => array( 'attribution' ) ),
        'requires' => 'woocommerce',
        'caution'  => __( 'New orders will no longer show where the customer came from.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wc_hooked_blocks_disable' => array(
        'title'    => __( 'Auto-inserted blocks', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Stops WooCommerce adding a mini cart and account icon to your block theme header with their scripts.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'main',
        'group'    => 'woo_store',
        'value'    => 'yes',
        'level'    => 'max',
        'not'      => array( 'woo_features' => array( 'blocks' ) ),
        'requires' => 'woocommerce',
        'caution'  => __( 'If WooCommerce placed a mini cart in your header, it may disappear.', 'disable-dashboard-for-woocommerce' ),
      ),

      /* Admin panel tab */
      'wcbloat_wp_update_nag_disable' => array(
        'title'   => __( 'Hide update notice for non-admin users', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Hides WordPress update notices from editors and shop staff, who cannot install updates anyway.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => false,
        'tab'     => 'admin',
        'group'   => 'wp_admin',
        'value'   => 'yes',
        'level'   => 'safe',
        'if'      => array( 'admin_users' => array( 'team', 'clients' ) ),
      ),
      'wcbloat_autosave_disable' => array(
        'title'   => __( 'Disable Autosave', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops the editor saving a draft every minute, which reduces server requests while you write.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => false,
        'tab'     => 'admin',
        'group'   => 'wp_admin',
        'value'   => 'yes',
        'level'   => null,
        'caution' => __( 'Unsaved changes are lost if your browser or connection fails.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_third_party_notices_disable' => array(
        'title'   => __( 'Notices from other plugins', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Hides the banners and promotions other plugins and your theme add to the top of admin screens.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'admin',
        'group'   => 'wp_admin',
        'value'   => 'yes',
        'level'   => 'balanced',
        'caution' => __( 'Notices that mention words like payment, error or expired stay visible.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wp_dashboard_widgets_disable' => array(
        'title'   => __( 'Disable WordPress Dashboard widgets', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes the Welcome panel, Quick Draft and the WordPress Events and News feed, so your dashboard loads faster.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'admin',
        'group'   => 'wp_admin',
        // Multi-checkbox option: these keys are added to whatever is already selected, never removed
        'value'   => array( 'welcome', 'draft', 'news' ),
        'level'   => 'balanced',
      ),
      'wcbloat_w_logo_disable' => array(
        'title'   => __( 'WordPress logo in the admin bar', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes the WordPress logo and its menu from the admin bar, so the admin looks like your own.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'admin',
        'group'   => 'wp_admin',
        'value'   => 'yes',
        'level'   => 'balanced',
        'if'      => array( 'admin_users' => array( 'team', 'clients' ) ),
      ),
      'wcbloat_wp_footer_disable' => array(
        'title'   => __( 'Admin footer text', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes the "Thank you for creating with WordPress" line and version number from the bottom of admin screens.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'admin',
        'group'   => 'wp_admin',
        'value'   => 'yes',
        'level'   => 'balanced',
        'if'      => array( 'admin_users' => array( 'team', 'clients' ) ),
      ),
      'wcbloat_hide_wp_logo_on_login_page' => array(
        'title'   => __( 'Hide WordPress logo on the Login Page', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes the WordPress logo from your login page, so your clients do not see WordPress branding.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'admin',
        'group'   => 'wp_admin',
        'value'   => 'yes',
        'level'   => 'safe',
        'if'      => array( 'admin_users' => array( 'clients' ) ),
      ),
      'wcbloat_wp_logo_url_disable' => array(
        'title'   => __( 'Change the Logo Link', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Makes the logo on your login page link to your own homepage instead of WordPress.org.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'admin',
        'group'   => 'wp_admin',
        'value'   => 'yes',
        'level'   => 'safe',
        'if'      => array( 'admin_users' => array( 'clients' ) ),
      ),
      'wcbloat_wp_logo_title' => array(
        'title'   => __( 'Change the Logo title parameter', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Shows your site name instead of "Powered by WordPress" on the login page logo.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'admin',
        'group'   => 'wp_admin',
        'value'   => 'yes',
        'level'   => 'safe',
        'if'      => array( 'admin_users' => array( 'clients' ) ),
      ),
      'wcbloat_wp_language_select_disable' => array(
        'title'   => __( 'Disable WordPress Login Language Switcher', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes the language dropdown from the login page for a simpler login screen.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'admin',
        'group'   => 'wp_admin',
        'value'   => 'yes',
        'level'   => 'balanced',
        'caution' => __( 'Users can still choose their language in their profile.', 'disable-dashboard-for-woocommerce' ),
      ),

      /* Site performance tab */
      'wcbloat_password_meter_disable' => array(
        'title'   => __( 'Password Strength Meter', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops a 400 KB password checker loading on pages where nobody sets a password.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => false,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'safe',
      ),
      'wcbloat_load_comment_scripts_when_needed' => array(
        'title'   => __( 'Comments scripts', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Loads the comment reply script only on pages that have comments, so other pages are lighter.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => false,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'safe',
      ),
      'wcbloat_prevent_linking_url_comments' => array(
        'title'   => __( 'Auto-linking URLs in comments', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Shows web addresses in comments and reviews as plain text, which makes spam links worthless and saves work on every page view.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => false,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'balanced',
        'if'      => array( 'site_features' => array( 'comments' ) ),
      ),
      'wcbloat_disable_dashicons' => array(
        'title'   => __( 'Disable Dashicons', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops the WordPress admin icon font loading for visitors, which saves a file on every page.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => false,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'balanced',
        'caution' => __( 'If icons go missing on your site afterwards, switch this off again.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_remove_dns_prefetch' => array(
        'title'   => __( 'DNS prefetch to s.w.org', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes the hints that make browsers look up WordPress.org servers on every page.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'balanced',
      ),
      'wcbloat_disable_jquery_migrate' => array(
        'title'   => __( 'Disable jQuery Migrate', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops an old compatibility script loading on every page, so pages load a little faster.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'max',
        'caution' => __( 'Older themes or plugins may stop working properly, so check your site afterwards.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wp_meta_generator_disable' => array(
        'title'   => __( 'WordPress & WooCommerce Meta Generator Tag', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Hides your WordPress and WooCommerce version numbers from your page source, so bots cannot read them there.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'security',
        'value'   => 'yes',
        'level'   => 'safe',
      ),
      'wcbloat_remove_emoji_scripts' => array(
        'title'   => __( 'Emoji styles and scripts', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops WordPress loading emoji scripts on every page, so pages are lighter, while emojis keep working in modern browsers.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'safe',
      ),
      'wcbloat_disable_wp_embed' => array(
        'title'   => __( 'Disable wp-embed', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops the embed script and embed checks loading on your pages, so pages load faster.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'balanced',
        'not'     => array( 'site_features' => array( 'embeds' ) ),
      ),
      'wcbloat_speculative_loading_disable' => array(
        'title'   => __( 'Speculative loading', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops browsers loading pages in advance that visitors never open, which lowers server load and keeps your statistics clean.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'balanced',
      ),
      'wcbloat_img_auto_sizes_disable' => array(
        'title'   => __( 'Image auto-sizes CSS', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes a piece of inline CSS for lazy-loaded images from every page.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'max',
        'caution' => __( 'Only useful when your theme or an image plugin already sets image sizes.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_classic_global_styles_disable' => array(
        'title'   => __( 'Global styles (classic themes)', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes block editor styles that WordPress adds to every page of a classic theme, so pages are lighter.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'max',
        'if'      => array( 'editor' => array( 'classic', 'builder' ) ),
        'caution' => __( 'Colors and button styles chosen in the block editor will no longer apply.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_remove_rss_links' => array(
        'title'   => __( 'RSS Feed Links', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes the feed links from the head of every page, as your site has no blog to follow.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'balanced',
        'not'     => array( 'site_features' => array( 'blog' ) ),
      ),
      'wcbloat_disable_all_feeds' => array(
        'title'   => __( 'RSS feeds', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Switches off all RSS feeds, so they cannot be scraped or crawled.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => null,
        'caution' => __( 'Newsletter tools and other services that read your feed will stop working.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_remove_feed_generator_tag' => array(
        'title'   => __( 'Feed Generator Tag', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Hides your WordPress version number from your RSS feeds.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'security',
        'value'   => 'yes',
        'level'   => 'safe',
      ),
      'wcbloat_disable_wlw_link' => array(
        'title'   => __( 'Windows Live Writer', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes a link for a discontinued Windows blogging app from the head of every page.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'safe',
      ),
      'wcbloat_disable_rsd_link' => array(
        'title'   => __( 'RSD Link', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes a link for desktop blogging apps from the head of every page.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'safe',
      ),
      'wcbloat_remove_shortlink' => array(
        'title'   => __( 'Shortlink', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes the unused short link from the head of every page and from page headers.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'performance',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'safe',
      ),

      /* WordPress Core tab */
      'wcbloat_themes_auto_update_disable' => array(
        'title'   => __( 'Themes auto-updates', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Lets you decide when themes are updated, so an update never changes your site unexpectedly.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => false,
        'tab'     => 'wpcore',
        'group'   => 'security',
        'value'   => 'yes',
        'level'   => null,
        'caution' => __( 'You will have to install security updates yourself.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_plugins_auto_update_disable' => array(
        'title'   => __( 'Plugins auto-updates', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Lets you decide when plugins are updated, so an update never changes your site unexpectedly.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => false,
        'tab'     => 'wpcore',
        'group'   => 'security',
        'value'   => 'yes',
        'level'   => null,
        'caution' => __( 'You will have to install security updates yourself.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wp_core_update_disable' => array(
        'title'   => __( 'WordPress core updates', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops WordPress checking for and installing core updates, for sites where updates are handled by a developer or host.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'wpcore',
        'group'   => 'security',
        'value'   => 'yes',
        'level'   => null,
        'caution' => __( 'Your site will not get WordPress security updates unless someone installs them.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_file_editor_disable' => array(
        'title'   => __( 'File Editor', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes the theme and plugin code editors from the admin, so nobody can break or hack the site from there.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'wpcore',
        'group'   => 'security',
        'value'   => 'yes',
        'level'   => 'safe',
      ),
      'wcbloat_post_revisions_disable' => array(
        'title'   => __( 'Post revisions', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops WordPress storing a copy of every saved post and page, which keeps your database smaller.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'wpcore',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'max',
        'caution' => __( 'You can no longer restore an earlier version of a post or page.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_app_passwords_disable' => array(
        'title'   => __( 'Application Passwords', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Closes a way for outside apps to log in to your site, for when no app needs it.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'wpcore',
        'group'   => 'security',
        'value'   => 'yes',
        'level'   => 'balanced',
        'not'     => array(
          'woo_features'  => array( 'app' ),
          'site_features' => array( 'connected' ),
        ),
      ),
      'wcbloat_remove_script_style_ver' => array(
        'title'   => __( 'Remove script/style version parameter', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Hides the version numbers of your themes and plugins from the file links in your pages.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'wpcore',
        'group'   => 'security',
        'value'   => 'yes',
        'level'   => null,
        'caution' => __( 'After an update, visitors may keep seeing old cached files until their browser refreshes them.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wp_ai_disable' => array(
        'title'   => __( 'AI features', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Switches off the built-in WordPress AI features and connectors that you do not use.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => false,
        'tab'     => 'wpcore',
        'group'   => 'wp_admin',
        'value'   => 'yes',
        'level'   => 'max',
        'caution' => __( 'Plugins that use the WordPress AI features will stop offering them.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_xml_rpc_disable' => array(
        'title'   => __( 'XML-RPC API', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Closes an old remote access door that is a common target for password guessing attacks.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'wpcore',
        'group'   => 'security',
        'value'   => 'yes',
        'level'   => 'balanced',
        'not'     => array(
          'woo_features'  => array( 'app' ),
          'site_features' => array( 'connected' ),
        ),
        'caution' => __( 'Jetpack and some blogging apps need XML-RPC.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wp_heartbeat_disable' => array(
        'title'   => __( 'WordPress Heartbeat API', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops the admin checking in with your server every minute, which lowers server load.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'wpcore',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => 'max',
        'if'      => array( 'admin_users' => array( 'just_me' ) ),
        'caution' => __( 'Login expiry warnings and the lock that stops two people editing the same post no longer work.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wp_rest_api_disable' => array(
        'title'   => __( 'REST API', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Blocks visitors who are not logged in from the WordPress REST API, which hides data such as user names.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'wpcore',
        'group'   => 'security',
        'value'   => 'yes',
        'level'   => null,
        'caution' => __( 'Contact forms and other features that visitors use may stop working.', 'disable-dashboard-for-woocommerce' ),
      ),

      /* Block Editor tab */
      'wcbloat_disable_gutenberg' => array(
        'title'   => __( 'Disable Gutenberg', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Brings back the classic editor for posts and pages and stops block styles loading on your site.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => false,
        'tab'     => 'block',
        'group'   => 'editor',
        'value'   => 'yes',
        'level'   => 'balanced',
        'if'      => array( 'editor' => array( 'classic' ) ),
        'not'     => array( 'woo_features' => array( 'blocks' ) ),
        'caution' => __( 'Check your cart and checkout pages afterwards.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_disable_widget_block_editor' => array(
        'title'   => __( 'Disable Gutenberg Widget Block Editor', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Brings back the simple classic widgets screen instead of the block-based one.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => false,
        'tab'     => 'block',
        'group'   => 'editor',
        'value'   => 'yes',
        'level'   => 'balanced',
        'if'      => array( 'editor' => array( 'classic', 'builder' ) ),
      ),
      'wcbloat_autoclose_welcome_guide' => array(
        'title'   => __( 'Welcome Guide', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops the block editor welcome popup appearing, while it stays available from the editor menu.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'block',
        'group'   => 'editor',
        'value'   => 'yes',
        'level'   => 'safe',
        'if'      => array( 'editor' => array( 'block' ) ),
      ),
      'wcbloat_disable_block_directory' => array(
        'title'   => __( 'WordPress Block Directory', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops the editor offering to install unreviewed blocks from WordPress.org, which keeps unknown code off your site.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'block',
        'group'   => 'editor',
        'value'   => 'yes',
        'level'   => 'safe',
      ),
      'wcbloat_disable_default_block_patterns' => array(
        'title'   => __( 'Remove the default block patterns', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Stops WordPress loading its built-in block patterns, so the editor opens with less to load.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'block',
        'group'   => 'editor',
        'value'   => 'yes',
        'level'   => 'balanced',
        'not'     => array( 'editor' => array( 'block' ) ),
      ),
      'wcbloat_disable_fullscreen_editor_mode' => array(
        'title'   => __( 'Auto-exit the Fullscreen Mode on editor load', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Opens the block editor with the admin menu visible, which is less confusing for people who edit now and then.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'block',
        'group'   => 'editor',
        'value'   => 'yes',
        'level'   => 'balanced',
        'if'      => array(
          'editor'      => array( 'block' ),
          'admin_users' => array( 'team', 'clients' ),
        ),
      ),
      'wcbloat_disable_template_editor' => array(
        'title'   => __( 'Deactivate the Template Editor', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Removes the option to edit theme templates from the editor, so nobody changes your page layouts by accident.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'block',
        'group'   => 'editor',
        'value'   => 'yes',
        'level'   => 'balanced',
        'if'      => array( 'editor' => array( 'classic', 'builder' ) ),
      ),

      /* Third-party plugins tab */
      'wcbloat_jetpack_installation_disable' => array(
        'title'    => __( 'Jetpack installation notice', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Hides the notice asking you to install Jetpack.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'woocommerce',
      ),
      'wcbloat_jetpack_disable' => array(
        'title'    => __( 'Jetpack promotions', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Hides Jetpack notices that advertise its paid services.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'jetpack',
      ),
      'wcbloat_jetpack_blaze_disable' => array(
        'title'    => __( 'Disable Jetpack Blaze', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the Jetpack Blaze advertising tool and its prompts from your admin.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'balanced',
        'requires' => 'jetpack',
      ),
      'wcbloat_elementor_widget_disable' => array(
        'title'    => __( 'Elementor Dashboard widget', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the Elementor news box from your WordPress dashboard.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'elementor',
      ),
      'wcbloat_elementor_google_fonts' => array(
        'title'    => __( 'Elementor Google Fonts', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Stops Elementor loading fonts from Google servers, which makes pages faster and sends less visitor data to Google.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'max',
        'requires' => 'elementor',
        'caution'  => __( 'Text set in a Google font will fall back to another font unless your theme loads it.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wc_skyverge_disable' => array(
        'title'    => __( 'SkyVerge Dashboard', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the extra SkyVerge menu and its stylesheet from your admin.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'skyverge',
      ),
      'wcbloat_yoast_premium_disable' => array(
        'title'    => __( 'Ads, Premium nags, Premium menu', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Hides Yoast SEO adverts and Premium upgrade prompts throughout your admin.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'balanced',
        'requires' => 'yoast',
      ),
      'wcbloat_yoast_admin_bar_disable' => array(
        // The settings field reuses the "Ads, Premium nags, Premium menu" title by mistake; use the checkbox label
        'title'    => __( 'Disable Yoast SEO Admin bar item', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the Yoast SEO menu from the admin bar, so it has more room.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'balanced',
        'requires' => 'yoast',
      ),
      'wcbloat_yoast_html_comments_disable' => array(
        'title'    => __( 'Remove HTML Comments from the Front-end', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the Yoast SEO comments from your page source, so pages are slightly smaller.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'yoast',
      ),
      'wcbloat_yoast_widget_disable' => array(
        'title'    => __( 'Remove Yoast SEO Dashboard widget', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the Yoast SEO box from your WordPress dashboard, so it loads faster.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'yoast',
      ),
      'wcbloat_cf7_disable' => array(
        'title'    => __( 'Contact Form 7 JavaScript and CSS', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Stops Contact Form 7 loading its files on every page, so pages without a form are lighter.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => null,
        'requires' => 'cf7',
        'caution'  => __( 'The files then have to be added to your contact page by hand, or the form loses its styling and checks.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_updraftplus_menubar_disable' => array(
        'title'    => __( 'Hide "UpdraftPlus" on admin toolbar', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the UpdraftPlus menu from the admin bar, while backups keep running as usual.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'updraftplus',
      ),
      'wcbloat_acf_hide_menu' => array(
        'title'    => __( 'Hide Advanced Custom Fields admin menu', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Hides the Custom Fields menu, so your clients cannot change field settings your site depends on.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'balanced',
        'if'       => array( 'admin_users' => array( 'clients' ) ),
        'requires' => 'acf',
        'caution'  => __( 'Switch it off again when you need to edit your field groups.', 'disable-dashboard-for-woocommerce' ),
      ),
      'wcbloat_wpml_remove_meta' => array(
        'title'    => __( 'Remove WPML Meta Generator Tag', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Hides the WPML version number from your page source.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => true,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'wpml',
      ),
      'wcbloat_wpdesk_disable_dashboard_widget' => array(
        'title'    => __( 'Disable WP Desk dashboard widget', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the "Grow your business with WP Desk" advert from your WordPress dashboard.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'wpdesk',
      ),
      'wcbloat_flexible_shipping_remove_menu' => array(
        'title'    => __( '"Shipping Extensions" menu entry', 'disable-dashboard-for-woocommerce' ),
        'benefit'  => __( 'Removes the "Shipping Extensions" advert entry from the WooCommerce menu.', 'disable-dashboard-for-woocommerce' ),
        'pro'      => false,
        'tab'      => 'thirdparty',
        'group'    => 'plugins',
        'value'    => 'yes',
        'level'    => 'safe',
        'requires' => 'flexible_shipping',
      ),

      /* AI crawlers tab. Never suggested by the wizard: who may read the site is the owner's choice */
      'wcbloat_ai_crawlers_block' => array(
        'title'   => __( 'Block AI crawlers', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Choose which AI companies may read your site. Keep your content out of AI training and stay visible in AI search.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'ai',
        'group'   => 'security',
        'value'   => wcbloat_ai_crawler_keys( 'training' ),
        'level'   => null,
      ),
      'wcbloat_ai_crawlers_enforce' => array(
        'title'   => __( 'Refuse blocked crawlers', 'disable-dashboard-for-woocommerce' ),
        'benefit' => __( 'Turns away blocked AI crawlers that ignore your robots.txt.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'ai',
        'group'   => 'security',
        'value'   => 'yes',
        'level'   => null,
      ),
      'wcbloat_llms_txt_enable' => array(
        'title'   => 'llms.txt',
        'benefit' => __( 'Gives AI tools a list of your pages, posts and products, and keeps it up to date.', 'disable-dashboard-for-woocommerce' ),
        'pro'     => true,
        'tab'     => 'ai',
        'group'   => 'speed',
        'value'   => 'yes',
        'level'   => null,
      ),
    );
  }
}

// Is a plugin active (by its basename)? Mirrors wcbloat_is_woo_active(): when this plugin is network
// activated, the other plugin must be network activated too
if ( !function_exists( 'wcbloat_wizard_plugin_is_active' ) ) {
  function wcbloat_wizard_plugin_is_active( $plugin )
  {
    if ( !function_exists( 'is_plugin_active_for_network' ) ) {
      require_once( ABSPATH . '/wp-admin/includes/plugin.php' );
    }

    $basename = defined( 'WCBLOAT_PLUGIN_BASENAME' ) ? WCBLOAT_PLUGIN_BASENAME : 'disable-dashboard-for-woocommerce/disable-dashboard-for-woocommerce.php';

    if ( is_multisite() && is_plugin_active_for_network( $basename ) ) {
      return is_plugin_active_for_network( $plugin );
    }
    return is_plugin_active( $plugin );
  }
}

// Is a class loaded whose name starts with one of the prefixes (for plugin families without a fixed folder name)
if ( !function_exists( 'wcbloat_wizard_class_prefix_loaded' ) ) {
  function wcbloat_wizard_class_prefix_loaded( $prefixes )
  {
    static $classes = null;

    if ( $classes === null ) {
      $classes = get_declared_classes();
    }
    foreach ( $classes as $class ) {
      foreach ( (array) $prefixes as $prefix ) {
        if ( stripos( $class, $prefix ) === 0 ) {
          return true;
        }
      }
    }
    return false;
  }
}

// Which of the supported plugins are active: key => bool
if ( !function_exists( 'wcbloat_wizard_detected' ) ) {
  function wcbloat_wizard_detected()
  {
    // Key => plugin basenames (any match counts), plus a runtime check for non-standard folder names
    $plugins = array(
      'jetpack'           => array( 'jetpack/jetpack.php' ),
      'yoast'             => array( 'wordpress-seo/wp-seo.php', 'wordpress-seo-premium/wp-seo-premium.php' ),
      'elementor'         => array( 'elementor/elementor.php' ),
      'cf7'               => array( 'contact-form-7/wp-contact-form-7.php' ),
      'updraftplus'       => array( 'updraftplus/updraftplus.php' ),
      'acf'               => array( 'advanced-custom-fields/acf.php', 'advanced-custom-fields-pro/acf.php', 'secure-custom-fields/secure-custom-fields.php' ),
      'wpml'              => array( 'sitepress-multilingual-cms/sitepress.php' ),
      'skyverge'          => array(),
      'wpdesk'            => array( 'flexible-checkout-fields/flexible-checkout-fields.php', 'flexible-invoices/flexible-invoices.php', 'shopmagic-for-woocommerce/shopMagic.php', 'flexible-product-fields/flexible-product-fields.php' ),
      'flexible_shipping' => array( 'flexible-shipping/flexible-shipping.php' ),
      'stripe'            => array( 'woocommerce-gateway-stripe/woocommerce-gateway-stripe.php' ),
    );

    $runtime = array(
      'jetpack'           => defined( 'JETPACK__VERSION' ) || class_exists( 'Jetpack' ),
      'yoast'             => defined( 'WPSEO_VERSION' ),
      'elementor'         => defined( 'ELEMENTOR_VERSION' ),
      'cf7'               => defined( 'WPCF7_VERSION' ),
      'updraftplus'       => class_exists( 'UpdraftPlus' ),
      'acf'               => class_exists( 'ACF' ),
      'wpml'              => defined( 'ICL_SITEPRESS_VERSION' ),
      // SkyVerge plugins bundle a versioned framework: SkyVerge\WooCommerce\PluginFramework\v5_x_y\...
      'skyverge'          => wcbloat_wizard_class_prefix_loaded( array( 'SkyVerge\\WooCommerce\\PluginFramework\\', 'SV_WC_Plugin' ) ),
      'wpdesk'            => wcbloat_wizard_class_prefix_loaded( array( 'WPDesk\\', 'WPDesk_' ) ),
      'flexible_shipping' => defined( 'FLEXIBLE_SHIPPING_VERSION' ) || class_exists( 'WPDesk_Flexible_Shipping' ),
      'stripe'            => class_exists( 'WC_Stripe' ),
    );

    $detected = array( 'woocommerce' => (bool) wcbloat_is_woo_active() );

    foreach ( $plugins as $key => $basenames ) {
      $active = !empty( $runtime[ $key ] );
      foreach ( $basenames as $basename ) {
        if ( $active ) {
          break;
        }
        $active = wcbloat_wizard_plugin_is_active( $basename );
      }
      $detected[ $key ] = (bool) $active;
    }

    return $detected;
  }
}

// Wizard steps, in order. Defaults are guessed from the site, so they are only a starting point.
if ( !function_exists( 'wcbloat_wizard_questions' ) ) {
  function wcbloat_wizard_questions()
  {
    $detected = wcbloat_wizard_detected();
    $is_block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();

    // WooCommerce extras: assume reports are used, add what is clearly in use on this site
    $woo_default = array( 'analytics' );
    if ( wcbloat_wizard_plugin_is_active( 'woocommerce-payments/woocommerce-payments.php' ) ) {
      $woo_default[] = 'woopayments';
    }
    if ( wcbloat_wizard_plugin_is_active( 'woocommerce-shipping/woocommerce-shipping.php' ) || wcbloat_wizard_plugin_is_active( 'woocommerce-services/woocommerce-services.php' ) ) {
      $woo_default[] = 'shipping_labels';
    }
    if ( $is_block_theme ) {
      $woo_default[] = 'blocks';
    }

    // Admin users: anyone besides one admin who is not a customer or subscriber
    $staff = get_users(
      array(
        'role__not_in' => array( 'subscriber', 'customer' ),
        'number'       => 2,
        'fields'       => 'ID',
        'count_total'  => false,
      )
    );
    $users_default = count( $staff ) > 1 ? 'team' : 'just_me';

    // Site features
    $site_default = array();
    $posts = wp_count_posts( 'post' );
    if ( isset( $posts->publish ) && (int) $posts->publish > 1 ) {
      $site_default[] = 'blog';
    }
    if ( get_option( 'default_comment_status' ) === 'open' || ( $detected['woocommerce'] && get_option( 'woocommerce_enable_reviews', 'yes' ) === 'yes' ) ) {
      $site_default[] = 'comments';
    }
    foreach ( (array) wp_get_sidebars_widgets() as $sidebar => $widgets ) {
      if ( $sidebar !== 'wp_inactive_widgets' && $sidebar !== 'array_version' && !empty( $widgets ) ) {
        $site_default[] = 'widgets';
        break;
      }
    }
    if ( $detected['jetpack'] || get_option( 'using_application_passwords' ) ) {
      $site_default[] = 'connected';
    }

    // Editor
    $template = get_template();
    if ( $detected['elementor'] || class_exists( 'FLBuilder' ) || $template === 'Divi' || $template === 'bricks' ) {
      $editor_default = 'builder';
    } elseif ( wcbloat_wizard_plugin_is_active( 'classic-editor/classic-editor.php' ) || get_option( 'wcbloat_disable_gutenberg' ) === 'yes' ) {
      $editor_default = 'classic';
    } else {
      $editor_default = 'block';
    }

    return array(
      array(
        'id'          => 'woo_features',
        'title'       => __( 'Which WooCommerce features do you use?', 'disable-dashboard-for-woocommerce' ),
        'description' => __( 'Tick everything you use. Anything you leave unticked can be switched off to make your store faster.', 'disable-dashboard-for-woocommerce' ),
        'type'        => 'multi',
        'requires'    => 'woocommerce',
        'default'     => $woo_default,
        'options'     => array(
          array(
            'value'       => 'analytics',
            'label'       => __( 'Analytics and reports', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'The WooCommerce Analytics menu and the sales charts on the Home screen.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'app',
            'label'       => __( 'The WooCommerce mobile app', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'You manage orders or check sales on your phone.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'woopayments',
            'label'       => __( 'WooPayments', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'You take card payments through WooPayments.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'marketing',
            'label'       => __( 'The Marketing menu', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'You run campaigns from WooCommerce > Marketing. Coupons work either way.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'shipping_labels',
            'label'       => __( 'WooCommerce Shipping labels', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'You buy and print shipping labels from the order screen.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'attribution',
            'label'       => __( 'Order origin data', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'You look at where customers came from (the "Origin" column on orders).', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'blocks',
            'label'       => __( 'WooCommerce blocks in my pages', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'For example a mini cart in the header or a product grid block, outside cart and checkout.', 'disable-dashboard-for-woocommerce' ),
          ),
        ),
      ),
      array(
        'id'          => 'admin_users',
        'title'       => __( 'Who logs in to this site?', 'disable-dashboard-for-woocommerce' ),
        'description' => __( 'This decides how far to tidy up and rebrand the admin.', 'disable-dashboard-for-woocommerce' ),
        'type'        => 'single',
        'default'     => $users_default,
        'options'     => array(
          array(
            'value'       => 'just_me',
            'label'       => __( 'Just me', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'I am the only person who uses the admin.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'team',
            'label'       => __( 'Me and my team', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'Staff or editors log in to handle orders or content.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'clients',
            'label'       => __( 'I build this site for a client', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'Hide WordPress branding and tools the client should not touch.', 'disable-dashboard-for-woocommerce' ),
          ),
        ),
      ),
      array(
        'id'          => 'site_features',
        'title'       => __( 'Which of these does your site use?', 'disable-dashboard-for-woocommerce' ),
        'description' => __( 'Tick what your visitors or your tools rely on. Unticked features can be switched off.', 'disable-dashboard-for-woocommerce' ),
        'type'        => 'multi',
        'default'     => $site_default,
        'options'     => array(
          array(
            'value'       => 'blog',
            'label'       => __( 'A blog or news section', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'You publish posts that people may follow by RSS feed.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'comments',
            'label'       => __( 'Comments or product reviews', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'Visitors can leave comments on posts or reviews on products.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'widgets',
            'label'       => __( 'Widgets in a sidebar or footer', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'For example product filters, a cart or a search box in a sidebar.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'embeds',
            'label'       => __( 'Embedded posts from other sites', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'You paste links to other WordPress sites or social posts to show them in a page.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'connected',
            'label'       => __( 'Outside apps that log in to the site', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'For example Jetpack, a blogging app, Zapier or a stock sync service.', 'disable-dashboard-for-woocommerce' ),
          ),
        ),
      ),
      array(
        'id'          => 'editor',
        'title'       => __( 'How do you edit your pages and posts?', 'disable-dashboard-for-woocommerce' ),
        'description' => __( 'Pick the one you use most.', 'disable-dashboard-for-woocommerce' ),
        'type'        => 'single',
        'default'     => $editor_default,
        'options'     => array(
          array(
            'value'       => 'block',
            'label'       => __( 'The WordPress block editor', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'You build pages from blocks (also called Gutenberg).', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'classic',
            'label'       => __( 'The classic editor', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'You write in a single text box with a toolbar, like a word processor.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'builder',
            'label'       => __( 'A page builder', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'For example Elementor, Divi, Beaver Builder or Bricks.', 'disable-dashboard-for-woocommerce' ),
          ),
        ),
      ),
      array(
        'id'          => 'level',
        'title'       => __( 'How far should we go?', 'disable-dashboard-for-woocommerce' ),
        'description' => __( 'You can review every change before it is made, and switch anything back later.', 'disable-dashboard-for-woocommerce' ),
        'type'        => 'single',
        'default'     => 'balanced',
        'options'     => array(
          array(
            'value'       => 'safe',
            'label'       => __( 'Safe', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'Only changes that cannot affect what you or your visitors use.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'balanced',
            'label'       => __( 'Balanced', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'Recommended. A clear speed and clean-up gain that suits most sites.', 'disable-dashboard-for-woocommerce' ),
          ),
          array(
            'value'       => 'max',
            'label'       => __( 'Maximum', 'disable-dashboard-for-woocommerce' ),
            'description' => __( 'Everything that fits your answers, including changes worth checking on your site afterwards.', 'disable-dashboard-for-woocommerce' ),
          ),
        ),
      ),
    );
  }
}

// Clean up untrusted answers (e.g. $_POST): every question id present, only declared values, defaults filled in.
// For a multi question, a missing key means "use the default", while a present but empty value (an empty array,
// or only empty strings, e.g. from a hidden "name[]" field with value "") means "nothing selected".
if ( !function_exists( 'wcbloat_wizard_sanitize_answers' ) ) {
  function wcbloat_wizard_sanitize_answers( $raw )
  {
    $raw = is_array( $raw ) ? wp_unslash( $raw ) : array();
    $clean = array();

    foreach ( wcbloat_wizard_questions() as $question ) {
      $id = $question['id'];
      $allowed = array();
      foreach ( $question['options'] as $option ) {
        $allowed[] = $option['value'];
      }

      if ( $question['type'] === 'multi' ) {
        $default = array_values( array_intersect( $allowed, (array) $question['default'] ) );
        if ( !array_key_exists( $id, $raw ) ) {
          $clean[ $id ] = $default;
          continue;
        }
        $values = is_array( $raw[ $id ] ) ? $raw[ $id ] : array( $raw[ $id ] );
        $selected = array();
        foreach ( $values as $value ) {
          if ( is_scalar( $value ) && in_array( (string) $value, $allowed, true ) ) {
            $selected[] = (string) $value;
          }
        }
        // Keep the declared option order
        $clean[ $id ] = array_values( array_intersect( $allowed, $selected ) );
      } else {
        $value = isset( $raw[ $id ] ) && is_scalar( $raw[ $id ] ) ? (string) $raw[ $id ] : '';
        $clean[ $id ] = in_array( $value, $allowed, true ) ? $value : (string) $question['default'];
      }
    }

    return $clean;
  }
}

// Does an answer match a list of values (single: equal to one of them, multi: at least one in common)
if ( !function_exists( 'wcbloat_wizard_answer_matches' ) ) {
  function wcbloat_wizard_answer_matches( $answers, $question_id, $values )
  {
    if ( !isset( $answers[ $question_id ] ) ) {
      return false;
    }
    $answer = $answers[ $question_id ];
    if ( is_array( $answer ) ) {
      return count( array_intersect( $answer, (array) $values ) ) > 0;
    }
    return in_array( $answer, (array) $values, true );
  }
}

// Site checks the answers can't express: skip recommendations that would have no effect or would break something
if ( !function_exists( 'wcbloat_wizard_feature_fits_site' ) ) {
  function wcbloat_wizard_feature_fits_site( $option_name, $detected )
  {
    $is_block_theme = function_exists( 'wp_is_block_theme' ) && wp_is_block_theme();

    switch ( $option_name ) {
      // Block themes need the block library and the Template Editor; the other two only work on block themes
      case 'wcbloat_disable_gutenberg':
      case 'wcbloat_disable_template_editor':
      case 'wcbloat_classic_global_styles_disable':
        return !$is_block_theme;
      case 'wcbloat_wc_hooked_blocks_disable':
        return $is_block_theme;
      // Jetpack talks to WordPress.com over XML-RPC
      case 'wcbloat_xml_rpc_disable':
        return empty( $detected['jetpack'] );
      // Implemented in the PRO functions only, so it does nothing in the free version
      case 'wcbloat_jetpack_installation_disable':
        return wcbloat_is_pro();
    }
    return true;
  }
}

// Options the plugin treats as switched on while they are not stored in the database, with the value that
// switches each one off. Checked against the implementing code: wcbloat_admin_disable is a radio where 'no' means
// "Keep WooCommerce Admin enabled (do nothing)"; the two checkboxes store 'no' when unticked.
if ( !function_exists( 'wcbloat_feature_default_on_options' ) ) {
  function wcbloat_feature_default_on_options()
  {
    return array(
      'wcbloat_admin_disable'     => 'no',
      'wcbloat_marketing_disable' => 'no',
      'wcbloat_wc_helper_disable' => 'no',
    );
  }
}

// Is an option explicitly stored with its "on" value (for a list option: does it already contain every value).
// An option that is only on because of a default (not stored) does not count as active.
if ( !function_exists( 'wcbloat_feature_is_active' ) ) {
  function wcbloat_feature_is_active( $option_name, $value )
  {
    $current = get_option( $option_name, null );

    if ( $current === null ) {
      return false;
    }
    if ( is_array( $value ) ) {
      return is_array( $current ) && count( array_diff( $value, $current ) ) === 0;
    }
    return $current === $value;
  }
}

// Recommended options for sanitized answers, ordered by group and then by registry order
if ( !function_exists( 'wcbloat_wizard_plan' ) ) {
  function wcbloat_wizard_plan( $answers )
  {
    $answers = is_array( $answers ) ? $answers : array();
    $ranks = array( 'safe' => 1, 'balanced' => 2, 'max' => 3 );
    $chosen = isset( $answers['level'] ) && isset( $ranks[ $answers['level'] ] ) ? $ranks[ $answers['level'] ] : $ranks['balanced'];
    $detected = wcbloat_wizard_detected();
    $is_pro = wcbloat_is_pro();

    $by_group = array_fill_keys( array_keys( wcbloat_wizard_groups() ), array() );

    foreach ( wcbloat_feature_registry() as $option_name => $feature ) {
      if ( !isset( $feature['level'] ) || !isset( $ranks[ $feature['level'] ] ) || $ranks[ $feature['level'] ] > $chosen ) {
        continue;
      }
      if ( !empty( $feature['requires'] ) && empty( $detected[ $feature['requires'] ] ) ) {
        continue;
      }
      if ( !empty( $feature['if'] ) ) {
        foreach ( $feature['if'] as $question_id => $values ) {
          if ( !wcbloat_wizard_answer_matches( $answers, $question_id, $values ) ) {
            continue 2;
          }
        }
      }
      if ( !empty( $feature['not'] ) ) {
        foreach ( $feature['not'] as $question_id => $values ) {
          if ( wcbloat_wizard_answer_matches( $answers, $question_id, $values ) ) {
            continue 2;
          }
        }
      }
      if ( !wcbloat_wizard_feature_fits_site( $option_name, $detected ) ) {
        continue;
      }

      $by_group[ $feature['group'] ][] = array(
        'option'  => $option_name,
        'title'   => $feature['title'],
        'benefit' => $feature['benefit'],
        'group'   => $feature['group'],
        'pro'     => (bool) $feature['pro'],
        'locked'  => $feature['pro'] && !$is_pro,
        'active'  => wcbloat_feature_is_active( $option_name, $feature['value'] ),
        'caution' => isset( $feature['caution'] ) ? $feature['caution'] : '',
      );
    }

    $plan = array();
    foreach ( $by_group as $items ) {
      foreach ( $items as $item ) {
        $plan[] = $item;
      }
    }
    return $plan;
  }
}

// Switch on the given options (untrusted list). List options get the recommended keys added to what is already
// selected. One exception to "only switches things on", for a first run on a fresh install ($fresh_install):
// options that are on by default while not stored (wcbloat_feature_default_on_options()) and were not in the
// list get their off value stored, so the user's answers decide instead of the plugin default. Options already
// stored in the database are never switched off, and on an existing site the plugin defaults are left alone.
// Returns the number written and the number skipped as PRO (the default-off writes are not counted).
if ( !function_exists( 'wcbloat_wizard_apply' ) ) {
  function wcbloat_wizard_apply( $option_names, $fresh_install = false )
  {
    $result = array( 'applied' => 0, 'locked' => 0 );

    if ( !is_array( $option_names ) ) {
      return $result;
    }

    $registry = wcbloat_feature_registry();
    $is_pro = wcbloat_is_pro();
    $done = array();

    foreach ( $option_names as $option_name ) {
      if ( !is_string( $option_name ) || !isset( $registry[ $option_name ] ) || isset( $done[ $option_name ] ) ) {
        continue;
      }
      $done[ $option_name ] = true;
      $feature = $registry[ $option_name ];

      if ( $feature['pro'] && !$is_pro ) {
        $result['locked']++;
        continue;
      }

      $value = $feature['value'];
      if ( is_array( $value ) ) {
        $current = get_option( $option_name );
        $current = is_array( $current ) ? $current : array();
        $value = array_values( array_unique( array_merge( $current, $value ) ) );
      }

      update_option( $option_name, $value );
      $result['applied']++;
    }

    if ( !$fresh_install ) {
      return $result;
    }

    // Not chosen and only on by default: store the off value so the default no longer applies
    foreach ( wcbloat_feature_default_on_options() as $option_name => $off_value ) {
      if ( isset( $done[ $option_name ] ) || !isset( $registry[ $option_name ] ) ) {
        continue;
      }
      if ( get_option( $option_name, null ) === null ) {
        update_option( $option_name, $off_value );
      }
    }

    return $result;
  }
}

// The PRO-only entries of the registry
if ( !function_exists( 'wcbloat_pro_features' ) ) {
  function wcbloat_pro_features()
  {
    $pro = array();
    foreach ( wcbloat_feature_registry() as $option_name => $feature ) {
      if ( !empty( $feature['pro'] ) ) {
        $pro[ $option_name ] = $feature;
      }
    }
    return $pro;
  }
}

// Number of PRO-only options
if ( !function_exists( 'wcbloat_pro_feature_count' ) ) {
  function wcbloat_pro_feature_count()
  {
    return count( wcbloat_pro_features() );
  }
}
