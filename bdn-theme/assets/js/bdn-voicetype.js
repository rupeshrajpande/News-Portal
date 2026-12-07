/* BDN — बोलेर लेख्ने (Voice typing): शीर्षक, सम्पादक (Classic/TinyMCE वा Block) र Live Console */
(function () {
	'use strict';
	var D = document, W = window, C = W.BDN_VT || {};
	var SR = W.SpeechRecognition || W.webkitSpeechRecognition;
	var CMDS = [
		[/\s*(पूर्णविराम|पूर्ण विराम|full stop)\s*/gi, '। '], [/\s*(अल्पविराम|comma)\s*/gi, ', '], [/\s*(प्रश्नचिन्ह|प्रश्न चिन्ह|question mark)\s*/gi, '? '],
		[/\s*(विस्मयादिबोधक|exclamation)\s*/gi, '! '], [/\s*(नयाँ अनुच्छेद|नयाँ लाइन|new paragraph|new line)\s*/gi, '\n\n'], [/\s*(कोलन|colon)\s*/gi, ': '], [/\s*(ड्यास|dash)\s*/gi, ' — ']
	];
	var last = null, lastEl = null, rec = null, on = false, panel, out, words = 0, started = 0, lastChunk = '';

	function editable(el) { return el && (el.isContentEditable || /^(TEXTAREA)$/.test(el.tagName) || (el.tagName === 'INPUT' && /^(text|search)$/i.test(el.type))); }
	D.addEventListener('focusin', function (e) { if (editable(e.target) && !e.target.closest('.bdn-vt')) { lastEl = e.target; } }, true);
	function tinyFocus() {
		if (!W.tinymce) { return; }
		W.tinymce.on && W.tinymce.on('AddEditor', function (ev) { ev.editor.on('focus', function () { lastEl = { tiny: ev.editor }; }); });
		(W.tinymce.editors || []).forEach(function (ed) { ed.on && ed.on('focus', function () { lastEl = { tiny: ed }; }); });
	}
	function target() {
		if (lastEl) { return lastEl; }
		var t = D.querySelector('.editor-post-title__input, .wp-block-post-title, #title');
		return t || null;
	}
	function apply(txt) { CMDS.forEach(function (c) { txt = txt.replace(c[0], c[1]); }); return txt; }
	function insert(txt) {
		var t = target();
		if (!t) { return; }
		if (t.tiny) { t.tiny.execCommand('mceInsertContent', false, txt.replace(/\n\n/g, '</p><p>')); lastChunk = txt; return; }
		t.focus();
		if (t.isContentEditable) {
			if (txt.indexOf('\n\n') > -1 && t.closest('.block-editor-rich-text__editable')) {
				D.execCommand('insertText', false, txt.split('\n\n')[0]);
				var ev = new KeyboardEvent('keydown', { key: 'Enter', keyCode: 13, which: 13, bubbles: true });
				t.dispatchEvent(ev);
				setTimeout(function () { var a = D.activeElement; if (a && a.isContentEditable) { lastEl = a; D.execCommand('insertText', false, txt.split('\n\n').slice(1).join('').trimStart()); } }, 80);
			} else { D.execCommand('insertText', false, txt); }
		} else {
			var s = t.selectionStart || 0, e = t.selectionEnd || 0, v = t.value;
			t.value = v.slice(0, s) + txt + v.slice(e);
			t.selectionStart = t.selectionEnd = s + txt.length;
			t.dispatchEvent(new Event('input', { bubbles: true }));
		}
		lastChunk = txt;
	}
	function undo() {
		var t = target();
		if (!t || !lastChunk) { return; }
		if (t.tiny) { t.tiny.undoManager.undo(); return; }
		if (t.isContentEditable) { for (var i = 0; i < lastChunk.length; i++) { D.execCommand('delete'); } }
		else { var p = t.selectionStart; if (t.value.slice(p - lastChunk.length, p) === lastChunk) { t.value = t.value.slice(0, p - lastChunk.length) + t.value.slice(p); t.selectionStart = t.selectionEnd = p - lastChunk.length; t.dispatchEvent(new Event('input', { bubbles: true })); } }
		lastChunk = '';
	}
	function stats() { panel.querySelector('[data-vt-stat]').textContent = Math.round((Date.now() - started) / 1000) + ' से · ' + words + ' शब्द'; }
	function start() {
		if (!SR) { out.textContent = 'यो ब्राउजरमा बोलेर लेख्ने सुविधा छैन — Chrome वा Edge प्रयोग गर्नुहोस्।'; return; }
		rec = new SR();
		rec.lang = panel.querySelector('[data-vt-lang]').value || C.lang || 'ne-NP';
		rec.continuous = true; rec.interimResults = !!C.live;
		rec.onresult = function (e) {
			var interim = '';
			for (var i = e.resultIndex; i < e.results.length; i++) {
				var r = e.results[i], txt = r[0].transcript;
				if (r.isFinal) {
					if (/^\s*(मेटाउनुहोस्|मेटाऊ|undo)\s*$/i.test(txt)) { undo(); continue; }
					txt = apply(txt.trim());
					var t2 = target(), needSpace = t2 && !t2.tiny && !t2.isContentEditable && t2.value && !/\s$/.test(t2.value.slice(0, t2.selectionStart || 0));
					insert((needSpace ? ' ' : '') + txt + (/[।\?\!,:\n]\s*$/.test(txt) ? '' : ' '));
					words += txt.split(/\s+/).filter(Boolean).length; stats();
				} else { interim += txt; }
			}
			out.textContent = interim || '…';
		};
		rec.onerror = function (e) { out.textContent = e.error === 'not-allowed' ? 'माइक अनुमति दिनुहोस् (ठेगाना पट्टीको 🔒 मा)।' : 'त्रुटि: ' + e.error; };
		rec.onend = function () { if (on) { try { rec.start(); } catch (x) {} } };
		try { rec.start(); } catch (x) {}
		on = true; started = Date.now(); words = 0;
		panel.classList.add('is-on'); panel.querySelector('[data-vt-go]').textContent = '■ रोक्नुहोस्'; out.textContent = 'बोल्नुहोस्…';
	}
	function stop() { on = false; if (rec) { try { rec.stop(); } catch (x) {} } panel.classList.remove('is-on'); panel.querySelector('[data-vt-go]').textContent = '🎤 बोलेर लेख्नुहोस्'; }

	function build() {
		panel = D.createElement('div');
		panel.className = 'bdn-vt';
		panel.innerHTML = '<style>.bdn-vt{position:fixed;right:20px;bottom:20px;z-index:99990;width:300px;border-radius:16px;background:#0f172a;color:#fff;box-shadow:0 20px 50px -15px rgba(0,0,0,.5);font:13px/1.4 -apple-system,Segoe UI,sans-serif;overflow:hidden}.bdn-vt__h{display:flex;align-items:center;gap:8px;padding:10px 12px}.bdn-vt__h select{margin-left:auto;background:#1e293b;color:#fff;border:1px solid #334155;border-radius:8px;padding:2px 6px;font-size:12px;min-height:28px}.bdn-vt button{cursor:pointer;border:0;border-radius:10px;font-weight:700}.bdn-vt [data-vt-go]{flex:1;background:#e11d48;color:#fff;padding:9px 12px;font-size:13px}.bdn-vt.is-on [data-vt-go]{background:#334155;animation:bdnvt 1.2s infinite}.bdn-vt__o{padding:8px 12px;min-height:34px;background:#111c33;color:#cbd5e1;font-size:13.5px;display:none}.bdn-vt.is-on .bdn-vt__o,.bdn-vt.is-on .bdn-vt__k{display:block}.bdn-vt__k{display:none;padding:6px 12px 10px;color:#94a3b8;font-size:11.5px}.bdn-vt__k button{background:#1e293b;color:#e2e8f0;padding:3px 8px;margin:2px;font-weight:600}.bdn-vt__m{background:transparent;color:#94a3b8;font-size:16px;padding:0 4px}@keyframes bdnvt{50%{box-shadow:0 0 0 6px rgba(225,29,72,.25)}}.bdn-vt.is-min{width:auto}.bdn-vt.is-min .bdn-vt__h select,.bdn-vt.is-min .bdn-vt__k,.bdn-vt.is-min .bdn-vt__o{display:none!important}</style>' +
			'<div class="bdn-vt__h"><button type="button" data-vt-go>🎤 बोलेर लेख्नुहोस्</button><select data-vt-lang><option value="ne-NP">नेपाली</option><option value="en-US">English</option><option value="hi-IN">हिन्दी</option></select><button type="button" class="bdn-vt__m" data-vt-min title="सानो">–</button></div><div class="bdn-vt__o" data-vt-out></div>' +
			'<div class="bdn-vt__k"><span data-vt-stat></span><br><button type="button" data-p="। ">।</button><button type="button" data-p=", ">,</button><button type="button" data-p="? ">?</button><button type="button" data-p="\n\n">↵ अनुच्छेद</button><button type="button" data-undo>↶ मेटाउने</button></div>';
		D.body.appendChild(panel);
		out = panel.querySelector('[data-vt-out]');
		panel.querySelector('[data-vt-lang]').value = C.lang || 'ne-NP';
		panel.addEventListener('mousedown', function (e) { if (e.target.closest('button')) { e.preventDefault(); } });
		panel.addEventListener('click', function (e) {
			var b = e.target.closest('button');
			if (!b) { return; }
			if (b.hasAttribute('data-vt-go')) { if (on) { stop(); } else { start(); } }
			else if (b.hasAttribute('data-vt-min')) { panel.classList.toggle('is-min'); }
			else if (b.hasAttribute('data-p')) { insert(b.getAttribute('data-p').replace('\\n', '\n')); }
			else if (b.hasAttribute('data-undo')) { undo(); }
		});
		panel.querySelector('[data-vt-lang]').addEventListener('change', function () { if (on) { stop(); start(); } });
	}
	function boot() { build(); tinyFocus(); setTimeout(tinyFocus, 2500); }
	if (D.readyState === 'loading') { D.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
