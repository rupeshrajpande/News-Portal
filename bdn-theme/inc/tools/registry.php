<?php
/**
 * टुल प्रणाली: सूची, On/Off, साझा सेटिङ फारम, लग
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * टुलहरू: key => array( नाम, विवरण, समूह, सुरुमा on?, पेज slug, shortcode )
 */
function bdn_tools() {
	return array(
		'dashboard'   => array( 'न्यूजरूम ड्यासबोर्ड', 'WordPress ड्यासबोर्ड खोल्दा आजका तथ्यांक, वृद्धि, प्रवृत्ति, न्यूजरूम र मिडिया एकै ठाउँमा।', 'admin', 1, 'bdn', '' ),
		'skin'        => array( 'एडमिन स्किन', 'गाढा साइडबार, साइट कार्ड, "नमस्ते" अभिवादन, Site tools र क्यास सफा बटन।', 'admin', 1, '', '' ),
		'roles'       => array( 'Role Access — भूमिका पहुँच', 'भूमिकाअनुसार wp-admin का मेनु लुकाउने र URL बाट पनि रोक्ने।', 'security', 0, 'bdn-roles', '' ),
		'design_lib'  => array( 'डिजाइन लाइब्रेरी', 'गृहपृष्ठका तयारी खण्ड-सेट एक क्लिकमा।', 'design', 1, 'bdn-library', '' ),
		'studio'      => array( 'Design Studio', 'साइट हेर्दै रंग, अक्षर र लेआउट तुरुन्त बदल्ने।', 'design', 1, 'bdn-studio', '' ),
		'feature_img' => array( 'Feature Image Setting', 'फिचर फोटो नभए समाचारभित्रको पहिलो फोटो आफैँ राख्ने, पूर्वनिर्धारित फोटो।', 'content', 1, 'bdn-featimg', '' ),
		'title_color' => array( 'Title Color', 'शीर्षकको रंग र हाइलाइट शब्द (दुई रंगको शीर्षक)।', 'content', 1, 'bdn-titlecolor', '' ),
		'slug'        => array( 'Nepali Slug', 'नेपाली शीर्षकको URL अंग्रेजी अक्षरमा; पुराना लिंक बल्क अपडेट।', 'content', 0, 'bdn-slug', '' ),
		'reactions'   => array( 'Reaction', 'प्रतिक्रिया इमोजी, शब्द र रिपोर्ट।', 'engage', 1, 'bdn-reactions', '[nova_reactions]' ),
		'comments'    => array( 'Comment Manager', 'प्रतिबन्धित शब्द, लिंक सीमा, पुराना समाचारमा बन्द, छिटो स्वीकृत/स्प्याम।', 'engage', 1, 'bdn-comments', '' ),
		'simple_comment' => array( 'Simple Comment', 'नाम र प्रतिक्रिया मात्र भएको सरल फारम, गणित प्रश्न (स्प्याम रोक्न)।', 'engage', 0, 'bdn-simplecomment', '' ),
		'payment'     => array( 'Payment Notice', 'नवीकरण/भुक्तानी मिति नजिकिँदा ड्यासबोर्डमा सूचना।', 'admin', 0, 'bdn-payment', '' ),
		'login'       => array( 'Login Security + Login Lockouts', 'गलत पासवर्डमा IP रोक्ने, XML-RPC बन्द, प्रयोगकर्ता नाम लुकाउने, लगइन अवधि।', 'security', 1, 'bdn-login', '' ),
		'seclog'      => array( 'सुरक्षा लग', 'लगइन, असफल प्रयास, रोकिएका IP र भूमिका परिवर्तनको अभिलेख।', 'security', 1, 'bdn-seclog', '' ),
		'seccheck'    => array( 'सुरक्षा जाँच', 'WordPress, PHP, SSL, डिबग, फाइल सम्पादन, admin नाम लगायत जाँच।', 'security', 1, 'bdn-seccheck', '' ),
		'activity'    => array( 'गतिविधि लग', 'समाचार प्रकाशन, मेटाउने, मिडिया, प्लगइन र सेटिङ परिवर्तनको अभिलेख।', 'security', 1, 'bdn-activity', '' ),
		'control'     => array( 'Control Center', 'साइटको तयारी, गति सेटिङ, तयारी पेज र क्यास सफा।', 'admin', 1, 'bdn-control', '' ),
		'social'      => array( 'स्वतः शेयर / Auto Social', 'प्रकाशित हुँदा Facebook Page र Telegram मा आफैँ पोस्ट।', 'marketing', 0, 'bdn-social', '' ),
		'daily'       => array( 'दैनिक पोस्ट', 'हरेक दिन विनिमय दर र राशिफलको समाचार आफैँ प्रकाशित।', 'marketing', 0, 'bdn-daily', '' ),
		'watermark'   => array( 'शेयर वाटरमार्क', 'Facebook/WhatsApp मा सेयर हुने फोटोमा लोगो र ब्रान्ड पट्टी।', 'marketing', 0, 'bdn-watermark', '' ),
		'breaking'    => array( 'Breaking News', 'ब्रेकिङ समाचारको सूची, क्रम, म्याद र छिटो बन्द।', 'content', 1, 'bdn-breaking', '' ),
		'live'        => array( 'Live Updates', 'मिनेट-मिनेट अपडेट; पाठकको पेजमा नयाँ अपडेट आफैँ आउने।', 'content', 1, 'bdn-live', '' ),
		'stories'     => array( 'Stories & Reels', 'फोटो स्टोरी (पूरा स्क्रिन) र ठाडो भिडियो रिल्स।', 'content', 1, 'edit.php?post_type=bdn_story', '[bdn_stories]' ),
		'team'        => array( 'Team Members', 'हाम्रो टिम: फोटो, पद, समूह र क्रमसहित।', 'content', 1, 'edit.php?post_type=bdn_team', '[nova_team]' ),
		'broadcast'   => array( 'ब्रोडकास्ट (Live TV / Radio)', 'लाइभ टिभी र रेडियो, तैरने रेडियो बटन।', 'content', 0, 'edit.php?post_type=bdn_broadcast', '[bdn_broadcast]' ),
		'epaper'      => array( 'ई-पेपर (Flip Book)', 'पाना पल्टाउने ई-पेपर र PDF अंक।', 'content', 0, 'edit.php?post_type=bdn_epaper', '[bdn_epaper]' ),
		'patro'       => array( 'Nepali Calendar — नेपाली पात्रो', 'वि.सं. महिनाको पात्रो, बिदा र पर्व।', 'content', 1, 'bdn-patro', '[bdn_patro]' ),
		'videos'      => array( 'News Video', 'भिडियो ग्यालरी र पप-अप प्लेयर।', 'content', 1, 'bdn-videos', '[bdn_videos]' ),
		'polls'       => array( 'BDN Polls — मतदान', 'धेरै मतदान, म्याद, नतिजा प्रतिशत बारमा।', 'engage', 1, 'edit.php?post_type=bdn_poll', '[bdn_poll]' ),
		'horoscope'   => array( 'राशिफल (Nepali Horoscopes)', 'दैनिक, साप्ताहिक, मासिक र वार्षिक राशिफल; AI मस्यौदा।', 'content', 1, 'nova-rashifal', '[nova_rashifal]' ),
		'ads'         => array( 'Advertisements', 'विज्ञापन क्याम्पेन: स्थान, सुरु/अन्त्य मिति, क्लिक र देखिएको रिपोर्ट।', 'marketing', 1, 'edit.php?post_type=bdn_ad', '' ),
		'poster'      => array( 'BDN पोस्टर स्टुडियो', 'समाचारबाट ४ डिजाइन × ४ आकारको PNG पोस्टर।', 'marketing', 1, 'bdn-poster', '' ),
		'sync'        => array( 'Auto Post Sync', 'आफ्नै अर्को WordPress साइटबाट समाचार आफैँ ल्याउने।', 'marketing', 0, 'bdn-sync', '' ),
		'reader'      => array( 'News Reader', 'समाचार सुन्ने प्लेयर, गति र स्थान।', 'engage', 1, 'bdn-reader', '' ),
		'seo'         => array( 'BDN SEO', 'शीर्षक ढाँचा, Google/Bing प्रमाणीकरण, noindex, रिडाइरेक्ट।', 'marketing', 1, 'bdn-seo', '' ),
		'pwa'         => array( 'Ultra PWA', 'मोबाइल एपजस्तै इन्स्टल, अफलाइन पेज।', 'marketing', 0, 'bdn-pwa', '' ),
		'setup'       => array( 'सेटअप विजार्ड', 'चरणबद्ध सेटअप विजार्ड।', 'admin', 1, 'bdn-setup', '' ),
		'cache'       => array( 'पेज क्यास / Speed', 'पाठकलाई तयारी पेज तुरुन्त; पहिले देखाउने, पछि ताजा पार्ने। प्रकाशन हुँदा आफैँ सफा।', 'admin', 1, 'bdn-hub&tab=speed', '' ),
		'push'        => array( 'Push सूचना', 'ब्राउजर/फोनमा "Allow" गर्ने पाठकलाई नयाँ समाचारको सूचना (तेस्रो सेवा नचाहिने)।', 'marketing', 0, 'bdn-push', '' ),
		'assign'      => array( 'Reporters र Assignments', 'संवाददातालाई समाचार जिम्मा, म्याद र स्थिति।', 'content', 1, 'bdn-assign', '' ),
		'chat'        => array( 'टिम च्याट', 'न्यूजरूम भित्रको च्याट र Chat Monitor।', 'content', 1, 'bdn-chat', '' ),
		'loginhist'   => array( 'Login History', 'को कहिले कुन IP/उपकरणबाट लगइन भयो।', 'security', 1, 'bdn-loginhist', '' ),
		'audit'       => array( 'Site Audit', 'फोटो, विवरण, श्रेणी नभएका र छोटा समाचार, ठूला फोटो खोज्ने।', 'marketing', 1, 'bdn-audit', '' ),
		'links'       => array( 'Internal Links', 'समाचार लेख्दा मिल्दा पुराना समाचारको लिंक सुझाव र स्वतः लिंक।', 'marketing', 1, 'bdn-links', '' ),
		'aivis'       => array( 'AI Visibility', 'llms.txt, AI bot (GPTBot, ClaudeBot…) अनुमति र AI खोजमा देखिने तयारी।', 'marketing', 1, 'bdn-aivis', '' ),
		'notfound'    => array( '404 र Redirects', 'नभेटिएका लिंकको सूची र एक क्लिकमा रिडाइरेक्ट।', 'marketing', 1, 'bdn-redirects', '' ),
		'panchang'    => array( 'पञ्चाङ्ग', 'तिथि, नक्षत्र, योग, करण, सूर्योदय-सूर्यास्त र राहुकाल आफैँ गणना (काठमाडौं)।', 'content', 1, 'bdn-panchang', '[bdn_panchang]' ),
		'kundali'     => array( 'कुण्डली मिलान', 'केटा-केटीको जन्म मिति वा नक्षत्रबाट अष्टकूट (३६ गुण) मिलान।', 'engage', 1, 'bdn-kundali', '[bdn_kundali]' ),
		'music'       => array( 'Music Library', 'गीत, पोडकास्ट र लाइभ रेडियोको प्लेलिस्ट; तल तैरने प्लेयर।', 'content', 0, 'edit.php?post_type=bdn_music', '[bdn_music]' ),
		'voice'       => array( 'Voice Studio', 'समाचारको आवाज: आफैँ रेकर्ड, अपलोड वा AI बाट; पाठकले प्लेयरमा सुन्ने।', 'content', 1, 'bdn-voice', '' ),
		'twofa'       => array( 'दुई-चरण लगइन (2FA)', 'पासवर्डपछि Authenticator एप (Google Authenticator, Authy, Microsoft) को ६ अंकको कोड; ब्याकअप कोड; भूमिकाअनुसार अनिवार्य।', 'security', 1, 'bdn-twofa', '' ),
		'passkeys'    => array( '🔐 पासकी / Passkeys', 'फिंगरप्रिन्ट, अनुहार वा PIN (Windows Hello, Touch ID / Face ID, Android, फोनको QR) बाट पासवर्डबिना लगइन; लगइन पेजमा बटन र autofill; थप्दा/हटाउँदा इमेल।', 'security', 1, 'bdn-passkeys', '' ),
		'hidelogin'   => array( 'लगइन पेज लुकाउने', 'wp-login.php र wp-admin बन्द गरी आफ्नै गोप्य ठेगाना (जस्तै /best-login/) बाट मात्र लगइन।', 'security', 0, 'bdn-hidelogin', '' ),
		'editorlock'  => array( 'Theme/plugin editor lock', 'wp-admin बाट फाइल सम्पादन रोक्ने; चाहे प्लगइन/थिम इन्स्टल र मेटाउन पनि रोक्ने।', 'security', 1, 'bdn-editorlock', '' ),
		'protect'     => array( 'ड्यासबोर्ड सुरक्षा', 'ड्यासबोर्डमा प्रयोगकर्ता नाम-समयको वाटरमार्क र Screenshot / Print प्रयासको लग (Protection log)।', 'security', 1, 'bdn-protect', '' ),
		'writers'     => array( 'लेखक / Writers', 'लेखक प्रोफाइल (फोटो, कभर, परिचय, सामाजिक, ✔ प्रमाणित), सह-लेखक, समाचारमा लेखक बक्स, लेखक पेज र लेखक सूची।', 'content', 1, 'bdn-writers', '[bdn_writers]' ),
		'paywall'     => array( 'प्रिमियम समाचार / Paywall', 'प्रिमियम चिन्ह लागेका समाचारमा सुरुका केही अनुच्छेद मात्र निःशुल्क; सदस्यता योजना, सदस्य मिति, विज्ञापनरहित सदस्य, 👑 ब्याज, Google paywall markup।', 'content', 0, 'bdn-paywall', '[bdn_plans]' ),
		'workflow'    => array( 'सम्पादकीय कार्यप्रवाह', 'रिपोर्टर र सम्पादकबीच नोट, "फिर्ता पठाउने", "स्वीकृत" चिन्ह र प्रकाशनअघि जाँचसूची (शीर्षक, फोटो, श्रेणी, उपशीर्षक, स्रोत, लम्बाइ, SEO)।', 'content', 1, 'bdn-workflow', '' ),
		'voicetype'   => array( '🎤 बोलेर लेख्ने / Voice typing', 'समाचार लेख्दा माइक थिचेर नेपाली, अंग्रेजी वा हिन्दीमा बोल्दा अक्षर आफैँ लेखिने; "पूर्णविराम", "नयाँ अनुच्छेद" जस्ता आदेश।', 'content', 1, 'bdn-voicetype', '' ),
		'datearchive' => array( 'मितिअनुसार समाचार', 'वि.सं. मिति छानेर त्यो दिनका समाचार हेर्ने पेज र पात्रो (/samachar/२०८३/०८/१९/)।', 'content', 1, 'bdn-datearchive', '[bdn_date_archive]' ),
		'catimg'      => array( 'श्रेणी फोटो र मेनु फोटो', 'हरेक श्रेणीको फोटो/आइकन र मेनुका आइटममा फोटो वा इमोजी आइकन।', 'design', 1, 'bdn-catimg', '' ),
		'uploadwm'    => array( 'अपलोडमा वाटरमार्क', 'नयाँ अपलोड हुने फोटोमा लोगो आफैँ राख्ने (स्थान, आकार, पारदर्शिता)।', 'content', 0, 'bdn-uploadwm', '' ),
		'translate'   => array( 'भाषा अनुवाद / Translate', 'पाठकले नेपाली / English / हिन्दी छानेर साइट पढ्न सक्ने बटन।', 'engage', 0, 'bdn-translate', '' ),
		'readerchat'  => array( 'पाठक च्याट', 'पाठकले साइटबाटै न्यूजरूमसँग कुरा गर्ने लाइभ च्याट; जवाफ ड्यासबोर्डबाट।', 'engage', 0, 'bdn-readerchat', '' ),
		'chatbot'     => array( 'AI च्याटबोट', 'पाठकका प्रश्नको जवाफ साइटकै समाचारबाट दिने तैरने च्याटबोट (AI कुञ्जी नभए पनि खोजमा आधारित)।', 'engage', 0, 'bdn-chatbot', '' ),
		'newsletter'  => array( 'दैनिक समाचार इमेल / Newsletter', 'पाठक दर्ता (इमेल पुष्टिसहित); हरेक दिन तोकिएको समयमा दिनभरका समाचार एउटै इमेलमा।', 'engage', 0, 'bdn-newsletter', '[bdn_newsletter]' ),
	);
}

/** लाइसेन्सअनुसार टुल चल्छ? (BDN_LICENSE_DEV ले सबै खोल्छ) */
function bdn_tool_licensed( $k ) {
	return ! function_exists( 'bdn_license_allows' ) || bdn_license_allows( $k );
}

function bdn_tool_groups() {
	return array( 'admin' => 'प्रशासन', 'design' => 'डिजाइन', 'content' => 'सामग्री', 'engage' => 'पाठक सहभागिता', 'marketing' => 'मार्केटिङ र SEO', 'security' => 'सुरक्षा' );
}

/** टुल खुला छ? */
function bdn_tool_on( $k ) {
	static $o = null;
	if ( 'flush' === $k ) { $o = null; return false; }
	if ( null === $o ) { $o = get_option( 'bdn_tools', array() ); $o = is_array( $o ) ? $o : array(); }
	if ( ! bdn_tool_licensed( $k ) ) { return false; }
	if ( isset( $o[ $k ] ) ) { return (bool) $o[ $k ]; }
	$t = bdn_tools();
	return ! empty( $t[ $k ][3] );
}

/** थिम सेटअप हबका पूर्वनिर्धारित सेटिङ */
function bdn_hub_defaults() {
	return array(
		'gnews_name' => '', 'gnews_lang' => 'ne', 'classic_editor' => 0, 'skip_block_css' => 0, 'views_staff' => 1, 'views_dedupe' => 30,
		'notice_text' => '{site}मा प्रकाशित सामग्रीबारे प्रतिक्रिया, सल्लाह, सुझाव वा कुनै सामग्री भए {email} मा पठाउनु होला।', 'notice_email' => '',
		'readalso_count' => '1', 'mobile_ppp' => 0, 'indexnow' => 1, 'share_more' => 1, 'share_count' => 1, 'wa_number' => '', 'fb_app_id' => '', 'fb_app_secret' => '',
		'push_title' => 'Get Breaking News Alerts From {site}', 'push_text' => 'ताजा र ब्रेकिङ समाचारको सूचना तुरुन्तै पाउन Allow थिच्नुहोस्।', 'push_delay' => 8, 'push_again' => 7, 'push_auto' => 'all',
		'cache_on' => 1, 'cache_ttl' => 10, 'cache_mobile' => 0, 'cache_exclude' => '',
		'assign_notify' => 1, 'chat_poll' => 8, 'links_auto' => 0, 'links_max' => 3, 'aivis_llms' => 1, 'aivis_block' => '', 'notfound_log' => 1,
	);
}

/** टुलका पूर्वनिर्धारित सेटिङ (nova_opts भित्र) */
function bdn_tool_defaults() {
	return bdn_hub_defaults() + array(
		'dash_redirect' => 1, 'dash_watermark' => 1, 'webmail_url' => '', 'dash_digits' => 1,
		'role_hide' => '', 'skin_label' => 1, 'skin_wpgroup' => 1, 'skin_brand' => 1, 'skin_login' => 1,
		'pay_cycle' => 'year', 'pay_remind' => '30,15,7,3,1,0,-3', 'pay_tpl' => '', 'pay_ch_email' => 1, 'pay_ch_sms' => 0, 'pay_ch_wa' => 0,
		'n_sms' => 'off', 'n_wa' => 'link', 'n_wa_lang' => 'en', 'n_wa_ver' => 'v23.0',
		'voice_base' => '', 'voice_model' => 'gpt-4o-mini-tts', 'voice_name' => 'alloy', 'voice_auto' => 0, 'voice_label' => 'समाचार सुन्नुहोस्', 'voice_instr' => 'नेपाली समाचार वाचकजस्तै स्पष्ट, शान्त र मध्यम गतिमा पढ्नुहोस्।',
		'fi_auto' => 1, 'fi_default' => '',
		'tc_on' => 1,
		'slug_on' => 1,
		'react_labels' => "😊|खुसी\n😍|मन पर्‍यो\n😮|अचम्म\n😢|दुःखी\n😠|आक्रोशित",
		'cm_banned' => '', 'cm_hold' => '', 'cm_links' => 2, 'cm_min' => 3, 'cm_max' => 2000, 'cm_close_days' => 0,
		'sc_on' => 1, 'sc_math' => 1,
		'pay_on' => 0, 'pay_due' => '', 'pay_amount' => '', 'pay_msg' => 'होस्टिङ र मर्मत सेवा नवीकरण', 'pay_details' => '', 'pay_days' => 15,
		'login_max' => 5, 'login_lock' => 20, 'login_xmlrpc' => 1, 'login_users' => 1, 'login_hours' => 0, 'login_block' => '', 'login_msg' => 1,
		'soc_fb_page' => '', 'soc_fb_token' => '', 'soc_tg_token' => '', 'soc_tg_chat' => '', 'soc_tpl' => "{title}\n\n{excerpt}\n\n{url}", 'soc_breaking' => 0,
		'daily_fx' => 1, 'daily_rashi' => 1, 'daily_time' => '07:00', 'daily_cat' => '',
		'wm_logo' => '', 'wm_band' => 1, 'wm_pos' => 'br',
		'speed_embeds' => 0, 'speed_heartbeat' => 1, 'speed_query' => 0, 'speed_dashicons' => 1, 'speed_jqmigrate' => 1,
		'brk_hours' => 24, 'brk_text' => '',
		'live_poll' => 30,
		'patro_holidays' => bdn_default_holidays(),
		'reader_rate' => 95, 'reader_bar' => 1,
		'seo_sep' => '|', 'seo_home_title' => '', 'seo_google' => '', 'seo_bing' => '', 'seo_noindex_tags' => 1, 'seo_noindex_search' => 1, 'seo_og_image' => '', 'seo_fb_app' => '', 'seo_x' => '', 'seo_redirects' => '',
		'pwa_name' => '', 'pwa_short' => '', 'pwa_icon' => '', 'pwa_banner' => 1,
		'tf_force' => '', 'tf_remember' => 30, 'pk_button' => 1, 'pk_autofill' => 1, 'pk_email' => 1,
		'hl_slug' => '', 'hl_block' => '404', 'appw_mode' => 'admins', 'login_captcha' => 'off', 'ts_site' => '', 'ts_secret' => '',
		'el_edit' => 1, 'el_install' => 0, 'el_users' => '', 'pr_log' => 1, 'pr_blur' => 0, 'act_newdev' => 1, 'act_newdev_mail' => 0,
		'wr_box' => 1, 'wr_verified' => '', 'wr_coauth' => 1, 'wr_pages' => 1,
		'pw_free' => 3, 'pw_plans' => "मासिक | रु. १५० | 30\nवार्षिक | रु. १,२०० | 365", 'pw_msg' => 'यो प्रिमियम समाचार हो। पूरा पढ्न सदस्यता लिनुहोस्।', 'pw_noads' => 1, 'pw_contact' => '', 'pw_pay' => '',
		'wf_check' => 1, 'wf_block' => 0, 'wf_minwords' => 150, 'wf_need_sub' => 1, 'wf_need_src' => 0,
		'vt_lang' => 'ne-NP', 'vt_live' => 1,
		'da_slug' => 'samachar', 'ci_size' => 'icon', 'mi_on' => 1,
		'uw_logo' => '', 'uw_pos' => 'br', 'uw_size' => 18, 'uw_opacity' => 85, 'uw_min' => 500,
		'tr_langs' => 'ne,en,hi', 'tr_pos' => 'header',
		'rc_title' => 'हामीसँग कुरा गर्नुहोस्', 'rc_hello' => 'नमस्ते! समाचार, सूचना वा विज्ञापनबारे केही सोध्नुहोस्।', 'rc_email' => 1,
		'cb_title' => 'समाचार सहायक', 'cb_hello' => 'नमस्ते! आजका समाचारबारे केही सोध्नुहोस्।', 'cb_pos' => 'right',
		'nl_time' => '06:00', 'nl_count' => 10, 'nl_subject' => '{site}: आजका मुख्य समाचार — {date}', 'nl_from' => '', 'nl_confirm' => 1,
		'sync_sources' => '', 'sync_status' => 'draft', 'sync_cat' => '', 'sync_hours' => 1, 'sync_images' => 1,
	);
}


/* ---------- मेनु समूह ---------- */

/** समूह => (मेनु slug, नाम, आइकन, स्थान) */
function bdn_menu_groups() {
	return array(
		'admin'     => array( 'bdn', 'BDN Theme', '', '2.1' ),
		'design'    => array( 'bdn-design', 'डिजाइन', 'dashicons-art', '2.2' ),
		'content'   => array( 'bdn-newsroom', 'न्यूजरूम टुल्स', 'dashicons-megaphone', '5.3' ),
		'engage'    => array( 'bdn-engage', 'पाठक सहभागिता', 'dashicons-format-chat', '25.3' ),
		'marketing' => array( 'bdn-marketing', 'मार्केटिङ र SEO', 'dashicons-chart-line', '80.3' ),
		'security'  => array( 'bdn-security', 'सुरक्षा', 'dashicons-shield', '80.4' ),
	);
}

/** टुलको मेनु कुन समूहमा */
function bdn_parent( $tool ) {
	$g = bdn_tools()[ $tool ][2] ?? 'admin';
	return bdn_menu_groups()[ $g ][0] ?? 'bdn';
}

add_action( 'admin_menu', function () {
	$caps = array( 'design' => 'manage_options', 'content' => 'edit_posts', 'engage' => 'moderate_comments', 'marketing' => 'manage_options', 'security' => 'manage_options' );
	foreach ( bdn_menu_groups() as $g => $m ) {
		if ( 'admin' === $g ) { continue; }
		$any = 'design' === $g; // डिजाइन मेनु सधैँ
		foreach ( bdn_tools() as $k => $t ) { if ( $t[2] === $g && bdn_tool_on( $k ) ) { $any = true; break; } }
		if ( ! $any ) { continue; }
		$cb = function () use ( $g ) { bdn_group_page( $g ); };
		add_menu_page( $m[1], $m[1], $caps[ $g ], $m[0], $cb, $m[2], $m[3] );
		add_submenu_page( $m[0], $m[1], 'सबै ' . ( 'design' === $g ? 'डिजाइन' : 'टुल्स' ), $caps[ $g ], $m[0], $cb );
	}
}, 9 );

/** समूहको अवलोकन पेज */
function bdn_group_page( $g ) {
	$m = bdn_menu_groups()[ $g ];
	bdn_page_open( $m[1], bdn_tool_groups()[ $g ] . ' समूहका टुल्स', '🧩' );
	if ( 'design' === $g ) {
		echo '<div class="nova-group"><h3>थिम डिजाइन</h3><div class="bdn-tools">';
		foreach ( array( array( '🏠', 'Homepage', 'गृहपृष्ठका खण्ड मिलाउने', 'admin.php?page=nova#home' ), array( '🔝', 'Header', 'लोगो, मेनु, टिकर', 'admin.php?page=nova#header' ), array( '⬇️', 'Footer', 'फुटर स्तम्भ, सम्पर्क, कपीराइट', 'admin.php?page=nova#footer' ), array( '🎨', 'रंग र अक्षर', 'प्रिसेट, रंग, फन्ट', 'admin.php?page=nova#design' ) ) as $d ) {
			echo '<a class="bdn-toolc is-on bdn-toolc--link" href="' . esc_url( admin_url( $d[3] ) ) . '"><div class="bdn-toolc__h"><b>' . esc_html( $d[0] . ' ' . $d[1] ) . '</b></div><p>' . esc_html( $d[2] ) . '</p></a>';
		}
		echo '</div></div>';
	}
	echo '<div class="nova-group"><h3>टुल्स</h3><div class="bdn-tools">';
	foreach ( bdn_tools() as $k => $t ) {
		if ( $t[2] !== $g ) { continue; }
		$on   = bdn_tool_on( $k );
		$link = bdn_tool_link( $k );
		echo '<div class="bdn-toolc' . ( $on ? ' is-on' : '' ) . '"><div class="bdn-toolc__h"><b>' . esc_html( $t[0] ) . '</b><span class="bdn-status' . ( $on ? '' : ' bdn-status--draft' ) . '">' . ( $on ? 'खुला' : 'बन्द' ) . '</span></div><p>' . esc_html( $t[1] ) . '</p><div class="bdn-toolc__f">';
		if ( $t[5] ) { echo '<button type="button" class="nova-code" data-copy="' . esc_attr( $t[5] ) . '"><code>' . esc_html( $t[5] ) . '</code></button>'; }
		if ( $on && $link ) { echo '<a class="button button-small" href="' . esc_url( $link ) . '">खोल्नुहोस् →</a>'; }
		if ( ! $on && current_user_can( 'manage_options' ) ) { echo '<a class="button button-small" href="' . esc_url( admin_url( 'admin.php?page=bdn-tools' ) ) . '">खोल्न जानुहोस्</a>'; }
		echo '</div></div>';
	}
	echo '</div></div>';
	bdn_page_close();
}

/** टुलको सबमेनु दर्ता (समूहअनुसार) */
function bdn_add_page( $tool, $title, $cap, $slug, $cb, $menu = '' ) {
	if ( ! bdn_tool_on( $tool ) ) { return; }
	add_submenu_page( bdn_parent( $tool ), $title, $menu ? $menu : $title, $cap, $slug, $cb );
}

/* ---------- साझा: एडमिन पेजको भाग ---------- */

/* bdn_page_open(), bdn_page_close() — inc/ui/ui.php मा */

/** टुलका सेटिङ फिल्ड दर्ता */
function bdn_fields( $tool, $groups = null ) {
	static $reg = array();
	if ( null !== $groups ) { $reg[ $tool ] = $groups; }
	return $reg[ $tool ] ?? array();
}

/* bdn_settings_form() — inc/ui/ui.php मा */

add_action( 'admin_post_bdn_save', function () {
	$tool = sanitize_key( wp_unslash( $_POST['tool'] ?? '' ) ); // phpcs:ignore
	check_admin_referer( 'bdn_save_' . $tool );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$in  = isset( $_POST['nova_opts'] ) && is_array( $_POST['nova_opts'] ) ? wp_unslash( $_POST['nova_opts'] ) : array(); // phpcs:ignore
	$out = array();
	foreach ( bdn_fields( $tool ) as $fields ) {
		foreach ( $fields as $f ) {
			$v = nova_sanitize_field( $f, $in );
			if ( null !== $v ) { $out[ $f[0] ] = $v; }
		}
	}
	nova_update_opts( $out );
	do_action( 'bdn_saved_' . $tool, $out );
	bdn_log( 'activity', 'सेटिङ बदलियो: ' . ( bdn_tools()[ $tool ][0] ?? $tool ) );
	wp_safe_redirect( add_query_arg( 'bdn_msg', rawurlencode( 'सुरक्षित भयो।' ), wp_get_referer() ? wp_get_referer() : admin_url() ) );
	exit;
} );

/* ---------- लग (सुरक्षा र गतिविधि) ---------- */

function bdn_log( $type, $msg, $extra = '', $kind = '', $user = null ) {
	if ( 'security' === $type && ! bdn_tool_on( 'seclog' ) ) { return; }
	if ( 'activity' === $type && ! bdn_tool_on( 'activity' ) ) { return; }
	$key  = 'bdn_log_' . ( 'security' === $type ? 'security' : 'activity' );
	$log  = get_option( $key, array() );
	$log  = is_array( $log ) ? $log : array();
	$user = $user instanceof WP_User ? $user : wp_get_current_user();
	$msg  = mb_substr( wp_strip_all_tags( (string) $msg ), 0, 220 );
	if ( ! $kind ) { $kind = bdn_log_kind( $type, $msg ); }
	array_unshift( $log, array(
		't'  => time(),
		'u'  => $user && $user->ID ? $user->user_login : '',
		'n'  => $user && $user->ID ? $user->display_name : '',
		'ip' => function_exists( 'bdn_raw_ip' ) ? bdn_raw_ip() : '',
		'k'  => $kind,
		'm'  => $msg,
		'x'  => mb_substr( wp_strip_all_tags( (string) $extra ), 0, 160 ),
	) );
	update_option( $key, array_slice( $log, 0, 1000 ), false );
}

/** घटनाको किसिम */
function bdn_log_kind( $type, $m ) {
	$map = array(
		'newdev' => 'नयाँ device', 'login' => 'सफल लगइन|पासकीबाट लगइन|ब्याकअप कोड', 'fail' => 'असफल', 'lock' => 'रोकियो|Lockout|रोक हटाइयो',
		'setting' => 'सेटिङ|Settings|Control Center|Design Studio|टुल्स|Role Access', 'content' => 'समाचार|पेज|ब्रेकिङ|ट्र्यास|मेटियो',
		'media' => 'मिडिया', 'plugin' => 'प्लगइन|थिम बदलियो', 'user' => 'प्रयोगकर्ता|भूमिका|पासकी|दुई-चरण',
	);
	foreach ( $map as $k => $re ) { if ( preg_match( '/' . $re . '/u', $m ) ) { return $k; } }
	return 'security' === $type ? 'security' : 'other';
}

function bdn_log_kinds() {
	return array( 'login' => 'लगइन / Signed in', 'newdev' => 'नयाँ device / New device', 'fail' => 'असफल प्रयास / Failed', 'lock' => 'रोक / Lockout', 'setting' => 'सेटिङ / Setting', 'content' => 'सामग्री / Content', 'media' => 'मिडिया / Media', 'plugin' => 'प्लगइन-थिम / Plugins', 'user' => 'प्रयोगकर्ता / Users', 'security' => 'सुरक्षा / Security', 'other' => 'अन्य / Other' );
}

/** लग तालिका ($type: security, activity वा both) */
function bdn_log_table( $type, $filter = '' ) {
	$types = 'both' === $type ? array( 'security', 'activity' ) : array( $type );
	$log   = array();
	foreach ( $types as $t ) { $l = get_option( 'bdn_log_' . $t, array() ); $log = array_merge( $log, is_array( $l ) ? $l : array() ); }
	usort( $log, function ( $a, $b ) { return $b['t'] <=> $a['t']; } );
	$kind  = sanitize_key( wp_unslash( $_GET['k'] ?? '' ) ); // phpcs:ignore
	$kinds = bdn_log_kinds();
	if ( $kind ) { $log = array_values( array_filter( $log, function ( $r ) use ( $kind, $types ) { return ( $r['k'] ?? bdn_log_kind( $types[0], $r['m'] ) ) === $kind; } ) ); }
	if ( $filter ) { $log = array_values( array_filter( $log, function ( $r ) use ( $filter ) { return false !== mb_stripos( $r['m'] . ' ' . $r['u'] . ' ' . ( $r['n'] ?? '' ) . ' ' . $r['x'] . ' ' . $r['ip'], $filter ); } ) ); }
	$page = sanitize_key( $_GET['page'] ?? '' ); // phpcs:ignore
	echo '<section class="bu-card"><div class="bu-card__h"><span class="bu-card__i">📜</span><div><h2>' . esc_html( bdn_n( count( $log ) ) ) . ' घटना</h2><p>पछिल्ला १००० वटा राखिन्छन्।</p></div><form method="get" class="bu-card__x"><input type="hidden" name="page" value="' . esc_attr( $page ) . '"><select name="k"><option value="">सबै / All</option>';
	foreach ( $kinds as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $kind, $k, false ) . '>' . esc_html( $l ) . '</option>'; }
	echo '</select><input type="search" name="q" value="' . esc_attr( $filter ) . '" placeholder="खोज्नुहोस्…"><button class="button">छान्नुहोस् / Filter</button></form></div><div class="bdn-tablewrap"><table class="widefat bdn-table"><thead><tr><th>कहिले / When</th><th>को / Who</th><th>के / What</th><th>विवरण / Detail</th><th>IP</th></tr></thead><tbody>';
	if ( ! $log ) { echo '<tr><td colspan="5">अहिलेसम्म कुनै अभिलेख छैन।</td></tr>'; }
	$cls = array( 'login' => 'is-acc', 'newdev' => 'is-warn', 'fail' => 'is-bad', 'lock' => 'is-bad', 'setting' => '', 'user' => 'is-acc' );
	foreach ( array_slice( $log, 0, 400 ) as $r ) {
		$k = $r['k'] ?? bdn_log_kind( $types[0], $r['m'] );
		echo '<tr><td style="white-space:nowrap">' . esc_html( wp_date( 'Y-m-d', $r['t'] ) ) . '<br><small>' . esc_html( wp_date( 'H:i:s', $r['t'] ) . ' · ' . bdn_ago( $r['t'] ) ) . '</small></td><td>' . ( $r['u'] ? '<b>' . esc_html( ( $r['n'] ?? '' ) ? $r['n'] : $r['u'] ) . '</b><br><small>(' . esc_html( $r['u'] ) . ')</small>' : '—' ) . '</td><td><span class="bu-pillx ' . esc_attr( $cls[ $k ] ?? 'is-off' ) . '">' . esc_html( strtok( $kinds[ $k ] ?? $k, '/' ) ) . '</span><div style="margin-top:4px">' . esc_html( $r['m'] ) . '</div></td><td>' . esc_html( $r['x'] ) . '</td><td><code>' . esc_html( $r['ip'] ) . '</code></td></tr>';
	}
	echo '</tbody></table></div></section>';
}

/* ---------- टुल्स पेज (On/Off) ---------- */

add_action( 'admin_menu', function () {
	add_submenu_page( 'bdn', 'सबै टुल्स', 'टुल्स (On/Off)', 'manage_options', 'bdn-tools', 'bdn_tools_page' );
}, 10 );

function bdn_tool_link( $k ) {
	if ( 'cache' === $k ) { return admin_url('admin.php?page=bdn-hub-speed'); }
	if ( 'skin' === $k ) { return admin_url('admin.php?page=bdn-wp'); }
	$p = bdn_tools()[ $k ][4] ?? '';
	if ( ! $p ) { return ''; }
	return false !== strpos( $p, '.php' ) ? admin_url( $p ) : admin_url( 'admin.php?page=' . $p );
}

function bdn_tools_page() {
	$saved  = get_option( 'bdn_tools', array() );
	$saved  = is_array( $saved ) ? $saved : array();
	$tools  = bdn_tools();
	$on_n   = count( array_filter( array_keys( $tools ), 'bdn_tool_on' ) );
	$icons  = array( 'admin' => '🛠️', 'design' => '🎨', 'content' => '📰', 'engage' => '💬', 'marketing' => '📈', 'security' => '🛡️' );
	bdn_page_open( 'फिचरहरू / Modules', 'चाहिएका फिचर मात्र खोल्नुहोस् — बन्द फिचरको कोड लोड हुँदैन, साइट छिटो हुन्छ। बन्द गर्दा डाटा मेटिँदैन।', '🧩', '', array(
		'group' => 'admin',
		'badge' => strtoupper( strtok( bdn_license_plans()[ bdn_license_plan() ][0], ' ' ) ),
		'stats' => array( array( bdn_n( count( $tools ) ), 'जम्मा फिचर' ), array( bdn_n( $on_n ), 'खुला' ), array( bdn_n( count( $tools ) - $on_n ), 'बन्द' ) ),
	) );
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" data-dirty-form data-mods><input type="hidden" name="action" value="bdn_tools_save">';
	wp_nonce_field( 'bdn_tools_save' );
	echo '<div class="bu-mods__bar"><nav class="bu-utabs">';
	foreach ( bdn_tool_groups() as $g => $gl ) { echo '<button type="button" class="bu-utab" data-mods-jump="' . esc_attr( $g ) . '">' . esc_html( $icons[ $g ] . ' ' . $gl ) . '</button>'; }
	echo '</nav><div class="bu-mods__tools"><input type="search" placeholder="फिचर खोज्नुहोस्… / Search" data-mods-search data-no-dirty><button type="button" class="button" data-mods-only>बदलिएका मात्र / Changed only <b data-changed-total>0</b></button><button type="button" class="button" data-mods-close>सबै बन्द गर्नुहोस् / Close all</button></div></div>';
	foreach ( bdn_tool_groups() as $g => $gl ) {
		$list = array_filter( $tools, function ( $t ) use ( $g ) { return $t[2] === $g; } );
		echo '<section class="bu-card bu-mod-g" id="mg-' . esc_attr( $g ) . '" style="' . esc_attr( bdn_ui_style( $g ) ) . '"><div class="bu-card__h"><span class="bu-card__i">' . esc_html( $icons[ $g ] ) . '</span><div><h2>' . esc_html( $gl ) . '</h2><p>' . esc_html( bdn_n( count( $list ) ) ) . ' फिचर</p></div><div class="bu-card__x"><span class="bu-pillx is-warn" data-changed hidden></span><span class="chev">⌃</span></div></div><div class="bu-card__b">';
		foreach ( $list as $k => $t ) {
			$on   = bdn_tool_on( $k );
			$link = bdn_tool_link( $k );
			$lock = ! bdn_tool_licensed( $k );
			$want = isset( $saved[ $k ] ) ? (bool) $saved[ $k ] : ! empty( $t[3] );
			echo '<div id="module-'.esc_attr($k).'" class="bu-mod' . ( $lock ? ' is-locked' : '' ) . '" data-def="' . ( empty( $t[3] ) ? 0 : 1 ) . '">';
			echo '<label class="nova-switch"><input type="hidden" name="tools[' . esc_attr( $k ) . ']" value="' . ( $lock && $want ? 1 : 0 ) . '"><input type="checkbox" name="tools[' . esc_attr( $k ) . ']" value="1"' . checked( $lock ? $want : $on, true, false ) . disabled( $lock, true, false ) . '><span></span></label>';
			echo '<div class="bu-mod__t"><b>' . esc_html( $t[0] ) . ( $lock ? ' <span class="bu-pillx is-off">🔒 ' . esc_html( bdn_license_min_plan_label( $k ) ) . '</span>' : '' ) . '</b><p>' . esc_html( $t[1] ) . ( $t[5] ? ' <code>' . esc_html( $t[5] ) . '</code>' : '' ) . '</p></div>';
			echo '<div class="bu-mod__a">';
			if ( $lock ) { echo '<a class="button button-small" href="'.esc_url(admin_url('admin.php?page=bdn-hub-connection')).'">लाइसेन्स</a>'; }
			if ( $link && $on ) { echo '<a class="button button-small" href="' . esc_url( $link ) . '">सेटिङ →</a>'; }
			echo '<button type="button" class="bu-mod__reset" data-mod-reset title="पूर्वनिर्धारितमा फर्काउने">↺</button></div></div>';
		}
		echo '</div></section>';
	}
	bdn_ui_savebar( 'सुरक्षित गर्नुहोस् / Save', '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=bdn-hub-connection' ) ) . '">🔑 लाइसेन्स</a>' );
	echo '</form>';
	bdn_page_close();
}

add_action( 'admin_post_bdn_tools_save', function () {
	check_admin_referer( 'bdn_tools_save' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$in  = isset( $_POST['tools'] ) && is_array( $_POST['tools'] ) ? wp_unslash( $_POST['tools'] ) : array(); // phpcs:ignore
	$out = array();
	foreach ( array_keys( bdn_tools() ) as $k ) { $out[ $k ] = empty( $in[ $k ] ) ? 0 : 1; }
	update_option( 'bdn_tools', $out );
	bdn_tool_on( 'flush' );
	bdn_log( 'activity', 'टुल्स On/Off बदलियो' );
	flush_rewrite_rules();
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-tools&bdn_msg=' . rawurlencode( 'टुल्स सुरक्षित भयो।' ) ) );
	exit;
} );

/** सबै क्यास सफा */
function bdn_purge_all() {
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE (option_name LIKE '\_transient\_nova\_%' OR option_name LIKE '\_transient\_timeout\_nova\_%' OR option_name LIKE '\_transient\_bdn\_%' OR option_name LIKE '\_transient\_timeout\_bdn\_%') AND option_name NOT LIKE '%bdn\_lock\_%' AND option_name NOT LIKE '%bdn\_fail\_%'" ); // phpcs:ignore
	wp_cache_flush();
	do_action( 'litespeed_purge_all' );
	if ( function_exists( 'rocket_clean_domain' ) ) { rocket_clean_domain(); }
	if ( function_exists( 'w3tc_flush_all' ) ) { w3tc_flush_all(); }
	if ( function_exists( 'wp_cache_clear_cache' ) ) { wp_cache_clear_cache(); }
	if ( class_exists( 'autoptimizeCache' ) ) { autoptimizeCache::clearall(); }
	if ( function_exists( 'bdn_cache_purge_all' ) ) { bdn_cache_purge_all(); }
	do_action( 'bdn_purged' );
}

/* ---------- साझा: मेटा बक्स फिल्ड ---------- */

/**
 * $fields: key => array( type, label, help, extra )
 * type: text | url | textarea | html | select | number | date | datetime | check | image | gallery | color
 */
function bdn_mb_render( $post, $fields, $prefix = 'bdn_' ) {
	wp_nonce_field( 'bdn_mb_' . $post->post_type, 'bdn_mb_nonce' );
	echo '<div class="bdn-mb">';
	foreach ( $fields as $k => $f ) {
		$type = $f[0];
		$val  = get_post_meta( $post->ID, $prefix . $k, true );
		$name = 'bdn_mb[' . $k . ']';
		$id   = 'bdn-mb-' . $k;
		$ex   = $f[3] ?? array();
		echo '<div class="bdn-mb__f bdn-mb__f--' . esc_attr( $type ) . '">';
		if ( 'check' !== $type ) { echo '<label for="' . esc_attr( $id ) . '"><b>' . esc_html( $f[1] ) . '</b></label>'; }
		switch ( $type ) {
			case 'textarea':
			case 'html':
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . (int) ( $ex['rows'] ?? 4 ) . '" class="large-text">' . esc_textarea( $val ) . '</textarea>';
				break;
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
				foreach ( $ex as $ok => $ol ) { echo '<option value="' . esc_attr( $ok ) . '"' . selected( (string) $val, (string) $ok, false ) . '>' . esc_html( $ol ) . '</option>'; }
				echo '</select>';
				break;
			case 'check':
				echo '<label><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( (int) $val, 1, false ) . '> <b>' . esc_html( $f[1] ) . '</b></label>';
				break;
			case 'number':
				echo '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="small-text">';
				break;
			case 'date':
				echo '<input type="date" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
				break;
			case 'datetime':
				echo '<input type="datetime-local" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
				break;
			case 'color':
				echo '<input type="color" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ? $val : ( $ex['default'] ?? '#e5352b' ) ) . '"> <label><input type="checkbox" name="bdn_mb[' . esc_attr( $k ) . '_none]" value="1"' . checked( ! $val, true, false ) . '> पूर्वनिर्धारित</label>';
				break;
			case 'image':
				echo '<div class="bdn-pick" data-bdn-media><input type="url" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="large-text"' . ( ! empty( $ex['mime'] ) ? ' data-mime="' . esc_attr( $ex['mime'] ) . '"' : '' ) . '><button type="button" class="button">छान्नुहोस्</button>' . ( $val && empty( $ex['mime'] ) ? '<img src="' . esc_url( $val ) . '" alt="">' : '' ) . '</div>';
				break;
			case 'gallery':
				$ids = array_filter( array_map( 'absint', explode( ',', (string) $val ) ) );
				echo '<div class="bdn-gal" data-bdn-gallery><input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( implode( ',', $ids ) ) . '"><div class="bdn-gal__l">';
				foreach ( $ids as $aid ) { echo '<img src="' . esc_url( (string) wp_get_attachment_image_url( $aid, 'thumbnail' ) ) . '" alt="">'; }
				echo '</div><button type="button" class="button">फोटो छान्नुहोस् / क्रम मिलाउनुहोस्</button> <button type="button" class="button-link" data-clear>खाली गर्ने</button></div>';
				break;
			default:
				echo '<input type="' . ( 'url' === $type ? 'url' : 'text' ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="large-text">';
		}
		if ( ! empty( $f[2] ) ) { echo '<p class="description">' . esc_html( $f[2] ) . '</p>'; }
		echo '</div>';
	}
	echo '</div>';
}

/** मेटा बक्स सुरक्षित */
function bdn_mb_save( $post_id, $fields, $prefix = 'bdn_' ) {
	$type = get_post_type( $post_id );
	if ( ! isset( $_POST['bdn_mb_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bdn_mb_nonce'] ) ), 'bdn_mb_' . $type ) ) { return; }
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) { return; }
	$in = isset( $_POST['bdn_mb'] ) && is_array( $_POST['bdn_mb'] ) ? wp_unslash( $_POST['bdn_mb'] ) : array(); // phpcs:ignore
	foreach ( $fields as $k => $f ) {
		$v = $in[ $k ] ?? '';
		switch ( $f[0] ) {
			case 'check':
				$v = empty( $v ) ? '' : '1';
				break;
			case 'number':
				$v = '' === $v ? '' : (string) (int) $v;
				break;
			case 'url':
			case 'image':
				$v = esc_url_raw( trim( (string) $v ) );
				break;
			case 'textarea':
				$v = sanitize_textarea_field( (string) $v );
				break;
			case 'html':
				$v = current_user_can( 'unfiltered_html' ) ? (string) $v : wp_kses_post( (string) $v );
				break;
			case 'select':
				$v = isset( $f[3][ $v ] ) ? (string) $v : (string) key( $f[3] );
				break;
			case 'date':
				$v = preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ) ? $v : '';
				break;
			case 'datetime':
				$v = preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', (string) $v ) ? $v : '';
				break;
			case 'color':
				$v = empty( $in[ $k . '_none' ] ) ? (string) sanitize_hex_color( (string) $v ) : '';
				break;
			case 'gallery':
				$v = implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $v ) ) ) );
				break;
			default:
				$v = sanitize_text_field( (string) $v );
		}
		if ( '' === $v ) { delete_post_meta( $post_id, $prefix . $k ); } else { update_post_meta( $post_id, $prefix . $k, $v ); }
	}
}

/** CPT दर्ता (नेपाली लेबल) */
function bdn_cpt( $type, $plural, $single, $icon, $supports = array( 'title', 'thumbnail' ), $extra = array() ) {
	register_post_type( $type, array_merge( array(
		'labels'          => array(
			'name' => $plural, 'singular_name' => $single, 'menu_name' => $plural, 'add_new' => 'नयाँ थप्नुहोस्', 'add_new_item' => 'नयाँ ' . $single,
			'edit_item' => $single . ' सम्पादन', 'new_item' => 'नयाँ ' . $single, 'view_item' => 'हेर्नुहोस्', 'search_items' => 'खोज्नुहोस्',
			'not_found' => 'केही भेटिएन', 'not_found_in_trash' => 'ट्र्यासमा केही छैन', 'all_items' => 'सबै ' . $plural,
		),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => true,
		'show_in_rest'    => false,
		'menu_icon'       => $icon,
		'supports'        => $supports,
		'capability_type' => 'post',
		'map_meta_cap'    => true,
	), $extra ) );
}

/** YouTube/Facebook/Vimeo/MP4 लिंकबाट प्लेयर (embed src, प्रकार) */
function bdn_embed( $url ) {
	$url = trim( (string) $url );
	if ( preg_match( '~(?:youtube\.com/(?:watch\?v=|shorts/|live/|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $m ) ) {
		return array( 'youtube', 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0', 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg', $m[1] );
	}
	if ( preg_match( '~vimeo\.com/(\d+)~', $url, $m ) ) {
		return array( 'vimeo', 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1', '', $m[1] );
	}
	if ( preg_match( '~facebook\.com/.+/videos?/|fb\.watch/~', $url ) ) {
		return array( 'facebook', 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode( $url ) . '&show_text=false&autoplay=true', '', '' );
	}
	if ( preg_match( '/\.(mp4|webm|m3u8|mp3|aac|ogg)(\?|$)/i', $url ) ) {
		return array( 'file', $url, '', '' );
	}
	return $url ? array( 'link', $url, '', '' ) : array( '', '', '', '' );
}

/* ---------- एडमिन स्क्रिप्ट ---------- */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$pg     = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
	$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	$cpt    = $screen && 0 === strpos( (string) $screen->post_type, 'bdn_' );
	$edit   = in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && $screen && 'post' === $screen->post_type && bdn_tool_on( 'voice' );
	if ( 0 !== strpos( $pg, 'bdn' ) && 0 !== strpos( $pg, 'nova' ) && ! $cpt && ! $edit ) { return; }
	wp_enqueue_media();
	wp_enqueue_script( 'bdn-admin', NOVA_URI . '/assets/js/bdn-admin.js', array( 'jquery', 'jquery-ui-sortable' ), nova_asset_ver( 'assets/js/bdn-admin.js' ), true );
}, 20 );

/** पूर्वनिर्धारित बिदा: निश्चित मितिका राष्ट्रिय दिवस (चन्द्र पात्रोका पर्व प्रशासकले थप्ने) */
function bdn_default_holidays() {
	$out = array();
	foreach ( array( 2083, 2084 ) as $y ) {
		foreach ( array( '01-01' => 'नयाँ वर्ष', '01-11' => 'लोकतन्त्र दिवस', '02-15' => 'गणतन्त्र दिवस', '06-03' => 'संविधान दिवस', '09-27' => 'पृथ्वी जयन्ती', '10-01' => 'माघे संक्रान्ति', '10-16' => 'शहीद दिवस', '11-07' => 'प्रजातन्त्र दिवस' ) as $md => $n ) {
			$out[ $y . '-' . $md ] = $n;
		}
	}
	if ( function_exists( 'nova_ad_to_bs' ) ) {
		foreach ( array( 2026, 2027, 2028 ) as $ay ) {
			foreach ( array( '03-08' => 'अन्तर्राष्ट्रिय नारी दिवस', '05-01' => 'मजदुर दिवस', '12-25' => 'क्रिसमस' ) as $md => $n ) {
				list( $m, $d ) = array_map( 'intval', explode( '-', $md ) );
				$b = nova_ad_to_bs( $ay, $m, $d );
				if ( $b && in_array( (int) $b[0], array( 2083, 2084 ), true ) ) { $out[ sprintf( '%d-%02d-%02d', $b[0], $b[1], $b[2] ) ] = $n; }
			}
		}
	}
	ksort( $out );
	$lines = array();
	foreach ( $out as $k => $v ) { $lines[] = $k . '|' . $v; }
	return implode( "\n", $lines );
}

/* ड्यासबोर्डको क्यास: समाचार बदलिँदा पुरानो सूची नदेखियोस् */
add_action( 'transition_post_status', function ( $new, $old ) { if ( $new !== $old ) { delete_transient( 'bdn_dash_data' ); } }, 10, 2 );
add_action( 'deleted_post', function () { delete_transient( 'bdn_dash_data' ); } );

/* ---------- साझा सहायक (एडमिन र फ्रन्ट दुवै) ---------- */

function bdn_n( $n ) {
	static $en = null;
	if ( null === $en ) { $en = (bool) ( function_exists( 'get_current_user_id' ) && get_current_user_id() && get_user_meta( get_current_user_id(), 'bdn_dash_en', true ) ); }
	$s = is_int( $n ) || is_float( $n ) ? number_format( $n ) : (string) $n;
	return $en ? $s : nova_digits_force( $s );
}

function bdn_size( $b ) {
	$u = array( 'B', 'KB', 'MB', 'GB', 'TB' );
	$i = 0;
	while ( $b >= 1024 && $i < 4 ) { $b /= 1024; $i++; }
	return bdn_n( $i ? number_format( $b, $b < 10 ? 1 : 0 ) : (int) $b ) . ' ' . $u[ $i ];
}

function bdn_ago( $ts ) {
	$d = time() - $ts;
	if ( $d < 90 ) { return 'भर्खरै'; }
	if ( $d < HOUR_IN_SECONDS ) { return bdn_n( (int) floor( $d / 60 ) ) . ' मिनेट अगाडि'; }
	if ( $d < DAY_IN_SECONDS ) { return bdn_n( (int) floor( $d / HOUR_IN_SECONDS ) ) . ' घण्टा अगाडि'; }
	if ( $d < 60 * DAY_IN_SECONDS ) { return bdn_n( (int) floor( $d / DAY_IN_SECONDS ) ) . ' दिन अगाडि'; }
	return bdn_n( (int) floor( $d / ( 30 * DAY_IN_SECONDS ) ) ) . ' महिना अगाडि';
}

/** सेटिङ sanitize गर्ने फंक्शन (inc/admin/panel.php) फ्रन्टमा पनि चाहिँदा */
function bdn_need_panel() {
	if ( ! function_exists( 'nova_sanitize_field' ) ) { require_once NOVA_DIR . '/inc/admin/panel.php'; }
}
