<?php
/**
 * सन्देश पठाउने: इमेल, SMS (Sparrow / Aakash / आफ्नै API), WhatsApp (Meta Cloud API / आफ्नै API / wa.me लिंक)
 * $cfg: n_sms (off|sparrow|aakash|custom), n_sms_token, n_sms_from, n_sms_url, n_sms_body,
 *       n_wa (off|meta|custom|link), n_wa_token, n_wa_phone, n_wa_tpl, n_wa_lang, n_wa_ver, n_wa_url, n_wa_body
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** नेपाली नम्बर: ९८XXXXXXXX → स्थानीय १० अंक; $intl भए 977… */
function bdn_notify_phone( $n, $intl = false ) {
	$n = preg_replace( '/\D+/', '', strtr( (string) $n, array( '०' => '0', '१' => '1', '२' => '2', '३' => '3', '४' => '4', '५' => '5', '६' => '6', '७' => '7', '८' => '8', '९' => '9' ) ) );
	if ( '' === $n ) { return ''; }
	if ( 0 === strpos( $n, '00' ) ) { $n = substr( $n, 2 ); }
	$local = ( 13 === strlen( $n ) && 0 === strpos( $n, '977' ) ) ? substr( $n, 3 ) : $n;
	if ( 10 === strlen( $local ) && '9' === $local[0] ) { return $intl ? '977' . $local : $local; }
	return $n; // विदेशी नम्बर: जस्तो छ त्यस्तै (देश कोडसहित)
}

function bdn_notify_wa_link( $to, $text ) {
	$p = bdn_notify_phone( $to, true );
	return $p ? 'https://wa.me/' . $p . '?text=' . rawurlencode( $text ) : '';
}

/** {to} {text} भरिएको URL/बडी */
function bdn_notify_fill( $tpl, $to, $text, $enc = true ) {
	return strtr( (string) $tpl, array( '{to}' => $enc ? rawurlencode( $to ) : $to, '{text}' => $enc ? rawurlencode( $text ) : $text ) );
}

/** HTTP जवाफ → array( ok, info ) */
function bdn_notify_result( $r, $okfn = null ) {
	if ( is_wp_error( $r ) ) { return array( false, $r->get_error_message() ); }
	$code = (int) wp_remote_retrieve_response_code( $r );
	$body = (string) wp_remote_retrieve_body( $r );
	$ok   = $code >= 200 && $code < 300;
	if ( $ok && $okfn ) { $ok = (bool) call_user_func( $okfn, json_decode( $body, true ), $body ); }
	return array( $ok, $code . ' ' . substr( wp_strip_all_tags( $body ), 0, 160 ) );
}

function bdn_notify_sms( $cfg, $to, $text ) {
	$p = bdn_notify_phone( $to );
	if ( ! $p ) { return array( false, 'फोन नम्बर छैन।' ); }
	switch ( $cfg['n_sms'] ?? 'off' ) {
		case 'sparrow':
			$r = wp_remote_post( 'http://api.sparrowsms.com/v2/sms/', array( 'timeout' => 20, 'body' => array( 'token' => $cfg['n_sms_token'] ?? '', 'from' => $cfg['n_sms_from'] ?? '', 'to' => $p, 'text' => $text ) ) );
			return bdn_notify_result( $r, function ( $j ) { return ! is_array( $j ) || ! isset( $j['response_code'] ) || in_array( (int) $j['response_code'], array( 200, 2000 ), true ); } );
		case 'aakash':
			$url = ! empty( $cfg['n_sms_url'] ) ? $cfg['n_sms_url'] : 'https://sms.aakashsms.com/sms/v3/send';
			$r   = wp_remote_post( $url, array( 'timeout' => 20, 'body' => array( 'auth_token' => $cfg['n_sms_token'] ?? '', 'to' => $p, 'text' => $text ) ) );
			return bdn_notify_result( $r, function ( $j ) { return ! is_array( $j ) || ! isset( $j['error'] ) || ! $j['error']; } );
		case 'custom':
			if ( empty( $cfg['n_sms_url'] ) ) { return array( false, 'SMS API को URL राखिएको छैन।' ); }
			$body = trim( (string) ( $cfg['n_sms_body'] ?? '' ) );
			$r    = '' === $body
				? wp_remote_get( bdn_notify_fill( $cfg['n_sms_url'], $p, $text ), array( 'timeout' => 20 ) )
				: wp_remote_post( $cfg['n_sms_url'], array( 'timeout' => 20, 'headers' => array( 'Content-Type' => 'application/x-www-form-urlencoded' ), 'body' => bdn_notify_fill( $body, $p, $text ) ) );
			return bdn_notify_result( $r );
	}
	return array( false, 'SMS सेवा बन्द छ।' );
}

/** $params: Meta template का {{1}}, {{2}} … */
function bdn_notify_wa( $cfg, $to, $text, $params = array() ) {
	$p = bdn_notify_phone( $to, true );
	if ( ! $p ) { return array( false, 'WhatsApp नम्बर छैन।' ); }
	switch ( $cfg['n_wa'] ?? 'off' ) {
		case 'meta':
			if ( empty( $cfg['n_wa_token'] ) || empty( $cfg['n_wa_phone'] ) ) { return array( false, 'WhatsApp Cloud API को token / Phone number ID छैन।' ); }
			$ver = preg_match( '/^v\d+\.\d+$/', (string) ( $cfg['n_wa_ver'] ?? '' ) ) ? $cfg['n_wa_ver'] : 'v23.0';
			if ( ! empty( $cfg['n_wa_tpl'] ) ) {
				$msg = array( 'messaging_product' => 'whatsapp', 'to' => $p, 'type' => 'template', 'template' => array( 'name' => $cfg['n_wa_tpl'], 'language' => array( 'code' => ! empty( $cfg['n_wa_lang'] ) ? $cfg['n_wa_lang'] : 'en' ) ) );
				if ( $params ) {
					$msg['template']['components'] = array( array( 'type' => 'body', 'parameters' => array_map( function ( $v ) { return array( 'type' => 'text', 'text' => (string) $v ); }, array_values( $params ) ) ) );
				}
			} else {
				$msg = array( 'messaging_product' => 'whatsapp', 'to' => $p, 'type' => 'text', 'text' => array( 'body' => $text, 'preview_url' => true ) );
			}
			$r = wp_remote_post( 'https://graph.facebook.com/' . $ver . '/' . rawurlencode( $cfg['n_wa_phone'] ) . '/messages', array(
				'timeout' => 20,
				'headers' => array( 'Authorization' => 'Bearer ' . $cfg['n_wa_token'], 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $msg ),
			) );
			return bdn_notify_result( $r, function ( $j ) { return is_array( $j ) && ! empty( $j['messages'] ); } );
		case 'custom':
			if ( empty( $cfg['n_wa_url'] ) ) { return array( false, 'WhatsApp API को URL राखिएको छैन।' ); }
			$body = trim( (string) ( $cfg['n_wa_body'] ?? '' ) );
			$r    = '' === $body
				? wp_remote_get( bdn_notify_fill( $cfg['n_wa_url'], $p, $text ), array( 'timeout' => 20 ) )
				: wp_remote_post( $cfg['n_wa_url'], array( 'timeout' => 20, 'headers' => array( 'Content-Type' => 'application/x-www-form-urlencoded' ), 'body' => bdn_notify_fill( $body, $p, $text ) ) );
			return bdn_notify_result( $r );
		case 'link':
			return array( false, 'wa.me लिंक मोड: एडमिनबाट हातैले पठाउनुपर्छ।' );
	}
	return array( false, 'WhatsApp सेवा बन्द छ।' );
}

function bdn_notify_email( $to, $subject, $text, $from_name = '' ) {
	if ( ! is_email( $to ) ) { return array( false, 'इमेल ठेगाना छैन।' ); }
	$h = array( 'Content-Type: text/plain; charset=UTF-8' );
	if ( $from_name ) { $h[] = 'From: ' . sanitize_text_field( $from_name ) . ' <' . get_option( 'admin_email' ) . '>'; }
	return array( (bool) wp_mail( $to, $subject, $text, $h ), $to );
}

/** {name} {site} {days} {date} {amount} {plan} {link} … भर्ने */
function bdn_notify_text( $tpl, $vars ) {
	$map = array();
	foreach ( $vars as $k => $v ) { $map[ '{' . $k . '}' ] = (string) $v; }
	return trim( strtr( (string) $tpl, $map ) );
}

/** "७ दिन बाँकी" / "आज" / "३ दिन नाघ्यो" */
function bdn_notify_days_text( $left ) {
	$d = function_exists( 'nova_digits_force' ) ? 'nova_digits_force' : 'strval';
	if ( 0 === (int) $left ) { return 'आज म्याद सकिँदैछ'; }
	return $left > 0 ? call_user_func( $d, (int) $left ) . ' दिन बाँकी' : call_user_func( $d, abs( (int) $left ) ) . ' दिन नाघिसक्यो';
}

/** सेटिङ फारमका फिल्ड (थिम र सर्भर दुवैमा उस्तै) */
function bdn_notify_field_defs() {
	return array(
		'SMS' => array(
			array( 'n_sms', 'select', 'SMS सेवा', '', array( 'off' => 'बन्द', 'sparrow' => 'Sparrow SMS', 'aakash' => 'Aakash SMS', 'custom' => 'आफ्नै API (URL)' ) ),
			array( 'n_sms_token', 'secret', 'Token / Auth token', 'Sparrow: token · Aakash: auth_token' ),
			array( 'n_sms_from', 'text', 'Sender ID (Sparrow को from)', 'Sparrow ले दिएको Identity' ),
			array( 'n_sms_url', 'url', 'API URL', 'Aakash: खाली राखे https://sms.aakashsms.com/sms/v3/send · आफ्नै: {to} र {text} सहितको URL' ),
			array( 'n_sms_body', 'text', 'POST बडी (आफ्नै API)', 'खाली = GET। जस्तै: token=XXX&to={to}&text={text}' ),
		),
		'WhatsApp' => array(
			array( 'n_wa', 'select', 'WhatsApp सेवा', '', array( 'off' => 'बन्द', 'link' => 'wa.me लिंक (हातैले पठाउने)', 'meta' => 'WhatsApp Cloud API (Meta)', 'custom' => 'आफ्नै API (URL)' ) ),
			array( 'n_wa_token', 'secret', 'Access token (Meta)', 'Meta App Dashboard → WhatsApp → API Setup' ),
			array( 'n_wa_phone', 'text', 'Phone number ID (Meta)', '' ),
			array( 'n_wa_tpl', 'text', 'स्वीकृत Template नाम', 'व्यवसायले पहिले पठाउने सन्देशमा Meta ले स्वीकृत template चाहिन्छ। Body मा {{1}} नाम, {{2}} साइट, {{3}} बाँकी दिन, {{4}} मिति, {{5}} रकम।' ),
			array( 'n_wa_lang', 'text', 'Template भाषा कोड', 'जस्तै en, en_US' ),
			array( 'n_wa_ver', 'text', 'Graph API संस्करण', 'जस्तै v23.0' ),
			array( 'n_wa_url', 'url', 'आफ्नै API URL', '{to} र {text} सहित (UltraMsg, Wati आदि)' ),
			array( 'n_wa_body', 'text', 'POST बडी (आफ्नै API)', 'खाली = GET। जस्तै: token=XXX&to={to}&body={text}' ),
		),
	);
}
