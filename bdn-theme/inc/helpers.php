<?php
/**
 * सहायक फङ्सन: अंक, मिति, आइकन, कार्ड, क्वेरी, सारांश
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- अंक र मिति ---------- */

function nova_digits_force( $s ) {
	return strtr( (string) $s, array( '0' => '०', '1' => '१', '2' => '२', '3' => '३', '4' => '४', '5' => '५', '6' => '६', '7' => '७', '8' => '८', '9' => '९' ) );
}

function nova_digits( $s ) {
	return nova_opt( 'nepali_digits' ) ? nova_digits_force( $s ) : (string) $s;
}

/** सेटिङअनुसार मिति */
function nova_date( $ts ) {
	$mode = nova_opt( 'date_mode' );
	$bs   = nova_bs_string( $ts );
	if ( 'ad' === $mode || ! $bs ) { return nova_opt( 'nepali_digits' ) ? nova_ad_string( $ts ) : wp_date( get_option( 'date_format' ), $ts ); }
	if ( 'both' === $mode ) { return $bs . ' · ' . ( nova_opt( 'nepali_digits' ) ? nova_ad_string( $ts ) : wp_date( 'M j, Y', $ts ) ); }
	return $bs;
}

/** "५ मिनेट अगाडि" */
function nova_time_ago( $ts ) {
	$diff = time() - $ts;
	if ( $diff < 60 ) { return 'भर्खरै'; }
	if ( $diff < HOUR_IN_SECONDS ) { return nova_digits( (int) floor( $diff / 60 ) ) . ' मिनेट अगाडि'; }
	return nova_digits( (int) floor( $diff / HOUR_IN_SECONDS ) ) . ' घण्टा अगाडि';
}

/** कार्डमा देखिने समय */
function nova_when( $post = null ) {
	$ts = get_post_time( 'U', true, $post );
	if ( nova_opt( 'time_ago' ) && ( time() - $ts ) < DAY_IN_SECONDS && $ts <= time() ) { return nova_time_ago( $ts ); }
	return nova_date( $ts );
}

/** पूरा मिति र समय: "शुक्रबार, १८ मंसिर २०८३, ०८:२७" */
function nova_datetime( $ts ) {
	$bs = nova_bs_string( $ts, true );
	$t  = nova_digits( wp_date( 'H:i', $ts ) );
	if ( 'ad' === nova_opt( 'date_mode' ) || ! $bs ) { return nova_date( $ts ) . ', ' . $t; }
	return $bs . ', ' . $t;
}

/** पढ्न लाग्ने मिनेट */
function nova_read_minutes( $post = null ) {
	$post  = get_post( $post );
	$words = count( preg_split( '/\s+/u', trim( wp_strip_all_tags( (string) $post->post_content ) ), -1, PREG_SPLIT_NO_EMPTY ) );
	return max( 1, (int) ceil( $words / 190 ) );
}

/* ---------- पोस्ट डाटा ---------- */

function nova_meta( $id, $key ) {
	return get_post_meta( $id, 'nova_' . $key, true );
}

/** मुख्य श्रेणी */
function nova_primary_cat( $post = null ) {
	$post = get_post( $post );
	if ( ! $post ) { return null; }
	$primary = (int) get_post_meta( $post->ID, 'nova_primary_cat', true );
	if ( ! $primary ) { $primary = (int) get_post_meta( $post->ID, '_yoast_wpseo_primary_category', true ); }
	if ( ! $primary ) { $primary = (int) get_post_meta( $post->ID, 'rank_math_primary_category', true ); }
	if ( $primary ) {
		$t = get_term( $primary, 'category' );
		if ( $t && ! is_wp_error( $t ) ) { return $t; }
	}
	$cats = get_the_category( $post->ID );
	if ( ! $cats ) { return null; }
	foreach ( $cats as $c ) {
		if ( 'uncategorized' !== $c->slug ) { return $c; }
	}
	return $cats[0];
}

/** श्रेणीको रंग */
function nova_cat_color( $term ) {
	$id = is_object( $term ) ? $term->term_id : (int) $term;
	$c  = $id ? get_term_meta( $id, 'nova_color', true ) : '';
	if ( $c && preg_match( '/^#[0-9a-fA-F]{6}$/', $c ) ) { return $c; }
	$pal = array( '#E5352B', '#1D4ED8', '#0F8A5F', '#7C3AED', '#D97706', '#DB2777', '#0891B2', '#4D7C0F', '#B45309', '#9333EA' );
	return $id ? $pal[ $id % count( $pal ) ] : nova_opt( 'c_brand' );
}

/** संवाददाता/लेखकको नाम */
function nova_byline( $post = null ) {
	$post = get_post( $post );
	$r    = nova_meta( $post->ID, 'reporter' );
	return (string) apply_filters( 'nova_byline', $r ? $r : get_the_author_meta( 'display_name', $post->post_author ), $post );
}

function nova_views( $id ) {
	return (int) get_post_meta( $id, 'nova_views', true );
}

/** छोटो विवरण */
function nova_excerpt( $post = null, $words = null ) {
	$post  = get_post( $post );
	$words = $words ? $words : (int) nova_opt( 'excerpt_len', 26 );
	$sub   = nova_meta( $post->ID, 'subtitle' );
	$txt   = $post->post_excerpt ? $post->post_excerpt : ( $sub ? $sub : wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) );
	return wp_trim_words( $txt, $words, '…' );
}

/** आद्याक्षर अवतार */
function nova_avatar_initials( $name, $size = 44 ) {
	$name  = trim( (string) $name );
	$parts = preg_split( '/\s+/u', $name );
	$ini   = mb_substr( $parts[0], 0, 1 );
	if ( count( $parts ) > 1 ) { $ini .= mb_substr( end( $parts ), 0, 1 ); }
	$hue = abs( crc32( $name ) ) % 360;
	return '<span class="nv-ava" style="--s:' . (int) $size . 'px;--h:' . $hue . '" aria-hidden="true">' . esc_html( $ini ) . '</span>';
}

/* ---------- आइकन ---------- */

function nova_icon( $name, $size = 20, $class = '' ) {
	static $i = null;
	if ( null === $i ) {
		$i = array(
			'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
			'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
			'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
			'bell' => '<path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/>',
			'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
			'close' => '<path d="M18 6 6 18M6 6l12 12"/>',
			'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
			'arrow-left' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
			'up' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
			'down' => '<path d="m6 9 6 6 6-6"/>',
			'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
			'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
			'headphones' => '<path d="M3 14v-2a9 9 0 0 1 18 0v2"/><path d="M21 15a2 2 0 0 1-2 2h-1v-6h1a2 2 0 0 1 2 2zM3 15a2 2 0 0 0 2 2h1v-6H5a2 2 0 0 0-2 2z"/>',
			'pause' => '<path d="M8 5v14M16 5v14"/>',
			'play' => '<path d="M7 4.5v15l13-7.5z" fill="currentColor" stroke="none"/>',
			'bookmark' => '<path d="M6 3h12v18l-6-4-6 4z"/>',
			'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>',
			'link' => '<path d="M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7l1.7-1.7"/>',
			'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
			'spark' => '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 3v4M17 5h4M5 17v4M3 19h4"/>',
			'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
			'home' => '<path d="M3 10.5 12 3l9 7.5V21H3z"/><path d="M9 21v-6h6v6"/>',
			'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
			'send' => '<path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4z"/>',
			'pin' => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
			'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
			'phone' => '<path d="M5 3h4l2 5-2.5 1.5a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2"/>',
			'flame' => '<path d="M12 22c4 0 7-2.7 7-6.7 0-4.3-3.5-6.8-4.5-10.3-2 1.5-3 3.5-3 5.5-1-1-1.5-2-1.5-3.5C7.5 8.7 5 11.6 5 15.3 5 19.3 8 22 12 22z"/>',
			'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
			'cloud' => '<path d="M17.5 19H7a5 5 0 1 1 1-9.9A6 6 0 0 1 19.5 11 4 4 0 0 1 17.5 19z"/>',
			'type' => '<path d="M4 7V5h16v2M9 19h6M12 5v14"/>',
			'check' => '<path d="m5 12 5 5 9-10"/>',
			'copy' => '<rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/>',
			'chat' => '<path d="M21 12a8 8 0 0 1-11.6 7.1L3 21l1.9-6.4A8 8 0 1 1 21 12z"/>',
			'trend' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M14 7h7v7"/>',
			'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
			'refresh' => '<path d="M21 12a9 9 0 1 1-2.6-6.4L21 8"/><path d="M21 3v5h-5"/>',
			'live' => '<circle cx="12" cy="12" r="2"/><path d="M16.2 7.8a6 6 0 0 1 0 8.4M7.8 16.2a6 6 0 0 1 0-8.4M19 5a10 10 0 0 1 0 14M5 19A10 10 0 0 1 5 5"/>',
			'quote' => '<path d="M10 7H6a2 2 0 0 0-2 2v4h4v4H4M20 7h-4a2 2 0 0 0-2 2v4h4v4h-4"/>',
			'image' => '<rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="m21 15-5-5L5 21"/>',
			'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2L12 17.3 6.5 20.2l1-6.2L3 9.6l6.2-.9z"/>',
			'facebook' => '<path fill="currentColor" stroke="none" d="M14 8.5V6.8c0-.8.2-1.3 1.4-1.3H17V2.3C16.7 2.2 15.6 2 14.4 2 11.9 2 10.2 3.5 10.2 6.3v2.2H7.5v3.6h2.7V22H14v-9.9h2.8l.4-3.6z"/>',
			'x' => '<path fill="currentColor" stroke="none" d="M17.8 3h3.1l-6.8 7.7L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.2-8.2L1.8 3h6.4l4.4 5.8zm-1.1 16.2h1.7L7.4 4.7H5.6z"/>',
			'youtube' => '<path fill="currentColor" stroke="none" d="M22.5 7.2a2.8 2.8 0 0 0-2-2C18.8 4.8 12 4.8 12 4.8s-6.8 0-8.5.4a2.8 2.8 0 0 0-2 2A29 29 0 0 0 1 12a29 29 0 0 0 .5 4.8 2.8 2.8 0 0 0 2 2c1.7.4 8.5.4 8.5.4s6.8 0 8.5-.4a2.8 2.8 0 0 0 2-2A29 29 0 0 0 23 12a29 29 0 0 0-.5-4.8zM9.8 15.1V8.9L15.5 12z"/>',
			'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/>',
			'tiktok' => '<path fill="currentColor" stroke="none" d="M16.6 2h-3.3v13.2a2.9 2.9 0 1 1-2.9-2.9c.3 0 .6 0 .8.1V9a6.3 6.3 0 1 0 5.4 6.2V8.6a7.7 7.7 0 0 0 4.4 1.4V6.7a4.4 4.4 0 0 1-4.4-4.4z"/>',
			'linkedin' => '<path fill="currentColor" stroke="none" d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9.5h4V21H3zM9.5 9.5h3.8v1.6h.1c.5-1 1.8-2 3.8-2 4 0 4.8 2.6 4.8 6V21h-4v-5.2c0-1.3 0-2.9-1.8-2.9s-2 1.4-2 2.8V21h-4z"/>',
			'telegram' => '<path fill="currentColor" stroke="none" d="M21.9 4.3 18.7 19.4c-.2 1-.9 1.3-1.8.8l-4.9-3.6-2.4 2.3c-.3.3-.5.5-1 .5l.3-5 9.1-8.2c.4-.4-.1-.6-.6-.2L6.2 13l-4.8-1.5c-1-.3-1.1-1 .2-1.5L20.5 2.8c.9-.3 1.7.2 1.4 1.5z"/>',
			'whatsapp' => '<path fill="currentColor" stroke="none" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.8 14.1c-.2.7-1.4 1.3-2 1.4-.5.1-1.2.1-1.9-.1a17 17 0 0 1-1.7-.6 13.4 13.4 0 0 1-5.1-4.5 5.8 5.8 0 0 1-1.2-3.1 3.4 3.4 0 0 1 1-2.5c.3-.3.6-.4.8-.4h.6c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .5l-.3.5-.4.5c-.1.1-.3.3-.1.6a8.9 8.9 0 0 0 1.6 2 8 8 0 0 0 2.4 1.5c.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.6-.1l2 1c.3.1.5.2.5.3.1.2.1.8-.1 1.5z"/>',
			'viber' => '<path fill="currentColor" stroke="none" d="M11.4 2C8.6 2 3.2 2.5 2.4 9.6c-.4 3.3.1 6 1.6 7.6.6.6 1.4 1 2.1 1.3v3c0 .5.6.7.9.3l2.5-2.8c.6 0 1.2.1 1.9.1 2.8 0 8.2-.5 9-7.6.6-5.6-2.1-9.5-9-9.5zm4.6 13c-.4.5-1.2 1.1-2 .8a14.4 14.4 0 0 1-7.5-7.3c-.3-.8.3-1.6.8-2 .4-.3 1-.3 1.3.1l1.2 1.6c.3.4.2 1-.2 1.3l-.4.3c.6 1.6 1.8 2.8 3.4 3.4l.3-.4c.3-.4.9-.5 1.3-.2l1.6 1.2c.4.3.5.9.2 1.2z"/>',
		);
	}
	if ( ! isset( $i[ $name ] ) ) { return ''; }
	return '<svg class="nv-i ' . esc_attr( $class ) . '" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $i[ $name ] . '</svg>';
}

/* ---------- फोटो ---------- */

function nova_thumb( $post, $size = 'nova-md', $eager = false ) {
	$post = get_post( $post );
	if ( has_post_thumbnail( $post ) ) {
		$attr = array( 'class' => 'nv-img', 'alt' => esc_attr( get_the_title( $post ) ) );
		if ( $eager ) { $attr['loading'] = 'eager'; $attr['fetchpriority'] = 'high'; } else { $attr['loading'] = 'lazy'; }
		$attr['decoding'] = 'async';
		return get_the_post_thumbnail( $post, $size, $attr );
	}
	$def = function_exists( 'bdn_tool_on' ) && bdn_tool_on( 'feature_img' ) ? (string) nova_opt( 'fi_default' ) : '';
	if ( $def ) {
		return '<img class="nv-img" src="' . esc_url( $def ) . '" alt="' . esc_attr( get_the_title( $post ) ) . '" loading="' . ( $eager ? 'eager' : 'lazy' ) . '" decoding="async">';
	}
	$cat = nova_primary_cat( $post );
	$l   = $cat ? mb_substr( $cat->name, 0, 1 ) : mb_substr( get_bloginfo( 'name' ), 0, 1 );
	return '<span class="nv-ph" aria-hidden="true">' . esc_html( $l ) . '</span>';
}

/**
 * शीर्षक HTML (escape गरिएको) — Title Color टुलको रंग र हाइलाइट शब्दसहित
 */
function nova_title( $post = null, $title = null ) {
	$post = get_post( $post );
	if ( ! $post ) { return ''; }
	$t = esc_html( null === $title ? get_the_title( $post ) : $title );
	if ( ! function_exists( 'bdn_tool_on' ) || ! bdn_tool_on( 'title_color' ) ) { return $t; }
	$hl  = trim( (string) get_post_meta( $post->ID, 'bdn_title_hl', true ) );
	$hlc = sanitize_hex_color( (string) get_post_meta( $post->ID, 'bdn_title_hlc', true ) );
	$col = sanitize_hex_color( (string) get_post_meta( $post->ID, 'bdn_title_color', true ) );
	if ( $hl ) {
		$e   = esc_html( $hl );
		$pos = mb_strpos( $t, $e );
		if ( false !== $pos ) {
			$t = mb_substr( $t, 0, $pos ) . '<span class="nv-thl"' . ( $hlc ? ' style="color:' . esc_attr( $hlc ) . '"' : '' ) . '>' . $e . '</span>' . mb_substr( $t, $pos + mb_strlen( $e ) );
		}
	}
	return $col ? '<span class="nv-tc" style="color:' . esc_attr( $col ) . '">' . $t . '</span>' : $t;
}

/* ---------- कार्ड ---------- */

/**
 * समाचार कार्ड
 * $v: std | overlay | row | text | num | big
 * $o: excerpt, chip, meta, size, h, class, num, eager
 */
function nova_card( $post, $v = 'std', $o = array() ) {
	$post = get_post( $post );
	if ( ! $post ) { return ''; }
	$o = wp_parse_args( $o, array( 'excerpt' => false, 'chip' => true, 'meta' => true, 'size' => 'nova-md', 'h' => 'h3', 'class' => '', 'num' => 0, 'eager' => false, 'shoulder' => false ) );
	$url   = get_permalink( $post );
	$title = get_the_title( $post );
	$cat   = nova_primary_cat( $post );
	$color = $cat ? nova_cat_color( $cat ) : nova_opt( 'c_brand' );
	$h     = in_array( $o['h'], array( 'h2', 'h3', 'h4' ), true ) ? $o['h'] : 'h3';
	$video = 'video' === get_post_format( $post ) || nova_meta( $post->ID, 'video' );
	$flags = '';
	if ( nova_meta( $post->ID, 'live' ) ) { $flags .= '<span class="nv-flag nv-flag--live"><i></i>LIVE</span>'; }
	elseif ( nova_meta( $post->ID, 'breaking' ) && ( time() - get_post_time( 'U', true, $post ) ) < 2 * DAY_IN_SECONDS ) { $flags .= '<span class="nv-flag">ब्रेकिङ</span>'; }

	$html = '<article class="nv-card nv-card--' . esc_attr( $v ) . ' ' . esc_attr( $o['class'] ) . '" style="--c:' . esc_attr( $color ) . '">';
	if ( ! in_array( $v, array( 'text', 'num' ), true ) ) {
		$html .= '<a class="nv-card__media" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . nova_thumb( $post, $o['size'], $o['eager'] );
		if ( $video ) { $html .= '<span class="nv-play">' . nova_icon( 'play', 22 ) . '</span>'; }
		$html .= '</a>';
	}
	if ( 'num' === $v ) { $html .= '<span class="nv-card__num">' . esc_html( nova_digits_force( $o['num'] ) ) . '</span>'; }
	$html .= '<div class="nv-card__body">';
	if ( $flags || ( $o['chip'] && $cat ) ) {
		$html .= '<div class="nv-card__top">' . $flags;
		if ( $o['chip'] && $cat ) { $html .= '<a class="nv-chip" href="' . esc_url( get_category_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>'; }
		$html .= '</div>';
	}
	if ( $o['shoulder'] && ( $sh = nova_meta( $post->ID, 'shoulder' ) ) ) {
		$html .= '<p class="nv-card__shoulder">' . esc_html( $sh ) . '</p>';
	}
	$html .= '<' . $h . ' class="nv-card__title"><a href="' . esc_url( $url ) . '">' . nova_title( $post, $title ) . '</a></' . $h . '>';
	if ( $o['excerpt'] ) { $html .= '<p class="nv-card__ex">' . esc_html( nova_excerpt( $post, is_int( $o['excerpt'] ) ? $o['excerpt'] : null ) ) . '</p>'; }
	if ( $o['meta'] ) {
		$html .= '<div class="nv-card__meta"><span>' . nova_icon( 'clock', 14 ) . esc_html( nova_when( $post ) ) . '</span>';
		if ( 'big' === $v || 'overlay' === $v ) { $html .= '<span>' . esc_html( nova_byline( $post ) ) . '</span>'; }
		$html .= '</div>';
	}
	$html .= '</div></article>';
	return $html;
}

/* ---------- क्वेरी ---------- */

function nova_shown( $ids = null ) {
	static $shown = array();
	if ( is_array( $ids ) ) { $shown = array_unique( array_merge( $shown, array_map( 'intval', $ids ) ) ); }
	return $shown;
}

/**
 * समाचार ल्याउने
 * $a: cat (slug), count, offset, featured, popular (दिन), exclude, dupes (bool), format
 */
function nova_posts( $a = array() ) {
	$a = wp_parse_args( $a, array( 'cat' => '', 'count' => 6, 'offset' => 0, 'featured' => false, 'popular' => 0, 'exclude' => array(), 'dupes' => true, 'format' => '', 'tag' => '' ) );
	$q = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => max( 1, (int) $a['count'] ),
		'offset'              => (int) $a['offset'],
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( $a['cat'] ) { $q['category_name'] = sanitize_title( $a['cat'] ); }
	if ( $a['tag'] ) { $q['tag'] = sanitize_title( $a['tag'] ); }
	$ex = array_map( 'intval', (array) $a['exclude'] );
	if ( $a['dupes'] && nova_opt( 'home_no_dupes' ) && ! empty( $GLOBALS['nova_in_home'] ) ) { $ex = array_merge( $ex, nova_shown() ); }
	if ( $ex ) { $q['post__not_in'] = $ex; }
	if ( 'video' === $a['format'] ) {
		$q['tax_query'] = array( array( 'taxonomy' => 'post_format', 'field' => 'slug', 'terms' => array( 'post-format-video' ) ) );
	}
	$posts = array();
	if ( $a['popular'] ) {
		$pq = $q;
		$pq['meta_key']   = 'nova_views';
		$pq['orderby']    = 'meta_value_num';
		$pq['order']      = 'DESC';
		$pq['date_query'] = array( array( 'after' => (int) $a['popular'] . ' days ago' ) );
		$posts = get_posts( $pq );
	}
	if ( $a['featured'] ) {
		$fq = $q;
		$fq['meta_query'] = array( array( 'key' => 'nova_featured', 'value' => '1' ) );
		$posts = get_posts( $fq );
	}
	if ( count( $posts ) < (int) $a['count'] ) {
		$rq = $q;
		$rq['posts_per_page'] = (int) $a['count'] - count( $posts );
		$rq['post__not_in']   = array_merge( isset( $q['post__not_in'] ) ? $q['post__not_in'] : array(), wp_list_pluck( $posts, 'ID' ) );
		if ( $a['featured'] || $a['popular'] ) { $rq['offset'] = 0; }
		$posts = array_merge( $posts, get_posts( $rq ) );
	}
	/* दोहोरो रोक्दा समाचार नै नपुगे, खण्ड खाली नहोस् भनेर पुराना पनि लिने */
	$min = min( 3, (int) $a['count'] );
	if ( count( $posts ) < $min && $a['dupes'] && ! empty( $GLOBALS['nova_in_home'] ) ) {
		$fq = $q;
		$fq['posts_per_page'] = (int) $a['count'] - count( $posts );
		$fq['offset']         = 0;
		$fq['post__not_in']   = array_merge( array_map( 'intval', (array) $a['exclude'] ), wp_list_pluck( $posts, 'ID' ) );
		$posts = array_merge( $posts, get_posts( $fq ) );
	}
	nova_shown( wp_list_pluck( $posts, 'ID' ) );
	return $posts;
}

/* ---------- सादा पाठ, वाक्य र सारांश ---------- */

function nova_plain( $post ) {
	$post = get_post( $post );
	$txt  = strip_shortcodes( (string) $post->post_content );
	$txt  = preg_replace( '#<(script|style|figure|figcaption)[^>]*>.*?</\1>#is', ' ', $txt );
	$txt  = wp_strip_all_tags( str_replace( array( '</p>', '<br>', '<br />', '</h2>', '</h3>', '</li>' ), "\n", $txt ) );
	$txt  = html_entity_decode( $txt, ENT_QUOTES, 'UTF-8' );
	return trim( preg_replace( "/[ \t]+/u", ' ', $txt ) );
}

function nova_sentences( $text ) {
	$parts = preg_split( '/(?<=[।?!\.])\s+|\n+/u', $text, -1, PREG_SPLIT_NO_EMPTY );
	$out   = array();
	foreach ( $parts as $p ) {
		$p = trim( $p );
		if ( mb_strlen( $p ) > 25 ) { $out[] = $p; }
	}
	return $out;
}

/** AI नभए: शब्द-आवृत्तिमा आधारित स्वचालित सारांश */
function nova_extractive( $text, $n = 3 ) {
	$sents = nova_sentences( $text );
	if ( count( $sents ) <= $n ) { return $sents; }
	$stop = array_flip( explode( ' ', 'र पनि छ छन् थियो थिए हो भने भन्ने गरेको गरेका गर्न गर्ने लागि मा को का की ले लाई बाट यो त्यो ती यी एक हुने भएको भएका रहेको रहेका गरी तथा वा भएपछि अनुसार उनी उनले उनको हामी तर नै जस्तै बताए बताउनुभयो' ) );
	$freq = array();
	foreach ( $sents as $s ) {
		foreach ( preg_split( '/[\s,।?!\.\'"“”‘’()\-–]+/u', $s, -1, PREG_SPLIT_NO_EMPTY ) as $w ) {
			if ( mb_strlen( $w ) < 2 || isset( $stop[ $w ] ) ) { continue; }
			$freq[ $w ] = isset( $freq[ $w ] ) ? $freq[ $w ] + 1 : 1;
		}
	}
	$scores = array();
	foreach ( $sents as $i => $s ) {
		$ws    = preg_split( '/[\s,।?!\.\'"“”‘’()\-–]+/u', $s, -1, PREG_SPLIT_NO_EMPTY );
		$score = 0;
		foreach ( $ws as $w ) { $score += isset( $freq[ $w ] ) ? $freq[ $w ] : 0; }
		$len           = max( 6, count( $ws ) );
		$scores[ $i ]  = $score / pow( $len, 0.6 ) + ( 0 === $i ? 3 : 0 ) - ( $len > 45 ? 2 : 0 );
	}
	arsort( $scores );
	$keep = array_slice( array_keys( $scores ), 0, $n, true );
	sort( $keep );
	$out = array();
	foreach ( $keep as $k ) { $out[] = $sents[ $k ]; }
	return $out;
}

/* ---------- सुरक्षा: IP र दर-सीमा ---------- */

function nova_ip_hash() {
	$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0';
	return substr( md5( $ip . wp_salt( 'nonce' ) ), 0, 16 );
}

/** $bucket मा $window सेकेन्डभित्र $max पटकभन्दा बढी भए false */
function nova_rate_ok( $bucket, $max, $window = HOUR_IN_SECONDS ) {
	$k = 'nv_rl_' . $bucket . '_' . nova_ip_hash();
	$n = (int) get_transient( $k );
	if ( $n >= $max ) { return false; }
	set_transient( $k, $n + 1, $window );
	return true;
}

/** सामाजिक सञ्जालका लिंक */
function nova_socials() {
	$out = array();
	foreach ( array( 'facebook', 'x', 'youtube', 'instagram', 'tiktok', 'linkedin', 'telegram', 'whatsapp' ) as $n ) {
		$u = nova_opt( 's_' . $n );
		if ( $u ) { $out[ $n ] = $u; }
	}
	return $out;
}

function nova_social_links( $class = 'nv-social', $size = 16 ) {
	$s = nova_socials();
	if ( ! $s ) { return ''; }
	$h = '<div class="' . esc_attr( $class ) . '">';
	foreach ( $s as $n => $u ) {
		$h .= '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( ucfirst( $n ) ) . '">' . nova_icon( $n, $size ) . '</a>';
	}
	return $h . '</div>';
}

/** विशेष पेजको लिंक (shortcode भएको पेज खोज्ने) */
function nova_page_with( $shortcode ) {
	$cache = get_transient( 'nova_pg_' . $shortcode );
	if ( false !== $cache ) { return $cache; }
	global $wpdb;
	$id  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type='page' AND post_status='publish' AND post_content LIKE %s ORDER BY ID ASC LIMIT 1", '%[' . $wpdb->esc_like( $shortcode ) . '%' ) );
	$url = $id ? get_permalink( $id ) : '';
	set_transient( 'nova_pg_' . $shortcode, $url, DAY_IN_SECONDS );
	return $url;
}
add_action( 'save_post_page', function () {
	foreach ( array( 'nova_ai_chat', 'nova_saved', 'nova_rashifal', 'nova_forex', 'nova_contact', 'bdn_patro', 'bdn_epaper', 'bdn_videos', 'bdn_stories', 'bdn_broadcast', 'bdn_poll', 'nova_team', 'bdn_panchang', 'bdn_kundali', 'bdn_music' ) as $s ) { delete_transient( 'nova_pg_' . $s ); }
} );
