<?php
/**
 * सेटिङ: पूर्वनिर्धारित मान, फन्ट, तयारी डिजाइन (presets) र पढ्ने फङ्सन
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** फन्ट: key => array( नाम, CSS family, Google Fonts param ) */
function nova_fonts() {
	return array(
		'anek'       => array( 'Anek Devanagari (आधुनिक)', '"Anek Devanagari"', 'Anek+Devanagari:wght@400;500;600;700;800' ),
		'noto-sans'  => array( 'Noto Sans Devanagari', '"Noto Sans Devanagari"', 'Noto+Sans+Devanagari:wght@400;500;600;700' ),
		'noto-serif' => array( 'Noto Serif Devanagari (सेरिफ)', '"Noto Serif Devanagari"', 'Noto+Serif+Devanagari:wght@400;600;700;800' ),
		'martel'     => array( 'Martel (सम्पादकीय सेरिफ)', '"Martel"', 'Martel:wght@400;600;700;800;900' ),
		'mukta'      => array( 'Mukta', '"Mukta"', 'Mukta:wght@400;500;600;700;800' ),
		'hind'       => array( 'Hind (अंक अंग्रेजी आकारमा देखिन्छ)', '"Hind"', 'Hind:wght@400;500;600;700' ),
		'baloo'      => array( 'Baloo 2 (गोलो)', '"Baloo 2"', 'Baloo+2:wght@400;500;600;700;800' ),
		'khand'      => array( 'Khand (साँघुरो; अंक अंग्रेजी आकारमा)', '"Khand"', 'Khand:wght@400;500;600;700' ),
		'rozha'      => array( 'Rozha One (डिस्प्ले; अंक अंग्रेजी आकारमा)', '"Rozha One"', 'Rozha+One' ),
		'laila'      => array( 'Laila', '"Laila"', 'Laila:wght@400;500;600;700' ),
		'system'     => array( 'यन्त्रकै अक्षर (लोड नहुने)', 'system-ui', '' ),
	);
}

/** गृहपृष्ठका पूर्वनिर्धारित खण्ड (जुनसुकै साइटमा चल्ने) */
function nova_default_sections() {
	return array(
		array( 'type' => 'headlines', 'title' => '', 'cat' => '', 'count' => 2, 'featured' => 1 ),
		array( 'type' => 'ai_brief', 'title' => 'AI ब्रिफिङ' ),
		array( 'type' => 'bento', 'title' => 'ताजा समाचार', 'cat' => '', 'count' => 5 ),
		array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5 ),
		array( 'type' => 'grid', 'title' => 'थप समाचार', 'cat' => '', 'count' => 8, 'cols' => 4 ),
		array( 'type' => 'newsletter', 'title' => 'बिहानको ब्रिफिङ इमेलमा' ),
	);
}

/** विज्ञापन स्थानहरू: key => array( नाम, सुझाव आकार ) */
function nova_ad_slots() {
	return array(
		'header'         => array( 'हेडर (लोगोको छेउ)', '728×90' ),
		'below_nav'      => array( 'मेनु मुनि (चौडा ब्यानर)', '1200×120' ),
		'home_1'         => array( 'गृहपृष्ठ खण्ड १', '1200×150' ),
		'home_2'         => array( 'गृहपृष्ठ खण्ड २', '1200×150' ),
		'home_3'         => array( 'गृहपृष्ठ खण्ड ३', '1200×150' ),
		'sidebar'        => array( 'साइडबारको माथि', '300×250' ),
		'article_top'    => array( 'समाचारको सुरुमा', '728×90' ),
		'article_inline' => array( 'समाचारभित्र (अनुच्छेदपछि)', '728×90' ),
		'article_bottom' => array( 'समाचारको अन्त्यमा', '728×90' ),
		'footer_top'     => array( 'फुटरभन्दा माथि', '1200×120' ),
		'mobile_sticky'  => array( 'फोनको तल टाँसिने', '320×50' ),
	);
}

/** सबै सेटिङको पूर्वनिर्धारित मान */
function nova_defaults() {
	static $d = null;
	if ( null !== $d ) { return $d; }
	$d = array(
		// सामान्य
		'logo' => '', 'logo_dark' => '', 'logo_height' => 54, 'logo_text_sub' => 1,
		'date_mode' => 'bs', 'nepali_digits' => 1, 'time_ago' => 1, 'excerpt_len' => 26,
		'dark_mode' => 'toggle', 'reading_time' => 1, 'views_count' => 1,
		// डिजाइन
		'preset' => 'nova',
		'c_brand' => '#E5352B', 'c_accent' => '#FFB020', 'c_ink' => '#0C0E13', 'c_paper' => '#F6F5F1', 'c_card' => '#FFFFFF',
		'c_muted' => '#667085', 'c_line' => '#E5E2D9', 'c_head' => '#FFFFFF', 'c_nav' => '#0C0E13', 'c_nav_text' => '#FFFFFF',
		'c_foot' => '#0C0E13', 'c_foot_text' => '#C9CED8', 'c_ai1' => '#6D5BFF', 'c_ai2' => '#19C3FF',
		'd_paper' => '#0B0D12', 'd_card' => '#141821', 'd_ink' => '#EEF0F4', 'd_muted' => '#9AA3B2', 'd_line' => '#252B38',
		'font_display' => 'anek', 'font_head' => 'anek', 'font_body' => 'noto-sans',
		'fs_base' => 17, 'fs_article' => 19, 'title_weight' => 700, 'radius' => 14, 'wrap' => 1240,
		'card_style' => 'soft', 'ratio' => '16/10', 'sec_style' => 'bar', 'motion' => 1, 'img_zoom' => 1,
		// हेडर
		'mobile_layout'=>'standard','footer_layout'=>'columns','header_layout' => 'classic', 'topbar' => 1, 'show_date' => 1, 'show_weather' => 1,
		'weather_city' => 'काठमाडौं', 'weather_lat' => '27.7172', 'weather_lon' => '85.3240',
		'show_forex_top' => 1, 'show_social_top' => 1, 'nav_style' => 'dark', 'nav_sticky' => 1, 'mega_menu' => 1,
		'live_btn' => 0, 'live_label' => 'LIVE', 'live_url' => '', 'cta_label' => '', 'cta_url' => '',
		'ticker' => 1, 'ticker_label' => 'ताजा', 'ticker_source' => 'latest', 'ticker_cat' => '', 'ticker_count' => 10, 'ticker_speed' => 50,
		'trending_tags' => 1, 'trending_label' => 'ट्रेन्डिङ', 'breaking_banner' => 1,
		'show_search' => 1, 'show_bell' => 1, 'show_ai_btn' => 1, 'bottom_bar' => 1,
		// गृहपृष्ठ
		'home_sections' => wp_json_encode( nova_default_sections() ), 'home_no_dupes' => 1,
		// समाचार पेज
		'single_layout' => 'classic', 's_breadcrumb' => 1, 's_progress' => 1, 's_share_top' => 1, 's_share_rail' => 1,
		's_author_box' => 1, 's_related' => 1, 's_related_count' => 4, 's_tags' => 1, 's_prev_next' => 1, 's_reactions' => 1,
		's_font_tools' => 1, 's_listen' => 1, 's_bookmark' => 1, 's_dropcap' => 0, 's_sidebar' => 1, 's_more_cat' => 1,
		's_comments' => 1, 'inline_ad_after' => 3,
		// श्रेणी पेज
		'archive_layout' => 'magazine', 'archive_cols' => 3, 'archive_sidebar' => 1, 'archive_loadmore' => 1, 'archive_subcats' => 1,
		// फुटर
		'footer_about' => 'स्वतन्त्र, तथ्यपरक र जिम्मेवार पत्रकारिता। AI-सहितको नयाँ पुस्ताको डिजिटल समाचार माध्यम।',
		'footer_address' => '', 'footer_phone' => '', 'footer_email' => '',
		'reg_no' => '', 'press_no' => '', 'chairman' => '', 'md' => '', 'editor_in_chief' => '', 'editor' => '',
		'footer_copy' => 'सर्वाधिकार © {year} {site}। सबै अधिकार सुरक्षित।', 'footer_credit' => 1,
		'app_android' => '', 'app_ios' => '', 'footer_newsletter' => 1,
		'team_members' => '',
		// सामाजिक
		's_facebook' => '', 's_x' => '', 's_youtube' => '', 's_instagram' => '', 's_tiktok' => '', 's_linkedin' => '', 's_telegram' => '', 's_whatsapp' => '',
		'share_list' => 'facebook,x,whatsapp,viber,telegram,linkedin,copy',
		// विज्ञापन
		'ad_label' => 'विज्ञापन',
		// AI
		'ai_provider' => 'openai', 'ai_key' => '', 'ai_model' => '', 'ai_base' => '', 'ai_temp' => '0.4', 'ai_max' => 900,
		'ai_summary' => 1, 'ai_summary_auto' => 1, 'ai_chat' => 1, 'ai_translate' => 1, 'ai_brief' => 1, 'ai_search' => 1,
		'ai_assistant' => 1, 'ai_editor' => 1, 'ai_rate_ip' => 20, 'ai_daily_cap' => 400,
		'ai_note' => 'AI ले तयार पारेको — महत्त्वपूर्ण कुरा मूल समाचारमै जाँच्नुहोस्।',
		// डाटा
		'forex' => 1, 'forex_list' => 'USD,EUR,GBP,INR,AUD,CAD,JPY,CNY,QAR,SAR,AED,KRW,MYR',
		'gold_fine' => '', 'gold_tejabi' => '', 'silver' => '', 'gold_date' => '', 'gold_unit' => 'प्रति तोला',
		'poll_on' => 0, 'poll_q' => '', 'poll_opts' => '',
		// उन्नत
		'custom_css' => '', 'head_code' => '', 'body_code' => '', 'foot_code' => '',
		'seo_meta' => 1, 'news_sitemap' => 1, 'disable_emoji' => 1, 'block_css' => 1,
	);
	if ( function_exists( 'bdn_tool_defaults' ) ) { $d = array_merge( $d, bdn_tool_defaults() ); }
	foreach ( nova_ad_slots() as $k => $s ) {
		$d[ 'ad_' . $k . '_on' ]     = 0;
		$d[ 'ad_' . $k . '_code' ]   = '';
		$d[ 'ad_' . $k . '_img' ]    = '';
		$d[ 'ad_' . $k . '_link' ]   = '';
		$d[ 'ad_' . $k . '_device' ] = 'all';
	}
	return $d;
}

/** एउटा सेटिङ पढ्ने */
function nova_opt( $key, $fallback = null ) {
	static $cache = null;
	if ( 'flush' === $key ) { $cache = null; return null; }
	if ( null === $cache ) {
		$saved = get_option( 'nova_opts', array() );
		$cache = array_merge( nova_defaults(), is_array( $saved ) ? $saved : array() );
		$cache = (array) apply_filters( 'nova_opts_loaded', $cache );
	}
	if ( array_key_exists( $key, $cache ) ) { return $cache[ $key ]; }
	return $fallback;
}

/** धेरै सेटिङ एकैपटक सुरक्षित गर्ने (डेमो/प्रिसेटका लागि) */
function nova_update_opts( array $vals ) {
	$saved = get_option( 'nova_opts', array() );
	if ( ! is_array( $saved ) ) { $saved = array(); }
	unset( $saved['__raw'] );
	$new = array_merge( $saved, $vals );
	if ( has_filter( 'sanitize_option_nova_opts' ) ) { $new['__raw'] = 1; } // प्यानलको sanitize ले नछुने
	update_option( 'nova_opts', $new );
	nova_opt( 'flush' );
}

/** तयारी डिजाइन (प्रिसेट) */
function nova_presets() {
	static $cache = null;
	if ( null !== $cache ) { return $cache; }
	return $cache = apply_filters( 'nova_presets', array(
		'nova' => array(
			'name' => 'नोभा इन्क', 'desc' => 'सेतो कागज, कालो मेनु र सिन्दूरे रातो। आधुनिक पोर्टल।',
			'sw' => array( '#F6F5F1', '#0C0E13', '#E5352B', '#FFB020' ),
			'set' => array(
				'c_brand' => '#E5352B', 'c_accent' => '#FFB020', 'c_ink' => '#0C0E13', 'c_paper' => '#F6F5F1', 'c_card' => '#FFFFFF',
				'c_muted' => '#667085', 'c_line' => '#E5E2D9', 'c_head' => '#FFFFFF', 'c_nav' => '#0C0E13', 'c_nav_text' => '#FFFFFF',
				'c_foot' => '#0C0E13', 'c_foot_text' => '#C9CED8', 'font_display' => 'anek', 'font_head' => 'anek', 'font_body' => 'noto-sans',
				'header_layout' => 'classic', 'nav_style' => 'dark', 'card_style' => 'soft', 'radius' => 14, 'sec_style' => 'bar',
				'single_layout' => 'classic', 'archive_layout' => 'magazine', 'dark_mode' => 'toggle', 'title_weight' => 700,
			),
		),
		'midnight' => array(
			'name' => 'मिडनाइट प्रो', 'desc' => 'पूरै डार्क, नियोन नीलो। रातिको र प्रविधि साइट।',
			'sw' => array( '#0B0D12', '#141821', '#22D3EE', '#A78BFA' ),
			'set' => array(
				'c_brand' => '#22D3EE', 'c_accent' => '#A78BFA', 'c_ink' => '#0C0E13', 'c_paper' => '#F3F5F9', 'c_card' => '#FFFFFF',
				'c_muted' => '#667085', 'c_line' => '#E3E7EF', 'c_head' => '#0B0D12', 'c_nav' => '#0B0D12', 'c_nav_text' => '#E6EAF2',
				'c_foot' => '#07080C', 'c_foot_text' => '#9AA3B2', 'd_paper' => '#0B0D12', 'd_card' => '#131722', 'd_line' => '#232A3A',
				'font_display' => 'anek', 'font_head' => 'anek', 'font_body' => 'noto-sans',
				'header_layout' => 'bold', 'nav_style' => 'glass', 'card_style' => 'elevated', 'radius' => 18, 'sec_style' => 'pill',
				'single_layout' => 'hero', 'archive_layout' => 'grid', 'dark_mode' => 'dark', 'title_weight' => 700,
			),
		),
		'himal' => array(
			'name' => 'हिमाल ब्लु', 'desc' => 'गाढा नीलो र सुनौलो। गम्भीर राष्ट्रिय दैनिक।',
			'sw' => array( '#F4F7FB', '#0A2463', '#1D4ED8', '#F2B705' ),
			'set' => array(
				'c_brand' => '#1D4ED8', 'c_accent' => '#F2B705', 'c_ink' => '#0B1426', 'c_paper' => '#F4F7FB', 'c_card' => '#FFFFFF',
				'c_muted' => '#5C6B82', 'c_line' => '#DDE5F0', 'c_head' => '#FFFFFF', 'c_nav' => '#0A2463', 'c_nav_text' => '#FFFFFF',
				'c_foot' => '#071A47', 'c_foot_text' => '#C4D0E6', 'font_display' => 'mukta', 'font_head' => 'mukta', 'font_body' => 'noto-sans',
				'header_layout' => 'center', 'nav_style' => 'dark', 'card_style' => 'bordered', 'radius' => 10, 'sec_style' => 'underline',
				'single_layout' => 'classic', 'archive_layout' => 'list', 'dark_mode' => 'toggle', 'title_weight' => 700,
			),
		),
		'editorial' => array(
			'name' => 'सम्पादकीय सेरिफ', 'desc' => 'क्रिम कागज, सेरिफ अक्षर, मरुन। म्यागजिन र विचार।',
			'sw' => array( '#FBF7EF', '#1B1A17', '#8B1E3F', '#C99A2E' ),
			'set' => array(
				'c_brand' => '#8B1E3F', 'c_accent' => '#C99A2E', 'c_ink' => '#1B1A17', 'c_paper' => '#FBF7EF', 'c_card' => '#FFFDF8',
				'c_muted' => '#6E675C', 'c_line' => '#E7DECD', 'c_head' => '#FBF7EF', 'c_nav' => '#FBF7EF', 'c_nav_text' => '#1B1A17',
				'c_foot' => '#1B1A17', 'c_foot_text' => '#CFC6B5', 'font_display' => 'martel', 'font_head' => 'martel', 'font_body' => 'noto-serif',
				'header_layout' => 'center', 'nav_style' => 'light', 'card_style' => 'flat', 'radius' => 4, 'sec_style' => 'minimal',
				'single_layout' => 'centered', 'archive_layout' => 'list', 'dark_mode' => 'toggle', 'title_weight' => 800,
			),
		),
		'valley' => array(
			'name' => 'ग्रिन भ्याली', 'desc' => 'ताजा हरियो र सेतो। स्थानीय, कृषि र जीवनशैली।',
			'sw' => array( '#F5F8F4', '#0F3D2E', '#0F8A5F', '#F59E0B' ),
			'set' => array(
				'c_brand' => '#0F8A5F', 'c_accent' => '#F59E0B', 'c_ink' => '#10221B', 'c_paper' => '#F5F8F4', 'c_card' => '#FFFFFF',
				'c_muted' => '#5E6F66', 'c_line' => '#DCE7DF', 'c_head' => '#FFFFFF', 'c_nav' => '#0F8A5F', 'c_nav_text' => '#FFFFFF',
				'c_foot' => '#0F3D2E', 'c_foot_text' => '#C6DCD0', 'font_display' => 'baloo', 'font_head' => 'baloo', 'font_body' => 'mukta',
				'header_layout' => 'compact', 'nav_style' => 'brand', 'card_style' => 'soft', 'radius' => 20, 'sec_style' => 'block',
				'single_layout' => 'split', 'archive_layout' => 'magazine', 'dark_mode' => 'toggle', 'title_weight' => 700,
			),
		),
	) );
}

/** प्रिसेट लागू गर्ने */
function nova_apply_preset( $key ) {
	$p = nova_presets();
	if ( ! isset( $p[ $key ] ) ) { return false; }
	nova_update_opts( array_merge( $p[ $key ]['set'], array( 'preset' => $key ) ) );
	return true;
}

/**
 * प्यानलको स्कीमा: ट्याब => array( title, icon, groups => array( group title => fields ) )
 * field: array( key, type, label, help, choices/attrs )
 */
function nova_schema() {
	$fonts = array();
	foreach ( nova_fonts() as $k => $f ) { $fonts[ $k ] = $f[0]; }
	$onoff = 'toggle';
	$ads   = array();
	foreach ( nova_ad_slots() as $k => $s ) {
		$ads[ $s[0] . ' · ' . $s[1] ] = array(
			array( 'ad_' . $k . '_on', $onoff, 'देखाउने' ),
			array( 'ad_' . $k . '_code', 'code', 'विज्ञापन कोड (AdSense/HTML)', 'कोड राखे फोटोको सट्टा कोड देखिन्छ।' ),
			array( 'ad_' . $k . '_img', 'image', 'वा फोटो/ब्यानर' ),
			array( 'ad_' . $k . '_link', 'url', 'फोटो थिच्दा जाने लिंक' ),
			array( 'ad_' . $k . '_device', 'select', 'कुन यन्त्रमा', '', array( 'all' => 'सबै', 'desktop' => 'कम्प्युटर मात्र', 'mobile' => 'फोन मात्र' ) ),
		);
	}
	return array(
		'general' => array(
			'title' => 'सामान्य', 'icon' => 'admin-home',
			'groups' => array(
				'लोगो' => array(
					array( 'logo', 'image', 'लोगो', 'खाली राखे साइटको नाम आकर्षक अक्षरमा देखिन्छ।' ),
					array( 'logo_dark', 'image', 'डार्क मोडको लोगो', 'सेतो/उज्यालो लोगो।' ),
					array( 'logo_height', 'number', 'लोगोको उचाइ (px)', '', array( 'min' => 24, 'max' => 160 ) ),
					array( 'logo_text_sub', $onoff, 'लोगोमुनि ट्यागलाइन देखाउने' ),
				),
				'मिति र अंक' => array(
					array( 'date_mode', 'select', 'मिति', '', array( 'bs' => 'वि.सं. (१८ मंसिर २०८३)', 'ad' => 'ई.सं.', 'both' => 'दुवै' ) ),
					array( 'nepali_digits', $onoff, 'नेपाली अंक (१२३)' ),
					array( 'time_ago', $onoff, '२४ घण्टाभित्रका समाचारमा "२ घण्टा अगाडि"' ),
					array( 'reading_time', $onoff, 'पढ्न लाग्ने समय' ),
					array( 'views_count', $onoff, 'पढिएको संख्या गन्ने र देखाउने' ),
					array( 'excerpt_len', 'number', 'छोटो विवरणका शब्द', '', array( 'min' => 8, 'max' => 80 ) ),
				),
				'डार्क मोड' => array(
					array( 'dark_mode', 'select', 'डार्क मोड', '', array( 'toggle' => 'बटन + यन्त्रअनुसार आफैँ', 'manual' => 'बटन मात्र (सुरुमा उज्यालो)', 'dark' => 'सधैँ डार्क', 'off' => 'बन्द' ) ),
				),
			),
		),
		'design' => array(
			'title' => 'डिजाइन', 'icon' => 'art',
			'groups' => array(
				'तयारी डिजाइन' => array( array( 'preset', 'presets', '' ) ),
				'रंग' => array(
					array( 'c_brand', 'color', 'मुख्य (ब्रान्ड) रंग' ), array( 'c_accent', 'color', 'सहायक रंग' ),
					array( 'c_ink', 'color', 'अक्षर' ), array( 'c_paper', 'color', 'पृष्ठभूमि' ), array( 'c_card', 'color', 'कार्ड' ),
					array( 'c_muted', 'color', 'हल्का अक्षर' ), array( 'c_line', 'color', 'रेखा' ),
					array( 'c_head', 'color', 'हेडर पृष्ठभूमि' ), array( 'c_nav', 'color', 'मेनु बार' ), array( 'c_nav_text', 'color', 'मेनुको अक्षर' ),
					array( 'c_foot', 'color', 'फुटर' ), array( 'c_foot_text', 'color', 'फुटरको अक्षर' ),
					array( 'c_ai1', 'color', 'AI ग्रेडियन्ट १' ), array( 'c_ai2', 'color', 'AI ग्रेडियन्ट २' ),
				),
				'डार्क मोडका रंग' => array(
					array( 'd_paper', 'color', 'पृष्ठभूमि' ), array( 'd_card', 'color', 'कार्ड' ), array( 'd_ink', 'color', 'अक्षर' ),
					array( 'd_muted', 'color', 'हल्का अक्षर' ), array( 'd_line', 'color', 'रेखा' ),
				),
				'अक्षर (फन्ट)' => array(
					array( 'font_display', 'select', 'ठूला शीर्षक', '', $fonts ), array( 'font_head', 'select', 'कार्ड/खण्ड शीर्षक', '', $fonts ),
					array( 'font_body', 'select', 'मुख्य पाठ', '', $fonts ),
					array( 'fs_base', 'number', 'साइटको अक्षर (px)', '', array( 'min' => 14, 'max' => 22 ) ),
					array( 'fs_article', 'number', 'समाचारभित्रको अक्षर (px)', '', array( 'min' => 15, 'max' => 26 ) ),
					array( 'title_weight', 'select', 'शीर्षकको मोटाइ', '', array( '500' => 'मध्यम', '600' => 'अर्ध-बोल्ड', '700' => 'बोल्ड', '800' => 'धेरै बोल्ड' ) ),
				),
				'आकार र शैली' => array(
					array( 'wrap', 'number', 'साइटको चौडाइ (px)', '', array( 'min' => 960, 'max' => 1600 ) ),
					array( 'radius', 'number', 'कुनाको गोलाइ (px)', '', array( 'min' => 0, 'max' => 32 ) ),
					array( 'card_style', 'cards', 'कार्ड शैली', '', array( 'soft' => 'नरम', 'flat' => 'सादा', 'bordered' => 'किनारा', 'elevated' => 'छाया' ) ),
					array( 'ratio', 'select', 'फोटो अनुपात', '', array( '16/10' => '१६:१०', '16/9' => '१६:९', '3/2' => '३:२', '4/3' => '४:३', '1/1' => 'वर्ग' ) ),
					array( 'sec_style', 'cards', 'खण्ड शीर्षक शैली', '', array( 'bar' => 'बार', 'pill' => 'पिल', 'underline' => 'अन्डरलाइन', 'minimal' => 'मिनिमल', 'block' => 'ब्लक' ) ),
					array( 'motion', $onoff, 'एनिमेसन' ), array( 'img_zoom', $onoff, 'माउस लैजाँदा फोटो ठूलो' ),
				),
			),
		),
		'header' => array(
			'title' => 'हेडर', 'icon' => 'align-wide',
			'groups' => array(
				'लेआउट' => array( array( 'header_layout', 'cards', 'हेडर लेआउट', '', array( 'classic' => 'क्लासिक', 'center' => 'बीचमा लोगो', 'compact' => 'एक लाइन', 'bold' => 'बोल्ड डार्क' ) ) ),
				'माथिल्लो पट्टी' => array(
					array( 'topbar', $onoff, 'माथिल्लो पट्टी देखाउने' ), array( 'show_date', $onoff, 'आजको मिति र घडी' ),
					array( 'show_weather', $onoff, 'मौसम (Open-Meteo, कुञ्जी चाहिँदैन)' ),
					array( 'weather_city', 'text', 'मौसमको सहर' ), array( 'weather_lat', 'text', 'अक्षांश (latitude)' ), array( 'weather_lon', 'text', 'देशान्तर (longitude)' ),
					array( 'show_forex_top', $onoff, 'डलरको दर' ), array( 'show_social_top', $onoff, 'सामाजिक सञ्जाल आइकन' ),
				),
				'मेनु बार' => array(
					array( 'nav_style', 'select', 'मेनु शैली', '', array( 'dark' => 'गाढा', 'light' => 'उज्यालो', 'brand' => 'ब्रान्ड रंग', 'glass' => 'ग्लास (धमिलो पारदर्शी)' ) ),
					array( 'nav_sticky', $onoff, 'स्क्रोल गर्दा मेनु टाँसिने' ), array( 'mega_menu', $onoff, 'श्रेणीमा माउस लैजाँदा ताजा समाचार (मेगा मेनु)' ),
					array( 'live_btn', $onoff, 'LIVE बटन' ), array( 'live_label', 'text', 'LIVE बटनको शब्द' ), array( 'live_url', 'url', 'LIVE लिंक' ),
					array( 'cta_label', 'text', 'अर्को बटन (जस्तै: ई-पेपर)' ), array( 'cta_url', 'url', 'त्यो बटनको लिंक' ),
				),
				'हेडरका बटन' => array(
					array( 'show_search', $onoff, 'खोज (Ctrl+K)' ), array( 'show_bell', $onoff, 'नयाँ समाचारको घण्टी' ),
					array( 'show_ai_btn', $onoff, 'AI ब्रिफिङ बटन' ),
				),
				'ताजा पट्टी र ब्रेकिङ' => array(
					array( 'ticker', $onoff, 'ताजा समाचार पट्टी (ticker)' ), array( 'ticker_label', 'text', 'पट्टीको शब्द' ),
					array( 'ticker_source', 'select', 'कुन समाचार', '', array( 'latest' => 'ताजा', 'breaking' => 'ब्रेकिङ मात्र', 'cat' => 'एउटा श्रेणी' ) ),
					array( 'ticker_cat', 'category', 'श्रेणी (माथि "एउटा श्रेणी" छाने)' ),
					array( 'ticker_count', 'number', 'संख्या', '', array( 'min' => 3, 'max' => 30 ) ), array( 'ticker_speed', 'number', 'गति (सेकेन्ड, कम = छिटो)', '', array( 'min' => 10, 'max' => 200 ) ),
					array( 'trending_tags', $onoff, 'ट्रेन्डिङ ट्याग पट्टी' ), array( 'trending_label', 'text', 'ट्रेन्डिङ शब्द' ),
					array( 'breaking_banner', $onoff, 'गृहपृष्ठमा ठूलो ब्रेकिङ ब्यानर (ब्रेकिङ चिन्ह लगाएको समाचार)' ),
				),
			),
		),
		'mobile' => array('title'=>'मोबाइलको रूप','icon'=>'smartphone','groups'=>array('फोनमा देखिने रूप'=>array(
				array('mobile_layout','select','मोबाइल हेडर','फोनमा मेनु, लोगो र समाचारका कार्डको रूप छान्नुहोस्।',bdn_phone_styles()),
				array('bottom_bar',$onoff,'फोनमा तलको एप बार')))),
		'home' => array(
			'title' => 'गृहपृष्ठ', 'icon' => 'layout',
			'groups' => array(
				'खण्डहरू' => array( array( 'home_sections', 'sections', '' ) ),
				'विकल्प' => array( array( 'home_no_dupes', $onoff, 'एउटै समाचार दोहोरिन नदिने', 'माथिल्लो खण्डमा देखिएको समाचार तलका खण्डमा नआउने।' ) ),
			),
		),
		'single' => array(
			'title' => 'समाचार पेज', 'icon' => 'media-document',
			'groups' => array(
				'लेआउट' => array( array( 'single_layout', 'cards', 'पूर्वनिर्धारित लेआउट', 'हरेक समाचारमा छुट्टै लेआउट पनि छान्न मिल्छ।', array( 'classic' => 'क्लासिक', 'hero' => 'ठूलो फोटो', 'centered' => 'बीचमा (साइडबार बिना)', 'split' => 'दुई भाग' ) ) ),
				'भागहरू' => array(
					array( 's_breadcrumb', $onoff, 'ब्रेडक्रम्ब' ), array( 's_progress', $onoff, 'पढाइ प्रगति पट्टी' ),
					array( 's_share_top', $onoff, 'माथि सेयर बटन' ), array( 's_share_rail', $onoff, 'छेउमा टाँसिने सेयर (कम्प्युटर)' ),
					array( 's_font_tools', $onoff, 'अक्षर सानो/ठूलो' ), array( 's_listen', $onoff, 'समाचार सुन्नुहोस् (आवाज)' ),
					array( 's_bookmark', $onoff, 'पछि पढ्न सेभ' ), array( 's_dropcap', $onoff, 'पहिलो अक्षर ठूलो (drop cap)' ),
					array( 's_sidebar', $onoff, 'साइडबार' ), array( 's_reactions', $onoff, 'प्रतिक्रिया इमोजी' ),
					array( 's_tags', $onoff, 'ट्याग' ), array( 's_author_box', $onoff, 'लेखक बाकस' ), array( 's_prev_next', $onoff, 'अघिल्लो/अर्को' ),
					array( 's_related', $onoff, 'सम्बन्धित समाचार' ), array( 's_related_count', 'number', 'सम्बन्धितको संख्या', '', array( 'min' => 2, 'max' => 12 ) ),
					array( 's_more_cat', $onoff, 'सोही श्रेणीका थप' ), array( 's_comments', $onoff, 'प्रतिक्रिया (comments)' ),
					array( 'inline_ad_after', 'number', 'भित्री विज्ञापन कति अनुच्छेदपछि', '', array( 'min' => 1, 'max' => 20 ) ),
				),
			),
		),
		'archive' => array(
			'title' => 'श्रेणी पेज', 'icon' => 'category',
			'groups' => array(
				'लेआउट' => array(
					array( 'archive_layout', 'cards', 'श्रेणी/ट्याग/खोज पेज', '', array( 'magazine' => 'म्यागजिन', 'grid' => 'ग्रिड', 'list' => 'सूची' ) ),
					array( 'archive_cols', 'select', 'ग्रिडका स्तम्भ', '', array( '2' => '२', '3' => '३', '4' => '४' ) ),
					array( 'archive_sidebar', $onoff, 'साइडबार' ), array( 'archive_loadmore', $onoff, '"थप समाचार" बटन (पेज नफेरी)' ),
					array( 'archive_subcats', $onoff, 'उप-श्रेणीका चिप' ),
				),
			),
		),
		'footer' => array(
			'title' => 'फुटर र संस्था', 'icon' => 'editor-insertmore',
			'groups' => array(
				'फुटरको रूप' => array(array('footer_layout','select','लेआउट','',bdn_footer_styles())),
				'परिचय र सम्पर्क' => array(
					array( 'footer_about', 'textarea', 'छोटो परिचय' ), array( 'footer_address', 'text', 'ठेगाना' ),
					array( 'footer_phone', 'text', 'फोन' ), array( 'footer_email', 'email', 'इमेल (सम्पर्क फारम यहीँ आउँछ)' ),
				),
				'दर्ता र पदाधिकारी' => array(
					array( 'reg_no', 'text', 'सूचना तथा प्रसारण विभाग दर्ता नं.' ), array( 'press_no', 'text', 'प्रेस काउन्सिल सूचीकरण नं.' ),
					array( 'chairman', 'text', 'अध्यक्ष' ), array( 'md', 'text', 'प्रबन्ध निर्देशक' ),
					array( 'editor_in_chief', 'text', 'प्रधान सम्पादक' ), array( 'editor', 'text', 'सम्पादक' ),
				),
				'हाम्रो टिम (पेजमा [nova_team])' => array(
					array( 'team_members', 'textarea', 'एक लाइनमा एक जना', 'ढाँचा: नाम | पद | फोटो URL (नभए खाली) | छोटो परिचय', array( 'rows' => 8 ) ),
				),
				'अन्य' => array(
					array( 'footer_copy', 'text', 'कपिराइट', '{year} र {site} आफैँ बदलिन्छन्।' ), array( 'footer_credit', $onoff, 'डिजाइनरको नाम' ),
					array( 'footer_newsletter', $onoff, 'फुटरमा न्यूजलेटर' ),
					array( 'app_android', 'url', 'Android एप लिंक' ), array( 'app_ios', 'url', 'iPhone एप लिंक' ),
				),
			),
		),
		'social' => array(
			'title' => 'सामाजिक', 'icon' => 'share',
			'groups' => array(
				'तपाईंका पेज' => array(
					array( 's_facebook', 'url', 'Facebook' ), array( 's_x', 'url', 'X (Twitter)' ), array( 's_youtube', 'url', 'YouTube' ),
					array( 's_instagram', 'url', 'Instagram' ), array( 's_tiktok', 'url', 'TikTok' ), array( 's_linkedin', 'url', 'LinkedIn' ),
					array( 's_telegram', 'url', 'Telegram' ), array( 's_whatsapp', 'url', 'WhatsApp च्यानल' ),
				),
				'सेयर बटन' => array( array( 'share_list', 'text', 'सेयर बटन र क्रम', 'facebook, x, whatsapp, viber, telegram, linkedin, email, copy' ) ),
			),
		),
		'ads' => array(
			'title' => 'विज्ञापन', 'icon' => 'megaphone',
			'groups' => array_merge( array( 'सामान्य' => array( array( 'ad_label', 'text', 'विज्ञापनमाथिको शब्द', 'खाली राखे केही देखिँदैन।' ) ) ), $ads ),
		),
		'ai' => array(
			'title' => 'AI', 'icon' => 'superhero-alt',
			'groups' => array(
				'AI सेवा' => array(
					array( 'ai_provider', 'select', 'सेवा', '', array( 'openai' => 'OpenAI (ChatGPT)', 'anthropic' => 'Anthropic (Claude)', 'gemini' => 'Google Gemini', 'compatible' => 'OpenAI-जस्तै अरू (OpenRouter, Groq, DeepSeek, Ollama…)' ) ),
					array( 'ai_key', 'secret', 'API कुञ्जी', 'wp-config.php मा define(\'NOVA_AI_KEY\', \'...\'); राखे यहाँ राख्नु पर्दैन (बढी सुरक्षित)।' ),
					array( 'ai_model', 'text', 'मोडेल', 'खाली राखे: OpenAI gpt-4.1-mini · Claude claude-haiku-5-5 · Gemini gemini-2.5-flash। सेवाको ड्यासबोर्डमा नाम जाँच्नुहोस्।' ),
					array( 'ai_base', 'url', 'Base URL (OpenAI-जस्तै अरूका लागि)', 'जस्तै: https://openrouter.ai/api/v1 वा http://127.0.0.1:11434/v1' ),
					array( 'ai_temp', 'text', 'Temperature (०–१)' ), array( 'ai_max', 'number', 'जवाफको अधिकतम टोकन', '', array( 'min' => 200, 'max' => 4000 ) ),
					array( 'ai_test', 'aitest', '' ),
				),
				'पाठकका लागि AI' => array(
					array( 'ai_summary', $onoff, 'समाचारमा "मुख्य बुँदा" सारांश', 'AI नभए पनि स्वचालित सारांश देखिन्छ।' ),
					array( 'ai_summary_auto', $onoff, 'प्रकाशित हुँदा AI सारांश आफैँ बनाउने' ),
					array( 'ai_chat', $onoff, '"यो समाचारबारे सोध्नुहोस्" च्याट' ),
					array( 'ai_translate', $onoff, 'English मा पढ्ने (AI अनुवाद)' ),
					array( 'ai_brief', $onoff, 'गृहपृष्ठको AI ब्रिफिङ' ), array( 'ai_search', $onoff, 'खोज पेजमा AI जवाफ' ),
					array( 'ai_assistant', $onoff, 'AI समाचार सहायक पेज [nova_ai_chat]' ),
					array( 'ai_note', 'text', 'AI जवाफमुनिको सूचना' ),
				),
				'सम्पादकका लागि AI' => array( array( 'ai_editor', $onoff, 'पोस्ट लेख्दा AI सहायक', 'शीर्षक सुझाव, SEO, ट्याग, सारांश, सामाजिक पोस्ट, शुद्धाशुद्धि, अनुवाद, प्रेस विज्ञप्तिबाट समाचार।' ) ),
				'खर्च नियन्त्रण' => array(
					array( 'ai_rate_ip', 'number', 'एक पाठकले घण्टामा बढीमा प्रश्न', '', array( 'min' => 1, 'max' => 500 ) ),
					array( 'ai_daily_cap', 'number', 'पूरै साइटको दैनिक AI सीमा', '', array( 'min' => 10, 'max' => 100000 ) ),
					array( 'ai_usage', 'aiusage', '' ),
				),
			),
		),
		'data' => array(
			'title' => 'डाटा', 'icon' => 'chart-line',
			'groups' => array(
				'विनिमय दर (नेपाल राष्ट्र बैंक)' => array(
					array( 'forex', $onoff, 'विनिमय दर' ), array( 'forex_list', 'text', 'मुद्रा र क्रम', 'जस्तै: USD,EUR,GBP,INR' ),
				),
				'सुन-चाँदी (आफैँ भर्ने)' => array(
					array( 'gold_fine', 'text', 'छापावाल सुन' ), array( 'gold_tejabi', 'text', 'तेजाबी सुन' ), array( 'silver', 'text', 'चाँदी' ),
					array( 'gold_unit', 'text', 'एकाइ' ), array( 'gold_date', 'text', 'मिति', 'जस्तै: १८ मंसिर २०८३' ),
				),
				'मतदान (जनमत)' => array(
					array( 'poll_on', $onoff, 'मतदान खुला' ), array( 'poll_q', 'text', 'प्रश्न' ),
					array( 'poll_opts', 'textarea', 'विकल्प (एक लाइनमा एक)', 'प्रश्न वा विकल्प बदल्दा पुराना मत रिसेट हुन्छन्।' ),
				),
			),
		),
		'advanced' => array(
			'title' => 'उन्नत', 'icon' => 'admin-tools',
			'groups' => array(
				'SEO र गति' => array(
					array( 'seo_meta', $onoff, 'Open Graph, Twitter Card र NewsArticle schema', 'Yoast/Rank Math सक्रिय भए आफैँ बन्द हुन्छ।' ),
					array( 'news_sitemap', $onoff, 'Google News sitemap (/news-sitemap.xml)' ),
					array( 'disable_emoji', $onoff, 'WordPress इमोजी स्क्रिप्ट हटाउने' ),
					array( 'block_css', $onoff, 'ब्लक एडिटरको CSS लोड गर्ने' ),
				),
				'कोड' => array(
					array( 'custom_css', 'code', 'कस्टम CSS' ), array( 'head_code', 'code', '<head> भित्र (Analytics, AdSense)' ),
					array( 'body_code', 'code', '<body> सुरुमा' ), array( 'foot_code', 'code', 'फुटरमा' ),
				),
				'ब्याकअप' => array( array( 'backup', 'backup', '' ) ),
			),
		),
	);
}
