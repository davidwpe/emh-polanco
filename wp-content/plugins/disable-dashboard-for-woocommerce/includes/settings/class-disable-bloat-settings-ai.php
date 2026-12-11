<?php

if ( !defined( 'ABSPATH' ) ) {
  exit; // Exit if accessed directly
}

// Add sections and fields on the AI crawlers settings screen
function wcbloat_ai_settings_init()
{
    // Section's icon
    add_settings_section( 'wcbloat-ai-icon-section', '', 'wcbloat_ai_icon_callback', 'wcbloat-ai' );

    // Section's title and description
    add_settings_section(
      'wcbloat-ai-desc-section',
      esc_attr__( 'AI crawlers', 'disable-dashboard-for-woocommerce' ),
      'wcbloat_ai_desc_callback',
      'wcbloat-ai'
    );

    // Crawler control
    add_settings_section(
      'wcbloat-ai-crawlers-section',
      esc_attr__( 'Block AI crawlers', 'disable-dashboard-for-woocommerce' ),
      'wcbloat_ai_crawlers_desc_callback',
      'wcbloat-ai'
    );
    $groups = array(
      'training' => array(
        __( 'AI training', 'disable-dashboard-for-woocommerce' ),
        __( 'Collect your content to train AI models. Blocking Google-Extended does not affect Google Search.', 'disable-dashboard-for-woocommerce' ),
      ),
      'search'   => array(
        __( 'AI search', 'disable-dashboard-for-woocommerce' ),
        __( 'Let AI search tools find your pages and link to them. Block these and you may disappear from their answers.', 'disable-dashboard-for-woocommerce' ),
      ),
      'user'     => array(
        __( 'Visits for a user', 'disable-dashboard-for-woocommerce' ),
        __( 'Open a page when someone asks an AI assistant about it. Most of these ignore robots.txt.', 'disable-dashboard-for-woocommerce' ),
      ),
    );
    foreach ( $groups as $group => $texts ) {
        add_settings_field(
          'wcbloat_ai_crawlers_block_' . $group,
          esc_html( $texts[0] ),
          'wcbloat_ai_crawlers_block_callback',
          'wcbloat-ai',
          'wcbloat-ai-crawlers-section',
          array( 'group' => $group, 'description' => $texts[1] )
        );
    }
    register_setting( 'wcbloat-ai-options', 'wcbloat_ai_crawlers_block', array('sanitize_callback' => 'wcbloat_sanitize_key_array') );

    wcbloat_add_checkbox_setting( 'wcbloat_ai_crawlers_enforce', array(
      'page'        => 'wcbloat-ai',
      'group'       => 'wcbloat-ai-options',
      'section'     => 'wcbloat-ai-crawlers-section',
      'title'       => esc_attr__( 'Crawlers that ignore robots.txt', 'disable-dashboard-for-woocommerce' ),
      'label'       => __( 'Refuse blocked crawlers', 'disable-dashboard-for-woocommerce' ),
      'description' => __( 'Blocked crawlers get a "403 Forbidden" answer instead of your page. A page cache or CDN can still hand them a stored copy.', 'disable-dashboard-for-woocommerce' ),
      'pro'         => true,
    ) );

    // llms.txt
    add_settings_section( 'wcbloat-ai-llms-section', 'llms.txt', 'wcbloat_ai_llms_desc_callback', 'wcbloat-ai' );

    wcbloat_add_checkbox_setting( 'wcbloat_llms_txt_enable', array(
      'page'        => 'wcbloat-ai',
      'group'       => 'wcbloat-ai-options',
      'section'     => 'wcbloat-ai-llms-section',
      'title'       => 'llms.txt',
      'label'       => __( 'Create an llms.txt', 'disable-dashboard-for-woocommerce' ),
      'description' => __( 'Updates by itself when you publish. Private, password-protected and noindex content is left out.', 'disable-dashboard-for-woocommerce' ),
      'pro'         => true,
    ) );

    add_settings_field(
      'wcbloat_llms_txt_intro',
      esc_html__( 'Introduction', 'disable-dashboard-for-woocommerce' ),
      'wcbloat_llms_txt_intro_callback',
      'wcbloat-ai',
      'wcbloat-ai-llms-section'
    );
    register_setting( 'wcbloat-ai-options', 'wcbloat_llms_txt_intro', array('sanitize_callback' => 'sanitize_textarea_field') );

    add_settings_field(
      'wcbloat_llms_txt_types',
      esc_html__( 'Content to list', 'disable-dashboard-for-woocommerce' ),
      'wcbloat_llms_txt_types_callback',
      'wcbloat-ai',
      'wcbloat-ai-llms-section'
    );
    register_setting( 'wcbloat-ai-options', 'wcbloat_llms_txt_types', array('sanitize_callback' => 'wcbloat_sanitize_key_array') );
}

// Display the fields added before
add_action( 'admin_init', 'wcbloat_ai_settings_init' );

// Fields callbacks

// Section's icon
function wcbloat_ai_icon_callback()
{
    echo '<span class="dashicons dashicons-visibility"></span>';
}

// First section with title description
function wcbloat_ai_desc_callback()
{
    echo esc_html__( 'Choose which AI companies may read your site, and give AI tools a short guide to your best pages.', 'disable-dashboard-for-woocommerce' );
    echo wcbloat_buy_pro_bar();
}

// Crawlers section: what it does, a flag when another robots.txt is in the way, and the quick choices
function wcbloat_ai_crawlers_desc_callback()
{
    echo '<p>' . esc_html__( 'Tick a crawler to block it through your robots.txt. Google, Bing and other search engines are never blocked.', 'disable-dashboard-for-woocommerce' ) . '</p>';

  if ( !wcbloat_is_pro() || !function_exists( 'wcbloat_ai_robots_flag' ) ) {
      return;
  }
    echo wcbloat_ai_robots_flag();
  ?>
    <p class="wcbloat-ai-presets">
      <button type="button" class="button" data-groups="training"><?php esc_html_e( 'Block AI training only', 'disable-dashboard-for-woocommerce' ); ?></button>
      <button type="button" class="button" data-groups="training search user"><?php esc_html_e( 'Block all', 'disable-dashboard-for-woocommerce' ); ?></button>
      <button type="button" class="button" data-groups=""><?php esc_html_e( 'Allow all', 'disable-dashboard-for-woocommerce' ); ?></button>
    </p>
  <?php
}

// llms.txt section: what it is, and whether this site already has one
function wcbloat_ai_llms_desc_callback()
{
    echo '<p>' . esc_html__( 'A plain text list of your pages that AI tools can read. Not every AI tool uses it yet.', 'disable-dashboard-for-woocommerce' ) . '</p>';

  if ( wcbloat_is_pro() && function_exists( 'wcbloat_llms_txt_flag' ) ) {
      echo wcbloat_llms_txt_flag();
  }
}

// One group of crawlers
function wcbloat_ai_crawlers_block_callback( $args )
{
    $blocked = get_option( 'wcbloat_ai_crawlers_block' );
    $blocked = is_array( $blocked ) ? $blocked : array();
  ?>
    <fieldset class="wcbloat-ai-crawlers" data-group="<?php echo esc_attr( $args['group'] ); ?>">
      <?php foreach ( wp_list_filter( wcbloat_ai_crawlers(), array( 'group' => $args['group'] ) ) as $key => $crawler ) : ?>
        <label><input type='checkbox' name='wcbloat_ai_crawlers_block[]' value='<?php echo esc_attr( $key ); ?>' <?php checked( in_array( $key, $blocked, true ) );
        echo wcbloat_is_pro_readonly(); ?>> <?php echo esc_html( $crawler['token'] ); ?> <span><?php echo esc_html( $crawler['owner'] ); ?></span></label>
      <?php endforeach; ?>
    </fieldset>
    <p><?php echo esc_html( $args['description'] );
    echo wcbloat_is_pro_badge(); ?></p>
  <?php
}

// llms.txt introduction
function wcbloat_llms_txt_intro_callback()
{
  ?>
    <textarea class='large-text' rows='3' name='wcbloat_llms_txt_intro' placeholder='<?php echo esc_attr( get_bloginfo( 'description' ) ); ?>'<?php echo wcbloat_is_pro_readonly(); ?>><?php echo esc_textarea( get_option( 'wcbloat_llms_txt_intro' ) ); ?></textarea>
    <p><?php esc_html_e( 'One or two sentences about what you do. Empty: your site tagline.', 'disable-dashboard-for-woocommerce' );
    echo wcbloat_is_pro_badge(); ?></p>
  <?php
}

// llms.txt content types
function wcbloat_llms_txt_types_callback()
{
    $selected = wcbloat_llms_txt_selected_types();
  ?>
    <fieldset class="wcbloat-ai-crawlers">
      <?php foreach ( wcbloat_llms_txt_post_types() as $type => $label ) : ?>
        <label><input type='checkbox' name='wcbloat_llms_txt_types[]' value='<?php echo esc_attr( $type ); ?>' <?php checked( in_array( $type, $selected, true ) );
        echo wcbloat_is_pro_readonly(); ?>> <?php echo esc_html( $label ); ?></label>
      <?php endforeach; ?>
    </fieldset>
    <p><?php esc_html_e( 'Up to 200 items per type. Cart, checkout and account pages are left out.', 'disable-dashboard-for-woocommerce' );
    echo wcbloat_is_pro_badge(); ?></p>
  <?php
}
