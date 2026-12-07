/* BDN UI — ट्याब, Save पट्टी, Ctrl+K खोज, फिचरहरू, Control Center */
(function () {
	'use strict';
	var D = document, U = window.BDN_UI || {};
	function $$(s, r) { return Array.prototype.slice.call((r || D).querySelectorAll(s)); }
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function norm(s) { return String(s || '').toLowerCase().replace(/\s+/g, ' ').trim(); }

	/* ---------- JS ट्याब ---------- */
	$$('[data-ui-tabs]').forEach(function (nav) {
		var wrap = nav.closest('.bdn-ui') || D;
		function show(k, push) {
			$$('[data-ui-tab]', nav).forEach(function (b) { b.classList.toggle('is-on', b.getAttribute('data-ui-tab') === k); });
			$$('[data-ui-panel]', wrap).forEach(function (p) { p.classList.toggle('is-on', p.getAttribute('data-ui-panel') === k); });
			if (push && history.replaceState) { history.replaceState(null, '', '#' + k); }
			try { sessionStorage.setItem(skey, k); } catch (e) {}
		}
		var skey = 'bu-tab:' + ((location.search.match(/page=([^&]+)/) || [])[1] || '');
		nav.addEventListener('click', function (e) {
			var b = e.target.closest('[data-ui-tab]');
			if (b) { show(b.getAttribute('data-ui-tab'), true); }
		});
		var h = (location.hash || '').slice(1), first = nav.querySelector('[data-ui-tab]');
		if (!h) { try { h = sessionStorage.getItem(skey) || ''; } catch (e) {} }
		show(h && nav.querySelector('[data-ui-tab="' + h + '"]') ? h : (first ? first.getAttribute('data-ui-tab') : ''), false);
	});

	/* ---------- रेन्ज ---------- */
	D.addEventListener('input', function (e) {
		var r = e.target;
		if (r.type === 'range' && r.parentNode.classList.contains('bu-range')) {
			var o = r.parentNode.querySelector('output');
			if (o) { o.textContent = r.value + (r.getAttribute('data-unit') || ''); }
		}
	});

	/* ---------- Save पट्टी: परिवर्तन बाँकी ---------- */
	var dirty = false;
	$$('form[data-dirty-form], .bu-savebar').forEach(function (n) {
		var f = n.tagName === 'FORM' ? n : n.closest('form');
		if (!f || f._bdnDirty) { return; }
		f._bdnDirty = 1;
		var bar = f.querySelector('[data-savebar]') || (f.id ? D.querySelector('[data-savebar][data-for="' + f.id + '"]') : null);
		function mark(e) {
			if (!bar || (e && e.target && e.target.closest('[data-no-dirty]'))) { return; }
			dirty = true;
			bar.classList.add('is-dirty');
			bar.querySelector('em').textContent = 'परिवर्तन सुरक्षित गर्न बाँकी छ';
			var fl = e && e.target && e.target.closest ? e.target.closest('.nova-field') : null;
			if (fl) { fl.classList.add('is-changed'); }
		}
		f.addEventListener('input', mark);
		f.addEventListener('change', mark);
		f.addEventListener('submit', function () { dirty = false; });
	});
	window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
	D.addEventListener('click', function (e) {
		var b = e.target.closest('[data-copy]');
		if (!b || b.closest('.nova-codes')) { return; }
		var v = b.getAttribute('data-copy');
		if (navigator.clipboard) { navigator.clipboard.writeText(v); }
		var old = b.getAttribute('data-label') || b.innerHTML;
		b.setAttribute('data-label', old);
		if (b.tagName === 'BUTTON' && !b.querySelector('code')) { b.textContent = '✓ कपी भयो'; setTimeout(function () { b.innerHTML = old; }, 1400); }
	});

	/* ---------- Ctrl+K खोज ---------- */
	var idx = U.idx || [], box, inp, list, cur = 0, shown = [];
	function build() {
		box = D.createElement('div');
		box.className = 'bu-cmd';
		box.innerHTML = '<div class="bu-cmd__box" role="dialog" aria-label="खोज"><div class="bu-cmd__in"><span>⌕</span><input type="search" placeholder="सेटिङ, टुल वा पेज खोज्नुहोस्… / Search settings" autocomplete="off"><kbd>Esc</kbd></div><div class="bu-cmd__list"></div><div class="bu-cmd__f"><span>↑↓ छान्नुहोस्</span><span>Enter खोल्नुहोस्</span><span>' + idx.length + ' वटा</span></div></div>';
		D.body.appendChild(box);
		inp = box.querySelector('input'); list = box.querySelector('.bu-cmd__list');
		box.addEventListener('click', function (e) { if (e.target === box) { close(); } });
		inp.addEventListener('input', render);
		inp.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowDown') { e.preventDefault(); cur = Math.min(shown.length - 1, cur + 1); hl(); }
			else if (e.key === 'ArrowUp') { e.preventDefault(); cur = Math.max(0, cur - 1); hl(); }
			else if (e.key === 'Enter') { e.preventDefault(); if (shown[cur]) { location.href = shown[cur][2]; } }
			else if (e.key === 'Escape') { close(); }
		});
	}
	function render() {
		var q = norm(inp.value), words = q.split(' ').filter(Boolean);
		shown = idx.filter(function (r) {
			var t = norm(r[0] + ' ' + r[1] + ' ' + (r[3] || ''));
			return words.every(function (w) { return t.indexOf(w) > -1; });
		}).slice(0, 40);
		cur = 0;
		list.innerHTML = shown.length ? shown.map(function (r, i) { return '<a href="' + esc(r[2]) + '" data-i="' + i + '"><span>' + esc(r[0]) + '</span><small>' + esc(r[1]) + '</small></a>'; }).join('') : '<p>केही भेटिएन।</p>';
		hl();
	}
	function hl() { $$('a', list).forEach(function (a, i) { a.classList.toggle('is-on', i === cur); if (i === cur) { a.scrollIntoView({ block: 'nearest' }); } }); }
	function open() { if (!idx.length) { return; } if (!box) { build(); } box.classList.add('is-open'); inp.value = ''; render(); setTimeout(function () { inp.focus(); }, 20); }
	function close() { if (box) { box.classList.remove('is-open'); } }
	window.addEventListener('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && !e.shiftKey && (e.key === 'k' || e.key === 'K') && D.querySelector('.bdn-ui')) {
			if (D.querySelector('[data-cc-search]')) { e.preventDefault(); e.stopImmediatePropagation(); D.querySelector('[data-cc-search]').focus(); return; }
			e.preventDefault(); e.stopImmediatePropagation(); open();
		}
	}, true);
	D.addEventListener('click', function (e) { if (e.target.closest('[data-cmd-open]')) { e.preventDefault(); open(); } });

	/* ---------- फिचरहरू (Modules) ---------- */
	var mods = D.querySelector('[data-mods]');
	if (mods) {
		var only = false, q = '';
		function apply() {
			var words = norm(q).split(' ').filter(Boolean), total = 0;
			$$('.bu-mod-g', mods).forEach(function (g) {
				var vis = 0, ch = 0;
				$$('.bu-mod', g).forEach(function (m) {
					var box = m.querySelector('input[type=checkbox]'), def = m.getAttribute('data-def') === '1';
					var changed = box && box.checked !== def;
					m.classList.toggle('is-changed', !!changed);
					if (changed) { ch++; }
					var t = norm(m.textContent);
					var ok = words.every(function (w) { return t.indexOf(w) > -1; }) && (!only || changed);
					m.classList.toggle('is-hidden', !ok);
					if (ok) { vis++; }
				});
				var c = g.querySelector('[data-changed]');
				if (c) { c.textContent = ch + ' बदलिएको'; c.hidden = !ch; }
				total += ch;
				g.classList.toggle('is-hidden', !vis);
			});
			$$('[data-changed-total]').forEach(function (n) { n.textContent = total; });
		}
		mods.addEventListener('change', apply);
		var s = D.querySelector('[data-mods-search]');
		if (s) { s.addEventListener('input', function () { q = s.value; apply(); }); }
		D.addEventListener('click', function (e) {
			var b = e.target.closest('[data-mods-only]');
			if (b) { only = !only; b.classList.toggle('is-on', only); apply(); return; }
			b = e.target.closest('[data-mods-close]');
			if (b) {
				var all = $$('.bu-mod-g', mods), shut = all.some(function (g) { return !g.classList.contains('is-closed'); });
				all.forEach(function (g) { g.classList.toggle('is-closed', shut); });
				b.textContent = shut ? 'सबै खोल्नुहोस् / Open all' : 'सबै बन्द गर्नुहोस् / Close all';
				return;
			}
			b = e.target.closest('.bu-mod-g .bu-card__h');
			if (b && !e.target.closest('a,button,input,label')) { b.parentNode.classList.toggle('is-closed'); return; }
			b = e.target.closest('[data-mod-reset]');
			if (b) {
				var m = b.closest('.bu-mod'), x = m.querySelector('input[type=checkbox]');
				x.checked = m.getAttribute('data-def') === '1';
				x.dispatchEvent(new Event('change', { bubbles: true }));
				return;
			}
			b = e.target.closest('[data-mods-jump]');
			if (b) {
				var g = D.getElementById('mg-' + b.getAttribute('data-mods-jump'));
				$$('[data-mods-jump]').forEach(function (x) { x.classList.toggle('is-on', x === b); });
				if (g) { g.classList.remove('is-closed'); g.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
			}
		});
		apply();
	}

	/* ---------- Control Center ---------- */
	var cc = D.querySelector('.bu-cc');
	if (cc) {
		var head = D.querySelector('[data-cc-head]');
		function setHead() {
			var t = cc.querySelector('.nova-tab.is-active');
			if (!t || !head) { return; }
			head.querySelector('i').textContent = t.getAttribute('data-ic') || '⚙️';
			head.querySelector('h2').textContent = t.getAttribute('data-title') || t.textContent;
			head.querySelector('p').textContent = t.getAttribute('data-sub') || '';
		}
		cc.addEventListener('click', function (e) { if (e.target.closest('.nova-tab')) { setTimeout(setHead, 0); window.scrollTo({ top: 0, behavior: 'smooth' }); } });
		setTimeout(setHead, 50);
		var cs = D.querySelector('[data-cc-search]');
		if (cs) {
			cs.addEventListener('input', function () {
				var words = norm(cs.value).split(' ').filter(Boolean), any = false;
				cc.classList.toggle('is-searching', words.length > 0);
				$$('.nova-panel .nova-field', cc).forEach(function (f) {
					var t = norm(f.textContent + ' ' + (f.getAttribute('data-k') || '').replace(/_/g, ' '));
					var ok = !words.length || words.every(function (w) { return t.indexOf(w) > -1; });
					f.classList.toggle('is-hidden', !ok);
					if (ok && words.length) { any = true; }
				});
				$$('.nova-panel .bu-card', cc).forEach(function (c) {
					c.classList.toggle('is-hidden', words.length > 0 && !c.querySelector('.nova-field:not(.is-hidden)'));
				});
				cc.classList.toggle('is-empty', words.length > 0 && !any);
			});
		}
		var fs = D.querySelector('[data-cc-full]');
		if (fs) { fs.addEventListener('click', function () { if (D.fullscreenElement) { D.exitFullscreen(); } else if (D.documentElement.requestFullscreen) { D.documentElement.requestFullscreen(); } }); }
	}
	$$('[data-cc-dark]').forEach(function (b) {
		b.addEventListener('click', function () {
			var v = !D.body.classList.contains('bdn-dark');
			D.body.classList.toggle('bdn-dark', v);
			try { localStorage.setItem('bdn-admin-dark', v ? '1' : '0'); } catch (x) {}
		});
	});
})();
