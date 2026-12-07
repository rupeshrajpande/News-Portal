<?php
/**
 * प्रशासन र डिजाइन टुल्स: Feature Image, डिजाइन लाइब्रेरी, Nepali Slug, Reaction, Comment Manager,
 * Simple Comment, Title Color, Payment Notice, Control Center, थिम सेटअप
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	bdn_add_page( 'setup', 'थिम सेटअप', 'manage_options', 'bdn-setup', 'bdn_setup_page' );
	bdn_add_page( 'control', 'Control Center', 'manage_options', 'bdn-control', 'bdn_control_page' );
	bdn_add_page( 'design_lib', 'डिजाइन लाइब्रेरी', 'manage_options', 'bdn-library', 'bdn_library_page' );
	bdn_add_page( 'feature_img', 'Feature Image Setting', 'manage_options', 'bdn-featimg', 'bdn_featimg_page' );
	bdn_add_page( 'title_color', 'Title Color', 'edit_others_posts', 'bdn-titlecolor', 'bdn_titlecolor_page' );
	bdn_add_page( 'slug', 'Nepali Slug', 'manage_options', 'bdn-slug', 'bdn_slug_page' );
	bdn_add_page( 'reactions', 'Reaction', 'moderate_comments', 'bdn-reactions', 'bdn_reactions_page' );
	bdn_add_page( 'comments', 'Comment Manager', 'moderate_comments', 'bdn-comments', 'bdn_comments_page' );
	bdn_add_page( 'simple_comment', 'Simple Comment', 'manage_options', 'bdn-simplecomment', 'bdn_simplecomment_page' );
}, 20 );

/** साधारण सेटिङ पेज */
function bdn_simple_tool_page( $tool, $title, $sub, $icon, $before = '', $after = '' ) {
	bdn_page_open( $title, $sub, $icon );
	echo $before; // phpcs:ignore
	bdn_settings_form( $tool );
	echo $after; // phpcs:ignore
	bdn_page_close();
}

/* ======================================================================
 * Feature Image
 * ==================================================================== */

bdn_fields( 'feature_img', array(
	'फिचर फोटो' => array(
		array( 'fi_auto', 'toggle', 'फिचर फोटो नराखे समाचारभित्रको पहिलो फोटो आफैँ फिचर बनाउने', '' ),
		array( 'fi_default', 'image', 'फोटो नभएका समाचारमा देखाउने पूर्वनिर्धारित फोटो', 'खाली राखे श्रेणीको पहिलो अक्षर भएको रंगीन बक्स देखिन्छ।' ),
	),
) );

function bdn_first_image_id( $post ) {
	$post = get_post( $post );
	if ( preg_match( '/wp-image-(\d+)/', (string) $post->post_content, $m ) && wp_attachment_is_image( (int) $m[1] ) ) { return (int) $m[1]; }
	if ( preg_match( '/"id":(\d+)/', (string) $post->post_content, $m ) && wp_attachment_is_image( (int) $m[1] ) ) { return (int) $m[1]; }
	$att = get_attached_media( 'image', $post->ID );
	return $att ? (int) current( $att )->ID : 0;
}

add_action( 'save_post_post', function ( $id, $post ) {
	if ( ! bdn_tool_on( 'feature_img' ) || ! nova_opt( 'fi_auto' ) || wp_is_post_revision( $id ) || has_post_thumbnail( $id ) || 'auto-draft' === $post->post_status ) { return; }
	$img = bdn_first_image_id( $post );
	if ( $img ) { set_post_thumbnail( $id, $img ); }
}, 20, 2 );

function bdn_no_thumb_query( $n = 50, $fields = 'ids' ) {
	return get_posts( array( 'posts_per_page' => $n, 'fields' => $fields, 'post_status' => 'publish', 'no_found_rows' => true, 'meta_query' => array( array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ) ) ) );
}

function bdn_featimg_page() {
	global $wpdb;
	$missing = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_thumbnail_id' WHERE p.post_type='post' AND p.post_status='publish' AND m.meta_id IS NULL" ); // phpcs:ignore
	$before  = '<div class="nova-group"><div class="bdn-score"><div class="nova-ring" style="--p:' . ( $missing ? 40 : 100 ) . '"><b>' . esc_html( bdn_n( $missing ) ) . '</b><span>फोटो नभएका</span></div><div><p>फिचर फोटो नभएका प्रकाशित समाचार: <b>' . esc_html( bdn_n( $missing ) ) . '</b></p>';
	if ( $missing ) {
		$before .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_fi_bulk">' . wp_nonce_field( 'bdn_fi_bulk', '_wpnonce', true, false ) . '<button class="button button-primary">समाचारभित्रको फोटोबाट फिचर फोटो राख्नुहोस् (५० वटा)</button></form>';
		$before .= '<ul class="bdn-mini-list">';
		foreach ( bdn_no_thumb_query( 8, 'all' ) as $p ) { $before .= '<li><a href="' . esc_url( get_edit_post_link( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>'; }
		$before .= '</ul>';
	}
	$before .= '</div></div></div>';
	bdn_simple_tool_page( 'feature_img', 'Feature Image Setting', 'फिचर फोटो स्वचालित र पूर्वनिर्धारित फोटो', '🖼️', $before );
}

add_action( 'admin_post_bdn_fi_bulk', function () {
	check_admin_referer( 'bdn_fi_bulk' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$n = 0; $skip = 0;
	foreach ( bdn_no_thumb_query( 50 ) as $id ) {
		$img = bdn_first_image_id( $id );
		if ( $img ) { set_post_thumbnail( $id, $img ); $n++; } else { $skip++; }
	}
	bdn_log( 'activity', 'फिचर फोटो बल्क: ' . $n . ' राखियो' );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-featimg&bdn_msg=' . rawurlencode( $n . ' समाचारमा फिचर फोटो राखियो। ' . ( $skip ? $skip . ' समाचारभित्र फोटो नै छैन।' : '' ) ) ) );
	exit;
} );

/* ======================================================================
 * डिजाइन लाइब्रेरी
 * ==================================================================== */

function bdn_library_sets() {
	return array(
		'portal'   => array( 'क्लासिक पोर्टल', 'ठूला शीर्षक, ताजा, श्रेणी स्तम्भ, विचार, भिडियो र डाटा — नेपाली पोर्टलको परिचित रूप।', array(
			array( 'type' => 'headlines', 'count' => 3, 'featured' => 1 ), array( 'type' => 'bento', 'title' => 'ताजा समाचार', 'cat' => '{1}', 'more' => 1 ), array( 'type' => 'ad', 'slot' => 'home_1' ),
			array( 'type' => 'lead_list', 'cat' => '{2}', 'count' => 5, 'more' => 1 ), array( 'type' => 'columns', 'cats' => '{3},{4},{5}', 'count' => 4 ), array( 'type' => 'video', 'title' => 'भिडियो', 'count' => 4 ),
			array( 'type' => 'opinion', 'cat' => '{6}', 'count' => 3, 'style' => 'tint' ), array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5 ), array( 'type' => 'data', 'title' => 'आजको डाटा', 'style' => 'tint' ), array( 'type' => 'rashifal', 'title' => 'आजको राशिफल' ),
		) ),
		'magazine' => array( 'म्यागजिन', 'ठूला फोटो, फिचर कथा, स्लाइडर र फोटो कथा — कथा भन्ने शैली।', array(
			array( 'type' => 'bento', 'title' => '', 'count' => 5 ), array( 'type' => 'stories', 'title' => 'स्टोरी', 'count' => 10 ), array( 'type' => 'feature', 'title' => 'फिचर', 'cat' => '{7}' ),
			array( 'type' => 'slider', 'title' => 'सम्पादकको रोजाइ', 'count' => 6 ), array( 'type' => 'grid', 'cat' => '{1}', 'count' => 6, 'cols' => 3, 'more' => 1 ), array( 'type' => 'gallery', 'title' => 'फोटो कथा', 'count' => 4, 'style' => 'dark' ),
			array( 'type' => 'opinion', 'cat' => '{6}', 'count' => 3 ), array( 'type' => 'newsletter' ),
		) ),
		'breaking' => array( 'ब्रेकिङ डेस्क', 'छिटो अपडेट हुने: मुख्य शीर्षक, AI ब्रिफिङ, लाइभ, सूची र ट्रेन्डिङ।', array(
			array( 'type' => 'headlines', 'count' => 2, 'featured' => 1 ), array( 'type' => 'ai_brief', 'title' => 'AI ब्रिफिङ' ), array( 'type' => 'list_side', 'title' => 'भर्खरै', 'count' => 8 ),
			array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5, 'style' => 'tint' ), array( 'type' => 'grid', 'cat' => '{2}', 'count' => 8, 'cols' => 4, 'more' => 1 ), array( 'type' => 'bdn_poll', 'title' => 'जनमत' ),
		) ),
		'video'    => array( 'भिडियो केन्द्रित', 'रिल्स, भिडियो ग्यालरी र गाढा भिडियो खण्ड पहिलो।', array(
			array( 'type' => 'stories', 'title' => '', 'count' => 12 ), array( 'type' => 'video', 'title' => 'मुख्य भिडियो', 'count' => 5 ), array( 'type' => 'videos', 'title' => 'भिडियो ग्यालरी', 'count' => 8, 'more' => 1 ),
			array( 'type' => 'bento', 'title' => 'ताजा समाचार', 'count' => 5 ), array( 'type' => 'trending', 'title' => 'धेरै हेरिएका', 'count' => 5 ),
		) ),
		'minimal'  => array( 'सरल र छिटो', 'कम खण्ड, छिटो खुल्ने: शीर्षक, ग्रिड र न्यूजलेटर।', array(
			array( 'type' => 'headlines', 'count' => 1, 'featured' => 1 ), array( 'type' => 'grid', 'title' => 'ताजा', 'count' => 12, 'cols' => 3 ), array( 'type' => 'newsletter' ),
		) ),
		'service'  => array( 'सेवा पोर्टल', 'पात्रो, राशिफल, विनिमय दर, मतदान र ई-पेपर सहित।', array(
			array( 'type' => 'headlines', 'count' => 2, 'featured' => 1 ), array( 'type' => 'bento', 'title' => 'ताजा समाचार', 'count' => 5 ), array( 'type' => 'data', 'title' => 'आजको डाटा' ),
			array( 'type' => 'patro', 'title' => 'नेपाली पात्रो' ), array( 'type' => 'epaper', 'title' => 'ई-पेपर' ), array( 'type' => 'rashifal', 'title' => 'आजको राशिफल', 'style' => 'tint' ), array( 'type' => 'bdn_poll', 'title' => 'जनमत' ),
		) ),
	);
}

function bdn_library_resolve( $set ) {
	$cats = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => false, 'exclude' => array( (int) get_option( 'default_category' ) ), 'number' => 10 ) );
	$slugs = wp_list_pluck( $cats, 'slug' );
	$types = nova_section_types();
	$out   = array();
	foreach ( $set as $s ) {
		if ( ! isset( $types[ $s['type'] ] ) ) { continue; }
		foreach ( array( 'cat', 'cats' ) as $k ) {
			if ( isset( $s[ $k ] ) ) {
				$s[ $k ] = preg_replace_callback( '/\{(\d+)\}/', function ( $m ) use ( $slugs ) { return $slugs[ (int) $m[1] - 1 ] ?? ''; }, $s[ $k ] );
				$s[ $k ] = trim( preg_replace( '/,+/', ',', $s[ $k ] ), ',' );
			}
		}
		$out[] = function_exists( 'nova_sanitize_section' ) ? nova_sanitize_section( $s ) : $s;
	}
	return array_values( array_filter( $out ) );
}

function bdn_library_page() {
	bdn_page_open( 'डिजाइन लाइब्रेरी', 'गृहपृष्ठका तयारी लेआउट — एक क्लिकमा लागू, पुरानो फर्काउन मिल्ने', '📚' );
	$backup = get_option( 'bdn_home_backup' );
	if ( $backup ) {
		echo '<div class="notice notice-info inline"><p>पहिलेको गृहपृष्ठ सुरक्षित छ। <a class="button button-small" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_library_apply&set=__restore' ), 'bdn_library' ) ) . '">पहिलेकै फर्काउने</a></p></div>';
	}
	$types = nova_section_types();
	echo '<div class="bdn-libs">';
	foreach ( bdn_library_sets() as $k => $set ) {
		echo '<div class="bdn-lib"><div class="bdn-lib__wire">';
		foreach ( array_slice( $set[2], 0, 7 ) as $s ) {
			echo '<div class="bdn-lib__row bdn-lib__row--' . esc_attr( $s['type'] ) . '"><span>' . esc_html( $types[ $s['type'] ][0] ?? $s['type'] ) . '</span></div>';
		}
		echo '</div><h3>' . esc_html( $set[0] ) . '</h3><p>' . esc_html( $set[1] ) . '</p><p><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_library_apply&set=' . $k ), 'bdn_library' ) ) . '" data-confirm="गृहपृष्ठका खण्ड यो लेआउटले बदलिनेछन् (पुरानो सुरक्षित रहन्छ)। अघि बढ्ने?">लागू गर्नुहोस्</a> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=bdn-studio' ) ) . '">Studio मा हेर्ने</a></p></div>';
	}
	echo '</div><p class="description">श्रेणी खण्डहरूमा तपाईंका सबैभन्दा धेरै समाचार भएका श्रेणी आफैँ राखिन्छन्। लागू गरेपछि सेटिङ → गृहपृष्ठमा जुनसुकै खण्ड मिलाउन सकिन्छ।</p>';
	bdn_page_close();
}

add_action( 'admin_post_bdn_library_apply', function () {
	check_admin_referer( 'bdn_library' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$k = sanitize_key( wp_unslash( $_GET['set'] ?? '' ) ); // phpcs:ignore
	if ( '__restore' === $k ) {
		$b = get_option( 'bdn_home_backup' );
		if ( $b ) { nova_update_opts( array( 'home_sections' => $b ) ); delete_option( 'bdn_home_backup' ); }
		$msg = 'पहिलेको गृहपृष्ठ फर्कियो।';
	} else {
		$sets = bdn_library_sets();
		if ( ! isset( $sets[ $k ] ) ) { wp_die( 'लेआउट भेटिएन।' ); }
		update_option( 'bdn_home_backup', (string) nova_opt( 'home_sections' ), false );
		nova_update_opts( array( 'home_sections' => wp_json_encode( bdn_library_resolve( $sets[ $k ][2] ) ) ) );
		bdn_log( 'activity', 'गृहपृष्ठ लेआउट: ' . $sets[ $k ][0] );
		$msg = '"' . $sets[ $k ][0] . '" लागू भयो।';
	}
	bdn_purge_all();
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-library&bdn_msg=' . rawurlencode( $msg ) ) );
	exit;
} );

/* ======================================================================
 * Nepali Slug
 * ==================================================================== */

function bdn_translit( $text ) {
	static $cons = array( 'क' => 'k', 'ख' => 'kh', 'ग' => 'g', 'घ' => 'gh', 'ङ' => 'ng', 'च' => 'ch', 'छ' => 'chh', 'ज' => 'j', 'झ' => 'jh', 'ञ' => 'ny', 'ट' => 't', 'ठ' => 'th', 'ड' => 'd', 'ढ' => 'dh', 'ण' => 'n', 'त' => 't', 'थ' => 'th', 'द' => 'd', 'ध' => 'dh', 'न' => 'n', 'प' => 'p', 'फ' => 'ph', 'ब' => 'b', 'भ' => 'bh', 'म' => 'm', 'य' => 'y', 'र' => 'r', 'ल' => 'l', 'व' => 'b', 'श' => 'sh', 'ष' => 'sh', 'स' => 's', 'ह' => 'h', 'ड़' => 'd', 'ढ़' => 'dh', 'फ़' => 'f', 'ज़' => 'z' );
	static $vow  = array( 'अ' => 'a', 'आ' => 'aa', 'इ' => 'i', 'ई' => 'i', 'उ' => 'u', 'ऊ' => 'u', 'ऋ' => 'ri', 'ए' => 'e', 'ऐ' => 'ai', 'ओ' => 'o', 'औ' => 'au' );
	static $mat  = array( 'ा' => 'a', 'ि' => 'i', 'ी' => 'i', 'ु' => 'u', 'ू' => 'u', 'ृ' => 'ri', 'े' => 'e', 'ै' => 'ai', 'ो' => 'o', 'ौ' => 'au', 'ॅ' => 'e', 'ॉ' => 'o' );
	static $dig  = array( '०' => '0', '१' => '1', '२' => '2', '३' => '3', '४' => '4', '५' => '5', '६' => '6', '७' => '7', '८' => '8', '९' => '9' );
	$text  = str_replace( array( 'ज्ञ', "\u{200D}" ), array( 'ग्य', '' ), (string) $text );
	$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
	$words = array();
	$tok   = array(); // हरेक: array( व्यञ्जन, स्वर, inherent? )
	$flush = function () use ( &$tok, &$words ) {
		if ( ! $tok ) { return; }
		$n = count( $tok );
		// अकारान्त लोप (schwa deletion): दायाँबाट बायाँ
		for ( $i = $n - 1; $i >= 1; $i-- ) {
			if ( ! $tok[ $i ][2] ) { continue; }
			if ( $i === $n - 1 ) {
				$cluster = '' !== $tok[ $i - 1 ][0] && '' === $tok[ $i - 1 ][1];
				if ( ! $cluster && 'y' !== $tok[ $i ][0] ) { $tok[ $i ][1] = ''; }
				continue;
			}
			$prevV  = '' !== $tok[ $i - 1 ][1];
			$nextCV = '' !== $tok[ $i + 1 ][0] && '' !== $tok[ $i + 1 ][1];
			$keepF  = $i + 1 === $n - 1 && $tok[ $i + 1 ][2] && 'a' === $tok[ $i + 1 ][1];
			if ( $prevV && $nextCV && ! $keepF ) { $tok[ $i ][1] = ''; }
		}
		$w = '';
		foreach ( $tok as $t ) { $w .= $t[0] . $t[1] . ( $t[3] ?? '' ); }
		$words[] = $w;
		$tok     = array();
	};
	$len = count( $chars );
	for ( $i = 0; $i < $len; $i++ ) {
		$c = $chars[ $i ];
		if ( isset( $cons[ $c ] ) ) {
			$prev  = $tok ? $tok[ count( $tok ) - 1 ] : null;
			$tok[] = array( 'व' === $c && $prev && '' !== $prev[0] && '' === $prev[1] ? 'w' : $cons[ $c ], 'a', true, '' );
		} elseif ( isset( $mat[ $c ] ) && $tok ) {
			$tok[ count( $tok ) - 1 ][1] = $mat[ $c ];
			$tok[ count( $tok ) - 1 ][2] = false;
		} elseif ( '्' === $c && $tok ) {
			$tok[ count( $tok ) - 1 ][1] = '';
			$tok[ count( $tok ) - 1 ][2] = false;
		} elseif ( ( 'ं' === $c || 'ँ' === $c ) && $tok ) {
			$tok[ count( $tok ) - 1 ][3] .= 'n';
			$tok[ count( $tok ) - 1 ][2]  = false;
		} elseif ( '़' === $c || "\u{200C}" === $c ) {
			continue;
		} elseif ( 'ः' === $c && $tok ) {
			$tok[ count( $tok ) - 1 ][3] .= 'h';
		} elseif ( isset( $vow[ $c ] ) ) {
			$tok[] = array( '', $vow[ $c ], false, '' );
		} elseif ( isset( $dig[ $c ] ) ) {
			$tok[] = array( '', '', false, $dig[ $c ] );
		} elseif ( preg_match( '/[a-z0-9]/i', $c ) ) {
			$tok[] = array( '', '', false, strtolower( $c ) );
		} else {
			$flush();
		}
	}
	$flush();
	$s = implode( '-', array_filter( $words ) );
	$s = preg_replace( '/aa/', 'a', $s );
	return trim( preg_replace( '/-+/', '-', $s ), '-' );
}

function bdn_has_devanagari_slug( $slug ) {
	return (bool) preg_match( '/%e0%a[45]/i', (string) $slug ) || (bool) preg_match( '/[\x{0900}-\x{097F}]/u', urldecode( (string) $slug ) );
}

if ( bdn_tool_on( 'slug' ) ) {
	add_filter( 'wp_insert_post_data', function ( $data, $raw ) {
		if ( ! nova_opt( 'slug_on' ) || empty( $data['post_name'] ) || ! in_array( $data['post_type'], array( 'post', 'page' ), true ) ) { return $data; }
		if ( ! bdn_has_devanagari_slug( $data['post_name'] ) ) { return $data; }
		$new = bdn_translit( wp_unslash( $data['post_title'] ) );
		if ( strlen( $new ) < 3 ) { return $data; }
		$new = substr( $new, 0, 90 );
		$data['post_name'] = wp_unique_post_slug( sanitize_title( $new ), (int) ( $raw['ID'] ?? 0 ), $data['post_status'], $data['post_type'], (int) $data['post_parent'] );
		return $data;
	}, 20, 2 );
}

bdn_fields( 'slug', array(
	'URL' => array(
		array( 'slug_on', 'toggle', 'नयाँ समाचार/पेजको नेपाली URL अंग्रेजी अक्षरमा बदल्ने', 'जस्तै: "काठमाडौंमा वर्षा" → kathmadaunma-barsha। Facebook मा सेयर गर्दा लामो %E0%A4… लिंक बन्दैन।' ),
	),
) );

function bdn_slug_count() {
	global $wpdb;
	return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ('post','page') AND post_status='publish' AND (post_name LIKE '%\%e0\%a4%' OR post_name LIKE '%\%e0\%a5%')" ); // phpcs:ignore
}

function bdn_slug_page() {
	$n      = bdn_slug_count();
	$sample = 'काठमाडौंमा प्रधानमन्त्रीको पत्रकार सम्मेलन';
	$before = '<div class="nova-group"><h3>नमुना</h3><p><code>' . esc_html( $sample ) . '</code> → <code>' . esc_html( bdn_translit( $sample ) ) . '</code></p><form method="get" action=""><input type="hidden" name="page" value="bdn-slug"><input type="text" name="try" class="regular-text" placeholder="आफ्नै शीर्षक लेखेर हेर्नुहोस्" value="' . esc_attr( sanitize_text_field( wp_unslash( $_GET['try'] ?? '' ) ) ) . '"> <button class="button">हेर्ने</button></form>'; // phpcs:ignore
	if ( ! empty( $_GET['try'] ) ) { $before .= '<p>→ <code>' . esc_html( bdn_translit( sanitize_text_field( wp_unslash( $_GET['try'] ) ) ) ) . '</code></p>'; } // phpcs:ignore
	$before .= '</div><div class="nova-group"><h3>पुराना लिंक</h3><p>नेपाली अक्षरको URL भएका प्रकाशित समाचार/पेज: <b>' . esc_html( bdn_n( $n ) ) . '</b></p>';
	if ( $n ) {
		$before .= '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_slug_bulk">' . wp_nonce_field( 'bdn_slug_bulk', '_wpnonce', true, false ) . '<button class="button button-primary" data-confirm="५० वटा समाचारको URL बदलिनेछ। पुरानो लिंक खोल्दा WordPress ले नयाँमा पुर्‍याउँछ। अघि बढ्ने?">५० वटा बदल्नुहोस्</button></form><p class="description">पुराना लिंक नटुट्ने गरी WordPress ले पुरानो URL सम्झिन्छ (301 redirect)। Facebook को पुरानो सेयर काउन्ट भने नयाँ URL मा सर्दैन।</p>';
	}
	$before .= '</div>';
	bdn_simple_tool_page( 'slug', 'Nepali Slug', 'नेपाली शीर्षकको URL अंग्रेजी अक्षरमा', '🔤', $before );
}

add_action( 'admin_post_bdn_slug_bulk', function () {
	check_admin_referer( 'bdn_slug_bulk' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	global $wpdb;
	$ids = $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('post','page') AND post_status='publish' AND (post_name LIKE '%\%e0\%a4%' OR post_name LIKE '%\%e0\%a5%') ORDER BY ID DESC LIMIT 50" ); // phpcs:ignore
	$n   = 0;
	foreach ( $ids as $id ) {
		$p   = get_post( $id );
		$new = substr( bdn_translit( $p->post_title ), 0, 90 );
		if ( strlen( $new ) < 3 ) { continue; }
		$r = wp_update_post( array( 'ID' => $id, 'post_name' => wp_unique_post_slug( sanitize_title( $new ), $id, 'publish', $p->post_type, $p->post_parent ) ), true );
		if ( ! is_wp_error( $r ) ) { $n++; }
	}
	bdn_log( 'activity', 'Nepali Slug बल्क: ' . $n . ' URL बदलियो' );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-slug&bdn_msg=' . rawurlencode( $n . ' वटा URL बदलियो।' ) ) );
	exit;
} );

/* ======================================================================
 * Reaction
 * ==================================================================== */

bdn_fields( 'reactions', array(
	'प्रतिक्रिया बटन' => array(
		array( 's_reactions', 'toggle', 'समाचारको अन्त्यमा प्रतिक्रिया बटन देखाउने', '' ),
		array( 'react_labels', 'textarea', 'इमोजी र शब्द (इमोजी|शब्द, एक लाइनमा एक, बढीमा ८)', 'क्रम बदल्दा पुराना गणना पनि सोही क्रममा सर्छन्।', array( 'rows' => 6 ) ),
	),
) );

function bdn_reactions_page() {
	global $wpdb;
	$rows  = $wpdb->get_results( "SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key='nova_reacts' ORDER BY meta_id DESC LIMIT 400" ); // phpcs:ignore
	$types = nova_reaction_types();
	$tot   = array_fill_keys( array_keys( $types ), 0 );
	$top   = array();
	foreach ( $rows as $r ) {
		$c = maybe_unserialize( $r->meta_value );
		if ( ! is_array( $c ) ) { continue; }
		foreach ( $c as $k => $v ) { if ( isset( $tot[ $k ] ) ) { $tot[ $k ] += (int) $v; } }
		$top[ $r->post_id ] = array_sum( array_map( 'intval', $c ) );
	}
	arsort( $top );
	$sum    = max( 1, array_sum( $tot ) );
	$before = '<div class="bdn-grid2"><div class="nova-group"><h3>कुल प्रतिक्रिया</h3><div class="bdn-reacts">';
	foreach ( $types as $k => $t ) { $before .= '<div class="bdn-react"><span>' . esc_html( $t[0] ) . '</span><b>' . esc_html( bdn_n( $tot[ $k ] ) ) . '</b><small>' . esc_html( $t[1] ) . '</small><i style="--p:' . (int) round( $tot[ $k ] * 100 / $sum ) . '%"></i></div>'; }
	$before .= '</div></div><div class="nova-group"><h3>सबैभन्दा धेरै प्रतिक्रिया पाएका</h3><ol class="bdn-mini-list">';
	foreach ( array_slice( $top, 0, 10, true ) as $pid => $n ) {
		if ( ! get_post( $pid ) ) { continue; }
		$before .= '<li><a href="' . esc_url( get_permalink( $pid ) ) . '" target="_blank">' . esc_html( get_the_title( $pid ) ) . '</a> <b>' . esc_html( bdn_n( $n ) ) . '</b></li>';
	}
	$before .= '</ol></div></div>';
	bdn_simple_tool_page( 'reactions', 'Reaction', 'पाठकका प्रतिक्रिया इमोजी र रिपोर्ट', '😊', $before );
}

/* ======================================================================
 * Comment Manager
 * ==================================================================== */

bdn_fields( 'comments', array(
	'नियम' => array(
		array( 'cm_banned', 'textarea', 'यी शब्द भए सिधै स्प्याम (एक लाइनमा एक)', 'गाली, जुवा, नक्कली औषधि आदि।' ),
		array( 'cm_hold', 'textarea', 'यी शब्द भए समीक्षामा राख्ने', 'संवेदनशील शब्द — सम्पादकले हेरेर मात्र देखिने।' ),
		array( 'cm_links', 'number', 'यतिभन्दा बढी लिंक भए समीक्षामा', '', array( 'min' => 0, 'max' => 20 ) ),
		array( 'cm_min', 'number', 'प्रतिक्रिया कम्तीमा कति अक्षर', '', array( 'min' => 1, 'max' => 200 ) ),
		array( 'cm_max', 'number', 'प्रतिक्रिया बढीमा कति अक्षर', '', array( 'min' => 100, 'max' => 20000 ) ),
		array( 'cm_close_days', 'number', 'यति दिनभन्दा पुराना समाचारमा प्रतिक्रिया बन्द (० = कहिल्यै नगर्ने)', '', array( 'min' => 0, 'max' => 3650 ) ),
	),
) );

function bdn_words( $key ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\n|,/', (string) nova_opt( $key ) ) ) ) );
}

if ( bdn_tool_on( 'comments' ) ) {
	add_filter( 'preprocess_comment', function ( $c ) {
		if ( current_user_can( 'moderate_comments' ) || ! empty( $c['comment_type'] ) && 'comment' !== $c['comment_type'] ) { return $c; }
		$len = mb_strlen( trim( wp_strip_all_tags( (string) $c['comment_content'] ) ) );
		if ( $len < max( 1, (int) nova_opt( 'cm_min' ) ) ) { wp_die( 'प्रतिक्रिया धेरै छोटो भयो। कृपया अलि विस्तारमा लेख्नुहोस्।', 'प्रतिक्रिया', array( 'response' => 200, 'back_link' => true ) ); }
		if ( $len > max( 100, (int) nova_opt( 'cm_max' ) ) ) { wp_die( 'प्रतिक्रिया धेरै लामो भयो। छोट्याएर फेरि पठाउनुहोस्।', 'प्रतिक्रिया', array( 'response' => 200, 'back_link' => true ) ); }
		return $c;
	}, 5 );

	add_filter( 'pre_comment_approved', function ( $approved, $c ) {
		if ( 'spam' === $approved || 'trash' === $approved || current_user_can( 'moderate_comments' ) ) { return $approved; }
		$text = mb_strtolower( $c['comment_content'] . ' ' . $c['comment_author'] . ' ' . $c['comment_author_url'] );
		foreach ( bdn_words( 'cm_banned' ) as $w ) { if ( false !== mb_strpos( $text, mb_strtolower( $w ) ) ) { bdn_log( 'security', 'प्रतिक्रिया स्प्याममा', $w ); return 'spam'; } }
		foreach ( bdn_words( 'cm_hold' ) as $w ) { if ( false !== mb_strpos( $text, mb_strtolower( $w ) ) ) { return 0; } }
		if ( preg_match_all( '#https?://#i', (string) $c['comment_content'] ) > (int) nova_opt( 'cm_links' ) ) { return 0; }
		return $approved;
	}, 20, 2 );

	add_filter( 'comments_open', function ( $open, $post_id ) {
		$d = (int) nova_opt( 'cm_close_days' );
		if ( $open && $d > 0 && 'post' === get_post_type( $post_id ) && ( time() - get_post_time( 'U', true, $post_id ) ) > $d * DAY_IN_SECONDS ) { return false; }
		return $open;
	}, 10, 2 );
}

function bdn_comments_page() {
	$counts = wp_count_comments();
	$before = '<div class="bdn-kpis"><div class="bdn-stat"><b>' . esc_html( bdn_n( $counts->moderated ) ) . '</b><span>समीक्षा कुर्दै</span></div><div class="bdn-stat"><b>' . esc_html( bdn_n( $counts->approved ) ) . '</b><span>स्वीकृत</span></div><div class="bdn-stat"><b>' . esc_html( bdn_n( $counts->spam ) ) . '</b><span>स्प्याम</span></div><div class="bdn-stat"><b>' . esc_html( bdn_n( $counts->trash ) ) . '</b><span>ट्र्यास</span></div></div>';
	$pending = get_comments( array( 'status' => 'hold', 'number' => 20 ) );
	$before .= '<div class="nova-group"><h3>समीक्षा कुरिरहेका प्रतिक्रिया</h3>';
	if ( ! $pending ) { $before .= '<p>अहिले कुनै प्रतिक्रिया समीक्षामा छैन। 🎉</p>'; }
	foreach ( $pending as $c ) {
		$act = function ( $a, $l, $cls = 'button button-small' ) use ( $c ) { return '<a class="' . $cls . '" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_cm&do=' . $a . '&c=' . $c->comment_ID ), 'bdn_cm_' . $c->comment_ID ) ) . '">' . $l . '</a>'; };
		$before .= '<div class="bdn-cm"><div class="bdn-cm__h">' . nova_avatar_initials( $c->comment_author, 36 ) . '<div><b>' . esc_html( $c->comment_author ) . '</b><small>' . esc_html( bdn_ago( strtotime( $c->comment_date_gmt . ' UTC' ) ) ) . ' · <a href="' . esc_url( get_permalink( $c->comment_post_ID ) ) . '" target="_blank">' . esc_html( get_the_title( $c->comment_post_ID ) ) . '</a></small></div></div><p>' . esc_html( wp_trim_words( $c->comment_content, 60 ) ) . '</p><div class="bdn-cm__a">' . $act( 'approve', '✓ स्वीकृत', 'button button-small button-primary' ) . $act( 'spam', 'स्प्याम' ) . $act( 'trash', 'मेटाउने', 'button-link-delete' ) . '</div></div>';
	}
	$before .= '<p><a class="button" href="' . esc_url( admin_url( 'edit-comments.php' ) ) . '">सबै प्रतिक्रिया</a>' . ( $counts->spam ? ' <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_cm_empty' ), 'bdn_cm_empty' ) ) . '" data-confirm="सबै स्प्याम स्थायी रूपमा मेटाउने?">स्प्याम खाली गर्नुहोस्</a>' : '' ) . '</p></div>';
	bdn_simple_tool_page( 'comments', 'Comment Manager', 'प्रतिक्रिया नियम र छिटो व्यवस्थापन', '💬', $before );
}

add_action( 'admin_post_bdn_cm', function () {
	$id = absint( $_GET['c'] ?? 0 ); // phpcs:ignore
	check_admin_referer( 'bdn_cm_' . $id );
	if ( ! current_user_can( 'edit_comment', $id ) ) { wp_die( 'अनुमति छैन।' ); }
	$do = sanitize_key( wp_unslash( $_GET['do'] ?? '' ) ); // phpcs:ignore
	if ( 'approve' === $do ) { wp_set_comment_status( $id, 'approve' ); }
	if ( 'spam' === $do ) { wp_spam_comment( $id ); }
	if ( 'trash' === $do ) { wp_trash_comment( $id ); }
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-comments&bdn_msg=' . rawurlencode( 'भयो।' ) ) );
	exit;
} );

add_action( 'admin_post_bdn_cm_empty', function () {
	check_admin_referer( 'bdn_cm_empty' );
	if ( ! current_user_can( 'moderate_comments' ) ) { wp_die( 'अनुमति छैन।' ); }
	$n = 0;
	foreach ( get_comments( array( 'status' => 'spam', 'number' => 500, 'fields' => 'ids' ) ) as $cid ) { if ( wp_delete_comment( $cid, true ) ) { $n++; } }
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-comments&bdn_msg=' . rawurlencode( $n . ' स्प्याम मेटियो।' ) ) );
	exit;
} );

/* ======================================================================
 * Simple Comment
 * ==================================================================== */

bdn_fields( 'simple_comment', array(
	'सरल फारम' => array(
		array( 'sc_on', 'toggle', 'इमेल नचाहिने — नाम र प्रतिक्रिया मात्र', 'WordPress को "नाम र इमेल अनिवार्य" सेटिङ यो टुलले ओभरराइड गर्छ।' ),
		array( 'sc_math', 'toggle', 'सानो गणित प्रश्न (रोबोट/स्प्याम रोक्न)', 'जस्तै: ३ + ४ = ?' ),
	),
) );

function bdn_math_q() {
	$a = wp_rand( 1, 9 );
	$b = wp_rand( 1, 9 );
	$t = time();
	return array( $a, $b, $t, wp_hash( ( $a + $b ) . '|' . $t, 'nonce' ) );
}

if ( bdn_tool_on( 'simple_comment' ) ) {
	add_filter( 'comment_form_fields', function ( $f ) {
		if ( is_user_logged_in() ) { return $f; }
		if ( nova_opt( 'sc_on' ) ) {
			unset( $f['email'], $f['url'], $f['cookies'] );
			if ( isset( $f['author'] ) ) { $f['author'] = str_replace( 'नाम *', 'तपाईंको नाम *', $f['author'] ); }
		}
		if ( nova_opt( 'sc_math' ) ) {
			$q = bdn_math_q();
			$f['bdn_math'] = '<p class="comment-form-math"><label for="bdn_math">' . esc_html( nova_digits_force( $q[0] ) . ' + ' . nova_digits_force( $q[1] ) . ' = ?' ) . ' *</label><input id="bdn_math" name="bdn_math" type="text" inputmode="numeric" autocomplete="off" required style="max-width:120px"><input type="hidden" name="bdn_mt" value="' . (int) $q[2] . '"><input type="hidden" name="bdn_mh" value="' . esc_attr( $q[3] ) . '"></p>';
		}
		return $f;
	}, 20 );

	add_filter( 'pre_option_require_name_email', function ( $v ) { return nova_opt( 'sc_on' ) && ! is_admin() ? '0' : $v; } );

	add_filter( 'preprocess_comment', function ( $c ) {
		if ( is_user_logged_in() || ( ! empty( $c['comment_type'] ) && 'comment' !== $c['comment_type'] ) ) { return $c; }
		if ( nova_opt( 'sc_on' ) && '' === trim( (string) $c['comment_author'] ) ) { wp_die( 'कृपया आफ्नो नाम लेख्नुहोस्।', 'प्रतिक्रिया', array( 'response' => 200, 'back_link' => true ) ); }
		if ( nova_opt( 'sc_math' ) ) {
			$ans = strtr( sanitize_text_field( wp_unslash( $_POST['bdn_math'] ?? '' ) ), array( '०' => '0', '१' => '1', '२' => '2', '३' => '3', '४' => '4', '५' => '5', '६' => '6', '७' => '7', '८' => '8', '९' => '9' ) ); // phpcs:ignore
			$t   = absint( $_POST['bdn_mt'] ?? 0 ); // phpcs:ignore
			$h   = sanitize_text_field( wp_unslash( $_POST['bdn_mh'] ?? '' ) ); // phpcs:ignore
			if ( ! $t || time() - $t > 2 * HOUR_IN_SECONDS || ! hash_equals( wp_hash( (int) $ans . '|' . $t, 'nonce' ), $h ) ) {
				wp_die( 'गणितको उत्तर मिलेन। पछाडि गएर फेरि प्रयास गर्नुहोस्।', 'प्रतिक्रिया', array( 'response' => 200, 'back_link' => true ) );
			}
		}
		return $c;
	}, 4 );
}

function bdn_simplecomment_page() {
	bdn_simple_tool_page( 'simple_comment', 'Simple Comment', 'नाम र प्रतिक्रिया मात्र — छिटो र सजिलो', '✍️' );
}

/* ======================================================================
 * Title Color
 * ==================================================================== */

bdn_fields( 'title_color', array(
	'शीर्षक रंग' => array(
		array( 'tc_on', 'toggle', 'समाचार सम्पादकमा "शीर्षक रंग" बक्स देखाउने', 'शीर्षकको कुनै शब्द रातो/अर्को रंगमा (दुई रंगको शीर्षक) देखाउन।' ),
	),
) );

add_action( 'add_meta_boxes_post', function () {
	if ( ! bdn_tool_on( 'title_color' ) || ! nova_opt( 'tc_on' ) ) { return; }
	add_meta_box( 'bdn_title_color', '🎨 शीर्षक रंग', function ( $post ) {
		bdn_mb_render( $post, bdn_title_fields() );
		echo '<p class="description">हाइलाइट शब्द शीर्षकमा जस्ताको तस्तै हुनुपर्छ।</p>';
	}, 'post', 'side' );
} );

function bdn_title_fields() {
	return array(
		'title_hl'    => array( 'text', 'हाइलाइट शब्द', 'जस्तै: ब्रेकिङ:' ),
		'title_hlc'   => array( 'color', 'हाइलाइट रंग', '', array( 'default' => '#e5352b' ) ),
		'title_color' => array( 'color', 'पूरा शीर्षकको रंग', '', array( 'default' => '#0c0e13' ) ),
	);
}

add_action( 'save_post_post', function ( $id ) {
	if ( isset( $_POST['bdn_mb']['title_hl'] ) || isset( $_POST['bdn_mb']['title_hlc_none'] ) ) { bdn_mb_save( $id, bdn_title_fields() ); } // phpcs:ignore
}, 30 );

function bdn_titlecolor_page() {
	$list   = get_posts( array( 'posts_per_page' => 20, 'meta_query' => array( 'relation' => 'OR', array( 'key' => 'bdn_title_hl', 'compare' => 'EXISTS' ), array( 'key' => 'bdn_title_color', 'compare' => 'EXISTS' ) ) ) );
	$before = '<div class="nova-group"><h3>रंगीन शीर्षक भएका समाचार</h3>';
	if ( ! $list ) { $before .= '<p>अहिलेसम्म छैन। समाचार सम्पादकको दायाँ "🎨 शीर्षक रंग" बक्सबाट राख्नुहोस्।</p>'; }
	foreach ( $list as $p ) { $before .= '<p class="bdn-tc-prev"><a href="' . esc_url( get_edit_post_link( $p ) ) . '">' . nova_title( $p ) . '</a></p>'; }
	$before .= '</div>';
	bdn_simple_tool_page( 'title_color', 'Title Color', 'शीर्षकमा रंग र हाइलाइट शब्द', '🎨', $before );
}

/* Payment Notice: inc/hub/payment.php मा सारियो */

/* ======================================================================
 * Control Center (गति, तयारी, क्यास)
 * ==================================================================== */

bdn_fields( 'control', array(
	'गति (Speed)' => array(
		array( 'speed_embeds', 'toggle', 'WordPress embed स्क्रिप्ट हटाउने', 'अरू साइटका WordPress पोस्ट embed गर्नुहुन्न भने।' ),
		array( 'speed_heartbeat', 'toggle', 'Heartbeat ढिलो (६० सेकेन्ड) र पाठकका लागि बन्द', 'सर्भरको भार घटाउँछ।' ),
		array( 'speed_dashicons', 'toggle', 'लगइन नभएका पाठकलाई Dashicons नलोड गर्ने', '' ),
		array( 'speed_jqmigrate', 'toggle', 'jQuery Migrate नलोड गर्ने', 'पुराना प्लगइन बिग्रिए बन्द गर्नुहोस्।' ),
		array( 'speed_query', 'toggle', 'CSS/JS को ?ver= हटाउने', 'केही CDN का लागि। सामान्यतया चाहिँदैन।' ),
	),
) );

if ( bdn_tool_on( 'control' ) ) {
	add_action( 'init', function () {
		if ( nova_opt( 'speed_embeds' ) ) {
			remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
			remove_action( 'wp_head', 'wp_oembed_add_host_js' );
		}
	} );
	add_action( 'wp_enqueue_scripts', function () {
		if ( nova_opt( 'speed_embeds' ) ) { wp_deregister_script( 'wp-embed' ); }
		if ( nova_opt( 'speed_dashicons' ) && ! is_user_logged_in() ) { wp_dequeue_style( 'dashicons' ); }
		if ( nova_opt( 'speed_heartbeat' ) && ! is_user_logged_in() ) { wp_deregister_script( 'heartbeat' ); }
	}, 100 );
	add_filter( 'heartbeat_settings', function ( $s ) { if ( nova_opt( 'speed_heartbeat' ) ) { $s['interval'] = 60; } return $s; } );
	add_action( 'wp_default_scripts', function ( $scripts ) {
		if ( ! is_admin() && nova_opt( 'speed_jqmigrate' ) && isset( $scripts->registered['jquery'] ) ) {
			$scripts->registered['jquery']->deps = array_diff( $scripts->registered['jquery']->deps, array( 'jquery-migrate' ) );
		}
	} );
	$bdn_nover = function ( $src ) { return ( nova_opt( 'speed_query' ) && ! is_admin() && strpos( $src, 'ver=' ) ) ? remove_query_arg( 'ver', $src ) : $src; };
	add_filter( 'style_loader_src', $bdn_nover, 99 );
	add_filter( 'script_loader_src', $bdn_nover, 99 );
	unset( $bdn_nover );
}

/** थिमका लागि चाहिने पेज */
function bdn_ready_pages() {
	return array(
		'nova_contact'        => array( 'सम्पर्क', '[nova_contact]', '' ),
		'nova_ai_chat'        => array( 'AI सहायक', '[nova_ai_chat]', '' ),
		'nova_rashifal'       => array( 'राशिफल', '[nova_rashifal]', 'horoscope' ),
		'nova_forex'          => array( 'विनिमय दर', '[nova_forex]', '' ),
		'nova_saved'          => array( 'सेभ गरिएका समाचार', '[nova_saved]', '' ),
		'nova_date_converter' => array( 'मिति रूपान्तरण', '[nova_date_converter]', '' ),
		'nova_team'           => array( 'हाम्रो टिम', '[nova_team]', 'team' ),
		'bdn_patro'           => array( 'नेपाली पात्रो', '[bdn_patro]', 'patro' ),
		'bdn_videos'          => array( 'भिडियो', '[bdn_videos]', 'videos' ),
		'bdn_epaper'          => array( 'ई-पेपर', '[bdn_epaper]', 'epaper' ),
		'bdn_broadcast'       => array( 'लाइभ टिभी / रेडियो', '[bdn_broadcast]', 'broadcast' ),
		'bdn_poll'            => array( 'मतदान', '[bdn_poll all="1"]', 'polls' ),
		'bdn_panchang'        => array( 'आजको पञ्चाङ्ग', '[bdn_panchang]', 'panchang' ),
		'bdn_kundali'         => array( 'कुण्डली मिलान', '[bdn_kundali]', 'kundali' ),
		'bdn_music'           => array( 'संगीत र पोडकास्ट', '[bdn_music]', 'music' ),
	);
}

function bdn_control_page() {
	global $wp_version;
	bdn_page_open( 'Control Center', 'साइटको तयारी, गति, पेज र क्यास — एकै ठाउँमा', '🎛️', '<a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_purge' ), 'bdn_purge' ) ) . '">🧹 सबै क्यास सफा</a>' );
	$checks = array(
		array( (bool) get_option( 'nova_demo_ids' ), 'डेमो वा आफ्नै सामग्री', admin_url( 'admin.php?page=nova-demo' ) ),
		array( (bool) ( nova_opt( 'logo' ) || has_custom_logo() ), 'लोगो', admin_url( 'admin.php?page=nova#general' ) ),
		array( has_nav_menu( 'primary' ), 'मुख्य मेनु', admin_url( 'nav-menus.php' ) ),
		array( '' !== get_option( 'permalink_structure' ), 'सुन्दर URL (Permalink)', admin_url( 'options-permalink.php' ) ),
		array( 'Asia/Kathmandu' === wp_timezone_string() || '+05:45' === wp_timezone_string(), 'समय क्षेत्र: काठमाडौं', admin_url( 'options-general.php' ) ),
		array( (bool) get_site_icon_url(), 'साइट आइकन (favicon)', admin_url( 'customize.php?autofocus[section]=title_tagline' ) ),
		array( nova_ai_ready(), 'AI सेवा', admin_url( 'admin.php?page=nova#ai' ) ),
		array( (bool) get_option( 'blog_public' ), 'Google मा देखिने', admin_url( 'options-reading.php' ) ),
	);
	$done = count( array_filter( wp_list_pluck( $checks, 0 ) ) );
	echo '<div class="bdn-grid2"><div class="nova-group"><h3>तयारी</h3><div class="bdn-score"><div class="nova-ring" style="--p:' . (int) round( $done * 100 / count( $checks ) ) . '"><b>' . (int) $done . '/' . count( $checks ) . '</b><span>तयार</span></div><div>';
	foreach ( $checks as $c ) { echo '<div class="bdn-check is-' . ( $c[0] ? 'ok' : 'warn' ) . '"><i>' . ( $c[0] ? '✓' : '!' ) . '</i><div><b>' . esc_html( $c[1] ) . '</b></div>' . ( $c[0] ? '<span></span>' : '<a class="button button-small" href="' . esc_url( $c[2] ) . '">मिलाउनुहोस्</a>' ) . '</div>'; }
	echo '</div></div></div>';

	echo '<div class="nova-group"><h3>प्रणाली</h3><table class="widefat striped bdn-table"><tbody>';
	$cache = defined( 'LSCWP_V' ) ? 'LiteSpeed Cache' : ( defined( 'WP_ROCKET_VERSION' ) ? 'WP Rocket' : ( defined( 'W3TC' ) ? 'W3 Total Cache' : ( function_exists( 'wp_cache_clear_cache' ) ? 'WP Super Cache' : 'छैन' ) ) );
	$rows  = array(
		'थिम' => 'BDN Theme ' . NOVA_VERSION, 'WordPress' => $wp_version, 'PHP' => PHP_VERSION, 'मेमोरी सीमा' => WP_MEMORY_LIMIT,
		'अपलोड सीमा' => size_format( wp_max_upload_size() ), 'क्यास प्लगइन' => $cache, 'Object cache' => wp_using_ext_object_cache() ? 'छ' : 'छैन', 'GD (फोटो)' => function_exists( 'imagecreatetruecolor' ) ? 'छ' : 'छैन',
		'Cron' => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? 'सर्भर cron' : 'WordPress cron', 'समय' => wp_date( 'Y-m-d H:i' ) . ' (' . wp_timezone_string() . ')',
	);
	foreach ( $rows as $k => $v ) { echo '<tr><th>' . esc_html( $k ) . '</th><td>' . esc_html( $v ) . '</td></tr>'; }
	echo '</tbody></table></div></div>';

	echo '<div class="nova-group"><h3>तयारी पेजहरू</h3><p class="description">थिमका सुविधा देखाउन चाहिने पेज। नभएको पेज एक क्लिकमा बनाउनुहोस्।</p><div class="bdn-pages">';
	foreach ( bdn_ready_pages() as $sc => $p ) {
		if ( $p[2] && ! bdn_tool_on( $p[2] ) ) { continue; }
		delete_transient( 'nova_pg_' . $sc );
		$url = nova_page_with( $sc );
		echo '<div class="bdn-pagec' . ( $url ? ' is-ok' : '' ) . '"><b>' . esc_html( $p[0] ) . '</b><code>' . esc_html( $p[1] ) . '</code>' . ( $url ? '<a href="' . esc_url( $url ) . '" target="_blank">हेर्नुहोस् ↗</a>' : '<a class="button button-small" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_make_page&sc=' . $sc ), 'bdn_make_page' ) ) . '">बनाउनुहोस्</a>' ) . '</div>';
	}
	echo '</div></div>';
	bdn_settings_form( 'control' );
	bdn_page_close();
}

add_action( 'admin_post_bdn_make_page', function () {
	check_admin_referer( 'bdn_make_page' );
	if ( ! current_user_can( 'publish_pages' ) ) { wp_die( 'अनुमति छैन।' ); }
	$sc    = sanitize_key( wp_unslash( $_GET['sc'] ?? '' ) ); // phpcs:ignore
	$pages = bdn_ready_pages();
	if ( ! isset( $pages[ $sc ] ) ) { wp_die( 'भेटिएन।' ); }
	$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $pages[ $sc ][0], 'post_content' => '<!-- wp:shortcode -->' . $pages[ $sc ][1] . '<!-- /wp:shortcode -->', 'comment_status' => 'closed' ) );
	if ( $id && ! is_wp_error( $id ) ) { update_post_meta( $id, '_wp_page_template', 'page-templates/full-width.php' ); }
	delete_transient( 'nova_pg_' . $sc );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-control&bdn_msg=' . rawurlencode( '"' . $pages[ $sc ][0] . '" पेज बन्यो।' ) ) );
	exit;
} );

/* ======================================================================
 * थिम सेटअप विजार्ड
 * ==================================================================== */

function bdn_setup_steps() {
	return array( 'site' => 'साइट जानकारी', 'design' => 'डिजाइन', 'demo' => 'सामग्री', 'tools' => 'टुल्स', 'ai' => 'AI', 'done' => 'सम्पन्न' );
}

function bdn_setup_page() {
	$steps = bdn_setup_steps();
	$keys  = array_keys( $steps );
	$cur   = isset( $_GET['step'] ) && isset( $steps[ sanitize_key( $_GET['step'] ) ] ) ? sanitize_key( $_GET['step'] ) : 'site'; // phpcs:ignore
	$idx   = array_search( $cur, $keys, true );
	bdn_page_open( 'थिम सेटअप', 'चरणबद्ध रूपमा साइट तयार गर्नुहोस्', '🚀' );
	echo '<ol class="bdn-steps">';
	foreach ( $keys as $i => $k ) { echo '<li class="' . ( $i < $idx ? 'is-done' : ( $i === $idx ? 'is-on' : '' ) ) . '"><a href="' . esc_url( admin_url( 'admin.php?page=bdn-setup&step=' . $k ) ) . '"><i>' . ( $i < $idx ? '✓' : (int) ( $i + 1 ) ) . '</i>' . esc_html( $steps[ $k ] ) . '</a></li>'; }
	echo '</ol><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="nova-group bdn-setup-card"><input type="hidden" name="action" value="bdn_setup_save"><input type="hidden" name="step" value="' . esc_attr( $cur ) . '">';
	wp_nonce_field( 'bdn_setup' );
	switch ( $cur ) {
		case 'site':
			echo '<h2>तपाईंको समाचार पोर्टल</h2><p><label><b>साइटको नाम</b><input type="text" name="blogname" class="widefat" value="' . esc_attr( get_option( 'blogname' ) ) . '"></label></p><p><label><b>नारा (Tagline)</b><input type="text" name="blogdescription" class="widefat" value="' . esc_attr( get_option( 'blogdescription' ) ) . '"></label></p>';
			nova_admin_field( array( 'logo', 'image', 'लोगो', 'PNG/SVG, पारदर्शी पृष्ठभूमि राम्रो।' ) );
			echo '<p><label><input type="checkbox" name="tz" value="1"' . checked( 'Asia/Kathmandu' === wp_timezone_string(), true, false ) . '> समय क्षेत्र काठमाडौं (+०५:४५) राख्ने</label></p><p><label><input type="checkbox" name="permalink" value="1"' . checked( (bool) get_option( 'permalink_structure' ), true, false ) . '> सुन्दर URL (/%postname%/) राख्ने</label></p>';
			break;
		case 'design':
			echo '<h2>डिजाइन छान्नुहोस्</h2><div class="nova-presets">';
			foreach ( nova_presets() as $k => $p ) {
				echo '<label class="nova-preset' . ( nova_opt( 'preset' ) === $k ? ' is-current' : '' ) . '"><input type="radio" name="preset" value="' . esc_attr( $k ) . '"' . checked( nova_opt( 'preset' ), $k, false ) . '><div class="nova-preset__sw">';
				foreach ( $p['sw'] as $c ) { echo '<i style="background:' . esc_attr( $c ) . '"></i>'; }
				echo '</div><b>' . esc_html( $p['name'] ) . '</b><p>' . esc_html( $p['desc'] ) . '</p></label>';
			}
			echo '</div><p class="description">पछि Design Studio बाट रंग र अक्षर हेर्दै बदल्न सकिन्छ।</p>';
			break;
		case 'demo':
			$imp = (bool) get_option( 'nova_demo_ids' );
			echo '<h2>सामग्री</h2><p>' . ( $imp ? '✅ डेमो सामग्री इम्पोर्ट भइसकेको छ।' : 'डेमो इम्पोर्टले समाचार, सबै पेज, मेनु, विजेट र गृहपृष्ठ एकैचोटि तयार गर्छ।' ) . '</p><p><a class="button button-primary button-hero" href="' . esc_url( admin_url( 'admin.php?page=nova-demo' ) ) . '">डेमो इम्पोर्ट पेजमा जानुहोस्</a></p><p class="description">आफ्नै सामग्रीबाट सुरु गर्ने भए यो चरण छोड्नुहोस्; Control Center बाट चाहिने पेज मात्र बनाउन सकिन्छ।</p>';
			break;
		case 'tools':
			echo '<h2>मुख्य टुल्स</h2><div class="bdn-tools">';
			foreach ( array( 'dashboard', 'breaking', 'live', 'poster', 'stories', 'videos', 'polls', 'horoscope', 'patro', 'login', 'seo', 'reader', 'social', 'pwa', 'epaper', 'broadcast' ) as $k ) {
				$t = bdn_tools()[ $k ];
				echo '<label class="bdn-toolc' . ( bdn_tool_on( $k ) ? ' is-on' : '' ) . '"><div class="bdn-toolc__h"><b>' . esc_html( $t[0] ) . '</b><span class="nova-switch nova-switch--s"><input type="hidden" name="tools[' . esc_attr( $k ) . ']" value="0"><input type="checkbox" name="tools[' . esc_attr( $k ) . ']" value="1"' . checked( bdn_tool_on( $k ), true, false ) . '><span></span></span></div><p>' . esc_html( $t[1] ) . '</p></label>';
			}
			echo '</div><p><a href="' . esc_url( admin_url( 'admin.php?page=bdn-tools' ) ) . '">सबै ' . esc_html( nova_digits_force( count( bdn_tools() ) ) ) . ' टुल हेर्नुहोस् →</a></p>';
			break;
		case 'ai':
			echo '<h2>AI सेवा (वैकल्पिक)</h2><p>AI कुञ्जी राखे सारांश, अनुवाद, शीर्षक सुझाव, राशिफल मस्यौदा र पाठकको प्रश्नोत्तर AI ले गर्छ। कुञ्जी नभए पनि थिम चल्छ।</p>';
			nova_admin_field( array( 'ai_provider', 'select', 'AI प्रदायक', '', array( 'openai' => 'OpenAI', 'anthropic' => 'Anthropic (Claude)', 'gemini' => 'Google Gemini', 'compatible' => 'OpenAI-compatible' ) ) );
			nova_admin_field( array( 'ai_key', 'secret', 'API कुञ्जी', '' ) );
			echo '<p><a href="' . esc_url( admin_url( 'admin.php?page=nova#ai' ) ) . '">सबै AI सेटिङ →</a></p>';
			break;
		default:
			echo '<div class="bdn-done"><div class="bdn-done__i">🎉</div><h2>तयार भयो!</h2><p>तपाईंको समाचार पोर्टल तयार छ। अब पहिलो समाचार लेख्नुहोस्।</p><p><a class="button button-primary button-hero" href="' . esc_url( admin_url( 'post-new.php' ) ) . '">✍️ नयाँ समाचार</a> <a class="button button-hero" href="' . esc_url( home_url( '/' ) ) . '" target="_blank">साइट हेर्नुहोस्</a> <a class="button button-hero" href="' . esc_url( admin_url( 'admin.php?page=bdn' ) ) . '">ड्यासबोर्ड</a></p></div>';
	}
	if ( 'done' !== $cur ) {
		echo '<div class="bdn-setup-nav">' . ( $idx > 0 ? '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=bdn-setup&step=' . $keys[ $idx - 1 ] ) ) . '">← अघिल्लो</a>' : '<span></span>' ) . '<button class="button button-primary button-large">सुरक्षित गरी अगाडि →</button></div>';
	}
	echo '</form>';
	bdn_page_close();
}

add_action( 'admin_post_bdn_setup_save', function () {
	check_admin_referer( 'bdn_setup' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$step = sanitize_key( wp_unslash( $_POST['step'] ?? '' ) );
	$in   = isset( $_POST['nova_opts'] ) && is_array( $_POST['nova_opts'] ) ? wp_unslash( $_POST['nova_opts'] ) : array(); // phpcs:ignore
	switch ( $step ) {
		case 'site':
			update_option( 'blogname', sanitize_text_field( wp_unslash( $_POST['blogname'] ?? '' ) ) );
			update_option( 'blogdescription', sanitize_text_field( wp_unslash( $_POST['blogdescription'] ?? '' ) ) );
			nova_update_opts( array( 'logo' => esc_url_raw( $in['logo'] ?? '' ) ) );
			if ( ! empty( $_POST['tz'] ) ) { update_option( 'timezone_string', 'Asia/Kathmandu' ); }
			if ( ! empty( $_POST['permalink'] ) && ! get_option( 'permalink_structure' ) ) { update_option( 'permalink_structure', '/%postname%/' ); flush_rewrite_rules(); }
			break;
		case 'design':
			$p = sanitize_key( wp_unslash( $_POST['preset'] ?? '' ) );
			if ( $p ) { nova_apply_preset( $p ); }
			break;
		case 'tools':
			$t   = isset( $_POST['tools'] ) && is_array( $_POST['tools'] ) ? wp_unslash( $_POST['tools'] ) : array(); // phpcs:ignore
			$all = get_option( 'bdn_tools', array() );
			$all = is_array( $all ) ? $all : array();
			foreach ( bdn_tools() as $k => $x ) { if ( ! isset( $all[ $k ] ) ) { $all[ $k ] = $x[3]; } }
			foreach ( $t as $k => $v ) { if ( isset( bdn_tools()[ $k ] ) ) { $all[ $k ] = $v ? 1 : 0; } }
			update_option( 'bdn_tools', $all );
			bdn_tool_on( 'flush' );
			flush_rewrite_rules();
			break;
		case 'ai':
			$out = array();
			$v   = nova_sanitize_field( array( 'ai_provider', 'select', '', '', array( 'openai' => 1, 'anthropic' => 1, 'gemini' => 1, 'compatible' => 1 ) ), $in );
			if ( null !== $v ) { $out['ai_provider'] = $v; }
			$k = nova_sanitize_field( array( 'ai_key', 'secret' ), $in );
			if ( null !== $k ) { $out['ai_key'] = $k; }
			if ( $out ) { nova_update_opts( $out ); }
			break;
	}
	$keys = array_keys( bdn_setup_steps() );
	$i    = array_search( $step, $keys, true );
	$next = false !== $i && isset( $keys[ $i + 1 ] ) ? $keys[ $i + 1 ] : 'done';
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-setup&step=' . $next ) );
	exit;
} );
