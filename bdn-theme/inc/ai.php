<?php
/**
 * AI मोड्युल — OpenAI, Anthropic Claude, Google Gemini र OpenAI-जस्तै सेवा
 * कुञ्जी सर्भरमै रहन्छ; ब्राउजरमा कहिल्यै पठाइँदैन।
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- सेटिङ ---------- */

function nova_ai_key() {
	if ( defined( 'NOVA_AI_KEY' ) && NOVA_AI_KEY ) { return (string) NOVA_AI_KEY; }
	return trim( (string) nova_opt( 'ai_key' ) );
}

function nova_ai_provider() {
	$p = nova_opt( 'ai_provider' );
	return in_array( $p, array( 'openai', 'anthropic', 'gemini', 'compatible' ), true ) ? $p : 'openai';
}

function nova_ai_model() {
	$m = trim( (string) nova_opt( 'ai_model' ) );
	if ( $m ) { return $m; }
	$def = array( 'openai' => 'gpt-4.1-mini', 'anthropic' => 'claude-haiku-5-5', 'gemini' => 'gemini-2.5-flash', 'compatible' => 'gpt-4o-mini' );
	return $def[ nova_ai_provider() ];
}

/** AI प्रयोग गर्न तयार छ? */
function nova_ai_ready() {
	if ( 'compatible' === nova_ai_provider() ) {
		return (bool) trim( (string) nova_opt( 'ai_base' ) );
	}
	return '' !== nova_ai_key();
}

/* ---------- दैनिक सीमा ---------- */

function nova_ai_usage() {
	$u = get_option( 'nova_ai_usage', array() );
	$u = is_array( $u ) ? $u : array();
	$u = wp_parse_args( $u, array( 'date' => '', 'n' => 0, 'total' => 0, 'errors' => 0, 'last_error' => '' ) );
	if ( wp_date( 'Y-m-d' ) !== $u['date'] ) { $u['date'] = wp_date( 'Y-m-d' ); $u['n'] = 0; }
	return $u;
}

function nova_ai_can_spend() {
	$u = nova_ai_usage();
	return $u['n'] < (int) nova_opt( 'ai_daily_cap' );
}

function nova_ai_bump( $error = '' ) {
	$u = nova_ai_usage();
	if ( $error ) {
		$u['errors']++;
		$u['last_error'] = wp_date( 'Y-m-d H:i' ) . ' — ' . mb_substr( $error, 0, 200 );
	} else {
		$u['n']++;
		$u['total']++;
	}
	update_option( 'nova_ai_usage', $u, false );
}

/* ---------- मुख्य कल ---------- */

/**
 * AI लाई सोध्ने
 * @param string       $system निर्देशन
 * @param string|array $msgs   प्रयोगकर्ताको सन्देश वा array( array( 'role'=>'user|assistant', 'content'=>'' ) )
 * @param array        $o      max, temp, timeout
 * @return string|WP_Error
 */
function nova_ai( $system, $msgs, $o = array() ) {
	if ( ! nova_ai_ready() ) { return new WP_Error( 'nova_ai_off', 'AI सेवा जोडिएको छैन।' ); }
	if ( ! nova_ai_can_spend() ) { return new WP_Error( 'nova_ai_cap', 'आजको AI सीमा सकियो।' ); }
	$o    = wp_parse_args( $o, array( 'max' => (int) nova_opt( 'ai_max' ), 'temp' => (float) nova_opt( 'ai_temp' ), 'timeout' => 60 ) );
	$msgs = is_array( $msgs ) ? $msgs : array( array( 'role' => 'user', 'content' => (string) $msgs ) );
	$key  = nova_ai_key();
	$prov = nova_ai_provider();
	$mod  = nova_ai_model();
	$temp = max( 0, min( 1, (float) $o['temp'] ) );

	if ( 'anthropic' === $prov ) {
		$url  = 'https://api.anthropic.com/v1/messages';
		$head = array( 'x-api-key' => $key, 'anthropic-version' => '2023-06-01', 'content-type' => 'application/json' );
		$body = array( 'model' => $mod, 'max_tokens' => (int) $o['max'], 'system' => $system, 'messages' => $msgs, 'temperature' => $temp );
	} elseif ( 'gemini' === $prov ) {
		$url      = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode( $mod ) . ':generateContent';
		$head     = array( 'x-goog-api-key' => $key, 'content-type' => 'application/json' );
		$contents = array();
		foreach ( $msgs as $m ) {
			$contents[] = array( 'role' => 'assistant' === $m['role'] ? 'model' : 'user', 'parts' => array( array( 'text' => $m['content'] ) ) );
		}
		$body = array(
			'systemInstruction' => array( 'parts' => array( array( 'text' => $system ) ) ),
			'contents'          => $contents,
			'generationConfig'  => array( 'temperature' => $temp, 'maxOutputTokens' => max( 2048, (int) $o['max'] * 3 ) ),
		);
	} else {
		$base = 'compatible' === $prov ? untrailingslashit( (string) nova_opt( 'ai_base' ) ) : 'https://api.openai.com/v1';
		$url  = $base . '/chat/completions';
		$head = array( 'content-type' => 'application/json' );
		if ( $key ) { $head['authorization'] = 'Bearer ' . $key; }
		$body = array( 'model' => $mod, 'messages' => array_merge( array( array( 'role' => 'system', 'content' => $system ) ), $msgs ) );
		if ( 'openai' === $prov ) {
			$body['max_completion_tokens'] = (int) $o['max'];
			if ( ! preg_match( '/^(o\d|gpt-5)/', $mod ) ) { $body['temperature'] = $temp; }
		} else {
			$body['max_tokens']  = (int) $o['max'];
			$body['temperature'] = $temp;
		}
	}

	$res = wp_remote_post( $url, array( 'headers' => $head, 'body' => wp_json_encode( $body ), 'timeout' => (int) $o['timeout'], 'data_format' => 'body' ) );
	if ( is_wp_error( $res ) ) {
		nova_ai_bump( $res->get_error_message() );
		return $res;
	}
	$code = (int) wp_remote_retrieve_response_code( $res );
	$json = json_decode( wp_remote_retrieve_body( $res ), true );
	if ( $code < 200 || $code >= 300 ) {
		$msg = 'AI सेवाबाट त्रुटि (' . $code . ')';
		if ( isset( $json['error']['message'] ) ) { $msg .= ': ' . $json['error']['message']; }
		elseif ( isset( $json['error'] ) && is_string( $json['error'] ) ) { $msg .= ': ' . $json['error']; }
		nova_ai_bump( $msg );
		return new WP_Error( 'nova_ai_http', $msg );
	}
	$text = '';
	if ( 'anthropic' === $prov ) {
		foreach ( (array) ( $json['content'] ?? array() ) as $c ) {
			if ( isset( $c['type'], $c['text'] ) && 'text' === $c['type'] ) { $text .= $c['text']; }
		}
	} elseif ( 'gemini' === $prov ) {
		foreach ( (array) ( $json['candidates'][0]['content']['parts'] ?? array() ) as $part ) {
			if ( isset( $part['text'] ) && empty( $part['thought'] ) ) { $text .= $part['text']; }
		}
	} else {
		$text = (string) ( $json['choices'][0]['message']['content'] ?? '' );
	}
	$text = trim( preg_replace( '#<think>.*?</think>#s', '', $text ) );
	if ( '' === $text ) {
		nova_ai_bump( 'खाली जवाफ' );
		return new WP_Error( 'nova_ai_empty', 'AI ले खाली जवाफ दियो।' );
	}
	nova_ai_bump();
	return $text;
}

/** AI जवाफबाट बुँदाहरू निकाल्ने */
function nova_ai_lines( $text, $max = 6 ) {
	$out = array();
	foreach ( preg_split( '/\r\n|\n/', (string) $text ) as $l ) {
		$l = trim( preg_replace( '/^\s*(?:[-•*·]|\d+[\.\)]|[०-९]+[\.\)])\s*/u', '', $l ) );
		$l = trim( $l, " \t*_#" );
		if ( mb_strlen( $l ) > 3 ) { $out[] = $l; }
	}
	return array_slice( $out, 0, $max );
}

function nova_ai_site_line() {
	return 'साइट: ' . get_bloginfo( 'name' ) . '। आजको मिति: ' . nova_bs_string( time(), true ) . ' (' . wp_date( 'Y-m-d' ) . ')।';
}

/* ---------- सारांश ---------- */

function nova_ai_summarize( $post_id, $force = false ) {
	$post = get_post( $post_id );
	if ( ! $post || 'post' !== $post->post_type ) { return new WP_Error( 'nova_no_post', 'समाचार भेटिएन।' ); }
	$have = (string) get_post_meta( $post_id, 'nova_ai_summary', true );
	if ( $have && ! $force ) { return nova_ai_lines( $have, 5 ); }
	$text = mb_substr( nova_plain( $post ), 0, 12000 );
	if ( mb_strlen( $text ) < 200 ) { return new WP_Error( 'nova_short', 'समाचार धेरै छोटो छ।' ); }
	$sys = 'तपाईं अनुभवी नेपाली समाचार सम्पादक हुनुहुन्छ। दिइएको समाचारबाट ३ देखि ५ वटा छोटा, तथ्यपरक मुख्य बुँदा शुद्ध नेपाली भाषामा लेख्नुहोस्। हरेक बुँदा एउटै वाक्य र २५ शब्दभन्दा कम। समाचारमा नभएको तथ्य, राय वा अनुमान नथप्नुहोस्। केवल बुँदाहरू लेख्नुहोस्, हरेक नयाँ लाइनमा "- " बाट सुरु गरेर।';
	$res = nova_ai( $sys, "शीर्षक: " . get_the_title( $post ) . "\n\nसमाचार:\n" . $text, array( 'max' => 600, 'temp' => 0.3 ) );
	if ( is_wp_error( $res ) ) { return $res; }
	$lines = nova_ai_lines( $res, 5 );
	if ( count( $lines ) < 2 ) { return new WP_Error( 'nova_parse', 'सारांश बुझ्न सकिएन।' ); }
	update_post_meta( $post_id, 'nova_ai_summary', implode( "\n", $lines ) );
	update_post_meta( $post_id, 'nova_ai_summary_auto', 1 );
	update_post_meta( $post_id, 'nova_ai_hash', md5( $post->post_content ) );
	return $lines;
}

/* प्रकाशित हुँदा आफैँ सारांश (पृष्ठभूमिमा) */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'publish' !== $new || 'post' !== $post->post_type || ! nova_opt( 'ai_summary_auto' ) || ! nova_ai_ready() ) { return; }
	$auto = get_post_meta( $post->ID, 'nova_ai_summary_auto', true );
	$have = get_post_meta( $post->ID, 'nova_ai_summary', true );
	if ( $have && $auto && get_post_meta( $post->ID, 'nova_ai_hash', true ) !== md5( $post->post_content ) ) {
		delete_post_meta( $post->ID, 'nova_ai_summary' );
		$have = '';
	}
	if ( ! $have && ! wp_next_scheduled( 'nova_ai_summary_event', array( $post->ID ) ) ) {
		wp_schedule_single_event( time() + 10, 'nova_ai_summary_event', array( $post->ID ) );
	}
}, 10, 3 );

add_action( 'nova_ai_summary_event', function ( $id ) {
	nova_ai_summarize( (int) $id );
} );

/* ---------- अंश खोज (retrieval) ---------- */

function nova_ai_tokens( $q ) {
	$stop = array_flip( explode( ' ', 'के कस्तो कसरी किन कहाँ कहिले कुन को कति हो छ छन् थियो र मा ले लाई बाट को का की यो त्यो बारे बारेमा भन्नुहोस् बताउनुहोस् what how why when where who is are the a an of in on for to about' ) );
	$out  = array();
	foreach ( preg_split( '/[\s,।?!\.\'"“”‘’()\-–:;]+/u', mb_strtolower( $q ), -1, PREG_SPLIT_NO_EMPTY ) as $w ) {
		if ( mb_strlen( $w ) < 2 || isset( $stop[ $w ] ) ) { continue; }
		$out[ $w ] = mb_strlen( $w );
	}
	arsort( $out );
	return array_slice( array_keys( $out ), 0, 5 );
}

/** प्रश्नसँग मिल्ने समाचार */
function nova_ai_retrieve( $q, $n = 6 ) {
	$score = array();
	$base  = array( 'post_type' => 'post', 'post_status' => 'publish', 'posts_per_page' => 10, 'fields' => 'ids', 'no_found_rows' => true, 'ignore_sticky_posts' => true );
	foreach ( get_posts( array_merge( $base, array( 's' => $q ) ) ) as $id ) { $score[ $id ] = ( $score[ $id ] ?? 0 ) + 4; }
	foreach ( nova_ai_tokens( $q ) as $t ) {
		foreach ( get_posts( array_merge( $base, array( 's' => $t ) ) ) as $id ) {
			$score[ $id ] = ( $score[ $id ] ?? 0 ) + 1 + ( false !== mb_stripos( get_the_title( $id ), $t ) ? 2 : 0 );
		}
	}
	foreach ( $score as $id => $s ) {
		$age          = ( time() - get_post_time( 'U', true, $id ) ) / DAY_IN_SECONDS;
		$score[ $id ] = $s + max( 0, 2 - $age / 7 );
	}
	arsort( $score );
	$ids = array_slice( array_keys( $score ), 0, $n );
	if ( ! $ids ) { $ids = get_posts( array_merge( $base, array( 'posts_per_page' => $n ) ) ); }
	return array_map( 'get_post', $ids );
}

function nova_ai_context( $posts, $chars = 900 ) {
	$ctx = '';
	foreach ( array_values( $posts ) as $i => $p ) {
		$ctx .= '[' . ( $i + 1 ) . '] शीर्षक: ' . get_the_title( $p ) . "\nमिति: " . nova_bs_string( get_post_time( 'U', true, $p ) ) . "\nअंश: " . mb_substr( nova_plain( $p ), 0, $chars ) . "\n\n";
	}
	return $ctx;
}

function nova_ai_sources( $posts ) {
	$out = array();
	foreach ( array_values( $posts ) as $i => $p ) {
		$out[] = array( 'n' => $i + 1, 'title' => get_the_title( $p ), 'url' => get_permalink( $p ), 'date' => nova_when( $p ) );
	}
	return $out;
}

/** साइटभरका समाचारबाट जवाफ */
function nova_ai_answer_site( $q, $history = array() ) {
	$posts = nova_ai_retrieve( $q, 6 );
	if ( ! nova_ai_ready() ) {
		$lines = array();
		foreach ( array_slice( $posts, 0, 4 ) as $i => $p ) {
			$first   = nova_extractive( nova_plain( $p ), 1 );
			$lines[] = '[' . ( $i + 1 ) . '] ' . get_the_title( $p ) . ( $first ? ' — ' . mb_substr( $first[0], 0, 160 ) : '' );
		}
		return array( 'answer' => "तपाईंको प्रश्नसँग मिल्ने समाचार:\n" . implode( "\n", $lines ), 'sources' => nova_ai_sources( array_slice( $posts, 0, 4 ) ), 'ai' => false );
	}
	$sys = 'तपाईं ' . get_bloginfo( 'name' ) . ' को AI समाचार सहायक हुनुहुन्छ। ' . nova_ai_site_line() . ' तल दिइएका समाचार अंशका आधारमा मात्र जवाफ दिनुहोस्। प्रश्न नेपालीमा भए नेपालीमा, अंग्रेजीमा भए अंग्रेजीमा जवाफ दिनुहोस्। जवाफ छोटो र स्पष्ट (बढीमा १२० शब्द) होस्। प्रयोग गरेको स्रोत वाक्यको अन्त्यमा [1], [2] जस्तै अंग्रेजी अंकमा राख्नुहोस्। अंशमा जवाफ नभए "हाम्रा समाचारमा यसबारे जानकारी भेटिएन" भन्नुहोस्। आफ्नो राय, अनुमान वा राजनीतिक पक्ष नलिनुहोस्।';
	$msgs = array();
	foreach ( array_slice( (array) $history, -4 ) as $h ) {
		if ( isset( $h['role'], $h['content'] ) && in_array( $h['role'], array( 'user', 'assistant' ), true ) ) {
			$msgs[] = array( 'role' => $h['role'], 'content' => mb_substr( sanitize_textarea_field( $h['content'] ), 0, 600 ) );
		}
	}
	$msgs[] = array( 'role' => 'user', 'content' => "समाचार अंशहरू:\n" . nova_ai_context( $posts ) . "\nप्रश्न: " . $q );
	$res    = nova_ai( $sys, $msgs, array( 'max' => 700 ) );
	if ( is_wp_error( $res ) ) { return $res; }
	return array( 'answer' => $res, 'sources' => nova_ai_sources( $posts ), 'ai' => true );
}

/** एउटै समाचारबाट जवाफ */
function nova_ai_answer_post( $post, $q, $history = array() ) {
	$text = nova_plain( $post );
	if ( ! nova_ai_ready() ) {
		$tok   = nova_ai_tokens( $q );
		$best  = array();
		foreach ( nova_sentences( $text ) as $s ) {
			$sc = 0;
			foreach ( $tok as $t ) { if ( false !== mb_stripos( $s, $t ) ) { $sc++; } }
			if ( $sc ) { $best[ $s ] = $sc; }
		}
		arsort( $best );
		$pick = array_slice( array_keys( $best ), 0, 2 );
		if ( ! $pick ) { $pick = array_slice( nova_extractive( $text, 2 ), 0, 2 ); }
		return array( 'answer' => "समाचारमा यस्तो उल्लेख छ:\n" . implode( "\n", $pick ), 'ai' => false );
	}
	$sys  = 'तपाईं समाचार पढ्न सघाउने AI सहायक हुनुहुन्छ। ' . nova_ai_site_line() . ' तल दिइएको एउटा समाचारका आधारमा मात्र प्रश्नको जवाफ दिनुहोस्। जवाफ प्रश्नकै भाषामा, बढीमा ९० शब्दमा। समाचारमा नभएको कुरा सोधिए "यो समाचारमा त्यसबारे उल्लेख छैन" भन्नुहोस् र अनुमान नगर्नुहोस्। राय नदिनुहोस्।';
	$msgs = array( array( 'role' => 'user', 'content' => 'शीर्षक: ' . get_the_title( $post ) . "\n\nसमाचार:\n" . mb_substr( $text, 0, 12000 ) ), array( 'role' => 'assistant', 'content' => 'समाचार पढेँ। प्रश्न सोध्नुहोस्।' ) );
	foreach ( array_slice( (array) $history, -4 ) as $h ) {
		if ( isset( $h['role'], $h['content'] ) && in_array( $h['role'], array( 'user', 'assistant' ), true ) ) {
			$msgs[] = array( 'role' => $h['role'], 'content' => mb_substr( sanitize_textarea_field( $h['content'] ), 0, 600 ) );
		}
	}
	$msgs[] = array( 'role' => 'user', 'content' => $q );
	$res    = nova_ai( $sys, $msgs, array( 'max' => 500 ) );
	if ( is_wp_error( $res ) ) { return $res; }
	return array( 'answer' => $res, 'ai' => true );
}

/* ---------- AI ब्रिफिङ ---------- */

function nova_brief_data( $force = false ) {
	$c = get_transient( 'nova_brief_v1' );
	if ( $c && ! $force ) { return $c; }
	$posts = get_posts( array( 'posts_per_page' => 8, 'no_found_rows' => true, 'ignore_sticky_posts' => true, 'meta_key' => 'nova_views', 'orderby' => 'meta_value_num', 'date_query' => array( array( 'after' => '2 days ago' ) ) ) );
	if ( count( $posts ) < 5 ) {
		$posts = array_merge( $posts, get_posts( array( 'posts_per_page' => 8 - count( $posts ), 'no_found_rows' => true, 'ignore_sticky_posts' => true, 'post__not_in' => wp_list_pluck( $posts, 'ID' ) ) ) );
	}
	if ( ! $posts ) { return array( 'items' => array(), 'time' => time(), 'ai' => false ); }
	$items = array();
	$ai    = false;
	if ( nova_ai_ready() ) {
		$sys = 'तपाईं नेपाली समाचार सम्पादक हुनुहुन्छ। ' . nova_ai_site_line() . ' दिइएका समाचारबाट आजको ब्रिफिङका लागि ठ्याक्कै ५ वटा बुँदा लेख्नुहोस्। हरेक बुँदा एक वाक्य (२२ शब्दभित्र), तथ्यपरक, राय बिना, र अन्त्यमा स्रोत [1] जस्तै अंग्रेजी अंकमा। हरेक बुँदा नयाँ लाइनमा "- " बाट सुरु।';
		$res = nova_ai( $sys, nova_ai_context( $posts, 500 ), array( 'max' => 700, 'temp' => 0.3 ) );
		if ( ! is_wp_error( $res ) ) {
			foreach ( nova_ai_lines( $res, 5 ) as $l ) {
				$n = 0;
				if ( preg_match( '/\[(\d+)\]/', $l, $m ) ) { $n = (int) $m[1]; }
				$p       = ( $n >= 1 && isset( $posts[ $n - 1 ] ) ) ? $posts[ $n - 1 ] : null;
				$items[] = array( 'text' => trim( preg_replace( '/\s*\[\d+\](\s*,?\s*\[\d+\])*/', '', $l ) ), 'url' => $p ? get_permalink( $p ) : '', 'title' => $p ? get_the_title( $p ) : '' );
			}
			$ai = count( $items ) >= 3;
		}
	}
	if ( ! $ai ) {
		$items = array();
		foreach ( array_slice( $posts, 0, 5 ) as $p ) {
			$s       = nova_extractive( nova_plain( $p ), 1 );
			$items[] = array( 'text' => $s ? mb_substr( $s[0], 0, 170 ) : get_the_title( $p ), 'url' => get_permalink( $p ), 'title' => get_the_title( $p ) );
		}
	}
	$data = array( 'items' => $items, 'time' => time(), 'ai' => $ai );
	set_transient( 'nova_brief_v1', $data, ( $ai ? 3 : 1 ) * HOUR_IN_SECONDS );
	return $data;
}

/* नयाँ समाचार प्रकाशित भएको एक घण्टापछि ब्रिफिङ नयाँ बनाउन दिने */
add_action( 'publish_post', function () {
	$c = get_transient( 'nova_brief_v1' );
	if ( $c && isset( $c['time'] ) && time() - $c['time'] > HOUR_IN_SECONDS ) { delete_transient( 'nova_brief_v1' ); }
} );

function nova_brief_skeleton( $title = '' ) {
	return '<div class="nv-brief__h"><span class="nv-ai-orb">' . nova_icon( 'spark', 18 ) . '</span><div><h2>' . esc_html( $title ? $title : 'AI ब्रिफिङ' ) . '</h2><p>आजका मुख्य कुरा तयार हुँदै…</p></div></div><div class="nv-brief__sk"><span class="nv-shimmer"></span><span class="nv-shimmer"></span><span class="nv-shimmer nv-shimmer--s"></span></div>';
}

function nova_brief_html( $d, $title = '' ) {
	if ( empty( $d['items'] ) ) { return ''; }
	$h  = '<div class="nv-brief__h"><span class="nv-ai-orb">' . nova_icon( 'spark', 18 ) . '</span><div><h2>' . esc_html( $title ? $title : 'AI ब्रिफिङ' ) . '</h2><p>' . ( $d['ai'] ? 'AI ले छानेका ' : 'आजका ' ) . 'मुख्य ' . esc_html( nova_digits( count( $d['items'] ) ) ) . ' कुरा · ' . esc_html( nova_digits( wp_date( 'H:i', $d['time'] ) ) ) . ' अपडेट</p></div>';
	$h .= '<button type="button" class="nv-brief__listen" data-brief-listen>' . nova_icon( 'headphones', 16 ) . '<span>सुन्नुहोस्</span></button></div><ol class="nv-brief__list">';
	foreach ( $d['items'] as $i => $it ) {
		$h .= '<li><span class="nv-brief__n">' . esc_html( nova_digits_force( $i + 1 ) ) . '</span><p>' . esc_html( $it['text'] ) . ( $it['url'] ? ' <a href="' . esc_url( $it['url'] ) . '" aria-label="' . esc_attr( $it['title'] ) . '">पढ्नुहोस् ' . nova_icon( 'arrow', 13 ) . '</a>' : '' ) . '</p></li>';
	}
	$h .= '</ol>';
	if ( $d['ai'] ) { $h .= '<p class="nv-brief__note">' . esc_html( nova_opt( 'ai_note' ) ) . '</p>'; }
	return $h;
}

/* ---------- अनुवाद ---------- */

function nova_ai_translate_post( $post ) {
	$hash = md5( $post->post_modified_gmt . $post->post_title );
	$c    = get_post_meta( $post->ID, 'nova_tr_en', true );
	if ( is_array( $c ) && isset( $c['hash'] ) && $c['hash'] === $hash ) { return $c; }
	$sys = 'You are a professional news translator. Translate the Nepali news article into clear, natural British-style English news prose. Keep all facts, names, numbers and quotes accurate; do not add anything. Output format: first line "TITLE: <translated title>", then a blank line, then the body as paragraphs separated by blank lines. No markdown.';
	$res = nova_ai( $sys, 'Title: ' . get_the_title( $post ) . "\n\n" . mb_substr( nova_plain( $post ), 0, 14000 ), array( 'max' => 3000, 'temp' => 0.2, 'timeout' => 90 ) );
	if ( is_wp_error( $res ) ) { return $res; }
	$title = '';
	if ( preg_match( '/^\s*TITLE:\s*(.+)$/mi', $res, $m ) ) {
		$title = trim( $m[1] );
		$res   = trim( str_replace( $m[0], '', $res ) );
	}
	$paras = array_values( array_filter( array_map( 'trim', preg_split( "/\n\s*\n|\n/", $res ) ) ) );
	$data  = array( 'hash' => $hash, 'title' => $title, 'paras' => $paras );
	update_post_meta( $post->ID, 'nova_tr_en', $data );
	return $data;
}

/* ---------- सम्पादक सहायक (wp-admin) ---------- */

function nova_ai_tools() {
	return array(
		'headlines' => array( 'शीर्षक सुझाव', 'यस समाचारका लागि ५ वटा आकर्षक तर तथ्यपरक नेपाली शीर्षक सुझाव दिनुहोस्। क्लिकबेट होइन, हरेक बढीमा १४ शब्द। हरेक नयाँ लाइनमा, नम्बर वा उद्धरण चिह्न बिना।' ),
		'summary'   => array( 'सारांश', 'समाचारबाट ३–५ वटा छोटा तथ्यपरक मुख्य बुँदा नेपालीमा लेख्नुहोस्, हरेक नयाँ लाइनमा "- " बाट सुरु गरेर। नभएको कुरा नथप्नुहोस्।' ),
		'seo'       => array( 'SEO', 'यो समाचारका लागि SEO मेटा विवरण (१४०–१६० अक्षर, नेपाली, आकर्षक र तथ्यपरक) र ६ वटा मुख्य शब्द दिनुहोस्। ढाँचा ठ्याक्कै: पहिलो लाइन "DESC: ..." दोस्रो लाइन "KEYWORDS: शब्द१, शब्द२, ..."।' ),
		'tags'      => array( 'ट्याग', 'यस समाचारका लागि ८ वटा उपयुक्त ट्याग (व्यक्ति, ठाउँ, संस्था, विषय) नेपालीमा दिनुहोस्। एउटै लाइनमा अल्पविरामले छुट्याएर, अरू केही नलेख्नुहोस्।' ),
		'social'    => array( 'सामाजिक पोस्ट', 'यो समाचार सेयर गर्न Facebook पोस्ट (२–३ वाक्य, बढीमा १ इमोजी, अन्त्यमा २ ह्यासट्याग) र X पोस्ट (२४० अक्षरभित्र) नेपालीमा लेख्नुहोस्। ढाँचा: "FACEBOOK:" लाइनपछि पोस्ट, त्यसपछि "X:" लाइनपछि पोस्ट।' ),
		'proofread' => array( 'शुद्धाशुद्धि', 'यो नेपाली पाठमा हिज्जे, व्याकरण र टाइपिङ त्रुटि खोज्नुहोस्। हरेक त्रुटि "गलत → सही" ढाँचामा एक लाइनमा लेख्नुहोस् (बढीमा २५)। शैली नबदल्नुहोस्। त्रुटि नभए "त्रुटि भेटिएन" मात्र लेख्नुहोस्।' ),
		'translate' => array( 'अनुवाद', 'दिइएको पाठ अंग्रेजीमा भए समाचार शैलीको शुद्ध नेपालीमा, नेपालीमा भए अंग्रेजीमा अनुवाद गर्नुहोस्। तथ्य, नाम र अंक नबदल्नुहोस्। अनुवाद मात्र लेख्नुहोस्।' ),
		'press'     => array( 'विज्ञप्ति → समाचार', 'दिइएको प्रेस विज्ञप्ति वा कच्चा जानकारीलाई उल्टो पिरामिड शैलीको तथ्यपरक नेपाली समाचारमा बदल्नुहोस्। पहिलो लाइन "शीर्षक: ...", त्यसपछि ४–६ छोटा अनुच्छेद। नदिइएका तथ्य, उद्धरण वा अंक नथप्नुहोस्। प्रचारात्मक शब्द हटाउनुहोस्।' ),
		'rashifal'  => array( 'राशिफल मस्यौदा', 'आजको मितिका लागि मनोरञ्जन प्रयोजनको छोटो सामान्य राशिफल लेख्नुहोस्: मेष, वृष, मिथुन, कर्कट, सिंह, कन्या, तुला, वृश्चिक, धनु, मकर, कुम्भ, मीन। हरेक २ वाक्य, सकारात्मक र सामान्य। ढाँचा: "मेष: ..." हरेक नयाँ लाइनमा।' ),
	);
}

add_action( 'wp_ajax_nova_ai_tool', function () {
	check_ajax_referer( 'nova_ai_tool', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) { wp_send_json_error( array( 'msg' => 'अनुमति छैन।' ), 403 ); }
	if ( ! nova_opt( 'ai_editor' ) ) { wp_send_json_error( array( 'msg' => 'सम्पादक AI बन्द छ।' ) ); }
	$tool  = isset( $_POST['tool'] ) ? sanitize_key( wp_unslash( $_POST['tool'] ) ) : '';
	$tools = nova_ai_tools();
	if ( ! isset( $tools[ $tool ] ) ) { wp_send_json_error( array( 'msg' => 'अज्ञात टुल।' ) ); }
	$title   = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
	$content = isset( $_POST['content'] ) ? wp_strip_all_tags( wp_unslash( $_POST['content'] ) ) : '';
	$text    = isset( $_POST['text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['text'] ) ) : '';
	if ( in_array( $tool, array( 'translate', 'press' ), true ) ) {
		$input = $text ? $text : $content;
	} elseif ( 'rashifal' === $tool ) {
		$per   = array( 'week' => 'यो हप्ताको (साप्ताहिक)', 'month' => 'यो महिनाको (मासिक)', 'year' => 'यो वर्षको (वार्षिक)' );
		$pk    = isset( $_POST['period'] ) ? sanitize_key( wp_unslash( $_POST['period'] ) ) : '';
		$input = 'मिति: ' . nova_bs_string( time(), true ) . ( isset( $per[ $pk ] ) ? "\nकृपया " . $per[ $pk ] . ' राशिफल लेख्नुहोस्; हरेक राशिमा ३ वाक्य।' : '' );
	} else {
		$input = 'शीर्षक: ' . $title . "\n\nसमाचार:\n" . $content;
	}
	$input = mb_substr( trim( $input ), 0, 14000 );
	if ( mb_strlen( $input ) < 20 ) { wp_send_json_error( array( 'msg' => 'पहिले समाचार वा पाठ लेख्नुहोस्।' ) ); }
	$sys = 'तपाईं ' . get_bloginfo( 'name' ) . ' को अनुभवी नेपाली डिजिटल समाचार सम्पादक हुनुहुन्छ। ' . nova_ai_site_line() . ' ' . $tools[ $tool ][1];
	$res = nova_ai( $sys, $input, array( 'max' => in_array( $tool, array( 'press', 'translate', 'rashifal' ), true ) ? 2500 : 800, 'timeout' => 90 ) );
	if ( is_wp_error( $res ) ) { wp_send_json_error( array( 'msg' => $res->get_error_message() ) ); }
	$out = array( 'text' => $res );
	if ( 'headlines' === $tool || 'summary' === $tool ) { $out['items'] = nova_ai_lines( $res, 6 ); }
	if ( 'tags' === $tool ) { $out['items'] = array_slice( array_filter( array_map( 'trim', preg_split( '/[,،\n]+/u', $res ) ) ), 0, 10 ); }
	if ( 'seo' === $tool ) {
		if ( preg_match( '/DESC:\s*(.+)/u', $res, $m ) ) { $out['desc'] = trim( $m[1] ); }
		if ( preg_match( '/KEYWORDS:\s*(.+)/u', $res, $m ) ) { $out['keywords'] = trim( $m[1] ); }
	}
	wp_send_json_success( $out );
} );

/* सेटिङ पेजबाट जडान जाँच */
add_action( 'wp_ajax_nova_ai_test', function () {
	check_ajax_referer( 'nova_admin', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error( array( 'msg' => 'अनुमति छैन।' ), 403 ); }
	$t   = microtime( true );
	$res = nova_ai( 'You are a test endpoint. Reply in Nepali in one short sentence.', 'नमस्ते! जडान ठीक छ भने एक वाक्यमा भन्नुहोस्।', array( 'max' => 60, 'timeout' => 30 ) );
	if ( is_wp_error( $res ) ) { wp_send_json_error( array( 'msg' => $res->get_error_message() ) ); }
	wp_send_json_success( array( 'msg' => $res, 'ms' => round( ( microtime( true ) - $t ) * 1000 ), 'model' => nova_ai_model() ) );
} );
