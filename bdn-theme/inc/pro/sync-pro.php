<?php
/**
 * Auto Post Sync v2: एक पटक प्रकाशित गर्नुहोस् — जोडिएका सबै वेबसाइटमा देखिन्छ।
 * पठाउने साइट (Websites) → HMAC हस्ताक्षरसहित REST → पाउने साइट (Receive key)।
 * सम्पादन, प्रकाशन हटाउने, ट्र्यास/मेटाउने पनि सिंक; फोटो प्रतिलिपि; पृष्ठभूमिमा।
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

bdn_fields( 'sync_pull', bdn_fields( 'sync' ) ); // पुरानो Pull तरिका
bdn_fields( 'sync', array(
	'What to sync|यी किसिमका सामग्रीमा Auto-sync स्विच आउँछ। Custom post type पाउने साइटमा पनि हुनुपर्छ' => array(
		array( 'sy_types', 'checks', 'सामग्रीको किसिम', '', bdn_sync_type_opts() ),
	),
	'Automation|' => array(
		array( 'sy_auto', 'toggle', 'नयाँ पोस्टमा Auto-sync सुरुमै ON', 'लेखकले सम्पादकमा हरेक पोस्टमा बन्द गर्न सक्छन्।' ),
		array( 'sy_edits', 'toggle', 'Sync edits', 'प्रकाशित पोस्ट अपडेट गर्दा प्रतिलिपि पनि अपडेट हुन्छ।' ),
		array( 'sy_unpub', 'toggle', 'Sync unpublish', 'पोस्ट मस्यौदा/निजी बनाउँदा प्रतिलिपि पनि मस्यौदा।' ),
		array( 'sy_trash', 'toggle', 'Sync trash & delete', 'यहाँ ट्र्यास गर्दा प्रतिलिपि ट्र्यासमा; स्थायी मेटाउँदा मेटिन्छ।' ),
	),
	'Content|' => array(
		array( 'sy_feat', 'toggle', 'फिचर फोटो पठाउने', 'एक पटक अपलोड, पछिल्ला अपडेटमा फेरि प्रयोग।' ),
		array( 'sy_inline', 'toggle', 'पोस्टभित्रका फोटो पनि', 'तपाईंको मिडियाका फोटो पाउने साइटमा कपी हुन्छन्; लिंक कहिल्यै बिग्रिँदैन।' ),
		array( 'sy_credit', 'toggle', '"मूल रूपमा प्रकाशित" लिंक थप्ने', 'प्रतिलिपिको अन्त्यमा स्रोत लिंक।' ),
		array( 'sy_rstatus', 'segment', 'पाउने साइटमा आएपछि', 'यो साइटले पाउँदा लागू हुने।', array( 'same' => 'जस्तै प्रकाशित', 'draft' => 'मस्यौदामा राख्ने' ) ),
	),
	'Performance & connection|' => array(
		array( 'sy_bg', 'toggle', 'Background sync (सिफारिस)', 'Publish बटन छिटो रहन्छ; सिंक WP-Cron बाट तुरुन्तै पछि हुन्छ।' ),
		array( 'sy_local', 'toggle', 'Local / HTTP साइट (परीक्षणका लागि मात्र)', 'localhost, XAMPP वा non-HTTPS साइट जोड्न। लाइभ साइटमा बन्द राख्नुहोस्।' ),
	),
) );

function bdn_sync_type_opts() {
	$o = array( 'post' => 'Posts', 'page' => 'Pages' );
	foreach ( array( 'bdn_team' => 'Team Members', 'bdn_story' => 'Web Stories', 'bdn_broadcast' => 'ब्रोडकास्ट', 'bdn_poll' => 'Polls', 'bdn_epaper' => 'ई-पेपर', 'bdn_music' => 'Music' ) as $k => $l ) { $o[ $k ] = $l; }
	return $o;
}

add_filter( 'nova_opts_loaded', function ( $o ) {
	return $o + array( 'sy_types' => 'post', 'sy_auto' => 1, 'sy_edits' => 1, 'sy_unpub' => 1, 'sy_trash' => 1, 'sy_feat' => 1, 'sy_inline' => 1, 'sy_credit' => 0, 'sy_rstatus' => 'same', 'sy_bg' => 1, 'sy_local' => 0 );
}, 5 );
nova_opt( 'flush' );

function bdn_sync_sites() {
	$s = get_option( 'bdn_sync_sites', array() );
	return is_array( $s ) ? $s : array();
}
function bdn_sync_types() { return array_filter( explode( ',', (string) nova_opt( 'sy_types' ) ) ); }
function bdn_sync_recv_key() { $k = get_option( 'bdn_sync_rkey', '' ); return $k ? bdn_unseal( $k ) : ''; }
function bdn_sync_recv_on() { return (bool) get_option( 'bdn_sync_ron', 0 ) && bdn_sync_recv_key(); }

function bdn_sync_event( $site, $title, $act, $ok, $msg = '', $url = '' ) {
	$l = get_option( 'bdn_sync_events', array() );
	$l = is_array( $l ) ? $l : array();
	array_unshift( $l, array( 't' => time(), 's' => $site, 'p' => mb_substr( (string) $title, 0, 120 ), 'a' => $act, 'ok' => $ok ? 1 : 0, 'm' => mb_substr( (string) $msg, 0, 200 ), 'u' => $url ) );
	update_option( 'bdn_sync_events', array_slice( $l, 0, 400 ), false );
}

function bdn_sync_allow_local( $on = true ) {
	if ( ! nova_opt( 'sy_local' ) ) { return; }
	$f = '__return_true';
	if ( $on ) { add_filter( 'http_request_host_is_external', $f ); add_filter( 'http_request_reject_unsafe_urls', '__return_false' ); }
	else { remove_filter( 'http_request_host_is_external', $f ); remove_filter( 'http_request_reject_unsafe_urls', '__return_false' ); }
}

/** हस्ताक्षरसहित पठाउने */
function bdn_sync_call( $site, $route, $body ) {
	$key  = bdn_unseal( $site['key'] );
	$json = wp_json_encode( $body );
	$t    = (string) time();
	bdn_sync_allow_local();
	$r = wp_remote_post( trailingslashit( $site['url'] ) . '?rest_route=/bdn-sync/v1/' . $route, array(
		'timeout' => 30,
		'headers' => array( 'Content-Type' => 'application/json', 'X-BDN-Sync-Time' => $t, 'X-BDN-Sync-Sig' => hash_hmac( 'sha256', $t . '.' . $json, $key ), 'X-BDN-Sync-From' => home_url( '/' ) ),
		'body'    => $json,
	) );
	bdn_sync_allow_local( false );
	if ( is_wp_error( $r ) ) { return $r; }
	$j = json_decode( wp_remote_retrieve_body( $r ), true );
	if ( 200 !== (int) wp_remote_retrieve_response_code( $r ) || empty( $j['ok'] ) ) {
		return new WP_Error( 'sync', ( $j['message'] ?? ( 'HTTP ' . wp_remote_retrieve_response_code( $r ) ) ) );
	}
	return $j;
}

/* ======================================================================
 * पठाउने
 * ==================================================================== */

function bdn_sync_payload( $post, $action ) {
	$p = array( 'action' => $action, 'src' => home_url( '/' ), 'src_id' => $post->ID, 'type' => $post->post_type );
	if ( 'upsert' !== $action ) { return $p; }
	$content = $post->post_content;
	$imgs    = array();
	if ( nova_opt( 'sy_inline' ) && preg_match_all( '#<img[^>]+src=["\']([^"\']+)["\']#i', $content, $m ) ) {
		$up = wp_upload_dir();
		foreach ( array_unique( $m[1] ) as $u ) { if ( 0 === strpos( $u, $up['baseurl'] ) ) { $imgs[] = $u; } }
	}
	$cats = array();
	foreach ( (array) get_the_category( $post->ID ) as $c ) { $cats[] = array( 'n' => $c->name, 's' => $c->slug ); }
	$feat = '';
	if ( nova_opt( 'sy_feat' ) && has_post_thumbnail( $post ) ) { $feat = (string) wp_get_attachment_image_url( get_post_thumbnail_id( $post ), 'full' ); }
	$meta = array();
	foreach ( (array) get_post_meta( $post->ID ) as $k => $v ) { if ( 0 === strpos( $k, 'nova_' ) && ! in_array( $k, array( 'nova_views' ), true ) ) { $meta[ $k ] = maybe_unserialize( $v[0] ); } }
	return $p + array(
		'status'  => $post->post_status,
		'title'   => $post->post_title,
		'content' => $content,
		'excerpt' => $post->post_excerpt,
		'slug'    => $post->post_name,
		'date'    => $post->post_date_gmt,
		'author'  => get_the_author_meta( 'display_name', $post->post_author ),
		'cats'    => $cats,
		'tags'    => wp_get_post_tags( $post->ID, array( 'fields' => 'names' ) ),
		'feat'    => $feat,
		'feat_alt' => $feat ? (string) get_post_meta( get_post_thumbnail_id( $post ), '_wp_attachment_image_alt', true ) : '',
		'imgs'    => $imgs,
		'meta'    => $meta,
		'credit'  => nova_opt( 'sy_credit' ) ? get_permalink( $post ) : '',
		'site'    => get_bloginfo( 'name' ),
	);
}

/** एउटा पोस्ट सबै छानिएका साइटमा */
function bdn_sync_push( $post_id, $action = 'upsert' ) {
	$post = get_post( $post_id );
	if ( ! $post ) { return 0; }
	$to    = array_filter( (array) get_post_meta( $post_id, 'bdn_sync_to', true ) );
	$map   = array_filter( (array) get_post_meta( $post_id, 'bdn_sync_map', true ) );
	$sites = bdn_sync_sites();
	$n     = 0;
	foreach ( $sites as $sid => $s ) {
		if ( empty( $s['on'] ) ) { continue; }
		if ( 'upsert' === $action && $to && ! in_array( $sid, $to, true ) ) { continue; }
		if ( 'upsert' !== $action && empty( $map[ $sid ] ) ) { continue; }
		$r = bdn_sync_call( $s, 'receive', bdn_sync_payload( $post, $action ) );
		$sites[ $sid ]['last'] = time();
		if ( is_wp_error( $r ) ) {
			$sites[ $sid ]['fails'] = (int) ( $s['fails'] ?? 0 ) + 1;
			$sites[ $sid ]['err']   = $r->get_error_message();
			bdn_sync_event( $s['name'], $post->post_title, $action, false, $r->get_error_message() );
			continue;
		}
		$sites[ $sid ]['fails'] = 0;
		$sites[ $sid ]['err']   = '';
		$sites[ $sid ]['ok']    = (int) ( $s['ok'] ?? 0 ) + 1;
		if ( ! empty( $r['id'] ) ) { $map[ $sid ] = (int) $r['id']; }
		if ( 'delete' === $action ) { unset( $map[ $sid ] ); }
		bdn_sync_event( $s['name'], $post->post_title, $action, true, '', $r['url'] ?? '' );
		$n++;
	}
	update_option( 'bdn_sync_sites', $sites, false );
	if ( 'delete' !== $action ) { update_post_meta( $post_id, 'bdn_sync_map', $map ); }
	return $n;
}
add_action( 'bdn_sync_push_cron', function ( $id, $action ) { bdn_sync_push( $id, $action ); }, 10, 2 );

function bdn_sync_queue( $id, $action ) {
	if ( ! empty( $GLOBALS['bdn_sync_receiving'] ) ) { return; }
	if ( nova_opt( 'sy_bg' ) && 'delete' !== $action ) {
		if ( ! wp_next_scheduled( 'bdn_sync_push_cron', array( $id, $action ) ) ) { wp_schedule_single_event( time(), 'bdn_sync_push_cron', array( $id, $action ) ); }
		if ( function_exists( 'spawn_cron' ) ) { spawn_cron(); }
		return;
	}
	bdn_sync_push( $id, $action );
}

if ( bdn_tool_on( 'sync' ) ) {
	add_action( 'transition_post_status', function ( $new, $old, $post ) {
		if ( ! empty( $GLOBALS['bdn_sync_receiving'] ) || wp_is_post_revision( $post ) || ! in_array( $post->post_type, bdn_sync_types(), true ) || ! bdn_sync_sites() ) { return; }
		if ( get_post_meta( $post->ID, 'bdn_sync_src', true ) ) { return; } // अर्को साइटबाट आएको: फेरि नपठाउने (लुप रोक)
		$on = get_post_meta( $post->ID, 'bdn_sync_on', true );
		$on = '' === $on ? (bool) nova_opt( 'sy_auto' ) : '1' === $on;
		if ( isset( $_POST['bdn_sync_mb'] ) ) { $on = ! empty( $_POST['bdn_sync_on'] ); } // phpcs:ignore
		if ( 'publish' === $new && $on && ( 'publish' !== $old || nova_opt( 'sy_edits' ) ) ) { bdn_sync_queue( $post->ID, 'upsert' ); return; }
		if ( 'publish' === $old && 'publish' !== $new && 'trash' !== $new && nova_opt( 'sy_unpub' ) && get_post_meta( $post->ID, 'bdn_sync_map', true ) ) { bdn_sync_queue( $post->ID, 'unpublish' ); }
		if ( 'trash' === $new && nova_opt( 'sy_trash' ) && get_post_meta( $post->ID, 'bdn_sync_map', true ) ) { bdn_sync_queue( $post->ID, 'trash' ); }
	}, 20, 3 );
	add_action( 'post_updated', function ( $id, $after, $before ) {
		if ( 'publish' === $after->post_status && 'publish' === $before->post_status ) { return; } // transition ले नै
	}, 10, 3 );
	add_action( 'before_delete_post', function ( $id ) {
		if ( nova_opt( 'sy_trash' ) && get_post_meta( $id, 'bdn_sync_map', true ) ) { bdn_sync_push( $id, 'delete' ); }
	} );

	/* सम्पादकमा स्विच र साइट छान्ने */
	add_action( 'add_meta_boxes', function () {
		if ( ! bdn_sync_sites() ) { return; }
		foreach ( bdn_sync_types() as $pt ) {
			add_meta_box( 'bdn-sync', '🔄 Auto-sync', function ( $post ) {
				$on = get_post_meta( $post->ID, 'bdn_sync_on', true );
				$on = '' === $on ? (bool) nova_opt( 'sy_auto' ) : '1' === $on;
				$to = array_filter( (array) get_post_meta( $post->ID, 'bdn_sync_to', true ) );
				$mp = array_filter( (array) get_post_meta( $post->ID, 'bdn_sync_map', true ) );
				wp_nonce_field( 'bdn_sync_mb', 'bdn_sync_mb' );
				echo '<p><label><input type="checkbox" name="bdn_sync_on" value="1"' . checked( $on, true, false ) . '> <b>अरू वेबसाइटमा पनि प्रकाशित गर्ने</b></label></p>';
				foreach ( bdn_sync_sites() as $sid => $s ) {
					if ( empty( $s['on'] ) ) { continue; }
					echo '<label style="display:block;margin:4px 0 4px 22px"><input type="checkbox" name="bdn_sync_to[]" value="' . esc_attr( $sid ) . '"' . checked( ! $to || in_array( $sid, $to, true ), true, false ) . '> ' . esc_html( $s['name'] ) . ( ! empty( $mp[ $sid ] ) ? ' <span style="color:#16a34a">✓</span>' : '' ) . '</label>';
				}
				echo '<p class="description">कुनै नछाने सबैमा जान्छ।</p>';
			}, $pt, 'side' );
		}
	} );
	add_action( 'save_post', function ( $id ) {
		if ( ! isset( $_POST['bdn_sync_mb'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bdn_sync_mb'] ) ), 'bdn_sync_mb' ) || ! current_user_can( 'edit_post', $id ) ) { return; }
		update_post_meta( $id, 'bdn_sync_on', empty( $_POST['bdn_sync_on'] ) ? '0' : '1' );
		$to = array_map( 'sanitize_key', (array) wp_unslash( $_POST['bdn_sync_to'] ?? array() ) ); // phpcs:ignore
		update_post_meta( $id, 'bdn_sync_to', $to );
	}, 5 );
}

/* ======================================================================
 * पाउने (REST)
 * ==================================================================== */

add_action( 'rest_api_init', function () {
	$auth = function ( WP_REST_Request $r ) {
		if ( ! bdn_sync_recv_on() ) { return new WP_Error( 'off', 'यो साइटमा Receiving बन्द छ।', array( 'status' => 403 ) ); }
		$t   = (int) $r->get_header( 'x_bdn_sync_time' );
		$sig = (string) $r->get_header( 'x_bdn_sync_sig' );
		if ( abs( time() - $t ) > 600 ) { return new WP_Error( 'time', 'घडी मिलेन (१० मिनेटभन्दा फरक)।', array( 'status' => 401 ) ); }
		if ( ! hash_equals( hash_hmac( 'sha256', $t . '.' . $r->get_body(), bdn_sync_recv_key() ), $sig ) ) { return new WP_Error( 'sig', 'Receiver key मिलेन।', array( 'status' => 401 ) ); }
		return true;
	};
	register_rest_route( 'bdn-sync/v1', '/ping', array( 'methods' => 'POST', 'permission_callback' => $auth, 'callback' => function () { return array( 'ok' => 1, 'site' => get_bloginfo( 'name' ), 'types' => array_keys( get_post_types( array( 'public' => true ) ) ), 'v' => NOVA_VERSION ); } ) );
	register_rest_route( 'bdn-sync/v1', '/receive', array( 'methods' => 'POST', 'permission_callback' => $auth, 'callback' => 'bdn_sync_receive' ) );
} );

function bdn_sync_find( $src, $id ) {
	$q = get_posts( array( 'post_type' => 'any', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future', 'trash' ), 'meta_key' => 'bdn_sync_src', 'meta_value' => $src . '#' . (int) $id, 'posts_per_page' => 1, 'fields' => 'ids' ) );
	return $q ? (int) $q[0] : 0;
}

function bdn_sync_media( $url, $post_id, $alt = '' ) {
	$url = esc_url_raw( $url );
	if ( ! $url ) { return 0; }
	$have = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'meta_key' => 'bdn_sync_img', 'meta_value' => md5( $url ), 'posts_per_page' => 1, 'fields' => 'ids' ) );
	if ( $have ) { return (int) $have[0]; }
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	bdn_sync_allow_local();
	$aid = media_sideload_image( $url, $post_id, $alt, 'id' );
	bdn_sync_allow_local( false );
	if ( is_wp_error( $aid ) ) { return 0; }
	update_post_meta( $aid, 'bdn_sync_img', md5( $url ) );
	if ( $alt ) { update_post_meta( $aid, '_wp_attachment_image_alt', $alt ); }
	return (int) $aid;
}

function bdn_sync_receive( WP_REST_Request $r ) {
	$d   = $r->get_json_params();
	$src = esc_url_raw( $d['src'] ?? '' );
	$sid = (int) ( $d['src_id'] ?? 0 );
	if ( ! $src || ! $sid ) { return new WP_Error( 'bad', 'अधुरो डाटा', array( 'status' => 400 ) ); }
	$GLOBALS['bdn_sync_receiving'] = 1;
	$id  = bdn_sync_find( $src, $sid );
	$act = sanitize_key( $d['action'] ?? 'upsert' );
	$host = wp_parse_url( $src, PHP_URL_HOST );
	if ( 'upsert' !== $act ) {
		if ( ! $id ) { return array( 'ok' => 1, 'id' => 0 ); }
		if ( 'trash' === $act ) { wp_trash_post( $id ); }
		elseif ( 'delete' === $act ) { wp_delete_post( $id, true ); }
		else { wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) ); }
		bdn_log( 'activity', 'Sync: ' . $act . ' (' . $host . ')', get_the_title( $id ) );
		return array( 'ok' => 1, 'id' => $id );
	}
	$type = sanitize_key( $d['type'] ?? 'post' );
	if ( ! post_type_exists( $type ) ) { return new WP_Error( 'type', 'यो साइटमा "' . $type . '" किसिम छैन।', array( 'status' => 400 ) ); }
	$status = 'draft' === nova_opt( 'sy_rstatus' ) ? 'draft' : ( in_array( $d['status'] ?? '', array( 'publish', 'draft', 'private', 'future', 'pending' ), true ) ? $d['status'] : 'publish' );
	$arr = array(
		'post_type'    => $type,
		'post_title'   => sanitize_text_field( $d['title'] ?? '' ),
		'post_content' => wp_kses_post( $d['content'] ?? '' ),
		'post_excerpt' => sanitize_textarea_field( $d['excerpt'] ?? '' ),
		'post_status'  => $status,
		'post_name'    => sanitize_title( $d['slug'] ?? '' ),
	);
	if ( ! empty( $d['date'] ) && '0000-00-00 00:00:00' !== $d['date'] ) { $arr['post_date_gmt'] = sanitize_text_field( $d['date'] ); $arr['post_date'] = get_date_from_gmt( $arr['post_date_gmt'] ); }
	if ( $id ) { $arr['ID'] = $id; $id = wp_update_post( $arr, true ); }
	else {
		$admins          = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
		$arr['post_author'] = $admins ? (int) $admins[0] : 1;
		$id              = wp_insert_post( $arr, true );
	}
	if ( is_wp_error( $id ) ) { return $id; }
	update_post_meta( $id, 'bdn_sync_src', $src . '#' . $sid );
	update_post_meta( $id, 'bdn_sync_from', $host );
	if ( 'post' === $type ) {
		$cats = array();
		foreach ( (array) ( $d['cats'] ?? array() ) as $c ) {
			$t = get_category_by_slug( sanitize_title( $c['s'] ?? '' ) );
			if ( ! $t ) { $n = wp_insert_term( sanitize_text_field( $c['n'] ?? '' ), 'category', array( 'slug' => sanitize_title( $c['s'] ?? '' ) ) ); $cats[] = is_wp_error( $n ) ? 0 : (int) $n['term_id']; } else { $cats[] = (int) $t->term_id; }
		}
		if ( array_filter( $cats ) ) { wp_set_post_categories( $id, array_filter( $cats ) ); }
		wp_set_post_tags( $id, array_map( 'sanitize_text_field', (array) ( $d['tags'] ?? array() ) ) );
	}
	foreach ( (array) ( $d['meta'] ?? array() ) as $k => $v ) { if ( 0 === strpos( $k, 'nova_' ) ) { update_post_meta( $id, sanitize_key( $k ), is_array( $v ) ? map_deep( $v, 'sanitize_text_field' ) : wp_kses_post( (string) $v ) ); } }
	if ( ! empty( $d['feat'] ) ) { $aid = bdn_sync_media( $d['feat'], $id, sanitize_text_field( $d['feat_alt'] ?? '' ) ); if ( $aid ) { set_post_thumbnail( $id, $aid ); } }
	$content = (string) get_post_field( 'post_content', $id );
	$changed = false;
	foreach ( array_slice( (array) ( $d['imgs'] ?? array() ), 0, 30 ) as $u ) {
		$aid = bdn_sync_media( $u, $id );
		if ( $aid ) { $new = wp_get_attachment_url( $aid ); if ( $new && false !== strpos( $content, $u ) ) { $content = str_replace( $u, $new, $content ); $changed = true; } }
	}
	if ( ! empty( $d['credit'] ) ) {
		$credit  = '<p class="bdn-sync-credit"><em>यो समाचार मूल रूपमा <a href="' . esc_url( $d['credit'] ) . '" rel="noopener">' . esc_html( sanitize_text_field( $d['site'] ?? $host ) ) . '</a> मा प्रकाशित भएको हो।</em></p>';
		$content = preg_replace( '#<p class="bdn-sync-credit">.*?</p>#s', '', $content ) . $credit;
		$changed = true;
	}
	if ( $changed ) { wp_update_post( array( 'ID' => $id, 'post_content' => $content ) ); }
	bdn_log( 'activity', 'Sync बाट आयो (' . $host . ')', $arr['post_title'] );
	$rl = get_option( 'bdn_sync_rlog', array() );
	$rl = is_array( $rl ) ? $rl : array();
	array_unshift( $rl, array( 't' => time(), 'h' => $host, 'p' => $arr['post_title'], 'id' => $id ) );
	update_option( 'bdn_sync_rlog', array_slice( $rl, 0, 200 ), false );
	return array( 'ok' => 1, 'id' => $id, 'url' => get_permalink( $id ) );
}

/* ======================================================================
 * एडमिन: Auto Post Sync एप
 * ==================================================================== */

add_action( 'admin_post_bdn_sync_site', function () {
	check_admin_referer( 'bdn_sync_site' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$do    = sanitize_key( wp_unslash( $_POST['do'] ?? $_GET['do'] ?? '' ) ); // phpcs:ignore
	$sites = bdn_sync_sites();
	$sid   = sanitize_key( wp_unslash( $_REQUEST['sid'] ?? '' ) ); // phpcs:ignore
	$msg   = '';
	if ( 'add' === $do ) {
		$url = esc_url_raw( trim( wp_unslash( $_POST['url'] ?? '' ) ) ); // phpcs:ignore
		$key = trim( sanitize_text_field( wp_unslash( $_POST['key'] ?? '' ) ) ); // phpcs:ignore
		if ( ! $url || ! $key ) { $msg = 'URL र key दुवै चाहिन्छ।'; }
		elseif ( 0 !== strpos( $url, 'https://' ) && ! nova_opt( 'sy_local' ) ) { $msg = 'https:// भएको ठेगाना चाहिन्छ (परीक्षणका लागि Settings मा Local खोल्नुहोस्)।'; }
		else {
			$site = array( 'url' => untrailingslashit( $url ), 'key' => bdn_seal( $key ), 'name' => wp_parse_url( $url, PHP_URL_HOST ), 'on' => 1, 'added' => time(), 'ok' => 0, 'fails' => 0, 'err' => '' );
			$r    = bdn_sync_call( $site, 'ping', array( 'from' => home_url( '/' ) ) );
			if ( is_wp_error( $r ) ) { $msg = 'जोडिएन: ' . $r->get_error_message(); }
			else {
				$site['name']  = sanitize_text_field( $r['site'] ?? $site['name'] );
				$site['types'] = array_map( 'sanitize_key', (array) ( $r['types'] ?? array() ) );
				$sites[ substr( md5( $site['url'] ), 0, 10 ) ] = $site;
				$msg = '✓ "' . $site['name'] . '" जोडियो।';
				bdn_log( 'activity', 'Sync वेबसाइट जोडियो', $site['url'] );
			}
		}
	} elseif ( isset( $sites[ $sid ] ) ) {
		if ( 'toggle' === $do ) { $sites[ $sid ]['on'] = empty( $sites[ $sid ]['on'] ) ? 1 : 0; }
		if ( 'del' === $do ) { unset( $sites[ $sid ] ); $msg = 'हटाइयो।'; }
		if ( 'test' === $do ) { $r = bdn_sync_call( $sites[ $sid ], 'ping', array() ); $msg = is_wp_error( $r ) ? '✕ ' . $r->get_error_message() : '✓ जडान ठीक छ — ' . ( $r['site'] ?? '' ); $sites[ $sid ]['err'] = is_wp_error( $r ) ? $r->get_error_message() : ''; }
	}
	update_option( 'bdn_sync_sites', $sites, false );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-sync&tab=sites' . ( $msg ? '&bdn_msg=' . rawurlencode( $msg ) : '' ) ) );
	exit;
} );

add_action( 'admin_post_bdn_sync_recv', function () {
	check_admin_referer( 'bdn_sync_recv' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) ); // phpcs:ignore
	if ( 'gen' === $do || ! bdn_sync_recv_key() ) { update_option( 'bdn_sync_rkey', bdn_seal( 'bdnsk_' . wp_generate_password( 40, false ) ), false ); }
	if ( 'gen' === $do || 'on' === $do ) { update_option( 'bdn_sync_ron', 1, false ); }
	if ( 'off' === $do ) { update_option( 'bdn_sync_ron', 0, false ); }
	bdn_log( 'security', 'Sync Receive: ' . $do );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-sync&tab=receive&bdn_msg=' . rawurlencode( 'सुरक्षित भयो।' ) ) );
	exit;
} );

function bdn_sync_stats() {
	$ev  = (array) get_option( 'bdn_sync_events', array() );
	$m30 = time() - 30 * DAY_IN_SECONDS;
	$r   = array_filter( $ev, function ( $e ) use ( $m30 ) { return $e['t'] > $m30; } );
	$ok  = count( array_filter( $r, function ( $e ) { return $e['ok']; } ) );
	$s   = bdn_sync_sites();
	return array(
		'active' => count( array_filter( $s, function ( $x ) { return ! empty( $x['on'] ); } ) ),
		'total'  => count( $s ),
		'synced' => count( array_filter( $ev, function ( $e ) { return $e['ok'] && 'upsert' === $e['a']; } ) ),
		'rate'   => $r ? (int) round( $ok * 100 / count( $r ) ) . '%' : '—',
		'fail'   => count( $r ) - $ok,
	);
}

function bdn_sync_app_page() {
	$tab   = sanitize_key( $_GET['tab'] ?? 'dash' ); // phpcs:ignore
	$st    = bdn_sync_stats();
	$sites = bdn_sync_sites();
	$recv  = bdn_sync_recv_on();
	$add   = '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=bdn-sync&tab=sites#add' ) ) . '">+ Add website</a>';
	bdn_page_open( 'Auto Post Sync', 'एक पटक प्रकाशित गर्नुहोस् — जोडिएका सबै वेबसाइटमा देखिन्छ। तपाईंका पोस्ट आफैँ अरू साइटमा पुग्छन्।', '🔄', $add, array(
		'stats'   => array( array( 'Sending to ' . $st['active'] . ' of ' . $st['total'], 'वेबसाइट' ), array( $recv ? 'Receiving: On' : 'Receiving: Off', 'यो साइटले पाउने' ) ),
		'tabs'    => array( 'dash' => '📊 Dashboard', 'sites' => '🌐 Websites ' . bdn_n( count( $sites ) ), 'receive' => '📥 Receive', 'settings' => '⚙️ Settings', 'activity' => '📜 Activity', 'pull' => '⬇️ Pull (RSS/REST)' ),
		'tab'     => $tab,
		'tab_url' => admin_url( 'admin.php?page=bdn-sync&tab=' ),
	) );
	if ( ! $sites && ! $recv && 'dash' === $tab ) {
		echo '<div class="notice notice-info inline" style="margin:0 0 14px;border-radius:12px"><p><b>पठाउन बन्द:</b> Websites मा post पाउने साइटको URL र receiver key राख्नुहोस्। <b>पाउन बन्द:</b> Receive मा "Generate API key" थिचेर त्यो key पठाउने साइटलाई दिनुहोस्।</p></div>';
	}
	call_user_func( 'bdn_sync_tab_' . ( in_array( $tab, array( 'dash', 'sites', 'receive', 'settings', 'activity', 'pull' ), true ) ? $tab : 'dash' ), $st, $sites );
	bdn_page_close();
}

function bdn_sync_tab_dash( $st, $sites ) {
	if ( ! $sites ) {
		echo '<section class="bu-card"><div class="bu-pad" style="display:grid;grid-template-columns:1fr auto;gap:24px;align-items:center"><div><small style="color:var(--u-acc);font-weight:800;letter-spacing:.06em">WELCOME 👋</small><h2 style="margin:6px 0 8px;font-size:22px">पहिलो वेबसाइट जोडौँ</h2><p class="description">करिब एक मिनेट लाग्छ। दुवै साइटमा BDN Theme चाहिन्छ।</p><ol style="margin:12px 0 16px 18px;line-height:1.9"><li>अर्को साइटमा <b>Auto Post Sync → Receive</b> खोलेर "Generate API key" थिच्नुहोस्।</li><li>यहाँ फर्केर "Add website" थिच्नुहोस् र त्यसको URL + key टाँस्नुहोस्।</li><li>पोस्ट प्रकाशित गर्नुहोस् — सकियो! दुवै साइटमा देखिन्छ।</li></ol><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=bdn-sync&tab=sites#add' ) ) . '">+ Add your first website</a></div><div style="font-size:64px">🌐</div></div></section>';
	}
	bdn_ui_stats( array( array( $st['active'] . ' / ' . $st['total'], 'Connected websites', '🖧', 'active / total' ), array( bdn_n( $st['synced'] ), 'Posts synced', '📌', 'all time' ), array( $st['rate'], 'Success rate', '📈', 'last 30 days' ), array( bdn_n( $st['fail'] ), 'Failed syncs', '⚠️', 'last 30 days' ) ) );
	echo '<div class="bu-grid2">';
	bdn_ui_card_open( 'Recent activity', '', '🕘' );
	$ev = array_slice( (array) get_option( 'bdn_sync_events', array() ), 0, 8 );
	if ( ! $ev ) { bdn_ui_empty( '💬', 'अहिलेसम्म केही सिंक भएको छैन', 'तपाईंको गतिविधि यहाँ देखिन्छ।' ); }
	else { echo '<div class="bu-pad"><ul class="bu-steps">'; foreach ( $ev as $e ) { echo '<li><span class="bu-pillx ' . ( $e['ok'] ? '' : 'is-bad' ) . '">' . ( $e['ok'] ? '✓' : '✕' ) . '</span><div><b>' . esc_html( $e['p'] ) . '</b><span>' . esc_html( $e['s'] . ' · ' . $e['a'] . ' · ' . bdn_ago( $e['t'] ) . ( $e['m'] ? ' · ' . $e['m'] : '' ) ) . '</span></div></li>'; } echo '</ul></div>'; }
	bdn_ui_card_close();
	echo '<div>';
	bdn_ui_card_open( 'Website health', '', '💚' );
	echo '<div class="bu-pad">';
	if ( ! $sites ) { echo '<p class="description">अहिलेसम्म वेबसाइट छैन।</p>'; }
	foreach ( $sites as $s ) { echo '<p style="display:flex;justify-content:space-between;gap:8px"><span><b>' . esc_html( $s['name'] ) . '</b><br><small class="description">' . esc_html( $s['url'] ) . '</small></span>' . ( empty( $s['on'] ) ? '<span class="bu-pillx is-off">बन्द</span>' : ( ! empty( $s['err'] ) ? '<span class="bu-pillx is-bad" title="' . esc_attr( $s['err'] ) . '">त्रुटि</span>' : '<span class="bu-pillx"><i></i>Healthy</span>' ) ) . '</p>'; }
	echo '</div>';
	bdn_ui_card_close();
	bdn_ui_card_open( 'How it works', '', '💡' );
	echo '<div class="bu-pad"><ul class="bu-steps"><li><span class="bu-pillx is-acc">1</span><div><b>Connect</b><span>हरेक साइटमा BDN Theme। पाउने साइटमा key बनाएर यहाँ राख्ने।</span></div></li><li><span class="bu-pillx is-acc">2</span><div><b>Write & choose</b><span>सम्पादकमा "Auto-sync" खोल्ने/बन्द गर्ने र साइट छान्ने।</span></div></li><li><span class="bu-pillx is-acc">3</span><div><b>Publish</b><span>पोस्ट, फोटो, श्रेणी र ट्याग छानिएका सबै साइटमा। सम्पादन पनि आफैँ।</span></div></li></ul></div>';
	bdn_ui_card_close();
	echo '</div></div>';
}

function bdn_sync_tab_sites( $st, $sites ) {
	bdn_ui_card_open( 'Websites', 'post पठाइने साइटहरू', '🌐' );
	if ( ! $sites ) { bdn_ui_empty( '🌐', 'अहिलेसम्म वेबसाइट छैन', 'तल फारमबाट पहिलो साइट जोड्नुहोस्।' ); }
	else {
		echo '<div class="bdn-tablewrap"><table class="widefat bdn-table"><thead><tr><th>वेबसाइट</th><th>अवस्था</th><th>सफल</th><th>अन्तिम</th><th></th></tr></thead><tbody>';
		foreach ( $sites as $sid => $s ) {
			$u = function ( $do ) use ( $sid ) { return wp_nonce_url( admin_url( 'admin-post.php?action=bdn_sync_site&do=' . $do . '&sid=' . $sid ), 'bdn_sync_site' ); };
			echo '<tr><td><b>' . esc_html( $s['name'] ) . '</b><br><small>' . esc_html( $s['url'] ) . '</small></td><td>' . ( empty( $s['on'] ) ? '<span class="bu-pillx is-off">बन्द</span>' : ( ! empty( $s['err'] ) ? '<span class="bu-pillx is-bad">' . esc_html( mb_substr( $s['err'], 0, 60 ) ) . '</span>' : '<span class="bu-pillx"><i></i>सक्रिय</span>' ) ) . '</td><td>' . esc_html( bdn_n( (int) ( $s['ok'] ?? 0 ) ) ) . '</td><td>' . ( ! empty( $s['last'] ) ? esc_html( bdn_ago( $s['last'] ) ) : '—' ) . '</td><td style="white-space:nowrap"><a class="button button-small" href="' . esc_url( $u( 'test' ) ) . '">जाँच</a> <a class="button button-small" href="' . esc_url( $u( 'toggle' ) ) . '">' . ( empty( $s['on'] ) ? 'खोल्ने' : 'बन्द' ) . '</a> <a class="button button-small is-danger" href="' . esc_url( $u( 'del' ) ) . '" onclick="return confirm(\'हटाउने?\')">हटाउने</a></td></tr>';
		}
		echo '</tbody></table></div>';
	}
	bdn_ui_card_close();
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" id="add"><input type="hidden" name="action" value="bdn_sync_site"><input type="hidden" name="do" value="add">';
	wp_nonce_field( 'bdn_sync_site' );
	bdn_ui_card_open( 'Add website', 'पाउने साइटको Receive पेजमा देखिने URL र key टाँस्नुहोस्', '➕' );
	bdn_ui_row( 'Website URL', 'जस्तै: https://example.com', '<input type="url" name="url" required placeholder="https://">' );
	bdn_ui_row( 'Receiver key', 'bdnsk_ बाट सुरु हुने', '<input type="text" name="key" required placeholder="bdnsk_…" autocomplete="off">' );
	bdn_ui_row( '', '', '<button class="button button-primary">जडान जाँचेर थप्नुहोस्</button>' );
	bdn_ui_card_close();
	echo '</form>';
}

function bdn_sync_tab_receive() {
	$on  = bdn_sync_recv_on();
	$key = bdn_sync_recv_key();
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_sync_recv">';
	wp_nonce_field( 'bdn_sync_recv' );
	bdn_ui_card_open( 'Receive', 'अरू साइटबाट post पाउने', '📥' );
	bdn_ui_row( 'अवस्था', '', $on ? '<span class="bu-pillx"><i></i>Receiving: On</span> <button class="button button-small" name="do" value="off">बन्द गर्ने</button>' : '<span class="bu-pillx is-off">Receiving: Off</span> ' . ( $key ? '<button class="button button-small" name="do" value="on">खोल्ने</button>' : '' ) );
	bdn_ui_row( 'यो साइटको URL', 'पठाउने साइटमा राख्ने', '<code>' . esc_html( home_url( '/' ) ) . '</code> <button type="button" class="button button-small" data-copy="' . esc_attr( home_url( '/' ) ) . '">Copy</button>' );
	bdn_ui_row( 'API key', 'यो key गोप्य राख्नुहोस्; नयाँ बनाउँदा पुरानो बन्द हुन्छ।', $key ? '<code style="user-select:all">' . esc_html( $key ) . '</code> <button type="button" class="button button-small" data-copy="' . esc_attr( $key ) . '">Copy</button> <button class="button button-small" name="do" value="gen" onclick="return confirm(\'नयाँ key बनाउने? पुरानो key भएका साइट जोडिन छोड्छन्।\')">नयाँ बनाउने</button>' : '<button class="button button-primary" name="do" value="gen">🔑 Generate API key</button>' );
	bdn_ui_card_close();
	echo '</form>';
	$rl = (array) get_option( 'bdn_sync_rlog', array() );
	bdn_ui_card_open( 'हालै पाएका', '', '🕘' );
	if ( ! $rl ) { bdn_ui_empty( '📭', 'अहिलेसम्म केही आएको छैन' ); }
	else { echo '<div class="bdn-tablewrap"><table class="widefat bdn-table"><tbody>'; foreach ( array_slice( $rl, 0, 30 ) as $x ) { echo '<tr><td>' . esc_html( bdn_ago( $x['t'] ) ) . '</td><td>' . esc_html( $x['h'] ) . '</td><td><a href="' . esc_url( get_edit_post_link( $x['id'] ) ) . '">' . esc_html( $x['p'] ) . '</a></td></tr>'; } echo '</tbody></table></div>'; }
	bdn_ui_card_close();
}

function bdn_sync_tab_settings() { bdn_settings_form( 'sync', 'Save settings' ); }

function bdn_sync_tab_activity() {
	$ev = (array) get_option( 'bdn_sync_events', array() );
	bdn_ui_card_open( 'Activity', bdn_n( count( $ev ) ) . ' घटना', '📜' );
	echo '<div class="bdn-tablewrap"><table class="widefat bdn-table"><thead><tr><th>कहिले</th><th>वेबसाइट</th><th>पोस्ट</th><th>काम</th><th>नतिजा</th></tr></thead><tbody>';
	if ( ! $ev ) { echo '<tr><td colspan="5">अहिलेसम्म केही छैन।</td></tr>'; }
	foreach ( array_slice( $ev, 0, 200 ) as $e ) { echo '<tr><td>' . esc_html( wp_date( 'Y-m-d H:i', $e['t'] ) ) . '</td><td>' . esc_html( $e['s'] ) . '</td><td>' . ( $e['u'] ? '<a href="' . esc_url( $e['u'] ) . '" target="_blank">' . esc_html( $e['p'] ) . ' ↗</a>' : esc_html( $e['p'] ) ) . '</td><td>' . esc_html( $e['a'] ) . '</td><td>' . ( $e['ok'] ? '<span class="bu-pillx">✓ सफल</span>' : '<span class="bu-pillx is-bad">✕ ' . esc_html( $e['m'] ) . '</span>' ) . '</td></tr>'; }
	echo '</tbody></table></div>';
	bdn_ui_card_close();
}

function bdn_sync_tab_pull() {
	echo '<div class="notice notice-info inline" style="margin:0 0 14px;border-radius:12px"><p>पुरानो तरिका: आफ्नै वा अनुमति भएका अर्को WordPress साइटको REST API बाट समाचार यता तान्ने (त्यो साइटमा BDN Theme नचाहिने)।</p></div>';
	bdn_settings_form( 'sync_pull' );
	bdn_ui_card_open( 'अहिले नै', 'स्रोत साइटको wp-json खुला हुनुपर्छ। अरूको सामग्री अनुमतिबिना नल्याउनुहोस्।', '⬇️' );
	echo '<div class="bu-pad"><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_sync_now' ), 'bdn_sync_now' ) ) . '">अहिले Pull गर्नुहोस्</a></div><div class="bdn-tablewrap"><table class="widefat bdn-table"><tbody>';
	$log = (array) get_option( 'bdn_sync_log', array() );
	if ( ! $log ) { echo '<tr><td>अहिलेसम्म Pull भएको छैन।</td></tr>'; }
	foreach ( $log as $l ) { echo '<tr><td>' . esc_html( bdn_ago( $l['t'] ) ) . '</td><td>' . esc_html( $l['s'] ) . '</td><td>' . ( $l['ok'] ? esc_html( bdn_n( $l['n'] ) ) . ' नयाँ' : '<span class="bu-pillx is-bad">त्रुटि</span>' ) . '</td></tr>'; }
	echo '</tbody></table></div>';
	bdn_ui_card_close();
}
