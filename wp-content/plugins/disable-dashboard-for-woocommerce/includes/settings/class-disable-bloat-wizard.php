<?php

if ( !defined( 'ABSPATH' ) ) {
  exit; // Exit if accessed directly
}

/* Setup wizard - a few questions after a fresh install, then a reviewed list of suggested settings.
/* View: options-general.php?page=disable-bloat&wizard=1 (rendered by wcbloat_options_page()).
/* State: wcbloat_wizard_status = pending | done | skipped, wcbloat_wizard_answers = last sanitized answers.
/* The questions, the plan and applying it live in includes/functions/disable-bloat-feature-registry.php.
/***********************************************************************/

// The plugin icon shown in the wizard header (swap the file here when the brand icon changes)
if ( !function_exists( 'wcbloat_wizard_icon_url' ) ) {
  function wcbloat_wizard_icon_url()
  {
    return plugin_dir_url( WCBLOAT_PLUGIN_FILE ) . 'assets/img/disable-dashboard-for-woocommerce.png';
  }
}

// URL of the settings page, the wizard or a wizard sub view
if ( !function_exists( 'wcbloat_wizard_url' ) ) {
  function wcbloat_wizard_url( $args = array() )
  {
    return add_query_arg( array_merge( array( 'page' => 'disable-bloat' ), $args ), admin_url( 'options-general.php' ) );
  }
}

/* First run: mark fresh installs as pending and redirect once after a single-plugin activation
/***********************************************************************/

// A fresh install has no Disable Bloat options at all (settings and the review notice timer are stored as wcbloat_*;
// wizard state is ignored so a re-activation after skipping is decided by the status check instead)
if ( !function_exists( 'wcbloat_wizard_is_fresh_install' ) ) {
  function wcbloat_wizard_is_fresh_install()
  {
    global $wpdb;

    if ( get_option( 'wcbloat_wizard_status' ) !== false || get_option( 'wcbloat_review_notice_after' ) !== false ) {
      return false;
    }

    $found = $wpdb->get_var(
      "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE 'wcbloat\\_%' AND option_name NOT LIKE 'wcbloat\\_wizard\\_%' AND option_name <> 'wcbloat_fs_optin' LIMIT 1"
    );

    return empty( $found );
  }
}

// Name of the transient Freemius sets when it is going to redirect after activation itself
if ( !function_exists( 'wcbloat_wizard_freemius_redirect_pending' ) ) {
  function wcbloat_wizard_freemius_redirect_pending()
  {
    $slug = 'disable-dashboard-for-woocommerce';
    if ( function_exists( 'wcbloat_fs' ) && method_exists( wcbloat_fs(), 'get_slug' ) ) {
      $slug = wcbloat_fs()->get_slug();
    }
    return (bool) get_transient( 'fs_plugin_' . $slug . '_activated' );
  }
}

if ( !function_exists( 'wcbloat_wizard_on_activation' ) ) {
  function wcbloat_wizard_on_activation( $network_wide = false )
  {
    // Network activation: every site keeps its own settings, so nobody is sent into a wizard for one site
    if ( $network_wide || !wcbloat_wizard_is_fresh_install() ) {
      return;
    }

    update_option( 'wcbloat_wizard_status', 'pending', false );

    // Redirect once, only for an interactive activation. Freemius runs its activation hook first (it is registered
    // earlier on the same action); if it has queued its own redirect, leave the redirect to Freemius and let the
    // pending status open the wizard on the first visit to the settings page.
    if ( ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'DOING_CRON' ) && DOING_CRON ) || wcbloat_wizard_freemius_redirect_pending() ) {
      return;
    }

    set_transient( 'wcbloat_wizard_redirect', 1, 60 );
  }
  register_activation_hook( WCBLOAT_PLUGIN_FILE, 'wcbloat_wizard_on_activation' );
}

// Runs after Freemius' own activation redirect (admin_init, priority 10), which exits when it fires
if ( !function_exists( 'wcbloat_wizard_activation_redirect' ) ) {
  function wcbloat_wizard_activation_redirect()
  {
    if ( !get_transient( 'wcbloat_wizard_redirect' ) ) {
      return;
    }

    delete_transient( 'wcbloat_wizard_redirect' );

    $is_background = ( defined( 'DOING_AJAX' ) && DOING_AJAX ) || ( defined( 'DOING_CRON' ) && DOING_CRON );
    // Bulk activation, or already on a plugin screen (e.g. the Freemius licence page): stay where the user is
    $is_elsewhere = is_network_admin() || isset( $_GET['activate-multi'] ) || isset( $_GET['page'] );

    if ( $is_background || $is_elsewhere || !current_user_can( 'manage_options' ) ) {
      return;
    }
    if ( get_option( 'wcbloat_wizard_status' ) !== 'pending' ) {
      return;
    }

    wp_safe_redirect( wcbloat_wizard_url() );
    exit;
  }
  add_action( 'admin_init', 'wcbloat_wizard_activation_redirect', 20 );
}

/* View helpers
/***********************************************************************/

// Is the wizard shown on this request: asked for explicitly, or still pending and no tab was picked
if ( !function_exists( 'wcbloat_wizard_is_view' ) ) {
  function wcbloat_wizard_is_view()
  {
    if ( !isset( $_GET['page'] ) || $_GET['page'] !== 'disable-bloat' || !current_user_can( 'manage_options' ) ) {
      return false;
    }
    if ( isset( $_GET['wizard'] ) ) {
      return true;
    }
    return !isset( $_GET['tab'] ) && get_option( 'wcbloat_wizard_status' ) === 'pending';
  }
}

// "Setup wizard" button next to the settings page title
if ( !function_exists( 'wcbloat_wizard_header_link' ) ) {
  function wcbloat_wizard_header_link()
  {
    ?>
    <a href="<?php echo esc_url( wcbloat_wizard_url( array( 'wizard' => 1 ) ) ); ?>" class="page-title-action wcbloat-wizard-launch">
      <?php esc_html_e( 'Setup wizard', 'disable-dashboard-for-woocommerce' ); ?>
    </a>
    <?php
  }
}

// Questions that apply to this site (WooCommerce questions are left out when WooCommerce is not active)
if ( !function_exists( 'wcbloat_wizard_visible_questions' ) ) {
  function wcbloat_wizard_visible_questions()
  {
    $detected = wcbloat_wizard_detected();
    $questions = array();

    foreach ( (array) wcbloat_wizard_questions() as $question ) {
      if ( empty( $question['id'] ) || empty( $question['options'] ) ) {
        continue;
      }
      if ( !empty( $question['requires'] ) && empty( $detected[ $question['requires'] ] ) ) {
        continue;
      }
      $questions[] = $question;
    }

    return $questions;
  }
}

// Saved answers from an earlier run (already sanitized when stored)
if ( !function_exists( 'wcbloat_wizard_saved_answers' ) ) {
  function wcbloat_wizard_saved_answers()
  {
    $answers = get_option( 'wcbloat_wizard_answers', array() );
    return is_array( $answers ) ? $answers : array();
  }
}

// Skip link, shown on every step
if ( !function_exists( 'wcbloat_wizard_skip_url' ) ) {
  function wcbloat_wizard_skip_url()
  {
    return wp_nonce_url( admin_url( 'admin-post.php?action=wcbloat_wizard_skip' ), 'wcbloat_wizard_skip' );
  }
}

/* Assets: the wizard view loads its own CSS and JS, and not the settings script with its "unsaved changes" prompt
/***********************************************************************/
if ( !function_exists( 'wcbloat_wizard_assets' ) ) {
  function wcbloat_wizard_assets()
  {
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

    if ( !$screen || $screen->id !== 'settings_page_disable-bloat' || !wcbloat_wizard_is_view() ) {
      return;
    }

    // No "unsaved changes" prompt and no PRO popup here (the wizard can show without ?wizard=1 while pending)
    wp_dequeue_script( 'wcbloat_wp_admin_js' );
    wp_dequeue_script( 'wcbloat_pro_upsell_js' );
    wp_dequeue_style( 'wcbloat_pro_upsell_css' );

    $base = plugin_dir_url( WCBLOAT_PLUGIN_FILE );
    $is_done = isset( $_GET['step'] ) && $_GET['step'] === 'done';

    wp_enqueue_style( 'wcbloat-wizard', $base . 'assets/css/disable-bloat-wizard.css', array(), WCBLOAT_VERSION );

    if ( $is_done ) {
      return;
    }

    wp_enqueue_script( 'wcbloat-wizard', $base . 'assets/js/disable-bloat-wizard.js', array( 'jquery' ), WCBLOAT_VERSION, true );
    wp_localize_script(
      'wcbloat-wizard',
      'wcbloatWizard',
      array(
        'ajaxUrl' => admin_url( 'admin-ajax.php' ),
        'nonce'   => wp_create_nonce( 'wcbloat_wizard_plan' ),
        'i18n'    => array(
          /* translators: 1: current step number, 2: total number of steps */
          'progress' => __( 'Step %1$s of %2$s', 'disable-dashboard-for-woocommerce' ),
          'loading'  => __( 'Putting your suggestions together…', 'disable-dashboard-for-woocommerce' ),
          'error'    => __( 'We could not load your suggestions. Check your connection and try again.', 'disable-dashboard-for-woocommerce' ),
          'retry'    => __( 'Try again', 'disable-dashboard-for-woocommerce' ),
          'applying' => __( 'Applying…', 'disable-dashboard-for-woocommerce' ),
        ),
      )
    );
  }
  add_action( 'admin_enqueue_scripts', 'wcbloat_wizard_assets', 20 );
}

/* Rendering
/***********************************************************************/
if ( !function_exists( 'wcbloat_wizard_render' ) ) {
  function wcbloat_wizard_render()
  {
    if ( !current_user_can( 'manage_options' ) ) {
      return;
    }

    $is_done = isset( $_GET['step'] ) && $_GET['step'] === 'done';
    ?>
    <div class="wrap wcbloat-wizard-wrap">
      <h1 class="screen-reader-text"><?php esc_html_e( 'Disable Bloat setup', 'disable-dashboard-for-woocommerce' ); ?></h1>
      <hr class="wp-header-end">
      <?php
      if ( $is_done ) {
        wcbloat_wizard_render_done();
      } else {
        wcbloat_wizard_render_steps();
      }
      ?>
    </div>
    <?php
  }
}

// Card header with the plugin icon, and the skip link when $skip is true
if ( !function_exists( 'wcbloat_wizard_render_header' ) ) {
  function wcbloat_wizard_render_header( $skip )
  {
    ?>
    <div class="wcbloat-wizard-header">
      <div class="wcbloat-wizard-brand">
        <img class="wcbloat-wizard-icon" src="<?php echo esc_url( wcbloat_wizard_icon_url() ); ?>" alt="" width="36" height="36">
        <span class="wcbloat-wizard-brand-name"><?php esc_html_e( 'Disable Bloat', 'disable-dashboard-for-woocommerce' ); ?></span>
      </div>
      <?php if ( $skip ) : ?>
        <a class="wcbloat-wizard-skip" href="<?php echo esc_url( wcbloat_wizard_skip_url() ); ?>"><?php esc_html_e( 'Skip, I\'ll configure it myself', 'disable-dashboard-for-woocommerce' ); ?></a>
      <?php endif; ?>
    </div>
    <?php
  }
}

if ( !function_exists( 'wcbloat_wizard_render_steps' ) ) {
  function wcbloat_wizard_render_steps()
  {
    $questions = wcbloat_wizard_visible_questions();
    $saved = wcbloat_wizard_saved_answers();
    $total = count( $questions ) + 1; // questions plus the review
    ?>
    <div class="wcbloat-wizard" data-total="<?php echo esc_attr( $total ); ?>">
      <?php wcbloat_wizard_render_header( true ); ?>

      <noscript>
        <div class="wcbloat-wizard-noscript">
          <p><?php esc_html_e( 'The setup wizard needs JavaScript, which seems to be turned off in your browser. You can still choose every option yourself on the settings page.', 'disable-dashboard-for-woocommerce' ); ?></p>
          <p><a class="button button-primary" href="<?php echo esc_url( wcbloat_wizard_skip_url() ); ?>"><?php esc_html_e( 'Go to the settings', 'disable-dashboard-for-woocommerce' ); ?></a></p>
        </div>
      </noscript>

      <div class="wcbloat-wizard-progress" hidden>
        <div class="wcbloat-wizard-progress-bar" aria-hidden="true"><span></span></div>
        <p class="wcbloat-wizard-progress-text" aria-live="polite"></p>
      </div>

      <form class="wcbloat-wizard-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="wcbloat_wizard_apply">
        <?php wp_nonce_field( 'wcbloat_wizard_apply' ); ?>

        <section class="wcbloat-wizard-step is-current" data-step="welcome" aria-labelledby="wcbloat-wizard-title-welcome">
          <h2 id="wcbloat-wizard-title-welcome" class="wcbloat-wizard-title" tabindex="-1"><?php esc_html_e( 'Let\'s make your site leaner', 'disable-dashboard-for-woocommerce' ); ?></h2>
          <p class="wcbloat-wizard-lead"><?php esc_html_e( 'Answer a few quick questions about your site and we will suggest which extras to switch off. It takes about a minute.', 'disable-dashboard-for-woocommerce' ); ?></p>
          <ul class="wcbloat-wizard-points">
            <li><?php esc_html_e( 'You see every suggestion before anything changes.', 'disable-dashboard-for-woocommerce' ); ?></li>
            <li><?php esc_html_e( 'Nothing is deleted. You can switch any option back on later.', 'disable-dashboard-for-woocommerce' ); ?></li>
            <?php if ( !empty( $saved ) ) : ?>
              <li><?php esc_html_e( 'Your answers from last time are already filled in.', 'disable-dashboard-for-woocommerce' ); ?></li>
            <?php endif; ?>
          </ul>
          <div class="wcbloat-wizard-actions">
            <button type="button" class="button button-primary button-hero wcbloat-wizard-next"><?php esc_html_e( 'Get started', 'disable-dashboard-for-woocommerce' ); ?></button>
          </div>
        </section>

        <?php
        foreach ( $questions as $question ) {
          wcbloat_wizard_render_question( $question, $saved );
        }
        ?>

        <section class="wcbloat-wizard-step" data-step="review" aria-labelledby="wcbloat-wizard-title-review" hidden>
          <h2 id="wcbloat-wizard-title-review" class="wcbloat-wizard-title" tabindex="-1"><?php esc_html_e( 'Here is what we suggest', 'disable-dashboard-for-woocommerce' ); ?></h2>
          <p class="wcbloat-wizard-lead"><?php esc_html_e( 'Untick anything you want to keep as it is. You can change all of this later on the settings tabs.', 'disable-dashboard-for-woocommerce' ); ?></p>
          <div class="wcbloat-wizard-review" aria-live="polite" aria-busy="false"></div>
          <div class="wcbloat-wizard-actions">
            <button type="button" class="button wcbloat-wizard-back"><?php esc_html_e( 'Back', 'disable-dashboard-for-woocommerce' ); ?></button>
            <button type="submit" class="button button-primary button-hero wcbloat-wizard-apply" disabled><?php esc_html_e( 'Apply', 'disable-dashboard-for-woocommerce' ); ?></button>
          </div>
        </section>
      </form>
    </div>
    <?php
  }
}

if ( !function_exists( 'wcbloat_wizard_render_question' ) ) {
  function wcbloat_wizard_render_question( $question, $saved )
  {
    $id = sanitize_key( $question['id'] );
    $is_multi = isset( $question['type'] ) && $question['type'] === 'multi';
    $default = isset( $question['default'] ) ? $question['default'] : ( $is_multi ? array() : '' );
    $value = isset( $saved[ $id ] ) ? $saved[ $id ] : $default;
    $selected = array_map( 'strval', (array) $value );
    $name = $is_multi ? 'answers[' . $id . '][]' : 'answers[' . $id . ']';
    $title_id = 'wcbloat-wizard-title-' . $id;
    $desc_id = 'wcbloat-wizard-desc-' . $id;
    ?>
    <section class="wcbloat-wizard-step" data-step="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $title_id ); ?>" hidden>
      <fieldset class="wcbloat-wizard-fieldset"<?php echo !empty( $question['description'] ) ? ' aria-describedby="' . esc_attr( $desc_id ) . '"' : ''; ?>>
        <legend class="wcbloat-wizard-legend">
          <span id="<?php echo esc_attr( $title_id ); ?>" class="wcbloat-wizard-title" tabindex="-1"><?php echo esc_html( $question['title'] ); ?></span>
        </legend>
        <?php if ( !empty( $question['description'] ) ) : ?>
          <p id="<?php echo esc_attr( $desc_id ); ?>" class="wcbloat-wizard-lead"><?php echo esc_html( $question['description'] ); ?></p>
        <?php endif; ?>
        <?php if ( $is_multi ) : ?>
          <p class="wcbloat-wizard-hint"><?php esc_html_e( 'Choose all that apply, or none.', 'disable-dashboard-for-woocommerce' ); ?></p>
        <?php endif; ?>
        <div class="wcbloat-wizard-choices">
          <?php if ( $is_multi ) : // Sent even when nothing is ticked, so "none" is not read as "use the defaults" ?>
            <input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="">
          <?php endif; ?>
          <?php foreach ( $question['options'] as $option ) :
            $option_value = (string) $option['value'];
            $is_checked = in_array( $option_value, $selected, true );
            ?>
            <label class="wcbloat-wizard-choice<?php echo $is_checked ? ' is-checked' : ''; ?>">
              <input type="<?php echo $is_multi ? 'checkbox' : 'radio'; ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $option_value ); ?>"<?php checked( $is_checked ); ?>>
              <span class="wcbloat-wizard-choice-mark" aria-hidden="true"></span>
              <span class="wcbloat-wizard-choice-text">
                <span class="wcbloat-wizard-choice-label"><?php echo esc_html( $option['label'] ); ?></span>
                <?php if ( !empty( $option['description'] ) ) : ?>
                  <span class="wcbloat-wizard-choice-desc"><?php echo esc_html( $option['description'] ); ?></span>
                <?php endif; ?>
              </span>
            </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <div class="wcbloat-wizard-actions">
        <button type="button" class="button wcbloat-wizard-back"><?php esc_html_e( 'Back', 'disable-dashboard-for-woocommerce' ); ?></button>
        <button type="button" class="button button-primary button-hero wcbloat-wizard-next"><?php esc_html_e( 'Continue', 'disable-dashboard-for-woocommerce' ); ?></button>
      </div>
    </section>
    <?php
  }
}

// Review list for a plan, grouped by wcbloat_wizard_groups(). Returns the HTML and the counts.
if ( !function_exists( 'wcbloat_wizard_review_markup' ) ) {
  function wcbloat_wizard_review_markup( $plan )
  {
    $is_pro = wcbloat_is_pro();
    $groups = (array) wcbloat_wizard_groups();
    $grouped = array(
      'ready'  => array(),
      'locked' => array(),
      'active' => array(),
    );
    $counts = array(
      'ready'  => 0,
      'active' => 0,
      'locked' => 0,
    );

    foreach ( (array) $plan as $item ) {
      if ( empty( $item['option'] ) ) {
        continue;
      }
      $locked = !$is_pro && !empty( $item['locked'] );
      if ( $locked ) {
        $state = 'locked';
      } elseif ( !empty( $item['active'] ) ) {
        $state = 'active';
      } else {
        $state = 'ready';
      }
      $counts[ $state ]++;
      $group = ( isset( $item['group'] ) && isset( $groups[ $item['group'] ] ) ) ? $item['group'] : '_other';
      $item['state'] = $state;
      $grouped[ $state ][ $group ][] = $item;
    }

    $groups['_other'] = __( 'Other', 'disable-dashboard-for-woocommerce' );

    ob_start();

    if ( !$counts['ready'] && !$counts['active'] && !$counts['locked'] ) {
      ?>
      <div class="wcbloat-wizard-empty">
        <p><strong><?php esc_html_e( 'There is nothing we would change for these answers.', 'disable-dashboard-for-woocommerce' ); ?></strong></p>
        <p><?php esc_html_e( 'Your site can stay as it is. Go back to change your answers, or finish and look through the settings tabs yourself.', 'disable-dashboard-for-woocommerce' ); ?></p>
      </div>
      <?php
      return array( 'html' => ob_get_clean(), 'counts' => $counts );
    }
    ?>
    <p class="wcbloat-wizard-summary">
      <?php
      if ( $counts['ready'] ) {
        /* translators: %s: number of suggested settings that can be switched on now */
        echo esc_html( sprintf( _n( '%s optimization ready to apply', '%s optimizations ready to apply', $counts['ready'], 'disable-dashboard-for-woocommerce' ), number_format_i18n( $counts['ready'] ) ) );
      } else {
        esc_html_e( 'Everything we suggest is already switched on.', 'disable-dashboard-for-woocommerce' );
      }
      if ( $counts['locked'] ) {
        echo ' <span class="wcbloat-wizard-summary-pro">';
        /* translators: %s: number of suggested settings that need the PRO version */
        echo esc_html( sprintf( _n( '%s more with PRO', '%s more with PRO', $counts['locked'], 'disable-dashboard-for-woocommerce' ), number_format_i18n( $counts['locked'] ) ) );
        echo '</span>';
      }
      ?>
    </p>
    <?php
    // What would change comes first: suggestions to apply, then the PRO ones, per group
    wcbloat_wizard_render_groups( $groups, array( $grouped['ready'], $grouped['locked'] ) );

    if ( $counts['active'] ) {
      $only_active = !$counts['ready'] && !$counts['locked'];
      ?>
      <details class="wcbloat-wizard-already"<?php echo $only_active ? ' open' : ''; ?>>
        <summary>
          <?php
          /* translators: %s: number of suggested settings that are already switched on */
          echo esc_html( sprintf( _n( '%s suggestion is already switched on', '%s suggestions are already switched on', $counts['active'], 'disable-dashboard-for-woocommerce' ), number_format_i18n( $counts['active'] ) ) );
          ?>
        </summary>
        <?php wcbloat_wizard_render_groups( $groups, array( $grouped['active'] ) ); ?>
      </details>
      <?php
    }

    if ( $counts['locked'] ) {
      ?>
      <div class="wcbloat-wizard-pro-note">
        <p>
          <?php
          /* translators: %s: number of suggested settings that need the PRO version */
          echo esc_html( sprintf( _n( '%s of these suggestions is part of Disable Bloat PRO. Everything else works without it.', '%s of these suggestions are part of Disable Bloat PRO. Everything else works without it.', $counts['locked'], 'disable-dashboard-for-woocommerce' ), number_format_i18n( $counts['locked'] ) ) );
          ?>
        </p>
        <a class="button wcbloat-wizard-pro-link" href="<?php echo esc_url( wcbloat_upgrade_url( 'Wizard Review' ) ); ?>" target="_blank" rel="noopener noreferrer">
          <?php esc_html_e( 'See what PRO includes', 'disable-dashboard-for-woocommerce' ); ?>
          <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'disable-dashboard-for-woocommerce' ); ?></span>
        </a>
      </div>
      <?php
    }

    return array( 'html' => ob_get_clean(), 'counts' => $counts );
  }
}

// Review items per group; $sets are lists of group slug => items, merged per group in the given order
if ( !function_exists( 'wcbloat_wizard_render_groups' ) ) {
  function wcbloat_wizard_render_groups( $groups, $sets )
  {
    foreach ( $groups as $slug => $label ) {
      $items = array();
      foreach ( $sets as $set ) {
        if ( !empty( $set[ $slug ] ) ) {
          $items = array_merge( $items, $set[ $slug ] );
        }
      }
      if ( !$items ) {
        continue;
      }
      ?>
      <div class="wcbloat-wizard-group">
        <h3 class="wcbloat-wizard-group-title"><?php echo esc_html( $label ); ?></h3>
        <ul class="wcbloat-wizard-items">
          <?php foreach ( $items as $item ) {
            wcbloat_wizard_render_item( $item );
          } ?>
        </ul>
      </div>
      <?php
    }
  }
}

if ( !function_exists( 'wcbloat_wizard_render_item' ) ) {
  function wcbloat_wizard_render_item( $item )
  {
    $state = $item['state'];
    $field_id = 'wcbloat-wizard-opt-' . sanitize_html_class( $item['option'] );
    ?>
    <li class="wcbloat-wizard-item is-<?php echo esc_attr( $state ); ?>">
      <?php if ( $state === 'ready' ) : ?>
        <input type="checkbox" id="<?php echo esc_attr( $field_id ); ?>" name="wcbloat_options[]" value="<?php echo esc_attr( $item['option'] ); ?>" checked>
      <?php elseif ( $state === 'active' ) : ?>
        <span class="wcbloat-wizard-item-icon dashicons dashicons-yes-alt" aria-hidden="true"></span>
      <?php else : ?>
        <span class="wcbloat-wizard-item-icon dashicons dashicons-lock" aria-hidden="true"></span>
      <?php endif; ?>
      <div class="wcbloat-wizard-item-body">
        <?php if ( $state === 'ready' ) : ?>
          <label class="wcbloat-wizard-item-title" for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $item['title'] ); ?></label>
        <?php else : ?>
          <span class="wcbloat-wizard-item-title"><?php echo esc_html( $item['title'] ); ?></span>
        <?php endif; ?>
        <?php if ( $state === 'active' ) : ?>
          <span class="wcbloat-wizard-item-tag"><?php esc_html_e( 'Already on', 'disable-dashboard-for-woocommerce' ); ?></span>
        <?php elseif ( $state === 'locked' ) : ?>
          <span class="wcbloat-pro-label"><?php esc_html_e( 'PRO', 'disable-dashboard-for-woocommerce' ); ?></span>
          <span class="screen-reader-text"><?php esc_html_e( 'Available in Disable Bloat PRO, not applied now.', 'disable-dashboard-for-woocommerce' ); ?></span>
        <?php endif; ?>
        <?php if ( !empty( $item['benefit'] ) ) : ?>
          <p class="wcbloat-wizard-item-benefit"><?php echo esc_html( $item['benefit'] ); ?></p>
        <?php endif; ?>
        <?php if ( !empty( $item['caution'] ) && $state !== 'locked' ) : ?>
          <p class="wcbloat-wizard-item-caution"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span> <?php echo esc_html( $item['caution'] ); ?></p>
        <?php endif; ?>
      </div>
    </li>
    <?php
  }
}

// Labels for the Apply button for every possible number of ticked items (keeps plural forms right in every language)
if ( !function_exists( 'wcbloat_wizard_apply_labels' ) ) {
  function wcbloat_wizard_apply_labels( $max, $active )
  {
    $labels = array(
      $active ? __( 'Finish', 'disable-dashboard-for-woocommerce' ) : __( 'Finish without changes', 'disable-dashboard-for-woocommerce' ),
    );
    for ( $i = 1; $i <= $max; $i++ ) {
      /* translators: %s: number of settings that will be switched on */
      $labels[] = sprintf( _n( 'Apply %s optimization', 'Apply %s optimizations', $i, 'disable-dashboard-for-woocommerce' ), number_format_i18n( $i ) );
    }
    return $labels;
  }
}

if ( !function_exists( 'wcbloat_wizard_render_done' ) ) {
  function wcbloat_wizard_render_done()
  {
    $applied = isset( $_GET['applied'] ) ? absint( $_GET['applied'] ) : 0;
    $locked = 0;

    if ( !wcbloat_is_pro() ) {
      foreach ( (array) wcbloat_wizard_plan( wcbloat_wizard_saved_answers() ) as $item ) {
        if ( !empty( $item['locked'] ) ) {
          $locked++;
        }
      }
    }
    ?>
    <div class="wcbloat-wizard is-done">
      <?php wcbloat_wizard_render_header( false ); ?>
      <section class="wcbloat-wizard-step is-current" data-step="done" aria-labelledby="wcbloat-wizard-title-done">
        <div class="wcbloat-wizard-done-icon" aria-hidden="true"><span class="dashicons dashicons-yes"></span></div>
        <h2 id="wcbloat-wizard-title-done" class="wcbloat-wizard-title"><?php esc_html_e( 'Your site is set up', 'disable-dashboard-for-woocommerce' ); ?></h2>
        <p class="wcbloat-wizard-lead">
          <?php
          if ( $applied ) {
            /* translators: %s: number of settings that were switched on */
            echo esc_html( sprintf( _n( 'We switched on %s optimization.', 'We switched on %s optimizations.', $applied, 'disable-dashboard-for-woocommerce' ), number_format_i18n( $applied ) ) );
          } else {
            esc_html_e( 'No changes were needed this time.', 'disable-dashboard-for-woocommerce' );
          }
          echo ' ';
          esc_html_e( 'You can change any setting at any time on the settings tabs, or run this wizard again.', 'disable-dashboard-for-woocommerce' );
          ?>
        </p>
        <div class="wcbloat-wizard-actions is-center">
          <a class="button button-primary button-hero" href="<?php echo esc_url( wcbloat_wizard_url() ); ?>"><?php esc_html_e( 'Go to settings', 'disable-dashboard-for-woocommerce' ); ?></a>
        </div>

        <?php if ( $locked ) : ?>
          <div class="wcbloat-wizard-pro-card">
            <p class="wcbloat-wizard-pro-card-title">
              <span class="wcbloat-pro-label"><?php esc_html_e( 'PRO', 'disable-dashboard-for-woocommerce' ); ?></span>
              <?php
              /* translators: %s: number of extra suggested settings available in PRO */
              echo esc_html( sprintf( _n( '%s more optimization fits your site', '%s more optimizations fit your site', $locked, 'disable-dashboard-for-woocommerce' ), number_format_i18n( $locked ) ) );
              ?>
            </p>
            <p><?php esc_html_e( 'Based on your answers, Disable Bloat PRO can take things further. Have a look whenever it suits you.', 'disable-dashboard-for-woocommerce' ); ?></p>
            <a class="wcbloat-wizard-pro-card-link" href="<?php echo esc_url( wcbloat_upgrade_url( 'Wizard Done' ) ); ?>" target="_blank" rel="noopener noreferrer">
              <?php esc_html_e( 'Learn about PRO', 'disable-dashboard-for-woocommerce' ); ?>
              <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'disable-dashboard-for-woocommerce' ); ?></span>
            </a>
          </div>
        <?php endif; ?>
      </section>
    </div>
    <?php
  }
}

/* Handlers
/***********************************************************************/

// Untrusted answers from the request
if ( !function_exists( 'wcbloat_wizard_request_answers' ) ) {
  function wcbloat_wizard_request_answers()
  {
    // Callers verify the nonce first; wcbloat_wizard_sanitize_answers() unslashes and validates every value
    $raw = ( isset( $_POST['answers'] ) && is_array( $_POST['answers'] ) ) ? $_POST['answers'] : array();
    return wcbloat_wizard_sanitize_answers( $raw );
  }
}

// AJAX: the plan for the given answers, as review markup
if ( !function_exists( 'wcbloat_wizard_ajax_plan' ) ) {
  function wcbloat_wizard_ajax_plan()
  {
    if ( !check_ajax_referer( 'wcbloat_wizard_plan', 'nonce', false ) ) {
      wp_send_json_error( array( 'message' => __( 'Your session has expired. Reload the page and try again.', 'disable-dashboard-for-woocommerce' ) ), 403 );
    }
    if ( !current_user_can( 'manage_options' ) ) {
      wp_send_json_error( array( 'message' => __( 'Sorry, you are not allowed to do that.', 'disable-dashboard-for-woocommerce' ) ), 403 );
    }

    $review = wcbloat_wizard_review_markup( wcbloat_wizard_plan( wcbloat_wizard_request_answers() ) );

    wp_send_json_success(
      array(
        'html'   => $review['html'],
        'counts' => $review['counts'],
        'labels' => wcbloat_wizard_apply_labels( $review['counts']['ready'], $review['counts']['active'] ),
      )
    );
  }
  add_action( 'wp_ajax_wcbloat_wizard_plan', 'wcbloat_wizard_ajax_plan' );
}

// admin-post: store the answers, switch on the ticked options, show the Done screen
if ( !function_exists( 'wcbloat_wizard_handle_apply' ) ) {
  function wcbloat_wizard_handle_apply()
  {
    check_admin_referer( 'wcbloat_wizard_apply' );

    if ( !current_user_can( 'manage_options' ) ) {
      wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'disable-dashboard-for-woocommerce' ), 403 );
    }

    $answers = wcbloat_wizard_request_answers();

    // Only options the plan for these answers suggests can be switched on
    $allowed = array();
    foreach ( (array) wcbloat_wizard_plan( $answers ) as $item ) {
      if ( !empty( $item['option'] ) && empty( $item['locked'] ) ) {
        $allowed[] = (string) $item['option'];
      }
    }

    $requested = ( isset( $_POST['wcbloat_options'] ) && is_array( $_POST['wcbloat_options'] ) ) ? wp_unslash( $_POST['wcbloat_options'] ) : array();
    $requested = array_map( 'sanitize_text_field', array_filter( $requested, 'is_scalar' ) );
    $options = array_values( array_intersect( array_unique( $requested ), $allowed ) );

    update_option( 'wcbloat_wizard_answers', $answers, false );

    // A first run on a fresh install: the wizard was offered (pending) or skipped, and never finished.
    // Sites that had the plugin before the wizard existed have no status and keep the plugin defaults.
    $fresh_install = in_array( get_option( 'wcbloat_wizard_status' ), array( 'pending', 'skipped' ), true );

    // Called with an empty list too, so a fresh install gets its defaults settled either way
    $result = wcbloat_wizard_apply( $options, $fresh_install );
    $applied = isset( $result['applied'] ) ? absint( $result['applied'] ) : 0;

    update_option( 'wcbloat_wizard_status', 'done', false );

    wp_safe_redirect( wcbloat_wizard_url( array( 'wizard' => 1, 'step' => 'done', 'applied' => $applied ) ) );
    exit;
  }
  add_action( 'admin_post_wcbloat_wizard_apply', 'wcbloat_wizard_handle_apply' );
}

// admin-post: skip the wizard and open the normal settings page
if ( !function_exists( 'wcbloat_wizard_handle_skip' ) ) {
  function wcbloat_wizard_handle_skip()
  {
    check_admin_referer( 'wcbloat_wizard_skip' );

    if ( !current_user_can( 'manage_options' ) ) {
      wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'disable-dashboard-for-woocommerce' ), 403 );
    }

    // Only a first run that was offered on a fresh install is marked as skipped. Skipping a re-run keeps
    // "done", and a site that had the plugin before the wizard existed keeps having no status.
    if ( get_option( 'wcbloat_wizard_status' ) === 'pending' ) {
      update_option( 'wcbloat_wizard_status', 'skipped', false );
    }

    wp_safe_redirect( wcbloat_wizard_url() );
    exit;
  }
  add_action( 'admin_post_wcbloat_wizard_skip', 'wcbloat_wizard_handle_skip' );
}
