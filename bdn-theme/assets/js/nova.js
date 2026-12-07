/* BDN Theme — फ्रन्टएन्ड (jQuery बिना) */
(function () {
	'use strict';
	var N = window.NOVA || { rest: '/wp-json/nova/v1/', wp: '/wp-json/wp/v2/', t: {}, ai: {} };
	['digits', 'views', 'post'].forEach(function (k) { N[k] = +N[k] || 0; });
	if (N.weather === '0' || N.weather === '') { N.weather = 0; }
	var T = N.t || {};
	var d = document, html = d.documentElement, body = d.body;
	var $ = function (s, c) { return (c || d).querySelector(s); };
	var $$ = function (s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); };
	var on = function (el, ev, fn, o) { if (el) { el.addEventListener(ev, fn, o || false); } };
	var store = {
		get: function (k, def) { try { var v = localStorage.getItem(k); return v === null ? def : JSON.parse(v); } catch (e) { return def; } },
		set: function (k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
	};
	var NE = '०१२३४५६७८९';
	function ne(s) { s = String(s); return N.digits ? s.replace(/[0-9]/g, function (x) { return NE[x]; }) : s; }
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function api(path, opt) {
		opt = opt || {};
		var h = { 'Accept': 'application/json' };
		if (opt.body) { h['Content-Type'] = 'application/json'; }
		if (N.nonce) { h['X-WP-Nonce'] = N.nonce; }
		return fetch((opt.wp ? N.wp : N.rest) + path, { method: opt.method || (opt.body ? 'POST' : 'GET'), headers: h, body: opt.body ? JSON.stringify(opt.body) : undefined, credentials: 'same-origin' })
			.then(function (r) { return r.json().then(function (j) { if (!r.ok) { throw new Error((j && j.message) || T.error); } return j; }); });
	}
	var toastTimer;
	function toast(msg) {
		var t = $('[data-toast]');
		if (!t) { return; }
		t.textContent = msg; t.hidden = false;
		clearTimeout(toastTimer);
		toastTimer = setTimeout(function () { t.hidden = true; }, 2400);
	}
	function lock(v) { body.classList.toggle('nv-lock', v); }

	/* ---------- डार्क मोड ---------- */
	$$('[data-theme-toggle]').forEach(function (b) {
		on(b, 'click', function () {
			var dark = html.getAttribute('data-theme') !== 'dark';
			html.setAttribute('data-theme', dark ? 'dark' : 'light');
			try { localStorage.setItem('nova-theme', dark ? 'dark' : 'light'); } catch (e) {}
		});
	});

	/* ---------- ड्रअर ---------- */
	var drawer = $('#nv-drawer');
	function drawerOpen(v) {
		if (!drawer) { return; }
		drawer.hidden = !v; lock(v);
		$$('[data-drawer]').forEach(function (b) { b.setAttribute('aria-expanded', v ? 'true' : 'false'); });
		if (v) { var i = $('input', drawer); if (i && window.innerWidth > 900) { i.focus(); } }
	}
	$$('[data-drawer]').forEach(function (b) { on(b, 'click', function () { drawerOpen(true); }); });
	$$('[data-drawer-close]').forEach(function (b) { on(b, 'click', function () { drawerOpen(false); }); });

	/* ---------- घडी ---------- */
	var clock = $('[data-clock]');
	if (clock) {
		var tick = function () {
			var n = new Date();
			var k = new Date(n.getTime() + (n.getTimezoneOffset() + 345) * 60000);
			clock.textContent = ne(('0' + k.getHours()).slice(-2) + ':' + ('0' + k.getMinutes()).slice(-2));
		};
		tick(); setInterval(tick, 20000);
	}

	/* ---------- मौसम (Open-Meteo) ---------- */
	var wx = $('[data-weather]');
	if (wx && N.weather) {
		var showWx = function (t) { $('[data-wx-t]', wx).textContent = ne(Math.round(t)) + '°'; wx.hidden = false; };
		var c = null;
		try { c = JSON.parse(sessionStorage.getItem('nova-wx') || 'null'); } catch (e) {}
		if (c && Date.now() - c.at < 1800000) { showWx(c.t); } else {
			fetch('https://api.open-meteo.com/v1/forecast?latitude=' + N.weather.lat + '&longitude=' + N.weather.lon + '&current=temperature_2m')
				.then(function (r) { return r.json(); })
				.then(function (j) { if (j && j.current) { showWx(j.current.temperature_2m); try { sessionStorage.setItem('nova-wx', JSON.stringify({ t: j.current.temperature_2m, at: Date.now() })); } catch (e) {} } })
				.catch(function () {});
		}
	}

	/* ---------- ब्रेकिङ बन्द ---------- */
	var br = $('[data-breaking]');
	if (br) {
		var bid = br.getAttribute('data-breaking');
		try { if (sessionStorage.getItem('nova-br-' + bid)) { br.hidden = true; } } catch (e) {}
		on($('[data-close-breaking]', br), 'click', function () { br.hidden = true; try { sessionStorage.setItem('nova-br-' + bid, 1); } catch (e) {} });
	}

	/* ---------- खोज (Ctrl+K) ---------- */
	var pal = $('[data-pal]'), palIn = $('[data-pal-input]'), palRes = $('[data-pal-res]'), palIdx = -1, palTimer;
	function palOpen(v) {
		if (!pal) { return; }
		pal.hidden = !v; lock(v);
		if (v) { setTimeout(function () { palIn.focus(); palIn.select(); }, 30); }
	}
	function palMark() { $$('a', palRes).forEach(function (a, i) { a.classList.toggle('is-active', i === palIdx); if (i === palIdx) { a.scrollIntoView({ block: 'nearest' }); } }); }
	$$('[data-open-search]').forEach(function (b) { on(b, 'click', function (e) { e.preventDefault(); drawerOpen(false); palOpen(true); }); });
	$$('[data-pal-close]').forEach(function (b) { on(b, 'click', function () { palOpen(false); }); });
	on(palIn, 'input', function () {
		var q = palIn.value.trim();
		clearTimeout(palTimer);
		var aiLink = $('[data-pal-ai]');
		if (aiLink && N.ai.page) { aiLink.href = N.ai.page + (q ? (N.ai.page.indexOf('?') > -1 ? '&' : '?') + 'q=' + encodeURIComponent(q) : ''); }
		if (q.length < 2) { palRes.innerHTML = ''; return; }
		palTimer = setTimeout(function () {
			api('search?per_page=8&type=post&subtype=post&search=' + encodeURIComponent(q), { wp: true }).then(function (r) {
				palIdx = -1;
				palRes.innerHTML = r.length ? r.map(function (x) { return '<a href="' + esc(x.url) + '"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 6l6 6-6 6"/></svg><span>' + x.title + '</span></a>'; }).join('') : '<p>' + esc(T.none) + '</p>';
			}).catch(function () {});
		}, 220);
	});
	on(palIn, 'keydown', function (e) {
		var items = $$('a', palRes);
		if (e.key === 'ArrowDown') { e.preventDefault(); palIdx = Math.min(items.length - 1, palIdx + 1); palMark(); }
		else if (e.key === 'ArrowUp') { e.preventDefault(); palIdx = Math.max(-1, palIdx - 1); palMark(); }
		else if (e.key === 'Enter' && palIdx > -1 && items[palIdx]) { e.preventDefault(); location.href = items[palIdx].href; }
	});
	on(d, 'keydown', function (e) {
		var tag = (e.target.tagName || '').toLowerCase();
		var typing = tag === 'input' || tag === 'textarea' || e.target.isContentEditable;
		if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); palOpen(pal && pal.hidden); }
		else if (e.key === '/' && !typing && pal) { e.preventDefault(); palOpen(true); }
		else if (e.key === 'Escape') { palOpen(false); drawerOpen(false); briefOpen(false); $$('[data-bell-pop]').forEach(function (p) { p.hidden = true; }); }
	});

	/* ---------- नयाँ समाचारको घण्टी ---------- */
	var bell = $('[data-bell]');
	if (bell) {
		var pop = $('[data-bell-pop]'), list = $('[data-bell-list]'), dot = $('[data-bell-n]');
		var seen = store.get('nova-seen', 0), fresh = [];
		if (!seen) { store.set('nova-seen', Date.now()); seen = Date.now(); }
		api('posts?per_page=8&_fields=id,title,link,date_gmt', { wp: true }).then(function (posts) {
			fresh = posts.filter(function (p) { return Date.parse(p.date_gmt + 'Z') > seen; });
			if (fresh.length) { dot.textContent = ne(fresh.length); dot.hidden = false; }
			list.innerHTML = (fresh.length ? fresh : posts.slice(0, 5)).map(function (p) {
				var m = Math.max(1, Math.round((Date.now() - Date.parse(p.date_gmt + 'Z')) / 60000));
				var ago = m < 60 ? ne(m) + ' मिनेट अगाडि' : (m < 1440 ? ne(Math.round(m / 60)) + ' घण्टा अगाडि' : '');
				return '<a href="' + esc(p.link) + '">' + p.title.rendered + (ago ? '<small>' + ago + '</small>' : '') + '</a>';
			}).join('') || '<p class="nv-pop__empty">' + esc(T.nonew) + '</p>';
		}).catch(function () {});
		on(bell, 'click', function (e) {
			e.stopPropagation();
			pop.hidden = !pop.hidden;
			bell.setAttribute('aria-expanded', pop.hidden ? 'false' : 'true');
			if (!pop.hidden) { store.set('nova-seen', Date.now()); dot.hidden = true; }
		});
		on(d, 'click', function (e) { if (!pop.hidden && !pop.contains(e.target)) { pop.hidden = true; } });
	}

	/* ---------- आवाजमा पढ्ने (Web Speech) ---------- */
	var synth = window.speechSynthesis, speaking = null;
	function pickVoice() {
		if (!synth) { return null; }
		var v = synth.getVoices();
		return v.filter(function (x) { return /^ne/i.test(x.lang); })[0] || v.filter(function (x) { return /^hi/i.test(x.lang); })[0] || null;
	}
	function chunks(text) {
		var parts = text.replace(/\s+/g, ' ').split(/(?<=[।?!\.])\s+/), out = [], cur = '';
		parts.forEach(function (p) {
			if ((cur + ' ' + p).length > 220 && cur) { out.push(cur); cur = p; } else { cur = cur ? cur + ' ' + p : p; }
		});
		if (cur) { out.push(cur); }
		return out;
	}
	function speak(text, btn) {
		if (!synth) { toast(T.error); return; }
		if (speaking === btn) { stopSpeak(); return; }
		stopSpeak();
		speaking = btn;
		btn.classList.add('is-on');
		var lbl = $('span', btn); if (lbl) { lbl.dataset.l = lbl.textContent; lbl.textContent = T.stop; }
		var v = pickVoice(), list = chunks(text), i = 0;
		var next = function () {
			if (speaking !== btn) { return; }
			if (i >= list.length) { stopSpeak(); return; }
			var u = new SpeechSynthesisUtterance(list[i++]);
			if (v) { u.voice = v; u.lang = v.lang; } else { u.lang = 'ne-NP'; }
			u.rate = 0.95; u.onend = next; u.onerror = next;
			synth.speak(u);
		};
		next();
	}
	function stopSpeak() {
		if (synth) { synth.cancel(); }
		if (speaking) {
			speaking.classList.remove('is-on');
			var lbl = $('span', speaking); if (lbl && lbl.dataset.l) { lbl.textContent = lbl.dataset.l; }
		}
		speaking = null;
	}
	if (synth) { synth.getVoices(); }
	$$('[data-listen]').forEach(function (b) {
		on(b, 'click', function () {
			var t = $('.nv-ahead__title'), c = $('[data-content]');
			speak((t ? t.textContent + '। ' : '') + (c ? c.innerText : ''), b);
		});
	});

	/* ---------- AI ब्रिफिङ ---------- */
	var briefCache = null;
	function loadBrief() {
		if (briefCache) { return Promise.resolve(briefCache); }
		return api('brief').then(function (r) { briefCache = r; return r; });
	}
	function bindBriefListen(scope) {
		var b = $('[data-brief-listen]', scope);
		on(b, 'click', function () {
			var txt = $$('.nv-brief__list p', scope).map(function (p) { return p.childNodes[0] ? p.childNodes[0].textContent : p.textContent; }).join('। ');
			speak(txt, b);
		});
	}
	$$('[data-brief]').forEach(function (el) {
		if (el.hasAttribute('data-ready')) { bindBriefListen(el); return; }
		var io = new IntersectionObserver(function (en) {
			if (!en[0].isIntersecting) { return; }
			io.disconnect();
			loadBrief().then(function (r) { if (r.html) { el.innerHTML = r.html; bindBriefListen(el); } else { el.closest('.nv-sec').hidden = true; } }).catch(function () { el.closest('.nv-sec').hidden = true; });
		}, { rootMargin: '300px' });
		io.observe(el);
	});
	var bmodal = $('[data-brief-modal]');
	function briefOpen(v) {
		if (!bmodal) { return; }
		bmodal.hidden = !v; lock(v);
		if (!v) { return; }
		var tgt = $('[data-brief-target]', bmodal);
		if (!tgt.innerHTML) { tgt.innerHTML = '<span class="nv-shimmer"></span><span class="nv-shimmer"></span><span class="nv-shimmer nv-shimmer--s"></span>'; }
		loadBrief().then(function (r) { tgt.innerHTML = r.html || ('<p>' + esc(T.none) + '</p>'); bindBriefListen(tgt); }).catch(function () { tgt.innerHTML = '<p>' + esc(T.error) + '</p>'; });
	}
	$$('[data-open-brief]').forEach(function (b) { on(b, 'click', function () { drawerOpen(false); briefOpen(true); }); });
	$$('[data-brief-close]').forEach(function (b) { on(b, 'click', function () { briefOpen(false); stopSpeak(); }); });
	$$('[data-href]').forEach(function (b) { on(b, 'click', function () { location.href = b.getAttribute('data-href'); }); });

	/* ---------- समाचार पेज ---------- */
	var prog = $('[data-progress]'), art = $('[data-content]');
	var toTop = $('[data-totop]');
	var ticking = false;
	on(window, 'scroll', function () {
		if (ticking) { return; }
		ticking = true;
		requestAnimationFrame(function () {
			ticking = false;
			if (prog && art) {
				var r = art.getBoundingClientRect(), h = r.height - window.innerHeight * 0.6;
				prog.style.transform = 'scaleX(' + Math.max(0, Math.min(1, -r.top / (h > 0 ? h : 1))) + ')';
			}
			if (toTop) { toTop.hidden = window.scrollY < 900; }
		});
	}, { passive: true });
	on(toTop, 'click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });

	/* अक्षर आकार */
	$$('[data-fs]').forEach(function (b) {
		on(b, 'click', function () {
			var cur = parseFloat(getComputedStyle(html).getPropertyValue('--fsm')) || 1;
			cur = Math.max(0.85, Math.min(1.35, cur + parseFloat(b.getAttribute('data-fs')) * 0.08));
			html.style.setProperty('--fsm', cur.toFixed(2));
			try { localStorage.setItem('nova-fs', cur.toFixed(2)); } catch (e) {}
		});
	});

	/* पढाइ गणना */
	if (N.post && N.views) {
		setTimeout(function () {
			api('view/' + N.post, { method: 'POST', body: {} }).then(function (r) {
				var v = $('[data-views]'); if (v && r.views) { $('b', v).textContent = r.label; v.hidden = false; }
			}).catch(function () {});
		}, 1500);
	}

	/* सेयर */
	if (navigator.share && window.matchMedia('(pointer: coarse)').matches) { html.classList.add('nv-can-share'); }
	on(d, 'click', function (e) {
		var c = e.target.closest('[data-copy]');
		if (c && !c.closest('.nova-wrap')) {
			e.preventDefault();
			var txt = c.getAttribute('data-copy');
			(navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject()).then(function () { toast(T.copied); }).catch(function () { window.prompt('', txt); });
		}
		var s = e.target.closest('[data-native-share]');
		if (s && navigator.share) { navigator.share({ title: d.title, url: location.href }).catch(function () {}); }
	});

	/* पछि पढ्न सेभ */
	function savedList() { return store.get('nova-saved', []); }
	$$('[data-bookmark]').forEach(function (b) {
		var id = parseInt(b.getAttribute('data-bookmark'), 10);
		var mark = function () { var isOn = savedList().some(function (x) { return x.id === id; }); b.setAttribute('aria-pressed', isOn ? 'true' : 'false'); };
		mark();
		on(b, 'click', function () {
			var l = savedList(), i = l.findIndex(function (x) { return x.id === id; });
			if (i > -1) { l.splice(i, 1); toast(T.unsaved); } else {
				var img = $('meta[property="og:image"]');
				var t = $('.nv-ahead__title');
				l.unshift({ id: id, t: t ? t.textContent : d.title, u: location.href.split('#')[0], i: img ? img.content : '', at: Date.now() });
				toast(T.saved);
			}
			store.set('nova-saved', l.slice(0, 100)); mark();
		});
	});
	$$('[data-saved-list]').forEach(function (box) {
		var render = function () {
			var l = savedList();
			box.innerHTML = l.length ? l.map(function (x) {
				return '<article class="nv-card nv-card--row"><a class="nv-card__media" href="' + esc(x.u) + '">' + (x.i ? '<img src="' + esc(x.i) + '" alt="" loading="lazy">' : '<span class="nv-ph">✦</span>') + '</a><div class="nv-card__body"><h3 class="nv-card__title"><a href="' + esc(x.u) + '">' + esc(x.t) + '</a></h3><button type="button" class="nv-saved__rm" data-rm="' + x.id + '">हटाउनुहोस्</button></div></article>';
			}).join('') : '<p class="nv-muted">' + esc(T.nosave) + '</p>';
		};
		render();
		on(box, 'click', function (e) {
			var rm = e.target.closest('[data-rm]');
			if (!rm) { return; }
			store.set('nova-saved', savedList().filter(function (x) { return String(x.id) !== rm.getAttribute('data-rm'); }));
			render();
		});
	});

	/* प्रतिक्रिया */
	$$('[data-react]').forEach(function (box) {
		var id = box.getAttribute('data-react'), mine = store.get('nova-r-' + id, '');
		var paint = function (r) {
			$$('[data-r]', box).forEach(function (b) {
				var k = b.getAttribute('data-r');
				b.classList.toggle('is-mine', k === mine);
				if (r) { var n = r.counts[k] || 0; $('[data-n]', b).textContent = ne(n); b.style.setProperty('--p', (r.total ? Math.round(n * 100 / r.total) : 0) + '%'); }
			});
		};
		paint();
		$$('[data-r]', box).forEach(function (b) {
			on(b, 'click', function () {
				if (mine) { toast('तपाईंले प्रतिक्रिया दिइसक्नुभयो'); return; }
				mine = b.getAttribute('data-r'); store.set('nova-r-' + id, mine);
				api('react', { body: { id: id, r: mine } }).then(paint).catch(function () { toast(T.error); });
			});
		});
	});

	/* AI सारांश */
	$$('[data-sum-toggle]').forEach(function (b) {
		on(b, 'click', function () {
			var s = b.closest('.nv-sum'), c = s.classList.toggle('is-collapsed');
			b.setAttribute('aria-expanded', c ? 'false' : 'true');
		});
	});
	var pend = $('[data-summary-pending]');
	if (pend) {
		api('summary/' + pend.getAttribute('data-summary')).then(function (r) {
			if (!r.points || !r.points.length) { return; }
			$('.nv-sum__list', pend).innerHTML = r.points.map(function (p) { return '<li>' + esc(p) + '</li>'; }).join('');
			var badge = $('.nv-ai-badge', pend); if (badge) { badge.lastChild.textContent = 'AI सारांश'; }
			if (r.note && !$('.nv-sum__note', pend)) { pend.insertAdjacentHTML('beforeend', '<p class="nv-sum__note">' + esc(r.note) + '</p>'); }
			pend.classList.remove('is-pending');
		}).catch(function () { pend.classList.remove('is-pending'); });
	}

	/* AI अनुवाद */
	$$('[data-translate]').forEach(function (b) {
		var box = $('[data-tr-box]'), loaded = false;
		on(b, 'click', function () {
			if (!box) { return; }
			if (!box.hidden && loaded) { box.hidden = true; b.classList.remove('is-on'); return; }
			box.hidden = false; b.classList.add('is-on');
			if (loaded) { return; }
			box.innerHTML = '<span class="nv-ai-badge">✦ AI · English</span><span class="nv-shimmer"></span><span class="nv-shimmer"></span><span class="nv-shimmer nv-shimmer--s"></span>';
			api('translate/' + b.getAttribute('data-translate')).then(function (r) {
				loaded = true;
				box.innerHTML = '<span class="nv-ai-badge">✦ AI · English</span>' + (r.title ? '<h2 lang="en">' + esc(r.title) + '</h2>' : '') + r.paras.map(function (p) { return '<p lang="en">' + esc(p) + '</p>'; }).join('') + '<p class="nv-tr__note">' + esc(r.note) + '</p>';
				box.scrollIntoView({ behavior: 'smooth', block: 'start' });
			}).catch(function (e) { box.innerHTML = '<p>' + esc(e.message || T.error) + '</p>'; });
		});
	});

	/* AI जवाफ देखाउने */
	function answerHTML(r) {
		var src = r.sources || [];
		var text = esc(r.answer || '').replace(/\[(\d+)\]/g, function (m, n) {
			var s = src[parseInt(n, 10) - 1];
			return s ? '<sup><a href="' + esc(s.url) + '" title="' + esc(s.title) + '">' + ne(n) + '</a></sup>' : '';
		});
		if (src.length) {
			text += '<div class="nv-msg__src">' + src.slice(0, 5).map(function (s) { return '<a href="' + esc(s.url) + '"><b>' + ne(s.n) + '</b><span>' + esc(s.title) + '</span></a>'; }).join('') + '</div>';
		}
		if (r.note) { text += '<small class="nv-msg__note">' + esc(r.note) + '</small>'; }
		return text;
	}
	function chatBox(root, opts) {
		var log = $(opts.log, root), form = $(opts.form, root), hist = [];
		if (!form) { return; }
		var input = form.querySelector('input,textarea'), btn = form.querySelector('button');
		var ask = function (q) {
			q = (q || '').trim();
			if (!q) { return; }
			root.classList.add('has-msgs');
			log.insertAdjacentHTML('beforeend', '<div class="nv-msg nv-msg--me">' + esc(q) + '</div>');
			var typing = d.createElement('div');
			typing.className = 'nv-msg nv-msg--ai is-typing';
			typing.innerHTML = '<i></i><i></i><i></i>';
			log.appendChild(typing);
			btn.disabled = true; input.value = ''; input.style.height = '';
			typing.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
			var payload = { q: q, history: hist.slice(-4) };
			if (opts.id) { payload.id = opts.id; }
			api('ask', { body: payload }).then(function (r) {
				typing.classList.remove('is-typing');
				typing.innerHTML = answerHTML(r);
				hist.push({ role: 'user', content: q }, { role: 'assistant', content: r.answer });
			}).catch(function (e) {
				typing.classList.remove('is-typing');
				typing.textContent = e.message || T.error;
			}).then(function () { btn.disabled = false; });
		};
		on(form, 'submit', function (e) { e.preventDefault(); ask(input.value); });
		if (input.tagName === 'TEXTAREA') {
			on(input, 'keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); ask(input.value); } });
			on(input, 'input', function () { input.style.height = 'auto'; input.style.height = Math.min(160, input.scrollHeight) + 'px'; });
		}
		$$(opts.chip, root).forEach(function (c) { on(c, 'click', function () { ask(c.textContent); }); });
		return ask;
	}
	$$('[data-ask]').forEach(function (box) { chatBox(box, { log: '[data-ask-log]', form: '[data-ask-form]', chip: '[data-ask-q]', id: parseInt(box.getAttribute('data-ask'), 10) }); });
	$$('[data-chat]').forEach(function (box) {
		var ask = chatBox(box, { log: '[data-chat-log]', form: '[data-chat-form]', chip: '[data-chat-q]' });
		var q = new URLSearchParams(location.search).get('q');
		if (q && ask) { ask(q); }
	});
	var aisr = $('[data-ai-search]');
	if (aisr) {
		api('aisearch?q=' + encodeURIComponent(aisr.getAttribute('data-ai-search'))).then(function (r) {
			$('[data-ai-search-out]', aisr).innerHTML = answerHTML(r);
		}).catch(function () { aisr.hidden = true; });
	}

	/* ---------- थप समाचार ---------- */
	$$('[data-loadmore]').forEach(function (b) {
		on(b, 'click', function () {
			var url = b.getAttribute('data-loadmore'), lbl = b.innerHTML;
			b.disabled = true; b.textContent = T.loading;
			fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (h) {
				var doc = new DOMParser().parseFromString(h, 'text/html');
				var items = $('[data-items]', doc), tgt = $('[data-items]');
				if (items && tgt) { Array.prototype.forEach.call(items.children, function (c) { tgt.appendChild(d.importNode(c, true)); }); }
				var nb = $('[data-loadmore]', doc);
				if (nb) { b.setAttribute('data-loadmore', nb.getAttribute('data-loadmore')); b.innerHTML = lbl; b.disabled = false; }
				else { b.textContent = T.end; }
				if (history.replaceState) { history.replaceState(null, '', url); }
			}).catch(function () { b.innerHTML = lbl; b.disabled = false; toast(T.error); });
		});
	});

	/* ---------- स्लाइडर ---------- */
	$$('[data-slide]').forEach(function (b) {
		on(b, 'click', function () {
			var sec = b.closest('.nv-wrap'), sl = sec && $('[data-slider]', sec);
			if (sl) { sl.scrollBy({ left: parseInt(b.getAttribute('data-slide'), 10) * sl.clientWidth * 0.8, behavior: 'smooth' }); }
		});
	});

	/* ---------- ट्याब विजेट ---------- */
	$$('[data-tabs]').forEach(function (t) {
		var tabs = $$('[role=tab]', t);
		tabs.forEach(function (tab) {
			on(tab, 'click', function () {
				tabs.forEach(function (x) { x.setAttribute('aria-selected', x === tab ? 'true' : 'false'); var p = d.getElementById(x.getAttribute('aria-controls')); if (p) { p.hidden = x !== tab; } });
			});
		});
	});

	/* ---------- मतदान ---------- */
	$$('[data-poll]').forEach(function (p) {
		var key = 'nova-poll-' + p.getAttribute('data-poll'), mine = store.get(key, null);
		var paint = function (r) {
			p.classList.add('is-voted');
			$$('[data-poll-i]', p).forEach(function (b, i) {
				b.disabled = true;
				b.classList.toggle('is-mine', String(i) === String(mine));
				if (r) { b.style.setProperty('--p', r.pct[i] + '%'); $('[data-pct]', b).textContent = ne(r.pct[i]) + '%'; }
			});
			if (r) { $('[data-poll-total]', p).textContent = r.label; }
		};
		if (mine !== null) { paint(); }
		$$('[data-poll-i]', p).forEach(function (b) {
			on(b, 'click', function () {
				if (mine !== null) { return; }
				mine = b.getAttribute('data-poll-i'); store.set(key, mine);
				api('poll', { body: { i: parseInt(mine, 10) } }).then(paint).catch(function (e) { toast(e.message); });
			});
		});
	});

	/* ---------- मिति रूपान्तरण ---------- */
	$$('[data-conv-form]').forEach(function (f) {
		on(f, 'submit', function (e) {
			e.preventDefault();
			var out = $('[data-conv-out]', f), mode = f.getAttribute('data-conv-form'), q;
			if (mode === 'bs') { q = 'bs=' + f.y.value + '-' + f.m.value + '-' + f.d.value; } else { q = 'ad=' + f.date.value; }
			out.textContent = '…';
			api('date?' + q).then(function (r) { out.textContent = mode === 'bs' ? r.ne + ' (' + r.text + ')' : r.text; }).catch(function (er) { out.textContent = er.message; });
		});
	});

	/* ---------- फारम ---------- */
	$$('[data-form]').forEach(function (f) {
		on(f, 'submit', function (e) {
			e.preventDefault();
			var msg = $('[data-form-msg]', f), btn = $('button[type=submit]', f), data = {};
			new FormData(f).forEach(function (v, k) { data[k] = v; });
			btn.disabled = true; msg.className = 'nv-form__msg'; msg.textContent = T.loading;
			api(f.getAttribute('data-form') === 'subscribe' ? 'subscribe' : 'contact', { body: data }).then(function (r) {
				msg.textContent = r.msg; msg.classList.add('is-ok'); f.reset();
			}).catch(function (er) { msg.textContent = er.message; msg.classList.add('is-err'); }).then(function () { btn.disabled = false; });
		});
	});

	/* ---------- साइडबार: स्क्रिनमा अटाए मात्र टाँसिने ---------- */
	var sides = $$('.nv-side__in');
	function fitSide() {
		sides.forEach(function (s) { s.classList.toggle('is-sticky', window.innerWidth > 980 && s.offsetHeight < window.innerHeight - 110); });
	}
	if (sides.length) { fitSide(); on(window, 'resize', fitSide); on(window, 'load', fitSide); }

	/* ---------- अन्य ---------- */
	$$('[data-ad-close]').forEach(function (b) { on(b, 'click', function () { b.parentNode.hidden = true; }); });
	on(window, 'pagehide', stopSpeak);
})();
