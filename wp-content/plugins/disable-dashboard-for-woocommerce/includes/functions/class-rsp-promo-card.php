<?php
/**
 * Rock Solid Plugins: remote promo card for the plugin's own settings screens.
 *
 * Identical copy in Bulletin, Easy Popups and Disable Bloat. Bump VERSION when it changes.
 * It reads one public JSON file (no site data is sent) and shows at most one card,
 * in the user's language when the file carries a translation for it.
 * Translatable labels are passed in by each plugin so the file itself carries no text domain,
 * and the card brings its own few lines of CSS so it looks the same in all three.
 */

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

if ( ! class_exists( 'RSP_Promo_Card' ) ) :
  final class RSP_Promo_Card {

    const VERSION           = '1.1.0';
    const FEED_URL          = 'https://rocksolidplugins.com/promo/notices.json';
    const CACHE_KEY         = 'rsp_promo_feed_v1';           // transient
    const LAST_GOOD_KEY     = 'rsp_promo_feed_last_good_v1'; // option, no expiry
    const CACHE_TTL         = 43200; // 12 hours
    const FAIL_TTL          = 3600;  // 1 hour
    const DISMISS_META      = 'rsp_promo_dismissed';
    const DISMISS_KEEP      = 15552000; // 180 days
    const RESPECT_FS_OPTOUT = false;

    private static $style_printed = false;
    private static $script_queued = false;
    private static $script_labels = array();

    private $plugin;
    private $version;
    private $fs;
    private $labels;

    /**
     * @param string      $plugin  'bulletin' | 'easy-popups' | 'disable-bloat'
     * @param string      $version Plugin version.
     * @param object|null $fs      Freemius instance (optional).
     * @param array       $labels  Translated 'dismiss', 'copy' and 'copied' labels, and an optional
     *                             'accent' hex colour for the card's edge and button.
     */
    public function __construct( $plugin, $version, $fs = null, $labels = array() ) {
      $this->plugin  = sanitize_key( $plugin );
      $this->version = (string) $version;
      $this->fs      = is_object( $fs ) ? $fs : null;
      $this->labels  = array_merge(
        array(
          'dismiss' => 'Dismiss',
          'copy'    => 'Copy',
          'copied'  => 'Copied',
          'accent'  => '',
        ),
        is_array( $labels ) ? $labels : array()
      );
    }

    /* ---------- Public API ---------- */

    /**
     * Print the card. Returns true when a card was printed.
     */
    public function render() {
      if ( ! current_user_can( 'manage_options' ) ) {
        return false;
      }

      $notice = $this->pick_notice();

      if ( ! $notice ) {
        return false;
      }

      $notice = self::localize( $notice );
      $cta    = $this->resolve_cta_url( $notice['cta_url'] );
      $accent = preg_match( '/^#[0-9a-fA-F]{3,8}$/', (string) $this->labels['accent'] ) ? (string) $this->labels['accent'] : '';

      self::print_style();
      ?>
      <div class="rsp-promo-card" data-rsp-promo-id="<?php echo esc_attr( $notice['id'] ); ?>"<?php echo $accent ? ' style="--rsp-promo-accent:' . esc_attr( $accent ) . '"' : ''; ?>>
        <?php if ( $notice['dismissible'] ) : ?>
          <button type="button" class="rsp-promo-card__close" aria-label="<?php echo esc_attr( $this->labels['dismiss'] ); ?>">&times;</button>
        <?php endif; ?>
        <?php if ( '' !== $notice['badge'] ) : ?>
          <span class="rsp-promo-card__badge"><?php echo esc_html( $notice['badge'] ); ?></span>
        <?php endif; ?>
        <p class="rsp-promo-card__title"><?php echo esc_html( $notice['title'] ); ?></p>
        <?php if ( '' !== $notice['message'] ) : ?>
          <p class="rsp-promo-card__text"><?php echo wp_kses( $notice['message'], self::allowed_html() ); ?></p>
        <?php endif; ?>
        <?php if ( '' !== $notice['code'] ) : ?>
          <div class="rsp-promo-card__code">
            <code><?php echo esc_html( $notice['code'] ); ?></code>
            <button type="button" class="rsp-promo-card__copy" data-code="<?php echo esc_attr( $notice['code'] ); ?>"><?php echo esc_html( $this->labels['copy'] ); ?></button>
          </div>
        <?php endif; ?>
        <?php if ( '' !== $cta && '' !== $notice['cta_text'] ) : ?>
          <a class="rsp-promo-card__cta" href="<?php echo esc_url( $cta ); ?>"><?php echo esc_html( $notice['cta_text'] ); ?></a>
        <?php endif; ?>
      </div>
      <?php

      $this->queue_script();

      return true;
    }

    /* ---------- Feed ---------- */

    private function get_feed() {
      if ( self::RESPECT_FS_OPTOUT && $this->fs && method_exists( $this->fs, 'is_tracking_allowed' ) && ! $this->fs->is_tracking_allowed() ) {
        return array();
      }

      $cached = get_transient( self::CACHE_KEY );

      if ( is_array( $cached ) && isset( $cached['notices'] ) && is_array( $cached['notices'] ) ) {
        return $cached['notices'];
      }

      // Only a public file is read; the request carries the plugin slug and version, nothing about the site
      $response = wp_remote_get(
        apply_filters( 'rsp_promo_feed_url', self::FEED_URL ),
        array(
          'timeout'    => 3,
          'sslverify'  => true,
          'user-agent' => 'RSP-Promo/' . self::VERSION . '; ' . $this->plugin . '/' . $this->version,
        )
      );

      $notices = null;

      if ( ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( is_array( $body ) && isset( $body['notices'] ) && is_array( $body['notices'] ) ) {
          $notices = array_values( array_filter( array_map( array( $this, 'sanitize_notice' ), $body['notices'] ) ) );
        }
      }

      if ( null === $notices ) {
        // Failed: keep the last good copy and try again in an hour
        $notices = get_option( self::LAST_GOOD_KEY, array() );
        $notices = is_array( $notices ) ? $notices : array();
        set_transient( self::CACHE_KEY, array( 'notices' => $notices ), self::FAIL_TTL );

        return $notices;
      }

      update_option( self::LAST_GOOD_KEY, $notices, false );
      set_transient( self::CACHE_KEY, array( 'notices' => $notices ), self::CACHE_TTL );

      return $notices;
    }

    /**
     * Reduce one feed entry to known, sanitized fields. Returns null for an unusable entry.
     */
    public function sanitize_notice( $n ) {
      if ( ! is_array( $n ) || empty( $n['id'] ) || empty( $n['title'] ) || ! is_scalar( $n['id'] ) || ! is_scalar( $n['title'] ) ) {
        return null;
      }

      $audience = self::text( $n, 'audience' );

      return array(
        'id'          => sanitize_key( $n['id'] ),
        'plugins'     => isset( $n['plugins'] ) && is_array( $n['plugins'] ) ? array_map( 'sanitize_key', array_filter( $n['plugins'], 'is_scalar' ) ) : array(),
        'audience'    => in_array( $audience, array( 'free', 'paid', 'all' ), true ) ? $audience : 'all',
        'start'       => self::text( $n, 'start' ),
        'end'         => self::text( $n, 'end' ),
        'priority'    => isset( $n['priority'] ) && is_scalar( $n['priority'] ) ? (int) $n['priority'] : 0,
        'badge'       => self::cut( sanitize_text_field( self::text( $n, 'badge' ) ), 30 ),
        'title'       => self::cut( sanitize_text_field( self::text( $n, 'title' ) ), 60 ),
        'message'     => wp_kses( self::cut( self::text( $n, 'message' ), 300 ), self::allowed_html() ),
        'code'        => self::cut( preg_replace( '/[^A-Za-z0-9_\-]/', '', self::text( $n, 'code' ) ), 40 ),
        'cta_text'    => self::cut( sanitize_text_field( self::text( $n, 'cta_text' ) ), 40 ),
        'cta_url'     => self::text( $n, 'cta_url' ),
        'dismissible' => isset( $n['dismissible'] ) ? (bool) $n['dismissible'] : true,
        'min_version' => self::text( $n, 'min_version' ),
        'max_version' => self::text( $n, 'max_version' ),
        'i18n'        => self::sanitize_translations( isset( $n['i18n'] ) ? $n['i18n'] : null ),
      );
    }

    /**
     * Optional translations of the visible texts: { "de": { "badge", "title", "message", "cta_text" }, ... }
     */
    private static function sanitize_translations( $i18n ) {
      $clean = array();

      if ( ! is_array( $i18n ) ) {
        return $clean;
      }

      foreach ( $i18n as $lang => $texts ) {
        if ( ! is_array( $texts ) || ! preg_match( '/^[a-z]{2,3}(_[A-Za-z]{2,4})?$/', (string) $lang ) || count( $clean ) >= 30 ) {
          continue;
        }

        $entry = array();

        foreach ( array( 'badge' => 30, 'title' => 60, 'cta_text' => 40 ) as $key => $length ) {
          if ( '' !== self::text( $texts, $key ) ) {
            $entry[ $key ] = self::cut( sanitize_text_field( self::text( $texts, $key ) ), $length );
          }
        }

        if ( '' !== self::text( $texts, 'message' ) ) {
          $entry['message'] = wp_kses( self::cut( self::text( $texts, 'message' ), 300 ), self::allowed_html() );
        }

        if ( $entry ) {
          $clean[ strtolower( (string) $lang ) ] = $entry;
        }
      }

      return $clean;
    }

    /**
     * Replace the visible texts with the translation for the current user's language, when the feed has one.
     * Looks for the full locale first ("de_DE"), then the language ("de"); anything missing stays English.
     */
    private static function localize( $notice ) {
      if ( empty( $notice['i18n'] ) || ! is_array( $notice['i18n'] ) ) {
        return $notice;
      }

      $locale = strtolower( function_exists( 'get_user_locale' ) ? (string) get_user_locale() : (string) get_locale() );
      $short  = substr( $locale, 0, strcspn( $locale, '_' ) );

      foreach ( array( $locale, $short ) as $lang ) {
        if ( '' === $lang || empty( $notice['i18n'][ $lang ] ) || ! is_array( $notice['i18n'][ $lang ] ) ) {
          continue;
        }

        foreach ( array( 'badge', 'title', 'message', 'cta_text' ) as $key ) {
          if ( isset( $notice['i18n'][ $lang ][ $key ] ) && is_string( $notice['i18n'][ $lang ][ $key ] ) && '' !== $notice['i18n'][ $lang ][ $key ] ) {
            $notice[ $key ] = $notice['i18n'][ $lang ][ $key ];
          }
        }

        break;
      }

      return $notice;
    }

    /* ---------- Selection ---------- */

    private function pick_notice() {
      $now       = time();
      $dismissed = self::dismissed_ids();
      $best      = null;

      foreach ( $this->get_feed() as $n ) {
        if ( ! is_array( $n ) || empty( $n['id'] ) || ! isset( $n['plugins'], $n['priority'] ) ) {
          continue;
        }

        if ( ! in_array( $this->plugin, (array) $n['plugins'], true ) ) {
          continue;
        }

        // The window is checked here too, so a stale cache never shows an expired offer.
        // A date that cannot be read hides the notice.
        if ( '' !== $n['start'] ) {
          $start = strtotime( $n['start'] );

          if ( false === $start || $start > $now ) {
            continue;
          }
        }

        if ( '' !== $n['end'] ) {
          $end = strtotime( $n['end'] );

          if ( false === $end || $end <= $now ) {
            continue;
          }
        }

        if ( '' !== $n['min_version'] && version_compare( $this->version, $n['min_version'], '<' ) ) {
          continue;
        }

        if ( '' !== $n['max_version'] && version_compare( $this->version, $n['max_version'], '>' ) ) {
          continue;
        }

        if ( ! $this->audience_matches( $n['audience'] ) ) {
          continue;
        }

        if ( in_array( $n['id'], $dismissed, true ) ) {
          continue;
        }

        if ( null === $best || $n['priority'] > $best['priority'] ) {
          $best = $n;
        }
      }

      return $best;
    }

    private function audience_matches( $audience ) {
      if ( 'all' === $audience ) {
        return true;
      }

      $paying = ( $this->fs && method_exists( $this->fs, 'is_paying' ) ) ? (bool) $this->fs->is_paying() : false;

      return ( 'paid' === $audience ) ? $paying : ! $paying;
    }

    /* ---------- Button link ---------- */

    private function resolve_cta_url( $url ) {
      if ( '' === $url ) {
        return '';
      }

      $tokens = array(
        '{pricing_url}' => ( $this->fs && method_exists( $this->fs, 'pricing_url' ) ) ? (string) $this->fs->pricing_url() : '',
        '{account_url}' => ( $this->fs && method_exists( $this->fs, 'get_account_url' ) ) ? (string) $this->fs->get_account_url() : '',
      );

      // A link built on a token that resolves to nothing is dropped
      foreach ( $tokens as $token => $value ) {
        if ( '' === $value && false !== strpos( $url, $token ) ) {
          return '';
        }
      }

      $extra = array(
        '{plugin}'  => rawurlencode( $this->plugin ),
        '{version}' => rawurlencode( $this->version ),
      );

      // "{pricing_url}&coupon=x": the extra arguments are merged into the page's own query string,
      // which also keeps them in front of a #fragment when the pricing page is on the website
      foreach ( $tokens as $token => $value ) {
        if ( 0 !== strpos( $url, $token ) ) {
          continue;
        }

        $rest = strtr( substr( $url, strlen( $token ) ), $extra );

        if ( '' !== $rest && ( '&' === $rest[0] || '?' === $rest[0] ) ) {
          $args = array();
          wp_parse_str( substr( $rest, 1 ), $args );
          $url = add_query_arg( array_map( 'rawurlencode', array_filter( $args, 'is_scalar' ) ), $value );
        } else {
          $url = $value . $rest;
        }

        break;
      }

      $url    = strtr( $url, $tokens + $extra );
      $parts  = wp_parse_url( $url );
      $host   = isset( $parts['host'] ) ? strtolower( $parts['host'] ) : '';
      $scheme = isset( $parts['scheme'] ) ? strtolower( $parts['scheme'] ) : '';

      if ( '' === $host || ! in_array( $scheme, array( 'http', 'https' ), true ) ) {
        return '';
      }

      // This site's own admin (the pricing and account pages)
      if ( strtolower( (string) wp_parse_url( admin_url(), PHP_URL_HOST ) ) === $host ) {
        return $url;
      }

      $allowed = array( 'rocksolidplugins.com', 'www.rocksolidplugins.com', 'disablebloat.com', 'www.disablebloat.com', 'wordpress.org', 'checkout.freemius.com' );

      return ( 'https' === $scheme && in_array( $host, $allowed, true ) ) ? $url : '';
    }

    /* ---------- Dismissals ---------- */

    private static function dismissed_ids() {
      $ids = get_user_meta( get_current_user_id(), self::DISMISS_META, true );

      return is_array( $ids ) ? array_map( 'strval', array_keys( $ids ) ) : array();
    }

    public static function ajax_dismiss() {
      check_ajax_referer( 'rsp_promo_dismiss', 'nonce' );

      if ( ! current_user_can( 'manage_options' ) ) {
        wp_send_json_error();
      }

      $id = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';

      if ( '' === $id ) {
        wp_send_json_error();
      }

      $uid = get_current_user_id();
      $ids = get_user_meta( $uid, self::DISMISS_META, true );
      $ids = is_array( $ids ) ? $ids : array();

      $ids[ $id ] = time();

      foreach ( $ids as $key => $time ) {
        if ( (int) $time < time() - self::DISMISS_KEEP ) {
          unset( $ids[ $key ] );
        }
      }

      update_user_meta( $uid, self::DISMISS_META, $ids );
      wp_send_json_success();
    }

    /* ---------- Helpers ---------- */

    private static function allowed_html() {
      return array(
        'strong' => array(),
        'em'     => array(),
        'br'     => array(),
      );
    }

    private static function text( $n, $key ) {
      return ( isset( $n[ $key ] ) && is_scalar( $n[ $key ] ) ) ? trim( (string) $n[ $key ] ) : '';
    }

    private static function cut( $value, $length ) {
      return function_exists( 'mb_substr' ) ? mb_substr( $value, 0, $length ) : substr( $value, 0, $length );
    }

    private static function print_style() {
      if ( self::$style_printed ) {
        return;
      }

      self::$style_printed = true;

      $css = '.rsp-promo-card{position:relative;box-sizing:border-box;border:1px solid #dcdcde;border-left:4px solid var(--rsp-promo-accent,#2271b1);'
        . 'border-radius:6px;padding:14px 16px;margin:0 0 20px;background:#fff;color:#1d2327;font-size:13px;line-height:1.5;text-align:left}'
        . '.rsp-promo-card__close{position:absolute;top:6px;right:8px;border:0;padding:2px 4px;background:none;font-size:18px;line-height:1;cursor:pointer;color:#787c82}'
        . '.rsp-promo-card__close:hover,.rsp-promo-card__close:focus{color:#1d2327}'
        . '.rsp-promo-card__badge{display:inline-block;font-size:11px;font-weight:600;letter-spacing:.04em;text-transform:uppercase;color:#fff;'
        . 'background:#d63638;border-radius:3px;padding:2px 6px;margin:0 0 6px}'
        . '.rsp-promo-card .rsp-promo-card__title{margin:0 24px 6px 0;font-size:14px;font-weight:600;line-height:1.3;color:#1d2327}'
        . '.rsp-promo-card .rsp-promo-card__text{margin:0 0 10px;font-size:13px;color:#50575e}'
        . '.rsp-promo-card__code{display:flex;align-items:center;gap:8px;margin:0 0 10px}'
        . '.rsp-promo-card__code code{font-size:13px;padding:4px 8px;background:#f0f0f1;border-radius:3px;color:#1d2327}'
        . '.rsp-promo-card button.rsp-promo-card__copy{min-height:0;padding:2px 10px;border:1px solid #c3c4c7;border-radius:3px;background:#fff;'
        . 'color:#1d2327;font-size:12px;line-height:1.6;cursor:pointer;box-shadow:none}'
        . '.rsp-promo-card a.rsp-promo-card__cta{display:inline-block;min-height:0;padding:6px 14px;border:1px solid var(--rsp-promo-accent,#2271b1);'
        . 'border-radius:4px;background:var(--rsp-promo-accent,#2271b1);color:#fff!important;font-size:13px;font-weight:600;line-height:1.5;'
        . 'text-decoration:none!important;box-shadow:none}'
        . '.rsp-promo-card a.rsp-promo-card__cta:hover,.rsp-promo-card a.rsp-promo-card__cta:focus{filter:brightness(.9)}';

      echo '<style>' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    private function queue_script() {
      if ( self::$script_queued ) {
        return;
      }

      self::$script_queued = true;
      self::$script_labels = $this->labels;

      add_action( 'admin_print_footer_scripts', array( __CLASS__, 'print_script' ) );
    }

    public static function print_script() {
      $config = wp_json_encode(
        array(
          'nonce'  => wp_create_nonce( 'rsp_promo_dismiss' ),
          'url'    => admin_url( 'admin-ajax.php' ),
          'copy'   => self::$script_labels['copy'],
          'copied' => self::$script_labels['copied'],
        )
      );

      $script = '(function(c){'
        . 'var cards=document.querySelectorAll(".rsp-promo-card");'
        . 'Array.prototype.forEach.call(cards,function(card){'
        . 'var id=card.getAttribute("data-rsp-promo-id");'
        . 'var close=card.querySelector(".rsp-promo-card__close");'
        . 'if(close){close.addEventListener("click",function(){'
        . 'Array.prototype.forEach.call(document.querySelectorAll(".rsp-promo-card"),function(el){'
        . 'if(el.getAttribute("data-rsp-promo-id")===id){el.style.display="none";}});'
        . 'var d=new FormData();d.append("action","rsp_promo_dismiss");d.append("nonce",c.nonce);d.append("id",id);'
        . 'if(window.fetch){fetch(c.url,{method:"POST",credentials:"same-origin",body:d});}'
        . '});}'
        . 'var copy=card.querySelector(".rsp-promo-card__copy");'
        . 'if(copy){copy.addEventListener("click",function(){'
        . 'var code=copy.getAttribute("data-code");'
        . 'var done=function(){copy.textContent=c.copied;setTimeout(function(){copy.textContent=c.copy;},1500);};'
        . 'if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(code).then(done,function(){});}'
        . 'else{var t=document.createElement("textarea");t.value=code;document.body.appendChild(t);t.select();'
        . 'try{document.execCommand("copy");done();}catch(e){}document.body.removeChild(t);}'
        . '});}'
        . '});'
        . '})(' . $config . ');';

      if ( function_exists( 'wp_print_inline_script_tag' ) ) {
        wp_print_inline_script_tag( $script );
      } else {
        echo '<script>' . $script . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
      }
    }
  }

  // The dismiss request is its own request, so the handler is registered when the file loads
  add_action( 'wp_ajax_rsp_promo_dismiss', array( 'RSP_Promo_Card', 'ajax_dismiss' ) );
endif;

if ( ! function_exists( 'rsp_promo_card_render' ) ) :
  /**
   * Print the promo card for one plugin. Returns true when a card was printed.
   */
  function rsp_promo_card_render( $plugin, $version, $fs = null, $labels = array() ) {
    $card = new RSP_Promo_Card( $plugin, $version, $fs, $labels );

    return $card->render();
  }
endif;
