<?php
/**
 * Payment Notice — भुक्तानी/नवीकरण ड्यासबोर्ड, "भुक्तानी गरेँ" फारम र
 * म्याद नजिकिँदा ग्राहकलाई इमेल / SMS / WhatsApp रिमाइन्डर।
 *
 * स्रोत:
 *  - लाइसेन्स: BDN लाइसेन्सको म्याद, रकम र भुक्तानी तरिका cloud.bestdesignnepal.com बाट आउँछ
 *    (रिमाइन्डर सर्भरले पठाउँछ)।
 *  - आफ्नै (Payment Notice टुल): एजेन्सी/डेभलपरले यो साइटको होस्टिङ/मर्मत भुक्तानी मिति राख्ने;
 *    रिमाइन्डर यही साइटबाट जान्छ।
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

bdn_fields( 'payment', array(
	'भुक्तानी सूचना' => array(
		array( 'pay_on', 'toggle', 'सूचना सक्रिय', 'यो साइटको होस्टिङ/मर्मत/सेवा शुल्कको मिति (BDN लाइसेन्सको म्याद आफैँ देखिन्छ)।' ),
		array( 'pay_msg', 'text', 'शीर्षक', 'जस्तै: होस्टिङ र मर्मत सेवा नवीकरण' ),
		array( 'pay_due', 'date', 'भुक्तानी मिति', '' ),
		array( 'pay_amount', 'text', 'रकम', 'जस्तै: रु. १५,०००' ),
		array( 'pay_cycle', 'select', 'अवधि', '', array( 'year' => 'वार्षिक', 'month' => 'मासिक', 'once' => 'एक पटक' ) ),
		array( 'pay_days', 'number', 'कति दिनअघिदेखि ड्यासबोर्डमा देखाउने', '', array( 'min' => 1, 'max' => 120 ) ),
	),
	'भुक्तानी गर्ने तरिका' => array(
		array( 'pay_esewa', 'text', 'eSewa ID / नम्बर', '' ),
		array( 'pay_khalti', 'text', 'Khalti ID / नम्बर', '' ),
		array( 'pay_bank', 'textarea', 'बैंक खाता', 'खाताको नाम, नम्बर, बैंक, शाखा' ),
		array( 'pay_qr', 'image', 'QR कोड (Fonepay/eSewa/Khalti)', '' ),
		array( 'pay_link', 'url', 'अनलाइन भुक्तानी लिंक', '' ),
		array( 'pay_vendor', 'text', 'सेवा दिने संस्था', 'जस्तै: Best Design Nepal' ),
		array( 'pay_vendor_wa', 'text', 'सम्पर्क WhatsApp', '९८XXXXXXXX' ),
		array( 'pay_vendor_email', 'email', 'भुक्तानी जानकारी जाने इमेल', '"भुक्तानी गरेँ" थिच्दा यहाँ इमेल आउँछ।' ),
	),
	'ग्राहकलाई रिमाइन्डर' => array(
		array( 'pay_to_name', 'text', 'ग्राहकको नाम', '' ),
		array( 'pay_to_email', 'email', 'ग्राहकको इमेल', '' ),
		array( 'pay_to_phone', 'text', 'ग्राहकको मोबाइल / WhatsApp', '९८XXXXXXXX' ),
		array( 'pay_remind', 'text', 'कति दिनअघि पठाउने', 'अल्पविरामले छुट्याउनुहोस्। ० = म्याद सकिने दिन, -३ = ३ दिन नाघेपछि। जस्तै: 30,15,7,3,1,0,-3' ),
		array( 'pay_ch_email', 'toggle', 'इमेलमा पठाउने', '' ),
		array( 'pay_ch_sms', 'toggle', 'SMS मा पठाउने', '' ),
		array( 'pay_ch_wa', 'toggle', 'WhatsApp मा पठाउने', '' ),
		array( 'pay_tpl', 'textarea', 'सन्देश', '{name} {site} {days} {date} {amount} {link} राख्न मिल्छ।' ),
	),
) + ( function_exists( 'bdn_notify_field_defs' ) ? array_combine( array_map( function ( $k ) { return 'सन्देश सेवा: ' . $k; }, array_keys( bdn_notify_field_defs() ) ), array_values( bdn_notify_field_defs() ) ) : array() ) );

add_action( 'admin_menu', function () {
	bdn_add_page( 'payment', 'Payment Notice', 'manage_options', 'bdn-payment', 'bdn_payment_page' );
}, 20 );

function bdn_pay_tpl_default() {
	return "नमस्ते {name},\n{site} को {title} — {days} ({date})।\nरकम: {amount}\nभुक्तानी: {link}\nधन्यवाद।";
}

function bdn_pay_cfg() {
	$c = array();
	foreach ( bdn_notify_field_defs() as $fields ) { foreach ( $fields as $f ) { $c[ $f[0] ] = (string) nova_opt( $f[0] ); } }
	return $c;
}

/** दुई मितिबीचको दिन (नेपाल समयको पात्रो दिन) */
function bdn_pay_days_left( $due_ts ) {
	$tz    = wp_timezone();
	$today = new DateTime( wp_date( 'Y-m-d', null, $tz ), $tz );
	$due   = new DateTime( wp_date( 'Y-m-d', $due_ts, $tz ), $tz );
	$diff  = (int) $today->diff( $due )->format( '%r%a' );
	return $diff;
}

/**
 * देखाउने भुक्तानी: लाइसेन्स (प्राथमिक) वा आफ्नै सेटिङ
 * @return array|null
 */
function bdn_payment_info( $source = '' ) {
	$out = array();
	if ( function_exists( 'bdn_license' ) && ( '' === $source || 'license' === $source ) ) {
		$l = bdn_license();
		if ( $l['key'] && $l['expires'] && in_array( $l['status'], array( 'valid', 'expired' ), true ) ) {
			$p     = is_array( $l['pay'] ?? null ) ? $l['pay'] : array();
			$out[] = array(
				'source'   => 'license',
				'title'    => 'BDN Theme ' . ( $l['plan_label'] ? $l['plan_label'] : ucfirst( $l['plan'] ) ) . ' लाइसेन्स',
				'due'      => (int) $l['expires'],
				'left'     => bdn_pay_days_left( (int) $l['expires'] ),
				'amount'   => trim( ( $p['currency'] ?? '' ) . ' ' . ( $p['amount'] ?? '' ) ),
				'cycle'    => $p['cycle'] ?? 'year',
				'esewa'    => $p['esewa'] ?? '',
				'esewa_name' => $p['esewa_name'] ?? '',
				'khalti'   => $p['khalti'] ?? '',
				'bank'     => $p['bank'] ?? '',
				'qr'       => $p['qr'] ?? '',
				'qr_full'  => $p['qr_full'] ?? '',
				'qr_name'  => $p['qr_name'] ?? '',
				'link'     => $p['link'] ?? '',
				'checkout' => $p['checkout'] ?? '',
				'epay'     => ! empty( $p['epay'] ),
				'vendor'   => ( $p['vendor'] ?? '' ) ? $p['vendor'] : 'Best Design Nepal',
				'wa'       => $p['vendor_wa'] ?? '',
				'history'  => $p['history'] ?? array(),
				'pending'  => ! empty( $p['pending'] ),
				'show'     => 30,
			);
		}
	}
	if ( bdn_tool_on( 'payment' ) && nova_opt( 'pay_on' ) && nova_opt( 'pay_due' ) && ( '' === $source || 'manual' === $source ) ) {
		$due   = strtotime( nova_opt( 'pay_due' ) . ' 12:00:00' );
		$out[] = array(
			'source'  => 'manual',
			'title'   => nova_opt( 'pay_msg' ) ? nova_opt( 'pay_msg' ) : 'सेवा नवीकरण',
			'due'     => $due,
			'left'    => bdn_pay_days_left( $due ),
			'amount'  => (string) nova_opt( 'pay_amount' ),
			'cycle'   => nova_opt( 'pay_cycle' ) ? nova_opt( 'pay_cycle' ) : 'year',
			'esewa'   => (string) nova_opt( 'pay_esewa' ),
			'khalti'  => (string) nova_opt( 'pay_khalti' ),
			'bank'    => nova_opt( 'pay_bank' ) ? (string) nova_opt( 'pay_bank' ) : (string) nova_opt( 'pay_details' ),
			'qr'      => (string) nova_opt( 'pay_qr' ),
			'esewa_name' => '',
			'qr_full' => '',
			'qr_name' => '',
			'checkout' => '',
			'epay'    => false,
			'link'    => (string) nova_opt( 'pay_link' ),
			'vendor'  => (string) nova_opt( 'pay_vendor' ),
			'wa'      => (string) nova_opt( 'pay_vendor_wa' ),
			'history' => array_slice( (array) get_option( 'bdn_pay_hist', array() ), 0, 12 ),
			'pending' => (bool) get_option( 'bdn_pay_pending' ),
			'show'    => max( 1, (int) ( nova_opt( 'pay_days' ) ? nova_opt( 'pay_days' ) : 15 ) ),
		);
	}
	return $out;
}

/** ड्यासबोर्डमा देखिने (म्याद नजिक वा नाघेका) */
function bdn_payment_due_now() {
	return array_values( array_filter( bdn_payment_info(), function ( $p ) { return $p['left'] <= $p['show']; } ) );
}

function bdn_pay_cycle_days( $c ) { return 'month' === $c ? 30 : ( 'once' === $c ? 365 : 365 ); }

function bdn_pay_status( $p ) {
	if ( $p['left'] < 0 ) { return array( 'over', 'म्याद नाघ्यो', '⚠️' ); }
	if ( $p['left'] <= 7 ) { return array( 'urgent', 'तुरुन्त नवीकरण गर्नुहोस्', '⏰' ); }
	if ( $p['left'] <= $p['show'] ) { return array( 'soon', 'नवीकरण नजिकियो', '🔔' ); }
	return array( 'ok', 'सक्रिय', '✅' );
}

/** सुन्दर भुक्तानी कार्ड */
function bdn_payment_card( $p, $full = false ) {
	static $n = 0;
	$n++;
	$st   = bdn_pay_status( $p );
	$pct  = max( 0, min( 100, round( max( 0, $p['left'] ) / bdn_pay_cycle_days( $p['cycle'] ) * 100 ) ) );
	$bs   = nova_bs_string( $p['due'] );
	$ad   = wp_date( 'M j, Y', $p['due'] );
	$id   = 'bdnpay' . $n;
	$wa   = $p['wa'] ? bdn_notify_wa_link( $p['wa'], 'नमस्ते, ' . get_bloginfo( 'name' ) . ' (' . wp_parse_url( home_url(), PHP_URL_HOST ) . ') को ' . $p['title'] . ' नवीकरणबारे कुरा गर्न चाहन्छु।' ) : '';
	$cyc  = array( 'year' => 'वार्षिक', 'month' => 'मासिक', 'once' => 'एक पटक' )[ $p['cycle'] ] ?? '';
	$h    = '<section class="bdn-payc bdn-payc--' . esc_attr( $st[0] ) . ( $full ? ' bdn-payc--full' : '' ) . '" id="' . esc_attr( $id ) . '">';
	$h   .= '<div class="bdn-payc__hero">';
	$h   .= '<div class="bdn-payc__ring" style="--p:' . (int) $pct . '"><div><b>' . esc_html( nova_digits_force( abs( $p['left'] ) ) ) . '</b><small>' . esc_html( $p['left'] < 0 ? 'दिन नाघ्यो' : ( 0 === $p['left'] ? 'आज अन्तिम' : 'दिन बाँकी' ) ) . '</small></div></div>';
	$h   .= '<div class="bdn-payc__main"><span class="bdn-payc__chip">' . esc_html( $st[2] . ' ' . $st[1] ) . '</span><h3>' . esc_html( $p['title'] ) . '</h3>';
	$h   .= '<p class="bdn-payc__date">म्याद: <b>' . esc_html( $bs ) . '</b> <span>(' . esc_html( $ad ) . ')</span>' . ( $cyc ? ' · ' . esc_html( $cyc ) : '' ) . '</p>';
	if ( $p['pending'] ) { $h .= '<p class="bdn-payc__pend">🕓 तपाईंको भुक्तानी जानकारी प्रमाणित हुँदैछ — प्रमाणित भएपछि म्याद आफैँ थपिन्छ।</p>'; }
	$h   .= '</div>';
	$h   .= '<div class="bdn-payc__amt">' . ( $p['amount'] ? '<small>तिर्नुपर्ने रकम</small><b>' . esc_html( nova_digits_force( $p['amount'] ) ) . '</b>' : '' ) . '<div class="bdn-payc__acts">';
	$h   .= '<a class="bdn-payc__b bdn-payc__b--p" href="#' . esc_attr( $id ) . '-pay" data-payc-toggle="pay">💳 भुक्तानी गर्नुहोस्</a>';
	$h   .= '<a class="bdn-payc__b" href="#' . esc_attr( $id ) . '-paid" data-payc-toggle="paid">✅ भुक्तानी गरेँ</a>';
	if ( $wa ) { $h .= '<a class="bdn-payc__b bdn-payc__b--wa" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">WhatsApp</a>'; }
	$h   .= '</div></div></div>';

	/* भुक्तानी तरिका */
	$m     = array();
	$esn   = (string) ( $p['esewa_name'] ?? '' );
	$qrf   = (string) ( ( $p['qr_full'] ?? '' ) ? $p['qr_full'] : $p['qr'] );
	$co    = (string) ( $p['checkout'] ?? '' );
	$site  = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( $p['esewa'] || $p['qr'] ) {
		$x = '<div class="bdn-payc__ew">';
		if ( $p['esewa'] ) {
			$x .= '<div class="bdn-payc__ewl"><small>eSewa नम्बरमा पठाउनुहोस् (Send Money)</small><button type="button" class="bdn-payc__num bdn-copy" data-copy="' . esc_attr( $p['esewa'] ) . '"><b>' . esc_html( $p['esewa'] ) . '</b><em>कपी</em></button>' . ( $esn ? '<p class="bdn-payc__sm">खाताको नाम: <b>' . esc_html( $esn ) . '</b></p>' : '' );
			$x .= '<ol class="bdn-payc__steps"><li>eSewa एपमा <b>Send Money</b></li><li>नम्बर र रकम <b>' . esc_html( nova_digits_force( $p['amount'] ) ) . '</b></li><li>Remarks: <b>' . esc_html( $site ) . '</b></li><li>त्यसपछि "✅ भुक्तानी गरेँ" मा Transaction ID</li></ol>';
			if ( ! empty( $p['epay'] ) && $co ) { $x .= '<a class="bdn-payc__b bdn-payc__b--esewa" href="' . esc_url( $co ) . '" target="_blank" rel="noopener">eSewa बाट अनलाइन तिर्नुहोस् ↗</a>'; }
			$x .= '</div>';
		}
		if ( $p['qr'] ) {
			$x .= '<div class="bdn-payc__ewr"><a href="' . esc_url( $qrf ) . '" target="_blank" rel="noopener" class="bdn-payc__qrw"><img src="' . esc_url( $p['qr'] ) . '" alt="eSewa / Fonepay QR" class="bdn-payc__qr" loading="lazy"></a><small>Fonepay QR — eSewa, Khalti वा बैंकको एपबाट स्क्यान' . ( ! empty( $p['qr_name'] ) ? '<br>नाम: <b>' . esc_html( $p['qr_name'] ) . '</b>' : '' ) . '</small><a class="bdn-payc__dl" href="' . esc_url( $qrf ) . '" download target="_blank" rel="noopener">⬇ QR डाउनलोड</a></div>';
		}
		$m['esewa'] = array( $p['esewa'] ? 'eSewa / QR' : 'QR स्क्यान', $x . '</div>' );
	}
	if ( $p['khalti'] ) { $m['khalti'] = array( 'Khalti', '<p>Khalti ID: <b class="bdn-copy" data-copy="' . esc_attr( $p['khalti'] ) . '">' . esc_html( $p['khalti'] ) . '</b></p>' ); }
	if ( $p['bank'] ) { $m['bank'] = array( 'बैंक', '<pre>' . esc_html( $p['bank'] ) . '</pre>' ); }
	if ( $p['link'] && $p['link'] !== $co ) { $m['link'] = array( 'अनलाइन', '<p><a class="bdn-payc__b bdn-payc__b--p" href="' . esc_url( $p['link'] ) . '" target="_blank" rel="noopener">अनलाइन भुक्तानी गर्नुहोस् ↗</a></p>' ); }
	$h .= '<div class="bdn-payc__pane" data-payc-pane="pay" id="' . esc_attr( $id ) . '-pay"' . ( $full ? '' : ' hidden' ) . '><h4>भुक्तानी गर्ने तरिका' . ( $co ? ' <a class="bdn-payc__open" href="' . esc_url( $co ) . '" target="_blank" rel="noopener">भुक्तानी पेज खोल्नुहोस् ↗</a>' : '' ) . '</h4>';
	if ( $m ) {
		$h .= '<div class="bdn-payc__tabs">';
		$first = true;
		foreach ( $m as $k => $x ) {
			$h .= '<input type="radio" name="' . esc_attr( $id ) . '-m" id="' . esc_attr( $id . '-' . $k ) . '"' . ( $first ? ' checked' : '' ) . '><label for="' . esc_attr( $id . '-' . $k ) . '">' . esc_html( $x[0] ) . '</label><div class="bdn-payc__tab">' . $x[1] . '</div>';
			$first = false;
		}
		$h .= '</div>';
	} else {
		$h .= '<p class="bdn-payc__muted">भुक्तानी तरिका राखिएको छैन' . ( $wa ? ' — WhatsApp मा सम्पर्क गर्नुहोस्।' : '।' ) . '</p>';
	}
	$h .= '</div>';

	/* भुक्तानी गरेँ */
	if ( current_user_can( 'manage_options' ) ) {
		$h .= '<form class="bdn-payc__pane bdn-payc__form" data-payc-pane="paid" id="' . esc_attr( $id ) . '-paid" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" hidden>';
		$h .= '<input type="hidden" name="action" value="bdn_pay_claim"><input type="hidden" name="src" value="' . esc_attr( $p['source'] ) . '">' . wp_nonce_field( 'bdn_pay_claim', '_wpnonce', true, false );
		$h .= '<h4>भुक्तानी गरेको जानकारी पठाउनुहोस्</h4><div class="bdn-payc__fg">';
		$h .= '<label>तरिका<select name="method"><option>eSewa</option><option>Khalti</option><option>बैंक</option><option>Fonepay QR</option><option>नगद</option><option>अन्य</option></select></label>';
		$h .= '<label>Transaction ID / भौचर नं.<input name="txn" maxlength="60" required></label>';
		$h .= '<label>रकम<input name="amount" maxlength="30" value="' . esc_attr( $p['amount'] ) . '"></label>';
		$h .= '<label class="bdn-payc__wide">टिप्पणी<input name="note" maxlength="200" placeholder="जस्तै: २० मंसिरमा तिरेको"></label>';
		$h .= '</div><button type="submit" class="bdn-payc__b bdn-payc__b--p">पठाउनुहोस्</button></form>';
	}

	/* इतिहास */
	if ( $full && $p['history'] ) {
		$h .= '<div class="bdn-payc__hist"><h4>भुक्तानी इतिहास</h4><table><thead><tr><th>मिति</th><th>रकम</th><th>तरिका</th><th>स्थिति</th><th>म्याद सम्म</th></tr></thead><tbody>';
		$sl = array( 'verified' => 'प्रमाणित', 'claimed' => 'प्रमाणित हुँदै', 'rejected' => 'अस्वीकृत', 'sent' => 'पठाइएको' );
		foreach ( $p['history'] as $x ) {
			$h .= '<tr><td>' . esc_html( nova_digits_force( $x['date'] ?? '' ) ) . '</td><td>' . esc_html( nova_digits_force( $x['amount'] ?? '' ) ) . '</td><td>' . esc_html( $x['method'] ?? '' ) . '</td><td><span class="bdn-payc__st bdn-payc__st--' . esc_attr( $x['status'] ?? '' ) . '">' . esc_html( $sl[ $x['status'] ?? '' ] ?? ( $x['status'] ?? '' ) ) . '</span></td><td>' . esc_html( nova_digits_force( $x['until'] ?? '' ) ) . '</td></tr>';
		}
		$h .= '</tbody></table></div>';
	}
	return $h . '</section>';
}

/** पुरानो नाम (ड्यासबोर्डले प्रयोग गर्छ) */
function bdn_payment_banner() {
	if ( ! current_user_can( 'manage_options' ) ) { return ''; }
	$h = '';
	foreach ( bdn_payment_due_now() as $p ) { $h .= bdn_payment_card( $p ); }
	return $h;
}

/* अरू एडमिन पेजमा सानो पट्टी */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$screen = get_current_screen();
	if ( $screen && ( 'toplevel_page_bdn' === $screen->id || false !== strpos( $screen->id, 'bdn-payment' ) || false !== strpos( $screen->id, 'bdn-hub' ) ) ) { return; }
	$snooze = (int) get_user_meta( get_current_user_id(), 'bdn_pay_snooze', true );
	foreach ( bdn_payment_due_now() as $p ) {
		if ( $snooze > time() && $p['left'] >= 0 ) { continue; }
		$st = bdn_pay_status( $p );
		echo '<div class="notice bdn-pay-strip bdn-pay-strip--' . esc_attr( $st[0] ) . '"><p><b>' . esc_html( $st[2] . ' ' . $p['title'] ) . '</b> — ' . esc_html( bdn_notify_days_text( $p['left'] ) ) . ' (' . esc_html( nova_bs_string( $p['due'] ) ) . ')' . ( $p['amount'] ? ' · ' . esc_html( nova_digits_force( $p['amount'] ) ) : '' ) . ' <a class="button button-small button-primary" href="' . esc_url( admin_url( 'license' === $p['source'] ? 'admin.php?page=bdn-hub&tab=connection' : 'admin.php?page=bdn-payment' ) ) . '">भुक्तानी गर्नुहोस्</a> <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_pay_snooze' ), 'bdn_pay_snooze' ) ) . '">भोलि सम्झाउनुहोस्</a></p></div>';
	}
} );

add_action( 'admin_post_bdn_pay_snooze', function () {
	check_admin_referer( 'bdn_pay_snooze' );
	update_user_meta( get_current_user_id(), 'bdn_pay_snooze', time() + DAY_IN_SECONDS );
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
	exit;
} );

/* "भुक्तानी गरेँ" */
add_action( 'admin_post_bdn_pay_claim', function () {
	check_admin_referer( 'bdn_pay_claim' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$in   = wp_unslash( $_POST ); // phpcs:ignore
	$data = array(
		'method' => sanitize_text_field( $in['method'] ?? '' ),
		'txn'    => sanitize_text_field( $in['txn'] ?? '' ),
		'amount' => sanitize_text_field( $in['amount'] ?? '' ),
		'note'   => sanitize_text_field( $in['note'] ?? '' ),
	);
	$back = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=bdn' );
	if ( '' === $data['txn'] ) { wp_safe_redirect( add_query_arg( 'bdn_msg', rawurlencode( 'Transaction ID लेख्नुहोस्।' ), $back ) ); exit; }
	if ( 'license' === ( $in['src'] ?? '' ) && function_exists( 'bdn_license_call' ) ) {
		$l = bdn_license();
		$r = bdn_license_call( 'paid', array_merge( $data, array( 'key' => $l['key'] ) ) );
		if ( ! empty( $r['ok'] ) ) {
			$l['pay']['pending'] = 1;
			bdn_license_save( $l );
			$msg = 'भुक्तानी जानकारी Best Design Nepal मा पठाइयो ✓ — प्रमाणित भएपछि म्याद आफैँ थपिन्छ।';
		} else {
			$msg = 'पठाउन सकिएन: ' . ( $r['message'] ?? 'सर्भर भेटिएन' ) . ' — WhatsApp मा सम्पर्क गर्नुहोस्।';
		}
	} else {
		$site = get_bloginfo( 'name' ) . ' (' . home_url( '/' ) . ')';
		$text = "भुक्तानी गरिएको जानकारी\nसाइट: {$site}\nतरिका: {$data['method']}\nTransaction: {$data['txn']}\nरकम: {$data['amount']}\nटिप्पणी: {$data['note']}\nपठाउने: " . wp_get_current_user()->display_name;
		$sent = false;
		if ( nova_opt( 'pay_vendor_email' ) ) { $sent = bdn_notify_email( nova_opt( 'pay_vendor_email' ), 'भुक्तानी जानकारी: ' . get_bloginfo( 'name' ), $text )[0] || $sent; }
		if ( nova_opt( 'pay_vendor_wa' ) && in_array( nova_opt( 'n_wa' ), array( 'meta', 'custom' ), true ) ) { $sent = bdn_notify_wa( bdn_pay_cfg(), nova_opt( 'pay_vendor_wa' ), $text )[0] || $sent; }
		$hist = (array) get_option( 'bdn_pay_hist', array() );
		array_unshift( $hist, array( 'date' => wp_date( 'Y-m-d' ), 'amount' => $data['amount'], 'method' => $data['method'] . ' · ' . $data['txn'], 'status' => 'sent', 'until' => '' ) );
		update_option( 'bdn_pay_hist', array_slice( $hist, 0, 30 ), false );
		update_option( 'bdn_pay_pending', 1, false );
		$msg = $sent ? 'भुक्तानी जानकारी पठाइयो ✓' : 'जानकारी राखियो। (इमेल/WhatsApp सेवा नमिलेकाले पठाइएन — सम्पर्क गर्नुहोस्।)';
	}
	bdn_log( 'activity', 'भुक्तानी जानकारी: ' . $data['method'] . ' ' . $data['txn'] );
	wp_safe_redirect( add_query_arg( 'bdn_msg', rawurlencode( $msg ), $back ) );
	exit;
} );

/* भुक्तानी मिति बदलिँदा "प्रमाणित हुँदै" हटाउने */
add_action( 'update_option_nova_opts', function ( $old, $new ) {
	if ( ( $old['pay_due'] ?? '' ) !== ( $new['pay_due'] ?? '' ) ) {
		delete_option( 'bdn_pay_pending' );
		$h = (array) get_option( 'bdn_pay_hist', array() );
		foreach ( $h as $i => $x ) { if ( 'sent' === ( $x['status'] ?? '' ) ) { $h[ $i ]['status'] = 'verified'; $h[ $i ]['until'] = (string) ( $new['pay_due'] ?? '' ); } }
		update_option( 'bdn_pay_hist', $h, false );
	}
}, 10, 2 );

/* ---------- आफ्नै भुक्तानीको रिमाइन्डर (दिनको एक पटक) ---------- */

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'bdn_pay_cron' ) ) { wp_schedule_event( time() + 600, 'daily', 'bdn_pay_cron' ); }
} );

add_action( 'bdn_pay_cron', 'bdn_pay_remind_run' );

function bdn_pay_remind_vars( $p ) {
	return array(
		'name'   => nova_opt( 'pay_to_name' ) ? nova_opt( 'pay_to_name' ) : 'ग्राहक',
		'site'   => get_bloginfo( 'name' ),
		'title'  => $p['title'],
		'days'   => bdn_notify_days_text( $p['left'] ),
		'date'   => nova_bs_string( $p['due'] ),
		'amount' => $p['amount'],
		'link'   => $p['link'] ? $p['link'] : admin_url( 'admin.php?page=bdn-payment' ),
	);
}

/** $force: अहिले नै पठाउने (परीक्षण) */
function bdn_pay_remind_run( $force = false ) {
	$list = bdn_payment_info( 'manual' );
	if ( ! $list ) { return array(); }
	$p    = $list[0];
	$days = array_map( 'intval', array_filter( array_map( 'trim', explode( ',', (string) ( nova_opt( 'pay_remind' ) ? nova_opt( 'pay_remind' ) : '30,15,7,3,1,0,-3' ) ) ), 'strlen' ) );
	$stage = wp_date( 'Y-m-d', $p['due'] ) . ':' . $p['left'];
	$sent  = (array) get_option( 'bdn_pay_sent', array() );
	if ( ! $force && ( ! in_array( $p['left'], $days, true ) || in_array( $stage, $sent, true ) ) ) { return array(); }
	$vars = bdn_pay_remind_vars( $p );
	$text = bdn_notify_text( nova_opt( 'pay_tpl' ) ? nova_opt( 'pay_tpl' ) : bdn_pay_tpl_default(), $vars );
	$cfg  = bdn_pay_cfg();
	$res  = array();
	if ( nova_opt( 'pay_ch_email' ) ) { $res['email'] = bdn_notify_email( nova_opt( 'pay_to_email' ), $p['title'] . ' — ' . $vars['days'], $text, nova_opt( 'pay_vendor' ) ); }
	if ( nova_opt( 'pay_ch_sms' ) ) { $res['sms'] = bdn_notify_sms( $cfg, nova_opt( 'pay_to_phone' ), $text ); }
	if ( nova_opt( 'pay_ch_wa' ) ) { $res['whatsapp'] = bdn_notify_wa( $cfg, nova_opt( 'pay_to_phone' ), $text, array( $vars['name'], $vars['site'], $vars['days'], $vars['date'], $vars['amount'] ) ); }
	if ( ! $force ) { $sent[] = $stage; update_option( 'bdn_pay_sent', array_slice( $sent, -60 ), false ); }
	$log = (array) get_option( 'bdn_pay_log', array() );
	foreach ( $res as $ch => $r ) { array_unshift( $log, array( time(), $ch, $r[0] ? 1 : 0, $r[1], $vars['days'] ) ); }
	update_option( 'bdn_pay_log', array_slice( $log, 0, 50 ), false );
	return $res;
}

add_action( 'admin_post_bdn_pay_test', function () {
	check_admin_referer( 'bdn_pay_test' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$r   = bdn_pay_remind_run( true );
	$msg = $r ? implode( ' · ', array_map( function ( $ch, $x ) { return $ch . ': ' . ( $x[0] ? 'पठाइयो ✓' : 'असफल (' . $x[1] . ')' ); }, array_keys( $r ), $r ) ) : 'कुनै च्यानल खुला छैन वा भुक्तानी मिति राखिएको छैन।';
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-payment&bdn_msg=' . rawurlencode( $msg ) ) );
	exit;
} );

function bdn_payment_page() {
	bdn_page_open( 'Payment Notice', 'भुक्तानी ड्यासबोर्ड र इमेल / SMS / WhatsApp रिमाइन्डर', '💳' );
	$all = bdn_payment_info();
	if ( $all ) {
		foreach ( $all as $p ) { echo bdn_payment_card( $p, true ); } // phpcs:ignore
	} else {
		echo '<div class="bdn-payc bdn-payc--empty"><div class="bdn-payc__hero"><div class="bdn-payc__main"><h3>भुक्तानी मिति राखिएको छैन</h3><p>तलको "भुक्तानी सूचना" मा मिति र रकम राखेपछि यहाँ ड्यासबोर्ड देखिन्छ।</p></div></div></div>';
	}
	$manual = bdn_payment_info( 'manual' );
	if ( $manual ) {
		$p    = $manual[0];
		$text = bdn_notify_text( nova_opt( 'pay_tpl' ) ? nova_opt( 'pay_tpl' ) : bdn_pay_tpl_default(), bdn_pay_remind_vars( $p ) );
		$wa   = nova_opt( 'pay_to_phone' ) ? bdn_notify_wa_link( nova_opt( 'pay_to_phone' ), $text ) : '';
		echo '<div class="nova-group bdn-remind"><h3>📨 ग्राहकलाई रिमाइन्डर</h3><div class="bdn-remind__g"><div><small>अर्को रिमाइन्डर</small><b>' . esc_html( bdn_pay_next_stage_text( $p ) ) . '</b></div><div><small>च्यानल</small><b>' . esc_html( implode( ', ', array_filter( array( nova_opt( 'pay_ch_email' ) ? 'इमेल' : '', nova_opt( 'pay_ch_sms' ) ? 'SMS' : '', nova_opt( 'pay_ch_wa' ) ? 'WhatsApp' : '' ) ) ) ? implode( ', ', array_filter( array( nova_opt( 'pay_ch_email' ) ? 'इमेल' : '', nova_opt( 'pay_ch_sms' ) ? 'SMS' : '', nova_opt( 'pay_ch_wa' ) ? 'WhatsApp' : '' ) ) ) : 'कुनै छैन' ) . '</b></div></div>';
		echo '<pre class="bdn-remind__prev">' . esc_html( $text ) . '</pre><p><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_pay_test' ), 'bdn_pay_test' ) ) . '">अहिले नै पठाउनुहोस्</a> ';
		if ( $wa ) { echo '<a class="button" href="' . esc_url( $wa ) . '" target="_blank" rel="noopener">WhatsApp मा हातैले पठाउनुहोस्</a>'; }
		echo '</p>';
		$log = (array) get_option( 'bdn_pay_log', array() );
		if ( $log ) {
			echo '<table class="widefat striped"><thead><tr><th>समय</th><th>च्यानल</th><th>नतिजा</th><th>विवरण</th></tr></thead><tbody>';
			foreach ( array_slice( $log, 0, 15 ) as $x ) { echo '<tr><td>' . esc_html( wp_date( 'Y-m-d H:i', (int) $x[0] ) ) . '</td><td>' . esc_html( $x[1] ) . '</td><td>' . ( $x[2] ? '✅' : '❌' ) . '</td><td><small>' . esc_html( $x[3] ) . '</small></td></tr>'; }
			echo '</tbody></table>';
		}
		echo '</div>';
	}
	bdn_settings_form( 'payment' );
	bdn_page_close();
}

function bdn_pay_next_stage_text( $p ) {
	$days = array_map( 'intval', array_filter( array_map( 'trim', explode( ',', (string) ( nova_opt( 'pay_remind' ) ? nova_opt( 'pay_remind' ) : '30,15,7,3,1,0,-3' ) ) ), 'strlen' ) );
	rsort( $days );
	foreach ( $days as $d ) {
		if ( $d < $p['left'] ) { return nova_digits_force( $p['left'] - $d ) . ' दिनपछि (' . bdn_notify_days_text( $d ) . ')'; }
		if ( $d === $p['left'] ) { return 'आज'; }
	}
	return 'बाँकी छैन';
}
