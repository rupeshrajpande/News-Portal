<?php
/**
 * थिम सेटअप हब: ड्यासबोर्ड · डिजाइन · साइट · थिम विकल्प · समाचार मिलाउने · गति · सेटअप · जडान (लाइसेन्स)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function bdn_hub_tabs() {
	return array(
		'dashboard'  => array( 'ड्यासबोर्ड', 'Dashboard', '🏠', 'bdn-hub' ),
		'design'     => array( 'डिजाइन', 'Design', '🎨', 'bdn-hub-design' ),
		'site'       => array( 'साइट', 'Site', '🛠️', 'bdn-hub-site' ),
		'options'    => array( 'थिम विकल्प', 'Options', '🖌️', 'bdn-hub-options' ),
		'organize'   => array( 'समाचार मिलाउने', 'Organize', '🔀', 'bdn-hub-organize' ),
		'speed'      => array( 'गति', 'Speed', '⚡', 'bdn-hub-speed' ),
		'setup'      => array( 'सेटअप', 'Setup', '🔧', 'bdn-hub-setup' ),
		'connection' => array( 'जडान', 'License', '🔑', 'bdn-hub-connection' ),
	);
}

add_action( 'admin_menu', function () {
	$cb = 'bdn_hub_page';
	add_menu_page( 'थिम सेटअप', 'थिम सेटअप / Setup', 'manage_options', 'bdn-hub', $cb, 'dashicons-admin-generic', 81 );
	$sub = array( 'dashboard' => 'Dashboard', 'design' => 'डिजाइन / Design', 'site' => 'Site Settings', 'options' => 'थिम विकल्प', 'organize' => 'Organize Posts', 'speed' => 'गति / Speed', 'setup' => 'Easy Setup', 'connection' => 'लाइसेन्स / License' );
	foreach ( bdn_hub_tabs() as $k => $t ) { add_submenu_page( 'bdn-hub', $t[0] . ' / ' . $t[1], $sub[ $k ], 'manage_options', $t[3], $cb ); }
}, 15 );

add_filter( 'admin_body_class', function ( $c ) {
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
	return 0 === strpos( $pg, 'bdn-hub' ) ? $c . ' bdn-hub-page' : $c;
} );

add_action( 'admin_enqueue_scripts', function () {
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
	if ( 0 !== strpos( $pg, 'bdn-hub' ) ) { return; }
	wp_enqueue_media();
	wp_enqueue_script( 'bdn-hub', NOVA_URI . '/assets/js/hub.js', array( 'jquery' ), nova_asset_ver( 'assets/js/hub.js' ), true );
	wp_localize_script( 'bdn-hub', 'BDN_HUB', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'bdn_hub' ), 'home' => home_url( '/' ), 'settings' => bdn_hub_settings_index() ) );
}, 30 );

function bdn_hub_current() {
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : 'bdn-hub'; // phpcs:ignore
	$tb = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore
	if ( $tb && isset( bdn_hub_tabs()[ $tb ] ) ) { return $tb; }
	foreach ( bdn_hub_tabs() as $k => $t ) { if ( $t[3] === $pg ) { return $k; } }
	return 'dashboard';
}

function bdn_hub_page() {
	$cur  = bdn_hub_current();
	$l    = bdn_license();
	$plan = bdn_license_plan();
	$live = 'valid' === $l['status'] || ( defined( 'BDN_LICENSE_DEV' ) && BDN_LICENSE_DEV );
	echo '<div class="wrap bdn-hub">';
	echo '<div class="bdn-hub__top"><div class="bdn-hub__brand"><span class="bdn-hub__logo">'.bdn_identity_mark().'</span><div><b>'.esc_html(bdn_identity_name()).'</b><small>v' . esc_html( NOVA_VERSION ) . '</small></div></div><div class="bdn-hub__acts"><span class="bdn-pill' . ( $live ? ' is-live' : '' ) . '"><i></i>' . ( $live ? 'लाइभ / Live' : 'Free' ) . '</span><a class="bdn-ico" href="' . esc_url( home_url( '/' ) ) . '" target="_blank" title="साइट हेर्नुहोस्">↗</a><button type="button" class="bdn-ico" data-hub-search-open title="सेटिङ खोज्नुहोस्">⌕</button><a class="bdn-ico" href="' . esc_url( admin_url( 'admin.php?page=bdn-tools' ) ) . '" title="सबै टुल्स">🧰</a></div></div>';
	echo '<nav class="bdn-hub__tabs">';
	foreach ( bdn_hub_tabs() as $k => $t ) { echo '<a class="' . ( $k === $cur ? 'is-on' : '' ) . '" href="' . esc_url( admin_url( 'admin.php?page=' . $t[3] ) ) . '"><span>' . esc_html( $t[2] ) . '</span>' . esc_html( $t[0] . ' / ' . $t[1] ) . '</a>'; }
	echo '</nav>';
	if ( isset( $_GET['bdn_msg'] ) ) { echo '<div class="bdn-hub__msg">' . esc_html( sanitize_text_field( wp_unslash( $_GET['bdn_msg'] ) ) ) . '</div>'; } // phpcs:ignore
	call_user_func( 'bdn_hub_tab_' . $cur );
	echo '<div class="bdn-hub__search" data-hub-search hidden><div class="bdn-hub__sbox"><input type="search" placeholder="' . esc_attr( 'थिमका ' . nova_digits_force( count( bdn_hub_settings_index() ) ) . ' सेटिङ खोज्नुहोस्… (रंग, फुटर, लोगो)' ) . '" data-hub-q><div data-hub-results></div><button type="button" class="bdn-ico" data-hub-search-close>✕</button></div></div>';
	echo '<p class="bdn-hub__foot"><span>'.esc_html(bdn_identity_name()).' · '.bdn_identity_credit().'</span><span>' . esc_html( bdn_license_plans()[ $plan ][0] ) . '</span></p></div>';
}

/** खोजका लागि सबै सेटिङको सूची */
function bdn_hub_settings_index() {
	static $idx = null;
	if ( null !== $idx ) { return $idx; }
	$idx = array();
	foreach ( nova_schema() as $tab => $t ) {
		foreach ( $t['groups'] as $g => $fields ) {
			$target=array('अक्षर (फन्ट)'=>'typeface','आकार र शैली'=>'style','ब्याकअप'=>'backup')[$g]??$tab;
			foreach ( $fields as $f ) { if ( ! empty( $f[2] ) ) { $idx[] = array( $f[2], $t['title'] . ' › ' . $g, admin_url( 'admin.php?page=nova&focus=' . $f[0] . '#' . $target ), str_replace( '_', ' ', $f[0] ) ); } }
		}
	}
	foreach ( bdn_site_fields() as $g => $fields ) { foreach ( $fields as $f ) { $idx[] = array( $f[2], 'साइट › ' . $g, admin_url( 'admin.php?page=bdn-hub-site#f-' . $f[0] ), str_replace( '_', ' ', ltrim( $f[0], '_' ) ) ); } }
	foreach ( bdn_tools() as $k => $t ) {
		if(!bdn_tool_on($k)){ $idx[]=array($t[0],'फिचर',admin_url('admin.php?page=bdn-tools#module-'.$k)); continue; }
		foreach ( bdn_fields( $k ) as $g => $fields ) { foreach ( $fields as $f ) { $idx[] = array( $f[2], $t[0] . ' › ' . $g, bdn_tool_link( $k ), str_replace( '_', ' ', $f[0] ) ); } }
		$idx[] = array( $t[0], 'टुल', bdn_tool_link( $k ) ? bdn_tool_link( $k ) : admin_url( 'admin.php?page=bdn-tools' ) );
	}
	return $idx;
}

/** तयारी जाँच (सेटअप ट्याब र ड्यासबोर्डको गोलो) */
function bdn_hub_health() {
	global $wpdb;
	$l      = bdn_license();
	$c      = array();
	$c[]    = array( 'valid' === $l['status'] || ( defined( 'BDN_LICENSE_DEV' ) && BDN_LICENSE_DEV ) ? 'ok' : 'warn', 'लाइसेन्स जडान', 'valid' === $l['status'] ? 'सक्रिय · ' . ( $l['last_ms'] ? $l['last_ms'] . ' ms' : '' ) : 'लाइसेन्स key राखेपछि Pro टुल्स र अपडेट खुल्छन्।', admin_url( 'admin.php?page=bdn-hub-connection' ) );
	$c[]    = array( 'ok', 'डिजाइन सक्रिय', 'पाठकले BDN Theme देखिरहेका छन्।', '' );
	$perm   = (string) get_option( 'permalink_structure' );
	$c[]    = array( $perm ? 'ok' : 'bad', 'Clean web addresses', $perm ? 'प्रयोगमा: ' . $perm : 'अहिले ?p=123 जस्ता लिंक छन्।', 'auto:permalink' );
	$locs   = get_nav_menu_locations();
	$set    = count( array_filter( $locs ) );
	$c[]    = array( ! empty( $locs['primary'] ) ? 'ok' : 'warn', 'मेनु', ! empty( $locs['primary'] ) ? 'मुख्य मेनु राखिएको छ (' . $set . '/' . count( get_registered_nav_menus() ) . ' ठाउँ)।' : 'मुख्य मेनु छैन।', 'auto:menus' );
	$imgs   = get_posts( array( 'post_type' => 'attachment', 'post_mime_type' => 'image', 'posts_per_page' => 15, 'post_status' => 'inherit', 'fields' => 'ids' ) );
	$miss   = 0;
	foreach ( $imgs as $aid ) { $m = wp_get_attachment_metadata( $aid ); if ( empty( $m['sizes']['nova-md'] ) && ! empty( $m['width'] ) && $m['width'] > 720 ) { $miss++; } }
	$c[]    = array( $miss ? 'warn' : 'ok', 'थिमका फोटो साइज', $miss ? 'हालका ' . $miss . ' फोटोमा थिमका साइज छैनन्।' : 'हालका फोटोमा सबै साइज छन्।', 'auto:images' );
	if ( function_exists( 'bdn_cache_stats' ) ) {
		$other = bdn_cache_other_plugin();
		$st    = bdn_cache_stats();
		$c[]   = array( $other || bdn_cache_enabled() ? 'ok' : 'warn', 'पेज क्यास', $other ? $other . ' ले क्यास गरिरहेको छ।' : ( bdn_cache_enabled() ? bdn_n( $st['files'] ) . ' पेज तयार · आज ' . bdn_n( $st['builds'] ) . ' पटक बन्यो' : 'बन्द छ — पाठकले हरेक पटक पेज बन्न कुर्नुपर्छ।' ), admin_url( 'admin.php?page=bdn-hub-speed' ) );
	}
	$op  = function_exists( 'opcache_get_status' ) ? @opcache_get_status( false ) : false; // phpcs:ignore
	$c[] = array( ! empty( $op['opcache_enabled'] ) ? 'ok' : 'warn', 'PHP OPcache', ! empty( $op['opcache_enabled'] ) ? 'खुला: PHP कोड एक पटक मात्र compile हुन्छ।' : 'बन्द: होस्टिङलाई OPcache खोल्न भन्नुहोस्।', '' );
	$c[] = array( wp_using_ext_object_cache() ? 'ok' : 'info', 'Object cache', wp_using_ext_object_cache() ? 'Redis/Memcached चलिरहेको छ।' : 'छैन (वैकल्पिक): होस्टिङको Redis ले अझ छिटो बनाउँछ।', '' );
	$https = 0 === strpos( home_url(), 'https://' );
	$c[] = array( $https ? 'ok' : 'bad', 'HTTPS', $https ? 'SSL छ।' : 'SSL छैन — PWA र Push चल्दैनन्।', admin_url( 'options-general.php' ) );
	$c[] = array( version_compare( PHP_VERSION, '8.0', '>=' ) ? 'ok' : 'warn', 'PHP ' . PHP_VERSION, version_compare( PHP_VERSION, '8.0', '>=' ) ? 'राम्रो।' : 'PHP 8.1+ मा लैजानुहोस्।', '' );
	$tz  = wp_timezone_string();
	$c[] = array( in_array( $tz, array( 'Asia/Kathmandu', 'Asia/Katmandu', '+05:45' ), true ) ? 'ok' : 'warn', 'समय क्षेत्र', $tz, 'auto:timezone' );
	$c[] = array( get_option( 'nova_demo_ids' ) || wp_count_posts()->publish > 5 ? 'ok' : 'info', 'सामग्री', bdn_n( wp_count_posts()->publish ) . ' समाचार प्रकाशित।', admin_url( 'admin.php?page=nova-demo' ) );
	return $c;
}

function bdn_hub_card_open( $title, $icon = '', $right = '' ) {
	echo '<section class="bdn-hc"><div class="bdn-hc__h"><h2>' . ( $icon ? '<span>' . esc_html( $icon ) . '</span>' : '' ) . esc_html( $title ) . '</h2>' . $right . '</div>'; // phpcs:ignore
}
function bdn_hub_card_close() { echo '</section>'; }

function bdn_hub_preview( $title = 'तपाईंको साइट अहिले / Your site right now' ) {
	bdn_hub_card_open( $title, '👁', '<div class="bdn-dev"><button type="button" class="is-on" data-pv="100%" title="कम्प्युटर">🖥</button><button type="button" data-pv="390px" title="फोन">📱</button><button type="button" data-pv-reload title="रिफ्रेस">⟳</button><a href="' . esc_url( home_url( '/' ) ) . '" target="_blank" title="नयाँ ट्याब">↗</a></div>' );
	echo '<div class="bdn-browser"><div class="bdn-browser__bar"><i></i><i></i><i></i><span>' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ) . '</span></div><div class="bdn-browser__view"><iframe data-pv-frame loading="lazy" src="' . esc_url( add_query_arg( 'bdn_frame', '1', home_url( '/' ) ) ) . '" title="पूर्वावलोकन"></iframe></div></div>';
	bdn_hub_card_close();
}

/* ======================= ड्यासबोर्ड ======================= */
function bdn_hub_tab_dashboard() {
	$u     = wp_get_current_user();
	$h     = (int) wp_date( 'G' );
	$greet = $h < 11 ? 'शुभ प्रभात' : ( $h < 16 ? 'शुभ दिन' : ( $h < 20 ? 'शुभ सन्ध्या' : 'शुभ रात्री' ) );
	$hc    = bdn_hub_health();
	$ok    = count( array_filter( $hc, function ( $x ) { return 'ok' === $x[0] || 'info' === $x[0]; } ) );
	$pct   = (int) round( $ok * 100 / max( 1, count( $hc ) ) );
	if ( function_exists( 'bdn_payment_banner' ) ) { echo bdn_payment_banner(); } // phpcs:ignore
	$preset = nova_presets()[ nova_opt( 'preset' ) ]['name'] ?? 'आफ्नै';
	$saved  = (int) get_option( 'bdn_opts_saved' );
	echo '<div class="bdn-hero2"><div><span class="bdn-hero2__g">' . esc_html( $greet . ', ' . $u->display_name . ' · ' . nova_bs_string( time(), true ) ) . '</span><h1>' . esc_html( get_bloginfo( 'name' ) ) . '</h1><p>' . esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) . ' · डिजाइन: ' . $preset . ( $saved ? ' · मिलाइएको ' . bdn_ago( $saved ) : '' ) ) . '</p><div class="bdn-hero2__b"><a class="bdn-b bdn-b--p" href="' . esc_url( admin_url( 'admin.php?page=bdn-hub-design' ) ) . '">🎨 डिजाइन मिलाउने / Design</a><a class="bdn-b" href="' . esc_url( admin_url( 'post-new.php' ) ) . '">✎ समाचार लेख्ने / Write</a><a class="bdn-b" href="' . esc_url( admin_url( 'admin.php?page=bdn-hub-site' ) ) . '">🖌 लोगो र रङ / Logo &amp; colours</a><a class="bdn-b" href="' . esc_url( home_url( '/' ) ) . '" target="_blank">↗ साइट हेर्ने / View site</a></div></div>';
	echo '<a class="bdn-ring2" href="' . esc_url( admin_url( 'admin.php?page=bdn-hub-setup' ) ) . '"><span class="bdn-ring2__c" style="--p:' . (int) $pct . '"><b>' . esc_html( bdn_n( $pct ) ) . '%</b></span><span><b>सेटअप / Setup</b><small>' . esc_html( bdn_n( $ok ) . '/' . bdn_n( count( $hc ) ) ) . ' ठीक — ' . ( $ok < count( $hc ) ? 'बाँकी मिलाउनुहोस् →' : 'सबै तयार ✓' ) . '</small></span></a></div>';

	$posts  = wp_count_posts();
	$pages  = wp_count_posts( 'page' );
	$images = (int) ( wp_count_attachments( 'image' )->{'image/jpeg'} ?? 0 );
	foreach ( (array) wp_count_attachments() as $mime => $n ) { if ( 0 === strpos( $mime, 'image/' ) && 'image/jpeg' !== $mime ) { $images += (int) $n; } }
	$cm     = wp_count_comments();
	$stats  = array(
		array( '📌', bdn_n( $posts->publish ), 'समाचार / Posts', 'सबै प्रकाशित' . ( $posts->draft ? ' · ' . bdn_n( $posts->draft ) . ' मस्यौदा' : '' ), admin_url( 'edit.php' ) ),
		array( '📄', bdn_n( $pages->publish ), 'पेज / Pages', '', admin_url( 'edit.php?post_type=page' ) ),
		array( '📁', bdn_n( wp_count_terms( array( 'taxonomy' => 'category' ) ) ), 'श्रेणी / Categories', '', admin_url( 'edit-tags.php?taxonomy=category' ) ),
		array( '🏷', bdn_n( wp_count_terms( array( 'taxonomy' => 'post_tag' ) ) ), 'ट्याग / Tags', '', admin_url( 'edit-tags.php?taxonomy=post_tag' ) ),
		array( '🖼', bdn_n( $images ), 'फोटो / Images', '', admin_url( 'upload.php' ) ),
		array( '💬', bdn_n( $cm->moderated ), 'हेर्न बाँकी प्रतिक्रिया / To review', bdn_n( $cm->approved ) . ' स्वीकृत / approved', admin_url( 'edit-comments.php?comment_status=moderated' ) ),
	);
	echo '<div class="bdn-stats2">';
	foreach ( $stats as $s ) { echo '<a class="bdn-st2" href="' . esc_url( $s[4] ) . '"><span>' . esc_html( $s[0] ) . '</span><b>' . esc_html( $s[1] ) . '</b><em>' . esc_html( $s[2] ) . '</em>' . ( $s[3] ? '<small>' . esc_html( $s[3] ) . '</small>' : '' ) . '</a>'; }
	echo '</div>';
	bdn_hub_preview();

	bdn_hub_card_open( 'पछिल्ला समाचार / Latest posts', '📰', '<a class="bdn-b bdn-b--s" href="' . esc_url( admin_url( 'edit.php' ) ) . '">सबै / All posts</a>' );
	echo '<ul class="bdn-lp">';
	foreach ( get_posts( array( 'posts_per_page' => 6, 'post_status' => array( 'publish', 'future', 'draft' ) ) ) as $p ) {
		$c = nova_primary_cat( $p );
		echo '<li>' . ( has_post_thumbnail( $p ) ? get_the_post_thumbnail( $p, 'thumbnail' ) : '<span class="bdn-lp__ph">📝</span>' ) . '<div><a href="' . esc_url( get_edit_post_link( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a><small>' . esc_html( ( $c ? $c->name . ' · ' : '' ) . ( 'publish' === $p->post_status ? bdn_ago( get_post_time( 'U', true, $p ) ) : bdn_status_label( $p->post_status ) ) . ' · ' . bdn_n( nova_views( $p->ID ) ) . ' पढाइ' ) . '</small></div><a class="bdn-ico" href="' . esc_url( get_permalink( $p ) ) . '" target="_blank" title="हेर्नुहोस्">👁</a></li>';
	}
	echo '</ul>';
	bdn_hub_card_close();

	bdn_hub_card_open( 'छिटो काम / Quick actions', '⭐' );
	$qa = array(
		array( '🖌', 'साइट सेटिङ / Site', 'लोगो, आइकन, रङ', admin_url( 'admin.php?page=bdn-hub-site' ) ),
		array( '🔀', 'समाचार मिलाउने', 'श्रेणीबीच सार्ने / Move', admin_url( 'admin.php?page=bdn-hub-organize' ) ),
		array( '✏️', 'Customizer', bdn_n( count( bdn_hub_settings_index() ) ) . ' लाइभ विकल्प / live options', admin_url( 'customize.php?autofocus[panel]=bdn_theme' ) ),
		array( '☰', 'मेनु / Menus', bdn_n( count( get_registered_nav_menus() ) ) . ' ठाउँ / locations', admin_url( 'nav-menus.php' ) ),
		array( '▦', 'विजेट / Widgets', bdn_n( count( $GLOBALS['wp_registered_sidebars'] ) ) . ' क्षेत्र / areas', admin_url( 'widgets.php' ) ),
		array( '⤴', 'फोटो राख्ने / Upload', 'फोटो र फाइल', admin_url( 'media-new.php' ) ),
		array( '📁', 'श्रेणी / Categories', 'थप्ने वा नाम बदल्ने', admin_url( 'edit-tags.php?taxonomy=category' ) ),
		array( '⚙', 'सजिलो सेटअप / Setup', 'एक क्लिकमा / One click', admin_url( 'admin.php?page=bdn-hub-setup' ) ),
	);
	echo '<div class="bdn-qa">';
	foreach ( $qa as $q ) { echo '<a href="' . esc_url( $q[3] ) . '"><span>' . esc_html( $q[0] ) . '</span><b>' . esc_html( $q[1] ) . '</b><small>' . esc_html( $q[2] ) . '</small></a>'; }
	echo '</div>';
	bdn_hub_card_close();

	bdn_hub_card_open( 'साइटको अवस्था / Site health', '💚' );
	echo '<ul class="bdn-health">';
	foreach ( array_slice( $hc, 0, 6 ) as $x ) { echo '<li class="is-' . esc_attr( $x[0] ) . '"><i></i><b>' . esc_html( $x[1] ) . ':</b> ' . esc_html( $x[2] ) . '</li>'; }
	echo '</ul><p><a class="bdn-b bdn-b--s" href="' . esc_url( admin_url( 'admin.php?page=bdn-hub-setup' ) ) . '">पूरा जाँच हेर्ने</a> <a class="bdn-b bdn-b--s" href="' . esc_url( admin_url( 'admin.php?page=bdn-hub-connection' ) ) . '">⟳ अपडेट जाँच्ने / Check for updates</a></p>';
	bdn_hub_card_close();
}

/* ======================= डिजाइन ======================= */
function bdn_hub_tab_design() {
	echo '<div class="bdn-hub__intro"><h2>तपाईंको साइट, तपाईंको डिजाइन <small>Your site, your design</small></h2><p>यहाँ बदलेको कुरा तपाईंको साइटमा मात्र लाग्छ। Whatever you change here applies only to your own site.</p></div>';
	$big = array(
		array( '🏠', 'गृहपृष्ठ / Homepage', 'खण्ड थप्ने, हटाउने, तानेर क्रम मिलाउने। श्रेणी, डिजाइन, रंग र विज्ञापन आफ्नै।', admin_url( 'admin.php?page=nova#home' ) ),
		array( '🔝', 'हेडर / Header', 'हेडरको डिजाइन, लोगो, मेनु बार, ब्रेकिङ पट्टी र मोबाइलका बटन।', admin_url( 'admin.php?page=nova#header' ) ),
		array( '⬇️', 'फुटर / Footer', 'फुटरको डिजाइन, स्तम्भ, विजेट वा मेनु, copyright र फोन/कम्प्युटर।', admin_url( 'admin.php?page=nova#footer' ) ),
	);
	echo '<div class="bdn-big3">';
	foreach ( $big as $b ) { echo '<a href="' . esc_url( $b[3] ) . '"><span>' . esc_html( $b[0] ) . '</span><b>' . esc_html( $b[1] ) . '</b><p>' . esc_html( $b[2] ) . '</p><em>मिलाउनुहोस् →</em></a>'; }
	echo '</div>';
	$items = array(
		array( '🧩', 'तयारी डिजाइन / Demo', 'एक क्लिकमा पूरै डिजाइन', admin_url( 'admin.php?page=nova-demo' ) ),
		array( '🎨', 'रंग / Colors', 'साइटका सबै रंग', admin_url( 'admin.php?page=nova#design' ) ),
		array( 'A', 'फन्ट / Fonts', 'अक्षर र साइज', admin_url( 'customize.php?autofocus[section]=bdn_design' ) ),
		array( '✦', 'शैली / Style', 'कार्ड, बटन, कुना', admin_url( 'admin.php?page=bdn-studio' ) ),
		array( '📄', 'समाचार पेज / Article', 'समाचार कसरी देखिने', admin_url( 'admin.php?page=nova#single' ) ),
		array( '📁', 'श्रेणी पेज / Category', 'श्रेणीको डिजाइन', admin_url( 'admin.php?page=nova#archive' ) ),
		array( '⚙', 'सामान्य / General', 'लोगो, मिति, साइट', admin_url( 'admin.php?page=nova#general' ) ),
		array( '🔗', 'सामाजिक / Social', 'Facebook, YouTube', admin_url( 'admin.php?page=bdn-hub-site#f-s_facebook' ) ),
		array( '🔔', 'पुस सूचना / Push', 'सूचना on/off', admin_url( bdn_tool_on( 'push' ) ? 'admin.php?page=bdn-push' : 'admin.php?page=bdn-tools' ) ),
		array( '☰', 'मेनु / Menus', 'कुन ठाउँमा कुन मेनु', admin_url( 'nav-menus.php' ) ),
		array( '▦', 'विजेट / Widgets', 'साइडबार र फुटरका विजेट', admin_url( 'widgets.php' ) ),
		array( '✏️', 'लाइभ प्रिभ्यू / Live Customizer', 'बदल्दै हेर्दै जाने', admin_url( 'customize.php?autofocus[panel]=bdn_theme' ) ),
		array( '📚', 'डिजाइन लाइब्रेरी', '६ तयारी गृहपृष्ठ लेआउट', admin_url( 'admin.php?page=bdn-library' ) ),
		array( '🖼', 'पोस्टर स्टुडियो', 'समाचारबाट सामाजिक पोस्टर', admin_url( 'admin.php?page=bdn-poster' ) ),
	);
	echo '<div class="bdn-list2">';
	foreach ( $items as $i ) { echo '<a href="' . esc_url( $i[3] ) . '"><span>' . esc_html( $i[0] ) . '</span><div><b>' . esc_html( $i[1] ) . '</b><small>' . esc_html( $i[2] ) . '</small></div></a>'; }
	echo '</div>';
	bdn_hub_preview();
}

/* ======================= साइट ======================= */
function bdn_hub_tab_site() {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="bdn-siteform"><input type="hidden" name="action" value="bdn_hub_site">';
	wp_nonce_field( 'bdn_hub_site' );
	$icons = array( 'Your brand' => '🪪', 'समाचार र Google' => '📰', 'एडिटर र पढाइ' => '✍️', 'Social links' => '🔗' );
	foreach ( bdn_site_fields() as $g => $fields ) {
		bdn_hub_card_open( $g, $icons[ $g ] ?? '•' );
		echo '<div class="bdn-fields' . ( 'Your brand' === $g ? ' bdn-fields--brand' : '' ) . '">';
		foreach ( $fields as $f ) {
			echo '<div class="bdn-field bdn-field--' . esc_attr( $f[1] ) . '" id="f-' . esc_attr( $f[0] ) . '">';
			nova_admin_field( $f, bdn_site_value( $f[0] ) );
			echo '</div>';
		}
		echo '</div>';
		bdn_hub_card_close();
	}
	echo '<div class="bdn-savebar"><button class="bdn-b bdn-b--p">✓ Save changes</button><a class="bdn-b" href="' . esc_url( admin_url( 'customize.php?autofocus[panel]=bdn_theme' ) ) . '">✏️ Advanced: live Customizer</a></div></form>';

	echo '<div class="bdn-hc bdn-hc--search"><input type="search" placeholder="' . esc_attr( 'Search ' . count( bdn_hub_settings_index() ) . ' theme settings… (e.g. colour, footer, logo)' ) . '" data-hub-inline-q><div data-hub-inline-results></div></div>';
	echo '<div class="bdn-acc">';
	foreach ( nova_schema() as $tab => $t ) {
		$n = 0;
		foreach ( $t['groups'] as $fields ) { $n += count( $fields ); }
		echo '<details><summary><span>🖌</span><div><b>' . esc_html( $t['title'] ) . '</b><small>BDN Theme</small></div><em>' . esc_html( bdn_n( $n ) ) . '</em></summary><div class="bdn-acc__b">';
		foreach ( $t['groups'] as $g => $fields ) {
			echo '<p><b>' . esc_html( $g ) . ':</b> ';
			$names = array();
			foreach ( $fields as $f ) { if ( $f[2] ) { $names[] = '<a href="' . esc_url( admin_url( 'admin.php?page=nova&focus=' . $f[0] . '#' . $tab ) ) . '">' . esc_html( $f[2] ) . '</a>'; } }
			echo implode( ' · ', $names ) . '</p>'; // phpcs:ignore
		}
		echo '<a class="bdn-b bdn-b--s" href="' . esc_url( admin_url( 'admin.php?page=nova#' . $tab ) ) . '">यो खण्ड खोल्नुहोस् →</a></div></details>';
	}
	echo '</div>';
	bdn_hub_card_open( 'थप सेटिङ पेज / More settings pages', '🗂' );
	echo '<p class="bdn-muted">थिम र यसका टुल्सका सेटिङ पेज — तपाईंकै मान, यही साइटमा सुरक्षित।</p><div class="bdn-chips">';
	global $submenu;
	$seen = array();
	foreach ( array( 'bdn', 'bdn-design', 'bdn-newsroom', 'bdn-engage', 'bdn-marketing', 'bdn-security' ) as $parent ) {
		foreach ( (array) ( $submenu[ $parent ] ?? array() ) as $it ) {
			$slug = $it[2];
			if ( isset( $seen[ $slug ] ) ) { continue; }
			$seen[ $slug ] = 1;
			$url = false !== strpos( $slug, '.php' ) ? admin_url( $slug ) : admin_url( 'admin.php?page=' . $slug );
			echo '<a href="' . esc_url( $url ) . '">' . esc_html( wp_strip_all_tags( $it[0] ) ) . '</a>';
		}
	}
	foreach ( array( 'bdn_story', 'bdn_team', 'bdn_broadcast', 'bdn_epaper', 'bdn_poll', 'bdn_ad' ) as $pt ) {
		if ( post_type_exists( $pt ) ) { echo '<a href="' . esc_url( admin_url( 'edit.php?post_type=' . $pt ) ) . '">' . esc_html( get_post_type_object( $pt )->labels->name ) . '</a>'; }
	}
	echo '</div>';
	bdn_hub_card_close();
}

/* ======================= थिम विकल्प ======================= */
function bdn_hub_tab_options() {
	bdn_hub_card_open( 'Theme options', '🖌️', '<a class="bdn-b bdn-b--p" href="' . esc_url( admin_url( 'customize.php?autofocus[panel]=bdn_theme' ) ) . '">✏️ Open Customizer</a>' );
	echo '<p class="bdn-muted">सबै विकल्प BDN Theme Customizer मा साइटको लाइभ पूर्वावलोकनसहित खुल्छन्। Everything opens in the Customizer with a live preview of your site.</p>';
	bdn_hub_card_close();
	echo '<div class="bdn-hc"><h3 class="bdn-cap">BDN THEME</h3><div class="bdn-optcards">';
	$skip = array( 'sections', 'presets', 'aitest', 'aiusage', 'backup', 'secret' );
	foreach ( nova_schema() as $tab => $t ) {
		$n = 0;
		foreach ( $t['groups'] as $fields ) { foreach ( $fields as $f ) { if ( ! in_array( $f[1], $skip, true ) ) { $n++; } } }
		echo '<a href="' . esc_url( admin_url( 'customize.php?autofocus[section]=bdn_' . $tab ) ) . '"><span>⇅</span><b>' . esc_html( $t['title'] ) . '</b><small>' . esc_html( bdn_n( $n ) ) . ' options</small></a>';
	}
	echo '</div></div>';
}

/* ======================= समाचार मिलाउने ======================= */
function bdn_hub_term_options( $with_new = false ) {
	$o = '<option value="">— छान्नुहोस् / choose —</option><optgroup label="श्रेणी / Categories">';
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $c ) { $o .= '<option value="category:' . (int) $c->term_id . '">' . esc_html( $c->name . ' (' . $c->count . ')' ) . '</option>'; }
	$o .= '</optgroup><optgroup label="ट्याग / Tags">';
	foreach ( get_tags( array( 'hide_empty' => false, 'number' => 400 ) ) as $t ) { $o .= '<option value="post_tag:' . (int) $t->term_id . '">' . esc_html( $t->name . ' (' . $t->count . ')' ) . '</option>'; }
	$o .= '</optgroup>';
	if ( $with_new ) { $o .= '<optgroup label="नयाँ"><option value="new:category">उही नामको नयाँ श्रेणी / A new category with the same name</option></optgroup>'; }
	return $o;
}

function bdn_hub_tab_organize() {
	echo '<div class="bdn-grid2 bdn-grid2--hub">';
	bdn_hub_card_open( 'समाचार श्रेणी र ट्यागबीच सार्ने / Shift posts', '🔀' );
	echo '<form class="bdn-shift" data-shift><div class="bdn-shift__r"><label><small>यहाँबाट / Move posts from</small><select name="from" required>' . bdn_hub_term_options() . '</select></label><span>→</span><label><small>यहाँ / to</small><select name="to" required>' . bdn_hub_term_options( true ) . '</select></label></div>'; // phpcs:ignore
	echo '<div class="bdn-seg"><label><input type="radio" name="mode" value="move" checked><span>Move — सार्ने</span></label><label><input type="radio" name="mode" value="copy"><span>Copy — दुवैमा राख्ने</span></label><label><input type="radio" name="mode" value="delete"><span>Move &amp; delete old — सारेर पुरानो मेटाउने</span></label></div>';
	echo '<button class="bdn-b bdn-b--p" type="submit">🔀 Shift posts</button><div class="bdn-prog" data-shift-prog hidden><i></i><span></span></div><p class="bdn-muted">सुझाव: ट्यागलाई श्रेणी बनाउन बायाँ ट्याग र दायाँ "उही नामको नयाँ श्रेणी" छानेर "Move &amp; delete old" गर्नुहोस्। धेरै समाचार भए २०० को समूहमा हुन्छ।</p></form>';
	bdn_hub_card_close();
	bdn_hub_card_open( 'मिलाउने अरू तरिका / More ways to organise', '🔧' );
	echo '<div class="bdn-qa bdn-qa--2"><a href="' . esc_url( admin_url( 'edit.php' ) ) . '"><span>✏️</span><b>Bulk edit posts</b><small>समाचार छान्नुहोस् → Bulk actions → Edit</small></a><a href="' . esc_url( admin_url( 'upload.php' ) ) . '"><span>🖼</span><b>Media Library</b><small>सबै फोटो</small></a><a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=category' ) ) . '"><span>📁</span><b>Categories</b><small>नाम बदल्ने, मिलाउने</small></a><a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=post_tag' ) ) . '"><span>🏷</span><b>Tags</b><small>नाम बदल्ने वा मेटाउने</small></a></div>';
	bdn_hub_card_close();
	echo '</div>';
}

add_action( 'wp_ajax_bdn_shift', function () {
	check_ajax_referer( 'bdn_hub', 'nonce' );
	if ( ! current_user_can( 'manage_categories' ) || ! current_user_can( 'edit_others_posts' ) ) { wp_send_json_error( 'अनुमति छैन।' ); }
	$from = explode( ':', sanitize_text_field( wp_unslash( $_POST['from'] ?? '' ) ) );
	$to   = explode( ':', sanitize_text_field( wp_unslash( $_POST['to'] ?? '' ) ) );
	$mode = sanitize_key( wp_unslash( $_POST['mode'] ?? 'move' ) );
	if ( count( $from ) !== 2 || count( $to ) !== 2 || ! in_array( $from[0], array( 'category', 'post_tag' ), true ) ) { wp_send_json_error( 'दुवैतिर छान्नुहोस्।' ); }
	$ft = get_term( (int) $from[1], $from[0] );
	if ( ! $ft || is_wp_error( $ft ) ) { wp_send_json_error( 'स्रोत भेटिएन।' ); }
	if ( 'new' === $to[0] ) {
		$ex = get_term_by( 'name', $ft->name, 'category' );
		$id = $ex ? $ex->term_id : wp_insert_term( $ft->name, 'category', array( 'slug' => 'post_tag' === $ft->taxonomy ? $ft->slug : $ft->slug . '-2' ) );
		if ( is_wp_error( $id ) ) { wp_send_json_error( $id->get_error_message() ); }
		$to = array( 'category', is_array( $id ) ? $id['term_id'] : $id );
	}
	if ( ! in_array( $to[0], array( 'category', 'post_tag' ), true ) ) { wp_send_json_error( 'गन्तव्य मिलेन।' ); }
	$tt = get_term( (int) $to[1], $to[0] );
	if ( ! $tt || is_wp_error( $tt ) || ( $tt->term_id === $ft->term_id && $tt->taxonomy === $ft->taxonomy ) ) { wp_send_json_error( 'गन्तव्य मिलेन।' ); }
	$done  = (int) ( $_POST['done'] ?? 0 );
	$ids   = get_posts( array( 'post_type' => 'post', 'post_status' => 'any', 'posts_per_page' => 200, 'fields' => 'ids', 'offset' => 'copy' === $mode ? $done : 0, 'tax_query' => array( array( 'taxonomy' => $ft->taxonomy, 'field' => 'term_id', 'terms' => $ft->term_id, 'include_children' => false ) ) ) );
	foreach ( $ids as $pid ) {
		wp_set_object_terms( $pid, array( (int) $tt->term_id ), $tt->taxonomy, true );
		if ( 'copy' !== $mode ) {
			wp_remove_object_terms( $pid, (int) $ft->term_id, $ft->taxonomy );
			if ( 'category' === $ft->taxonomy && ! wp_get_post_categories( $pid ) ) { wp_set_post_categories( $pid, array( (int) $tt->term_id ) ); }
		}
		clean_post_cache( $pid );
	}
	$more = 200 === count( $ids );
	if ( ! $more && 'delete' === $mode && ! ( 'category' === $ft->taxonomy && (int) get_option( 'default_category' ) === (int) $ft->term_id ) ) { wp_delete_term( $ft->term_id, $ft->taxonomy ); }
	if ( ! $more ) {
		bdn_log( 'activity', 'समाचार सारियो: ' . $ft->name . ' → ' . $tt->name . ' (' . $mode . ')' );
		if ( function_exists( 'bdn_cache_purge_all' ) ) { bdn_cache_purge_all(); }
	}
	wp_send_json_success( array( 'n' => count( $ids ), 'more' => $more, 'to' => $tt->taxonomy . ':' . $tt->term_id, 'label' => $tt->name ) );
} );

/* ======================= गति ======================= */
bdn_fields( 'cache', array(
	'पेज क्यास' => array(
		array( 'cache_on', 'toggle', 'पेज क्यास खुला', 'लगइन नभएका पाठकलाई तयारी पेज। LiteSpeed/WP Rocket जस्ता प्लगइन भए यो आफैँ बन्द हुन्छ।' ),
		array( 'cache_ttl', 'select', 'पेज कति बेर ताजा मान्ने / Keep pages fresh for', 'त्यसपछि पुरानो पेज तुरुन्त देखाइन्छ र पृष्ठभूमिमा नयाँ बन्छ। लगइन भएका र Customizer पूर्वावलोकन कहिल्यै क्यास हुँदैनन्।', array( '3' => '३ मिनेट (धेरै ब्रेकिङ)', '10' => 'Recommended (१० मिनेट)', '30' => '३० मिनेट', '60' => '१ घण्टा', '360' => '६ घण्टा' ) ),
		array( 'cache_mobile', 'toggle', 'फोनका लागि छुट्टै पेज', 'फोन र कम्प्युटरमा फरक सामग्री देखाउँदा मात्र।' ),
		array( 'cache_exclude', 'textarea', 'क्यास नगर्ने पेज (URL को भाग, एक लाइनमा एक)', 'जस्तै: /cart, /my-account' ),
	),
) );

function bdn_hub_tab_speed() {
	$st    = function_exists( 'bdn_cache_stats' ) ? bdn_cache_stats() : array( 'files' => 0, 'size' => 0, 'fresh' => 0, 'builds' => 0, 'purges' => 0 );
	$other = function_exists( 'bdn_cache_other_plugin' ) ? bdn_cache_other_plugin() : '';
	$assets = glob( NOVA_DIR . '/assets/{css,js,img,fonts}/*', GLOB_BRACE );
	$asz   = 0;
	foreach ( (array) $assets as $a ) { $asz += (int) @filesize( $a ); } // phpcs:ignore
	echo '<div class="bdn-stats2 bdn-stats2--4">';
	echo '<div class="bdn-st2"><span>⚡</span><b>' . esc_html( bdn_n( $st['files'] ) ) . '</b><em>पेज यहीँ तयार / Pages saved here</em><small>' . esc_html( size_format( $st['size'] ) . ' · ' . bdn_n( $st['fresh'] ) . ' ताजा' ) . '</small></div>';
	echo '<div class="bdn-st2"><span>⏱</span><b>' . esc_html( bdn_n( (int) nova_opt( 'cache_ttl' ) ) ) . ' मिनेट</b><em>पेज ताजा रहन्छ / Pages stay fresh</em><small>त्यसपछि चुपचाप नयाँ</small></div>';
	echo '<div class="bdn-st2"><span>🗂</span><b>' . esc_html( bdn_n( count( (array) $assets ) ) ) . '</b><em>थिमका फाइल / Theme files</em><small>' . esc_html( size_format( $asz ) ) . '</small></div>';
	echo '<div class="bdn-st2"><span>🛠</span><b>' . esc_html( bdn_n( $st['builds'] ) ) . '</b><em>आज नयाँ बनेका पेज</em><small>' . esc_html( bdn_n( $st['purges'] ) ) . ' पटक सफा गरियो</small></div></div>';
	echo '<div class="bdn-grid2 bdn-grid2--hub">';
	bdn_hub_card_open( 'Speed settings', '⚡' );
	if ( $other ) { echo '<p class="bdn-note">' . esc_html( $other ) . ' सक्रिय भएकाले थिमको पेज क्यास बन्द छ (दुई क्यास एकैचोटि राम्रो हुँदैन)। "सबै क्यास सफा" बटनले ' . esc_html( $other ) . ' नै सफा गर्छ।</p>'; }
	if ( ! bdn_tool_on( 'cache' ) ) { echo '<p class="bdn-note">पेज क्यास टुल ' . ( bdn_tool_licensed( 'cache' ) ? 'बन्द छ — टुल्स पेजबाट खोल्नुहोस्।' : 'तपाईंको लाइसेन्स प्लानमा छैन।' ) . '</p>'; }
	echo '<p class="bdn-muted">पाठकले पेज सिधै यही साइटबाट तयारी अवस्थामा पाउँछन्। पुरानो भएको पेज तुरुन्त देखाइन्छ र पृष्ठभूमिमा नयाँ बन्छ — कसैले कुर्नु पर्दैन। समाचार प्रकाशन वा सम्पादन गर्दा सम्बन्धित पेज आफैँ ताजा हुन्छन्।</p>';
	bdn_settings_form( 'cache' );
	bdn_hub_card_close();
	bdn_hub_card_open( 'Tools', '🧰' );
	echo '<p><a class="bdn-b" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_purge' ), 'bdn_purge' ) ) . '">🗑 Clear page cache — सबै क्यास सफा</a></p><p><button type="button" class="bdn-b" data-speedtest>⏱ Test home page speed — गृहपृष्ठको गति जाँच</button></p><div data-speedtest-out class="bdn-muted"></div>';
	echo '<p class="bdn-muted">सफा गरेपछि पाठक आउँदै जाँदा पेज एक-एक गरी फेरि बन्छन्। हरेक पेजको <code>X-BDN-Cache</code> header ले HIT (तयारी), STALE (तयारी, पृष्ठभूमिमा ताजा हुँदै) वा MISS (भर्खर बनेको) देखाउँछ।</p>';
	echo '<p><a class="bdn-b bdn-b--s" href="' . esc_url( admin_url( 'admin.php?page=bdn-control' ) ) . '">अरू गति सेटिङ (embed, heartbeat, jQuery migrate) →</a></p>';
	bdn_hub_card_close();
	echo '</div>';
}

/* ======================= सेटअप ======================= */
function bdn_hub_tab_setup() {
	bdn_hub_card_open( 'One-click Auto Setup', '🪄' );
	echo '<p class="bdn-muted">फेरि चलाउँदा पनि सुरक्षित — तपाईंले आफैँ मिलाएका कुरा जस्ताको तस्तै रहन्छन्।</p><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_autosetup">';
	wp_nonce_field( 'bdn_autosetup' );
	$opts = array(
		'permalink' => array( 'Clean web addresses', '?p=123 को सट्टा /post-name/ लिंक (अहिले सादा लिंक भए मात्र)।' ),
		'menus'     => array( 'मेनु आफैँ बनाउने / Create menus', 'खाली मेनु ठाउँमा मुख्य श्रेणी र पेजबाट मेनु।' ),
		'look'      => array( 'थिमको डेमो लुक / Use the demo look', 'डेमोका रंग र गृहपृष्ठ लेआउट (तपाईंकै श्रेणीसहित)। सम्पर्क विवरण र कुञ्जी कहिल्यै बदलिँदैनन्।' ),
		'images'    => array( 'फोटो तयार / Prepare images', 'अघि अपलोड भएका फोटोमा थिमका साइज (पृष्ठभूमिमा)।' ),
		'timezone'  => array( 'समय क्षेत्र काठमाडौं', 'Asia/Kathmandu (+०५:४५)।' ),
		'pages'     => array( 'चाहिने पेज बनाउने', 'सम्पर्क, राशिफल, पात्रो, ई-पेपर लगायत नभएका पेज।' ),
	);
	echo '<div class="bdn-checks2">';
	$fresh = ! get_option( 'bdn_opts_saved' ); // डेमो लुक: सेटिङ कहिल्यै नबदलेको साइटमा मात्र पूर्वनिर्धारित रूपमा छानिन्छ
	foreach ( $opts as $k => $o ) { echo '<label><input type="checkbox" name="do[]" value="' . esc_attr( $k ) . '"' . ( 'look' !== $k || $fresh ? ' checked' : '' ) . '><span><b>' . esc_html( $o[0] ) . '</b><small>' . esc_html( $o[1] ) . ( 'look' === $k ? ' गृहपृष्ठको अहिलेको लेआउटको ब्याकअप राखिन्छ।' : '' ) . '</small></span></label>'; }
	echo '</div><button class="bdn-b bdn-b--p">✓ Run Auto Setup</button></form>';
	bdn_hub_card_close();
	bdn_hub_card_open( 'Health check', '💚' );
	echo '<ul class="bdn-hlist">';
	foreach ( bdn_hub_health() as $x ) {
		$act = '';
		if ( $x[3] && 'ok' !== $x[0] ) {
			$act = 0 === strpos( $x[3], 'auto:' )
				? '<a class="bdn-b bdn-b--s" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_autosetup&only=' . substr( $x[3], 5 ) ), 'bdn_autosetup' ) ) . '">मिलाउने / Fix</a>'
				: '<a class="bdn-b bdn-b--s" href="' . esc_url( $x[3] ) . '">मिलाउने / Fix</a>';
		}
		echo '<li class="is-' . esc_attr( $x[0] ) . '"><i>' . ( 'ok' === $x[0] ? '✓' : ( 'info' === $x[0] ? 'i' : '!' ) ) . '</i><div><b>' . esc_html( $x[1] ) . '</b><small>' . esc_html( $x[2] ) . '</small></div>' . $act . '</li>'; // phpcs:ignore
	}
	echo '</ul>';
	bdn_hub_card_close();
}

add_action( 'admin_post_bdn_autosetup', function () {
	check_admin_referer( 'bdn_autosetup' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$do   = isset( $_GET['only'] ) ? array( sanitize_key( wp_unslash( $_GET['only'] ) ) ) : array_map( 'sanitize_key', (array) wp_unslash( $_POST['do'] ?? array() ) ); // phpcs:ignore
	$done = array();
	if ( in_array( 'permalink', $do, true ) && ! get_option( 'permalink_structure' ) ) {
		update_option( 'permalink_structure', '/%postname%/' );
		flush_rewrite_rules();
		$done[] = 'सुन्दर URL';
	}
	if ( in_array( 'timezone', $do, true ) ) { update_option( 'timezone_string', 'Asia/Kathmandu' ); $done[] = 'समय क्षेत्र'; }
	if ( in_array( 'menus', $do, true ) ) { $n = bdn_auto_menus(); if ( $n ) { $done[] = $n . ' मेनु'; } }
	if ( in_array( 'look', $do, true ) && function_exists( 'bdn_library_resolve' ) ) {
		if ( ! nova_opt( 'preset' ) || 'classic' === nova_opt( 'preset' ) ) { nova_apply_preset( 'classic' ); }
		if ( ! get_option( 'bdn_home_backup' ) ) { update_option( 'bdn_home_backup', (string) nova_opt( 'home_sections' ), false ); }
		nova_update_opts( array( 'home_sections' => wp_json_encode( bdn_library_resolve( bdn_library_sets()['portal'][2] ) ) ) );
		$done[] = 'डेमो लुक (पुरानो गृहपृष्ठ डिजाइन लाइब्रेरीबाट फर्काउन सकिन्छ)';
	}
	if ( in_array( 'images', $do, true ) ) {
		update_option( 'bdn_regen_cursor', 0, false );
		if ( ! wp_next_scheduled( 'bdn_regen_images' ) ) { wp_schedule_single_event( time() + 5, 'bdn_regen_images' ); }
		$done[] = 'फोटो (पृष्ठभूमिमा)';
	}
	if ( in_array( 'pages', $do, true ) && function_exists( 'bdn_ready_pages' ) ) {
		$n = 0;
		foreach ( bdn_ready_pages() as $sc => $p ) {
			if ( ( $p[2] && ! bdn_tool_on( $p[2] ) ) ) { continue; }
			delete_transient( 'nova_pg_' . $sc );
			if ( nova_page_with( $sc ) ) { continue; }
			$id = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $p[0], 'post_content' => '<!-- wp:shortcode -->' . $p[1] . '<!-- /wp:shortcode -->', 'comment_status' => 'closed' ) );
			if ( $id && ! is_wp_error( $id ) ) { update_post_meta( $id, '_wp_page_template', 'page-templates/full-width.php' ); $n++; }
			delete_transient( 'nova_pg_' . $sc );
		}
		if ( $n ) { $done[] = $n . ' पेज'; }
	}
	bdn_log( 'activity', 'Auto Setup: ' . implode( ', ', $done ) );
	if ( function_exists( 'bdn_cache_purge_all' ) ) { bdn_cache_purge_all(); }
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-hub-setup&bdn_msg=' . rawurlencode( $done ? 'भयो: ' . implode( ', ', $done ) . '।' : 'केही बदल्नु परेन — सबै पहिल्यै मिलेको छ।' ) ) );
	exit;
} );

/** खाली मेनु ठाउँमा मेनु बनाउने */
function bdn_auto_menus() {
	$locs = get_nav_menu_locations();
	$made = 0;
	$cats = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'number' => 8, 'exclude' => array( (int) get_option( 'default_category' ) ), 'hide_empty' => true ) );
	$plan = array(
		'primary'  => array( 'मुख्य मेनु', 'cats' ),
		'footer_1' => array( 'फुटर: श्रेणी', 'cats' ),
		'top'      => array( 'माथिल्लो मेनु', 'pages' ),
		'footer_2' => array( 'फुटर: पेज', 'pages' ),
		'mobile'   => array( 'मोबाइल मेनु', 'cats' ),
	);
	$registered = get_registered_nav_menus();
	foreach ( $plan as $loc => $p ) {
		if ( ! isset( $registered[ $loc ] ) || ! empty( $locs[ $loc ] ) ) { continue; }
		$name = $p[0] . ' (स्वतः)';
		$m    = wp_get_nav_menu_object( $name );
		$mid  = $m ? $m->term_id : wp_create_nav_menu( $name );
		if ( is_wp_error( $mid ) ) { continue; }
		if ( ! $m ) {
			if ( 'cats' === $p[1] ) {
				foreach ( $cats as $c ) { wp_update_nav_menu_item( $mid, 0, array( 'menu-item-title' => $c->name, 'menu-item-object' => 'category', 'menu-item-object-id' => $c->term_id, 'menu-item-type' => 'taxonomy', 'menu-item-status' => 'publish' ) ); }
			} else {
				foreach ( get_pages( array( 'number' => 7, 'sort_column' => 'menu_order,post_title' ) ) as $pg ) {
					if ( (int) get_option( 'page_on_front' ) === $pg->ID ) { continue; }
					wp_update_nav_menu_item( $mid, 0, array( 'menu-item-title' => $pg->post_title, 'menu-item-object' => 'page', 'menu-item-object-id' => $pg->ID, 'menu-item-type' => 'post_type', 'menu-item-status' => 'publish' ) );
				}
			}
		}
		$locs[ $loc ] = $mid;
		$made++;
	}
	if ( $made ) { set_theme_mod( 'nav_menu_locations', $locs ); }
	return $made;
}

/* पृष्ठभूमिमा फोटो साइज */
add_action( 'bdn_regen_images', function () {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$cur = (int) get_option( 'bdn_regen_cursor', 0 );
	global $wpdb;
	$ids = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type='attachment' AND post_mime_type LIKE 'image/%%' AND ID > %d ORDER BY ID ASC LIMIT 15", $cur ) ); // phpcs:ignore
	foreach ( $ids as $aid ) {
		$f = get_attached_file( $aid );
		$m = wp_get_attachment_metadata( $aid );
		if ( $f && file_exists( $f ) && ( empty( $m['sizes']['nova-md'] ) || empty( $m['sizes']['nova-sm'] ) ) ) {
			wp_update_attachment_metadata( $aid, wp_generate_attachment_metadata( $aid, $f ) );
		}
		update_option( 'bdn_regen_cursor', (int) $aid, false );
	}
	if ( count( $ids ) >= 15 ) { wp_schedule_single_event( time() + 10, 'bdn_regen_images' ); }
} );

/* ======================= जडान (लाइसेन्स) ======================= */
function bdn_hub_tab_connection() {
	$l     = bdn_license();
	$plan  = bdn_license_plan();
	$valid = 'valid' === $l['status'];
	$dev   = defined( 'BDN_LICENSE_DEV' ) && BDN_LICENSE_DEV;
	echo '<section class="bdn-hc bdn-conn' . ( $valid || $dev ? ' is-ok' : '' ) . '"><div class="bdn-conn__h"><span class="bdn-hub__logo">🔑</span><div><b>' . ( $dev ? 'विकास मोड (BDN_LICENSE_DEV)' : ( $valid ? 'BDN लाइसेन्स सर्भरसँग जोडिएको' : 'लाइसेन्स सक्रिय छैन' ) ) . '</b><small>' . ( $valid ? 'तपाईंको डिजाइन र सुविधा सुरक्षित रूपमा आउँछन्। तपाईंका समाचार यो साइटबाट कतै जाँदैनन्।' : 'Best Design Nepal बाट पाएको लाइसेन्स key तल राख्नुहोस्।' ) . '</small></div>';
	if ( $l['key'] ) { echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_license"><input type="hidden" name="do" value="check">' . wp_nonce_field( 'bdn_license', '_wpnonce', true, false ) . '<button class="bdn-b bdn-b--p">✓ Test connection</button></form>'; } // phpcs:ignore
	echo '</div>';
	if ( $l['key'] ) {
		$cells = array(
			array( 'STATUS', $valid ? 'Live' : ucfirst( $l['status'] ), $l['error'] ? $l['error'] : '' ),
			array( 'RESPONSE TIME', $l['last_ms'] ? bdn_n( $l['last_ms'] ) . ' ms' : '—', $l['last_check'] ? bdn_ago( $l['last_check'] ) : '' ),
			array( 'DESIGN RELEASE', $l['latest'] ? 'v' . $l['latest'] : 'v' . NOVA_VERSION, $l['latest'] && version_compare( $l['latest'], NOVA_VERSION, '>' ) ? 'नयाँ संस्करण उपलब्ध!' : ( $l['release_date'] ? 'प्रकाशित ' . $l['release_date'] : 'अद्यावधिक' ) ),
			array( 'DESIGN', 'BDN Theme', 'v' . NOVA_VERSION ),
			array( 'म्याद / SUBSCRIPTION', $l['expires'] ? ( $l['expires'] < time() ? 'म्याद सकियो' : nova_bs_string( $l['expires'] ) ) : 'म्याद नसकिने / No end', $l['plan_label'] ? $l['plan_label'] : bdn_license_plans()[ $plan ][0] ),
			array( 'DOMAIN', bdn_n( $l['used'] ) . ' / ' . ( $l['max'] ? bdn_n( $l['max'] ) : '∞' ), bdn_license_domain() . ( ! empty( $l['staging'] ) ? ' · staging (गनिँदैन)' : '' ) ),
			array( 'LAST UPDATE RECEIVED', $l['last_ok'] ? bdn_ago( $l['last_ok'] ) : '—', 'अपडेट आफैँ आउँछ' ),
			array( 'CONNECTED SINCE', $l['activated'] ? wp_date( 'j M Y', $l['activated'] ) : '—', 'key …' . substr( $l['key'], -5 ) . ( $l['customer'] ? ' · ' . $l['customer'] : '' ) ),
		);
		echo '<div class="bdn-cells">';
		foreach ( $cells as $c ) { echo '<div><small>' . esc_html( $c[0] ) . '</small><b>' . esc_html( $c[1] ) . '</b><em>' . esc_html( $c[2] ) . '</em></div>'; }
		echo '</div><div class="bdn-conn__a"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_license"><input type="hidden" name="do" value="check">' . wp_nonce_field( 'bdn_license', '_wpnonce', true, false ) . '<button class="bdn-b">⟳ Check for updates</button></form><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_license"><input type="hidden" name="do" value="deactivate">' . wp_nonce_field( 'bdn_license', '_wpnonce', true, false ) . '<button class="bdn-b bdn-b--red" data-confirm="यो साइटबाट लाइसेन्स हटाउने? Pro टुल्स बन्द हुन्छन् र domain अर्को साइटका लागि खाली हुन्छ।">⊗ Disconnect</button></form></div>'; // phpcs:ignore
	}
	echo '</section>';
	echo '<div class="bdn-grid2 bdn-grid2--hub">';
	bdn_hub_card_open( 'अपडेट कसरी आउँछ / How updates reach you', '💡' );
	echo '<p class="bdn-muted">नयाँ सुविधा र डिजाइन सुधार <b>Best Design Nepal ले प्रकाशित गरेपछि</b> Dashboard → Updates मा आउँछ; एक क्लिकमा अपडेट हुन्छ।</p><p class="bdn-muted">यहाँ बदलेका कुरा (लोगो, साइटको नाम, समाचार, रंग) कतै पठाइँदैन र अरू साइटमा केही बदलिँदैन। लाइसेन्स सर्भरलाई domain, थिम र WordPress संस्करण मात्र जान्छ।</p><p class="bdn-muted">प्लान: <b>' . esc_html( bdn_license_plans()[ $plan ][0] ) . '</b> — ' . esc_html( bdn_n( count( bdn_license_plans()[ $plan ][1] ) ) ) . ' टुल खुला। <a href="' . esc_url( admin_url( 'admin.php?page=bdn-tools' ) ) . '">टुल्स हेर्नुहोस्</a></p>';
	bdn_hub_card_close();
	bdn_hub_card_open( $l['key'] ? 'नयाँ key प्रयोग गर्ने / Use a new key' : 'लाइसेन्स सक्रिय गर्नुहोस्', '🔑' );
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_license"><input type="hidden" name="do" value="activate">';
	wp_nonce_field( 'bdn_license' );
	echo '<p class="bdn-muted">' . ( $l['key'] ? 'Best Design Nepal ले नयाँ key दिएको भए यहाँ राख्नुहोस्।' : 'किनेपछि इमेलमा आएको key (BDN-XXXX-XXXX-XXXX-XXXXX) राख्नुहोस्।' ) . '</p><textarea name="key" rows="3" class="bdn-keyin" placeholder="BDN-…" required></textarea><p><button class="bdn-b bdn-b--p">🔑 ' . ( $l['key'] ? 'Reconnect' : 'सक्रिय गर्नुहोस् / Activate' ) . '</button></p></form>';
	bdn_hub_card_close();
	echo '</div>';
	/* जडान जाँच र सर्भर ठेगाना */
	$diag = get_transient( 'bdn_license_diag' );
	bdn_hub_card_open( 'जडान जाँच / Connection test', '🩺' );
	echo '<p class="bdn-muted">लाइसेन्स जोडिएन भने यो थिच्नुहोस् — कुन चरणमा अड्कियो देखाउँछ।</p>';
	if ( is_array( $diag ) ) {
		echo '<ul class="bdn-hlist">';
		foreach ( $diag as $d ) { echo '<li class="' . ( $d[0] ? '' : 'is-bad' ) . '"><i>' . ( $d[0] ? '✓' : '✕' ) . '</i><div><b>' . esc_html( $d[1] ) . '</b><small>' . esc_html( $d[2] ) . '</small></div></li>'; }
		echo '</ul>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_license"><input type="hidden" name="do" value="diag">' . wp_nonce_field( 'bdn_license', '_wpnonce', true, false ) . '<p><button class="bdn-b bdn-b--p">🩺 जडान जाँच्नुहोस्</button></p></form>'; // phpcs:ignore
	bdn_hub_card_close();
	if ( function_exists( 'bdn_payment_info' ) ) {
		foreach ( bdn_payment_info( 'license' ) as $p ) { echo bdn_payment_card( $p, true ); } // phpcs:ignore
	}
}

/* सेटिङ बचत समय (ड्यासबोर्डको "मिलाइएको") */
add_action( 'update_option_nova_opts', function () { update_option( 'bdn_opts_saved', time(), false ); } );

/* हबको पूर्वावलोकनमा एडमिन बार नदेखाउने */
add_filter( 'show_admin_bar', function ( $show ) { return ! empty( $_GET['bdn_frame'] ) ? false : $show; } ); // phpcs:ignore
