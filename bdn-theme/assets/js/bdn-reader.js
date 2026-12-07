/* BDN News Reader — समाचार सुन्ने प्लेयर (ब्राउजरको आवाज वा रेकर्ड गरिएको अडियो) */
(function () {
	'use strict';
	var D = document, W = window, synth = W.speechSynthesis || null;
	var NE = (D.documentElement.lang || '').indexOf('ne') === 0;
	var RATES = [0.75, 1, 1.25, 1.5, 1.75, 2];
	function $$(s, r) { return Array.prototype.slice.call((r || D).querySelectorAll(s)); }
	function nd(s) { return NE ? String(s).replace(/[0-9]/g, function (d) { return '०१२३४५६७८९'[d]; }) : String(s); }
	function fmt(sec) { sec = Math.max(0, Math.round(sec || 0)); var m = Math.floor(sec / 60), s = sec % 60; return nd(m + ':' + (s < 10 ? '0' : '') + s); }
	function store(k, v) { try { if (v === undefined) { return localStorage.getItem(k); } if (v === null) { localStorage.removeItem(k); } else { localStorage.setItem(k, v); } } catch (e) { return null; } }
	function closestSafe(el, sel) { try { return el.closest(sel); } catch (e) { return null; } }
	function voicesNow() { return synth ? synth.getVoices() : []; }
	function hasHL() { return !!(W.CSS && CSS.highlights && W.Highlight); }

	/* ---------- पाठ जम्मा गर्ने ---------- */
	function container(el, C) {
		var r = null;
		if (C.container) { try { r = D.querySelector(C.container); } catch (e) {} }
		if (!r && C.editor) { r = el.closest('[data-content], .entry-content, .nv-content, .post-content'); }
		if (!r) { r = el.closest('article') || D.querySelector('[data-content], .entry-content, article, main'); }
		return r || el.parentNode;
	}
	function collect(root, C) {
		var sel = 'p,h2,h3,h4,h5,h6,li,blockquote' + (C.captions ? ',figcaption' : '') + (C.tables ? ',tr' : '');
		var skip = (C.skip || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean).join(',');
		var out = [];
		$$(sel, root).forEach(function (b) {
			if (b.closest('.bnp, .bnp-mini, .bdn-no-read, script, style, noscript, .nv-share, .nv-related')) { return; }
			if (skip && closestSafe(b, skip)) { return; }
			if (!C.captions && b.closest('figcaption, .wp-caption-text, .wp-caption')) { return; }
			if (!C.tables && b.closest('table')) { return; }
			var par = b.parentElement ? closestSafe(b.parentElement, sel) : null;
			if (par && root.contains(par) && par !== root) { return; }
			var t = b.textContent.replace(/\s+/g, ' ').trim();
			if (!t) { return; }
			if (C.skipLinks) {
				if (/^(यो पनि पढ्नुहोस्|यो पनि पढ्नुस्|यो पनि|सम्बन्धित( समाचार)?|Also read|Read also|Related)\s*[:：\-–]?/i.test(t)) { return; }
				if (/^(फोटो|तस्बिर|तस्वीर|Photo|Image|Courtesy)\s*[:：]/i.test(t)) { return; }
				var lt = 0; $$('a', b).forEach(function (a) { lt += a.textContent.trim().length; });
				if (lt > t.length * 0.6) { return; }
			}
			out.push({ el: b, text: t });
		});
		if (C.skipWidgets) {
			var keep = [], run = [];
			out.forEach(function (x) {
				var short = x.text.length < 30 && !/[।\.\?!]$/.test(x.text);
				if (short) { run.push(x); } else { if (run.length < 3) { keep = keep.concat(run); } run = []; keep.push(x); }
			});
			if (run.length < 3) { keep = keep.concat(run); }
			out = keep;
		}
		return out;
	}
	function sentences(blocks) {
		var items = [];
		blocks.forEach(function (b, bi) {
			b.el.setAttribute('data-bnp-b', bi);
			var raw = b.el.textContent, re = /([।\?\!]|\.(?=\s|$))["'”’)\]]*/g, last = 0, m;
			function push(s, e) {
				var t = raw.slice(s, e).replace(/\s+/g, ' ').trim();
				if (t.replace(/[\s।\.\?\!"'”’]/g, '').length) { items.push({ b: bi, s: s, e: e, text: t }); }
			}
			while ((m = re.exec(raw))) { push(last, m.index + m[0].length); last = m.index + m[0].length; }
			if (last < raw.length) { push(last, raw.length); }
		});
		return items;
	}
	function rangeFor(el, s, e) {
		var tw = D.createTreeWalker(el, NodeFilter.SHOW_TEXT), n, pos = 0, r = D.createRange(), st = false;
		while ((n = tw.nextNode())) {
			var len = n.nodeValue.length;
			if (!st && s <= pos + len) { r.setStart(n, Math.max(0, s - pos)); st = true; }
			if (st && e <= pos + len) { r.setEnd(n, Math.max(0, e - pos)); return r; }
			pos += len;
		}
		if (st && n === null) { try { r.setEndAfter(el.lastChild); } catch (x) {} return r; }
		return st ? r : null;
	}

	/* ---------- भाषा र आवाज ---------- */
	function langOf(t, C) {
		if (C.lang && C.lang !== 'auto') { return C.lang === 'en' ? C.en : (C.lang === 'hi' ? 'hi-IN' : 'ne-NP'); }
		var dv = (t.match(/[ऀ-ॿ]/g) || []).length;
		return dv > t.length * 0.25 ? (C.deva === 'hi' ? 'hi-IN' : 'ne-NP') : C.en;
	}
	function scoreVoice(v, C, pref) {
		var n = v.name, s = 0;
		pref.forEach(function (p, i) { if (p && n.toLowerCase().indexOf(p.toLowerCase()) > -1) { s += 100 - i; } });
		var fem = /female|woman|hemkala|swara|neerja|kalpana|heera|zira|samantha|aria|jenny|sonia|lekha|veena/i.test(n);
		var male = !fem && /male|\bman\b|sagar|madhur|prabhat|hemant|ravi|guy|david|mark|rishi/i.test(n);
		if (C.gender === 'female' && fem) { s += 20; }
		if (C.gender === 'male' && male) { s += 20; }
		if (/natural|online|neural/i.test(n)) { s += 15; }
		if (/google/i.test(n)) { s += 8; }
		if (v.localService === false) { s += 2; }
		return s;
	}
	function pickVoice(lang, C, chosen) {
		var vs = voicesNow(), fam = lang.slice(0, 2).toLowerCase();
		if (chosen) { var cv = vs.filter(function (v) { return v.name === chosen; })[0]; if (cv && cv.lang.slice(0, 2).toLowerCase() === fam) { return { v: cv, ok: true }; } }
		var pref = (C.voices || '').split(',').map(function (s) { return s.trim(); });
		function best(f) {
			var c = vs.filter(function (v) { return v.lang.replace('_', '-').toLowerCase().indexOf(f) === 0; });
			c.sort(function (a, b) { return scoreVoice(b, C, pref) - scoreVoice(a, C, pref); });
			return c[0] || null;
		}
		var v = best(lang.toLowerCase()) || best(fam);
		if (v) { return { v: v, ok: true }; }
		if (fam === 'ne') { v = best('hi'); if (v) { return { v: v, ok: false }; } }
		return { v: null, ok: false };
	}

	/* ---------- प्लेयर ---------- */
	function Player(el) {
		var C = {};
		try { C = JSON.parse(el.getAttribute('data-bnp') || '{}'); } catch (e) {}
		var L = C.l || {}, self = this;
		this.el = el; this.C = C;
		var play = el.querySelector('.bnp__play'), title = el.querySelector('.bnp__t'), time = el.querySelector('.bnp__time');
		var bars = $$('.bnp__wave i', el), bar = el.querySelector('.bnp__bar i'), rateB = el.querySelector('.bnp__rate'), menu = el.querySelector('.bnp__menu'), note = el.querySelector('.bnp__note');
		var acc = getComputedStyle(el).getPropertyValue('--np-acc').trim(), hlc = getComputedStyle(el).getPropertyValue('--np-hl').trim();
		D.documentElement.style.setProperty('--bnp-acc', acc || '#E11D48');
		D.documentElement.style.setProperty('--bnp-hl', hlc || '#FBBF24');
		if (C.preview) {
			play.addEventListener('click', function () { el.classList.toggle('is-playing'); });
			bars.forEach(function (b, i) { if (i < bars.length * 0.35) { b.classList.add('on'); } });
			return;
		}
		var audio = C.audio ? new Audio(C.audio) : null;
		if (!audio && !synth) {
			if (C.hideUnsup) { el.hidden = true; return; }
			note.textContent = L.unsup; note.hidden = false; play.disabled = true; return;
		}
		var root = container(el, C), items = null, blocks = null, idx = 0, playing = false, started = false, cur = null, chars = [], total = 0;
		var rate = parseFloat(store('bnp:rate')) || C.rate || 1, hlOn = C.hl !== 'off', follow = !!C.follow, chosen = store('bnp:voice') || '', userScroll = 0, warned = false, doneSent = false;
		var memKey = 'bnp:pos:' + C.id, saved = C.remember ? parseFloat(store(memKey)) || 0 : 0;
		if (saved > 0) { title.textContent = L.resume || L.title; }
		rateB.textContent = nd(rate) + '×';

		function build() {
			if (items) { return; }
			blocks = collect(root, C);
			var s = sentences(blocks), pre = [];
			if (C.intro) { pre.push({ b: -1, text: C.intro }); }
			if (C.title) { pre.push({ b: -1, text: C.title }); }
			items = pre.concat(s);
			if (C.outro) { items.push({ b: -1, text: C.outro }); }
			chars = []; total = 0;
			items.forEach(function (it) { chars.push(total); total += it.text.length; });
			if (C.jump) { root.classList.add('bnp-jump'); }
		}
		function est(ch) { return ch / (13 * rate); }
		function progress(frac, t1, t2) {
			frac = Math.max(0, Math.min(1, frac || 0));
			var on = Math.round(frac * bars.length);
			bars.forEach(function (b, i) { b.classList.toggle('on', i < on); });
			if (bar) { bar.style.width = (frac * 100) + '%'; }
			time.textContent = fmt(t1) + ' / ' + fmt(t2);
			if (mini) { mini.querySelector('.bnp-mini__bar i').style.width = (frac * 100) + '%'; }
		}
		function ttsProgress() { if (!items) { return; } progress(total ? chars[Math.min(idx, items.length - 1)] / total : 0, est(chars[Math.min(idx, items.length - 1)] || 0), est(total)); }
		function state(t) { title.textContent = t; if (mini) { mini.querySelector('b').textContent = t; } }
		function setPlaying(v) {
			playing = v; el.classList.toggle('is-playing', v);
			if (mini) { mini.classList.toggle('is-playing', v); }
			state(v ? (L.reading || '…') : (started ? (L.paused || '') : (L.title || '')));
			showMini();
		}

		/* हाइलाइट */
		function clearHL() {
			if (hasHL()) { CSS.highlights.delete('bnp-s'); CSS.highlights.delete('bnp-w'); }
			$$('.bnp-blk-on').forEach(function (x) { x.classList.remove('bnp-blk-on'); });
		}
		function highlight(it) {
			clearHL();
			if (!hlOn || !it || it.b < 0) { return; }
			var b = blocks[it.b].el;
			if (hasHL()) { var r = rangeFor(b, it.s, it.e); if (r) { CSS.highlights.set('bnp-s', new Highlight(r)); } }
			else { b.classList.add('bnp-blk-on'); }
		}
		function wordHL(it, ci, cl) {
			if (!hlOn || C.hl !== 'sw' || !hasHL() || !it || it.b < 0) { return; }
			var raw = blocks[it.b].el.textContent, lead = raw.slice(it.s, it.e).search(/\S/);
			var s = it.s + Math.max(0, lead) + ci, e = s + (cl || (raw.slice(s).search(/[\s।,\.\?!]/) + 0 || 1));
			var r = rangeFor(blocks[it.b].el, s, Math.max(s + 1, e));
			if (r) { CSS.highlights.set('bnp-w', new Highlight(r)); }
		}
		function followIt(it) {
			if (!follow || !it || it.b < 0 || Date.now() - userScroll < 4000) { return; }
			var b = blocks[it.b].el, r = b.getBoundingClientRect();
			if (r.top < 80 || r.bottom > W.innerHeight - 90) { b.scrollIntoView({ block: 'center', behavior: 'smooth' }); }
		}
		['wheel', 'touchmove'].forEach(function (ev) { W.addEventListener(ev, function () { userScroll = Date.now(); }, { passive: true }); });

		/* ब्राउजरको आवाज */
		function speak(i) {
			if (!items || i >= items.length) { finish(); return; }
			idx = i;
			if (C.remember) { store(memKey, i); }
			var it = items[i], u = new SpeechSynthesisUtterance(it.text), lang = langOf(it.text, C), pv = pickVoice(lang, C, chosen);
			u.lang = pv.v ? pv.v.lang : lang;
			if (pv.v) { u.voice = pv.v; }
			if (!pv.ok && !warned && L.novoice) { warned = true; note.textContent = L.novoice; note.hidden = false; setTimeout(function () { note.hidden = true; }, 5000); }
			u.rate = rate; u.pitch = C.pitch || 1;
			u.onboundary = function (e) { if (e.name === 'word' || e.name === undefined) { wordHL(it, e.charIndex, e.charLength); } };
			u.onend = function () { if (cur === u && playing) { speak(i + 1); } };
			u.onerror = function (e) { if (cur !== u || !playing || e.error === 'interrupted' || e.error === 'canceled') { return; } speak(i + 1); };
			cur = u;
			highlight(it); followIt(it); ttsProgress();
			synth.speak(u);
		}
		function finish() {
			setPlaying(false); started = false; clearHL(); cur = null; idx = 0;
			if (C.remember) { store(memKey, null); }
			state(L.done || ''); progress(1, audio ? audio.duration : est(total), audio ? audio.duration : est(total));
			if (!doneSent) { doneSent = true; stat('done'); }
		}
		function stat(ev) {
			if (!C.stats || !C.rest) { return; }
			var k = 'bnp:st:' + ev + ':' + C.id, last = parseInt(store(k) || '0', 10);
			if (Date.now() - last < 600000) { return; }
			store(k, Date.now());
			try { fetch(C.rest, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: C.id, ev: ev }), keepalive: true }); } catch (e) {}
		}

		/* अडियो (रेकर्ड गरिएको) */
		if (audio) {
			audio.preload = 'metadata';
			audio.playbackRate = rate;
			audio.addEventListener('timeupdate', function () {
				var d = audio.duration || 0;
				progress(d ? audio.currentTime / d : 0, audio.currentTime, d);
				if (C.remember && audio.currentTime > 3) { store(memKey, audio.currentTime.toFixed(1)); }
				if (items && d && hlOn) {
					var target = audio.currentTime / d * total, i = 0;
					while (i + 1 < items.length && chars[i + 1] <= target) { i++; }
					if (i !== idx || !cur) { idx = i; cur = 1; highlight(items[i]); followIt(items[i]); }
				}
			});
			audio.addEventListener('loadedmetadata', function () { progress(0, 0, audio.duration); });
			audio.addEventListener('ended', finish);
		}

		function start() {
			build();
			if (!started) { started = true; doneSent = false; stat('play'); }
			setPlaying(true);
			if (audio) {
				if (saved && !audio.currentTime) { audio.currentTime = saved; saved = 0; }
				audio.play().catch(function () { setPlaying(false); });
				return;
			}
			synth.cancel();
			var from = saved && saved < items.length ? Math.floor(saved) : idx;
			saved = 0;
			setTimeout(function () { speak(from); }, 60);
		}
		function pause() {
			setPlaying(false);
			if (audio) { audio.pause(); return; }
			cur = null; synth.cancel();
		}
		function stop() { pause(); started = false; idx = 0; clearHL(); state(L.title || ''); if (audio) { audio.currentTime = 0; } ttsProgress(); showMini(); }
		function jumpTo(i) {
			build();
			i = Math.max(0, Math.min(items.length - 1, i));
			if (audio) { audio.currentTime = (chars[i] / total) * (audio.duration || 0); if (!playing) { start(); } return; }
			idx = i; cur = null; synth.cancel();
			if (!started) { started = true; stat('play'); }
			setPlaying(true);
			setTimeout(function () { speak(i); }, 60);
		}
		this.toggle = function () { if (playing) { pause(); } else { start(); } };

		play.addEventListener('click', this.toggle);
		rateB.addEventListener('click', function () {
			var i = RATES.indexOf(rate);
			setRate(RATES[(i + 1) % RATES.length]);
		});
		function setRate(r) {
			rate = r; store('bnp:rate', r); rateB.textContent = nd(r) + '×';
			if (audio) { audio.playbackRate = r; } else if (playing) { jumpTo(idx); }
			renderMenu();
		}
		function seekFrac(f) { build(); if (audio && audio.duration) { audio.currentTime = f * audio.duration; if (!playing) { start(); } return; } var t = f * total, i = 0; while (i + 1 < items.length && chars[i + 1] <= t) { i++; } jumpTo(i); }
		$$('.bnp__wave, .bnp__bar', el).forEach(function (w) {
			w.addEventListener('click', function (e) { var r = w.getBoundingClientRect(); seekFrac((e.clientX - r.left) / r.width); });
		});

		/* सेटिङ मेनु */
		function renderMenu() {
			var h = '<h6>' + (L.speed || 'Speed') + '</h6><div class="rates">';
			RATES.forEach(function (r) { h += '<button type="button" data-r="' + r + '" class="' + (r === rate ? 'on' : '') + '">' + nd(r) + '×</button>'; });
			h += '</div>';
			if (!audio && C.pick && synth) {
				var vs = voicesNow().filter(function (v) { return /^(ne|hi|en)/i.test(v.lang); });
				h += '<h6>' + (L.voice || 'Voice') + '</h6><select data-v><option value="">Auto</option>';
				vs.forEach(function (v) { h += '<option value="' + v.name.replace(/"/g, '&quot;') + '"' + (v.name === chosen ? ' selected' : '') + '>' + v.name + ' (' + v.lang + ')</option>'; });
				h += '</select>';
			}
			if (C.hl !== 'off') { h += '<label>' + (L.hl || 'Highlight') + ' <input type="checkbox" data-hl' + (hlOn ? ' checked' : '') + '></label>'; }
			h += '<label>' + (L.follow || 'Follow') + ' <input type="checkbox" data-fo' + (follow ? ' checked' : '') + '></label>';
			menu.innerHTML = h;
		}
		el.querySelector('.bnp__set').addEventListener('click', function (e) { e.stopPropagation(); renderMenu(); menu.hidden = !menu.hidden; });
		D.addEventListener('click', function (e) { if (!menu.hidden && !menu.contains(e.target)) { menu.hidden = true; } });
		menu.addEventListener('click', function (e) { var b = e.target.closest('[data-r]'); if (b) { setRate(parseFloat(b.getAttribute('data-r'))); } });
		menu.addEventListener('change', function (e) {
			if (e.target.hasAttribute('data-v')) { chosen = e.target.value; store('bnp:voice', chosen); if (playing) { jumpTo(idx); } }
			if (e.target.hasAttribute('data-hl')) { hlOn = e.target.checked; if (!hlOn) { clearHL(); } }
			if (e.target.hasAttribute('data-fo')) { follow = e.target.checked; }
		});
		if (synth && synth.onvoiceschanged !== undefined) { synth.addEventListener ? synth.addEventListener('voiceschanged', function () { if (!menu.hidden) { renderMenu(); } }) : 0; }

		/* थिचेर जाने */
		if (C.jump) {
			root.addEventListener('click', function (e) {
				if (!started || e.target.closest('a,button,input,.bnp')) { return; }
				var b = e.target.closest('[data-bnp-b]');
				if (!b) { return; }
				var bi = +b.getAttribute('data-bnp-b'), off = 0, cr = null;
				if (D.caretRangeFromPoint) { cr = D.caretRangeFromPoint(e.clientX, e.clientY); }
				else if (D.caretPositionFromPoint) { var cp = D.caretPositionFromPoint(e.clientX, e.clientY); if (cp) { cr = D.createRange(); cr.setStart(cp.offsetNode, cp.offset); } }
				if (cr) { var pre = D.createRange(); pre.selectNodeContents(b); try { pre.setEnd(cr.startContainer, cr.startOffset); off = pre.toString().length; } catch (x) {} }
				for (var i = 0; i < items.length; i++) { if (items[i].b === bi && off < items[i].e) { jumpTo(i); return; } }
			});
		}

		/* किबोर्ड */
		if (C.keys) {
			D.addEventListener('keydown', function (e) {
				var t = e.target;
				if (e.ctrlKey || e.metaKey || e.altKey || (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName)))) { return; }
				var k = e.key.toLowerCase();
				if (k === 'k') { e.preventDefault(); self.toggle(); }
				else if (k === 'j' && started) { e.preventDefault(); jumpTo(idx - 1); }
				else if (k === 'l' && started) { e.preventDefault(); jumpTo(idx + 1); }
				else if (k === 'escape' && started) { stop(); }
			});
		}

		/* मिनी प्लेयर */
		var mini = null, visible = true;
		if (C.mini && 'IntersectionObserver' in W) {
			mini = D.createElement('div');
			mini.className = 'bnp-mini bnp-mini--' + (C.miniPos || 'center') + ' bdn-no-read';
			mini.style.setProperty('--np-acc', acc);
			mini.innerHTML = '<button type="button" class="bnp__play" aria-label="Play">' + play.innerHTML + '</button><b></b><button type="button" class="x" aria-label="Close">✕</button><span class="bnp-mini__bar"><i></i></span>';
			D.body.appendChild(mini);
			mini.querySelector('.bnp__play').addEventListener('click', self.toggle);
			mini.querySelector('.x').addEventListener('click', stop);
			mini.querySelector('b').addEventListener('click', function () { el.scrollIntoView({ behavior: 'smooth', block: 'center' }); });
			new IntersectionObserver(function (en) { visible = en[0].isIntersecting; showMini(); }).observe(el);
		}
		function showMini() { if (mini) { mini.classList.toggle('is-on', started && !visible); mini.classList.toggle('is-playing', playing); } }

		/* पुरानो "सुन्नुहोस्" बटन */
		Player.first = Player.first || this;
		ttsProgress();
		if (audio) { time.textContent = fmt(0) + ' / ' + fmt(C.mins * 60); }
		else { var est0 = C.mins * 60; time.textContent = fmt(0) + ' / ' + fmt(est0); }
	}

	/* पढाइ प्रगति पट्टी */
	function readingBar(C, el) {
		if (!C.progress || C.preview) { return; }
		var root = container(el, C), p = D.createElement('div');
		p.className = 'bnp-progress';
		D.body.appendChild(p);
		function upd() {
			var r = root.getBoundingClientRect(), h = r.height - W.innerHeight * 0.4;
			p.style.width = Math.max(0, Math.min(100, (-r.top + W.innerHeight * 0.2) * 100 / Math.max(1, h))) + '%';
		}
		W.addEventListener('scroll', upd, { passive: true }); upd();
	}

	function boot() {
		$$('.bnp').forEach(function (el) {
			if (el._bnp) { return; }
			el._bnp = new Player(el);
			try { readingBar(JSON.parse(el.getAttribute('data-bnp') || '{}'), el); } catch (e) {}
		});
	}
	D.addEventListener('click', function (e) {
		var b = e.target.closest('[data-listen]');
		if (b && Player.first) { e.preventDefault(); e.stopImmediatePropagation(); Player.first.el.scrollIntoView({ behavior: 'smooth', block: 'center' }); Player.first.toggle(); }
	}, true);
	if (D.readyState === 'loading') { D.addEventListener('DOMContentLoaded', boot); } else { boot(); }
	if (synth) { synth.getVoices(); }

	/* ================= एडमिन: News Reader सेटिङ पेज ================= */
	var pv = D.querySelector('[data-np-preview]');
	if (!pv) { return; }
	var P = W.BDN_NP || {}, form = pv.closest('form');
	function val(n) { var f = form.querySelector('[name="nova_opts[' + n + ']"]:checked') || form.querySelector('select[name="nova_opts[' + n + ']"], input[type=text][name="nova_opts[' + n + ']"], input[type=range][name="nova_opts[' + n + ']"]'); return f ? f.value : ''; }
	function toggleVal(n) { var f = form.querySelector('input[type=checkbox][name="nova_opts[' + n + ']"]'); return f && f.checked; }
	function refresh() {
		var p = pv.querySelector('.bnp');
		if (!p) { return; }
		p.className = p.className.replace(/bnp--(waveform|card|compact|newspaper|light|dark|auto)/g, '').trim() + ' bnp--' + (val('np_style') || 'waveform') + ' bnp--' + (val('np_scheme') || 'auto');
		var a = val('np_accent'), h = val('np_hlc');
		if (a) { p.style.setProperty('--np-acc', a); pv.style.setProperty('--np-accv', a); }
		if (h) { p.style.setProperty('--np-hl', h); pv.style.setProperty('--np-hlv', h); }
		p.style.setProperty('--np-r', (val('np_radius') || 14) + 'px');
		var d = p.querySelector('.bnp__d'); if (d) { d.style.display = toggleVal('np_words') ? '' : 'none'; }
		var t = p.querySelector('.bnp__t'), lt = form.querySelector('[name="nova_opts[np_l_title]"]'); if (t && lt) { t.textContent = lt.value; }
		var br = p.querySelector('.bnp__brand'), bt = val('np_brand');
		if (bt && !br) { br = D.createElement('span'); br.className = 'bnp__brand'; p.insertBefore(br, p.querySelector('.bnp__menu')); }
		if (br) { br.textContent = bt; br.style.display = bt ? '' : 'none'; }
	}
	form.addEventListener('input', refresh); form.addEventListener('change', refresh);
	setInterval(refresh, 700);
	$$('[data-np-bg]').forEach(function (r) { r.addEventListener('change', function () { pv.classList.toggle('is-dark', r.value === 'dark' && r.checked); }); });
	function ajax(data) {
		var f = new FormData(); f.append('action', 'bdn_np'); f.append('nonce', P.nonce);
		Object.keys(data).forEach(function (k) { f.append(k, data[k]); });
		return fetch(P.ajax, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); });
	}
	var tb = D.querySelector('[data-np-test]');
	if (tb) {
		tb.addEventListener('click', function () {
			var msg = D.querySelector('[data-np-msg]'), au = D.querySelector('[data-np-audio]'), k = form.querySelector('[name="nova_opts[np_az_key]"]');
			msg.textContent = '…'; tb.disabled = true;
			ajax({ 'do': 'test', key: k ? k.value : '', region: val('np_az_region') }).then(function (r) {
				tb.disabled = false;
				if (r.success) { msg.textContent = '✓'; au.hidden = false; au.src = r.data.src; au.play(); } else { msg.textContent = '✕ ' + (r.data || ''); }
			});
		});
	}
	var bb = D.querySelector('[data-np-batch]');
	if (bb) { bb.addEventListener('click', function () { bb.disabled = true; ajax({ 'do': 'batch', n: (D.querySelector('[data-np-n]') || {}).value || 20 }).then(function (r) { bb.disabled = false; alert(r.success ? r.data.msg : r.data); }); }); }
	$$('[data-np-preset]').forEach(function (b) {
		b.addEventListener('click', function () {
			var s = (W.BDN_NP_PRESETS || {})[b.getAttribute('data-np-preset')] || {};
			Object.keys(s).forEach(function (k) { var f = form.querySelector('[name="nova_opts[' + k + ']"]'); if (f) { f.value = s[k]; f.dispatchEvent(new Event('input', { bubbles: true })); } });
		});
	});
	/* आवाज परीक्षक */
	var vt = D.querySelector('[data-np-vt]');
	if (vt && synth) {
		var sel = vt.querySelector('[data-vt-sel]'), q = vt.querySelector('[data-vt-q]'), chips = vt.querySelector('[data-vt-chips]'), fam = '';
		function list() {
			var vs = voicesNow(), cnt = { '': vs.length, ne: 0, hi: 0, en: 0 };
			vs.forEach(function (v) { var f = v.lang.slice(0, 2); if (cnt[f] !== undefined) { cnt[f]++; } });
			chips.innerHTML = [['', 'All voices'], ['ne', 'नेपाली'], ['hi', 'हिन्दी'], ['en', 'English']].map(function (c) { return '<label><input type="radio" name="vtf" value="' + c[0] + '"' + (fam === c[0] ? ' checked' : '') + '><span>' + c[1] + ' ' + cnt[c[0]] + '</span></label>'; }).join('');
			var qq = (q.value || '').toLowerCase();
			sel.innerHTML = vs.filter(function (v) { return (!fam || v.lang.indexOf(fam) === 0) && (!qq || (v.name + ' ' + v.lang).toLowerCase().indexOf(qq) > -1); }).map(function (v) { return '<option>' + v.name + ' — ' + v.lang + '</option>'; }).join('');
		}
		chips.addEventListener('change', function (e) { fam = e.target.value; list(); });
		q.addEventListener('input', list);
		if (synth.addEventListener) { synth.addEventListener('voiceschanged', list); }
		list();
		vt.querySelector('[data-vt-play]').addEventListener('click', function () {
			synth.cancel();
			var name = (sel.value || '').split(' — ')[0], v = voicesNow().filter(function (x) { return x.name === name; })[0];
			var u = new SpeechSynthesisUtterance(vt.querySelector('[data-vt-text]').value);
			if (v) { u.voice = v; u.lang = v.lang; }
			synth.speak(u);
		});
		vt.querySelector('[data-vt-stop]').addEventListener('click', function () { synth.cancel(); });
	}
})();
