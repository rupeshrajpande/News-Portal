<?php
/**
 * न्यूजरूम ड्यासबोर्ड — WordPress ड्यासबोर्ड खोल्दा यही खुल्छ
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#a7aaad" stroke-width="2" stroke-linejoin="round"><path d="M12 2l2.4 6.9L21 11l-6.6 2.1L12 20l-2.4-6.9L3 11l6.6-2.1z"/></svg>' );
	add_menu_page( esc_html(bdn_identity_name()), esc_html(bdn_identity_name()), 'edit_posts', 'bdn', 'bdn_dashboard_page', $icon, '2.1' );
	add_submenu_page( 'bdn', 'न्यूजरूम ड्यासबोर्ड', 'ड्यासबोर्ड', 'edit_posts', 'bdn', 'bdn_dashboard_page' );
}, 9 );

/* WordPress ड्यासबोर्ड → न्यूजरूम ड्यासबोर्ड */
add_action( 'load-index.php', function () {
	if ( ! bdn_tool_on( 'dashboard' ) || ! nova_opt( 'dash_redirect' ) || ! current_user_can( 'edit_posts' ) || isset( $_GET['wp'] ) ) { return; } // phpcs:ignore
	wp_safe_redirect( admin_url( 'admin.php?page=bdn' ) );
	exit;
} );

/** डिफल्ट WordPress ड्यासबोर्डमा पनि लिंक */
add_action( 'wp_dashboard_setup', function () {
	wp_add_dashboard_widget( 'bdn_dash_link', esc_html(bdn_identity_name()), function () {
		echo '<p><a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=bdn' ) ) . '">न्यूजरूम ड्यासबोर्ड खोल्नुहोस्</a></p>';
	} );
} );

/* ---------- सहायक ---------- */

/* bdn_n, bdn_size, bdn_ago: inc/tools/registry.php मा (फ्रन्टमा पनि चाहिन्छ) */

/** वि.सं. महिना र वर्षको सुरु (स्थानीय मिति Y-m-d) */
function bdn_bs_ranges() {
	$bs = nova_ad_to_bs( (int) wp_date( 'Y' ), (int) wp_date( 'n' ), (int) wp_date( 'j' ) );
	if ( ! $bs ) { return array( 'month' => wp_date( 'Y-m-01' ), 'year' => wp_date( 'Y-01-01' ), 'mname' => wp_date( 'F' ), 'year_n' => wp_date( 'Y' ) ); }
	$m = nova_bs_to_ad( $bs[0], $bs[1], 1 );
	$y = nova_bs_to_ad( $bs[0], 1, 1 );
	return array(
		'month'  => sprintf( '%04d-%02d-%02d', $m[0], $m[1], $m[2] ),
		'year'   => sprintf( '%04d-%02d-%02d', $y[0], $y[1], $y[2] ),
		'mname'  => nova_bs_months()[ $bs[1] ],
		'year_n' => $bs[0],
	);
}

/** ड्यासबोर्डको डाटा (५ मिनेट क्यास) */
function bdn_dash_data( $force = false ) {
	$c = get_transient( 'bdn_dash_data' );
	if ( $c && ! $force ) { return $c; }
	global $wpdb;
	$p     = $wpdb->posts;
	$today = wp_date( 'Y-m-d 00:00:00' );
	$yest  = wp_date( 'Y-m-d 00:00:00', time() - DAY_IN_SECONDS );
	$r     = bdn_bs_ranges();
	$q     = function ( $sql ) use ( $wpdb ) { return (int) $wpdb->get_var( $sql ); }; // phpcs:ignore
	$pub   = "post_type='post' AND post_status='publish'";
	$d     = array( 'time' => time(), 'ranges' => $r );

	$d['today']     = $q( "SELECT COUNT(*) FROM $p WHERE $pub AND post_date >= '$today'" );
	$d['yesterday'] = $q( "SELECT COUNT(*) FROM $p WHERE $pub AND post_date >= '$yest' AND post_date < '$today'" );
	$d['month']     = $q( $wpdb->prepare( "SELECT COUNT(*) FROM $p WHERE $pub AND post_date >= %s", $r['month'] . ' 00:00:00' ) );
	$d['year']      = $q( $wpdb->prepare( "SELECT COUNT(*) FROM $p WHERE $pub AND post_date >= %s", $r['year'] . ' 00:00:00' ) );
	$counts         = wp_count_posts( 'post' );
	$d['total']     = (int) $counts->publish;
	$d['pending']   = (int) $counts->pending;
	$d['future']    = (int) $counts->future;
	$d['draft']     = (int) $counts->draft;
	$d['trash']     = (int) $counts->trash;
	$d['pages']     = (int) wp_count_posts( 'page' )->publish;
	$d['cats']      = (int) wp_count_terms( array( 'taxonomy' => 'category', 'hide_empty' => false ) );
	$d['tags']      = (int) wp_count_terms( array( 'taxonomy' => 'post_tag', 'hide_empty' => false ) );
	$cc             = wp_count_comments();
	$d['comments']  = (int) $cc->approved;
	$d['c_pending'] = (int) $cc->moderated;
	$d['users']     = (int) count_users()['total_users'];

	/* पछिल्ला ३० दिनका समाचार (मिति र घण्टा PHP मा) */
	$since = wp_date( 'Y-m-d 00:00:00', time() - 29 * DAY_IN_SECONDS );
	$dates = $wpdb->get_col( $wpdb->prepare( "SELECT post_date FROM $p WHERE $pub AND post_date >= %s", $since ) ); // phpcs:ignore
	$days  = array();
	for ( $i = 29; $i >= 0; $i-- ) { $days[ wp_date( 'Y-m-d', time() - $i * DAY_IN_SECONDS ) ] = 0; }
	$hours = array_fill( 0, 24, 0 );
	foreach ( $dates as $dt ) {
		$k = substr( $dt, 0, 10 );
		if ( isset( $days[ $k ] ) ) { $days[ $k ]++; }
		$hours[ (int) substr( $dt, 11, 2 ) ]++;
	}
	$d['days']  = $days;
	$d['hours'] = $hours;
	$d['week']  = array_sum( array_slice( $days, -7 ) );
	$prevw      = $q( $wpdb->prepare( "SELECT COUNT(*) FROM $p WHERE $pub AND post_date >= %s AND post_date < %s", wp_date( 'Y-m-d 00:00:00', time() - 13 * DAY_IN_SECONDS ), wp_date( 'Y-m-d 00:00:00', time() - 6 * DAY_IN_SECONDS ) ) );
	$d['prevweek'] = $prevw;

	/* पढाइ: २४ घण्टामा प्रकाशित समाचार */
	$d['views24'] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(CAST(m.meta_value AS UNSIGNED)) FROM $p p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='nova_views' WHERE p.post_type='post' AND p.post_status='publish' AND p.post_date >= %s", wp_date( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );

	/* ब्रेकिङ */
	$d['breaking'] = get_posts( array( 'posts_per_page' => 5, 'fields' => 'ids', 'no_found_rows' => true, 'meta_query' => array( array( 'key' => 'nova_breaking', 'value' => '1' ) ), 'date_query' => array( array( 'after' => max( 1, (int) nova_opt( 'brk_hours', 24 ) ) . ' hours ago' ) ) ) );

	/* मिडिया */
	$att            = "post_type='attachment'";
	$d['m_today']   = $q( "SELECT COUNT(*) FROM $p WHERE $att AND post_date >= '$today'" );
	$d['m_month']   = $q( $wpdb->prepare( "SELECT COUNT(*) FROM $p WHERE $att AND post_date >= %s", $r['month'] . ' 00:00:00' ) );
	$d['m_year']    = $q( $wpdb->prepare( "SELECT COUNT(*) FROM $p WHERE $att AND post_date >= %s", $r['year'] . ' 00:00:00' ) );
	$d['m_total']   = $q( "SELECT COUNT(*) FROM $p WHERE $att" );
	$d['m_img']     = $q( "SELECT COUNT(*) FROM $p WHERE $att AND post_mime_type LIKE 'image/%'" );
	$d['m_av']      = $q( "SELECT COUNT(*) FROM $p WHERE $att AND (post_mime_type LIKE 'audio/%' OR post_mime_type LIKE 'video/%')" );
	$d['m_doc']     = $q( "SELECT COUNT(*) FROM $p WHERE $att AND post_mime_type LIKE 'application/%'" );
	$d['m_other']   = max( 0, $d['m_total'] - $d['m_img'] - $d['m_av'] - $d['m_doc'] );

	/* लेखक (यो महिना) */
	$auth = $wpdb->get_results( $wpdb->prepare( "SELECT post_author a, COUNT(*) n FROM $p WHERE $pub AND post_date >= %s GROUP BY post_author ORDER BY n DESC LIMIT 6", $r['month'] . ' 00:00:00' ) ); // phpcs:ignore
	$d['authors'] = array();
	foreach ( (array) $auth as $a ) { $d['authors'][] = array( (int) $a->a, (int) $a->n ); }

	set_transient( 'bdn_dash_data', $d, 5 * MINUTE_IN_SECONDS );
	return $d;
}

/** फाइलको साइज (१२ घण्टा क्यास; AJAX बाट) */
function bdn_dash_sizes( $force = false ) {
	$c = get_option( 'bdn_dash_sizes' );
	if ( $c && ! $force && ( time() - $c['time'] ) < 12 * HOUR_IN_SECONDS ) { return $c; }
	global $wpdb;
	$r     = bdn_bs_ranges();
	$today = wp_date( 'Y-m-d 00:00:00' );
	$out   = array( 'time' => time(), 'today' => 0, 'month' => 0, 'year' => 0, 'total' => 0, 'unknown' => 0, 'types' => array( 'img' => array( 0, 0 ), 'doc' => array( 0, 0 ), 'av' => array( 0, 0 ), 'other' => array( 0, 0 ) ) );
	$up    = wp_get_upload_dir();
	$last  = 0;
	do {
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT p.ID, p.post_date, p.post_mime_type, m.meta_value meta, f.meta_value file FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_wp_attachment_metadata' LEFT JOIN {$wpdb->postmeta} f ON f.post_id=p.ID AND f.meta_key='_wp_attached_file' WHERE p.post_type='attachment' AND p.ID > %d ORDER BY p.ID ASC LIMIT 800", $last ) ); // phpcs:ignore
		foreach ( (array) $rows as $row ) {
			$last = (int) $row->ID;
			$meta = maybe_unserialize( $row->meta );
			$size = 0;
			if ( is_array( $meta ) && ! empty( $meta['filesize'] ) ) {
				$size = (int) $meta['filesize'];
				foreach ( (array) ( $meta['sizes'] ?? array() ) as $s ) { $size += (int) ( $s['filesize'] ?? 0 ); }
			} elseif ( $row->file && file_exists( $up['basedir'] . '/' . $row->file ) ) {
				$size = (int) filesize( $up['basedir'] . '/' . $row->file );
			} else {
				$out['unknown']++;
			}
			$t    = 0 === strpos( $row->post_mime_type, 'image/' ) ? 'img' : ( 0 === strpos( $row->post_mime_type, 'application/' ) ? 'doc' : ( preg_match( '#^(audio|video)/#', $row->post_mime_type ) ? 'av' : 'other' ) );
			$out['types'][ $t ][0]++;
			$out['types'][ $t ][1] += $size;
			$out['total']          += $size;
			if ( $row->post_date >= $r['year'] ) { $out['year'] += $size; }
			if ( $row->post_date >= $r['month'] ) { $out['month'] += $size; }
			if ( $row->post_date >= $today ) { $out['today'] += $size; }
		}
	} while ( $rows && count( $rows ) === 800 );
	update_option( 'bdn_dash_sizes', $out, false );
	return $out;
}

add_action( 'add_attachment', function () { $c = get_option( 'bdn_dash_sizes' ); if ( $c ) { $c['time'] = 0; update_option( 'bdn_dash_sizes', $c, false ); } } );

/* ---------- AJAX ---------- */

add_action( 'wp_ajax_bdn_dash_sizes', function () {
	check_ajax_referer( 'bdn_dash', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) { wp_send_json_error(); }
	wp_send_json_success( array( 'html' => bdn_sizes_html( bdn_dash_sizes( ! empty( $_POST['force'] ) ) ) ) );
} );

add_action( 'wp_ajax_bdn_dash_search', function () {
	check_ajax_referer( 'bdn_dash', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) { wp_send_json_error(); }
	$q   = sanitize_text_field( wp_unslash( $_POST['q'] ?? '' ) );
	$out = array();
	foreach ( get_posts( array( 's' => $q, 'post_type' => array( 'post', 'page' ), 'post_status' => array( 'publish', 'draft', 'pending', 'future' ), 'posts_per_page' => 7 ) ) as $p ) {
		$out[] = array( 'g' => 'post' === $p->post_type ? 'समाचार' : 'पेज', 't' => get_the_title( $p ) ? get_the_title( $p ) : '(शीर्षक छैन)', 'u' => get_edit_post_link( $p->ID, 'raw' ), 's' => bdn_status_label( $p->post_status ) );
	}
	foreach ( get_posts( array( 's' => $q, 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 4 ) ) as $p ) {
		$out[] = array( 'g' => 'मिडिया', 't' => get_the_title( $p ), 'u' => get_edit_post_link( $p->ID, 'raw' ), 's' => strtoupper( wp_check_filetype( get_attached_file( $p->ID ) )['ext'] ?? '' ) );
	}
	if ( current_user_can( 'list_users' ) ) {
		foreach ( get_users( array( 'search' => '*' . $q . '*', 'number' => 3 ) ) as $u ) {
			$out[] = array( 'g' => 'प्रयोगकर्ता', 't' => $u->display_name, 'u' => get_edit_user_link( $u->ID ), 's' => implode( ', ', $u->roles ) );
		}
	}
	wp_send_json_success( $out );
} );

add_action( 'wp_ajax_bdn_unbreak', function () {
	check_ajax_referer( 'bdn_dash', 'nonce' );
	$id = (int) ( $_POST['id'] ?? 0 );
	if ( ! current_user_can( 'edit_post', $id ) ) { wp_send_json_error(); }
	delete_post_meta( $id, 'nova_breaking' );
	delete_transient( 'bdn_dash_data' );
	delete_transient( 'nova_ticker' );
	bdn_log( 'activity', 'ब्रेकिङबाट हटाइयो: ' . get_the_title( $id ) );
	wp_send_json_success();
} );

add_action( 'admin_post_bdn_digits', function () {
	check_admin_referer( 'bdn_digits' );
	$cur = get_user_meta( get_current_user_id(), 'bdn_dash_en', true );
	update_user_meta( get_current_user_id(), 'bdn_dash_en', $cur ? '' : '1' );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn' ) );
	exit;
} );

function bdn_status_label( $s ) {
	$l = array( 'publish' => 'प्रकाशित', 'draft' => 'मस्यौदा', 'pending' => 'समीक्षा कुर्दै', 'future' => 'तालिकामा', 'private' => 'निजी', 'trash' => 'ट्र्यास' );
	return $l[ $s ] ?? $s;
}

/* ---------- देखाउने भाग ---------- */

function bdn_sec( $id, $icon, $title, $sub, $body ) {
	return '<section class="bdn-sec" data-sec="' . esc_attr( $id ) . '"><button type="button" class="bdn-sec__h" data-sec-toggle aria-expanded="true"><span class="bdn-sec__i">' . $icon . '</span><span><b>' . esc_html( $title ) . '</b><small>' . esc_html( $sub ) . '</small></span><i class="bdn-sec__c">⌃</i></button><div class="bdn-sec__b">' . $body . '</div></section>';
}

function bdn_card( $title, $body, $link = '', $class = '' ) {
	return '<div class="bdn-card ' . esc_attr( $class ) . '"><div class="bdn-card__h"><h3>' . $title . '</h3>' . ( $link ? '<a href="' . esc_url( $link[1] ) . '">' . esc_html( $link[0] ) . ' →</a>' : '' ) . '</div>' . $body . '</div>';
}

function bdn_spark( $vals, $w = 120, $h = 40 ) {
	$vals = array_values( $vals );
	$max  = max( 1, max( $vals ) );
	$n    = count( $vals ) - 1;
	$pts  = array();
	foreach ( $vals as $i => $v ) { $pts[] = round( $i * $w / max( 1, $n ), 1 ) . ',' . round( $h - 4 - $v * ( $h - 8 ) / $max, 1 ); }
	$last = explode( ',', end( $pts ) );
	return '<svg class="bdn-spark" viewBox="0 0 ' . $w . ' ' . $h . '" width="' . $w . '" height="' . $h . '"><polyline points="' . implode( ' ', $pts ) . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><circle cx="' . $last[0] . '" cy="' . $last[1] . '" r="3.5" fill="#2563EB"/></svg>';
}

function bdn_line_chart( $days ) {
	$w = 800; $h = 200; $vals = array_values( $days ); $keys = array_keys( $days );
	$max = max( 1, max( $vals ) ); $n = count( $vals ) - 1;
	$pts = array();
	foreach ( $vals as $i => $v ) { $pts[] = array( round( $i * $w / $n, 1 ), round( $h - 8 - $v * ( $h - 24 ) / $max, 1 ) ); }
	$line = implode( ' ', array_map( function ( $p ) { return $p[0] . ',' . $p[1]; }, $pts ) );
	$area = '0,' . $h . ' ' . $line . ' ' . $w . ',' . $h;
	$s    = '<svg class="bdn-chart" viewBox="0 0 ' . $w . ' ' . ( $h + 26 ) . '" preserveAspectRatio="none" role="img" aria-label="दैनिक प्रकाशन">';
	$s   .= '<text x="0" y="12" class="bdn-chart__t">' . bdn_n( $max ) . '</text><line x1="0" x2="' . $w . '" y1="' . ( $h - 8 - ( $h - 24 ) ) . '" y2="' . ( $h - 8 - ( $h - 24 ) ) . '" class="bdn-chart__g"/><line x1="0" x2="' . $w . '" y1="' . ( $h - 8 ) . '" y2="' . ( $h - 8 ) . '" class="bdn-chart__g"/>';
	$s   .= '<polygon points="' . $area . '" class="bdn-chart__a"/><polyline points="' . $line . '" class="bdn-chart__l"/>';
	$lp   = end( $pts );
	$s   .= '<circle cx="' . $lp[0] . '" cy="' . $lp[1] . '" r="6" class="bdn-chart__d"/>';
	foreach ( array( 0, 15, 29 ) as $i ) {
		if ( ! isset( $keys[ $i ] ) ) { continue; }
		$ts  = strtotime( $keys[ $i ] . ' 12:00' );
		$lbl = 29 === $i ? 'आज' : nova_digits_force( (int) explode( ' ', nova_bs_string( $ts ) )[0] ) . ' ' . ( explode( ' ', nova_bs_string( $ts ) )[1] ?? '' );
		$s  .= '<text x="' . ( 0 === $i ? 0 : ( 29 === $i ? $w : $w / 2 ) ) . '" y="' . ( $h + 20 ) . '" text-anchor="' . ( 0 === $i ? 'start' : ( 29 === $i ? 'end' : 'middle' ) ) . '" class="bdn-chart__t">' . esc_html( $lbl ) . '</text>';
	}
	return $s . '</svg>';
}

function bdn_table( $rows, $head ) {
	$h = '<table class="widefat striped bdn-table" hidden data-table><thead><tr><th>' . esc_html( $head[0] ) . '</th><th>' . esc_html( $head[1] ) . '</th></tr></thead><tbody>';
	foreach ( $rows as $k => $v ) { $h .= '<tr><td>' . esc_html( $k ) . '</td><td>' . esc_html( bdn_n( $v ) ) . '</td></tr>'; }
	return $h . '</tbody></table>';
}

function bdn_list_item( $title, $meta, $right = '', $url = '', $dot = '' ) {
	return '<li class="bdn-li">' . ( $dot ? '<i class="bdn-li__dot ' . esc_attr( $dot ) . '"></i>' : '' ) . '<div class="bdn-li__b"><a href="' . esc_url( (string) $url ) . '">' . esc_html( $title ) . '</a><small>' . esc_html( $meta ) . '</small></div>' . $right . '</li>';
}

function bdn_sizes_html( $s ) {
	$r     = bdn_bs_ranges();
	$h     = '<div class="bdn-stats">' . bdn_stat( bdn_size( $s['today'] ), 'आज' ) . bdn_stat( bdn_size( $s['month'] ), 'यो महिना', $r['mname'] ) . bdn_stat( bdn_size( $s['year'] ), 'यो वर्ष', bdn_n( $r['year_n'] ) ) . bdn_stat( bdn_size( $s['total'] ), 'जम्मा', 'मिडिया फाइल' ) . '</div>';
	if ( $s['unknown'] ) { $h .= '<span class="bdn-chip">' . bdn_n( $s['unknown'] ) . ' फाइलको साइज थाहा छैन</span>'; }
	$h    .= '<!--types-->';
	$tl    = array( 'img' => array( '📷 फोटो', '#2563EB' ), 'doc' => array( '📄 कागजात', '#16A34A' ), 'av' => array( '🎵 अडियो/भिडियो', '#F59E0B' ), 'other' => array( '📦 अन्य', '#EC4899' ) );
	$tot   = max( 1, $s['total'] );
	$bar   = '<div class="bdn-stack">';
	$list  = '<ul class="bdn-types">';
	foreach ( $tl as $k => $t ) {
		$pct   = $s['types'][ $k ][1] * 100 / $tot;
		$bar  .= $pct > 0.3 ? '<span style="width:' . round( $pct, 2 ) . '%;background:' . $t[1] . '">' . ( $pct > 8 ? bdn_n( round( $pct ) ) . '%' : '' ) . '</span>' : '';
		$list .= '<li><i style="background:' . $t[1] . '"></i><div><b>' . esc_html( $t[0] ) . '</b><small>' . bdn_n( $s['types'][ $k ][0] ) . ' फाइल</small></div><div class="bdn-types__r"><b>' . bdn_size( $s['types'][ $k ][1] ) . '</b><small>' . bdn_n( number_format( $pct, 1 ) ) . '%</small></div></li>';
	}
	$types = '<div class="bdn-sizehead"><b>' . bdn_size( $s['total'] ) . '</b><span>जम्मा, ' . bdn_n( array_sum( array_map( function ( $x ) { return $x[0]; }, $s['types'] ) ) ) . ' फाइल</span></div>' . $bar . '</div>' . $list . '</ul><p class="description">मिडियामा राखिएका फाइल र तिनका साना प्रति। ' . esc_html( bdn_ago( $s['time'] ) ) . ' हिसाब गरिएको।</p>';
	return str_replace( '<!--types-->', '<template data-types-html>' . $types . '</template>', $h );
}

function bdn_stat( $n, $l, $s = '' ) {
	return '<div class="bdn-stat"><b>' . $n . '</b><span>' . esc_html( $l ) . '</span>' . ( $s ? '<small>' . esc_html( $s ) . '</small>' : '' ) . '</div>';
}

function bdn_dashboard_page() {
	if ( ! current_user_can( 'edit_posts' ) ) { return; }
	$force = isset( $_GET['refresh'] ) && check_admin_referer( 'bdn_refresh' ); // phpcs:ignore
	$d     = bdn_dash_data( $force );
	$user  = wp_get_current_user();
	$r     = $d['ranges'];
	$hr    = (int) wp_date( 'G' );
	$greet = $hr < 11 ? 'शुभ प्रभात' : ( $hr < 17 ? 'नमस्ते' : 'शुभ साँझ' );
	$diff  = $d['today'] - $d['yesterday'];
	$site  = get_bloginfo( 'name' );

	echo '<div class="wrap bdn-dash" data-bdn-dash><hr class="wp-header-end">';
	if ( function_exists( 'bdn_payment_banner' ) ) { echo bdn_payment_banner(); } // phpcs:ignore

	/* हिरो */
	echo '<div class="bdn-hero"><div class="bdn-hero__k">🗞️ ' . esc_html( $site ) . ' · न्यूजरूम</div><h1>☀ ' . esc_html( $greet . ', ' . $user->display_name ) . '</h1><div class="ed-date">' . esc_html(nova_bs_string(time(),true)) . '</div>';
	echo '<p class="bdn-hero__sum">आज <b>' . bdn_n( $d['today'] ) . '</b> समाचार प्रकाशित (हिजोभन्दा ' . ( $diff >= 0 ? '▲ ' : '▼ ' ) . bdn_n( abs( $diff ) ) . ') · <b>' . bdn_n( $d['pending'] ) . '</b> समीक्षा कुर्दै · <b>' . bdn_n( count( $d['breaking'] ) ) . '</b> ब्रेकिङमा · २४ घण्टाका समाचार <b>' . bdn_n( $d['views24'] ) . '</b> पटक पढिए।</p>';
	echo '<div class="bdn-hero__chips"><span class="bdn-pill"><i class="bdn-live"></i><span data-bdn-clock>' . esc_html( wp_date( 'H:i' ) ) . '</span></span><span class="bdn-pill">⟳ ' . esc_html( bdn_ago( $d['time'] ) ) . '</span></div>';
	$webmail = nova_opt( 'webmail_url' ) ? nova_opt( 'webmail_url' ) : home_url( '/webmail' );
	echo '<div class="bdn-hero__btns"><a class="bdn-hbtn" href="' . esc_url( home_url( '/' ) ) . '" target="_blank">🌐 साइट हेर्ने</a><a class="bdn-hbtn" href="' . esc_url( $webmail ) . '" target="_blank">✉ वेबमेल</a><a class="bdn-hbtn bdn-hbtn--w" href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?page=bdn&refresh=1' ), 'bdn_refresh' ) ) . '">⟳ नयाँ अंक</a><button type="button" class="bdn-hbtn bdn-hbtn--i" data-bdn-dark title="डार्क/लाइट">🌙</button>';
	if ( current_user_can( 'manage_options' ) ) { echo '<a class="bdn-hbtn" href="' . esc_url(admin_url('admin.php?page=nova-demo')) . '">डेमो इम्पोर्ट</a><a class="bdn-hbtn" href="' . esc_url(admin_url('admin.php?page=bdn-directory')) . '">सबै टुल्स</a><a class="bdn-hbtn bdn-hbtn--i" href="' . esc_url( admin_url( 'admin.php?page=nova' ) ) . '" title="सेटिङ">⚙</a>'; }
	echo '<a class="bdn-hbtn bdn-hbtn--i" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_digits' ), 'bdn_digits' ) ) . '" title="नेपाली/अंग्रेजी अंक">१२</a></div></div>';

	/* छिटो बटन */
	$tiles = array(
		array( '✍️', 'नयाँ समाचार', admin_url( 'post-new.php' ), 'edit_posts', 'big' ),
		array( '🔴', 'लाइभ अपडेट', admin_url(bdn_desk_path('live')), bdn_tool_on('live')?'edit_posts':'manage_options', '' ),
		array( '🔥', 'ब्रेकिङ', bdn_tool_on( 'breaking' ) ? admin_url( 'admin.php?page=bdn-breaking' ) : admin_url( 'edit.php' ), 'edit_others_posts', '' ),
		bdn_tool_on( 'poster' ) ? array( '🖼️', 'पोस्टर', admin_url( 'admin.php?page=bdn-poster' ), 'edit_posts', '' ) : array( '🎨', 'डिजाइन', admin_url( 'admin.php?page=nova-demo' ), 'manage_options', '' ),
		array( '📋', 'सबै समाचार', admin_url( 'edit.php' ), 'edit_posts', '' ),
		array( '💬', 'प्रतिक्रिया' . ( $d['c_pending'] ? ' <em>' . bdn_n( $d['c_pending'] ) . '</em>' : '' ), admin_url( 'edit-comments.php' ), 'moderate_comments', '' ),
		array( '📄', 'नयाँ पेज', admin_url( 'post-new.php?post_type=page' ), 'edit_pages', '' ),
		array( '📷', 'मिडिया', admin_url( 'upload.php' ), 'upload_files', '' ),
		array( '📢', 'विज्ञापन', bdn_tool_on( 'ads' ) ? admin_url( 'edit.php?post_type=bdn_ad' ) : admin_url( 'admin.php?page=nova#ads' ), 'manage_options', '' ),
		array( '👥', 'प्रयोगकर्ता', admin_url( 'users.php' ), 'list_users', '' ),
		array( '🏠', 'गृहपृष्ठ', admin_url( 'admin.php?page=nova#home' ), 'manage_options', '' ),
	);
	echo '<div class="bdn-tiles">';
	foreach ( $tiles as $t ) {
		if ( ! $t[2] || ! current_user_can( $t[3] ) ) { continue; }
		echo '<a class="bdn-tile' . ( $t[4] ? ' bdn-tile--big' : '' ) . '" href="' . esc_url( $t[2] ) . '"><span>' . $t[0] . '</span><b>' . wp_kses( $t[1], array( 'em' => array() ) ) . '</b></a>'; // phpcs:ignore
	}
	echo '</div>';
	if(current_user_can('manage_options')) bdn_design_links();
	echo '<div class="bdn-search"><span>🔍</span><input type="search" placeholder="ड्यासबोर्डमा खोज्नुहोस् — समाचार, मिडिया, साइज, प्रयोगकर्ता…" data-bdn-search autocomplete="off"><kbd>/</kbd><div class="bdn-search__r" data-bdn-results hidden></div></div>';

	/* आज */
	$spark = bdn_spark( array_slice( $d['days'], -7 ) );
	$body  = '<div class="bdn-grid3">';
	$body .= '<div class="bdn-kpi bdn-kpi--red"><span>📰 आज प्रकाशित</span><b>' . bdn_n( $d['today'] ) . '</b>' . $spark . '<small class="' . ( $diff < 0 ? 'is-down' : 'is-up' ) . '">' . ( $diff < 0 ? '▼ ' : '▲ ' ) . bdn_n( abs( $diff ) ) . ' हिजोभन्दा ' . ( $diff < 0 ? 'कम' : 'बढी' ) . '</small></div>';
	$body .= '<div class="bdn-kpi bdn-kpi--red"><span>👀 पढाइ (२४ घण्टाका समाचार)</span><b>' . bdn_n( $d['views24'] ) . '</b><small>पछिल्लो २४ घण्टामा प्रकाशित समाचार कति पटक पढिए</small></div>';
	$body .= '<a class="bdn-kpi bdn-kpi--warn' . ( $d['pending'] ? ' is-hot' : '' ) . '" href="' . esc_url( admin_url( 'edit.php?post_status=pending' ) ) . '"><span>⏳ समीक्षा कुर्दै</span><b>' . bdn_n( $d['pending'] ) . '</b><small>' . ( $d['pending'] ? 'हेरेर प्रकाशित गर्नुहोस्' : 'सबै प्रकाशित' ) . '</small></a>';
	$body .= '<a class="bdn-kpi bdn-kpi--red" href="' . esc_url( admin_url( 'edit.php?post_status=future' ) ) . '"><span>🗓️ तालिकामा</span><b>' . bdn_n( $d['future'] ) . '</b><small>समय तोकेर राखिएका</small></a>';
	$body .= '</div>';
	echo bdn_sec( 'today', '☀️', 'आज', 'Today', $body ); // phpcs:ignore

	/* वृद्धि */
	$wd    = $d['week'] - $d['prevweek'];
	$body  = '<div class="bdn-growth bdn-growth--red"><h3>📰 समाचार</h3><div class="bdn-stats">' . bdn_stat( bdn_n( $d['today'] ), 'आज' ) . bdn_stat( bdn_n( $d['month'] ), 'यो महिना', $r['mname'] ) . bdn_stat( bdn_n( $d['year'] ), 'यो वर्ष', bdn_n( $r['year_n'] ) ) . bdn_stat( bdn_n( $d['total'] ), 'जम्मा', 'प्रकाशित' ) . '</div><div class="bdn-growth__f"><span>यो हप्ता ' . bdn_n( $d['week'] ) . '</span><span class="' . ( $wd < 0 ? 'is-down' : 'is-up' ) . '">' . ( $wd < 0 ? '▼ ' : '▲ ' ) . bdn_n( abs( $wd ) ) . ' अघिल्लो हप्ताभन्दा ' . ( $wd < 0 ? 'कम' : 'बढी' ) . '</span></div></div>';
	$body .= '<div class="bdn-growth bdn-growth--blue"><h3>📷 मिडिया अपलोड</h3><div class="bdn-stats">' . bdn_stat( bdn_n( $d['m_today'] ), 'आज' ) . bdn_stat( bdn_n( $d['m_month'] ), 'यो महिना', $r['mname'] ) . bdn_stat( bdn_n( $d['m_year'] ), 'यो वर्ष', bdn_n( $r['year_n'] ) ) . bdn_stat( bdn_n( $d['m_total'] ), 'जम्मा', 'फाइल' ) . '</div><div class="bdn-chips"><span class="bdn-chip">📷 ' . bdn_n( $d['m_img'] ) . '</span><span class="bdn-chip">📄 ' . bdn_n( $d['m_doc'] ) . '</span><span class="bdn-chip">🎵 ' . bdn_n( $d['m_av'] ) . '</span><span class="bdn-chip">📦 ' . bdn_n( $d['m_other'] ) . '</span></div></div>';
	$body .= '<div class="bdn-growth bdn-growth--violet"><h3>💾 फाइलको साइज</h3><div data-bdn-sizes><div class="bdn-stats">' . bdn_stat( '…', 'आज' ) . bdn_stat( '…', 'यो महिना' ) . bdn_stat( '…', 'यो वर्ष' ) . bdn_stat( '…', 'जम्मा' ) . '</div><span class="bdn-chip">हिसाब हुँदै…</span></div></div>';
	echo bdn_sec( 'growth', '📈', 'वृद्धि', 'आज · ' . $r['mname'] . ' · ' . bdn_n( $r['year_n'] ) . ' · जम्मा', $body ); // phpcs:ignore

	/* प्रवृत्ति */
	$days  = $d['days'];
	$total = array_sum( $days );
	$maxk  = array_search( max( $days ), $days, true );
	$trows = array();
	foreach ( $days as $k => $v ) { $trows[ nova_bs_string( strtotime( $k . ' 12:00' ) ) ] = $v; }
	$body  = bdn_card( '📈 दैनिक प्रकाशन', '<p class="bdn-meta">' . bdn_n( $total ) . ' समाचार · दैनिक औसत <b>' . bdn_n( number_format( $total / 30, 1 ) ) . '</b> · सबैभन्दा धेरै <b>' . esc_html( nova_bs_string( strtotime( $maxk . ' 12:00' ) ) ) . '</b> (' . bdn_n( max( $days ) ) . ')</p>' . bdn_line_chart( $days ) . '<button type="button" class="bdn-link" data-table-toggle>📋 टेबलमा हेर्ने</button>' . bdn_table( array_reverse( $trows, true ), array( 'मिति', 'समाचार' ) ), array( 'सूची', admin_url( 'edit.php' ) ) );
	$cats  = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 6, 'hide_empty' => true ) );
	$cmax  = $cats ? max( 1, $cats[0]->count ) : 1;
	$cb    = '<ul class="bdn-bars">';
	foreach ( $cats as $c ) { $cb .= '<li><a href="' . esc_url( admin_url( 'edit.php?cat=' . $c->term_id ) ) . '">' . esc_html( $c->name ) . '</a><span><i style="width:' . round( $c->count * 100 / $cmax ) . '%"></i></span><b>' . bdn_n( $c->count ) . '</b></li>'; }
	$body .= bdn_card( '🗂️ धेरै समाचार भएका श्रेणी', $cb . '</ul>', array( 'सबै', admin_url( 'edit-tags.php?taxonomy=category' ) ) );
	$hrs   = $d['hours'];
	$hmax  = max( 1, max( $hrs ) );
	$hk    = array_search( max( $hrs ), $hrs, true );
	$hl    = function ( $h ) { $p = $h < 4 ? 'राति' : ( $h < 12 ? 'बिहान' : ( $h < 16 ? 'दिउँसो' : ( $h < 19 ? 'बेलुका' : 'राति' ) ) ); $x = $h % 12; return $p . ' ' . nova_digits_force( $x ? $x : 12 ) . ' बजे'; };
	$hb    = '<div class="bdn-hours">';
	$hrows = array();
	foreach ( $hrs as $h => $v ) {
		$hb .= '<span class="' . ( $h === $hk ? 'is-max' : '' ) . ( $h === (int) wp_date( 'G' ) ? ' is-now' : '' ) . '" style="height:' . max( 2, round( $v * 100 / $hmax ) ) . '%" title="' . esc_attr( $hl( $h ) . ': ' . $v ) . '">' . ( $h === $hk ? '<em>' . bdn_n( $v ) . '</em>' : '' ) . '</span>';
		$hrows[ $hl( $h ) ] = $v;
	}
	$hb   .= '</div><div class="bdn-hours__x"><span>राति १२ बजे</span><span>बिहान ६ बजे</span><span>दिउँसो १२ बजे</span><span>बेलुका ६ बजे</span><span>राति ११ बजे</span></div>';
	$body .= bdn_card( '⏰ कुन समयमा धेरै प्रकाशन', '<p class="bdn-meta">सबैभन्दा धेरै <b>' . esc_html( $hl( $hk ) ) . '</b> तिर (' . bdn_n( max( $hrs ) ) . ' समाचार) · अहिले: ' . esc_html( $hl( (int) wp_date( 'G' ) ) ) . '</p>' . $hb . '<button type="button" class="bdn-link" data-table-toggle>📋 टेबलमा हेर्ने</button>' . bdn_table( $hrows, array( 'समय', 'समाचार' ) ) );
	echo bdn_sec( 'trend', '📊', 'प्रवृत्ति', 'पछिल्लो ३० दिन', $body ); // phpcs:ignore

	/* न्यूजरूम */
	$body = '';
	$bl   = '';
	foreach ( $d['breaking'] as $id ) {
		if ( ! get_post( $id ) ) { continue; }
		$bl .= bdn_list_item( get_the_title( $id ), bdn_ago( get_post_time( 'U', true, $id ) ), current_user_can( 'edit_post', $id ) ? '<button type="button" class="bdn-btn bdn-btn--red" data-unbreak="' . (int) $id . '">बन्द</button>' : '', get_edit_post_link( $id ) );
	}
	$body .= bdn_card( '🔥 अहिले ब्रेकिङमा', $bl ? '<ul class="bdn-list">' . $bl . '</ul>' : '<p class="bdn-empty">अहिले कुनै ब्रेकिङ छैन।</p>', array( 'क्रम मिलाउने', admin_url( 'admin.php?page=bdn-breaking' ) ) );
	$top  = get_posts( array( 'posts_per_page' => 6, 'meta_key' => 'nova_views', 'orderby' => 'meta_value_num', 'order' => 'DESC', 'date_query' => array( array( 'after' => '48 hours ago' ) ), 'no_found_rows' => true ) );
	$tl   = '';
	foreach ( $top as $i => $p ) {
		$tl .= '<li class="bdn-li bdn-li--rank"><span class="bdn-rank' . ( 0 === $i ? ' is-1' : '' ) . '">' . bdn_n( $i + 1 ) . '</span><div class="bdn-li__b"><a href="' . esc_url( get_permalink( $p ) ) . '" target="_blank">' . esc_html( get_the_title( $p ) ) . '</a><small>' . esc_html( get_the_author_meta( 'display_name', $p->post_author ) . ' · ' . bdn_ago( get_post_time( 'U', true, $p ) ) ) . '</small></div><b class="bdn-li__n">' . bdn_n( nova_views( $p->ID ) ) . '</b></li>';
	}
	$body .= bdn_card( '🏆 धेरै पढिएका (४८ घण्टा)', $tl ? '<ul class="bdn-list">' . $tl . '</ul>' : '<p class="bdn-empty">४८ घण्टामा पढाइ गणना भएको समाचार छैन।</p>' );
	$pend = get_posts( array( 'post_status' => 'pending', 'posts_per_page' => 5, 'no_found_rows' => true ) );
	$pl   = '';
	foreach ( $pend as $p ) { $pl .= bdn_list_item( get_the_title( $p ) ? get_the_title( $p ) : '(शीर्षक छैन)', get_the_author_meta( 'display_name', $p->post_author ) . ' · ' . bdn_ago( get_post_modified_time( 'U', true, $p ) ), '<a class="bdn-btn" href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">हेर्ने</a>', get_edit_post_link( $p->ID ) ); }
	$body .= bdn_card( '⏳ समीक्षा कुर्दै', $pl ? '<ul class="bdn-list">' . $pl . '</ul>' : '<p class="bdn-empty">समीक्षा कुर्दै कुनै समाचार छैन।</p>', array( 'सबै', admin_url( 'edit.php?post_status=pending' ) ) );
	$dr   = get_posts( array( 'post_status' => 'draft', 'author' => get_current_user_id(), 'posts_per_page' => 5, 'no_found_rows' => true, 'orderby' => 'modified' ) );
	$dl   = '';
	foreach ( $dr as $p ) { $dl .= bdn_list_item( get_the_title( $p ) ? get_the_title( $p ) : '(शीर्षक छैन)', 'मस्यौदा · ' . bdn_ago( get_post_modified_time( 'U', true, $p ) ), '<a class="bdn-btn" href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">जारी राख्ने</a>', get_edit_post_link( $p->ID ) ); }
	$body .= bdn_card( '📝 मेरा अधुरा समाचार', $dl ? '<ul class="bdn-list">' . $dl . '</ul>' : '<p class="bdn-empty">तपाईंको कुनै मस्यौदा छैन।</p>', array( 'सबै', admin_url( 'edit.php?post_status=draft&author=' . get_current_user_id() ) ) );
	$rec  = get_posts( array( 'posts_per_page' => 6, 'no_found_rows' => true ) );
	$rl   = '';
	foreach ( $rec as $p ) { $rl .= bdn_list_item( get_the_title( $p ), get_the_author_meta( 'display_name', $p->post_author ) . ' · ' . bdn_ago( get_post_time( 'U', true, $p ) ), '<a class="bdn-btn" href="' . esc_url( get_permalink( $p ) ) . '" target="_blank">हेर्ने ↗</a>', get_edit_post_link( $p->ID ) ); }
	$body .= bdn_card( '🆕 भर्खरै प्रकाशित', '<ul class="bdn-list">' . $rl . '</ul>', array( 'सबै', admin_url( 'edit.php?post_status=publish' ) ) );
	$al   = '';
	$amax = $d['authors'] ? max( 1, $d['authors'][0][1] ) : 1;
	foreach ( $d['authors'] as $a ) { $al .= '<li>' . get_avatar( $a[0], 28 ) . '<a href="' . esc_url( admin_url( 'edit.php?author=' . $a[0] ) ) . '">' . esc_html( get_the_author_meta( 'display_name', $a[0] ) ) . '</a><span><i style="width:' . round( $a[1] * 100 / $amax ) . '%"></i></span><b>' . bdn_n( $a[1] ) . '</b></li>'; }
	$body .= bdn_card( '✍️ यो महिनाका लेखक (' . esc_html( $r['mname'] ) . ')', $al ? '<ul class="bdn-bars bdn-bars--authors">' . $al . '</ul>' : '<p class="bdn-empty">यो महिना अहिलेसम्म समाचार छैन।</p>' );
	echo bdn_sec( 'newsroom', '🗞️', 'न्यूजरूम', 'ब्रेकिङ, धेरै पढिएका, समीक्षा, मस्यौदा', $body ); // phpcs:ignore

	/* गतिविधि र मिडिया */
	$body = '';
	$act  = get_posts( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft', 'pending', 'future' ), 'posts_per_page' => 7, 'orderby' => 'modified', 'no_found_rows' => true ) );
	$acl  = '';
	foreach ( $act as $i => $p ) {
		$acl .= bdn_list_item( get_the_title( $p ) ? get_the_title( $p ) : '(शीर्षक छैन)', get_the_author_meta( 'display_name', $p->post_author ) . ' · ' . bdn_ago( get_post_modified_time( 'U', true, $p ) ), '<span class="bdn-status bdn-status--' . esc_attr( $p->post_status ) . '">' . esc_html( bdn_status_label( $p->post_status ) ) . '</span>', get_edit_post_link( $p->ID ), 0 === $i ? 'is-new' : '' );
	}
	$body .= bdn_card( '⚡ हालको गतिविधि', '<ul class="bdn-list">' . $acl . '</ul>', array( 'सबै', admin_url( bdn_tool_on( 'activity' ) ? 'admin.php?page=bdn-activity' : 'edit.php' ) ) );
	$ups  = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 6, 'no_found_rows' => true ) );
	$ul   = '';
	foreach ( $ups as $a ) {
		$par  = $a->post_parent ? get_the_title( $a->post_parent ) : '';
		$file = basename( (string) get_attached_file( $a->ID ) );
		$ext  = strtoupper( pathinfo( $file, PATHINFO_EXTENSION ) );
		$th   = wp_attachment_is_image( $a->ID ) ? wp_get_attachment_image( $a->ID, array( 48, 48 ), false, array( 'class' => 'bdn-thumb' ) ) : '<span class="bdn-thumb bdn-thumb--f">' . esc_html( $ext ) . '</span>';
		$ul  .= '<li class="bdn-li">' . $th . '<div class="bdn-li__b"><a href="' . esc_url( get_edit_post_link( $a->ID ) ) . '">' . esc_html( $file ) . '</a><small>' . esc_html( ( $par ? 'समाचार: ' . mb_substr( $par, 0, 38 ) . '… · ' : '' ) . bdn_ago( get_post_time( 'U', true, $a ) ) ) . '</small></div><span class="bdn-ext">' . esc_html( $ext ) . '</span></li>';
	}
	$body .= bdn_card( '📤 भर्खरका अपलोड', $ul ? '<ul class="bdn-list">' . $ul . '</ul>' : '<p class="bdn-empty">अहिलेसम्म अपलोड छैन।</p>', array( 'सबै', admin_url( 'upload.php' ) ) );
	$body .= bdn_card( '🗂️ फाइलको साइज — प्रकार अनुसार', '<div data-bdn-types><span class="bdn-chip">हिसाब हुँदै…</span></div>', array( 'मिडिया', admin_url( 'upload.php' ) ) );
	echo bdn_sec( 'activity', '⚡', 'गतिविधि र मिडिया', 'हालका काम, अपलोड, फाइलको साइज', $body ); // phpcs:ignore

	/* जम्मा */
	$tot  = array(
		array( '📰', $d['total'], 'प्रकाशित समाचार', admin_url( 'edit.php?post_status=publish' ), 'red', '' ),
		array( '📝', $d['draft'], 'मस्यौदा', admin_url( 'edit.php?post_status=draft' ), 'gray', '' ),
		array( '🗑️', $d['trash'], 'ट्र्यासमा', admin_url( 'edit.php?post_status=trash' ), 'red', $d['trash'] ? 'अस्वीकृत' : '' ),
		array( '📄', $d['pages'], 'पेज', admin_url( 'edit.php?post_type=page' ), 'violet', '' ),
		array( '🗂️', $d['cats'], 'श्रेणी', admin_url( 'edit-tags.php?taxonomy=category' ), 'teal', '' ),
		array( '🏷️', $d['tags'], 'ट्याग', admin_url( 'edit-tags.php?taxonomy=post_tag' ), 'cyan', '' ),
		array( '💬', $d['comments'], 'प्रतिक्रिया', admin_url( 'edit-comments.php' ), 'amber', '' ),
		array( '👥', $d['users'], 'प्रयोगकर्ता', admin_url( 'users.php' ), 'blue', '' ),
	);
	$body = '<div class="bdn-totals">';
	foreach ( $tot as $t ) { $body .= '<a class="bdn-total" href="' . esc_url( $t[3] ) . '"><span class="bdn-total__i bdn-c-' . esc_attr( $t[4] ) . '">' . $t[0] . '</span><div><b>' . bdn_n( $t[1] ) . '</b><span>' . esc_html( $t[2] ) . '</span>' . ( $t[5] ? '<em>' . esc_html( $t[5] ) . '</em>' : '' ) . '</div></a>'; }
	$body .= '</div>';
	if ( current_user_can( 'manage_options' ) ) {
		$body .= '<a class="bdn-setup" href="' . esc_url( admin_url( bdn_tool_on( 'control' ) ? 'admin.php?page=bdn-control' : 'admin.php?page=nova' ) ) . '"><span>⚙️</span><div><b>साइट सेटअप र डिजाइन</b><small>Control Center: गति, तयारी, डिजाइन, तयारी पेज</small></div><i>→</i></a>';
	}
	echo bdn_sec( 'totals', '🧮', 'साइटमा जम्मा', 'Site totals', $body ); // phpcs:ignore
	echo '</div>';
}

/* ड्यासबोर्डको JS र वाटरमार्क */
add_action( 'admin_enqueue_scripts', function () {
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
	if ( 0 !== strpos( $pg, 'bdn' ) && 0 !== strpos( $pg, 'nova' ) ) { return; }
	wp_enqueue_script( 'bdn-dash', NOVA_URI . '/assets/js/dashboard.js', array(), nova_asset_ver( 'assets/js/dashboard.js' ), true );
	wp_localize_script( 'bdn-dash', 'BDN', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'bdn_dash' ), 'en' => get_user_meta( get_current_user_id(), 'bdn_dash_en', true ) ? 1 : 0 ) );
	if ( nova_opt( 'dash_watermark' ) ) {
		$u   = wp_get_current_user();
		$txt = $u->user_login . ' · ' . wp_parse_url( home_url(), PHP_URL_HOST ) . ' · ' . wp_date( 'Y-m-d H:i' );
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" width="420" height="220"><text x="20" y="120" transform="rotate(-18 210 110)" font-family="sans-serif" font-size="13" fill="rgba(100,116,139,0.10)">' . esc_html( $txt ) . '</text></svg>';
		wp_add_inline_style( 'nova-admin', '.bdn-dash,.bdn-tool{background-image:url("data:image/svg+xml;base64,' . base64_encode( $svg ) . '")}' );
	}
} );
