<?php
/**
 * एक क्लिक डेमो इम्पोर्ट: श्रेणी, फोटो, समाचार, पेज, मेनु, विजेट, सेटिङ
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once __DIR__ . '/data.php';
require_once __DIR__ . '/studio.php';

add_action( 'admin_menu', function () {
	add_submenu_page( 'bdn', 'डेमो इम्पोर्ट', 'डेमो इम्पोर्ट', 'manage_options', 'nova-demo', 'nova_demo_page' );
}, 11 );

function nova_demo_ids() {
	$d = get_option( 'nova_demo_ids', array() );
	return wp_parse_args( is_array( $d ) ? $d : array(), array( 'posts' => array(), 'pages' => array(), 'media' => array(), 'terms' => array(), 'menus' => array(), 'comments' => array() ) );
}

function nova_demo_track( $type, $id ) {
	$d          = nova_demo_ids();
	$d[ $type ][] = (int) $id;
	$d[ $type ]   = array_values( array_unique( $d[ $type ] ) );
	update_option( 'nova_demo_ids', $d, false );
}

/* ---------- पेज ---------- */

function nova_demo_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$ids      = nova_demo_ids();
	$imported = ! empty( $ids['posts'] ) || ! empty( $ids['pages'] );
	bdn_news_studio();
	$opts = array(
		'content'  => array( 'समाचार र श्रेणी', count( nova_demo_posts() ) . ' वटा समाचार, ' . count( nova_demo_cats() ) . ' श्रेणी, ट्याग, प्रतिक्रिया, भिडियो र LIVE समाचार' ),
		'media'    => array( 'फोटो', count( nova_demo_images() ) . ' वटा फोटो मिडिया लाइब्रेरीमा' ),
		'pages'    => array( 'पेजहरू', count( nova_demo_pages() ) . ' पेज: गृहपृष्ठ, हाम्रो बारेमा, टिम, सम्पर्क, विज्ञापन दर, समाचार पठाउनुहोस्, गोपनीयता, सर्त, सम्पादकीय नीति, त्रुटि सुधार, AI सहायक, विनिमय दर, राशिफल, मिति रूपान्तरण, सेभ, न्यूजलेटर' ),
		'menus'    => array( 'मेनु', 'मुख्य, माथिल्लो, फुटरका ३ स्तम्भ र तल्लो मेनु' ),
		'widgets'  => array( 'विजेट', 'साइडबार र गृहपृष्ठ साइडबार' ),
		'tools'    => array( 'टुल्सको डेमो', 'स्टोरी, टिम सदस्य, मतदान, ई-पेपर अंक, विज्ञापन क्याम्पेन, लाइभ अपडेट, साप्ताहिक/मासिक राशिफल, बिदा' ),
		'settings' => array( 'सेटिङ', 'फुटरको सामग्री, संस्था विवरण, टिम, विज्ञापन नमुना, मतदान, सुन-चाँदी, राशिफल, Permalink' ),
	);
	echo '<div class="nova-group"><h3>२. के-के इम्पोर्ट गर्ने?</h3><div class="nova-demo__opts">';
	foreach ( $opts as $k => $o ) {
		echo '<label class="nova-demo__opt"><input type="checkbox" name="nova_demo_part" value="' . esc_attr( $k ) . '" checked><span><b>' . esc_html( $o[0] ) . '</b><small>' . esc_html( $o[1] ) . '</small></span></label>';
	}
	echo '<label class="nova-demo__opt nova-demo__opt--alt"><input type="checkbox" name="nova_demo_online" value="1"><span><b>अनलाइन वास्तविक फोटो</b><small>picsum.photos बाट फोटो ल्याउने (सर्भरमा इन्टरनेट चाहिन्छ; नभेटिए थिमकै चित्र)</small></span></label>';
	echo '</div></div>';
	echo '<div class="nova-group nova-demo__run"><h3>३. सुरु गर्नुहोस्</h3><p class="nova-warn">डेमो समाचार काल्पनिक हुन्। साइट सार्वजनिक गर्नुअघि आफ्नै समाचार राख्नुहोस् र यहीँबाट <b>डेमो हटाउनुहोस्</b> थिच्नुहोस्। तपाईंका पुराना समाचार र पेज मेटिँदैनन्।</p>';
	echo '<div class="nova-progress" hidden data-demo-progress><div class="nova-progress__bar"><span data-demo-bar></span></div><ol class="nova-progress__log" data-demo-log></ol></div>';
	echo '<p><button type="button" class="button button-primary button-hero" data-demo-start>' . ( $imported ? 'फेरि इम्पोर्ट गर्नुहोस्' : 'डेमो इम्पोर्ट सुरु गर्नुहोस्' ) . '</button> ';
	if ( $imported ) { echo '<button type="button" class="button button-hero button-link-delete" data-demo-remove>डेमो हटाउनुहोस्</button>'; }
	echo '</p><div class="nova-demo__done" data-demo-done hidden><b>✓ डेमो तयार भयो!</b> <a class="button button-primary" href="' . esc_url( home_url( '/' ) ) . '" target="_blank">साइट हेर्नुहोस् ↗</a> <a class="button" href="' . esc_url( admin_url( 'admin.php?page=nova' ) ) . '">सेटिङ मिलाउनुहोस्</a></div></div>';
	if ( $imported ) {
		echo '<p class="description">अहिले साइटमा डेमो: ' . count( $ids['posts'] ) . ' समाचार, ' . count( $ids['pages'] ) . ' पेज, ' . count( $ids['media'] ) . ' फोटो।</p>';
	}
	echo '</details></main></div></div></div>';
}

/* ---------- AJAX ---------- */

add_action( 'wp_ajax_nova_demo', function () {
	check_ajax_referer( 'nova_admin', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'msg' => 'अनुमति छैन।' ), 403 ); }
	@set_time_limit( 300 ); // phpcs:ignore
	wp_raise_memory_limit( 'admin' );
	$step   = sanitize_key( wp_unslash( $_POST['step'] ?? '' ) );
	$preset = sanitize_key( wp_unslash( $_POST['preset'] ?? 'nova' ) );
	$online = ! empty( $_POST['online'] );
	$offset = (int) ( $_POST['offset'] ?? 0 );
	switch ( $step ) {
		case 'terms':
			wp_send_json_success( array( 'msg' => nova_demo_terms() ) );
		case 'media':
			wp_send_json_success( nova_demo_media( $offset, $online ) );
		case 'posts':
			wp_send_json_success( array( 'msg' => nova_demo_import_posts() ) );
		case 'pages':
			wp_send_json_success( array( 'msg' => nova_demo_import_pages() ) );
		case 'menus':
			wp_send_json_success( array( 'msg' => nova_demo_menus() ) );
		case 'widgets':
			wp_send_json_success( array( 'msg' => nova_demo_widgets() ) );
		case 'tools':
			wp_send_json_success( array( 'msg' => nova_demo_tools() ) );
		case 'layout':
			$parts=explode(',',sanitize_text_field(wp_unslash($_POST['design_parts']??'')));
			if(!bdn_import_selection($preset,$parts,!empty($_POST['rename']))) wp_send_json_error(array('msg'=>'डिजाइन जाँच्नुहोस्।'));
			wp_send_json_success(array('msg'=>'बीडीएन समाचारका छानिएका सेटिङ लागू भए।'));
		case 'settings':
			wp_send_json_success( array( 'msg' => nova_demo_settings( $preset ) ) );
		case 'remove':
			wp_send_json_success( array( 'msg' => nova_demo_remove() ) );
	}
	wp_send_json_error( array( 'msg' => 'अज्ञात चरण।' ) );
} );

/* ---------- श्रेणी ---------- */

function nova_demo_terms() {
	$made = 0;
	foreach ( nova_demo_cats() as $slug => $c ) {
		$t = get_term_by( 'slug', $slug, 'category' );
		if ( ! $t ) {
			$r = wp_insert_term( $c[0], 'category', array( 'slug' => $slug, 'description' => $c[2] ) );
			if ( is_wp_error( $r ) ) { continue; }
			$tid = $r['term_id'];
			nova_demo_track( 'terms', $tid );
			$made++;
		} else {
			$tid = $t->term_id;
		}
		if ( ! get_term_meta( $tid, 'nova_color', true ) ) { update_term_meta( $tid, 'nova_color', $c[1] ); }
	}
	return 'श्रेणी तयार (' . $made . ' नयाँ)';
}

/* ---------- फोटो ---------- */

function nova_demo_media( $offset, $online ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$map   = get_option( 'nova_demo_media', array() );
	$map   = is_array( $map ) ? $map : array();
	$all   = nova_demo_images();
	$keys  = array_keys( $all );
	$batch = array_slice( $keys, $offset, 4 );
	foreach ( $batch as $key ) {
		if ( ! empty( $map[ $key ] ) && get_post( $map[ $key ] ) ) { continue; }
		$id = 0;
		if ( $online ) {
			$tmp = download_url( 'https://picsum.photos/seed/nova-' . $key . '/1600/1000.jpg', 30 );
			if ( ! is_wp_error( $tmp ) ) {
				$id = media_handle_sideload( array( 'name' => 'nova-' . $key . '.jpg', 'tmp_name' => $tmp ), 0, $all[ $key ] );
				if ( is_wp_error( $id ) ) { @unlink( $tmp ); $id = 0; } // phpcs:ignore
			}
		}
		if ( ! $id ) {
			$file = NOVA_DIR . '/inc/demo/images/' . $key . '.jpg';
			if ( ! file_exists( $file ) ) { continue; }
			$up = wp_upload_bits( 'nova-' . $key . '.jpg', null, file_get_contents( $file ) ); // phpcs:ignore
			if ( ! empty( $up['error'] ) ) { continue; }
			$id = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => $all[ $key ], 'post_status' => 'inherit' ), $up['file'] );
			if ( is_wp_error( $id ) || ! $id ) { continue; }
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
		}
		update_post_meta( $id, '_wp_attachment_image_alt', $all[ $key ] );
		update_post_meta( $id, '_nova_demo', $key );
		nova_demo_track( 'media', $id );
		$map[ $key ] = $id;
		update_option( 'nova_demo_media', $map, false );
	}
	$next = $offset + count( $batch );
	return array( 'next' => $next < count( $keys ) ? $next : 0, 'total' => count( $keys ), 'done' => $next, 'msg' => 'फोटो ' . $next . '/' . count( $keys ) );
}

/* ---------- ब्लक मार्कअप ---------- */

function nova_demo_blocks( $paras ) {
	$out = '';
	foreach ( (array) $paras as $p ) {
		if ( 0 === strpos( $p, '## ' ) ) {
			$out .= '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html( substr( $p, 3 ) ) . '</h2><!-- /wp:heading -->' . "\n\n";
		} elseif ( 0 === strpos( $p, '> ' ) ) {
			$out .= '<!-- wp:quote --><blockquote class="wp-block-quote"><!-- wp:paragraph --><p>' . esc_html( substr( $p, 2 ) ) . '</p><!-- /wp:paragraph --></blockquote><!-- /wp:quote -->' . "\n\n";
		} elseif ( 0 === strpos( $p, '- ' ) ) {
			$out .= '<!-- wp:list --><ul class="wp-block-list">';
			foreach ( explode( '|', $p ) as $li ) { $out .= '<!-- wp:list-item --><li>' . esc_html( ltrim( $li, '- ' ) ) . '</li><!-- /wp:list-item -->'; }
			$out .= '</ul><!-- /wp:list -->' . "\n\n";
		} elseif ( 0 === strpos( $p, '[table]' ) ) {
			$rows  = explode( '||', str_replace( array( '[table]', '[/table]' ), '', $p ) );
			$out  .= '<!-- wp:table --><figure class="wp-block-table"><table><thead><tr>';
			foreach ( explode( '|', array_shift( $rows ) ) as $c ) { $out .= '<th>' . esc_html( $c ) . '</th>'; }
			$out .= '</tr></thead><tbody>';
			foreach ( $rows as $r ) {
				$out .= '<tr>';
				foreach ( explode( '|', $r ) as $c ) { $out .= '<td>' . esc_html( $c ) . '</td>'; }
				$out .= '</tr>';
			}
			$out .= '</tbody></table></figure><!-- /wp:table -->' . "\n\n";
		} elseif ( preg_match( '/^\[(nova|bdn)_/', $p ) ) {
			$out .= '<!-- wp:shortcode -->' . $p . '<!-- /wp:shortcode -->' . "\n\n";
		} else {
			$out .= '<!-- wp:paragraph --><p>' . esc_html( $p ) . '</p><!-- /wp:paragraph -->' . "\n\n";
		}
	}
	return $out;
}

/* ---------- समाचार ---------- */

function nova_demo_find( $key, $type = 'post' ) {
	$f = get_posts( array( 'post_type' => $type, 'post_status' => 'any', 'meta_key' => '_nova_demo', 'meta_value' => $key, 'posts_per_page' => 1, 'fields' => 'ids' ) );
	return $f ? (int) $f[0] : 0;
}

function nova_demo_import_posts() {
	$media = get_option( 'nova_demo_media', array() );
	$made  = 0;
	$now   = time();
	foreach ( nova_demo_posts() as $i => $d ) {
		list( $title, $cats, $img, $hours, $shoulder, $sub, $rep, $loc, $tags, $flags, $paras ) = $d;
		$key = 'post-' . $i;
		if ( nova_demo_find( $key ) ) { continue; }
		$ts     = $now - (int) round( $hours * HOUR_IN_SECONDS ) - ( $i * 97 );
		$cat_ids = array();
		foreach ( explode( ',', $cats ) as $c ) {
			$t = get_term_by( 'slug', trim( $c ), 'category' );
			if ( $t ) { $cat_ids[] = $t->term_id; }
		}
		if ( false !== strpos( $flags, 'v' ) ) {
			$t = get_term_by( 'slug', 'video', 'category' );
			if ( $t ) { $cat_ids[] = $t->term_id; }
		}
		$id = wp_insert_post( array(
			'post_type'     => 'post',
			'post_status'   => 'publish',
			'post_title'    => $title,
			'post_content'  => nova_demo_blocks( $paras ),
			'post_excerpt'  => '',
			'post_date'     => wp_date( 'Y-m-d H:i:s', $ts ),
			'post_date_gmt' => gmdate( 'Y-m-d H:i:s', $ts ),
			'post_category' => $cat_ids,
			'tags_input'    => array_map( 'trim', explode( ',', $tags ) ),
			'comment_status' => 'open',
		), true );
		if ( is_wp_error( $id ) ) { continue; }
		$made++;
		nova_demo_track( 'posts', $id );
		update_post_meta( $id, '_nova_demo', $key );
		if ( $cat_ids ) { update_post_meta( $id, 'nova_primary_cat', $cat_ids[0] ); }
		foreach ( array( 'shoulder' => $shoulder, 'subtitle' => $sub, 'reporter' => $rep, 'location' => $loc ) as $k => $v ) {
			if ( $v ) { update_post_meta( $id, 'nova_' . $k, $v ); }
		}
		if ( false !== strpos( $flags, 'b' ) ) { update_post_meta( $id, 'nova_breaking', '1' ); }
		if ( false !== strpos( $flags, 'f' ) ) { update_post_meta( $id, 'nova_featured', '1' ); }
		if ( false !== strpos( $flags, 'l' ) ) { update_post_meta( $id, 'nova_live', '1' ); }
		if ( false !== strpos( $flags, 'v' ) ) { set_post_format( $id, 'video' ); }
		if ( ! empty( $media[ $img ] ) ) {
			set_post_thumbnail( $id, (int) $media[ $img ] );
			update_post_meta( $id, 'nova_credit', 'नमुना चित्र' );
		}
		update_post_meta( $id, 'nova_views', 180 + ( ( 37 - $i ) * 263 + $i * $i * 41 ) % 9800 );
		$r = array();
		foreach ( array( 'happy', 'love', 'wow', 'sad', 'angry' ) as $j => $k ) { $r[ $k ] = ( $i * 7 + $j * 13 ) % 40 + ( 0 === $j ? 25 : 2 ); }
		update_post_meta( $id, 'nova_reacts', $r );
		if ( 0 === $i ) {
			$cmts = array(
				array( 'सुनिता', 'धेरै राम्रो कदम। अब बस समयमै आउने भए निजी गाडी कम चलाउँथ्यौँ।' ),
				array( 'रमेश', 'चार्जिङ स्टेसन बढाउने काम पनि छिटो होस्। भाडा कति हो भनेर पनि खुलाइदिनुस्।' ),
				array( 'अञ्जु', 'अपांगता भएका व्यक्तिका लागि र्‍याम्प राखिनु सराहनीय छ।' ),
			);
			foreach ( $cmts as $k => $c ) {
				$cid = wp_insert_comment( array( 'comment_post_ID' => $id, 'comment_author' => $c[0], 'comment_author_email' => 'reader' . $k . '@example.com', 'comment_content' => $c[1], 'comment_approved' => 1, 'comment_date' => wp_date( 'Y-m-d H:i:s', $ts + 600 * ( $k + 1 ) ), 'comment_date_gmt' => gmdate( 'Y-m-d H:i:s', $ts + 600 * ( $k + 1 ) ) ) );
				if ( $cid ) { nova_demo_track( 'comments', $cid ); }
			}
		}
	}
	return 'समाचार तयार (' . $made . ' नयाँ)';
}

/* ---------- पेज ---------- */

function nova_demo_import_pages() {
	$map  = get_option( 'nova_demo_pages', array() );
	$map  = is_array( $map ) ? $map : array();
	$made = 0;
	foreach ( nova_demo_pages() as $slug => $p ) {
		$key = 'page-' . $slug;
		$id  = nova_demo_find( $key, 'page' );
		if ( ! $id ) {
			$id = wp_insert_post( array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => $p[0],
				'post_name'    => 'home' === $slug ? 'home' : $slug,
				'post_content' => is_array( $p[1] ) ? nova_demo_blocks( $p[1] ) : (string) $p[1],
				'post_excerpt' => $p[3],
				'comment_status' => 'closed',
			), true );
			if ( is_wp_error( $id ) ) { continue; }
			update_post_meta( $id, '_nova_demo', $key );
			nova_demo_track( 'pages', $id );
			$made++;
		}
		if ( $p[2] ) { update_post_meta( $id, '_wp_page_template', $p[2] ); }
		$map[ $slug ] = $id;
	}
	update_option( 'nova_demo_pages', $map, false );
	foreach ( array( 'nova_ai_chat', 'nova_saved', 'nova_rashifal', 'nova_forex', 'nova_contact' ) as $s ) { delete_transient( 'nova_pg_' . $s ); }
	return 'पेज तयार (' . $made . ' नयाँ)';
}

/* ---------- मेनु ---------- */

function nova_demo_menu( $name, $items ) {
	$ids  = nova_demo_ids();
	$menu = wp_get_nav_menu_object( $name );
	if ( $menu && in_array( (int) $menu->term_id, $ids['menus'], true ) ) {
		foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $it ) { wp_delete_post( $it->ID, true ); }
		$mid = (int) $menu->term_id;
	} else {
		$mid = wp_create_nav_menu( $menu ? $name . ' (BDN)' : $name );
		if ( is_wp_error( $mid ) ) { return 0; }
		nova_demo_track( 'menus', $mid );
	}
	$pages = get_option( 'nova_demo_pages', array() );
	$add   = function ( $it, $parent = 0 ) use ( $mid, $pages, &$add ) {
		$args = array( 'menu-item-status' => 'publish', 'menu-item-parent-id' => $parent );
		if ( 0 === strpos( $it[0], 'cat:' ) ) {
			$t = get_term_by( 'slug', substr( $it[0], 4 ), 'category' );
			if ( ! $t ) { return; }
			$args += array( 'menu-item-type' => 'taxonomy', 'menu-item-object' => 'category', 'menu-item-object-id' => $t->term_id, 'menu-item-title' => $it[1] ?? $t->name );
		} elseif ( 0 === strpos( $it[0], 'page:' ) ) {
			$slug = substr( $it[0], 5 );
			if ( empty( $pages[ $slug ] ) ) { return; }
			$args += array( 'menu-item-type' => 'post_type', 'menu-item-object' => 'page', 'menu-item-object-id' => (int) $pages[ $slug ], 'menu-item-title' => $it[1] ?? get_the_title( $pages[ $slug ] ) );
		} else {
			$args += array( 'menu-item-type' => 'custom', 'menu-item-url' => $it[0], 'menu-item-title' => $it[1] );
		}
		$iid = wp_update_nav_menu_item( $mid, 0, $args );
		if ( ! is_wp_error( $iid ) && ! empty( $it[2] ) ) {
			foreach ( $it[2] as $child ) { $add( $child, $iid ); }
		}
	};
	foreach ( $items as $it ) { $add( $it ); }
	return $mid;
}

function nova_demo_menus() {
	$loc = get_theme_mod( 'nav_menu_locations', array() );
	$loc = is_array( $loc ) ? $loc : array();
	$loc['primary'] = nova_demo_menu( 'मुख्य मेनु', array(
		array( 'cat:samachar' ), array( 'cat:rajniti' ), array( 'cat:artha' ), array( 'cat:pradesh' ), array( 'cat:khelkud' ),
		array( 'cat:manoranjan' ), array( 'cat:prabidhi' ), array( 'cat:bishwa' ), array( 'cat:bichar' ), array( 'cat:video' ),
		array( '#', 'थप', array( array( 'cat:swasthya' ), array( 'cat:shiksha' ), array( 'cat:feature' ), array( 'page:assistant', 'AI सहायक' ), array( 'page:rashifal' ), array( 'page:forex' ), array( 'page:date' ), array( 'page:patro' ), array( 'page:epaper' ), array( 'page:videos' ), array( 'page:polls' ) ) ),
	) );
	$loc['top'] = nova_demo_menu( 'माथिल्लो मेनु', array( array( 'page:epaper', 'ई-पेपर' ), array( 'page:patro', 'पात्रो' ), array( 'page:about' ), array( 'page:team' ), array( 'page:advertise', 'विज्ञापन' ), array( 'page:contact' ) ) );
	$loc['footer_1'] = nova_demo_menu( 'समाचार', array( array( 'cat:samachar' ), array( 'cat:rajniti' ), array( 'cat:artha' ), array( 'cat:khelkud' ), array( 'cat:manoranjan' ), array( 'cat:prabidhi' ), array( 'cat:bishwa' ) ) );
	$loc['footer_2'] = nova_demo_menu( 'हाम्रो बारेमा', array( array( 'page:about' ), array( 'page:team' ), array( 'page:editorial' ), array( 'page:corrections' ), array( 'page:advertise' ), array( 'page:contact' ) ) );
	$loc['footer_3'] = nova_demo_menu( 'सेवाहरू', array( array( 'page:assistant', 'AI समाचार सहायक' ), array( 'page:epaper' ), array( 'page:patro' ), array( 'page:forex' ), array( 'page:rashifal' ), array( 'page:date' ), array( 'page:saved' ), array( 'page:newsletter' ) ) );
	$loc['footer']   = nova_demo_menu( 'फुटर तल्लो मेनु', array( array( 'page:privacy' ), array( 'page:terms' ), array( 'page:editorial' ), array( 'page:tip' ) ) );
	set_theme_mod( 'nav_menu_locations', array_filter( $loc ) );
	return 'मेनु तयार (६ वटा)';
}

/* ---------- विजेट ---------- */

function nova_demo_widget( $base, $inst ) {
	$all = get_option( 'widget_' . $base, array() );
	$all = is_array( $all ) ? $all : array();
	$n   = 1;
	foreach ( array_keys( $all ) as $k ) { if ( is_int( $k ) && $k >= $n ) { $n = $k + 1; } }
	$all[ $n ]          = $inst;
	$all['_multiwidget'] = 1;
	update_option( 'widget_' . $base, $all );
	return $base . '-' . $n;
}

function nova_demo_widgets() {
	$sw = get_option( 'sidebars_widgets', array() );
	$sw = is_array( $sw ) ? $sw : array();
	$inactive = isset( $sw['wp_inactive_widgets'] ) ? (array) $sw['wp_inactive_widgets'] : array();
	foreach ( array( 'sidebar-1', 'sidebar-home' ) as $s ) {
		if ( ! empty( $sw[ $s ] ) ) { $inactive = array_merge( $inactive, (array) $sw[ $s ] ); }
	}
	$bichar = get_term_by( 'slug', 'bichar', 'category' );
	$sw['sidebar-1'] = array(
		nova_demo_widget( 'nova_tabs', array( 'count' => 6 ) ),
		nova_demo_widget( 'nova_newsletter', array( 'title' => 'बिहानको ब्रिफिङ', 'text' => 'हरेक बिहान ६ बजे मुख्य समाचार इमेलमा।' ) ),
		nova_demo_widget( 'nova_cat', array( 'title' => 'विचार', 'cat' => $bichar ? $bichar->term_id : 0, 'count' => 3 ) ),
		nova_demo_widget( 'nova_forex', array( 'title' => 'विनिमय दर', 'limit' => 6 ) ),
		nova_demo_widget( 'nova_social', array( 'title' => 'हामीलाई पछ्याउनुहोस्' ) ),
	);
	$sw['sidebar-home'] = array(
		nova_demo_widget( 'nova_tabs', array( 'count' => 5 ) ),
		nova_demo_widget( 'nova_newsletter', array( 'title' => 'बिहानको ब्रिफिङ', 'text' => 'हरेक बिहान ६ बजे मुख्य समाचार इमेलमा।' ) ),
		nova_demo_widget( 'nova_social', array( 'title' => 'हामीलाई पछ्याउनुहोस्' ) ),
	);
	$sw['wp_inactive_widgets'] = array_values( array_unique( $inactive ) );
	update_option( 'sidebars_widgets', $sw );
	return 'विजेट तयार';
}

/* ---------- सेटिङ ---------- */

function nova_demo_sections() {
	return array(
		array( 'type' => 'headlines', 'count' => 2, 'featured' => 1 ),
		array( 'type' => 'stories', 'title' => '', 'count' => 10 ),
		array( 'type' => 'ai_brief', 'title' => 'AI ब्रिफिङ: आजका मुख्य कुरा' ),
		array( 'type' => 'bento', 'title' => 'ताजा समाचार', 'cat' => 'samachar', 'more' => 1 ),
		array( 'type' => 'trending', 'title' => 'धेरै पढिएका', 'count' => 5, 'style' => 'tint' ),
		array( 'type' => 'lead_list', 'cat' => 'rajniti', 'count' => 5, 'more' => 1 ),
		array( 'type' => 'ad', 'slot' => 'home_1' ),
		array( 'type' => 'columns', 'cats' => 'artha,khelkud,prabidhi', 'count' => 3 ),
		array( 'type' => 'video', 'title' => 'भिडियो', 'count' => 4, 'more' => 1 ),
		array( 'type' => 'opinion', 'cat' => 'bichar', 'count' => 3, 'style' => 'tint', 'more' => 1 ),
		array( 'type' => 'grid', 'cat' => 'manoranjan', 'count' => 3, 'cols' => 3, 'more' => 1 ),
		array( 'type' => 'feature', 'title' => 'फिचर', 'cat' => 'feature' ),
		array( 'type' => 'columns', 'cats' => 'swasthya,shiksha,bishwa', 'count' => 3 ),
		array( 'type' => 'list_side', 'title' => 'प्रदेश', 'cat' => 'pradesh', 'count' => 4, 'more' => 1 ),
		array( 'type' => 'data', 'title' => 'आजको डाटा', 'style' => 'tint' ),
		array( 'type' => 'slider', 'title' => 'सम्पादकको रोजाइ', 'count' => 6 ),
		array( 'type' => 'epaper', 'title' => 'आजको ई-पेपर' ),
		array( 'type' => 'rashifal', 'title' => 'आजको राशिफल' ),
		array( 'type' => 'patro', 'title' => 'नेपाली पात्रो', 'style' => 'tint' ),
		array( 'type' => 'newsletter' ),
	);
}

function nova_demo_settings( $preset ) {
	$pages = get_option( 'nova_demo_pages', array() );
	$ad = NOVA_URI . '/assets/img/ads/';
	$adv = ! empty( $pages['advertise'] ) ? get_permalink( $pages['advertise'] ) : home_url( '/' );
	$live = nova_demo_find( 'post-27' );
	nova_update_opts( array(
		'footer_about'     => 'स्वतन्त्र, तथ्यपरक र जिम्मेवार पत्रकारिता। देशका हरेक कुनाका समाचार छिटो र सही रूपमा, AI-सहितको नयाँ पुस्ताको डिजिटल अनुभवसँग।',
		'footer_address'   => 'पुतलीसडक, काठमाडौं, नेपाल',
		'footer_phone'     => '०१-४५६७८९०',
		'footer_email'     => get_option( 'admin_email' ),
		'reg_no'           => '१२३४/०७९-८०',
		'press_no'         => '५६७८',
		'chairman'         => 'सरिता के.सी.',
		'md'               => 'अनिल महर्जन',
		'editor_in_chief'  => 'राजेश पौडेल',
		'editor'           => 'मनिषा गुरुङ',
		'team_members'     => "राजेश पौडेल | प्रधान सम्पादक | | २० वर्षको अनुभव भएका राजनीतिक पत्रकार\nमनिषा गुरुङ | सम्पादक | | अर्थ र नीतिगत विषयमा विशेषज्ञता\nअनिता शर्मा | वरिष्ठ संवाददाता | | सहरी विकास र यातायात\nसुरेश भट्टराई | आर्थिक संवाददाता | | बैंकिङ, बजार र लगानी\nप्रकाश राई | खेलकुद संवाददाता | | क्रिकेट र फुटबल\nनिशा तामाङ | प्रविधि संवाददाता | | AI, स्टार्टअप र डिजिटल सुरक्षा",
		's_facebook'       => 'https://www.facebook.com/',
		's_x'              => 'https://x.com/',
		's_youtube'        => 'https://www.youtube.com/',
		's_instagram'      => 'https://www.instagram.com/',
		's_tiktok'         => 'https://www.tiktok.com/',
		'live_btn'         => $live ? 1 : 0,
		'live_url'         => $live ? get_permalink( $live ) : '',
		'live_label'       => 'LIVE',
		'poll_on'          => 1,
		'poll_q'           => 'तपाईं सार्वजनिक यातायातमा विद्युतीय बस प्रयोग गर्नुहुन्छ?',
		'poll_opts'        => "हो, नियमित\nकहिलेकाहीँ\nअहिलेसम्म छैन",
		'gold_fine'        => '1,85,200',
		'gold_tejabi'      => '1,84,300',
		'silver'           => '2,350',
		'gold_date'        => nova_bs_string( time() ) . ' (नमुना दर)',
		'ad_header_on'     => 1, 'ad_header_img' => $ad . 'leader.jpg', 'ad_header_link' => $adv, 'ad_header_device' => 'desktop',
		'ad_home_1_on'     => 1, 'ad_home_1_img' => $ad . 'wide.jpg', 'ad_home_1_link' => $adv,
		'ad_sidebar_on'    => 1, 'ad_sidebar_img' => $ad . 'box.jpg', 'ad_sidebar_link' => $adv,
		'ad_article_inline_on' => 1, 'ad_article_inline_img' => $ad . 'leader.jpg', 'ad_article_inline_link' => $adv,
	) );
	update_option( 'nova_rashifal', array( 'date' => nova_bs_string( time(), true ), 'signs' => nova_demo_rashifal() ) );
	if ( ! empty( $pages['home'] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', (int) $pages['home'] );
	}
	if ( ! empty( $pages['latest'] ) ) { update_option( 'page_for_posts', (int) $pages['latest'] ); }
	update_option( 'posts_per_page', 12 );
	/* WordPress को नमुना "Hello world!" र "Sample Page" नछोइएका भए ट्र्यासमा */
	foreach ( array( array( 'hello-world', 'post' ), array( 'sample-page', 'page' ) ) as $def ) {
		$p = get_page_by_path( $def[0], OBJECT, $def[1] );
		if ( $p && 'publish' === $p->post_status && $p->post_modified_gmt === $p->post_date_gmt ) { wp_trash_post( $p->ID ); }
	}
	if ( ! get_option( 'blogdescription' ) ) { update_option( 'blogdescription', 'सत्य, तथ्य र निष्पक्ष' ); }
	if ( ! get_option( 'permalink_structure' ) ) { update_option( 'permalink_structure', '/%postname%/' ); }
	update_option( 'nova_poll_votes', array( 'hash' => nova_poll()['hash'], 'v' => array( 128, 76, 41 ) ), false );
	foreach ( array( 'nova_ticker', 'nova_trend_tags', 'nova_brief_v1' ) as $t ) { delete_transient( $t ); }
	if ( function_exists( 'nova_flush_mega' ) ) { nova_flush_mega(); }
	flush_rewrite_rules();
	return 'सेटिङ, गृहपृष्ठ, विज्ञापन र राशिफल तयार';
}

/** सेटिङ प्यानल बाहिर पनि चल्ने खण्ड सफा गर्ने */
function nova_sanitize_section_lite( $s ) {
	return function_exists( 'nova_sanitize_section' ) ? nova_sanitize_section( $s ) : $s;
}


/* ---------- टुल्सको डेमो ---------- */

function nova_demo_tools() {
	$media = get_option( 'nova_demo_media', array() );
	$media = is_array( $media ) ? $media : array();
	$m     = function ( $k ) use ( $media ) { return (int) ( $media[ $k ] ?? 0 ); };
	$made  = array();
	$mk    = function ( $key, $args, $meta = array() ) {
		$id = nova_demo_find( $key, $args['post_type'] );
		if ( ! $id ) {
			$id = wp_insert_post( array_merge( array( 'post_status' => 'publish' ), $args ), true );
			if ( is_wp_error( $id ) ) { return 0; }
			update_post_meta( $id, '_nova_demo', $key );
			nova_demo_track( 'posts', $id );
		}
		foreach ( $meta as $k => $v ) { update_post_meta( $id, $k, $v ); }
		return $id;
	};

	/* टुल्स खोल्ने (डेमोमा देखिने गरी) */
	$tools = get_option( 'bdn_tools', array() );
	$tools = is_array( $tools ) ? $tools : array();
	foreach ( bdn_tools() as $k => $t ) { if ( ! isset( $tools[ $k ] ) ) { $tools[ $k ] = $t[3]; } }
	foreach ( array( 'stories', 'team', 'polls', 'epaper', 'patro', 'videos', 'live', 'breaking', 'horoscope', 'ads', 'title_color', 'reader' ) as $k ) { $tools[ $k ] = 1; }
	update_option( 'bdn_tools', $tools );
	bdn_tool_on( 'flush' );
	foreach ( array( 'bdn_story' => array( 'Stories', 'स्टोरी' ), 'bdn_team' => array( 'Team', 'सदस्य' ), 'bdn_poll' => array( 'Polls', 'मतदान' ), 'bdn_epaper' => array( 'ई-पेपर', 'अंक' ), 'bdn_ad' => array( 'Ads', 'विज्ञापन' ) ) as $pt => $l ) {
		if ( ! post_type_exists( $pt ) ) { bdn_cpt( $pt, $l[0], $l[1], '' ); }
	}

	/* Stories */
	$stories = array(
		array( 'आजका तस्बिर', array( 'city', 'bus', 'airport' ), 'post-0', 'story' ),
		array( 'हिमपात लाइभ', array( 'snow', 'mountain', 'road' ), 'post-27', 'story' ),
		array( 'खेलकुद', array( 'cricket', 'stadium' ), 'post-3', 'story' ),
		array( 'तिहारको रौनक', array( 'festival', 'music', 'temple' ), 'post-20', 'reel' ),
		array( 'प्रविधि', array( 'ai', 'phone', 'tech' ), 'post-4', 'story' ),
		array( 'बजार अपडेट', array( 'gold', 'chart', 'market' ), 'post-12', 'story' ),
		array( 'यात्रा', array( 'river', 'mountain', 'farm' ), 'post-26', 'story' ),
	);
	foreach ( $stories as $i => $st ) {
		$ids  = array_filter( array_map( $m, $st[1] ) );
		$link = nova_demo_find( $st[2] );
		$id   = $mk( 'story-' . $i, array( 'post_type' => 'bdn_story', 'post_title' => $st[0], 'post_date' => wp_date( 'Y-m-d H:i:s', time() - ( $i + 1 ) * 1500 ) ), array( 'bdn_slides' => implode( ',', $ids ), 'bdn_kind' => $st[3], 'bdn_link' => $link ? get_permalink( $link ) : '', 'bdn_hours' => 0 ) );
		if ( $id && $ids ) { set_post_thumbnail( $id, reset( $ids ) ); }
	}
	$made[] = 'स्टोरी ' . count( $stories );

	/* टिम */
	$team = array(
		array( 'राजेश पौडेल', 'प्रधान सम्पादक', 'सम्पादकीय', '२० वर्षको अनुभव भएका राजनीतिक पत्रकार।' ),
		array( 'मनिषा गुरुङ', 'सम्पादक', 'सम्पादकीय', 'अर्थ र नीतिगत विषयमा विशेषज्ञता।' ),
		array( 'अनिता शर्मा', 'वरिष्ठ संवाददाता', 'संवाददाता', 'सहरी विकास र यातायात।' ),
		array( 'सुरेश भट्टराई', 'आर्थिक संवाददाता', 'संवाददाता', 'बैंकिङ, बजार र लगानी।' ),
		array( 'प्रकाश राई', 'खेलकुद संवाददाता', 'संवाददाता', 'क्रिकेट र फुटबल।' ),
		array( 'निशा तामाङ', 'प्रविधि संवाददाता', 'संवाददाता', 'AI, स्टार्टअप र डिजिटल सुरक्षा।' ),
		array( 'सरिता के.सी.', 'अध्यक्ष', 'व्यवस्थापन', '' ),
		array( 'अनिल महर्जन', 'प्रबन्ध निर्देशक', 'व्यवस्थापन', '' ),
	);
	foreach ( $team as $i => $t ) {
		$mk( 'team-' . $i, array( 'post_type' => 'bdn_team', 'post_title' => $t[0], 'post_content' => $t[3], 'menu_order' => $i ), array( 'bdn_role' => $t[1], 'bdn_group' => $t[2], 'bdn_email' => 'news@example.com' ) );
	}
	$made[] = 'टिम ' . count( $team );

	/* मतदान */
	$polls = array(
		array( 'तपाईं सार्वजनिक यातायातमा विद्युतीय बस प्रयोग गर्नुहुन्छ?', "हो, नियमित\nकहिलेकाहीँ\nअहिलेसम्म छैन", array( 128, 76, 41 ) ),
		array( 'स्थानीय तहका सेवा अनलाइन हुँदा काम छिटो हुन्छ भन्नेमा सहमत हुनुहुन्छ?', "पूर्ण सहमत\nकेही हदसम्म\nअसहमत", array( 212, 98, 37 ) ),
	);
	foreach ( $polls as $i => $pl ) {
		$votes = array();
		foreach ( explode( "\n", $pl[1] ) as $j => $o ) { $votes[ md5( $o ) ] = $pl[2][ $j ]; }
		$mk( 'poll-' . $i, array( 'post_type' => 'bdn_poll', 'post_title' => $pl[0], 'post_date' => wp_date( 'Y-m-d H:i:s', time() - $i * 7200 ) ), array( 'bdn_opts' => $pl[1], 'bdn_votes' => $votes, 'bdn_end' => wp_date( 'Y-m-d', time() + 20 * DAY_IN_SECONDS ) ) );
	}
	$made[] = 'मतदान ' . count( $polls );

	/* ई-पेपर: पाना फोटो */
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$pmap = get_option( 'nova_demo_epaper', array() );
	$pmap = is_array( $pmap ) ? $pmap : array();
	for ( $i = 1; $i <= 4; $i++ ) {
		if ( ! empty( $pmap[ $i ] ) && get_post( $pmap[ $i ] ) ) { continue; }
		$file = NOVA_DIR . '/inc/demo/images/epaper-' . $i . '.jpg';
		if ( ! file_exists( $file ) ) { continue; }
		$up = wp_upload_bits( 'bdn-epaper-demo-' . $i . '.jpg', null, file_get_contents( $file ) ); // phpcs:ignore
		if ( ! empty( $up['error'] ) ) { continue; }
		$aid = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => 'ई-पेपर पाना ' . $i, 'post_status' => 'inherit' ), $up['file'] );
		if ( ! $aid || is_wp_error( $aid ) ) { continue; }
		wp_update_attachment_metadata( $aid, wp_generate_attachment_metadata( $aid, $up['file'] ) );
		update_post_meta( $aid, '_nova_demo', 'epaper-' . $i );
		nova_demo_track( 'media', $aid );
		$pmap[ $i ] = $aid;
	}
	update_option( 'nova_demo_epaper', $pmap, false );
	if ( $pmap ) {
		ksort( $pmap );
		$bs = nova_bs_string( time(), true );
		$e1 = $mk( 'epaper-0', array( 'post_type' => 'bdn_epaper', 'post_title' => 'नमुना दैनिक — आजको अंक' ), array( 'bdn_pages' => implode( ',', $pmap ), 'bdn_date' => $bs ) );
		$e2 = $mk( 'epaper-1', array( 'post_type' => 'bdn_epaper', 'post_title' => 'नमुना दैनिक — हिजोको अंक', 'post_date' => wp_date( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ), array( 'bdn_pages' => implode( ',', array_reverse( $pmap ) ), 'bdn_date' => nova_bs_string( time() - DAY_IN_SECONDS, true ) ) );
		if ( $e1 ) { set_post_thumbnail( $e1, reset( $pmap ) ); }
		if ( $e2 ) { set_post_thumbnail( $e2, end( $pmap ) ); }
		$made[] = 'ई-पेपर २ अंक';
	}

	/* विज्ञापन क्याम्पेन */
	$pages = get_option( 'nova_demo_pages', array() );
	$adv   = ! empty( $pages['advertise'] ) ? get_permalink( $pages['advertise'] ) : home_url( '/' );
	$mk( 'ad-0', array( 'post_type' => 'bdn_ad', 'post_title' => 'नमुना क्याम्पेन — फुटर माथि' ), array( 'bdn_slot' => 'footer_top', 'bdn_img' => NOVA_URI . '/assets/img/ads/wide.jpg', 'bdn_link' => $adv, 'bdn_device' => 'all', 'bdn_client' => 'नमुना विज्ञापनदाता', 'bdn_start' => wp_date( 'Y-m-d' ), 'bdn_end' => wp_date( 'Y-m-d', time() + 30 * DAY_IN_SECONDS ), 'bdn_ad_stats' => array( 'v' => 1840, 'c' => 37, 'd' => array() ) ) );
	delete_transient( 'bdn_ads_live' );
	$made[] = 'विज्ञापन क्याम्पेन';

	/* लाइभ अपडेट */
	$live = nova_demo_find( 'post-27' );
	if ( $live ) {
		$now = time();
		$e   = array(
			array( 'मुग्लिन सडक फेरि सुचारु', 'हिउँ पन्छाइसकेपछि मुग्लिन-पोखरा सडकखण्डमा एकतर्फी सवारी चल्न थालेको छ। चालकलाई चेन राखेर मात्र यात्रा गर्न आग्रह गरिएको छ।', 1, 12 ),
			array( '', 'मुस्ताङ र मनाङमा दुई फिटसम्म हिउँ परेको स्थानीय प्रशासनले जनाएको छ। विद्यालय आज बन्द गरिएका छन्।', 0, 38 ),
			array( 'उडान प्रभावित', 'जोमसोम र लुक्ला जाने बिहानका सबै उडान मौसम खराबीका कारण रद्द भएका छन्। यात्रुलाई टिकट मिति परिवर्तन गर्न निःशुल्क सुविधा दिइएको छ।', 0, 75 ),
			array( 'मौसम पूर्वानुमान', 'जल तथा मौसम विज्ञान विभागका अनुसार भोलि दिउँसोसम्म पश्चिमी वायुको प्रभाव रहनेछ। उच्च पहाडी क्षेत्रमा थप हिमपात हुन सक्छ।', 0, 120 ),
			array( 'हिमपात सुरु', 'बिहान ९ बजेदेखि दुईवटा राजमार्गका केही खण्डमा हिमपात सुरु भएको छ। ट्राफिक प्रहरीले सवारी रोकेको छ।', 0, 180 ),
		);
		$entries = array();
		foreach ( $e as $i => $x ) { $entries[] = array( 'id' => 'demo' . $i, 't' => $now - $x[3] * MINUTE_IN_SECONDS, 'h' => $x[0], 'b' => $x[1], 'u' => 'अनिता शर्मा', 'pin' => $x[2] ); }
		update_post_meta( $live, 'bdn_live_entries', $entries );
		update_post_meta( $live, 'nova_live', '1' );
		$made[] = 'लाइभ अपडेट ५';
	}

	/* शीर्षक रंग */
	$tc = nova_demo_find( 'post-12' );
	if ( $tc ) { update_post_meta( $tc, 'bdn_title_hl', 'नयाँ उचाइमा' ); update_post_meta( $tc, 'bdn_title_hlc', '#c8102e' ); }

	/* राशिफल: साप्ताहिक, मासिक, वार्षिक */
	$signs = nova_demo_rashifal();
	$per   = array();
	foreach ( array( 'week' => 'यो हप्ता', 'month' => 'यो महिना', 'year' => 'यो वर्ष' ) as $k => $l ) {
		$s = array();
		foreach ( $signs as $sk => $txt ) { $s[ $sk ] = $l . ': ' . $txt . ' धैर्य र योजनाले राम्रो नतिजा दिनेछ।'; }
		$per[ $k ] = array( 'date' => $l, 'signs' => $s, 'saved' => time() );
	}
	update_option( 'bdn_rashifal_periods', $per );

	foreach ( array( 'bdn_patro', 'bdn_epaper', 'bdn_videos', 'bdn_poll', 'nova_team' ) as $sc ) { delete_transient( 'nova_pg_' . $sc ); }
	return 'टुल्स डेमो: ' . implode( ', ', $made );
}

/* ---------- हटाउने ---------- */

function nova_demo_remove() {
	$ids = nova_demo_ids();
	foreach ( $ids['comments'] as $id ) { wp_delete_comment( $id, true ); }
	foreach ( $ids['posts'] as $id ) { wp_delete_post( $id, true ); }
	foreach ( $ids['pages'] as $id ) { wp_delete_post( $id, true ); }
	foreach ( $ids['media'] as $id ) { wp_delete_attachment( $id, true ); }
	foreach ( $ids['menus'] as $id ) { wp_delete_nav_menu( $id ); }
	foreach ( $ids['terms'] as $id ) {
		$t = get_term( $id, 'category' );
		if ( $t && ! is_wp_error( $t ) && 0 === (int) $t->count ) { wp_delete_term( $id, 'category' ); }
	}
	if ( in_array( (int) get_option( 'page_on_front' ), $ids['pages'], true ) ) {
		update_option( 'show_on_front', 'posts' );
		update_option( 'page_on_front', 0 );
	}
	if ( in_array( (int) get_option( 'page_for_posts' ), $ids['pages'], true ) ) { update_option( 'page_for_posts', 0 ); }
	delete_option( 'nova_demo_ids' );
	delete_option( 'nova_demo_media' );
	delete_option( 'nova_demo_pages' );
	delete_option( 'nova_demo_epaper' );
	delete_transient( 'bdn_ads_live' );
	foreach ( array( 'nova_ticker', 'nova_trend_tags', 'nova_brief_v1' ) as $t ) { delete_transient( $t ); }
	if ( function_exists( 'nova_flush_mega' ) ) { nova_flush_mega(); }
	return 'डेमो हटाइयो';
}
