/**
 * Full Group — GA4 lead events.
 *
 * Events sent to Google Analytics:
 *   view_item            – product page opened (with product name, price, category)
 *   phone_click          – any tel: link
 *   messenger_click      – WhatsApp / Viber / Telegram link
 *   email_click          – mailto: link
 *   social_click         – Instagram / Facebook / TikTok
 *   contact_form_submit  – Contact Form 7 sent successfully
 *
 * On product pages every click event also carries item_name / item_id / price,
 * so GA shows which products bring calls.
 */
(function () {
	'use strict';

	var ctx = window.fgAnalytics || {};

	function send(name, params) {
		if (typeof window.gtag !== 'function') {
			return;
		}

		params = params || {};
		params.page_type = ctx.page_type || 'other';

		if (ctx.item) {
			params.item_id = ctx.item.item_id;
			params.item_name = ctx.item.item_name;
			params.item_category = ctx.item.item_category;
			params.item_price = ctx.item.price; // AMD, plain number (GA4 doesn't support AMD as currency)
		} else if (ctx.category) {
			params.item_category = ctx.category;
		}

		window.gtag('event', name, params);
	}

	function linkLocation(el) {
		if (el.closest('.fg-wa-float')) return 'floating';
		if (el.closest('.product-phone-box')) return 'product';
		if (el.closest('.mobile-menu')) return 'mobile_menu';
		if (el.closest('header')) return 'header';
		if (el.closest('footer')) return 'footer';
		return 'content';
	}

	// Product page view. No currency/value: GA4 doesn't support AMD,
	// the AMD price is sent as a plain number in item_price.
	if (ctx.item) {
		send('view_item', { items: [ctx.item] });
	}

	var messengers = [
		{ name: 'whatsapp', re: /(wa\.me|whatsapp\.com|^whatsapp:)/i },
		{ name: 'viber', re: /^viber:/i },
		{ name: 'telegram', re: /(t\.me\/|telegram\.me|^tg:)/i }
	];

	var socials = [
		{ name: 'instagram', re: /instagram\.com/i },
		{ name: 'facebook', re: /(facebook\.com|fb\.com)/i },
		{ name: 'tiktok', re: /tiktok\.com/i }
	];

	function match(list, href) {
		for (var i = 0; i < list.length; i++) {
			if (list[i].re.test(href)) return list[i].name;
		}
		return null;
	}

	document.addEventListener('click', function (e) {
		var a = e.target && e.target.closest ? e.target.closest('a[href]') : null;
		if (!a) return;

		var href = a.getAttribute('href') || '';
		var where = linkLocation(a);
		var name;

		if (/^tel:/i.test(href)) {
			send('phone_click', { link_location: where });
			return;
		}

		if (/^mailto:/i.test(href)) {
			send('email_click', { link_location: where });
			return;
		}

		name = match(messengers, href);
		if (name) {
			send('messenger_click', { messenger: name, link_location: where });
			return;
		}

		name = match(socials, href);
		if (name) {
			send('social_click', { network: name, link_location: where });
		}
	}, true);

	// Contact Form 7: fires only after the message was actually sent.
	document.addEventListener('wpcf7mailsent', function (e) {
		send('contact_form_submit', {
			form_id: e.detail && e.detail.contactFormId ? String(e.detail.contactFormId) : ''
		});
	});
})();
