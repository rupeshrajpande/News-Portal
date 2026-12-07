<?php
/**
 * थिम सेटअप: सपोर्ट, मेनु, साइडबार, CSS/JS, गतिशील रंग, मेगा मेनु
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'after_setup_theme', function () {
	load_theme_textdomain( 'bdn-theme', NOVA_DIR . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support( 'editor-styles' );
	add_theme_support( 'post-formats', array( 'video', 'gallery' ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
	add_theme_support( 'custom-logo', array( 'height' => 80, 'width' => 320, 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'customize-selective-refresh-widgets' );
	add_editor_style( 'assets/css/editor.css' );
	add_image_size( 'nova-xl', 1600, 900, true );
	add_image_size( 'nova-lg', 1200, 750, true );
	add_image_size( 'nova-md', 720, 450, true );
	add_image_size( 'nova-sm', 360, 240, true );
	register_nav_menus( array(
		'primary'  => 'मुख्य मेनु',
		'top'      => 'माथिल्लो पट्टीको मेनु',
		'mobile'   => 'फोनको मेनु (☰)',
		'footer_1' => 'फुटर स्तम्भ १',
		'footer_2' => 'फुटर स्तम्भ २',
		'footer_3' => 'फुटर स्तम्भ ३',
		'footer'   => 'फुटरको तल्लो मेनु',
	) );
	if ( ! isset( $GLOBALS['content_width'] ) ) { $GLOBALS['content_width'] = 820; }
} );

add_action( 'widgets_init', function () {
	$a = array(
		'before_widget' => '<section id="%1$s" class="nv-widget %2$s">',
		'after_widget'  => '</section>',
		'before_title'  => '<h2 class="nv-widget__title"><span>',
		'after_title'   => '</span></h2>',
	);
	register_sidebar( array_merge( $a, array( 'name' => 'मुख्य साइडबार', 'id' => 'sidebar-1', 'description' => 'समाचार, श्रेणी र खोज पेजको साइडबार।' ) ) );
	register_sidebar( array_merge( $a, array( 'name' => 'गृहपृष्ठ साइडबार', 'id' => 'sidebar-home', 'description' => 'गृहपृष्ठको "सूची + साइडबार" खण्डमा।' ) ) );
	register_sidebar( array_merge( $a, array( 'name' => 'फुटर अतिरिक्त', 'id' => 'footer-extra', 'description' => 'फुटरको स्तम्भमाथि पूरा चौडाइमा।' ) ) );
} );

/* ---------- अक्षर ---------- */

function nova_fonts_url() {
	$fonts = nova_fonts();
	$fam   = array();
	foreach ( array( 'font_display', 'font_head', 'font_body' ) as $k ) {
		$f = nova_opt( $k );
		if ( isset( $fonts[ $f ] ) && $fonts[ $f ][2] ) { $fam[ $fonts[ $f ][2] ] = 1; }
	}
	if ( ! $fam ) { return ''; }
	return 'https://fonts.googleapis.com/css2?family=' . implode( '&family=', array_keys( $fam ) ) . '&display=swap';
}

function nova_font_family( $key ) {
	$fonts = nova_fonts();
	$f     = nova_opt( $key );
	$fam   = isset( $fonts[ $f ] ) ? $fonts[ $f ][1] : 'system-ui';
	return $fam . ',"Noto Sans Devanagari","Nirmala UI","Mangal",system-ui,-apple-system,"Segoe UI",sans-serif';
}

/* ---------- गतिशील CSS ---------- */

function nova_hex( $k ) {
	$v = (string) nova_opt( $k );
	return preg_match( '/^#[0-9a-fA-F]{3,8}$/', $v ) ? $v : '#000000';
}

/** रंगमा सेतो वा कालो अक्षर */
function nova_contrast( $hex ) {
	$hex = ltrim( $hex, '#' );
	if ( 3 === strlen( $hex ) ) { $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2]; }
	$r = hexdec( substr( $hex, 0, 2 ) ); $g = hexdec( substr( $hex, 2, 2 ) ); $b = hexdec( substr( $hex, 4, 2 ) );
	return ( ( $r * 299 + $g * 587 + $b * 114 ) / 1000 ) > 150 ? '#0C0E13' : '#FFFFFF';
}

function nova_dynamic_css() {
	$css  = ':root{';
	$css .= '--brand:' . nova_hex( 'c_brand' ) . ';--on-brand:' . nova_contrast( nova_hex( 'c_brand' ) ) . ';--accent:' . nova_hex( 'c_accent' ) . ';';
	$css .= '--ink:' . nova_hex( 'c_ink' ) . ';--paper:' . nova_hex( 'c_paper' ) . ';--card:' . nova_hex( 'c_card' ) . ';--muted:' . nova_hex( 'c_muted' ) . ';--line:' . nova_hex( 'c_line' ) . ';';
	$css .= '--head:' . nova_hex( 'c_head' ) . ';--head-ink:' . nova_contrast( nova_hex( 'c_head' ) ) . ';--nav:' . nova_hex( 'c_nav' ) . ';--nav-ink:' . nova_hex( 'c_nav_text' ) . ';';
	$css .= '--foot:' . nova_hex( 'c_foot' ) . ';--foot-ink:' . nova_hex( 'c_foot_text' ) . ';--ai1:' . nova_hex( 'c_ai1' ) . ';--ai2:' . nova_hex( 'c_ai2' ) . ';';
	$css .= '--f-display:' . nova_font_family( 'font_display' ) . ';--f-head:' . nova_font_family( 'font_head' ) . ';--f-body:' . nova_font_family( 'font_body' ) . ';';
	$css .= '--fs:' . (int) nova_opt( 'fs_base' ) . 'px;--fs-art:' . (int) nova_opt( 'fs_article' ) . 'px;--tw:' . (int) nova_opt( 'title_weight' ) . ';';
	$css .= '--r:' . (int) nova_opt( 'radius' ) . 'px;--wrap:' . (int) nova_opt( 'wrap' ) . 'px;--ratio:' . esc_attr( nova_opt( 'ratio' ) ) . ';--logo-h:' . (int) nova_opt( 'logo_height' ) . 'px;';
	$css .= '--tk:' . (int) nova_opt( 'ticker_speed' ) . 's;}';
	$css .= '[data-theme="dark"]{--ink:' . nova_hex( 'd_ink' ) . ';--paper:' . nova_hex( 'd_paper' ) . ';--card:' . nova_hex( 'd_card' ) . ';--muted:' . nova_hex( 'd_muted' ) . ';--line:' . nova_hex( 'd_line' ) . ';--head:' . nova_hex( 'd_card' ) . ';--head-ink:' . nova_hex( 'd_ink' ) . ';}';
	$custom = (string) nova_opt( 'custom_css' );
	if ( $custom ) { $css .= wp_strip_all_tags( $custom ); }
	return $css;
}

/* ---------- head: डार्क मोड झिलमिल रोक्ने ---------- */

add_action( 'wp_head', function () {
	$mode = nova_opt( 'dark_mode' );
	$js   = "(function(d){d.documentElement.classList.add('js');try{var t=localStorage.getItem('nova-theme');";
	if ( 'dark' === $mode ) {
		$js .= "t='dark';";
	} elseif ( 'off' === $mode ) {
		$js .= "t='light';";
	} elseif ( 'toggle' === $mode ) {
		$js .= "if(!t&&window.matchMedia&&matchMedia('(prefers-color-scheme: dark)').matches)t='dark';";
	}
	$js .= "if(t)d.documentElement.setAttribute('data-theme',t);var f=localStorage.getItem('nova-fs');if(f)d.documentElement.style.setProperty('--fsm',f);}catch(e){}})(document);";
	echo '<script>' . $js . "</script>\n"; // phpcs:ignore
	echo '<meta name="theme-color" content="' . esc_attr( nova_hex( 'c_nav' ) ) . '">' . "\n";
	if ( nova_opt( 'head_code' ) ) { echo nova_opt( 'head_code' ) . "\n"; } // phpcs:ignore -- प्रशासकले राखेको कोड
}, 1 );

add_action( 'wp_body_open', function () {
	if ( nova_opt( 'body_code' ) ) { echo nova_opt( 'body_code' ); } // phpcs:ignore
} );

add_action( 'wp_footer', function () {
	if ( nova_opt( 'foot_code' ) ) { echo nova_opt( 'foot_code' ); } // phpcs:ignore
}, 99 );

/* ---------- CSS / JS ---------- */

function nova_asset_ver( $rel ) {
	$f = NOVA_DIR . '/' . $rel;
	return NOVA_VERSION . ( file_exists( $f ) ? '.' . filemtime( $f ) : '' );
}

add_action( 'wp_enqueue_scripts', function () {
	$fu = nova_fonts_url();
	if ( $fu ) { wp_enqueue_style( 'nova-fonts', $fu, array(), null ); }
	wp_enqueue_style( 'nova', NOVA_URI . '/assets/css/nova.css', array(), nova_asset_ver( 'assets/css/nova.css' ) );
	wp_add_inline_style( 'nova', nova_dynamic_css() );
	if ( ! nova_opt( 'block_css' ) ) {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'global-styles' );
		wp_dequeue_style( 'classic-theme-styles' );
	}
	wp_enqueue_script( 'nova', NOVA_URI . '/assets/js/nova.js', array(), nova_asset_ver( 'assets/js/nova.js' ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	$ai_on = nova_ai_ready();
	wp_localize_script( 'nova', 'NOVA', array(
		'rest'    => esc_url_raw( rest_url( 'nova/v1/' ) ),
		'wp'      => esc_url_raw( rest_url( 'wp/v2/' ) ),
		'nonce'   => wp_create_nonce( 'wp_rest' ),
		'home'    => esc_url_raw( home_url( '/' ) ),
		'post'    => is_singular( 'post' ) ? get_queried_object_id() : 0,
		'digits'  => nova_opt( 'nepali_digits' ) ? 1 : 0,
		'views'   => nova_opt( 'views_count' ) ? 1 : 0,
		'weather' => nova_opt( 'show_weather' ) && nova_opt( 'topbar' ) ? array( 'lat' => (float) nova_opt( 'weather_lat' ), 'lon' => (float) nova_opt( 'weather_lon' ) ) : 0,
		'ai'      => array(
			'ready'     => $ai_on ? 1 : 0,
			'chat'      => nova_opt( 'ai_chat' ) ? 1 : 0,
			'translate' => ( $ai_on && nova_opt( 'ai_translate' ) ) ? 1 : 0,
			'search'    => nova_opt( 'ai_search' ) ? 1 : 0,
			'page'      => nova_page_with( 'nova_ai_chat' ),
		),
		'saved'   => nova_page_with( 'nova_saved' ),
		't'       => array(
			'copied'  => 'लिंक कपी भयो',
			'saved'   => 'पछि पढ्न सेभ भयो',
			'unsaved' => 'सेभबाट हटाइयो',
			'error'   => 'केही गडबड भयो। फेरि प्रयास गर्नुहोस्।',
			'none'    => 'केही भेटिएन',
			'newpost' => 'नयाँ समाचार',
			'nonew'   => 'नयाँ समाचार छैन',
			'thinking' => 'सोच्दै…',
			'ask'     => 'AI सँग सोध्नुहोस्',
			'more'    => 'थप समाचार',
			'loading' => 'लोड हुँदै…',
			'end'     => 'सबै समाचार देखाइयो',
			'nosave'  => 'अहिलेसम्म केही सेभ गर्नुभएको छैन।',
			'listen'  => 'सुन्नुहोस्',
			'stop'    => 'रोक्नुहोस्',
		),
	) );
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) { wp_enqueue_script( 'comment-reply' ); }
}, 20 );

add_filter( 'wp_resource_hints', function ( $urls, $type ) {
	if ( 'preconnect' === $type && nova_fonts_url() ) {
		$urls[] = 'https://fonts.googleapis.com';
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
	}
	return $urls;
}, 10, 2 );

/* इमोजी स्क्रिप्ट हटाउने */
add_action( 'init', function () {
	if ( ! nova_opt( 'disable_emoji' ) ) { return; }
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
	remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
} );

/* ---------- body class ---------- */

add_filter( 'body_class', function ( $c ) {
	$c[] = 'nv-phone-' . sanitize_html_class(nova_opt('mobile_layout','standard'));
	$c[] = 'nv-footer-' . sanitize_html_class(nova_opt('footer_layout','columns'));
	$c[] = 'nv-hl-' . sanitize_html_class( nova_opt( 'header_layout' ) );
	$c[] = 'nv-nav-' . sanitize_html_class( nova_opt( 'nav_style' ) );
	$c[] = 'nv-cards-' . sanitize_html_class( nova_opt( 'card_style' ) );
	$c[] = 'nv-sec-' . sanitize_html_class( nova_opt( 'sec_style' ) );
	if ( ! nova_opt( 'motion' ) ) { $c[] = 'nv-still'; }
	if ( nova_opt( 'img_zoom' ) ) { $c[] = 'nv-zoom'; }
	if ( nova_opt( 'nav_sticky' ) ) { $c[] = 'nv-sticky'; }
	if ( nova_opt( 'bottom_bar' ) ) { $c[] = 'nv-has-bb'; }
	if ( is_singular( 'post' ) ) { $c[] = 'nv-sl-' . nova_single_layout(); }
	return $c;
} );

/** यो समाचारको लेआउट */
function nova_single_layout( $id = 0 ) {
	$id = $id ? $id : get_queried_object_id();
	$l  = $id ? nova_meta( $id, 'layout' ) : '';
	if ( ! in_array( $l, array( 'classic', 'hero', 'centered', 'split' ), true ) ) { $l = nova_opt( 'single_layout' ); }
	return $l;
}

/* ---------- सामान्य फिल्टर ---------- */

add_filter( 'excerpt_length', function () { return (int) nova_opt( 'excerpt_len', 26 ); }, 20 );
add_filter( 'excerpt_more', function () { return '…'; } );

add_filter( 'get_the_archive_title', function ( $t ) {
	if ( is_category() ) { return single_cat_title( '', false ); }
	if ( is_tag() ) { return '#' . single_tag_title( '', false ); }
	if ( is_author() ) { return get_the_author(); }
	return $t;
} );

/* थिम सक्रिय गर्दा */
add_action( 'after_switch_theme', function () {
	flush_rewrite_rules();
	if ( false === get_option( 'nova_opts', false ) ) {
		update_option( 'nova_opts', array() );
		set_transient( 'nova_welcome', 1, HOUR_IN_SECONDS );
	}
} );

/* ---------- मेगा मेनु ---------- */

class Nova_Walker extends Walker_Nav_Menu {
	public function start_el( &$output, $data_object, $depth = 0, $args = null, $current_object_id = 0 ) {
		$item = $data_object;
		if ( 0 === $depth && $this->is_mega( $item, $args ) ) {
			$item->classes   = (array) $item->classes;
			$item->classes[] = 'nv-has-mega';
		}
		parent::start_el( $output, $item, $depth, $args, $current_object_id );
		if ( 0 === $depth && in_array( 'menu-item-has-children', (array) $item->classes, true ) ) {
			$output .= '<button class="nv-sub-toggle" type="button" aria-label="उप-मेनु">' . nova_icon( 'down', 14 ) . '</button>';
		}
	}
	public function end_el( &$output, $data_object, $depth = 0, $args = null ) {
		$item = $data_object;
		if ( 0 === $depth && $this->is_mega( $item, $args ) ) {
			$output .= nova_mega_panel( (int) $item->object_id );
		}
		parent::end_el( $output, $item, $depth, $args );
	}
	private function is_mega( $item, $args ) {
		return nova_opt( 'mega_menu' ) && isset( $args->theme_location ) && 'primary' === $args->theme_location
			&& 'taxonomy' === $item->type && 'category' === $item->object
			&& ! in_array( 'menu-item-has-children', (array) $item->classes, true );
	}
}

function nova_mega_panel( $term_id ) {
	$key  = 'nova_mega_' . $term_id;
	$html = get_transient( $key );
	if ( false !== $html ) { return $html; }
	$term = get_term( $term_id, 'category' );
	if ( ! $term || is_wp_error( $term ) ) { return ''; }
	$posts = get_posts( array( 'cat' => $term_id, 'posts_per_page' => 4, 'no_found_rows' => true, 'ignore_sticky_posts' => true ) );
	if ( ! $posts ) { set_transient( $key, '', 15 * MINUTE_IN_SECONDS ); return ''; }
	$html = '<div class="nv-mega" role="region" aria-label="' . esc_attr( $term->name ) . '"><div class="nv-wrap nv-mega__in"><div class="nv-mega__head"><span>' . esc_html( $term->name ) . '</span><a href="' . esc_url( get_category_link( $term ) ) . '">सबै हेर्नुहोस् ' . nova_icon( 'arrow', 14 ) . '</a></div><div class="nv-mega__grid">';
	foreach ( $posts as $p ) { $html .= nova_card( $p, 'std', array( 'size' => 'nova-sm', 'chip' => false, 'h' => 'h4' ) ); }
	$html .= '</div></div></div>';
	set_transient( $key, $html, 15 * MINUTE_IN_SECONDS );
	return $html;
}

add_action( 'save_post_post', function ( $id ) {
	foreach ( wp_get_post_categories( $id ) as $c ) { delete_transient( 'nova_mega_' . $c ); }
	delete_transient( 'nova_ticker' );
	delete_transient( 'nova_trend_tags' );
} );
