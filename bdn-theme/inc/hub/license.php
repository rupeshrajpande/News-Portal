<?php
/**
 * BDN Theme लाइसेन्स: key सक्रिय/निष्क्रिय, domain गणना, प्लानअनुसार टुल, थिम अपडेट
 *
 * सर्भर: BDN License Server प्लगइन (cloud.bestdesignnepal.com मा)।
 * wp-config.php मा बदल्न मिल्ने:
 *   define( 'BDN_LICENSE_SERVER', 'https://cloud.bestdesignnepal.com' );
 *   define( 'BDN_LICENSE_DEV', true );   // आफ्नै विकास साइटमा सबै टुल खोल्न (ग्राहकलाई नदिनुहोस्)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'BDN_LICENSE_DEFAULT', 'https://cloud.bestdesignnepal.com' );

/** लाइसेन्स सर्भर: wp-config को BDN_LICENSE_SERVER (भए) → cloud.bestdesignnepal.com */
function bdn_license_server() {
	$s = defined( 'BDN_LICENSE_SERVER' ) ? BDN_LICENSE_SERVER : BDN_LICENSE_DEFAULT;
	return untrailingslashit( (string) apply_filters( 'bdn_license_server', $s ) );
}

/* =========================================================
 * DNS जोगाउने: होस्टिङको DNS ले लाइसेन्स सर्भर भेटेन भने सार्वजनिक DNS
 * (Google / Cloudflare DNS-over-HTTPS) बाट IP खोजेर cURL लाई सिधै त्यहाँ पठाउने।
 * SSL प्रमाणपत्र domain नामैले जाँचिन्छ, त्यसैले सुरक्षित रहन्छ।
 * ======================================================= */

function bdn_license_host() { return strtolower( (string) wp_parse_url( bdn_license_server(), PHP_URL_HOST ) ); }

/** होस्टिङको आफ्नै DNS ले भेट्छ कि? (एक अनुरोधभित्र एक पटक मात्र जाँच) */
function bdn_license_local_dns_ok( $host ) {
	static $c = array();
	if ( ! isset( $c[ $host ] ) ) {
		$c[ $host ] = (bool) filter_var( $host, FILTER_VALIDATE_IP ) || gethostbyname( $host ) !== $host;
	}
	return $c[ $host ];
}

/** सार्वजनिक DNS बाट IPv4 ($fresh = क्यास नहेर्ने) */
function bdn_license_doh( $host, $fresh = false ) {
	$key = 'bdn_lic_ip_' . md5( $host );
	if ( ! $fresh ) {
		$hit = get_transient( $key );
		if ( $hit ) { return $hit; }
	}
	$urls = apply_filters( 'bdn_license_doh', array( 'https://dns.google/resolve?type=A&name=', 'https://cloudflare-dns.com/dns-query?type=A&name=' ) );
	foreach ( $urls as $u ) {
		$r = wp_remote_get( $u . rawurlencode( $host ), array( 'timeout' => 8, 'headers' => array( 'Accept' => 'application/dns-json' ) ) );
		if ( is_wp_error( $r ) ) { continue; }
		$j = json_decode( wp_remote_retrieve_body( $r ), true );
		foreach ( (array) ( $j['Answer'] ?? array() ) as $a ) {
			if ( 1 === (int) ( $a['type'] ?? 0 ) && filter_var( $a['data'] ?? '', FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				set_transient( $key, $a['data'], 6 * HOUR_IN_SECONDS );
				return $a['data'];
			}
		}
	}
	return '';
}

/** लाइसेन्स सर्भरको IP: होस्टिङको DNS नमिले मात्र सार्वजनिक DNS बाट */
function bdn_license_pinned_ip() {
	$host = bdn_license_host();
	if ( ! $host || filter_var( $host, FILTER_VALIDATE_IP ) ) { return ''; }
	return bdn_license_local_dns_ok( $host ) ? '' : bdn_license_doh( $host );
}

/* पुराना सेटिङ (३.१.१–३.१.२ मा हातैले राख्ने ठेगाना/IP) हटाउने */
add_action( 'admin_init', function () {
	if ( false !== get_option( 'bdn_license_server', false ) ) { delete_option( 'bdn_license_server' ); }
	if ( false !== get_option( 'bdn_license_ip', false ) ) { delete_option( 'bdn_license_ip' ); }
} );

add_action( 'http_api_curl', function ( $handle, $args, $url ) {
	$host = bdn_license_host();
	if ( ! $host || strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) ) !== $host || ! defined( 'CURLOPT_RESOLVE' ) ) { return; }
	$ip = bdn_license_pinned_ip();
	if ( ! $ip ) { return; }
	$port = (int) wp_parse_url( $url, PHP_URL_PORT );
	$port = $port ? $port : ( 0 === stripos( $url, 'https' ) ? 443 : 80 );
	curl_setopt( $handle, CURLOPT_RESOLVE, array( $host . ':' . $port . ':' . $ip ) ); // phpcs:ignore
}, 10, 3 );

/* थिम अपडेटको zip: WordPress को "safe" डाउनलोडले DNS नमिलेको host अस्वीकार गर्छ, त्यसैले लाइसेन्स सर्भरको zip यहीँ झार्ने */
add_filter( 'upgrader_pre_download', function ( $reply, $package ) {
	if ( false !== $reply || ! is_string( $package ) || strtolower( (string) wp_parse_url( $package, PHP_URL_HOST ) ) !== bdn_license_host() ) { return $reply; }
	if ( ! function_exists( 'wp_tempnam' ) ) { require_once ABSPATH . 'wp-admin/includes/file.php'; }
	$tmp = wp_tempnam( 'bdn-theme.zip' );
	$r   = wp_remote_get( $package, array( 'timeout' => 300, 'stream' => true, 'filename' => $tmp ) );
	if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
		wp_delete_file( $tmp );
		return new WP_Error( 'download_failed', 'BDN Theme अपडेट डाउनलोड भएन: ' . ( is_wp_error( $r ) ? $r->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code( $r ) ) );
	}
	return $tmp;
}, 10, 2 );

/** प्लान र तिनमा पर्ने टुल (सर्भरले features पठाए त्यही मानिन्छ) */
function bdn_license_plans() {
	$free  = array( 'dashboard', 'skin', 'setup', 'control', 'breaking', 'feature_img', 'slug', 'reactions', 'comments', 'simple_comment', 'login', 'seclog', 'seccheck', 'activity', 'seo', 'reader', 'patro', 'loginhist', 'twofa', 'editorlock' );
	$basic = array_merge( $free, array( 'live', 'videos', 'polls', 'horoscope', 'team', 'title_color', 'ads', 'poster', 'pwa', 'daily', 'design_lib', 'cache', 'notfound', 'audit', 'panchang', 'kundali', 'hidelogin', 'datearchive', 'catimg', 'translate', 'workflow', 'voicetype', 'writers' ) );
	$pro   = array_merge( $basic, array( 'stories', 'epaper', 'broadcast', 'social', 'watermark', 'studio', 'roles', 'payment', 'push', 'assign', 'chat', 'links', 'aivis', 'music', 'voice', 'passkeys', 'protect', 'paywall', 'uploadwm', 'readerchat', 'chatbot', 'newsletter' ) );
	return array(
		'free'  => array( 'Free (लाइसेन्स बिना)', $free ),
		'basic' => array( 'Basic', $basic ),
		'pro'   => array( 'Pro', $pro ),
		'full'  => array( 'Full — every feature', array_keys( bdn_tools() ) ),
	);
}

function bdn_license() {
	$l = get_option( 'bdn_license', array() );
	return wp_parse_args( is_array( $l ) ? $l : array(), array(
		'key' => '', 'status' => 'inactive', 'plan' => 'free', 'plan_label' => '', 'features' => array(), 'used' => 0, 'max' => 0,
		'expires' => 0, 'customer' => '', 'message' => '', 'last_ok' => 0, 'last_check' => 0, 'last_ms' => 0, 'activated' => 0,
		'release' => '', 'release_date' => '', 'latest' => '', 'error' => '', 'staging' => 0, 'pay' => array(),
	) );
}

function bdn_license_save( $l ) {
	update_option( 'bdn_license', $l, false );
	bdn_tool_on( 'flush' );
}

/** यो साइटको domain (www र port बिना) */
function bdn_license_domain() {
	$h = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return preg_replace( '/^www\./', '', $h );
}

/** अहिले चल्ने प्लान */
function bdn_license_plan() {
	if ( defined( 'BDN_LICENSE_DEV' ) && BDN_LICENSE_DEV ) { return 'full'; }
	$l = bdn_license();
	if ( 'valid' !== $l['status'] ) { return 'free'; }
	if ( $l['expires'] && $l['expires'] < time() ) { return 'free'; }
	if ( $l['last_ok'] && time() - $l['last_ok'] > 30 * DAY_IN_SECONDS ) { return 'free'; } // ३० दिनसम्म सर्भर नभेटिए
	return isset( bdn_license_plans()[ $l['plan'] ] ) ? $l['plan'] : 'basic';
}

function bdn_license_allows( $tool ) {
	static $set = null;
	if ( 'flush' === $tool ) { $set = null; return false; }
	if ( null === $set ) {
		$plan = bdn_license_plan();
		$l    = bdn_license();
		$set  = ( 'free' !== $plan && ! empty( $l['features'] ) && is_array( $l['features'] ) && 'full' !== $plan )
			? array_unique( array_merge( bdn_license_plans()['free'][1], $l['features'] ) )
			: bdn_license_plans()[ $plan ][1];
		$set  = array_flip( $set );
	}
	return isset( $set[ $tool ] );
}

/** यो टुल कुन प्लानदेखि */
function bdn_license_min_plan_label( $tool ) {
	foreach ( bdn_license_plans() as $k => $p ) { if ( in_array( $tool, $p[1], true ) ) { return 'free' === $k ? 'Free' : $p[0]; } }
	return 'Full';
}

/** सर्भरलाई सोध्ने */
function bdn_license_call( $endpoint, $body = array() ) {
	global $wp_version;
	$body = array_merge( array( 'domain' => bdn_license_domain(), 'site_url' => home_url( '/' ), 'version' => NOVA_VERSION, 'wp' => $wp_version, 'php' => PHP_VERSION ), $body );
	$t0   = microtime( true );
	$r    = wp_remote_post( bdn_license_server() . '/wp-json/bdn-license/v1/' . $endpoint, array( 'timeout' => 15, 'body' => $body, 'headers' => array( 'Accept' => 'application/json' ) ) );
	$ms   = (int) round( ( microtime( true ) - $t0 ) * 1000 );
	if ( is_wp_error( $r ) ) { return array( 'ok' => false, 'net' => true, 'message' => 'लाइसेन्स सर्भरसम्म पुगिएन — ' . bdn_license_net_hint( $r->get_error_message() ), 'ms' => $ms ); }
	$code = (int) wp_remote_retrieve_response_code( $r );
	$j    = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( ! is_array( $j ) ) { return array( 'ok' => false, 'net' => true, 'message' => 'लाइसेन्स सर्भरको जवाफ मिलेन (HTTP ' . $code . ') — ' . bdn_license_http_hint( $code ), 'ms' => $ms ); }
	$j['ms'] = $ms;
	if ( ! isset( $j['ok'] ) ) { $j['ok'] = false; }
	return $j;
}

/** नेटवर्क त्रुटिको सजिलो कारण */
function bdn_license_net_hint( $err ) {
	$e = strtolower( (string) $err );
	if ( false !== strpos( $e, 'resolve' ) ) { return 'सर्भरको domain भेटिएन (DNS)। ठेगाना सही छ कि र DNS फैलिसक्यो कि जाँच्नुहोस्। (' . $err . ')'; }
	if ( false !== strpos( $e, 'ssl' ) || false !== strpos( $e, 'certificate' ) ) { return 'सर्भरको SSL (https) प्रमाणपत्र मिलेन। cloud सबडोमेनमा SSL जारी भएको छ कि जाँच्नुहोस्। (' . $err . ')'; }
	if ( false !== strpos( $e, 'timed out' ) || false !== strpos( $e, 'timeout' ) ) { return 'सर्भरले समयमै जवाफ दिएन, वा यो होस्टिङले बाहिर अनुरोध पठाउन रोक्यो। (' . $err . ')'; }
	if ( false !== strpos( $e, 'user has blocked' ) ) { return 'wp-config.php मा WP_HTTP_BLOCK_EXTERNAL छ — WP_ACCESSIBLE_HOSTS मा ' . bdn_license_host() . ' थप्नुहोस्। (' . $err . ')'; }
	if ( false !== strpos( $e, 'refused' ) || false !== strpos( $e, 'blocked' ) ) { return 'जडान अस्वीकार भयो — होस्टिङको फायरवाल जाँच्नुहोस्। (' . $err . ')'; }
	return $err;
}

function bdn_license_http_hint( $code ) {
	if ( 404 === $code ) { return 'सर्भरमा "BDN License Server" प्लगइन सक्रिय छैन, वा Settings → Permalinks "Post name" छैन, वा ठेगाना गलत छ।'; }
	if ( in_array( $code, array( 401, 403 ), true ) ) { return 'सर्भरको फायरवाल / Cloudflare / सुरक्षा प्लगइनले /wp-json/bdn-license/ रोक्यो। त्यसलाई अनुमति (allow) दिनुहोस्।'; }
	if ( in_array( $code, array( 301, 302, 307, 308 ), true ) ) { return 'सर्भर अर्को ठेगानामा redirect भयो — http/https वा www मिलाउनुहोस्।'; }
	if ( $code >= 500 ) { return 'सर्भरमा PHP त्रुटि भयो — सर्भरको error log हेर्नुहोस्।'; }
	return 'सर्भरले JSON नपठाएर अरू पेज पठायो।';
}

/** चरणबद्ध जडान जाँच */
function bdn_license_diag() {
	global $wp_version;
	$srv  = bdn_license_server();
	$host = (string) wp_parse_url( $srv, PHP_URL_HOST );
	$out  = array( array( 1, 'सर्भर ठेगाना', $srv . ( defined( 'BDN_LICENSE_SERVER' ) ? ' (wp-config)' : '' ) ) );
	$ip   = $host ? gethostbyname( $host ) : '';
	if ( $ip && $ip !== $host ) {
		$out[] = array( 1, 'DNS', $host . ' → ' . $ip );
	} else {
		$pub = bdn_license_doh( $host, true );
		if ( $pub ) {
			$out[] = array( 1, 'DNS', 'यो होस्टिङको DNS ले ' . $host . ' भेटेन, तर सार्वजनिक DNS बाट IP ' . $pub . ' भेटियो — थिम सिधै यही IP मा जोडिन्छ (SSL domain नामैले जाँचिन्छ)।' );
		} else {
			$out[] = array( 0, 'DNS', $host . ' भेटिएन — होस्टिङ सपोर्टलाई सर्भरको DNS मिलाउन भन्नुहोस्।' );
			return $out;
		}
	}
	$t0 = microtime( true );
	$r  = wp_remote_get( $srv . '/wp-json/bdn-license/v1/info', array( 'timeout' => 15 ) );
	$ms = (int) round( ( microtime( true ) - $t0 ) * 1000 );
	if ( is_wp_error( $r ) ) {
		$out[] = array( 0, 'सर्भरसम्म पुग्ने (GET)', bdn_license_net_hint( $r->get_error_message() ) );
		return $out;
	}
	$code = (int) wp_remote_retrieve_response_code( $r );
	$j    = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( is_array( $j ) && ! empty( $j['ok'] ) ) {
		$out[] = array( 1, 'License Server प्लगइन', 'भेटियो ✓ ' . $ms . ' ms' . ( ! empty( $j['latest'] ) ? ' · रिलिज v' . $j['latest'] : ' · रिलिज अपलोड भएको छैन' ) );
	} else {
		$out[] = array( 0, 'License Server प्लगइन', 'HTTP ' . $code . ' — ' . bdn_license_http_hint( $code ) );
		return $out;
	}
	$l = bdn_license();
	$c = bdn_license_call( 'check', array( 'key' => $l['key'] ? $l['key'] : 'BDN-TEST-0000-0000-00000' ) );
	if ( ! empty( $c['net'] ) ) {
		$out[] = array( 0, 'POST अनुरोध', $c['message'] . ' (GET चल्यो तर POST रोकियो भने सर्भरको फायरवाल/ModSecurity ले रोकेको हुन सक्छ)' );
	} elseif ( ! $l['key'] ) {
		$out[] = array( 1, 'POST अनुरोध', 'चल्यो ✓ — अब तल key राखेर सक्रिय गर्नुहोस्।' );
	} else {
		$out[] = array( ! empty( $c['ok'] ) ? 1 : 0, 'तपाईंको key', ! empty( $c['ok'] ) ? 'मान्य ✓' : ( $c['message'] ?? 'मिलेन' ) );
	}
	return $out;
}

/** सर्भरको जवाफबाट लाइसेन्स अद्यावधिक */
function bdn_license_apply( $l, $r ) {
	$l['last_check'] = time();
	$l['last_ms']    = (int) ( $r['ms'] ?? 0 );
	if ( ! empty( $r['ok'] ) ) {
		$l['status']     = 'valid';
		$l['plan']       = sanitize_key( $r['plan'] ?? 'basic' );
		$l['plan_label'] = sanitize_text_field( $r['plan_label'] ?? '' );
		$l['features']   = array_values( array_filter( array_map( 'sanitize_key', (array) ( $r['features'] ?? array() ) ) ) );
		$l['used']       = (int) ( $r['used'] ?? 0 );
		$l['max']        = (int) ( $r['max'] ?? 0 );
		$l['expires']    = (int) ( $r['expires'] ?? 0 );
		$l['customer']   = sanitize_text_field( $r['customer'] ?? '' );
		$l['message']    = sanitize_text_field( $r['message'] ?? '' );
		$l['latest']     = sanitize_text_field( $r['latest'] ?? '' );
		$l['release_date'] = sanitize_text_field( $r['release_date'] ?? '' );
		$l['staging']    = ! empty( $r['staging'] ) ? 1 : 0;
		$l['pay']        = bdn_license_clean_pay( $r['pay'] ?? array() );
		$l['last_ok']    = time();
		$l['error']      = '';
	} elseif ( ! empty( $r['net'] ) ) {
		$l['error'] = sanitize_text_field( $r['message'] ?? '' ); // सर्भर नभेटिँदा पुरानो स्थिति रहन्छ
	} else {
		$code            = sanitize_key( $r['code'] ?? 'invalid' );
		$l['status']     = in_array( $code, array( 'expired', 'suspended', 'limit', 'not_activated' ), true ) ? $code : 'invalid';
		$l['error']      = sanitize_text_field( $r['message'] ?? 'लाइसेन्स मान्य भएन।' );
		if ( isset( $r['used'] ) ) { $l['used'] = (int) $r['used']; $l['max'] = (int) ( $r['max'] ?? 0 ); }
		if ( 'expired' === $code && ! empty( $r['expires'] ) ) {
			$l['expires'] = (int) $r['expires'];
			$l['pay']     = bdn_license_clean_pay( $r['pay'] ?? array() );
			if ( ! empty( $r['plan_label'] ) ) { $l['plan_label'] = sanitize_text_field( $r['plan_label'] ); }
		}
	}
	return $l;
}

/** सर्भरबाट आएको भुक्तानी विवरण (रकम, तरिका, इतिहास) */
function bdn_license_clean_pay( $p ) {
	if ( ! is_array( $p ) ) { return array(); }
	$t   = function ( $k ) use ( $p ) { return sanitize_text_field( (string) ( $p[ $k ] ?? '' ) ); };
	$out = array(
		'amount'    => $t( 'amount' ),
		'currency'  => $t( 'currency' ),
		'cycle'     => sanitize_key( $p['cycle'] ?? '' ),
		'esewa'     => $t( 'esewa' ),
		'khalti'    => $t( 'khalti' ),
		'bank'      => sanitize_textarea_field( (string) ( $p['bank'] ?? '' ) ),
		'esewa_name' => $t( 'esewa_name' ),
		'qr'        => esc_url_raw( (string) ( $p['qr'] ?? '' ) ),
		'qr_full'   => esc_url_raw( (string) ( $p['qr_full'] ?? '' ) ),
		'qr_name'   => $t( 'qr_name' ),
		'link'      => esc_url_raw( (string) ( $p['link'] ?? '' ) ),
		'checkout'  => esc_url_raw( (string) ( $p['checkout'] ?? '' ) ),
		'epay'      => ! empty( $p['epay'] ) ? 1 : 0,
		'vendor_wa' => preg_replace( '/[^0-9+]/', '', (string) ( $p['vendor_wa'] ?? '' ) ),
		'vendor'    => $t( 'vendor' ),
		'pending'   => ! empty( $p['pending'] ) ? 1 : 0,
		'history'   => array(),
	);
	foreach ( array_slice( (array) ( $p['history'] ?? array() ), 0, 12 ) as $h ) {
		if ( ! is_array( $h ) ) { continue; }
		$out['history'][] = array( 'date' => sanitize_text_field( (string) ( $h['date'] ?? '' ) ), 'amount' => sanitize_text_field( (string) ( $h['amount'] ?? '' ) ), 'method' => sanitize_text_field( (string) ( $h['method'] ?? '' ) ), 'status' => sanitize_key( $h['status'] ?? '' ), 'until' => sanitize_text_field( (string) ( $h['until'] ?? '' ) ) );
	}
	return $out;
}

function bdn_license_activate( $key ) {
	$key = strtoupper( trim( preg_replace( '/[^A-Za-z0-9\-]/', '', (string) $key ) ) );
	$l   = bdn_license();
	if ( strlen( $key ) < 10 ) { $l['error'] = 'लाइसेन्स key मिलेन।'; bdn_license_save( $l ); return $l; }
	$r          = bdn_license_call( 'activate', array( 'key' => $key ) );
	$l['key']   = $key;
	$l          = bdn_license_apply( $l, $r );
	if ( 'valid' === $l['status'] && ! $l['activated'] ) { $l['activated'] = time(); }
	if ( ! empty( $r['net'] ) ) { $l['status'] = 'inactive'; }
	bdn_license_save( $l );
	bdn_license_allows( 'flush' );
	bdn_log( 'security', 'लाइसेन्स सक्रिय प्रयास', ( 'valid' === $l['status'] ? 'सफल' : $l['error'] ) );
	return $l;
}

function bdn_license_deactivate() {
	$l = bdn_license();
	if ( $l['key'] ) { bdn_license_call( 'deactivate', array( 'key' => $l['key'] ) ); }
	delete_option( 'bdn_license' );
	delete_site_transient( 'bdn_theme_update' );
	bdn_license_allows( 'flush' );
	bdn_tool_on( 'flush' );
	bdn_log( 'security', 'लाइसेन्स यो साइटबाट हटाइयो' );
}

function bdn_license_check( $force = false ) {
	$l = bdn_license();
	if ( ! $l['key'] ) { return $l; }
	if ( ! $force && time() - (int) $l['last_check'] < 6 * HOUR_IN_SECONDS ) { return $l; }
	$l = bdn_license_apply( $l, bdn_license_call( 'check', array( 'key' => $l['key'] ) ) );
	bdn_license_save( $l );
	bdn_license_allows( 'flush' );
	return $l;
}

add_action( 'init', function () {
	if ( ! wp_next_scheduled( 'bdn_license_cron' ) ) { wp_schedule_event( time() + HOUR_IN_SECONDS, 'twicedaily', 'bdn_license_cron' ); }
} );
add_action( 'bdn_license_cron', function () { bdn_license_check( true ); } );

/** एक लाइनको लाइसेन्स सार (हरेक BDN पेजमाथि) */
function bdn_license_line() {
	$l    = bdn_license();
	$plan = bdn_license_plan();
	if ( defined( 'BDN_LICENSE_DEV' ) && BDN_LICENSE_DEV ) {
		return '<div class="bdn-lic is-dev">लाइसेन्स: विकास मोड (BDN_LICENSE_DEV) · Full — every feature</div>';
	}
	if ( ! $l['key'] || 'inactive' === $l['status'] ) {
		return '<div class="bdn-lic is-off">🔑 लाइसेन्स सक्रिय छैन — Free प्लान चलिरहेको छ। <a href="' . esc_url( admin_url( 'admin.php?page=bdn-hub&tab=connection' ) ) . '">लाइसेन्स key राख्नुहोस् →</a></div>';
	}
	$tail = substr( $l['key'], -5 );
	$exp  = $l['expires'] ? ( $l['expires'] < time() ? 'म्याद सकियो (' . wp_date( 'Y-m-d', $l['expires'] ) . ')' : 'म्याद: ' . nova_bs_string( $l['expires'] ) ) : 'म्याद नसकिने';
	if ( 'valid' !== $l['status'] ) {
		return '<div class="bdn-lic is-bad">⚠ लाइसेन्स …' . esc_html( $tail ) . ': ' . esc_html( $l['error'] ? $l['error'] : $l['status'] ) . ' <a href="' . esc_url( admin_url( 'admin.php?page=bdn-hub&tab=connection' ) ) . '">मिलाउनुहोस् →</a></div>';
	}
	return '<div class="bdn-lic' . ( $l['error'] ? ' is-warn' : '' ) . '">लाइसेन्स …' . esc_html( $tail ) . ': ' . esc_html( bdn_n( $l['used'] ) . ' / ' . ( $l['max'] ? bdn_n( $l['max'] ) : '∞' ) ) . ' domain प्रयोगमा' . ( $l['staging'] ? ' (यो लोकल/staging साइट गनिँदैन)' : '' ) . ' · ' . esc_html( $l['plan_label'] ? $l['plan_label'] : bdn_license_plans()[ $plan ][0] ) . ' · ' . esc_html( $exp ) . ( $l['error'] ? ' · <span title="' . esc_attr( $l['error'] ) . '">सर्भर जाँच बाँकी</span>' : '' ) . '</div>';
}

/* BDN पेज र ड्यासबोर्डमा लाइसेन्स पट्टी */
add_action( 'in_admin_header', function () {
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
	if ( ! current_user_can( 'manage_options' ) || 0 === strpos( $pg, 'bdnls' ) || ( 0 !== strpos( $pg, 'bdn' ) && 0 !== strpos( $pg, 'nova' ) ) ) { return; }
	add_action( 'all_admin_notices', function () { echo bdn_license_line(); }, 1 ); // phpcs:ignore
} );

/* ---------- थिम अपडेट (लाइसेन्स सर्भरबाट) ---------- */

add_filter( 'pre_set_site_transient_update_themes', function ( $t ) {
	if ( ! is_object( $t ) ) { return $t; }
	$slug = get_template();
	$info = bdn_license_update_info();
	if ( $info && ! empty( $info['new_version'] ) && version_compare( $info['new_version'], NOVA_VERSION, '>' ) && ! empty( $info['package'] ) ) {
		$t->response[ $slug ] = array( 'theme' => $slug, 'new_version' => $info['new_version'], 'url' => $info['url'] ?? 'https://bestdesignnepal.com', 'package' => $info['package'] );
	} elseif ( isset( $t->response[ $slug ] ) && empty( $t->response[ $slug ]['package'] ) ) {
		unset( $t->response[ $slug ] );
	}
	return $t;
} );

function bdn_license_update_info( $force = false ) {
	$l = bdn_license();
	if ( ! $l['key'] || 'valid' !== $l['status'] ) { return null; }
	$c = get_site_transient( 'bdn_theme_update' );
	if ( ! $force && is_array( $c ) ) { return $c; }
	$r = bdn_license_call( 'update', array( 'key' => $l['key'] ) );
	$c = ! empty( $r['ok'] ) ? array( 'new_version' => sanitize_text_field( $r['new_version'] ?? '' ), 'package' => esc_url_raw( $r['package'] ?? '' ), 'url' => esc_url_raw( $r['url'] ?? '' ), 'changelog' => sanitize_textarea_field( $r['changelog'] ?? '' ), 'date' => sanitize_text_field( $r['date'] ?? '' ) ) : array();
	set_site_transient( 'bdn_theme_update', $c, 6 * HOUR_IN_SECONDS );
	if ( $c ) {
		$l['latest']       = $c['new_version'];
		$l['release_date'] = $c['date'];
		bdn_license_save( $l );
	}
	return $c;
}

/* ---------- फारम कार्यहरू ---------- */

add_action( 'admin_post_bdn_license', function () {
	check_admin_referer( 'bdn_license' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$do  = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
	$msg = '';
	if ( 'activate' === $do ) {
		$l   = bdn_license_activate( sanitize_text_field( wp_unslash( $_POST['key'] ?? '' ) ) );
		$msg = 'valid' === $l['status'] ? 'लाइसेन्स सक्रिय भयो ✓' : 'सक्रिय भएन: ' . $l['error'];
	} elseif ( 'check' === $do ) {
		$l = bdn_license_check( true );
		$u = bdn_license_update_info( true );
		delete_site_transient( 'update_themes' );
		$msg = ( 'valid' === $l['status'] ? 'जडान ठीक छ (' . $l['last_ms'] . ' ms)।' : 'जाँच: ' . $l['error'] ) . ( $u && ! empty( $u['new_version'] ) && version_compare( $u['new_version'], NOVA_VERSION, '>' ) ? ' नयाँ संस्करण ' . $u['new_version'] . ' उपलब्ध — Dashboard → Updates बाट अपडेट गर्नुहोस्।' : ' थिम अद्यावधिक छ।' );
	} elseif ( 'deactivate' === $do ) {
		bdn_license_deactivate();
		$msg = 'यो domain लाइसेन्सबाट हटाइयो। अर्को साइटमा प्रयोग गर्न सकिन्छ।';
	} elseif ( 'diag' === $do ) {
		set_transient( 'bdn_license_diag', bdn_license_diag(), 30 * MINUTE_IN_SECONDS );
		$msg = 'जडान जाँच सकियो — तल नतिजा हेर्नुहोस्।';
	}
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-hub&tab=connection&bdn_msg=' . rawurlencode( $msg ) ) );
	exit;
} );

/* लाइसेन्स नभए BDN ड्यासबोर्डमा एक पटक सम्झाउने */
add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) || ( defined( 'BDN_LICENSE_DEV' ) && BDN_LICENSE_DEV ) ) { return; }
	$s = get_current_screen();
	if ( ! $s || ! in_array( $s->id, array( 'themes', 'update-core' ), true ) ) { return; }
	$l = bdn_license();
	if ( 'valid' === $l['status'] ) { return; }
	echo '<div class="notice notice-warning"><p><b>BDN Theme:</b> लाइसेन्स सक्रिय गरेपछि Pro टुल्स र स्वचालित अपडेट खुल्छन्। <a href="' . esc_url( admin_url( 'admin.php?page=bdn-hub&tab=connection' ) ) . '">लाइसेन्स राख्नुहोस्</a></p></div>';
} );
