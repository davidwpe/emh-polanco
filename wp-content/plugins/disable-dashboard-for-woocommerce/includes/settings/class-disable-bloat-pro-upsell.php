<?php

if ( !defined( 'ABSPATH' ) ) {
  exit; // Exit if accessed directly
}

/* PRO upsell on the settings page (free version only).
/* Locked PRO rows open a small popup on click that explains the feature and links to the sales page,
/* and wcbloat_buy_pro_bar() prints a short banner. Nothing opens on page load, and nothing is loaded
/* outside the plugin's own settings screen.
/***********************************************************************/

// Number of PRO-only options, 0 when the registry is not available
if ( !function_exists( 'wcbloat_pro_upsell_feature_count' ) ) {
  function wcbloat_pro_upsell_feature_count()
  {
    if ( function_exists( 'wcbloat_pro_feature_count' ) ) {
      return (int) wcbloat_pro_feature_count();
    }
    if ( function_exists( 'wcbloat_pro_features' ) ) {
      return count( (array) wcbloat_pro_features() );
    }
    return 0;
  }
}

// Short reasons to go PRO, all true of this plugin (see readme.txt)
if ( !function_exists( 'wcbloat_pro_upsell_reasons' ) ) {
  function wcbloat_pro_upsell_reasons()
  {
    $reasons = array();
    $count = wcbloat_pro_upsell_feature_count();

    if ( $count > 0 ) {
      $reasons[] = sprintf(
        /* translators: %d: number of PRO-only options */
        _n(
          '%d extra option for WooCommerce, WordPress and other plugins',
          '%d extra options for WooCommerce, WordPress and other plugins',
          $count,
          'disable-dashboard-for-woocommerce'
        ),
        $count
      );
    } else {
      $reasons[] = __( 'Extra options for WooCommerce, WordPress and other plugins', 'disable-dashboard-for-woocommerce' );
    }

    $reasons[] = __( 'Up to 10 fewer scripts and stylesheets per store page in our tests', 'disable-dashboard-for-woocommerce' );
    $reasons[] = __( 'Switch everything on right here on this page, no code needed', 'disable-dashboard-for-woocommerce' );

    return $reasons;
  }
}

// Load the popup assets on the plugin settings screen, free version only, not in the setup wizard
if ( !function_exists( 'wcbloat_pro_upsell_assets' ) ) {
  function wcbloat_pro_upsell_assets()
  {
    if ( !function_exists( 'get_current_screen' ) || !function_exists( 'wcbloat_is_pro' ) ) {
      return;
    }

    $screen = get_current_screen();

    if ( !$screen || $screen->base !== 'settings_page_disable-bloat' || wcbloat_is_pro() || wcbloat_wizard_is_view() ) {
      return;
    }

    // plugin_dir_url() of the includes/ folder is the plugin root
    $base_url = plugin_dir_url( dirname( dirname( __FILE__ ) ) );
    $version = defined( 'WCBLOAT_VERSION' ) ? WCBLOAT_VERSION : false;

    wp_enqueue_style( 'wcbloat_pro_upsell_css', $base_url . 'assets/css/disable-bloat-pro-upsell.css', array( 'dashicons' ), $version );
    wp_enqueue_script( 'wcbloat_pro_upsell_js', $base_url . 'assets/js/disable-bloat-pro-upsell.js', array( 'jquery' ), $version, true );

    $features = array();
    if ( function_exists( 'wcbloat_pro_features' ) ) {
      foreach ( (array) wcbloat_pro_features() as $option_name => $feature ) {
        $features[ $option_name ] = array(
          'title'   => isset( $feature['title'] ) ? wp_strip_all_tags( $feature['title'] ) : '',
          'benefit' => isset( $feature['benefit'] ) ? wp_strip_all_tags( $feature['benefit'] ) : '',
        );
      }
    }

    // These PRO options are not in the registry (the setup wizard cannot recommend a list or a text field)
    $features['wcbloat_wp_sidebar_widgets_disable'] = array(
      'title'   => __( 'Disable Sidebar WordPress Widgets', 'disable-dashboard-for-woocommerce' ),
      'benefit' => __( 'Removes the built-in widgets you never use, so the widget screen is shorter and WordPress has less to load.', 'disable-dashboard-for-woocommerce' ),
    );
    $features['wcbloat_third_party_notices_keep'] = array(
      'title'   => __( 'Always show notices containing', 'disable-dashboard-for-woocommerce' ),
      'benefit' => __( 'Lets you choose which notices from other plugins stay visible, so you still see the important ones.', 'disable-dashboard-for-woocommerce' ),
    );

    foreach ( array( 'wcbloat_llms_txt_intro', 'wcbloat_llms_txt_types' ) as $option_name ) {
      $features[ $option_name ] = $features['wcbloat_llms_txt_enable'];
    }

    wp_localize_script(
      'wcbloat_pro_upsell_js',
      'wcbloatProUpsell',
      array(
        'features' => $features,
        'reasons'  => wcbloat_pro_upsell_reasons(),
        // The JS swaps __OPTION__ for the option name, so every feature gets its own campaign
        'url'      => wcbloat_upgrade_url( 'Popup __OPTION__' ),
        'i18n'     => array(
          'eyebrow'      => __( 'PRO option', 'disable-dashboard-for-woocommerce' ),
          'fallbackName' => __( 'This option', 'disable-dashboard-for-woocommerce' ),
          'fallback'     => __( 'This option is part of Disable Bloat PRO. Upgrade to switch it on from this page.', 'disable-dashboard-for-woocommerce' ),
          'reasonsTitle' => __( 'With PRO you get', 'disable-dashboard-for-woocommerce' ),
          'upgrade'      => __( 'Upgrade to PRO', 'disable-dashboard-for-woocommerce' ),
          'newTab'       => __( '(opens in a new tab)', 'disable-dashboard-for-woocommerce' ),
          'notNow'       => __( 'Not now', 'disable-dashboard-for-woocommerce' ),
          /* translators: %s: name of a PRO-only option */
          'trigger'      => __( 'PRO option: %s. Show what it does', 'disable-dashboard-for-woocommerce' ),
        ),
      )
    );
  }
  add_action( 'admin_enqueue_scripts', 'wcbloat_pro_upsell_assets' );
}

// Banner shown in section descriptions of the free version (returned by wcbloat_buy_pro_bar())
if ( !function_exists( 'wcbloat_pro_upsell_banner' ) ) {
  function wcbloat_pro_upsell_banner()
  {
    $count = wcbloat_pro_upsell_feature_count();

    if ( $count > 0 ) {
      $title = sprintf(
        /* translators: %d: number of PRO-only options */
        _n(
          'PRO adds %d more option to clean up and speed up your site',
          'PRO adds %d more options to clean up and speed up your site',
          $count,
          'disable-dashboard-for-woocommerce'
        ),
        $count
      );
    } else {
      $title = __( 'PRO adds more options to clean up and speed up your site', 'disable-dashboard-for-woocommerce' );
    }

    $text = __( 'Options marked PRO are already on this page. Click one to see what it does for your store.', 'disable-dashboard-for-woocommerce' );

    return '<div class="wcbloat-pro-banner">'
      . '<span class="wcbloat-pro-banner-icon dashicons dashicons-unlock" aria-hidden="true"></span>'
      . '<div class="wcbloat-pro-banner-body">'
      . '<strong class="wcbloat-pro-banner-title">' . esc_html( $title ) . '</strong>'
      . '<span class="wcbloat-pro-banner-text">' . esc_html( $text ) . '</span>'
      . '</div>'
      . '<a class="button button-primary wcbloat-pro-banner-button" href="' . esc_url( wcbloat_upgrade_url( 'Buy PRO Bar' ) ) . '" target="_blank" rel="noopener">'
      . esc_html__( 'Upgrade to PRO', 'disable-dashboard-for-woocommerce' )
      . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'disable-dashboard-for-woocommerce' ) . '</span>'
      . '</a>'
      . '</div>';
  }
}
