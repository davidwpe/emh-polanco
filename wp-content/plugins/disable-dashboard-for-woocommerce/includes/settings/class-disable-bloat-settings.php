<?php

if ( !defined( 'ABSPATH' ) ) {
  exit; // Exit if accessed directly
}

// Add a position in Options menu in admin panel
function wcbloat_menu_page()
{
    add_options_page( esc_attr__( 'Disable Bloat', 'disable-dashboard-for-woocommerce' ), esc_attr__( 'Disable Bloat', 'disable-dashboard-for-woocommerce' ), 'manage_options', 'disable-bloat', 'wcbloat_options_page' );
}
add_action( 'admin_menu', 'wcbloat_menu_page' );

// Display admin options page
function wcbloat_options_page()
{
    // The setup wizard replaces the tabs when it is requested, or while it is pending after a fresh install
  if ( function_exists( 'wcbloat_wizard_is_view' ) && wcbloat_wizard_is_view() ) {
      wcbloat_wizard_render();
      return;
  }
  ?>
    <div class="wrap wcbloat-wrap">
        <h1 class="wp-heading-inline"><?php esc_attr_e( 'Disable Bloat for WordPress & WooCommerce', 'disable-dashboard-for-woocommerce' ); ?></h1>
        <?php if ( function_exists( 'wcbloat_wizard_header_link' ) ) {
            wcbloat_wizard_header_link();
        } ?>
        <hr class="wp-header-end">
        <?php
        // News card, filled from rocksolidplugins.com/promo/notices.json (see includes/functions/class-rsp-promo-card.php).
        // Not next to the opt-in notice: one question at a time
        if ( function_exists( 'rsp_promo_card_render' ) && !wcbloat_optin_notice_is_due() ) {
            echo '<div class="wcbloat-promo-card">';
            rsp_promo_card_render(
              'disable-bloat',
              WCBLOAT_VERSION,
              function_exists( 'wcbloat_fs' ) ? wcbloat_fs() : null,
              array(
                    'dismiss' => __( 'Dismiss', 'disable-dashboard-for-woocommerce' ),
                    'copy'    => __( 'Copy', 'disable-dashboard-for-woocommerce' ),
                    'copied'  => __( 'Copied', 'disable-dashboard-for-woocommerce' ),
                )
            );
            echo '</div>';
        }
        ?>
        <?php $active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'main'; ?>
        <h2 class="nav-tab-wrapper">
            <a href="?page=disable-bloat&tab=main" class="nav-tab <?php echo esc_attr( $active_tab ) == 'main' ? 'nav-tab-active' : ''; ?>"><?php esc_attr_e( 'WooCommerce', 'disable-dashboard-for-woocommerce' ); ?></a>
            <a href="?page=disable-bloat&tab=admin" class="nav-tab <?php echo esc_attr( $active_tab ) == 'admin' ? 'nav-tab-active' : ''; ?>"><?php esc_attr_e( 'Admin panel optimization', 'disable-dashboard-for-woocommerce' ); ?></a>
            <a href="?page=disable-bloat&tab=performance" class="nav-tab <?php echo esc_attr( $active_tab ) == 'performance' ? 'nav-tab-active' : ''; ?>"><?php esc_attr_e( 'Site performance', 'disable-dashboard-for-woocommerce' ); ?></a>
            <a href="?page=disable-bloat&tab=wpcore" class="nav-tab <?php echo esc_attr( $active_tab ) == 'wpcore' ? 'nav-tab-active' : ''; ?>"><?php esc_attr_e( 'WordPress Core', 'disable-dashboard-for-woocommerce' ); ?></a>
            <a href="?page=disable-bloat&tab=block" class="nav-tab <?php echo esc_attr( $active_tab ) == 'block' ? 'nav-tab-active' : ''; ?>"><?php esc_attr_e( 'Block Editor', 'disable-dashboard-for-woocommerce' ); ?></a>
            <a href="?page=disable-bloat&tab=thirdparty" class="nav-tab <?php echo esc_attr( $active_tab ) == 'thirdparty' ? 'nav-tab-active' : ''; ?>"><?php esc_attr_e( 'Third-party plugins bloat', 'disable-dashboard-for-woocommerce' ); ?></a>
            <a href="?page=disable-bloat&tab=ai" class="nav-tab <?php echo esc_attr( $active_tab ) == 'ai' ? 'nav-tab-active' : ''; ?>"><?php esc_attr_e( 'AI crawlers', 'disable-dashboard-for-woocommerce' ); ?></a>
            <a href="?page=disable-bloat&tab=data" class="nav-tab <?php echo esc_attr( $active_tab ) == 'data' ? 'nav-tab-active' : ''; ?>"><?php esc_attr_e( 'Plugin data', 'disable-dashboard-for-woocommerce' ); ?></a>


        </h2>
        <div class="disable-bloat-container">
            <form action="options.php" method="POST">
                <?php if ( $active_tab == 'main' ) {
                    settings_fields( 'wcbloat-main-options' );
                    wcbloat_do_settings_sections( 'wcbloat-main' );
                } elseif ( $active_tab == 'admin' ) {
                    settings_fields( 'wcbloat-admin-options' );
                    wcbloat_do_settings_sections( 'wcbloat-admin' );
                } elseif ( $active_tab == 'performance' ) {
                    settings_fields( 'wcbloat-performance-options' );
                    wcbloat_do_settings_sections( 'wcbloat-performance' );
                } elseif ( $active_tab == 'wpcore' ) {
                    settings_fields( 'wcbloat-wpcore-options' );
                    wcbloat_do_settings_sections( 'wcbloat-wpcore' );
                } elseif ( $active_tab == 'block' ) {
                    settings_fields( 'wcbloat-block-options' );
                    wcbloat_do_settings_sections( 'wcbloat-block' );
                } elseif ( $active_tab == 'thirdparty' ) {
                    settings_fields( 'wcbloat-thirdparty-options' );
                    wcbloat_do_settings_sections( 'wcbloat-thirdparty' );
                } elseif ( $active_tab == 'ai' ) {
                    settings_fields( 'wcbloat-ai-options' );
                    wcbloat_do_settings_sections( 'wcbloat-ai' );
                } elseif ( $active_tab == 'data' ) {
                    settings_fields( 'wcbloat-data-options' );
                    wcbloat_do_settings_sections( 'wcbloat-data' );
                }
                // The Plugin data tab renders its own save button and forms
                if ( $active_tab != 'data' ) : ?>
                <div class="wcbloat-submit"><?php submit_button( null, 'primary', 'submit', false ); ?></div>
                <?php endif; ?>
            </form>
        </div>
    </div>
  <?php
}

// Render a tab's settings sections like do_settings_sections(), but wrapped for styling:
// the untitled icon section and the first titled section become the tab intro (icon next to the title),
// every other section becomes its own block.
function wcbloat_do_settings_sections( $page )
{
    global $wp_settings_sections, $wp_settings_fields;

  if ( !isset( $wp_settings_sections[ $page ] ) ) {
      return;
  }

    $icon = '';
    $intro_done = false;

  foreach ( (array) $wp_settings_sections[ $page ] as $section ) {
      $has_fields = isset( $wp_settings_fields[ $page ][ $section['id'] ] );

      // Untitled section before the intro holds the tab icon
    if ( !$intro_done && '' === $section['title'] && !$has_fields ) {
        ob_start();
        call_user_func( $section['callback'], $section );
        $icon = ob_get_clean();
        continue;
    }

    if ( !$intro_done ) {
        $intro_done = true;
      ?>
        <div class="wcbloat-intro">
          <?php if ( $icon ) : ?>
            <div class="wcbloat-intro-icon" aria-hidden="true"><?php echo wp_kses_post( $icon ); ?></div>
          <?php endif; ?>
          <div class="wcbloat-intro-body">
            <h2><?php echo esc_html( $section['title'] ); ?></h2>
            <?php if ( $section['callback'] ) : ?>
              <div class="wcbloat-desc"><?php call_user_func( $section['callback'], $section ); ?></div>
            <?php endif; ?>
          </div>
        </div>
      <?php
      if ( !$has_fields ) {
          continue;
      }
        $section['title'] = '';
        $section['callback'] = null;
    }
    ?>
      <div class="wcbloat-section" id="<?php echo esc_attr( $section['id'] ); ?>">
        <?php if ( $section['title'] ) : ?>
          <h2><?php echo esc_html( $section['title'] ); ?></h2>
        <?php endif; ?>
        <?php if ( $section['callback'] ) : ?>
          <div class="wcbloat-desc"><?php call_user_func( $section['callback'], $section ); ?></div>
        <?php endif; ?>
        <?php if ( $has_fields ) : ?>
          <table class="form-table" role="presentation">
            <?php do_settings_fields( $page, $section['id'] ); ?>
          </table>
        <?php endif; ?>
      </div>
    <?php
  }
}


// Show a bar on WooCommerce settings screen if WooCommerce is not installed

function wcbloat_woo_not_installed_info_bar()
{
    // Check if WooCommmerce is active
  if ( !wcbloat_is_woo_active() ) {
      $woo_not_installed_bar =  sprintf( '<p class="wcbloat-bar">' . __( 'You need to <strong>activate WooCommerce</strong> to make the options below effective.', 'disable-dashboard-for-woocommerce' ) . '<hr /></p>' );
      return $woo_not_installed_bar;
  }
}

// "Buy PRO" bar
function wcbloat_buy_pro_bar()
{
    // Banner markup lives in class-disable-bloat-pro-upsell.php
    return wcbloat_is_pro() ? '' : wcbloat_pro_upsell_banner();
}


// Register a yes/no checkbox setting and its field in one go.
// $args: page, group, section, title, label, description (may contain HTML), pro (bool).
function wcbloat_add_checkbox_setting( $option_name, $args )
{
    add_settings_field(
      $option_name,
      $args['title'],
      'wcbloat_checkbox_setting_callback',
      $args['page'],
      $args['section'],
      array_merge( $args, array( 'option_name' => $option_name ) )
    );
    register_setting(
      $args['group'],
      $option_name,
      array('sanitize_callback' => 'sanitize_key')
    );
}

// Render a checkbox registered with wcbloat_add_checkbox_setting()
function wcbloat_checkbox_setting_callback( $args )
{
    $option_name = $args['option_name'];
    $is_pro = !empty( $args['pro'] );
  ?>
    <input type='hidden' name='<?php echo esc_attr( $option_name ); ?>' value='no'>
    <label><input type='checkbox' name='<?php echo esc_attr( $option_name ); ?>' <?php checked( get_option( $option_name ), 'yes' );
    echo $is_pro ? wcbloat_is_pro_readonly() : ''; ?> value='yes'> <?php echo esc_html( $args['label'] );
    echo $is_pro ? wcbloat_is_pro_badge() : ''; ?></label>
    <p><?php echo wp_kses_post( $args['description'] ); ?></p>
  <?php
}

// Options that store a list of keys (multi-checkbox fields)
function wcbloat_array_option_names()
{
    return array(
      'wcbloat_admin_disable_features',
      'wcbloat_wp_dashboard_widgets_disable',
      'wcbloat_wp_sidebar_widgets_disable',
      'wcbloat_ai_crawlers_block',
      'wcbloat_llms_txt_types',
    );
}

// Sanitize a multi-checkbox value: keep an array of sanitized scalar keys only (nested values are dropped)
function wcbloat_sanitize_key_array( $value )
{
  if ( !is_array( $value ) ) {
      return array();
  }
    $value = array_filter( $value, 'is_scalar' );
    return array_values( array_filter( array_map( 'sanitize_key', array_map( 'strval', $value ) ) ) );
}

// Keywords that keep a third-party admin notice visible ("Notices from other plugins" option)
function wcbloat_default_notice_keywords()
{
    return 'saved, payment, error, failed, expired, security, database';
}

// Sanitize a comma-separated keyword list: lowercase, trimmed, no duplicates, joined with ", "
function wcbloat_sanitize_keyword_list( $value )
{
  if ( !is_scalar( $value ) ) {
      return '';
  }
    $words = preg_split( '/[,\n]+/', strtolower( sanitize_textarea_field( (string) $value ) ) );
    $words = array_unique( array_filter( array_map( 'trim', $words ) ) );
    return implode( ', ', $words );
}

// The keyword list as an array
function wcbloat_notice_keywords()
{
    $value = get_option( 'wcbloat_third_party_notices_keep', wcbloat_default_notice_keywords() );
    $value = wcbloat_sanitize_keyword_list( $value );
    return $value === '' ? array() : explode( ', ', $value );
}

// Options that store free text, with their sanitize callback (used by the settings import)
function wcbloat_text_option_names()
{
    return array(
      'wcbloat_third_party_notices_keep' => 'wcbloat_sanitize_keyword_list',
      'wcbloat_llms_txt_intro'           => 'sanitize_textarea_field',
    );
}

// Is the current field PRO only
function wcbloat_is_pro_readonly()
{
    return wcbloat_is_pro() ? '' : ' disabled="disabled"';
}

// If the field is PRO-only, display a PRO badge
function wcbloat_is_pro_badge()
{
    // The popup script (class-disable-bloat-pro-upsell.php) makes this badge the keyboard trigger of its row
    return wcbloat_is_pro() ? '' : '<span class="wcbloat-pro-label">PRO</span>';
}

// Include options pages
require_once 'class-disable-bloat-settings-main.php';
require_once 'class-disable-bloat-settings-admin.php';
require_once 'class-disable-bloat-settings-performance.php';
require_once 'class-disable-bloat-settings-wpcore.php';
require_once 'class-disable-bloat-settings-block.php';
require_once 'class-disable-bloat-settings-thirdparty.php';
require_once 'class-disable-bloat-settings-ai.php';
require_once 'class-disable-bloat-settings-plugin-data.php';


// Remove top-level plugin menu. Fix of a Freemius-related bug, which caused adding unnecessary admin menu (multisite only)

add_action( 'admin_head', 'wcbloat_remove_multisite_plugin_menu' );
function wcbloat_remove_multisite_plugin_menu()
{
    remove_menu_page( 'disable-dashboard-for-woocommerce' );
}
