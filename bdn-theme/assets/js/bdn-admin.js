/* BDN Theme — मेटा बक्स (फोटो/ग्यालरी), Design Studio */
(function ($) {
	'use strict';

	/* एउटा फोटो/फाइल */
	$(document).on('click', '[data-bdn-media] .button', function (e) {
		e.preventDefault();
		var $w = $(this).closest('[data-bdn-media]'), $in = $w.find('input'), mime = $in.data('mime');
		var frame = wp.media({ title: mime ? 'फाइल छान्नुहोस्' : 'फोटो छान्नुहोस्', multiple: false, library: { type: mime || 'image' } });
		frame.on('select', function () {
			var a = frame.state().get('selection').first().toJSON();
			$in.val(a.url).trigger('change');
			if (!mime) { var $i = $w.find('img'); if (!$i.length) { $i = $('<img alt="">').appendTo($w); } $i.attr('src', a.url); }
		});
		frame.open();
	});

	/* धेरै फोटो (क्रमसहित) */
	$(document).on('click', '[data-bdn-gallery] .button', function (e) {
		e.preventDefault();
		var $w = $(this).closest('[data-bdn-gallery]'), $in = $w.find('input'), ids = ($in.val() || '').split(',').filter(Boolean);
		var frame = wp.media({ title: 'फोटो छान्नुहोस् (Ctrl थिचेर धेरै)', multiple: 'add', library: { type: 'image' } });
		frame.on('open', function () {
			var sel = frame.state().get('selection');
			ids.forEach(function (id) { var a = wp.media.attachment(id); a.fetch(); sel.add(a); });
		});
		frame.on('select', function () {
			var list = frame.state().get('selection').toJSON();
			$in.val(list.map(function (a) { return a.id; }).join(','));
			$w.find('.bdn-gal__l').html(list.map(function (a) { var u = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url; return '<img src="' + u + '" alt="" data-id="' + a.id + '">'; }).join(''));
		});
		frame.open();
	});
	$(document).on('click', '[data-bdn-gallery] [data-clear]', function () {
		var $w = $(this).closest('[data-bdn-gallery]');
		$w.find('input').val(''); $w.find('.bdn-gal__l').empty();
	});
	if ($.fn.sortable) {
		$('[data-bdn-gallery] .bdn-gal__l').sortable({
			update: function () {
				var $w = $(this).closest('[data-bdn-gallery]');
				$w.find('input').val($(this).find('img').map(function () { return $(this).data('id'); }).get().filter(Boolean).join(','));
			}
		});
	}
	$(document).on('click', '.bdn-mb [data-confirm], .bdn-tool [data-confirm]', function (e) { if (!window.NOVA_ADMIN && !window.confirm($(this).data('confirm'))) { e.preventDefault(); } });

	/* ---------- Design Studio ---------- */
	var $st = $('[data-studio]');
	if ($st.length) {
		var $f = $st.find('[data-studio-frame]'), home = $st.data('home'), timer = null, initial = {};
		$st.find('[data-sk]').each(function () { initial[$(this).data('sk')] = $(this).val(); });
		var collect = function () {
			var o = {};
			$st.find('[data-sk]').each(function () { var k = $(this).data('sk'), v = $(this).val(); if (k === 'preset' ? v : v !== initial[k]) { o[k] = v; } });
			return o;
		};
		var refresh = function () {
			var o = collect(), url = home;
			if (Object.keys(o).length) {
				var b64 = btoa(unescape(encodeURIComponent(JSON.stringify(o))));
				url = home + (home.indexOf('?') > -1 ? '&' : '?') + 'bdn_preview=' + encodeURIComponent(b64);
			}
			$st.addClass('is-loading');
			$f.attr('src', url);
		};
		$f.on('load', function () { $st.removeClass('is-loading'); });
		$st.on('submit', function () { $st.find('input[name=bdn_changed]').remove(); $('<input type="hidden" name="bdn_changed">').val(Object.keys(collect()).join(',')).appendTo($st); });
		$st.on('input change', '[data-sk]', function () {
			var k = $(this).data('sk');
			$st.find('[data-out="' + k + '"]').text($(this).val());
			if (k === 'preset' && $(this).val()) { $st.find('[data-sk]').not(this).each(function () { $(this).val(initial[$(this).data('sk')]); }); }
			clearTimeout(timer); timer = setTimeout(refresh, 450);
		});
		$st.on('click', '[data-studio-reset]', function () {
			$st.find('[data-sk]').each(function () { $(this).val(initial[$(this).data('sk')]); $st.find('[data-out="' + $(this).data('sk') + '"]').text($(this).val()); });
			refresh();
		});
		$st.on('click', '[data-dev]', function () {
			$st.find('[data-dev]').removeClass('is-on'); $(this).addClass('is-on');
			$st.find('.bdn-studio__frame').css('--dev', $(this).data('dev'));
		});
	}
})(jQuery);

/* ---------- टिम च्याट ---------- */
(function ($) {
	var $c = $('[data-chat]');
	if (!$c.length) { return; }
	var last = 0, $log = $c.find('[data-chat-log]'), busy = false, admin = +$c.data('admin');
	function add(rows) {
		var stick = $log[0].scrollHeight - $log.scrollTop() - $log.innerHeight() < 80;
		rows.forEach(function (m) {
			if (m.id <= last) { return; }
			last = m.id;
			var $m = $('<div class="bdn-msg"><div class="bdn-msg__b"><b></b><p></p><small></small></div></div>').toggleClass('is-me', m.me).attr('data-id', m.id);
			$m.find('b').text(m.name); $m.find('p').html(m.msg.replace(/\n/g, '<br>')); $m.find('small').text(m.day + ' ' + m.time);
			if (admin) { $m.find('.bdn-msg__b').append('<button type="button" class="button-link" data-chat-del="' + m.id + '">मेटाउने</button>'); }
			$log.append($m);
		});
		if (stick || rows.length > 20) { $log.scrollTop($log[0].scrollHeight); }
	}
	function sync(msg, del) {
		if (busy && !msg) { return; }
		busy = true;
		$.post(ajaxurl, { action: 'bdn_chat', nonce: $c.data('nonce'), since: del ? 0 : last, msg: msg || '', del: del || 0 }).done(function (r) {
			if (!r || !r.success) { return; }
			if (del) { $log.empty(); last = 0; }
			add(r.data.rows);
			$c.find('[data-chat-online]').html(r.data.online.length ? r.data.online.map(function (n) { return '<li>🟢 ' + $('<i>').text(n).html() + '</li>'; }).join('') : '<li>कोही छैन</li>');
		}).always(function () { busy = false; });
	}
	$c.on('submit', '[data-chat-form]', function (e) {
		e.preventDefault();
		var $i = $c.find('[data-chat-in]'), v = $.trim($i.val());
		if (!v) { return; }
		$i.val(''); sync(v);
	});
	$c.on('keydown', '[data-chat-in]', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); $c.find('[data-chat-form]').trigger('submit'); } });
	$c.on('click', '[data-chat-del]', function () { if (confirm('यो सन्देश मेटाउने?')) { sync('', $(this).data('chat-del')); } });
	sync();
	setInterval(function () { if (!document.hidden) { sync(); } }, (+$c.data('poll') || 8) * 1000);
})(jQuery);

/* Music Library: अडियो छान्ने, Voice Studio: रेकर्ड/AI/अपलोड */
(function ($) {
	'use strict';
	var ND = '०१२३४५६७८९';
	function nd(x) { return String(x).replace(/[0-9]/g, function (n) { return ND[n]; }); }
	function pad(n) { return ('0' + n).slice(-2); }
	$(document).on('click', '[data-bdn-audio-pick]', function (e) {
		e.preventDefault();
		var $t = $($(this).data('bdn-audio-pick'));
		var f = wp.media({ title: 'अडियो छान्नुहोस्', library: { type: 'audio' }, button: { text: 'यो राख्नुहोस्' }, multiple: false });
		f.on('select', function () {
			var a = f.state().get('selection').first().toJSON();
			$t.val(a.url);
			if (a.fileLength && !$('#bdn_m_length').val()) { $('#bdn_m_length').val(a.fileLength); }
		});
		f.open();
	});
	function box(el) { return $(el).closest('[data-voice]'); }
	function msg($b, t, bad) { $b.find('[data-vs-msg]').text(t).toggleClass('is-bad', !!bad); }
	function show($b, url) {
		var $n = $b.find('.bdn-vs__now');
		if (url) { $n.prop('hidden', false).find('audio').attr('src', url); $b.find('[data-vs-del]').prop('hidden', false); }
		else { $n.prop('hidden', true).find('audio').removeAttr('src'); $b.find('[data-vs-del]').prop('hidden', true); }
	}
	function send($b, fd) {
		fd.append('action', 'bdn_voice'); fd.append('nonce', $b.data('nonce')); fd.append('post', $b.data('voice'));
		$b.addClass('is-busy');
		return $.ajax({ url: window.ajaxurl, method: 'POST', data: fd, processData: false, contentType: false })
			.done(function (r) { if (r && r.success) { msg($b, r.data.msg); show($b, r.data.url); } else { msg($b, (r && r.data && r.data.msg) || 'असफल भयो।', 1); } })
			.fail(function () { msg($b, 'सर्भरसँग सम्पर्क भएन।', 1); })
			.always(function () { $b.removeClass('is-busy'); });
	}
	$(document).on('click', '[data-vs-ai]', function () {
		var $b = box(this);
		if (!window.confirm('AI ले यो समाचारको आवाज बनाउने? (API खर्च लाग्छ)')) { return; }
		msg($b, 'AI आवाज बन्दैछ… (३०–९० सेकेन्ड)');
		var fd = new FormData(); fd.append('do', 'ai'); send($b, fd);
	});
	$(document).on('change', '[data-vs-file]', function () {
		var $b = box(this), f = this.files[0];
		if (!f) { return; }
		var fd = new FormData(); fd.append('do', 'upload'); fd.append('audio', f);
		msg($b, 'अपलोड हुँदैछ…'); send($b, fd); this.value = '';
	});
	$(document).on('click', '[data-vs-del]', function () {
		var $b = box(this);
		if (!window.confirm('यो समाचारको आवाज हटाउने?')) { return; }
		var fd = new FormData(); fd.append('do', 'remove'); send($b, fd);
	});
	var rec = null, parts = [], timer = null, t0 = 0, stream = null, cancel = false;
	$(document).on('click', '[data-vs-rec]', function () {
		var $b = box(this);
		if (!navigator.mediaDevices || !window.MediaRecorder) { msg($b, 'यो ब्राउजरमा रेकर्ड चल्दैन — फाइल अपलोड गर्नुहोस्।', 1); return; }
		navigator.mediaDevices.getUserMedia({ audio: true }).then(function (s) {
			stream = s; parts = []; cancel = false;
			var type = ['audio/webm;codecs=opus', 'audio/ogg;codecs=opus', 'audio/mp4'].filter(function (t) { return MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported(t); })[0];
			rec = new MediaRecorder(s, type ? { mimeType: type } : undefined);
			rec.ondataavailable = function (e) { if (e.data && e.data.size) { parts.push(e.data); } };
			rec.onstop = function () {
				stream.getTracks().forEach(function (t) { t.stop(); });
				clearInterval(timer);
				$b.find('.bdn-vs__rec').prop('hidden', true); $b.find('.bdn-vs__btns').prop('hidden', false);
				if (cancel || !parts.length) { msg($b, 'रद्द गरियो।'); return; }
				var fd = new FormData(); fd.append('do', 'upload'); fd.append('rec', '1');
				fd.append('audio', new Blob(parts, { type: rec.mimeType || 'audio/webm' }), 'voice');
				msg($b, 'रेकर्डिङ राखिँदैछ…'); send($b, fd);
			};
			rec.start(1000); t0 = Date.now();
			$b.find('.bdn-vs__btns').prop('hidden', true); $b.find('.bdn-vs__rec').prop('hidden', false);
			timer = setInterval(function () { var x = Math.floor((Date.now() - t0) / 1000); $b.find('[data-vs-time]').text(nd(pad(Math.floor(x / 60)) + ':' + pad(x % 60))); }, 500);
			msg($b, 'रेकर्ड हुँदैछ — स्पष्ट बोल्नुहोस्।');
		}).catch(function () { msg($b, 'माइक प्रयोग गर्ने अनुमति दिइएन।', 1); });
	});
	$(document).on('click', '[data-vs-stop]', function () { if (rec && rec.state !== 'inactive') { rec.stop(); } });
	$(document).on('click', '[data-vs-cancel]', function () { cancel = true; if (rec && rec.state !== 'inactive') { rec.stop(); } });
})(jQuery);


/* भुक्तानी कार्ड, डेमो फिल्टर, कपी */
(function ($) {
	'use strict';
	$(document).on('click', '[data-payc-toggle]', function (e) {
		e.preventDefault();
		var $c = $(this).closest('.bdn-payc'), k = $(this).data('payc-toggle'), $p = $c.find('[data-payc-pane="' + k + '"]');
		var open = $p.prop('hidden');
		$c.find('[data-payc-pane]').not('.bdn-payc--full [data-payc-pane="pay"]').prop('hidden', true);
		$p.prop('hidden', !open);
		if (open) { $p.find('input,select').first().trigger('focus'); }
	});
	$(document).on('click', '.bdn-copy[data-copy]', function () {
		var t = $(this).data('copy'), $el = $(this);
		if (navigator.clipboard) { navigator.clipboard.writeText(String(t)).then(function () { $el.addClass('is-copied'); setTimeout(function () { $el.removeClass('is-copied'); }, 1200); }); }
	});
	$(document).on('click', '[data-demo-filter] button', function () {
		var c = $(this).data('cat') || '';
		$(this).addClass('is-on').siblings().removeClass('is-on');
		$('.bdn-demos .bdn-demo').each(function () { $(this).toggle(!c || $(this).data('cat') === c); });
	});
	$(document).on('change', '.bdn-demos input[type=radio]', function () {
		$('.bdn-demos .bdn-demo').removeClass('is-cur'); $(this).closest('.bdn-demo').addClass('is-cur');
	});
})(jQuery);
