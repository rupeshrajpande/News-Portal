<?php
/**
 * सुविधाहरू: विनिमय दर, सुन-चाँदी, राशिफल, मतदान, फारम (सम्पर्क, समाचार पठाउने, न्यूजलेटर), टिम, मिति रूपान्तरण, shortcode
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ======================================================================
 * सन्देश र सदस्य (निजी पोस्ट प्रकार)
 * ==================================================================== */

add_action( 'init', function () {
	$caps = array( 'create_posts' => 'do_not_allow' );
	register_post_type( 'nova_inbox', array(
		'labels'          => array( 'name' => 'सन्देशहरू', 'singular_name' => 'सन्देश', 'menu_name' => 'सन्देशहरू', 'all_items' => 'सन्देशहरू', 'edit_item' => 'सन्देश हेर्नुहोस्', 'not_found' => 'अहिलेसम्म कुनै सन्देश आएको छैन।' ),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => 'bdn',
		'supports'        => array( 'title', 'editor' ),
		'capability_type' => 'post',
		'capabilities'    => $caps,
		'map_meta_cap'    => true,
	) );
	register_post_type( 'nova_sub', array(
		'labels'          => array( 'name' => 'न्यूजलेटर सदस्य', 'singular_name' => 'सदस्य', 'menu_name' => 'न्यूजलेटर सदस्य', 'all_items' => 'न्यूजलेटर सदस्य', 'not_found' => 'अहिलेसम्म कोही सदस्य छैन।' ),
		'public'          => false,
		'show_ui'         => true,
		'show_in_menu'    => 'bdn',
		'supports'        => array( 'title' ),
		'capability_type' => 'post',
		'capabilities'    => $caps,
		'map_meta_cap'    => true,
	) );
} );

/** फारम टोकन (बट रोक्न) */
function nova_form_token() {
	$t = time();
	return $t . '.' . substr( hash_hmac( 'sha256', (string) $t, wp_salt( 'nonce' ) ), 0, 20 );
}

function nova_form_token_ok( $tok ) {
	$p = explode( '.', (string) $tok );
	if ( 2 !== count( $p ) ) { return false; }
	$t = (int) $p[0];
	if ( ! hash_equals( substr( hash_hmac( 'sha256', (string) $t, wp_salt( 'nonce' ) ), 0, 20 ), $p[1] ) ) { return false; }
	$age = time() - $t;
	return $age >= 3 && $age < DAY_IN_SECONDS;
}

/** सम्पर्क/समाचार/विज्ञापन फारम प्रक्रिया */
function nova_handle_form( $d ) {
	$type = isset( $d['type'] ) && in_array( $d['type'], array( 'contact', 'tip', 'ad' ), true ) ? $d['type'] : 'contact';
	if ( ! empty( $d['website'] ) || ! nova_form_token_ok( $d['tok'] ?? '' ) ) { return new WP_Error( 'nova_bot', 'फारम फेरि भर्नुहोस्।' ); }
	if ( ! nova_rate_ok( 'form', 5, HOUR_IN_SECONDS ) ) { return new WP_Error( 'nova_rate', 'धेरै पटक पठाइयो। केही बेरपछि प्रयास गर्नुहोस्।' ); }
	$name  = sanitize_text_field( $d['name'] ?? '' );
	$email = sanitize_email( $d['email'] ?? '' );
	$phone = sanitize_text_field( $d['phone'] ?? '' );
	$subj  = sanitize_text_field( $d['subject'] ?? '' );
	$loc   = sanitize_text_field( $d['location'] ?? '' );
	$msg   = sanitize_textarea_field( $d['message'] ?? '' );
	if ( mb_strlen( $msg ) < 10 ) { return new WP_Error( 'nova_msg', 'सन्देश अलि लामो लेख्नुहोस्।' ); }
	if ( 'tip' !== $type && ( ! $name || ! is_email( $email ) ) ) { return new WP_Error( 'nova_req', 'नाम र सही इमेल चाहिन्छ।' ); }
	if ( $email && ! is_email( $email ) ) { return new WP_Error( 'nova_email', 'इमेल ठेगाना मिलेन।' ); }
	$labels = array( 'contact' => 'सम्पर्क', 'tip' => 'समाचार सूचना', 'ad' => 'विज्ञापन सोधपुछ' );
	$title  = '[' . $labels[ $type ] . '] ' . ( $subj ? $subj : mb_substr( $msg, 0, 60 ) );
	$body   = "नाम: {$name}\nइमेल: {$email}\nफोन: {$phone}\n" . ( $loc ? "स्थान: {$loc}\n" : '' ) . "\n{$msg}";
	$id     = wp_insert_post( array( 'post_type' => 'nova_inbox', 'post_status' => 'private', 'post_title' => $title, 'post_content' => $body ) );
	if ( $id && ! is_wp_error( $id ) ) { update_post_meta( $id, 'nova_type', $type ); }
	$to = nova_opt( 'footer_email' ) ? nova_opt( 'footer_email' ) : get_option( 'admin_email' );
	$hd = $email && is_email( $email ) ? array( 'Reply-To: ' . $name . ' <' . $email . '>' ) : array();
	wp_mail( $to, $title . ' — ' . get_bloginfo( 'name' ), $body, $hd );
	return 'tip' === $type ? 'धन्यवाद! तपाईंको सूचना सम्पादकसम्म पुग्यो। स्रोत गोप्य राखिन्छ।' : 'धन्यवाद! सन्देश प्राप्त भयो। हामी छिट्टै सम्पर्क गर्नेछौँ।';
}

/** न्यूजलेटर सदस्यता */
function nova_handle_subscribe( $d ) {
	if ( ! empty( $d['website'] ) ) { return new WP_Error( 'nova_bot', 'फेरि प्रयास गर्नुहोस्।' ); }
	if ( ! nova_rate_ok( 'sub', 6, HOUR_IN_SECONDS ) ) { return new WP_Error( 'nova_rate', 'केही बेरपछि प्रयास गर्नुहोस्।' ); }
	$email = sanitize_email( $d['email'] ?? '' );
	if ( ! is_email( $email ) ) { return new WP_Error( 'nova_email', 'सही इमेल ठेगाना लेख्नुहोस्।' ); }
	$exists = get_posts( array( 'post_type' => 'nova_sub', 'post_status' => 'any', 'title' => $email, 'posts_per_page' => 1, 'fields' => 'ids' ) );
	if ( ! $exists ) {
		wp_insert_post( array( 'post_type' => 'nova_sub', 'post_status' => 'private', 'post_title' => $email ) );
	}
	return 'सदस्यता सफल भयो! भोलि बिहानदेखि इमेल आउनेछ।';
}

/* फारम (JavaScript बिना पनि चल्ने) */
add_action( 'admin_post_nopriv_nova_form', 'nova_form_post' );
add_action( 'admin_post_nova_form', 'nova_form_post' );
function nova_form_post() {
	$d   = wp_unslash( $_POST ); // phpcs:ignore -- माथिका फङ्सनमा sanitize हुन्छ
	$res = ( isset( $d['form'] ) && 'subscribe' === $d['form'] ) ? nova_handle_subscribe( $d ) : nova_handle_form( $d );
	$to  = wp_get_referer() ? wp_get_referer() : home_url( '/' );
	wp_safe_redirect( add_query_arg( 'nova_sent', is_wp_error( $res ) ? 'err' : 'ok', $to ) . '#nv-form' );
	exit;
}

/** सदस्य CSV निर्यात */
add_action( 'admin_post_nova_sub_export', function () {
	if ( ! current_user_can( 'edit_others_posts' ) ) { wp_die( 'अनुमति छैन।' ); }
	check_admin_referer( 'nova_sub_export' );
	nocache_headers();
	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=subscribers-' . gmdate( 'Y-m-d' ) . '.csv' );
	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'email', 'date' ) );
	foreach ( get_posts( array( 'post_type' => 'nova_sub', 'post_status' => 'any', 'posts_per_page' => -1 ) ) as $p ) {
		fputcsv( $out, array( $p->post_title, $p->post_date ) );
	}
	fclose( $out ); // phpcs:ignore
	exit;
} );

function nova_newsletter_form( $class = '' ) {
	return '<form class="nv-nl ' . esc_attr( $class ) . '" data-form="subscribe" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="nova_form"><input type="hidden" name="form" value="subscribe"><input class="nv-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true"><label class="screen-reader-text">इमेल</label><input type="email" name="email" required placeholder="तपाईंको इमेल" autocomplete="email"><button type="submit" class="nv-btn">सदस्य बन्नुहोस्</button><p class="nv-form__msg" data-form-msg role="status"></p></form>';
}

function nova_form_html( $type = 'contact' ) {
	$type  = in_array( $type, array( 'contact', 'tip', 'ad' ), true ) ? $type : 'contact';
	$sent  = isset( $_GET['nova_sent'] ) ? sanitize_key( $_GET['nova_sent'] ) : ''; // phpcs:ignore
	$h     = '<form id="nv-form" class="nv-form nv-form--' . esc_attr( $type ) . '" data-form="contact" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" novalidate>';
	$h    .= '<input type="hidden" name="action" value="nova_form"><input type="hidden" name="type" value="' . esc_attr( $type ) . '"><input type="hidden" name="tok" value="' . esc_attr( nova_form_token() ) . '"><input class="nv-hp" type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">';
	$req   = 'tip' === $type ? '' : ' required';
	$h    .= '<div class="nv-form__row"><label>नाम' . ( $req ? ' *' : ' (ऐच्छिक)' ) . '<input type="text" name="name" autocomplete="name"' . $req . '></label><label>इमेल' . ( $req ? ' *' : ' (ऐच्छिक)' ) . '<input type="email" name="email" autocomplete="email"' . $req . '></label></div>';
	$h    .= '<div class="nv-form__row"><label>फोन<input type="tel" name="phone" autocomplete="tel"></label>';
	$h    .= 'tip' === $type ? '<label>घटनास्थल / जिल्ला<input type="text" name="location"></label>' : '<label>विषय<input type="text" name="subject"' . ( 'ad' === $type ? ' value="विज्ञापन दरबारे"' : '' ) . '></label>';
	$h    .= '</div><label>' . ( 'tip' === $type ? 'के भयो? (मिति, ठाउँ, स्रोत)' : 'सन्देश' ) . ' *<textarea name="message" rows="6" required></textarea></label>';
	if ( 'tip' === $type ) { $h .= '<p class="nv-muted">' . nova_icon( 'check', 14 ) . 'तपाईंको नाम र सम्पर्क गोप्य राखिन्छ। फोटो/भिडियो भए इमेलमा पठाउनुहोस्।</p>'; }
	$h    .= '<button type="submit" class="nv-btn">' . nova_icon( 'send', 16 ) . 'पठाउनुहोस्</button>';
	$h    .= '<p class="nv-form__msg' . ( $sent ? ' is-' . esc_attr( $sent ) : '' ) . '" data-form-msg role="status">' . ( 'ok' === $sent ? 'धन्यवाद! सन्देश प्राप्त भयो।' : ( 'err' === $sent ? 'पठाउन सकिएन। फेरि प्रयास गर्नुहोस्।' : '' ) ) . '</p></form>';
	return $h;
}

/* ======================================================================
 * विनिमय दर (नेपाल राष्ट्र बैंक)
 * ==================================================================== */

function nova_forex_rates( $fetch = true ) {
	$c = get_transient( 'nova_fx' );
	if ( is_array( $c ) ) { return $c; }
	$last = get_option( 'nova_fx_last', array() );
	if ( ! $fetch ) { return is_array( $last ) ? $last : array(); }
	$url = add_query_arg( array( 'page' => 1, 'per_page' => 5, 'from' => wp_date( 'Y-m-d', time() - 6 * DAY_IN_SECONDS ), 'to' => wp_date( 'Y-m-d' ) ), 'https://www.nrb.org.np/api/forex/v1/rates' );
	$res = wp_remote_get( $url, array( 'timeout' => 8 ) );
	$out = array();
	if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
		$j    = json_decode( wp_remote_retrieve_body( $res ), true );
		$days = isset( $j['data']['payload'] ) && is_array( $j['data']['payload'] ) ? $j['data']['payload'] : array();
		usort( $days, function ( $a, $b ) { return strcmp( (string) $b['date'], (string) $a['date'] ); } );
		if ( $days && ! empty( $days[0]['rates'] ) ) {
			$out = array( 'date' => $days[0]['date'], 'rates' => array() );
			foreach ( $days[0]['rates'] as $r ) {
				$out['rates'][] = array( 'iso' => $r['currency']['iso3'], 'name' => $r['currency']['name'], 'unit' => (int) $r['currency']['unit'], 'buy' => (float) $r['buy'], 'sell' => (float) $r['sell'] );
			}
		}
	}
	if ( $out ) {
		set_transient( 'nova_fx', $out, 3 * HOUR_IN_SECONDS );
		update_option( 'nova_fx_last', $out, false );
		return $out;
	}
	set_transient( 'nova_fx', is_array( $last ) ? $last : array(), 30 * MINUTE_IN_SECONDS );
	return is_array( $last ) ? $last : array();
}

add_action( 'init', function () {
	if ( nova_opt( 'forex' ) && ! wp_next_scheduled( 'nova_fx_refresh' ) ) { wp_schedule_event( time() + 60, 'twicedaily', 'nova_fx_refresh' ); }
} );
add_action( 'nova_fx_refresh', function () {
	delete_transient( 'nova_fx' );
	nova_forex_rates( true );
} );

function nova_forex_table( $limit = 0, $mini = false ) {
	$fx = nova_forex_rates( true );
	if ( empty( $fx['rates'] ) ) { return '<p class="nv-muted">विनिमय दर अहिले उपलब्ध छैन।</p>'; }
	$want = array_filter( array_map( 'trim', explode( ',', strtoupper( (string) nova_opt( 'forex_list' ) ) ) ) );
	$rows = $fx['rates'];
	if ( $want ) {
		$rows = array_values( array_filter( $rows, function ( $r ) use ( $want ) { return in_array( $r['iso'], $want, true ); } ) );
		usort( $rows, function ( $a, $b ) use ( $want ) { return array_search( $a['iso'], $want, true ) - array_search( $b['iso'], $want, true ); } );
	}
	if ( $limit ) { $rows = array_slice( $rows, 0, $limit ); }
	$h = '<div class="nv-fx' . ( $mini ? ' nv-fx--mini' : '' ) . '"><table><thead><tr><th>मुद्रा</th>' . ( $mini ? '' : '<th>एकाइ</th>' ) . '<th>खरिद</th><th>बिक्री</th></tr></thead><tbody>';
	foreach ( $rows as $r ) {
		$h .= '<tr><td><b class="nv-fx__iso">' . esc_html( $r['iso'] ) . '</b>' . ( $mini ? '' : ' <small>' . esc_html( $r['name'] ) . '</small>' ) . '</td>' . ( $mini ? '' : '<td>' . esc_html( nova_digits( $r['unit'] ) ) . '</td>' ) . '<td>' . esc_html( nova_digits( number_format( $r['buy'], 2 ) ) ) . '</td><td>' . esc_html( nova_digits( number_format( $r['sell'], 2 ) ) ) . '</td></tr>';
	}
	$h .= '</tbody></table><p class="nv-fx__src">स्रोत: नेपाल राष्ट्र बैंक · ' . esc_html( nova_bs_string( strtotime( $fx['date'] . ' 12:00' ) ) ) . '</p></div>';
	return $h;
}

/* ======================================================================
 * सुन-चाँदी
 * ==================================================================== */

function nova_gold_html() {
	$rows = array( 'gold_fine' => 'छापावाल सुन', 'gold_tejabi' => 'तेजाबी सुन', 'silver' => 'चाँदी' );
	$h    = '<div class="nv-gold"><div class="nv-dcard__h">' . nova_icon( 'star', 18 ) . '<h3>सुन-चाँदी</h3><span>' . esc_html( nova_opt( 'gold_unit' ) ) . '</span></div><ul>';
	foreach ( $rows as $k => $l ) {
		if ( nova_opt( $k ) ) { $h .= '<li class="nv-gold--' . esc_attr( $k ) . '"><span>' . esc_html( $l ) . '</span><b>रु. ' . esc_html( nova_digits( nova_opt( $k ) ) ) . '</b></li>'; }
	}
	$h .= '</ul>';
	if ( nova_opt( 'gold_date' ) ) { $h .= '<p class="nv-fx__src">' . esc_html( nova_opt( 'gold_date' ) ) . '</p>'; }
	return $h . '</div>';
}

/* ======================================================================
 * राशिफल
 * ==================================================================== */

function nova_rashi_signs() {
	return array(
		'mesh'      => array( 'मेष', '♈', 'चु, चे, चो, ला, लि, लु, ले, लो, अ' ),
		'brish'     => array( 'वृष', '♉', 'इ, उ, ए, ओ, वा, वि, वु, वे, वो' ),
		'mithun'    => array( 'मिथुन', '♊', 'का, कि, कु, घ, ङ, छ, के, को, हा' ),
		'karkat'    => array( 'कर्कट', '♋', 'हि, हु, हे, हो, डा, डि, डु, डे, डो' ),
		'simha'     => array( 'सिंह', '♌', 'मा, मि, मु, मे, मो, टा, टि, टु, टे' ),
		'kanya'     => array( 'कन्या', '♍', 'टो, पा, पि, पु, ष, ण, ठ, पे, पो' ),
		'tula'      => array( 'तुला', '♎', 'रा, रि, रु, रे, रो, ता, ति, तु, ते' ),
		'brishchik' => array( 'वृश्चिक', '♏', 'तो, ना, नि, नु, ने, नो, या, यि, यु' ),
		'dhanu'     => array( 'धनु', '♐', 'ये, यो, भा, भि, भु, धा, फा, ढा, भे' ),
		'makar'     => array( 'मकर', '♑', 'भो, जा, जि, जु, जे, जो, खा, खि, खु, खे, खो, गा, गि' ),
		'kumbha'    => array( 'कुम्भ', '♒', 'गु, गे, गो, सा, सि, सु, से, सो, दा' ),
		'meen'      => array( 'मीन', '♓', 'दि, दु, थ, झ, ञ, दे, दो, चा, चि' ),
	);
}

function nova_rashifal_periods() {
	return array( 'day' => 'दैनिक', 'week' => 'साप्ताहिक', 'month' => 'मासिक', 'year' => 'वार्षिक' );
}

function nova_rashifal_data( $period = 'day' ) {
	if ( 'day' === $period ) {
		$d = get_option( 'nova_rashifal', array() );
	} else {
		$all = get_option( 'bdn_rashifal_periods', array() );
		$d   = is_array( $all ) && isset( $all[ $period ] ) ? $all[ $period ] : array();
	}
	return wp_parse_args( is_array( $d ) ? $d : array(), array( 'date' => '', 'signs' => array() ) );
}

function nova_rashifal_grid( $period = 'day' ) {
	$d = nova_rashifal_data( $period );
	if ( ! array_filter( (array) $d['signs'] ) ) { return ''; }
	$h = '<div class="nv-rashi">';
	if ( $d['date'] ) { $h .= '<p class="nv-rashi__date">' . nova_icon( 'calendar', 15 ) . esc_html( $d['date'] ) . '</p>'; }
	$h .= '<div class="nv-rashi__grid">';
	foreach ( nova_rashi_signs() as $k => $s ) {
		$txt = isset( $d['signs'][ $k ] ) ? $d['signs'][ $k ] : '';
		if ( ! $txt ) { continue; }
		$h .= '<article class="nv-rashi__c"' . ( 'day' === $period ? ' id="rashi-' . esc_attr( $k ) . '"' : '' ) . '><span class="nv-rashi__sym">' . $s[1] . "\u{FE0E}" . '</span><div><h3>' . esc_html( $s[0] ) . '</h3><small>' . esc_html( $s[2] ) . '</small></div><p>' . esc_html( $txt ) . '</p></article>';
	}
	return $h . '</div></div>';
}

function nova_rashifal_mini() {
	$url = nova_page_with( 'nova_rashifal' );
	$h   = '<div class="nv-dcard__h">' . nova_icon( 'star', 18 ) . '<h3>आजको राशिफल</h3></div><div class="nv-rmini">';
	foreach ( nova_rashi_signs() as $k => $s ) {
		$h .= '<a href="' . esc_url( ( $url ? $url : home_url( '/' ) ) . '#rashi-' . $k ) . '"><span>' . $s[1] . "\u{FE0E}" . '</span>' . esc_html( $s[0] ) . '</a>';
	}
	return $h . '</div>';
}

/* ======================================================================
 * मतदान
 * ==================================================================== */

function nova_poll() {
	$opts = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\n/', (string) nova_opt( 'poll_opts' ) ) ) ) );
	$hash = substr( md5( nova_opt( 'poll_q' ) . '|' . implode( '|', $opts ) ), 0, 10 );
	$v    = get_option( 'nova_poll_votes', array() );
	if ( ! is_array( $v ) || ( $v['hash'] ?? '' ) !== $hash ) { $v = array( 'hash' => $hash, 'v' => array_fill( 0, count( $opts ), 0 ) ); }
	return array( 'q' => nova_opt( 'poll_q' ), 'opts' => $opts, 'hash' => $hash, 'votes' => array_map( 'intval', $v['v'] ) );
}

function nova_poll_html() {
	if ( function_exists( 'bdn_poll_html' ) && bdn_tool_on( 'polls' ) ) {
		$b = bdn_poll_html( 0, 'dcard' );
		if ( $b ) { return $b; }
	}
	$p = nova_poll();
	if ( ! $p['q'] || count( $p['opts'] ) < 2 ) { return ''; }
	$total = array_sum( $p['votes'] );
	$h     = '<div class="nv-poll" data-poll="' . esc_attr( $p['hash'] ) . '"><div class="nv-dcard__h">' . nova_icon( 'chart', 18 ) . '<h3>जनमत</h3><span data-poll-total>' . esc_html( nova_digits( $total ) ) . ' मत</span></div><p class="nv-poll__q">' . esc_html( $p['q'] ) . '</p><div class="nv-poll__opts">';
	foreach ( $p['opts'] as $i => $o ) {
		$n   = $p['votes'][ $i ] ?? 0;
		$pct = $total ? round( $n * 100 / $total ) : 0;
		$h  .= '<button type="button" class="nv-poll__o" data-poll-i="' . (int) $i . '" style="--p:' . (int) $pct . '%"><span>' . esc_html( $o ) . '</span><b data-pct>' . esc_html( nova_digits( $pct ) ) . '%</b></button>';
	}
	return $h . '</div></div>';
}

/* ======================================================================
 * Shortcodes
 * ==================================================================== */

add_shortcode( 'nova_contact', function ( $a ) {
	$a = shortcode_atts( array( 'type' => 'contact' ), $a );
	return nova_form_html( $a['type'] );
} );
add_shortcode( 'nova_tip', function () { return nova_form_html( 'tip' ); } );
add_shortcode( 'nova_newsletter', function () { return nova_newsletter_form( 'nv-nl--page' ); } );
add_shortcode( 'nova_forex', function ( $a ) {
	$a = shortcode_atts( array( 'limit' => 0 ), $a );
	return nova_forex_table( absint( $a['limit'] ) );
} );
add_shortcode( 'nova_gold', function () { return '<div class="nv-dcard">' . nova_gold_html() . '</div>'; } );
add_shortcode( 'nova_rashifal', function ( $a ) {
	$a = shortcode_atts( array( 'period' => '' ), $a );
	$p = nova_rashifal_periods();
	if ( $a['period'] && isset( $p[ $a['period'] ] ) ) {
		$g = nova_rashifal_grid( $a['period'] );
		return $g ? $g : '<p class="nv-muted">राशिफल चाँडै आउँदैछ।</p>';
	}
	$tabs = array();
	foreach ( $p as $k => $l ) {
		$g = nova_rashifal_grid( $k );
		if ( $g ) { $tabs[ $k ] = array( $l, $g ); }
	}
	if ( ! $tabs ) { return '<p class="nv-muted">आजको राशिफल चाँडै आउँदैछ।</p>'; }
	if ( 1 === count( $tabs ) ) { return current( $tabs )[1]; }
	$h = '<div class="nv-ptabs" data-nv-tabs><div class="nv-ptabs__bar" role="tablist">';
	$i = 0;
	foreach ( $tabs as $k => $t ) { $h .= '<button type="button" role="tab" class="nv-ptabs__b' . ( 0 === $i++ ? ' is-on' : '' ) . '" data-tab="' . esc_attr( $k ) . '">' . esc_html( $t[0] ) . '</button>'; }
	$h .= '</div>';
	$i  = 0;
	foreach ( $tabs as $k => $t ) { $h .= '<div class="nv-ptabs__p" data-pane="' . esc_attr( $k ) . '"' . ( 0 === $i++ ? '' : ' hidden' ) . '>' . $t[1] . '</div>'; }
	return $h . '</div>';
} );
add_shortcode( 'nova_poll', function () { return '<div class="nv-dcard">' . nova_poll_html() . '</div>'; } );
add_shortcode( 'nova_saved', function () {
	return '<div class="nv-saved" data-saved-list><p class="nv-muted">' . nova_icon( 'bookmark', 16 ) . 'लोड हुँदै…</p></div>';
} );

add_shortcode( 'nova_team', function ( $a ) {
	if ( function_exists( 'bdn_team_html' ) && bdn_tool_on( 'team' ) ) {
		$t = bdn_team_html( shortcode_atts( array( 'group' => '' ), $a ) );
		if ( $t ) { return $t; }
	}
	$lines = array_filter( array_map( 'trim', preg_split( '/\r\n|\n/', (string) nova_opt( 'team_members' ) ) ) );
	if ( ! $lines ) { return '<p class="nv-muted">BDN Theme → फुटर र संस्था → हाम्रो टिममा सदस्य थप्नुहोस्।</p>'; }
	$h = '<div class="nv-team">';
	foreach ( $lines as $l ) {
		$p    = array_map( 'trim', explode( '|', $l ) );
		$name = $p[0] ?? '';
		if ( ! $name ) { continue; }
		$img = $p[2] ?? '';
		$h  .= '<article class="nv-team__c">' . ( $img ? '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( $name ) . '" loading="lazy">' : nova_avatar_initials( $name, 96 ) ) . '<h3>' . esc_html( $name ) . '</h3><span>' . esc_html( $p[1] ?? '' ) . '</span>' . ( ! empty( $p[3] ) ? '<p>' . esc_html( $p[3] ) . '</p>' : '' ) . '</article>';
	}
	return $h . '</div>';
} );

add_shortcode( 'nova_date_converter', function () {
	$now   = time();
	$bs    = nova_ad_to_bs( (int) wp_date( 'Y', $now ), (int) wp_date( 'n', $now ), (int) wp_date( 'j', $now ) );
	$years = array_keys( nova_bs_table() );
	$opt   = function ( $from, $to, $sel, $labels = null ) {
		$o = '';
		for ( $i = $from; $i <= $to; $i++ ) {
			$o .= '<option value="' . $i . '"' . selected( $sel, $i, false ) . '>' . esc_html( $labels ? $labels[ $i ] : nova_digits_force( $i ) ) . '</option>';
		}
		return $o;
	};
	$h  = '<div class="nv-conv" data-conv><div class="nv-conv__today"><span>आज</span><b>' . esc_html( nova_bs_string( $now, true ) ) . '</b><small>' . esc_html( wp_date( 'l, F j, Y', $now ) ) . '</small></div><div class="nv-conv__grid">';
	$h .= '<form class="nv-conv__box" data-conv-form="bs"><h3>वि.सं. → ई.सं.</h3><div class="nv-conv__row"><select name="y" aria-label="वर्ष">' . $opt( min( $years ), max( $years ), $bs ? $bs[0] : 2083 ) . '</select><select name="m" aria-label="महिना">' . $opt( 1, 12, $bs ? $bs[1] : 1, nova_bs_months() ) . '</select><select name="d" aria-label="गते">' . $opt( 1, 32, $bs ? $bs[2] : 1 ) . '</select></div><button class="nv-btn" type="submit">बदल्नुहोस्</button><output data-conv-out></output></form>';
	$h .= '<form class="nv-conv__box" data-conv-form="ad"><h3>ई.सं. → वि.सं.</h3><div class="nv-conv__row"><input type="date" name="date" value="' . esc_attr( wp_date( 'Y-m-d', $now ) ) . '" min="2003-04-14" max="2034-04-13" aria-label="मिति"></div><button class="nv-btn" type="submit">बदल्नुहोस्</button><output data-conv-out></output></form>';
	return $h . '</div></div>';
} );

add_shortcode( 'nova_ai_chat', function () {
	if ( ! nova_opt( 'ai_assistant' ) ) { return '<p class="nv-muted">AI सहायक अहिले बन्द छ।</p>'; }
	$sugs = array( 'आजका मुख्य समाचार के के छन्?', 'अर्थतन्त्रमा के भइरहेको छ?', 'खेलकुदका ताजा अपडेट दिनुहोस्', 'प्रविधिमा नयाँ के छ?' );
	$h    = '<div class="nv-chat" data-chat><div class="nv-chat__hero"><span class="nv-ai-orb nv-ai-orb--xl">' . nova_icon( 'spark', 30 ) . '</span><h2>' . esc_html( get_bloginfo( 'name' ) ) . ' AI सहायक</h2><p>' . ( nova_ai_ready() ? 'हाम्रा प्रकाशित समाचारका आधारमा जवाफ, स्रोत लिंकसहित।' : 'तपाईंको प्रश्नसँग मिल्ने हाम्रा समाचार खोजेर देखाउँछ।' ) . '</p></div>';
	$h   .= '<div class="nv-chat__log" data-chat-log aria-live="polite"></div><div class="nv-chat__sugs">';
	foreach ( $sugs as $s ) { $h .= '<button type="button" data-chat-q>' . esc_html( $s ) . '</button>'; }
	$h   .= '</div><form class="nv-chat__form" data-chat-form><textarea name="q" rows="1" maxlength="400" placeholder="जस्तै: बजेटमा शिक्षालाई कति छुट्याइयो?" aria-label="प्रश्न" required></textarea><button type="submit" aria-label="पठाउनुहोस्">' . nova_icon( 'send', 20 ) . '</button></form>' . ( nova_ai_ready() ? '<p class="nv-chat__note">' . esc_html( nova_opt( 'ai_note' ) ) . '</p>' : '' ) . '</div>';
	return $h;
} );
