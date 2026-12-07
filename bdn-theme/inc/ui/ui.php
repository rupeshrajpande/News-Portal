<?php
/**
 * BDN UI — प्रिमियम एडमिन डिजाइन प्रणाली
 * हिरो हेडर, ट्याब, कार्ड, लेबल-बायाँ/कन्ट्रोल-दायाँ पङ्क्ति, स्विच, सेग्मेन्ट, तलको Save पट्टी र Ctrl+K खोज।
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** समूहअनुसार रंग: मुख्य, दोस्रो, हल्का */
function bdn_ui_accents() {
	return array(
		'admin'     => array( '#4F46E5', '#06B6D4', '#EEF2FF' ),
		'design'    => array( '#7C3AED', '#EC4899', '#F3E8FF' ),
		'content'   => array( '#E11D48', '#7C3AED', '#FFE4E9' ),
		'engage'    => array( '#EA580C', '#E11D48', '#FFEDD5' ),
		'marketing' => array( '#2563EB', '#E11D48', '#DBEAFE' ),
		'security'  => array( '#059669', '#0EA5E9', '#D1FAE5' ),
	);
}

/** पेज slug बाट टुल */
function bdn_ui_page_tool( $page ) {
	static $map = null;
	if ( null === $map ) {
		$map = array();
		foreach ( bdn_tools() as $k => $t ) {
			if ( $t[4] && false === strpos( $t[4], '.php' ) ) { $map[ strtok( $t[4], '&' ) ] = $k; }
		}
		$map += array( 'bdn-lockouts' => 'login', 'bdn-tools' => 'control', 'nova' => 'studio', 'bdn-twofa' => 'login', 'bdn-files' => 'seccheck' );
	}
	return $map[ $page ] ?? '';
}

function bdn_ui_style( $group ) {
	$a = bdn_ui_accents()[ $group ] ?? bdn_ui_accents()['admin'];
	return '--u-acc:' . $a[0] . ';--u-acc2:' . $a[1] . ';--u-accs:' . $a[2];
}

/** BDN का पेजहरूमा body class */
add_filter( 'admin_body_class', function ( $c ) {
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
	if ( ( 0 === strpos( $pg, 'bdn' ) || 0 === strpos( $pg, 'nova' ) ) && 0 !== strpos( $pg, 'bdn-hub' ) ) { $c .= ' bdn-ui-page'; }
	return $c;
}, 20 );

/**
 * पेजको सुरु
 * $o: tool, group, stats => [[मान, लेबल], …], tabs => [key => लेबल], tab => हालको, tab_url => '…&tab=', badge
 */
function bdn_page_open( $title, $sub = '', $icon = '✦', $actions = '', $o = array() ) {
	$page  = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
	$tool  = $o['tool'] ?? bdn_ui_page_tool( $page );
	$group = $o['group'] ?? ( $tool ? ( bdn_tools()[ $tool ][2] ?? 'admin' ) : 'admin' );
	$badge = $o['badge'] ?? '';
	if ( ! $badge && $tool && function_exists( 'bdn_license_min_plan_label' ) ) {
		$pl    = bdn_license_min_plan_label( $tool );
		$badge = 'Free' === $pl ? '' : strtoupper( strtok( $pl, ' ' ) );
	}
	echo '<div class="wrap nova-wrap bdn-tool bdn-ui bdn-ui--' . esc_attr( $group ) . '" style="' . esc_attr( bdn_ui_style( $group ) ) . '">';
	echo '<header class="bu-hero"><div class="bu-hero__main"><span class="bu-hero__ic">' . esc_html( $icon ) . '</span><div class="bu-hero__t"><h1>' . esc_html( $title );
	if ( $badge ) { echo ' <span class="bu-hero__badge">' . esc_html( $badge ) . '</span>'; }
	echo ' <span class="bu-hero__ver">v' . esc_html( NOVA_VERSION ) . '</span></h1>';
	if ( $sub ) { echo '<p>' . esc_html( $sub ) . '</p>'; }
	echo '</div><div class="bu-hero__a">' . $actions; // phpcs:ignore
	echo '<button type="button" class="bu-hero__btn" data-cmd-open title="खोज्नुहोस् (Ctrl+K)">⌕ <kbd>Ctrl K</kbd></button>';
	if ( 'bdn-tools' !== $page ) { echo '<a class="bu-hero__btn" href="' . esc_url( admin_url( 'admin.php?page=bdn-tools' ) ) . '">🧩 फिचरहरू</a>'; }
	echo '</div></div>';
	if ( ! empty( $o['stats'] ) ) {
		echo '<div class="bu-hero__stats">';
		foreach ( $o['stats'] as $s ) { echo '<div><b>' . esc_html( $s[0] ) . '</b><span>' . esc_html( $s[1] ) . '</span></div>'; }
		echo '</div>';
	}
	echo '</header><hr class="wp-header-end">';
	if ( ! empty( $o['tabs'] ) ) { bdn_ui_tabs( $o['tabs'], $o['tab'] ?? '', $o['tab_url'] ?? '' ); }
	if ( isset( $_GET['bdn_msg'] ) ) { // phpcs:ignore
		echo '<div class="bu-toast" data-toast>✓ ' . esc_html( sanitize_text_field( wp_unslash( $_GET['bdn_msg'] ) ) ) . '</div>'; // phpcs:ignore
	}
}

function bdn_page_close() { echo '</div>'; }

/** ट्याब पट्टी: $url दिए लिंक, नदिए JS ट्याब (data-ui-tab) */
function bdn_ui_tabs( $tabs, $cur = '', $url = '' ) {
	$cur = $cur ? $cur : array_key_first( $tabs );
	echo '<nav class="bu-utabs"' . ( $url ? '' : ' data-ui-tabs' ) . '>';
	foreach ( $tabs as $k => $l ) {
		$cls = $k === $cur ? ' is-on' : '';
		if ( $url ) { echo '<a class="bu-utab' . esc_attr( $cls ) . '" href="' . esc_url( $url . $k ) . '">' . esc_html( $l ) . '</a>'; }
		else { echo '<button type="button" class="bu-utab' . esc_attr( $cls ) . '" data-ui-tab="' . esc_attr( $k ) . '">' . esc_html( $l ) . '</button>'; }
	}
	echo '</nav>';
}

/** समूहको नामबाट आइकन */
function bdn_ui_icon_for( $t ) {
	$map = array(
		'सुरक्षा|लगइन|पासवर्ड|रोक|login|Login' => '🔐', 'रंग|डिजाइन|शैली|style|Design' => '🎨', 'इमेल|सन्देश|SMS|WhatsApp|सूचना' => '✉️',
		'आवाज|Voice|voice|सुन्ने' => '🎙️', 'भुक्तानी|Payment' => '💳', 'फोटो|Image|image|लोगो' => '🖼️', 'समय|मिति|तालिका' => '⏰',
		'SEO|Google|खोज' => '📈', 'AI' => '✨', 'सामाजिक|Facebook|Telegram|शेयर' => '📣', 'गति|Speed|क्यास' => '⚡', 'टिप्पणी|प्रतिक्रिया' => '💬',
		'स्रोत|Sync|साइट' => '🌐', 'अन्य|उन्नत' => '🧩',
	);
	foreach ( $map as $re => $ic ) { if ( preg_match( '/' . $re . '/u', $t ) ) { return $ic; } }
	return '⚙️';
}

function bdn_ui_card_open( $title, $sub = '', $icon = '', $attr = '' ) {
	echo '<section class="bu-card"' . $attr . '><div class="bu-card__h"><span class="bu-card__i">' . esc_html( $icon ? $icon : bdn_ui_icon_for( $title ) ) . '</span><div><h2>' . esc_html( $title ) . '</h2>' . ( $sub ? '<p>' . esc_html( $sub ) . '</p>' : '' ) . '</div></div><div class="bu-card__b">'; // phpcs:ignore
}
function bdn_ui_card_close() { echo '</div></section>'; }

/** लेबल बायाँ, कन्ट्रोल दायाँ */
function bdn_ui_row( $label, $desc, $control, $cls = '' ) {
	echo '<div class="nova-field bu-row ' . esc_attr( $cls ) . '"><div class="nova-field__l"><label>' . esc_html( $label ) . '</label>' . ( $desc ? '<p class="description">' . wp_kses_post( $desc ) . '</p>' : '' ) . '</div><div class="nova-field__c">' . $control . '</div></div>'; // phpcs:ignore
}

function bdn_ui_switch( $name, $on, $attr = '' ) {
	return '<label class="nova-switch"><input type="hidden" name="' . esc_attr( $name ) . '" value="0"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1"' . checked( (bool) $on, true, false ) . $attr . '><span></span></label>';
}

function bdn_ui_seg( $name, $opts, $val ) {
	$h = '<div class="bu-seg">';
	foreach ( $opts as $k => $l ) { $h .= '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $k ) . '"' . checked( (string) $val, (string) $k, false ) . '><span>' . esc_html( $l ) . '</span></label>'; }
	return $h . '</div>';
}

/** तथ्यांक कार्डहरू: [[मान, लेबल, आइकन, टिप्पणी], …] */
function bdn_ui_stats( $items ) {
	echo '<div class="bu-stats">';
	foreach ( $items as $s ) {
		echo '<div class="bu-stat">' . ( ! empty( $s[2] ) ? '<i>' . esc_html( $s[2] ) . '</i>' : '' ) . '<div><span>' . esc_html( $s[1] ) . '</span><b>' . esc_html( $s[0] ) . '</b>' . ( ! empty( $s[3] ) ? '<small>' . esc_html( $s[3] ) . '</small>' : '' ) . '</div></div>';
	}
	echo '</div>';
}

function bdn_ui_empty( $icon, $title, $text = '', $btn = '' ) {
	echo '<div class="bu-empty"><i>' . esc_html( $icon ) . '</i><b>' . esc_html( $title ) . '</b>' . ( $text ? '<p>' . esc_html( $text ) . '</p>' : '' ) . $btn . '</div>'; // phpcs:ignore
}

/** तलको Save पट्टी (फारमभित्र) */
function bdn_ui_savebar( $label = 'परिवर्तन सुरक्षित गर्नुहोस्', $extra = '' ) {
	echo '<div class="bu-savebar" data-savebar><span class="bu-savebar__s"><i></i><em>सबै परिवर्तन सुरक्षित छन्</em></span><span class="bu-savebar__a">' . $extra . '<button type="submit" class="button button-primary">✓ ' . esc_html( $label ) . '</button></span></div>'; // phpcs:ignore
}

/** टुलको सेटिङ फारम — समूहको नाम "शीर्षक|उपशीर्षक" पनि हुन सक्छ */
function bdn_settings_form( $tool, $submit = 'सुरक्षित गर्नुहोस्' ) {
	$groups = bdn_fields( $tool );
	if ( ! $groups ) { return; }
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="nova-form bdn-uform" data-dirty-form><input type="hidden" name="action" value="bdn_save"><input type="hidden" name="tool" value="' . esc_attr( $tool ) . '">';
	wp_nonce_field( 'bdn_save_' . $tool );
	foreach ( $groups as $gt => $fields ) {
		$p = explode( '|', $gt, 2 );
		bdn_ui_card_open( $p[0], $p[1] ?? '' );
		foreach ( $fields as $f ) { nova_admin_field( $f ); }
		bdn_ui_card_close();
	}
	bdn_ui_savebar( $submit );
	echo '</form>';
}

/* ---------- CSS / JS ---------- */

add_action( 'admin_enqueue_scripts', function () {
	wp_enqueue_style( 'bdn-ui', NOVA_URI . '/assets/css/bdn-ui.css', array( 'nova-admin' ), nova_asset_ver( 'assets/css/bdn-ui.css' ) );
	$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
	if ( 0 !== strpos( $pg, 'bdn' ) && 0 !== strpos( $pg, 'nova' ) ) { return; }
	if ( 0 === strpos( $pg, 'bdn-hub' ) ) { wp_enqueue_style( 'bdn-hub-light', NOVA_URI . '/assets/css/bdn-hub-light.css', array( 'nova-admin' ), nova_asset_ver( 'assets/css/bdn-hub-light.css' ) ); }
	wp_enqueue_script( 'bdn-ui', NOVA_URI . '/assets/js/bdn-ui.js', array(), nova_asset_ver( 'assets/js/bdn-ui.js' ), true );
	wp_localize_script( 'bdn-ui', 'BDN_UI', array( 'idx' => current_user_can( 'manage_options' ) ? bdn_ui_index() : array() ) );
}, 20 );

/** Ctrl+K खोजको सूची: [नाम, कहाँ, URL] */
function bdn_ui_index() {
	$out  = array();
	$seen = array();
	$add  = function ( $t, $w, $u ) use ( &$out, &$seen ) {
		$t = trim( wp_strip_all_tags( (string) $t ) );
		if ( ! $t || ! $u || isset( $seen[ $t . $u ] ) ) { return; }
		$seen[ $t . $u ] = 1;
		$out[]           = array( $t, $w, $u );
	};
	$pages = array(
		array('White Label / ह्वाइट लेबल','admin.php?page=bdn-white-label'), array('सबै टुल्स / Tools','admin.php?page=bdn-directory'), array('विज्ञापन रिपोर्ट / Ad Report','admin.php?page=bdn-ad-report'),array('फन्ट / Typography','admin.php?page=nova#typeface'),array('डिजाइन शैली / Style','admin.php?page=nova#style'),array('ब्याकअप / Backup','admin.php?page=nova#backup'),
		array( 'ड्यासबोर्ड / Dashboard', 'admin.php?page=bdn' ), array( 'Control Center — थिम सेटिङ', 'admin.php?page=nova' ), array( 'फिचरहरू / Modules (On/Off)', 'admin.php?page=bdn-tools' ),
		array( 'थिम सेटअप हब', 'admin.php?page=bdn-hub' ), array( 'डेमो इम्पोर्ट', 'admin.php?page=nova-demo' ), array( 'लाइसेन्स', 'admin.php?page=bdn-hub-connection' ),
		array( 'नयाँ समाचार', 'post-new.php' ), array( 'सबै समाचार', 'edit.php' ), array( 'मिडिया', 'upload.php' ), array( 'मेनु', 'nav-menus.php' ), array( 'प्रयोगकर्ता', 'users.php' ), array( 'प्लगइन', 'plugins.php' ),
	);
	foreach ( $pages as $p ) { $add( $p[0], 'पेज', admin_url( $p[1] ) ); }
	foreach ( bdn_tools() as $k => $t ) {
		if (function_exists('bdn_desk_path')) { $add( $t[0], bdn_tool_on($k)?'टुल':'फिचर', admin_url(bdn_desk_path($k)) ); }
	}
	if ( function_exists( 'bdn_hub_settings_index' ) ) {
		foreach ( bdn_hub_settings_index() as $r ) { $add( $r[0], $r[1], $r[2] ); }
	}
	return $out;
}
