<?php
/**
 * पेज क्यास: लगइन नभएका पाठकलाई तयारी HTML; पुरानो भए पहिले देखाउने, पछि ताजा पार्ने।
 * LiteSpeed Cache, WP Rocket, W3TC वा WP Super Cache सक्रिय भए आफैँ बन्द हुन्छ।
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function bdn_cache_dir() {
	return WP_CONTENT_DIR . '/cache/bdn-pages';
}

function bdn_cache_other_plugin() {
	if ( defined( 'LSCWP_V' ) ) { return 'LiteSpeed Cache'; }
	if ( defined( 'WP_ROCKET_VERSION' ) ) { return 'WP Rocket'; }
	if ( defined( 'W3TC' ) ) { return 'W3 Total Cache'; }
	if ( function_exists( 'wp_cache_clear_cache' ) ) { return 'WP Super Cache'; }
	if ( defined( 'WPFC_MAIN_PATH' ) ) { return 'WP Fastest Cache'; }
	return '';
}

function bdn_cache_enabled() {
	return bdn_tool_on( 'cache' ) && nova_opt( 'cache_on' ) && ! bdn_cache_other_plugin() && ! ( defined( 'WP_CACHE_BDN_OFF' ) && WP_CACHE_BDN_OFF );
}

/** यो अनुरोध क्यास गर्न मिल्छ? (WordPress लोड हुनुअघि नै थाहा हुने कुरा) */
function bdn_cache_request_ok() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) { return false; }
	$m = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
	if ( 'GET' !== $m && 'HEAD' !== $m ) { return false; }
	foreach ( array_keys( $_COOKIE ) as $c ) { // phpcs:ignore
		if ( preg_match( '/^(wordpress_logged_in_|wordpress_sec_|wp-postpass_|comment_author_|woocommerce_|wp_woocommerce_session_)/', $c ) ) { return false; }
	}
	$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore
	$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
	if ( preg_match( '#(/wp-admin|/wp-login|/wp-json|/xmlrpc|/feed/?$|/wp-cron|\.xml$|\.txt$|/robots|/sitemap)#i', $path ) ) { return false; }
	foreach ( array_filter( array_map( 'trim', preg_split( '/\r\n|\n/', (string) nova_opt( 'cache_exclude' ) ) ) ) as $ex ) {
		if ( '' !== $ex && false !== strpos( $path, $ex ) ) { return false; }
	}
	$q = (string) wp_parse_url( $uri, PHP_URL_QUERY );
	if ( '' !== $q ) {
		parse_str( $q, $args );
		foreach ( array_keys( $args ) as $k ) {
			if ( ! preg_match( '/^(utm_[a-z]+|fbclid|gclid|ref|source|amp)$/', $k ) ) { return false; } // अरू query (खोज, ?patro=) क्यास हुँदैन
		}
	}
	return true;
}

function bdn_cache_key() {
	$host = isset( $_SERVER['HTTP_HOST'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ) ) ) : '';
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH ); // phpcs:ignore
	$dev  = ( nova_opt( 'cache_mobile' ) || (int) nova_opt( 'mobile_ppp' ) > 0 ) && wp_is_mobile() ? 'm' : 'd';
	return array( md5( $host . '|' . rawurldecode( $path ) . '|' . $dev . '|' . ( is_ssl() ? 's' : '' ) ), $host . rawurldecode( $path ) );
}

function bdn_cache_file( $hash ) {
	return bdn_cache_dir() . '/' . substr( $hash, 0, 2 ) . '/' . $hash . '.html';
}

function bdn_cache_ttl() {
	return max( 1, (int) nova_opt( 'cache_ttl' ) ) * MINUTE_IN_SECONDS;
}

/* १) तयारी पेज भए तुरुन्त पठाउने */
add_action( 'init', function () {
	if ( ! bdn_cache_enabled() || ! bdn_cache_request_ok() ) {
		if ( bdn_cache_enabled() && ! headers_sent() && ! is_admin() ) { header( 'X-BDN-Cache: BYPASS' ); }
		return;
	}
	list( $hash ) = bdn_cache_key();
	$file         = bdn_cache_file( $hash );
	if ( ! is_readable( $file ) ) { $GLOBALS['bdn_cache_state'] = 'MISS'; return; }
	$age   = time() - (int) filemtime( $file );
	$fresh = $age < bdn_cache_ttl();
	if ( ! $fresh ) {
		// एक पटकमा एउटाले मात्र नयाँ बनाओस्
		$lock = get_transient( 'bdn_cl_' . $hash );
		$can  = function_exists( 'fastcgi_finish_request' ) || function_exists( 'litespeed_finish_request' );
		if ( $lock || ! $can ) {
			if ( ! $lock ) { set_transient( 'bdn_cl_' . $hash, 1, 60 ); $GLOBALS['bdn_cache_state'] = 'MISS'; return; }
			bdn_cache_send( $file, 'STALE', $age ); // अर्कोले बनाउँदैछ: पुरानै देखाउने
			exit;
		}
		set_transient( 'bdn_cl_' . $hash, 1, 60 );
		bdn_cache_send( $file, 'STALE', $age );
		if ( function_exists( 'fastcgi_finish_request' ) ) { fastcgi_finish_request(); } else { litespeed_finish_request(); }
		$GLOBALS['bdn_cache_state'] = 'REFRESH';
		return; // पाठक गइसक्यो; अब पृष्ठभूमिमा नयाँ बनाउने
	}
	bdn_cache_send( $file, 'HIT', $age );
	exit;
}, 1 );

function bdn_cache_send( $file, $state, $age ) {
	if ( ! headers_sent() ) {
		header( 'Content-Type: text/html; charset=UTF-8' );
		header( 'X-BDN-Cache: ' . $state );
		header( 'Age: ' . (int) $age );
		header( 'Cache-Control: no-cache, must-revalidate, max-age=0' );
		header( 'Vary: Accept-Encoding' );
	}
	if ( 'HEAD' !== ( $_SERVER['REQUEST_METHOD'] ?? 'GET' ) ) { readfile( $file ); } // phpcs:ignore
}

/* २) नयाँ पेज बनाउँदा सुरक्षित गर्ने */
add_action( 'template_redirect', function () {
	$state = $GLOBALS['bdn_cache_state'] ?? '';
	if ( ! $state || ! bdn_cache_enabled() ) { return; }
	if ( is_search() || is_preview() || is_feed() || is_trackback() || is_robots() || is_customize_preview() || post_password_required() || is_user_logged_in() ) { return; }
	if ( 'REFRESH' !== $state && ! headers_sent() ) { header( 'X-BDN-Cache: MISS' ); }
	ob_start( function ( $html ) {
		if ( defined( 'DONOTCACHEPAGE' ) && DONOTCACHEPAGE ) { return $html; }
		$code = http_response_code();
		if ( ( 200 !== $code && 404 !== $code ) || strlen( $html ) < 500 || false === stripos( $html, '</html>' ) ) { return $html; }
		foreach ( headers_list() as $h ) { if ( 0 === stripos( $h, 'Set-Cookie:' ) ) { return $html; } }
		list( $hash, $label ) = bdn_cache_key();
		$file = bdn_cache_file( $hash );
		wp_mkdir_p( dirname( $file ) );
		$tmp = $file . '.' . getmypid() . '.tmp';
		if ( false !== @file_put_contents( $tmp, $html . "\n<!-- BDN Theme पेज क्यास: " . esc_html( $label ) . ' · ' . gmdate( 'Y-m-d H:i:s' ) . " UTC -->" ) ) { // phpcs:ignore
			@rename( $tmp, $file ); // phpcs:ignore
			if ( 404 === $code ) { @touch( $file, time() - (int) ( bdn_cache_ttl() * 0.75 ) ); } // phpcs:ignore — 404 छिटो पुरानो
		}
		delete_transient( 'bdn_cl_' . $hash );
		bdn_cache_stat( 'builds' );
		return $html;
	} );
}, 0 );

function bdn_cache_stat( $k, $n = 1 ) {
	$s = get_option( 'bdn_cache_stats', array() );
	$s = is_array( $s ) ? $s : array();
	$d = current_time( 'Y-m-d' );
	if ( ( $s['day'] ?? '' ) !== $d ) { $s = array( 'day' => $d ); }
	$s[ $k ] = ( $s[ $k ] ?? 0 ) + $n;
	update_option( 'bdn_cache_stats', $s, false );
}

/* ---------- सफा गर्ने ---------- */

function bdn_cache_purge_all() {
	$dir = bdn_cache_dir();
	if ( ! is_dir( $dir ) ) { return 0; }
	$n = 0;
	foreach ( (array) glob( $dir . '/*/*.html' ) as $f ) { if ( @unlink( $f ) ) { $n++; } } // phpcs:ignore
	bdn_cache_stat( 'purges' );
	return $n;
}

/** एउटा URL का क्यास (कम्प्युटर र फोन दुवै) मेटाउने */
function bdn_cache_purge_url( $url ) {
	$p    = wp_parse_url( $url );
	$host = strtolower( $p['host'] ?? '' ) . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	$path = rawurldecode( $p['path'] ?? '/' );
	foreach ( array( 'd', 'm' ) as $dev ) {
		foreach ( array( '', 's' ) as $ssl ) {
			$f = bdn_cache_file( md5( $host . '|' . $path . '|' . $dev . '|' . $ssl ) );
			if ( file_exists( $f ) ) { @unlink( $f ); } // phpcs:ignore
		}
	}
}

/** समाचार बदलिँदा सम्बन्धित पेज */
function bdn_cache_purge_post( $id ) {
	if ( wp_is_post_revision( $id ) ) { return; }
	$urls = array( home_url( '/' ), get_permalink( $id ) );
	foreach ( array( 'category', 'post_tag' ) as $tax ) {
		foreach ( (array) wp_get_post_terms( $id, $tax, array( 'fields' => 'ids' ) ) as $t ) { $l = get_term_link( (int) $t, $tax ); if ( ! is_wp_error( $l ) ) { $urls[] = $l; } }
	}
	$a = (int) get_post_field( 'post_author', $id );
	if ( $a ) { $urls[] = get_author_posts_url( $a ); }
	if ( get_option( 'page_for_posts' ) ) { $urls[] = get_permalink( (int) get_option( 'page_for_posts' ) ); }
	foreach ( array_filter( array_unique( $urls ) ) as $u ) {
		bdn_cache_purge_url( $u );
		for ( $i = 2; $i <= 3; $i++ ) { bdn_cache_purge_url( trailingslashit( $u ) . 'page/' . $i . '/' ); }
	}
}

add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'publish' !== $new && 'publish' !== $old ) { return; }
	if ( ! is_post_type_viewable( $post->post_type ) && ! in_array( $post->post_type, array( 'bdn_story', 'bdn_epaper', 'bdn_poll', 'bdn_ad', 'bdn_team', 'bdn_broadcast' ), true ) ) { return; }
	if ( in_array( $post->post_type, array( 'post', 'page' ), true ) ) { bdn_cache_purge_post( $post->ID ); } else { bdn_cache_purge_url( home_url( '/' ) ); }
}, 10, 3 );
add_action( 'save_post', function ( $id, $post ) { if ( 'publish' === $post->post_status && in_array( $post->post_type, array( 'post', 'page' ), true ) ) { bdn_cache_purge_post( $id ); } }, 20, 2 );
add_action( 'wp_set_comment_status', function ( $cid ) { $c = get_comment( $cid ); if ( $c ) { bdn_cache_purge_url( get_permalink( $c->comment_post_ID ) ); } } );
add_action( 'comment_post', function ( $cid, $ok ) { if ( 1 === (int) $ok ) { $c = get_comment( $cid ); if ( $c ) { bdn_cache_purge_url( get_permalink( $c->comment_post_ID ) ); } } }, 10, 2 );
foreach ( array( 'update_option_nova_opts', 'update_option_bdn_tools', 'switch_theme', 'wp_update_nav_menu', 'update_option_sidebars_widgets', 'customize_save_after', 'update_option_blogname', 'update_option_site_icon' ) as $bdn_h ) {
	add_action( $bdn_h, 'bdn_cache_purge_all' );
}
unset( $bdn_h );

/** क्यासको तथ्यांक */
function bdn_cache_stats() {
	$files = glob( bdn_cache_dir() . '/*/*.html' );
	$files = is_array( $files ) ? $files : array();
	$size  = 0; $fresh = 0; $ttl = bdn_cache_ttl(); $now = time();
	foreach ( $files as $f ) { $size += (int) @filesize( $f ); if ( $now - (int) @filemtime( $f ) < $ttl ) { $fresh++; } } // phpcs:ignore
	$s = get_option( 'bdn_cache_stats', array() );
	return array( 'files' => count( $files ), 'size' => $size, 'fresh' => $fresh, 'builds' => (int) ( $s['builds'] ?? 0 ), 'purges' => (int) ( $s['purges'] ?? 0 ) );
}

/* गति जाँच (AJAX): गृहपृष्ठ दुई पटक */
add_action( 'wp_ajax_bdn_speedtest', function () {
	check_ajax_referer( 'bdn_hub', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error(); }
	$out = array();
	for ( $i = 0; $i < 2; $i++ ) {
		$t = microtime( true );
		$r = wp_remote_get( add_query_arg( array(), home_url( '/' ) ), array( 'timeout' => 30, 'cookies' => array(), 'sslverify' => false, 'headers' => array( 'Cache-Control' => 'no-cache' ) ) );
		$out[] = array(
			'ms'    => (int) round( ( microtime( true ) - $t ) * 1000 ),
			'state' => is_wp_error( $r ) ? $r->get_error_message() : ( wp_remote_retrieve_header( $r, 'x-bdn-cache' ) ? wp_remote_retrieve_header( $r, 'x-bdn-cache' ) : '—' ),
			'kb'    => is_wp_error( $r ) ? 0 : round( strlen( wp_remote_retrieve_body( $r ) ) / 1024 ),
		);
	}
	wp_send_json_success( $out );
} );

/* थिम अपडेट भएपछि पुराना पेज क्यास हटाउने */
add_action( 'init', function () {
	if ( get_option( 'bdn_cache_ver' ) !== NOVA_VERSION ) {
		update_option( 'bdn_cache_ver', NOVA_VERSION, true );
		bdn_cache_purge_all();
	}
}, 5 );
