(function ($) {
	'use strict';

	function initProductSearch(context) {
		$(context || document).find('.wc-product-search').each(function () {
			var $select = $(this);
			if ($select.hasClass('enhanced')) {
				return;
			}
			$select.addClass('enhanced');
			$select.selectWoo({
			allowClear: true,
			placeholder: $select.data('placeholder') || '',
			minimumInputLength: 2,
			ajax: {
				url: WCSB_ADMIN.ajaxUrl,
				dataType: 'json',
				delay: 250,
				data: function (params) {
					return {
						term: params.term,
						action: $select.data('action') || 'woocommerce_json_search_products',
						security: WCSB_ADMIN.productNonce
					};
				},
				processResults: function (data) {
					var results = [];
					$.each(data, function (id, text) { results.push({ id: id, text: text }); });
					return { results: results };
				},
				cache: true
			}
		});
	});
	}

	function uniqueIndex() {
		return String(Date.now()) + String(Math.floor(Math.random() * 1000));
	}

	function componentTemplate(tierIndex, componentIndex) {
		return '<div class="wcsb-component-row">' +
			'<select class="wc-product-search" style="width:100%" name="wcsb[tiers][' + tierIndex + '][items][' + componentIndex + '][product_id]" data-placeholder="Search product…" data-action="woocommerce_json_search_products"></select>' +
			'<input type="number" min="1" name="wcsb[tiers][' + tierIndex + '][items][' + componentIndex + '][qty]" value="1" aria-label="Quantity">' +
			'<button type="button" class="button wcsb-remove-component">Remove</button>' +
		'</div>';
	}

	function tierTemplate(index) {
		return '<div class="wcsb-tier-builder" data-tier-index="' + index + '">' +
			'<div class="wcsb-tier-head">' +
			'<div class="wcsb-tier-grid">' +
			'<label><span>Offer title</span><input type="text" name="wcsb[tiers][' + index + '][label]" placeholder="e.g. Buy 2 & Save"></label>' +
			'<label><span>Qty</span><input type="number" min="1" name="wcsb[tiers][' + index + '][qty]" value="1"></label>' +
			'<label><span>Discount</span><select name="wcsb[tiers][' + index + '][discount_type]"><option value="none">No discount</option><option value="percent">Percent</option><option value="fixed">Fixed</option></select></label>' +
			'<label><span>Value</span><input type="number" min="0" step="0.01" name="wcsb[tiers][' + index + '][discount]" value="0"></label>' +
			'<label><span>Badge</span><input type="text" name="wcsb[tiers][' + index + '][badge]" placeholder="Save 10% / Best Value"></label>' +
			'<div class="wcsb-tier-actions"><button type="button" class="button wcsb-select-image">Add Image</button><button type="button" class="button-link-delete wcsb-remove-tier">Remove</button></div>' +
			'</div><input type="hidden" class="wcsb-image-id" name="wcsb[tiers][' + index + '][image_id]" value=""><div class="wcsb-image-preview"></div></div>' +
			'<div class="wcsb-components-wrap"><div class="wcsb-components-heading"><strong>Bundle components</strong><span>Only used for Multiple Products — Bundle.</span><button type="button" class="button wcsb-add-component">Add Product</button></div><div class="wcsb-components-list"></div></div>' +
			'</div>';
	}

	function refreshVisibility() {
		var type = $('#wcsb-campaign-type').val();
		var display = $('input[name="wcsb[display_style]"]:checked').val();
		$('.wcsb-components-wrap').toggle(type === 'product_bundle');
		$('.wcsb-popup-fields').toggle(display === 'popup');
		$('.wcsb-floating-fields').toggle(display === 'floating');
	}

	$(document).on('click', '#wcsb-add-tier', function () {
		var index = uniqueIndex();
		$('#wcsb-tiers').append(tierTemplate(index));
		initProductSearch($('#wcsb-tiers .wcsb-tier-builder').last());
		refreshVisibility();
	});

	$(document).on('click', '.wcsb-add-component', function () {
		var $tier = $(this).closest('.wcsb-tier-builder');
		var tierIndex = $tier.data('tier-index');
		var componentIndex = uniqueIndex();
		var $row = $(componentTemplate(tierIndex, componentIndex));
		$tier.find('.wcsb-components-list').append($row);
		initProductSearch($row);
	});

	$(document).on('click', '.wcsb-remove-component', function () {
		$(this).closest('.wcsb-component-row').remove();
	});

	$(document).on('click', '.wcsb-remove-tier', function () {
		if ($('#wcsb-tiers .wcsb-tier-builder').length <= 1) {
			return;
		}
		$(this).closest('.wcsb-tier-builder').remove();
	});

	var mediaFrame;
	$(document).on('click', '.wcsb-select-image', function (event) {
		event.preventDefault();
		var $button = $(this);
		var $tier = $button.closest('.wcsb-tier-builder');
		if (typeof wp === 'undefined' || !wp.media) {
			return;
		}
		mediaFrame = wp.media({
			title: WCSB_ADMIN.chooseImage,
			button: { text: WCSB_ADMIN.useImage },
			multiple: false,
			library: { type: 'image' }
		});
		mediaFrame.on('select', function () {
			var attachment = mediaFrame.state().get('selection').first().toJSON();
			$tier.find('.wcsb-image-id').val(attachment.id);
			var url = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
			$tier.find('.wcsb-image-preview').html('<img src="' + $('<div>').text(url).html() + '" alt="">');
		});
		mediaFrame.open();
	});

	$(document).on('change', '#wcsb-campaign-type, input[name="wcsb[display_style]"]', refreshVisibility);
	$(document).on('input', '#wcsb-title', function () { $('#wcsb-preview-title').text($(this).val() || 'Buy this bundle and save'); });
	$(document).on('input', '#wcsb-subheading', function () { $('#wcsb-preview-subheading').text($(this).val()); });
	$(document).on('input', 'input[name="wcsb[cta_text]"]', function () { $('#wcsb-preview-button').text($(this).val() || 'Add Bundle to Cart'); });
	$(document).on('input change', 'input[type=color]', function () {
		var $preview = $('#wcsb-admin-preview');
		$preview.css('--wcsb-accent', $('input[name="wcsb[accent_color]"]').val());
		$preview.css('--wcsb-button', $('input[name="wcsb[button_color]"]').val());
		$preview.css('--wcsb-button-text', $('input[name="wcsb[button_text_color]"]').val());
		$preview.css('--wcsb-card', $('input[name="wcsb[card_background]"]').val());
		$preview.css('--wcsb-soft', $('input[name="wcsb[soft_background]"]').val());
		$preview.css('--wcsb-border', $('input[name="wcsb[border_color]"]').val());
	});

	$(document).on('click', '#wcsb-copy-shortcode', function () {
		var value = $(this).siblings('code').text();
		if (navigator.clipboard) {
			navigator.clipboard.writeText(value);
		}
		$(this).text('Copied');
		setTimeout(function () { $('#wcsb-copy-shortcode').text('Copy'); }, 1200);
	});

	initProductSearch(document);
	refreshVisibility();
})(jQuery);
