<?php
/**
 * टेम्प्लेटका भाग: हेडर, मेनु, पट्टी, लेखका भाग, पेजिनेसन
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- लोगो ---------- */

function nova_logo( $tag = 'div' ) {
	$name = get_bloginfo( 'name' );
	$home = home_url( '/' );
	$logo = nova_opt( 'logo' );
	$dark = nova_opt( 'logo_dark' );
	if ( ! $logo && has_custom_logo() ) {
		$logo = wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' );
	}
	$tag = in_array( $tag, array( 'h1', 'div' ), true ) ? $tag : 'div';
	$h   = '<' . $tag . ' class="nv-logo">';
	$h  .= '<a href="' . esc_url( $home ) . '" rel="home" aria-label="' . esc_attr( $name ) . '">';
	if ( $logo ) {
		$h .= '<img class="nv-logo__img' . ( $dark ? ' nv-logo__light' : '' ) . '" src="' . esc_url( $logo ) . '" alt="' . esc_attr( $name ) . '" fetchpriority="high">';
		if ( $dark ) { $h .= '<img class="nv-logo__img nv-logo__dark" src="' . esc_url( $dark ) . '" alt="" aria-hidden="true">'; }
	} else {
		$h .= '<span class="nv-wordmark">' . esc_html( $name ) . '<i></i></span>';
	}
	$h .= '</a>';
	if ( nova_opt( 'logo_text_sub' ) && get_bloginfo( 'description' ) ) {
		$h .= '<span class="nv-logo__tag">' . esc_html( get_bloginfo( 'description' ) ) . '</span>';
	}
	return $h . '</' . $tag . '>';
}

/* ---------- माथिल्लो पट्टी ---------- */

function nova_topbar() {
	if ( ! nova_opt( 'topbar' ) ) { return; }
	echo '<div class="nv-top"><div class="nv-wrap nv-top__in"><div class="nv-top__l">';
	if ( nova_opt( 'show_date' ) ) {
		$now = time();
		echo '<span class="nv-top__date">' . nova_icon( 'calendar', 14 ) . esc_html( nova_bs_string( $now, true ) ?: nova_ad_string( $now ) ) . '<span class="nv-sep"></span><span class="nv-top__en">' . esc_html( wp_date( 'l, M j, Y', $now ) ) . '</span></span>';
		echo '<span class="nv-top__clock" data-clock>' . esc_html( nova_digits( wp_date( 'H:i', $now ) ) ) . '</span>';
	}
	if ( nova_opt( 'show_weather' ) ) {
		echo '<span class="nv-top__wx" data-weather hidden>' . nova_icon( 'cloud', 14 ) . '<b data-wx-t>–</b> ' . esc_html( nova_opt( 'weather_city' ) ) . '</span>';
	}
	if ( nova_opt( 'show_forex_top' ) && nova_opt( 'forex' ) && function_exists( 'nova_forex_rates' ) ) {
		$fx = nova_forex_rates( false );
		if ( ! empty( $fx['rates'] ) ) {
			foreach ( $fx['rates'] as $r ) {
				if ( 'USD' === $r['iso'] ) {
					$fxp = nova_page_with( 'nova_forex' );
					echo '<a class="nv-top__fx" href="' . esc_url( $fxp ? $fxp : '#' ) . '">' . nova_icon( 'chart', 14 ) . 'USD <b>' . esc_html( nova_digits( number_format( (float) $r['sell'], 2 ) ) ) . '</b></a>';
				}
			}
		}
	}
	echo '</div><div class="nv-top__r">';
	if ( has_nav_menu( 'top' ) ) {
		wp_nav_menu( array( 'theme_location' => 'top', 'container' => 'nav', 'container_class' => 'nv-top__menu', 'container_aria_label' => 'माथिल्लो मेनु', 'depth' => 1, 'fallback_cb' => false ) );
	}
	if ( nova_opt( 'show_social_top' ) ) { echo nova_social_links( 'nv-social nv-social--top', 15 ); } // phpcs:ignore
	echo '</div></div></div>';
}

/* ---------- हेडरका बटन ---------- */

function nova_actions() {
	echo '<div class="nv-actions">';
	if ( nova_opt( 'show_ai_btn' ) ) {
		echo '<button class="nv-ai-btn" type="button" data-open-brief>' . nova_icon( 'spark', 16 ) . '<span>AI ब्रिफिङ</span></button>';
	}
	if ( nova_opt( 'show_search' ) ) {
		echo '<button class="nv-ibtn" type="button" data-open-search aria-label="खोज्नुहोस् (Ctrl+K)">' . nova_icon( 'search' ) . '<kbd>⌘K</kbd></button>';
	}
	if ( nova_opt( 'show_bell' ) ) {
		echo '<div class="nv-bell"><button class="nv-ibtn" type="button" data-bell aria-label="नयाँ समाचार" aria-expanded="false">' . nova_icon( 'bell' ) . '<span class="nv-dot" hidden data-bell-n></span></button><div class="nv-pop" data-bell-pop hidden><div class="nv-pop__h">नयाँ समाचार</div><div class="nv-pop__list" data-bell-list></div></div></div>';
	}
	if ( 'off' !== nova_opt( 'dark_mode' ) && 'dark' !== nova_opt( 'dark_mode' ) ) {
		echo '<button class="nv-ibtn nv-theme-btn" type="button" data-theme-toggle aria-label="डार्क/लाइट मोड">' . nova_icon( 'moon', 20, 'nv-i-moon' ) . nova_icon( 'sun', 20, 'nv-i-sun' ) . '</button>';
	}
	echo '<button class="nv-ibtn nv-burger" type="button" data-drawer aria-label="मेनु" aria-controls="nv-drawer" aria-expanded="false">' . nova_icon( 'menu' ) . '</button>';
	echo '</div>';
}

/* ---------- मुख्य मेनु ---------- */

function nova_nav() {
	echo '<nav class="nv-nav" aria-label="मुख्य मेनु"><div class="nv-wrap nv-nav__in">';
	if ( 'compact' === nova_opt( 'header_layout' ) ) { echo nova_logo(); } // phpcs:ignore
	echo '<a class="nv-nav__home" href="' . esc_url( home_url( '/' ) ) . '" aria-label="गृहपृष्ठ">' . nova_icon( 'home', 18 ) . '</a>';
	if ( has_nav_menu( 'primary' ) ) {
		wp_nav_menu( array( 'theme_location' => 'primary', 'container' => false, 'menu_class' => 'nv-menu', 'depth' => 2, 'walker' => new Nova_Walker(), 'fallback_cb' => false ) );
	} else {
		echo '<ul class="nv-menu">';
		foreach ( get_categories( array( 'number' => 9, 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => true ) ) as $c ) {
			echo '<li class="menu-item"><a href="' . esc_url( get_category_link( $c ) ) . '">' . esc_html( $c->name ) . '</a></li>';
		}
		echo '</ul>';
	}
	echo '<div class="nv-nav__end">';
	if ( nova_opt( 'live_btn' ) && nova_opt( 'live_url' ) ) {
		echo '<a class="nv-live" href="' . esc_url( nova_opt( 'live_url' ) ) . '"><i></i>' . esc_html( nova_opt( 'live_label' ) ) . '</a>';
	}
	if ( nova_opt( 'cta_label' ) && nova_opt( 'cta_url' ) ) {
		echo '<a class="nv-cta" href="' . esc_url( nova_opt( 'cta_url' ) ) . '">' . esc_html( nova_opt( 'cta_label' ) ) . '</a>';
	}
	if ( 'compact' === nova_opt( 'header_layout' ) ) { nova_actions(); }
	echo '</div></div></nav>';
}

/* ---------- ताजा पट्टी ---------- */

function nova_ticker() {
	if ( ! nova_opt( 'ticker' ) ) { return; }
	$html = get_transient( 'nova_ticker' );
	if ( false === $html ) {
		$a = array( 'posts_per_page' => (int) nova_opt( 'ticker_count' ), 'no_found_rows' => true, 'ignore_sticky_posts' => true );
		if ( 'breaking' === nova_opt( 'ticker_source' ) ) { $a['meta_query'] = array( array( 'key' => 'nova_breaking', 'value' => '1' ) ); }
		if ( 'cat' === nova_opt( 'ticker_source' ) && nova_opt( 'ticker_cat' ) ) { $a['category_name'] = nova_opt( 'ticker_cat' ); }
		$posts = get_posts( $a );
		$items = '';
		foreach ( $posts as $p ) {
			$items .= '<a href="' . esc_url( get_permalink( $p ) ) . '"><time>' . esc_html( nova_digits( get_post_time( 'H:i', false, $p ) ) ) . '</time>' . esc_html( get_the_title( $p ) ) . '</a>';
		}
		$html = $items ? '<div class="nv-ticker" aria-label="ताजा समाचार"><div class="nv-wrap nv-ticker__in"><span class="nv-ticker__label"><i></i>' . esc_html( nova_opt( 'ticker_label' ) ) . '</span><div class="nv-ticker__vp"><div class="nv-ticker__track">' . $items . '<span aria-hidden="true" class="nv-ticker__dup">' . $items . '</span></div></div></div></div>' : '';
		set_transient( 'nova_ticker', $html, 10 * MINUTE_IN_SECONDS );
	}
	echo $html; // phpcs:ignore -- माथि escape गरिएको
}

/* ---------- ट्रेन्डिङ ट्याग ---------- */

function nova_trending_tags() {
	if ( ! nova_opt( 'trending_tags' ) ) { return; }
	$html = get_transient( 'nova_trend_tags' );
	if ( false === $html ) {
		global $wpdb;
		$ids  = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type='post' AND post_status='publish' AND post_date > %s ORDER BY post_date DESC LIMIT 80", gmdate( 'Y-m-d H:i:s', time() - 14 * DAY_IN_SECONDS ) ) );
		$tags = $ids ? wp_get_object_terms( $ids, 'post_tag', array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 10 ) ) : array();
		if ( ! $tags || is_wp_error( $tags ) ) { $tags = get_tags( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 10 ) ); }
		$html = '';
		if ( $tags && ! is_wp_error( $tags ) ) {
			$html = '<div class="nv-trend"><div class="nv-wrap nv-trend__in"><span class="nv-trend__l">' . nova_icon( 'flame', 15 ) . esc_html( nova_opt( 'trending_label' ) ) . '</span><div class="nv-trend__list">';
			foreach ( $tags as $t ) { $html .= '<a href="' . esc_url( get_tag_link( $t ) ) . '">#' . esc_html( $t->name ) . '</a>'; }
			$html .= '</div></div></div>';
		}
		set_transient( 'nova_trend_tags', $html, HOUR_IN_SECONDS );
	}
	echo $html; // phpcs:ignore
}

/* ---------- ब्रेकिङ ब्यानर ---------- */

function nova_breaking_banner() {
	if ( ! nova_opt( 'breaking_banner' ) ) { return; }
	$manual = trim( (string) nova_opt( 'brk_text' ) );
	if ( $manual ) {
		$parts = array_map( 'trim', explode( '|', $manual, 2 ) );
		$t     = esc_html( $parts[0] );
		echo '<div class="nv-breaking" data-breaking="m' . esc_attr( substr( md5( $manual ), 0, 8 ) ) . '"><div class="nv-wrap nv-breaking__in"><span class="nv-breaking__l"><i></i>ब्रेकिङ न्युज</span>' . ( ! empty( $parts[1] ) ? '<a class="nv-breaking__t" href="' . esc_url( $parts[1] ) . '">' . $t . '</a>' : '<span class="nv-breaking__t">' . $t . '</span>' ) . '<button type="button" class="nv-breaking__x" aria-label="बन्द गर्नुहोस्" data-close-breaking>' . nova_icon( 'close', 18 ) . '</button></div></div>'; // phpcs:ignore
		return;
	}
	$p = get_posts( array(
		'posts_per_page' => 1, 'no_found_rows' => true, 'ignore_sticky_posts' => true,
		'meta_query' => array( array( 'key' => 'nova_breaking', 'value' => '1' ) ),
		'date_query' => array( array( 'after' => max( 1, (int) nova_opt( 'brk_hours', 24 ) ) . ' hours ago' ) ),
	) );
	if ( ! $p ) { return; }
	$p = $p[0];
	echo '<div class="nv-breaking" data-breaking="' . (int) $p->ID . '"><div class="nv-wrap nv-breaking__in"><span class="nv-breaking__l"><i></i>ब्रेकिङ न्युज</span><a class="nv-breaking__t" href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a><span class="nv-breaking__time">' . esc_html( nova_when( $p ) ) . '</span><button type="button" class="nv-breaking__x" aria-label="बन्द गर्नुहोस्" data-close-breaking>' . nova_icon( 'close', 18 ) . '</button></div></div>';
}

/* ---------- खण्ड शीर्षक ---------- */

function nova_sec_head( $title, $link = '', $sub = '' ) {
	if ( ! $title ) { return ''; }
	$h = '<div class="nv-sh"><h2 class="nv-sh__t">' . ( $link ? '<a href="' . esc_url( $link ) . '">' . esc_html( $title ) . '</a>' : esc_html( $title ) ) . '</h2>';
	if ( $sub ) { $h .= '<span class="nv-sh__sub">' . esc_html( $sub ) . '</span>'; }
	$h .= '<span class="nv-sh__line"></span>';
	if ( $link ) { $h .= '<a class="nv-sh__more" href="' . esc_url( $link ) . '">थप ' . nova_icon( 'arrow', 15 ) . '</a>'; }
	return $h . '</div>';
}

/* ---------- ब्रेडक्रम्ब ---------- */

function nova_breadcrumb() {
	$items = array( array( 'गृहपृष्ठ', home_url( '/' ) ) );
	if ( is_singular( 'post' ) ) {
		$c = nova_primary_cat();
		if ( $c ) {
			if ( $c->parent ) {
				$pc = get_term( $c->parent, 'category' );
				if ( $pc && ! is_wp_error( $pc ) ) { $items[] = array( $pc->name, get_category_link( $pc ) ); }
			}
			$items[] = array( $c->name, get_category_link( $c ) );
		}
	} elseif ( is_category() ) {
		$c = get_queried_object();
		if ( $c->parent ) {
			$pc = get_term( $c->parent, 'category' );
			if ( $pc && ! is_wp_error( $pc ) ) { $items[] = array( $pc->name, get_category_link( $pc ) ); }
		}
		$items[] = array( $c->name, '' );
	} elseif ( is_page() ) {
		$items[] = array( get_the_title(), '' );
	} elseif ( is_search() ) {
		$items[] = array( 'खोज', '' );
	} elseif ( is_archive() ) {
		$items[] = array( wp_strip_all_tags( get_the_archive_title() ), '' );
	}
	$h = '<nav class="nv-bc" aria-label="ब्रेडक्रम्ब"><ol>';
	foreach ( $items as $it ) {
		$h .= '<li>' . ( $it[1] ? '<a href="' . esc_url( $it[1] ) . '">' . esc_html( $it[0] ) . '</a>' : '<span aria-current="page">' . esc_html( $it[0] ) . '</span>' ) . '</li>';
	}
	return $h . '</ol></nav>';
}

/* ---------- सेयर ---------- */

function nova_share( $post = null, $class = '' ) {
	$post  = get_post( $post );
	$full  = get_permalink( $post );
	$title = rawurlencode( html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ) );
	$map   = array(
		'facebook' => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $full ) ),
		'x'        => array( 'X', 'https://x.com/intent/post?url=' . rawurlencode( $full ) . '&text=' . $title ),
		'whatsapp' => array( 'WhatsApp', 'https://api.whatsapp.com/send?text=' . $title . '%20' . rawurlencode( $full ) ),
		'viber'    => array( 'Viber', 'viber://forward?text=' . $title . '%20' . rawurlencode( $full ) ),
		'telegram' => array( 'Telegram', 'https://t.me/share/url?url=' . rawurlencode( $full ) . '&text=' . $title ),
		'linkedin' => array( 'LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url=' . rawurlencode( $full ) ),
		'email'    => array( 'Email', 'mailto:?subject=' . $title . '&body=' . rawurlencode( $full ) ),
		'messenger' => array( 'Messenger', nova_opt( 'fb_app_id' ) && ! wp_is_mobile() ? 'https://www.facebook.com/dialog/send?app_id=' . rawurlencode( (string) nova_opt( 'fb_app_id' ) ) . '&link=' . rawurlencode( $full ) . '&redirect_uri=' . rawurlencode( $full ) : 'fb-messenger://share/?link=' . rawurlencode( $full ) ),
	);
	$h = '<div class="nv-share ' . esc_attr( $class ) . '">';
	if ( nova_opt( 'share_count' ) && function_exists( 'bdn_share_total' ) ) {
		$tot = bdn_share_total( $post->ID );
		if ( $tot > 0 ) { $h .= '<span class="nv-share__n" title="सेयर"><b>' . esc_html( nova_digits( $tot ) ) . '</b><small>सेयर</small></span>'; }
	}
	foreach ( array_filter( array_map( 'trim', explode( ',', strtolower( (string) nova_opt( 'share_list' ) ) ) ) ) as $k ) {
		if ( 'copy' === $k ) {
			$h .= '<button type="button" class="nv-share__b nv-share--copy" data-copy="' . esc_url( $full ) . '" aria-label="लिंक कपी">' . nova_icon( 'link', 17 ) . '</button>';
		} elseif ( isset( $map[ $k ] ) ) {
			$icon = 'email' === $k ? 'mail' : ( 'messenger' === $k ? 'chat' : $k );
			$h   .= '<a class="nv-share__b nv-share--' . esc_attr( $k ) . '" href="' . esc_url( $map[ $k ][1], array( 'https', 'http', 'mailto', 'viber', 'fb-messenger' ) ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $map[ $k ][0] ) . ' मा सेयर">' . nova_icon( $icon, 17 ) . '</a>';
		}
	}
	if ( nova_opt( 'share_more' ) ) { $h .= '<button type="button" class="nv-share__b nv-share--native" data-native-share aria-label="थप: फोनकै सेयर">' . nova_icon( 'share', 17 ) . '</button>'; }
	return $h . '</div>';
}

/* ---------- लेखको मेटा ---------- */

function nova_article_meta( $post = null ) {
	$post   = get_post( $post );
	$by     = nova_byline( $post );
	$loc    = nova_meta( $post->ID, 'location' );
	$ts     = get_post_time( 'U', true, $post );
	$mod    = get_post_modified_time( 'U', true, $post );
	$author = get_the_author_meta( 'ID', $post->post_author );
	$h  = '<div class="nv-ameta">';
	$reporter = nova_meta( $post->ID, 'reporter' );
	if ( $reporter ) {
		$h .= nova_avatar_initials( $by, 42 );
	} else {
		$h .= get_avatar( $author, 42, '', '', array( 'class' => 'nv-ameta__ava' ) );
	}
	$h .= '<div class="nv-ameta__who"><span class="nv-ameta__by">';
	$h .= $reporter ? esc_html( $by ) : '<a href="' . esc_url( get_author_posts_url( $author ) ) . '">' . esc_html( $by ) . '</a>';
	if ( $loc ) { $h .= '<span class="nv-ameta__loc">' . nova_icon( 'pin', 13 ) . esc_html( $loc ) . '</span>'; }
	$h .= '</span><span class="nv-ameta__time"><time datetime="' . esc_attr( get_post_time( 'c', true, $post ) ) . '">' . esc_html( nova_datetime( $ts ) ) . '</time>';
	if ( $mod - $ts > 30 * MINUTE_IN_SECONDS ) { $h .= '<span class="nv-ameta__upd">अपडेट: ' . esc_html( nova_digits( wp_date( 'H:i', $mod ) ) ) . '</span>'; }
	$h .= '</span></div><div class="nv-ameta__stats">';
	if ( nova_opt( 'reading_time' ) ) { $h .= '<span>' . nova_icon( 'clock', 15 ) . esc_html( nova_digits( nova_read_minutes( $post ) ) ) . ' मिनेट</span>'; }
	if ( nova_opt( 'views_count' ) ) {
		$v  = nova_views( $post->ID );
		$h .= '<span' . ( $v < 1 ? ' hidden' : '' ) . ' data-views>' . nova_icon( 'eye', 15 ) . '<b>' . esc_html( nova_digits( number_format( $v ) ) ) . '</b></span>';
	}
	return $h . '</div></div>';
}

/* ---------- पढाइ उपकरण ---------- */

function nova_article_tools( $post = null ) {
	$post = get_post( $post );
	$h = '<div class="nv-tools" role="toolbar" aria-label="पढाइ उपकरण">';
	if ( nova_opt( 's_listen' ) ) {
		$h .= '<button type="button" class="nv-tool" data-listen>' . nova_icon( 'headphones', 17 ) . '<span>सुन्नुहोस्</span></button>';
	}
	if ( nova_opt( 'ai_translate' ) && nova_ai_ready() ) {
		$h .= '<button type="button" class="nv-tool nv-tool--ai" data-translate="' . (int) $post->ID . '">' . nova_icon( 'globe', 17 ) . '<span>English</span></button>';
	}
	if ( nova_opt( 's_font_tools' ) ) {
		$h .= '<span class="nv-tool nv-tool--fs"><button type="button" data-fs="-1" aria-label="अक्षर सानो">अ-</button><button type="button" data-fs="1" aria-label="अक्षर ठूलो">अ+</button></span>';
	}
	if ( nova_opt( 's_bookmark' ) ) {
		$h .= '<button type="button" class="nv-tool" data-bookmark="' . (int) $post->ID . '" aria-pressed="false">' . nova_icon( 'bookmark', 17 ) . '<span>सेभ</span></button>';
	}
	if ( nova_opt( 's_share_top' ) ) { $h .= nova_share( $post, 'nv-share--inline' ); }
	return $h . '</div>';
}

/* ---------- AI सारांश बाकस ---------- */

function nova_summary_box( $post = null ) {
	$post = get_post( $post );
	if ( ! nova_opt( 'ai_summary' ) || nova_meta( $post->ID, 'hide_summary' ) ) { return ''; }
	$raw    = (string) nova_meta( $post->ID, 'ai_summary' );
	$points = array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\n/', $raw ) ) ) );
	$is_ai  = (bool) $points;
	$pending = false;
	if ( ! $points ) {
		if ( nova_ai_ready() ) { $pending = true; }
		$points = nova_extractive( nova_plain( $post ), 3 );
	}
	if ( count( $points ) < 2 ) { return ''; }
	$h  = '<aside class="nv-sum' . ( $pending ? ' is-pending' : '' ) . '" data-summary="' . (int) $post->ID . '"' . ( $pending ? ' data-summary-pending' : '' ) . '>';
	$h .= '<div class="nv-sum__h"><span class="nv-ai-badge">' . nova_icon( 'spark', 14 ) . ( $is_ai ? 'AI सारांश' : 'मुख्य बुँदा' ) . '</span><span class="nv-sum__t">छोटकरीमा</span><button type="button" class="nv-sum__x" data-sum-toggle aria-expanded="true" aria-label="खोल्ने/बन्द">' . nova_icon( 'down', 16 ) . '</button></div>';
	$h .= '<ul class="nv-sum__list">';
	foreach ( array_slice( $points, 0, 5 ) as $p ) { $h .= '<li>' . esc_html( ltrim( $p, "-•* \t" ) ) . '</li>'; }
	$h .= '</ul>';
	if ( $is_ai ) { $h .= '<p class="nv-sum__note">' . esc_html( nova_opt( 'ai_note' ) ) . '</p>'; }
	return $h . '</aside>';
}

/* ---------- "AI लाई सोध्नुहोस्" ---------- */

function nova_ask_box( $post = null ) {
	$post = get_post( $post );
	if ( ! nova_opt( 'ai_chat' ) ) { return ''; }
	$qs = array( 'यो समाचारको मुख्य कुरा के हो?', 'यसले आम मानिसलाई के असर गर्छ?', 'यसको पृष्ठभूमि के हो?' );
	$h  = '<section class="nv-ask" data-ask="' . (int) $post->ID . '">';
	$h .= '<div class="nv-ask__h"><span class="nv-ai-orb">' . nova_icon( 'spark', 18 ) . '</span><div><h2>यो समाचारबारे सोध्नुहोस्</h2><p>' . ( nova_ai_ready() ? 'AI ले यही समाचारका आधारमा जवाफ दिन्छ।' : 'समाचारभित्रका मिल्दा वाक्य खोजेर जवाफ दिइन्छ।' ) . '</p></div></div>';
	$h .= '<div class="nv-ask__log" data-ask-log aria-live="polite"></div><div class="nv-ask__chips">';
	foreach ( $qs as $q ) { $h .= '<button type="button" data-ask-q>' . esc_html( $q ) . '</button>'; }
	$h .= '</div><form class="nv-ask__form" data-ask-form><input type="text" name="q" maxlength="300" placeholder="आफ्नो प्रश्न लेख्नुहोस्…" aria-label="प्रश्न" required><button type="submit" aria-label="पठाउनुहोस्">' . nova_icon( 'send', 18 ) . '</button></form>';
	return $h . '</section>';
}

/* ---------- प्रतिक्रिया इमोजी ---------- */

function nova_reaction_types() {
	static $out = null;
	if ( null !== $out ) { return $out; }
	$keys = array( 'happy', 'love', 'wow', 'sad', 'angry', 'r6', 'r7', 'r8' );
	$out  = array();
	$raw  = function_exists( 'bdn_tool_on' ) && bdn_tool_on( 'reactions' ) ? (string) nova_opt( 'react_labels' ) : '';
	foreach ( array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\n/', $raw ) ) ) ) as $i => $line ) {
		if ( ! isset( $keys[ $i ] ) ) { break; }
		$p = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( '' !== $p[0] ) { $out[ $keys[ $i ] ] = array( $p[0], $p[1] ?? '' ); }
	}
	if ( count( $out ) < 2 ) {
		$out = array( 'happy' => array( '😊', 'खुसी' ), 'love' => array( '😍', 'मन पर्‍यो' ), 'wow' => array( '😮', 'अचम्म' ), 'sad' => array( '😢', 'दुःखी' ), 'angry' => array( '😠', 'आक्रोशित' ) );
	}
	return $out;
}

function nova_reactions( $post = null ) {
	if ( ! nova_opt( 's_reactions' ) ) { return ''; }
	$post   = get_post( $post );
	$counts = get_post_meta( $post->ID, 'nova_reacts', true );
	$counts = is_array( $counts ) ? $counts : array();
	$total  = array_sum( $counts );
	$h = '<section class="nv-react" data-react="' . (int) $post->ID . '"><h2 class="nv-react__h">यो समाचार पढेर तपाईंलाई कस्तो लाग्यो?</h2><div class="nv-react__row">';
	foreach ( nova_reaction_types() as $k => $r ) {
		$n   = isset( $counts[ $k ] ) ? (int) $counts[ $k ] : 0;
		$pct = $total ? round( $n * 100 / $total ) : 0;
		$h  .= '<button type="button" class="nv-react__b" data-r="' . esc_attr( $k ) . '" style="--p:' . (int) $pct . '%"><span class="nv-react__e">' . $r[0] . '</span><span class="nv-react__l">' . esc_html( $r[1] ) . '</span><b data-n>' . esc_html( nova_digits( $n ) ) . '</b></button>';
	}
	return $h . '</div></section>';
}

/* ---------- लेखक बाकस ---------- */

function nova_author_box( $post = null ) {
	if ( ! nova_opt( 's_author_box' ) ) { return ''; }
	$post     = get_post( $post );
	$reporter = nova_meta( $post->ID, 'reporter' );
	if ( $reporter ) {
		return '<section class="nv-abox">' . nova_avatar_initials( $reporter, 64 ) . '<div><span class="nv-abox__k">संवाददाता</span><h2 class="nv-abox__n">' . esc_html( $reporter ) . '</h2>' . ( nova_meta( $post->ID, 'location' ) ? '<p>' . esc_html( nova_meta( $post->ID, 'location' ) ) . '</p>' : '' ) . '</div></section>';
	}
	$a   = (int) $post->post_author;
	$bio = get_the_author_meta( 'description', $a );
	$des = get_the_author_meta( 'nova_designation', $a );
	$h   = '<section class="nv-abox">' . get_avatar( $a, 64 ) . '<div><span class="nv-abox__k">' . esc_html( $des ? $des : 'लेखक' ) . '</span><h2 class="nv-abox__n"><a href="' . esc_url( get_author_posts_url( $a ) ) . '">' . esc_html( get_the_author_meta( 'display_name', $a ) ) . '</a></h2>';
	if ( $bio ) { $h .= '<p>' . esc_html( $bio ) . '</p>'; }
	return (string) apply_filters( 'nova_author_box_html', $h . '</div></section>', $post );
}

/* ---------- सम्बन्धित ---------- */

function nova_related( $post = null ) {
	if ( ! nova_opt( 's_related' ) ) { return ''; }
	$post = get_post( $post );
	$n    = (int) nova_opt( 's_related_count' );
	$tags = wp_get_post_tags( $post->ID, array( 'fields' => 'ids' ) );
	$args = array( 'posts_per_page' => $n, 'post__not_in' => array( $post->ID ), 'no_found_rows' => true, 'ignore_sticky_posts' => true );
	$posts = array();
	if ( $tags ) { $posts = get_posts( array_merge( $args, array( 'tag__in' => $tags ) ) ); }
	if ( count( $posts ) < $n ) {
		$args['posts_per_page'] = $n - count( $posts );
		$args['post__not_in']   = array_merge( array( $post->ID ), wp_list_pluck( $posts, 'ID' ) );
		$args['category__in']   = wp_get_post_categories( $post->ID );
		$posts = array_merge( $posts, get_posts( $args ) );
	}
	if ( ! $posts ) { return ''; }
	$GLOBALS['nova_related_ids'] = wp_list_pluck( $posts, 'ID' );
	$h = '<section class="nv-related">' . nova_sec_head( 'सम्बन्धित समाचार' ) . '<div class="nv-grid nv-grid--4">';
	foreach ( $posts as $p ) { $h .= nova_card( $p, 'std', array( 'size' => 'nova-md' ) ); }
	return $h . '</div></section>';
}

/* ---------- अघिल्लो / अर्को ---------- */

function nova_prev_next() {
	if ( ! nova_opt( 's_prev_next' ) ) { return ''; }
	$prev = get_previous_post( true );
	$next = get_next_post( true );
	if ( ! $prev && ! $next ) { return ''; }
	$h = '<nav class="nv-pn" aria-label="अघिल्लो र अर्को समाचार">';
	if ( $prev ) { $h .= '<a class="nv-pn__a" href="' . esc_url( get_permalink( $prev ) ) . '"><span>' . nova_icon( 'arrow-left', 15 ) . 'अघिल्लो</span><b>' . esc_html( get_the_title( $prev ) ) . '</b></a>'; } else { $h .= '<span></span>'; }
	if ( $next ) { $h .= '<a class="nv-pn__a nv-pn__a--n" href="' . esc_url( get_permalink( $next ) ) . '"><span>अर्को' . nova_icon( 'arrow', 15 ) . '</span><b>' . esc_html( get_the_title( $next ) ) . '</b></a>'; }
	return $h . '</nav>';
}

/* ---------- पेजिनेसन ---------- */

function nova_pagination() {
	global $wp_query;
	if ( $wp_query->max_num_pages < 2 ) { return; }
	$links = paginate_links( array(
		'type'      => 'array',
		'mid_size'  => 1,
		'prev_text' => nova_icon( 'arrow-left', 16 ) . '<span class="screen-reader-text">अघिल्लो</span>',
		'next_text' => '<span class="screen-reader-text">अर्को</span>' . nova_icon( 'arrow', 16 ),
	) );
	if ( ! $links ) { return; }
	echo '<nav class="nv-pages" aria-label="पेजहरू">';
	foreach ( $links as $l ) { echo preg_replace_callback( '/>(\d+)</', function ( $m ) { return '>' . nova_digits( $m[1] ) . '<'; }, $l ); } // phpcs:ignore
	echo '</nav>';
	if ( nova_opt( 'archive_loadmore' ) && get_next_posts_link() ) {
		echo '<div class="nv-more-wrap"><button type="button" class="nv-btn nv-btn--ghost" data-loadmore="' . esc_url( get_next_posts_page_link() ) . '">थप समाचार ' . nova_icon( 'down', 16 ) . '</button></div>';
	}
}

/* ---------- साइडबार ---------- */

function nova_sidebar( $id = 'sidebar-1' ) {
	echo '<aside class="nv-side" aria-label="साइडबार"><div class="nv-side__in">';
	echo nova_ad( 'sidebar' ); // phpcs:ignore
	if ( is_active_sidebar( $id ) ) {
		dynamic_sidebar( $id );
	} else {
		nova_default_sidebar();
	}
	echo '</div></aside>';
}

/** विजेट नराखेको बेला देखिने साइडबार */
function nova_default_sidebar() {
	the_widget( 'Nova_Tabs_Widget', array( 'count' => 6 ), array( 'before_widget' => '<section class="nv-widget">', 'after_widget' => '</section>', 'before_title' => '<h2 class="nv-widget__title"><span>', 'after_title' => '</span></h2>' ) );
	if ( nova_opt( 'forex' ) ) {
		the_widget( 'Nova_Forex_Widget', array( 'title' => 'विनिमय दर', 'limit' => 6 ), array( 'before_widget' => '<section class="nv-widget">', 'after_widget' => '</section>', 'before_title' => '<h2 class="nv-widget__title"><span>', 'after_title' => '</span></h2>' ) );
	}
}

/* ---------- फोनको ड्रअर, तलको बार, खोज ---------- */

function nova_drawer() {
	echo '<div class="nv-drawer" id="nv-drawer" hidden><div class="nv-drawer__bg" data-drawer-close></div><div class="nv-drawer__panel" role="dialog" aria-modal="true" aria-label="मेनु">';
	echo '<div class="nv-drawer__h">' . nova_logo() . '<button type="button" class="nv-ibtn" data-drawer-close aria-label="बन्द">' . nova_icon( 'close' ) . '</button></div>'; // phpcs:ignore
	echo '<form class="nv-drawer__search" role="search" action="' . esc_url( home_url( '/' ) ) . '"><input type="search" name="s" placeholder="समाचार खोज्नुहोस्…" aria-label="खोज">' . nova_icon( 'search', 18 ) . '</form>';
	$loc = has_nav_menu( 'mobile' ) ? 'mobile' : ( has_nav_menu( 'primary' ) ? 'primary' : '' );
	if ( $loc ) {
		wp_nav_menu( array( 'theme_location' => $loc, 'container' => 'nav', 'container_class' => 'nv-drawer__nav', 'container_aria_label' => 'फोन मेनु', 'depth' => 2, 'fallback_cb' => false ) );
	}
	if ( has_nav_menu( 'top' ) ) {
		wp_nav_menu( array( 'theme_location' => 'top', 'container' => 'nav', 'container_class' => 'nv-drawer__sub', 'depth' => 1, 'fallback_cb' => false ) );
	}
	echo nova_social_links( 'nv-social nv-social--drawer', 18 ); // phpcs:ignore
	echo '</div></div>';
}

function nova_bottom_bar() {
	if ( ! nova_opt( 'bottom_bar' ) ) { return; }
	$ai    = nova_page_with( 'nova_ai_chat' );
	$saved = nova_page_with( 'nova_saved' );
	echo '<nav class="nv-bb" aria-label="एप बार">';
	echo '<a href="' . esc_url( home_url( '/' ) ) . '"' . ( is_front_page() ? ' aria-current="page"' : '' ) . '>' . nova_icon( 'home' ) . '<span>गृह</span></a>';
	echo '<button type="button" data-drawer>' . nova_icon( 'grid' ) . '<span>श्रेणी</span></button>';
	echo '<button type="button" class="nv-bb__ai" ' . ( $ai ? 'data-href="' . esc_url( $ai ) . '"' : 'data-open-brief' ) . '>' . nova_icon( 'spark' ) . '<span>AI</span></button>';
	echo '<button type="button" data-open-search>' . nova_icon( 'search' ) . '<span>खोज</span></button>';
	echo '<a href="' . esc_url( $saved ? $saved : home_url( '/' ) ) . '">' . nova_icon( 'bookmark' ) . '<span>सेभ</span></a>';
	echo '</nav>';
}

function nova_search_palette() {
	echo '<div class="nv-pal" data-pal hidden><div class="nv-pal__bg" data-pal-close></div><div class="nv-pal__box" role="dialog" aria-modal="true" aria-label="खोज">';
	echo '<form class="nv-pal__f" action="' . esc_url( home_url( '/' ) ) . '" role="search">' . nova_icon( 'search', 20 ) . '<input type="search" name="s" autocomplete="off" placeholder="समाचार, विषय वा व्यक्ति खोज्नुहोस्…" aria-label="खोज" data-pal-input><kbd>Esc</kbd></form>';
	echo '<div class="nv-pal__res" data-pal-res></div>';
	echo '<div class="nv-pal__foot"><span>↑↓ छान्नुहोस् · ↵ खोल्नुहोस्</span>';
	if ( nova_opt( 'ai_assistant' ) && nova_page_with( 'nova_ai_chat' ) ) {
		echo '<a href="' . esc_url( nova_page_with( 'nova_ai_chat' ) ) . '" data-pal-ai>' . nova_icon( 'spark', 14 ) . 'AI सहायकलाई सोध्नुहोस्</a>';
	}
	echo '</div></div></div>';
}

/** AI ब्रिफिङ पप-अप (हेडर बटन) */
function nova_brief_modal() {
	if ( ! nova_opt( 'show_ai_btn' ) && ! nova_opt( 'bottom_bar' ) ) { return; }
	echo '<div class="nv-modal" data-brief-modal hidden><div class="nv-modal__bg" data-brief-close></div><div class="nv-modal__box" role="dialog" aria-modal="true" aria-label="AI ब्रिफिङ"><button type="button" class="nv-ibtn nv-modal__x" data-brief-close aria-label="बन्द">' . nova_icon( 'close' ) . '</button><div class="nv-brief" data-brief-target></div></div></div>';
}

/* ---------- समाचार पेजको शीर्ष भाग ---------- */

function nova_single_head( $post = null, $tools = true ) {
	$post = get_post( $post );
	$cat  = nova_primary_cat( $post );
	$h    = '<header class="nv-ahead">';
	if ( nova_opt( 's_breadcrumb' ) ) { $h .= nova_breadcrumb(); }
	$h .= '<div class="nv-ahead__chips">';
	if ( nova_meta( $post->ID, 'live' ) ) { $h .= '<span class="nv-flag nv-flag--live"><i></i>LIVE</span>'; }
	elseif ( nova_meta( $post->ID, 'breaking' ) ) { $h .= '<span class="nv-flag">ब्रेकिङ</span>'; }
	if ( $cat ) { $h .= '<a class="nv-chip" style="--c:' . esc_attr( nova_cat_color( $cat ) ) . '" href="' . esc_url( get_category_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>'; }
	$h .= '</div>';
	if ( $sh = nova_meta( $post->ID, 'shoulder' ) ) { $h .= '<p class="nv-ahead__shoulder">' . esc_html( $sh ) . '</p>'; }
	$h .= '<h1 class="nv-ahead__title">' . nova_title( $post ) . '</h1>';
	$sub = nova_meta( $post->ID, 'subtitle' );
	if ( ! $sub && has_excerpt( $post ) ) { $sub = get_the_excerpt( $post ); }
	if ( $sub ) { $h .= '<p class="nv-ahead__sub">' . esc_html( $sub ) . '</p>'; }
	$h .= nova_article_meta( $post );
	if ( $tools ) { $h .= nova_article_tools( $post ); }
	return $h . '</header>';
}

/** मुख्य फोटो वा भिडियो */
function nova_single_media( $post = null, $size = 'nova-xl' ) {
	$post  = get_post( $post );
	$video = nova_meta( $post->ID, 'video' );
	if ( $video ) {
		$embed = wp_oembed_get( $video );
		if ( $embed ) { return '<figure class="nv-amedia nv-amedia--video"><div class="nv-embed">' . $embed . '</div></figure>'; }
		if ( preg_match( '/\.(mp4|webm|m3u8)(\?|$)/i', $video ) ) {
			return '<figure class="nv-amedia nv-amedia--video"><video controls playsinline preload="metadata" src="' . esc_url( $video ) . '"' . ( has_post_thumbnail( $post ) ? ' poster="' . esc_url( get_the_post_thumbnail_url( $post, $size ) ) . '"' : '' ) . '></video></figure>';
		}
	}
	if ( ! has_post_thumbnail( $post ) ) { return ''; }
	$tid     = get_post_thumbnail_id( $post );
	$caption = wp_get_attachment_caption( $tid );
	$credit  = nova_meta( $post->ID, 'credit' );
	$h  = '<figure class="nv-amedia">' . wp_get_attachment_image( $tid, $size, false, array( 'class' => 'nv-amedia__img', 'loading' => 'eager', 'fetchpriority' => 'high', 'alt' => esc_attr( get_the_title( $post ) ) ) );
	if ( $caption || $credit ) {
		$h .= '<figcaption>' . esc_html( $caption ) . ( $credit ? ' <span class="nv-credit-tag">' . nova_icon( 'image', 13 ) . esc_html( $credit ) . '</span>' : '' ) . '</figcaption>';
	}
	return $h . '</figure>';
}

/** सोही श्रेणीका थप (सूची) */
function nova_more_from_cat( $post = null ) {
	if ( ! nova_opt( 's_more_cat' ) ) { return ''; }
	$post = get_post( $post );
	$cat  = nova_primary_cat( $post );
	if ( ! $cat ) { return ''; }
	$skip  = array_merge( array( $post->ID ), isset( $GLOBALS['nova_related_ids'] ) ? (array) $GLOBALS['nova_related_ids'] : array() );
	$posts = get_posts( array( 'cat' => $cat->term_id, 'posts_per_page' => 6, 'post__not_in' => $skip, 'no_found_rows' => true, 'ignore_sticky_posts' => true ) );
	if ( count( $posts ) < 2 ) { return ''; }
	$h = '<section class="nv-morecat">' . nova_sec_head( $cat->name . ': थप समाचार', get_category_link( $cat ) ) . '<div class="nv-grid nv-grid--3 nv-grid--rows">';
	foreach ( $posts as $p ) { $h .= nova_card( $p, 'row', array( 'size' => 'nova-sm', 'chip' => false ) ); }
	return $h . '</div></section>';
}

/* ---------- आर्काइभ सूची ---------- */

function nova_archive_items( $layout = null ) {
	$layout = $layout ? $layout : nova_opt( 'archive_layout' );
	$cols   = (int) nova_opt( 'archive_cols' );
	$paged  = max( 1, (int) get_query_var( 'paged' ) );
	if ( ! have_posts() ) {
		echo '<div class="nv-empty">' . nova_icon( 'search', 32 ) . '<h2>केही भेटिएन</h2><p>अर्को शब्दले खोज्नुहोस् वा गृहपृष्ठमा फर्कनुहोस्।</p>' . get_search_form( array( 'echo' => false ) ) . '</div>';
		return;
	}
	echo '<div class="nv-arch nv-arch--' . esc_attr( $layout ) . ' nv-cols-' . (int) $cols . '" data-items>';
	$i = 0;
	while ( have_posts() ) {
		the_post();
		$p = get_post();
		if ( 'magazine' === $layout && 0 === $i && 1 === $paged ) {
			echo nova_card( $p, 'lead', array( 'excerpt' => 40, 'size' => 'nova-lg', 'h' => 'h2', 'eager' => true, 'shoulder' => true ) ); // phpcs:ignore
		} elseif ( 'list' === $layout ) {
			echo nova_card( $p, 'list', array( 'excerpt' => 30, 'size' => 'nova-md', 'h' => 'h2' ) ); // phpcs:ignore
		} else {
			echo nova_card( $p, 'std', array( 'excerpt' => 'magazine' === $layout ? 18 : false, 'size' => 'nova-md', 'h' => 'h2' ) ); // phpcs:ignore
		}
		$i++;
	}
	echo '</div>';
}

/** आर्काइभको शीर्ष भाग */
function nova_archive_hero( $title, $kicker = '', $desc = '', $color = '', $extra = '' ) {
	$h  = '<section class="nv-ahero"' . ( $color ? ' style="--c:' . esc_attr( $color ) . '"' : '' ) . '><div class="nv-wrap nv-ahero__in">';
	$h .= nova_breadcrumb();
	if ( $kicker ) { $h .= '<span class="nv-ahero__k">' . esc_html( $kicker ) . '</span>'; }
	$h .= '<h1 class="nv-ahero__t">' . esc_html( $title ) . '</h1>';
	if ( $desc ) { $h .= '<div class="nv-ahero__d">' . wp_kses_post( wpautop( $desc ) ) . '</div>'; }
	$h .= $extra;
	return $h . '</div></section>';
}

/* ---------- प्रतिक्रियाको डिजाइन ---------- */

function nova_comment( $comment, $args, $depth ) {
	$tag = 'div' === $args['style'] ? 'div' : 'li';
	$ts  = strtotime( $comment->comment_date_gmt . ' UTC' );
	echo '<' . $tag . ' id="comment-' . (int) $comment->comment_ID . '" '; comment_class( $comment->comment_parent ? 'nv-child' : '', $comment ); echo '>';
	echo '<article class="nv-cm">';
	echo '<div class="nv-cm__ava">' . nova_avatar_initials( get_comment_author( $comment ), 44 ) . '</div>';
	echo '<div class="nv-cm__h"><b>' . esc_html( get_comment_author( $comment ) ) . '</b><time datetime="' . esc_attr( gmdate( 'c', $ts ) ) . '">' . esc_html( ( time() - $ts ) < DAY_IN_SECONDS ? nova_time_ago( $ts ) : nova_datetime( $ts ) ) . '</time></div>';
	echo '<div class="nv-cm__t">';
	if ( '0' === $comment->comment_approved ) { echo '<p class="nv-cm__mod">तपाईंको प्रतिक्रिया स्वीकृतिको प्रतीक्षामा छ।</p>'; }
	comment_text( $comment );
	echo '</div><div class="nv-cm__r">';
	comment_reply_link( array_merge( $args, array( 'reply_text' => 'जवाफ दिनुहोस्', 'depth' => $depth, 'max_depth' => $args['max_depth'] ) ), $comment );
	echo '</div></article>';
}
