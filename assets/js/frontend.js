(function ($) {
	'use strict';

	if (typeof window.WCSB_FRONT === 'undefined') {
		return;
	}

	function money(value) {
		var number = Number(value || 0);
		try {
			return new Intl.NumberFormat(undefined, { style: 'currency', currency: WCSB_FRONT.currency || 'USD' }).format(number);
		} catch (e) {
			return number.toFixed(2);
		}
	}

	function showError($form, message) {
		$form.find('.wcsb-form-error').text(message || '').toggleClass('is-visible', !!message);
	}

	async function resolveVariation($scope, productId) {
		var attrs = {};
		var valid = true;
		$scope.find('.wcsb-attribute').each(function () {
			var value = $(this).val();
			var key = $(this).data('attribute');
			if (!value) { valid = false; }
			attrs[key] = value;
		});
		if (!valid) {
			throw new Error(WCSB_FRONT.i18n.chooseVariation);
		}
		var response = await $.post(WCSB_FRONT.ajaxUrl, {
			action: 'wcsb_resolve_variation',
			nonce: WCSB_FRONT.nonce,
			product_id: productId,
			attributes: attrs
		});
		if (!response || !response.success) {
			throw new Error(response && response.data && response.data.message ? response.data.message : WCSB_FRONT.i18n.variationError);
		}
		return response.data.variation_id;
	}

	function applyCardTheme($card) {
		$card.css('--wcsb-accent', $card.data('accent') || '#0a9f6e');
		$card.css('--wcsb-button', $card.data('button') || '#111827');
		$card.css('--wcsb-button-text', $card.data('button-text') || '#ffffff');
		$card.css('--wcsb-card', $card.data('card') || '#ffffff');
		$card.css('--wcsb-soft', $card.data('soft') || '#f5f8f7');
		$card.css('--wcsb-border', $card.data('border') || '#d9e2df');
		$card.css('--wcsb-radius', (parseInt($card.data('radius'), 10) || 12) + 'px');
	}

	function updateTierTotal($card, $tier) {
		var regular = parseFloat($tier.data('regular') || 0);
		var final = parseFloat($tier.data('final') || regular);
		var $regular = $card.find('[data-regular-total]');
		var $final = $card.find('[data-final-total]');
		var $saving = $card.find('[data-saving-total]');
		if ($regular.length) { $regular.html($tier.data('regular-html') || money(regular)); }
		if ($final.length) { $final.html($tier.data('final-html') || money(final)); }
		if ($saving.length) { $saving.text('Save ' + money(Math.max(0, regular - final))); }
	}

	$(document).on('change', '.wcsb-tier input[type="radio"]', function () {
		var $tier = $(this).closest('.wcsb-tier');
		$tier.closest('.wcsb-tier-list').find('.wcsb-tier').removeClass('is-selected');
		$tier.addClass('is-selected');
		updateTierTotal($tier.closest('.wcsb-card'), $tier);
	});

	$(document).on('click', '.wcsb-tier-summary', function (event) {
		if ($(event.target).is('select, option')) { return; }
		$(this).find('input[type="radio"]').prop('checked', true).trigger('change');
	});

	$(document).on('submit', '.wcsb-bundle-form', async function (event) {
		event.preventDefault();
		var form = this;
		var $form = $(form);
		var $card = $form.closest('.wcsb-card');
		var $button = $form.find('.wcsb-add-button');
		showError($form, '');
		$button.prop('disabled', true).addClass('is-loading');
		$form.find('input.wcsb-generated').remove();

		try {
			var $selectedTier = $form.find('.wcsb-tier.is-selected');
			var tierIndex = parseInt($selectedTier.data('tier'), 10) || 0;
			var triggerId = parseInt($card.data('trigger-product'), 10);
			$form.append($('<input>', { type: 'hidden', class: 'wcsb-generated', name: 'wcsb_tier', value: tierIndex }));

			if ($selectedTier.find('.wcsb-unit').length) {
				var $units = $selectedTier.find('.wcsb-unit');
				for (var i = 0; i < $units.length; i++) {
					var variationId = await resolveVariation($($units[i]).find('.wcsb-unit-variation'), triggerId);
					$form.append($('<input>', { type: 'hidden', class: 'wcsb-generated', name: 'wcsb_unit_variation_' + i, value: variationId }));
				}
			} else {
				var $triggerVariation = $selectedTier.find('.wcsb-trigger-variation');
				if ($triggerVariation.length) {
					var triggerVariationId = await resolveVariation($triggerVariation, triggerId);
					$form.append($('<input>', { type: 'hidden', class: 'wcsb-generated', name: 'wcsb_trigger_variation', value: triggerVariationId }));
				}
				var $offerRows = $selectedTier.find('.wcsb-offer-row');
				for (var j = 0; j < $offerRows.length; j++) {
					var $row = $($offerRows[j]);
					var $variationFields = $row.find('.wcsb-offer-variation');
					if ($variationFields.length) {
						var offerVariationId = await resolveVariation($variationFields, parseInt($row.data('product-id'), 10));
						$form.append($('<input>', { type: 'hidden', class: 'wcsb-generated', name: 'wcsb_tier_variation_' + $row.data('index'), value: offerVariationId }));
					}
				}
			}

			if ($card.data('animated') === 1 || String($card.data('animated')) === '1') {
				$button.addClass('is-success');
			}
			form.submit();
		} catch (error) {
			showError($form, error.message || WCSB_FRONT.i18n.variationError);
			$button.prop('disabled', false).removeClass('is-loading');
		}
	});

	function openModal($modal) {
		$modal.addClass('is-open').attr('aria-hidden', 'false');
		$('body').addClass('wcsb-modal-open');
		$modal.find('.wcsb-modal-close').trigger('focus');
	}
	function closeModal($modal) {
		$modal.removeClass('is-open').attr('aria-hidden', 'true');
		if (!$('.wcsb-modal.is-open').length) { $('body').removeClass('wcsb-modal-open'); }
	}
	$(document).on('click', '[data-wcsb-open]', function () { openModal($('#' + $(this).data('wcsb-open'))); });
	$(document).on('click', '[data-wcsb-close]', function () { closeModal($(this).closest('.wcsb-modal')); });
	$(document).on('keydown', function (event) { if (event.key === 'Escape') { closeModal($('.wcsb-modal.is-open')); } });

	function updateCountdown($el) {
		var end = parseInt($el.data('end'), 10) * 1000;
		var diff = Math.max(0, end - Date.now());
		var days = Math.floor(diff / 86400000);
		var hours = Math.floor((diff % 86400000) / 3600000);
		var minutes = Math.floor((diff % 3600000) / 60000);
		var seconds = Math.floor((diff % 60000) / 1000);
		var parts = [];
		if (days > 0) { parts.push(String(days).padStart(2, '0')); }
		parts.push(String(hours).padStart(2, '0'), String(minutes).padStart(2, '0'), String(seconds).padStart(2, '0'));
		$el.find('.wcsb-countdown-value').text(parts.join(' : '));
		if (diff <= 0) { $el.addClass('is-expired'); }
	}

	$('.wcsb-card').each(function () { applyCardTheme($(this)); });
	$('.wcsb-floating-trigger').each(function () {
		var $trigger = $(this);
		$trigger.css('background', $trigger.data('button') || $trigger.data('accent') || '#0a9f6e');
		$trigger.css('color', $trigger.data('button-text') || '#ffffff');
	});
	$('.wcsb-modal').each(function () {
		var $modal = $(this);
		var delay = parseInt($modal.data('delay'), 10);
		if (delay >= 0) { window.setTimeout(function () { openModal($modal); }, delay); }
	});
	$('.wcsb-countdown').each(function () {
		var $countdown = $(this);
		updateCountdown($countdown);
		window.setInterval(function () { updateCountdown($countdown); }, 1000);
	});
})(jQuery);
