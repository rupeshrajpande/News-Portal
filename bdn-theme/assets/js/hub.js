/* BDN Theme — थिम सेटअप हब */
(function ($) {
	'use strict';
	var H = window.BDN_HUB || {};
	var ND = '०१२३४५६७८९';
	function nd(x) { return String(x).replace(/[0-9]/g, function (n) { return ND[n]; }); }

	/* पूर्वावलोकन: कम्प्युटर/फोन/रिफ्रेस */
	$(document).on('click', '[data-pv]', function () {
		var $c = $(this).closest('.bdn-hc');
		$c.find('[data-pv]').removeClass('is-on'); $(this).addClass('is-on');
		$c.find('.bdn-browser__view').css('--w', $(this).data('pv'));
	});
	$(document).on('click', '[data-pv-reload]', function () {
		var f = $(this).closest('.bdn-hc').find('[data-pv-frame]')[0];
		if (f) { f.src = H.home + (H.home.indexOf('?') > -1 ? '&' : '?') + 'bdn_frame=1&_r=' + Date.now(); }
	});

	/* सेटिङ खोज (अंग्रेजी शब्दले पनि) */
	var SYN = { logo: 'लोगो', color: 'रंग', colour: 'रंग', colors: 'रंग', footer: 'फुटर', header: 'हेडर', font: 'फन्ट', fonts: 'फन्ट', menu: 'मेनु', ads: 'विज्ञापन', ad: 'विज्ञापन', date: 'मिति', share: 'सेयर', comment: 'प्रतिक्रिया', comments: 'प्रतिक्रिया', home: 'गृहपृष्ठ', homepage: 'गृहपृष्ठ', breaking: 'ब्रेकिङ', video: 'भिडियो', weather: 'मौसम', author: 'लेखक', category: 'श्रेणी', tag: 'ट्याग', dark: 'गाढा', search: 'खोज', social: 'सामाजिक', title: 'शीर्षक', notice: 'सूचना' };
	function search(q, $out) {
		q = (q || '').trim().toLowerCase();
		if (q.length < 2) { $out.empty(); return; }
		var alt = SYN[q] || '';
		var hits = (H.settings || []).filter(function (s) {
			var t = (s[0] + ' ' + s[1] + ' ' + (s[3] || '')).toLowerCase();
			return t.indexOf(q) > -1 || (alt && t.indexOf(alt) > -1);
		}).slice(0, 30);
		$out.html(hits.length ? hits.map(function () { return '<a><b></b><small></small></a>'; }).join('') : '<p class="bdn-muted">केही भेटिएन।</p>');
		$out.find('a').each(function (i) { $(this).attr('href', hits[i][2]).find('b').text(hits[i][0]); $(this).find('small').text(hits[i][1]); });
	}
	$(document).on('click', '[data-hub-search-open]', function () { $('[data-hub-search]').prop('hidden', false).find('[data-hub-q]').trigger('focus'); });
	$(document).on('click', '[data-hub-search-close]', function () { $('[data-hub-search]').prop('hidden', true); });
	$(document).on('click', '[data-hub-search]', function (e) { if (e.target === this) { $(this).prop('hidden', true); } });
	$(document).on('keydown', function (e) {
		if (e.key === 'Escape') { $('[data-hub-search]').prop('hidden', true); }
		if (e.key === '/' && !$(e.target).is('input,textarea,select')) { e.preventDefault(); $('[data-hub-search-open]').first().trigger('click'); }
	});
	$(document).on('input', '[data-hub-q]', function () { search(this.value, $('[data-hub-results]')); });
	$(document).on('input', '[data-hub-inline-q]', function () { search(this.value, $('[data-hub-inline-results]')); });

	/* पुष्टि */
	$(document).on('click', '.bdn-hub [data-confirm]', function (e) { if (!window.confirm($(this).data('confirm'))) { e.preventDefault(); e.stopImmediatePropagation(); } });

	/* समाचार सार्ने */
	$(document).on('submit', '[data-shift]', function (e) {
		e.preventDefault();
		var $f = $(this), $p = $f.find('[data-shift-prog]'), total = 0;
		var data = { action: 'bdn_shift', nonce: H.nonce, from: $f.find('[name=from]').val(), to: $f.find('[name=to]').val(), mode: $f.find('[name=mode]:checked').val(), done: 0 };
		if (!data.from || !data.to) { alert('दुवैतिर छान्नुहोस्।'); return; }
		if (data.mode === 'delete' && !confirm('सारेपछि पुरानो श्रेणी/ट्याग मेटिनेछ। अघि बढ्ने?')) { return; }
		$f.find('button').prop('disabled', true);
		$p.prop('hidden', false).find('span').text('सुरु हुँदै…');
		(function step() {
			$.post(H.ajax, data).done(function (r) {
				if (!r || !r.success) { $p.find('span').text((r && r.data) || 'भएन।'); $f.find('button').prop('disabled', false); return; }
				total += r.data.n; data.to = r.data.to; data.done = total;
				$p.find('i').css('width', r.data.more ? '60%' : '100%');
				$p.find('span').text(nd(total) + ' समाचार ' + (data.mode === 'copy' ? 'थपियो' : 'सारियो') + ' → ' + r.data.label + (r.data.more ? ' …' : ' ✓'));
				if (r.data.more) { step(); } else { $f.find('button').prop('disabled', false); }
			}).fail(function () { $p.find('span').text('सर्भर त्रुटि।'); $f.find('button').prop('disabled', false); });
		})();
	});

	/* गति जाँच */
	$(document).on('click', '[data-speedtest]', function () {
		var $b = $(this).prop('disabled', true), $o = $('[data-speedtest-out]').text('जाँच्दै…');
		$.post(H.ajax, { action: 'bdn_speedtest', nonce: H.nonce }).done(function (r) {
			if (!r || !r.success) { $o.text('जाँच भएन।'); return; }
			$o.html(r.data.map(function (x, i) { return '<div>' + (i ? 'दोस्रो पटक' : 'पहिलो पटक') + ': <b>' + nd(x.ms) + ' ms</b> · ' + x.state + ' · ' + nd(x.kb) + ' KB</div>'; }).join(''));
		}).always(function () { $b.prop('disabled', false); });
	});
})(jQuery);
