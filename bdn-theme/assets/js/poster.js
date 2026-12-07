/* BDN Theme — पोस्टर स्टुडियो (canvas) */
(function () {
	'use strict';
	var P = window.BDN_POSTER;
	if (!P) { return; }
	var d = document, $ = function (s) { return d.querySelector(s); };
	var cv = $('[data-p-canvas]'), ctx = cv.getContext('2d');
	var sel = $('[data-p-post]'), tIn = $('[data-p-title]'), fIn = $('[data-p-foot]'), col = $('[data-p-color]'), logoOn = $('[data-p-logo]'), msg = $('[data-p-msg]');
	var state = { design: 'classic', size: '1080x1080', post: null }, imgCache = {}, logoImg = null;
	var F = '"' + (P.font || 'Mukta') + '", "Noto Sans Devanagari", sans-serif';
	var ND = '०१२३४५६७८९';

	P.posts.forEach(function (p) {
		var o = d.createElement('option');
		o.value = p.id; o.textContent = (p.breaking ? '🔥 ' : '') + p.title;
		sel.appendChild(o);
	});
	col.value = P.brand || '#e5352b';
	fIn.value = P.domain || '';
	function current() { return P.posts.filter(function (p) { return String(p.id) === String(sel.value); })[0]; }
	function pick() {
		state.post = current();
		if (!state.post) { return; }
		tIn.value = state.post.title;
		if (state.post.breaking && state.design === 'classic') { setOpt('[data-p-design]', 'breaking'); }
		draw();
	}
	if (+P.sel) { sel.value = String(P.sel); }

	function load(src) {
		if (!src) { return Promise.resolve(null); }
		if (imgCache[src]) { return imgCache[src]; }
		imgCache[src] = new Promise(function (res) {
			var i = new Image();
			i.crossOrigin = 'anonymous';
			i.onload = function () { res(i); };
			i.onerror = function () { res(null); };
			i.src = src;
		});
		return imgCache[src];
	}
	function cover(img, x, y, w, h) {
		if (!img) { ctx.fillStyle = '#1b1f27'; ctx.fillRect(x, y, w, h); return; }
		var s = Math.max(w / img.width, h / img.height), sw = w / s, sh = h / s;
		ctx.drawImage(img, (img.width - sw) / 2, (img.height - sh) / 2, sw, sh, x, y, w, h);
	}
	function wrap(text, x, y, maxW, lh, maxLines, align) {
		var words = text.split(/\s+/), lines = [], line = '';
		words.forEach(function (wd) {
			var t = line ? line + ' ' + wd : wd;
			if (ctx.measureText(t).width > maxW && line) { lines.push(line); line = wd; } else { line = t; }
		});
		if (line) { lines.push(line); }
		if (lines.length > maxLines) { lines = lines.slice(0, maxLines); lines[maxLines - 1] = lines[maxLines - 1].replace(/\s*\S*$/, '') + '…'; }
		ctx.textAlign = align || 'left';
		lines.forEach(function (l, i) { ctx.fillText(l, x, y + i * lh); });
		return lines.length * lh;
	}
	function fitTitle(text, maxW, maxH, maxSize, minSize, weight) {
		for (var s = maxSize; s >= minSize; s -= 4) {
			ctx.font = weight + ' ' + s + 'px ' + F;
			var words = text.split(/\s+/), lines = 1, line = '';
			words.forEach(function (wd) { var t = line ? line + ' ' + wd : wd; if (ctx.measureText(t).width > maxW && line) { lines++; line = wd; } else { line = t; } });
			if (lines * s * 1.3 <= maxH) { return s; }
		}
		return minSize;
	}
	function rr(x, y, w, h, r) { ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r); ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); }
	function pill(text, x, y, bg, fg, size) {
		ctx.font = '700 ' + size + 'px ' + F;
		var w = ctx.measureText(text).width + size * 1.2, h = size * 1.7;
		ctx.fillStyle = bg; rr(x, y, w, h, h / 2); ctx.fill();
		ctx.fillStyle = fg; ctx.textAlign = 'left'; ctx.textBaseline = 'middle'; ctx.fillText(text, x + size * 0.6, y + h / 2 + 1); ctx.textBaseline = 'alphabetic';
		return w;
	}
	function drawLogo(x, y, h, light) {
		if (!logoOn.checked) { return; }
		if (logoImg) {
			var w = logoImg.width * h / logoImg.height;
			if (w > h * 5) { w = h * 5; }
			if (light) { ctx.fillStyle = 'rgba(255,255,255,.95)'; rr(x - 14, y - 10, w + 28, h + 20, 12); ctx.fill(); }
			ctx.drawImage(logoImg, x, y, w, h);
		} else {
			ctx.font = '800 ' + Math.round(h * 0.8) + 'px ' + F;
			ctx.fillStyle = light ? '#fff' : '#111';
			ctx.textAlign = 'left';
			ctx.fillText(P.site, x, y + h * 0.8);
		}
	}

	function draw() {
		var p = state.post;
		if (!p) { return; }
		var sz = state.size.split('x'), W = +sz[0], H = +sz[1], brand = col.value, title = tIn.value.trim(), foot = fIn.value.trim();
		cv.width = W; cv.height = H;
		var unit = Math.min(W, H) / 1080, M = Math.round(60 * unit), wide = W / H > 1.5;
		Promise.all([load(p.img), load(P.logo)]).then(function (r) {
			var img = r[0]; logoImg = r[1];
			ctx.clearRect(0, 0, W, H);
			if (state.design === 'classic') {
				var ih = wide ? H : Math.round(H * 0.56);
				if (wide) { cover(img, 0, 0, Math.round(W * 0.5), H); ctx.fillStyle = '#fff'; ctx.fillRect(W * 0.5, 0, W * 0.5, H); } else { cover(img, 0, 0, W, ih); ctx.fillStyle = '#fff'; ctx.fillRect(0, ih, W, H - ih); }
				var tx = wide ? W * 0.5 + M : M, tw = wide ? W * 0.5 - M * 2 : W - M * 2, ty = wide ? M + 40 * unit : ih + M * 0.9;
				ctx.fillStyle = brand; ctx.fillRect(wide ? W * 0.5 : 0, wide ? 0 : ih - 10 * unit, wide ? 10 * unit : W, wide ? H : 10 * unit);
				if (p.cat) { pill(p.cat, tx, ty - 10 * unit, brand, '#fff', Math.round(26 * unit)); ty += 70 * unit; }
				var avail = H - ty - M - 90 * unit, s = fitTitle(title, tw, avail, Math.round(76 * unit), Math.round(34 * unit), 800);
				ctx.fillStyle = '#0c0e13'; ctx.font = '800 ' + s + 'px ' + F;
				wrap(title, tx, ty + s, tw, s * 1.3, 8);
				ctx.fillStyle = '#5b6170'; ctx.font = '500 ' + Math.round(26 * unit) + 'px ' + F; ctx.textAlign = 'left';
				ctx.fillText(p.date + (foot ? '  ·  ' + foot : ''), tx, H - M);
				drawLogo(wide ? tx : W - M - 260 * unit, wide ? H - M - 120 * unit : M, Math.round(56 * unit), true);
			} else if (state.design === 'bold' || state.design === 'breaking') {
				cover(img, 0, 0, W, H);
				var g = ctx.createLinearGradient(0, H * 0.25, 0, H);
				g.addColorStop(0, 'rgba(0,0,0,0)'); g.addColorStop(0.55, 'rgba(0,0,0,.72)'); g.addColorStop(1, 'rgba(0,0,0,.94)');
				ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
				var by = H - M - 60 * unit;
				var s2 = fitTitle(title, W - M * 2, H * (wide ? 0.5 : 0.36), Math.round(84 * unit), Math.round(36 * unit), 800);
				ctx.font = '800 ' + s2 + 'px ' + F;
				var words = title.split(/\s+/), lines = 1, line = '';
				words.forEach(function (wd) { var t = line ? line + ' ' + wd : wd; if (ctx.measureText(t).width > W - M * 2 && line) { lines++; line = wd; } else { line = t; } });
				var th = Math.min(lines, 6) * s2 * 1.3, ty2 = by - th;
				if (state.design === 'breaking') {
					ctx.fillStyle = brand; ctx.fillRect(0, ty2 - 120 * unit, W, 86 * unit);
					ctx.fillStyle = '#fff'; ctx.font = '800 ' + Math.round(46 * unit) + 'px ' + F; ctx.textAlign = 'left';
					ctx.fillText('ब्रेकिङ न्युज', M, ty2 - 60 * unit);
					ctx.font = '600 ' + Math.round(24 * unit) + 'px ' + F; ctx.textAlign = 'right'; ctx.fillText(p.date, W - M, ty2 - 64 * unit);
				} else if (p.cat) { pill(p.cat, M, ty2 - 90 * unit, brand, '#fff', Math.round(28 * unit)); }
				ctx.fillStyle = '#fff'; ctx.font = '800 ' + s2 + 'px ' + F;
				wrap(title, M, ty2 + s2, W - M * 2, s2 * 1.3, 6);
				ctx.fillStyle = 'rgba(255,255,255,.8)'; ctx.font = '500 ' + Math.round(26 * unit) + 'px ' + F; ctx.textAlign = 'left';
				ctx.fillText(state.design === 'breaking' ? (foot || P.domain) : p.date + (foot ? '  ·  ' + foot : ''), M, H - M + 6 * unit);
				ctx.fillStyle = brand; ctx.fillRect(0, H - 12 * unit, W, 12 * unit);
				drawLogo(M, M, Math.round(58 * unit), true);
			} else {
				ctx.fillStyle = brand; ctx.fillRect(0, 0, W, H);
				var pat = ctx.createRadialGradient(W * 0.85, H * 0.1, 10, W * 0.85, H * 0.1, W * 0.9);
				pat.addColorStop(0, 'rgba(255,255,255,.18)'); pat.addColorStop(1, 'rgba(255,255,255,0)');
				ctx.fillStyle = pat; ctx.fillRect(0, 0, W, H);
				ctx.fillStyle = 'rgba(255,255,255,.22)'; ctx.font = '800 ' + Math.round(360 * unit) + 'px Georgia, serif'; ctx.textAlign = 'left'; ctx.fillText('“', M - 10 * unit, M + 260 * unit);
				var qt = p.excerpt && title === p.title ? p.excerpt : title;
				var s3 = fitTitle(qt, W - M * 2, H * 0.52, Math.round(64 * unit), Math.round(30 * unit), 700);
				ctx.fillStyle = '#fff'; ctx.font = '700 ' + s3 + 'px ' + F;
				var qh = wrap(qt, M, H * 0.3 + s3, W - M * 2, s3 * 1.35, 9);
				ctx.fillStyle = 'rgba(255,255,255,.85)'; ctx.font = '600 ' + Math.round(28 * unit) + 'px ' + F;
				wrap('— ' + p.title, M, H * 0.3 + qh + 70 * unit, W - M * 2, 38 * unit, 2);
				if (img && !wide) { ctx.save(); rr(W - M - 220 * unit, H - M - 220 * unit, 220 * unit, 220 * unit, 24 * unit); ctx.clip(); cover(img, W - M - 220 * unit, H - M - 220 * unit, 220 * unit, 220 * unit); ctx.restore(); }
				ctx.fillStyle = '#fff'; ctx.font = '500 ' + Math.round(24 * unit) + 'px ' + F; ctx.textAlign = 'left'; ctx.fillText(p.date + (foot ? '  ·  ' + foot : ''), M, H - M);
				drawLogo(M, M, Math.round(52 * unit), true);
			}
		});
	}

	function setOpt(group, v) {
		Array.prototype.forEach.call(d.querySelectorAll(group + ' button'), function (b) { b.classList.toggle('is-on', b.getAttribute('data-v') === v); });
		if (group === '[data-p-design]') { state.design = v; } else { state.size = v; }
	}
	['[data-p-design]', '[data-p-size]'].forEach(function (g) {
		d.querySelector(g).addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) { return; } setOpt(g, b.getAttribute('data-v')); draw(); });
	});
	sel.addEventListener('change', pick);
	[tIn, fIn, col, logoOn].forEach(function (el) { el.addEventListener('input', draw); el.addEventListener('change', draw); });
	$('[data-p-dl]').addEventListener('click', function () {
		try {
			cv.toBlob(function (b) {
				var a = d.createElement('a');
				a.href = URL.createObjectURL(b);
				a.download = 'poster-' + (state.post ? state.post.id : '') + '-' + state.design + '-' + state.size + '.png';
				a.click();
				setTimeout(function () { URL.revokeObjectURL(a.href); }, 4000);
			}, 'image/png');
		} catch (e) {
			msg.textContent = 'फोटो अर्को डोमेनबाट आएकाले डाउनलोड भएन। फोटो मिडिया लाइब्रेरीमा अपलोड गरेर फेरि प्रयास गर्नुहोस्।';
		}
	});
	var go = function () { pick(); };
	if (d.fonts && d.fonts.load) { Promise.all([d.fonts.load('800 40px ' + F, 'क'), d.fonts.load('500 20px ' + F, 'क'), d.fonts.load('700 20px ' + F, 'क')]).then(go, go); } else { go(); }
})();
