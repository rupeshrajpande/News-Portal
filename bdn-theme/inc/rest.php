<?php
/**
 * REST API: /wp-json/nova/v1/…
 * पेज क्यास भए पनि चल्ने गरी पढाइ गणना, प्रतिक्रिया, AI, मिति, मतदान र फारम
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'rest_api_init', function () {
	$ns   = 'nova/v1';
	$open = '__return_true';

	register_rest_route( $ns, '/view/(?P<id>\d+)', array(
		'methods' => 'POST', 'permission_callback' => $open,
		'callback' => function ( WP_REST_Request $r ) {
			$id = (int) $r['id'];
			if ( ! nova_opt( 'views_count' ) || 'publish' !== get_post_status( $id ) || 'post' !== get_post_type( $id ) ) { return array( 'ok' => false ); }
			$k   = 'nv_v_' . $id . '_' . nova_ip_hash();
			$n   = nova_views( $id );
			$min = (int) nova_opt( 'views_dedupe', 30 );
			$staff = is_user_logged_in() && current_user_can( 'edit_posts' ) && ! nova_opt( 'views_staff' );
			if ( ! $staff && ( ! $min || ! get_transient( $k ) ) && nova_rate_ok( 'view', 120, HOUR_IN_SECONDS ) ) {
				if ( $min ) { set_transient( $k, 1, $min * MINUTE_IN_SECONDS ); }
				$n++;
				update_post_meta( $id, 'nova_views', $n );
			}
			return array( 'ok' => true, 'views' => $n, 'label' => nova_digits( number_format( $n ) ) );
		},
	) );

	register_rest_route( $ns, '/react', array(
		'methods' => 'POST', 'permission_callback' => $open,
		'callback' => function ( WP_REST_Request $r ) {
			$id   = (int) $r->get_param( 'id' );
			$type = sanitize_key( (string) $r->get_param( 'r' ) );
			if ( 'publish' !== get_post_status( $id ) || ! isset( nova_reaction_types()[ $type ] ) ) { return new WP_Error( 'nova_bad', 'गलत अनुरोध', array( 'status' => 400 ) ); }
			$k = 'nv_r_' . $id . '_' . nova_ip_hash();
			$c = get_post_meta( $id, 'nova_reacts', true );
			$c = is_array( $c ) ? $c : array();
			if ( ! get_transient( $k ) && nova_rate_ok( 'react', 40, HOUR_IN_SECONDS ) ) {
				$c[ $type ] = ( $c[ $type ] ?? 0 ) + 1;
				update_post_meta( $id, 'nova_reacts', $c );
				set_transient( $k, $type, DAY_IN_SECONDS );
			}
			$out = array();
			foreach ( array_keys( nova_reaction_types() ) as $t ) { $out[ $t ] = (int) ( $c[ $t ] ?? 0 ); }
			return array( 'counts' => $out, 'total' => array_sum( $out ), 'digits' => (bool) nova_opt( 'nepali_digits' ) );
		},
	) );

	register_rest_route( $ns, '/brief', array(
		'methods' => 'GET', 'permission_callback' => $open,
		'callback' => function () {
			if ( ! nova_opt( 'ai_brief' ) ) { return new WP_Error( 'nova_off', 'बन्द छ', array( 'status' => 404 ) ); }
			$fresh = ! get_transient( 'nova_brief_v1' );
			if ( $fresh && ! nova_rate_ok( 'brief', 30, HOUR_IN_SECONDS ) ) { return new WP_Error( 'nova_rate', 'केही बेरपछि', array( 'status' => 429 ) ); }
			$d = nova_brief_data();
			return array( 'html' => nova_brief_html( $d ), 'items' => $d['items'], 'ai' => $d['ai'] );
		},
	) );

	register_rest_route( $ns, '/summary/(?P<id>\d+)', array(
		'methods' => 'GET', 'permission_callback' => $open,
		'callback' => function ( WP_REST_Request $r ) {
			$id = (int) $r['id'];
			if ( ! nova_opt( 'ai_summary' ) || 'publish' !== get_post_status( $id ) || ! nova_ai_ready() ) { return new WP_Error( 'nova_off', 'उपलब्ध छैन', array( 'status' => 404 ) ); }
			if ( ! get_post_meta( $id, 'nova_ai_summary', true ) && ! nova_rate_ok( 'sum', 20, HOUR_IN_SECONDS ) ) { return new WP_Error( 'nova_rate', 'केही बेरपछि', array( 'status' => 429 ) ); }
			$lines = nova_ai_summarize( $id );
			if ( is_wp_error( $lines ) ) { return new WP_Error( 'nova_ai', $lines->get_error_message(), array( 'status' => 503 ) ); }
			return array( 'points' => $lines, 'note' => nova_opt( 'ai_note' ) );
		},
	) );

	register_rest_route( $ns, '/ask', array(
		'methods' => 'POST', 'permission_callback' => $open,
		'callback' => function ( WP_REST_Request $r ) {
			$q = trim( sanitize_textarea_field( (string) $r->get_param( 'q' ) ) );
			if ( mb_strlen( $q ) < 2 || mb_strlen( $q ) > 400 ) { return new WP_Error( 'nova_q', 'प्रश्न मिलेन।', array( 'status' => 400 ) ); }
			if ( ! nova_rate_ok( 'ask', max( 1, (int) nova_opt( 'ai_rate_ip' ) ), HOUR_IN_SECONDS ) ) {
				return new WP_Error( 'nova_rate', 'तपाईंले धेरै प्रश्न सोध्नुभयो। केही बेरपछि फेरि सोध्नुहोस्।', array( 'status' => 429 ) );
			}
			$hist = $r->get_param( 'history' );
			$hist = is_array( $hist ) ? $hist : array();
			$id   = (int) $r->get_param( 'id' );
			if ( $id ) {
				if ( ! nova_opt( 'ai_chat' ) || 'publish' !== get_post_status( $id ) || 'post' !== get_post_type( $id ) ) { return new WP_Error( 'nova_off', 'उपलब्ध छैन', array( 'status' => 404 ) ); }
				$res = nova_ai_answer_post( get_post( $id ), $q, $hist );
			} else {
				if ( ! nova_opt( 'ai_assistant' ) ) { return new WP_Error( 'nova_off', 'उपलब्ध छैन', array( 'status' => 404 ) ); }
				$res = nova_ai_answer_site( $q, $hist );
			}
			if ( is_wp_error( $res ) ) { return new WP_Error( 'nova_ai', 'AI ले अहिले जवाफ दिन सकेन। केही बेरपछि प्रयास गर्नुहोस्।', array( 'status' => 503 ) ); }
			$res['note'] = ! empty( $res['ai'] ) ? nova_opt( 'ai_note' ) : '';
			return $res;
		},
	) );

	register_rest_route( $ns, '/aisearch', array(
		'methods' => 'GET', 'permission_callback' => $open,
		'callback' => function ( WP_REST_Request $r ) {
			$q = trim( sanitize_text_field( (string) $r->get_param( 'q' ) ) );
			if ( ! nova_opt( 'ai_search' ) || ! nova_ai_ready() || mb_strlen( $q ) < 2 || mb_strlen( $q ) > 200 ) { return new WP_Error( 'nova_off', 'उपलब्ध छैन', array( 'status' => 404 ) ); }
			$key = 'nova_aisr_' . md5( mb_strtolower( $q ) );
			$c   = get_transient( $key );
			if ( $c ) { return $c; }
			if ( ! nova_rate_ok( 'aisr', max( 1, (int) nova_opt( 'ai_rate_ip' ) ), HOUR_IN_SECONDS ) ) { return new WP_Error( 'nova_rate', 'केही बेरपछि', array( 'status' => 429 ) ); }
			$res = nova_ai_answer_site( $q );
			if ( is_wp_error( $res ) ) { return new WP_Error( 'nova_ai', $res->get_error_message(), array( 'status' => 503 ) ); }
			$res['note'] = nova_opt( 'ai_note' );
			set_transient( $key, $res, 6 * HOUR_IN_SECONDS );
			return $res;
		},
	) );

	register_rest_route( $ns, '/translate/(?P<id>\d+)', array(
		'methods' => 'GET', 'permission_callback' => $open,
		'callback' => function ( WP_REST_Request $r ) {
			$p = get_post( (int) $r['id'] );
			if ( ! $p || 'publish' !== $p->post_status || 'post' !== $p->post_type || ! nova_opt( 'ai_translate' ) || ! nova_ai_ready() ) { return new WP_Error( 'nova_off', 'उपलब्ध छैन', array( 'status' => 404 ) ); }
			$c = get_post_meta( $p->ID, 'nova_tr_en', true );
			if ( ! ( is_array( $c ) && isset( $c['hash'] ) && md5( $p->post_modified_gmt . $p->post_title ) === $c['hash'] ) && ! nova_rate_ok( 'tr', 10, HOUR_IN_SECONDS ) ) {
				return new WP_Error( 'nova_rate', 'केही बेरपछि', array( 'status' => 429 ) );
			}
			$d = nova_ai_translate_post( $p );
			if ( is_wp_error( $d ) ) { return new WP_Error( 'nova_ai', 'अनुवाद अहिले सकिएन।', array( 'status' => 503 ) ); }
			return array( 'title' => $d['title'], 'paras' => $d['paras'], 'note' => 'Machine translation by AI — refer to the original Nepali for accuracy.' );
		},
	) );

	register_rest_route( $ns, '/date', array(
		'methods' => 'GET', 'permission_callback' => $open,
		'callback' => function ( WP_REST_Request $r ) {
			$bs = (string) $r->get_param( 'bs' );
			$ad = (string) $r->get_param( 'ad' );
			$m  = nova_bs_months();
			$wd = nova_ne_weekdays();
			if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $bs, $x ) ) {
				$a = nova_bs_to_ad( (int) $x[1], (int) $x[2], (int) $x[3] );
				if ( ! $a ) { return new WP_Error( 'nova_date', 'यो मिति तालिकामा छैन वा गलत छ।', array( 'status' => 400 ) ); }
				$ts = gmmktime( 12, 0, 0, $a[1], $a[2], $a[0] );
				return array( 'ad' => sprintf( '%04d-%02d-%02d', $a[0], $a[1], $a[2] ), 'text' => gmdate( 'l, F j, Y', $ts ), 'ne' => $wd[ (int) gmdate( 'w', $ts ) ] . ', ' . nova_digits_force( $a[2] ) . ' ' . nova_ad_months_ne()[ $a[1] ] . ' ' . nova_digits_force( $a[0] ) );
			}
			if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $ad, $x ) ) {
				$b = nova_ad_to_bs( (int) $x[1], (int) $x[2], (int) $x[3] );
				if ( ! $b ) { return new WP_Error( 'nova_date', 'यो मिति तालिकाबाहिर छ।', array( 'status' => 400 ) ); }
				$ts = gmmktime( 12, 0, 0, (int) $x[2], (int) $x[3], (int) $x[1] );
				return array( 'bs' => sprintf( '%04d-%02d-%02d', $b[0], $b[1], $b[2] ), 'text' => $wd[ (int) gmdate( 'w', $ts ) ] . ', ' . nova_digits_force( $b[2] ) . ' ' . $m[ $b[1] ] . ' ' . nova_digits_force( $b[0] ) );
			}
			return new WP_Error( 'nova_date', 'मिति चाहिन्छ।', array( 'status' => 400 ) );
		},
	) );

	register_rest_route( $ns, '/poll', array(
		'methods' => 'POST', 'permission_callback' => $open,
		'callback' => function ( WP_REST_Request $r ) {
			if ( ! nova_opt( 'poll_on' ) ) { return new WP_Error( 'nova_off', 'मतदान बन्द छ', array( 'status' => 404 ) ); }
			$p = nova_poll();
			$i = (int) $r->get_param( 'i' );
			if ( ! isset( $p['opts'][ $i ] ) ) { return new WP_Error( 'nova_bad', 'गलत विकल्प', array( 'status' => 400 ) ); }
			$k = 'nv_poll_' . $p['hash'] . '_' . nova_ip_hash();
			if ( ! get_transient( $k ) ) {
				$p['votes'][ $i ] = ( $p['votes'][ $i ] ?? 0 ) + 1;
				update_option( 'nova_poll_votes', array( 'hash' => $p['hash'], 'v' => $p['votes'] ), false );
				set_transient( $k, 1, WEEK_IN_SECONDS );
			}
			$total = array_sum( $p['votes'] );
			$pct   = array();
			foreach ( $p['votes'] as $n ) { $pct[] = $total ? (int) round( $n * 100 / $total ) : 0; }
			return array( 'pct' => $pct, 'total' => $total, 'label' => nova_digits( $total ) . ' मत' );
		},
	) );

	register_rest_route( $ns, '/subscribe', array(
		'methods' => 'POST', 'permission_callback' => $open,
		'callback' => function ( WP_REST_Request $r ) {
			$res = nova_handle_subscribe( $r->get_params() );
			return is_wp_error( $res ) ? new WP_Error( 'nova_form', $res->get_error_message(), array( 'status' => 400 ) ) : array( 'msg' => $res );
		},
	) );

	register_rest_route( $ns, '/contact', array(
		'methods' => 'POST', 'permission_callback' => $open,
		'callback' => function ( WP_REST_Request $r ) {
			$res = nova_handle_form( $r->get_params() );
			return is_wp_error( $res ) ? new WP_Error( 'nova_form', $res->get_error_message(), array( 'status' => 400 ) ) : array( 'msg' => $res );
		},
	) );
} );
