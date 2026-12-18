/*! Polar Bear Traffic Sources — tiny dependency-free SVG charts with smooth monotone curves. */
(function (global) {
	'use strict';

	var NS = 'http://www.w3.org/2000/svg';
	var uid = 0;

	function el(name, attrs, parent) {
		var n = document.createElementNS(NS, name);
		for (var k in attrs) if (attrs[k] !== undefined) n.setAttribute(k, attrs[k]);
		if (parent) parent.appendChild(n);
		return n;
	}

	/** Smooth curve through points that never overshoots (monotone cubic, Fritsch–Carlson). */
	function curve(pts) {
		var n = pts.length;
		if (!n) return '';
		if (n === 1) return 'M' + pts[0][0] + ',' + pts[0][1];
		var dx = [], m = [], t = [], i;
		for (i = 0; i < n - 1; i++) {
			dx[i] = pts[i + 1][0] - pts[i][0];
			m[i] = dx[i] ? (pts[i + 1][1] - pts[i][1]) / dx[i] : 0;
		}
		t[0] = m[0];
		t[n - 1] = m[n - 2];
		for (i = 1; i < n - 1; i++) t[i] = m[i - 1] * m[i] <= 0 ? 0 : (m[i - 1] + m[i]) / 2;
		for (i = 0; i < n - 1; i++) {
			if (m[i] === 0) { t[i] = 0; t[i + 1] = 0; continue; }
			var a = t[i] / m[i], b = t[i + 1] / m[i], s = a * a + b * b;
			if (s > 9) { var k = 3 / Math.sqrt(s); t[i] = k * a * m[i]; t[i + 1] = k * b * m[i]; }
		}
		var d = 'M' + pts[0][0].toFixed(2) + ',' + pts[0][1].toFixed(2);
		for (i = 0; i < n - 1; i++) {
			var h = dx[i] / 3;
			d += 'C' + (pts[i][0] + h).toFixed(2) + ',' + (pts[i][1] + t[i] * h).toFixed(2) +
				' ' + (pts[i + 1][0] - h).toFixed(2) + ',' + (pts[i + 1][1] - t[i + 1] * h).toFixed(2) +
				' ' + pts[i + 1][0].toFixed(2) + ',' + pts[i + 1][1].toFixed(2);
		}
		return d;
	}

	function esc(s) {
		return String(s).replace(/[&<>"']/g, function (ch) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]; });
	}

	function niceMax(v) {
		if (v <= 0) return 4;
		var exp = Math.pow(10, Math.floor(Math.log10(v)));
		var f = v / exp;
		var nice = f <= 1 ? 1 : f <= 2 ? 2 : f <= 2.5 ? 2.5 : f <= 4 ? 4 : f <= 5 ? 5 : f <= 8 ? 8 : 10;
		var out = nice * exp;
		return out < 4 ? 4 : Math.ceil(out);
	}

	function fmt(n) {
		if (n >= 10000) return (n / 1000).toFixed(n >= 100000 ? 0 : 1).replace(/\.0$/, '') + 'k';
		return String(Math.round(n));
	}

	/**
	 * Line / area chart.
	 * opts: { labels: [], series: [{ name, color, values: [], hidden }], height, area, xLabel(fn), tipTitle(fn), valueFmt(fn), stacked:false }
	 */
	function LineChart(container, opts) {
		this.c = container;
		this.o = opts;
		this.id = 'tstc' + (++uid);
		this.animated = false;
		container.classList.add('pbctst-chart');
		container.style.height = (opts.height || 260) + 'px';
		var self = this;
		this.draw();
		if (global.ResizeObserver) {
			var w = container.clientWidth;
			this.ro = new ResizeObserver(function () {
				if (Math.abs(container.clientWidth - w) > 1) { w = container.clientWidth; self.draw(); }
			});
			this.ro.observe(container);
		}
	}

	LineChart.prototype.update = function (opts) {
		for (var k in opts) this.o[k] = opts[k];
		this.draw();
	};

	LineChart.prototype.draw = function () {
		var o = this.o, c = this.c, self = this;
		var W = c.clientWidth || 600, H = o.height || 260;
		var pad = { l: 40, r: 14, t: 14, b: 28 };
		var iw = Math.max(10, W - pad.l - pad.r), ih = H - pad.t - pad.b;
		var labels = o.labels || [], n = labels.length;
		var series = (o.series || []).filter(function (s) { return !s.hidden; });
		var valueFmt = o.valueFmt || function (v) { return v.toLocaleString('en-US'); };

		var max = 0;
		series.forEach(function (s) { s.values.forEach(function (v) { if (v > max) max = v; }); });
		var yMax = niceMax(max);

		var x = function (i) { return pad.l + (n <= 1 ? iw / 2 : (i * iw) / (n - 1)); };
		var y = function (v) { return pad.t + ih - (v / yMax) * ih; };

		c.innerHTML = '';
		var svg = el('svg', { width: W, height: H, viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': o.ariaLabel || 'Chart' }, c);
		var defs = el('defs', {}, svg);

		// Grid: 3 soft horizontal lines + labels.
		var g = el('g', { class: 'pbctst-grid' }, svg);
		[0, 0.5, 1].forEach(function (f) {
			var yy = Math.round(y(yMax * f)) + 0.5;
			el('line', { x1: pad.l, x2: W - pad.r, y1: yy, y2: yy, class: f === 0 ? 'base' : '' }, g);
			var t = el('text', { x: pad.l - 10, y: yy + 4, 'text-anchor': 'end' }, g);
			t.textContent = fmt(yMax * f);
		});

		// X labels: about one every 90px.
		var every = Math.max(1, Math.ceil(n / Math.max(2, Math.floor(iw / 90))));
		var xl = el('g', { class: 'pbctst-xlabels' }, svg);
		for (var i = 0; i < n; i += every) {
			var anchor = i === 0 && n > 1 ? 'start' : 'middle';
			var tx = el('text', { x: x(i), y: H - 8, 'text-anchor': anchor }, xl);
			tx.textContent = o.xLabel ? o.xLabel(labels[i], i) : labels[i];
		}

		// Clip used for the draw-in animation.
		var clip = el('clipPath', { id: this.id + 'clip' }, defs);
		var clipRect = el('rect', { x: 0, y: 0, width: this.animated ? W : 0, height: H }, clip);
		var plot = el('g', { 'clip-path': 'url(#' + this.id + 'clip)' }, svg);

		var areaOn = o.area !== undefined ? o.area : series.length <= 2;
		series.forEach(function (s, si) {
			var pts = s.values.map(function (v, i) { return [x(i), y(v)]; });
			var d = curve(pts);
			if (areaOn && pts.length > 1) {
				var gid = self.id + 'g' + si;
				var lg = el('linearGradient', { id: gid, x1: 0, y1: 0, x2: 0, y2: 1 }, defs);
				el('stop', { offset: '0%', 'stop-color': s.color, 'stop-opacity': series.length > 1 ? 0.12 : 0.22 }, lg);
				el('stop', { offset: '100%', 'stop-color': s.color, 'stop-opacity': 0 }, lg);
				el('path', { d: d + 'L' + pts[pts.length - 1][0] + ',' + (pad.t + ih) + 'L' + pts[0][0] + ',' + (pad.t + ih) + 'Z', fill: 'url(#' + gid + ')', stroke: 'none' }, plot);
			}
			el('path', { d: d, fill: 'none', stroke: s.color, 'stroke-width': s.width || 2.25, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', class: 'pbctst-line' }, plot);
			if (pts.length === 1) el('circle', { cx: pts[0][0], cy: pts[0][1], r: 3.5, fill: s.color }, plot);
		});

		if (!this.animated) {
			this.animated = true;
			var start = null, dur = 700;
			var step = function (ts) {
				if (!start) start = ts;
				var p = Math.min(1, (ts - start) / dur);
				var e = 1 - Math.pow(1 - p, 3);
				clipRect.setAttribute('width', W * e);
				if (p < 1) requestAnimationFrame(step);
			};
			requestAnimationFrame(step);
		}

		// Hover crosshair + tooltip.
		var hover = el('g', { class: 'pbctst-hover', style: 'opacity:0' }, svg);
		var vline = el('line', { y1: pad.t, y2: pad.t + ih, class: 'pbctst-vline' }, hover);
		var dots = series.map(function (s) { return el('circle', { r: 4, fill: '#fff', stroke: s.color, 'stroke-width': 2 }, hover); });
		var tip = document.createElement('div');
		tip.className = 'pbctst-tip';
		c.appendChild(tip);

		var overlay = el('rect', { x: pad.l - 6, y: 0, width: iw + 12, height: H, fill: 'transparent' }, svg);
		var show = function (evt) {
			if (!n) return;
			var r = svg.getBoundingClientRect();
			var px = (evt.touches ? evt.touches[0].clientX : evt.clientX) - r.left;
			var i = n <= 1 ? 0 : Math.round(((px - pad.l) / iw) * (n - 1));
			i = Math.max(0, Math.min(n - 1, i));
			var xx = x(i);
			vline.setAttribute('x1', xx); vline.setAttribute('x2', xx);
			series.forEach(function (s, si) { dots[si].setAttribute('cx', xx); dots[si].setAttribute('cy', y(s.values[i] || 0)); });
			hover.style.opacity = 1;

			var rows = series.map(function (s) { return { s: s, v: s.values[i] || 0 }; });
			if (rows.length > 1) rows.sort(function (a, b) { return b.v - a.v; });
			var html = '<div class="pbctst-tip-t">' + (o.tipTitle ? o.tipTitle(labels[i], i) : labels[i]) + '</div>';
			rows.forEach(function (r) {
				html += '<div class="pbctst-tip-r"><i style="background:' + r.s.color + '"></i><span>' + esc(r.s.name) + '</span><b>' + valueFmt(r.v) + '</b></div>';
			});
			tip.innerHTML = html;
			tip.style.opacity = 1;
			var tw = tip.offsetWidth, left = xx + 14;
			if (left + tw > W) left = xx - tw - 14;
			tip.style.transform = 'translate(' + Math.max(0, left) + 'px,' + pad.t + 'px)';
		};
		var hide = function () { hover.style.opacity = 0; tip.style.opacity = 0; };
		overlay.addEventListener('mousemove', show);
		overlay.addEventListener('touchstart', show, { passive: true });
		overlay.addEventListener('touchmove', show, { passive: true });
		overlay.addEventListener('mouseleave', hide);
		overlay.addEventListener('touchend', hide);
	};

	/** Minimal sparkline (no axes). */
	function sparkline(container, values, color) {
		var W = container.clientWidth || 120, H = container.clientHeight || 36, n = values.length;
		var max = Math.max.apply(null, values.concat([1]));
		var pts = values.map(function (v, i) { return [n <= 1 ? W / 2 : 2 + (i * (W - 4)) / (n - 1), H - 3 - (v / max) * (H - 8)]; });
		var id = 'tsts' + (++uid);
		container.innerHTML = '';
		var svg = el('svg', { width: W, height: H, viewBox: '0 0 ' + W + ' ' + H, 'aria-hidden': 'true' }, container);
		var lg = el('linearGradient', { id: id, x1: 0, y1: 0, x2: 0, y2: 1 }, el('defs', {}, svg));
		el('stop', { offset: '0%', 'stop-color': color, 'stop-opacity': 0.2 }, lg);
		el('stop', { offset: '100%', 'stop-color': color, 'stop-opacity': 0 }, lg);
		var d = curve(pts);
		if (n > 1) el('path', { d: d + 'L' + pts[n - 1][0] + ',' + H + 'L' + pts[0][0] + ',' + H + 'Z', fill: 'url(#' + id + ')' }, svg);
		el('path', { d: d, fill: 'none', stroke: color, 'stroke-width': 1.75, 'stroke-linecap': 'round', 'stroke-linejoin': 'round' }, svg);
	}

	global.PBCTSTCharts = { LineChart: LineChart, sparkline: sparkline, curve: curve, esc: esc };
})(window);
