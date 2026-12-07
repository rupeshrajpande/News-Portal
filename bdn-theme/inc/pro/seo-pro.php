<?php
/**
 * BDN AI SEO: SEO · AEO · GEO · LLM
 * ड्यासबोर्ड (स्कोर, मुख्य सुधार, सुरुवात सूची, टुलकिट), साइट अडिट, सामग्री अप्टिमाइजर (छोटो उत्तर, प्रश्नोत्तर),
 * Search Console, AI दृश्यता (AI crawler र AI सहायकबाट आएका पाठक), Organization/Author/Local schema, Technical clean-up।
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_filter( 'nova_opts_loaded', function ( $o ) {
	return $o + array(
		'seo_org_name' => '', 'seo_org_desc' => '', 'seo_sameas' => '', 'seo_founded' => '', 'seo_ethics' => '',
		'seo_schema' => 1, 'seo_faq' => 1, 'seo_qa_show' => 1, 'seo_faq_show' => 1, 'seo_author' => 1, 'seo_clean' => 1, 'seo_ailog' => 1,
		'seo_local' => 0, 'seo_addr' => '', 'seo_city' => '', 'seo_phone' => '', 'seo_geo' => '',
		'seo_bing2' => '', 'seo_yandex' => '',
	);
}, 5 );
nova_opt( 'flush' );

$bdn_seo_old = bdn_fields( 'seo' );
bdn_fields( 'seo', array(
	'तपाईं को हो|AI र Google लाई संस्थाको स्पष्ट परिचय — GEO को आधार' => array(
		array( 'seo_org_name', 'text', 'संस्थाको नाम', 'खाली = साइटको नाम।' ),
		array( 'seo_org_desc', 'textarea', 'संस्थाको छोटो परिचय', 'तपाईं के गर्नुहुन्छ — १–२ वाक्य। AI ले यही उद्धृत गर्छ।', array( 'rows' => 2 ) ),
		array( 'seo_sameas', 'textarea', 'सामाजिक प्रोफाइल (एक लाइनमा एक)', 'Facebook, YouTube, X, Wikipedia… दुई वा बढीले "वास्तविक संस्था" प्रमाणित गर्छ। खाली = सामाजिक सेटिङकै लिंक।', array( 'rows' => 3 ) ),
		array( 'seo_founded', 'text', 'स्थापना वर्ष', 'जस्तै: 2015' ),
		array( 'seo_ethics', 'url', 'सम्पादकीय नीति / Ethics पेज', 'NewsMediaOrganization को publishingPrinciples।' ),
	),
	'AI उत्तर (AEO)|छोटो उत्तर र प्रश्नोत्तरले Google AI Overview, ChatGPT र Perplexity मा उद्धृत हुन सजिलो' => array(
		array( 'seo_qa_show', 'toggle', 'समाचारमा "छोटकरीमा" बाकस देखाउने', 'सम्पादकमा लेखिएको छोटो उत्तर समाचारको माथि।' ),
		array( 'seo_faq_show', 'toggle', 'समाचारको तल प्रश्नोत्तर देखाउने', '' ),
		array( 'seo_faq', 'toggle', 'FAQPage schema', '' ),
	),
	'SEO टुलकिट|' => array(
		array( 'seo_schema', 'toggle', 'Schema graph (Organization, Person, Article)', '' ),
		array( 'seo_author', 'toggle', 'Author profiles (Person schema + sameAs)', 'लेखकको परिचय र सामाजिक लिंक schema मा।' ),
		array( 'seo_clean', 'toggle', 'Technical clean-up', 'WordPress संस्करण, RSD, wlwmanifest, shortlink हटाउने; attachment पेज मूल समाचारमा; ?replytocom बन्द।' ),
		array( 'seo_ailog', 'toggle', 'AI crawler र AI बाट आएका पाठक गन्ने', 'GPTBot, ClaudeBot, PerplexityBot… र chatgpt.com, perplexity.ai बाट आएका।' ),
	),
	'स्थानीय SEO / Local SEO|ठेगाना भए Google Maps र "नजिकै" खोजमा' => array(
		array( 'seo_local', 'toggle', 'Local SEO खोल्ने', '' ),
		array( 'seo_addr', 'text', 'ठेगाना', 'जस्तै: अनामनगर, काठमाडौं' ),
		array( 'seo_city', 'text', 'शहर / जिल्ला', '' ),
		array( 'seo_phone', 'text', 'फोन', '' ),
		array( 'seo_geo', 'text', 'GPS (lat,lng)', 'जस्तै: 27.6980,85.3290' ),
	),
	'Search Console|प्रमाणीकरण कोड' => array(
		array( 'seo_yandex', 'text', 'Yandex verification', '' ),
	),
) + $bdn_seo_old );
unset( $bdn_seo_old );

/* ======================================================================
 * फ्रन्ट: schema, छोटो उत्तर, प्रश्नोत्तर, clean-up, AI गणना
 * ==================================================================== */

function bdn_seo_faqs( $id ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\n/', (string) get_post_meta( $id, 'bdn_faq', true ) ) as $l ) {
		$p = array_map( 'trim', explode( '|', $l, 2 ) );
		if ( count( $p ) === 2 && $p[0] && $p[1] ) { $out[] = $p; }
	}
	return $out;
}
function bdn_seo_sameas() {
	$s = array_filter( array_map( 'esc_url_raw', array_map( 'trim', preg_split( '/\r\n|\n/', (string) nova_opt( 'seo_sameas' ) ) ) ) );
	return $s ? array_values( $s ) : array_values( (array) nova_socials() );
}

if ( bdn_tool_on( 'seo' ) ) {
	add_filter( 'nova_schema_graph', function ( $g ) {
		if ( ! nova_opt( 'seo_schema' ) ) { return $g; }
		foreach ( $g as $i => $n ) {
			if ( 'NewsMediaOrganization' === ( $n['@type'] ?? '' ) ) {
				if ( nova_opt( 'seo_org_name' ) ) { $g[ $i ]['name'] = nova_opt( 'seo_org_name' ); }
				if ( nova_opt( 'seo_org_desc' ) ) { $g[ $i ]['description'] = nova_opt( 'seo_org_desc' ); }
				if ( bdn_seo_sameas() ) { $g[ $i ]['sameAs'] = bdn_seo_sameas(); }
				if ( nova_opt( 'seo_founded' ) ) { $g[ $i ]['foundingDate'] = nova_opt( 'seo_founded' ); }
				if ( nova_opt( 'seo_ethics' ) ) { $g[ $i ]['publishingPrinciples'] = nova_opt( 'seo_ethics' ); }
				if ( nova_opt( 'seo_local' ) && nova_opt( 'seo_addr' ) ) {
					$g[ $i ]['address'] = array( '@type' => 'PostalAddress', 'streetAddress' => nova_opt( 'seo_addr' ), 'addressLocality' => nova_opt( 'seo_city' ), 'addressCountry' => 'NP' );
					if ( nova_opt( 'seo_phone' ) ) { $g[ $i ]['telephone'] = nova_opt( 'seo_phone' ); }
					$geo = array_map( 'floatval', explode( ',', (string) nova_opt( 'seo_geo' ) ) );
					if ( 2 === count( $geo ) && $geo[0] ) { $g[ $i ]['location'] = array( '@type' => 'Place', 'geo' => array( '@type' => 'GeoCoordinates', 'latitude' => $geo[0], 'longitude' => $geo[1] ) ); }
				}
			}
			if ( 'NewsArticle' === ( $n['@type'] ?? '' ) && is_singular() ) {
				$id = get_queried_object_id();
				$qa = trim( (string) get_post_meta( $id, 'bdn_qa', true ) );
				if ( $qa ) { $g[ $i ]['abstract'] = $qa; }
				if ( nova_opt( 'seo_author' ) ) {
					$a      = (int) get_post_field( 'post_author', $id );
					$person = array( '@type' => 'Person', 'name' => $n['author']['name'] ?? get_the_author_meta( 'display_name', $a ), 'url' => get_author_posts_url( $a ) );
					$bio    = get_the_author_meta( 'description', $a );
					if ( $bio ) { $person['description'] = wp_strip_all_tags( $bio ); }
					$same = array_values( array_filter( (array) get_user_meta( $a, 'bdn_social', true ) ) );
					if ( $same ) { $person['sameAs'] = $same; }
					$g[ $i ]['author'] = $person;
				}
				$g[ $i ]['isAccessibleForFree'] = ! ( function_exists( 'bdn_pw_is_premium' ) && bdn_pw_is_premium( $id ) );
			}
		}
		if ( is_singular() && nova_opt( 'seo_faq' ) ) {
			$f = bdn_seo_faqs( get_queried_object_id() );
			if ( $f ) {
				$g[] = array( '@type' => 'FAQPage', 'mainEntity' => array_map( function ( $x ) { return array( '@type' => 'Question', 'name' => $x[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $x[1] ) ); }, $f ) );
			}
		}
		return $g;
	} );

	add_filter( 'the_content', function ( $c ) {
		if ( ! is_singular() || ! in_the_loop() || ! is_main_query() ) { return $c; }
		$id = get_the_ID();
		$qa = trim( (string) get_post_meta( $id, 'bdn_qa', true ) );
		if ( $qa && nova_opt( 'seo_qa_show' ) ) { $c = '<div class="bdn-qa"><b>⚡ छोटकरीमा</b><p>' . esc_html( $qa ) . '</p></div>' . $c; }
		$f = bdn_seo_faqs( $id );
		if ( $f && nova_opt( 'seo_faq_show' ) ) {
			$h = '<section class="bdn-faq bdn-no-read"><h2>प्रश्न र उत्तर</h2>';
			foreach ( $f as $x ) { $h .= '<details><summary>' . esc_html( $x[0] ) . '</summary><p>' . esc_html( $x[1] ) . '</p></details>'; }
			$c .= $h . '</section>';
		}
		return $c;
	}, 9 );

	if ( nova_opt( 'seo_clean' ) ) {
		remove_action( 'wp_head', 'wp_generator' );
		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		remove_action( 'wp_head', 'wp_shortlink_wp_head' );
		add_filter( 'the_generator', '__return_empty_string' );
		add_action( 'template_redirect', function () {
			if ( is_attachment() ) {
				$p = get_post();
				wp_safe_redirect( $p && $p->post_parent ? get_permalink( $p->post_parent ) : home_url( '/' ), 301 );
				exit;
			}
			if ( isset( $_GET['replytocom'] ) ) { wp_safe_redirect( remove_query_arg( 'replytocom' ), 301 ); exit; } // phpcs:ignore
		}, 2 );
	}

	if ( nova_opt( 'seo_ailog' ) ) {
		add_action( 'init', function () {
			if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) { return; }
			$ua = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) );
			if ( ! $ua || ! function_exists( 'bdn_ai_bots' ) ) { return; }
			foreach ( array_keys( bdn_ai_bots() ) as $bot ) {
				if ( false !== stripos( $ua, $bot ) ) { bdn_seo_count( 'bot', $bot ); return; }
			}
		}, 1 );
		add_action( 'wp_footer', function () {
			echo "<script>(function(){try{var r=document.referrer;if(!r)return;var h=new URL(r).hostname.replace(/^www\\./,'');var m={'chatgpt.com':'ChatGPT','chat.openai.com':'ChatGPT','perplexity.ai':'Perplexity','claude.ai':'Claude','gemini.google.com':'Gemini','copilot.microsoft.com':'Copilot','you.com':'You.com','chat.deepseek.com':'DeepSeek','meta.ai':'Meta AI'};if(!m[h])return;if(sessionStorage.getItem('bdn-air'))return;sessionStorage.setItem('bdn-air','1');navigator.sendBeacon&&navigator.sendBeacon(" . wp_json_encode( esc_url_raw( rest_url( 'bdn/v1/airef' ) ) ) . ",new Blob([JSON.stringify({s:m[h]})],{type:'application/json'}));}catch(e){}})();</script>"; // phpcs:ignore
		}, 99 );
		add_action( 'rest_api_init', function () {
			register_rest_route( 'bdn/v1', '/airef', array( 'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ( $r ) {
				$s = sanitize_text_field( (string) $r['s'] );
				if ( $s && in_array( $s, array( 'ChatGPT', 'Perplexity', 'Claude', 'Gemini', 'Copilot', 'You.com', 'DeepSeek', 'Meta AI' ), true ) && nova_rate_ok( 'airef', 30, HOUR_IN_SECONDS ) ) { bdn_seo_count( 'ref', $s ); }
				return array( 'ok' => 1 );
			} ) );
		} );
	}
}

/** दैनिक गन्ती: bdn_ai_stats [date => [bot|ref => [name => n]]] */
function bdn_seo_count( $kind, $name ) {
	$k = 'bdn_aistat_' . md5( $kind . $name . wp_date( 'YmdH' ) . ( 'bot' === $kind ? '' : nova_ip_hash() ) );
	if ( 'ref' === $kind && get_transient( $k ) ) { return; }
	set_transient( $k, 1, HOUR_IN_SECONDS );
	$s = get_option( 'bdn_ai_stats', array() );
	$s = is_array( $s ) ? $s : array();
	$d = wp_date( 'Y-m-d' );
	$s[ $d ][ $kind ][ $name ] = (int) ( $s[ $d ][ $kind ][ $name ] ?? 0 ) + 1;
	update_option( 'bdn_ai_stats', array_slice( $s, -60, 60, true ), false );
}
function bdn_seo_ai_totals( $days = 30 ) {
	$s    = (array) get_option( 'bdn_ai_stats', array() );
	$from = wp_date( 'Y-m-d', strtotime( '-' . $days . ' days' ) );
	$t    = array( 'bot' => 0, 'ref' => 0, 'bots' => array(), 'refs' => array() );
	foreach ( $s as $d => $v ) {
		if ( $d < $from ) { continue; }
		foreach ( (array) ( $v['bot'] ?? array() ) as $n => $c ) { $t['bot'] += $c; $t['bots'][ $n ] = ( $t['bots'][ $n ] ?? 0 ) + $c; }
		foreach ( (array) ( $v['ref'] ?? array() ) as $n => $c ) { $t['ref'] += $c; $t['refs'][ $n ] = ( $t['refs'][ $n ] ?? 0 ) + $c; }
	}
	arsort( $t['bots'] );
	arsort( $t['refs'] );
	$t['blocked'] = count( array_filter( array_map( 'trim', explode( ',', (string) nova_opt( 'aivis_block' ) ) ) ) );
	return $t;
}

/* ======================================================================
 * सम्पादक: AI उत्तर बाकस
 * ==================================================================== */

add_action( 'add_meta_boxes', function () {
	if ( ! bdn_tool_on( 'seo' ) ) { return; }
	add_meta_box( 'bdn-seo-ai', '✨ AI उत्तर र SEO (AEO)', function ( $post ) {
		wp_nonce_field( 'bdn_seo_mb', 'bdn_seo_mb' );
		$sc = bdn_seo_post_scores( $post );
		echo '<p style="display:flex;gap:8px;flex-wrap:wrap">';
		foreach ( array( 'seo' => 'SEO', 'read' => 'पढ्न सजिलो', 'ai' => 'AI तयारी' ) as $k => $l ) { echo '<span class="bu-score ' . esc_attr( bdn_seo_cls( $sc[ $k ] ) ) . '" style="display:inline-flex;gap:6px;padding:0 10px">' . esc_html( $l ) . ' <b>' . (int) $sc[ $k ] . '</b></span>'; }
		echo '</p>';
		if ( $sc['tips'] ) { echo '<ul style="margin:0 0 10px 18px;list-style:disc;color:#92400e">'; foreach ( array_slice( $sc['tips'], 0, 5 ) as $t ) { echo '<li>' . esc_html( $t ) . '</li>'; } echo '</ul>'; }
		echo '<p><label><b>छोटो उत्तर / Quick answer</b><br><textarea name="bdn_qa" rows="3" style="width:100%" placeholder="यो समाचारको सार २–३ वाक्यमा: के, कहाँ, कहिले, किन।">' . esc_textarea( get_post_meta( $post->ID, 'bdn_qa', true ) ) . '</textarea></label></p>';
		echo '<p><label><b>प्रश्नोत्तर / FAQs</b> <small>(एक लाइनमा: प्रश्न? | उत्तर)</small><br><textarea name="bdn_faq" rows="4" style="width:100%" placeholder="बस सेवा कहिलेदेखि सुरु हुन्छ? | पुस १ देखि।">' . esc_textarea( get_post_meta( $post->ID, 'bdn_faq', true ) ) . '</textarea></label></p>';
		echo '<p><button type="button" class="button" data-seo-ai="' . (int) $post->ID . '" data-nonce="' . esc_attr( wp_create_nonce( 'bdn_seo_ai' ) ) . '">✨ समाचारबाट आफैँ बनाउने</button> <span class="description" data-seo-ai-msg></span></p>';
		echo '<script>document.addEventListener("click",function(e){var b=e.target.closest("[data-seo-ai]");if(!b)return;var m=document.querySelector("[data-seo-ai-msg]");m.textContent="…";var f=new FormData();f.append("action","bdn_seo_ai");f.append("id",b.getAttribute("data-seo-ai"));f.append("nonce",b.getAttribute("data-nonce"));fetch(ajaxurl,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(r){if(!r.success){m.textContent=r.data||"मिलेन";return;}var q=document.querySelector("[name=bdn_qa]"),fq=document.querySelector("[name=bdn_faq]");if(!q.value)q.value=r.data.qa;if(!fq.value)fq.value=r.data.faq;m.textContent="✓ भरियो — जाँचेर सुरक्षित गर्नुहोस्";});});</script>';
	}, array_filter( explode( ',', 'post,page' ) ), 'normal', 'default' );
} );
add_action( 'save_post', function ( $id ) {
	if ( ! isset( $_POST['bdn_seo_mb'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bdn_seo_mb'] ) ), 'bdn_seo_mb' ) || ! current_user_can( 'edit_post', $id ) ) { return; }
	update_post_meta( $id, 'bdn_qa', sanitize_textarea_field( wp_unslash( $_POST['bdn_qa'] ?? '' ) ) );
	update_post_meta( $id, 'bdn_faq', sanitize_textarea_field( wp_unslash( $_POST['bdn_faq'] ?? '' ) ) );
	delete_transient( 'bdn_seo_ps_' . $id );
} );

add_action( 'wp_ajax_bdn_seo_ai', function () {
	check_ajax_referer( 'bdn_seo_ai', 'nonce' );
	$id = absint( $_POST['id'] ?? 0 ); // phpcs:ignore
	if ( ! current_user_can( 'edit_post', $id ) ) { wp_send_json_error( 'अनुमति छैन।' ); }
	$p    = get_post( $id );
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( $p->post_content ) ) ) );
	if ( mb_strlen( $text ) < 80 ) { wp_send_json_error( 'पहिले समाचार लेखेर सुरक्षित गर्नुहोस्।' ); }
	if ( function_exists( 'nova_ai_ready' ) && nova_ai_ready() ) {
		$r = nova_ai( 'तिमी नेपाली समाचार सम्पादक हौ। दिइएको समाचारबाट (१) २–३ वाक्यको तथ्यमा आधारित छोटो उत्तर र (२) पाठकले सोध्ने ३ वटा प्रश्न र छोटा उत्तर "प्रश्न? | उत्तर" ढाँचामा लेख। समाचारमा नभएको कुरा नथप। JSON मात्र: {"qa":"...","faq":["प्रश्न? | उत्तर", ...]}', array( array( 'role' => 'user', 'content' => $p->post_title . "\n\n" . mb_substr( $text, 0, 6000 ) ) ), array( 'max_tokens' => 700 ) );
		if ( ! is_wp_error( $r ) && preg_match( '/\{.*\}/su', (string) $r, $m ) ) {
			$j = json_decode( $m[0], true );
			if ( ! empty( $j['qa'] ) ) { wp_send_json_success( array( 'qa' => sanitize_textarea_field( $j['qa'] ), 'faq' => implode( "\n", array_map( 'sanitize_text_field', (array) ( $j['faq'] ?? array() ) ) ) ) ); }
		}
	}
	$s = bdn_np_sentences_safe( $text );
	wp_send_json_success( array( 'qa' => implode( ' ', array_slice( $s, 0, 2 ) ), 'faq' => '' ) );
} );
function bdn_np_sentences_safe( $t ) { return array_values( array_filter( array_map( 'trim', preg_split( '/(?<=[।\?\!\.])\s+/u', $t ) ) ) ); }

/* ======================================================================
 * अंक: पोस्ट र साइट
 * ==================================================================== */

function bdn_seo_cls( $n ) { return $n >= 75 ? 'is-ok' : ( $n >= 50 ? 'is-warn' : 'is-bad' ); }

function bdn_seo_post_scores( $post ) {
	$post = get_post( $post );
	$c    = get_transient( 'bdn_seo_ps_' . $post->ID );
	if ( is_array( $c ) && ( $c['m'] ?? '' ) === $post->post_modified ) { return $c; }
	$html  = (string) $post->post_content;
	$text  = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( $html ) ) ) );
	$words = $text ? count( preg_split( '/\s+/u', $text ) ) : 0;
	$tl    = mb_strlen( $post->post_title );
	$desc  = (string) get_post_meta( $post->ID, 'nova_seo_desc', true );
	$desc  = $desc ? $desc : $post->post_excerpt;
	$tips  = array();
	$seo   = 0;
	$chk   = function ( $ok, $pts, $tip ) use ( &$seo, &$tips ) { if ( $ok ) { $seo += $pts; } else { $tips[] = $tip; } };
	$chk( $tl >= 25 && $tl <= 75, 15, 'शीर्षक २५–७५ अक्षरको राख्नुहोस्।' );
	$chk( mb_strlen( $desc ) >= 60, 15, 'SEO विवरण (१२०–१६० अक्षर) लेख्नुहोस्।' );
	$chk( has_post_thumbnail( $post ), 15, 'फिचर फोटो राख्नुहोस्।' );
	$cats = wp_get_post_categories( $post->ID );
	$chk( $cats && ! ( 1 === count( $cats ) && (int) get_option( 'default_category' ) === (int) $cats[0] ), 10, 'सही श्रेणी छान्नुहोस्।' );
	$chk( $words >= 250, 15, 'समाचार कम्तीमा २५० शब्दको बनाउनुहोस्।' );
	$chk( false !== strpos( $html, home_url() ) || false !== strpos( $html, 'href="/' ), 10, 'पुरानो सम्बन्धित समाचारको लिंक थप्नुहोस्।' );
	$chk( (bool) wp_get_post_tags( $post->ID ), 10, 'ट्याग थप्नुहोस्।' );
	$chk( ! preg_match( '/%[0-9a-f]{2}/i', $post->post_name ), 10, 'URL अंग्रेजी अक्षरमा राख्नुहोस् (Roman slug)।' );
	$sent  = preg_split( '/(?<=[।\?\!\.])\s+/u', $text );
	$avg   = $sent ? $words / max( 1, count( $sent ) ) : 0;
	$paras = preg_split( '#</p>#i', $html );
	$longp = 0;
	foreach ( $paras as $p ) { if ( count( preg_split( '/\s+/u', trim( wp_strip_all_tags( $p ) ) ) ) > 110 ) { $longp++; } }
	$read  = 100 - ( $avg > 28 ? 30 : ( $avg > 22 ? 15 : 0 ) ) - min( 40, $longp * 15 ) - ( $words < 80 ? 20 : 0 );
	if ( $avg > 22 ) { $tips[] = 'वाक्य छोटा बनाउनुहोस् (औसत ' . (int) $avg . ' शब्द)।'; }
	$qa    = (bool) trim( (string) get_post_meta( $post->ID, 'bdn_qa', true ) );
	$faq   = (bool) bdn_seo_faqs( $post->ID );
	$hd    = preg_match_all( '#<h[2-4]#i', $html );
	$ai    = ( $qa ? 35 : 0 ) + ( $faq ? 25 : 0 ) + ( $hd >= 2 || $words < 300 ? 10 : 0 ) + ( mb_strlen( $desc ) >= 60 ? 10 : 0 ) + ( preg_match( '/स्रोत|according|अनुसार/u', $text ) ? 10 : 0 ) + ( $post->post_author ? 10 : 0 );
	if ( ! $qa ) { $tips[] = 'AI का लागि "छोटो उत्तर" लेख्नुहोस्।'; }
	if ( ! $faq ) { $tips[] = 'प्रश्नोत्तर (FAQ) थप्नुहोस्।'; }
	$out = array( 'seo' => min( 100, $seo ), 'read' => max( 0, $read ), 'ai' => min( 100, $ai ), 'qa' => $qa, 'faq' => $faq, 'desc' => mb_strlen( $desc ) >= 60, 'tips' => $tips, 'm' => $post->post_modified );
	set_transient( 'bdn_seo_ps_' . $post->ID, $out, WEEK_IN_SECONDS );
	return $out;
}

/** साइट अडिट: [category => [[ok(0|1|0.5), शीर्षक, सुधार, लिंक], …]] */
function bdn_seo_audit_run() {
	$c    = array( 'seo' => array(), 'aeo' => array(), 'geo' => array(), 'llm' => array() );
	$add  = function ( $cat, $ok, $t, $fix = '', $link = '' ) use ( &$c ) { $c[ $cat ][] = array( $ok, $t, $fix, $link ); };
	$posts = get_posts( array( 'posts_per_page' => 60, 'no_found_rows' => true ) );
	$n     = max( 1, count( $posts ) );
	$sc    = array_map( 'bdn_seo_post_scores', $posts );
	$avg   = function ( $k ) use ( $sc, $n ) { return (int) round( array_sum( wp_list_pluck( $sc, $k ) ) / $n ); };
	$pct   = function ( $k ) use ( $sc, $n ) { return (int) round( count( array_filter( wp_list_pluck( $sc, $k ) ) ) * 100 / $n ); };
	$add( 'seo', get_option( 'blog_public' ) ? 1 : 0, 'Search engine लाई खुला', 'Settings → Reading मा "Discourage" हटाउनुहोस्।', admin_url( 'options-reading.php' ) );
	$add( 'seo', get_option( 'permalink_structure' ) ? 1 : 0, 'सफा URL (Permalink)', 'Settings → Permalinks मा Post name।', admin_url( 'options-permalink.php' ) );
	$add( 'seo', 0 === strpos( home_url(), 'https' ) ? 1 : 0, 'HTTPS', 'SSL खोल्नुहोस्।' );
	$add( 'seo', nova_opt( 'news_sitemap' ) ? 1 : 0, 'News sitemap', 'Control Center → उन्नत मा खोल्नुहोस्।', admin_url( 'admin.php?page=nova#advanced' ) );
	$add( 'seo', nova_opt( 'seo_google' ) || nova_opt( 'seo_bing' ) ? 1 : 0, 'Search Console प्रमाणीकरण', 'Google/Bing कोड राख्नुहोस्।', admin_url( 'admin.php?page=bdn-seo&tab=gsc' ) );
	$add( 'seo', $avg( 'seo' ) >= 70 ? 1 : ( $avg( 'seo' ) >= 50 ? .5 : 0 ), 'समाचारको औसत SEO: ' . $avg( 'seo' ), 'कमजोर समाचार सामग्री ट्याबमा हेर्नुहोस्।', admin_url( 'admin.php?page=bdn-seo&tab=content' ) );
	$feat = count( array_filter( $posts, 'has_post_thumbnail' ) ) * 100 / $n;
	$add( 'seo', $feat >= 95 ? 1 : ( $feat >= 75 ? .5 : 0 ), 'फिचर फोटो भएका: ' . (int) $feat . '%', 'फोटो नभएका समाचारमा राख्नुहोस्।', admin_url( 'admin.php?page=bdn-audit' ) );
	$add( 'seo', $pct( 'desc' ) >= 60 ? 1 : ( $pct( 'desc' ) >= 30 ? .5 : 0 ), 'SEO विवरण भएका: ' . $pct( 'desc' ) . '%', 'हरेक समाचारमा SEO विवरण लेख्नुहोस्।' );
	$add( 'aeo', $pct( 'qa' ) >= 50 ? 1 : ( $pct( 'qa' ) >= 15 ? .5 : 0 ), 'छोटो उत्तर भएका: ' . $pct( 'qa' ) . '%', 'सम्पादकको "AI उत्तर" बाकसमा लेख्नुहोस्।' );
	$add( 'aeo', $pct( 'faq' ) >= 30 ? 1 : ( $pct( 'faq' ) >= 10 ? .5 : 0 ), 'प्रश्नोत्तर भएका: ' . $pct( 'faq' ) . '%', 'महत्त्वपूर्ण समाचारमा FAQ थप्नुहोस्।' );
	$add( 'aeo', nova_opt( 'seo_faq' ) ? 1 : 0, 'FAQPage schema', 'टुलकिटबाट खोल्नुहोस्।' );
	$add( 'aeo', $avg( 'read' ) >= 70 ? 1 : .5, 'पढ्न सजिलो (औसत ' . $avg( 'read' ) . ')', 'वाक्य र अनुच्छेद छोटा।' );
	$add( 'aeo', $avg( 'ai' ) >= 60 ? 1 : ( $avg( 'ai' ) >= 35 ? .5 : 0 ), 'औसत AI तयारी: ' . $avg( 'ai' ), '' );
	$same = bdn_seo_sameas();
	$add( 'geo', ( nova_opt( 'seo_org_desc' ) ) ? 1 : 0, 'संस्थाको परिचय (Tell AI who you are)', 'सेटिङमा संस्थाको छोटो परिचय लेख्नुहोस्।', admin_url( 'admin.php?page=bdn-seo&tab=settings' ) );
	$add( 'geo', nova_opt( 'logo' ) || has_custom_logo() ? 1 : 0, 'लोगो (schema मा)', '' );
	$add( 'geo', count( $same ) >= 2 ? 1 : ( $same ? .5 : 0 ), 'सामाजिक प्रोफाइल: ' . count( $same ), 'दुई वा बढी प्रोफाइल जोड्नुहोस्।', admin_url( 'admin.php?page=bdn-seo&tab=settings' ) );
	$add( 'geo', get_page_by_path( 'about' ) || get_page_by_path( 'about-us' ) || get_page_by_path( 'hamro-barema' ) ? 1 : .5, '"हाम्रो बारेमा" पेज', 'Control Center → तयारी पेजबाट बनाउनुहोस्।' );
	$add( 'geo', nova_opt( 'seo_author' ) ? 1 : 0, 'लेखक प्रोफाइल schema', '' );
	$add( 'geo', nova_opt( 'seo_ethics' ) ? 1 : .5, 'सम्पादकीय नीति (publishingPrinciples)', 'आचारसंहिता पेजको लिंक राख्नुहोस्।' );
	$blocked = array_filter( array_map( 'trim', explode( ',', (string) nova_opt( 'aivis_block' ) ) ) );
	$key     = array_intersect( array( 'GPTBot', 'OAI-SearchBot', 'ClaudeBot', 'PerplexityBot', 'Google-Extended' ), $blocked );
	$add( 'llm', bdn_tool_on( 'aivis' ) && nova_opt( 'aivis_llms' ) ? 1 : 0, 'llms.txt प्रकाशित', 'AI Visibility बाट खोल्नुहोस्।', admin_url( 'admin.php?page=bdn-aivis' ) );
	$add( 'llm', $key ? .5 : 1, $key ? 'मुख्य AI crawler रोकिएका: ' . implode( ', ', $key ) : 'मुख्य AI crawler लाई अनुमति', 'AI खोजमा देखिन चाहनुहुन्छ भने अनुमति दिनुहोस्।', admin_url( 'admin.php?page=bdn-aivis' ) );
	$add( 'llm', 1, 'सर्भरबाटै पढिने HTML', '' );
	$add( 'llm', get_option( 'rss_use_excerpt' ) ? .5 : 1, 'RSS मा पूरा समाचार', '' );
	$sc2 = array();
	foreach ( $c as $k => $list ) { $sc2[ $k ] = $list ? (int) round( array_sum( wp_list_pluck( $list, 0 ) ) * 100 / count( $list ) ) : 0; }
	$sc2['all'] = (int) round( array_sum( $sc2 ) / 4 );
	$res = array( 't' => time(), 's' => $sc2, 'c' => $c );
	update_option( 'bdn_seo_audit', $res, false );
	return $res;
}

add_action( 'admin_post_bdn_seo_audit', function () {
	check_admin_referer( 'bdn_seo_audit' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	bdn_seo_audit_run();
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-seo&tab=' . sanitize_key( $_GET['back'] ?? 'audit' ) . '&bdn_msg=' . rawurlencode( 'अडिट सकियो।' ) ) ); // phpcs:ignore
	exit;
} );

/* ======================================================================
 * एडमिन: BDN AI SEO एप
 * ==================================================================== */

function bdn_seo_gauge( $n, $size = 112, $label = '' ) {
	$col = null === $n ? 'var(--u-line)' : ( $n >= 75 ? 'var(--u-ok)' : ( $n >= 50 ? '#F59E0B' : 'var(--u-bad)' ) );
	return '<div class="bu-gauge" style="--p:' . (int) $n . ';--c:' . esc_attr( $col ) . ';width:' . (int) $size . 'px;height:' . (int) $size . 'px;flex-basis:' . (int) $size . 'px"><b>' . ( null === $n ? '–' : esc_html( bdn_n( $n ) ) ) . ( $label ? '<small>' . esc_html( $label ) . '</small>' : '' ) . '</b></div>';
}

function bdn_seo_app_page() {
	$tab  = sanitize_key( $_GET['tab'] ?? 'dash' ); // phpcs:ignore
	$tabs = array( 'dash' => 'ड्यासबोर्ड / Dashboard', 'audit' => 'साइट अडिट / Site Audit', 'content' => 'सामग्री / Content', 'gsc' => 'सर्च कन्सोल / Search Console', 'ai' => 'AI दृश्यता / AI Visibility', 'settings' => 'सेटिङ / Settings' );
	$a    = get_option( 'bdn_seo_audit' );
	$run  = '<a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_seo_audit&back=' . $tab ), 'bdn_seo_audit' ) ) . '">अडिट गर्नुहोस् / Run audit</a>';
	bdn_page_open( 'BDN AI SEO', 'SEO · AEO · GEO · LLM — Google र AI सहायकमा तपाईंको साइट कत्तिको देखिन्छ', '📈', $run, array( 'badge' => 'PRO', 'tabs' => $tabs, 'tab' => isset( $tabs[ $tab ] ) ? $tab : 'dash', 'tab_url' => admin_url( 'admin.php?page=bdn-seo&tab=' ) ) );
	$fn = 'bdn_seo_tab_' . ( isset( $tabs[ $tab ] ) ? $tab : 'dash' );
	$fn( is_array( $a ) ? $a : null );
	bdn_page_close();
}

function bdn_seo_setup_steps() {
	$qa = get_posts( array( 'posts_per_page' => 1, 'meta_key' => 'bdn_qa', 'meta_compare' => '!=', 'meta_value' => '', 'fields' => 'ids' ) );
	return array(
		array( (bool) nova_opt( 'seo_org_desc' ), 'AI लाई आफ्नो परिचय दिनुहोस् / Tell AI who you are', 'नाम र तपाईं के गर्नुहुन्छ भन्ने स्पष्ट परिचय।', admin_url( 'admin.php?page=bdn-seo&tab=settings' ) ),
		array( nova_opt( 'logo' ) || has_custom_logo(), 'लोगो राख्नुहोस् / Add your logo', 'Schema र सामाजिक प्रिभ्युमा।', admin_url( 'admin.php?page=nova#general' ) ),
		array( count( bdn_seo_sameas() ) >= 2, 'सामाजिक प्रोफाइल जोड्नुहोस् / Link your social profiles', 'दुई वा बढीले वास्तविक संस्था प्रमाणित गर्छ।', admin_url( 'admin.php?page=bdn-seo&tab=settings' ) ),
		array( bdn_tool_on( 'aivis' ) && nova_opt( 'aivis_llms' ), 'llms.txt प्रकाशित गर्नुहोस् / Publish llms.txt', 'AI मोडेलका लागि तपाईंको राम्रो सामग्रीको नक्सा।', admin_url( 'admin.php?page=bdn-aivis' ) ),
		array( (bool) $qa, 'पहिलो छोटो उत्तर लेख्नुहोस् / Write your first quick answer', 'कुनै समाचार खोलेर "AI उत्तर" बाकस भर्नुहोस्।', admin_url( 'edit.php' ) ),
		array( (bool) get_option( 'bdn_seo_audit' ), 'पहिलो अडिट गर्नुहोस् / Run your first audit', 'SEO, AEO, GEO र LLM मा अंक।', wp_nonce_url( admin_url( 'admin-post.php?action=bdn_seo_audit&back=dash' ), 'bdn_seo_audit' ) ),
	);
}

function bdn_seo_tab_dash( $a ) {
	$steps = bdn_seo_setup_steps();
	$done  = count( array_filter( wp_list_pluck( $steps, 0 ) ) );
	if ( $done < count( $steps ) ) { echo '<div class="notice notice-warning inline" style="margin:0 0 14px;border-radius:12px;display:flex;justify-content:space-between;align-items:center"><p><b>२ मिनेटको सेटअप बाँकी।</b> तलका छोटा चरण पूरा गर्नुहोस्; बाँकी थिमले आफैँ मिलाउँछ।</p></div>'; }
	$s = $a ? $a['s'] : null;
	echo '<section class="bu-card" style="background:linear-gradient(135deg,#1E3A8A,#5B21B6 55%,#BE123C);color:#fff;border:0"><div class="bu-pad" style="display:flex;gap:28px;align-items:center;flex-wrap:wrap;padding:28px"><div style="--u-card:#1E2A6B;--u-line:rgba(255,255,255,.18);--u-mut:rgba(255,255,255,.7);color:#fff;filter:drop-shadow(0 6px 18px rgba(0,0,0,.25))">' . bdn_seo_gauge( $s ? $s['all'] : null, 150, 'OVERALL' ) . '</div><div style="flex:1;min-width:260px"><h2 style="color:#fff;font-size:24px;margin:0 0 6px">' . ( $a ? 'तपाईंको साइट ' . bdn_n( $s['all'] ) . '/१००' : 'स्वागत छ! Google र AI मा तपाईंको साइट कत्तिको देखिन्छ हेरौँ।' ) . '</h2><p style="color:rgba(255,255,255,.8);margin:0 0 16px">' . ( $a ? 'अन्तिम अडिट: ' . esc_html( bdn_ago( $a['t'] ) ) : 'एक क्लिकले सेटिङ, गृहपृष्ठ, robots.txt, sitemap, सामग्री र AI crawler पहुँच जाँच्छ।' ) . '</p><div style="display:flex;gap:10px;flex-wrap:wrap">';
	foreach ( array( 'seo' => 'SEO', 'aeo' => 'AEO', 'geo' => 'GEO', 'llm' => 'LLM' ) as $k => $l ) { echo '<span class="bu-mini-g" style="--u-line:rgba(255,255,255,.2)">' . bdn_seo_gauge( $s ? $s[ $k ] : null, 38 ) . esc_html( $l ) . '</span>'; }
	echo '</div></div><a class="button" style="background:#fff;color:#1E3A8A;border:0;height:44px;line-height:44px;padding:0 22px;border-radius:12px;font-weight:700" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_seo_audit&back=dash' ), 'bdn_seo_audit' ) ) . '">' . ( $a ? 'फेरि अडिट / Re-run audit' : 'पहिलो अडिट गर्नुहोस् / Run my first audit' ) . '</a></div></section>';
	echo '<div class="bu-grid2">';
	bdn_ui_card_open( 'मुख्य सुधार / Top fixes', 'सबैभन्दा फाइदा हुने', '🎯' );
	if ( ! $a ) { bdn_ui_empty( '🎯', 'अडिट गरेपछि प्राथमिकता सूची आउँछ' ); }
	else {
		$fix = array();
		foreach ( $a['c'] as $cat => $list ) { foreach ( $list as $x ) { if ( $x[0] < 1 ) { $fix[] = array( $x[0], strtoupper( $cat ), $x[1], $x[2], $x[3] ); } } }
		usort( $fix, function ( $p, $q ) { return $p[0] <=> $q[0]; } );
		echo '<div class="bu-pad"><ul class="bu-steps">';
		if ( ! $fix ) { echo '<li>🎉 सबै ठीक छ!</li>'; }
		foreach ( array_slice( $fix, 0, 6 ) as $f ) { echo '<li><span class="bu-pillx ' . ( $f[0] ? 'is-warn' : 'is-bad' ) . '">' . esc_html( $f[1] ) . '</span><div><b>' . esc_html( $f[2] ) . '</b><span>' . esc_html( $f[3] ) . ( $f[4] ? ' <a href="' . esc_url( $f[4] ) . '">सच्याउनुहोस् →</a>' : '' ) . '</span></div></li>'; }
		echo '</ul></div>';
	}
	bdn_ui_card_close();
	bdn_ui_card_open( 'सुरुवात / Getting started', bdn_n( $done ) . ' / ' . bdn_n( count( $steps ) ), '🚀' );
	echo '<div class="bu-pad"><div class="bu-meter" style="margin-bottom:10px"><i style="width:' . (int) round( $done * 100 / count( $steps ) ) . '%"></i></div><ul class="bu-steps">';
	foreach ( $steps as $st ) { echo '<li class="' . ( $st[0] ? 'is-done' : '' ) . '"><span class="bu-dot' . ( $st[0] ? ' is-on' : '' ) . '"></span><div><b><a href="' . esc_url( $st[3] ) . '" style="color:inherit;text-decoration:none">' . esc_html( $st[1] ) . '</a></b><span>' . esc_html( $st[2] ) . '</span></div></li>'; }
	echo '</ul></div>';
	bdn_ui_card_close();
	echo '</div>';
	$tiles = array(
		array( 'Titles & meta', bdn_tool_on( 'seo' ) && nova_opt( 'seo_meta' ), 'admin.php?page=bdn-seo&tab=settings' ), array( 'Schema graph', nova_opt( 'seo_schema' ), 'admin.php?page=bdn-seo&tab=settings' ),
		array( 'Smart sitemaps', nova_opt( 'news_sitemap' ), 'admin.php?page=nova#advanced' ), array( 'स्थानीय SEO / Local SEO', nova_opt( 'seo_local' ), 'admin.php?page=bdn-seo&tab=settings' ),
		array( 'llms.txt', bdn_tool_on( 'aivis' ) && nova_opt( 'aivis_llms' ), 'admin.php?page=bdn-aivis' ), array( 'Redirects & 404s', bdn_tool_on( 'notfound' ), 'admin.php?page=bdn-redirects' ),
		array( 'Auto internal links', bdn_tool_on( 'links' ) && nova_opt( 'links_auto' ), 'admin.php?page=bdn-links' ), array( 'Author profiles', nova_opt( 'seo_author' ), 'admin.php?page=bdn-seo&tab=settings' ),
		array( 'Roman Nepali URLs', bdn_tool_on( 'slug' ), 'admin.php?page=bdn-slug' ), array( 'IndexNow', (bool) nova_opt( 'indexnow' ), 'admin.php?page=bdn-hub-site' ),
		array( 'Technical clean-up', nova_opt( 'seo_clean' ), 'admin.php?page=bdn-seo&tab=settings' ), array( 'AI crawler control', bdn_tool_on( 'aivis' ), 'admin.php?page=bdn-aivis' ),
	);
	bdn_ui_card_open( 'तपाईंको SEO टुलकिट / Your SEO toolkit', 'टाइल थिचेर मिलाउनुहोस्', '🧰' );
	echo '<div class="bu-pad"><div class="bu-tiles">';
	foreach ( $tiles as $t ) { echo '<a class="bu-tile' . ( $t[1] ? ' is-on' : '' ) . '" href="' . esc_url( admin_url( $t[2] ) ) . '"><i></i><span><b>' . esc_html( $t[0] ) . '</b><small>' . ( $t[1] ? 'On' : 'Off' ) . '</small></span></a>'; }
	echo '</div></div>';
	bdn_ui_card_close();
	$ai = bdn_seo_ai_totals();
	bdn_ui_card_open( 'AI दृश्यता, पछिल्लो ३० दिन / AI visibility', '', '🤖' );
	echo '<div class="bu-pad">';
	bdn_ui_stats( array( array( bdn_n( $ai['bot'] ), 'AI crawler visits' ), array( bdn_n( $ai['ref'] ), 'Visitors from AI assistants' ), array( bdn_n( count( $ai['bots'] ) ), 'Different crawlers seen' ), array( bdn_n( $ai['blocked'] ), 'Crawlers blocked' ) ) );
	if ( ! $ai['bot'] && ! $ai['ref'] ) { echo '<p class="description" style="text-align:center">अहिलेसम्म AI भ्रमण छैन। GPTBot, ClaudeBot र PerplexityBot ले साइट भेट्टाएपछि यहाँ देखिन्छ।</p>'; }
	echo '</div>';
	bdn_ui_card_close();
}

function bdn_seo_tab_audit( $a ) {
	$s = $a ? $a['s'] : null;
	echo '<section class="bu-card"><div class="bu-sec-head">' . bdn_seo_gauge( $s ? $s['all'] : null, 112, 'OVERALL' ) . '<div><h2>साइट अडिट / Site Audit</h2><p>प्रत्यक्ष जाँच: सेटिङ, गृहपृष्ठ, robots.txt, sitemap, सामग्री र AI पहुँच।' . ( $a ? ' · ' . esc_html( bdn_ago( $a['t'] ) ) : '' ) . '</p><p><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_seo_audit' ), 'bdn_seo_audit' ) ) . '">अडिट गर्नुहोस् / Run audit</a></p></div></div></section>';
	$desc = array( 'seo' => 'Technical health र on-page आधार — परम्परागत खोजका लागि।', 'aeo' => 'Answer Engine Optimization: उद्धृत हुने सिधा उत्तर र FAQ।', 'geo' => 'Generative Engine Optimization: AI ले उद्धृत गर्न सक्ने स्पष्ट, भरपर्दो संस्था।', 'llm' => 'LLM पहुँच: llms.txt र सही crawler लाई अनुमति।' );
	echo '<div class="bu-grid2">';
	foreach ( $desc as $k => $d ) {
		echo '<section class="bu-card"><div class="bu-card__h">' . bdn_seo_gauge( $s ? $s[ $k ] : null, 54 ) . '<div><h2>' . esc_html( strtoupper( $k ) ) . '</h2><p>' . esc_html( $d ) . '</p></div></div><div class="bu-pad"><ul class="bu-steps">';
		if ( ! $a ) { echo '<li class="description">अडिट गरेपछि जाँच देखिन्छ।</li>'; }
		foreach ( $a ? $a['c'][ $k ] : array() as $x ) { echo '<li><span class="bu-pillx ' . ( 1 == $x[0] ? '' : ( $x[0] ? 'is-warn' : 'is-bad' ) ) . '">' . ( 1 == $x[0] ? '✓' : '!' ) . '</span><div><b>' . esc_html( $x[1] ) . '</b>' . ( 1 != $x[0] && $x[2] ? '<span>' . esc_html( $x[2] ) . ( $x[3] ? ' <a href="' . esc_url( $x[3] ) . '">→</a>' : '' ) . '</span>' : '' ) . '</div></li>'; }
		echo '</ul></div></section>';
	}
	echo '</div><p class="description">अंक राम्रो अभ्यासमा आधारित सुझाव हुन्; Google वा AI मा स्थानको ग्यारेन्टी होइनन्।</p>';
}

function bdn_seo_tab_content() {
	$type  = sanitize_key( $_GET['pt'] ?? 'post' ); // phpcs:ignore
	$order = sanitize_key( $_GET['ord'] ?? 'mod' ); // phpcs:ignore
	$posts = get_posts( array( 'post_type' => in_array( $type, array( 'post', 'page' ), true ) ? $type : 'post', 'posts_per_page' => 40, 'orderby' => 'mod' === $order ? 'modified' : 'date', 'no_found_rows' => true ) );
	$rows  = array();
	foreach ( $posts as $p ) { $rows[] = array( $p, bdn_seo_post_scores( $p ) ); }
	if ( 'low' === $order ) { usort( $rows, function ( $x, $y ) { return $x[1]['seo'] <=> $y[1]['seo']; } ); }
	$n   = max( 1, count( $rows ) );
	$avg = function ( $k ) use ( $rows, $n ) { return (int) round( array_sum( array_map( function ( $r ) use ( $k ) { return (int) $r[1][ $k ]; }, $rows ) ) / $n ); };
	$cnt = function ( $k ) use ( $rows ) { return count( array_filter( $rows, function ( $r ) use ( $k ) { return $r[1][ $k ]; } ) ); };
	bdn_ui_card_open( 'सामग्री अप्टिमाइजर / Content Optimizer', 'हरेक पेजको SEO र AI तयारी अंक। खोलेर छोटो उत्तर, FAQ र विवरण थप्नुहोस्।', '📝' );
	echo '<div class="bu-pad">';
	bdn_ui_stats( array( array( bdn_n( $avg( 'seo' ) ), 'Average SEO score' ), array( bdn_n( $avg( 'ai' ) ), 'Average AI readiness' ), array( bdn_n( $cnt( 'qa' ) ) . ' / ' . bdn_n( count( $rows ) ), 'Have a quick answer' ), array( bdn_n( $cnt( 'faq' ) ) . ' / ' . bdn_n( count( $rows ) ), 'Have FAQs' ) ) );
	echo '<form method="get" style="display:flex;gap:8px;flex-wrap:wrap"><input type="hidden" name="page" value="bdn-seo"><input type="hidden" name="tab" value="content"><select name="pt"><option value="post"' . selected( $type, 'post', false ) . '>Posts</option><option value="page"' . selected( $type, 'page', false ) . '>Pages</option></select><select name="ord"><option value="mod"' . selected( $order, 'mod', false ) . '>Recently updated</option><option value="new"' . selected( $order, 'new', false ) . '>Newest</option><option value="low"' . selected( $order, 'low', false ) . '>Lowest SEO first</option></select><button class="button">लागू गर्नुहोस् / Apply</button></form></div>';
	echo '<div class="bdn-tablewrap"><table class="widefat bdn-table"><thead><tr><th>शीर्षक / Title</th><th>SEO</th><th>पढ्न सजिलो</th><th>AI तयारी</th><th>Quick answer</th><th>FAQs</th><th>विवरण</th></tr></thead><tbody>';
	if ( ! $rows ) { echo '<tr><td colspan="7">सामग्री छैन।</td></tr>'; }
	foreach ( $rows as $r ) {
		$p = $r[0]; $s = $r[1];
		echo '<tr><td><a href="' . esc_url( get_edit_post_link( $p->ID ) ) . '#bdn-seo-ai"><b>' . esc_html( get_the_title( $p ) ) . '</b></a><br><small>' . esc_html( ucfirst( $p->post_type ) . ' · ' . get_the_date( '', $p ) ) . '</small></td>';
		foreach ( array( 'seo', 'read', 'ai' ) as $k ) { echo '<td><span class="bu-score ' . esc_attr( bdn_seo_cls( $s[ $k ] ) ) . '">' . esc_html( bdn_n( $s[ $k ] ) ) . '</span></td>'; }
		foreach ( array( 'qa', 'faq', 'desc' ) as $k ) { echo '<td><span class="bu-dot' . ( $s[ $k ] ? ' is-on' : '' ) . '"></span></td>'; }
		echo '</tr>';
	}
	echo '</tbody></table></div>';
	bdn_ui_card_close();
}

function bdn_seo_tab_gsc() {
	$sm = array( home_url( '/wp-sitemap.xml' ), home_url( '/news-sitemap.xml' ) );
	bdn_ui_card_open( 'Sitemap पठाउनुहोस्', 'Google Search Console र Bing Webmaster मा यी ठेगाना Submit गर्नुहोस्', '🗺️' );
	foreach ( $sm as $u ) { bdn_ui_row( basename( $u ), '', '<code>' . esc_html( $u ) . '</code> <button type="button" class="button button-small" data-copy="' . esc_attr( $u ) . '">Copy</button> <a class="button button-small" href="' . esc_url( $u ) . '" target="_blank">खोल्नुहोस् ↗</a>' ); }
	bdn_ui_row( 'Search Console', '', '<a class="button" href="https://search.google.com/search-console" target="_blank" rel="noopener">Google Search Console ↗</a> <a class="button" href="https://www.bing.com/webmasters" target="_blank" rel="noopener">Bing Webmaster ↗</a>' );
	bdn_ui_row( 'IndexNow', 'नयाँ समाचार Bing/Yandex लाई तुरुन्त जानकारी।', nova_opt( 'indexnow' ) ? '<span class="bu-pillx"><i></i>खुला</span>' : '<span class="bu-pillx is-off">बन्द</span> <a href="' . esc_url( admin_url( 'admin.php?page=bdn-hub-site' ) ) . '">खोल्नुहोस् →</a>' );
	bdn_ui_card_close();
	echo '<p class="description">Google / Bing प्रमाणीकरण कोड "सेटिङ" ट्याबमा राख्नुहोस्।</p>';
}

function bdn_seo_tab_ai() {
	$ai = bdn_seo_ai_totals();
	bdn_ui_stats( array( array( bdn_n( $ai['bot'] ), 'AI crawler visits', '🤖', '३० दिन' ), array( bdn_n( $ai['ref'] ), 'Visitors from AI assistants', '💬', '३० दिन' ), array( bdn_n( count( $ai['bots'] ) ), 'Different crawlers seen', '🕷️' ), array( bdn_n( $ai['blocked'] ), 'Crawlers blocked', '⛔' ) ) );
	echo '<div class="bu-grid2">';
	bdn_ui_card_open( 'Crawler अनुसार', '', '🤖' );
	echo '<div class="bu-pad">';
	if ( ! $ai['bots'] ) { echo '<p class="description">अहिलेसम्म कुनै AI crawler आएको छैन।</p>'; }
	$mx = $ai['bots'] ? max( $ai['bots'] ) : 1;
	foreach ( $ai['bots'] as $b => $n ) { echo '<p style="display:grid;grid-template-columns:140px 1fr 50px;gap:10px;align-items:center;margin:6px 0"><b>' . esc_html( $b ) . '</b><span class="bu-meter"><i style="width:' . (int) round( $n * 100 / $mx ) . '%"></i></span><span>' . esc_html( bdn_n( $n ) ) . '</span></p>'; }
	echo '</div>';
	bdn_ui_card_close();
	bdn_ui_card_open( 'AI सहायकबाट आएका पाठक', 'ChatGPT, Perplexity, Claude, Gemini, Copilot…', '💬' );
	echo '<div class="bu-pad">';
	if ( ! $ai['refs'] ) { echo '<p class="description">अहिलेसम्म छैन।</p>'; }
	$mx = $ai['refs'] ? max( $ai['refs'] ) : 1;
	foreach ( $ai['refs'] as $b => $n ) { echo '<p style="display:grid;grid-template-columns:140px 1fr 50px;gap:10px;align-items:center;margin:6px 0"><b>' . esc_html( $b ) . '</b><span class="bu-meter"><i style="width:' . (int) round( $n * 100 / $mx ) . '%"></i></span><span>' . esc_html( bdn_n( $n ) ) . '</span></p>'; }
	echo '</div>';
	bdn_ui_card_close();
	echo '</div><p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=bdn-aivis' ) ) . '">llms.txt र crawler अनुमति मिलाउनुहोस् →</a></p>';
}

function bdn_seo_tab_settings() { bdn_settings_form( 'seo' ); }

/* फ्रन्टका बाकसको CSS */
add_action( 'wp_head', function () {
	if ( ! is_singular() || ! bdn_tool_on( 'seo' ) ) { return; }
	echo '<style>.bdn-qa{margin:0 0 20px;padding:14px 18px;border-radius:14px;background:color-mix(in srgb,var(--brand,#E11D48) 7%,transparent);border-left:4px solid var(--brand,#E11D48)}.bdn-qa b{display:block;font-size:13px;letter-spacing:.03em;color:var(--brand,#E11D48);margin-bottom:4px}.bdn-qa p{margin:0!important}.bdn-faq{margin:26px 0;padding:18px;border-radius:14px;border:1px solid rgba(127,127,127,.25)}.bdn-faq h2{margin:0 0 10px;font-size:20px}.bdn-faq details{border-top:1px solid rgba(127,127,127,.2);padding:10px 0}.bdn-faq summary{cursor:pointer;font-weight:700}.bdn-faq details p{margin:8px 0 0!important}</style>'; // phpcs:ignore
}, 40 );
