<?php
/**
 * Push सूचना (Web Push, VAPID) — OneSignal जस्ता तेस्रो सेवा नचाहिने।
 * सूचनामा सन्देश नपठाई "नयाँ छ" भनिन्छ; पाठकको ब्राउजरले साइटबाटै शीर्षक ल्याउँछ (इन्क्रिप्सन नचाहिने)।
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function bdn_push_table() {
	global $wpdb;
	return $wpdb->prefix . 'bdn_push';
}

function bdn_push_install() {
	global $wpdb;
	if ( get_option( 'bdn_push_db' ) === '1' ) { return; }
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	$c = $wpdb->get_charset_collate();
	dbDelta( 'CREATE TABLE ' . bdn_push_table() . " (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		ep_hash char(32) NOT NULL,
		endpoint text NOT NULL,
		p256dh varchar(255) NOT NULL DEFAULT '',
		auth varchar(64) NOT NULL DEFAULT '',
		ua varchar(190) NOT NULL DEFAULT '',
		created datetime NOT NULL,
		last_ok datetime NULL,
		fails smallint(5) unsigned NOT NULL DEFAULT 0,
		PRIMARY KEY  (id),
		UNIQUE KEY ep_hash (ep_hash)
	) $c;" );
	update_option( 'bdn_push_db', '1', false );
}

function bdn_b64u( $s ) { return rtrim( strtr( base64_encode( $s ), '+/', '-_' ), '=' ); }

/** VAPID कुञ्जी (एक पटक बन्छ) */
/** ब्राउजरका push सेवा मात्र (अरू ठेगानामा सर्भरले अनुरोध नपठाओस्) */
function bdn_push_host_ok( $ep ) {
	$h = strtolower( (string) wp_parse_url( $ep, PHP_URL_HOST ) );
	foreach ( (array) apply_filters( 'bdn_push_hosts', array( 'fcm.googleapis.com', 'android.googleapis.com', 'updates.push.services.mozilla.com', 'push.services.mozilla.com', 'notify.windows.com', 'push.apple.com', 'push.opera.com' ) ) as $ok ) {
		if ( $h === $ok || substr( $h, -strlen( '.' . $ok ) ) === '.' . $ok ) { return true; }
	}
	return false;
}

function bdn_vapid() {
	$v = get_option( 'bdn_vapid' );
	if ( is_array( $v ) && ! empty( $v['pub'] ) && ! empty( $v['pem'] ) ) { return $v; }
	if ( ! function_exists( 'openssl_pkey_new' ) ) { return null; }
	$k = openssl_pkey_new( array( 'curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC ) );
	if ( ! $k ) { return null; }
	$d = openssl_pkey_get_details( $k );
	openssl_pkey_export( $k, $pem );
	if ( empty( $d['ec']['x'] ) || ! $pem ) { return null; }
	$pub = "\x04" . str_pad( $d['ec']['x'], 32, "\0", STR_PAD_LEFT ) . str_pad( $d['ec']['y'], 32, "\0", STR_PAD_LEFT );
	$v   = array( 'pub' => bdn_b64u( $pub ), 'pem' => $pem, 'created' => time() );
	update_option( 'bdn_vapid', $v, false );
	return $v;
}

/** DER ECDSA हस्ताक्षर → JWT (r||s, ६४ बाइट) */
function bdn_der_to_jose( $der ) {
	$pos = 2;
	if ( ord( $der[1] ) & 0x80 ) { $pos += ord( $der[1] ) & 0x7f; }
	$out = '';
	for ( $i = 0; $i < 2; $i++ ) {
		$pos++; // 0x02
		$len = ord( $der[ $pos ] );
		$pos++;
		$int = substr( $der, $pos, $len );
		$pos += $len;
		$int  = ltrim( $int, "\0" );
		$out .= str_pad( $int, 32, "\0", STR_PAD_LEFT );
	}
	return $out;
}

function bdn_vapid_jwt( $endpoint ) {
	$v = bdn_vapid();
	if ( ! $v ) { return ''; }
	$p   = wp_parse_url( $endpoint );
	$aud = $p['scheme'] . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
	static $cache = array();
	if ( isset( $cache[ $aud ] ) ) { return $cache[ $aud ]; }
	$h    = bdn_b64u( wp_json_encode( array( 'typ' => 'JWT', 'alg' => 'ES256' ) ) );
	$c    = bdn_b64u( wp_json_encode( array( 'aud' => $aud, 'exp' => time() + 12 * HOUR_IN_SECONDS, 'sub' => 'mailto:' . get_option( 'admin_email' ) ) ) );
	$data = $h . '.' . $c;
	if ( ! openssl_sign( $data, $der, $v['pem'], OPENSSL_ALGO_SHA256 ) ) { return ''; }
	return $cache[ $aud ] = $data . '.' . bdn_b64u( bdn_der_to_jose( $der ) );
}

function bdn_push_on() { return bdn_tool_on( 'push' ); }

/* ---------- REST ---------- */
add_action( 'rest_api_init', function () {
	if ( ! bdn_push_on() ) { return; }
	register_rest_route( 'bdn/v1', '/push/sub', array(
		'methods' => 'POST', 'permission_callback' => '__return_true',
		'callback' => function ( WP_REST_Request $r ) {
			global $wpdb;
			$ep = esc_url_raw( (string) $r->get_param( 'endpoint' ) );
			if ( ! $ep || 0 !== strpos( $ep, 'https://' ) || strlen( $ep ) > 1000 || ! bdn_push_host_ok( $ep ) ) { return new WP_Error( 'bdn_bad', 'गलत', array( 'status' => 400 ) ); }
			if ( ! nova_rate_ok( 'psub', 10, HOUR_IN_SECONDS ) ) { return new WP_Error( 'bdn_rate', 'धेरै प्रयास', array( 'status' => 429 ) ); }
			bdn_push_install();
			$keys = (array) $r->get_param( 'keys' );
			$wpdb->replace( bdn_push_table(), array(
				'ep_hash' => md5( $ep ), 'endpoint' => $ep, 'p256dh' => substr( sanitize_text_field( $keys['p256dh'] ?? '' ), 0, 255 ), 'auth' => substr( sanitize_text_field( $keys['auth'] ?? '' ), 0, 64 ),
				'ua' => substr( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ), 0, 190 ), 'created' => current_time( 'mysql', true ), 'fails' => 0,
			) );
			return array( 'ok' => true );
		},
	) );
	register_rest_route( 'bdn/v1', '/push/unsub', array(
		'methods' => 'POST', 'permission_callback' => '__return_true',
		'callback' => function ( WP_REST_Request $r ) {
			global $wpdb;
			$wpdb->delete( bdn_push_table(), array( 'ep_hash' => md5( esc_url_raw( (string) $r->get_param( 'endpoint' ) ) ) ) );
			return array( 'ok' => true );
		},
	) );
	register_rest_route( 'bdn/v1', '/push/latest', array(
		'methods' => 'GET', 'permission_callback' => '__return_true',
		'callback' => function () {
			$m   = get_option( 'bdn_push_last', array() );
			$res = new WP_REST_Response( wp_parse_args( is_array( $m ) ? $m : array(), array( 'title' => get_bloginfo( 'name' ), 'body' => 'नयाँ समाचार', 'url' => home_url( '/' ), 'icon' => bdn_push_icon(), 'tag' => 'bdn' ) ) );
			$res->header( 'Cache-Control', 'no-store' );
			return $res;
		},
	) );
} );

function bdn_push_icon() {
	$i = nova_opt( 'pwa_icon' ) ? nova_opt( 'pwa_icon' ) : get_site_icon_url( 192 );
	return $i ? $i : NOVA_URI . '/assets/img/icon-512.png';
}

/* ---------- पठाउने ---------- */

/** सूचना तयार गरेर पठाउन सुरु */
function bdn_push_queue( $title, $body, $url, $image = '' ) {
	$msg = array( 'title' => wp_strip_all_tags( $title ), 'body' => wp_strip_all_tags( $body ), 'url' => esc_url_raw( $url ), 'icon' => bdn_push_icon(), 'image' => esc_url_raw( $image ), 'tag' => 'bdn-' . time(), 'time' => time() );
	update_option( 'bdn_push_last', $msg, false );
	update_option( 'bdn_push_cursor', 0, false );
	$log = get_option( 'bdn_push_log', array() );
	$log = is_array( $log ) ? $log : array();
	array_unshift( $log, array( 't' => time(), 'title' => $msg['title'], 'sent' => 0, 'gone' => 0 ) );
	update_option( 'bdn_push_log', array_slice( $log, 0, 30 ), false );
	wp_schedule_single_event( time(), 'bdn_push_cron' );
	spawn_cron();
}

add_action( 'bdn_push_cron', function () {
	global $wpdb;
	bdn_push_install();
	$cursor = (int) get_option( 'bdn_push_cursor', 0 );
	$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT id, endpoint, fails FROM ' . bdn_push_table() . ' WHERE id > %d ORDER BY id ASC LIMIT 200', $cursor ) ); // phpcs:ignore
	if ( ! $rows ) { return; }
	$v = bdn_vapid();
	if ( ! $v ) { return; }
	$reqs = array();
	foreach ( $rows as $s ) {
		$reqs[ $s->id ] = array( 'url' => $s->endpoint, 'type' => 'POST', 'data' => '', 'headers' => array( 'TTL' => '43200', 'Urgency' => 'high', 'Content-Length' => '0', 'Authorization' => 'vapid t=' . bdn_vapid_jwt( $s->endpoint ) . ', k=' . $v['pub'] ) );
	}
	$cls  = class_exists( '\WpOrg\Requests\Requests' ) ? '\WpOrg\Requests\Requests' : 'Requests';
	$resp = $cls::request_multiple( $reqs, array( 'timeout' => 15, 'connect_timeout' => 8 ) );
	$sent = 0; $gone = 0;
	foreach ( $rows as $s ) {
		$r    = $resp[ $s->id ] ?? null;
		$code = ( $r && ! ( $r instanceof Exception ) && isset( $r->status_code ) ) ? (int) $r->status_code : 0;
		if ( $code >= 200 && $code < 300 ) {
			$sent++;
			$wpdb->update( bdn_push_table(), array( 'last_ok' => current_time( 'mysql', true ), 'fails' => 0 ), array( 'id' => $s->id ) );
		} elseif ( 404 === $code || 410 === $code || $s->fails >= 5 ) {
			$gone++;
			$wpdb->delete( bdn_push_table(), array( 'id' => $s->id ) );
		} else {
			$wpdb->update( bdn_push_table(), array( 'fails' => (int) $s->fails + 1 ), array( 'id' => $s->id ) );
		}
	}
	$log = get_option( 'bdn_push_log', array() );
	if ( is_array( $log ) && $log ) { $log[0]['sent'] += $sent; $log[0]['gone'] += $gone; update_option( 'bdn_push_log', $log, false ); }
	$last = end( $rows );
	update_option( 'bdn_push_cursor', (int) $last->id, false );
	if ( 200 === count( $rows ) ) { wp_schedule_single_event( time() + 5, 'bdn_push_cron' ); }
} );

/* समाचार प्रकाशित हुँदा */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( ! bdn_push_on() || 'publish' !== $new || 'publish' === $old || 'post' !== $post->post_type ) { return; }
	if ( get_post_meta( $post->ID, '_nova_demo', true ) || get_post_meta( $post->ID, 'bdn_sync_src', true ) ) { return; }
	wp_schedule_single_event( time() + 20, 'bdn_push_post', array( $post->ID ) );
}, 10, 3 );
add_action( 'bdn_made_breaking', function ( $id ) {
	if ( bdn_push_on() && 'breaking' === nova_opt( 'push_auto' ) && 'publish' === get_post_status( $id ) ) { wp_schedule_single_event( time() + 5, 'bdn_push_post', array( $id ) ); }
} );
add_action( 'bdn_push_post', function ( $id ) {
	$mode = (string) nova_opt( 'push_auto' );
	if ( 'off' === $mode || get_post_meta( $id, 'bdn_pushed', true ) || 'publish' !== get_post_status( $id ) ) { return; }
	if ( 'breaking' === $mode && ! nova_meta( $id, 'breaking' ) ) { return; }
	update_post_meta( $id, 'bdn_pushed', time() );
	$c = nova_primary_cat( $id );
	bdn_push_queue( html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ), ( $c ? $c->name . ' · ' : '' ) . nova_excerpt( $id, 18 ), get_permalink( $id ), (string) get_the_post_thumbnail_url( $id, 'nova-md' ) );
} );

function bdn_push_count() {
	global $wpdb;
	if ( get_option( 'bdn_push_db' ) !== '1' ) { return 0; }
	return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . bdn_push_table() ); // phpcs:ignore
}

/* ---------- सेटिङ पेज ---------- */

bdn_fields( 'push', array(
	'अनुमति माग्ने सानो बक्स' => array(
		array( 'push_title', 'text', 'शीर्षक', '{site} = साइटको नाम' ),
		array( 'push_text', 'text', 'सानो विवरण', '' ),
		array( 'push_delay', 'number', 'पेज खुलेको कति सेकेन्डपछि देखाउने', '', array( 'min' => 0, 'max' => 120 ) ),
		array( 'push_again', 'number', '"No Thanks" थिचेपछि कति दिनपछि फेरि सोध्ने', '', array( 'min' => 1, 'max' => 365 ) ),
	),
	'स्वचालित सूचना' => array(
		array( 'push_auto', 'select', 'समाचार प्रकाशित हुँदा', '', array( 'all' => 'सबै नयाँ समाचारमा', 'breaking' => 'ब्रेकिङ मात्र', 'off' => 'नपठाउने (हातले मात्र)' ) ),
	),
) );

add_action( 'admin_menu', function () { bdn_add_page( 'push', 'Push सूचना', 'edit_others_posts', 'bdn-push', 'bdn_push_page' ); }, 20 );

function bdn_push_page() {
	$v      = bdn_vapid();
	$log    = get_option( 'bdn_push_log', array() );
	$before = '<div class="bdn-kpis"><div class="bdn-stat"><b>' . esc_html( bdn_n( bdn_push_count() ) ) . '</b><span>सूचना पाउने पाठक</span></div><div class="bdn-stat"><b>' . esc_html( $log ? bdn_ago( $log[0]['t'] ) : '—' ) . '</b><span>अन्तिम सूचना</span></div><div class="bdn-stat"><b>' . ( $v ? '✓' : '✗' ) . '</b><span>VAPID कुञ्जी</span></div><div class="bdn-stat"><b>' . ( is_ssl() || 0 === strpos( home_url(), 'https' ) ? '✓' : '✗' ) . '</b><span>HTTPS</span></div></div>';
	$before .= '<div class="bdn-grid2"><div class="nova-group"><h3>अहिले सूचना पठाउनुहोस्</h3><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_push_send">' . wp_nonce_field( 'bdn_push_send', '_wpnonce', true, false );
	$before .= '<p><label><b>शीर्षक</b><input type="text" name="title" class="widefat" required maxlength="120"></label></p><p><label><b>सन्देश</b><input type="text" name="body" class="widefat" maxlength="180"></label></p><p><label><b>लिंक</b><input type="url" name="url" class="widefat" value="' . esc_attr( home_url( '/' ) ) . '"></label></p><p><button class="button button-primary" data-confirm="सबै पाठकलाई सूचना जानेछ। पठाउने?">🔔 पठाउनुहोस्</button></p></form></div>';
	$before .= '<div class="nova-group"><h3>पछिल्ला सूचना</h3><table class="widefat striped bdn-table"><tbody>';
	if ( ! $log ) { $before .= '<tr><td>अहिलेसम्म पठाइएको छैन।</td></tr>'; }
	foreach ( (array) $log as $l ) { $before .= '<tr><td>' . esc_html( bdn_ago( $l['t'] ) ) . '</td><td>' . esc_html( $l['title'] ) . '</td><td>' . esc_html( bdn_n( $l['sent'] ) ) . ' पुग्यो' . ( $l['gone'] ? ' · ' . esc_html( bdn_n( $l['gone'] ) ) . ' हटे' : '' ) . '</td></tr>'; }
	$before .= '</tbody></table><p class="description">Chrome, Edge, Firefox, Android र (होम स्क्रिनमा राखेपछि) iPhone मा काम गर्छ। HTTPS अनिवार्य।</p></div></div>';
	bdn_simple_tool_page( 'push', 'Push सूचना', 'पाठकको फोन/कम्प्युटरमा नयाँ समाचारको सूचना', '🔔', $before );
}

add_action( 'admin_post_bdn_push_send', function () {
	check_admin_referer( 'bdn_push_send' );
	if ( ! current_user_can( 'edit_others_posts' ) ) { wp_die( 'अनुमति छैन।' ); }
	$t = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
	if ( $t ) { bdn_push_queue( $t, sanitize_text_field( wp_unslash( $_POST['body'] ?? '' ) ), esc_url_raw( wp_unslash( $_POST['url'] ?? home_url( '/' ) ) ) ); }
	bdn_log( 'activity', 'Push सूचना पठाइयो: ' . $t );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-push&bdn_msg=' . rawurlencode( 'सूचना पठाउन सुरु भयो (' . bdn_push_count() . ' पाठक)।' ) ) );
	exit;
} );

/** Service worker मा थपिने push भाग */
function bdn_push_sw_js() {
	return "self.addEventListener('push',e=>{e.waitUntil(fetch('" . esc_url_raw( rest_url( 'bdn/v1/push/latest' ) ) . "',{cache:'no-store'}).then(r=>r.json()).catch(()=>({title:'" . esc_js( get_bloginfo( 'name' ) ) . "',body:'नयाँ समाचार',url:'/'})).then(d=>self.registration.showNotification(d.title,{body:d.body,icon:d.icon,badge:d.icon,image:d.image||undefined,tag:d.tag||'bdn',data:{url:d.url},lang:'ne'})))});\n"
		. "self.addEventListener('notificationclick',e=>{e.notification.close();const u=(e.notification.data&&e.notification.data.url)||'/';e.waitUntil(clients.matchAll({type:'window',includeUncontrolled:true}).then(l=>{for(const c of l){if(c.url===u&&'focus' in c)return c.focus()}return clients.openWindow(u)}))});\n";
}
