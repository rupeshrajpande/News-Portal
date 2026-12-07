/* BDN Theme — न्यूजरूम ड्यासबोर्ड */
(function () {
	'use strict';
	var B = window.BDN || {};
	B.en = +B.en === 1;
	var d = document;
	var $ = function (s, c) { return (c || d).querySelector(s); };
	var $$ = function (s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); };
	var NE = '०१२३४५६७८९';
	function ne(s) { s = String(s); return B.en ? s : s.replace(/[0-9]/g, function (x) { return NE[x]; }); }
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function post(data) {
		var fd = new FormData();
		data.nonce = B.nonce;
		Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
		return fetch(B.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
	}

	/* घडी: "बिहान ९:३६:३५" (नेपाल समय) */
	var clock = $('[data-bdn-clock]');
	if (clock) {
		var tick = function () {
			var n = new Date(), k = new Date(n.getTime() + (n.getTimezoneOffset() + 345) * 60000), h = k.getHours();
			var p = h < 4 ? 'राति' : h < 12 ? 'बिहान' : h < 16 ? 'दिउँसो' : h < 19 ? 'बेलुका' : 'राति';
			var h12 = h % 12 || 12;
			clock.textContent = p + ' ' + ne(h12 + ':' + ('0' + k.getMinutes()).slice(-2) + ':' + ('0' + k.getSeconds()).slice(-2));
		};
		tick(); setInterval(tick, 1000);
	}

	/* खण्ड खोल्ने/बन्द (सम्झने) */
	var closed = {};
	try { closed = JSON.parse(localStorage.getItem('bdn-closed') || '{}'); } catch (e) {}
	$$('[data-sec]').forEach(function (s) {
		var k = s.getAttribute('data-sec'), b = $('[data-sec-toggle]', s);
		if (closed[k]) { s.classList.add('is-closed'); b.setAttribute('aria-expanded', 'false'); }
		b.addEventListener('click', function () {
			var c = s.classList.toggle('is-closed');
			b.setAttribute('aria-expanded', c ? 'false' : 'true');
			closed[k] = c ? 1 : 0;
			try { localStorage.setItem('bdn-closed', JSON.stringify(closed)); } catch (e) {}
		});
	});

	/* टेबलमा हेर्ने */
	$$('[data-table-toggle]').forEach(function (b) {
		b.addEventListener('click', function () {
			var t = b.parentNode.querySelector('[data-table]');
			if (t) { t.hidden = !t.hidden; b.textContent = t.hidden ? '📋 टेबलमा हेर्ने' : '📈 चित्रमा हेर्ने'; }
		});
	});

	/* ब्रेकिङ बन्द */
	$$('[data-unbreak]').forEach(function (b) {
		b.addEventListener('click', function () {
			b.disabled = true;
			post({ action: 'bdn_unbreak', id: b.getAttribute('data-unbreak') }).then(function (r) {
				if (r.success) { var li = b.closest('li'); li.style.opacity = '.35'; b.textContent = 'हटाइयो'; }
			});
		});
	});

	/* फाइलको साइज (पछि लोड) */
	var sz = $('[data-bdn-sizes]');
	if (sz) {
		post({ action: 'bdn_dash_sizes' }).then(function (r) {
			if (!r.success) { return; }
			var tmp = d.createElement('div');
			tmp.innerHTML = r.data.html;
			var tpl = $('template', tmp), types = $('[data-bdn-types]');
			if (tpl && types) { types.innerHTML = tpl.innerHTML; tpl.remove(); }
			sz.innerHTML = tmp.innerHTML;
		});
	}

	/* ड्यासबोर्ड खोज */
	var si = $('[data-bdn-search]'), sr = $('[data-bdn-results]'), st;
	if (si) {
		si.addEventListener('input', function () {
			clearTimeout(st);
			var q = si.value.trim();
			if (q.length < 2) { sr.hidden = true; return; }
			st = setTimeout(function () {
				post({ action: 'bdn_dash_search', q: q }).then(function (r) {
					var items = (r && r.data) || [];
					sr.innerHTML = items.length ? items.map(function (x) { return '<a href="' + esc(x.u) + '"><em>' + esc(x.g) + '</em><span>' + esc(x.t) + '</span><small>' + esc(x.s) + '</small></a>'; }).join('') : '<p>केही भेटिएन</p>';
					sr.hidden = false;
				});
			}, 250);
		});
		d.addEventListener('keydown', function (e) {
			var tag = (e.target.tagName || '').toLowerCase();
			if (e.key === '/' && tag !== 'input' && tag !== 'textarea' && !e.target.isContentEditable) { e.preventDefault(); si.focus(); }
			if (e.key === 'Escape') { sr.hidden = true; }
		});
		d.addEventListener('click', function (e) { if (!e.target.closest('.bdn-search')) { sr.hidden = true; } });
	}

	/* डार्क मोड */
	function setDark(v) {
		d.body.classList.toggle('bdn-dark', v);
		try { localStorage.setItem('bdn-admin-dark', v ? '1' : '0'); } catch (e) {}
	}
	d.addEventListener('click', function (e) {
		var b = e.target.closest('[data-bdn-dark]');
		if (b) { e.preventDefault(); setDark(!d.body.classList.contains('bdn-dark')); }
	});

	/* टुल खोज */
	var ts = $('[data-tool-search]');
	if (ts) {
		ts.addEventListener('input', function () {
			var q = ts.value.trim().toLowerCase();
			$$('[data-tool]').forEach(function (c) { c.hidden = q && c.getAttribute('data-tool').toLowerCase().indexOf(q) === -1; });
		});
	}
})();
