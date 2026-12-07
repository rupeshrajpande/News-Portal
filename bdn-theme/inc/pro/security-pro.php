<?php
/**
 * सुरक्षा प्रो: दुई-चरण लगइन (TOTP), पासकी (WebAuthn), लगइन पेज लुकाउने, Captcha,
 * Application password सीमा, Editor lock, फाइल जाँच, Protection (Screenshot) लग, नयाँ device
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ======================================================================
 * साझा
 * ==================================================================== */

if ( ! function_exists( 'bdn_b64u' ) ) {
	function bdn_b64u( $bin ) { return rtrim( strtr( base64_encode( $bin ), '+/', '-_' ), '=' ); }
}
function bdn_b64u_dec( $s ) {
	$s = strtr( (string) $s, '-_', '+/' );
	$p = strlen( $s ) % 4;
	return (string) base64_decode( $p ? $s . str_repeat( '=', 4 - $p ) : $s, true );
}

/** साइटको origin र rpId */
function bdn_site_origin() {
	$u = wp_parse_url( home_url() );
	return ( $u['scheme'] ?? 'https' ) . '://' . $u['host'] . ( isset( $u['port'] ) ? ':' . $u['port'] : '' );
}
function bdn_rp_id() { return (string) wp_parse_url( home_url(), PHP_URL_HOST ); }

/** सानो गोप्य इन्क्रिप्सन (user meta मा राख्ने गोप्य कुरा) */
function bdn_seal( $plain ) {
	if ( ! function_exists( 'openssl_encrypt' ) ) { return 'p:' . $plain; }
	$k  = hash( 'sha256', wp_salt( 'auth' ), true );
	$iv = random_bytes( 16 );
	return 'e:' . base64_encode( $iv . openssl_encrypt( $plain, 'aes-256-cbc', $k, OPENSSL_RAW_DATA, $iv ) );
}
function bdn_unseal( $s ) {
	$s = (string) $s;
	if ( 0 === strpos( $s, 'p:' ) ) { return substr( $s, 2 ); }
	if ( 0 !== strpos( $s, 'e:' ) || ! function_exists( 'openssl_decrypt' ) ) { return ''; }
	$b = base64_decode( substr( $s, 2 ) );
	$k = hash( 'sha256', wp_salt( 'auth' ), true );
	return (string) openssl_decrypt( substr( $b, 16 ), 'aes-256-cbc', $k, OPENSSL_RAW_DATA, substr( $b, 0, 16 ) );
}

function bdn_ip_blocked() {
	$ip    = function_exists( 'bdn_raw_ip' ) ? bdn_raw_ip() : '';
	$block = array_filter( array_map( 'trim', preg_split( '/[\s,]+/', (string) nova_opt( 'login_block' ) ) ) );
	return ( $ip && in_array( $ip, $block, true ) ) || get_transient( 'bdn_lock_' . nova_ip_hash() );
}

/* ======================================================================
 * दुई-चरण लगइन (TOTP)
 * ==================================================================== */

function bdn_b32_encode( $bin ) {
	$a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	$bits = '';
	foreach ( str_split( $bin ) as $c ) { $bits .= str_pad( decbin( ord( $c ) ), 8, '0', STR_PAD_LEFT ); }
	$o = '';
	foreach ( str_split( $bits, 5 ) as $ch ) { $o .= $a[ bindec( str_pad( $ch, 5, '0' ) ) ]; }
	return $o;
}
function bdn_b32_decode( $s ) {
	$a    = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
	$s    = strtoupper( preg_replace( '/[^A-Za-z2-7]/', '', (string) $s ) );
	$bits = '';
	foreach ( str_split( $s ) as $c ) { if ( '' !== $c ) { $bits .= str_pad( decbin( strpos( $a, $c ) ), 5, '0', STR_PAD_LEFT ); } }
	$o = '';
	foreach ( str_split( $bits, 8 ) as $b ) { if ( 8 === strlen( $b ) ) { $o .= chr( bindec( $b ) ); } }
	return $o;
}
function bdn_totp( $secret, $step = null ) {
	$step = null === $step ? (int) floor( time() / 30 ) : (int) $step;
	$h    = hash_hmac( 'sha1', pack( 'N2', 0, $step ), bdn_b32_decode( $secret ), true );
	$o    = ord( $h[19] ) & 0xf;
	$n    = ( ( ord( $h[ $o ] ) & 0x7f ) << 24 ) | ( ord( $h[ $o + 1 ] ) << 16 ) | ( ord( $h[ $o + 2 ] ) << 8 ) | ord( $h[ $o + 3 ] );
	return str_pad( (string) ( $n % 1000000 ), 6, '0', STR_PAD_LEFT );
}

function bdn_2fa_on( $uid ) { return (bool) get_user_meta( $uid, 'bdn_2fa_on', true ) && get_user_meta( $uid, 'bdn_2fa_secret', true ); }
function bdn_2fa_secret( $uid ) { return bdn_unseal( get_user_meta( $uid, 'bdn_2fa_secret', true ) ); }

/** कोड जाँच: TOTP (±३० सेकेन्ड, एउटै कोड दोहोर्‍याउन नमिल्ने) वा ब्याकअप कोड */
function bdn_2fa_verify( $uid, $code, $secret = null ) {
	$raw    = strtoupper( trim( (string) $code ) );
	$digits = preg_replace( '/\D/', '', $raw );
	$secret = null === $secret ? bdn_2fa_secret( $uid ) : $secret;
	if ( $secret && 6 === strlen( $digits ) ) {
		$now  = (int) floor( time() / 30 );
		$last = (int) get_user_meta( $uid, 'bdn_2fa_last', true );
		for ( $i = -1; $i <= 1; $i++ ) {
			$s = $now + $i;
			if ( $s <= $last ) { continue; }
			if ( hash_equals( bdn_totp( $secret, $s ), $digits ) ) { update_user_meta( $uid, 'bdn_2fa_last', $s ); return true; }
		}
	}
	if ( 8 === strlen( $digits ) ) {
		$codes = (array) get_user_meta( $uid, 'bdn_2fa_backup', true );
		$h     = hash_hmac( 'sha256', $digits, wp_salt( 'auth' ) );
		$k     = array_search( $h, $codes, true );
		if ( false !== $k ) {
			unset( $codes[ $k ] );
			update_user_meta( $uid, 'bdn_2fa_backup', array_values( $codes ) );
			bdn_log( 'security', 'ब्याकअप कोडबाट लगइन', count( $codes ) . ' कोड बाँकी' );
			return true;
		}
	}
	return false;
}

function bdn_2fa_new_backup( $uid ) {
	$plain = array();
	$hash  = array();
	for ( $i = 0; $i < 10; $i++ ) {
		$c       = str_pad( (string) random_int( 0, 99999999 ), 8, '0', STR_PAD_LEFT );
		$plain[] = substr( $c, 0, 4 ) . '-' . substr( $c, 4 );
		$hash[]  = hash_hmac( 'sha256', $c, wp_salt( 'auth' ) );
	}
	update_user_meta( $uid, 'bdn_2fa_backup', $hash );
	return $plain;
}

function bdn_2fa_required( $user ) {
	$roles = array_filter( array_map( 'trim', explode( ',', (string) nova_opt( 'tf_force' ) ) ) );
	return $roles && $user && array_intersect( $roles, (array) $user->roles );
}

function bdn_2fa_uri( $user, $secret ) {
	$issuer = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	$issuer = $issuer ? $issuer : bdn_rp_id();
	return 'otpauth://totp/' . rawurlencode( $issuer . ':' . $user->user_login ) . '?secret=' . $secret . '&issuer=' . rawurlencode( $issuer ) . '&digits=6&period=30';
}

if ( bdn_tool_on( 'twofa' ) ) {
	/* पासवर्ड मिलेपछि कोड माग्ने */
	add_filter( 'authenticate', function ( $user ) {
		if ( ! ( $user instanceof WP_User ) || ! bdn_2fa_on( $user->ID ) ) { return $user; }
		global $pagenow;
		if ( 'wp-login.php' !== $pagenow || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
			return new WP_Error( 'bdn_2fa', 'यो खातामा दुई-चरण लगइन छ; Application password प्रयोग गर्नुहोस्।' );
		}
		$t = wp_generate_password( 40, false );
		set_transient( 'bdn_2fa_' . hash( 'sha256', $t ), array(
			'u'  => $user->ID,
			'r'  => ! empty( $_POST['rememberme'] ), // phpcs:ignore
			'to' => isset( $_REQUEST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_REQUEST['redirect_to'] ) ) : '', // phpcs:ignore
			'n'  => 0,
		), 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( array( 'action' => 'bdn2fa', 'bdn_t' => $t ), wp_login_url() ) );
		exit;
	}, 100 );

	add_action( 'login_form_bdn2fa', function () {
		$t   = sanitize_text_field( wp_unslash( $_REQUEST['bdn_t'] ?? '' ) ); // phpcs:ignore
		$key = 'bdn_2fa_' . hash( 'sha256', $t );
		$d   = $t ? get_transient( $key ) : false;
		if ( ! $d ) { wp_safe_redirect( add_query_arg( 'bdn_2fa', 'expired', wp_login_url() ) ); exit; }
		$u   = get_userdata( (int) $d['u'] );
		$err = null;
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) { // phpcs:ignore
			if ( ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['_bdn2fa'] ?? '' ) ), 'bdn2fa' . $t ) ) { $err = new WP_Error( 'x', 'पेजको म्याद सकियो, फेरि प्रयास गर्नुहोस्।' ); }
			elseif ( bdn_ip_blocked() ) { $err = new WP_Error( 'x', 'धेरै गलत प्रयास भयो। केही बेरपछि प्रयास गर्नुहोस्।' ); }
			elseif ( $u && bdn_2fa_verify( $u->ID, wp_unslash( $_POST['bdn_code'] ?? '' ) ) ) { // phpcs:ignore
				delete_transient( $key );
				wp_set_auth_cookie( $u->ID, (bool) $d['r'], is_ssl() );
				do_action( 'wp_login', $u->user_login, $u );
				$to = apply_filters( 'login_redirect', $d['to'] ? $d['to'] : admin_url(), $d['to'], $u );
				wp_safe_redirect( $to ? $to : admin_url() );
				exit;
			} else {
				$d['n']++;
				do_action( 'wp_login_failed', $u ? $u->user_login : '', new WP_Error( 'bdn_2fa', '2FA' ) );
				if ( $d['n'] >= 5 ) { delete_transient( $key ); wp_safe_redirect( add_query_arg( 'bdn_2fa', 'expired', wp_login_url() ) ); exit; }
				set_transient( $key, $d, 10 * MINUTE_IN_SECONDS );
				$err = new WP_Error( 'x', 'कोड मिलेन। फोनको Authenticator एपमा हेरेर फेरि राख्नुहोस् (' . ( 5 - $d['n'] ) . ' पटक बाँकी)।' );
			}
		}
		login_header( 'दुई-चरण लगइन', '<p class="message">🔐 <b>' . esc_html( $u ? $u->display_name : '' ) . '</b>, Authenticator एपमा देखिएको <b>६ अंकको कोड</b> राख्नुहोस्।</p>', $err );
		echo '<form method="post" action="' . esc_url( add_query_arg( 'action', 'bdn2fa', wp_login_url() ) ) . '" id="bdn2fa"><input type="hidden" name="bdn_t" value="' . esc_attr( $t ) . '">';
		wp_nonce_field( 'bdn2fa' . $t, '_bdn2fa' );
		echo '<p><label for="bdn_code">सुरक्षा कोड / Authentication code</label><input type="text" name="bdn_code" id="bdn_code" class="input" inputmode="numeric" autocomplete="one-time-code" maxlength="9" required autofocus style="font-size:26px;letter-spacing:.3em;text-align:center"></p>';
		echo '<p style="color:#64748b;font-size:12.5px;margin:-6px 0 14px">फोन छैन? ब्याकअप कोड (जस्तै 1234-5678) राख्नुहोस्।</p><p class="submit"><button type="submit" class="button button-primary button-large" style="width:100%">प्रमाणित गर्नुहोस् / Verify</button></p></form>';
		login_footer( 'bdn_code' );
		exit;
	} );

	add_filter( 'wp_login_errors', function ( $errors ) {
		if ( isset( $_GET['bdn_2fa'] ) ) { $errors->add( 'bdn_2fa', 'दुई-चरण लगइनको समय सकियो वा धेरै गलत कोड राखियो। फेरि लगइन गर्नुहोस्।' ); } // phpcs:ignore
		return $errors;
	} );

	/* भूमिकाअनुसार अनिवार्य: सेटअप नगरेसम्म प्रोफाइल पेजमा पठाउने */
	add_action( 'admin_init', function () {
		if ( wp_doing_ajax() || ! is_user_logged_in() ) { return; }
		$u = wp_get_current_user();
		if ( bdn_2fa_on( $u->ID ) || ! bdn_2fa_required( $u ) ) { return; }
		global $pagenow;
		if ( in_array( $pagenow, array( 'profile.php', 'admin-post.php' ), true ) ) { return; }
		wp_safe_redirect( admin_url( 'profile.php?bdn_2fa_need=1#bdn-2fa' ) );
		exit;
	} );
	add_action( 'admin_notices', function () {
		if ( isset( $_GET['bdn_2fa_need'] ) ) { echo '<div class="notice notice-warning"><p>🔐 <b>सुरक्षाका लागि दुई-चरण लगइन अनिवार्य छ।</b> तल QR स्क्यान गरेर कोड राख्नुहोस्; त्यसपछि मात्र ड्यासबोर्ड खुल्छ।</p></div>'; } // phpcs:ignore
	} );
}

/* ======================================================================
 * पासकी (WebAuthn)
 * ==================================================================== */

/** सानो CBOR पढ्ने */
class BDN_CBOR {
	private $d = '';
	private $p = 0;
	public static function decode( $bin, &$used = null ) {
		$c    = new self();
		$c->d = (string) $bin;
		$v    = $c->item();
		$used = $c->p;
		return $v;
	}
	private function byte() {
		if ( $this->p >= strlen( $this->d ) ) { throw new Exception( 'cbor eof' ); }
		return ord( $this->d[ $this->p++ ] );
	}
	private function take( $n ) {
		if ( $n < 0 || $this->p + $n > strlen( $this->d ) ) { throw new Exception( 'cbor eof' ); }
		$s        = substr( $this->d, $this->p, $n );
		$this->p += $n;
		return $s;
	}
	private function len( $ai ) {
		if ( $ai < 24 ) { return $ai; }
		if ( 24 === $ai ) { return $this->byte(); }
		if ( 25 === $ai ) { return unpack( 'n', $this->take( 2 ) )[1]; }
		if ( 26 === $ai ) { return unpack( 'N', $this->take( 4 ) )[1]; }
		if ( 27 === $ai ) { return unpack( 'J', $this->take( 8 ) )[1]; }
		throw new Exception( 'cbor len' );
	}
	private function item() {
		$ib = $this->byte();
		$mt = $ib >> 5;
		$ai = $ib & 31;
		switch ( $mt ) {
			case 0: return $this->len( $ai );
			case 1: return -1 - $this->len( $ai );
			case 2:
			case 3: return $this->take( $this->len( $ai ) );
			case 4:
				$n = $this->len( $ai ); $a = array();
				for ( $i = 0; $i < $n; $i++ ) { $a[] = $this->item(); }
				return $a;
			case 5:
				$n = $this->len( $ai ); $m = array();
				for ( $i = 0; $i < $n; $i++ ) { $k = $this->item(); $m[ is_scalar( $k ) ? $k : '' ] = $this->item(); }
				return $m;
			case 6: $this->len( $ai ); return $this->item();
			case 7:
				if ( 20 === $ai ) { return false; }
				if ( 21 === $ai ) { return true; }
				if ( 22 === $ai || 23 === $ai ) { return null; }
				if ( 25 === $ai ) { $this->take( 2 ); return 0; }
				if ( 26 === $ai ) { return unpack( 'G', $this->take( 4 ) )[1]; }
				if ( 27 === $ai ) { return unpack( 'E', $this->take( 8 ) )[1]; }
		}
		throw new Exception( 'cbor type' );
	}
}

function bdn_der_len( $n ) {
	if ( $n < 128 ) { return chr( $n ); }
	$b = ltrim( pack( 'N', $n ), "\0" );
	return chr( 0x80 | strlen( $b ) ) . $b;
}
function bdn_der( $tag, $body ) { return chr( $tag ) . bdn_der_len( strlen( $body ) ) . $body; }
function bdn_der_int( $bin ) {
	$bin = ltrim( $bin, "\0" );
	if ( '' === $bin || ord( $bin[0] ) > 0x7f ) { $bin = "\0" . $bin; }
	return bdn_der( 0x02, $bin );
}

/** COSE कुञ्जी → PEM (ES256, RS256) वा Ed25519 */
function bdn_cose_to_pem( $cose, &$alg = 0 ) {
	if ( ! is_array( $cose ) ) { return false; }
	$kty = $cose[1] ?? 0;
	$alg = $cose[3] ?? 0;
	if ( 2 === $kty && 1 === ( $cose[-1] ?? 0 ) && isset( $cose[-2], $cose[-3] ) && 32 === strlen( $cose[-2] ) && 32 === strlen( $cose[-3] ) ) {
		$der = hex2bin( '3059301306072a8648ce3d020106082a8648ce3d030107034200' ) . "\x04" . $cose[-2] . $cose[-3];
	} elseif ( 3 === $kty && isset( $cose[-1], $cose[-2] ) ) {
		$der = bdn_der( 0x30, bdn_der( 0x30, hex2bin( '06092a864886f70d0101010500' ) ) . bdn_der( 0x03, "\0" . bdn_der( 0x30, bdn_der_int( $cose[-1] ) . bdn_der_int( $cose[-2] ) ) ) );
	} elseif ( 1 === $kty && 6 === ( $cose[-1] ?? 0 ) && isset( $cose[-2] ) && function_exists( 'sodium_crypto_sign_verify_detached' ) ) {
		return 'ED25519:' . base64_encode( $cose[-2] );
	} else {
		return false;
	}
	return "-----BEGIN PUBLIC KEY-----\n" . chunk_split( base64_encode( $der ), 64, "\n" ) . "-----END PUBLIC KEY-----\n";
}

function bdn_pk_sig_ok( $pem, $data, $sig ) {
	if ( 0 === strpos( $pem, 'ED25519:' ) ) {
		return function_exists( 'sodium_crypto_sign_verify_detached' ) && strlen( $sig ) === 64 && sodium_crypto_sign_verify_detached( $sig, $data, base64_decode( substr( $pem, 8 ) ) );
	}
	return 1 === openssl_verify( $data, $sig, $pem, OPENSSL_ALGO_SHA256 );
}

/** clientDataJSON जाँच */
function bdn_pk_client_ok( $cdj, $type, $challenge ) {
	$c = json_decode( $cdj, true );
	if ( ! is_array( $c ) || ( $c['type'] ?? '' ) !== $type ) { return 'clientData type'; }
	if ( ! hash_equals( bdn_b64u( $challenge ), (string) ( $c['challenge'] ?? '' ) ) ) { return 'challenge मिलेन'; }
	$origins = array_unique( array( bdn_site_origin(), preg_replace( '#(https?://[^/]+).*#', '$1', admin_url() ) ) );
	if ( ! in_array( (string) ( $c['origin'] ?? '' ), $origins, true ) ) { return 'origin मिलेन: ' . ( $c['origin'] ?? '' ); }
	return true;
}

function bdn_pk_list( $uid ) {
	$l = get_user_meta( $uid, 'bdn_passkeys', true );
	return is_array( $l ) ? $l : array();
}
function bdn_pk_index() {
	$i = get_option( 'bdn_pk_index', array() );
	return is_array( $i ) ? $i : array();
}
function bdn_pk_handle( $uid ) {
	$h = get_user_meta( $uid, 'bdn_pk_handle', true );
	if ( ! $h ) { $h = bdn_b64u( random_bytes( 32 ) ); update_user_meta( $uid, 'bdn_pk_handle', $h ); }
	return $h;
}

function bdn_pk_mail( $uid, $what, $name ) {
	if ( ! nova_opt( 'pk_email' ) ) { return; }
	$u = get_userdata( $uid );
	if ( ! $u || ! $u->user_email ) { return; }
	$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
	wp_mail( $u->user_email, '[' . $site . '] पासकी ' . $what, "नमस्ते {$u->display_name},\n\nतपाईंको खातामा पासकी \"{$name}\" {$what} (" . wp_date( 'Y-m-d H:i' ) . ", IP " . bdn_raw_ip() . ")।\n\nयो तपाईंले गर्नुभएको होइन भने तुरुन्त पासवर्ड बदल्नुहोस् र प्रशासकलाई खबर गर्नुहोस्:\n" . admin_url( 'profile.php' ) . "\n\n— {$site}" );
}

if ( bdn_tool_on( 'passkeys' ) ) {
	/* दर्ता: विकल्प */
	add_action( 'wp_ajax_bdn_pk_reg_opts', function () {
		check_ajax_referer( 'bdn_sec', 'nonce' );
		$u    = wp_get_current_user();
		$chal = random_bytes( 32 );
		update_user_meta( $u->ID, 'bdn_pk_chal', array( bdn_b64u( $chal ), time() + 300 ) );
		$ex = array();
		foreach ( array_keys( bdn_pk_list( $u->ID ) ) as $id ) { $ex[] = array( 'type' => 'public-key', 'id' => $id ); }
		wp_send_json_success( array(
			'challenge'              => bdn_b64u( $chal ),
			'rp'                     => array( 'name' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), 'id' => bdn_rp_id() ),
			'user'                   => array( 'id' => bdn_pk_handle( $u->ID ), 'name' => $u->user_login, 'displayName' => $u->display_name ),
			'pubKeyCredParams'       => array( array( 'type' => 'public-key', 'alg' => -7 ), array( 'type' => 'public-key', 'alg' => -8 ), array( 'type' => 'public-key', 'alg' => -257 ) ),
			'authenticatorSelection' => array( 'residentKey' => 'required', 'requireResidentKey' => true, 'userVerification' => 'preferred' ),
			'attestation'            => 'none',
			'timeout'                => 120000,
			'excludeCredentials'     => $ex,
		) );
	} );

	/* दर्ता: जाँचेर राख्ने */
	add_action( 'wp_ajax_bdn_pk_reg', function () {
		check_ajax_referer( 'bdn_sec', 'nonce' );
		$u    = wp_get_current_user();
		$ch   = get_user_meta( $u->ID, 'bdn_pk_chal', true );
		delete_user_meta( $u->ID, 'bdn_pk_chal' );
		if ( ! is_array( $ch ) || $ch[1] < time() ) { wp_send_json_error( 'समय सकियो, फेरि प्रयास गर्नुहोस्।' ); }
		$cdj = bdn_b64u_dec( wp_unslash( $_POST['clientDataJSON'] ?? '' ) ); // phpcs:ignore
		$ok  = bdn_pk_client_ok( $cdj, 'webauthn.create', bdn_b64u_dec( $ch[0] ) );
		if ( true !== $ok ) { wp_send_json_error( 'प्रमाणीकरण मिलेन (' . $ok . ')' ); }
		try {
			$att  = BDN_CBOR::decode( bdn_b64u_dec( wp_unslash( $_POST['attestationObject'] ?? '' ) ) ); // phpcs:ignore
			$ad   = (string) ( $att['authData'] ?? '' );
			if ( strlen( $ad ) < 55 || ! hash_equals( hash( 'sha256', bdn_rp_id(), true ), substr( $ad, 0, 32 ) ) ) { throw new Exception( 'rpId' ); }
			$fl = ord( $ad[32] );
			if ( ! ( $fl & 0x01 ) || ! ( $fl & 0x40 ) ) { throw new Exception( 'flags' ); }
			$cnt  = unpack( 'N', substr( $ad, 33, 4 ) )[1];
			$clen = unpack( 'n', substr( $ad, 53, 2 ) )[1];
			$cid  = substr( $ad, 55, $clen );
			$cose = BDN_CBOR::decode( substr( $ad, 55 + $clen ) );
			$alg  = 0;
			$pem  = bdn_cose_to_pem( $cose, $alg );
			if ( ! $pem || strlen( $cid ) < 16 ) { throw new Exception( 'key' ); }
		} catch ( Exception $e ) {
			wp_send_json_error( 'पासकी पढ्न सकिएन (' . $e->getMessage() . ')' );
		}
		$id   = bdn_b64u( $cid );
		$name = sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ); // phpcs:ignore
		$name = $name ? mb_substr( $name, 0, 60 ) : ( function_exists( 'bdn_ua_label' ) ? bdn_ua_label( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ) ) : 'पासकी' );
		$list = bdn_pk_list( $u->ID );
		$list[ $id ] = array( 'pk' => $pem, 'alg' => $alg, 'name' => $name, 'c' => time(), 'l' => 0, 'n' => $cnt, 'bk' => ( $fl & 0x08 ) ? 1 : 0 );
		update_user_meta( $u->ID, 'bdn_passkeys', $list );
		$idx        = bdn_pk_index();
		$idx[ $id ] = $u->ID;
		update_option( 'bdn_pk_index', $idx, false );
		bdn_log( 'security', 'पासकी थपियो', $u->user_login . ' · ' . $name );
		bdn_pk_mail( $u->ID, 'थपियो', $name );
		wp_send_json_success( array( 'msg' => 'पासकी "' . $name . '" थपियो। अब लगइन पेजमा "पासकीबाट लगइन" थिच्नुहोस्।' ) );
	} );

	add_action( 'wp_ajax_bdn_pk_del', function () {
		check_ajax_referer( 'bdn_sec', 'nonce' );
		$uid = absint( $_POST['user'] ?? 0 ); // phpcs:ignore
		$id  = sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ); // phpcs:ignore
		if ( ! $uid || ( get_current_user_id() !== $uid && ! current_user_can( 'edit_user', $uid ) ) ) { wp_send_json_error( 'अनुमति छैन।' ); }
		$list = bdn_pk_list( $uid );
		if ( ! isset( $list[ $id ] ) ) { wp_send_json_error( 'भेटिएन।' ); }
		$name = $list[ $id ]['name'];
		unset( $list[ $id ] );
		update_user_meta( $uid, 'bdn_passkeys', $list );
		$idx = bdn_pk_index();
		unset( $idx[ $id ] );
		update_option( 'bdn_pk_index', $idx, false );
		bdn_log( 'security', 'पासकी हटाइयो', $name );
		bdn_pk_mail( $uid, 'हटाइयो', $name );
		wp_send_json_success();
	} );

	/* लगइन: विकल्प */
	$pk_opts = function () {
		if ( ! nova_rate_ok( 'pk_opts', 60, 10 * MINUTE_IN_SECONDS ) ) { wp_send_json_error( 'धेरै प्रयास भयो।' ); }
		$chal = random_bytes( 32 );
		$cid  = wp_generate_password( 24, false );
		set_transient( 'bdn_pkc_' . $cid, bdn_b64u( $chal ), 5 * MINUTE_IN_SECONDS );
		wp_send_json_success( array( 'cid' => $cid, 'challenge' => bdn_b64u( $chal ), 'rpId' => bdn_rp_id(), 'timeout' => 120000, 'userVerification' => 'preferred' ) );
	};
	add_action( 'wp_ajax_nopriv_bdn_pk_auth_opts', $pk_opts );
	add_action( 'wp_ajax_bdn_pk_auth_opts', $pk_opts );

	/* लगइन: जाँचेर भित्र पठाउने */
	$pk_auth = function () {
		$fail = function ( $m ) { do_action( 'wp_login_failed', '', new WP_Error( 'bdn_pk', 'passkey' ) ); wp_send_json_error( $m ); };
		if ( bdn_ip_blocked() ) { wp_send_json_error( 'धेरै गलत प्रयास भयो। केही बेरपछि प्रयास गर्नुहोस्।' ); }
		$cid  = sanitize_text_field( wp_unslash( $_POST['cid'] ?? '' ) ); // phpcs:ignore
		$chal = $cid ? get_transient( 'bdn_pkc_' . $cid ) : '';
		delete_transient( 'bdn_pkc_' . $cid );
		if ( ! $chal ) { wp_send_json_error( 'समय सकियो, फेरि थिच्नुहोस्।' ); }
		$id  = sanitize_text_field( wp_unslash( $_POST['id'] ?? '' ) ); // phpcs:ignore
		$idx = bdn_pk_index();
		$uid = (int) ( $idx[ $id ] ?? 0 );
		$all = $uid ? bdn_pk_list( $uid ) : array();
		if ( ! $uid || ! isset( $all[ $id ] ) ) { $fail( 'यो पासकी यस साइटमा दर्ता छैन (हटाइएको हुन सक्छ)।' ); }
		$cdj = bdn_b64u_dec( wp_unslash( $_POST['clientDataJSON'] ?? '' ) ); // phpcs:ignore
		$ad  = bdn_b64u_dec( wp_unslash( $_POST['authenticatorData'] ?? '' ) ); // phpcs:ignore
		$sig = bdn_b64u_dec( wp_unslash( $_POST['signature'] ?? '' ) ); // phpcs:ignore
		$ok  = bdn_pk_client_ok( $cdj, 'webauthn.get', bdn_b64u_dec( $chal ) );
		if ( true !== $ok ) { $fail( 'प्रमाणीकरण मिलेन (' . $ok . ')' ); }
		if ( strlen( $ad ) < 37 || ! hash_equals( hash( 'sha256', bdn_rp_id(), true ), substr( $ad, 0, 32 ) ) || ! ( ord( $ad[32] ) & 0x01 ) ) { $fail( 'प्रमाणीकरण मिलेन (authData)' ); }
		$k = $all[ $id ];
		if ( ! bdn_pk_sig_ok( $k['pk'], $ad . hash( 'sha256', $cdj, true ), $sig ) ) { $fail( 'हस्ताक्षर मिलेन।' ); }
		$cnt = unpack( 'N', substr( $ad, 33, 4 ) )[1];
		if ( $cnt && $k['n'] && $cnt <= $k['n'] ) { bdn_log( 'security', 'पासकी counter शंकास्पद', $id ); }
		$all[ $id ]['n'] = $cnt;
		$all[ $id ]['l'] = time();
		update_user_meta( $uid, 'bdn_passkeys', $all );
		$u = get_userdata( $uid );
		wp_set_auth_cookie( $uid, true, is_ssl() );
		do_action( 'wp_login', $u->user_login, $u );
		bdn_log( 'security', 'पासकीबाट लगइन', $u->user_login . ' · ' . $k['name'] );
		$to = esc_url_raw( wp_unslash( $_POST['redirect_to'] ?? '' ) ); // phpcs:ignore
		$to = apply_filters( 'login_redirect', $to ? $to : admin_url(), $to, $u );
		wp_send_json_success( array( 'redirect' => wp_validate_redirect( $to, admin_url() ) ) );
	};
	add_action( 'wp_ajax_nopriv_bdn_pk_auth', $pk_auth );
	add_action( 'wp_ajax_bdn_pk_auth', $pk_auth );

	/* लगइन पेजमा बटन */
	add_action( 'login_form', function () {
		if ( ! nova_opt( 'pk_button' ) ) { return; }
		echo '<div class="bdn-pk-login"><div class="bdn-pk-or"><span>वा / or</span></div><button type="button" class="button button-large bdn-pk-btn" data-pk-login>🔐 पासकीबाट लगइन / Sign in with a passkey</button><p class="bdn-pk-msg" data-pk-msg hidden></p></div>';
	} );
	add_action( 'login_enqueue_scripts', function () {
		wp_enqueue_script( 'bdn-security', NOVA_URI . '/assets/js/bdn-security.js', array(), nova_asset_ver( 'assets/js/bdn-security.js' ), true );
		wp_localize_script( 'bdn-security', 'BDN_SEC', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'autofill' => (int) nova_opt( 'pk_autofill' ), 'login' => 1 ) );
		wp_add_inline_style( 'login', '.bdn-pk-login{margin-top:16px;clear:both}.bdn-pk-or{display:flex;align-items:center;gap:10px;color:#94a3b8;font-size:12px;margin:0 0 12px}.bdn-pk-or::before,.bdn-pk-or::after{content:"";flex:1;height:1px;background:#e2e8f0}.bdn-pk-btn{width:100%;justify-content:center;display:flex!important;align-items:center;gap:6px;min-height:42px!important;border-radius:10px!important;font-weight:600!important}.bdn-pk-msg{margin:10px 0 0!important;font-size:13px;color:#b91c1c}.bdn-pk-msg.is-ok{color:#15803d}' );
	} );
}

/* ---------- प्रोफाइल पेज: 2FA र पासकी ---------- */

function bdn_sec_profile( $user ) {
	$own = get_current_user_id() === $user->ID;
	if ( ! bdn_tool_on( 'twofa' ) && ! bdn_tool_on( 'passkeys' ) ) { return; }
	echo '<div class="bdn-secprof" data-user="' . (int) $user->ID . '">';
	if ( bdn_tool_on( 'twofa' ) ) {
		echo '<h2 id="bdn-2fa">🔐 दुई-चरण लगइन / Two-step login</h2><table class="form-table"><tr><th>अवस्था</th><td>';
		if ( bdn_2fa_on( $user->ID ) ) {
			$left = count( (array) get_user_meta( $user->ID, 'bdn_2fa_backup', true ) );
			echo '<p><span class="bdn-badge-ok">✅ सक्रिय</span> Authenticator एप जोडिएको छ · ब्याकअप कोड बाँकी: <b>' . (int) $left . '</b></p><p>';
			if ( $own ) { echo '<button type="button" class="button" data-2fa-backup>नयाँ ब्याकअप कोड बनाउने</button> '; }
			echo '<button type="button" class="button" data-2fa-off>बन्द गर्नुहोस्</button></p><div data-2fa-out></div>';
		} elseif ( $own ) {
			$sec = get_user_meta( $user->ID, 'bdn_2fa_pending', true );
			$sec = $sec ? bdn_unseal( $sec ) : '';
			if ( ! $sec ) { $sec = bdn_b32_encode( random_bytes( 20 ) ); update_user_meta( $user->ID, 'bdn_2fa_pending', bdn_seal( $sec ) ); }
			echo '<div class="bdn-2fa-setup"><div class="bdn-2fa-qr" data-qr="' . esc_attr( bdn_2fa_uri( $user, $sec ) ) . '"></div><div><ol><li>फोनमा <b>Google Authenticator</b>, <b>Microsoft Authenticator</b> वा <b>Authy</b> खोल्नुहोस्।</li><li>"+" थिचेर यो QR स्क्यान गर्नुहोस् (वा कुञ्जी हातैले राख्नुहोस्): <code style="user-select:all">' . esc_html( trim( chunk_split( $sec, 4, ' ' ) ) ) . '</code></li><li>एपमा देखिएको ६ अंकको कोड यहाँ राखेर सक्रिय गर्नुहोस्:</li></ol>';
			echo '<p><input type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="regular-text" style="max-width:150px;font-size:18px;letter-spacing:.2em" data-2fa-code placeholder="123456"> <button type="button" class="button button-primary" data-2fa-on>सक्रिय गर्नुहोस्</button></p><div data-2fa-out></div></div></div>';
		} else {
			echo '<p>बन्द छ। यो प्रयोगकर्ताले आफ्नै प्रोफाइलबाट सक्रिय गर्नुपर्छ।</p>';
		}
		if ( bdn_2fa_required( $user ) && ! bdn_2fa_on( $user->ID ) ) { echo '<p class="description" style="color:#b45309">यो भूमिकाका लागि दुई-चरण लगइन अनिवार्य छ।</p>'; }
		echo '</td></tr></table>';
	}
	if ( bdn_tool_on( 'passkeys' ) ) {
		$list = bdn_pk_list( $user->ID );
		echo '<h2 id="bdn-passkeys">🔑 पासकी / Passkeys</h2><table class="form-table"><tr><th>दर्ता भएका</th><td><div class="bdn-pk-list">';
		if ( ! $list ) { echo '<p class="description">अहिलेसम्म पासकी छैन। फिंगरप्रिन्ट, अनुहार वा PIN बाट पासवर्डबिना लगइन गर्न थप्नुहोस्।</p>'; }
		foreach ( $list as $id => $k ) {
			echo '<div class="bdn-pk-item"><span>🔑</span><div><b>' . esc_html( $k['name'] ) . '</b><small>थपिएको ' . esc_html( wp_date( 'Y-m-d', $k['c'] ) ) . ' · ' . ( $k['l'] ? 'अन्तिम प्रयोग ' . esc_html( human_time_diff( $k['l'] ) ) . ' अघि' : 'प्रयोग भएको छैन' ) . ( ! empty( $k['bk'] ) ? ' · ☁️ सिंक हुने' : '' ) . '</small></div><button type="button" class="button button-small" data-pk-del="' . esc_attr( $id ) . '">हटाउनुहोस्</button></div>';
		}
		echo '</div>';
		if ( $own ) { echo '<p><input type="text" class="regular-text" style="max-width:260px" placeholder="नाम (जस्तै: मेरो फोन)" data-pk-name> <button type="button" class="button button-primary" data-pk-add>+ नयाँ पासकी थप्नुहोस्</button></p>'; }
		echo '<div data-pk-out></div><p class="description">पासवर्ड पुष्टि भएको खातामा मात्र थपिन्छ। एउटा फोन/कम्प्युटर हरायो भने यहाँबाट हटाउनुहोस्।</p></td></tr></table>';
	}
	echo '</div>';
}
add_action( 'show_user_profile', 'bdn_sec_profile', 5 );
add_action( 'edit_user_profile', 'bdn_sec_profile', 5 );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
	$prof = in_array( $hook, array( 'profile.php', 'user-edit.php' ), true );
	$prot = bdn_tool_on( 'protect' ) && nova_opt( 'pr_log' );
	if ( ! $prof && ! $prot && 0 !== strpos( $pg, 'bdn-' ) ) { return; }
	if ( $prof ) { wp_enqueue_script( 'bdn-qr', NOVA_URI . '/assets/js/vendor/qrcode.js', array(), '1.4.4', true ); }
	wp_enqueue_script( 'bdn-security', NOVA_URI . '/assets/js/bdn-security.js', $prof ? array( 'bdn-qr' ) : array(), nova_asset_ver( 'assets/js/bdn-security.js' ), true );
	wp_localize_script( 'bdn-security', 'BDN_SEC', array(
		'ajax'    => admin_url( 'admin-ajax.php' ),
		'nonce'   => wp_create_nonce( 'bdn_sec' ),
		'protect' => $prot ? 1 : 0,
		'blur'    => (int) nova_opt( 'pr_blur' ),
		'page'    => wp_strip_all_tags( get_admin_page_title() ),
	) );
} );

/* 2FA AJAX */
add_action( 'wp_ajax_bdn_2fa', function () {
	check_ajax_referer( 'bdn_sec', 'nonce' );
	$do  = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) ); // phpcs:ignore
	$uid = absint( $_POST['user'] ?? get_current_user_id() ); // phpcs:ignore
	$me  = get_current_user_id();
	if ( 'on' === $do && $uid === $me ) {
		$sec = bdn_unseal( get_user_meta( $me, 'bdn_2fa_pending', true ) );
		if ( ! $sec || ! bdn_2fa_verify( $me, wp_unslash( $_POST['code'] ?? '' ), $sec ) ) { wp_send_json_error( 'कोड मिलेन। फोनको समय ठीक छ कि हेर्नुहोस् र नयाँ कोड राख्नुहोस्।' ); } // phpcs:ignore
		update_user_meta( $me, 'bdn_2fa_secret', bdn_seal( $sec ) );
		update_user_meta( $me, 'bdn_2fa_on', 1 );
		delete_user_meta( $me, 'bdn_2fa_pending' );
		bdn_log( 'security', 'दुई-चरण लगइन सक्रिय', wp_get_current_user()->user_login );
		wp_send_json_success( array( 'codes' => bdn_2fa_new_backup( $me ) ) );
	}
	if ( 'backup' === $do && $uid === $me && bdn_2fa_on( $me ) ) {
		wp_send_json_success( array( 'codes' => bdn_2fa_new_backup( $me ) ) );
	}
	if ( 'off' === $do && ( $uid === $me || current_user_can( 'edit_user', $uid ) ) ) {
		foreach ( array( 'bdn_2fa_on', 'bdn_2fa_secret', 'bdn_2fa_backup', 'bdn_2fa_last' ) as $k ) { delete_user_meta( $uid, $k ); }
		$u = get_userdata( $uid );
		bdn_log( 'security', 'दुई-चरण लगइन बन्द', $u ? $u->user_login : $uid );
		wp_send_json_success();
	}
	wp_send_json_error( 'अनुमति छैन।' );
} );

/* ======================================================================
 * लगइन पेज लुकाउने
 * ==================================================================== */

function bdn_hl_slug() {
	$s = sanitize_title( (string) nova_opt( 'hl_slug' ) );
	return ( $s && ! in_array( $s, array( 'wp-login', 'wp-admin', 'login', 'admin', 'dashboard' ), true ) ) ? $s : 'login-' . substr( md5( home_url() . wp_salt( 'auth' ) ), 0, 6 );
}
function bdn_hl_active() {
	return bdn_tool_on( 'hidelogin' ) && ! ( defined( 'BDN_HIDE_LOGIN_OFF' ) && BDN_HIDE_LOGIN_OFF ) && get_option( 'permalink_structure' );
}
function bdn_hl_url( $scheme = null ) { return home_url( '/' . bdn_hl_slug() . '/', $scheme ); }

function bdn_hl_filter( $url ) {
	if ( false === strpos( (string) $url, 'wp-login.php' ) ) { return $url; }
	$p = wp_parse_url( $url );
	$q = isset( $p['query'] ) ? $p['query'] : '';
	return $q ? add_query_arg( wp_parse_args( $q ), bdn_hl_url() ) : bdn_hl_url();
}

function bdn_hl_block() {
	nocache_headers();
	wp_safe_redirect( '404' === nova_opt( 'hl_block' ) ? home_url( '/404-not-found/' ) : home_url( '/' ), 302 );
	exit;
}

if ( bdn_hl_active() ) {
	foreach ( array( 'site_url', 'network_site_url', 'wp_redirect', 'login_url', 'logout_url', 'lostpassword_url', 'register_url' ) as $f ) {
		add_filter( $f, 'bdn_hl_filter', 99 );
	}
	add_filter( 'site_option_welcome_email', function ( $v ) { return str_replace( 'wp-login.php', trailingslashit( bdn_hl_slug() ), $v ); } );

	add_action( 'init', function () {
		global $pagenow;
		$path = trim( (string) wp_parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH ), '/' ); // phpcs:ignore
		$home = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		$rel  = trim( $home ? preg_replace( '#^' . preg_quote( $home, '#' ) . '#', '', $path ) : $path, '/' );
		if ( bdn_hl_slug() === $rel ) {
			$GLOBALS['bdn_hl_hit'] = 1;
			$pagenow = 'wp-login.php'; // phpcs:ignore
			return;
		}
		$direct = 'wp-login.php' === $pagenow || preg_match( '#(^|/)wp-login\.php$#', $rel );
		if ( $direct ) {
			$act = sanitize_key( wp_unslash( $_GET['action'] ?? '' ) ); // phpcs:ignore
			if ( in_array( $act, array( 'postpass', 'confirmaction' ), true ) ) { return; }
			bdn_hl_block();
		}
		if ( is_admin() && ! is_user_logged_in() && ! wp_doing_ajax() && ! in_array( $pagenow, array( 'admin-post.php', 'async-upload.php' ), true ) && ! ( defined( 'DOING_CRON' ) && DOING_CRON ) ) {
			bdn_hl_block();
		}
		if ( in_array( $rel, array( 'login', 'admin', 'dashboard', 'wp-admin' ), true ) && ! is_user_logged_in() ) { bdn_hl_block(); }
	}, 1 );

	add_action( 'wp_loaded', function () {
		if ( empty( $GLOBALS['bdn_hl_hit'] ) ) { return; }
		global $error, $interim_login, $action, $user_login, $user, $redirect_to; // phpcs:ignore
		@require_once ABSPATH . 'wp-login.php'; // phpcs:ignore
		exit;
	} );

	add_filter( 'redirect_canonical', function ( $r ) { return ! empty( $GLOBALS['bdn_hl_hit'] ) ? false : $r; } );
}

/* ======================================================================
 * Captcha (लगइन), Application password
 * ==================================================================== */

if ( bdn_tool_on( 'login' ) && 'off' !== nova_opt( 'login_captcha' ) ) {
	add_action( 'login_form', function () {
		if ( 'turnstile' === nova_opt( 'login_captcha' ) && nova_opt( 'ts_site' ) ) {
			echo '<div class="cf-turnstile" data-sitekey="' . esc_attr( nova_opt( 'ts_site' ) ) . '" style="margin:0 0 14px"></div><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>'; // phpcs:ignore
			return;
		}
		$a = random_int( 2, 9 );
		$b = random_int( 1, 9 );
		$t = wp_generate_password( 16, false );
		set_transient( 'bdn_cap_' . $t, $a + $b, 15 * MINUTE_IN_SECONDS );
		echo '<p><label for="bdn_cap">जाँच प्रश्न: ' . esc_html( nova_digits_force( $a ) . ' + ' . nova_digits_force( $b ) ) . ' = ?</label><input type="text" name="bdn_cap" id="bdn_cap" class="input" inputmode="numeric" autocomplete="off" required><input type="hidden" name="bdn_cap_t" value="' . esc_attr( $t ) . '"></p>';
	}, 5 );
	add_filter( 'authenticate', function ( $user ) {
		global $pagenow;
		if ( 'wp-login.php' !== $pagenow || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || empty( $_POST['log'] ) ) { return $user; } // phpcs:ignore
		if ( 'turnstile' === nova_opt( 'login_captcha' ) && nova_opt( 'ts_secret' ) ) {
			$r = wp_remote_post( 'https://challenges.cloudflare.com/turnstile/v0/siteverify', array( 'timeout' => 10, 'body' => array( 'secret' => nova_opt( 'ts_secret' ), 'response' => sanitize_text_field( wp_unslash( $_POST['cf-turnstile-response'] ?? '' ) ), 'remoteip' => bdn_raw_ip() ) ) ); // phpcs:ignore
			if ( is_wp_error( $r ) ) { return $user; } // सेवा नचले लगइन नरोक्ने
			$j = json_decode( wp_remote_retrieve_body( $r ), true );
			return empty( $j['success'] ) ? new WP_Error( 'bdn_cap', 'मानव जाँच (Turnstile) पूरा भएन।' ) : $user;
		}
		$t = sanitize_key( wp_unslash( $_POST['bdn_cap_t'] ?? '' ) ); // phpcs:ignore
		$v = $t ? get_transient( 'bdn_cap_' . $t ) : false;
		delete_transient( 'bdn_cap_' . $t );
		$in = (int) nova_ascii_digits( sanitize_text_field( wp_unslash( $_POST['bdn_cap'] ?? '' ) ) ); // phpcs:ignore
		return ( false === $v || (int) $v !== $in ) ? new WP_Error( 'bdn_cap', 'जाँच प्रश्नको उत्तर मिलेन।' ) : $user;
	}, 25 );
}

if ( ! function_exists( 'nova_ascii_digits' ) ) {
	function nova_ascii_digits( $s ) { return strtr( (string) $s, array( '०' => '0', '१' => '1', '२' => '2', '३' => '3', '४' => '4', '५' => '5', '६' => '6', '७' => '7', '८' => '8', '९' => '9' ) ); }
}

if ( bdn_tool_on( 'login' ) ) {
	$mode = nova_opt( 'appw_mode' );
	if ( 'off' === $mode ) { add_filter( 'wp_is_application_passwords_available', '__return_false' ); }
	if ( 'admins' === $mode ) {
		add_filter( 'wp_is_application_passwords_available_for_user', function ( $ok, $user ) { return $ok && user_can( $user, 'manage_options' ); }, 10, 2 );
	}
}

/* ======================================================================
 * Editor lock
 * ==================================================================== */

if ( bdn_tool_on( 'editorlock' ) ) {
	add_filter( 'map_meta_cap', function ( $caps, $cap, $uid ) {
		$allow = array_filter( array_map( 'trim', explode( ',', (string) nova_opt( 'el_users' ) ) ) );
		if ( $allow && $uid ) { $u = get_userdata( $uid ); if ( $u && in_array( $u->user_login, $allow, true ) ) { return $caps; } }
		$edit    = array( 'edit_themes', 'edit_plugins', 'edit_files' );
		$install = array( 'install_plugins', 'install_themes', 'delete_plugins', 'delete_themes', 'upload_plugins', 'upload_themes' );
		if ( ( nova_opt( 'el_edit' ) && in_array( $cap, $edit, true ) ) || ( nova_opt( 'el_install' ) && in_array( $cap, $install, true ) ) ) { return array( 'do_not_allow' ); }
		return $caps;
	}, 10, 3 );
}
function bdn_file_edit_off() { return ( defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT ) || ( bdn_tool_on( 'editorlock' ) && nova_opt( 'el_edit' ) ); }

/* ======================================================================
 * Protection (Screenshot) लग
 * ==================================================================== */

add_action( 'wp_ajax_bdn_protect_log', function () {
	check_ajax_referer( 'bdn_sec', 'nonce' );
	if ( ! bdn_tool_on( 'protect' ) || ! nova_rate_ok( 'prot_' . get_current_user_id(), 40, HOUR_IN_SECONDS ) ) { wp_send_json_success(); }
	$l = get_option( 'bdn_log_protect', array() );
	$l = is_array( $l ) ? $l : array();
	$u = wp_get_current_user();
	array_unshift( $l, array(
		't'  => time(),
		'u'  => $u->display_name . ' (' . $u->user_login . ')',
		'k'  => sanitize_text_field( wp_unslash( $_POST['k'] ?? '' ) ), // phpcs:ignore
		'p'  => mb_substr( sanitize_text_field( wp_unslash( $_POST['p'] ?? '' ) ), 0, 120 ), // phpcs:ignore
		'ip' => bdn_raw_ip(),
		'ua' => function_exists( 'bdn_ua_label' ) ? bdn_ua_label( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ) ) : '',
	) );
	update_option( 'bdn_log_protect', array_slice( $l, 0, 500 ), false );
	wp_send_json_success();
} );

/* ======================================================================
 * नयाँ device पत्ता लगाउने
 * ==================================================================== */

add_action( 'wp_login', function ( $login, $user ) {
	if ( ! nova_opt( 'act_newdev' ) || ! function_exists( 'bdn_ua_label' ) ) { return; }
	$label = bdn_ua_label( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ) );
	$h     = substr( md5( $label ), 0, 10 );
	$dev   = (array) get_user_meta( $user->ID, 'bdn_devices', true );
	if ( isset( $dev[ $h ] ) ) { $dev[ $h ] = time(); update_user_meta( $user->ID, 'bdn_devices', $dev ); return; }
	$first        = empty( array_filter( $dev ) );
	$dev[ $h ]    = time();
	update_user_meta( $user->ID, 'bdn_devices', array_slice( $dev, -15, 15, true ) );
	bdn_log( 'security', 'नयाँ device / New device', $label, 'newdev', $user );
	if ( ! $first && nova_opt( 'act_newdev_mail' ) && $user->user_email ) {
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		wp_mail( $user->user_email, '[' . $site . '] नयाँ उपकरणबाट लगइन', "नमस्ते {$user->display_name},\n\nतपाईंको खातामा नयाँ उपकरण ({$label}) बाट लगइन भयो: " . wp_date( 'Y-m-d H:i' ) . ', IP ' . bdn_raw_ip() . "।\n\nयो तपाईं होइन भने तुरुन्त पासवर्ड बदल्नुहोस्।\n— {$site}" );
	}
}, 20, 2 );

/* ======================================================================
 * फाइल जाँच: WordPress core, BDN Theme, uploads
 * ==================================================================== */

function bdn_core_check_run() {
	global $wp_version, $wp_local_package;
	$loc = ! empty( $wp_local_package ) ? $wp_local_package : 'en_US';
	$r   = wp_remote_get( 'https://api.wordpress.org/core/checksums/1.0/?version=' . rawurlencode( $wp_version ) . '&locale=' . rawurlencode( $loc ), array( 'timeout' => 20 ) );
	$res = array( 't' => time(), 'v' => $wp_version, 'mod' => array(), 'miss' => array(), 'extra' => array(), 'err' => '' );
	if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
		$res['err'] = is_wp_error( $r ) ? $r->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code( $r );
	} else {
		$j  = json_decode( wp_remote_retrieve_body( $r ), true );
		$cs = $j['checksums'] ?? array();
		if ( isset( $cs[ $wp_version ] ) ) { $cs = $cs[ $wp_version ]; }
		if ( ! $cs ) {
			$res['err'] = 'यो संस्करणको checksum wordpress.org मा भेटिएन (beta/RC संस्करण हुन सक्छ)।';
		} else {
			foreach ( $cs as $f => $md5 ) {
				if ( 0 === strpos( $f, 'wp-content/' ) ) { continue; }
				$p = ABSPATH . $f;
				if ( ! file_exists( $p ) ) { if ( count( $res['miss'] ) < 50 ) { $res['miss'][] = $f; } continue; }
				if ( md5_file( $p ) !== $md5 && count( $res['mod'] ) < 50 ) { $res['mod'][] = $f; }
			}
			foreach ( array( 'wp-admin', 'wp-includes' ) as $dir ) {
				$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( ABSPATH . $dir, FilesystemIterator::SKIP_DOTS ) );
				foreach ( $it as $file ) {
					$rel = ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( ABSPATH ) ) ), '/' );
					if ( preg_match( '/\.(php|phtml|phar)$/i', $rel ) && ! isset( $cs[ $rel ] ) && count( $res['extra'] ) < 50 ) { $res['extra'][] = $rel; }
				}
			}
		}
	}
	update_option( 'bdn_core_check', $res, false );
	bdn_log( 'security', 'WordPress फाइल जाँच', $res['err'] ? $res['err'] : count( $res['mod'] ) . ' परिवर्तन · ' . count( $res['extra'] ) . ' अनौठो' );
	return $res;
}

function bdn_theme_check_run() {
	$res  = array( 't' => time(), 'mod' => array(), 'miss' => array(), 'extra' => array(), 'err' => '' );
	$mf   = NOVA_DIR . '/assets/manifest.json';
	$man  = file_exists( $mf ) ? json_decode( (string) file_get_contents( $mf ), true ) : null; // phpcs:ignore
	if ( ! is_array( $man ) || empty( $man['files'] ) ) {
		$res['err'] = 'manifest.json छैन — थिमको मूल zip बाट फेरि अपलोड गर्नुहोस्।';
	} else {
		foreach ( $man['files'] as $f => $h ) {
			$p = NOVA_DIR . '/' . $f;
			if ( ! file_exists( $p ) ) { $res['miss'][] = $f; continue; }
			if ( sha1_file( $p ) !== $h ) { $res['mod'][] = $f; }
		}
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( NOVA_DIR, FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $file ) {
			$rel = ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( NOVA_DIR ) ) ), '/' );
			if ( preg_match( '/\.(php|phtml|phar|js)$/i', $rel ) && ! isset( $man['files'][ $rel ] ) && count( $res['extra'] ) < 50 ) { $res['extra'][] = $rel; }
		}
		$res['v'] = $man['version'] ?? '';
	}
	update_option( 'bdn_theme_check', $res, false );
	return $res;
}

function bdn_uploads_scan( $fresh = false ) {
	$c = get_transient( 'bdn_up_scan' );
	if ( ! $fresh && is_array( $c ) ) { return $c; }
	$up  = wp_upload_dir();
	$bad = array();
	$n   = 0;
	if ( ! empty( $up['basedir'] ) && is_dir( $up['basedir'] ) ) {
		$it = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $up['basedir'], FilesystemIterator::SKIP_DOTS ) );
		foreach ( $it as $f ) {
			if ( ++$n > 60000 ) { break; }
			if ( preg_match( '/\.(php\d?|phtml|phar|pht|cgi|pl|py|sh)$/i', $f->getFilename() ) && 'index.php' !== $f->getFilename() ) {
				$bad[] = ltrim( str_replace( '\\', '/', substr( $f->getPathname(), strlen( $up['basedir'] ) ) ), '/' );
				if ( count( $bad ) >= 30 ) { break; }
			}
		}
	}
	$c = array( 't' => time(), 'bad' => $bad, 'n' => $n );
	set_transient( 'bdn_up_scan', $c, 12 * HOUR_IN_SECONDS );
	return $c;
}

add_action( 'admin_post_bdn_filecheck', function () {
	check_admin_referer( 'bdn_filecheck' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$what = sanitize_key( wp_unslash( $_GET['what'] ?? 'all' ) ); // phpcs:ignore
	if ( in_array( $what, array( 'all', 'core' ), true ) ) { bdn_core_check_run(); }
	if ( in_array( $what, array( 'all', 'theme' ), true ) ) { bdn_theme_check_run(); }
	bdn_uploads_scan( true );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-files&bdn_msg=' . rawurlencode( 'फाइल जाँच सकियो।' ) ) );
	exit;
} );

/* साप्ताहिक आफैँ जाँच */
add_action( 'init', function () {
	if ( bdn_tool_on( 'seccheck' ) && ! wp_next_scheduled( 'bdn_filecheck_cron' ) ) { wp_schedule_event( time() + 3600, 'weekly', 'bdn_filecheck_cron' ); }
} );
add_action( 'bdn_filecheck_cron', function () { bdn_core_check_run(); bdn_theme_check_run(); bdn_uploads_scan( true ); } );
