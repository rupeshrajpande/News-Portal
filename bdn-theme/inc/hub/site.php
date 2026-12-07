<?php
/**
 * साइट सेटिङ (थिम सेटअप → साइट): ब्रान्ड, Google News, एडिटर, पढाइ गणना, सूचना, "यो पनि पढ्नुहोस्",
 * IndexNow, सेयर बटन र संख्या, Facebook App, सामाजिक लिंक
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function bdn_site_fields() {
	return array(
		'Your brand' => array(
			array( 'logo', 'image', 'लोगो', 'PNG वा SVG, पारदर्शी पृष्ठभूमि राम्रो।' ),
			array( '__site_icon', 'image', 'Site icon (favicon)', 'वर्गाकार, कम्तीमा ५१२×५१२ px। ब्राउजर ट्याब र फोनको होम स्क्रिनमा देखिन्छ।' ),
			array( '__blogname', 'text', 'Site title', '' ),
			array( '__blogdescription', 'text', 'Tagline', '' ),
			array( 'footer_email', 'email', 'Public e-mail', 'थिमले "साइटको इमेल" भनेर देखाउने/पठाउने ठाउँ (सम्पर्क फारम यहीँ आउँछ)।' ),
		),
		'समाचार र Google' => array(
			array( 'news_sitemap', 'toggle', 'Google News sitemap (/news-sitemap.xml)', 'पछिल्लो ४८ घण्टाका समाचार Google News को ढाँचामा। Search Console → Sitemaps मा "news-sitemap.xml" एकपटक थप्नुहोस्।' ),
			array( 'gnews_name', 'text', 'Google News मा प्रकाशनको नाम / Publication name', 'Google News Publisher Center मा दर्ता गरेको नाम। खाली = साइटको नाम।' ),
			array( 'gnews_lang', 'select', 'समाचारको भाषा / News language', '', array( 'ne' => 'नेपाली (ne)', 'en' => 'English (en)', 'hi' => 'हिन्दी (hi)', 'mai' => 'मैथिली (mai)', 'new' => 'नेपाल भाषा (new)' ) ),
			array( 'seo_meta', 'toggle', 'Built-in SEO tags (Yoast/RankMath हुँदा आफैँ बन्द)', 'Description, Open Graph र NewsArticle data।' ),
			array( 'indexnow', 'toggle', 'IndexNow — नयाँ समाचार Bing / Yandex लाई तुरुन्तै', 'समाचार प्रकाशित वा अपडेट हुनेबित्तिकै Bing, Yandex, Naver र Seznam लाई खबर जान्छ (Google ले news sitemap पढ्छ)। अर्को प्लगइनले गरिरहेको भए आफैँ बन्द रहन्छ।' ),
		),
		'एडिटर र पढाइ' => array(
			array( 'classic_editor', 'toggle', 'Classic editor / क्लासिक एडिटर', 'समाचार र पेजमा पुरानो (classic) एडिटर — Classic Editor प्लगइन चाहिँदैन।' ),
			array( 'skip_block_css', 'toggle', 'Block editor को CSS नलोड गर्ने', 'Classic editor प्रयोग गर्दा मात्र। ब्लकबाट लेखिएका समाचार भए बन्द राख्नुहोस्।' ),
			array( 'views_staff', 'toggle', 'सम्पादक र प्रशासकको पढाइ पनि गन्ने', 'बन्द भए लगइन भएका लेखक/सम्पादकले खोल्दा पढाइ बढ्दैन।' ),
			array( 'views_dedupe', 'number', 'एउटै उपकरणमा कति मिनेटसम्म फेरि नगन्ने', '० = हरेक पटक गन्ने।', array( 'min' => 0, 'max' => 1440 ) ),
			array( 'readalso_count', 'select', '"यो पनि पढ्नुहोस्" बक्समा कति समाचार', 'समाचारको बीचमा (तेस्रो अनुच्छेदपछि)।', array( '0' => 'नदेखाउने', '1' => '१ = बक्सभरि एउटा', '2' => '२ = आधा-आधा (फोनमा एकमुनि अर्को)' ) ),
			array( 'mobile_ppp', 'number', 'श्रेणी पेजमा समाचार संख्या — मोबाइल', '० = कम्प्युटरजस्तै। पेज क्यासले फोनका लागि छुट्टै पेज बनाउँछ।', array( 'min' => 0, 'max' => 60 ) ),
			array( 'notice_text', 'textarea', 'सूचनाको भनाइ / Notice text', '{site} = साइटको नाम, {email} = तलको इमेल (लिंक बन्छ)। समाचारको अन्त्यमा देखिन्छ।' ),
			array( 'notice_email', 'email', 'सूचनाको इमेल', 'खाली = Public e-mail। भनाइमा {email} छ तर इमेल छैन भने सूचना देखिँदैन।' ),
		),
		'Social links' => array(
			array( 'share_more', 'toggle', '"थप" बटन — फोनकै सेयर (Messenger, Instagram, Email…)', 'यो सुविधा नभएका ब्राउजरमा आफैँ लुक्छ।' ),
			array( 'share_list', 'text', 'सेयर बटन र क्रम (comma)', 'facebook, x, messenger, whatsapp, viber, telegram, linkedin, email, copy।' ),
			array( 'share_count', 'toggle', 'सेयर बटन थिचेको गन्ने र संख्या देखाउने', 'एक पाठक, एक समाचार, एक सञ्जाल ३० मिनेटमा एक पटक। Facebook App ID + Secret राखे Facebook कै सेयर संख्या पनि जोडिन्छ।' ),
			array( '__comment_login', 'toggle', 'प्रतिक्रिया दिन लगइन अनिवार्य', 'खुला भए लगइन नगरी कसैले प्रतिक्रिया दिन सक्दैन।' ),
			array( 's_facebook', 'url', 'Facebook', '' ),
			array( 's_x', 'url', 'X / Twitter', '' ),
			array( 's_youtube', 'url', 'YouTube', '' ),
			array( 's_instagram', 'url', 'Instagram', '' ),
			array( 's_tiktok', 'url', 'TikTok', '' ),
			array( 's_linkedin', 'url', 'LinkedIn', '' ),
			array( 's_telegram', 'url', 'Telegram', '' ),
			array( 'wa_number', 'text', 'WhatsApp number', 'जस्तै: 9779800000000 — फुटरमा च्याट बटन बन्छ।' ),
			array( 'fb_app_id', 'text', 'Facebook App ID', 'Messenger सेयर (कम्प्युटरमा) र Facebook संख्या।' ),
			array( 'fb_app_secret', 'password', 'Facebook App secret (सेयर संख्या)', 'developers.facebook.com → तपाईंको App → Settings → Basic। हरेक ६ घण्टामा पृष्ठभूमिमा अद्यावधिक।' ),
		),
	);
}

/** साइट ट्याब सुरक्षित */
add_action( 'admin_post_bdn_hub_site', function () {
	check_admin_referer( 'bdn_hub_site' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$in  = isset( $_POST['nova_opts'] ) && is_array( $_POST['nova_opts'] ) ? wp_unslash( $_POST['nova_opts'] ) : array(); // phpcs:ignore
	$out = array();
	foreach ( bdn_site_fields() as $fields ) {
		foreach ( $fields as $f ) {
			if ( 0 === strpos( $f[0], '__' ) ) { continue; }
			$v = nova_sanitize_field( $f, $in );
			if ( null !== $v ) { $out[ $f[0] ] = $v; }
		}
	}
	nova_update_opts( $out );
	if ( isset( $in['__blogname'] ) ) { update_option( 'blogname', sanitize_text_field( $in['__blogname'] ) ); }
	if ( isset( $in['__blogdescription'] ) ) { update_option( 'blogdescription', sanitize_text_field( $in['__blogdescription'] ) ); }
	update_option( 'comment_registration', empty( $in['__comment_login'] ) ? 0 : 1 );
	$icon = esc_url_raw( trim( (string) ( $in['__site_icon'] ?? '' ) ) );
	if ( '' === $icon ) {
		delete_option( 'site_icon' );
	} else {
		$aid = attachment_url_to_postid( $icon );
		if ( $aid ) { update_option( 'site_icon', $aid ); }
	}
	bdn_log( 'activity', 'साइट सेटिङ बदलियो' );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-hub-site&bdn_msg=' . rawurlencode( 'परिवर्तन सुरक्षित भयो। पेज क्यास सफा गरियो।' ) ) );
	exit;
} );

/** विशेष फिल्डको मान */
function bdn_site_value( $key ) {
	switch ( $key ) {
		case '__site_icon':
			return (string) get_site_icon_url( 512 );
		case '__blogname':
			return (string) get_option( 'blogname' );
		case '__blogdescription':
			return (string) get_option( 'blogdescription' );
		case '__comment_login':
			return (int) get_option( 'comment_registration' );
	}
	return nova_opt( $key );
}

/* ---------- एडिटर ---------- */
add_filter( 'use_block_editor_for_post_type', function ( $use, $type ) {
	return nova_opt( 'classic_editor' ) && in_array( $type, array( 'post', 'page' ), true ) ? false : $use;
}, 20, 2 );
add_action( 'wp_enqueue_scripts', function () {
	if ( nova_opt( 'classic_editor' ) && nova_opt( 'skip_block_css' ) ) {
		foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'classic-theme-styles', 'global-styles' ) as $h ) { wp_dequeue_style( $h ); }
	}
}, 100 );

/* ---------- श्रेणी पेज: फोनमा समाचार संख्या ---------- */
add_action( 'pre_get_posts', function ( $q ) {
	$n = (int) nova_opt( 'mobile_ppp' );
	if ( $n > 0 && ! is_admin() && $q->is_main_query() && ( $q->is_archive() || $q->is_home() ) && wp_is_mobile() ) { $q->set( 'posts_per_page', $n ); }
} );

/* ---------- समाचारभित्र "यो पनि पढ्नुहोस्" र अन्त्यमा सूचना ---------- */
add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }
	$id = get_the_ID();
	$n  = (int) nova_opt( 'readalso_count' );
	if ( $n > 0 && substr_count( $content, '</p>' ) >= 4 ) {
		$cats = wp_get_post_categories( $id );
		$ex   = array_merge( array( $id ), (array) ( $GLOBALS['nova_related_ids'] ?? array() ) );
		$ps   = get_posts( array( 'posts_per_page' => $n, 'category__in' => $cats, 'post__not_in' => $ex, 'ignore_sticky_posts' => true, 'no_found_rows' => true, 'date_query' => array( array( 'after' => '60 days ago' ) ) ) );
		if ( count( $ps ) < $n ) { $ps = array_merge( $ps, get_posts( array( 'posts_per_page' => $n - count( $ps ), 'post__not_in' => array_merge( $ex, wp_list_pluck( $ps, 'ID' ) ), 'no_found_rows' => true, 'ignore_sticky_posts' => true ) ) ); }
		if ( $ps ) {
			$GLOBALS['nova_related_ids'] = array_merge( (array) ( $GLOBALS['nova_related_ids'] ?? array() ), wp_list_pluck( $ps, 'ID' ) );
			$box = '<aside class="nv-also nv-also--' . count( $ps ) . '"><span class="nv-also__l">यो पनि पढ्नुहोस्</span><div class="nv-also__g">';
			foreach ( $ps as $p ) {
				$box .= '<a class="nv-also__i" href="' . esc_url( get_permalink( $p ) ) . '">' . ( has_post_thumbnail( $p ) ? get_the_post_thumbnail( $p, 'nova-sm', array( 'loading' => 'lazy', 'alt' => '' ) ) : '' ) . '<b>' . nova_title( $p ) . '</b></a>';
			}
			$box .= '</div></aside>';
			$parts = explode( '</p>', $content );
			$at    = min( 3, count( $parts ) - 2 );
			$parts[ $at ] .= '</p>' . $box;
			$content = '';
			foreach ( $parts as $i => $part ) { $content .= $part . ( $i === $at || $i === count( $parts ) - 1 ? '' : '</p>' ); }
		}
	}
	$txt = trim( (string) nova_opt( 'notice_text' ) );
	if ( $txt ) {
		$email = trim( (string) ( nova_opt( 'notice_email' ) ? nova_opt( 'notice_email' ) : nova_opt( 'footer_email' ) ) );
		if ( false === strpos( $txt, '{email}' ) || $email ) {
			$h = esc_html( str_replace( '{site}', html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ), $txt ) );
			$h = str_replace( '{email}', '<a href="mailto:' . esc_attr( antispambot( $email ) ) . '">' . esc_html( antispambot( $email ) ) . '</a>', $h );
			$h = preg_replace( '~(https?://[^\s<]+)~', '<a href="$1" rel="noopener">$1</a>', $h );
			$content .= '<div class="nv-notice">' . nova_icon( 'mail', 18 ) . '<p>' . nl2br( $h ) . '</p></div>';
		}
	}
	return $content;
}, 22 );

/* ---------- सेयर गणना ---------- */
add_action( 'rest_api_init', function () {
	register_rest_route( 'bdn/v1', '/share', array(
		'methods' => 'POST', 'permission_callback' => '__return_true',
		'callback' => function ( WP_REST_Request $r ) {
			$id  = (int) $r->get_param( 'id' );
			$net = sanitize_key( (string) $r->get_param( 'net' ) );
			if ( ! nova_opt( 'share_count' ) || 'publish' !== get_post_status( $id ) || ! preg_match( '/^(facebook|x|messenger|whatsapp|viber|telegram|linkedin|email|copy|native)$/', $net ) ) { return array( 'ok' => false ); }
			$k = 'bdn_sh_' . md5( $id . $net . nova_ip_hash() );
			if ( get_transient( $k ) || ! nova_rate_ok( 'share', 60, HOUR_IN_SECONDS ) ) { return array( 'ok' => true ); }
			set_transient( $k, 1, 30 * MINUTE_IN_SECONDS );
			$c         = get_post_meta( $id, 'bdn_shares', true );
			$c         = is_array( $c ) ? $c : array();
			$c[ $net ] = (int) ( $c[ $net ] ?? 0 ) + 1;
			update_post_meta( $id, 'bdn_shares', $c );
			return array( 'ok' => true );
		},
	) );
} );

function bdn_share_total( $id ) {
	$c = get_post_meta( $id, 'bdn_shares', true );
	return ( is_array( $c ) ? array_sum( array_map( 'intval', $c ) ) : 0 ) + (int) get_post_meta( $id, 'bdn_fb_shares', true );
}

/* Facebook सेयर संख्या (हरेक ६ घण्टा) */
add_action( 'init', function () {
	if ( nova_opt( 'fb_app_id' ) && nova_opt( 'fb_app_secret' ) && nova_opt( 'share_count' ) ) {
		if ( ! wp_next_scheduled( 'bdn_fb_counts' ) ) { wp_schedule_event( time() + 600, 'bdn_6h', 'bdn_fb_counts' ); }
	} elseif ( wp_next_scheduled( 'bdn_fb_counts' ) ) {
		wp_clear_scheduled_hook( 'bdn_fb_counts' );
	}
} );
add_filter( 'cron_schedules', function ( $s ) { $s['bdn_6h'] = array( 'interval' => 6 * HOUR_IN_SECONDS, 'display' => 'हरेक ६ घण्टा' ); return $s; } );
add_action( 'bdn_fb_counts', function () {
	$token = nova_opt( 'fb_app_id' ) . '|' . nova_opt( 'fb_app_secret' );
	foreach ( get_posts( array( 'posts_per_page' => 40, 'no_found_rows' => true, 'date_query' => array( array( 'after' => '10 days ago' ) ) ) ) as $p ) {
		$r = wp_remote_get( add_query_arg( array( 'id' => rawurlencode( get_permalink( $p ) ), 'fields' => 'engagement', 'access_token' => rawurlencode( $token ) ), 'https://graph.facebook.com/v21.0/' ), array( 'timeout' => 10 ) );
		if ( is_wp_error( $r ) ) { continue; }
		$j = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( isset( $j['engagement']['share_count'] ) ) {
			update_post_meta( $p->ID, 'bdn_fb_shares', (int) $j['engagement']['share_count'] );
			update_post_meta( $p->ID, 'bdn_fb_comments', (int) ( $j['engagement']['comment_count'] ?? 0 ) );
		}
	}
} );

/* ---------- IndexNow ---------- */
function bdn_indexnow_key() {
	$k = get_option( 'bdn_indexnow_key' );
	if ( ! $k ) { $k = wp_generate_password( 32, false, false ); $k = strtolower( preg_replace( '/[^a-z0-9]/i', '', $k ) ); update_option( 'bdn_indexnow_key', $k, false ); }
	return $k;
}
function bdn_indexnow_active() {
	return nova_opt( 'indexnow' ) && get_option( 'blog_public' ) && ! defined( 'RANK_MATH_VERSION' ) && ! class_exists( 'Yoast\WP\SEO\Integrations\Third_Party\IndexNow' ) && ! defined( 'SEOPRESS_VERSION' ) && ! class_exists( 'BWT_IndexNow' );
}
add_action( 'init', function () {
	if ( ! nova_opt( 'indexnow' ) ) { return; }
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore
	$key  = bdn_indexnow_key();
	if ( '/' . $key . '.txt' === substr( $path, -strlen( '/' . $key . '.txt' ) ) ) {
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo esc_html( $key );
		exit;
	}
}, 0 );
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'publish' !== $new || 'post' !== $post->post_type || ! bdn_indexnow_active() || get_post_meta( $post->ID, '_nova_demo', true ) ) { return; }
	$host = wp_parse_url( home_url(), PHP_URL_HOST );
	if ( in_array( $host, array( 'localhost', '127.0.0.1' ), true ) || preg_match( '/\.(local|test|localhost)$/', $host ) ) { return; }
	$k = bdn_indexnow_key();
	wp_remote_post( 'https://api.indexnow.org/indexnow', array(
		'blocking' => false, 'timeout' => 5, 'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
		'body'     => wp_json_encode( array( 'host' => $host, 'key' => $k, 'keyLocation' => home_url( '/' . $k . '.txt' ), 'urlList' => array( get_permalink( $post ) ) ) ),
	) );
	update_option( 'bdn_indexnow_last', time(), false );
}, 30, 3 );

/* ---------- WhatsApp बटन ---------- */
add_action( 'wp_footer', function () {
	$n = preg_replace( '/\D/', '', (string) nova_opt( 'wa_number' ) );
	if ( strlen( $n ) < 8 ) { return; }
	echo '<a class="nv-wa" href="' . esc_url( 'https://wa.me/' . $n ) . '" target="_blank" rel="noopener" aria-label="WhatsApp मा सम्पर्क">' . nova_icon( 'whatsapp', 26 ) . '</a>'; // phpcs:ignore
} );
