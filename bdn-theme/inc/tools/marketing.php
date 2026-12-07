<?php
/**
 * मार्केटिङ टुल्स: Advertisements, पोस्टर स्टुडियो, स्वतः शेयर, दैनिक पोस्ट, शेयर वाटरमार्क,
 * Auto Post Sync, Design Studio, News Reader, SEO, Ultra PWA
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	bdn_add_page( 'poster', 'पोस्टर स्टुडियो', 'edit_posts', 'bdn-poster', 'bdn_poster_page' );
	bdn_add_page( 'studio', 'Design Studio', 'manage_options', 'bdn-studio', 'bdn_studio_page' );
	bdn_add_page( 'social', 'स्वतः शेयर (Auto Social)', 'manage_options', 'bdn-social', 'bdn_social_page', 'स्वतः शेयर' );
	bdn_add_page( 'daily', 'दैनिक पोस्ट', 'manage_options', 'bdn-daily', 'bdn_daily_page' );
	bdn_add_page( 'watermark', 'शेयर वाटरमार्क', 'manage_options', 'bdn-watermark', 'bdn_watermark_page' );
	bdn_add_page( 'sync', 'Auto Post Sync', 'manage_options', 'bdn-sync', 'bdn_sync_app_page' );
	bdn_add_page( 'reader', 'News Reader', 'manage_options', 'bdn-reader', 'bdn_np_page' );
	bdn_add_page( 'seo', 'BDN AI SEO', 'manage_options', 'bdn-seo', 'bdn_seo_app_page', 'BDN AI SEO' );
	bdn_add_page( 'pwa', 'Ultra PWA', 'manage_options', 'bdn-pwa', 'bdn_pwa_page' );
}, 20 );

/* ======================================================================
 * Advertisements (क्याम्पेन)
 * ==================================================================== */

function bdn_ad_fields() {
	$slots = array();
	foreach ( nova_ad_slots() as $k => $s ) { $slots[ $k ] = $s[0] . ' (' . $s[1] . ')'; }
	return array(
		'slot'   => array( 'select', 'स्थान', '', $slots ),
		'img'    => array( 'image', 'ब्यानर फोटो', 'सुझाव गरिएको आकारमा।' ),
		'link'   => array( 'url', 'क्लिक गर्दा जाने लिंक', '' ),
		'code'   => array( 'html', 'वा विज्ञापन कोड (AdSense/HTML)', 'कोड राखे फोटोको सट्टा कोड देखिन्छ।', array( 'rows' => 4 ) ),
		'start'  => array( 'date', 'सुरु मिति', 'खाली = अहिलेदेखि' ),
		'end'    => array( 'date', 'अन्त्य मिति', 'खाली = नरोकिने' ),
		'device' => array( 'select', 'उपकरण', '', array( 'all' => 'सबै', 'desktop' => 'कम्प्युटर मात्र', 'mobile' => 'फोन मात्र' ) ),
		'client' => array( 'text', 'विज्ञापनदाता', 'रिपोर्टका लागि' ),
	);
}

add_action( 'init', function () {
	if ( bdn_tool_on( 'ads' ) ) {
		bdn_cpt( 'bdn_ad', 'विज्ञापनहरू', 'विज्ञापन', 'dashicons-megaphone', array( 'title' ), array( 'menu_position' => 58 ) );
	}
} );

add_action( 'add_meta_boxes_bdn_ad', function () {
	add_meta_box( 'bdn_ad_box', 'विज्ञापन विवरण', function ( $post ) {
		bdn_mb_render( $post, bdn_ad_fields() );
		$s = bdn_ad_stats( $post->ID );
		echo '<div class="bdn-kpis"><div class="bdn-stat"><b>' . esc_html( bdn_n( $s['v'] ) ) . '</b><span>देखिएको</span></div><div class="bdn-stat"><b>' . esc_html( bdn_n( $s['c'] ) ) . '</b><span>क्लिक</span></div><div class="bdn-stat"><b>' . esc_html( $s['v'] ? round( $s['c'] * 100 / $s['v'], 2 ) . '%' : '—' ) . '</b><span>CTR</span></div></div>';
	}, 'bdn_ad', 'normal', 'high' );
} );
add_action( 'save_post_bdn_ad', function ( $id ) { bdn_mb_save( $id, bdn_ad_fields() ); delete_transient( 'bdn_ads_live' ); } );

function bdn_ad_stats( $id ) {
	$s = get_post_meta( $id, 'bdn_ad_stats', true );
	return wp_parse_args( is_array( $s ) ? $s : array(), array( 'v' => 0, 'c' => 0, 'd' => array() ) );
}

/** अहिले चलिरहेका क्याम्पेन (स्थानअनुसार) */
function bdn_ads_live() {
	$c = get_transient( 'bdn_ads_live' );
	if ( is_array( $c ) ) { return $c; }
	$c     = array();
	$today = current_time( 'Y-m-d' );
	foreach ( get_posts( array( 'post_type' => 'bdn_ad', 'post_status' => 'publish', 'posts_per_page' => 100, 'fields' => 'ids' ) ) as $id ) {
		$st = (string) get_post_meta( $id, 'bdn_start', true );
		$en = (string) get_post_meta( $id, 'bdn_end', true );
		if ( ( $st && $st > $today ) || ( $en && $en < $today ) ) { continue; }
		$c[ (string) get_post_meta( $id, 'bdn_slot', true ) ][] = $id;
	}
	set_transient( 'bdn_ads_live', $c, HOUR_IN_SECONDS );
	return $c;
}

function bdn_campaign_ad( $slot, $class = '' ) {
	if ( ! bdn_tool_on( 'ads' ) ) { return ''; }
	$live = bdn_ads_live();
	if ( empty( $live[ $slot ] ) ) { return ''; }
	$id   = $live[ $slot ][ array_rand( $live[ $slot ] ) ];
	$img  = (string) get_post_meta( $id, 'bdn_img', true );
	$code = (string) get_post_meta( $id, 'bdn_code', true );
	$link = (string) get_post_meta( $id, 'bdn_link', true );
	if ( ! $img && ! $code ) { return ''; }
	$dev = (string) get_post_meta( $id, 'bdn_device', true );
	$cls = 'nv-ad nv-ad--' . sanitize_html_class( $slot ) . ( in_array( $dev, array( 'desktop', 'mobile' ), true ) ? ' nv-only-' . $dev : '' ) . ( $class ? ' ' . $class : '' );
	$h   = '<div class="' . esc_attr( $cls ) . '" data-bdn-ad="' . (int) $id . '">';
	if ( nova_opt( 'ad_label' ) && 'mobile_sticky' !== $slot ) { $h .= '<span class="nv-ad__l">' . esc_html( nova_opt( 'ad_label' ) ) . '</span>'; }
	if ( $code ) {
		$h .= '<div class="nv-ad__code">' . $code . '</div>';
	} else {
		$tag = '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( get_the_title( $id ) ) . '" loading="lazy" decoding="async">';
		$h  .= $link ? '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener sponsored">' . $tag . '</a>' : $tag;
	}
	if ( 'mobile_sticky' === $slot ) { $h .= '<button type="button" class="nv-ad__x" data-ad-close aria-label="बन्द">' . nova_icon( 'close', 14 ) . '</button>'; }
	return $h . '</div>';
}

add_action( 'rest_api_init', function () {
	register_rest_route( 'bdn/v1', '/ad', array(
		'methods' => 'POST', 'permission_callback' => '__return_true',
		'callback' => function ( WP_REST_Request $r ) {
			$ids  = array_slice( array_map( 'absint', (array) $r->get_param( 'ids' ) ), 0, 12 );
			$type = 'c' === $r->get_param( 't' ) ? 'c' : 'v';
			if ( ! nova_rate_ok( 'ad' . $type, 'c' === $type ? 30 : 400, HOUR_IN_SECONDS ) ) { return array( 'ok' => false ); }
			$day = current_time( 'Y-m-d' );
			foreach ( array_unique( $ids ) as $id ) {
				if ( 'bdn_ad' !== get_post_type( $id ) ) { continue; }
				$s = bdn_ad_stats( $id );
				$s[ $type ]++;
				$s['d'][ $day ][ $type ] = ( $s['d'][ $day ][ $type ] ?? 0 ) + 1;
				if ( count( $s['d'] ) > 60 ) { ksort( $s['d'] ); $s['d'] = array_slice( $s['d'], -60, null, true ); }
				update_post_meta( $id, 'bdn_ad_stats', $s );
			}
			return array( 'ok' => true );
		},
	) );
} );

add_filter( 'manage_bdn_ad_posts_columns', function ( $c ) {
	unset( $c['date'] );
	return array_merge( $c, array( 'bdn_slot' => 'स्थान', 'bdn_when' => 'अवधि', 'bdn_v' => 'देखिएको', 'bdn_c' => 'क्लिक', 'bdn_st' => 'स्थिति' ) );
} );
add_action( 'manage_bdn_ad_posts_custom_column', function ( $col, $id ) {
	$s = bdn_ad_stats( $id );
	switch ( $col ) {
		case 'bdn_slot':
			$slots = nova_ad_slots();
			$k     = (string) get_post_meta( $id, 'bdn_slot', true );
			echo esc_html( $slots[ $k ][0] ?? $k );
			break;
		case 'bdn_when':
			echo esc_html( ( get_post_meta( $id, 'bdn_start', true ) ?: '—' ) . ' → ' . ( get_post_meta( $id, 'bdn_end', true ) ?: '∞' ) );
			break;
		case 'bdn_v':
			echo esc_html( bdn_n( $s['v'] ) );
			break;
		case 'bdn_c':
			echo esc_html( bdn_n( $s['c'] ) . ( $s['v'] ? ' (' . round( $s['c'] * 100 / $s['v'], 1 ) . '%)' : '' ) );
			break;
		case 'bdn_st':
			$live = in_array( $id, array_merge( array(), ...array_values( bdn_ads_live() ?: array( array() ) ) ), true );
			$end  = (string) get_post_meta( $id, 'bdn_end', true );
			echo $live ? '<span class="bdn-status bdn-status--live">चलिरहेको</span>' : ( $end && $end < current_time( 'Y-m-d' ) ? '<span class="bdn-status bdn-status--draft">म्याद सकियो</span>' : '<span class="bdn-status">पर्खिँदै</span>' );
			break;
	}
}, 10, 2 );

/* ======================================================================
 * पोस्टर स्टुडियो
 * ==================================================================== */

function bdn_poster_page() {
	$sel   = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore
	$posts = get_posts( array( 'posts_per_page' => 40, 'post_status' => 'publish' ) );
	if ( $sel && ! in_array( $sel, wp_list_pluck( $posts, 'ID' ), true ) && 'post' === get_post_type( $sel ) ) { array_unshift( $posts, get_post( $sel ) ); }
	$data = array();
	foreach ( $posts as $p ) {
		$c      = nova_primary_cat( $p );
		$data[] = array(
			'id' => $p->ID, 'title' => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ), 'cat' => $c ? $c->name : '', 'date' => nova_bs_string( get_post_time( 'U', true, $p ), true ),
			'img' => (string) get_the_post_thumbnail_url( $p, 'full' ), 'excerpt' => nova_excerpt( $p, 26 ), 'url' => wp_get_shortlink( $p->ID ) ? wp_get_shortlink( $p->ID ) : get_permalink( $p ),
			'breaking' => (bool) nova_meta( $p->ID, 'breaking' ),
		);
	}
	wp_enqueue_script( 'bdn-poster', NOVA_URI . '/assets/js/poster.js', array(), nova_asset_ver( 'assets/js/poster.js' ), true );
	wp_localize_script( 'bdn-poster', 'BDN_POSTER', array(
		'posts' => $data, 'sel' => $sel, 'site' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ), 'domain' => wp_parse_url( home_url(), PHP_URL_HOST ),
		'logo' => (string) nova_opt( 'logo' ), 'brand' => nova_hex( 'c_brand' ), 'accent' => nova_hex( 'c_accent' ), 'ink' => nova_hex( 'c_nav' ),
		'font' => 'Mukta', 'fb' => (string) nova_opt( 's_facebook' ),
	) );
	bdn_page_open( 'पोस्टर स्टुडियो', 'समाचारबाट सामाजिक सञ्जालका लागि पोस्टर — ४ डिजाइन × ४ आकार', '🖼️' );
	echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Mukta:wght@500;700;800&display=swap">';
	echo '<div class="bdn-poster"><div class="bdn-poster__side nova-group"><p><label><b>समाचार</b><select class="widefat" data-p-post></select></label></p>';
	echo '<p><b>डिजाइन</b></p><div class="bdn-poster__opts" data-p-design><button type="button" class="is-on" data-v="classic">क्लासिक</button><button type="button" data-v="bold">बोल्ड</button><button type="button" data-v="breaking">ब्रेकिङ</button><button type="button" data-v="quote">उद्धरण</button></div>';
	echo '<p><b>आकार</b></p><div class="bdn-poster__opts" data-p-size><button type="button" class="is-on" data-v="1080x1080">वर्ग १:१</button><button type="button" data-v="1080x1350">पोस्ट ४:५</button><button type="button" data-v="1080x1920">स्टोरी ९:१६</button><button type="button" data-v="1200x630">लिंक १.९:१</button></div>';
	echo '<p><label><b>शीर्षक (बदल्न मिल्ने)</b><textarea class="widefat" rows="3" data-p-title></textarea></label></p><p><label><b>तलको पाठ</b><input type="text" class="widefat" data-p-foot></label></p>';
	echo '<p><label><b>रंग</b> <input type="color" data-p-color></label> <label><input type="checkbox" data-p-logo checked> लोगो</label></p>';
	echo '<p><button type="button" class="button button-primary button-hero" data-p-dl>⬇ PNG डाउनलोड</button></p><p class="description" data-p-msg>फोटो अर्को डोमेन (CDN) बाट आएमा डाउनलोड नहुन सक्छ; त्यस्तो बेला फिचर फोटो मिडियामा अपलोड गर्नुहोस्।</p></div>';
	echo '<div class="bdn-poster__stage"><canvas data-p-canvas width="1080" height="1080"></canvas></div></div>';
	bdn_page_close();
}

/* ======================================================================
 * स्वतः शेयर (Facebook Page, Telegram)
 * ==================================================================== */

bdn_fields( 'social', array(
	'Facebook Page' => array(
		array( 'soc_fb_page', 'text', 'Page ID', 'Facebook Page को नम्बर (Page → About → Page ID)।' ),
		array( 'soc_fb_token', 'password', 'Page Access Token', 'Meta for Developers बाट pages_manage_posts अनुमतिसहितको लामो अवधिको Page token।' ),
	),
	'Telegram' => array(
		array( 'soc_tg_token', 'password', 'Bot Token', '@BotFather बाट। बोटलाई च्यानलमा Admin बनाउनुहोस्।' ),
		array( 'soc_tg_chat', 'text', 'च्यानल', 'जस्तै: @mynewschannel' ),
	),
	'नियम' => array(
		array( 'soc_tpl', 'textarea', 'पोस्टको ढाँचा', '{title} {excerpt} {url} {cat} {site} प्रयोग गर्न मिल्छ।', array( 'rows' => 4 ) ),
		array( 'soc_breaking', 'toggle', 'ब्रेकिङ चिन्ह लागेका समाचार मात्र पठाउने', '' ),
	),
) );

function bdn_social_ready() {
	return ( nova_opt( 'soc_fb_page' ) && nova_opt( 'soc_fb_token' ) ) || ( nova_opt( 'soc_tg_token' ) && nova_opt( 'soc_tg_chat' ) );
}

function bdn_social_text( $p ) {
	$c = nova_primary_cat( $p );
	return trim( strtr( (string) nova_opt( 'soc_tpl' ), array(
		'{title}' => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ), '{excerpt}' => nova_excerpt( $p, 30 ), '{url}' => get_permalink( $p ),
		'{cat}' => $c ? $c->name : '', '{site}' => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
	) ) );
}

function bdn_social_log( $msg, $ok ) {
	$l = get_option( 'bdn_social_log', array() );
	$l = is_array( $l ) ? $l : array();
	array_unshift( $l, array( 't' => time(), 'm' => mb_substr( $msg, 0, 200 ), 'ok' => $ok ? 1 : 0 ) );
	update_option( 'bdn_social_log', array_slice( $l, 0, 60 ), false );
}

/** एउटा समाचार पठाउने; array( सेवा => ठीक/त्रुटि ) */
function bdn_social_send( $post_id, $test = false ) {
	$p    = get_post( $post_id );
	$text = $test ? 'परीक्षण: ' . get_bloginfo( 'name' ) . ' बाट स्वतः शेयर जडान ठीक छ। ' . home_url( '/' ) : bdn_social_text( $p );
	$out  = array();
	if ( nova_opt( 'soc_fb_page' ) && nova_opt( 'soc_fb_token' ) ) {
		$body = array( 'message' => $text, 'access_token' => nova_opt( 'soc_fb_token' ) );
		if ( ! $test ) { $body['link'] = get_permalink( $p ); }
		$r = wp_remote_post( 'https://graph.facebook.com/v21.0/' . rawurlencode( nova_opt( 'soc_fb_page' ) ) . '/feed', array( 'timeout' => 20, 'body' => $body ) );
		$j = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
		$out['Facebook'] = is_wp_error( $r ) ? $r->get_error_message() : ( ! empty( $j['id'] ) ? true : ( $j['error']['message'] ?? 'अज्ञात त्रुटि' ) );
	}
	if ( nova_opt( 'soc_tg_token' ) && nova_opt( 'soc_tg_chat' ) ) {
		$api = 'https://api.telegram.org/bot' . nova_opt( 'soc_tg_token' ) . '/';
		$img = $test ? '' : (string) get_the_post_thumbnail_url( $p, 'large' );
		$r   = $img
			? wp_remote_post( $api . 'sendPhoto', array( 'timeout' => 20, 'body' => array( 'chat_id' => nova_opt( 'soc_tg_chat' ), 'photo' => $img, 'caption' => mb_substr( $text, 0, 1000 ) ) ) )
			: wp_remote_post( $api . 'sendMessage', array( 'timeout' => 20, 'body' => array( 'chat_id' => nova_opt( 'soc_tg_chat' ), 'text' => $text ) ) );
		$j = is_wp_error( $r ) ? null : json_decode( wp_remote_retrieve_body( $r ), true );
		$out['Telegram'] = is_wp_error( $r ) ? $r->get_error_message() : ( ! empty( $j['ok'] ) ? true : ( $j['description'] ?? 'अज्ञात त्रुटि' ) );
	}
	foreach ( $out as $svc => $res ) { bdn_social_log( $svc . ': ' . ( true === $res ? '✓ ' : '✗ ' . $res . ' — ' ) . ( $test ? 'परीक्षण' : get_the_title( $p ) ), true === $res ); }
	return $out;
}

if ( bdn_tool_on( 'social' ) ) {
	add_action( 'transition_post_status', function ( $new, $old, $post ) {
		if ( 'publish' !== $new || 'publish' === $old || 'post' !== $post->post_type || ! bdn_social_ready() ) { return; }
		if ( get_post_meta( $post->ID, 'bdn_social_done', true ) || get_post_meta( $post->ID, 'bdn_sync_src', true ) || get_post_meta( $post->ID, '_nova_demo', true ) ) { return; }
		wp_schedule_single_event( time() + 45, 'bdn_social_cron', array( $post->ID ) );
	}, 10, 3 );
	add_action( 'bdn_made_breaking', function ( $id ) {
		if ( nova_opt( 'soc_breaking' ) && 'publish' === get_post_status( $id ) && ! get_post_meta( $id, 'bdn_social_done', true ) && bdn_social_ready() ) { wp_schedule_single_event( time() + 5, 'bdn_social_cron', array( $id ) ); }
	} );
}
add_action( 'bdn_social_cron', function ( $id ) {
	if ( ! bdn_tool_on( 'social' ) || get_post_meta( $id, 'bdn_social_done', true ) || 'publish' !== get_post_status( $id ) ) { return; }
	if ( nova_opt( 'soc_breaking' ) && ! nova_meta( $id, 'breaking' ) ) { return; }
	update_post_meta( $id, 'bdn_social_done', time() );
	bdn_social_send( $id );
} );

function bdn_social_page() {
	$log    = get_option( 'bdn_social_log', array() );
	$after  = '<div class="nova-group"><h3>जाँच</h3><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_social_test' ), 'bdn_social_test' ) ) . '">परीक्षण सन्देश पठाउनुहोस्</a></p><h3>पछिल्ला पठाइ</h3><table class="widefat striped bdn-table"><tbody>';
	if ( ! $log ) { $after .= '<tr><td>अहिलेसम्म केही पठाइएको छैन।</td></tr>'; }
	foreach ( (array) $log as $l ) { $after .= '<tr><td>' . esc_html( bdn_ago( $l['t'] ) ) . '</td><td>' . ( $l['ok'] ? '<span class="bdn-status bdn-status--live">ठीक</span>' : '<span class="bdn-status bdn-status--pending">त्रुटि</span>' ) . '</td><td>' . esc_html( $l['m'] ) . '</td></tr>'; }
	$after .= '</tbody></table><p class="description">समाचार प्रकाशित भएको करिब १ मिनेटपछि पठाइन्छ (WordPress cron)। डेमो र Sync बाट आएका समाचार पठाइँदैनन्।</p></div>';
	bdn_simple_tool_page( 'social', 'स्वतः शेयर', 'प्रकाशित समाचार Facebook Page र Telegram मा आफैँ', '📣', '', $after );
}

add_action( 'admin_post_bdn_social_test', function () {
	check_admin_referer( 'bdn_social_test' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$r   = bdn_social_ready() ? bdn_social_send( 0, true ) : array();
	$msg = $r ? implode( ' · ', array_map( function ( $k, $v ) { return $k . ': ' . ( true === $v ? 'ठीक ✓' : $v ); }, array_keys( $r ), $r ) ) : 'पहिले Facebook वा Telegram विवरण राख्नुहोस्।';
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-social&bdn_msg=' . rawurlencode( $msg ) ) );
	exit;
} );

/* ======================================================================
 * दैनिक पोस्ट (विनिमय दर र राशिफल)
 * ==================================================================== */

bdn_fields( 'daily', array(
	'दैनिक समाचार' => array(
		array( 'daily_fx', 'toggle', 'हरेक दिन "आजको विनिमय दर" समाचार', 'नेपाल राष्ट्र बैंकको दर।' ),
		array( 'daily_rashi', 'toggle', 'आजको राशिफल सुरक्षित गर्दा "आजको राशिफल" समाचार', 'राशिफल पेजमा आजको मिति राखेर सुरक्षित गरेपछि।' ),
		array( 'daily_time', 'time', 'विनिमय दर समाचार प्रकाशित हुने समय', 'राष्ट्र बैंकले दर बिहान सार्वजनिक गर्छ।' ),
		array( 'daily_cat', 'category', 'श्रेणी', '' ),
	),
) );

add_action( 'bdn_saved_daily', function () { wp_clear_scheduled_hook( 'bdn_daily_cron' ); } );

add_action( 'init', function () {
	if ( ! bdn_tool_on( 'daily' ) || ! nova_opt( 'daily_fx' ) ) { wp_clear_scheduled_hook( 'bdn_daily_cron' ); return; }
	if ( wp_next_scheduled( 'bdn_daily_cron' ) ) { return; }
	$t    = preg_match( '/^(\d{2}):(\d{2})$/', (string) nova_opt( 'daily_time' ), $m ) ? $m : array( '', '07', '00' );
	$next = new DateTime( 'today ' . $t[1] . ':' . $t[2], wp_timezone() );
	if ( $next->getTimestamp() <= time() ) { $next->modify( '+1 day' ); }
	wp_schedule_event( $next->getTimestamp(), 'daily', 'bdn_daily_cron' );
} );

function bdn_daily_exists( $key ) {
	return (bool) get_posts( array( 'posts_per_page' => 1, 'fields' => 'ids', 'post_status' => 'any', 'meta_key' => 'bdn_daily', 'meta_value' => $key ) );
}

function bdn_daily_insert( $key, $title, $content, $excerpt ) {
	$cat = get_category_by_slug( (string) nova_opt( 'daily_cat' ) );
	$id  = wp_insert_post( array( 'post_title' => $title, 'post_content' => $content, 'post_excerpt' => $excerpt, 'post_status' => 'publish', 'post_category' => $cat ? array( $cat->term_id ) : array(), 'post_author' => (int) ( get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) )[0] ?? 1 ) ) );
	if ( $id && ! is_wp_error( $id ) ) { update_post_meta( $id, 'bdn_daily', $key ); bdn_log( 'activity', 'दैनिक पोस्ट: ' . $title ); return $id; }
	return 0;
}

function bdn_daily_fx( $force = false ) {
	$key = 'fx-' . current_time( 'Y-m-d' );
	if ( ! $force && bdn_daily_exists( $key ) ) { return 0; }
	delete_transient( 'nova_fx' );
	$fx = nova_forex_rates();
	if ( empty( $fx['rates'] ) ) { return 0; }
	$bs   = nova_bs_string( time(), true );
	$rows = '';
	foreach ( $fx['rates'] as $r ) { $rows .= '<tr><td>' . esc_html( $r['name'] . ' (' . $r['iso'] . ')' ) . '</td><td>' . esc_html( nova_digits_force( $r['unit'] ) ) . '</td><td>' . esc_html( nova_digits_force( number_format( $r['buy'], 2 ) ) ) . '</td><td>' . esc_html( nova_digits_force( number_format( $r['sell'], 2 ) ) ) . '</td></tr>'; }
	$usd = '';
	foreach ( $fx['rates'] as $r ) { if ( 'USD' === $r['iso'] ) { $usd = 'अमेरिकी डलर एकको खरिद दर रु. ' . nova_digits_force( number_format( $r['buy'], 2 ) ) . ' र बिक्री दर रु. ' . nova_digits_force( number_format( $r['sell'], 2 ) ) . ' कायम गरिएको छ।'; } }
	$content = '<!-- wp:paragraph --><p>नेपाल राष्ट्र बैंकले आज ' . esc_html( $bs ) . ' का लागि विदेशी मुद्राको विनिमय दर सार्वजनिक गरेको छ। ' . esc_html( $usd ) . '</p><!-- /wp:paragraph --><!-- wp:table --><figure class="wp-block-table"><table><thead><tr><th>मुद्रा</th><th>एकाइ</th><th>खरिद (रु.)</th><th>बिक्री (रु.)</th></tr></thead><tbody>' . $rows . '</tbody></table></figure><!-- /wp:table --><!-- wp:paragraph --><p><em>स्रोत: नेपाल राष्ट्र बैंक</em></p><!-- /wp:paragraph -->';
	return bdn_daily_insert( $key, 'आजको विनिमय दर: ' . $bs, $content, $usd );
}

add_action( 'bdn_daily_cron', function () {
	if ( bdn_tool_on( 'daily' ) && nova_opt( 'daily_fx' ) ) { bdn_daily_fx(); }
} );

add_action( 'bdn_rashifal_saved', function ( $period ) {
	if ( 'day' !== $period || ! bdn_tool_on( 'daily' ) || ! nova_opt( 'daily_rashi' ) ) { return; }
	$key = 'rashi-' . current_time( 'Y-m-d' );
	if ( bdn_daily_exists( $key ) ) { return; }
	$d = nova_rashifal_data();
	if ( count( array_filter( (array) $d['signs'] ) ) < 12 ) { return; }
	$c = '';
	foreach ( nova_rashi_signs() as $k => $s ) { $c .= '<!-- wp:heading {"level":3} --><h3>' . esc_html( $s[1] . ' ' . $s[0] ) . ' <small>(' . esc_html( $s[2] ) . ')</small></h3><!-- /wp:heading --><!-- wp:paragraph --><p>' . esc_html( $d['signs'][ $k ] ) . '</p><!-- /wp:paragraph -->'; }
	bdn_daily_insert( $key, 'आजको राशिफल: ' . nova_bs_string( time(), true ), $c, 'आजको दिन तपाईंको राशिका लागि कस्तो छ? पढ्नुहोस् १२ राशिको राशिफल।' );
} );

function bdn_daily_page() {
	$next   = wp_next_scheduled( 'bdn_daily_cron' );
	$before = '<div class="nova-group"><h3>स्थिति</h3><p>अर्को विनिमय दर समाचार: <b>' . ( $next ? esc_html( wp_date( 'Y-m-d H:i', $next ) ) : 'तालिका छैन' ) . '</b></p><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_daily_now' ), 'bdn_daily_now' ) ) . '">अहिले नै विनिमय दर समाचार बनाउनुहोस्</a></p><ul class="bdn-mini-list">';
	foreach ( get_posts( array( 'posts_per_page' => 6, 'meta_key' => 'bdn_daily', 'post_status' => 'any' ) ) as $p ) { $before .= '<li><a href="' . esc_url( get_edit_post_link( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a> <small>' . esc_html( bdn_ago( get_post_time( 'U', true, $p ) ) ) . '</small></li>'; }
	$before .= '</ul></div>';
	bdn_simple_tool_page( 'daily', 'दैनिक पोस्ट', 'हरेक दिन विनिमय दर र राशिफलको समाचार आफैँ', '🗓️', $before );
}

add_action( 'admin_post_bdn_daily_now', function () {
	check_admin_referer( 'bdn_daily_now' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$id = bdn_daily_fx( true );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-daily&bdn_msg=' . rawurlencode( $id ? 'विनिमय दर समाचार प्रकाशित भयो।' : 'राष्ट्र बैंकबाट दर आएन। केही बेरपछि फेरि प्रयास गर्नुहोस्।' ) ) );
	exit;
} );

/* ======================================================================
 * शेयर वाटरमार्क (Open Graph फोटो)
 * ==================================================================== */

bdn_fields( 'watermark', array(
	'वाटरमार्क' => array(
		array( 'wm_logo', 'image', 'वाटरमार्क लोगो (PNG, पारदर्शी)', 'खाली राखे साइटको मुख्य लोगो।' ),
		array( 'wm_pos', 'select', 'लोगोको स्थान', '', array( 'br' => 'तल दायाँ', 'bl' => 'तल बायाँ', 'tr' => 'माथि दायाँ', 'tl' => 'माथि बायाँ' ) ),
		array( 'wm_band', 'toggle', 'तल ब्रान्ड रंगको पट्टी', '' ),
	),
) );
add_action( 'bdn_saved_watermark', function () { update_option( 'bdn_wm_ver', time(), false ); } );

function bdn_wm_image( $post_id ) {
	if ( ! function_exists( 'imagecreatetruecolor' ) ) { return ''; }
	$tid = get_post_thumbnail_id( $post_id );
	if ( ! $tid ) { return ''; }
	$up   = wp_upload_dir();
	$ver  = substr( md5( $tid . '|' . get_option( 'bdn_wm_ver' ) . '|' . nova_opt( 'wm_pos' ) . nova_opt( 'wm_band' ) . nova_opt( 'c_brand' ) ), 0, 8 );
	$rel  = 'bdn-og/' . $post_id . '-' . $ver . '.jpg';
	$file = trailingslashit( $up['basedir'] ) . $rel;
	if ( file_exists( $file ) ) { return trailingslashit( $up['baseurl'] ) . $rel; }
	$src = get_attached_file( $tid );
	if ( ! $src || ! file_exists( $src ) ) { return ''; }
	$raw = @imagecreatefromstring( (string) file_get_contents( $src ) ); // phpcs:ignore
	if ( ! $raw ) { return ''; }
	$W = 1200; $H = 630;
	$im = imagecreatetruecolor( $W, $H );
	$sw = imagesx( $raw ); $sh = imagesy( $raw );
	$scale = max( $W / $sw, $H / $sh );
	$cw = (int) ( $W / $scale ); $ch = (int) ( $H / $scale );
	imagecopyresampled( $im, $raw, 0, 0, (int) ( ( $sw - $cw ) / 2 ), (int) ( ( $sh - $ch ) / 2 ), $W, $H, $cw, $ch );
	imagedestroy( $raw );
	$hex = ltrim( nova_hex( 'c_brand' ), '#' );
	$bc  = imagecolorallocate( $im, hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	$band = nova_opt( 'wm_band' ) ? 14 : 0;
	if ( $band ) { imagefilledrectangle( $im, 0, $H - $band, $W, $H, $bc ); }
	$logo_url = nova_opt( 'wm_logo' ) ? nova_opt( 'wm_logo' ) : nova_opt( 'logo' );
	$lpath    = $logo_url ? str_replace( trailingslashit( $up['baseurl'] ), trailingslashit( $up['basedir'] ), $logo_url ) : '';
	if ( $lpath && 0 === strpos( $logo_url, get_template_directory_uri() ) ) { $lpath = str_replace( get_template_directory_uri(), get_template_directory(), $logo_url ); }
	if ( $lpath && file_exists( $lpath ) && ! preg_match( '/\.svg$/i', $lpath ) ) {
		$lg = @imagecreatefromstring( (string) file_get_contents( $lpath ) ); // phpcs:ignore
		if ( $lg ) {
			$lw = imagesx( $lg ); $lh = imagesy( $lg );
			$th = 64; $tw = (int) round( $lw * $th / $lh );
			if ( $tw > 320 ) { $tw = 320; $th = (int) round( $lh * $tw / $lw ); }
			$pad = 18; $bw = $tw + $pad * 2; $bh = $th + $pad * 2; $m = 28;
			$pos = (string) nova_opt( 'wm_pos' );
			$x = false !== strpos( $pos, 'l' ) ? $m : $W - $bw - $m;
			$y = 0 === strpos( $pos, 't' ) ? $m : $H - $bh - $m - $band;
			$white = imagecolorallocatealpha( $im, 255, 255, 255, 12 );
			imagefilledrectangle( $im, $x, $y, $x + $bw, $y + $bh, $white );
			imagefilledrectangle( $im, $x, $y + $bh - 5, $x + $bw, $y + $bh, $bc );
			imagealphablending( $im, true );
			imagecopyresampled( $im, $lg, $x + $pad, $y + $pad, 0, 0, $tw, $th, $lw, $lh );
			imagedestroy( $lg );
		}
	}
	wp_mkdir_p( dirname( $file ) );
	imagejpeg( $im, $file, 86 );
	imagedestroy( $im );
	return file_exists( $file ) ? trailingslashit( $up['baseurl'] ) . $rel : '';
}

add_filter( 'nova_og_image', function ( $img ) {
	if ( is_singular( 'post' ) && bdn_tool_on( 'watermark' ) ) {
		$w = bdn_wm_image( get_queried_object_id() );
		if ( $w ) { return $w; }
	}
	if ( ! $img && bdn_tool_on( 'seo' ) && nova_opt( 'seo_og_image' ) ) { return nova_opt( 'seo_og_image' ); }
	return $img;
} );

function bdn_watermark_page() {
	$p      = get_posts( array( 'posts_per_page' => 1, 'meta_key' => '_thumbnail_id' ) );
	$prev   = $p ? bdn_wm_image( $p[0]->ID ) : '';
	$before = '<div class="nova-group"><h3>नमुना (Facebook मा यस्तै देखिन्छ)</h3>' . ( $prev ? '<img src="' . esc_url( $prev . '?v=' . time() ) . '" alt="" style="max-width:600px;width:100%;border-radius:10px">' : '<p>फिचर फोटो भएको समाचार छैन वा सर्भरमा GD छैन।</p>' ) . '<p class="description">पहिले सेयर भइसकेको लिंकको फोटो Facebook ले पुरानै राख्न सक्छ; <a href="https://developers.facebook.com/tools/debug/" target="_blank" rel="noopener">Sharing Debugger</a> मा "Scrape Again" थिच्नुहोस्।</p></div>';
	bdn_simple_tool_page( 'watermark', 'शेयर वाटरमार्क', 'Facebook/WhatsApp मा सेयर हुने फोटोमा लोगो', '💧', $before );
}

/* ======================================================================
 * Auto Post Sync
 * ==================================================================== */

bdn_fields( 'sync', array(
	'स्रोत' => array(
		array( 'sync_sources', 'textarea', 'स्रोत साइट (एक लाइनमा एक)', 'ढाँचा: https://site.com | श्रेणी-slug — आफ्नै वा अनुमति भएका WordPress साइट मात्र।', array( 'rows' => 4 ) ),
		array( 'sync_status', 'select', 'ल्याएका समाचार', '', array( 'draft' => 'मस्यौदामा राख्ने (सम्पादकले हेरेर प्रकाशित)', 'publish' => 'सिधै प्रकाशित' ) ),
		array( 'sync_cat', 'category', 'पूर्वनिर्धारित श्रेणी', '' ),
		array( 'sync_hours', 'number', 'कति घण्टामा एक पटक', '', array( 'min' => 1, 'max' => 24 ) ),
		array( 'sync_images', 'toggle', 'फिचर फोटो पनि ल्याउने', '' ),
	),
) );

add_action( 'init', function () {
	if ( bdn_tool_on( 'sync' ) && trim( (string) nova_opt( 'sync_sources' ) ) ) {
		if ( ! wp_next_scheduled( 'bdn_sync_cron' ) ) { wp_schedule_event( time() + 300, 'hourly', 'bdn_sync_cron' ); }
	} elseif ( wp_next_scheduled( 'bdn_sync_cron' ) ) {
		wp_clear_scheduled_hook( 'bdn_sync_cron' );
	}
} );

add_action( 'bdn_sync_cron', function () {
	$last = (int) get_option( 'bdn_sync_last', 0 );
	if ( time() - $last < max( 1, (int) nova_opt( 'sync_hours' ) ) * HOUR_IN_SECONDS - 120 ) { return; }
	bdn_sync_run();
} );

function bdn_sync_run() {
	update_option( 'bdn_sync_last', time(), false );
	$made = 0;
	foreach ( preg_split( '/\r\n|\n/', (string) nova_opt( 'sync_sources' ) ) as $line ) {
		$p   = array_map( 'trim', explode( '|', $line ) );
		$url = esc_url_raw( $p[0] ?? '' );
		if ( ! $url || ! wp_http_validate_url( $url ) ) { continue; }
		$api = trailingslashit( $url ) . 'wp-json/wp/v2/posts?per_page=10&_embed=wp:featuredmedia';
		$r   = wp_safe_remote_get( $api, array( 'timeout' => 20 ) );
		if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) { bdn_sync_log( $url . ': ' . ( is_wp_error( $r ) ? $r->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code( $r ) ), false ); continue; }
		$items = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( ! is_array( $items ) ) { continue; }
		$cat = get_category_by_slug( sanitize_title( $p[1] ?? '' ) );
		if ( ! $cat ) { $cat = get_category_by_slug( (string) nova_opt( 'sync_cat' ) ); }
		$n = 0;
		foreach ( array_reverse( $items ) as $it ) {
			$link = esc_url_raw( $it['link'] ?? '' );
			if ( ! $link || get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 1, 'meta_key' => 'bdn_sync_src', 'meta_value' => $link ) ) ) { continue; }
			$title = wp_strip_all_tags( html_entity_decode( $it['title']['rendered'] ?? '', ENT_QUOTES, 'UTF-8' ) );
			if ( ! $title ) { continue; }
			$host    = wp_parse_url( $url, PHP_URL_HOST );
			$content = wp_kses_post( $it['content']['rendered'] ?? '' ) . '<p class="bdn-sync-src"><em>स्रोत: <a href="' . esc_url( $link ) . '" rel="noopener">' . esc_html( $host ) . '</a></em></p>';
			$id      = wp_insert_post( array( 'post_title' => $title, 'post_content' => $content, 'post_excerpt' => wp_strip_all_tags( html_entity_decode( $it['excerpt']['rendered'] ?? '', ENT_QUOTES, 'UTF-8' ) ), 'post_status' => 'publish' === nova_opt( 'sync_status' ) ? 'publish' : 'draft', 'post_category' => $cat ? array( $cat->term_id ) : array() ) );
			if ( ! $id || is_wp_error( $id ) ) { continue; }
			update_post_meta( $id, 'bdn_sync_src', $link );
			$img = $it['_embedded']['wp:featuredmedia'][0]['source_url'] ?? '';
			if ( $img && nova_opt( 'sync_images' ) ) {
				require_once ABSPATH . 'wp-admin/includes/media.php';
				require_once ABSPATH . 'wp-admin/includes/file.php';
				require_once ABSPATH . 'wp-admin/includes/image.php';
				$aid = media_sideload_image( esc_url_raw( $img ), $id, $title, 'id' );
				if ( ! is_wp_error( $aid ) ) { set_post_thumbnail( $id, $aid ); }
			}
			$n++;
		}
		$made += $n;
		bdn_sync_log( $host ?? $url, true, $n );
	}
	return $made;
}

function bdn_sync_log( $src, $ok, $n = 0 ) {
	$l = get_option( 'bdn_sync_log', array() );
	$l = is_array( $l ) ? $l : array();
	array_unshift( $l, array( 't' => time(), 's' => $src, 'ok' => $ok ? 1 : 0, 'n' => $n ) );
	update_option( 'bdn_sync_log', array_slice( $l, 0, 40 ), false );
}

function bdn_sync_page() {
	$after = '<div class="nova-group"><h3>अहिले नै</h3><p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_sync_now' ), 'bdn_sync_now' ) ) . '">अहिले Sync गर्नुहोस्</a></p><table class="widefat striped bdn-table"><tbody>';
	$log   = get_option( 'bdn_sync_log', array() );
	if ( ! $log ) { $after .= '<tr><td>अहिलेसम्म Sync भएको छैन।</td></tr>'; }
	foreach ( (array) $log as $l ) { $after .= '<tr><td>' . esc_html( bdn_ago( $l['t'] ) ) . '</td><td>' . esc_html( $l['s'] ) . '</td><td>' . ( $l['ok'] ? esc_html( bdn_n( $l['n'] ) ) . ' नयाँ' : '<span class="bdn-status bdn-status--pending">त्रुटि</span>' ) . '</td></tr>'; }
	$after .= '</tbody></table><p class="description">स्रोत साइटको REST API (wp-json) खुला हुनुपर्छ। अरूको सामग्री अनुमतिबिना नल्याउनुहोस्।</p></div>';
	bdn_simple_tool_page( 'sync', 'Auto Post Sync', 'आफ्नै अर्को WordPress साइटबाट समाचार ल्याउने', '🔄', '', $after );
}

add_action( 'admin_post_bdn_sync_now', function () {
	check_admin_referer( 'bdn_sync_now' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$n = bdn_sync_run();
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-sync&tab=pull&bdn_msg=' . rawurlencode( $n . ' नयाँ समाचार आयो।' ) ) );
	exit;
} );

/* ======================================================================
 * Design Studio (हेर्दै बदल्ने)
 * ==================================================================== */

function bdn_studio_keys() {
	return array( 'preset', 'c_brand', 'c_accent', 'c_nav', 'c_head', 'c_paper', 'font_head', 'font_body', 'radius', 'header_layout', 'card_style', 'sec_style', 'nav_style', 'title_weight', 'fs_base' );
}

/* पूर्वावलोकनमा अस्थायी सेटिङ (प्रशासकलाई मात्र) */
add_filter( 'nova_opts_loaded', function ( $o ) {
	if ( is_admin() || empty( $_GET['bdn_preview'] ) || ! function_exists( 'wp_get_current_user' ) || ! did_action( 'init' ) || ! current_user_can( 'manage_options' ) ) { return $o; } // phpcs:ignore
	$in = json_decode( base64_decode( sanitize_text_field( wp_unslash( $_GET['bdn_preview'] ) ) ), true ); // phpcs:ignore
	if ( ! is_array( $in ) ) { return $o; }
	if ( ! empty( $in['preset'] ) && isset( nova_presets()[ $in['preset'] ] ) ) { $o = array_merge( $o, nova_presets()[ $in['preset'] ]['set'] ); }
	bdn_need_panel();
	$fields = nova_schema_fields_all();
	foreach ( bdn_studio_keys() as $k ) {
		if ( 'preset' === $k || ! isset( $in[ $k ] ) || ! isset( $fields[ $k ] ) ) { continue; }
		$v = nova_sanitize_field( $fields[ $k ], $in );
		if ( null !== $v ) { $o[ $k ] = $v; }
	}
	$o['dark_mode'] = 'off';
	return $o;
} );
add_action( 'init', function () { if ( ! empty( $_GET['bdn_preview'] ) ) { nova_opt( 'flush' ); } }, 1 ); // phpcs:ignore

function nova_schema_fields_all() {
	static $out = null;
	if ( null !== $out ) { return $out; }
	$out = array();
	foreach ( nova_schema() as $tab ) {
		foreach ( $tab['groups'] as $fields ) { foreach ( $fields as $f ) { $out[ $f[0] ] = $f; } }
	}
	return $out;
}

function bdn_studio_page() {
	$f = nova_schema_fields_all();
	bdn_page_open( 'Design Studio', 'साइट हेर्दै रंग, अक्षर र लेआउट बदल्नुहोस्', '🎨' );
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="bdn-studio" data-studio data-home="' . esc_url( home_url( '/' ) ) . '"><input type="hidden" name="action" value="bdn_studio_save">';
	wp_nonce_field( 'bdn_studio' );
	echo '<div class="bdn-studio__side"><div class="bdn-studio__sec"><b>तयारी डिजाइन</b><select name="nova_opts[preset]" data-sk="preset"><option value="">— अहिलेकै —</option>';
	foreach ( nova_presets() as $k => $p ) { echo '<option value="' . esc_attr( $k ) . '">' . esc_html( $p['name'] ) . '</option>'; }
	echo '</select></div><div class="bdn-studio__sec"><b>रंग</b><div class="bdn-studio__colors">';
	foreach ( array( 'c_brand' => 'मुख्य', 'c_accent' => 'सहायक', 'c_nav' => 'मेनु', 'c_head' => 'हेडर', 'c_paper' => 'पृष्ठभूमि' ) as $k => $l ) {
		echo '<label><input type="color" name="nova_opts[' . esc_attr( $k ) . ']" value="' . esc_attr( nova_hex( $k ) ) . '" data-sk="' . esc_attr( $k ) . '"><span>' . esc_html( $l ) . '</span></label>';
	}
	echo '</div></div>';
	foreach ( array( 'font_head' => 'शीर्षकको अक्षर', 'font_body' => 'मुख्य अक्षर', 'header_layout' => 'हेडर', 'nav_style' => 'मेनु शैली', 'card_style' => 'कार्ड', 'sec_style' => 'खण्ड शीर्षक', 'title_weight' => 'शीर्षक मोटाइ' ) as $k => $l ) {
		if ( ! isset( $f[ $k ] ) ) { continue; }
		echo '<div class="bdn-studio__sec"><b>' . esc_html( $l ) . '</b><select name="nova_opts[' . esc_attr( $k ) . ']" data-sk="' . esc_attr( $k ) . '">';
		foreach ( (array) ( $f[ $k ][4] ?? array() ) as $ok => $ol ) { echo '<option value="' . esc_attr( $ok ) . '"' . selected( (string) nova_opt( $k ), (string) $ok, false ) . '>' . esc_html( $ol ) . '</option>'; }
		echo '</select></div>';
	}
	echo '<div class="bdn-studio__sec"><b>कुना गोलाइ <output data-out="radius">' . (int) nova_opt( 'radius' ) . '</output>px</b><input type="range" min="0" max="28" name="nova_opts[radius]" value="' . (int) nova_opt( 'radius' ) . '" data-sk="radius"></div>';
	echo '<div class="bdn-studio__sec"><b>अक्षर आकार <output data-out="fs_base">' . (int) nova_opt( 'fs_base' ) . '</output>px</b><input type="range" min="14" max="20" name="nova_opts[fs_base]" value="' . (int) nova_opt( 'fs_base' ) . '" data-sk="fs_base"></div>';
	echo '<div class="bdn-studio__act"><button class="button button-primary button-large">सुरक्षित गर्नुहोस्</button><button type="button" class="button" data-studio-reset>रिसेट</button></div></div>';
	echo '<div class="bdn-studio__main"><div class="bdn-studio__bar"><div class="bdn-studio__dev"><button type="button" class="is-on" data-dev="100%">💻 कम्प्युटर</button><button type="button" data-dev="820px">📱 ट्याबलेट</button><button type="button" data-dev="390px">📱 फोन</button></div><span data-studio-msg>परिवर्तन तुरुन्त देखिन्छ; सुरक्षित नगरेसम्म पाठकले देख्दैनन्।</span></div><div class="bdn-studio__frame"><iframe data-studio-frame src="' . esc_url( home_url( '/' ) ) . '" title="पूर्वावलोकन"></iframe></div></div></form>';
	bdn_page_close();
}

add_action( 'admin_post_bdn_studio_save', function () {
	check_admin_referer( 'bdn_studio' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$in = isset( $_POST['nova_opts'] ) && is_array( $_POST['nova_opts'] ) ? wp_unslash( $_POST['nova_opts'] ) : array(); // phpcs:ignore
	if ( ! empty( $in['preset'] ) ) { nova_apply_preset( sanitize_key( $in['preset'] ) ); }
	$f       = nova_schema_fields_all();
	$out     = array();
	$changed = array_map( 'sanitize_key', explode( ',', sanitize_text_field( wp_unslash( $_POST['bdn_changed'] ?? '' ) ) ) );
	foreach ( bdn_studio_keys() as $k ) {
		if ( 'preset' === $k || ! in_array( $k, $changed, true ) || ! isset( $in[ $k ], $f[ $k ] ) ) { continue; }
		$v = nova_sanitize_field( $f[ $k ], $in );
		if ( null !== $v ) { $out[ $k ] = $v; }
	}
	if ( $out ) { nova_update_opts( $out ); }
	bdn_purge_all();
	bdn_log( 'activity', 'Design Studio बाट डिजाइन बदलियो' );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-studio&bdn_msg=' . rawurlencode( 'डिजाइन सुरक्षित भयो।' ) ) );
	exit;
} );

/* ======================================================================
 * News Reader
 * ==================================================================== */

bdn_fields( 'reader', array(
	'समाचार सुन्ने' => array(
		array( 's_listen', 'toggle', 'समाचारमा "सुन्नुहोस्" बटन', '' ),
		array( 'reader_bar', 'toggle', 'तल तैरने रिडर बार (प्ले/रोक, गति, प्रगति)', '' ),
		array( 'reader_rate', 'number', 'बोल्ने गति (%)', '१०० = सामान्य।', array( 'min' => 60, 'max' => 150 ) ),
	),
) );

function bdn_reader_page() {
	bdn_simple_tool_page( 'reader', 'News Reader', 'समाचार सुन्ने सुविधा (ब्राउजरको आवाज)', '🎧', '<div class="nova-group"><p>फोन/कम्प्युटरमा नेपाली आवाज भए नेपालीमा, नभए हिन्दी आवाजमा पढिन्छ। Android को Google TTS मा नेपाली आवाज राम्रो छ।</p></div>' );
}

/* ======================================================================
 * BDN SEO
 * ==================================================================== */

bdn_fields( 'seo', array(
	'शीर्षक' => array(
		array( 'seo_sep', 'select', 'शीर्षक छुट्याउने चिह्न', '', array( '|' => '|', '-' => '-', '–' => '–', '·' => '·', '»' => '»' ) ),
		array( 'seo_home_title', 'text', 'गृहपृष्ठको शीर्षक', 'खाली राखे: साइटको नाम | नारा' ),
	),
	'प्रमाणीकरण' => array(
		array( 'seo_google', 'text', 'Google Search Console कोड', 'meta tag को content भित्रको कोड मात्र।' ),
		array( 'seo_bing', 'text', 'Bing Webmaster कोड', '' ),
	),
	'Index' => array(
		array( 'seo_noindex_tags', 'toggle', 'ट्याग पेजलाई Google मा नदेखाउने (noindex)', 'पातलो पेज कम हुन्छ।' ),
		array( 'seo_noindex_search', 'toggle', 'खोज नतिजा पेज noindex', '' ),
	),
	'सामाजिक' => array(
		array( 'seo_og_image', 'image', 'पूर्वनिर्धारित सेयर फोटो', 'फोटो नभएका पेज सेयर गर्दा।' ),
		array( 'seo_fb_app', 'text', 'Facebook App ID', '' ),
		array( 'seo_x', 'text', 'X (Twitter) username', 'जस्तै: @mynews' ),
	),
	'रिडाइरेक्ट' => array(
		array( 'seo_redirects', 'textarea', 'पुरानो लिंक → नयाँ (एक लाइनमा एक)', 'ढाँचा: /purano-link | https://site.com/naya-link — पेज नभेटिँदा (404) मात्र।', array( 'rows' => 5 ) ),
	),
) );

if ( bdn_tool_on( 'seo' ) ) {
	add_filter( 'document_title_separator', function ( $s ) { return nova_opt( 'seo_sep' ) ? nova_opt( 'seo_sep' ) : $s; } );
	add_filter( 'pre_get_document_title', function ( $t ) {
		if ( is_front_page() && nova_opt( 'seo_home_title' ) && ! nova_seo_plugin_active() ) { return nova_opt( 'seo_home_title' ); }
		return $t;
	} );
	add_action( 'wp_head', function () {
		if ( nova_opt( 'seo_google' ) ) { echo '<meta name="google-site-verification" content="' . esc_attr( nova_opt( 'seo_google' ) ) . '">' . "\n"; }
		if ( nova_opt( 'seo_bing' ) ) { echo '<meta name="msvalidate.01" content="' . esc_attr( nova_opt( 'seo_bing' ) ) . '">' . "\n"; }
		if ( nova_seo_plugin_active() ) { return; }
		if ( nova_opt( 'seo_fb_app' ) ) { echo '<meta property="fb:app_id" content="' . esc_attr( nova_opt( 'seo_fb_app' ) ) . '">' . "\n"; }
		if ( nova_opt( 'seo_x' ) ) { echo '<meta name="twitter:site" content="' . esc_attr( '@' . ltrim( nova_opt( 'seo_x' ), '@' ) ) . '">' . "\n"; }
	}, 2 );
	add_filter( 'wp_robots', function ( $r ) {
		if ( ( is_tag() && nova_opt( 'seo_noindex_tags' ) ) || ( is_search() && nova_opt( 'seo_noindex_search' ) ) ) { $r['noindex'] = true; $r['follow'] = true; unset( $r['max-image-preview'] ); }
		return $r;
	} );
	add_action( 'template_redirect', function () {
		if ( ! is_404() || ! trim( (string) nova_opt( 'seo_redirects' ) ) ) { return; }
		$path = untrailingslashit( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH ) );
		foreach ( preg_split( '/\r\n|\n/', (string) nova_opt( 'seo_redirects' ) ) as $l ) {
			$p = array_map( 'trim', explode( '|', $l ) );
			if ( count( $p ) < 2 || ! $p[0] ) { continue; }
			$from = untrailingslashit( (string) wp_parse_url( $p[0], PHP_URL_PATH ) );
			if ( $from && rawurldecode( $from ) === rawurldecode( $path ) ) {
				$to = 0 === strpos( $p[1], '/' ) ? home_url( $p[1] ) : $p[1];
				wp_safe_redirect( esc_url_raw( $to ), 301 );
				exit;
			}
		}
	}, 5 );
	add_filter( 'allowed_redirect_hosts', function ( $h ) {
		foreach ( preg_split( '/\r\n|\n/', (string) nova_opt( 'seo_redirects' ) ) as $l ) {
			$p = array_map( 'trim', explode( '|', $l ) );
			$host = isset( $p[1] ) ? wp_parse_url( $p[1], PHP_URL_HOST ) : '';
			if ( $host ) { $h[] = $host; }
		}
		return $h;
	} );
}

function bdn_seo_page() {
	$links  = array( 'XML Sitemap' => home_url( '/wp-sitemap.xml' ), 'Google News Sitemap' => home_url( '/news-sitemap.xml' ), 'robots.txt' => home_url( '/robots.txt' ) );
	$before = '<div class="nova-group"><h3>सामान्य जानकारी</h3>' . ( nova_seo_plugin_active() ? '<p class="bdn-status bdn-status--pending">अर्को SEO प्लगइन सक्रिय छ; थिमका meta र schema बन्द छन्, प्रमाणीकरण कोड भने यहाँबाट पनि राखिन्छ।</p>' : '<p>थिमले NewsArticle schema, Open Graph, Twitter Card, breadcrumb र Google News sitemap आफैँ राख्छ।</p>' ) . '<p>';
	foreach ( $links as $l => $u ) { $before .= '<a class="button" href="' . esc_url( $u ) . '" target="_blank">' . esc_html( $l ) . ' ↗</a> '; }
	$before .= '</p></div>';
	bdn_simple_tool_page( 'seo', 'BDN SEO', 'Google र सामाजिक सञ्जालका लागि', '🔎', $before );
}

/* ======================================================================
 * Ultra PWA
 * ==================================================================== */

bdn_fields( 'pwa', array(
	'एप' => array(
		array( 'pwa_name', 'text', 'एपको नाम', 'खाली राखे साइटको नाम।' ),
		array( 'pwa_short', 'text', 'छोटो नाम (होम स्क्रिनमा)', '१२ अक्षरभित्र।' ),
		array( 'pwa_icon', 'image', 'आइकन (५१२×५१२ PNG)', 'खाली राखे साइट आइकन।' ),
		array( 'pwa_banner', 'toggle', '"एप इन्स्टल गर्नुहोस्" सानो सूचना देखाउने', '' ),
	),
) );

function bdn_pwa_icon() {
	$i = nova_opt( 'pwa_icon' ) ? nova_opt( 'pwa_icon' ) : get_site_icon_url( 512 );
	return $i ? $i : NOVA_URI . '/assets/img/icon-512.png';
}

if ( bdn_tool_on( 'pwa' ) || bdn_tool_on( 'push' ) ) {
	add_action( 'init', function () {
		$w = isset( $_GET['bdn_pwa'] ) ? sanitize_key( wp_unslash( $_GET['bdn_pwa'] ) ) : ''; // phpcs:ignore
		if ( ! $w ) { return; }
		if ( 'sw' !== $w && ! bdn_tool_on( 'pwa' ) ) { return; }
		$name = html_entity_decode( nova_opt( 'pwa_name' ) ? nova_opt( 'pwa_name' ) : get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' );
		if ( 'manifest' === $w ) {
			header( 'Content-Type: application/manifest+json; charset=utf-8' );
			header( 'Cache-Control: public, max-age=86400' );
			echo wp_json_encode( array(
				'name' => $name, 'short_name' => html_entity_decode( nova_opt( 'pwa_short' ) ? nova_opt( 'pwa_short' ) : mb_substr( $name, 0, 12 ), ENT_QUOTES, 'UTF-8' ), 'lang' => 'ne', 'dir' => 'ltr',
				'start_url' => home_url( '/?source=pwa' ), 'scope' => home_url( '/' ), 'display' => 'standalone', 'background_color' => nova_hex( 'c_paper' ), 'theme_color' => nova_hex( 'c_nav' ),
				'description' => html_entity_decode( get_bloginfo( 'description' ), ENT_QUOTES, 'UTF-8' ),
				'icons' => array( array( 'src' => bdn_pwa_icon(), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ), array( 'src' => bdn_pwa_icon(), 'sizes' => '192x192', 'type' => 'image/png' ) ),
			), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
			exit;
		}
		if ( 'sw' === $w ) {
			header( 'Content-Type: application/javascript; charset=utf-8' );
			header( 'Service-Worker-Allowed: /' );
			header( 'Cache-Control: no-cache' );
			$v       = 'bdn-' . substr( md5( NOVA_VERSION . get_option( 'bdn_pwa_ver' ) ), 0, 8 );
			$offline = add_query_arg( 'bdn_pwa', 'offline', home_url( '/' ) );
			echo "const V='" . esc_js( $v ) . "',OFF='" . esc_url_raw( $offline ) . "';\n"; // phpcs:ignore
			if ( bdn_tool_on( 'push' ) && function_exists( 'bdn_push_sw_js' ) ) { echo bdn_push_sw_js(); } // phpcs:ignore
			if ( ! bdn_tool_on( 'pwa' ) ) { echo "self.addEventListener('install',()=>self.skipWaiting());self.addEventListener('activate',e=>e.waitUntil(self.clients.claim()));\n"; exit; }
			echo "self.addEventListener('install',e=>{e.waitUntil(caches.open(V).then(c=>c.addAll([OFF])).then(()=>self.skipWaiting()))});\n";
			echo "self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(k=>Promise.all(k.filter(x=>x!==V).map(x=>caches.delete(x)))).then(()=>self.clients.claim()))});\n";
			echo "self.addEventListener('fetch',e=>{const r=e.request;if(r.method!=='GET')return;const u=new URL(r.url);if(u.origin!==location.origin||u.pathname.indexOf('/wp-admin')===0||u.pathname.indexOf('/wp-json')===0||u.pathname.indexOf('wp-login')>-1)return;\n";
			echo "if(r.mode==='navigate'){e.respondWith(fetch(r).then(res=>{const c=res.clone();caches.open(V).then(x=>x.put(r,c));return res}).catch(()=>caches.match(r).then(m=>m||caches.match(OFF))));return}\n";
			echo "if(/\\/wp-content\\/(themes|uploads)\\//.test(u.pathname)){e.respondWith(caches.match(r).then(m=>m||fetch(r).then(res=>{if(res.ok){const c=res.clone();caches.open(V).then(x=>x.put(r,c))}return res})))}});\n";
			exit;
		}
		if ( 'offline' === $w ) {
			header( 'Content-Type: text/html; charset=utf-8' );
			echo '<!doctype html><html lang="ne"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( $name ) . '</title><style>body{font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;background:' . esc_attr( nova_hex( 'c_paper' ) ) . ';color:#111;text-align:center;padding:24px}b{display:block;font-size:22px;margin:12px 0}button{background:' . esc_attr( nova_hex( 'c_brand' ) ) . ';color:#fff;border:0;border-radius:10px;padding:12px 20px;font-size:16px}</style></head><body><div><img src="' . esc_url( bdn_pwa_icon() ) . '" width="72" height="72" alt=""><b>इन्टरनेट जडान छैन</b><p>पहिले खोलेका समाचार अझै पढ्न सकिन्छ। जडान आएपछि फेरि प्रयास गर्नुहोस्।</p><button onclick="location.reload()">फेरि प्रयास</button></div></body></html>';
			exit;
		}
	}, 0 );
	add_action( 'wp_head', function () {
		if ( ! bdn_tool_on( 'pwa' ) ) { return; }
		echo '<link rel="manifest" href="' . esc_url( add_query_arg( 'bdn_pwa', 'manifest', home_url( '/' ) ) ) . '">' . "\n";
		echo '<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><link rel="apple-touch-icon" href="' . esc_url( bdn_pwa_icon() ) . '">' . "\n";
	}, 3 );
	add_action( 'bdn_saved_pwa', function () { update_option( 'bdn_pwa_ver', time(), false ); } );
}

function bdn_pwa_page() {
	$before = '<div class="nova-group"><h3>स्थिति</h3><ul class="bdn-mini-list"><li>HTTPS: ' . ( is_ssl() || 0 === strpos( home_url(), 'https' ) ? '✅' : '❌ PWA का लागि SSL अनिवार्य' ) . '</li><li>आइकन: <img src="' . esc_url( bdn_pwa_icon() ) . '" width="32" height="32" alt="" style="vertical-align:middle;border-radius:6px"></li><li><a href="' . esc_url( add_query_arg( 'bdn_pwa', 'manifest', home_url( '/' ) ) ) . '" target="_blank">manifest हेर्नुहोस् ↗</a> · <a href="' . esc_url( add_query_arg( 'bdn_pwa', 'offline', home_url( '/' ) ) ) . '" target="_blank">अफलाइन पेज ↗</a></li></ul><p class="description">पाठकले Chrome/Safari मा "Add to Home screen" थिच्दा एपजस्तै खुल्छ; इन्टरनेट नहुँदा पहिले खोलेका पेज पढ्न सकिन्छ।</p></div>';
	bdn_simple_tool_page( 'pwa', 'Ultra PWA', 'साइटलाई मोबाइल एपजस्तै', '📱', $before );
}

/* ======================================================================
 * फ्रन्टएन्ड: टुल्सको JS र सेटिङ
 * ==================================================================== */

add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_script( 'bdn-tools', NOVA_URI . '/assets/js/tools.js', array(), nova_asset_ver( 'assets/js/tools.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	wp_localize_script( 'bdn-tools', 'BDN', array(
		'rest'   => esc_url_raw( rest_url( 'bdn/v1/' ) ),
		'digits' => nova_opt( 'nepali_digits' ) ? 1 : 0,
		'ads'    => bdn_tool_on( 'ads' ) ? 1 : 0,
		'reader' => bdn_reader_cfg(),
		'pwa'    => bdn_tool_on( 'pwa' ) ? array( 'sw' => add_query_arg( 'bdn_pwa', 'sw', home_url( '/' ) ), 'banner' => nova_opt( 'pwa_banner' ) ? 1 : 0, 'name' => html_entity_decode( nova_opt( 'pwa_short' ) ? nova_opt( 'pwa_short' ) : get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) ) : 0,
		'hls'    => 'https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js',
		'sw'     => add_query_arg( 'bdn_pwa', 'sw', home_url( '/' ) ),
		'push'   => bdn_tool_on( 'push' ) && function_exists( 'bdn_vapid' ) && bdn_vapid() ? array(
			'key'   => bdn_vapid()['pub'],
			'title' => str_replace( '{site}', html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ), (string) nova_opt( 'push_title' ) ),
			'text'  => (string) nova_opt( 'push_text' ),
			'delay' => (int) nova_opt( 'push_delay' ),
			'again' => max( 1, (int) nova_opt( 'push_again' ) ),
			'logo'  => nova_opt( 'logo' ) ? nova_opt( 'logo' ) : bdn_push_icon(),
		) : 0,
		'share'  => array( 'count' => nova_opt( 'share_count' ) ? 1 : 0, 'post' => is_singular( 'post' ) ? get_queried_object_id() : 0 ),
		'views'  => max( 0, (int) nova_opt( 'views_dedupe' ) ),
	) );
}, 20 );

/* विज्ञापन: क्याम्पेन पहिलो प्राथमिकता */
add_filter( 'nova_ad_html', function ( $html, $slot, $class ) {
	$c = bdn_campaign_ad( $slot, $class );
	return $c ? $c : $html;
}, 10, 3 );

/** फ्रन्टको "समाचार सुन्नुहोस्": Voice Studio को आवाज भए त्यो, नभए ब्राउजरको आवाज */
function bdn_reader_cfg() {
	if ( ! is_singular( 'post' ) || bdn_tool_on( 'reader' ) ) { return 0; }
	$rate  = max( 60, min( 150, (int) nova_opt( 'reader_rate' ) ? (int) nova_opt( 'reader_rate' ) : 100 ) ) / 100;
	$audio = bdn_tool_on( 'voice' ) && function_exists( 'bdn_voice_url' ) ? bdn_voice_url( get_queried_object_id() ) : '';
	if ( $audio ) { return array( 'rate' => $rate, 'audio' => $audio, 'label' => nova_opt( 'voice_label' ) ? nova_opt( 'voice_label' ) : 'समाचार सुन्नुहोस्' ); }
	return bdn_tool_on( 'reader' ) && nova_opt( 'reader_bar' ) ? array( 'rate' => $rate ) : 0;
}

