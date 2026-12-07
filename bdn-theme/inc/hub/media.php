<?php
/**
 * Music Library र Voice Studio
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* =========================================================
 * Music Library — गीत, पोडकास्ट र रेडियो
 * ======================================================= */

add_action( 'init', function () {
	if ( ! bdn_tool_on( 'music' ) ) { return; }
	register_post_type( 'bdn_music', array(
		'labels'       => array( 'name' => 'Music Library', 'singular_name' => 'गीत / अडियो', 'add_new' => 'नयाँ गीत', 'add_new_item' => 'नयाँ गीत वा अडियो', 'edit_item' => 'गीत सम्पादन', 'all_items' => 'सबै गीत', 'menu_name' => 'Music Library' ),
		'public'       => true,
		'show_in_rest' => true,
		'menu_icon'    => 'dashicons-format-audio',
		'menu_position' => 24,
		'supports'     => array( 'title', 'editor', 'thumbnail' ),
		'has_archive'  => false,
		'rewrite'      => array( 'slug' => 'music', 'with_front' => false ),
	) );
	register_taxonomy( 'bdn_genre', 'bdn_music', array(
		'labels'            => array( 'name' => 'विधा', 'singular_name' => 'विधा', 'add_new_item' => 'नयाँ विधा' ),
		'hierarchical'      => true,
		'show_admin_column' => true,
		'show_in_rest'      => true,
		'rewrite'           => array( 'slug' => 'genre' ),
	) );
} );

function bdn_music_fields() {
	return array(
		'audio'  => array( 'url', 'अडियो फाइल वा स्ट्रिम URL', 'MP3/M4A/OGG अपलोड गर्नुहोस् वा रेडियो स्ट्रिमको लिंक राख्नुहोस्।' ),
		'artist' => array( 'text', 'गायक / कलाकार', '' ),
		'album'  => array( 'text', 'एल्बम / कार्यक्रम', '' ),
		'kind'   => array( 'select', 'प्रकार', array( 'song' => 'गीत', 'podcast' => 'पोडकास्ट / कार्यक्रम', 'radio' => 'लाइभ रेडियो' ) ),
		'length' => array( 'text', 'अवधि', 'जस्तै ४:३५ (खाली भए आफैँ पत्ता लाग्छ)' ),
	);
}

add_action( 'add_meta_boxes_bdn_music', function () {
	add_meta_box( 'bdn_music', '🎵 अडियो विवरण', function ( $post ) {
		wp_nonce_field( 'bdn_music_save', 'bdn_music_nonce' );
		wp_enqueue_media();
		echo '<table class="form-table" role="presentation">';
		foreach ( bdn_music_fields() as $k => $f ) {
			$v = get_post_meta( $post->ID, 'bdn_m_' . $k, true );
			echo '<tr><th><label for="bdn_m_' . esc_attr( $k ) . '">' . esc_html( $f[1] ) . '</label></th><td>';
			if ( 'select' === $f[0] ) {
				echo '<select id="bdn_m_' . esc_attr( $k ) . '" name="bdn_m[' . esc_attr( $k ) . ']">';
				foreach ( $f[2] as $ok => $ol ) { echo '<option value="' . esc_attr( $ok ) . '"' . selected( $v, $ok, false ) . '>' . esc_html( $ol ) . '</option>'; }
				echo '</select>';
			} else {
				echo '<input class="large-text" id="bdn_m_' . esc_attr( $k ) . '" name="bdn_m[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '">';
				if ( 'audio' === $k ) { echo ' <button type="button" class="button" data-bdn-audio-pick="#bdn_m_audio">अडियो छान्नुहोस् / अपलोड</button>'; }
				if ( $f[2] ) { echo '<p class="description">' . esc_html( $f[2] ) . '</p>'; }
			}
			echo '</td></tr>';
		}
		echo '</table><p class="description">कभर फोटोका लागि दायाँको "Featured image" प्रयोग गर्नुहोस्।</p>';
	}, 'bdn_music', 'normal', 'high' );
} );

add_action( 'save_post_bdn_music', function ( $id ) {
	if ( ! isset( $_POST['bdn_music_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bdn_music_nonce'] ) ), 'bdn_music_save' ) || ! current_user_can( 'edit_post', $id ) ) { return; }
	$in = isset( $_POST['bdn_m'] ) && is_array( $_POST['bdn_m'] ) ? wp_unslash( $_POST['bdn_m'] ) : array(); // phpcs:ignore
	foreach ( bdn_music_fields() as $k => $f ) {
		$v = $in[ $k ] ?? '';
		$v = 'url' === $f[0] ? esc_url_raw( $v ) : ( 'select' === $f[0] ? ( isset( $f[2][ $v ] ) ? $v : 'song' ) : sanitize_text_field( $v ) );
		update_post_meta( $id, 'bdn_m_' . $k, $v );
	}
} );

add_filter( 'manage_bdn_music_posts_columns', function ( $c ) {
	return array_merge( array_slice( $c, 0, 2 ), array( 'bdn_artist' => 'कलाकार', 'bdn_plays' => 'बजाइएको' ), array_slice( $c, 2 ) );
} );
add_action( 'manage_bdn_music_posts_custom_column', function ( $col, $id ) {
	if ( 'bdn_artist' === $col ) { echo esc_html( get_post_meta( $id, 'bdn_m_artist', true ) ); }
	if ( 'bdn_plays' === $col ) { echo esc_html( nova_digits( number_format( (int) get_post_meta( $id, 'bdn_plays', true ) ) ) ); }
}, 10, 2 );

/** एउटा ट्र्याकको डाटा */
function bdn_music_track( $p ) {
	$p = get_post( $p );
	$c = get_the_post_thumbnail_url( $p, 'nova-sm' );
	return array(
		'id'     => $p->ID,
		'src'    => (string) get_post_meta( $p->ID, 'bdn_m_audio', true ),
		'title'  => get_the_title( $p ),
		'artist' => (string) get_post_meta( $p->ID, 'bdn_m_artist', true ),
		'album'  => (string) get_post_meta( $p->ID, 'bdn_m_album', true ),
		'kind'   => (string) get_post_meta( $p->ID, 'bdn_m_kind', true ),
		'len'    => (string) get_post_meta( $p->ID, 'bdn_m_length', true ),
		'cover'  => $c ? $c : '',
		'url'    => get_permalink( $p ),
	);
}

function bdn_music_html( $args = array() ) {
	$a = wp_parse_args( $args, array( 'genre' => '', 'count' => 30, 'kind' => '', 'layout' => 'list', 'title' => '' ) );
	$q = array( 'post_type' => 'bdn_music', 'post_status' => 'publish', 'posts_per_page' => max( 1, min( 100, (int) $a['count'] ) ), 'no_found_rows' => true );
	if ( $a['genre'] ) { $q['tax_query'] = array( array( 'taxonomy' => 'bdn_genre', 'field' => 'slug', 'terms' => array_map( 'trim', explode( ',', $a['genre'] ) ) ) ); } // phpcs:ignore
	if ( $a['kind'] ) { $q['meta_query'] = array( array( 'key' => 'bdn_m_kind', 'value' => sanitize_key( $a['kind'] ) ) ); } // phpcs:ignore
	$posts = get_posts( $q );
	if ( ! $posts ) { return ''; }
	$tracks = array_values( array_filter( array_map( 'bdn_music_track', $posts ), function ( $t ) { return '' !== $t['src']; } ) );
	if ( ! $tracks ) { return ''; }
	$first = $tracks[0];
	$h     = '<div class="bdn-mu bdn-mu--' . esc_attr( 'grid' === $a['layout'] ? 'grid' : 'list' ) . '" data-music>';
	if ( 'list' === $a['layout'] ) {
		$h .= '<div class="bdn-mu__hero"><div class="bdn-mu__art">' . ( $first['cover'] ? '<img src="' . esc_url( $first['cover'] ) . '" alt="" loading="lazy">' : '<span>♫</span>' ) . '</div><div><small>' . esc_html( $a['title'] ? $a['title'] : 'प्लेलिस्ट' ) . '</small><b>' . esc_html( nova_digits_force( count( $tracks ) ) ) . ' वटा अडियो</b><button type="button" class="bdn-mu__all" data-mu-all>▶ सबै बजाउनुहोस्</button></div></div>';
	}
	$h .= '<ol class="bdn-mu__list">';
	foreach ( $tracks as $i => $t ) {
		$h .= '<li class="bdn-mu__t" data-track="' . esc_attr( wp_json_encode( $t ) ) . '"><button type="button" class="bdn-mu__play" aria-label="बजाउनुहोस्"><span class="bdn-mu__n">' . esc_html( nova_digits_force( $i + 1 ) ) . '</span>' . ( $t['cover'] ? '<img src="' . esc_url( $t['cover'] ) . '" alt="" loading="lazy">' : '<i>♪</i>' ) . '</button><div class="bdn-mu__m"><b>' . esc_html( $t['title'] ) . '</b><small>' . esc_html( trim( $t['artist'] . ( $t['album'] ? ' · ' . $t['album'] : '' ) ) ) . ( 'radio' === $t['kind'] ? ' <em class="bdn-mu__live">LIVE</em>' : '' ) . '</small></div><span class="bdn-mu__len">' . esc_html( nova_digits_force( $t['len'] ) ) . '</span></li>';
	}
	return $h . '</ol></div>';
}

add_shortcode( 'bdn_music', function ( $a ) {
	if ( ! bdn_tool_on( 'music' ) ) { return ''; }
	return bdn_music_html( shortcode_atts( array( 'genre' => '', 'count' => 30, 'kind' => '', 'layout' => 'list', 'title' => '' ), $a ) );
} );

/* एकल गीतको पेजमा प्लेयर र अरू गीत */
add_filter( 'the_content', function ( $c ) {
	if ( ! is_singular( 'bdn_music' ) || ! in_the_loop() || ! bdn_tool_on( 'music' ) ) { return $c; }
	$t = bdn_music_track( get_the_ID() );
	$h = '<div class="bdn-mu bdn-mu--one" data-music><div class="bdn-mu__t bdn-mu__t--big" data-track="' . esc_attr( wp_json_encode( $t ) ) . '"><button type="button" class="bdn-mu__play bdn-mu__play--big" aria-label="बजाउनुहोस्">▶</button><div class="bdn-mu__m"><b>' . esc_html( $t['title'] ) . '</b><small>' . esc_html( $t['artist'] ) . '</small></div></div></div>';
	$more = bdn_music_html( array( 'count' => 10, 'layout' => 'list', 'title' => 'अरू अडियो' ) );
	return $h . $c . ( $more ? '<h2>अरू अडियो</h2>' . $more : '' );
} );

/* बजाइएको गणना */
add_action( 'rest_api_init', function () {
	register_rest_route( 'bdn/v1', '/music/play', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => function ( WP_REST_Request $r ) {
			$id = absint( $r->get_param( 'id' ) );
			if ( ! $id || 'bdn_music' !== get_post_type( $id ) || ! nova_rate_ok( 'mu' . $id, 30, HOUR_IN_SECONDS ) ) { return array( 'ok' => false ); }
			update_post_meta( $id, 'bdn_plays', (int) get_post_meta( $id, 'bdn_plays', true ) + 1 );
			return array( 'ok' => true );
		},
	) );
} );

add_filter( 'nova_section_types', function ( $t ) {
	if ( bdn_tool_on( 'music' ) ) { $t['music'] = array( 'Music Library', 'गीत/पोडकास्ट प्लेलिस्ट र प्लेयर', 'title,count,style' ); }
	return $t;
} );

function nova_sec_music( $s ) {
	$h = bdn_music_html( array( 'count' => max( 4, (int) $s['count'] ), 'layout' => 'grid' ) );
	return $h ? nova_sec_head( $s['title'] ? $s['title'] : 'संगीत र अडियो', nova_page_with( 'bdn_music' ) ) . $h : '';
}

/* =========================================================
 * Voice Studio — समाचारको आवाज (रेकर्ड, अपलोड, AI)
 * ======================================================= */

bdn_fields( 'voice', array(
	'AI आवाज (Text-to-Speech)' => array(
		array( 'voice_base', 'url', 'API ठेगाना', 'OpenAI: https://api.openai.com/v1 — OpenAI-compatible सेवा भए त्यसको /v1 ठेगाना।' ),
		array( 'voice_key', 'secret', 'API कुञ्जी', 'खाली भए AI सहायककै कुञ्जी प्रयोग हुन्छ।' ),
		array( 'voice_model', 'text', 'मोडेल', 'जस्तै gpt-4o-mini-tts वा tts-1' ),
		array( 'voice_name', 'select', 'आवाज', '', array( 'alloy' => 'Alloy', 'ash' => 'Ash', 'coral' => 'Coral', 'echo' => 'Echo', 'fable' => 'Fable', 'nova' => 'Nova', 'onyx' => 'Onyx', 'sage' => 'Sage', 'shimmer' => 'Shimmer' ) ),
		array( 'voice_instr', 'text', 'बोल्ने शैली', 'जस्तै: नेपाली समाचार वाचकजस्तै स्पष्ट र शान्त स्वरमा पढ्नुहोस्।' ),
		array( 'voice_auto', 'toggle', 'प्रकाशित हुँदा आफैँ आवाज बनाउने', 'AI खर्च लाग्छ।' ),
	),
	'पाठकले देख्ने' => array(
		array( 'voice_label', 'text', 'प्लेयरको शीर्षक', 'जस्तै: समाचार सुन्नुहोस्' ),
	),
) );

add_action( 'admin_menu', function () {
	bdn_add_page( 'voice', 'Voice Studio', 'edit_posts', 'bdn-voice', 'bdn_voice_page' );
}, 20 );

function bdn_voice_cfg() {
	$key = trim( (string) nova_opt( 'voice_key' ) );
	if ( '' === $key && function_exists( 'nova_ai_key' ) && in_array( nova_opt( 'ai_provider' ), array( 'openai', 'compatible', '' ), true ) ) { $key = nova_ai_key(); }
	$base = trim( (string) nova_opt( 'voice_base' ) );
	return array(
		'base'  => untrailingslashit( $base ? $base : 'https://api.openai.com/v1' ),
		'key'   => $key,
		'model' => trim( (string) nova_opt( 'voice_model' ) ) ? trim( (string) nova_opt( 'voice_model' ) ) : 'gpt-4o-mini-tts',
		'voice' => nova_opt( 'voice_name' ) ? nova_opt( 'voice_name' ) : 'alloy',
		'instr' => trim( (string) nova_opt( 'voice_instr' ) ),
	);
}

/** समाचारको पढ्ने पाठ */
function bdn_voice_text( $post ) {
	$post = get_post( $post );
	$t    = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	$t    = preg_replace( '/\s+/u', ' ', html_entity_decode( $t, ENT_QUOTES, 'UTF-8' ) );
	return trim( get_the_title( $post ) . '। ' . $t );
}

/** पाठलाई ~३५०० अक्षरका टुक्रामा */
function bdn_voice_chunks( $text, $max = 3500 ) {
	$parts = preg_split( '/(?<=[।?!\.])\s+/u', $text );
	$out   = array();
	$cur   = '';
	foreach ( $parts as $p ) {
		if ( mb_strlen( $cur . ' ' . $p ) > $max && '' !== $cur ) { $out[] = $cur; $cur = $p; } else { $cur = '' === $cur ? $p : $cur . ' ' . $p; }
		while ( mb_strlen( $cur ) > $max ) { $out[] = mb_substr( $cur, 0, $max ); $cur = mb_substr( $cur, $max ); }
	}
	if ( '' !== $cur ) { $out[] = $cur; }
	return $out;
}

/** AI बाट MP3 बनाएर समाचारमा जोड्ने */
function bdn_voice_generate( $post_id ) {
	$cfg = bdn_voice_cfg();
	if ( '' === $cfg['key'] ) { return new WP_Error( 'key', 'API कुञ्जी राखिएको छैन (Voice Studio सेटिङ वा AI सहायक)।' ); }
	$text = bdn_voice_text( $post_id );
	if ( mb_strlen( $text ) < 20 ) { return new WP_Error( 'short', 'समाचार धेरै छोटो छ।' ); }
	$chunks = array_slice( bdn_voice_chunks( $text ), 0, 8 );
	$mp3    = '';
	foreach ( $chunks as $c ) {
		$body = array( 'model' => $cfg['model'], 'input' => $c, 'voice' => $cfg['voice'], 'response_format' => 'mp3' );
		if ( $cfg['instr'] && false === strpos( $cfg['model'], 'tts-1' ) ) { $body['instructions'] = $cfg['instr']; }
		$r = wp_remote_post( $cfg['base'] . '/audio/speech', array(
			'timeout' => 120,
			'headers' => array( 'Authorization' => 'Bearer ' . $cfg['key'], 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode( $body ),
		) );
		if ( is_wp_error( $r ) ) { return $r; }
		$code = wp_remote_retrieve_response_code( $r );
		$data = wp_remote_retrieve_body( $r );
		if ( 200 !== $code || strlen( $data ) < 200 ) {
			$j = json_decode( $data, true );
			return new WP_Error( 'api', 'आवाज बनेन (' . $code . '): ' . ( is_array( $j ) && isset( $j['error']['message'] ) ? $j['error']['message'] : substr( wp_strip_all_tags( $data ), 0, 160 ) ) );
		}
		$mp3 .= $data;
	}
	return bdn_voice_attach( $post_id, $mp3, 'mp3', 'ai' );
}

/** फाइलको सुरुका बाइटबाट अडियो हो कि जाँच्ने */
function bdn_voice_sniff( $bytes ) {
	$h = substr( $bytes, 0, 12 );
	if ( 0 === strpos( $h, "\x1A\x45\xDF\xA3" ) ) { return array( 'webm', 'audio/webm' ); }
	if ( 0 === strpos( $h, 'OggS' ) ) { return array( 'ogg', 'audio/ogg' ); }
	if ( 'ftyp' === substr( $h, 4, 4 ) ) { return array( 'm4a', 'audio/mp4' ); }
	if ( 0 === strpos( $h, 'ID3' ) || ( strlen( $h ) > 1 && "\xFF" === $h[0] && ( ord( $h[1] ) & 0xE0 ) === 0xE0 ) ) { return array( 'mp3', 'audio/mpeg' ); }
	if ( 0 === strpos( $h, 'RIFF' ) && 'WAVE' === substr( $h, 8, 4 ) ) { return array( 'wav', 'audio/wav' ); }
	return null;
}

function bdn_voice_attach( $post_id, $bytes, $ext, $src ) {
	$type = bdn_voice_sniff( $bytes );
	if ( ! $type ) { return new WP_Error( 'type', 'अडियो फाइल चिनिएन।' ); }
	$name = 'voice-' . $post_id . '-' . wp_generate_password( 6, false ) . '.' . $type[0];
	$add  = function ( $m ) use ( $type ) { $m[ $type[0] ] = $type[1]; return $m; };
	add_filter( 'upload_mimes', $add );
	$up = wp_upload_bits( $name, null, $bytes );
	remove_filter( 'upload_mimes', $add );
	if ( ! empty( $up['error'] ) ) { return new WP_Error( 'up', $up['error'] ); }
	$aid = wp_insert_attachment( array( 'post_title' => 'आवाज: ' . get_the_title( $post_id ), 'post_mime_type' => $type[1], 'post_status' => 'inherit' ), $up['file'], $post_id );
	if ( is_wp_error( $aid ) || ! $aid ) { return new WP_Error( 'att', 'मिडियामा राख्न सकिएन।' ); }
	$old = (int) get_post_meta( $post_id, 'bdn_audio', true );
	update_post_meta( $post_id, 'bdn_audio', $aid );
	update_post_meta( $post_id, 'bdn_audio_src', $src );
	if ( $old && $old !== $aid && (int) get_post_field( 'post_parent', $old ) === (int) $post_id ) { wp_delete_attachment( $old, true ); }
	if ( function_exists( 'bdn_cache_purge_post' ) ) { bdn_cache_purge_post( $post_id ); }
	return $aid;
}

function bdn_voice_url( $post_id ) {
	$aid = (int) get_post_meta( $post_id, 'bdn_audio', true );
	return $aid ? (string) wp_get_attachment_url( $aid ) : '';
}

/* AJAX: AI बनाउने, रेकर्ड/अपलोड राख्ने, हटाउने */
add_action( 'wp_ajax_bdn_voice', function () {
	check_ajax_referer( 'bdn_voice', 'nonce' );
	$id = absint( $_POST['post'] ?? 0 );
	if ( ! $id || ! current_user_can( 'edit_post', $id ) ) { wp_send_json_error( array( 'msg' => 'अनुमति छैन।' ), 403 ); }
	$do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) );
	@set_time_limit( 300 ); // phpcs:ignore
	if ( 'ai' === $do ) {
		$r = bdn_voice_generate( $id );
	} elseif ( 'upload' === $do ) {
		$f = $_FILES['audio'] ?? null; // phpcs:ignore
		if ( ! $f || ! empty( $f['error'] ) || ! is_uploaded_file( $f['tmp_name'] ) ) { wp_send_json_error( array( 'msg' => 'फाइल आएन।' ) ); }
		if ( $f['size'] > 40 * MB_IN_BYTES ) { wp_send_json_error( array( 'msg' => 'फाइल ४० MB भन्दा ठूलो भयो।' ) ); }
		$r = bdn_voice_attach( $id, (string) file_get_contents( $f['tmp_name'] ), '', ! empty( $_POST['rec'] ) ? 'rec' : 'upload' ); // phpcs:ignore
	} elseif ( 'remove' === $do ) {
		$aid = (int) get_post_meta( $id, 'bdn_audio', true );
		delete_post_meta( $id, 'bdn_audio' );
		delete_post_meta( $id, 'bdn_audio_src' );
		if ( $aid && (int) get_post_field( 'post_parent', $aid ) === $id ) { wp_delete_attachment( $aid, true ); }
		if ( function_exists( 'bdn_cache_purge_post' ) ) { bdn_cache_purge_post( $id ); }
		wp_send_json_success( array( 'msg' => 'आवाज हटाइयो।', 'url' => '' ) );
	} else {
		wp_send_json_error( array( 'msg' => 'के गर्ने?' ) );
	}
	if ( is_wp_error( $r ) ) { wp_send_json_error( array( 'msg' => $r->get_error_message() ) ); }
	bdn_log( 'activity', 'आवाज राखियो: ' . get_the_title( $id ) );
	wp_send_json_success( array( 'msg' => 'आवाज तयार ✓', 'url' => bdn_voice_url( $id ) ) );
} );

/* सम्पादकमा Voice Studio बक्स */
add_action( 'add_meta_boxes_post', function () {
	if ( ! bdn_tool_on( 'voice' ) ) { return; }
	add_meta_box( 'bdn_voice', '🎙 Voice Studio', function ( $post ) { echo bdn_voice_box( $post->ID ); }, 'post', 'side', 'default' ); // phpcs:ignore
} );

function bdn_voice_box( $post_id, $compact = false ) {
	$url = bdn_voice_url( $post_id );
	$src = array( 'ai' => 'AI आवाज', 'rec' => 'रेकर्ड गरिएको', 'upload' => 'अपलोड गरिएको' )[ get_post_meta( $post_id, 'bdn_audio_src', true ) ] ?? '';
	$h   = '<div class="bdn-vs" data-voice="' . (int) $post_id . '" data-nonce="' . esc_attr( wp_create_nonce( 'bdn_voice' ) ) . '">';
	$h  .= '<div class="bdn-vs__now"' . ( $url ? '' : ' hidden' ) . '><audio controls preload="none" src="' . esc_url( $url ) . '"></audio><small>' . esc_html( $src ) . '</small></div>';
	$h  .= '<div class="bdn-vs__btns"><button type="button" class="button" data-vs-rec>⏺ रेकर्ड</button><button type="button" class="button" data-vs-ai>✨ AI आवाज</button><label class="button">⬆ फाइल<input type="file" accept="audio/*" data-vs-file hidden></label>' . ( $compact ? '' : '' ) . '<button type="button" class="button-link button-link-delete" data-vs-del' . ( $url ? '' : ' hidden' ) . '>हटाउनुहोस्</button></div>';
	$h  .= '<div class="bdn-vs__rec" hidden><span class="bdn-vs__dot"></span><b data-vs-time>००:००</b><button type="button" class="button button-primary" data-vs-stop>रोक्नुहोस् र राख्नुहोस्</button><button type="button" class="button" data-vs-cancel>रद्द</button></div>';
	$h  .= '<p class="bdn-vs__msg" data-vs-msg></p>';
	if ( ! get_post_status( $post_id ) || 'auto-draft' === get_post_status( $post_id ) ) { $h .= '<p class="description">पहिले ड्राफ्ट सुरक्षित गर्नुहोस्, अनि आवाज राख्नुहोस्।</p>'; }
	return $h . '</div>';
}

function bdn_voice_page() {
	bdn_page_open( 'Voice Studio', 'समाचारको आवाज: आफैँ रेकर्ड, फाइल अपलोड वा AI ले बनाउने', '🎙' );
	$q = get_posts( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft', 'pending', 'future' ), 'posts_per_page' => 20 ) );
	$with = 0;
	foreach ( $q as $p ) { if ( get_post_meta( $p->ID, 'bdn_audio', true ) ) { $with++; } }
	echo '<div class="bdn-cards"><div class="bdn-card"><small>पछिल्ला २० मध्ये आवाज भएका</small><b>' . esc_html( bdn_n( $with ) ) . '</b></div><div class="bdn-card"><small>AI</small><b>' . ( bdn_voice_cfg()['key'] ? 'तयार' : 'कुञ्जी चाहिन्छ' ) . '</b></div></div>';
	echo '<div class="nova-group"><h3>पछिल्ला समाचार</h3><table class="widefat striped bdn-vs-table"><thead><tr><th>समाचार</th><th style="width:46%">आवाज</th></tr></thead><tbody>';
	foreach ( $q as $p ) {
		if ( ! current_user_can( 'edit_post', $p->ID ) ) { continue; }
		echo '<tr><td><b><a href="' . esc_url( get_edit_post_link( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></b><br><small>' . esc_html( get_post_status_object( get_post_status( $p ) )->label ?? '' ) . ' · ' . esc_html( nova_digits( human_time_diff( get_post_time( 'U', true, $p ) ) ) ) . ' अघि</small></td><td>' . bdn_voice_box( $p->ID, true ) . '</td></tr>'; // phpcs:ignore
	}
	echo '</tbody></table></div>';
	if ( current_user_can( 'manage_options' ) ) { bdn_settings_form( 'voice' ); }
	echo '<div class="nova-group"><h3>पाठकले कसरी सुन्छन्?</h3><p>आवाज भएका समाचारमा "समाचार सुन्नुहोस्" प्लेयरले रेकर्ड/AI आवाज बजाउँछ; नभएमा ब्राउजरको आवाजले पढ्छ (News Reader खुला भए)।</p></div>';
	bdn_page_close();
}

/* प्रकाशित हुँदा आफैँ AI आवाज */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( 'publish' !== $new || 'publish' === $old || 'post' !== $post->post_type || ! bdn_tool_on( 'voice' ) || ! nova_opt( 'voice_auto' ) ) { return; }
	if ( get_post_meta( $post->ID, 'bdn_audio', true ) ) { return; }
	wp_schedule_single_event( time() + 30, 'bdn_voice_auto', array( $post->ID ) );
}, 10, 3 );
add_action( 'bdn_voice_auto', function ( $id ) {
	if ( ! get_post_meta( $id, 'bdn_audio', true ) ) {
		$r = bdn_voice_generate( $id );
		if ( is_wp_error( $r ) ) { bdn_log( 'activity', 'AI आवाज बनेन: ' . $r->get_error_message() ); }
	}
} );
