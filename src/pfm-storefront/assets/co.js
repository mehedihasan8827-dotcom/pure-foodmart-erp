/* PFM store checkout: quantity stepper and the fixed order button. */
(function ($) {
	'use strict';
	if (!$ || !window.PFM_CO) { return; }
	var busy = false;

	// quantity + / -
	$(document.body).on('click', '.pfm-q-b', function (e) {
		e.preventDefault();
		if (busy) { return; }
		var box = $(this).closest('.pfm-q');
		var q = parseInt(box.attr('data-q'), 10) || 1;
		var n = $(this).hasClass('pfm-q-p') ? q + 1 : q - 1;
		if (n < 0) { return; }
		if (n === 0 && !window.confirm('Remove this item from your order?')) { return; }
		busy = true;
		box.addClass('is-busy');
		$.post(PFM_CO.u, { k: box.attr('data-k'), q: n, n: PFM_CO.n })
			.done(function (r) {
				if (r && r.success) {
					if (r.data && r.data.empty) { window.location.href = PFM_CO.shop; return; }
					if (r.data && r.data.wa) { $('#pfmCoWa').attr('href', r.data.wa); }
					box.attr('data-q', n).find('b').text(n);
					$(document.body).trigger('update_checkout');
				} else if (r && r.data && r.data.m) {
					window.alert(r.data.m);
				}
			})
			.always(function () { busy = false; box.removeClass('is-busy'); });
	});

	// while the customer is typing, the fixed button steps aside so the keyboard has room
	$(document.body).on('focusin', 'form.checkout input, form.checkout textarea, form.checkout select', function () {
		if (this.type !== 'radio' && this.type !== 'checkbox' && this.type !== 'hidden') { $(document.body).addClass('pfm-typing'); }
	}).on('focusout', 'form.checkout input, form.checkout textarea, form.checkout select', function () {
		$(document.body).removeClass('pfm-typing');
	});
})(window.jQuery);
