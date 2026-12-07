<?php
/**
 * News Reader Pro: समाचार सुन्ने प्रिमियम प्लेयर
 * ब्राउजरको आवाज (भाषा आफैँ चिन्ने) वा Azure / Voice Studio को रेकर्ड गरिएको आवाज, वाक्य-शब्द हाइलाइट,
 * ४ डिजाइन, तैरने मिनी प्लेयर, तथ्यांक, लेबल, निर्यात/आयात।
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function bdn_np_defaults() {
	return array(
		'np_types' => 'post', 'np_mode' => 'auto', 'np_pos' => 'before', 'np_min' => 60, 'np_exclude' => '', 'np_title' => 1, 'np_intro' => '', 'np_outro' => '',
		'np_pro' => 0, 'np_az_key' => '', 'np_az_region' => 'centralindia', 'np_az_ne' => 'ne-NP-SagarNeural', 'np_az_hi' => 'hi-IN-SwaraNeural', 'np_az_en' => 'en-IN-NeerjaNeural', 'np_az_rate' => 0, 'np_az_auto' => 1,
		'np_lang' => 'auto', 'np_deva' => 'ne', 'np_en_accent' => 'en-US', 'np_gender' => 'female', 'np_voices' => '', 'np_rate' => 1, 'np_pitch' => 1, 'np_pick' => 1,
		'np_style' => 'waveform', 'np_scheme' => 'auto', 'np_accent' => '#E11D48', 'np_hlc' => '#FBBF24', 'np_radius' => 14, 'np_words' => 1, 'np_brand' => '', 'np_brand_logo' => '',
		'np_highlight' => 'sw', 'np_mini' => 1, 'np_mini_pos' => 'center', 'np_progress' => 1,
		'np_follow' => 1, 'np_jump' => 1, 'np_remember' => 1, 'np_keys' => 1, 'np_hide_unsup' => 0,
		'np_only_editor' => 1, 'np_skip_links' => 1, 'np_captions' => 0, 'np_tables' => 0, 'np_skip_widgets' => 1,
		'np_skip_sel' => '.sharedaddy, .jp-relatedposts, .addtoany_share_save_container, .wp-block-embed, .adsbygoogle, .code-block, .advertisement, .related-posts, .nv-readalso, .bdn-no-read', 'np_container' => '',
		'np_l_title' => 'यो समाचार सुन्नुहोस्', 'np_l_reading' => 'सुनाउँदै…', 'np_l_paused' => 'रोकियो', 'np_l_resume' => 'छोडेकै ठाउँबाट सुन्नुहोस्', 'np_l_done' => 'सकियो — फेरि सुन्नुहोस्', 'np_l_min' => 'मिनेट', 'np_l_words' => 'शब्द',
		'np_l_speed' => 'गति', 'np_l_voice' => 'आवाज', 'np_l_hl' => 'हाइलाइट', 'np_l_follow' => 'सँगै सार्ने', 'np_l_novoice' => 'यो भाषाको आवाज यो उपकरणमा छैन; नजिकको आवाजमा पढिँदैछ।', 'np_l_unsup' => 'यो ब्राउजरमा सुन्ने सुविधा चल्दैन।',
		'np_stats' => 1, 'np_del' => 0,
	);
}
add_filter( 'nova_opts_loaded', function ( $o ) { return $o + bdn_np_defaults(); }, 5 );
nova_opt( 'flush' );

function bdn_np_label_presets() {
	return array(
		'ne' => array( 'np_l_title' => 'यो समाचार सुन्नुहोस्', 'np_l_reading' => 'सुनाउँदै…', 'np_l_paused' => 'रोकियो', 'np_l_resume' => 'छोडेकै ठाउँबाट सुन्नुहोस्', 'np_l_done' => 'सकियो — फेरि सुन्नुहोस्', 'np_l_min' => 'मिनेट', 'np_l_words' => 'शब्द', 'np_l_speed' => 'गति', 'np_l_voice' => 'आवाज', 'np_l_hl' => 'हाइलाइट', 'np_l_follow' => 'सँगै सार्ने', 'np_l_novoice' => 'यो भाषाको आवाज यो उपकरणमा छैन; नजिकको आवाजमा पढिँदैछ।', 'np_l_unsup' => 'यो ब्राउजरमा सुन्ने सुविधा चल्दैन।' ),
		'en' => array( 'np_l_title' => 'Listen to this article', 'np_l_reading' => 'Now reading', 'np_l_paused' => 'Paused', 'np_l_resume' => 'Continue listening', 'np_l_done' => 'Finished — listen again', 'np_l_min' => 'min listen', 'np_l_words' => 'words', 'np_l_speed' => 'Speed', 'np_l_voice' => 'Voice', 'np_l_hl' => 'Highlight text', 'np_l_follow' => 'Follow along', 'np_l_novoice' => 'A native voice for this language is not installed on this device.', 'np_l_unsup' => 'Listening is not supported in this browser.' ),
		'hi' => array( 'np_l_title' => 'यह खबर सुनें', 'np_l_reading' => 'सुना रहे हैं…', 'np_l_paused' => 'रुका', 'np_l_resume' => 'जहाँ छोड़ा था वहीं से सुनें', 'np_l_done' => 'समाप्त — फिर से सुनें', 'np_l_min' => 'मिनट', 'np_l_words' => 'शब्द', 'np_l_speed' => 'गति', 'np_l_voice' => 'आवाज़', 'np_l_hl' => 'हाइलाइट', 'np_l_follow' => 'साथ चलें', 'np_l_novoice' => 'इस भाषा की आवाज़ इस डिवाइस पर नहीं है।', 'np_l_unsup' => 'इस ब्राउज़र में सुनने की सुविधा नहीं है।' ),
	);
}

/** ट्याब => [समूह => फिल्ड] */
function bdn_np_tabs() {
	$types = array();
	foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $k => $pt ) { if ( 'attachment' !== $k ) { $types[ $k ] = $pt->labels->name; } }
	$az_ne = array( 'ne-NP-SagarNeural' => 'Sagar — नेपाली, पुरुष', 'ne-NP-HemkalaNeural' => 'Hemkala — नेपाली, महिला' );
	$az_hi = array( 'hi-IN-SwaraNeural' => 'Swara — हिन्दी, महिला', 'hi-IN-MadhurNeural' => 'Madhur — हिन्दी, पुरुष' );
	$az_en = array( 'en-IN-NeerjaNeural' => 'Neerja — Indian English, female', 'en-IN-PrabhatNeural' => 'Prabhat — Indian English, male', 'en-US-AriaNeural' => 'Aria — US English, female', 'en-US-GuyNeural' => 'Guy — US English, male', 'en-GB-SoniaNeural' => 'Sonia — British, female' );
	return array(
		'general' => array( '⚙️ General', array(
			'Where the player appears|कुन सामग्रीमा र कहाँ प्लेयर देखिने' => array(
				array( 'np_types', 'checks', 'सामग्रीको किसिम', 'यीमा प्लेयर आफैँ थपिन्छ।', $types ),
				array( 'np_mode', 'segment', 'सक्रियता', 'Manual: सम्पादकको साइडबारमा "सधैँ देखाउने" छानेका समाचारमा मात्र।', array( 'auto' => 'हरेक समाचार', 'manual' => 'मैले खोलेका मात्र' ) ),
				array( 'np_pos', 'segment', 'स्थान', 'Manual: [bdn_reader] shortcode वा bdn_reader_player() प्रयोग गर्नुहोस्।', array( 'before' => 'समाचार माथि', 'after' => 'समाचार तल', 'manual' => 'Manual' ) ),
				array( 'np_min', 'number', 'न्यूनतम लम्बाइ (शब्द)', 'छोटा सूचना, फोटो समाचार छोड्न।', array( 'min' => 0, 'max' => 2000 ) ),
				array( 'np_exclude', 'text', 'नचाहिने श्रेणी / ट्याग', 'comma: नाम, slug वा ID — जस्तै: photo-gallery, video, 42' ),
			),
			'What gets read|समाचारको सुरु र अन्त्यमा बोलिने' => array(
				array( 'np_title', 'toggle', 'पहिले शीर्षक पढ्ने', '' ),
				array( 'np_intro', 'text', 'सुरुमा (Intro)', 'राख्न मिल्ने: {title} {site} {author} {date} — जस्तै: तपाईं {site} सुन्दै हुनुहुन्छ।' ),
				array( 'np_outro', 'text', 'अन्त्यमा (Outro)', 'जस्तै: सुन्नुभएकोमा धन्यवाद। थप समाचार {site} मा।' ),
			),
		) ),
		'voice'   => array( '🎙️ Voice', array(
			'Professional voice|Azure AI Speech को स्टुडियो-स्तरको आवाज एक पटक MP3 मा रेकर्ड — सबै पाठकले एउटै स्पष्ट आवाज सुन्छन्' => array(
				array( 'np_pro', 'toggle', 'Professional voice प्रयोग गर्ने', 'रेकर्ड तयार भएको समाचारमा त्यो बज्छ; नभए वा केही बिग्रिए ब्राउजरको आवाज।' ),
				array( 'np_az_key', 'password', 'Azure Speech key', 'Azure portal → Speech service बनाउनुहोस् → Keys and Endpoint → KEY 1। Free (F0) मा महिनामा ५ लाख अक्षर निःशुल्क।' ),
				array( 'np_az_region', 'text', 'Region', 'Key सँगै देखिने Location/Region — जस्तै centralindia, eastus, southeastasia' ),
				array( 'np_az_ne', 'select', 'नेपाली आवाज', 'देवनागरी नेपाली पढ्दा।', $az_ne ),
				array( 'np_az_hi', 'select', 'हिन्दी आवाज', '', $az_hi ),
				array( 'np_az_en', 'select', 'English voice', '', $az_en ),
				array( 'np_az_rate', 'range', 'बोल्ने गति', 'समाचार वाचकलाई −१०% देखि +१०% राम्रो।', array( 'min' => -30, 'max' => 30, 'unit' => '%' ) ),
				array( 'np_az_auto', 'toggle', 'आफैँ रेकर्ड गर्ने', 'नयाँ र अपडेट भएका समाचार, पुराना चाहिँ कसैले खोल्दा पहिलो पटक। बन्द गरे सम्पादकको "Generate audio" बाट मात्र।' ),
			),
			'Language|हरेक समाचारले साइडबारबाट बदल्न सक्छ' => array(
				array( 'np_lang', 'segment', 'समाचारको भाषा', 'Auto: देवनागरी वाक्य नेपाली/हिन्दी आवाजमा, अंग्रेजी वाक्य English आवाजमा।', array( 'auto' => 'Auto-detect', 'en' => 'English', 'ne' => 'नेपाली', 'hi' => 'हिन्दी' ) ),
				array( 'np_deva', 'segment', 'देवनागरी भनेको', '', array( 'ne' => 'Nepali', 'hi' => 'Hindi' ) ),
				array( 'np_en_accent', 'select', 'English accent', '', array( 'en-US' => 'American English (en-US)', 'en-IN' => 'Indian English (en-IN)', 'en-GB' => 'British English (en-GB)' ) ),
			),
			'Browser voice|Professional बन्द भए वा रेकर्ड नभएसम्म पाठकको आफ्नै उपकरणको राम्रो आवाज' => array(
				array( 'np_gender', 'segment', 'आवाज', 'मिल्ने आवाज भए।', array( 'female' => 'महिला', 'male' => 'पुरुष' ) ),
				array( 'np_voices', 'text', 'मन पर्ने आवाज (comma)', 'पहिले भेटिएको चल्छ — जस्तै: Hemkala, Sagar, Swara, Google नेपाली' ),
				array( 'np_rate', 'range', 'गति', 'पाठकले बदल्न सक्छन्।', array( 'min' => 0.5, 'max' => 2, 'step' => 0.05, 'unit' => '×' ) ),
				array( 'np_pitch', 'range', 'Pitch', '१ = स्वाभाविक।', array( 'min' => 0.5, 'max' => 1.5, 'step' => 0.05 ) ),
				array( 'np_pick', 'toggle', 'पाठकले आवाज छान्न पाउने', '' ),
			),
		) ),
		'look'    => array( '🎨 Appearance', array(
			'Player design|' => array(
				array( 'np_style', 'select', 'डिजाइन', '', array( 'waveform' => 'Waveform', 'card' => 'Card', 'compact' => 'Compact', 'newspaper' => 'Newspaper' ) ),
				array( 'np_scheme', 'segment', 'Color scheme', 'Auto: पाठकको उपकरण लाइट/डार्कअनुसार।', array( 'light' => 'Light', 'dark' => 'Dark', 'auto' => 'Auto' ) ),
				array( 'np_accent', 'color', 'मुख्य रंग', 'Play बटन, प्रगति र शब्द हाइलाइट।' ),
				array( 'np_hlc', 'color', 'हाइलाइट रंग', 'पढिँदै गरेको वाक्य।' ),
				array( 'np_radius', 'range', 'कुना गोलाइ', '', array( 'min' => 0, 'max' => 28, 'unit' => 'px' ) ),
				array( 'np_words', 'toggle', 'शब्द संख्या देखाउने', '' ),
				array( 'np_brand', 'text', 'ब्रान्ड पाठ', 'प्लेयरको दायाँ, जस्तै "Powered by"। फोनमा लुक्छ।' ),
				array( 'np_brand_logo', 'image', 'ब्रान्ड लोगो', '' ),
			),
			'While reading|' => array(
				array( 'np_highlight', 'select', 'हाइलाइट', '', array( 'sw' => 'वाक्य + हालको शब्द', 's' => 'वाक्य मात्र', 'off' => 'बन्द' ) ),
				array( 'np_mini', 'toggle', 'तैरने मिनी प्लेयर', 'मुख्य प्लेयर स्क्रोल भएर हराएपछि।' ),
				array( 'np_mini_pos', 'segment', 'मिनी प्लेयरको स्थान', 'फोनमा पूरा चौडाइ।', array( 'left' => 'Left', 'center' => 'Center', 'right' => 'Right' ) ),
				array( 'np_progress', 'toggle', 'पढाइ प्रगति पट्टी', 'स्क्रिनको माथि पाठक कहाँसम्म पुगे देखाउने पातलो पट्टी।' ),
			),
		) ),
		'reading' => array( '📖 Reading', array(
			'Listening experience|' => array(
				array( 'np_follow', 'toggle', 'Follow along', 'पढिँदै गरेको वाक्य देखिने गरी पेज आफैँ सर्ने; पाठकले हातले स्क्रोल गरे केही सेकेन्ड रोकिने।' ),
				array( 'np_jump', 'toggle', 'थिचेर जाने (Click to jump)', 'सुन्दै गर्दा कुनै वाक्य थिचे त्यहीँबाट पढ्ने।' ),
				array( 'np_remember', 'toggle', 'स्थान सम्झने', 'फेरि आउँदा छोडेकै ठाउँबाट (पाठकको ब्राउजरमा)।' ),
				array( 'np_keys', 'toggle', 'Keyboard shortcuts', 'K = play/pause · J / L = अघिल्लो / अर्को वाक्य · Esc = रोक्ने' ),
				array( 'np_hide_unsup', 'toggle', 'नचल्ने ब्राउजरमा लुकाउने', 'नत्र छोटो सूचना देखिन्छ।' ),
			),
			'Content filtering|समाचार मात्र पढोस् — फोटो, विज्ञापन, embed र बाकसहरू होइन' => array(
				array( 'np_only_editor', 'toggle', 'सम्पादकमा लेखिएको मात्र', 'थिम/प्लगइनले थपेका सम्बन्धित समाचार, शेयर बाकस र विज्ञापन छोडिन्छन्।' ),
				array( 'np_skip_links', 'toggle', 'लिंक बाकस र फोटो क्रेडिट छोड्ने', '"यो पनि पढ्नुहोस्", प्रायः लिंक मात्र भएका लाइन र "फोटो: …" छोडिन्छ।' ),
				array( 'np_captions', 'toggle', 'फोटोको क्याप्सन पढ्ने', '' ),
				array( 'np_tables', 'toggle', 'तालिका पढ्ने', 'शेयर बजार, तथ्यांकका तालिका सुन्दा झर्को लाग्छ।' ),
				array( 'np_skip_widgets', 'toggle', 'विजेट र डाटा कार्ड छोड्ने', 'वाक्य नभएका छोटा टुक्राका लहर (नतिजा, मूल्य, countdown)।' ),
				array( 'np_skip_sel', 'textarea', 'यी element नपढ्ने (CSS selector)', 'कुनै ब्लकलाई "bdn-no-read" class दिए पनि पढिँदैन।', array( 'rows' => 3 ) ),
				array( 'np_container', 'text', 'समाचारको container', 'खाली = आफैँ पत्ता लाग्छ।' ),
			),
		) ),
		'labels'  => array( '🔤 Labels', array(
			'Player text|पाठकले देख्ने सबै शब्द' => array(
				array( 'np_l_title', 'text', 'Player title', '' ), array( 'np_l_reading', 'text', 'पढ्दा', '' ), array( 'np_l_paused', 'text', 'रोकिँदा', '' ), array( 'np_l_resume', 'text', 'सम्झेको स्थानबाट', '' ),
				array( 'np_l_done', 'text', 'सकिँदा', '' ), array( 'np_l_min', 'text', 'समय एकाइ', '' ), array( 'np_l_words', 'text', 'शब्द एकाइ', '' ), array( 'np_l_speed', 'text', 'Speed', '' ),
				array( 'np_l_voice', 'text', 'Voice', '' ), array( 'np_l_hl', 'text', 'Highlight toggle', '' ), array( 'np_l_follow', 'text', 'Follow toggle', '' ), array( 'np_l_novoice', 'text', 'आवाज नभएको सूचना', '' ), array( 'np_l_unsup', 'text', 'नचल्ने ब्राउजर', '' ),
			),
		) ),
		'stats'   => array( '📊 Statistics', array(
			'Listening statistics|गोप्य — कुकी र व्यक्तिगत डाटा बिना; एउटा पाठकको एउटा समाचार १० मिनेटमा एक पटक गनिन्छ' => array(
				array( 'np_stats', 'toggle', 'तथ्यांक राख्ने', '' ),
			),
		) ),
		'tools'   => array( '🧰 Tools', array(
			'Reset & uninstall|' => array(
				array( 'np_del', 'toggle', 'थिम हटाउँदा डाटा पनि मेटाउने', '' ),
			),
		) ),
	);
}

$bdn_np_groups = array();
foreach ( bdn_np_tabs() as $t ) { foreach ( $t[1] as $g => $f ) { $bdn_np_groups[ $g ] = $f; } }
bdn_fields( 'reader', $bdn_np_groups );
unset( $bdn_np_groups );

/* ======================================================================
 * फ्रन्ट: प्लेयर
 * ==================================================================== */

function bdn_np_eligible( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || ! bdn_tool_on( 'reader' ) || post_password_required( $post ) ) { return false; }
	$types = array_filter( explode( ',', (string) nova_opt( 'np_types' ) ) );
	if ( ! in_array( $post->post_type, $types ? $types : array( 'post' ), true ) ) { return false; }
	$m = get_post_meta( $post->ID, 'bdn_np', true );
	if ( 'never' === $m ) { return false; }
	if ( 'always' === $m ) { return true; }
	if ( 'manual' === nova_opt( 'np_mode' ) ) { return false; }
	if ( bdn_np_words( $post ) < (int) nova_opt( 'np_min' ) ) { return false; }
	$ex = array_filter( array_map( 'trim', explode( ',', (string) nova_opt( 'np_exclude' ) ) ) );
	if ( $ex ) {
		foreach ( wp_get_post_terms( $post->ID, array( 'category', 'post_tag' ) ) as $t ) {
			if ( in_array( $t->slug, $ex, true ) || in_array( $t->name, $ex, true ) || in_array( (string) $t->term_id, $ex, true ) ) { return false; }
		}
	}
	return true;
}

function bdn_np_words( $post ) {
	$t = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( get_post( $post )->post_content ) ) ) );
	return $t ? count( preg_split( '/\s+/u', $t ) ) : 0;
}

function bdn_np_audio( $post_id ) {
	if ( ! nova_opt( 'np_pro' ) ) { return function_exists( 'bdn_voice_url' ) && bdn_tool_on( 'voice' ) ? bdn_voice_url( $post_id ) : ''; }
	$aid = (int) get_post_meta( $post_id, 'bdn_np_audio', true );
	$ok  = $aid && (string) get_post_meta( $post_id, 'bdn_np_hash', true ) === bdn_np_hash( $post_id );
	if ( $ok ) { return (string) wp_get_attachment_url( $aid ); }
	if ( nova_opt( 'np_az_auto' ) && nova_opt( 'np_az_key' ) && ! wp_next_scheduled( 'bdn_np_record', array( (int) $post_id ) ) ) { wp_schedule_single_event( time() + 5, 'bdn_np_record', array( (int) $post_id ) ); }
	return function_exists( 'bdn_voice_url' ) ? bdn_voice_url( $post_id ) : '';
}

/** प्लेयरको HTML */
function bdn_reader_player( $post = null, $preview = false ) {
	$post = get_post( $post );
	if ( ! $post && ! $preview ) { return ''; }
	$o     = array();
	foreach ( array_keys( bdn_np_defaults() ) as $k ) { $o[ $k ] = nova_opt( $k ); }
	$words = $post ? bdn_np_words( $post ) : 820;
	$mins  = max( 1, (int) round( $words / 130 ) );
	$fill  = function ( $s ) use ( $post ) {
		if ( ! $post ) { return $s; }
		return strtr( (string) $s, array( '{title}' => get_the_title( $post ), '{site}' => get_bloginfo( 'name' ), '{author}' => get_the_author_meta( 'display_name', $post->post_author ), '{date}' => function_exists( 'nova_bs_string' ) ? nova_bs_string( get_post_time( 'U', false, $post ) ) : get_the_date( '', $post ) ) );
	};
	$cfg = array(
		'id'     => $post ? $post->ID : 0, 'title' => $post && $o['np_title'] ? wp_strip_all_tags( get_the_title( $post ) ) : '', 'intro' => $fill( $o['np_intro'] ), 'outro' => $fill( $o['np_outro'] ),
		'audio'  => $post && ! $preview ? bdn_np_audio( $post->ID ) : '', 'lang' => get_post_meta( $post ? $post->ID : 0, 'bdn_np_lang', true ) ? get_post_meta( $post->ID, 'bdn_np_lang', true ) : $o['np_lang'],
		'deva'   => $o['np_deva'], 'en' => $o['np_en_accent'], 'gender' => $o['np_gender'], 'voices' => $o['np_voices'], 'rate' => (float) $o['np_rate'], 'pitch' => (float) $o['np_pitch'], 'pick' => (int) $o['np_pick'],
		'hl'     => $o['np_highlight'], 'mini' => (int) $o['np_mini'], 'miniPos' => $o['np_mini_pos'], 'progress' => (int) $o['np_progress'], 'follow' => (int) $o['np_follow'], 'jump' => (int) $o['np_jump'], 'remember' => (int) $o['np_remember'], 'keys' => (int) $o['np_keys'], 'hideUnsup' => (int) $o['np_hide_unsup'],
		'editor' => (int) $o['np_only_editor'], 'skipLinks' => (int) $o['np_skip_links'], 'captions' => (int) $o['np_captions'], 'tables' => (int) $o['np_tables'], 'skipWidgets' => (int) $o['np_skip_widgets'], 'skip' => $o['np_skip_sel'], 'container' => $o['np_container'],
		'stats'  => (int) $o['np_stats'] && ! $preview, 'rest' => esc_url_raw( rest_url( 'bdn/v1/np' ) ), 'mins' => $mins, 'preview' => $preview ? 1 : 0,
		'l'      => array( 'title' => $o['np_l_title'], 'reading' => $o['np_l_reading'], 'paused' => $o['np_l_paused'], 'resume' => $o['np_l_resume'], 'done' => $o['np_l_done'], 'speed' => $o['np_l_speed'], 'voice' => $o['np_l_voice'], 'hl' => $o['np_l_hl'], 'follow' => $o['np_l_follow'], 'novoice' => $o['np_l_novoice'], 'unsup' => $o['np_l_unsup'] ),
	);
	$wave = '';
	for ( $i = 0; $i < 56; $i++ ) { $wave .= '<i style="height:' . ( 18 + (int) round( abs( sin( $i * 1.7 ) * cos( $i * .43 ) ) * 82 ) ) . '%"></i>'; }
	$style = '--np-acc:' . sanitize_hex_color( $o['np_accent'] ) . ';--np-hl:' . sanitize_hex_color( $o['np_hlc'] ) . ';--np-r:' . (int) $o['np_radius'] . 'px';
	$meta  = esc_html( nova_digits( $mins ) . ' ' . $o['np_l_min'] ) . ( $o['np_words'] ? ' · ' . esc_html( nova_digits( number_format_i18n( $words ) ) . ' ' . $o['np_l_words'] ) : '' );
	$h  = '<div class="bnp bnp--' . esc_attr( $o['np_style'] ) . ' bnp--' . esc_attr( $o['np_scheme'] ) . ' bdn-no-read" style="' . esc_attr( $style ) . '" data-bnp="' . esc_attr( wp_json_encode( $cfg ) ) . '">';
	$h .= '<button type="button" class="bnp__play" aria-label="' . esc_attr( $o['np_l_title'] ) . '"><svg class="i-play" viewBox="0 0 24 24"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.2-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg><svg class="i-pause" viewBox="0 0 24 24"><rect x="6" y="5" width="4.2" height="14" rx="1.2"/><rect x="13.8" y="5" width="4.2" height="14" rx="1.2"/></svg></button>';
	$h .= '<div class="bnp__main"><div class="bnp__wave" aria-hidden="true">' . $wave . '</div><div class="bnp__bar"><i></i></div><div class="bnp__meta"><b class="bnp__t">' . esc_html( $o['np_l_title'] ) . '</b><span class="bnp__d">' . $meta . '</span><span class="bnp__time">0:00 / ' . esc_html( $mins ) . ':00</span></div></div>';
	$h .= '<button type="button" class="bnp__rate" aria-label="' . esc_attr( $o['np_l_speed'] ) . '">1×</button><button type="button" class="bnp__set" aria-label="Settings"><svg viewBox="0 0 24 24"><path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/></svg></button>';
	if ( $o['np_brand'] || $o['np_brand_logo'] ) { $h .= '<span class="bnp__brand">' . esc_html( $o['np_brand'] ) . ( $o['np_brand_logo'] ? ' <img src="' . esc_url( $o['np_brand_logo'] ) . '" alt="">' : '' ) . '</span>'; }
	$h .= '<div class="bnp__menu" hidden></div><p class="bnp__note" hidden></p></div>';
	return $h;
}

add_filter( 'the_content', function ( $c ) {
	if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || 'manual' === nova_opt( 'np_pos' ) || ! bdn_np_eligible() ) { return $c; }
	$p = bdn_reader_player();
	return 'after' === nova_opt( 'np_pos' ) ? $c . $p : $p . $c;
}, 8 );
add_shortcode( 'bdn_reader', function () { return bdn_tool_on( 'reader' ) ? bdn_reader_player() : ''; } );
add_shortcode( 'nt_news_reader', function () { return bdn_tool_on( 'reader' ) ? bdn_reader_player() : ''; } );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! bdn_tool_on( 'reader' ) || ! is_singular() ) { return; }
	wp_enqueue_style( 'bdn-reader', NOVA_URI . '/assets/css/bdn-reader.css', array(), nova_asset_ver( 'assets/css/bdn-reader.css' ) );
	wp_enqueue_script( 'bdn-reader', NOVA_URI . '/assets/js/bdn-reader.js', array(), nova_asset_ver( 'assets/js/bdn-reader.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
} );


/* ======================================================================
 * तथ्यांक
 * ==================================================================== */

add_action( 'rest_api_init', function () {
	register_rest_route( 'bdn/v1', '/np', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( $r ) {
			$id = absint( $r['id'] );
			$ev = 'done' === $r['ev'] ? 'done' : 'play';
			if ( ! $id || ! nova_opt( 'np_stats' ) || 'publish' !== get_post_status( $id ) ) { return array( 'ok' => 0 ); }
			$k = 'bdn_np_' . $ev . '_' . $id . '_' . nova_ip_hash();
			if ( get_transient( $k ) ) { return array( 'ok' => 1 ); }
			set_transient( $k, 1, 10 * MINUTE_IN_SECONDS );
			$m = 'play' === $ev ? 'bdn_np_plays' : 'bdn_np_done';
			update_post_meta( $id, $m, (int) get_post_meta( $id, $m, true ) + 1 );
			$d = get_option( 'bdn_np_daily', array() );
			$d = is_array( $d ) ? $d : array();
			$t = wp_date( 'Y-m-d' );
			if ( ! isset( $d[ $t ] ) ) { $d[ $t ] = array( 0, 0 ); }
			$d[ $t ][ 'play' === $ev ? 0 : 1 ]++;
			update_option( 'bdn_np_daily', array_slice( $d, -90, 90, true ), false );
			return array( 'ok' => 1 );
		},
	) );
} );

function bdn_np_totals() {
	global $wpdb;
	$p = (int) $wpdb->get_var( "SELECT SUM(meta_value+0) FROM {$wpdb->postmeta} WHERE meta_key='bdn_np_plays'" ); // phpcs:ignore
	$d = (int) $wpdb->get_var( "SELECT SUM(meta_value+0) FROM {$wpdb->postmeta} WHERE meta_key='bdn_np_done'" ); // phpcs:ignore
	$w = 0;
	foreach ( (array) get_option( 'bdn_np_daily', array() ) as $day => $v ) { if ( strtotime( $day ) >= strtotime( '-6 days', strtotime( wp_date( 'Y-m-d' ) ) ) ) { $w += (int) $v[0]; } }
	return array( $p, $d, $p ? (int) round( $d * 100 / $p ) : 0, $w );
}

/* ======================================================================
 * Azure आवाज
 * ==================================================================== */

function bdn_np_hash( $post_id ) {
	$p = get_post( $post_id );
	return $p ? substr( md5( $p->post_title . '|' . $p->post_content . '|' . nova_opt( 'np_az_ne' ) . nova_opt( 'np_az_hi' ) . nova_opt( 'np_az_en' ) . nova_opt( 'np_az_rate' ) . nova_opt( 'np_intro' ) . nova_opt( 'np_outro' ) ), 0, 12 ) : '';
}

function bdn_np_sentences( $text ) {
	$s = preg_split( '/(?<=[।\?\!\.])\s+/u', trim( preg_replace( '/\s+/u', ' ', $text ) ) );
	return array_values( array_filter( array_map( 'trim', $s ) ) );
}

function bdn_np_ssml_chunks( $text ) {
	$deva  = 'hi' === nova_opt( 'np_deva' ) ? 'hi' : 'ne';
	$vmap  = array( 'ne' => nova_opt( 'np_az_ne' ), 'hi' => nova_opt( 'np_az_hi' ), 'en' => nova_opt( 'np_az_en' ) );
	$rate  = (int) nova_opt( 'np_az_rate' );
	$rate  = ( $rate >= 0 ? '+' : '' ) . $rate . '%';
	$out   = array();
	$cur   = '';
	$len   = 0;
	$lastl = '';
	$body  = '';
	$flush = function () use ( &$cur, &$body, &$lastl, $vmap, $rate ) {
		if ( '' !== $body ) { $cur .= '<voice name="' . esc_attr( $vmap[ $lastl ] ) . '"><prosody rate="' . $rate . '">' . $body . '</prosody></voice>'; }
		$body = '';
	};
	foreach ( bdn_np_sentences( $text ) as $s ) {
		$l = preg_match_all( '/[\x{0900}-\x{097F}]/u', $s ) > mb_strlen( $s ) * 0.25 ? $deva : 'en';
		if ( 'auto' !== nova_opt( 'np_lang' ) ) { $l = nova_opt( 'np_lang' ); }
		if ( $len + mb_strlen( $s ) > 2800 && ( '' !== $cur || '' !== $body ) ) { $flush(); $out[] = $cur; $cur = ''; $len = 0; $lastl = ''; }
		if ( $l !== $lastl ) { $flush(); $lastl = $l; }
		$body .= esc_html( $s ) . ' ';
		$len  += mb_strlen( $s );
	}
	$flush();
	if ( '' !== $cur ) { $out[] = $cur; }
	return array_map( function ( $c ) { return '<speak version="1.0" xmlns="http://www.w3.org/2001/10/synthesis" xml:lang="ne-NP">' . $c . '</speak>'; }, $out );
}

function bdn_np_azure( $ssml ) {
	$key = trim( (string) nova_opt( 'np_az_key' ) );
	$reg = sanitize_key( nova_opt( 'np_az_region' ) );
	if ( ! $key || ! $reg ) { return new WP_Error( 'key', 'Azure key र region राख्नुहोस्।' ); }
	$r = wp_remote_post( 'https://' . $reg . '.tts.speech.microsoft.com/cognitiveservices/v1', array(
		'timeout' => 60,
		'headers' => array( 'Ocp-Apim-Subscription-Key' => $key, 'Content-Type' => 'application/ssml+xml', 'X-Microsoft-OutputFormat' => 'audio-24khz-48kbitrate-mono-mp3', 'User-Agent' => 'BDN-Theme' ),
		'body'    => $ssml,
	) );
	if ( is_wp_error( $r ) ) { return $r; }
	$code = (int) wp_remote_retrieve_response_code( $r );
	if ( 200 !== $code ) { return new WP_Error( 'az', 'Azure: HTTP ' . $code . ( 401 === $code ? ' — key वा region मिलेन' : ( 429 === $code ? ' — सीमा नाघ्यो' : '' ) ) ); }
	$m = 'bdn_np_chars_' . wp_date( 'Y_m' );
	update_option( $m, (int) get_option( $m, 0 ) + mb_strlen( wp_strip_all_tags( $ssml ) ), false );
	return wp_remote_retrieve_body( $r );
}

function bdn_np_record( $post_id ) {
	$p = get_post( $post_id );
	if ( ! $p || 'publish' !== $p->post_status ) { return new WP_Error( 'post', 'समाचार भेटिएन।' ); }
	$text = ( nova_opt( 'np_intro' ) ? strtr( nova_opt( 'np_intro' ), array( '{title}' => $p->post_title, '{site}' => get_bloginfo( 'name' ) ) ) . ' ' : '' ) . ( nova_opt( 'np_title' ) ? $p->post_title . '। ' : '' ) . wp_strip_all_tags( strip_shortcodes( $p->post_content ) ) . ( nova_opt( 'np_outro' ) ? ' ' . strtr( nova_opt( 'np_outro' ), array( '{site}' => get_bloginfo( 'name' ) ) ) : '' );
	$text = html_entity_decode( $text, ENT_QUOTES, 'UTF-8' );
	$mp3  = '';
	foreach ( array_slice( bdn_np_ssml_chunks( $text ), 0, 10 ) as $ssml ) {
		$b = bdn_np_azure( $ssml );
		if ( is_wp_error( $b ) ) { update_post_meta( $post_id, 'bdn_np_err', $b->get_error_message() ); return $b; }
		$mp3 .= $b;
	}
	if ( ! function_exists( 'bdn_voice_attach' ) ) { return new WP_Error( 'x', 'Voice Studio फाइल छैन।' ); }
	$old = (int) get_post_meta( $post_id, 'bdn_np_audio', true );
	$aid = bdn_voice_attach( $post_id, $mp3, 'mp3', 'azure' );
	if ( is_wp_error( $aid ) ) { return $aid; }
	if ( $old && $old !== $aid ) { wp_delete_attachment( $old, true ); }
	update_post_meta( $post_id, 'bdn_np_audio', $aid );
	update_post_meta( $post_id, 'bdn_np_hash', bdn_np_hash( $post_id ) );
	delete_post_meta( $post_id, 'bdn_np_err' );
	return $aid;
}
add_action( 'bdn_np_record', 'bdn_np_record' );
add_action( 'save_post', function ( $id, $p ) {
	if ( wp_is_post_revision( $id ) || 'publish' !== $p->post_status || ! nova_opt( 'np_pro' ) || ! nova_opt( 'np_az_auto' ) || ! nova_opt( 'np_az_key' ) || ! bdn_np_eligible( $p ) ) { return; }
	if ( ! wp_next_scheduled( 'bdn_np_record', array( $id ) ) ) { wp_schedule_single_event( time() + 20, 'bdn_np_record', array( $id ) ); }
}, 30, 2 );

/* ======================================================================
 * एडमिन पेज
 * ==================================================================== */


function bdn_np_page() {
	$t    = bdn_np_totals();
	$tabs = array();
	foreach ( bdn_np_tabs() as $k => $v ) { $tabs[ $k ] = $v[0]; }
	bdn_page_open( 'News Reader', 'हरेक समाचारलाई सुन्न मिल्ने अडियो कथा बनाउनुहोस् — नेपाली, हिन्दी र English मा', '🎧', '', array( 'badge' => 'PRO', 'stats' => array( array( bdn_n( $t[0] ), 'जम्मा सुनाइ' ), array( bdn_n( $t[1] ), 'अन्त्यसम्म सुनेका' ), array( bdn_n( $t[2] ) . '%', 'Completion rate' ) ) ) );
	bdn_ui_tabs( $tabs );
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="nova-form" data-dirty-form><input type="hidden" name="action" value="bdn_save"><input type="hidden" name="tool" value="reader">';
	wp_nonce_field( 'bdn_save_reader' );
	foreach ( bdn_np_tabs() as $k => $tab ) {
		echo '<div data-ui-panel="' . esc_attr( $k ) . '">';
		if ( 'look' === $k ) {
			echo '<div class="bu-card"><div class="bu-card__h"><span class="bu-card__i">👁️</span><div><h2>Live preview</h2><p>सेटिङ बदल्दा प्रिभ्यु तुरुन्त बदलिन्छ।</p></div><div class="bu-card__x"><div class="bu-seg" data-no-dirty><label><input type="radio" name="np_pv_bg" value="light" checked data-np-bg><span>Light site</span></label><label><input type="radio" name="np_pv_bg" value="dark" data-np-bg><span>Dark site</span></label></div></div></div><div class="bu-pad"><div class="bnp-pv" data-np-preview><article><small>BUSINESS</small><h3>शेयर बजार लगातार पाँचौँ दिन बढ्यो</h3>' . bdn_reader_player( null, true ) . '<p>बिहीबार कारोबार रकम उल्लेख्य बढ्यो। <mark>विश्लेषकका अनुसार लगानीकर्ताको बढ्दो <em>विश्वास</em> नै यो वृद्धिको कारण हो।</mark> बैंकिङ समूहले नेतृत्व गर्‍यो।</p><i></i><i></i><i class="s"></i></article></div><p class="description">प्रिभ्युको प्ले बटन थिचेर बज्दै गरेको अवस्था हेर्नुहोस्।</p></div></div>';
		}
		foreach ( $tab[1] as $gt => $fields ) {
			$p = explode( '|', $gt, 2 );
			bdn_ui_card_open( $p[0], $p[1] ?? '' );
			foreach ( $fields as $f ) { nova_admin_field( $f ); }
			if ( 'voice' === $k && 0 === strpos( $gt, 'Professional' ) ) {
				$chars = (int) get_option( 'bdn_np_chars_' . wp_date( 'Y_m' ), 0 );
				bdn_ui_row( 'प्रयास गर्नुहोस्', 'माथिको key (वा सुरक्षित भएको) र नेपाली आवाज प्रयोग हुन्छ। यो महिना: <b>' . esc_html( bdn_n( $chars ) ) . '</b> अक्षर रेकर्ड।', '<button type="button" class="button button-primary" data-np-test>▶ Play test</button> <audio data-np-audio controls hidden style="height:36px;vertical-align:middle"></audio> <span data-np-msg class="description"></span>' );
				bdn_ui_row( 'पुराना समाचार रेकर्ड', 'रेकर्ड नभएका पछिल्ला समाचार लाइनमा राख्छ। पहिले सेटिङ सुरक्षित गर्नुहोस्।', '<input type="number" value="20" min="1" max="200" class="small-text" data-np-n data-no-dirty> <button type="button" class="button" data-np-batch>⟳ पछिल्ला समाचार रेकर्ड गर्नुहोस्</button>' );
			}
			if ( 'voice' === $k && 0 === strpos( $gt, 'Browser' ) ) {
				bdn_ui_row( 'Voice tester', 'यो ब्राउजरमा भएका आवाज सुन्नुहोस्। Microsoft Edge मा प्राकृतिक नेपाली (Hemkala, Sagar), Android मा Google नेपाली, Chrome कम्प्युटरमा हिन्दी आवाज हुन्छ।', '<div class="bnp-vt" data-np-vt data-no-dirty><div class="bu-chips" data-vt-chips></div><p><input type="search" placeholder="Filter: ne, hi, en, Google, Microsoft" data-vt-q> <select data-vt-sel></select></p><textarea rows="2" data-vt-text>नमस्ते! यो समाचार रिडरको आवाज परीक्षण हो। Hello — this is how your articles will sound.</textarea><p><button type="button" class="button button-primary" data-vt-play>▶ Play sample</button> <button type="button" class="button" data-vt-stop>■ Stop</button></p></div>' );
			}
			if ( 'labels' === $k ) {
				echo '<div class="nova-field is-wide" style="border-top:0;padding-bottom:0"><div class="nova-field__c">Quick presets: ';
				foreach ( array( 'en' => 'English', 'ne' => 'नेपाली', 'hi' => 'हिन्दी' ) as $pk => $pl ) { echo '<button type="button" class="button button-small" data-np-preset="' . esc_attr( $pk ) . '">' . esc_html( $pl ) . '</button> '; }
				echo '</div></div>';
			}
			bdn_ui_card_close();
		}
		if ( 'stats' === $k ) { bdn_np_stats_html( $t ); }
		if ( 'tools' === $k ) { bdn_np_tools_html(); }
		echo '</div>';
	}
	bdn_ui_savebar( 'Save changes' );
	echo '</form>';
	echo '<script>window.BDN_NP_PRESETS=' . wp_json_encode( bdn_np_label_presets() ) . ';window.BDN_NP={ajax:' . wp_json_encode( admin_url( 'admin-ajax.php' ) ) . ',nonce:' . wp_json_encode( wp_create_nonce( 'bdn_np' ) ) . '};</script>';
	bdn_page_close();
}

function bdn_np_stats_html( $t ) {
	bdn_ui_stats( array( array( bdn_n( $t[0] ), 'Total listens', '🎧' ), array( bdn_n( $t[1] ), 'Listened to the end', '🏁' ), array( bdn_n( $t[2] ) . '%', 'Completion rate', '📈' ), array( bdn_n( $t[3] ), 'Last 7 days', '🗓️' ) ) );
	$d   = (array) get_option( 'bdn_np_daily', array() );
	$max = 1;
	$row = array();
	for ( $i = 29; $i >= 0; $i-- ) { $k = wp_date( 'Y-m-d', strtotime( "-$i days" ) ); $v = (int) ( $d[ $k ][0] ?? 0 ); $row[ $k ] = $v; $max = max( $max, $v ); }
	bdn_ui_card_open( 'Listens per day', 'पछिल्ला ३० दिन', '📅' );
	echo '<div class="bu-pad"><div class="bu-bars">';
	foreach ( $row as $k => $v ) { echo '<i data-v="' . (int) $v . '" style="height:' . (int) round( $v * 100 / $max ) . '%" title="' . esc_attr( $k . ': ' . $v ) . '"></i>'; }
	echo '</div><div class="bu-bars__x"><span>' . esc_html( wp_date( 'M j', strtotime( '-29 days' ) ) ) . '</span><span>आज</span></div></div>';
	bdn_ui_card_close();
	$q = new WP_Query( array( 'post_type' => 'any', 'posts_per_page' => 15, 'meta_key' => 'bdn_np_plays', 'orderby' => 'meta_value_num', 'order' => 'DESC', 'no_found_rows' => true ) );
	bdn_ui_card_open( 'Most listened articles', 'सबै समय', '⭐' );
	echo '<div class="bdn-tablewrap"><table class="widefat bdn-table"><thead><tr><th>#</th><th>Article</th><th>Listens</th><th>To the end</th><th>Completion</th></tr></thead><tbody>';
	if ( ! $q->posts ) { echo '<tr><td colspan="5">अहिलेसम्म कसैले सुनेको छैन।</td></tr>'; }
	foreach ( $q->posts as $i => $p ) {
		$pl = (int) get_post_meta( $p->ID, 'bdn_np_plays', true );
		$dn = (int) get_post_meta( $p->ID, 'bdn_np_done', true );
		$pc = $pl ? min( 100, (int) round( $dn * 100 / $pl ) ) : 0;
		echo '<tr><td>' . (int) ( $i + 1 ) . '</td><td><b>' . esc_html( get_the_title( $p ) ) . '</b> <a href="' . esc_url( get_permalink( $p ) ) . '" target="_blank">View ↗</a></td><td>' . esc_html( bdn_n( $pl ) ) . '</td><td>' . esc_html( bdn_n( $dn ) ) . '</td><td><div class="bu-meter"><i style="width:' . (int) $pc . '%"></i></div><small>' . (int) $pc . '%</small></td></tr>';
	}
	echo '</tbody></table></div><div class="bu-pad"><button type="submit" class="button is-danger" formaction="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_np_clear' ), 'bdn_np_clear' ) ) . '" onclick="return confirm(\'सबै तथ्यांक मेटाउने?\')">Clear statistics</button></div>';
	bdn_ui_card_close();
}

function bdn_np_tools_html() {
	bdn_ui_card_open( 'Place the player anywhere', 'Position "Manual" छानेको बेला वा छानिएका किसिमबाहिरका सामग्रीमा', '[/]' );
	foreach ( array( array( 'Shortcode', '[bdn_reader]' ), array( 'Theme template', "<?php if ( function_exists( 'bdn_reader_player' ) ) echo bdn_reader_player(); ?>" ), array( 'Keep a block silent', 'bdn-no-read' ) ) as $r ) {
		bdn_ui_row( $r[0], '', '<code>' . esc_html( $r[1] ) . '</code> <button type="button" class="button button-small" data-copy="' . esc_attr( $r[1] ) . '">Copy</button>' );
	}
	bdn_ui_card_close();
	$ex = array();
	foreach ( array_keys( bdn_np_defaults() ) as $k ) { if ( 'np_az_key' !== $k ) { $ex[ $k ] = nova_opt( $k ); } }
	echo '<div class="bu-grid2">';
	bdn_ui_card_open( 'Export settings', 'यो JSON कपी गरेर अर्को साइटमा लैजानुहोस्।', '⬇️' );
	echo '<div class="bu-pad"><textarea rows="8" class="large-text code" readonly data-no-dirty>' . esc_textarea( wp_json_encode( $ex, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE ) ) . '</textarea><p><button type="button" class="button" data-copy="' . esc_attr( wp_json_encode( $ex, JSON_UNESCAPED_UNICODE ) ) . '">📋 Copy JSON</button></p></div>';
	bdn_ui_card_close();
	bdn_ui_card_open( 'Import settings', 'BDN News Reader बाट निर्यात गरेको JSON टाँस्नुहोस्।', '⬆️' );
	echo '<div class="bu-pad"><textarea rows="8" class="large-text code" name="np_import" placeholder="{ … }" data-no-dirty></textarea><p><button type="submit" class="button" formaction="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_np_import' ), 'bdn_np_import' ) ) . '">⬆ Import</button></p></div>';
	bdn_ui_card_close();
	echo '</div>';
	bdn_ui_card_open( 'Restore defaults', 'यो पेजका सबै सेटिङ पूर्वनिर्धारितमा; तथ्यांक र समाचारका आफ्नै विकल्प रहन्छन्।', '↺' );
	echo '<div class="bu-pad"><button type="submit" class="button is-danger" formaction="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_np_reset' ), 'bdn_np_reset' ) ) . '" onclick="return confirm(\'सेटिङ रिसेट गर्ने?\')">Reset settings</button></div>';
	bdn_ui_card_close();
}

add_action( 'admin_post_bdn_np_import', function () {
	check_admin_referer( 'bdn_np_import' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$j   = json_decode( wp_unslash( $_POST['np_import'] ?? '' ), true ); // phpcs:ignore
	$out = array();
	if ( is_array( $j ) ) {
		$fields = array();
		foreach ( bdn_fields( 'reader' ) as $fs ) { foreach ( $fs as $f ) { $fields[ $f[0] ] = $f; } }
		foreach ( $j as $k => $v ) {
			if ( isset( $fields[ $k ] ) && 'np_az_key' !== $k ) { $s = nova_sanitize_field( $fields[ $k ], array( $k => 'checks' === $fields[ $k ][1] ? explode( ',', (string) $v ) : $v ) ); if ( null !== $s ) { $out[ $k ] = $s; } }
		}
	}
	if ( $out ) { nova_update_opts( $out ); }
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-reader&bdn_msg=' . rawurlencode( $out ? count( $out ) . ' सेटिङ आयात भयो।' : 'JSON मिलेन।' ) . '#tools' ) );
	exit;
} );
add_action( 'admin_post_bdn_np_reset', function () {
	check_admin_referer( 'bdn_np_reset' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$d = bdn_np_defaults();
	unset( $d['np_az_key'] );
	nova_update_opts( $d );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-reader&bdn_msg=' . rawurlencode( 'रिसेट भयो।' ) ) );
	exit;
} );
add_action( 'admin_post_bdn_np_clear', function () {
	check_admin_referer( 'bdn_np_clear' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	delete_post_meta_by_key( 'bdn_np_plays' );
	delete_post_meta_by_key( 'bdn_np_done' );
	delete_option( 'bdn_np_daily' );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-reader&bdn_msg=' . rawurlencode( 'तथ्यांक मेटियो।' ) . '#stats' ) );
	exit;
} );

add_action( 'wp_ajax_bdn_np', function () {
	check_ajax_referer( 'bdn_np', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( 'अनुमति छैन।' ); }
	$do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) ); // phpcs:ignore
	if ( 'test' === $do ) {
		$k = trim( sanitize_text_field( wp_unslash( $_POST['key'] ?? '' ) ) ); // phpcs:ignore
		$r = sanitize_key( wp_unslash( $_POST['region'] ?? '' ) ); // phpcs:ignore
		$f = function ( $o ) use ( $k, $r ) { if ( $k ) { $o['np_az_key'] = $k; } if ( $r ) { $o['np_az_region'] = $r; } return $o; };
		add_filter( 'nova_opts_loaded', $f, 99 );
		nova_opt( 'flush' );
		$b = bdn_np_azure( bdn_np_ssml_chunks( 'नमस्ते! यो ' . get_bloginfo( 'name' ) . ' को समाचार वाचकको आवाज परीक्षण हो।' )[0] );
		remove_filter( 'nova_opts_loaded', $f, 99 );
		if ( is_wp_error( $b ) ) { wp_send_json_error( $b->get_error_message() ); }
		wp_send_json_success( array( 'src' => 'data:audio/mpeg;base64,' . base64_encode( $b ) ) );
	}
	if ( 'batch' === $do ) {
		if ( ! nova_opt( 'np_az_key' ) ) { wp_send_json_error( 'पहिले Azure key राखेर सुरक्षित गर्नुहोस्।' ); }
		$n   = max( 1, min( 200, absint( $_POST['n'] ?? 20 ) ) ); // phpcs:ignore
		$ids = get_posts( array( 'post_type' => array_filter( explode( ',', (string) nova_opt( 'np_types' ) ) ), 'posts_per_page' => $n, 'fields' => 'ids' ) );
		$q   = 0;
		foreach ( $ids as $i => $id ) {
			if ( (string) get_post_meta( $id, 'bdn_np_hash', true ) === bdn_np_hash( $id ) ) { continue; }
			wp_schedule_single_event( time() + 10 + $i * 15, 'bdn_np_record', array( (int) $id ) );
			$q++;
		}
		wp_send_json_success( array( 'msg' => bdn_n( $q ) . ' समाचार लाइनमा राखियो; केही मिनेटमा रेकर्ड हुन्छन्।' ) );
	}
	wp_send_json_error( 'मिलेन।' );
} );

/* सम्पादकको साइडबार: यो समाचारमा प्लेयर */
add_action( 'add_meta_boxes', function () {
	if ( ! bdn_tool_on( 'reader' ) ) { return; }
	foreach ( array_filter( explode( ',', (string) nova_opt( 'np_types' ) ) ) as $pt ) {
		add_meta_box( 'bdn-np', '🎧 News Reader', function ( $post ) {
			wp_nonce_field( 'bdn_np_mb', 'bdn_np_mb' );
			$m = get_post_meta( $post->ID, 'bdn_np', true );
			$l = get_post_meta( $post->ID, 'bdn_np_lang', true );
			echo '<p><label>प्लेयर<br><select name="bdn_np" style="width:100%"><option value="">पूर्वनिर्धारित</option><option value="always"' . selected( $m, 'always', false ) . '>सधैँ देखाउने</option><option value="never"' . selected( $m, 'never', false ) . '>यो समाचारमा नदेखाउने</option></select></label></p>';
			echo '<p><label>भाषा<br><select name="bdn_np_lang" style="width:100%"><option value="">पूर्वनिर्धारित</option><option value="auto"' . selected( $l, 'auto', false ) . '>Auto-detect</option><option value="ne"' . selected( $l, 'ne', false ) . '>नेपाली</option><option value="hi"' . selected( $l, 'hi', false ) . '>हिन्दी</option><option value="en"' . selected( $l, 'en', false ) . '>English</option></select></label></p>';
			$e = get_post_meta( $post->ID, 'bdn_np_err', true );
			if ( nova_opt( 'np_pro' ) ) { echo '<p class="description">' . ( get_post_meta( $post->ID, 'bdn_np_audio', true ) ? '✅ Professional आवाज रेकर्ड भएको छ।' : ( $e ? '⚠️ ' . esc_html( $e ) : 'प्रकाशनपछि आवाज आफैँ रेकर्ड हुन्छ।' ) ) . '</p>'; }
			echo '<p class="description">तथ्यांक: ' . esc_html( bdn_n( (int) get_post_meta( $post->ID, 'bdn_np_plays', true ) ) ) . ' पटक सुनियो।</p>';
		}, $pt, 'side', 'low' );
	}
} );
add_action( 'save_post', function ( $id ) {
	if ( ! isset( $_POST['bdn_np_mb'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bdn_np_mb'] ) ), 'bdn_np_mb' ) || ! current_user_can( 'edit_post', $id ) ) { return; }
	foreach ( array( 'bdn_np' => array( '', 'always', 'never' ), 'bdn_np_lang' => array( '', 'auto', 'ne', 'hi', 'en' ) ) as $k => $ok ) {
		$v = sanitize_key( wp_unslash( $_POST[ $k ] ?? '' ) );
		if ( in_array( $v, $ok, true ) && $v ) { update_post_meta( $id, $k, $v ); } else { delete_post_meta( $id, $k ); }
	}
}, 9 );

add_action( 'admin_enqueue_scripts', function () {
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
	if ( 'bdn-reader' !== $pg ) { return; }
	wp_enqueue_style( 'bdn-reader', NOVA_URI . '/assets/css/bdn-reader.css', array(), nova_asset_ver( 'assets/css/bdn-reader.css' ) );
	wp_enqueue_script( 'bdn-reader', NOVA_URI . '/assets/js/bdn-reader.js', array(), nova_asset_ver( 'assets/js/bdn-reader.js' ), true );
} );
