/* Disable Bloat setup wizard: step navigation, review loading and the Apply button */
jQuery(function ($) {
  const settings = window.wcbloatWizard;
  const $wizard = $('.wcbloat-wizard').first();

  if (!settings || !$wizard.length || $wizard.hasClass('is-done')) {
    return;
  }

  const i18n = settings.i18n;
  const $form = $wizard.find('.wcbloat-wizard-form');
  const $steps = $wizard.find('.wcbloat-wizard-step');
  const $progress = $wizard.find('.wcbloat-wizard-progress');
  const $progressBar = $progress.find('.wcbloat-wizard-progress-bar span');
  const $progressText = $progress.find('.wcbloat-wizard-progress-text');
  const $review = $wizard.find('.wcbloat-wizard-review');
  const $apply = $wizard.find('.wcbloat-wizard-apply');
  const total = $steps.length - 1; // every step except the welcome screen
  const unticked = {};
  const reduceMotion =
    window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  let current = 0;
  let request = null;
  let labels = [];
  let submitting = false;

  $wizard.addClass('is-ready');

  function format(text, values) {
    return text.replace(/%(\d+)\$s/g, function (match, n) {
      return values[n - 1];
    });
  }

  function isReview() {
    return $steps.eq(current).data('step') === 'review';
  }

  function updateProgress() {
    if (current === 0) {
      $progress.prop('hidden', true);
      return;
    }
    $progress.prop('hidden', false);
    $progressBar.css('width', (current / total) * 100 + '%');
    $progressText.text(format(i18n.progress, [current, total]));
  }

  function showStep(index, direction) {
    if (index < 0 || index >= $steps.length || index === current) {
      return;
    }

    const $from = $steps.eq(current);
    const $to = $steps.eq(index);

    $from.removeClass('is-current is-entering is-back').prop('hidden', true);
    $to.prop('hidden', false).addClass('is-current');

    if (!reduceMotion) {
      $to.addClass('is-entering' + (direction < 0 ? ' is-back' : ''));
      // Force a reflow so the browser animates from the entering state
      void $to[0].offsetWidth;
      $to.removeClass('is-entering is-back');
    }

    current = index;
    updateProgress();

    const top = $wizard[0].getBoundingClientRect().top;
    if (top < 0) {
      $wizard[0].scrollIntoView({
        block: 'start',
        behavior: reduceMotion ? 'auto' : 'smooth',
      });
    }
    $to.find('.wcbloat-wizard-title').first().trigger('focus');

    if (isReview()) {
      loadReview();
    }
  }

  // Keep the selected look of answer cards in sync with their inputs
  function syncChoices($scope) {
    $scope.find('.wcbloat-wizard-choice').each(function () {
      const $choice = $(this);
      $choice.toggleClass(
        'is-checked',
        $choice.find('input').prop('checked') === true
      );
    });
  }

  function updateApply() {
    const count = $review.find('input[name="wcbloat_options[]"]:checked')
      .length;
    if (labels.length) {
      $apply.text(labels[Math.min(count, labels.length - 1)]);
    }
  }

  function showError(message) {
    const $box = $('<div class="wcbloat-wizard-error" role="alert"></div>');
    $('<p></p>')
      .text(message || i18n.error)
      .appendTo($box);
    $('<button type="button" class="button wcbloat-wizard-retry"></button>')
      .text(i18n.retry)
      .appendTo($box);
    $review.empty().append($box).attr('aria-busy', 'false');
  }

  function loadReview() {
    if (request) {
      request.abort();
    }

    labels = [];
    $apply.prop('disabled', true);
    $review
      .attr('aria-busy', 'true')
      .html(
        '<p class="wcbloat-wizard-loading"><span class="spinner is-active"></span></p>'
      );
    $review.find('.wcbloat-wizard-loading').append(
      $('<span></span>').text(i18n.loading)
    );

    const payload =
      $form.find('[name^="answers"]').serialize() +
      '&action=wcbloat_wizard_plan&nonce=' +
      encodeURIComponent(settings.nonce);

    request = $.ajax({
      url: settings.ajaxUrl,
      type: 'POST',
      data: payload,
      dataType: 'json',
      timeout: 30000,
    })
      .done(function (response) {
        if (!response || !response.success || !response.data) {
          showError(
            response && response.data && response.data.message
              ? response.data.message
              : ''
          );
          return;
        }

        $review.html(response.data.html).attr('aria-busy', 'false');
        labels = response.data.labels || [];

        // Keep the choices made on an earlier visit to this step
        $review.find('input[name="wcbloat_options[]"]').each(function () {
          if (unticked[this.value]) {
            this.checked = false;
          }
        });

        updateApply();
        $apply.prop('disabled', false);
      })
      .fail(function (xhr, status) {
        if (status === 'abort') {
          return;
        }
        const message =
          xhr.responseJSON && xhr.responseJSON.data
            ? xhr.responseJSON.data.message
            : '';
        showError(message);
      })
      .always(function () {
        request = null;
      });
  }

  $wizard.on('click', '.wcbloat-wizard-next', function () {
    showStep(current + 1, 1);
  });

  $wizard.on('click', '.wcbloat-wizard-back', function () {
    if (!submitting) {
      showStep(current - 1, -1);
    }
  });

  $wizard.on('click', '.wcbloat-wizard-retry', function () {
    loadReview();
    $steps.eq(current).find('.wcbloat-wizard-title').first().trigger('focus');
  });

  $wizard.on('change', '.wcbloat-wizard-choice input', function () {
    syncChoices($(this).closest('.wcbloat-wizard-choices'));
  });

  $review.on('change', 'input[name="wcbloat_options[]"]', function () {
    unticked[this.value] = !this.checked;
    updateApply();
  });

  $form.on('submit', function (event) {
    // Enter on a question moves on instead of submitting; submit only once, from the review
    if (!isReview() || submitting || $apply.prop('disabled')) {
      event.preventDefault();
      if (!isReview()) {
        showStep(current + 1, 1);
      }
      return;
    }

    submitting = true;
    $apply.text(i18n.applying).attr('aria-disabled', 'true');
    $wizard.find('.wcbloat-wizard-back').prop('disabled', true);
    // Disable after the browser has collected the form data
    window.setTimeout(function () {
      $apply.prop('disabled', true);
    }, 0);
  });

  // The browser may restore earlier selections when coming back to this page
  syncChoices($wizard);

  // Coming back from the next page through the browser history: allow submitting again
  $(window).on('pageshow', function (event) {
    if (event.originalEvent && event.originalEvent.persisted) {
      submitting = false;
      $wizard.find('.wcbloat-wizard-back').prop('disabled', false);
      $apply.removeAttr('aria-disabled');
      if (isReview()) {
        loadReview();
      }
    }
  });
});
