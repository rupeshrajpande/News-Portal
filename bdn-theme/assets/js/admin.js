/* BDN Theme — सेटिङ प्यानल, गृहपृष्ठ बिल्डर, डेमो इम्पोर्ट */
(function ($) {
	'use strict';
	var A = window.NOVA_ADMIN || {};

	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function post(data) { data.nonce = A.nonce; return $.post(A.ajax, data); }

	/* ---------- ट्याब ---------- */
	function showTab(k) {
		var $t = $('.nova-tab[data-tab="' + k + '"]');
		if (!$t.length) { return; }
		$('.nova-tab').removeClass('is-active'); $t.addClass('is-active');
		$('.nova-panel').removeClass('is-active'); $('.nova-panel[data-panel="' + k + '"]').addClass('is-active');
		try { sessionStorage.setItem('nova-tab', k); } catch (e) {}
		if (history.replaceState) { history.replaceState(null, '', '#' + k); }
	}
	$(document).on('click', '.nova-tab', function () { showTab($(this).data('tab')); });
	$(document).on('click', '[data-goto]', function (e) { e.preventDefault(); showTab($(this).data('goto')); window.scrollTo(0, 0); });
	var start = (location.hash || '').replace('#', '');
	if (!start) { try { start = sessionStorage.getItem('nova-tab') || ''; } catch (e) {} }
	if (start) { showTab(start); }

	/* ---------- रंग र फोटो ---------- */
	if ($.fn.wpColorPicker) { $('.nova-color').wpColorPicker(); }
	$(document).on('click', '[data-media]', function (e) {
		e.preventDefault();
		var $w = $(this).closest('.nova-img'), frame = wp.media({ title: 'फोटो छान्नुहोस्', multiple: false, library: { type: 'image' } });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			$w.find('input').val(a.url).trigger('change');
			$w.find('img').attr('src', a.url).prop('hidden', false);
		});
		frame.open();
	});
	$(document).on('change', '.nova-img input', function () {
		var v = $(this).val();
		$(this).siblings('img').attr('src', v).prop('hidden', !v);
	});

	/* ---------- प्रिसेट ---------- */
	$(document).on('click', '[data-preset]', function () {
		var $b = $(this).prop('disabled', true).text('लागू हुँदै…');
		post({ action: 'nova_preset', preset: $b.data('preset') }).done(function () { location.hash = 'design'; location.reload(); });
	});

	/* ---------- AI जाँच ---------- */
	$(document).on('click', '[data-ai-test]', function () {
		var $o = $('[data-ai-test-out]').text('जाँच्दै…');
		post({ action: 'nova_ai_test' }).done(function (r) {
			$o.text(r.success ? '✓ जडान ठीक छ (' + r.data.model + ', ' + r.data.ms + 'ms): ' + r.data.msg : '✗ ' + r.data.msg);
		}).fail(function () { $o.text('✗ सर्भरमा त्रुटि'); });
	});

	/* ---------- कपी र पुष्टि ---------- */
	$(document).on('click', '.nova-code', function () {
		var t = $(this).data('copy'), $b = $(this);
		(navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { $b.addClass('is-copied'); setTimeout(function () { $b.removeClass('is-copied'); }, 1200); }).catch(function () { window.prompt('', t); });
	});
	$(document).on('click', '[data-confirm]', function (e) { if (!window.confirm($(this).data('confirm'))) { e.preventDefault(); } });

	/* ---------- गृहपृष्ठ बिल्डर ---------- */
	var $ta = $('#nova-sections'), $b = $('[data-builder]');
	if ($ta.length && $b.length) {
		var state = [];
		try { state = JSON.parse($ta.val()) || []; } catch (e) { state = []; }
		var types = A.types || {}, cats = A.cats || {}, slots = A.slots || {};
		var sync = function () { $ta.val(JSON.stringify(state)); };
		var sel = function (name, opts, val) {
			return '<select data-f="' + name + '">' + Object.keys(opts).map(function (k) { return '<option value="' + esc(k) + '"' + (String(val) === String(k) ? ' selected' : '') + '>' + esc(opts[k]) + '</option>'; }).join('') + '</select>';
		};
		var fieldsFor = function (s) {
			var f = ((types[s.type] || [])[2] || '').split(','), h = '';
			if (f.indexOf('title') > -1) { h += '<label>शीर्षक<input type="text" data-f="title" value="' + esc(s.title) + '" placeholder="खाली = श्रेणीको नाम"></label>'; }
			if (f.indexOf('cat') > -1) { h += '<label>श्रेणी' + sel('cat', cats, s.cat || '') + '</label>'; }
			if (f.indexOf('count') > -1) { h += '<label>संख्या<input type="number" min="1" max="24" data-f="count" value="' + esc(s.count || 6) + '"></label>'; }
			if (f.indexOf('cols') > -1) { h += '<label>स्तम्भ' + sel('cols', { 2: '२', 3: '३', 4: '४' }, s.cols || 4) + '</label>'; }
			if (f.indexOf('style') > -1) { h += '<label>पृष्ठभूमि' + sel('style', { light: 'सामान्य', tint: 'हल्का रंगीन', dark: 'गाढा' }, s.style || 'light') + '</label>'; }
			if (f.indexOf('slot') > -1) { h += '<label>विज्ञापन स्थान' + sel('slot', slots, s.slot || 'home_1') + '</label>'; }
			if (f.indexOf('cats') > -1) {
				var chosen = (s.cats || '').split(',');
				h += '<div class="nova-sec__cats"><span>श्रेणीहरू (२–४)</span>' + Object.keys(cats).filter(Boolean).map(function (k) { return '<label class="nova-mini"><input type="checkbox" data-cats value="' + esc(k) + '"' + (chosen.indexOf(k) > -1 ? ' checked' : '') + '> ' + esc(cats[k]) + '</label>'; }).join('') + '</div>';
			}
			if (f.indexOf('more') > -1) { h += '<label class="nova-mini"><input type="checkbox" data-f="more"' + (s.more ? ' checked' : '') + '> "थप" लिंक</label>'; }
			if (f.indexOf('featured') > -1) { h += '<label class="nova-mini"><input type="checkbox" data-f="featured"' + (s.featured ? ' checked' : '') + '> "मुख्य समाचार" चिन्ह लगाएका पहिले</label>'; }
			if (f.indexOf('html') > -1) { h += '<label class="nova-wide">HTML / shortcode<textarea data-f="html" rows="4">' + esc(s.html) + '</textarea></label>'; }
			return h;
		};
		var render = function () {
			$b.html(state.map(function (s, i) {
				var t = types[s.type] || [s.type, ''];
				var sub = s.title || (s.cat && cats[s.cat]) || (s.cats ? s.cats.split(',').map(function (c) { return cats[c] || c; }).join(', ') : '') || t[1];
				return '<div class="nova-sec' + (s.off ? ' is-off' : '') + '" data-i="' + i + '" draggable="true"><div class="nova-sec__h"><span class="nova-sec__drag" title="तानेर क्रम मिलाउनुहोस्">⋮⋮</span><span class="nova-sec__n">' + (i + 1) + '</span><b>' + esc(t[0]) + '</b><small>' + esc(sub) + '</small><span class="nova-sec__a">' +
					'<label class="nova-switch nova-switch--s" title="देखाउने/लुकाउने"><input type="checkbox" data-off' + (s.off ? '' : ' checked') + '><span></span></label>' +
					'<button type="button" data-mv="-1" title="माथि">↑</button><button type="button" data-mv="1" title="तल">↓</button><button type="button" data-dup title="दोहोर्‍याउने">⧉</button><button type="button" data-del title="हटाउने">✕</button><button type="button" data-open title="मिलाउने">⚙</button></span></div>' +
					'<div class="nova-sec__b" hidden>' + fieldsFor(s) + '</div></div>';
			}).join('') || '<p class="nova-empty">कुनै खण्ड छैन। तल "+ खण्ड थप्नुहोस्" थिच्नुहोस्।</p>');
			sync();
		};
		render();
		$b.on('click', '[data-open]', function () { $(this).closest('.nova-sec').find('.nova-sec__b').prop('hidden', function (i, v) { return !v; }); });
		$b.on('click', '[data-del]', function () { if (window.confirm('यो खण्ड हटाउने?')) { state.splice($(this).closest('.nova-sec').data('i'), 1); render(); } });
		$b.on('click', '[data-dup]', function () { var i = $(this).closest('.nova-sec').data('i'); state.splice(i + 1, 0, $.extend({}, state[i])); render(); });
		$b.on('click', '[data-mv]', function () {
			var i = $(this).closest('.nova-sec').data('i'), j = i + parseInt($(this).data('mv'), 10);
			if (j < 0 || j >= state.length) { return; }
			var x = state[i]; state[i] = state[j]; state[j] = x; render();
		});
		$b.on('change', '[data-off]', function () { var i = $(this).closest('.nova-sec').data('i'); state[i].off = this.checked ? 0 : 1; $(this).closest('.nova-sec').toggleClass('is-off', !this.checked); sync(); });
		$b.on('input change', '[data-f]', function () {
			var i = $(this).closest('.nova-sec').data('i'), f = $(this).data('f');
			state[i][f] = this.type === 'checkbox' ? (this.checked ? 1 : 0) : (this.type === 'number' ? parseInt(this.value, 10) || 1 : this.value);
			sync();
		});
		$b.on('change', '[data-cats]', function () {
			var $s = $(this).closest('.nova-sec'), i = $s.data('i');
			state[i].cats = $s.find('[data-cats]:checked').map(function () { return this.value; }).get().slice(0, 4).join(',');
			sync();
		});
		var dragI = null;
		$b.on('dragstart', '.nova-sec', function (e) { if (!$(e.target).is('.nova-sec')) { return; } dragI = $(this).data('i'); $(this).addClass('is-drag'); e.originalEvent.dataTransfer.effectAllowed = 'move'; });
		$b.on('dragend', '.nova-sec', function () { $(this).removeClass('is-drag'); $b.find('.is-over').removeClass('is-over'); });
		$b.on('dragover', '.nova-sec', function (e) { e.preventDefault(); $b.find('.is-over').removeClass('is-over'); $(this).addClass('is-over'); });
		$b.on('drop', '.nova-sec', function (e) {
			e.preventDefault();
			var to = $(this).data('i');
			if (dragI === null || dragI === to) { return; }
			var x = state.splice(dragI, 1)[0]; state.splice(to, 0, x); dragI = null; render();
		});
		var $types = $('[data-types]');
		$types.html(Object.keys(types).map(function (k) { return '<button type="button" class="nova-type" data-type="' + esc(k) + '"><b>' + esc(types[k][0]) + '</b><small>' + esc(types[k][1]) + '</small></button>'; }).join(''));
		$('[data-add-section]').on('click', function () { $types.prop('hidden', !$types.prop('hidden')); });
		$types.on('click', '[data-type]', function () {
			state.push({ type: $(this).data('type'), title: '', cat: '', count: 6, cols: 4, style: 'light', more: 1 });
			$types.prop('hidden', true); render();
			$b.find('.nova-sec').last().find('.nova-sec__b').prop('hidden', false)[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
		});
		$('[data-reset-sections]').on('click', function () { if (window.confirm('खण्डहरू पूर्वनिर्धारितमा फर्काउने?')) { state = JSON.parse(JSON.stringify(A.defsec || [])); render(); } });
	}

	/* ---------- डेमो इम्पोर्ट ---------- */
	var $demo = $('[data-demo]');
	if ($demo.length) {
		var $log = $('[data-demo-log]'), $bar = $('[data-demo-bar]');
		var log = function (m, cls) { $log.append('<li class="' + (cls || '') + '">' + esc(m) + '</li>'); $log.scrollTop(1e6); };
		var parts = function () { return $('[name=nova_demo_part]:checked').map(function () { return this.value; }).get(); };
		var run = function (steps, i, extra) {
			if (i >= steps.length) {
				$bar.css('width', '100%');
				$('[data-demo-done]').prop('hidden', false);
				$('[data-demo-start]').prop('disabled', false).text('फेरि इम्पोर्ट गर्नुहोस्');
				return;
			}
			var st = steps[i];
			$bar.css('width', Math.round(i * 100 / steps.length) + '%');
			post($.extend({ action: 'nova_demo', step: st, design_parts: $('#ed-full [data-part]:checked').map(function(){return this.value;}).get().join(','), rename: $('#ed-full [name=rename]').is(':checked')?1:0, preset: $('select[name=nova_demo_preset]').val() || 'nova', online: $('[name=nova_demo_online]').is(':checked') ? 1 : 0 }, extra || {}))
				.done(function (r) {
					if (!r || !r.success) { log('✗ ' + ((r && r.data && r.data.msg) || st), 'is-err'); $('[data-demo-start]').prop('disabled',false).text('फेरि प्रयास गर्नुहोस्'); return; }
					log('✓ ' + r.data.msg, 'is-ok');
					if (st === 'media' && r.data.next) { run(steps, i, { offset: r.data.next }); return; }
					run(steps, i + 1);
				})
				.fail(function (x) { log('✗ ' + st + ' — सर्भर त्रुटि (' + x.status + ')। फेरि प्रयास गर्नुहोस्।', 'is-err'); $('[data-demo-start]').prop('disabled', false); });
		};
		$('[data-demo-start]').on('click', function () {
			if (!window.confirm('नमुना सामग्री थप्ने र छानिएका सेटिङ बदल्ने हो?')) return;
			var p = parts(), steps = [];
			if (!p.length && !$("#ed-full [data-part]:checked").length) { window.alert('कम्तीमा एउटा छान्नुहोस्।'); return; }
			if (p.indexOf('content') > -1 || p.indexOf('menus') > -1) { steps.push('terms'); }
			if (p.indexOf('media') > -1) { steps.push('media'); }
			if (p.indexOf('content') > -1) { steps.push('posts'); }
			if (p.indexOf('pages') > -1 || p.indexOf('menus') > -1 || p.indexOf('settings') > -1) { steps.push('pages'); }
			if (p.indexOf('menus') > -1) { steps.push('menus'); }
			if (p.indexOf('widgets') > -1) { steps.push('widgets'); }
			if (p.indexOf('tools') > -1) { steps.push('tools'); }
			if (p.indexOf('settings') > -1) { steps.push('settings'); }
			if ($('#ed-full [data-part]:checked').length) steps.push('layout');
			$(this).prop('disabled', true).text('इम्पोर्ट हुँदै… पेज बन्द नगर्नुहोस्');
			$('[data-demo-progress]').prop('hidden', false); $log.empty(); $('[data-demo-done]').prop('hidden', true);
			run(steps, 0);
		});
		$('[data-demo-remove]').on('click', function () {
			if (!window.confirm('डेमो समाचार, पेज, फोटो र मेनु मेटिनेछन्। तपाईंका आफ्नै सामग्री रहन्छन्। अघि बढ्ने?')) { return; }
			var $b = $(this).prop('disabled', true).text('हटाउँदै…');
			post({ action: 'nova_demo', step: 'remove' }).done(function () { location.reload(); }).fail(function () { $b.prop('disabled', false).text('डेमो हटाउनुहोस्'); });
		});
	}

	/* ---------- राशिफल AI मस्यौदा ---------- */
	$('[data-rashi-ai]').on('click', function () {
		var $b = $(this).prop('disabled', true), $o = $('[data-rashi-ai-out]').text('AI ले लेख्दै…');
		$.post(A.ajax, { action: 'nova_ai_tool', tool: 'rashifal', nonce: A.tool, period: $b.data('period') || '' }).done(function (r) {
			if (!r.success) { $o.text('✗ ' + r.data.msg); return; }
			var lines = r.data.text.split(/\n+/), n = 0;
			$('textarea[data-sign]').each(function () {
				var sign = $(this).data('sign'), $t = $(this);
				lines.forEach(function (l) {
					var m = l.replace(/^[\s\-*•#\d.]+/, '').match(/^([^:：]+)[:：]\s*(.+)$/);
					if (m && m[1].replace(/\*/g, '').trim() === sign) { $t.val(m[2].replace(/\*/g, '').trim()); n++; }
				});
			});
			$o.text('✓ ' + n + ' राशि भरियो। जाँचेर सुरक्षित गर्नुहोस्।');
		}).always(function () { $b.prop('disabled', false); });
	});
})(jQuery);

/* थिम सेटअप हबको खोजबाट आएको सेटिङमा पुग्ने */
(function () {
	var f = new URLSearchParams(location.search).get('focus');
	if (!f) { return; }
	setTimeout(function () {
		var el = document.getElementById('nova-' + f);
		if (!el) { return; }
		var fld = el.closest('.nova-field') || el;
		fld.scrollIntoView({ block: 'center', behavior: 'smooth' });
		fld.classList.add('is-focus');
		try { el.focus({ preventScroll: true }); } catch (e) {}
	}, 400);
})();
