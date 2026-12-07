/* BDN Theme — टुल्सको फ्रन्टएन्ड (लाइभ, स्टोरी, भिडियो, ई-पेपर, मतदान, विज्ञापन, रिडर, PWA) */
(function () {
	'use strict';
	var B = window.BDN || {}, d = document, w = window;
	['digits', 'ads', 'reader', 'pwa'].forEach(function (k) { if (B[k] === '0' || B[k] === '' || B[k] === undefined) { B[k] = 0; } });
	B.digits = +B.digits; B.ads = +B.ads;
	function $(s, c) { return (c || d).querySelector(s); }
	function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }
	function on(el, ev, fn, o) { if (el) { el.addEventListener(ev, fn, o || false); } }
	var ND = '०१२३४५६७८९';
	function nd(x) { x = String(x); return B.digits ? x.replace(/[0-9]/g, function (n) { return ND[n]; }) : x; }
	function post(path, data) {
		return fetch(B.rest + path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data), credentials: 'same-origin' }).then(function (r) { return r.json(); });
	}
	function lockScroll(onOff) { d.documentElement.classList.toggle('nv-lock', onOff); }
	function overlay(cls, html) {
		var o = d.createElement('div');
		o.className = 'nv-ov ' + cls;
		o.setAttribute('role', 'dialog');
		o.setAttribute('aria-modal', 'true');
		o.innerHTML = html;
		d.body.appendChild(o);
		lockScroll(true);
		var close = function () { o.remove(); lockScroll(false); d.removeEventListener('keydown', esc); };
		var esc = function (e) { if (e.key === 'Escape') { close(); } };
		d.addEventListener('keydown', esc);
		on(o, 'click', function (e) { if (e.target === o || e.target.closest('[data-ov-close]')) { close(); } });
		o._close = close;
		return o;
	}

	/* ---------- ट्याब ---------- */
	$$('[data-nv-tabs]').forEach(function (t) {
		$$('[data-tab]', t).forEach(function (b) {
			on(b, 'click', function () {
				$$('[data-tab]', t).forEach(function (x) { x.classList.toggle('is-on', x === b); });
				$$('[data-pane]', t).forEach(function (p) { p.hidden = p.getAttribute('data-pane') !== b.getAttribute('data-tab'); });
			});
		});
	});

	/* ---------- लाइभ अपडेट ---------- */
	$$('[data-live]').forEach(function (box) {
		if (box.hasAttribute('data-ended')) { return; }
		var id = box.getAttribute('data-live'), last = +box.getAttribute('data-last') || 0, every = (+box.getAttribute('data-poll') || 30) * 1000;
		var list = $('[data-live-list]', box), newBtn = $('[data-live-new]', box), timer = null;
		function tick() {
			if (d.hidden) { return; }
			fetch(B.rest + 'live/' + id + '?since=' + last + '&_=' + Date.now(), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
				if (!r || !r.html) { return; }
				if (r.html.length) {
					var tmp = d.createElement('div');
					tmp.innerHTML = r.html.join('');
					var items = $$('.nv-lu__e', tmp);
					items.reverse().forEach(function (el) { el.classList.add('is-new'); list.insertBefore(el, list.firstChild); });
					last = r.last;
					var hb = $('.nv-lu__head b', box); if (hb) { hb.textContent = r.label; }
					var ago = $('[data-live-ago]', box); if (ago) { ago.textContent = 'अन्तिम: भर्खरै'; }
					if (list.getBoundingClientRect().top < 0) { newBtn.hidden = false; }
				}
				if (!r.on) { clearInterval(timer); box.classList.remove('is-on'); var dot = $('.nv-lu__dot', box); if (dot) { dot.className = 'nv-lu__dot is-end'; dot.textContent = 'लाइभ सकियो'; } }
			}).catch(function () {});
		}
		timer = setInterval(tick, every);
		on(d, 'visibilitychange', function () { if (!d.hidden) { tick(); } });
		on(newBtn, 'click', function () { newBtn.hidden = true; box.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
	});

	/* ---------- Stories & Reels ---------- */
	$$('[data-stories]').forEach(function (wrap) {
		var js = $('[data-stories-json]', wrap), data = [];
		try { data = JSON.parse(js.textContent); } catch (e) { return; }
		$$('[data-story]', wrap).forEach(function (b) {
			on(b, 'click', function () { openStory(data, +b.getAttribute('data-story')); b.classList.add('is-seen'); });
		});
	});
	function openStory(data, si) {
		var o = overlay('nv-sv', '<div class="nv-sv__box"><div class="nv-sv__bars"></div><div class="nv-sv__top"><b></b><small></small><button type="button" data-ov-close aria-label="बन्द">✕</button></div><div class="nv-sv__stage"></div><button type="button" class="nv-sv__nav nv-sv__nav--p" aria-label="अघिल्लो"></button><button type="button" class="nv-sv__nav nv-sv__nav--n" aria-label="अर्को"></button><a class="nv-sv__link" hidden>थप पढ्नुहोस् ↗</a></div>');
		var bars = $('.nv-sv__bars', o), stage = $('.nv-sv__stage', o), link = $('.nv-sv__link', o), timer = null, start = 0, dur = 5000, paused = false, left = 0, cur = 0;
		function story() { return data[si]; }
		function render() {
			var s = story();
			$('.nv-sv__top b', o).textContent = s.title;
			$('.nv-sv__top small', o).textContent = s.ago;
			bars.innerHTML = s.slides.map(function () { return '<i><span></span></i>'; }).join('');
			if (s.link) { link.hidden = false; link.href = s.link; } else { link.hidden = true; }
			show(0);
		}
		function show(i) {
			clearTimeout(timer);
			cur = i;
			var s = story().slides[i];
			$$('i', bars).forEach(function (b, j) { var sp = $('span', b); sp.style.transition = 'none'; sp.style.width = j < i ? '100%' : '0'; });
			stage.innerHTML = '';
			if (s.type === 'img') {
				stage.innerHTML = '<img src="' + s.src + '" alt="">' + (s.cap ? '<p class="nv-sv__cap"></p>' : '');
				if (s.cap) { $('.nv-sv__cap', stage).textContent = s.cap; }
				run(5000);
			} else if (s.type === 'video') {
				var v = d.createElement('video');
				v.src = s.src; v.autoplay = true; v.playsInline = true; v.muted = false;
				stage.appendChild(v);
				v.play().catch(function () { v.muted = true; v.play(); });
				v.addEventListener('loadedmetadata', function () { run((v.duration || 15) * 1000); });
				v.addEventListener('ended', next);
			} else {
				stage.innerHTML = '<iframe src="' + s.src + '" allow="autoplay; encrypted-media" allowfullscreen></iframe>';
				run(30000);
			}
		}
		function run(ms) {
			dur = ms; left = ms; start = Date.now();
			var sp = $$('i span', bars)[cur];
			requestAnimationFrame(function () { sp.style.transition = 'width ' + ms + 'ms linear'; sp.style.width = '100%'; });
			timer = setTimeout(next, ms);
		}
		function next() {
			if (cur + 1 < story().slides.length) { show(cur + 1); return; }
			if (si + 1 < data.length) { si++; render(); return; }
			o._close();
		}
		function prev() {
			if (cur > 0) { show(cur - 1); return; }
			if (si > 0) { si--; render(); }
		}
		on($('.nv-sv__nav--n', o), 'click', next);
		on($('.nv-sv__nav--p', o), 'click', prev);
		on(d, 'keydown', function k(e) { if (!o.isConnected) { d.removeEventListener('keydown', k); return; } if (e.key === 'ArrowRight') { next(); } if (e.key === 'ArrowLeft') { prev(); } });
		var sx = 0;
		on(stage, 'touchstart', function (e) { sx = e.touches[0].clientX; paused = true; clearTimeout(timer); left = dur - (Date.now() - start); }, { passive: true });
		on(stage, 'touchend', function (e) {
			var dx = e.changedTouches[0].clientX - sx;
			if (dx < -50) { next(); } else if (dx > 50) { prev(); } else if (paused) { start = Date.now() - (dur - left); timer = setTimeout(next, left); }
			paused = false;
		});
		render();
	}

	/* ---------- भिडियो पप-अप र प्लेयर ---------- */
	function playerHtml(type, src) {
		if (type === 'file') { return '<video src="' + src + '" controls autoplay playsinline></video>'; }
		if (type === 'link') { return '<p><a class="nv-btn" href="' + src + '" target="_blank" rel="noopener">भिडियो हेर्नुहोस् ↗</a></p>'; }
		return '<iframe src="' + src + '" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>';
	}
	on(d, 'click', function (e) {
		var b = e.target.closest('[data-video]');
		if (b) {
			e.preventDefault();
			var o = overlay('nv-vm', '<div class="nv-vm__box"><div class="nv-vm__top"><b></b><button type="button" data-ov-close aria-label="बन्द">✕</button></div><div class="nv-vm__frame">' + playerHtml(b.getAttribute('data-video-type'), b.getAttribute('data-video')) + '</div></div>');
			$('.nv-vm__top b', o).textContent = b.getAttribute('data-video-title') || '';
			return;
		}
		var p = e.target.closest('[data-player]');
		if (p && !p.classList.contains('is-on')) {
			p.classList.add('is-on');
			p.innerHTML = playerHtml('embed', p.getAttribute('data-player'));
		}
	});
	function loadHls(cb) {
		if (w.Hls) { cb(); return; }
		var s = d.createElement('script'); s.src = B.hls; s.onload = cb; d.head.appendChild(s);
	}
	$$('video[data-hls]').forEach(function (v) {
		var src = v.getAttribute('data-hls');
		if (v.canPlayType('application/vnd.apple.mpegurl')) { v.src = src; return; }
		on(v, 'play', function once() {
			v.removeEventListener('play', once);
			loadHls(function () { if (w.Hls && w.Hls.isSupported()) { var h = new w.Hls(); h.loadSource(src); h.attachMedia(v); v.play(); } });
		});
		v.controls = true;
		v.addEventListener('click', function () { if (!v.src && !v._h) { v._h = 1; v.play().catch(function () {}); } });
	});

	/* ---------- तैरने रेडियो ---------- */
	$$('[data-fradio]').forEach(function (f) {
		var a = $('audio', f), b = $('[data-fradio-btn]', f), st = $('[data-fradio-state]', f);
		on(b, 'click', function () {
			if (a.paused) { st.textContent = 'जोडिँदै…'; a.play().then(function () { f.classList.add('is-on'); st.textContent = 'बजिरहेको · रोक्न थिच्नुहोस्'; }).catch(function () { st.textContent = 'स्ट्रिम चलेन'; }); } else { a.pause(); f.classList.remove('is-on'); st.textContent = 'लाइभ सुन्नुहोस्'; }
		});
	});

	/* ---------- ई-पेपर ---------- */
	$$('[data-epaper]').forEach(function (ep) {
		var book = $('[data-ep-book]', ep);
		if (!book) { return; }
		var pages = $$('.nv-ep__pg', book), total = pages.length, cur = 1, n = $('[data-ep-n]', ep);
		function spread() { return w.innerWidth >= 900 && total > 1 ? 2 : 1; }
		function go(p, dir) {
			var s = spread();
			if (s === 2 && p > 1 && p % 2 === 1) { p--; } // जोडी पाना: १ एक्लै, त्यसपछि २-३, ४-५
			p = Math.max(1, Math.min(total, p));
			cur = p;
			pages.forEach(function (pg, i) {
				var k = i + 1, vis = s === 1 ? k === p : (p === 1 ? k === 1 : (k === p || k === p + 1));
				pg.classList.toggle('is-on', vis);
				pg.classList.toggle('is-left', s === 2 && vis && p !== 1 && k === p);
				if (vis && dir) { pg.classList.remove('flip-n', 'flip-p'); void pg.offsetWidth; pg.classList.add(dir > 0 ? 'flip-n' : 'flip-p'); }
				var img = $('img', pg); if (vis && img && img.loading === 'lazy') { img.loading = 'eager'; }
			});
			book.classList.toggle('is-spread', s === 2 && p !== 1);
			var lastShown = s === 2 && p !== 1 ? Math.min(total, p + 1) : p;
			if (n) { n.textContent = nd(p === lastShown ? p : p + '-' + lastShown) + ' / ' + nd(total); }
			$$('[data-ep-go]', ep).forEach(function (t) { var g = +t.getAttribute('data-ep-go'); t.classList.toggle('is-on', g >= p && g <= lastShown); });
		}
		function step(dir) {
			var s = spread();
			if (s === 1) { go(cur + dir, dir); return; }
			if (dir > 0) { go(cur === 1 ? 2 : cur + 2, 1); } else { go(cur <= 2 ? 1 : cur - 2, -1); }
		}
		on($('[data-ep-next]', ep), 'click', function () { step(1); });
		on($('[data-ep-prev]', ep), 'click', function () { step(-1); });
		$$('[data-ep-go]', ep).forEach(function (t) { on(t, 'click', function () { go(+t.getAttribute('data-ep-go'), +t.getAttribute('data-ep-go') > cur ? 1 : -1); book.scrollIntoView({ behavior: 'smooth', block: 'start' }); }); });
		on($('[data-ep-full]', ep), 'click', function () { if (ep.requestFullscreen) { ep.requestFullscreen(); } });
		on(d, 'keydown', function (e) { if (!ep.matches(':hover') && d.fullscreenElement !== ep) { return; } if (e.key === 'ArrowRight') { step(1); } if (e.key === 'ArrowLeft') { step(-1); } });
		var sx = 0;
		on(book, 'touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
		on(book, 'touchend', function (e) { var dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 50) { step(dx < 0 ? 1 : -1); } });
		on(book, 'click', function (e) {
			var img = e.target.closest('img');
			if (!img) { return; }
			var o = overlay('nv-zoom', '<button type="button" data-ov-close aria-label="बन्द">✕</button><img src="' + img.getAttribute('data-full') + '" alt="">');
			var z = $('img', o);
			on(z, 'click', function () { z.classList.toggle('is-z'); });
		});
		on(w, 'resize', function () { go(cur); });
		go(1);
	});

	/* ---------- मतदान ---------- */
	$$('[data-bdnpoll]').forEach(function (box) {
		if (box.hasAttribute('data-closed')) { return; }
		var id = box.getAttribute('data-bdnpoll'), key = 'bdn-poll-' + id;
		function paint(r) {
			box.classList.add('is-voted');
			$$('[data-poll-i]', box).forEach(function (b, i) { var p = r.pct[i] || 0; b.style.setProperty('--p', p + '%'); $('[data-pct]', b).textContent = nd(p) + '%'; });
			var t = $('[data-poll-total]', box); if (t) { t.textContent = r.label; }
		}
		var saved = null;
		try { saved = JSON.parse(localStorage.getItem(key) || 'null'); } catch (e) {}
		if (saved && saved.pct) { paint(saved); $$('[data-poll-i]', box)[saved.mine] && $$('[data-poll-i]', box)[saved.mine].classList.add('is-mine'); }
		$$('[data-poll-i]', box).forEach(function (b) {
			on(b, 'click', function () {
				if (box.classList.contains('is-busy')) { return; }
				var i = +b.getAttribute('data-poll-i');
				box.classList.add('is-busy');
				post('poll', { id: +id, i: i }).then(function (r) {
					box.classList.remove('is-busy');
					if (!r || !r.pct) { return; }
					paint(r); b.classList.add('is-mine');
					r.mine = i;
					try { localStorage.setItem(key, JSON.stringify(r)); } catch (e) {}
				}).catch(function () { box.classList.remove('is-busy'); });
			});
		});
	});

	/* ---------- विज्ञापन गणना ---------- */
	if (B.ads && 'IntersectionObserver' in w) {
		var seen = [], q = [], flush = null;
		var send = function () { if (!q.length) { return; } var body = JSON.stringify({ ids: q.splice(0), t: 'v' }); if (navigator.sendBeacon) { navigator.sendBeacon(B.rest + 'ad', new Blob([body], { type: 'application/json' })); } else { post('ad', JSON.parse(body)); } };
		var io = new IntersectionObserver(function (en) {
			en.forEach(function (x) {
				if (!x.isIntersecting) { return; }
				var id = +x.target.getAttribute('data-bdn-ad');
				io.unobserve(x.target);
				if (seen.indexOf(id) > -1) { return; }
				seen.push(id); q.push(id);
				clearTimeout(flush); flush = setTimeout(send, 1500);
			});
		}, { threshold: 0.5 });
		$$('[data-bdn-ad]').forEach(function (a) { io.observe(a); });
		on(d, 'click', function (e) {
			var a = e.target.closest('[data-bdn-ad] a');
			if (!a) { return; }
			var id = +a.closest('[data-bdn-ad]').getAttribute('data-bdn-ad'), body = JSON.stringify({ ids: [id], t: 'c' });
			if (navigator.sendBeacon) { navigator.sendBeacon(B.rest + 'ad', new Blob([body], { type: 'application/json' })); }
		});
		on(w, 'pagehide', send);
	}

	/* ---------- Voice Studio: रेकर्ड/AI आवाज भएको समाचार ---------- */
	if (B.reader && B.reader.audio && $('[data-content]')) {
		var vbar = d.createElement('div'), va = new Audio(B.reader.audio), vrate = B.reader.rate || 1;
		va.preload = 'none';
		vbar.className = 'nv-reader nv-reader--audio';
		vbar.innerHTML = '<button type="button" class="nv-reader__p" data-r-play aria-label="सुन्नुहोस्"><svg viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M8 5v14l11-7z"/></svg></button><div class="nv-reader__m"><b></b><span class="nv-reader__bar"><i></i></span></div><button type="button" class="nv-reader__r" data-r-rate>' + nd(vrate.toFixed(1)) + 'x</button><button type="button" class="nv-reader__x" data-r-close aria-label="बन्द">✕</button>';
		$('b', vbar).textContent = B.reader.label || 'समाचार सुन्नुहोस्';
		d.body.appendChild(vbar);
		setTimeout(function () { vbar.classList.add('is-in'); }, 1200);
		var vicon = function () { $('[data-r-play]', vbar).innerHTML = va.paused ? '<svg viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>' : '<svg viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>'; vbar.classList.toggle('is-on', !va.paused); };
		var vtoggle = function () { va.playbackRate = vrate; if (va.paused) { va.play().catch(function () {}); } else { va.pause(); } };
		on(va, 'play', vicon); on(va, 'pause', vicon);
		on(va, 'ended', function () { vicon(); $('b', vbar).textContent = 'सकियो — फेरि सुन्न थिच्नुहोस्'; });
		on(va, 'timeupdate', function () {
			if (va.duration) { $('.nv-reader__bar i', vbar).style.width = Math.round(va.currentTime * 100 / va.duration) + '%'; }
			var s = Math.floor(va.currentTime), t = Math.floor(va.duration || 0);
			if (!va.paused) { $('b', vbar).textContent = nd(Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2)) + (t ? ' / ' + nd(Math.floor(t / 60) + ':' + ('0' + t % 60).slice(-2)) : ''); }
		});
		on($('.nv-reader__bar', vbar), 'click', function (e) { if (va.duration) { var r = this.getBoundingClientRect(); va.currentTime = (e.clientX - r.left) / r.width * va.duration; } });
		on($('[data-r-play]', vbar), 'click', vtoggle);
		on($('[data-r-rate]', vbar), 'click', function () {
			var steps = [0.8, 1, 1.2, 1.4], i = steps.indexOf(Math.round(vrate * 10) / 10);
			vrate = steps[(i + 1) % steps.length]; va.playbackRate = vrate;
			this.textContent = nd(vrate.toFixed(1)) + 'x';
		});
		on($('[data-r-close]', vbar), 'click', function () { va.pause(); vbar.remove(); });
		d.addEventListener('click', function (e) {
			var b = e.target.closest('[data-listen]');
			if (!b || !vbar.isConnected) { return; }
			e.stopImmediatePropagation(); e.preventDefault();
			vtoggle();
		}, true);
		w.BDN_VOICE = va;
		B.reader = 0;
	}

	/* ---------- News Reader (तैरने बार) ---------- */
	var synth = w.speechSynthesis;
	if (B.reader && synth && $('[data-content]')) {
		var bar = d.createElement('div'), list = [], idx = 0, playing = false, rate = B.reader.rate || 1;
		bar.className = 'nv-reader';
		bar.innerHTML = '<button type="button" class="nv-reader__p" data-r-play aria-label="सुन्नुहोस्"><svg viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M8 5v14l11-7z"/></svg></button><div class="nv-reader__m"><b>समाचार सुन्नुहोस्</b><span class="nv-reader__bar"><i></i></span></div><button type="button" class="nv-reader__r" data-r-rate>' + nd(rate.toFixed(1)) + 'x</button><button type="button" class="nv-reader__x" data-r-close aria-label="बन्द">✕</button>';
		d.body.appendChild(bar);
		setTimeout(function () { bar.classList.add('is-in'); }, 1200);
		var voice = function () { var v = synth.getVoices(); return v.filter(function (x) { return /^ne/i.test(x.lang); })[0] || v.filter(function (x) { return /^hi/i.test(x.lang); })[0] || null; };
		var build = function () {
			var t = $('.nv-ahead__title'), c = $('[data-content]');
			var text = ((t ? t.textContent + '। ' : '') + (c ? c.innerText : '')).replace(/\s+/g, ' ');
			var parts = text.split(/(?<=[।?!\.])\s+/), cur = '';
			list = [];
			parts.forEach(function (p) { if ((cur + ' ' + p).length > 200 && cur) { list.push(cur); cur = p; } else { cur = cur ? cur + ' ' + p : p; } });
			if (cur) { list.push(cur); }
		};
		var setIcon = function () { $('[data-r-play]', bar).innerHTML = playing ? '<svg viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>' : '<svg viewBox="0 0 24 24" width="20" height="20"><path fill="currentColor" d="M8 5v14l11-7z"/></svg>'; bar.classList.toggle('is-on', playing); };
		var prog = function () { $('.nv-reader__bar i', bar).style.width = (list.length ? Math.round(idx * 100 / list.length) : 0) + '%'; };
		var speakNext = function () {
			if (!playing) { return; }
			if (idx >= list.length) { playing = false; idx = 0; setIcon(); prog(); $('.nv-reader__m b', bar).textContent = 'सकियो — फेरि सुन्न थिच्नुहोस्'; return; }
			var u = new SpeechSynthesisUtterance(list[idx]), v = voice();
			if (v) { u.voice = v; u.lang = v.lang; } else { u.lang = 'ne-NP'; }
			u.rate = rate;
			u.onend = function () { if (playing) { idx++; prog(); speakNext(); } };
			u.onerror = function (e) { if (e.error !== 'interrupted' && e.error !== 'canceled') { idx++; speakNext(); } };
			synth.speak(u);
		};
		var toggle = function () {
			if (!list.length) { build(); }
			playing = !playing;
			synth.cancel();
			setIcon();
			$('.nv-reader__m b', bar).textContent = playing ? 'सुनिँदै…' : 'रोकियो';
			if (playing) { speakNext(); }
		};
		on($('[data-r-play]', bar), 'click', toggle);
		on($('[data-r-rate]', bar), 'click', function () {
			var steps = [0.8, 1, 1.2, 1.4], i = steps.indexOf(Math.round(rate * 10) / 10);
			rate = steps[(i + 1) % steps.length];
			this.textContent = nd(rate.toFixed(1)) + 'x';
			if (playing) { synth.cancel(); speakNext(); }
		});
		on($('[data-r-close]', bar), 'click', function () { playing = false; synth.cancel(); bar.remove(); });
		/* माथिको "सुन्नुहोस्" बटन पनि यही बारबाट */
		d.addEventListener('click', function (e) {
			var b = e.target.closest('[data-listen]');
			if (!b || !bar.isConnected) { return; }
			e.stopImmediatePropagation(); e.preventDefault();
			toggle();
		}, true);
		on(w, 'pagehide', function () { synth.cancel(); });
	}

	var swScope = function (u) { try { var p = new URL(u, location.href).pathname; return p.slice(0, p.lastIndexOf('/') + 1) || '/'; } catch (e) { return '/'; } };
	var secure = location.protocol === 'https:' || location.hostname === 'localhost';

	/* ---------- सेयर गणना ---------- */
	if (B.share && +B.share.count && +B.share.post) {
		on(d, 'click', function (e) {
			var a = e.target.closest('.nv-share__b');
			if (!a) { return; }
			var m = (a.className.match(/nv-share--([a-z]+)/) || [])[1];
			if (!m) { return; }
			var body = JSON.stringify({ id: +B.share.post, net: m });
			if (navigator.sendBeacon) { navigator.sendBeacon(B.rest + 'share', new Blob([body], { type: 'application/json' })); } else { post('share', JSON.parse(body)); }
		});
	}

	/* ---------- Push सूचना ---------- */
	if (B.push && B.push.key && secure && 'serviceWorker' in navigator && 'PushManager' in w && 'Notification' in w) {
		var P = B.push;
		var b64 = function (s) { var pad = '='.repeat((4 - s.length % 4) % 4), r = atob((s + pad).replace(/-/g, '+').replace(/_/g, '/')), a = new Uint8Array(r.length); for (var i = 0; i < r.length; i++) { a[i] = r.charCodeAt(i); } return a; };
		var subscribe = function () {
			return navigator.serviceWorker.register(B.sw, { scope: swScope(B.sw) }).then(function () { return navigator.serviceWorker.ready; }).then(function (reg) {
				return reg.pushManager.getSubscription().then(function (s) { return s || reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64(P.key) }); });
			}).then(function (sub) { var j = sub.toJSON(); return post('push/sub', { endpoint: j.endpoint, keys: j.keys }); });
		};
		var ask = function () {
			if (Notification.permission !== 'default' || $('.nv-pushask')) { return; }
			var bx = d.createElement('div');
			bx.className = 'nv-pushask';
			bx.setAttribute('role', 'dialog');
			bx.innerHTML = '<img alt="" src="' + P.logo + '"><b></b><p></p><div><button type="button" class="nv-pushask__no">No Thanks</button><button type="button" class="nv-pushask__ok">Allow</button></div>';
			$('b', bx).textContent = P.title; $('p', bx).textContent = P.text;
			d.body.appendChild(bx);
			requestAnimationFrame(function () { bx.classList.add('is-in'); });
			on($('.nv-pushask__no', bx), 'click', function () { try { localStorage.setItem('bdn-push-x', Date.now()); } catch (x) {} bx.remove(); });
			on($('.nv-pushask__ok', bx), 'click', function () {
				bx.remove();
				Notification.requestPermission().then(function (perm) { if (perm === 'granted') { subscribe().catch(function () {}); } else { try { localStorage.setItem('bdn-push-x', Date.now()); } catch (x) {} } });
			});
		};
		if (Notification.permission === 'granted') {
			on(w, 'load', function () { subscribe().catch(function () {}); });
		} else if (Notification.permission === 'default') {
			var lastNo = 0;
			try { lastNo = +localStorage.getItem('bdn-push-x') || 0; } catch (x) {}
			if (Date.now() - lastNo > P.again * 864e5) { setTimeout(ask, Math.max(0, +P.delay || 0) * 1000); }
		}
		$$('[data-push-ask]').forEach(function (b) { on(b, 'click', function (e) { e.preventDefault(); try { localStorage.removeItem('bdn-push-x'); } catch (x) {} ask(); }); });
	}

	/* ---------- PWA ---------- */
	if (B.pwa && 'serviceWorker' in navigator && secure) {
		on(w, 'load', function () { navigator.serviceWorker.register(B.pwa.sw, { scope: swScope(B.pwa.sw) }).catch(function () {}); });
		if (B.pwa.banner) {
			on(w, 'beforeinstallprompt', function (e) {
				e.preventDefault();
				var dismissed = 0;
				try { dismissed = +localStorage.getItem('bdn-pwa-x') || 0; } catch (x) {}
				if (Date.now() - dismissed < 14 * 864e5) { return; }
				var bn = d.createElement('div');
				bn.className = 'nv-pwa';
				bn.innerHTML = '<b></b><span>फोनमा एपजस्तै राख्नुहोस्</span><button type="button" class="nv-btn nv-btn--s" data-i>इन्स्टल</button><button type="button" data-x aria-label="बन्द">✕</button>';
				$('b', bn).textContent = B.pwa.name;
				d.body.appendChild(bn);
				on($('[data-i]', bn), 'click', function () { e.prompt(); bn.remove(); });
				on($('[data-x]', bn), 'click', function () { try { localStorage.setItem('bdn-pwa-x', Date.now()); } catch (x) {} bn.remove(); });
			});
		}
	}

	/* ---------- Music Library प्लेयर ---------- */
	if ($('[data-music]')) {
		var au = new Audio(), mq = [], mi = -1, mbar = null;
		au.preload = 'none';
		var mfmt = function (x) { if (!isFinite(x)) { return 'LIVE'; } x = Math.floor(x); return nd(Math.floor(x / 60) + ':' + ('0' + x % 60).slice(-2)); };
		var mmark = function () {
			var cur = mi > -1 && mq[mi] ? mq[mi].id : 0;
			$$('[data-track]').forEach(function (el) {
				var id = +(el.getAttribute('data-track').match(/"id":(\d+)/) || [0, 0])[1];
				el.classList.toggle('is-cur', id === cur);
				el.classList.toggle('is-on', id === cur && !au.paused);
			});
			if (mbar) { $('[data-mp=play]', mbar).innerHTML = au.paused ? '&#9654;' : '&#10074;&#10074;'; mbar.classList.toggle('is-on', !au.paused); }
		};
		var mui = function () {
			if (mbar) { return mbar; }
			mbar = d.createElement('div');
			mbar.className = 'bdn-mp';
			mbar.innerHTML = '<img alt="" hidden><div class="bdn-mp__m"><b></b><small></small><span class="bdn-mp__bar"><i></i></span></div><div class="bdn-mp__c"><button type="button" data-mp="prev" aria-label="अघिल्लो">&#9198;</button><button type="button" data-mp="play" class="bdn-mp__p" aria-label="बजाउनुहोस्">&#9654;</button><button type="button" data-mp="next" aria-label="अर्को">&#9197;</button></div><span class="bdn-mp__t"></span><button type="button" data-mp="x" class="bdn-mp__x" aria-label="बन्द">✕</button>';
			d.body.appendChild(mbar);
			setTimeout(function () { mbar.classList.add('is-in'); }, 20);
			on(mbar, 'click', function (e) {
				var b = e.target.closest('[data-mp]'), bar = e.target.closest('.bdn-mp__bar');
				if (bar && isFinite(au.duration)) { var r = bar.getBoundingClientRect(); au.currentTime = (e.clientX - r.left) / r.width * au.duration; return; }
				if (!b) { return; }
				var a = b.getAttribute('data-mp');
				if (a === 'play') { if (au.paused) { au.play().catch(function () {}); } else { au.pause(); } }
				else if (a === 'next') { mplay(mi + 1); }
				else if (a === 'prev') { if (au.currentTime > 3) { au.currentTime = 0; } else { mplay(mi - 1); } }
				else if (a === 'x') { au.pause(); var m = mbar; mbar = null; m.classList.remove('is-in'); setTimeout(function () { m.remove(); }, 300); mi = -1; mmark(); }
			});
			return mbar;
		};
		var mplay = function (i) {
			if (i < 0 || i >= mq.length) { return; }
			mi = i;
			var t = mq[i], ui = mui(), im = $('img', ui);
			if (w.BDN_VOICE) { w.BDN_VOICE.pause(); }
			au.src = t.src;
			au.play().catch(function () {});
			$('b', ui).textContent = t.title;
			$('small', ui).textContent = t.artist || '';
			if (t.cover) { im.src = t.cover; im.hidden = false; } else { im.hidden = true; }
			if ('mediaSession' in navigator && w.MediaMetadata) {
				try {
					navigator.mediaSession.metadata = new MediaMetadata({ title: t.title, artist: t.artist || '', album: t.album || '', artwork: t.cover ? [{ src: t.cover, sizes: '300x300' }] : [] });
					navigator.mediaSession.setActionHandler('nexttrack', function () { mplay(mi + 1); });
					navigator.mediaSession.setActionHandler('previoustrack', function () { mplay(mi - 1); });
				} catch (x) {}
			}
			if (B.rest && t.id) { post('music/play', { id: t.id }).catch(function () {}); }
			mmark();
		};
		on(au, 'play', mmark); on(au, 'pause', mmark);
		on(au, 'ended', function () { if (mi < mq.length - 1) { mplay(mi + 1); } else { mmark(); } });
		on(au, 'timeupdate', function () {
			if (!mbar) { return; }
			$('.bdn-mp__t', mbar).textContent = mfmt(au.currentTime) + (isFinite(au.duration) ? ' / ' + mfmt(au.duration) : '');
			$('.bdn-mp__bar i', mbar).style.width = isFinite(au.duration) && au.duration ? (au.currentTime / au.duration * 100) + '%' : '100%';
		});
		on(d, 'click', function (e) {
			var all = e.target.closest('[data-mu-all]'), el = e.target.closest('[data-track]');
			if (!all && !el) { return; }
			e.preventDefault();
			var box = (all || el).closest('[data-music]'), list = $$('[data-track]', box).map(function (x) { return JSON.parse(x.getAttribute('data-track')); });
			if (!list.length) { return; }
			var idx = 0;
			if (el) {
				var me = JSON.parse(el.getAttribute('data-track'));
				if (mi > -1 && mq[mi] && mq[mi].id === me.id) { if (au.paused) { au.play().catch(function () {}); } else { au.pause(); } return; }
				list.forEach(function (t, i) { if (t.id === me.id) { idx = i; } });
			}
			mq = list;
			mplay(idx);
		});
	}
})();
