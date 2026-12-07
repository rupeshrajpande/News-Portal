/* BDN Theme — पोस्ट लेख्दा AI सम्पादक सहायक (ब्लक र क्लासिक दुवै एडिटर) */
(function () {
	'use strict';
	var E = window.NOVA_ED || {};
	var d = document;
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	var isBlock = function () { return !!(window.wp && wp.data && wp.data.select('core/editor') && wp.data.select('core/editor').getEditedPostAttribute); };
	function getTitle() {
		if (isBlock()) { return wp.data.select('core/editor').getEditedPostAttribute('title') || ''; }
		var t = d.getElementById('title'); return t ? t.value : '';
	}
	function getContent() {
		if (isBlock()) { return wp.data.select('core/editor').getEditedPostContent() || ''; }
		if (window.tinymce && tinymce.get('content') && !tinymce.get('content').isHidden()) { return tinymce.get('content').getContent(); }
		var c = d.getElementById('content'); return c ? c.value : '';
	}
	function setTitle(v) {
		if (isBlock()) { wp.data.dispatch('core/editor').editPost({ title: v }); return; }
		var t = d.getElementById('title'); if (t) { t.value = v; var l = d.getElementById('title-prompt-text'); if (l) { l.className = 'screen-reader-text'; } }
	}
	function insertParas(text) {
		var paras = text.split(/\n\s*\n|\n/).map(function (p) { return p.trim(); }).filter(Boolean);
		if (isBlock() && wp.blocks) {
			wp.data.dispatch('core/block-editor').insertBlocks(paras.map(function (p) { return wp.blocks.createBlock('core/paragraph', { content: esc(p) }); }));
		} else if (window.tinymce && tinymce.get('content')) {
			tinymce.get('content').insertContent(paras.map(function (p) { return '<p>' + esc(p) + '</p>'; }).join(''));
		} else {
			var c = d.getElementById('content'); if (c) { c.value += '\n\n' + paras.join('\n\n'); }
		}
	}
	function addTags(names) {
		if (isBlock() && window.wp && wp.apiFetch) {
			var cur = wp.data.select('core/editor').getEditedPostAttribute('tags') || [];
			return Promise.all(names.map(function (n) {
				return wp.apiFetch({ path: '/wp/v2/tags?per_page=5&search=' + encodeURIComponent(n) }).then(function (r) {
					var hit = r.filter(function (t) { return t.name === n; })[0];
					return hit ? hit.id : wp.apiFetch({ path: '/wp/v2/tags', method: 'POST', data: { name: n } }).then(function (t) { return t.id; });
				}).catch(function () { return 0; });
			})).then(function (ids) { wp.data.dispatch('core/editor').editPost({ tags: cur.concat(ids.filter(Boolean)).filter(function (v, i, a) { return a.indexOf(v) === i; }) }); });
		}
		var inp = d.getElementById('new-tag-post_tag'), btn = d.querySelector('#post_tag .tagadd');
		if (inp && btn) { inp.value = names.join(', '); btn.click(); }
		return Promise.resolve();
	}
	function copy(t, b) {
		(navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { b.textContent = 'कपी भयो ✓'; }).catch(function () { window.prompt('', t); });
	}

	function btn(kind, label, val) { return '<button type="button" class="button button-small" data-apply="' + kind + '" data-val="' + esc(val) + '">' + label + '</button>'; }
	function fieldSet(id, val) {
		var f = d.getElementById(id);
		if (f) { f.value = val; f.dispatchEvent(new Event('change', { bubbles: true })); }
		return !!f;
	}

	/* AI टुल चलाउने: HTML फर्काउँछ */
	function callTool(tool, text) {
		var fd = new FormData();
		fd.append('action', 'nova_ai_tool'); fd.append('nonce', E.nonce); fd.append('tool', tool);
		fd.append('title', getTitle()); fd.append('content', getContent()); fd.append('text', text || '');
		return fetch(E.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
			if (!r.success) { return '<p class="nova-mb__err">✗ ' + esc(r.data && r.data.msg) + '</p>'; }
			var D = r.data, h = '';
			if (tool === 'headlines') {
				h = '<b>शीर्षक सुझाव</b><ul>' + (D.items || []).map(function (t) { return '<li><span>' + esc(t) + '</span>' + btn('title', 'लागू', t) + '</li>'; }).join('') + '</ul>';
			} else if (tool === 'summary') {
				h = '<b>मुख्य बुँदा</b><ul>' + (D.items || []).map(function (t) { return '<li><span>' + esc(t) + '</span></li>'; }).join('') + '</ul>' + btn('summary', 'सारांशमा राख्नुहोस्', (D.items || []).join('\n'));
			} else if (tool === 'seo') {
				h = '<b>SEO विवरण</b><p>' + esc(D.desc || D.text) + '</p>' + (D.desc ? btn('seo', 'SEO विवरणमा राख्नुहोस्', D.desc) : '') + (D.keywords ? '<p><b>मुख्य शब्द:</b> ' + esc(D.keywords) + '</p>' : '');
			} else if (tool === 'tags') {
				h = '<b>ट्याग सुझाव</b><p class="nova-mb__tags">' + (D.items || []).map(function (t) { return '<span>' + esc(t) + '</span>'; }).join('') + '</p>' + btn('tags', 'सबै ट्याग थप्नुहोस्', JSON.stringify(D.items || []));
			} else {
				h = '<pre>' + esc(D.text) + '</pre>' + btn('copy', 'कपी', D.text);
				if (tool === 'press' || tool === 'translate') {
					var body = D.text, m = body.match(/^\s*शीर्षक\s*[:：]\s*(.+)$/m);
					if (m) { h += ' ' + btn('title', 'शीर्षक लागू', m[1].trim()); body = body.replace(m[0], ''); }
					h += ' ' + btn('insert', 'सम्पादकमा थप्नुहोस्', body.trim());
				}
			}
			return h;
		}).catch(function () { return '<p class="nova-mb__err">✗ सर्भरसँग जडान भएन।</p>'; });
	}

	/* "लागू" बटनहरू */
	function onApply(e) {
		var a = e.target.closest('[data-apply]');
		if (!a) { return; }
		e.preventDefault();
		var kind = a.getAttribute('data-apply'), val = a.getAttribute('data-val') || '';
		if (kind === 'title') { setTitle(val); a.textContent = 'लागू भयो ✓'; }
		if (kind === 'summary') { a.textContent = fieldSet('nova_ai_summary', val) ? 'राखियो ✓ (सेभ गर्नुहोस्)' : 'कपी गर्नुहोस्'; }
		if (kind === 'seo') { a.textContent = fieldSet('nova_seo_desc', val) ? 'राखियो ✓ (सेभ गर्नुहोस्)' : 'कपी गर्नुहोस्'; }
		if (kind === 'tags') { a.textContent = 'थप्दै…'; addTags(JSON.parse(val)).then(function () { a.textContent = 'ट्याग थपियो ✓'; }); }
		if (kind === 'insert') { insertParas(val); a.textContent = 'सम्पादकमा थपियो ✓'; }
		if (kind === 'copy') { copy(val, a); }
	}
	var busyHTML = '<div class="nova-mb__busy"><i></i><i></i><i></i> AI ले काम गर्दै…</div>';

	/* मेटाबक्स */
	var box = d.getElementById('nova_post');
	if (box && E.ready) {
		var out = box.querySelector('[data-ai-out]'), txt = box.querySelector('[data-ai-text]');
		box.addEventListener('click', function (e) {
			var b = e.target.closest('[data-ai-tool]');
			if (!b) { onApply(e); return; }
			var tool = b.getAttribute('data-ai-tool'), text = txt ? txt.value.trim() : '';
			if ((tool === 'translate' || tool === 'press') && !text) { txt.focus(); txt.placeholder = 'पहिले यहाँ पाठ टाँस्नुहोस्…'; return; }
			var all = box.querySelectorAll('[data-ai-tool]');
			Array.prototype.forEach.call(all, function (x) { x.disabled = true; });
			b.classList.add('is-busy'); out.hidden = false; out.innerHTML = busyHTML;
			callTool(tool, text).then(function (h) {
				out.innerHTML = h;
				Array.prototype.forEach.call(all, function (x) { x.disabled = false; });
				b.classList.remove('is-busy');
			});
		});
	}

	/* ब्लक एडिटरको दायाँ साइडबार: "BDN AI" */
	if (window.wp && wp.plugins && wp.element && (wp.editor && wp.editor.PluginSidebar || wp.editPost && wp.editPost.PluginSidebar)) {
		var el = wp.element.createElement, useState = wp.element.useState, Fragment = wp.element.Fragment;
		var Sidebar = (wp.editor && wp.editor.PluginSidebar) || wp.editPost.PluginSidebar;
		var MoreItem = (wp.editor && wp.editor.PluginSidebarMoreMenuItem) || (wp.editPost && wp.editPost.PluginSidebarMoreMenuItem);
		var icon = el('svg', { width: 22, height: 22, viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor', strokeWidth: 1.9, strokeLinejoin: 'round' }, el('path', { d: 'M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z' }), el('path', { d: 'M19 3v4M17 5h4M5 17v4M3 19h4' }));
		var Panel = function () {
			var o = useState(''), html = o[0], setHtml = o[1];
			var t = useState(''), text = t[0], setText = t[1];
			var bz = useState(false), busy = bz[0], setBusy = bz[1];
			if (!E.ready) {
				return el('div', { className: 'nova-side' }, el('p', null, 'AI जोडिएको छैन। '), el('a', { href: E.settings, className: 'button button-primary' }, 'AI कुञ्जी राख्नुहोस्'));
			}
			var run = function (tool) {
				if ((tool === 'translate' || tool === 'press') && !text.trim()) { setHtml('<p class="nova-mb__err">पहिले तलको बाकसमा पाठ टाँस्नुहोस्।</p>'); return; }
				setBusy(true); setHtml(busyHTML);
				callTool(tool, text).then(function (h) { setHtml(h); setBusy(false); });
			};
			return el('div', { className: 'nova-side' },
				el('div', { className: 'nova-side__h' }, el('span', { className: 'nova-orb' }, '✦'), el('div', null, el('b', null, 'AI सम्पादक सहायक'), el('small', null, E.model))),
				el('div', { className: 'nova-mb__tools' }, Object.keys(E.tools || {}).map(function (k) {
					return el('button', { key: k, type: 'button', disabled: busy, onClick: function () { run(k); } }, E.tools[k]);
				})),
				el('textarea', { rows: 4, value: text, placeholder: 'अनुवाद वा प्रेस विज्ञप्ति → समाचारका लागि पाठ यहाँ टाँस्नुहोस्', onChange: function (e) { setText(e.target.value); } }),
				html ? el('div', { className: 'nova-mb__out', onClick: onApply, dangerouslySetInnerHTML: { __html: html } }) : null,
				el('p', { className: 'nova-side__tip' }, 'सारांश र SEO विवरण तलको "BDN Theme" बाकसमा राखिन्छ; पोस्ट सेभ गर्नुहोस्। AI को सुझाव प्रकाशनअघि जाँच्नुहोस्।')
			);
		};
		wp.plugins.registerPlugin('bdn-theme-ai', {
			icon: icon,
			render: function () {
				return el(Fragment, null,
					MoreItem ? el(MoreItem, { target: 'nova-ai', icon: icon }, 'BDN AI') : null,
					el(Sidebar, { name: 'nova-ai', title: 'BDN AI', icon: icon }, el(Panel))
				);
			}
		});
	}
})();
