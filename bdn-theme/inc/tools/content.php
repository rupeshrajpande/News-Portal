<?php
/**
 * सामग्री टुल्स: Breaking, Live Updates, Stories & Reels, Team, ब्रोडकास्ट, ई-पेपर, नेपाली पात्रो,
 * News Video, Polls, राशिफल
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ======================================================================
 * Breaking News
 * ==================================================================== */

bdn_fields( 'breaking', array(
	'ब्रेकिङ सेटिङ' => array(
		array( 'brk_hours', 'number', 'ब्रेकिङ कति घण्टासम्म देखाउने', 'यति घण्टाभन्दा पुराना ब्रेकिङ आफैँ हट्छन्।', array( 'min' => 1, 'max' => 168 ) ),
		array( 'brk_text', 'text', 'हातले लेखिएको ब्रेकिङ (वैकल्पिक)', 'ढाँचा: पाठ | लिंक। यो भरे समाचारको सट्टा यही देखिन्छ। खाली राखे स्वचालित।' ),
		array( 'breaking_banner', 'toggle', 'गृहपृष्ठमा ब्रेकिङ ब्यानर देखाउने', '' ),
	),
) );

add_action( 'admin_menu', function () {
	bdn_add_page( 'breaking', 'Breaking News', 'edit_others_posts', 'bdn-breaking', 'bdn_breaking_page' );
	bdn_add_page( 'live', 'Live Updates', 'edit_posts', 'bdn-live', 'bdn_live_page' );
	bdn_add_page( 'videos', 'News Video', 'edit_posts', 'bdn-videos', 'bdn_videos_page' );
	bdn_add_page( 'patro', 'Nepali Calendar — नेपाली पात्रो', 'edit_posts', 'bdn-patro', 'bdn_patro_page', 'Nepali Calendar' );
	bdn_add_page( 'horoscope', 'राशिफल (Nepali Horoscopes)', 'edit_others_posts', 'nova-rashifal', 'bdn_rashifal_page', 'राशिफल' );
}, 20 );

function bdn_breaking_page() {
	bdn_page_open( 'Breaking News', 'ब्रेकिङ समाचार व्यवस्थापन', '🔥' );
	$hours = max( 1, (int) nova_opt( 'brk_hours', 24 ) );
	$list  = get_posts( array( 'posts_per_page' => 30, 'post_status' => array( 'publish', 'future' ), 'meta_query' => array( array( 'key' => 'nova_breaking', 'value' => '1' ) ) ) );
	echo '<div class="bdn-grid2"><div class="nova-group"><h3>ब्रेकिङमा रहेका समाचार</h3><table class="widefat striped bdn-table"><thead><tr><th>समाचार</th><th>समय</th><th>स्थिति</th><th></th></tr></thead><tbody>';
	if ( ! $list ) { echo '<tr><td colspan="4">अहिले कुनै ब्रेकिङ छैन।</td></tr>'; }
	foreach ( $list as $p ) {
		$live = ( time() - get_post_time( 'U', true, $p ) ) < $hours * HOUR_IN_SECONDS;
		echo '<tr><td><a href="' . esc_url( get_edit_post_link( $p ) ) . '"><b>' . esc_html( get_the_title( $p ) ) . '</b></a></td><td>' . esc_html( bdn_ago( get_post_time( 'U', true, $p ) ) ) . '</td><td>' . ( $live ? '<span class="bdn-status bdn-status--live">देखिँदै</span>' : '<span class="bdn-status bdn-status--draft">म्याद सकियो</span>' ) . '</td><td><a class="button button-small" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_toggle_breaking&post=' . $p->ID . '&back=bdn-breaking' ), 'bdn_brk_' . $p->ID ) ) . '">हटाउने</a></td></tr>';
	}
	echo '</tbody></table></div>';
	$recent = get_posts( array( 'posts_per_page' => 40, 'meta_query' => array( 'relation' => 'OR', array( 'key' => 'nova_breaking', 'compare' => 'NOT EXISTS' ), array( 'key' => 'nova_breaking', 'value' => '1', 'compare' => '!=' ) ) ) );
	echo '<div class="nova-group"><h3>नयाँ ब्रेकिङ बनाउनुहोस्</h3><form method="get" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_toggle_breaking"><input type="hidden" name="back" value="bdn-breaking">';
	wp_nonce_field( 'bdn_brk_any', '_wpnonce', false );
	echo '<p><select name="post" class="widefat">';
	foreach ( $recent as $p ) { echo '<option value="' . (int) $p->ID . '">' . esc_html( bdn_ago( get_post_time( 'U', true, $p ) ) . ' — ' . get_the_title( $p ) ) . '</option>'; }
	echo '</select></p><p><button class="button button-primary">🔥 ब्रेकिङ बनाउनुहोस्</button></p></form><p class="description">समाचार सूचीमा पनि हरेक समाचारमुनि "ब्रेकिङ" लिंक छ।</p></div></div>';
	bdn_settings_form( 'breaking' );
	bdn_page_close();
}

/* ======================================================================
 * Live Updates
 * ==================================================================== */

function bdn_live_entries( $id ) {
	$e = get_post_meta( $id, 'bdn_live_entries', true );
	return is_array( $e ) ? $e : array();
}

function bdn_live_entry_html( $e ) {
	$t = (int) $e['t'];
	return '<article class="nv-lu__e' . ( ! empty( $e['pin'] ) ? ' is-pin' : '' ) . '" data-t="' . $t . '" id="live-' . esc_attr( $e['id'] ) . '"><div class="nv-lu__time"><b>' . esc_html( nova_digits( wp_date( 'H:i', $t ) ) ) . '</b><span>' . esc_html( nova_bs_string( $t ) ) . '</span></div><div class="nv-lu__body">' . ( ! empty( $e['pin'] ) ? '<span class="nv-lu__pin">महत्त्वपूर्ण</span>' : '' ) . ( $e['h'] ? '<h3>' . esc_html( $e['h'] ) . '</h3>' : '' ) . '<div class="nv-lu__txt">' . wpautop( wp_kses_post( $e['b'] ) ) . '</div>' . ( $e['u'] ? '<small>— ' . esc_html( $e['u'] ) . '</small>' : '' ) . '</div></article>';
}

function bdn_live_page() {
	$id = isset( $_GET['post'] ) ? absint( $_GET['post'] ) : 0; // phpcs:ignore
	bdn_page_open( 'Live Updates', 'मिनेट-मिनेटको अपडेट; पाठकको पेजमा आफैँ देखिन्छ', '🔴' );
	$lives = get_posts( array( 'posts_per_page' => 20, 'post_status' => array( 'publish', 'draft', 'future' ), 'meta_query' => array( array( 'key' => 'nova_live', 'value' => '1' ) ) ) );
	echo '<div class="bdn-grid2 bdn-grid2--side"><div class="nova-group"><h3>लाइभ समाचार</h3><ul class="bdn-media-list">';
	if ( ! $lives ) { echo '<li>अहिले कुनै लाइभ छैन।</li>'; }
	foreach ( $lives as $p ) {
		echo '<li' . ( $p->ID === $id ? ' class="is-on"' : '' ) . '><a href="' . esc_url( admin_url( 'admin.php?page=bdn-live&post=' . $p->ID ) ) . '"><span class="bdn-badge">LIVE</span> ' . esc_html( get_the_title( $p ) ) . '</a><small>' . esc_html( nova_digits( count( bdn_live_entries( $p->ID ) ) ) ) . ' अपडेट</small></li>';
	}
	echo '</ul><h3>नयाँ लाइभ सुरु गर्नुहोस्</h3><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_live_start">';
	wp_nonce_field( 'bdn_live' );
	echo '<p><select name="post" class="widefat"><option value="0">— नयाँ समाचार बनाउने —</option>';
	foreach ( get_posts( array( 'posts_per_page' => 30 ) ) as $p ) { echo '<option value="' . (int) $p->ID . '">' . esc_html( get_the_title( $p ) ) . '</option>'; }
	echo '</select></p><p><input type="text" name="title" class="widefat" placeholder="नयाँ भए शीर्षक: जस्तै — मतगणना लाइभ"></p><p><button class="button button-primary">🔴 लाइभ सुरु</button></p></form></div>';

	echo '<div class="nova-group">';
	if ( $id && 'post' === get_post_type( $id ) ) {
		$entries = bdn_live_entries( $id );
		echo '<h3>' . esc_html( get_the_title( $id ) ) . ' <a class="button button-small" href="' . esc_url( get_permalink( $id ) ) . '" target="_blank">पेज हेर्ने</a> <a class="button button-small" href="' . esc_url( get_edit_post_link( $id ) ) . '">सम्पादन</a></h3>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="bdn-live-form"><input type="hidden" name="action" value="bdn_live_add"><input type="hidden" name="post" value="' . (int) $id . '">';
		wp_nonce_field( 'bdn_live' );
		echo '<p><input type="text" name="h" class="widefat" placeholder="अपडेटको शीर्षक (वैकल्पिक)"></p>';
		wp_editor( '', 'bdn_live_b', array( 'textarea_name' => 'b', 'media_buttons' => true, 'teeny' => true, 'textarea_rows' => 6 ) );
		echo '<p><label><input type="checkbox" name="pin" value="1"> महत्त्वपूर्ण (माथि रातो चिन्ह)</label></p><p><button class="button button-primary button-large">अपडेट प्रकाशित गर्नुहोस्</button> <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_live_end&post=' . $id ), 'bdn_live' ) ) . '" data-confirm="लाइभ अन्त्य गर्ने? अपडेटहरू समाचारमै रहन्छन्।">लाइभ अन्त्य</a></p></form>';
		echo '<div class="bdn-live-entries">';
		if ( ! $entries ) { echo '<p class="description">अहिलेसम्म अपडेट छैन। माथिबाट पहिलो अपडेट थप्नुहोस्।</p>'; }
		foreach ( $entries as $e ) {
			echo '<div class="bdn-live-entry' . ( ! empty( $e['pin'] ) ? ' is-pin' : '' ) . '"><div><b>' . esc_html( nova_digits_force( wp_date( 'H:i', $e['t'] ) ) ) . '</b> · ' . esc_html( nova_bs_string( $e['t'] ) ) . ( $e['u'] ? ' · ' . esc_html( $e['u'] ) : '' ) . '</div>' . ( $e['h'] ? '<h4>' . esc_html( $e['h'] ) . '</h4>' : '' ) . '<div>' . wp_kses_post( wpautop( $e['b'] ) ) . '</div><a class="button-link-delete" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_live_del&post=' . $id . '&e=' . rawurlencode( $e['id'] ) ), 'bdn_live' ) ) . '" data-confirm="यो अपडेट मेटाउने?">मेटाउने</a></div>';
		}
		echo '</div>';
	} else {
		echo '<div class="bdn-empty"><b>🔴 लाइभ अपडेट कसरी चलाउने?</b><ol><li>बायाँबाट लाइभ समाचार छान्नुहोस् वा नयाँ सुरु गर्नुहोस्।</li><li>हरेक नयाँ घटनामा "अपडेट प्रकाशित गर्नुहोस्" थिच्नुहोस्।</li><li>पाठकले पेज रिफ्रेस नगरी नयाँ अपडेट देख्छन् (हरेक ' . esc_html( nova_digits_force( (int) nova_opt( 'live_poll' ) ) ) . ' सेकेन्डमा जाँचिन्छ)।</li></ol></div>';
	}
	echo '</div></div>';
	bdn_page_close();
}

function bdn_live_back( $id, $msg ) {
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-live&post=' . (int) $id . '&bdn_msg=' . rawurlencode( $msg ) ) );
	exit;
}

function bdn_live_touch( $id ) {
	clean_post_cache( $id );
	do_action( 'litespeed_purge_post', $id );
	if ( function_exists( 'rocket_clean_post' ) ) { rocket_clean_post( $id ); }
}

add_action( 'admin_post_bdn_live_start', function () {
	check_admin_referer( 'bdn_live' );
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'अनुमति छैन।' ); }
	$id = absint( $_POST['post'] ?? 0 );
	if ( ! $id ) {
		$title = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
		$id    = wp_insert_post( array( 'post_title' => $title ? $title : 'लाइभ अपडेट', 'post_status' => 'draft', 'post_content' => '' ) );
	}
	if ( ! $id || is_wp_error( $id ) || ! current_user_can( 'edit_post', $id ) ) { wp_die( 'समाचार बनेन।' ); }
	update_post_meta( $id, 'nova_live', '1' );
	bdn_log( 'activity', 'लाइभ सुरु: ' . get_the_title( $id ) );
	bdn_live_back( $id, 'लाइभ सुरु भयो। समाचार प्रकाशित नभएको भए सम्पादनबाट प्रकाशित गर्नुहोस्।' );
} );

add_action( 'admin_post_bdn_live_add', function () {
	check_admin_referer( 'bdn_live' );
	$id = absint( $_POST['post'] ?? 0 );
	if ( ! $id || ! current_user_can( 'edit_post', $id ) ) { wp_die( 'अनुमति छैन।' ); }
	$b = wp_kses_post( wp_unslash( $_POST['b'] ?? '' ) );
	$h = sanitize_text_field( wp_unslash( $_POST['h'] ?? '' ) );
	if ( '' === trim( wp_strip_all_tags( $b ) ) && ! $h && false === strpos( $b, '<img' ) ) { bdn_live_back( $id, 'अपडेट खाली छ।' ); }
	$e = bdn_live_entries( $id );
	array_unshift( $e, array( 'id' => substr( md5( uniqid( '', true ) ), 0, 8 ), 't' => time(), 'h' => $h, 'b' => $b, 'u' => wp_get_current_user()->display_name, 'pin' => empty( $_POST['pin'] ) ? 0 : 1 ) );
	update_post_meta( $id, 'bdn_live_entries', array_slice( $e, 0, 500 ) );
	update_post_meta( $id, 'nova_live', '1' );
	bdn_live_touch( $id );
	bdn_live_back( $id, 'अपडेट प्रकाशित भयो।' );
} );

add_action( 'admin_post_bdn_live_del', function () {
	check_admin_referer( 'bdn_live' );
	$id = absint( $_GET['post'] ?? 0 ); // phpcs:ignore
	if ( ! $id || ! current_user_can( 'edit_post', $id ) ) { wp_die( 'अनुमति छैन।' ); }
	$eid = sanitize_key( wp_unslash( $_GET['e'] ?? '' ) ); // phpcs:ignore
	update_post_meta( $id, 'bdn_live_entries', array_values( array_filter( bdn_live_entries( $id ), function ( $x ) use ( $eid ) { return $x['id'] !== $eid; } ) ) );
	bdn_live_touch( $id );
	bdn_live_back( $id, 'मेटियो।' );
} );

add_action( 'admin_post_bdn_live_end', function () {
	check_admin_referer( 'bdn_live' );
	$id = absint( $_GET['post'] ?? 0 ); // phpcs:ignore
	if ( ! $id || ! current_user_can( 'edit_post', $id ) ) { wp_die( 'अनुमति छैन।' ); }
	delete_post_meta( $id, 'nova_live' );
	update_post_meta( $id, 'bdn_live_ended', time() );
	bdn_live_touch( $id );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-live&bdn_msg=' . rawurlencode( 'लाइभ अन्त्य भयो।' ) ) );
	exit;
} );

/* समाचार पेजमा लाइभ खण्ड */
add_filter( 'the_content', function ( $content ) {
	if ( ! bdn_tool_on( 'live' ) || ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }
	$id      = get_the_ID();
	$entries = bdn_live_entries( $id );
	$on      = (bool) nova_meta( $id, 'live' );
	if ( ! $entries && ! $on ) { return $content; }
	$last = $entries ? (int) $entries[0]['t'] : 0;
	$h    = '<section class="nv-lu' . ( $on ? ' is-on' : '' ) . '" data-live="' . (int) $id . '" data-poll="' . (int) max( 10, (int) nova_opt( 'live_poll' ) ) . '" data-last="' . $last . '"' . ( $on ? '' : ' data-ended' ) . '>';
	$h   .= '<div class="nv-lu__head">' . ( $on ? '<span class="nv-lu__dot"><i></i>LIVE</span>' : '<span class="nv-lu__dot is-end">लाइभ सकियो</span>' ) . '<b>' . esc_html( nova_digits( count( $entries ) ) ) . ' अपडेट</b><span data-live-ago>' . ( $last ? 'अन्तिम: ' . esc_html( nova_time_ago( $last ) ) : '' ) . '</span></div>';
	$h   .= '<button type="button" class="nv-lu__new" data-live-new hidden>नयाँ अपडेट आयो ↑</button><div class="nv-lu__list" data-live-list>';
	foreach ( $entries as $e ) { $h .= bdn_live_entry_html( $e ); }
	$h .= '</div></section>';
	return $content . $h;
}, 20 );

add_action( 'rest_api_init', function () {
	register_rest_route( 'bdn/v1', '/live/(?P<id>\d+)', array(
		'methods' => 'GET', 'permission_callback' => '__return_true',
		'callback' => function ( WP_REST_Request $r ) {
			$id = (int) $r['id'];
			if ( 'publish' !== get_post_status( $id ) || 'post' !== get_post_type( $id ) ) { return new WP_Error( 'bdn_bad', 'भेटिएन', array( 'status' => 404 ) ); }
			$since = (int) $r->get_param( 'since' );
			$out   = array();
			foreach ( bdn_live_entries( $id ) as $e ) {
				if ( (int) $e['t'] <= $since ) { break; }
				$out[] = bdn_live_entry_html( $e );
			}
			$all = bdn_live_entries( $id );
			$res = new WP_REST_Response( array( 'html' => $out, 'last' => $all ? (int) $all[0]['t'] : 0, 'count' => count( $all ), 'on' => (bool) nova_meta( $id, 'live' ), 'label' => nova_digits( count( $all ) ) . ' अपडेट' ) );
			$res->header( 'Cache-Control', 'no-cache, max-age=0' );
			return $res;
		},
	) );
} );

/* ======================================================================
 * Stories & Reels
 * ==================================================================== */

function bdn_story_fields() {
	return array(
		'kind'   => array( 'select', 'प्रकार', '', array( 'story' => 'फोटो स्टोरी', 'reel' => 'भिडियो रिल (ठाडो)' ) ),
		'slides' => array( 'gallery', 'स्टोरीका फोटो (क्रमैसँग)', 'हरेक फोटो ५ सेकेन्ड देखिन्छ। फोटोको Caption पनि देखिन्छ।' ),
		'video'  => array( 'url', 'रिल भिडियो (MP4 वा YouTube Shorts लिंक)', 'ठाडो (९:१६) भिडियो राम्रो देखिन्छ।' ),
		'link'   => array( 'url', '"थप पढ्नुहोस्" लिंक', 'समाचारको लिंक (वैकल्पिक)' ),
		'hours'  => array( 'number', 'कति घण्टा देखाउने (० = सधैँ)', '' ),
	);
}

add_action( 'init', function () {
	if ( bdn_tool_on( 'stories' ) ) {
		bdn_cpt( 'bdn_story', 'Stories & Reels', 'स्टोरी', 'dashicons-format-gallery', array( 'title', 'thumbnail' ), array( 'menu_position' => 6 ) );
	}
	if ( bdn_tool_on( 'team' ) ) {
		bdn_cpt( 'bdn_team', 'Team Members', 'सदस्य', 'dashicons-groups', array( 'title', 'thumbnail', 'page-attributes', 'editor' ), array( 'menu_position' => 26 ) );
	}
	if ( bdn_tool_on( 'broadcast' ) ) {
		bdn_cpt( 'bdn_broadcast', 'ब्रोडकास्ट', 'ब्रोडकास्ट', 'dashicons-microphone', array( 'title', 'thumbnail' ), array( 'menu_position' => 7 ) );
	}
	if ( bdn_tool_on( 'epaper' ) ) {
		bdn_cpt( 'bdn_epaper', 'ई-पेपर', 'अंक', 'dashicons-book-alt', array( 'title', 'thumbnail' ), array( 'menu_position' => 8 ) );
	}
	if ( bdn_tool_on( 'polls' ) ) {
		bdn_cpt( 'bdn_poll', 'BDN Polls', 'मतदान', 'dashicons-chart-bar', array( 'title' ), array( 'menu_position' => 27 ) );
	}
} );

add_action( 'add_meta_boxes', function () {
	$boxes = array(
		'bdn_story'     => array( 'स्टोरी विवरण', 'bdn_story_fields' ),
		'bdn_team'      => array( 'सदस्य विवरण', 'bdn_team_fields' ),
		'bdn_broadcast' => array( 'प्रसारण विवरण', 'bdn_broadcast_fields' ),
		'bdn_epaper'    => array( 'ई-पेपर पाना', 'bdn_epaper_fields' ),
		'bdn_poll'      => array( 'मतदान विकल्प', 'bdn_poll_fields' ),
	);
	foreach ( $boxes as $type => $b ) {
		add_meta_box( 'bdn_mb_' . $type, $b[0], function ( $post ) use ( $b, $type ) {
			bdn_mb_render( $post, call_user_func( $b[1] ) );
			if ( 'bdn_poll' === $type ) { bdn_poll_admin_results( $post ); }
			if ( in_array( $type, array( 'bdn_story', 'bdn_epaper', 'bdn_broadcast', 'bdn_poll' ), true ) ) {
				$sc = array( 'bdn_story' => '[bdn_stories]', 'bdn_epaper' => '[bdn_epaper]', 'bdn_broadcast' => '[bdn_broadcast]', 'bdn_poll' => '[bdn_poll id="' . $post->ID . '"]' );
				echo '<p class="description">पेजमा देखाउन: <code>' . esc_html( $sc[ $type ] ) . '</code></p>';
			}
		}, $type, 'normal', 'high' );
	}
} );

foreach ( array( 'bdn_story' => 'bdn_story_fields', 'bdn_team' => 'bdn_team_fields', 'bdn_broadcast' => 'bdn_broadcast_fields', 'bdn_epaper' => 'bdn_epaper_fields', 'bdn_poll' => 'bdn_poll_fields' ) as $bdn_type => $bdn_fn ) {
	add_action( 'save_post_' . $bdn_type, function ( $id ) use ( $bdn_fn ) { bdn_mb_save( $id, call_user_func( $bdn_fn ) ); } );
}
unset( $bdn_type, $bdn_fn );

/** स्टोरीहरूको डाटा */
function bdn_stories_data( $count = 12 ) {
	$out = array();
	foreach ( get_posts( array( 'post_type' => 'bdn_story', 'posts_per_page' => $count, 'post_status' => 'publish' ) ) as $p ) {
		$hours = (int) get_post_meta( $p->ID, 'bdn_hours', true );
		if ( $hours > 0 && ( time() - get_post_time( 'U', true, $p ) ) > $hours * HOUR_IN_SECONDS ) { continue; }
		$kind   = get_post_meta( $p->ID, 'bdn_kind', true ) === 'reel' ? 'reel' : 'story';
		$slides = array();
		foreach ( array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $p->ID, 'bdn_slides', true ) ) ) ) as $aid ) {
			$src = wp_get_attachment_image_url( $aid, 'large' );
			if ( $src ) { $slides[] = array( 'type' => 'img', 'src' => $src, 'cap' => wp_get_attachment_caption( $aid ) ); }
		}
		$video = (string) get_post_meta( $p->ID, 'bdn_video', true );
		if ( $video ) {
			$e = bdn_embed( $video );
			if ( 'youtube' === $e[0] ) {
				array_unshift( $slides, array( 'type' => 'yt', 'src' => 'https://www.youtube-nocookie.com/embed/' . $e[3] . '?autoplay=1&playsinline=1&rel=0&controls=0', 'cap' => '' ) );
			} elseif ( 'file' === $e[0] ) {
				array_unshift( $slides, array( 'type' => 'video', 'src' => $e[1], 'cap' => '' ) );
			}
		}
		$cover = get_the_post_thumbnail_url( $p, 'nova-sm' );
		if ( ! $cover && $slides && 'img' === $slides[0]['type'] ) { $cover = $slides[0]['src']; }
		if ( ! $cover && $video ) { $e = bdn_embed( $video ); $cover = $e[2]; }
		if ( ! $slides && $cover ) { $slides[] = array( 'type' => 'img', 'src' => get_the_post_thumbnail_url( $p, 'large' ), 'cap' => '' ); }
		if ( ! $slides ) { continue; }
		$out[] = array( 'id' => $p->ID, 'title' => get_the_title( $p ), 'kind' => $kind, 'cover' => $cover, 'link' => (string) get_post_meta( $p->ID, 'bdn_link', true ), 'ago' => nova_time_ago( get_post_time( 'U', true, $p ) ), 'slides' => $slides );
	}
	return $out;
}

function bdn_stories_html( $count = 12, $title = '' ) {
	$data = bdn_stories_data( $count );
	if ( ! $data ) { return ''; }
	$h = '<div class="nv-stories" data-stories>';
	foreach ( $data as $i => $s ) {
		$h .= '<button type="button" class="nv-story nv-story--' . esc_attr( $s['kind'] ) . '" data-story="' . (int) $i . '"><span class="nv-story__ring">' . ( $s['cover'] ? '<img src="' . esc_url( $s['cover'] ) . '" alt="" loading="lazy">' : '' ) . ( 'reel' === $s['kind'] ? '<i>▶</i>' : '' ) . '</span><b>' . esc_html( wp_trim_words( $s['title'], 6, '…' ) ) . '</b></button>';
	}
	$h .= '<script type="application/json" data-stories-json>' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . '</script></div>';
	return $h;
}

add_shortcode( 'bdn_stories', function ( $a ) {
	$a = shortcode_atts( array( 'count' => 12 ), $a );
	return bdn_tool_on( 'stories' ) ? bdn_stories_html( max( 1, min( 30, (int) $a['count'] ) ) ) : '';
} );

/* गृहपृष्ठ खण्ड */
add_filter( 'nova_section_types', function ( $t ) {
	if ( bdn_tool_on( 'stories' ) ) { $t['stories'] = array( 'Stories & Reels', 'गोलो फोटो स्टोरी र रिल्स', 'title,count' ); }
	if ( bdn_tool_on( 'videos' ) ) { $t['videos'] = array( 'भिडियो ग्यालरी', 'पप-अप प्लेयरसहित भिडियो कार्ड', 'title,cat,count,style,more' ); }
	if ( bdn_tool_on( 'polls' ) ) { $t['bdn_poll'] = array( 'मतदान', 'पछिल्लो सक्रिय मतदान', 'title,style' ); }
	if ( bdn_tool_on( 'patro' ) ) { $t['patro'] = array( 'नेपाली पात्रो', 'यो महिनाको पात्रो र बिदा', 'title,style' ); }
	if ( bdn_tool_on( 'epaper' ) ) { $t['epaper'] = array( 'ई-पेपर', 'आजको अंक र पुराना अंक', 'title,style' ); }
	return $t;
} );

function nova_sec_stories( $s ) {
	$h = bdn_stories_html( max( 4, (int) $s['count'] ) );
	return $h ? ( $s['title'] ? nova_sec_head( $s['title'] ) : '' ) . $h : '';
}

/* ======================================================================
 * Team Members
 * ==================================================================== */

function bdn_team_fields() {
	return array(
		'role'  => array( 'text', 'पद', 'जस्तै: प्रधान सम्पादक' ),
		'group' => array( 'text', 'समूह', 'जस्तै: सम्पादकीय, व्यवस्थापन, संवाददाता — एउटै समूहका सदस्य सँगै देखिन्छन्।' ),
		'phone' => array( 'text', 'फोन', '' ),
		'email' => array( 'text', 'इमेल', '' ),
		'fb'    => array( 'url', 'Facebook', '' ),
		'x'     => array( 'url', 'X (Twitter)', '' ),
	);
}

function bdn_team_html( $a = array() ) {
	$q = array( 'post_type' => 'bdn_team', 'posts_per_page' => 200, 'post_status' => 'publish', 'orderby' => array( 'menu_order' => 'ASC', 'date' => 'ASC' ) );
	$members = get_posts( $q );
	if ( ! $members ) { return ''; }
	$groups = array();
	foreach ( $members as $m ) {
		$g = trim( (string) get_post_meta( $m->ID, 'bdn_group', true ) );
		if ( ! empty( $a['group'] ) && $g !== $a['group'] ) { continue; }
		$groups[ $g ][] = $m;
	}
	$h = '';
	foreach ( $groups as $g => $list ) {
		if ( $g && count( $groups ) > 1 ) { $h .= '<h2 class="nv-team__g">' . esc_html( $g ) . '</h2>'; }
		$h .= '<div class="nv-team">';
		foreach ( $list as $m ) {
			$name = get_the_title( $m );
			$img  = get_the_post_thumbnail_url( $m, 'nova-sm' );
			$bio  = wp_trim_words( wp_strip_all_tags( $m->post_content ), 30 );
			$link = '';
			foreach ( array( 'phone' => 'tel:', 'email' => 'mailto:', 'fb' => '', 'x' => '' ) as $k => $pre ) {
				$v = (string) get_post_meta( $m->ID, 'bdn_' . $k, true );
				if ( ! $v ) { continue; }
				$icons = array( 'phone' => 'phone', 'email' => 'mail', 'fb' => 'facebook', 'x' => 'x' );
				$link .= '<a href="' . esc_url( $pre . $v ) . '"' . ( $pre ? '' : ' target="_blank" rel="noopener"' ) . ' aria-label="' . esc_attr( $k ) . '">' . nova_icon( $icons[ $k ], 15 ) . '</a>';
			}
			$h .= '<article class="nv-team__c">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( $name ) . '" loading="lazy">' : nova_avatar_initials( $name, 96 ) ) . '<h3>' . esc_html( $name ) . '</h3><span>' . esc_html( (string) get_post_meta( $m->ID, 'bdn_role', true ) ) . '</span>' . ( $bio ? '<p>' . esc_html( $bio ) . '</p>' : '' ) . ( $link ? '<div class="nv-team__s">' . $link . '</div>' : '' ) . '</article>';
		}
		$h .= '</div>';
	}
	return $h;
}

add_filter( 'manage_bdn_team_posts_columns', function ( $c ) { return array_merge( array_slice( $c, 0, 2 ), array( 'bdn_role' => 'पद', 'bdn_group' => 'समूह', 'menu_order' => 'क्रम' ), array_slice( $c, 2 ) ); } );
add_action( 'manage_bdn_team_posts_custom_column', function ( $col, $id ) {
	if ( 'menu_order' === $col ) { echo (int) get_post_field( 'menu_order', $id ); return; }
	echo esc_html( (string) get_post_meta( $id, $col, true ) );
}, 10, 2 );

/* ======================================================================
 * ब्रोडकास्ट (Live TV / Radio)
 * ==================================================================== */

function bdn_broadcast_fields() {
	return array(
		'kind'     => array( 'select', 'प्रकार', '', array( 'tv' => 'लाइभ टिभी / भिडियो', 'radio' => 'रेडियो / अडियो' ) ),
		'stream'   => array( 'url', 'स्ट्रिम लिंक', 'YouTube Live, .m3u8 (HLS), .mp3/.aac रेडियो स्ट्रिम।' ),
		'schedule' => array( 'textarea', 'कार्यक्रम तालिका', 'जस्तै: बिहान ७:०० — बिहानी समाचार (एक लाइनमा एक)' ),
		'floating' => array( 'check', 'साइटभरि तैरने रेडियो बटन देखाउने', '' ),
	);
}

function bdn_broadcast_items() {
	return get_posts( array( 'post_type' => 'bdn_broadcast', 'posts_per_page' => 20, 'post_status' => 'publish', 'orderby' => 'menu_order date', 'order' => 'ASC' ) );
}

function bdn_player_html( $url, $poster = '', $title = '' ) {
	$e = bdn_embed( $url );
	if ( 'youtube' === $e[0] || 'vimeo' === $e[0] || 'facebook' === $e[0] ) {
		$poster = $poster ? $poster : $e[2];
		return '<div class="nv-player" data-player="' . esc_attr( $e[1] ) . '">' . ( $poster ? '<img src="' . esc_url( $poster ) . '" alt="" loading="lazy">' : '' ) . '<button type="button" class="nv-player__play" aria-label="' . esc_attr( 'प्ले: ' . $title ) . '">' . nova_icon( 'play', 30 ) . '</button></div>';
	}
	if ( 'file' === $e[0] ) {
		if ( preg_match( '/\.(mp3|aac|ogg)(\?|$)/i', $url ) ) {
			return '<audio controls preload="none" src="' . esc_url( $url ) . '"></audio>';
		}
		return '<video controls playsinline preload="none"' . ( $poster ? ' poster="' . esc_url( $poster ) . '"' : '' ) . ( preg_match( '/\.m3u8/i', $url ) ? ' data-hls="' . esc_url( $url ) . '"' : ' src="' . esc_url( $url ) . '"' ) . '></video>';
	}
	return $url ? '<p><a class="nv-btn" href="' . esc_url( $url ) . '" target="_blank" rel="noopener">हेर्नुहोस् / सुन्नुहोस्</a></p>' : '';
}

add_shortcode( 'bdn_broadcast', function () {
	if ( ! bdn_tool_on( 'broadcast' ) ) { return ''; }
	$items = bdn_broadcast_items();
	if ( ! $items ) { return '<p class="nv-muted">प्रसारण चाँडै सुरु हुँदैछ।</p>'; }
	$h = '<div class="nv-bc">';
	foreach ( $items as $p ) {
		$kind  = get_post_meta( $p->ID, 'bdn_kind', true ) === 'radio' ? 'radio' : 'tv';
		$sched = array_filter( array_map( 'trim', preg_split( '/\r\n|\n/', (string) get_post_meta( $p->ID, 'bdn_schedule', true ) ) ) );
		$h    .= '<article class="nv-bc__c nv-bc__c--' . $kind . '"><div class="nv-bc__h"><span class="nv-bc__k">' . ( 'radio' === $kind ? '📻 रेडियो' : '📺 लाइभ टिभी' ) . '</span><h2>' . esc_html( get_the_title( $p ) ) . '</h2></div>';
		$h    .= bdn_player_html( (string) get_post_meta( $p->ID, 'bdn_stream', true ), (string) get_the_post_thumbnail_url( $p, 'nova-lg' ), get_the_title( $p ) );
		if ( $sched ) {
			$h .= '<ul class="nv-bc__s">';
			foreach ( $sched as $l ) {
				$parts = array_map( 'trim', explode( '—', $l, 2 ) );
				$h    .= '<li>' . ( isset( $parts[1] ) ? '<b>' . esc_html( $parts[0] ) . '</b>' . esc_html( $parts[1] ) : esc_html( $l ) ) . '</li>';
			}
			$h .= '</ul>';
		}
		$h .= '</article>';
	}
	return $h . '</div>';
} );

/* तैरने रेडियो */
add_action( 'wp_footer', function () {
	if ( ! bdn_tool_on( 'broadcast' ) || is_admin() ) { return; }
	$c = get_transient( 'bdn_float_radio' );
	if ( false === $c ) {
		$c = '';
		foreach ( bdn_broadcast_items() as $p ) {
			if ( get_post_meta( $p->ID, 'bdn_floating', true ) && 'radio' === get_post_meta( $p->ID, 'bdn_kind', true ) ) {
				$c = wp_json_encode( array( 'src' => (string) get_post_meta( $p->ID, 'bdn_stream', true ), 'title' => get_the_title( $p ) ) );
				break;
			}
		}
		set_transient( 'bdn_float_radio', $c, HOUR_IN_SECONDS );
	}
	if ( ! $c ) { return; }
	$d = json_decode( $c, true );
	if ( empty( $d['src'] ) ) { return; }
	echo '<div class="nv-fradio" data-fradio><button type="button" class="nv-fradio__b" data-fradio-btn aria-label="रेडियो सुन्नुहोस्"><span class="nv-fradio__i">' . nova_icon( 'play', 18 ) . '</span><span class="nv-fradio__t"><b>' . esc_html( $d['title'] ) . '</b><small data-fradio-state>लाइभ सुन्नुहोस्</small></span></button><audio preload="none" src="' . esc_url( $d['src'] ) . '"></audio></div>'; // phpcs:ignore
} );
add_action( 'save_post_bdn_broadcast', function () { delete_transient( 'bdn_float_radio' ); } );

/* ======================================================================
 * ई-पेपर (Flip Book)
 * ==================================================================== */

function bdn_epaper_fields() {
	return array(
		'pages' => array( 'gallery', 'पानाहरू (क्रमैसँग)', 'हरेक पानाको फोटो (JPG/PNG)। PDF मात्र भए तल PDF राख्नुहोस्।' ),
		'pdf'   => array( 'image', 'PDF फाइल (वैकल्पिक)', 'डाउनलोड बटनमा जान्छ। पाना फोटो नभए PDF नै देखिन्छ।', array( 'mime' => 'application/pdf' ) ),
		'date'  => array( 'text', 'अंकको मिति', 'जस्तै: २०८३ मंसिर १८, बिहीबार' ),
	);
}

function bdn_epaper_issue_html( $p ) {
	$ids   = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $p->ID, 'bdn_pages', true ) ) ) );
	$pdf   = (string) get_post_meta( $p->ID, 'bdn_pdf', true );
	$date  = (string) get_post_meta( $p->ID, 'bdn_date', true );
	$h     = '<div class="nv-ep" data-epaper><div class="nv-ep__bar"><div><b>' . esc_html( get_the_title( $p ) ) . '</b>' . ( $date ? '<span>' . esc_html( $date ) . '</span>' : '' ) . '</div><div class="nv-ep__tools">';
	if ( $ids ) { $h .= '<button type="button" data-ep-prev aria-label="अघिल्लो">' . nova_icon( 'arrow-left', 18 ) . '</button><span data-ep-n>' . esc_html( nova_digits( 1 ) . ' / ' . nova_digits( count( $ids ) ) ) . '</span><button type="button" data-ep-next aria-label="अर्को">' . nova_icon( 'arrow', 18 ) . '</button><button type="button" data-ep-full aria-label="पूरा स्क्रिन">⛶</button>'; }
	if ( $pdf ) { $h .= '<a class="nv-btn nv-btn--s" href="' . esc_url( $pdf ) . '" target="_blank" rel="noopener" download>PDF डाउनलोड</a>'; }
	$h .= '</div></div>';
	if ( $ids ) {
		$h .= '<div class="nv-ep__book" data-ep-book data-total="' . count( $ids ) . '">';
		foreach ( array_values( $ids ) as $i => $aid ) {
			$h .= '<figure class="nv-ep__pg" data-pg="' . ( $i + 1 ) . '"><img src="' . esc_url( (string) wp_get_attachment_image_url( $aid, 'large' ) ) . '" data-full="' . esc_url( (string) wp_get_attachment_image_url( $aid, 'full' ) ) . '" alt="' . esc_attr( 'पाना ' . ( $i + 1 ) ) . '"' . ( $i > 1 ? ' loading="lazy"' : '' ) . '></figure>';
		}
		$h .= '</div><div class="nv-ep__thumbs">';
		foreach ( array_values( $ids ) as $i => $aid ) { $h .= '<button type="button" data-ep-go="' . ( $i + 1 ) . '"><img src="' . esc_url( (string) wp_get_attachment_image_url( $aid, 'thumbnail' ) ) . '" alt="" loading="lazy"><span>' . esc_html( nova_digits( $i + 1 ) ) . '</span></button>'; }
		$h .= '</div>';
	} elseif ( $pdf ) {
		$h .= '<iframe class="nv-ep__pdf" src="' . esc_url( $pdf ) . '#view=FitH" title="' . esc_attr( get_the_title( $p ) ) . '" loading="lazy"></iframe>';
	}
	return $h . '</div>';
}

add_shortcode( 'bdn_epaper', function ( $a ) {
	if ( ! bdn_tool_on( 'epaper' ) ) { return ''; }
	$a      = shortcode_atts( array( 'archive' => 12 ), $a );
	$issues = get_posts( array( 'post_type' => 'bdn_epaper', 'posts_per_page' => max( 1, (int) $a['archive'] ) + 1, 'post_status' => 'publish' ) );
	if ( ! $issues ) { return '<p class="nv-muted">ई-पेपर चाँडै उपलब्ध हुँदैछ।</p>'; }
	$cur = $issues[0];
	$sel = isset( $_GET['issue'] ) ? absint( $_GET['issue'] ) : 0; // phpcs:ignore
	if ( $sel && 'bdn_epaper' === get_post_type( $sel ) && 'publish' === get_post_status( $sel ) ) { $cur = get_post( $sel ); }
	$h = bdn_epaper_issue_html( $cur );
	if ( count( $issues ) > 1 ) {
		$h .= '<h2 class="nv-ep__arch">पुराना अंक</h2><div class="nv-ep__list">';
		foreach ( $issues as $p ) {
			$cover = get_the_post_thumbnail_url( $p, 'medium' );
			$ids   = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $p->ID, 'bdn_pages', true ) ) ) );
			$cover = $ids ? wp_get_attachment_image_url( reset( $ids ), 'medium' ) : $cover;
			$h .= '<a class="nv-ep__item' . ( $p->ID === $cur->ID ? ' is-on' : '' ) . '" href="' . esc_url( add_query_arg( 'issue', $p->ID ) ) . '">' . ( $cover ? '<img src="' . esc_url( $cover ) . '" alt="" loading="lazy">' : '<span class="nv-ph">ई</span>' ) . '<b>' . esc_html( get_the_title( $p ) ) . '</b></a>';
		}
		$h .= '</div>';
	}
	return $h;
} );

function nova_sec_epaper( $s ) {
	$p = get_posts( array( 'post_type' => 'bdn_epaper', 'posts_per_page' => 1, 'post_status' => 'publish' ) );
	if ( ! $p ) { return ''; }
	$p     = $p[0];
	$url   = nova_page_with( 'bdn_epaper' );
	$ids   = array_filter( array_map( 'absint', explode( ',', (string) get_post_meta( $p->ID, 'bdn_pages', true ) ) ) );
	$cover = $ids ? wp_get_attachment_image_url( reset( $ids ), 'medium_large' ) : get_the_post_thumbnail_url( $p, 'medium_large' );
	return nova_sec_head( $s['title'] ? $s['title'] : 'ई-पेपर', $url ) . '<a class="nv-ep__promo" href="' . esc_url( $url ? add_query_arg( 'issue', $p->ID, $url ) : '#' ) . '">' . ( $cover ? '<img src="' . esc_url( $cover ) . '" alt="" loading="lazy">' : '' ) . '<div><span class="nv-ai-badge">आजको अंक</span><h3>' . esc_html( get_the_title( $p ) ) . '</h3><p>' . esc_html( (string) get_post_meta( $p->ID, 'bdn_date', true ) ) . '</p><span class="nv-btn">पढ्नुहोस् ' . nova_icon( 'arrow', 16 ) . '</span></div></a>';
}

/* ======================================================================
 * नेपाली पात्रो
 * ==================================================================== */

function bdn_holidays() {
	$out = array();
	foreach ( preg_split( '/\r\n|\n/', (string) nova_opt( 'patro_holidays' ) ) as $l ) {
		$p = array_map( 'trim', explode( '|', $l, 2 ) );
		if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $p[0], $m ) ) {
			$out[ (int) $m[1] . '-' . (int) $m[2] . '-' . (int) $m[3] ][] = $p[1] ?? 'बिदा';
		}
	}
	return $out;
}

function bdn_patro_html( $y = 0, $m = 0, $base = '' ) {
	$table = nova_bs_table();
	$now   = time();
	$today = nova_ad_to_bs( (int) wp_date( 'Y', $now ), (int) wp_date( 'n', $now ), (int) wp_date( 'j', $now ) );
	if ( ! $y || ! isset( $table[ $y ] ) || $m < 1 || $m > 12 ) {
		if ( ! $today ) { return ''; }
		list( $y, $m ) = $today;
	}
	$days  = $table[ $y ][ $m - 1 ];
	$ad1   = nova_bs_to_ad( $y, $m, 1 );
	$start = (int) gmdate( 'w', gmmktime( 0, 0, 0, $ad1[1], $ad1[2], $ad1[0] ) );
	$hol   = bdn_holidays();
	$mon   = nova_bs_months();
	$admon = nova_ad_months_ne();
	$adEnd = nova_bs_to_ad( $y, $m, $days );
	$prev  = 1 === $m ? array( $y - 1, 12 ) : array( $y, $m - 1 );
	$next  = 12 === $m ? array( $y + 1, 1 ) : array( $y, $m + 1 );
	$base  = $base ? $base : remove_query_arg( 'patro' );
	$link  = function ( $ym ) use ( $table, $base ) { return isset( $table[ $ym[0] ] ) ? add_query_arg( 'patro', $ym[0] . '-' . $ym[1], $base ) : ''; };
	$h  = '<div class="nv-patro" data-patro><div class="nv-patro__h">';
	$h .= ( $link( $prev ) ? '<a class="nv-patro__nav" href="' . esc_url( $link( $prev ) ) . '" aria-label="अघिल्लो महिना" rel="nofollow">' . nova_icon( 'arrow-left', 18 ) . '</a>' : '<span></span>' );
	$h .= '<div><h2>' . esc_html( $mon[ $m ] . ' ' . nova_digits_force( $y ) ) . '</h2><span>' . esc_html( $admon[ $ad1[1] ] . ( $ad1[1] !== $adEnd[1] ? ' / ' . $admon[ $adEnd[1] ] : '' ) . ' ' . nova_digits_force( $adEnd[0] ) ) . '</span></div>';
	$h .= ( $link( $next ) ? '<a class="nv-patro__nav" href="' . esc_url( $link( $next ) ) . '" aria-label="अर्को महिना" rel="nofollow">' . nova_icon( 'arrow', 18 ) . '</a>' : '<span></span>' ) . '</div>';
	$h .= '<div class="nv-patro__g">';
	foreach ( array( 'आइत', 'सोम', 'मंगल', 'बुध', 'बिही', 'शुक्र', 'शनि' ) as $i => $w ) { $h .= '<b class="nv-patro__w' . ( 6 === $i ? ' is-sat' : '' ) . '">' . esc_html( $w ) . '</b>'; }
	for ( $i = 0; $i < $start; $i++ ) { $h .= '<span class="nv-patro__d is-empty"></span>'; }
	$list = array();
	for ( $d = 1; $d <= $days; $d++ ) {
		$ad    = nova_bs_to_ad( $y, $m, $d );
		$wd    = ( $start + $d - 1 ) % 7;
		$key   = $y . '-' . $m . '-' . $d;
		$isH   = isset( $hol[ $key ] );
		$cls   = 'nv-patro__d' . ( 6 === $wd ? ' is-sat' : '' ) . ( $isH ? ' is-hol' : '' ) . ( $today && $today[0] === $y && $today[1] === $m && $today[2] === $d ? ' is-today' : '' );
		$title = $isH ? implode( ', ', $hol[ $key ] ) : '';
		$h    .= '<span class="' . $cls . '"' . ( $title ? ' title="' . esc_attr( $title ) . '"' : '' ) . '><b>' . esc_html( nova_digits_force( $d ) ) . '</b><small>' . esc_html( $ad[2] ) . '</small>' . ( $title ? '<i>' . esc_html( $title ) . '</i>' : '' ) . '</span>';
		if ( $isH ) { $list[] = array( $d, $title, $ad ); }
	}
	$h .= '</div>';
	if ( $list ) {
		$h .= '<ul class="nv-patro__l">';
		foreach ( $list as $l ) { $h .= '<li><b>' . esc_html( nova_digits_force( $l[0] ) . ' ' . $mon[ $m ] ) . '</b>' . esc_html( $l[1] ) . '</li>'; }
		$h .= '</ul>';
	}
	return $h . '</div>';
}

add_shortcode( 'bdn_patro', function () {
	if ( ! bdn_tool_on( 'patro' ) ) { return ''; }
	$y = 0; $m = 0;
	if ( isset( $_GET['patro'] ) && preg_match( '/^(\d{4})-(\d{1,2})$/', sanitize_text_field( wp_unslash( $_GET['patro'] ) ), $mm ) ) { $y = (int) $mm[1]; $m = (int) $mm[2]; } // phpcs:ignore
	return bdn_patro_html( $y, $m );
} );

function nova_sec_patro( $s ) {
	$h = bdn_patro_html( 0, 0, nova_page_with( 'bdn_patro' ) ? nova_page_with( 'bdn_patro' ) : home_url( '/' ) );
	return $h ? nova_sec_head( $s['title'] ? $s['title'] : 'नेपाली पात्रो', nova_page_with( 'bdn_patro' ) ) . $h : '';
}

bdn_fields( 'patro', array(
	'बिदा र पर्व' => array(
		array( 'patro_holidays', 'textarea', 'बिदाको सूची (वि.सं.)', 'ढाँचा (अंग्रेजी अंकमा): 2083-07-06|विजया दशमी — एक लाइनमा एक। निश्चित मितिका राष्ट्रिय दिवस पहिल्यै राखिएका छन्; दशैँ, तिहार, छठजस्ता चन्द्र पात्रोका पर्व सरकारी बिदा सूचनाअनुसार हरेक वर्ष थप्नुहोस्।', array( 'rows' => 14 ) ),
	),
) );

function bdn_patro_page() {
	bdn_page_open( 'नेपाली पात्रो', 'वि.सं. पात्रो, बिदा र पर्व', '📅', '<button type="button" class="button nova-code" data-copy="[bdn_patro]"><code>[bdn_patro]</code></button>' );
	echo '<div class="bdn-grid2"><div class="nova-group"><h3>यो महिना</h3>' . bdn_patro_html( 0, 0, admin_url( 'admin.php?page=bdn-patro' ) ) . '<p class="description">तिथि (चन्द्र पात्रो) यसमा छैन; बिदा र पर्व तलबाट राख्नुहोस्। वि.सं. २०८४ पछिका महिनाका दिन अनुमानित छन्।</p></div><div>';
	bdn_settings_form( 'patro' );
	echo '</div></div>';
	bdn_page_close();
}

/* ======================================================================
 * News Video
 * ==================================================================== */

function bdn_video_posts( $count = 12, $cat = '' ) {
	$base = array( 'posts_per_page' => $count, 'no_found_rows' => true, 'ignore_sticky_posts' => true, 'fields' => 'ids' );
	if ( $cat ) { $base['category_name'] = sanitize_title( $cat ); }
	$a   = get_posts( array_merge( $base, array( 'meta_query' => array( array( 'key' => 'nova_video', 'value' => '', 'compare' => '!=' ) ) ) ) );
	$b   = get_posts( array_merge( $base, array( 'tax_query' => array( array( 'taxonomy' => 'post_format', 'field' => 'slug', 'terms' => array( 'post-format-video' ) ) ) ) ) );
	$ids = array_unique( array_merge( $a, $b ) );
	return $ids ? get_posts( array( 'post__in' => $ids, 'posts_per_page' => $count, 'orderby' => 'date', 'order' => 'DESC', 'ignore_sticky_posts' => true, 'no_found_rows' => true ) ) : array();
}

function bdn_video_cards( $posts ) {
	$h = '<div class="nv-vgrid">';
	foreach ( $posts as $p ) {
		$e     = bdn_embed( (string) nova_meta( $p->ID, 'video' ) );
		$thumb = has_post_thumbnail( $p ) ? get_the_post_thumbnail_url( $p, 'nova-md' ) : $e[2];
		$in    = ( $thumb ? '<img src="' . esc_url( $thumb ) . '" alt="" loading="lazy">' : '<span class="nv-ph">▶</span>' ) . '<span class="nv-vcard__p">' . nova_icon( 'play', 26 ) . '</span>';
		$media = in_array( $e[0], array( 'youtube', 'vimeo', 'facebook', 'file' ), true )
			? '<button type="button" class="nv-vcard__m" data-video="' . esc_attr( $e[1] ) . '" data-video-type="' . esc_attr( $e[0] ) . '" data-video-title="' . esc_attr( get_the_title( $p ) ) . '">' . $in . '</button>'
			: '<a class="nv-vcard__m" href="' . esc_url( get_permalink( $p ) ) . '">' . $in . '</a>';
		$h    .= '<article class="nv-vcard">' . $media . '<h3><a href="' . esc_url( get_permalink( $p ) ) . '">' . nova_title( $p ) . '</a></h3><span class="nv-vcard__t">' . esc_html( nova_when( $p ) ) . '</span></article>';
	}
	return $h . '</div>';
}

add_shortcode( 'bdn_videos', function ( $a ) {
	if ( ! bdn_tool_on( 'videos' ) ) { return ''; }
	$a     = shortcode_atts( array( 'count' => 12, 'cat' => '' ), $a );
	$posts = bdn_video_posts( max( 1, min( 48, (int) $a['count'] ) ), $a['cat'] );
	return $posts ? bdn_video_cards( $posts ) : '<p class="nv-muted">भिडियो चाँडै आउँदैछन्।</p>';
} );

function nova_sec_videos( $s ) {
	$posts = bdn_video_posts( max( 3, (int) $s['count'] ), $s['cat'] );
	if ( ! $posts ) { return ''; }
	return nova_sec_head( $s['title'] ? $s['title'] : 'भिडियो', $s['more'] ? nova_page_with( 'bdn_videos' ) : '' ) . bdn_video_cards( $posts );
}

function bdn_videos_page() {
	bdn_page_open( 'News Video', 'भिडियो समाचार छिटो थप्ने र ग्यालरी', '🎬', '<button type="button" class="button nova-code" data-copy="[bdn_videos]"><code>[bdn_videos]</code></button>' );
	echo '<div class="bdn-grid2 bdn-grid2--side"><div class="nova-group"><h3>छिटो भिडियो समाचार</h3><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_video_add">';
	wp_nonce_field( 'bdn_video' );
	echo '<p><label><b>शीर्षक</b><input type="text" name="title" class="widefat" required></label></p><p><label><b>भिडियो लिंक</b><input type="url" name="url" class="widefat" placeholder="https://www.youtube.com/watch?v=…" required></label></p><p><label><b>छोटो विवरण</b><textarea name="desc" rows="3" class="widefat"></textarea></label></p><p><label><b>श्रेणी</b><select name="cat" class="widefat"><option value="0">— छान्नुहोस् —</option>';
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $c ) { echo '<option value="' . (int) $c->term_id . '"' . selected( 'video', $c->slug, false ) . '>' . esc_html( $c->name ) . '</option>'; }
	echo '</select></label></p><p><label><input type="checkbox" name="publish" value="1" checked> तुरुन्त प्रकाशित गर्ने</label></p><p><button class="button button-primary">भिडियो समाचार बनाउनुहोस्</button></p><p class="description">YouTube भिडियोको फोटो आफैँ फिचर फोटो बन्छ।</p></form></div>';
	echo '<div class="nova-group"><h3>भिडियो समाचारहरू</h3><table class="widefat striped bdn-table"><thead><tr><th></th><th>शीर्षक</th><th>स्रोत</th><th>पढाइ</th></tr></thead><tbody>';
	$list = bdn_video_posts( 30 );
	if ( ! $list ) { echo '<tr><td colspan="4">भिडियो समाचार छैन। समाचार सम्पादकमा "भिडियो लिंक" राख्दा यहाँ आउँछ।</td></tr>'; }
	foreach ( $list as $p ) {
		$e = bdn_embed( (string) nova_meta( $p->ID, 'video' ) );
		$t = has_post_thumbnail( $p ) ? get_the_post_thumbnail_url( $p, 'thumbnail' ) : $e[2];
		echo '<tr><td>' . ( $t ? '<img src="' . esc_url( $t ) . '" alt="" width="72">' : '' ) . '</td><td><a href="' . esc_url( get_edit_post_link( $p ) ) . '"><b>' . esc_html( get_the_title( $p ) ) . '</b></a><br><small>' . esc_html( bdn_ago( get_post_time( 'U', true, $p ) ) ) . '</small></td><td>' . esc_html( ucfirst( $e[0] ) ) . '</td><td>' . esc_html( bdn_n( nova_views( $p->ID ) ) ) . '</td></tr>';
	}
	echo '</tbody></table></div></div>';
	bdn_page_close();
}

add_action( 'admin_post_bdn_video_add', function () {
	check_admin_referer( 'bdn_video' );
	if ( ! current_user_can( 'edit_posts' ) ) { wp_die( 'अनुमति छैन।' ); }
	$url   = esc_url_raw( wp_unslash( $_POST['url'] ?? '' ) );
	$title = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
	if ( ! $url || ! $title ) { wp_safe_redirect( admin_url( 'admin.php?page=bdn-videos&bdn_msg=' . rawurlencode( 'शीर्षक र लिंक चाहिन्छ।' ) ) ); exit; }
	$pub = ! empty( $_POST['publish'] ) && current_user_can( 'publish_posts' );
	$id  = wp_insert_post( array( 'post_title' => $title, 'post_content' => sanitize_textarea_field( wp_unslash( $_POST['desc'] ?? '' ) ), 'post_status' => $pub ? 'publish' : 'draft', 'post_category' => array_filter( array( absint( $_POST['cat'] ?? 0 ) ) ) ) );
	if ( ! $id || is_wp_error( $id ) ) { wp_die( 'बनेन।' ); }
	update_post_meta( $id, 'nova_video', $url );
	set_post_format( $id, 'video' );
	$e = bdn_embed( $url );
	if ( $e[2] ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$aid = media_sideload_image( str_replace( 'hqdefault', 'maxresdefault', $e[2] ), $id, $title, 'id' );
		if ( is_wp_error( $aid ) ) { $aid = media_sideload_image( $e[2], $id, $title, 'id' ); }
		if ( ! is_wp_error( $aid ) ) { set_post_thumbnail( $id, $aid ); }
	}
	bdn_log( 'activity', 'भिडियो समाचार थपियो: ' . $title );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-videos&bdn_msg=' . rawurlencode( $pub ? 'भिडियो समाचार प्रकाशित भयो।' : 'मस्यौदा बन्यो।' ) ) );
	exit;
} );

/* ======================================================================
 * BDN Polls
 * ==================================================================== */

function bdn_poll_fields() {
	return array(
		'opts'    => array( 'textarea', 'विकल्पहरू (एक लाइनमा एक)', 'कम्तीमा २ वटा।', array( 'rows' => 6 ) ),
		'end'     => array( 'date', 'मतदान अन्त्य मिति (वैकल्पिक)', 'यो मितिपछि नतिजा मात्र देखिन्छ।' ),
		'results' => array( 'check', 'मत हाल्नुअघि नै नतिजा देखाउने', '' ),
	);
}

function bdn_poll_data( $id ) {
	$opts  = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\n/', (string) get_post_meta( $id, 'bdn_opts', true ) ) ) ) );
	$votes = get_post_meta( $id, 'bdn_votes', true );
	$votes = is_array( $votes ) ? $votes : array();
	$v     = array();
	foreach ( $opts as $i => $o ) { $v[ $i ] = (int) ( $votes[ md5( $o ) ] ?? 0 ); }
	$end    = (string) get_post_meta( $id, 'bdn_end', true );
	$closed = $end && strtotime( $end . ' 23:59:59' ) < current_time( 'timestamp' );
	return array( 'q' => get_the_title( $id ), 'opts' => $opts, 'votes' => $v, 'total' => array_sum( $v ), 'closed' => $closed, 'end' => $end, 'show' => (bool) get_post_meta( $id, 'bdn_results', true ) );
}

function bdn_poll_html( $id = 0, $wrap = '' ) {
	if ( ! $id ) {
		$p  = get_posts( array( 'post_type' => 'bdn_poll', 'posts_per_page' => 1, 'post_status' => 'publish', 'fields' => 'ids' ) );
		$id = $p ? (int) $p[0] : 0;
	}
	if ( ! $id || 'bdn_poll' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) { return ''; }
	$d = bdn_poll_data( $id );
	if ( count( $d['opts'] ) < 2 ) { return ''; }
	$show = $d['closed'] || $d['show'];
	$h    = '<div class="nv-poll nv-bpoll' . ( $show ? ' is-voted' : '' ) . '" data-bdnpoll="' . (int) $id . '"' . ( $d['closed'] ? ' data-closed' : '' ) . '><div class="nv-dcard__h">' . nova_icon( 'chart', 18 ) . '<h3>' . ( $d['closed'] ? 'मतदान नतिजा' : 'जनमत' ) . '</h3><span data-poll-total>' . esc_html( nova_digits( $d['total'] ) ) . ' मत</span></div><p class="nv-poll__q">' . esc_html( $d['q'] ) . '</p><div class="nv-poll__opts">';
	foreach ( $d['opts'] as $i => $o ) {
		$pct = $d['total'] ? round( $d['votes'][ $i ] * 100 / $d['total'] ) : 0;
		$h  .= '<button type="button" class="nv-poll__o" data-poll-i="' . (int) $i . '" style="--p:' . ( $show ? (int) $pct : 0 ) . '%"' . ( $d['closed'] ? ' disabled' : '' ) . '><span>' . esc_html( $o ) . '</span><b data-pct>' . ( $show ? esc_html( nova_digits( $pct ) ) . '%' : '' ) . '</b></button>';
	}
	$h .= '</div>' . ( $d['end'] && ! $d['closed'] ? '<p class="nv-poll__end">अन्तिम मिति: ' . esc_html( nova_bs_string( strtotime( $d['end'] ) ) ) . '</p>' : '' ) . '</div>';
	return 'dcard' === $wrap ? $h : '<div class="nv-dcard nv-dcard--poll">' . $h . '</div>';
}

add_shortcode( 'bdn_poll', function ( $a ) {
	if ( ! bdn_tool_on( 'polls' ) ) { return ''; }
	$a = shortcode_atts( array( 'id' => 0, 'all' => 0 ), $a );
	if ( $a['all'] ) {
		$h = '<div class="nv-polls">';
		foreach ( get_posts( array( 'post_type' => 'bdn_poll', 'posts_per_page' => 20, 'post_status' => 'publish', 'fields' => 'ids' ) ) as $pid ) { $h .= bdn_poll_html( $pid ); }
		return $h . '</div>';
	}
	return bdn_poll_html( absint( $a['id'] ) );
} );

function nova_sec_bdn_poll( $s ) {
	$h = bdn_poll_html( 0 );
	return $h ? ( $s['title'] ? nova_sec_head( $s['title'] ) : '' ) . '<div class="nv-poll-sec">' . $h . '</div>' : '';
}

function bdn_poll_admin_results( $post ) {
	$d = bdn_poll_data( $post->ID );
	if ( ! $d['opts'] ) { return; }
	echo '<div class="bdn-pollres"><h4>नतिजा (' . esc_html( bdn_n( $d['total'] ) ) . ' मत)</h4>';
	foreach ( $d['opts'] as $i => $o ) {
		$pct = $d['total'] ? round( $d['votes'][ $i ] * 100 / $d['total'] ) : 0;
		echo '<div class="bdn-pollres__r"><span>' . esc_html( $o ) . '</span><i style="--p:' . (int) $pct . '%"></i><b>' . esc_html( bdn_n( $d['votes'][ $i ] ) . ' · ' . bdn_n( $pct ) . '%' ) . '</b></div>';
	}
	echo '</div>';
}

add_filter( 'manage_bdn_poll_posts_columns', function ( $c ) { return array_merge( array_slice( $c, 0, 2 ), array( 'bdn_votes' => 'मत', 'bdn_sc' => 'Shortcode' ), array_slice( $c, 2 ) ); } );
add_action( 'manage_bdn_poll_posts_custom_column', function ( $col, $id ) {
	if ( 'bdn_votes' === $col ) { $d = bdn_poll_data( $id ); echo esc_html( bdn_n( $d['total'] ) ) . ( $d['closed'] ? ' <span class="bdn-status bdn-status--draft">बन्द</span>' : '' ); }
	if ( 'bdn_sc' === $col ) { echo '<code>[bdn_poll id="' . (int) $id . '"]</code>'; }
}, 10, 2 );

add_action( 'rest_api_init', function () {
	register_rest_route( 'bdn/v1', '/poll', array(
		'methods' => 'POST', 'permission_callback' => '__return_true',
		'callback' => function ( WP_REST_Request $r ) {
			$id = (int) $r->get_param( 'id' );
			$i  = (int) $r->get_param( 'i' );
			if ( 'bdn_poll' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) { return new WP_Error( 'bdn_bad', 'मतदान भेटिएन', array( 'status' => 404 ) ); }
			$d = bdn_poll_data( $id );
			if ( ! isset( $d['opts'][ $i ] ) ) { return new WP_Error( 'bdn_bad', 'गलत विकल्प', array( 'status' => 400 ) ); }
			$k = 'bdn_pv_' . $id . '_' . nova_ip_hash();
			if ( ! $d['closed'] && ! get_transient( $k ) && nova_rate_ok( 'bpoll', 30, HOUR_IN_SECONDS ) ) {
				$votes = get_post_meta( $id, 'bdn_votes', true );
				$votes = is_array( $votes ) ? $votes : array();
				$key   = md5( $d['opts'][ $i ] );
				$votes[ $key ] = (int) ( $votes[ $key ] ?? 0 ) + 1;
				update_post_meta( $id, 'bdn_votes', $votes );
				set_transient( $k, 1, WEEK_IN_SECONDS );
				$d = bdn_poll_data( $id );
			}
			$pct = array();
			foreach ( $d['votes'] as $j => $n ) { $pct[ $j ] = $d['total'] ? (int) round( $n * 100 / $d['total'] ) : 0; }
			return array( 'pct' => $pct, 'total' => $d['total'], 'label' => nova_digits( $d['total'] ) . ' मत', 'digits' => (bool) nova_opt( 'nepali_digits' ) );
		},
	) );
} );

/* ======================================================================
 * राशिफल (दैनिक, साप्ताहिक, मासिक, वार्षिक)
 * ==================================================================== */

function bdn_rashifal_page() {
	$periods = nova_rashifal_periods();
	$cur     = isset( $_GET['period'] ) && isset( $periods[ sanitize_key( $_GET['period'] ) ] ) ? sanitize_key( $_GET['period'] ) : 'day'; // phpcs:ignore
	$d       = nova_rashifal_data( $cur );
	$label   = array( 'day' => nova_bs_string( time(), true ), 'week' => 'यो हप्ता', 'month' => nova_bs_months()[ ( nova_ad_to_bs( (int) wp_date( 'Y' ), (int) wp_date( 'n' ), (int) wp_date( 'j' ) ) ?: array( 0, 1 ) )[1] ] . ' महिना', 'year' => 'वि.सं. ' . nova_digits_force( ( nova_ad_to_bs( (int) wp_date( 'Y' ), (int) wp_date( 'n' ), (int) wp_date( 'j' ) ) ?: array( '' ) )[0] ) );
	bdn_page_open( 'राशिफल', 'दैनिक, साप्ताहिक, मासिक र वार्षिक राशिफल', '✨', '<button type="button" class="button nova-code" data-copy="[nova_rashifal]"><code>[nova_rashifal]</code></button>' );
	echo '<nav class="nav-tab-wrapper bdn-tabs">';
	foreach ( $periods as $k => $l ) { echo '<a class="nav-tab' . ( $k === $cur ? ' nav-tab-active' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=nova-rashifal&period=' . $k ) ) . '">' . esc_html( $l ) . '</a>'; }
	echo '</nav><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_rashifal_save"><input type="hidden" name="period" value="' . esc_attr( $cur ) . '">';
	wp_nonce_field( 'bdn_rashifal' );
	echo '<div class="nova-group"><div class="bdn-rashi-top"><label><b>शीर्षक/मिति</b> <input type="text" name="date" class="regular-text" value="' . esc_attr( $d['date'] ? $d['date'] : $label[ $cur ] ) . '"></label>';
	if ( nova_ai_ready() && nova_opt( 'ai_editor' ) ) {
		echo ' <button type="button" class="button" data-rashi-ai data-period="' . esc_attr( 'day' === $cur ? '' : $cur ) . '">✨ AI ले मस्यौदा लेख्ने</button> <span data-rashi-ai-out class="description"></span>';
	}
	echo '</div><div class="bdn-rashi">';
	foreach ( nova_rashi_signs() as $k => $s ) {
		echo '<label class="bdn-rashi__c"><span><b>' . esc_html( $s[1] . ' ' . $s[0] ) . '</b><small>' . esc_html( $s[2] ) . '</small></span><textarea name="signs[' . esc_attr( $k ) . ']" rows="4" data-sign="' . esc_attr( $s[0] ) . '">' . esc_textarea( $d['signs'][ $k ] ?? '' ) . '</textarea></label>';
	}
	echo '</div><p class="description">AI मस्यौदा मनोरञ्जन प्रयोजनको हो; प्रकाशनअघि ज्योतिषीबाट जाँच गराउनु राम्रो।' . ( 'day' === $cur && bdn_tool_on( 'daily' ) && nova_opt( 'daily_rashi' ) ? ' दैनिक पोस्ट टुल खुला भएकाले आजको मिति राखेर सुरक्षित गरेपछि राशिफल समाचार पनि आफैँ बन्छ।' : '' ) . '</p></div><p><button class="button button-primary button-large">सुरक्षित गर्नुहोस्</button></p></form>';
	bdn_page_close();
}

add_action( 'admin_post_bdn_rashifal_save', function () {
	check_admin_referer( 'bdn_rashifal' );
	if ( ! current_user_can( 'edit_others_posts' ) ) { wp_die( 'अनुमति छैन।' ); }
	$per = sanitize_key( wp_unslash( $_POST['period'] ?? 'day' ) );
	if ( ! isset( nova_rashifal_periods()[ $per ] ) ) { $per = 'day'; }
	$in    = isset( $_POST['signs'] ) && is_array( $_POST['signs'] ) ? wp_unslash( $_POST['signs'] ) : array(); // phpcs:ignore
	$signs = array();
	foreach ( array_keys( nova_rashi_signs() ) as $k ) { $signs[ $k ] = sanitize_textarea_field( $in[ $k ] ?? '' ); }
	$val = array( 'date' => sanitize_text_field( wp_unslash( $_POST['date'] ?? '' ) ), 'signs' => $signs, 'saved' => time() );
	if ( 'day' === $per ) {
		update_option( 'nova_rashifal', $val );
	} else {
		$all = get_option( 'bdn_rashifal_periods', array() );
		$all = is_array( $all ) ? $all : array();
		$all[ $per ] = $val;
		update_option( 'bdn_rashifal_periods', $all );
	}
	do_action( 'bdn_rashifal_saved', $per );
	bdn_log( 'activity', 'राशिफल अद्यावधिक: ' . nova_rashifal_periods()[ $per ] );
	wp_safe_redirect( admin_url( 'admin.php?page=nova-rashifal&period=' . $per . '&bdn_msg=' . rawurlencode( 'राशिफल सुरक्षित भयो।' ) ) );
	exit;
} );
