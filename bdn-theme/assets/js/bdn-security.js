/* BDN सुरक्षा: 2FA सेटअप, पासकी (WebAuthn), Screenshot लग */
(function () {
	'use strict';
	var S = window.BDN_SEC || {}, D = document;
	function $$(s, r) { return Array.prototype.slice.call((r || D).querySelectorAll(s)); }
	function b2u(buf) { var s = '', a = new Uint8Array(buf); for (var i = 0; i < a.length; i++) { s += String.fromCharCode(a[i]); } return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); }
	function u2b(s) { s = String(s).replace(/-/g, '+').replace(/_/g, '/'); while (s.length % 4) { s += '='; } var b = atob(s), a = new Uint8Array(b.length); for (var i = 0; i < b.length; i++) { a[i] = b.charCodeAt(i); } return a.buffer; }
	function post(data) {
		var f = new FormData();
		Object.keys(data).forEach(function (k) { f.append(k, data[k]); });
		if (S.nonce && !data.nonce) { f.append('nonce', S.nonce); }
		return fetch(S.ajax, { method: 'POST', body: f, credentials: 'same-origin' }).then(function (r) { return r.json(); });
	}
	function out(el, msg, ok) { if (!el) { return; } el.hidden = false; el.innerHTML = msg; el.className = (el.className.replace(/\s?is-(ok|bad)/g, '')) + (ok ? ' is-ok' : ' is-bad'); el.style.color = ok ? '#15803d' : '#b91c1c'; }
	function pkErr(e) {
		var n = e && e.name;
		if (n === 'NotAllowedError') { return 'रद्द गरियो वा समय सकियो।'; }
		if (n === 'InvalidStateError') { return 'यो उपकरणको पासकी पहिल्यै दर्ता छ।'; }
		if (n === 'SecurityError') { return 'HTTPS र सही डोमेनमा मात्र पासकी चल्छ।'; }
		return (e && e.message) || 'केही मिलेन।';
	}

	/* ---------- 2FA QR ---------- */
	$$('[data-qr]').forEach(function (el) {
		if (!window.qrcode) { return; }
		var q = window.qrcode(0, 'M');
		q.addData(el.getAttribute('data-qr'));
		q.make();
		el.innerHTML = q.createSvgTag({ cellSize: 5, margin: 2, scalable: true });
	});
	var prof = D.querySelector('.bdn-secprof');
	if (prof) {
		var uid = prof.getAttribute('data-user');
		function codes(list) { return '<div class="bdn-2fa-codes"><b>ब्याकअप कोड — अहिले नै सुरक्षित ठाउँमा लेखेर राख्नुहोस् (एक पटक मात्र देखिन्छ):</b><pre>' + list.join('\n') + '</pre></div>'; }
		prof.addEventListener('click', function (e) {
			var b = e.target.closest('[data-2fa-on],[data-2fa-off],[data-2fa-backup],[data-pk-add],[data-pk-del]');
			if (!b) { return; }
			e.preventDefault();
			var o = prof.querySelector('[data-2fa-out]');
			if (b.hasAttribute('data-2fa-on')) {
				b.disabled = true;
				post({ action: 'bdn_2fa', 'do': 'on', user: uid, code: prof.querySelector('[data-2fa-code]').value }).then(function (r) {
					b.disabled = false;
					if (r.success) { out(o, '✅ दुई-चरण लगइन सक्रिय भयो।' + codes(r.data.codes) + '<p><button type="button" class="button" onclick="location.reload()">ठीक छ</button></p>', true); }
					else { out(o, r.data || 'मिलेन', false); }
				});
			} else if (b.hasAttribute('data-2fa-off')) {
				if (!confirm('दुई-चरण लगइन बन्द गर्ने?')) { return; }
				post({ action: 'bdn_2fa', 'do': 'off', user: uid }).then(function () { location.reload(); });
			} else if (b.hasAttribute('data-2fa-backup')) {
				if (!confirm('पुराना ब्याकअप कोड रद्द हुन्छन्। नयाँ बनाउने?')) { return; }
				post({ action: 'bdn_2fa', 'do': 'backup', user: uid }).then(function (r) { if (r.success) { out(o, codes(r.data.codes), true); } });
			} else if (b.hasAttribute('data-pk-add')) {
				var po = prof.querySelector('[data-pk-out]');
				if (!window.PublicKeyCredential) { out(po, 'यो ब्राउजरमा पासकी चल्दैन।', false); return; }
				b.disabled = true;
				post({ action: 'bdn_pk_reg_opts' }).then(function (r) {
					if (!r.success) { throw new Error(r.data || 'त्रुटि'); }
					var o2 = r.data;
					o2.challenge = u2b(o2.challenge);
					o2.user.id = u2b(o2.user.id);
					o2.excludeCredentials = (o2.excludeCredentials || []).map(function (c) { return { type: 'public-key', id: u2b(c.id) }; });
					return navigator.credentials.create({ publicKey: o2 });
				}).then(function (cred) {
					var t = cred.response.getTransports ? cred.response.getTransports() : [];
					return post({ action: 'bdn_pk_reg', clientDataJSON: b2u(cred.response.clientDataJSON), attestationObject: b2u(cred.response.attestationObject), transports: t.join(','), name: (prof.querySelector('[data-pk-name]') || {}).value || '' });
				}).then(function (r) {
					b.disabled = false;
					if (r.success) { out(po, '✅ ' + r.data.msg, true); setTimeout(function () { location.reload(); }, 1600); } else { out(po, r.data || 'मिलेन', false); }
				}).catch(function (err) { b.disabled = false; out(po, pkErr(err), false); });
			} else if (b.hasAttribute('data-pk-del')) {
				if (!confirm('यो पासकी हटाउने?')) { return; }
				post({ action: 'bdn_pk_del', user: uid, id: b.getAttribute('data-pk-del') }).then(function () { location.reload(); });
			}
		});
	}

	/* ---------- लगइन पेज: पासकी ---------- */
	if (S.login) {
		var lf = D.getElementById('loginform'), pkb = D.querySelector('.bdn-pk-login');
		if (lf && pkb) { lf.appendChild(pkb); }
	}
	if (S.login && window.PublicKeyCredential) {
		var btn = D.querySelector('[data-pk-login]'), msg = D.querySelector('[data-pk-msg]'), ctl = null;
		var redirect = (new URLSearchParams(location.search)).get('redirect_to') || '';
		function finish(cred, cid) {
			out(msg, 'जाँच गर्दै…', true);
			return post({
				action: 'bdn_pk_auth', cid: cid, id: b2u(cred.rawId), clientDataJSON: b2u(cred.response.clientDataJSON),
				authenticatorData: b2u(cred.response.authenticatorData), signature: b2u(cred.response.signature),
				userHandle: cred.response.userHandle ? b2u(cred.response.userHandle) : '', redirect_to: redirect
			}).then(function (r) {
				if (r.success) { out(msg, '✅ लगइन भयो…', true); location.href = r.data.redirect; }
				else { out(msg, r.data || 'मिलेन', false); }
			});
		}
		function begin(conditional) {
			return post({ action: 'bdn_pk_auth_opts' }).then(function (r) {
				if (!r.success) { throw new Error(r.data || 'त्रुटि'); }
				if (ctl) { try { ctl.abort(); } catch (x) {} }
				ctl = new AbortController();
				var o = { challenge: u2b(r.data.challenge), rpId: r.data.rpId, timeout: r.data.timeout, userVerification: r.data.userVerification, allowCredentials: [] };
				var req = { publicKey: o, signal: ctl.signal };
				if (conditional) { req.mediation = 'conditional'; }
				return navigator.credentials.get(req).then(function (cred) { if (cred) { return finish(cred, r.data.cid); } });
			});
		}
		if (btn) {
			btn.addEventListener('click', function () {
				btn.disabled = true;
				begin(false).catch(function (e) { if (e && e.name === 'AbortError') { return; } out(msg, pkErr(e), false); }).then(function () { btn.disabled = false; });
			});
		}
		if (S.autofill && PublicKeyCredential.isConditionalMediationAvailable) {
			var u = D.getElementById('user_login');
			if (u) { u.setAttribute('autocomplete', 'username webauthn'); }
			PublicKeyCredential.isConditionalMediationAvailable().then(function (ok) {
				if (ok && u) { begin(true).catch(function () {}); }
			});
		}
	} else if (S.login) {
		var b0 = D.querySelector('.bdn-pk-login');
		if (b0) { b0.hidden = true; }
	}

	/* ---------- Screenshot / Print लग ---------- */
	if (S.protect) {
		var last = 0;
		function log(k) {
			var now = Date.now();
			if (now - last < 4000) { return; }
			last = now;
			if (S.blur) { D.body.style.filter = 'blur(14px)'; setTimeout(function () { D.body.style.filter = ''; }, 2500); }
			post({ action: 'bdn_protect_log', k: k, p: (S.page || D.title) + ' — ' + location.pathname + location.search });
		}
		D.addEventListener('keyup', function (e) { if (e.key === 'PrintScreen') { log('PrintScreen'); } });
		D.addEventListener('keydown', function (e) {
			var k = (e.key || '').toLowerCase();
			if (e.key === 'PrintScreen') { log('PrintScreen'); }
			else if (e.metaKey && e.shiftKey && (k === '3' || k === '4' || k === '5' || k === 's')) { log(k === 's' ? 'Win+Shift+S' : 'Cmd+Shift+' + k); }
			else if ((e.ctrlKey || e.metaKey) && k === 'p') { log('Print (Ctrl+P)'); }
		});
		window.addEventListener('beforeprint', function () { log('Print'); });
	}
})();
