/* PRO upsell popup for locked settings (free version only).
 * Every settings row that holds a .wcbloat-pro-label badge is a locked PRO row. Clicking the row, or
 * pressing Enter/Space on its badge, opens a small dialog that explains the feature.
 * Nothing here opens without a click.
 */
jQuery(function ($) {
  const data = window.wcbloatProUpsell;
  if (!data) {
    return;
  }

  const i18n = data.i18n || {};
  const features = data.features || {};
  const isRtl = $('body').hasClass('rtl') || document.dir === 'rtl';
  const narrow = window.matchMedia('(max-width: 600px)');
  const gap = 8;
  const edge = 12;

  let $dialog = null;
  let $backdrop = null;
  let $openRow = null;
  let $trigger = null;

  // Option name of a locked row: the first disabled field with a name (hidden inputs are never disabled)
  function optionName($row) {
    const $field = $row
      .find('input[disabled][name], select[disabled][name], textarea[disabled][name]')
      .not('[type=hidden]')
      .first();
    return $field.length ? String($field.attr('name')).replace(/\[\]$/, '') : '';
  }

  // Readable name of a row: its checkbox label without the badge, or else the row title
  function rowLabel($row) {
    const $label = $row.find('td label').filter(function () {
      return $(this).find('input[type=checkbox][disabled]').length > 0;
    });
    let text = '';
    if ($label.length === 1) {
      text = $label.clone().find('.wcbloat-pro-label').remove().end().text();
    }
    if (!$.trim(text)) {
      text = $row.children('th').first().text();
    }
    return $.trim(text.replace(/\s+/g, ' '));
  }

  function featureFor($row) {
    const name = $row.data('wcbloatOption');
    const feature = features[name] || {};
    return {
      name: name,
      title: feature.title || $row.data('wcbloatLabel') || i18n.fallbackName,
      benefit: feature.benefit || i18n.fallback,
    };
  }

  // Mark locked rows and turn their badge into the keyboard trigger
  $('.disable-bloat-container .wcbloat-pro-label').each(function () {
    const $badge = $(this);
    const $row = $badge.closest('tr');
    if (!$row.length || $row.hasClass('wcbloat-locked')) {
      return;
    }

    $row
      .addClass('wcbloat-locked')
      .data('wcbloatOption', optionName($row))
      .data('wcbloatLabel', rowLabel($row));

    $badge.attr({
      role: 'button',
      tabindex: '0',
      'aria-haspopup': 'dialog',
      'aria-expanded': 'false',
      'aria-label': (i18n.trigger || '%s').replace('%s', featureFor($row).title),
    });
  });

  if (!$('.wcbloat-locked').length) {
    return;
  }

  function build() {
    $backdrop = $('<div class="wcbloat-upsell-backdrop" hidden></div>');
    $dialog = $(
      '<div class="wcbloat-upsell" id="wcbloat-upsell" role="dialog" tabindex="-1" ' +
        'aria-labelledby="wcbloat-upsell-title" aria-describedby="wcbloat-upsell-benefit" hidden>' +
        '<p class="wcbloat-upsell-eyebrow"><span class="wcbloat-upsell-badge">PRO</span>' +
        '<span class="wcbloat-upsell-eyebrow-text"></span></p>' +
        '<h2 class="wcbloat-upsell-title" id="wcbloat-upsell-title"></h2>' +
        '<p class="wcbloat-upsell-benefit" id="wcbloat-upsell-benefit"></p>' +
        '<p class="wcbloat-upsell-reasons-title"></p>' +
        '<ul class="wcbloat-upsell-reasons"></ul>' +
        '<div class="wcbloat-upsell-actions">' +
        '<a class="button button-primary wcbloat-upsell-upgrade" target="_blank" rel="noopener"></a>' +
        '<button type="button" class="button-link wcbloat-upsell-close"></button>' +
        '</div>' +
        '</div>'
    );

    $dialog.find('.wcbloat-upsell-eyebrow-text').text(i18n.eyebrow);
    $dialog.find('.wcbloat-upsell-reasons-title').text(i18n.reasonsTitle);
    $dialog.find('.wcbloat-upsell-close').text(i18n.notNow);
    $dialog
      .find('.wcbloat-upsell-upgrade')
      .text(i18n.upgrade)
      .append($('<span class="screen-reader-text"></span>').text(' ' + i18n.newTab));

    const $reasons = $dialog.find('.wcbloat-upsell-reasons');
    $.each(data.reasons || [], function (index, reason) {
      $('<li></li>').text(reason).appendTo($reasons);
    });

    $('body').append($backdrop, $dialog);

    $dialog.on('click', '.wcbloat-upsell-close', function () {
      close(true);
    });

    // The sales page opens in a new tab; close the popup behind it
    $dialog.on('click', '.wcbloat-upsell-upgrade', function () {
      close(false);
    });

    $dialog.on('keydown', function (event) {
      if (event.key === 'Escape') {
        event.preventDefault();
        close(true);
      } else if (event.key === 'Tab') {
        trapFocus(event);
      }
    });

    $backdrop.on('click', function () {
      close(true);
    });
  }

  function trapFocus(event) {
    const $focusable = $dialog.find('a[href], button');
    const first = $focusable.get(0);
    const last = $focusable.get($focusable.length - 1);
    const active = document.activeElement;

    if (event.shiftKey && (active === first || active === $dialog[0])) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && active === last) {
      event.preventDefault();
      first.focus();
    }
  }

  function position() {
    if (!$dialog || !$trigger) {
      return;
    }

    const modal = narrow.matches;
    $dialog.toggleClass('is-modal', modal).removeClass('is-above');
    $backdrop.prop('hidden', !modal);

    if (modal) {
      $dialog.css({ top: '', left: '' });
      return;
    }

    const rect = $trigger[0].getBoundingClientRect();
    const width = $dialog.outerWidth();
    const height = $dialog.outerHeight();
    const viewWidth = document.documentElement.clientWidth;
    const viewHeight = window.innerHeight;

    // Start-align with the badge, kept inside the viewport
    let left = isRtl ? rect.right - width + edge : rect.left - edge;
    left = Math.max(edge, Math.min(left, viewWidth - width - edge));

    // Below the badge, or above it when there is no room below
    let top = rect.bottom + gap;
    if (top + height > viewHeight - edge && rect.top - gap - height > edge) {
      top = rect.top - gap - height;
      $dialog.addClass('is-above');
    }

    $dialog.css({
      top: top + window.pageYOffset,
      left: left + window.pageXOffset,
    });
  }

  function open($row) {
    if (!$dialog) {
      build();
    }
    if ($openRow) {
      close(false);
    }

    const feature = featureFor($row);
    const url = String(data.url || '').replace(
      '__OPTION__',
      encodeURIComponent(feature.name || 'unknown')
    );

    $dialog.find('.wcbloat-upsell-title').text(feature.title);
    $dialog.find('.wcbloat-upsell-benefit').text(feature.benefit);
    $dialog.find('.wcbloat-upsell-upgrade').attr('href', url);

    $openRow = $row.addClass('is-open');
    $trigger = $row.find('.wcbloat-pro-label').first().attr({
      'aria-expanded': 'true',
      'aria-controls': 'wcbloat-upsell',
    });

    $dialog.prop('hidden', false).removeClass('is-entering');
    position();
    $dialog.attr('aria-modal', narrow.matches ? 'true' : 'false');
    // Restart the entrance animation
    void $dialog[0].offsetWidth;
    $dialog.addClass('is-entering');
    $dialog[0].focus({ preventScroll: true });
  }

  function close(restoreFocus) {
    if (!$openRow) {
      return;
    }
    const $lastTrigger = $trigger;

    $dialog.prop('hidden', true).removeClass('is-entering');
    $backdrop.prop('hidden', true);
    $openRow.removeClass('is-open');
    $lastTrigger.attr('aria-expanded', 'false');
    $openRow = null;
    $trigger = null;

    if (restoreFocus && $lastTrigger) {
      $lastTrigger[0].focus({ preventScroll: true });
    }
  }

  // Mouse: anywhere on a locked row, except real links and text being selected
  $(document).on('click', '.wcbloat-locked', function (event) {
    if ($(event.target).closest('a[href]').length) {
      return;
    }
    const selection = window.getSelection ? String(window.getSelection()) : '';
    if (selection) {
      return;
    }

    const $row = $(this);
    if ($openRow && $openRow.is($row)) {
      close(true);
    } else {
      open($row);
    }
  });

  // Keyboard: Enter or Space on the badge
  $(document).on('keydown', '.wcbloat-locked .wcbloat-pro-label', function (event) {
    if (event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar') {
      event.preventDefault();
      const $row = $(this).closest('.wcbloat-locked');
      if ($openRow && $openRow.is($row)) {
        close(true);
      } else {
        open($row);
      }
    }
  });

  // Outside click closes (clicks on locked rows are handled above)
  $(document).on('click', function (event) {
    if (!$openRow) {
      return;
    }
    const $target = $(event.target);
    if ($target.closest('.wcbloat-upsell, .wcbloat-locked').length) {
      return;
    }
    close(false);
  });

  // Escape while focus stayed on the page (for example after a mouse click)
  $(document).on('keydown', function (event) {
    if ($openRow && event.key === 'Escape') {
      close(true);
    }
  });

  $(window).on('resize', function () {
    if ($openRow) {
      position();
      $dialog.attr('aria-modal', narrow.matches ? 'true' : 'false');
    }
  });
});
