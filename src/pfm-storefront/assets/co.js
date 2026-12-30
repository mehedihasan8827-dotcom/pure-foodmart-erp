/* PFM store checkout: quantity stepper, gentle field checks and the confirm bar. */
(function ($) {
	'use strict';
	if (!$) { return; }

	// thank you page: copy the order number
	$(document.body).on('click', '.pfm-ty-cp', function (e) {
		e.preventDefault();
		var b = $(this), t = String(b.attr('data-c') || '');
		function done() { b.find('span').text('Copied'); window.setTimeout(function () { b.find('span').text('Copy'); }, 1800); }
		try {
			if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(t).then(done, function () {}); return; }
			var i = document.createElement('input'); i.value = t; document.body.appendChild(i); i.select(); document.execCommand('copy'); document.body.removeChild(i); done();
		} catch (x) {}
	});

	if (!window.PFM_CO) { return; }
	var busy = false;

	function send(box, n) {
		busy = true;
		box.addClass('is-busy');
		$.post(PFM_CO.u, { k: box.attr('data-k'), q: n, n: PFM_CO.n })
			.done(function (r) {
				if (r && r.success) {
					if (r.data && r.data.empty) { window.location.href = PFM_CO.shop; return; }
					box.attr('data-q', n).find('b').text(n);
					$(document.body).trigger('update_checkout');
				} else if (r && r.data && r.data.m) {
					window.alert(r.data.m);
				}
			})
			.always(function () { busy = false; box.removeClass('is-busy'); });
	}

	// quantity + / -
	$(document.body).on('click', '.pfm-q-b', function (e) {
		e.preventDefault();
		if (busy) { return; }
		var box = $(this).closest('.pfm-q');
		var q = parseInt(box.attr('data-q'), 10) || 1;
		var n = $(this).hasClass('pfm-q-p') ? q + 1 : q - 1;
		if (n < 0) { return; }
		if (n === 0 && !window.confirm('Remove this item from your order?')) { return; }
		send(box, n);
	});

	// Remove
	$(document.body).on('click', '.pfm-q-x', function (e) {
		e.preventDefault();
		if (busy) { return; }
		var box = $(this).closest('.pfm-qw').find('.pfm-q');
		if (!box.length || !window.confirm('Remove this item from your order?')) { return; }
		send(box, 0);
	});

	// a green tick when a box looks complete; a hint (never a block) when the mobile number looks wrong
	function phoneOk(v) {
		var d = String(v || '').replace(/[^\d]/g, '').replace(/^88/, '');
		return /^01[3-9]\d{8}$/.test(d);
	}
	function mark() {
		var n = $('#billing_first_name'), p = $('#billing_phone'), a = $('#billing_address_1');
		n.closest('.form-row').toggleClass('pfm-ok', $.trim(n.val() || '').length >= 2);
		p.closest('.form-row').toggleClass('pfm-ok', phoneOk(p.val()));
		a.closest('.form-row').toggleClass('pfm-ok', $.trim(a.val() || '').length >= 8);
	}
	function hint() {
		var p = $('#billing_phone'), row = p.closest('.form-row'), v = $.trim(p.val() || '');
		row.find('.pfm-hint').remove();
		if (v !== '' && !phoneOk(v)) {
			row.append('<span class="pfm-hint">Please check the number. A mobile number has 11 digits, like 017XXXXXXXX.</span>');
		}
	}
	$(document.body).on('input change', '#billing_first_name, #billing_phone, #billing_address_1', mark);
	$(document.body).on('blur', '#billing_phone', hint);
	$(document.body).on('input', '#billing_phone', function () { if (phoneOk(this.value)) { $(this).closest('.form-row').find('.pfm-hint').remove(); } });
	$(document.body).on('updated_checkout', mark);
	$(mark);

	// the button says so while the order is being sent
	$(function () {
		$('form.checkout').on('checkout_place_order', function () {
			var b = $('#place_order');
			if (b.length && !b.hasClass('is-busy')) { b.addClass('is-busy').attr('data-t', b.text()).text('Placing your order…'); }
			// nothing is returned on purpose: the order goes on as usual
		});
	});
	$(document.body).on('checkout_error updated_checkout', function () {
		var b = $('#place_order');
		if (b.hasClass('is-busy')) { b.removeClass('is-busy').text(b.attr('data-t') || 'Confirm order'); }
	});

	// while the customer is typing, the bar steps aside so the keyboard has room
	$(document.body).on('focusin', 'form.checkout input, form.checkout textarea, form.checkout select', function () {
		if (this.type !== 'radio' && this.type !== 'checkbox' && this.type !== 'hidden') { $(document.body).addClass('pfm-typing'); }
	}).on('focusout', 'form.checkout input, form.checkout textarea, form.checkout select', function () {
		$(document.body).removeClass('pfm-typing');
	});
})(window.jQuery);
