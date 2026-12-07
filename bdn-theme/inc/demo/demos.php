<?php
/**
 * थप डेमो: रंग, अक्षर, हेडर/मेनु/कार्ड शैली र गृहपृष्ठका खण्ड सहितका तयारी साइट।
 * नोभा इन्क, मिडनाइट प्रो, हिमाल ब्लु, सम्पादकीय सेरिफ, ग्रिन भ्याली (options.php) + यहाँका २२।
 * खण्डमा {slug|n}: त्यो slug को श्रेणी भए त्यही, नभए n औं ठूलो श्रेणी।
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * $c: brand, accent, ink, paper, card, muted, line, head, nav, nav_text, foot, foot_text [, d_paper, d_card, d_line]
 * $f: display, head, body
 * $l: header, nav, card, radius, sec, single, archive, dark, weight [, ratio]
 */
function bdn_demo_make( $name, $desc, $cat, $c, $f, $l, $sections ) {
	$set = array(
		'c_brand' => $c[0], 'c_accent' => $c[1], 'c_ink' => $c[2], 'c_paper' => $c[3], 'c_card' => $c[4], 'c_muted' => $c[5], 'c_line' => $c[6],
		'c_head' => $c[7], 'c_nav' => $c[8], 'c_nav_text' => $c[9], 'c_foot' => $c[10], 'c_foot_text' => $c[11],
		'font_display' => $f[0], 'font_head' => $f[1], 'font_body' => $f[2],
		'header_layout' => $l[0], 'nav_style' => $l[1], 'card_style' => $l[2], 'radius' => $l[3], 'sec_style' => $l[4],
		'single_layout' => $l[5], 'archive_layout' => $l[6], 'dark_mode' => $l[7], 'title_weight' => $l[8],
	);
	if ( isset( $c[12] ) ) { $set['d_paper'] = $c[12]; $set['d_card'] = $c[13]; $set['d_line'] = $c[14]; }
	if ( isset( $l[9] ) ) { $set['ratio'] = $l[9]; }
	return array( 'name' => $name, 'desc' => $desc, 'cat' => $cat, 'sw' => array( $c[3], $c[8], $c[0], $c[1] ), 'set' => $set, 'sections' => $sections );
}

function bdn_demo_extra() {
	$H  = function ( $n = 2 ) { return array( 'type' => 'headlines', 'count' => $n, 'featured' => 1 ); };
	$nl = array( 'type' => 'newsletter' );
	return array(
		'gorkha' => bdn_demo_make( 'गोर्खा दैनिक', 'सिन्दूरे रातो र गाढा नीलो — राष्ट्रिय दैनिकको गम्भीर रूप।', 'राष्ट्रिय',
			array( '#C8102E', '#003893', '#111827', '#F7F7F5', '#FFFFFF', '#6B7280', '#E5E7EB', '#FFFFFF', '#003893', '#FFFFFF', '#0A1F44', '#C7D2E8' ),
			array( 'mukta', 'mukta', 'noto-sans' ), array( 'classic', 'dark', 'bordered', 8, 'bar', 'classic', 'magazine', 'toggle', 800 ),
			array( $H( 3 ), array( 'type' => 'bento', 'title' => 'ताजा समाचार', 'cat' => '{samachar|1}', 'more' => 1 ), array( 'type' => 'ad', 'slot' => 'home_1' ), array( 'type' => 'lead_list', 'cat' => '{rajniti|2}', 'count' => 5, 'more' => 1 ), array( 'type' => 'columns', 'cats' => '{artha|3},{khelkud|4},{prabidhi|5}', 'count' => 4 ), array( 'type' => 'opinion', 'cat' => '{bichar|6}', 'count' => 3, 'style' => 'tint' ), array( 'type' => 'video', 'title' => 'भिडियो', 'count' => 4 ), array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5 ), array( 'type' => 'data', 'title' => 'आजको डाटा', 'style' => 'tint' ), array( 'type' => 'rashifal', 'title' => 'आजको राशिफल' ) ) ),
		'janata' => bdn_demo_make( 'जनता पोर्टल', 'सेतो, सफा र छिटो — उज्यालो मेनु, रातो-नीलो लिंक।', 'राष्ट्रिय',
			array( '#B91C1C', '#1D4ED8', '#111827', '#FFFFFF', '#FFFFFF', '#6B7280', '#E5E7EB', '#FFFFFF', '#FFFFFF', '#111827', '#111827', '#D1D5DB' ),
			array( 'mukta', 'mukta', 'noto-sans' ), array( 'classic', 'light', 'flat', 6, 'underline', 'classic', 'list', 'toggle', 700 ),
			array( $H( 3 ), array( 'type' => 'list_side', 'title' => 'भर्खरै', 'count' => 8 ), array( 'type' => 'columns', 'cats' => '{rajniti|1},{artha|2},{samaj|3}', 'count' => 4 ), array( 'type' => 'grid', 'cat' => '{khelkud|4}', 'count' => 4, 'cols' => 4, 'more' => 1 ), array( 'type' => 'opinion', 'cat' => '{bichar|5}', 'count' => 3 ), array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5 ) ) ),
		'chhapa' => bdn_demo_make( 'छापा पत्रिका', 'पत्रिकाको पाना जस्तो: क्रिम कागज, सेरिफ अक्षर, ई-पेपर।', 'राष्ट्रिय',
			array( '#1F2937', '#B91C1C', '#111111', '#F8F5EE', '#FFFDF7', '#5F5A50', '#DDD4C2', '#F8F5EE', '#111111', '#FFFFFF', '#111111', '#CFC6B3' ),
			array( 'rozha', 'martel', 'noto-serif' ), array( 'center', 'dark', 'flat', 0, 'minimal', 'centered', 'list', 'toggle', 800 ),
			array( $H( 3 ), array( 'type' => 'columns', 'cats' => '{rajniti|1},{artha|2},{bishwa|3},{khelkud|4}', 'count' => 4 ), array( 'type' => 'lead_list', 'cat' => '{samaj|5}', 'count' => 5 ), array( 'type' => 'opinion', 'cat' => '{bichar|6}', 'count' => 4, 'style' => 'tint' ), array( 'type' => 'epaper', 'title' => 'आजको छापा' ), array( 'type' => 'list_side', 'title' => 'अरू समाचार', 'count' => 6 ) ) ),
		'breakinglive' => bdn_demo_make( 'ब्रेकिङ लाइभ', 'कालो र रातो — मिनेट-मिनेट अपडेट, AI ब्रिफिङ र ट्रेन्डिङ।', 'अनलाइन',
			array( '#DC2626', '#FBBF24', '#0A0A0A', '#F5F5F4', '#FFFFFF', '#57534E', '#E7E5E4', '#0A0A0A', '#DC2626', '#FFFFFF', '#0A0A0A', '#A8A29E' ),
			array( 'khand', 'khand', 'noto-sans' ), array( 'bold', 'brand', 'flat', 4, 'block', 'classic', 'list', 'toggle', 800 ),
			array( $H( 2 ), array( 'type' => 'ai_brief', 'title' => 'AI ब्रिफिङ' ), array( 'type' => 'list_side', 'title' => 'भर्खरै', 'count' => 10 ), array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5, 'style' => 'tint' ), array( 'type' => 'grid', 'cat' => '{samachar|1}', 'count' => 8, 'cols' => 4, 'more' => 1 ), array( 'type' => 'bdn_poll', 'title' => 'जनमत' ) ) ),
		'aqua' => bdn_demo_make( 'हिमाली एक्वा', 'ताजा टिल-नीलो र हरियो — युवा अनलाइन पोर्टल।', 'अनलाइन',
			array( '#0891B2', '#84CC16', '#082F35', '#F0FAFB', '#FFFFFF', '#4F6E73', '#D2EBEE', '#FFFFFF', '#0891B2', '#FFFFFF', '#052A30', '#B8DCE1' ),
			array( 'anek', 'anek', 'mukta' ), array( 'compact', 'brand', 'soft', 16, 'bar', 'split', 'grid', 'toggle', 700 ),
			array( array( 'type' => 'bento', 'title' => '', 'count' => 5 ), array( 'type' => 'stories', 'title' => 'स्टोरी', 'count' => 10 ), array( 'type' => 'grid', 'cat' => '{samachar|1}', 'count' => 6, 'cols' => 3, 'more' => 1 ), array( 'type' => 'slider', 'title' => 'सम्पादकको रोजाइ', 'count' => 6 ), array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5 ), $nl ) ),
		'sandhya' => bdn_demo_make( 'सन्ध्या डार्क', 'सधैँ डार्क, गुलाबी-बैजनी चमक — राति पढिने साइट।', 'अनलाइन',
			array( '#F472B6', '#818CF8', '#0E0B16', '#F6F4FA', '#FFFFFF', '#6E6880', '#E6E1F0', '#0E0B16', '#0E0B16', '#EDE9F6', '#08060E', '#A49DB8', '#0E0B16', '#191427', '#2A2340' ),
			array( 'anek', 'anek', 'noto-sans' ), array( 'bold', 'glass', 'elevated', 18, 'pill', 'hero', 'grid', 'dark', 700 ),
			array( array( 'type' => 'bento', 'title' => '', 'count' => 5 ), array( 'type' => 'ai_brief', 'title' => 'आजका मुख्य कुरा' ), array( 'type' => 'slider', 'title' => 'छानिएका', 'count' => 6 ), array( 'type' => 'grid', 'cat' => '{samachar|1}', 'count' => 6, 'cols' => 3 ), array( 'type' => 'gallery', 'title' => 'फोटो कथा', 'count' => 4, 'style' => 'dark' ), $nl ) ),
		'mono' => bdn_demo_make( 'मिनिमल मोनो', 'कालो-सेतो मात्र, धेरै खाली ठाउँ — सबैभन्दा छिटो।', 'अनलाइन',
			array( '#111111', '#9CA3AF', '#111111', '#FFFFFF', '#FFFFFF', '#6B6B6B', '#E5E5E5', '#FFFFFF', '#FFFFFF', '#111111', '#111111', '#BDBDBD' ),
			array( 'noto-serif', 'noto-serif', 'noto-sans' ), array( 'center', 'light', 'flat', 0, 'minimal', 'centered', 'list', 'toggle', 700 ),
			array( $H( 1 ), array( 'type' => 'grid', 'title' => 'ताजा', 'count' => 12, 'cols' => 3 ), $nl ) ),
		'khelkud' => bdn_demo_make( 'खेल मैदान', 'हरियो मैदान र सुन्तला ऊर्जा — खेलकुद समाचार र भिडियो।', 'विषयगत',
			array( '#16A34A', '#F97316', '#0B1A10', '#F3F7F2', '#FFFFFF', '#5B6B60', '#DCE7DD', '#0B1A10', '#0B1A10', '#FFFFFF', '#06110A', '#B7C9BC' ),
			array( 'khand', 'khand', 'mukta' ), array( 'bold', 'dark', 'elevated', 12, 'block', 'hero', 'grid', 'toggle', 700, '16/9' ),
			array( $H( 2 ), array( 'type' => 'video', 'title' => 'खेल भिडियो', 'count' => 5 ), array( 'type' => 'grid', 'cat' => '{khelkud|1}', 'count' => 8, 'cols' => 4, 'more' => 1 ), array( 'type' => 'slider', 'title' => 'मुख्य खेल', 'cat' => '{khelkud|1}', 'count' => 6 ), array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5 ), array( 'type' => 'gallery', 'title' => 'फोटो', 'count' => 4, 'style' => 'dark' ), array( 'type' => 'bdn_poll', 'title' => 'तपाईंको भविष्यवाणी' ) ) ),
		'glam' => bdn_demo_make( 'मनोरञ्जन ग्ल्याम', 'गुलाबी-बैजनी ग्ल्याम — फिल्म, संगीत, स्टोरी र फोटो।', 'विषयगत',
			array( '#DB2777', '#A855F7', '#1F1022', '#FFF7FB', '#FFFFFF', '#7A5C72', '#F5D9EA', '#FFFFFF', '#1F1022', '#FFFFFF', '#1F1022', '#E9CFE0' ),
			array( 'baloo', 'baloo', 'mukta' ), array( 'center', 'dark', 'soft', 22, 'pill', 'hero', 'grid', 'toggle', 700, '4/3' ),
			array( array( 'type' => 'stories', 'title' => '', 'count' => 12 ), array( 'type' => 'bento', 'title' => 'ताजा', 'cat' => '{manoranjan|1}', 'count' => 5 ), array( 'type' => 'gallery', 'title' => 'फोटो कथा', 'count' => 4, 'style' => 'dark' ), array( 'type' => 'videos', 'title' => 'भिडियो', 'count' => 8 ), array( 'type' => 'grid', 'cat' => '{manoranjan|1}', 'count' => 6, 'cols' => 3, 'more' => 1 ), array( 'type' => 'trending', 'title' => 'चर्चामा', 'count' => 5 ) ) ),
		'techpulse' => bdn_demo_make( 'टेक पल्स', 'बैजनी र साइन — प्रविधि, AI र स्टार्टअप।', 'विषयगत',
			array( '#7C3AED', '#06B6D4', '#0F0B1E', '#F5F3FF', '#FFFFFF', '#6B6488', '#E4DEFA', '#0F0B1E', '#0F0B1E', '#EDE9FE', '#0A0716', '#B9B2D6' ),
			array( 'anek', 'anek', 'noto-sans' ), array( 'bold', 'glass', 'elevated', 16, 'pill', 'split', 'grid', 'toggle', 700 ),
			array( $H( 2 ), array( 'type' => 'ai_brief', 'title' => 'AI ब्रिफिङ' ), array( 'type' => 'grid', 'cat' => '{prabidhi|1}', 'count' => 6, 'cols' => 3, 'more' => 1 ), array( 'type' => 'videos', 'title' => 'टेक भिडियो', 'count' => 4 ), array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5 ), $nl ) ),
		'bazaar' => bdn_demo_make( 'अर्थ बजार', 'गाढा टिल र सुनौलो — अर्थ, बजार, शेयर र डाटा।', 'विषयगत',
			array( '#0F766E', '#CA8A04', '#0B1F1D', '#F4F8F7', '#FFFFFF', '#58706C', '#D9E6E3', '#FFFFFF', '#0B1F1D', '#FFFFFF', '#072320', '#BFD6D1' ),
			array( 'mukta', 'mukta', 'noto-sans' ), array( 'classic', 'dark', 'bordered', 6, 'underline', 'classic', 'list', 'toggle', 700 ),
			array( $H( 2 ), array( 'type' => 'data', 'title' => 'आजको बजार' ), array( 'type' => 'lead_list', 'cat' => '{artha|1}', 'count' => 5, 'more' => 1 ), array( 'type' => 'columns', 'cats' => '{bank|2},{share|3},{udyog|4}', 'count' => 4 ), array( 'type' => 'opinion', 'cat' => '{bichar|5}', 'count' => 3, 'style' => 'tint' ), array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5 ), $nl ) ),
		'vichar' => bdn_demo_make( 'विचार मञ्च', 'सेरिफ अक्षर, क्रिम पाना — विचार, लेख र साहित्य।', 'विषयगत',
			array( '#1E3A8A', '#B45309', '#1A1814', '#FAF7F0', '#FFFDF8', '#6C665B', '#E8E0D0', '#FAF7F0', '#FAF7F0', '#1A1814', '#1A1814', '#D6CEBF' ),
			array( 'martel', 'martel', 'noto-serif' ), array( 'center', 'light', 'flat', 2, 'minimal', 'centered', 'list', 'toggle', 800 ),
			array( $H( 1 ), array( 'type' => 'opinion', 'cat' => '{bichar|1}', 'count' => 6, 'more' => 1 ), array( 'type' => 'feature', 'title' => 'विशेष', 'cat' => '{feature|2}' ), array( 'type' => 'lead_list', 'cat' => '{sahitya|3}', 'count' => 5 ), array( 'type' => 'list_side', 'title' => 'अरू लेख', 'count' => 6 ), $nl ) ),
		'dharma' => bdn_demo_make( 'धर्म र ज्योतिष', 'केसरी र सुनौलो — पञ्चाङ्ग, पात्रो, राशिफल र कुण्डली मिलान।', 'विषयगत',
			array( '#C2410C', '#CA8A04', '#2A160B', '#FFF8EE', '#FFFDF7', '#7C6450', '#F0DDC4', '#FFF8EE', '#7C2D12', '#FFF5E6', '#2A160B', '#EBD8C0' ),
			array( 'laila', 'laila', 'mukta' ), array( 'center', 'brand', 'bordered', 14, 'underline', 'centered', 'magazine', 'toggle', 700 ),
			array( array( 'type' => 'panchang', 'title' => 'आजको पञ्चाङ्ग' ), array( 'type' => 'rashifal', 'title' => 'आजको राशिफल', 'style' => 'tint' ), $H( 2 ), array( 'type' => 'patro', 'title' => 'नेपाली पात्रो' ), array( 'type' => 'kundali', 'title' => 'कुण्डली मिलान', 'style' => 'tint' ), array( 'type' => 'grid', 'cat' => '{dharma|1}', 'count' => 6, 'cols' => 3, 'more' => 1 ), array( 'type' => 'opinion', 'cat' => '{bichar|2}', 'count' => 3 ) ) ),
		'shiksha' => bdn_demo_make( 'शिक्षा पोर्टल', 'नीलो र हरियो — परीक्षा, नतिजा, छात्रवृत्ति र क्याम्पस।', 'विषयगत',
			array( '#2563EB', '#10B981', '#0F172A', '#F5F8FF', '#FFFFFF', '#5B6478', '#DCE4F5', '#FFFFFF', '#1E3A8A', '#FFFFFF', '#0F1D45', '#C3CDEA' ),
			array( 'hind', 'hind', 'noto-sans' ), array( 'classic', 'dark', 'soft', 14, 'bar', 'classic', 'grid', 'toggle', 700 ),
			array( $H( 2 ), array( 'type' => 'bento', 'title' => 'ताजा', 'cat' => '{shiksha|1}', 'count' => 5 ), array( 'type' => 'grid', 'cat' => '{shiksha|1}', 'count' => 8, 'cols' => 4, 'more' => 1 ), array( 'type' => 'columns', 'cats' => '{pariksha|2},{natija|3},{chhatrabritti|4}', 'count' => 4 ), array( 'type' => 'list_side', 'title' => 'सूचना', 'count' => 6 ), $nl ) ),
		'swasthya' => bdn_demo_make( 'स्वास्थ्य खबर', 'टिल र गुलाबी — स्वास्थ्य, पोषण र जीवन।', 'विषयगत',
			array( '#0D9488', '#F43F5E', '#0B1F1E', '#F2FBF9', '#FFFFFF', '#557370', '#D3EDE8', '#FFFFFF', '#0D9488', '#FFFFFF', '#06302C', '#BDE3DC' ),
			array( 'mukta', 'mukta', 'noto-sans' ), array( 'compact', 'brand', 'soft', 20, 'pill', 'split', 'grid', 'toggle', 700 ),
			array( $H( 2 ), array( 'type' => 'grid', 'cat' => '{swasthya|1}', 'count' => 6, 'cols' => 3, 'more' => 1 ), array( 'type' => 'feature', 'title' => 'विशेष', 'cat' => '{feature|2}' ), array( 'type' => 'opinion', 'cat' => '{bichar|3}', 'count' => 3, 'style' => 'tint' ), array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5 ), $nl ) ),
		'yatra' => bdn_demo_make( 'यात्रा र पर्यटन', 'आकाशे नीलो र सूर्यास्त सुन्तला — ठूला फोटो र कथा।', 'विषयगत',
			array( '#0284C7', '#F97316', '#0B1B26', '#F3F9FD', '#FFFFFF', '#557080', '#D6E8F3', '#FFFFFF', '#0B1B26', '#FFFFFF', '#06131C', '#BCD3E0' ),
			array( 'baloo', 'baloo', 'noto-sans' ), array( 'center', 'glass', 'elevated', 24, 'block', 'hero', 'grid', 'toggle', 700, '3/2' ),
			array( array( 'type' => 'bento', 'title' => '', 'count' => 5 ), array( 'type' => 'gallery', 'title' => 'फोटो यात्रा', 'count' => 4, 'style' => 'dark' ), array( 'type' => 'slider', 'title' => 'घुम्ने ठाउँ', 'count' => 6 ), array( 'type' => 'feature', 'title' => 'यात्रा कथा', 'cat' => '{feature|1}' ), array( 'type' => 'grid', 'cat' => '{paryatan|1}', 'count' => 6, 'cols' => 3, 'more' => 1 ), array( 'type' => 'stories', 'title' => 'स्टोरी', 'count' => 10 ) ) ),
		'krishi' => bdn_demo_make( 'कृषि र गाउँ', 'हरियो र माटो रङ — कृषि, बजार भाउ र गाउँका कथा।', 'विषयगत',
			array( '#65A30D', '#A16207', '#1A2010', '#F7F9F1', '#FFFFFF', '#66705A', '#E1E8D2', '#FFFFFF', '#365314', '#FFFFFF', '#1A2E05', '#D2E0BC' ),
			array( 'mukta', 'mukta', 'mukta' ), array( 'classic', 'dark', 'bordered', 10, 'bar', 'classic', 'magazine', 'toggle', 700 ),
			array( $H( 2 ), array( 'type' => 'lead_list', 'cat' => '{krishi|1}', 'count' => 5, 'more' => 1 ), array( 'type' => 'columns', 'cats' => '{krishi|1},{pashupalan|2},{bazar|3}', 'count' => 4 ), array( 'type' => 'data', 'title' => 'बजार भाउ' ), array( 'type' => 'patro', 'title' => 'पात्रो' ), array( 'type' => 'grid', 'cat' => '{samaj|4}', 'count' => 6, 'cols' => 3 ) ) ),
		'jiwanshaili' => bdn_demo_make( 'जीवनशैली', 'गुलाफी र क्रिम — फेसन, खाना, सम्बन्ध र घर।', 'विषयगत',
			array( '#E11D48', '#F59E0B', '#22121A', '#FFF5F7', '#FFFFFF', '#7D6470', '#F7D9E1', '#FFF5F7', '#FFF5F7', '#22121A', '#22121A', '#EBCDD6' ),
			array( 'laila', 'laila', 'noto-sans' ), array( 'center', 'light', 'soft', 26, 'minimal', 'centered', 'grid', 'toggle', 600, '4/3' ),
			array( array( 'type' => 'bento', 'title' => '', 'count' => 5 ), array( 'type' => 'stories', 'title' => 'स्टोरी', 'count' => 10 ), array( 'type' => 'gallery', 'title' => 'फोटो', 'count' => 4 ), array( 'type' => 'grid', 'cat' => '{jiwanshaili|1}', 'count' => 6, 'cols' => 3, 'more' => 1 ), array( 'type' => 'feature', 'title' => 'विशेष', 'cat' => '{feature|2}' ), $nl ) ),
		'pradesh' => bdn_demo_make( 'प्रदेश खबर', 'इँटा रातो र पहेँलो — स्थानीय र प्रदेश समाचार।', 'स्थानीय',
			array( '#9A3412', '#EAB308', '#1C1410', '#FBF8F4', '#FFFFFF', '#6F625A', '#EADFD3', '#FFFFFF', '#9A3412', '#FFFFFF', '#2A1810', '#E3D3C6' ),
			array( 'mukta', 'mukta', 'mukta' ), array( 'compact', 'brand', 'soft', 12, 'bar', 'classic', 'magazine', 'toggle', 700 ),
			array( $H( 3 ), array( 'type' => 'list_side', 'title' => 'प्रदेश', 'cat' => '{pradesh|1}', 'count' => 6, 'more' => 1 ), array( 'type' => 'columns', 'cats' => '{samaj|2},{rajniti|3},{artha|4}', 'count' => 4 ), array( 'type' => 'grid', 'cat' => '{samachar|5}', 'count' => 6, 'cols' => 3 ), array( 'type' => 'patro', 'title' => 'पात्रो' ), array( 'type' => 'rashifal', 'title' => 'राशिफल', 'style' => 'tint' ) ) ),
		'pravas' => bdn_demo_make( 'प्रवास खबर', 'नीलो र सुनौलो — विदेशमा रहेका नेपालीका समाचार र विनिमय दर।', 'स्थानीय',
			array( '#1D4ED8', '#F59E0B', '#0B132B', '#F4F6FB', '#FFFFFF', '#5A6378', '#DEE3EF', '#FFFFFF', '#0B132B', '#FFFFFF', '#070D1F', '#BFC7DB' ),
			array( 'anek', 'anek', 'noto-sans' ), array( 'classic', 'dark', 'soft', 14, 'underline', 'classic', 'magazine', 'toggle', 700 ),
			array( $H( 2 ), array( 'type' => 'data', 'title' => 'आजको विनिमय दर' ), array( 'type' => 'bento', 'title' => 'प्रवास', 'cat' => '{prawas|1}', 'count' => 5 ), array( 'type' => 'columns', 'cats' => '{bishwa|2},{rojgar|3},{samaj|4}', 'count' => 4 ), array( 'type' => 'opinion', 'cat' => '{bichar|5}', 'count' => 3 ), $nl ) ),
		'tvlive' => bdn_demo_make( 'टिभी लाइभ', 'कालो पृष्ठभूमि र रातो — भिडियो, रिल्स र लाइभ।', 'टिभी / रेडियो',
			array( '#EF4444', '#FACC15', '#0B0B0F', '#F3F4F6', '#FFFFFF', '#6B7280', '#E5E7EB', '#0B0B0F', '#0B0B0F', '#FFFFFF', '#050507', '#A1A1AA', '#0B0B0F', '#16161D', '#26262F' ),
			array( 'khand', 'khand', 'noto-sans' ), array( 'bold', 'dark', 'elevated', 10, 'block', 'hero', 'grid', 'toggle', 700, '16/9' ),
			array( array( 'type' => 'video', 'title' => 'लाइभ र भिडियो', 'count' => 5 ), array( 'type' => 'stories', 'title' => 'रिल्स', 'count' => 12 ), array( 'type' => 'videos', 'title' => 'भिडियो ग्यालरी', 'count' => 8, 'more' => 1 ), array( 'type' => 'bento', 'title' => 'समाचार', 'count' => 5 ), array( 'type' => 'trending', 'title' => 'धेरै हेरिएका', 'count' => 5 ) ) ),
		'fm' => bdn_demo_make( 'एफएम रेडियो', 'सुन्तला र बैजनी — रेडियो, गीत, पोडकास्ट र समाचार।', 'टिभी / रेडियो',
			array( '#EA580C', '#7C3AED', '#1A1208', '#FFF8F1', '#FFFFFF', '#7A6656', '#F3E2D2', '#FFFFFF', '#1A1208', '#FFFFFF', '#1A1208', '#E7D5C4' ),
			array( 'baloo', 'baloo', 'mukta' ), array( 'compact', 'dark', 'soft', 18, 'pill', 'split', 'grid', 'toggle', 700, '1/1' ),
			array( $H( 1 ), array( 'type' => 'music', 'title' => 'अहिले बज्दै', 'count' => 8 ), array( 'type' => 'videos', 'title' => 'भिडियो', 'count' => 4 ), array( 'type' => 'grid', 'cat' => '{samachar|1}', 'count' => 6, 'cols' => 3, 'more' => 1 ), array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5 ), $nl ) ),
	);
}

add_filter( 'nova_presets', function ( $p ) {
	$cats = array( 'nova' => 'अनलाइन', 'midnight' => 'अनलाइन', 'himal' => 'राष्ट्रिय', 'editorial' => 'विषयगत', 'valley' => 'स्थानीय' );
	foreach ( $cats as $k => $c ) { if ( isset( $p[ $k ] ) && empty( $p[ $k ]['cat'] ) ) { $p[ $k ]['cat'] = $c; } }
	return $p + bdn_demo_extra();
} );

/** {slug|n} र {n} लाई वास्तविक श्रेणीमा */
function bdn_demo_resolve( $sections ) {
	$top = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_category' ) ), 'number' => 12 ) );
	$top = wp_list_pluck( $top, 'slug' );
	$out = array();
	foreach ( $sections as $s ) {
		foreach ( array( 'cat', 'cats' ) as $k ) {
			if ( ! isset( $s[ $k ] ) ) { continue; }
			$s[ $k ] = preg_replace_callback( '/\{(?:([a-z0-9\-]+)\|)?(\d+)\}/', function ( $m ) use ( $top ) {
				if ( $m[1] && term_exists( $m[1], 'category' ) ) { return $m[1]; }
				return $top[ (int) $m[2] - 1 ] ?? '';
			}, $s[ $k ] );
			$s[ $k ] = trim( preg_replace( '/,+/', ',', $s[ $k ] ), ',' );
		}
		$out[] = function_exists( 'nova_sanitize_section' ) ? nova_sanitize_section( $s ) : $s;
	}
	return array_values( array_filter( $out ) );
}

/** डेमोको डिजाइन लागू (सामग्री नछोई) */
function bdn_demo_apply_design( $key, $with_home = true ) {
	$p = nova_presets();
	if ( ! isset( $p[ $key ] ) ) { return false; }
	$vals = array_merge( $p[ $key ]['set'], array( 'preset' => $key ) );
	if ( $with_home && ! empty( $p[ $key ]['sections'] ) ) {
		if ( ! get_option( 'bdn_home_backup' ) ) { update_option( 'bdn_home_backup', (string) nova_opt( 'home_sections' ), false ); }
		if ( function_exists( 'bdn_need_panel' ) ) { bdn_need_panel(); }
		$vals['home_sections'] = wp_json_encode( bdn_demo_resolve( $p[ $key ]['sections'] ) );
	}
	nova_update_opts( $vals );
	if ( function_exists( 'bdn_purge_all' ) ) { bdn_purge_all(); }
	return true;
}

add_action( 'admin_post_bdn_demo_design', function () {
	check_admin_referer( 'bdn_demo_design' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$k  = sanitize_key( wp_unslash( $_GET['demo'] ?? '' ) ); // phpcs:ignore
	$ok = bdn_demo_apply_design( $k, empty( $_GET['nohome'] ) ); // phpcs:ignore
	if ( $ok ) { bdn_log( 'activity', 'डेमो डिजाइन: ' . nova_presets()[ $k ]['name'] ); }
	wp_safe_redirect( admin_url( 'admin.php?page=nova-demo&bdn_msg=' . rawurlencode( $ok ? '"' . nova_presets()[ $k ]['name'] . '" को डिजाइन लागू भयो ✓ (पुरानो गृहपृष्ठ डिजाइन लाइब्रेरीबाट फर्काउन मिल्छ)' : 'डेमो भेटिएन।' ) ) );
	exit;
} );

/* प्रशासकका लागि लाइभ पूर्वावलोकन: ?bdn_demo=key */
add_filter( 'nova_opts_loaded', function ( $o ) {
	if ( is_admin() || empty( $_GET['bdn_demo'] ) || ! did_action( 'init' ) || ! function_exists( 'wp_get_current_user' ) || ! current_user_can( 'manage_options' ) ) { return $o; } // phpcs:ignore
	$k = sanitize_key( wp_unslash( $_GET['bdn_demo'] ) ); // phpcs:ignore
	$p = nova_presets();
	if ( ! isset( $p[ $k ] ) ) { return $o; }
	$o = array_merge( $o, $p[ $k ]['set'], array( 'preset' => $k ) );
	if ( ! empty( $p[ $k ]['sections'] ) ) {
		if ( function_exists( 'bdn_need_panel' ) ) { bdn_need_panel(); }
		$o['home_sections'] = wp_json_encode( bdn_demo_resolve( $p[ $k ]['sections'] ) );
	}
	return $o;
} );
add_action( 'init', function () { if ( ! empty( $_GET['bdn_demo'] ) ) { nova_opt( 'flush' ); } }, 2 ); // phpcs:ignore
add_filter( 'show_admin_bar', function ( $s ) { return ! empty( $_GET['bdn_demo'] ) && ! empty( $_GET['bdn_frame'] ) ? false : $s; } ); // phpcs:ignore

/** डेमो कार्डको सानो चित्र (CSS बाट) */
function bdn_demo_thumb( $p ) {
	$s = $p['set'];
	$v = sprintf( '--p:%s;--k:%s;--b:%s;--a:%s;--c:%s;--h:%s;--n:%s;--nt:%s;--f:%s;--r:%dpx', $s['c_paper'], $s['c_ink'], $s['c_brand'], $s['c_accent'], $s['c_card'], $s['c_head'], $s['c_nav'], $s['c_nav_text'], $s['c_foot'], min( 14, (int) $s['radius'] ) );
	if ( 'dark' === ( $s['dark_mode'] ?? '' ) && ! empty( $s['d_paper'] ) ) { $v .= sprintf( ';--p:%s;--c:%s;--k:#F1F5F9', $s['d_paper'], $s['d_card'] ); }
	$cls = 'bdn-dt bdn-dt--' . esc_attr( $s['header_layout'] ?? 'classic' );
	return '<div class="' . $cls . '" style="' . esc_attr( $v ) . '"><i class="bdn-dt__top"><b></b><em></em></i><i class="bdn-dt__nav"><s></s><s></s><s></s><s></s></i><i class="bdn-dt__hero"><u></u><span><s></s><s></s><s></s></span></i><i class="bdn-dt__grid"><s></s><s></s><s></s><s></s></i><i class="bdn-dt__foot"></i></div>';
}
