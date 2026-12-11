<?php

if ( !defined( 'ABSPATH' ) ) {
  exit; // Exit if accessed directly
}

/* AI crawlers: the list shown on the AI crawlers tab (free and PRO).
/* What the settings do lives in disable-bloat-ai-crawlers_pro__premium_only.php.
/***********************************************************************/

// Crawlers by key (the key is what is stored). `token` is the name used in robots.txt and, unless `robots_only` is
// set, also found in the crawler's user agent. Googlebot, Bingbot and other search engine crawlers are left out on purpose.
// Sources: the operators' own documentation and developers.cloudflare.com/ai-crawl-control/reference/bots/
if ( !function_exists( 'wcbloat_ai_crawlers' ) ) {
  function wcbloat_ai_crawlers()
  {
    return array(
      // Collect content to train AI models
      'gptbot'              => array( 'token' => 'GPTBot', 'owner' => 'OpenAI', 'group' => 'training' ),
      'claudebot'           => array( 'token' => 'ClaudeBot', 'owner' => 'Anthropic', 'group' => 'training' ),
      'google-extended'     => array( 'token' => 'Google-Extended', 'owner' => 'Google Gemini', 'group' => 'training', 'robots_only' => true ),
      'applebot-extended'   => array( 'token' => 'Applebot-Extended', 'owner' => 'Apple', 'group' => 'training', 'robots_only' => true ),
      'meta-externalagent'  => array( 'token' => 'meta-externalagent', 'owner' => 'Meta', 'group' => 'training' ),
      'amazonbot'           => array( 'token' => 'Amazonbot', 'owner' => 'Amazon', 'group' => 'training' ),
      'bytespider'          => array( 'token' => 'Bytespider', 'owner' => 'ByteDance', 'group' => 'training' ),
      'ccbot'               => array( 'token' => 'CCBot', 'owner' => 'Common Crawl', 'group' => 'training' ),
      // Build the index AI search answers link to
      'oai-searchbot'       => array( 'token' => 'OAI-SearchBot', 'owner' => 'ChatGPT', 'group' => 'search' ),
      'claude-searchbot'    => array( 'token' => 'Claude-SearchBot', 'owner' => 'Claude', 'group' => 'search' ),
      'perplexitybot'       => array( 'token' => 'PerplexityBot', 'owner' => 'Perplexity', 'group' => 'search' ),
      'meta-webindexer'     => array( 'token' => 'meta-webindexer', 'owner' => 'Meta AI', 'group' => 'search' ),
      'amzn-searchbot'      => array( 'token' => 'Amzn-SearchBot', 'owner' => 'Alexa', 'group' => 'search' ),
      'duckassistbot'       => array( 'token' => 'DuckAssistBot', 'owner' => 'DuckDuckGo', 'group' => 'search' ),
      // Open a page because someone asked an assistant about it
      'chatgpt-user'        => array( 'token' => 'ChatGPT-User', 'owner' => 'ChatGPT', 'group' => 'user' ),
      'claude-user'         => array( 'token' => 'Claude-User', 'owner' => 'Claude', 'group' => 'user' ),
      'perplexity-user'     => array( 'token' => 'Perplexity-User', 'owner' => 'Perplexity', 'group' => 'user' ),
      'meta-externalfetcher' => array( 'token' => 'meta-externalfetcher', 'owner' => 'Meta AI', 'group' => 'user' ),
      'mistralai-user'      => array( 'token' => 'MistralAI-User', 'owner' => 'Mistral', 'group' => 'user' ),
      'amzn-user'           => array( 'token' => 'Amzn-User', 'owner' => 'Alexa', 'group' => 'user' ),
    );
  }
}

// Keys of the crawlers in a group
if ( !function_exists( 'wcbloat_ai_crawler_keys' ) ) {
  function wcbloat_ai_crawler_keys( $group )
  {
    return array_keys( wp_list_filter( wcbloat_ai_crawlers(), array( 'group' => $group ) ) );
  }
}

// Content types that can be listed in llms.txt (name => label)
if ( !function_exists( 'wcbloat_llms_txt_post_types' ) ) {
  function wcbloat_llms_txt_post_types()
  {
    $types = get_post_types( array( 'public' => true, 'show_in_nav_menus' => true ), 'objects' );
    unset( $types['attachment'] );
    $types = wp_list_pluck( $types, 'label' );
    // Pages first: they say most about the site
    return isset( $types['page'] ) ? array( 'page' => $types['page'] ) + $types : $types;
  }
}

// The content types chosen for llms.txt. Pages, posts and products until the setting is saved
if ( !function_exists( 'wcbloat_llms_txt_selected_types' ) ) {
  function wcbloat_llms_txt_selected_types()
  {
    $types = get_option( 'wcbloat_llms_txt_types', array( 'page', 'post', 'product' ) );
    return is_array( $types ) ? $types : array();
  }
}
