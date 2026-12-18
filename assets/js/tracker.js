/*! Polar Bear Traffic Sources — visit beacon. No cookies, ~1 KB. */
(function () {
	'use strict';
	var cfg = window.PBCTST_CFG;
	if (!cfg || !cfg.endpoint || navigator.webdriver) return;

	var TIMEOUT = 30 * 60 * 1000;

	function store() {
		try { var s = window.sessionStorage; s.setItem('pbctst_t', '1'); s.removeItem('pbctst_t'); return s; } catch (e) { return null; }
	}

	function navType() {
		try {
			var n = performance.getEntriesByType('navigation')[0];
			if (n) return n.type;
		} catch (e) {}
		return 'navigate';
	}

	function rid() {
		var c = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789', out = '';
		var buf = new Uint8Array(20);
		(window.crypto || window.msCrypto).getRandomValues(buf);
		for (var i = 0; i < buf.length; i++) out += c[buf[i] % c.length];
		return out;
	}

	function send() {
		var ss = store(), now = Date.now();
		var ref = document.referrer || '', refHost = '';
		try { if (ref) refHost = new URL(ref).hostname; } catch (e) {}

		var external = refHost && refHost.replace(/^www\./, '') !== location.hostname.replace(/^www\./, '');
		var tagged = /[?&](utm_source|gclid|gbraid|wbraid|msclkid|fbclid|ttclid)=/.test(location.search);
		var nt = navType();
		var sid = ss && ss.getItem('pbctst_sid');
		var last = ss ? +ss.getItem('pbctst_last') || 0 : 0;

		// A new session starts on: first page in this tab, 30 min of inactivity,
		// or arriving again from another site / a tagged link (but not on reload).
		var isNew = !sid || now - last > TIMEOUT || ((external || tagged) && nt !== 'reload' && nt !== 'back_forward');
		if (isNew) sid = rid();
		if (ss) { ss.setItem('pbctst_sid', sid); ss.setItem('pbctst_last', String(now)); }

		// Let add-ons link this visit to later actions (e.g. a checkout).
		try { document.dispatchEvent(new CustomEvent('pbctst:session', { detail: { sid: sid, isNew: isNew } })); } catch (e) {}

		var body = JSON.stringify({
			sid: sid,
			url: location.href,
			ref: isNew ? ref : '',
			tp: navigator.maxTouchPoints || 0
		});

		var ok = false;
		try { ok = navigator.sendBeacon && navigator.sendBeacon(cfg.endpoint, new Blob([body], { type: 'text/plain' })); } catch (e) {}
		if (!ok) {
			try { fetch(cfg.endpoint, { method: 'POST', body: body, keepalive: true, credentials: 'same-origin', headers: { 'Content-Type': 'text/plain' } }); } catch (e) {}
		}
	}

	if (document.prerendering) {
		document.addEventListener('prerenderingchange', send, { once: true });
	} else if (document.visibilityState === 'prerender') {
		document.addEventListener('visibilitychange', function h() {
			if (document.visibilityState !== 'prerender') { document.removeEventListener('visibilitychange', h); send(); }
		});
	} else {
		send();
	}
})();
