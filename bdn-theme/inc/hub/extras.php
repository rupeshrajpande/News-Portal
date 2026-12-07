<?php
/**
 * न्यूजरूमका थप टुल्स: Reporters र Assignments, टिम च्याट (+ Monitor), Login History, Site Audit,
 * Internal Links, AI Visibility, 404 र Redirects
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	bdn_add_page( 'assign', 'Reporters र Assignments', 'edit_posts', 'bdn-assign', 'bdn_assign_page', 'Assignments' );
	bdn_add_page( 'chat', 'टिम च्याट', 'edit_posts', 'bdn-chat', 'bdn_chat_page' );
	bdn_add_page( 'loginhist', 'Login History', 'manage_options', 'bdn-loginhist', 'bdn_loginhist_page' );
	bdn_add_page( 'audit', 'Site Audit', 'edit_others_posts', 'bdn-audit', 'bdn_audit_page' );
	bdn_add_page( 'links', 'Internal Links', 'edit_others_posts', 'bdn-links', 'bdn_links_page' );
	bdn_add_page( 'aivis', 'AI Visibility', 'manage_options', 'bdn-aivis', 'bdn_aivis_page' );
	bdn_add_page( 'notfound', '404 र Redirects', 'manage_options', 'bdn-redirects', 'bdn_redirects_page', 'Redirects' );
}, 20 );

/* ======================================================================
 * Reporters र Assignments
 * ==================================================================== */

add_action( 'init', function () {
	if ( bdn_tool_on( 'assign' ) ) {
		register_post_type( 'bdn_task', array( 'public' => false, 'show_ui' => false, 'supports' => array( 'title', 'editor', 'author' ), 'label' => 'Assignments' ) );
	}
} );

function bdn_task_states() {
	return array( 'assigned' => array( 'जिम्मा दिइएको', '#6366F1' ), 'progress' => array( 'काम हुँदै', '#F59E0B' ), 'filed' => array( 'समाचार बुझाइयो', '#0EA5E9' ), 'done' => array( 'प्रकाशित / सकियो', '#16A34A' ) );
}

function bdn_reporters() {
	return get_users( array( 'capability' => 'edit_posts', 'orderby' => 'display_name', 'number' => 200 ) );
}

function bdn_assign_page() {
	$me     = get_current_user_id();
	$tasks  = get_posts( array( 'post_type' => 'bdn_task', 'posts_per_page' => 200, 'post_status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ) );
	$states = bdn_task_states();
	bdn_page_open( 'Reporters र Assignments', 'संवाददातालाई समाचार जिम्मा, म्याद र स्थिति', '🗂️' );
	echo '<div class="bdn-grid2 bdn-grid2--side"><div>';
	if ( current_user_can( 'edit_others_posts' ) ) {
		echo '<div class="nova-group"><h3>नयाँ जिम्मा</h3><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_task_add">';
		wp_nonce_field( 'bdn_task' );
		echo '<p><input type="text" name="title" class="widefat" placeholder="विषय: जस्तै — बजेट प्रतिक्रिया संकलन" required></p><p><select name="to" class="widefat">';
		foreach ( bdn_reporters() as $u ) { echo '<option value="' . (int) $u->ID . '">' . esc_html( $u->display_name . ' (' . implode( ', ', array_map( 'translate_user_role', array_map( 'ucfirst', $u->roles ) ) ) . ')' ) . '</option>'; }
		echo '</select></p><p><label>म्याद <input type="datetime-local" name="due" value="' . esc_attr( wp_date( 'Y-m-d\TH:i', time() + 6 * HOUR_IN_SECONDS ) ) . '"></label></p><p><textarea name="notes" rows="4" class="widefat" placeholder="निर्देशन, सम्पर्क, स्रोत…"></textarea></p><p><label><input type="checkbox" name="mail" value="1"' . checked( (bool) nova_opt( 'assign_notify' ), true, false ) . '> इमेलमा पनि खबर गर्ने</label></p><p><button class="button button-primary">जिम्मा दिनुहोस्</button></p></form></div>';
	}
	echo '<div class="nova-group"><h3>संवाददाता (यो महिना)</h3><table class="widefat striped bdn-table"><thead><tr><th>नाम</th><th>समाचार</th><th>बाँकी काम</th></tr></thead><tbody>';
	$month = array( array( 'after' => wp_date( 'Y-m-01' ) ) );
	foreach ( bdn_reporters() as $u ) {
		$n    = count( get_posts( array( 'author' => $u->ID, 'posts_per_page' => 500, 'fields' => 'ids', 'date_query' => $month, 'no_found_rows' => true ) ) );
		$open = count( array_filter( $tasks, function ( $t ) use ( $u ) { return (int) get_post_meta( $t->ID, 'bdn_to', true ) === $u->ID && 'done' !== get_post_meta( $t->ID, 'bdn_state', true ); } ) );
		echo '<tr' . ( $u->ID === $me ? ' class="is-me"' : '' ) . '><td>' . esc_html( $u->display_name ) . '</td><td>' . esc_html( bdn_n( $n ) ) . '</td><td>' . ( $open ? '<b>' . esc_html( bdn_n( $open ) ) . '</b>' : '०' ) . '</td></tr>';
	}
	echo '</tbody></table></div></div><div class="bdn-kanban">';
	foreach ( $states as $sk => $sv ) {
		echo '<div class="bdn-kanban__col" style="--c:' . esc_attr( $sv[1] ) . '"><h3>' . esc_html( $sv[0] ) . '</h3>';
		foreach ( $tasks as $t ) {
			if ( ( get_post_meta( $t->ID, 'bdn_state', true ) ?: 'assigned' ) !== $sk ) { continue; }
			$to   = (int) get_post_meta( $t->ID, 'bdn_to', true );
			$due  = (string) get_post_meta( $t->ID, 'bdn_due', true );
			$late = $due && 'done' !== $sk && strtotime( $due ) < current_time( 'timestamp' );
			$mine = $to === $me;
			if ( ! $mine && ! current_user_can( 'edit_others_posts' ) ) { continue; }
			$u = get_userdata( $to );
			echo '<div class="bdn-task' . ( $mine ? ' is-mine' : '' ) . ( $late ? ' is-late' : '' ) . '"><b>' . esc_html( $t->post_title ) . '</b><small>👤 ' . esc_html( $u ? $u->display_name : '—' ) . ( $due ? ' · ⏰ ' . esc_html( wp_date( 'M j, H:i', strtotime( $due ) ) ) . ( $late ? ' (म्याद नाघ्यो)' : '' ) : '' ) . '</small>' . ( $t->post_content ? '<p>' . esc_html( wp_trim_words( $t->post_content, 24 ) ) . '</p>' : '' );
			$pid = (int) get_post_meta( $t->ID, 'bdn_post', true );
			if ( $pid && get_post( $pid ) ) { echo '<a href="' . esc_url( get_edit_post_link( $pid ) ) . '">📝 ' . esc_html( get_the_title( $pid ) ) . '</a>'; }
			echo '<div class="bdn-task__a">';
			if ( $mine && 'assigned' === $sk ) { echo '<a class="button button-small button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_task_start&t=' . $t->ID ), 'bdn_task_' . $t->ID ) ) . '">समाचार लेख्न सुरु</a>'; }
			foreach ( $states as $nk => $nv ) {
				if ( $nk === $sk || ( ! $mine && ! current_user_can( 'edit_others_posts' ) ) ) { continue; }
				echo '<a class="button button-small" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_task_state&t=' . $t->ID . '&s=' . $nk ), 'bdn_task_' . $t->ID ) ) . '">→ ' . esc_html( $nv[0] ) . '</a>';
			}
			if ( current_user_can( 'edit_others_posts' ) ) { echo '<a class="button-link-delete" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_task_state&t=' . $t->ID . '&s=delete' ), 'bdn_task_' . $t->ID ) ) . '" data-confirm="मेटाउने?">मेटाउने</a>'; }
			echo '</div></div>';
		}
		echo '</div>';
	}
	echo '</div></div>';
	bdn_page_close();
}

add_action( 'admin_post_bdn_task_add', function () {
	check_admin_referer( 'bdn_task' );
	if ( ! current_user_can( 'edit_others_posts' ) ) { wp_die( 'अनुमति छैन।' ); }
	$to = absint( $_POST['to'] ?? 0 );
	$id = wp_insert_post( array( 'post_type' => 'bdn_task', 'post_status' => 'publish', 'post_title' => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ), 'post_content' => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ) ) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, 'bdn_to', $to );
		update_post_meta( $id, 'bdn_due', sanitize_text_field( wp_unslash( $_POST['due'] ?? '' ) ) );
		update_post_meta( $id, 'bdn_state', 'assigned' );
		$u = get_userdata( $to );
		if ( $u && ! empty( $_POST['mail'] ) ) {
			wp_mail( $u->user_email, '[' . get_bloginfo( 'name' ) . '] नयाँ जिम्मा: ' . get_the_title( $id ), "तपाईंलाई नयाँ समाचारको जिम्मा दिइएको छ।\n\nविषय: " . get_the_title( $id ) . "\nम्याद: " . get_post_meta( $id, 'bdn_due', true ) . "\n\n" . get_post_field( 'post_content', $id ) . "\n\n" . admin_url( 'admin.php?page=bdn-assign' ) );
		}
		bdn_log( 'activity', 'जिम्मा दिइयो: ' . get_the_title( $id ) . ( $u ? ' → ' . $u->display_name : '' ) );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-assign&bdn_msg=' . rawurlencode( 'जिम्मा दिइयो।' ) ) );
	exit;
} );

add_action( 'admin_post_bdn_task_state', function () {
	$id = absint( $_GET['t'] ?? 0 ); // phpcs:ignore
	check_admin_referer( 'bdn_task_' . $id );
	$mine = (int) get_post_meta( $id, 'bdn_to', true ) === get_current_user_id();
	if ( 'bdn_task' !== get_post_type( $id ) || ( ! $mine && ! current_user_can( 'edit_others_posts' ) ) ) { wp_die( 'अनुमति छैन।' ); }
	$s = sanitize_key( wp_unslash( $_GET['s'] ?? '' ) ); // phpcs:ignore
	if ( 'delete' === $s && current_user_can( 'edit_others_posts' ) ) { wp_delete_post( $id, true ); } elseif ( isset( bdn_task_states()[ $s ] ) ) { update_post_meta( $id, 'bdn_state', $s ); }
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-assign' ) );
	exit;
} );

add_action( 'admin_post_bdn_task_start', function () {
	$id = absint( $_GET['t'] ?? 0 ); // phpcs:ignore
	check_admin_referer( 'bdn_task_' . $id );
	if ( 'bdn_task' !== get_post_type( $id ) || (int) get_post_meta( $id, 'bdn_to', true ) !== get_current_user_id() ) { wp_die( 'अनुमति छैन।' ); }
	$pid = (int) get_post_meta( $id, 'bdn_post', true );
	if ( ! $pid || ! get_post( $pid ) ) {
		$pid = wp_insert_post( array( 'post_title' => get_the_title( $id ), 'post_status' => 'draft', 'post_content' => '' ) );
		update_post_meta( $id, 'bdn_post', $pid );
	}
	update_post_meta( $id, 'bdn_state', 'progress' );
	wp_safe_redirect( get_edit_post_link( $pid, 'raw' ) );
	exit;
} );
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'post' !== $post->post_type || $new === $old || ! in_array( $new, array( 'pending', 'publish' ), true ) ) { return; }
	foreach ( get_posts( array( 'post_type' => 'bdn_task', 'post_status' => 'publish', 'meta_key' => 'bdn_post', 'meta_value' => $post->ID, 'fields' => 'ids' ) ) as $t ) {
		update_post_meta( $t, 'bdn_state', 'publish' === $new ? 'done' : 'filed' );
	}
}, 10, 3 );

/* ======================================================================
 * टिम च्याट
 * ==================================================================== */

function bdn_chat_table() { global $wpdb; return $wpdb->prefix . 'bdn_chat'; }

function bdn_chat_install() {
	global $wpdb;
	if ( get_option( 'bdn_chat_db' ) === '1' ) { return; }
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . bdn_chat_table() . ' (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		user_id bigint(20) unsigned NOT NULL,
		msg text NOT NULL,
		created datetime NOT NULL,
		PRIMARY KEY  (id),
		KEY created (created)
	) ' . $wpdb->get_charset_collate() . ';' );
	update_option( 'bdn_chat_db', '1', false );
}

function bdn_chat_rows( $since = 0, $limit = 60 ) {
	global $wpdb;
	bdn_chat_install();
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, user_id, msg, created FROM ' . bdn_chat_table() . ' WHERE id > %d ORDER BY id DESC LIMIT %d', $since, $limit ) ); // phpcs:ignore
	$out  = array();
	foreach ( array_reverse( (array) $rows ) as $r ) {
		$u     = get_userdata( (int) $r->user_id );
		$out[] = array( 'id' => (int) $r->id, 'me' => (int) $r->user_id === get_current_user_id(), 'name' => $u ? $u->display_name : '—', 'msg' => esc_html( $r->msg ), 'time' => wp_date( 'H:i', strtotime( $r->created . ' UTC' ) ), 'day' => nova_bs_string( strtotime( $r->created . ' UTC' ) ) );
	}
	return $out;
}

function bdn_chat_online() {
	$out = array();
	foreach ( bdn_reporters() as $u ) {
		$t = (int) get_user_meta( $u->ID, 'bdn_chat_seen', true );
		if ( time() - $t < 90 ) { $out[] = $u->display_name; }
	}
	return $out;
}

add_action( 'wp_ajax_bdn_chat', function () {
	check_ajax_referer( 'bdn_chat', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) || ! bdn_tool_on( 'chat' ) ) { wp_send_json_error(); }
	global $wpdb;
	update_user_meta( get_current_user_id(), 'bdn_chat_seen', time() );
	$msg = isset( $_POST['msg'] ) ? trim( sanitize_textarea_field( wp_unslash( $_POST['msg'] ) ) ) : '';
	if ( '' !== $msg ) {
		bdn_chat_install();
		$wpdb->insert( bdn_chat_table(), array( 'user_id' => get_current_user_id(), 'msg' => mb_substr( $msg, 0, 2000 ), 'created' => current_time( 'mysql', true ) ) );
	}
	if ( ! empty( $_POST['del'] ) && current_user_can( 'manage_options' ) ) { $wpdb->delete( bdn_chat_table(), array( 'id' => absint( $_POST['del'] ) ) ); }
	wp_send_json_success( array( 'rows' => bdn_chat_rows( absint( $_POST['since'] ?? 0 ) ), 'online' => bdn_chat_online() ) );
} );

function bdn_chat_page() {
	bdn_page_open( 'टिम च्याट', 'न्यूजरूम भित्रको कुराकानी — लगइन भएका टिम सदस्यले मात्र देख्छन्', '💬' );
	echo '<div class="bdn-chat" data-chat data-nonce="' . esc_attr( wp_create_nonce( 'bdn_chat' ) ) . '" data-poll="' . (int) max( 4, (int) nova_opt( 'chat_poll' ) ) . '" data-admin="' . ( current_user_can( 'manage_options' ) ? 1 : 0 ) . '"><div class="bdn-chat__side"><h3>अनलाइन</h3><ul data-chat-online><li>…</li></ul><p class="description">' . ( current_user_can( 'manage_options' ) ? 'Chat Monitor: प्रशासकले कुनै पनि सन्देश मेटाउन सक्छन्।' : '' ) . '</p></div><div class="bdn-chat__main"><div class="bdn-chat__log" data-chat-log></div><form data-chat-form><textarea rows="2" placeholder="सन्देश लेख्नुहोस्… (Enter = पठाउने, Shift+Enter = नयाँ लाइन)" data-chat-in></textarea><button class="button button-primary">पठाउनुहोस्</button></form></div></div>';
	bdn_page_close();
}

/* ======================================================================
 * Login History
 * ==================================================================== */

function bdn_mask_ip( $ip ) {
	if ( false !== strpos( $ip, ':' ) ) { return implode( ':', array_slice( explode( ':', $ip ), 0, 3 ) ) . ':…'; }
	$p = explode( '.', $ip );
	return count( $p ) === 4 ? $p[0] . '.' . $p[1] . '.x.x' : $ip;
}

function bdn_ua_label( $ua ) {
	$b = preg_match( '/Edg\//', $ua ) ? 'Edge' : ( preg_match( '/Chrome\//', $ua ) ? 'Chrome' : ( preg_match( '/Firefox\//', $ua ) ? 'Firefox' : ( preg_match( '/Safari\//', $ua ) ? 'Safari' : 'अन्य' ) ) );
	$o = preg_match( '/Android/', $ua ) ? 'Android' : ( preg_match( '/iPhone|iPad/', $ua ) ? 'iPhone/iPad' : ( preg_match( '/Windows/', $ua ) ? 'Windows' : ( preg_match( '/Mac OS/', $ua ) ? 'Mac' : ( preg_match( '/Linux/', $ua ) ? 'Linux' : '' ) ) ) );
	return trim( $b . ' · ' . $o, ' ·' );
}

add_action( 'wp_login', function ( $login, $user ) {
	if ( ! bdn_tool_on( 'loginhist' ) ) { return; }
	$h = get_option( 'bdn_login_hist', array() );
	$h = is_array( $h ) ? $h : array();
	array_unshift( $h, array( 't' => time(), 'u' => $user->ID, 'ip' => bdn_mask_ip( bdn_raw_ip() ), 'ua' => bdn_ua_label( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ?? '' ) ) ) ) );
	update_option( 'bdn_login_hist', array_slice( $h, 0, 500 ), false );
}, 10, 2 );

function bdn_loginhist_page() {
	$h  = get_option( 'bdn_login_hist', array() );
	$uf = absint( $_GET['u'] ?? 0 ); // phpcs:ignore
	bdn_page_open( 'Login History', 'को कहिले कुन उपकरणबाट लगइन भयो (IP को अन्तिम भाग लुकाइएको)', '🔑' );
	echo '<div class="nova-group"><form method="get"><input type="hidden" name="page" value="bdn-loginhist"><select name="u"><option value="0">सबै प्रयोगकर्ता</option>';
	foreach ( bdn_reporters() as $u ) { echo '<option value="' . (int) $u->ID . '"' . selected( $uf, $u->ID, false ) . '>' . esc_html( $u->display_name ) . '</option>'; }
	echo '</select> <button class="button">हेर्ने</button></form><table class="widefat striped bdn-table"><thead><tr><th>समय</th><th>प्रयोगकर्ता</th><th>IP</th><th>उपकरण</th></tr></thead><tbody>';
	$n = 0;
	foreach ( (array) $h as $r ) {
		if ( $uf && (int) $r['u'] !== $uf ) { continue; }
		$u = get_userdata( (int) $r['u'] );
		echo '<tr><td>' . esc_html( nova_bs_string( $r['t'] ) . ' ' . wp_date( 'H:i', $r['t'] ) ) . '</td><td>' . esc_html( $u ? $u->display_name : '#' . $r['u'] ) . '</td><td><code>' . esc_html( $r['ip'] ) . '</code></td><td>' . esc_html( $r['ua'] ) . '</td></tr>';
		if ( ++$n >= 300 ) { break; }
	}
	if ( ! $n ) { echo '<tr><td colspan="4">अहिलेसम्म लगइन रेकर्ड छैन (टुल खुलेपछिका लगइन मात्र देखिन्छन्)।</td></tr>'; }
	echo '</tbody></table></div>';
	bdn_page_close();
}

/* ======================================================================
 * Site Audit
 * ==================================================================== */

function bdn_audit_run() {
	global $wpdb;
	$posts = get_posts( array( 'posts_per_page' => 400, 'post_status' => 'publish', 'no_found_rows' => true ) );
	$def   = (int) get_option( 'default_category' );
	$r     = array( 'nothumb' => array(), 'nocat' => array(), 'short' => array(), 'longtitle' => array(), 'nodesc' => array(), 'dup' => array(), 'nolink' => array() );
	$seen  = array();
	$host  = wp_parse_url( home_url(), PHP_URL_HOST );
	foreach ( $posts as $p ) {
		if ( ! has_post_thumbnail( $p ) ) { $r['nothumb'][] = $p; }
		$cats = wp_get_post_categories( $p->ID );
		if ( ! $cats || ( 1 === count( $cats ) && (int) $cats[0] === $def ) ) { $r['nocat'][] = $p; }
		$words = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( $p->post_content ) ) ) );
		if ( $words < 120 ) { $r['short'][] = $p; }
		if ( mb_strlen( $p->post_title ) > 90 ) { $r['longtitle'][] = $p; }
		if ( ! $p->post_excerpt && ! nova_meta( $p->ID, 'seo_desc' ) && ! nova_meta( $p->ID, 'summary' ) ) { $r['nodesc'][] = $p; }
		$k = mb_strtolower( trim( $p->post_title ) );
		if ( isset( $seen[ $k ] ) ) { $r['dup'][] = $p; } else { $seen[ $k ] = 1; }
		if ( false === strpos( $p->post_content, $host ) && false === strpos( $p->post_content, 'href="/' ) ) { $r['nolink'][] = $p; }
	}
	$big = $wpdb->get_results( "SELECT p.ID, m.meta_value FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_wp_attachment_metadata' WHERE p.post_type='attachment' AND p.post_mime_type LIKE 'image/%' ORDER BY p.ID DESC LIMIT 600" ); // phpcs:ignore
	$r['bigimg'] = array();
	foreach ( (array) $big as $b ) {
		$m = maybe_unserialize( $b->meta_value );
		$s = (int) ( $m['filesize'] ?? 0 );
		if ( ! $s ) { $f = get_attached_file( $b->ID ); $s = $f && file_exists( $f ) ? (int) filesize( $f ) : 0; }
		if ( $s > 600 * 1024 ) { $r['bigimg'][] = array( $b->ID, $s ); }
	}
	$r['olddraft'] = get_posts( array( 'post_status' => 'draft', 'posts_per_page' => 50, 'date_query' => array( array( 'before' => '30 days ago' ) ) ) );
	$r['total']    = count( $posts );
	$r['time']     = time();
	return $r;
}

function bdn_audit_page() {
	$r = isset( $_GET['run'] ) ? bdn_audit_run() : get_transient( 'bdn_audit' ); // phpcs:ignore
	if ( isset( $_GET['run'] ) ) { set_transient( 'bdn_audit', $r, DAY_IN_SECONDS ); } // phpcs:ignore
	bdn_page_open( 'Site Audit', 'समाचार र फोटोको गुणस्तर जाँच', '🔍', '<a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=bdn-audit&run=1' ) ) . '">' . ( $r ? 'फेरि जाँच्नुहोस्' : 'जाँच सुरु गर्नुहोस्' ) . '</a>' );
	if ( ! $r ) { echo '<div class="nova-group"><p>पछिल्ला ४०० प्रकाशित समाचार र ६०० फोटो जाँचिन्छ। "जाँच सुरु गर्नुहोस्" थिच्नुहोस्।</p></div>'; bdn_page_close(); return; }
	$labels = array(
		'nothumb' => array( 'फिचर फोटो नभएका', 'Facebook सेयरमा फोटो आउँदैन।' ), 'nocat' => array( 'श्रेणी नभएका (Uncategorized)', 'श्रेणी पेज र मेनुमा देखिँदैनन्।' ),
		'short' => array( '१२० शब्दभन्दा छोटा', 'Google ले कम महत्त्व दिन्छ।' ), 'nodesc' => array( 'सारांश/SEO विवरण नभएका', 'Google नतिजामा विवरण आफैँ काटिन्छ।' ),
		'longtitle' => array( '९० अक्षरभन्दा लामा शीर्षक', 'Google मा काटिन्छन्।' ), 'dup' => array( 'उही शीर्षक दोहोरिएका', '' ), 'nolink' => array( 'भित्री लिंक नभएका', 'Internal Links टुलले सुझाव दिन्छ।' ), 'olddraft' => array( '३० दिनभन्दा पुराना मस्यौदा', '' ),
	);
	$issues = 0;
	foreach ( array_keys( $labels ) as $k ) { $issues += count( $r[ $k ] ); }
	$score = max( 0, 100 - (int) round( $issues * 100 / max( 1, $r['total'] * 3 ) ) );
	echo '<div class="nova-group"><div class="bdn-score"><div class="nova-ring" style="--p:' . (int) $score . '"><b>' . (int) $score . '</b><span>अंक</span></div><p>' . esc_html( bdn_n( $r['total'] ) ) . ' समाचार जाँचियो · ' . esc_html( bdn_ago( $r['time'] ) ) . '<br>' . esc_html( bdn_n( count( $r['bigimg'] ) ) ) . ' फोटो ६०० KB भन्दा ठूला।</p></div></div><div class="bdn-audit">';
	foreach ( $labels as $k => $lb ) {
		$list = $r[ $k ];
		echo '<details class="nova-group"' . ( $list ? '' : ' disabled' ) . '><summary><b>' . esc_html( $lb[0] ) . '</b> <span class="bdn-status' . ( $list ? ' bdn-status--pending' : ' bdn-status--live' ) . '">' . esc_html( bdn_n( count( $list ) ) ) . '</span> <small>' . esc_html( $lb[1] ) . '</small></summary><ul class="bdn-mini-list">';
		foreach ( array_slice( $list, 0, 40 ) as $p ) { echo '<li><a href="' . esc_url( get_edit_post_link( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>'; }
		echo '</ul></details>';
	}
	echo '<details class="nova-group"><summary><b>ठूला फोटो</b> <span class="bdn-status' . ( $r['bigimg'] ? ' bdn-status--pending' : ' bdn-status--live' ) . '">' . esc_html( bdn_n( count( $r['bigimg'] ) ) ) . '</span> <small>पेज ढिलो खुल्छ; अपलोडअघि सानो बनाउनुहोस्।</small></summary><ul class="bdn-mini-list">';
	foreach ( array_slice( $r['bigimg'], 0, 40 ) as $b ) { echo '<li><a href="' . esc_url( admin_url( 'post.php?post=' . $b[0] . '&action=edit' ) ) . '">' . esc_html( get_the_title( $b[0] ) ? get_the_title( $b[0] ) : '#' . $b[0] ) . '</a> — ' . esc_html( size_format( $b[1] ) ) . '</li>'; }
	echo '</ul></details></div>';
	bdn_page_close();
}

/* ======================================================================
 * Internal Links
 * ==================================================================== */

bdn_fields( 'links', array(
	'स्वतः लिंक' => array(
		array( 'links_auto', 'toggle', 'तलका शब्द समाचारमा भेटिए आफैँ लिंक बनाउने', 'पहिलो पटक आएको शब्दमा मात्र; शीर्षक र भइसकेको लिंकभित्र होइन।' ),
		array( 'links_words', 'textarea', 'शब्द | लिंक (एक लाइनमा एक)', 'जस्तै: लोडसेडिङ | https://site.com/tag/loadshedding/', array( 'rows' => 6 ) ),
		array( 'links_max', 'number', 'एउटा समाचारमा बढीमा कति स्वतः लिंक', '', array( 'min' => 1, 'max' => 10 ) ),
	),
) );

add_filter( 'the_content', function ( $c ) {
	if ( ! bdn_tool_on( 'links' ) || ! nova_opt( 'links_auto' ) || ! is_singular( 'post' ) || ! in_the_loop() ) { return $c; }
	$max = max( 1, (int) nova_opt( 'links_max' ) );
	$n   = 0;
	$self = get_permalink();
	foreach ( preg_split( '/\r\n|\n/', (string) nova_opt( 'links_words' ) ) as $l ) {
		if ( $n >= $max ) { break; }
		$p = array_map( 'trim', explode( '|', $l, 2 ) );
		if ( count( $p ) < 2 || '' === $p[0] || ! $p[1] || untrailingslashit( $p[1] ) === untrailingslashit( $self ) ) { continue; }
		$parts = preg_split( '/(<a\b[^>]*>.*?<\/a>|<h[1-6][^>]*>.*?<\/h[1-6]>|<[^>]+>)/isu', $c, -1, PREG_SPLIT_DELIM_CAPTURE );
		foreach ( $parts as $i => $part ) {
			if ( '' === $part || '<' === $part[0] ) { continue; }
			$pos = mb_strpos( $part, $p[0] );
			if ( false === $pos ) { continue; }
			$parts[ $i ] = mb_substr( $part, 0, $pos ) . '<a class="nv-autolink" href="' . esc_url( $p[1] ) . '">' . esc_html( $p[0] ) . '</a>' . mb_substr( $part, $pos + mb_strlen( $p[0] ) );
			$n++;
			break;
		}
		$c = implode( '', $parts );
	}
	return $c;
}, 15 );

/* सम्पादकमा मिल्दा समाचारको लिंक सुझाव */
add_action( 'add_meta_boxes_post', function () {
	if ( ! bdn_tool_on( 'links' ) ) { return; }
	add_meta_box( 'bdn_links_box', '🔗 भित्री लिंक सुझाव', function ( $post ) {
		$words = array_filter( preg_split( '/[\s,।:\-–—"\'‘’“”!?]+/u', (string) $post->post_title ), function ( $w ) { return mb_strlen( $w ) > 2; } );
		$found = array();
		foreach ( array_slice( $words, 0, 6 ) as $w ) {
			foreach ( get_posts( array( 's' => $w, 'posts_per_page' => 4, 'post__not_in' => array( $post->ID ), 'no_found_rows' => true, 'fields' => 'ids' ) ) as $id ) { $found[ $id ] = ( $found[ $id ] ?? 0 ) + 1; }
		}
		arsort( $found );
		if ( ! $found ) { echo '<p class="description">शीर्षक लेखेर Save गरेपछि मिल्दा समाचार देखिन्छन्।</p>'; return; }
		echo '<ul class="bdn-mini-list">';
		foreach ( array_slice( array_keys( $found ), 0, 6 ) as $id ) { echo '<li><a href="' . esc_url( get_permalink( $id ) ) . '" target="_blank">' . esc_html( get_the_title( $id ) ) . '</a> <button type="button" class="button-link" data-copy="' . esc_attr( get_permalink( $id ) ) . '" onclick="navigator.clipboard&&navigator.clipboard.writeText(this.dataset.copy);this.textContent=\'कपी भयो ✓\'">लिंक कपी</button></li>'; }
		echo '</ul>';
	}, 'post', 'side', 'low' );
} );

function bdn_links_page() {
	$host   = wp_parse_url( home_url(), PHP_URL_HOST );
	$none   = array();
	foreach ( get_posts( array( 'posts_per_page' => 100, 'no_found_rows' => true ) ) as $p ) { if ( false === strpos( $p->post_content, $host ) && false === strpos( $p->post_content, 'href="/' ) ) { $none[] = $p; } }
	$before = '<div class="nova-group"><h3>भित्री लिंक नभएका पछिल्ला समाचार: ' . esc_html( bdn_n( count( $none ) ) ) . '/१००</h3><p class="description">भित्री लिंकले पाठकलाई साइटमै राख्छ र Google लाई पुराना समाचार भेटाउन मद्दत गर्छ। सम्पादकको दायाँ "🔗 भित्री लिंक सुझाव" बक्सबाट लिंक थप्नुहोस्।</p><ul class="bdn-mini-list">';
	foreach ( array_slice( $none, 0, 15 ) as $p ) { $before .= '<li><a href="' . esc_url( get_edit_post_link( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>'; }
	$before .= '</ul></div>';
	bdn_simple_tool_page( 'links', 'Internal Links', 'भित्री लिंक सुझाव र स्वतः लिंक', '🔗', $before );
}

/* ======================================================================
 * AI Visibility (llms.txt र AI bot)
 * ==================================================================== */

function bdn_ai_bots() {
	return array( 'GPTBot' => 'OpenAI (ChatGPT तालिम)', 'OAI-SearchBot' => 'ChatGPT खोज', 'ChatGPT-User' => 'ChatGPT ले लिंक खोल्दा', 'ClaudeBot' => 'Anthropic Claude', 'Claude-SearchBot' => 'Claude खोज', 'PerplexityBot' => 'Perplexity', 'Google-Extended' => 'Google Gemini तालिम', 'Applebot-Extended' => 'Apple AI', 'CCBot' => 'Common Crawl', 'Bytespider' => 'ByteDance', 'meta-externalagent' => 'Meta AI' );
}

bdn_fields( 'aivis', array(
	'llms.txt' => array(
		array( 'aivis_llms', 'toggle', '/llms.txt बनाउने', 'AI सहायकलाई साइटको परिचय, मुख्य पेज र ताजा समाचारको सूची।' ),
		array( 'aivis_intro', 'textarea', 'llms.txt मा साइटको परिचय', 'खाली = साइटको नारा।' ),
	),
) );

add_action( 'init', function () {
	if ( ! bdn_tool_on( 'aivis' ) || ! nova_opt( 'aivis_llms' ) ) { return; }
	$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ); // phpcs:ignore
	if ( '/llms.txt' !== substr( $path, -9 ) || untrailingslashit( (string) wp_parse_url( home_url(), PHP_URL_PATH ) ) . '/llms.txt' !== $path ) { return; }
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Cache-Control: public, max-age=3600' );
	$o  = '# ' . html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ) . "\n\n> " . ( nova_opt( 'aivis_intro' ) ? nova_opt( 'aivis_intro' ) : html_entity_decode( get_bloginfo( 'description' ), ENT_QUOTES, 'UTF-8' ) ) . "\n\n";
	$o .= 'नेपाली भाषाको समाचार पोर्टल। ठेगाना: ' . home_url( '/' ) . "\n\n## मुख्य पेज\n";
	foreach ( get_pages( array( 'number' => 15, 'sort_column' => 'menu_order' ) ) as $p ) { $o .= '- [' . $p->post_title . '](' . get_permalink( $p ) . ")\n"; }
	$o .= "\n## श्रेणी\n";
	foreach ( get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 15 ) ) as $c ) { $o .= '- [' . $c->name . '](' . get_term_link( $c ) . ")\n"; }
	$o .= "\n## ताजा समाचार\n";
	foreach ( get_posts( array( 'posts_per_page' => 30, 'no_found_rows' => true ) ) as $p ) { $o .= '- [' . html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) . '](' . get_permalink( $p ) . '): ' . nova_excerpt( $p, 20 ) . "\n"; }
	$o .= "\n## Sitemap\n- " . home_url( '/wp-sitemap.xml' ) . "\n- " . home_url( '/news-sitemap.xml' ) . "\n";
	echo $o; // phpcs:ignore
	exit;
}, 0 );

add_filter( 'robots_txt', function ( $out ) {
	if ( ! bdn_tool_on( 'aivis' ) ) { return $out; }
	$block = array_filter( array_map( 'trim', explode( ',', (string) nova_opt( 'aivis_block' ) ) ) );
	foreach ( $block as $b ) { if ( isset( bdn_ai_bots()[ $b ] ) ) { $out .= "\nUser-agent: " . $b . "\nDisallow: /\n"; } }
	return $out;
}, 20 );

function bdn_aivis_page() {
	$block  = array_filter( array_map( 'trim', explode( ',', (string) nova_opt( 'aivis_block' ) ) ) );
	$before = '<div class="nova-group"><h3>AI bot लाई अनुमति</h3><p class="description">✓ = साइट पढ्न दिने (AI खोज र उत्तरमा तपाईंको समाचार र लिंक आउन सक्छ)। हटाए robots.txt मा रोकिन्छ। तालिमका लागि मात्र प्रयोग हुने bot (GPTBot, Google-Extended, CCBot) रोक्दा पनि खोजमा आउने bot खुला राख्न सकिन्छ।</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_aivis_bots">' . wp_nonce_field( 'bdn_aivis', '_wpnonce', true, false ) . '<div class="bdn-checks2">';
	foreach ( bdn_ai_bots() as $b => $d ) { $before .= '<label><input type="checkbox" name="allow[]" value="' . esc_attr( $b ) . '"' . checked( ! in_array( $b, $block, true ), true, false ) . '><span><b>' . esc_html( $b ) . '</b><small>' . esc_html( $d ) . '</small></span></label>'; }
	$before .= '</div><p><button class="button button-primary">सुरक्षित गर्नुहोस्</button> <a class="button" href="' . esc_url( home_url( '/robots.txt' ) ) . '" target="_blank">robots.txt ↗</a> <a class="button" href="' . esc_url( home_url( '/llms.txt' ) ) . '" target="_blank">llms.txt ↗</a></p></form></div>';
	$before .= '<div class="nova-group"><h3>AI खोजमा देखिन</h3><ul class="bdn-mini-list"><li>' . ( nova_opt( 'seo_meta' ) && ! nova_seo_plugin_active() ? '✅ NewsArticle structured data (थिमबाट)' : '✅ SEO प्लगइनको structured data' ) . '</li><li>' . ( nova_opt( 'news_sitemap' ) ? '✅' : '⚠️' ) . ' Google News sitemap</li><li>' . ( get_option( 'blog_public' ) ? '✅ Search engine लाई खुला' : '❌ Settings → Reading मा search engine रोकिएको छ' ) . '</li><li>' . ( nova_opt( 'indexnow' ) ? '✅' : '⚠️' ) . ' IndexNow (Bing/Copilot)</li><li>✅ लेखकको नाम, मिति र स्रोत सहितका समाचार AI ले उद्धृत गर्न सजिलो</li></ul></div>';
	bdn_simple_tool_page( 'aivis', 'AI Visibility', 'ChatGPT, Claude, Perplexity, Gemini जस्ता AI मा साइट देखिने', '🤖', $before );
}

add_action( 'admin_post_bdn_aivis_bots', function () {
	check_admin_referer( 'bdn_aivis' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$allow = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['allow'] ?? array() ) );
	nova_update_opts( array( 'aivis_block' => implode( ',', array_diff( array_keys( bdn_ai_bots() ), $allow ) ) ) );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-aivis&bdn_msg=' . rawurlencode( 'सुरक्षित भयो।' ) ) );
	exit;
} );

/* ======================================================================
 * 404 र Redirects
 * ==================================================================== */

function bdn_redirects() {
	$r = get_option( 'bdn_redirects', array() );
	return is_array( $r ) ? $r : array();
}

add_action( 'template_redirect', function () {
	if ( ! bdn_tool_on( 'notfound' ) || ! is_404() ) { return; }
	$path = rawurldecode( untrailingslashit( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH ) ) ); // phpcs:ignore
	$path = '' === $path ? '/' : $path;
	$red  = bdn_redirects();
	if ( isset( $red[ $path ] ) ) {
		$red[ $path ]['hits'] = (int) ( $red[ $path ]['hits'] ?? 0 ) + 1;
		update_option( 'bdn_redirects', $red, false );
		$to = $red[ $path ]['to'];
		wp_safe_redirect( 0 === strpos( $to, '/' ) ? home_url( $to ) : $to, 301 );
		exit;
	}
	if ( ! nova_opt( 'notfound_log' ) || preg_match( '/\.(php|env|git|sql|bak|zip|xml)$|wp-includes|wp-content\/plugins/i', $path ) ) { return; }
	$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : ''; // phpcs:ignore
	if ( preg_match( '/bot|crawl|spider|scan/i', $ua ) && ! preg_match( '/Googlebot|bingbot/i', $ua ) ) { return; }
	$log = get_option( 'bdn_404_log', array() );
	$log = is_array( $log ) ? $log : array();
	$log[ $path ] = array( 'n' => (int) ( $log[ $path ]['n'] ?? 0 ) + 1, 't' => time(), 'ref' => esc_url_raw( wp_get_raw_referer() ? wp_get_raw_referer() : ( $log[ $path ]['ref'] ?? '' ) ) );
	if ( count( $log ) > 300 ) { uasort( $log, function ( $a, $b ) { return $b['t'] <=> $a['t']; } ); $log = array_slice( $log, 0, 250, true ); }
	update_option( 'bdn_404_log', $log, false );
}, 4 );
add_filter( 'allowed_redirect_hosts', function ( $h ) {
	foreach ( bdn_redirects() as $r ) { $host = wp_parse_url( $r['to'], PHP_URL_HOST ); if ( $host ) { $h[] = $host; } }
	return $h;
} );

function bdn_redirects_page() {
	$log = get_option( 'bdn_404_log', array() );
	$log = is_array( $log ) ? $log : array();
	uasort( $log, function ( $a, $b ) { return $b['n'] <=> $a['n']; } );
	bdn_page_open( '404 र Redirects', 'नभेटिएका लिंक र पुरानो → नयाँ रिडाइरेक्ट (301)', '↪️' );
	echo '<div class="bdn-grid2"><div class="nova-group"><h3>नयाँ रिडाइरेक्ट</h3><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_redirect_add">';
	wp_nonce_field( 'bdn_redirect' );
	echo '<p><input type="text" name="from" class="widefat" placeholder="/purano-link" value="' . esc_attr( sanitize_text_field( wp_unslash( $_GET['from'] ?? '' ) ) ) . '" required></p><p><input type="text" name="to" class="widefat" placeholder="/naya-link वा https://…" required></p><p><button class="button button-primary">थप्नुहोस्</button></p></form><h3>रिडाइरेक्टहरू</h3><table class="widefat striped bdn-table"><tbody>'; // phpcs:ignore
	$red = bdn_redirects();
	if ( ! $red ) { echo '<tr><td>अहिलेसम्म छैन।</td></tr>'; }
	foreach ( $red as $from => $r ) { echo '<tr><td><code>' . esc_html( $from ) . '</code> → <code>' . esc_html( $r['to'] ) . '</code></td><td>' . esc_html( bdn_n( (int) ( $r['hits'] ?? 0 ) ) ) . ' पटक</td><td><a class="button-link-delete" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_redirect_del&from=' . rawurlencode( $from ) ), 'bdn_redirect' ) ) . '">हटाउने</a></td></tr>'; }
	echo '</tbody></table></div><div class="nova-group"><h3>नभेटिएका लिंक (404)</h3><table class="widefat striped bdn-table"><thead><tr><th>लिंक</th><th>पटक</th><th>अन्तिम</th><th></th></tr></thead><tbody>';
	if ( ! $log ) { echo '<tr><td colspan="4">अहिलेसम्म 404 रेकर्ड भएको छैन। 🎉</td></tr>'; }
	foreach ( array_slice( $log, 0, 60, true ) as $path => $x ) {
		echo '<tr><td><code>' . esc_html( $path ) . '</code>' . ( $x['ref'] ? '<br><small>' . esc_html( wp_parse_url( $x['ref'], PHP_URL_HOST ) ) . '</small>' : '' ) . '</td><td>' . esc_html( bdn_n( $x['n'] ) ) . '</td><td>' . esc_html( bdn_ago( $x['t'] ) ) . '</td><td><a class="button button-small" href="' . esc_url( admin_url( 'admin.php?page=bdn-redirects&from=' . rawurlencode( $path ) ) ) . '">रिडाइरेक्ट</a></td></tr>';
	}
	echo '</tbody></table>' . ( $log ? '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_404_clear' ), 'bdn_redirect' ) ) . '">सूची खाली गर्ने</a></p>' : '' ) . '</div></div>';
	bdn_page_close();
}

add_action( 'admin_post_bdn_redirect_add', function () {
	check_admin_referer( 'bdn_redirect' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$from = '/' . ltrim( rawurldecode( untrailingslashit( (string) wp_parse_url( sanitize_text_field( wp_unslash( $_POST['from'] ?? '' ) ), PHP_URL_PATH ) ) ), '/' );
	$to   = trim( sanitize_text_field( wp_unslash( $_POST['to'] ?? '' ) ) );
	if ( '/' !== $from && $to ) {
		$red          = bdn_redirects();
		$red[ $from ] = array( 'to' => 0 === strpos( $to, '/' ) ? $to : esc_url_raw( $to ), 'hits' => 0 );
		update_option( 'bdn_redirects', $red, false );
		$log = get_option( 'bdn_404_log', array() );
		if ( is_array( $log ) && isset( $log[ $from ] ) ) { unset( $log[ $from ] ); update_option( 'bdn_404_log', $log, false ); }
	}
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-redirects&bdn_msg=' . rawurlencode( 'रिडाइरेक्ट थपियो।' ) ) );
	exit;
} );
add_action( 'admin_post_bdn_redirect_del', function () {
	check_admin_referer( 'bdn_redirect' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$red = bdn_redirects();
	unset( $red[ sanitize_text_field( wp_unslash( $_GET['from'] ?? '' ) ) ] ); // phpcs:ignore
	update_option( 'bdn_redirects', $red, false );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-redirects' ) );
	exit;
} );
add_action( 'admin_post_bdn_404_clear', function () {
	check_admin_referer( 'bdn_redirect' );
	if ( current_user_can( 'manage_options' ) ) { delete_option( 'bdn_404_log' ); }
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-redirects' ) );
	exit;
} );
