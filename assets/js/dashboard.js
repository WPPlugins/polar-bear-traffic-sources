/*! Polar Bear Traffic Sources — dashboard. */
(function () {
	'use strict';

	var A = window.PBCTST_ADMIN || {};
	var C = window.PBCTSTCharts;
	var esc = C.esc;
	var app = document.getElementById('pbctst-app');
	if (!app) return;

	/* ---------- i18n ---------- */
	var wpI18n = (window.wp && window.wp.i18n) || null;
	var __ = function (s, d) { return wpI18n ? wpI18n.__(s, d) : s; };
	var _n = function (s, p, n, d) { return wpI18n ? wpI18n._n(s, p, n, d) : (n === 1 ? s : p); };
	var sprintf = function (f) {
		var args = [].slice.call(arguments, 1);
		if (wpI18n) return wpI18n.sprintf.apply(null, [f].concat(args));
		var i = 0;
		return f.replace(/%(\d+\$)?s/g, function (m, pos) { return args[pos ? parseInt(pos, 10) - 1 : i++]; }).replace(/%%/g, '%');
	};
	var locale = (document.documentElement.lang || 'en-US').replace('_', '-');
	var nf, dayFmt, weekdayFmt, yearFmt;
	try {
		nf = new Intl.NumberFormat(locale);
		dayFmt = new Intl.DateTimeFormat(locale, { month: 'short', day: 'numeric', timeZone: 'UTC' });
		weekdayFmt = new Intl.DateTimeFormat(locale, { weekday: 'short', month: 'short', day: 'numeric', timeZone: 'UTC' });
		yearFmt = new Intl.DateTimeFormat(locale, { month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC' });
	} catch (e) {
		nf = new Intl.NumberFormat('en-US');
		dayFmt = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' });
		weekdayFmt = new Intl.DateTimeFormat('en-US', { weekday: 'short', month: 'short', day: 'numeric', timeZone: 'UTC' });
		yearFmt = new Intl.DateTimeFormat('en-US', { month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC' });
	}

	var COLORS = {
		ai: '#7c5cff', search: '#2f80ed', social: '#ff5c7a', paid: '#f5a524',
		email: '#12b5a5', referral: '#8796ab', campaign: '#9cbf2e', direct: '#c5ccd6'
	};
	var AI_COLORS = {
		ChatGPT: '#10a37f', Claude: '#d97757', Gemini: '#2f80ed', Perplexity: '#1f8a99', Copilot: '#7c5cff',
		DeepSeek: '#4d5bd6', Grok: '#30343b', 'Meta AI': '#0866ff', Mistral: '#f5a524', 'You.com': '#ff5c7a'
	};
	var FALLBACK = ['#7c5cff', '#10a37f', '#d97757', '#2f80ed', '#f5a524', '#ff5c7a', '#12b5a5', '#8796ab'];
	var KIND = {
		user: { label: __('User-triggered', 'polar-bear-traffic-sources'), color: '#7c5cff', hint: __('A person asked the AI about your page and it fetched it live', 'polar-bear-traffic-sources') },
		search: { label: __('AI search index', 'polar-bear-traffic-sources'), color: '#2f80ed', hint: __('Indexing for AI answers and citations', 'polar-bear-traffic-sources') },
		training: { label: __('Model training', 'polar-bear-traffic-sources'), color: '#f5a524', hint: __('Collecting content to train models', 'polar-bear-traffic-sources') },
		engine: { label: __('Search engines', 'polar-bear-traffic-sources'), color: '#c5ccd6', hint: __('Googlebot and Bingbot, for comparison', 'polar-bear-traffic-sources') }
	};
	var DEVICES = { desktop: __('Desktop', 'polar-bear-traffic-sources'), mobile: __('Mobile', 'polar-bear-traffic-sources'), tablet: __('Tablet', 'polar-bear-traffic-sources'), unknown: __('Unknown', 'polar-bear-traffic-sources') };

	var num = function (n) { return nf.format(n || 0); };
	var pct = function (a, b) { return b ? Math.round((a / b) * 1000) / 10 : 0; };

	/* ---------- Dates ---------- */
	function parse(d) { var p = d.split('-'); return new Date(Date.UTC(+p[0], +p[1] - 1, +p[2])); }
	function ymd(dt) { return dt.toISOString().slice(0, 10); }
	function addDays(d, n) { var t = parse(d); t.setUTCDate(t.getUTCDate() + n); return ymd(t); }
	function nice(d) { return dayFmt.format(parse(d)); }
	function niceYear(d) { return yearFmt.format(parse(d)); }

	var today = A.today || ymd(new Date());
	var PRESETS = [
		{ key: 'today', label: __('Today', 'polar-bear-traffic-sources'), range: function () { return [today, today]; } },
		{ key: 'yesterday', label: __('Yesterday', 'polar-bear-traffic-sources'), range: function () { var y = addDays(today, -1); return [y, y]; } },
		{ key: '7d', label: __('7 days', 'polar-bear-traffic-sources'), range: function () { return [addDays(today, -6), today]; } },
		{ key: '30d', label: __('30 days', 'polar-bear-traffic-sources'), range: function () { return [addDays(today, -29), today]; } },
		{ key: '90d', label: __('90 days', 'polar-bear-traffic-sources'), range: function () { return [addDays(today, -89), today]; } }
	];

	var state = { preset: '7d', from: null, to: null, data: null, hidden: {}, pageTab: 'all', expanded: {} };
	try {
		var saved = JSON.parse(window.localStorage.getItem('pbctst_range') || 'null');
		if (saved && saved.preset) { state.preset = saved.preset; state.from = saved.from; state.to = saved.to; }
	} catch (e) {}
	function applyPreset() {
		var p = PRESETS.filter(function (x) { return x.key === state.preset; })[0];
		if (p) { var r = p.range(); state.from = r[0]; state.to = r[1]; }
		if (!state.from || !state.to) { state.preset = '7d'; applyPreset(); }
	}
	applyPreset();

	/* ---------- Layout ---------- */
	app.innerHTML =
		'<header class="pbctst-header">' +
			'<div><h2 class="pbctst-title">' + esc(__('Traffic Sources', 'polar-bear-traffic-sources')) + '</h2><p class="pbctst-sub" id="pbctst-sub"></p></div>' +
			'<div class="pbctst-controls">' +
				'<div class="pbctst-seg" id="pbctst-seg" role="group" aria-label="' + esc(__('Date range', 'polar-bear-traffic-sources')) + '">' +
					PRESETS.map(function (p) { return '<button type="button" data-p="' + p.key + '">' + esc(p.label) + '</button>'; }).join('') +
					'<button type="button" data-p="custom">' + esc(__('Custom', 'polar-bear-traffic-sources')) + '</button>' +
				'</div>' +
				'<div class="pbctst-custom" id="pbctst-custom">' +
					'<input type="date" id="pbctst-from" max="' + esc(today) + '" aria-label="' + esc(__('From', 'polar-bear-traffic-sources')) + '"><span>–</span>' +
					'<input type="date" id="pbctst-to" max="' + esc(today) + '" aria-label="' + esc(__('To', 'polar-bear-traffic-sources')) + '">' +
				'</div>' +
				'<a class="pbctst-btn" id="pbctst-export" href="#">' + esc(__('Export CSV', 'polar-bear-traffic-sources')) + '</a>' +
				'<a class="pbctst-btn pbctst-btn-ghost" href="' + esc(A.settingsUrl || '#') + '">' + esc(__('Settings', 'polar-bear-traffic-sources')) + '</a>' +
			'</div>' +
		'</header>' +
		'<div id="pbctst-body" class="pbctst-body is-loading" aria-live="polite"></div>';

	var body = document.getElementById('pbctst-body');
	var seg = document.getElementById('pbctst-seg');
	var fromIn = document.getElementById('pbctst-from');
	var toIn = document.getElementById('pbctst-to');

	seg.addEventListener('click', function (e) {
		var b = e.target.closest('button');
		if (!b) return;
		state.preset = b.getAttribute('data-p');
		if (state.preset !== 'custom') applyPreset();
		load();
	});
	[fromIn, toIn].forEach(function (inp) {
		inp.addEventListener('change', function () {
			if (!fromIn.value || !toIn.value) return;
			state.preset = 'custom';
			state.from = fromIn.value < toIn.value ? fromIn.value : toIn.value;
			state.to = fromIn.value < toIn.value ? toIn.value : fromIn.value;
			load();
		});
	});

	function syncControls() {
		[].forEach.call(seg.children, function (b) {
			var on = b.getAttribute('data-p') === state.preset;
			b.classList.toggle('on', on);
			b.setAttribute('aria-pressed', on ? 'true' : 'false');
		});
		document.getElementById('pbctst-custom').classList.toggle('on', state.preset === 'custom');
		fromIn.value = state.from; toIn.value = state.to;
		document.getElementById('pbctst-export').href = (A.exportUrl || '#') + '&from=' + encodeURIComponent(state.from) + '&to=' + encodeURIComponent(state.to);
		var label = state.from === state.to
			/* translators: %s: date. */
			? (state.from === today ? sprintf(__('Today, %s', 'polar-bear-traffic-sources'), niceYear(state.from)) : niceYear(state.from))
			: nice(state.from) + ' – ' + niceYear(state.to);
		/* translators: %s: selected date range. */
		document.getElementById('pbctst-sub').textContent = sprintf(__('%s · compared with the previous period', 'polar-bear-traffic-sources'), label);
		try { window.localStorage.setItem('pbctst_range', JSON.stringify({ preset: state.preset, from: state.from, to: state.to })); } catch (e) {}
	}

	var reqId = 0;
	function load() {
		syncControls();
		body.classList.add('is-loading');
		var id = ++reqId;
		var url = A.statsUrl + (A.statsUrl.indexOf('?') > -1 ? '&' : '?') + 'from=' + encodeURIComponent(state.from) + '&to=' + encodeURIComponent(state.to);
		fetch(url, { headers: { 'X-WP-Nonce': A.nonce }, credentials: 'same-origin' })
			.then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
			.then(function (d) { if (id === reqId) { state.data = d; render(); } })
			.catch(function (err) {
				if (id !== reqId) return;
				body.classList.remove('is-loading');
				/* translators: %s: error message. */
				body.innerHTML = '<div class="pbctst-card pbctst-empty">' + esc(sprintf(__('Could not load stats (%s). Make sure the WordPress REST API is reachable.', 'polar-bear-traffic-sources'), err.message)) + '</div>';
			});
	}

	/* ---------- Helpers ---------- */
	function delta(cur, prev) {
		if (!prev && !cur) return '<span class="pbctst-delta flat">—</span>';
		if (!prev) return '<span class="pbctst-delta up">' + esc(__('new', 'polar-bear-traffic-sources')) + '</span>';
		var p = Math.round(((cur - prev) / prev) * 100);
		var cls = p > 0 ? 'up' : p < 0 ? 'down' : 'flat';
		return '<span class="pbctst-delta ' + cls + '">' + (p > 0 ? '+' : '') + p + '%</span>';
	}

	function xLabel(hourly) {
		return function (b) { return hourly ? b.slice(11, 13) + ':00' : nice(b); };
	}
	function tipTitle(hourly) {
		return function (b) {
			if (!hourly) return weekdayFmt.format(parse(b));
			var h = +b.slice(11, 13);
			return nice(b.slice(0, 10)) + ' · ' + String(h).padStart(2, '0') + ':00–' + String((h + 1) % 24).padStart(2, '0') + ':00';
		};
	}

	function aiColor(name, i) { return AI_COLORS[name] || FALLBACK[i % FALLBACK.length]; }
	function visits(n) {
		/* translators: %s: number of visits. */
		return sprintf(_n('%s visit', '%s visits', n, 'polar-bear-traffic-sources'), num(n));
	}

	/** Card. title/sub are plain text; inner/extra are trusted HTML built here. */
	function card(cls, title, sub, inner, extra) {
		return '<section class="pbctst-card ' + cls + '">' +
			'<div class="pbctst-card-h"><div><h3>' + esc(title) + '</h3>' + (sub ? '<p>' + esc(sub) + '</p>' : '') + '</div>' + (extra || '') + '</div>' +
			inner + '</section>';
	}

	/** Ranked list with soft share bars. rows: [{name, value, color?, meta?}] — all plain text. */
	function list(key, rows, total, opts) {
		opts = opts || {};
		if (!rows.length) return '<div class="pbctst-none">' + esc(opts.empty || __('No data for this period', 'polar-bear-traffic-sources')) + '</div>';
		var limit = state.expanded[key] ? rows.length : (opts.limit || 7);
		var max = rows.reduce(function (m, r) { return Math.max(m, r.value); }, 0) || 1;
		var html = '<ul class="pbctst-list">';
		rows.slice(0, limit).forEach(function (r) {
			var color = r.color || opts.color || '#7c5cff';
			var share = total ? pct(r.value, total) : null;
			html += '<li style="--w:' + ((r.value / max) * 100).toFixed(1) + '%;--c:' + color + '">' +
				'<span class="pbctst-li-name">' + (opts.dots !== false ? '<i></i>' : '') +
				(opts.mono ? '<code>' + esc(r.name) + '</code>' : esc(r.name)) +
				(r.meta ? '<small>' + esc(r.meta) + '</small>' : '') + '</span>' +
				'<span class="pbctst-li-val"><b>' + num(r.value) + '</b>' + (share !== null ? '<em>' + share + '%</em>' : '') + '</span></li>';
		});
		html += '</ul>';
		if (rows.length > (opts.limit || 7)) {
			/* translators: %s: number of rows. */
			html += '<button type="button" class="pbctst-more" data-more="' + esc(key) + '">' + esc(state.expanded[key] ? __('Show less', 'polar-bear-traffic-sources') : sprintf(__('Show all %s', 'polar-bear-traffic-sources'), rows.length)) + '</button>';
		}
		return html;
	}

	function sourceRows(ch, colorFn) {
		var src = (state.data.sources || {})[ch] || [];
		return src.map(function (s, i) { return { name: s.name, value: s.sessions, color: colorFn ? colorFn(s.name, i) : COLORS[ch] }; });
	}

	function chTotal(ch) {
		var c = state.data.channels.filter(function (x) { return x.key === ch; })[0];
		return c ? c.sessions : 0;
	}

	/* ---------- Render ---------- */
	var charts = {};

	function render() {
		var d = state.data, t = d.totals, p = d.previous, hourly = d.range.hourly;
		body.classList.remove('is-loading');
		var chans = A.channels || {};
		var total = t.sessions;

		var kpis = [
			{ key: 'visitors', label: __('Visitors', 'polar-bear-traffic-sources'), hint: __('Unique per day', 'polar-bear-traffic-sources'), color: '#2f80ed' },
			{ key: 'sessions', label: __('Visits', 'polar-bear-traffic-sources'), hint: __('Sessions', 'polar-bear-traffic-sources'), color: '#12b5a5' },
			/* translators: %s: average pageviews per visit. */
			{ key: 'pageviews', label: __('Pageviews', 'polar-bear-traffic-sources'), hint: sprintf(__('%s per visit', 'polar-bear-traffic-sources'), t.sessions ? (t.pageviews / t.sessions).toFixed(1) : '0'), color: '#f5a524' },
			/* translators: %s: percentage. */
			{ key: 'ai', label: __('From AI', 'polar-bear-traffic-sources'), hint: sprintf(__('%s%% of visits', 'polar-bear-traffic-sources'), pct(t.ai, t.sessions)), color: '#7c5cff' }
		];

		var html = '<div class="pbctst-kpis">' + kpis.map(function (k) {
			return '<div class="pbctst-card pbctst-kpi">' +
				'<div class="pbctst-kpi-top"><span>' + esc(k.label) + '</span>' + delta(t[k.key], p[k.key]) + '</div>' +
				'<div class="pbctst-kpi-num">' + num(t[k.key]) + '</div>' +
				'<div class="pbctst-kpi-foot"><small>' + esc(k.hint) + '</small><div class="pbctst-spark" data-spark="' + k.key + '" data-color="' + k.color + '"></div></div>' +
				'</div>';
		}).join('') + '</div>';

		// Main chart with toggleable legend.
		var legend = '<div class="pbctst-legend" id="pbctst-legend">' + d.channels.map(function (c) {
			return '<button type="button" data-ch="' + esc(c.key) + '" aria-pressed="' + (state.hidden[c.key] ? 'false' : 'true') + '" class="' + (state.hidden[c.key] ? 'off' : '') + '" style="--c:' + (COLORS[c.key] || '#8796ab') + '">' +
				'<i></i>' + esc(chans[c.key] || c.label) + '<b>' + num(c.sessions) + '</b></button>';
		}).join('') + '</div>';
		html += card('pbctst-span-12', __('Visits by channel', 'polar-bear-traffic-sources'), hourly ? __('Hourly', 'polar-bear-traffic-sources') : __('Daily', 'polar-bear-traffic-sources'), legend + '<div id="pbctst-main-chart"></div>');

		// Channels / AI / Search.
		var chRows = d.channels.filter(function (c) { return c.sessions > 0; })
			.sort(function (a, b) { return b.sessions - a.sessions; })
			.map(function (c) { return { name: chans[c.key] || c.label, value: c.sessions, color: COLORS[c.key] }; });
		html += '<div class="pbctst-grid3">';
		html += card('', __('Channels', 'polar-bear-traffic-sources'), visits(total), list('channels', chRows, total, { limit: 8, empty: __('No visits recorded yet', 'polar-bear-traffic-sources') }));
		/* translators: %s: number of visits. */
		html += card('pbctst-accent-ai', __('AI assistants', 'polar-bear-traffic-sources'), sprintf(__('%s from AI', 'polar-bear-traffic-sources'), visits(chTotal('ai'))), list('ai', sourceRows('ai', aiColor), chTotal('ai'), { empty: __('No AI referrals in this period', 'polar-bear-traffic-sources') }));
		html += card('', __('Search engines', 'polar-bear-traffic-sources'), visits(chTotal('search')), list('search', sourceRows('search'), chTotal('search')));
		html += '</div>';

		// AI trend + social.
		html += '<div class="pbctst-grid-8-4">';
		html += card('', __('AI referrals over time', 'polar-bear-traffic-sources'), __('Top assistants', 'polar-bear-traffic-sources'), '<div id="pbctst-ai-chart"></div>');
		html += card('', __('Social & messengers', 'polar-bear-traffic-sources'), visits(chTotal('social')), list('social', sourceRows('social'), chTotal('social')));
		html += '</div>';

		// Landing pages + referrals.
		var tabs = ['all'].concat(d.channels.filter(function (c) { return c.sessions > 0 && d.pages[c.key]; }).map(function (c) { return c.key; }));
		if (tabs.indexOf(state.pageTab) < 0) state.pageTab = 'all';
		var tabHtml = '<div class="pbctst-tabs" id="pbctst-page-tabs">' + tabs.map(function (k) {
			return '<button type="button" data-tab="' + esc(k) + '" class="' + (k === state.pageTab ? 'on' : '') + '">' + esc(k === 'all' ? __('All', 'polar-bear-traffic-sources') : (chans[k] || k)) + '</button>';
		}).join('') + '</div>';
		var pageRows = (d.pages[state.pageTab] || []).map(function (r) { return { name: r.path, value: r.sessions, color: state.pageTab === 'all' ? '#2f80ed' : COLORS[state.pageTab] }; });
		html += '<div class="pbctst-grid-8-4">';
		html += card('', __('Landing pages', 'polar-bear-traffic-sources'), __('Where visitors enter your site', 'polar-bear-traffic-sources'), list('pages-' + state.pageTab, pageRows, 0, { mono: true, dots: false, limit: 10 }), tabHtml);
		html += card('', __('Referring sites', 'polar-bear-traffic-sources'), visits(chTotal('referral')), list('referral', sourceRows('referral'), chTotal('referral'), { mono: true }));
		html += '</div>';

		// Campaigns / paid & email / devices.
		var campRows = (d.campaigns || []).map(function (c) { return { name: c.name, value: c.sessions, color: COLORS.campaign, meta: [c.source, c.medium].filter(Boolean).join(' / ') }; });
		var devRows = (d.devices || []).map(function (r) { return { name: DEVICES[r.name] || r.name, value: r.sessions, color: { desktop: '#2f80ed', mobile: '#7c5cff', tablet: '#12b5a5' }[r.name] || '#c5ccd6' }; });
		var paidEmail = sourceRows('paid').concat(sourceRows('email'));
		html += '<div class="pbctst-grid3">';
		html += card('', __('Campaigns', 'polar-bear-traffic-sources'), __('Links tagged with utm_campaign', 'polar-bear-traffic-sources'), list('campaigns', campRows, 0, { empty: __('No tagged campaigns yet', 'polar-bear-traffic-sources') }));
		html += card('', __('Paid & email', 'polar-bear-traffic-sources'), visits(chTotal('paid') + chTotal('email')), list('paidemail', paidEmail, 0, { empty: __('No paid or email visits', 'polar-bear-traffic-sources') }));
		html += card('', __('Devices', 'polar-bear-traffic-sources'), '', list('devices', devRows, total));
		html += '</div>';

		// AI crawlers.
		var cr = d.crawlers, crTotal = cr.bots.reduce(function (s, b) { return s + (b.kind !== 'engine' ? b.hits : 0); }, 0);
		var botRows = cr.bots.map(function (b) {
			/* translators: %s: number of pages. */
			var pages = sprintf(_n('%s page', '%s pages', b.pages, 'polar-bear-traffic-sources'), num(b.pages));
			return { name: b.bot, value: b.hits, color: KIND[b.kind] ? KIND[b.kind].color : '#c5ccd6', meta: b.operator + ' · ' + (KIND[b.kind] ? KIND[b.kind].label : b.kind) + ' · ' + pages };
		});
		var crPages = cr.pages.map(function (r) {
			/* translators: %s: number of bots. */
			return { name: r.path, value: r.hits, color: '#7c5cff', meta: sprintf(_n('%s bot', '%s bots', r.bots, 'polar-bear-traffic-sources'), num(r.bots)) };
		});
		var kindLegend = '<div class="pbctst-kinds">' + Object.keys(KIND).map(function (k) {
			return '<span title="' + esc(KIND[k].hint) + '" style="--c:' + KIND[k].color + '"><i></i>' + esc(KIND[k].label) + '</span>';
		}).join('') + '</div>';

		/* translators: %s: number of requests. */
		var crSub = sprintf(_n('Bots reading your content · %s AI request', 'Bots reading your content · %s AI requests', crTotal, 'polar-bear-traffic-sources'), num(crTotal));
		html += '<h3 class="pbctst-section">' + esc(__('AI crawlers', 'polar-bear-traffic-sources')) + ' <span>' + esc(crSub) + '</span></h3>';
		html += '<div class="pbctst-grid-8-4">';
		html += card('', __('Crawler activity', 'polar-bear-traffic-sources'), __('Requests per day', 'polar-bear-traffic-sources'), kindLegend + (cr.days.length > 1 ? '<div id="pbctst-crawl-chart"></div>' : '<div class="pbctst-none">' + esc(__('Choose a range longer than one day to see the trend.', 'polar-bear-traffic-sources')) + '</div>'));
		html += card('', __('Crawlers', 'polar-bear-traffic-sources'), __('Requests by bot', 'polar-bear-traffic-sources'), list('bots', botRows, 0, { empty: __('No crawler visits recorded. If your site is fully cached at a CDN, crawler requests may never reach WordPress.', 'polar-bear-traffic-sources') }));
		html += '</div>';
		html += card('pbctst-span-12', __('Most-read pages by AI', 'polar-bear-traffic-sources'), __('Excluding Googlebot and Bingbot', 'polar-bear-traffic-sources'), list('crpages', crPages, 0, { mono: true, dots: false, limit: 10, empty: __('No AI crawler activity yet', 'polar-bear-traffic-sources') }));

		html += '<div id="pbctst-addons"></div>';
		body.innerHTML = html;

		// Charts.
		[].forEach.call(body.querySelectorAll('[data-spark]'), function (n) {
			C.sparkline(n, d.series[n.getAttribute('data-spark')], n.getAttribute('data-color'));
		});

		var labels = d.range.buckets;
		charts.main = new C.LineChart(document.getElementById('pbctst-main-chart'), {
			labels: labels, height: 280, area: true, ariaLabel: __('Visits by channel', 'polar-bear-traffic-sources'),
			series: mainSeries(), xLabel: xLabel(hourly), tipTitle: tipTitle(hourly), valueFmt: num
		});

		var aiNames = Object.keys(d.series.ai_sources || {});
		var aiEl = document.getElementById('pbctst-ai-chart');
		if (aiNames.length) {
			new C.LineChart(aiEl, {
				labels: labels, height: 240, area: aiNames.length <= 2, ariaLabel: __('AI referrals over time', 'polar-bear-traffic-sources'),
				series: aiNames.map(function (n, i) { return { name: n, color: aiColor(n, i), values: d.series.ai_sources[n] }; }),
				xLabel: xLabel(hourly), tipTitle: tipTitle(hourly), valueFmt: num
			});
		} else {
			aiEl.innerHTML = '<div class="pbctst-none pbctst-none-tall">' + esc(__('No visits from AI assistants in this period yet.', 'polar-bear-traffic-sources')) + '</div>';
		}

		var crEl = document.getElementById('pbctst-crawl-chart');
		if (crEl) {
			new C.LineChart(crEl, {
				labels: cr.days, height: 220, area: false, ariaLabel: __('Crawler activity', 'polar-bear-traffic-sources'),
				series: Object.keys(KIND).map(function (k) { return { name: KIND[k].label, color: KIND[k].color, values: cr.series[k] || [] }; })
					.filter(function (s) { return s.values.some(function (v) { return v > 0; }); }),
				xLabel: xLabel(false), tipTitle: tipTitle(false), valueFmt: num
			});
		}

		// Add-ons can render extra cards into #pbctst-addons using the report data.
		try { document.dispatchEvent(new CustomEvent('pbctst:rendered', { detail: { data: d, container: document.getElementById('pbctst-addons'), charts: C } })); } catch (e) {}
	}

	function mainSeries() {
		var d = state.data;
		return d.channels.filter(function (c) { return c.sessions > 0 || d.channels.every(function (x) { return !x.sessions; }); })
			.map(function (c) {
				return { name: (A.channels || {})[c.key] || c.label, color: COLORS[c.key] || '#8796ab', values: d.series.channels[c.key], hidden: !!state.hidden[c.key] };
			});
	}

	body.addEventListener('click', function (e) {
		var leg = e.target.closest('#pbctst-legend button');
		if (leg) {
			var k = leg.getAttribute('data-ch');
			state.hidden[k] = !state.hidden[k];
			leg.classList.toggle('off', state.hidden[k]);
			leg.setAttribute('aria-pressed', state.hidden[k] ? 'false' : 'true');
			charts.main.update({ series: mainSeries() });
			return;
		}
		var tab = e.target.closest('#pbctst-page-tabs button');
		if (tab) { state.pageTab = tab.getAttribute('data-tab'); render(); return; }
		var more = e.target.closest('[data-more]');
		if (more) { var m = more.getAttribute('data-more'); state.expanded[m] = !state.expanded[m]; render(); }
	});

	load();
})();
