<?php

if ( !defined( 'ABSPATH' ) ) {
  exit; // Exit if accessed directly
}

/* Uninstall cleanup - delete plugin options from database during plugin deletion
/***********************************************************************/
if ( !empty( get_option( 'wcbloat_uninstall_cleanup' ) ) && ( get_option( 'wcbloat_uninstall_cleanup' ) == 'yes' ) ) {
  function wcbloat_fs_uninstall_cleanup()
  {
      $options = wcbloat_option_names();
    foreach ( $options as $option ) {
        delete_option( $option );
    }
    delete_option( 'wcbloat_review_notice_after' );
    // Setup wizard state (kept out of wcbloat_option_names() so it is not exported or imported)
    delete_option( 'wcbloat_wizard_status' );
    delete_option( 'wcbloat_wizard_answers' );
    delete_option( 'wcbloat_fs_optin' );
    delete_option( 'wcbloat_optin_notice' );
    delete_transient( 'wcbloat_llms_txt' );
  }
    wcbloat_fs()->add_action( 'after_uninstall', 'wcbloat_fs_uninstall_cleanup' );
    register_uninstall_hook( __FILE__, 'wcbloat_fs_uninstall_cleanup' );
}
