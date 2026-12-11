<?php

if ( !defined( 'ABSPATH' ) ) {
  exit; // Exit if accessed directly
}

/* Opt-in notice - ask sites that ran the plugin before 4.5.1 once, on the Disable Bloat settings page only, whether
/* they want to opt in. The button opens Freemius' own consent screen; nothing is sent unless they click Allow there.
/* State: wcbloat_optin_notice = accepted (went to the consent screen) | dismissed.
/***********************************************************************/
if ( !function_exists( 'wcbloat_optin_notice_is_due' ) ) {
  function wcbloat_optin_notice_is_due()
  {
    return get_option( 'wcbloat_fs_optin' ) === 'no'
      && get_option( 'wcbloat_optin_notice' ) === false
      && !is_multisite()
      && !wcbloat_is_pro()
      && !wcbloat_fs()->is_registered()
      && !wcbloat_wizard_is_view()
      && current_user_can( 'manage_options' );
  }
}

if ( !function_exists( 'wcbloat_optin_notice' ) ) {
  function wcbloat_optin_notice()
  {
    $screen = get_current_screen();

    if ( !$screen || $screen->id !== 'settings_page_disable-bloat' || !wcbloat_optin_notice_is_due() ) {
      return;
    }

    ?>
    <div class="notice notice-info wcbloat-optin-notice">
      <p>
        <strong><?php esc_html_e( 'Want Disable Bloat news by email?', 'disable-dashboard-for-woocommerce' ); ?></strong>
        <?php esc_html_e( 'You can also share basic site info, which helps us decide what to test. The next screen shows exactly what is shared, and nothing is sent unless you allow it there.', 'disable-dashboard-for-woocommerce' ); ?>
      </p>
      <p>
        <a class="button button-primary" href="<?php echo esc_url( wcbloat_optin_notice_url( 'accept' ) ); ?>">
          <?php esc_html_e( 'See what is shared', 'disable-dashboard-for-woocommerce' ); ?>
        </a>
        <a class="button" href="<?php echo esc_url( wcbloat_optin_notice_url( 'dismiss' ) ); ?>">
          <?php esc_html_e( 'No thanks', 'disable-dashboard-for-woocommerce' ); ?>
        </a>
      </p>
    </div>
    <?php
  }
  add_action( 'admin_notices', 'wcbloat_optin_notice' );
}

if ( !function_exists( 'wcbloat_optin_notice_url' ) ) {
  function wcbloat_optin_notice_url( $choice )
  {
    return wp_nonce_url( admin_url( 'admin-post.php?action=wcbloat_optin_notice&choice=' . $choice ), 'wcbloat_optin_notice' );
  }
}

if ( !function_exists( 'wcbloat_optin_notice_choice' ) ) {
  function wcbloat_optin_notice_choice()
  {
    check_admin_referer( 'wcbloat_optin_notice' );

    if ( !current_user_can( 'manage_options' ) ) {
      wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'disable-dashboard-for-woocommerce' ), 403 );
    }

    $args = array( 'page' => 'disable-bloat' );

    if ( isset( $_GET['choice'] ) && $_GET['choice'] === 'accept' ) {
      update_option( 'wcbloat_optin_notice', 'accepted', false );
      // From the next request on Freemius no longer runs in anonymous mode and shows its consent screen in place of
      // the settings page. The extra arguments clear a "Skip" stored by a much older version.
      update_option( 'wcbloat_fs_optin', 'yes', false );
      $args['fs_action'] = 'reset_anonymous_mode';
      $args['fs_unique_affix'] = wcbloat_fs()->get_unique_affix();
    } else {
      update_option( 'wcbloat_optin_notice', 'dismissed', false );
    }

    wp_safe_redirect( add_query_arg( $args, admin_url( 'options-general.php' ) ) );
    exit;
  }
  add_action( 'admin_post_wcbloat_optin_notice', 'wcbloat_optin_notice_choice' );
}

// Someone who leaves the consent screen without choosing must not get Freemius' reminders on every admin page
if ( !function_exists( 'wcbloat_optin_hide_reminders' ) ) {
  function wcbloat_optin_hide_reminders( $show, $msg )
  {
    $is_reminder = isset( $msg['type'] ) && $msg['type'] === 'update-nag';

    if ( $is_reminder && get_option( 'wcbloat_optin_notice' ) === 'accepted' && !wcbloat_fs()->is_registered() ) {
      return false;
    }

    return $show;
  }
  wcbloat_fs()->add_filter( 'show_admin_notice', 'wcbloat_optin_hide_reminders', 10, 2 );
}
