<?php
/**
 * गृहपृष्ठ बिल्डर: खण्डका प्रकार र देखाउने फङ्सन
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * खण्डका प्रकार: key => array( नाम, विवरण, फिल्डहरू )
 * फिल्ड: title cat cats count cols style more slot html featured
 */
function nova_section_types() {
	return apply_filters( 'nova_section_types', array(
		'headlines'  => array( 'मुख्य शीर्षक', 'ठूला अक्षरका मुख्य समाचार (नेपाली पोर्टल शैली)', 'cat,count,featured' ),
		'bento'      => array( 'बेन्टो हिरो', '१ ठूलो + ४ सानो फोटो कार्ड', 'title,cat,style,more' ),
		'ai_brief'   => array( 'AI ब्रिफिङ', 'आजका मुख्य कुरा AI ले छोटकरीमा', 'title' ),
		'lead_list'  => array( 'ठूलो + सूची', 'बायाँ ठूलो समाचार, दायाँ सूची', 'title,cat,count,style,more' ),
		'grid'       => array( 'ग्रिड', '२–४ स्तम्भका कार्ड', 'title,cat,count,cols,style,more' ),
		'list_side'  => array( 'सूची + साइडबार', 'समाचार सूची र गृहपृष्ठ साइडबार', 'title,cat,count,more' ),
		'columns'    => array( 'श्रेणी स्तम्भ', '२–४ श्रेणी छेउछेउमा', 'cats,count,style' ),
		'slider'     => array( 'स्लाइडर', 'सर्ने ठूला कार्ड', 'title,cat,count,style,more' ),
		'video'      => array( 'भिडियो', 'गाढा पृष्ठभूमिमा भिडियो समाचार', 'title,cat,count,more' ),
		'opinion'    => array( 'विचार / ब्लग', 'लेखकको नामसहित विचार', 'title,cat,count,style,more' ),
		'trending'   => array( 'धेरै पढिएका', 'नम्बरसहित ट्रेन्डिङ', 'title,count,style' ),
		'feature'    => array( 'फिचर', 'पूरा चौडाइको म्यागजिन कथा', 'title,cat' ),
		'gallery'    => array( 'फोटो कथा', 'अग्ला फोटो कार्ड', 'title,cat,count,style' ),
		'data'       => array( 'डाटा ड्यास', 'विनिमय दर, सुन-चाँदी, मतदान', 'title,style' ),
		'rashifal'   => array( 'राशिफल', '१२ राशि', 'title,style' ),
		'newsletter' => array( 'न्यूजलेटर', 'इमेल सदस्यता', 'title' ),
		'ad'         => array( 'विज्ञापन', 'विज्ञापन स्थान', 'slot' ),
		'html'       => array( 'कस्टम HTML', 'आफ्नै HTML वा shortcode', 'title,html,style' ),
	) );
}

/** खण्डहरू पढ्ने */
function nova_get_sections() {
	$s = json_decode( (string) nova_opt( 'home_sections' ), true );
	return is_array( $s ) ? $s : nova_default_sections();
}

/** गृहपृष्ठ देखाउने */
function nova_render_home() {
	$GLOBALS['nova_in_home'] = true;
	nova_breaking_banner();
	echo '<h1 class="screen-reader-text">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>';
	$types = nova_section_types();
	$n     = 0;
	foreach ( nova_get_sections() as $s ) {
		if ( empty( $s['type'] ) || ! isset( $types[ $s['type'] ] ) || ! empty( $s['off'] ) ) { continue; }
		$s = wp_parse_args( $s, array( 'title' => '', 'cat' => '', 'cats' => '', 'count' => 6, 'cols' => 4, 'style' => 'light', 'more' => 1, 'slot' => 'home_1', 'html' => '', 'featured' => 0 ) );
		$fn = 'nova_sec_' . $s['type'];
		if ( ! function_exists( $fn ) ) { continue; }
		$inner = call_user_func( $fn, $s );
		if ( '' === trim( (string) $inner ) ) { continue; }
		$tone = in_array( $s['style'], array( 'light', 'tint', 'dark' ), true ) ? $s['style'] : 'light';
		if ( 'video' === $s['type'] ) { $tone = 'dark'; }
		$n++;
		echo '<section class="nv-sec nv-sec--' . esc_attr( $s['type'] ) . ' nv-tone-' . esc_attr( $tone ) . '" data-sec="' . (int) $n . '"><div class="nv-wrap">' . $inner . '</div></section>'; // phpcs:ignore
	}
	$GLOBALS['nova_in_home'] = false;
}

/** खण्डको श्रेणी: (नाम, लिंक) */
function nova_sec_cat( $s ) {
	if ( empty( $s['cat'] ) ) { return array( '', '' ); }
	$t = get_category_by_slug( $s['cat'] );
	return $t ? array( $t->name, get_category_link( $t ) ) : array( '', '' );
}

function nova_sec_title( $s, $fallback = '' ) {
	list( $name, $link ) = nova_sec_cat( $s );
	$title = $s['title'] ? $s['title'] : ( $name ? $name : $fallback );
	return nova_sec_head( $title, ! empty( $s['more'] ) ? $link : '' );
}

/* ---------- खण्डहरू ---------- */

function nova_sec_headlines( $s ) {
	$posts = nova_posts( array( 'cat' => $s['cat'], 'count' => max( 1, min( 6, (int) $s['count'] ) ), 'featured' => ! empty( $s['featured'] ) ) );
	if ( ! $posts ) { return ''; }
	$h = '<div class="nv-hl">';
	foreach ( $posts as $i => $p ) {
		$cat = nova_primary_cat( $p );
		$h  .= '<article class="nv-hl__item" style="--c:' . esc_attr( $cat ? nova_cat_color( $cat ) : nova_opt( 'c_brand' ) ) . '">';
		if ( $sh = nova_meta( $p->ID, 'shoulder' ) ) { $h .= '<p class="nv-hl__sh">' . esc_html( $sh ) . '</p>'; }
		$h .= '<h2 class="nv-hl__t"><a href="' . esc_url( get_permalink( $p ) ) . '">' . nova_title( $p ) . '</a></h2>';
		$h .= '<div class="nv-hl__meta">' . nova_avatar_initials( nova_byline( $p ), 30 ) . '<span>' . esc_html( nova_byline( $p ) ) . '</span><i></i><span>' . esc_html( nova_when( $p ) ) . '</span>';
		if ( nova_meta( $p->ID, 'live' ) ) { $h .= '<span class="nv-flag nv-flag--live"><i></i>LIVE</span>'; }
		$h .= '</div>';
		if ( has_post_thumbnail( $p ) ) {
			$h .= '<a class="nv-hl__media" href="' . esc_url( get_permalink( $p ) ) . '" tabindex="-1" aria-hidden="true">' . nova_thumb( $p, 'nova-xl', 0 === $i ) . '</a>';
		}
		$h .= '<p class="nv-hl__ex">' . esc_html( nova_excerpt( $p, 34 ) ) . '</p></article>';
	}
	return $h . '</div>';
}

function nova_sec_bento( $s ) {
	$posts = nova_posts( array( 'cat' => $s['cat'], 'count' => 5 ) );
	if ( count( $posts ) < 3 ) { return ''; }
	$h = nova_sec_title( $s ) . '<div class="nv-bento nv-bento--' . count( $posts ) . '">';
	foreach ( $posts as $i => $p ) {
		$h .= nova_card( $p, 'overlay', array( 'size' => 0 === $i ? 'nova-lg' : 'nova-md', 'h' => 0 === $i ? 'h2' : 'h3', 'class' => 0 === $i ? 'nv-bento__big' : '', 'excerpt' => 0 === $i ? 22 : false ) );
	}
	return $h . '</div>';
}

function nova_sec_ai_brief( $s ) {
	if ( ! nova_opt( 'ai_brief' ) ) { return ''; }
	$cached = get_transient( 'nova_brief_v1' );
	$h      = '<div class="nv-brief nv-brief--home" data-brief' . ( $cached ? ' data-ready' : '' ) . '>';
	$h     .= $cached ? nova_brief_html( $cached, $s['title'] ) : nova_brief_skeleton( $s['title'] );
	return $h . '</div>';
}

function nova_sec_lead_list( $s ) {
	$posts = nova_posts( array( 'cat' => $s['cat'], 'count' => max( 3, (int) $s['count'] ) ) );
	if ( ! $posts ) { return ''; }
	$lead = array_shift( $posts );
	$h    = nova_sec_title( $s ) . '<div class="nv-ll"><div class="nv-ll__lead">' . nova_card( $lead, 'big', array( 'excerpt' => 34, 'size' => 'nova-lg', 'h' => 'h2', 'shoulder' => true ) ) . '</div><div class="nv-ll__list">';
	foreach ( $posts as $p ) { $h .= nova_card( $p, 'row', array( 'size' => 'nova-sm' ) ); }
	return $h . '</div></div>';
}

function nova_sec_grid( $s ) {
	$cols  = max( 2, min( 4, (int) $s['cols'] ) );
	$posts = nova_posts( array( 'cat' => $s['cat'], 'count' => (int) $s['count'] ) );
	if ( ! $posts ) { return ''; }
	$h = nova_sec_title( $s ) . '<div class="nv-grid nv-grid--' . $cols . '">';
	foreach ( $posts as $p ) { $h .= nova_card( $p, 'std', array( 'excerpt' => 2 === $cols ? 24 : false ) ); }
	return $h . '</div>';
}

function nova_sec_list_side( $s ) {
	$posts = nova_posts( array( 'cat' => $s['cat'], 'count' => (int) $s['count'] ) );
	if ( ! $posts ) { return ''; }
	$h = '<div class="nv-ls"><div class="nv-ls__main">' . nova_sec_title( $s, 'ताजा अपडेट' ) . '<div class="nv-ls__items">';
	foreach ( $posts as $p ) { $h .= nova_card( $p, 'list', array( 'excerpt' => 24, 'size' => 'nova-md' ) ); }
	$h .= '</div></div><aside class="nv-ls__side nv-side"><div class="nv-side__in">';
	ob_start();
	if ( is_active_sidebar( 'sidebar-home' ) ) { dynamic_sidebar( 'sidebar-home' ); } else { nova_default_sidebar(); }
	$h .= ob_get_clean();
	return $h . '</div></aside></div>';
}

function nova_sec_columns( $s ) {
	$slugs = array_slice( array_filter( array_map( 'trim', explode( ',', (string) $s['cats'] ) ) ), 0, 4 );
	if ( ! $slugs ) { return ''; }
	$count = max( 2, (int) $s['count'] );
	$h     = '<div class="nv-cols nv-cols--' . count( $slugs ) . '">';
	$any   = false;
	foreach ( $slugs as $slug ) {
		$t = get_category_by_slug( $slug );
		if ( ! $t ) { continue; }
		$posts = nova_posts( array( 'cat' => $slug, 'count' => $count ) );
		if ( ! $posts ) { continue; }
		$any = true;
		$h  .= '<div class="nv-col" style="--c:' . esc_attr( nova_cat_color( $t ) ) . '">' . nova_sec_head( $t->name, get_category_link( $t ) );
		foreach ( $posts as $i => $p ) {
			$h .= 0 === $i ? nova_card( $p, 'std', array( 'chip' => false, 'size' => 'nova-md' ) ) : nova_card( $p, 'text', array( 'chip' => false ) );
		}
		$h .= '</div>';
	}
	return $any ? $h . '</div>' : '';
}

function nova_sec_slider( $s ) {
	$posts = nova_posts( array( 'cat' => $s['cat'], 'count' => max( 3, (int) $s['count'] ) ) );
	if ( ! $posts ) { return ''; }
	$h = '<div class="nv-sh-row">' . nova_sec_title( $s ) . '<div class="nv-slider__nav"><button type="button" data-slide="-1" aria-label="अघिल्लो">' . nova_icon( 'arrow-left', 18 ) . '</button><button type="button" data-slide="1" aria-label="अर्को">' . nova_icon( 'arrow', 18 ) . '</button></div></div>';
	$h .= '<div class="nv-slider" data-slider tabindex="0">';
	foreach ( $posts as $p ) { $h .= nova_card( $p, 'overlay', array( 'size' => 'nova-md', 'class' => 'nv-slide' ) ); }
	return $h . '</div>';
}

function nova_sec_video( $s ) {
	$posts = nova_posts( array( 'cat' => $s['cat'], 'count' => max( 3, (int) $s['count'] ), 'format' => $s['cat'] ? '' : 'video' ) );
	if ( count( $posts ) < 2 ) { return ''; }
	$lead = array_shift( $posts );
	$h    = nova_sec_title( $s, 'भिडियो' ) . '<div class="nv-vid"><div class="nv-vid__main">' . nova_card( $lead, 'overlay', array( 'size' => 'nova-lg', 'h' => 'h2', 'excerpt' => 20 ) ) . '</div><div class="nv-vid__list">';
	foreach ( $posts as $p ) { $h .= nova_card( $p, 'row', array( 'size' => 'nova-sm', 'chip' => false ) ); }
	return $h . '</div></div>';
}

function nova_sec_opinion( $s ) {
	$posts = nova_posts( array( 'cat' => $s['cat'], 'count' => max( 2, (int) $s['count'] ) ) );
	if ( ! $posts ) { return ''; }
	$h = nova_sec_title( $s, 'विचार' ) . '<div class="nv-op">';
	foreach ( $posts as $p ) {
		$by = nova_byline( $p );
		$h .= '<article class="nv-op__card"><span class="nv-op__q">' . nova_icon( 'quote', 26 ) . '</span><h3 class="nv-op__t"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3><div class="nv-op__by">' . nova_avatar_initials( $by, 40 ) . '<div><b>' . esc_html( $by ) . '</b><span>' . esc_html( nova_when( $p ) ) . '</span></div></div></article>';
	}
	return $h . '</div>';
}

function nova_sec_trending( $s ) {
	$posts = nova_posts( array( 'count' => max( 3, min( 10, (int) $s['count'] ) ), 'popular' => 7, 'dupes' => false ) );
	if ( ! $posts ) { return ''; }
	$h = nova_sec_head( $s['title'] ? $s['title'] : 'धेरै पढिएका', '', 'यो हप्ता' ) . '<ol class="nv-trendx">';
	foreach ( $posts as $i => $p ) {
		$h .= '<li>' . nova_card( $p, 'num', array( 'num' => $i + 1, 'chip' => true ) ) . '</li>';
	}
	return $h . '</ol>';
}

function nova_sec_feature( $s ) {
	$posts = nova_posts( array( 'cat' => $s['cat'], 'count' => 1 ) );
	if ( ! $posts ) { return ''; }
	$p   = $posts[0];
	$cat = nova_primary_cat( $p );
	$h   = '<article class="nv-feat" style="--c:' . esc_attr( $cat ? nova_cat_color( $cat ) : nova_opt( 'c_brand' ) ) . '"><a class="nv-feat__media" href="' . esc_url( get_permalink( $p ) ) . '" tabindex="-1" aria-hidden="true">' . nova_thumb( $p, 'nova-xl' ) . '</a>';
	$h  .= '<div class="nv-feat__box"><span class="nv-feat__k">' . esc_html( $s['title'] ? $s['title'] : 'फिचर' ) . '</span><h2 class="nv-feat__t"><a href="' . esc_url( get_permalink( $p ) ) . '">' . nova_title( $p ) . '</a></h2><p>' . esc_html( nova_excerpt( $p, 36 ) ) . '</p><a class="nv-btn nv-btn--light" href="' . esc_url( get_permalink( $p ) ) . '">पूरा पढ्नुहोस् ' . nova_icon( 'arrow', 16 ) . '</a></div></article>';
	return $h;
}

function nova_sec_gallery( $s ) {
	$posts = nova_posts( array( 'cat' => $s['cat'], 'count' => max( 3, (int) $s['count'] ) ) );
	if ( ! $posts ) { return ''; }
	$h = nova_sec_title( $s, 'फोटो कथा' ) . '<div class="nv-gal">';
	foreach ( $posts as $p ) { $h .= nova_card( $p, 'overlay', array( 'size' => 'nova-md', 'class' => 'nv-gal__item', 'meta' => false ) ); }
	return $h . '</div>';
}

function nova_sec_data( $s ) {
	$cards = '';
	if ( nova_opt( 'forex' ) ) {
		$cards .= '<div class="nv-dcard"><div class="nv-dcard__h">' . nova_icon( 'chart', 18 ) . '<h3>विनिमय दर</h3></div>' . nova_forex_table( 6, true ) . '</div>';
	}
	if ( nova_opt( 'gold_fine' ) || nova_opt( 'silver' ) ) { $cards .= '<div class="nv-dcard">' . nova_gold_html() . '</div>'; }
	if ( nova_opt( 'poll_on' ) && nova_opt( 'poll_q' ) ) {
		$cards .= '<div class="nv-dcard">' . nova_poll_html() . '</div>';
	} else {
		$cards .= '<div class="nv-dcard">' . nova_rashifal_mini() . '</div>';
	}
	if ( ! $cards ) { return ''; }
	return nova_sec_head( $s['title'] ? $s['title'] : 'आजको डाटा' ) . '<div class="nv-data">' . $cards . '</div>';
}

function nova_sec_rashifal( $s ) {
	$h = nova_rashifal_grid();
	return $h ? nova_sec_head( $s['title'] ? $s['title'] : 'आजको राशिफल', nova_page_with( 'nova_rashifal' ) ) . $h : '';
}

function nova_sec_newsletter( $s ) {
	return '<div class="nv-nlcta"><div class="nv-nlcta__txt"><span class="nv-ai-badge">' . nova_icon( 'spark', 13 ) . 'हरेक बिहान ६ बजे</span><h2>' . esc_html( $s['title'] ? $s['title'] : 'दिनभरका मुख्य समाचार, एउटै इमेलमा' ) . '</h2><p>AI ले छानेका ५ मुख्य कुरा, २ मिनेटमा पढ्न मिल्ने गरी। निःशुल्क, जुनसुकै बेला बन्द गर्न मिल्ने।</p></div>' . nova_newsletter_form( 'nv-nl--cta' ) . '</div>';
}

function nova_sec_ad( $s ) {
	return nova_ad( $s['slot'] ? $s['slot'] : 'home_1' );
}

function nova_sec_html( $s ) {
	if ( '' === trim( (string) $s['html'] ) ) { return ''; }
	return ( $s['title'] ? nova_sec_head( $s['title'] ) : '' ) . '<div class="nv-custom">' . do_shortcode( $s['html'] ) . '</div>';
}
