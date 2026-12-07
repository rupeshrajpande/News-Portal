<?php
/**
 * आफ्नै BDN एडमिन: मेनुको क्रम र समूह, WordPress का आफ्नै मेनु एउटै "WordPress टुल्स"
 * समूहमा (एक छेउमा, खुम्चिने), WordPress टुल्स पेज, ब्रान्डिङ (लोगो, शीर्षक, फुटर, लगइन)।
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

bdn_fields( 'skin', array(
	'एडमिन ड्यासबोर्ड' => array(
		array( 'skin_wpgroup', 'toggle', 'WordPress का मेनु एउटै "WordPress टुल्स" समूहमा', 'Appearance, Plugins, Users, Tools, Settings र अरू प्लगइन साइडबारको तल एउटा खुम्चिने समूहमा।' ),
		array( 'skin_brand', 'toggle', 'WordPress को लोगो र नाम हटाउने', 'माथिल्लो बार, पेजको शीर्षक र फुटरमा BDN ब्रान्ड।' ),
		array( 'skin_login', 'toggle', 'लगइन पेज BDN शैलीमा', 'साइटको लोगो/आइकनसहित।' ),
		array( 'skin_label', 'toggle', 'साइडबारमा साइट कार्ड र समूहका नाम', '' ),
	),
) );

function bdn_brand_on( $k ) { return bdn_tool_on( 'skin' ) && nova_opt( $k, 1 ); }

/** WordPress आफैँका मेनु */
function bdn_wp_core_menus() {
	return array( 'themes.php', 'plugins.php', 'users.php', 'profile.php', 'tools.php', 'options-general.php' );
}

/** हाम्रो (BDN) मेनु हो? */
function bdn_is_own_menu( $slug ) {
	return 0 === strpos( $slug, 'bdn' ) || 0 === strpos( $slug, 'nova' ) || 0 === strpos( $slug, 'edit.php?post_type=bdn_' );
}

/* मेनुको क्रम: मुख्य → सामग्री → BDN टुल्स → WordPress टुल्स → अरू प्लगइन */
add_filter( 'custom_menu_order', function ( $c ) { return bdn_brand_on( 'skin_wpgroup' ) ? true : $c; } );
add_filter( 'menu_order', function ( $order ) {
	if ( ! bdn_brand_on( 'skin_wpgroup' ) || ! is_array( $order ) ) { return $order; }
	$main    = array( 'index.php', 'bdn', 'bdn-hub' );
	$content = array( 'edit.php', 'edit.php?post_type=page', 'upload.php', 'edit-comments.php' );
	$core    = bdn_wp_core_menus();
	$a = $b = $c = $d = $e = array();
	foreach ( $order as $slug ) {
		if ( in_array( $slug, $main, true ) ) { $a[ array_search( $slug, $main, true ) ] = $slug; }
		elseif ( in_array( $slug, $content, true ) ) { $b[ array_search( $slug, $content, true ) ] = $slug; }
		elseif ( 0 === strpos( $slug, 'separator' ) ) { continue; }
		elseif ( bdn_is_own_menu( $slug ) ) { $c[] = $slug; }
		elseif ( in_array( $slug, $core, true ) ) { $d[ array_search( $slug, $core, true ) ] = $slug; }
		else { $e[] = $slug; }
	}
	ksort( $a ); ksort( $b ); ksort( $d );
	return array_merge( array_values( $a ), array( 'separator1' ), array_values( $b ), array_values( $c ), array( 'separator2' ), array_values( $d ), $e, array( 'separator-last' ) );
}, 999 );

/* समूहका CSS class (JS ले शीर्षक राख्छ) */
add_action( 'admin_menu', function () {
	if ( ! bdn_brand_on( 'skin_wpgroup' ) ) { return; }
	global $menu;
	$content = array( 'edit.php', 'edit.php?post_type=page', 'upload.php', 'edit-comments.php' );
	$names   = array( 'edit.php' => 'समाचार', 'edit.php?post_type=page' => 'पेज', 'upload.php' => 'मिडिया', 'edit-comments.php' => 'प्रतिक्रिया' );
	foreach ( (array) $menu as $pos => $m ) {
		$slug = $m[2] ?? '';
		if ( '' === $slug || 0 === strpos( (string) ( $m[4] ?? '' ), 'wp-menu-separator' ) ) { continue; }
		$g = '';
		if ( in_array( $slug, array( 'index.php', 'bdn', 'bdn-hub' ), true ) ) { $g = 'bdn-g-main'; }
		elseif ( in_array( $slug, $content, true ) ) { $g = 'bdn-g-content'; }
		elseif ( bdn_is_own_menu( $slug ) ) { $g = 'bdn-g-tools'; }
		else { $g = 'bdn-g-wp' . ( in_array( $slug, bdn_wp_core_menus(), true ) ? '' : ' bdn-g-ext' ); }
		$menu[ $pos ][4] = trim( ( $m[4] ?? '' ) . ' ' . $g ); // phpcs:ignore
		if ( isset( $names[ $slug ] ) && 0 !== strpos( wp_strip_all_tags( $m[0] ), $names[ $slug ] ) ) {
			$menu[ $pos ][0] = preg_replace( '/^[^<]+/u', $names[ $slug ] . ' ', (string) $m[0], 1 ); // phpcs:ignore — संख्या (bubble) राख्दै
		}
	}
}, 99999 );

/* WordPress टुल्स: एउटै पेजमा सबै */
add_action( 'admin_menu', function () {
	if ( ! bdn_tool_on( 'skin' ) ) { return; }
	add_submenu_page( 'bdn-hub', 'WordPress टुल्स', 'WordPress टुल्स', 'manage_options', 'bdn-wp', 'bdn_wp_page' );
}, 30 );

function bdn_wp_page() {
	global $menu, $submenu;
	$icons = array( 'themes.php' => '🎨', 'plugins.php' => '🧩', 'users.php' => '👥', 'profile.php' => '👤', 'tools.php' => '🛠', 'options-general.php' => '⚙️' );
	$desc  = array( 'themes.php' => 'थिम, Customizer, मेनु, विजेट', 'plugins.php' => 'प्लगइन थप्ने, सक्रिय/निष्क्रिय', 'users.php' => 'प्रयोगकर्ता, भूमिका, प्रोफाइल', 'tools.php' => 'Import/Export, Site Health, गोपनीयता डाटा', 'options-general.php' => 'साइटको नाम, समय, Permalink, पढाइ, मिडिया' );
	bdn_page_open( 'WordPress टुल्स', 'WordPress आफैँका सबै सेटिङ एकै ठाउँमा', 'Ⓦ', '<a class="button" href="' . esc_url( admin_url( 'update-core.php' ) ) . '">अपडेट</a>' );
	echo '<div class="bdn-wpg">';
	$ext = array();
	foreach ( (array) $menu as $m ) {
		$slug = $m[2] ?? '';
		if ( '' === $slug || 0 === strpos( (string) ( $m[4] ?? '' ), 'wp-menu-separator' ) || ! current_user_can( $m[1] ?? 'manage_options' ) ) { continue; }
		$is_core = in_array( $slug, bdn_wp_core_menus(), true );
		if ( ! $is_core && ( bdn_is_own_menu( $slug ) || in_array( $slug, array( 'index.php', 'edit.php', 'edit.php?post_type=page', 'upload.php', 'edit-comments.php' ), true ) ) ) { continue; }
		$title = trim( wp_strip_all_tags( preg_replace( '/<span.*$/s', '', (string) $m[0] ) ) );
		$links = array();
		foreach ( (array) ( $submenu[ $slug ] ?? array() ) as $sm ) {
			if ( ! current_user_can( $sm[1] ) ) { continue; }
			$u = false !== strpos( $sm[2], '.php' ) ? admin_url( $sm[2] ) : admin_url( ( in_array( $slug, bdn_wp_core_menus(), true ) || false !== strpos( $slug, '.php' ) ? $slug . ( false === strpos( $slug, '?' ) ? '?' : '&' ) : 'admin.php?' ) . 'page=' . $sm[2] );
			if ( 0 === strpos( $sm[2], 'http' ) ) { $u = $sm[2]; }
			$links[] = '<a href="' . esc_url( $u ) . '">' . esc_html( trim( wp_strip_all_tags( preg_replace( '/<span.*$/s', '', (string) $sm[0] ) ) ) ) . '</a>';
		}
		$main = false !== strpos( $slug, '.php' ) ? admin_url( $slug ) : admin_url( 'admin.php?page=' . $slug );
		$card = '<div class="bdn-wpg__c"><a class="bdn-wpg__h" href="' . esc_url( $main ) . '"><span>' . esc_html( $icons[ $slug ] ?? '🔌' ) . '</span><div><b>' . esc_html( $title ) . '</b><small>' . esc_html( $desc[ $slug ] ?? 'प्लगइन' ) . '</small></div></a>' . ( $links ? '<nav>' . implode( '', $links ) . '</nav>' : '' ) . '</div>';
		if ( $is_core ) { echo $card; } else { $ext[] = $card; } // phpcs:ignore
	}
	echo '</div>';
	if ( $ext ) { echo '<h2 class="bdn-wpg__t">अरू प्लगइन</h2><div class="bdn-wpg">' . implode( '', $ext ) . '</div>'; } // phpcs:ignore
	bdn_settings_form( 'skin' );
	bdn_page_close();
}

/* खुम्चिने अवस्था (झिलमिल नहोस्) */
add_action( 'admin_head', function () {
	if ( ! bdn_brand_on( 'skin_wpgroup' ) ) { return; }
	echo "<script>try{if(localStorage.getItem('bdn-wpgrp')!=='1')document.documentElement.classList.add('bdn-wp-closed')}catch(e){document.documentElement.classList.add('bdn-wp-closed')}</script>\n";
} );

add_action( 'admin_footer', function () {
	if ( ! bdn_tool_on( 'skin' ) ) { return; }
	$grp = bdn_brand_on( 'skin_wpgroup' );
	?>
<script>
(function(){
	var m=document.getElementById('adminmenu');if(!m)return;
	<?php if ( $grp ) : ?>
	document.querySelectorAll('#adminmenu > li.bdn-menu-label').forEach(function(x){x.remove();});
	var lab=function(cls,txt){var f=m.querySelector('li.'+cls);if(!f)return null;var li=document.createElement('li');li.className='bdn-menu-label bdn-menu-label--'+cls;li.textContent=txt;f.parentNode.insertBefore(li,f);return li;};
	lab('bdn-g-content','सामग्री');lab('bdn-g-tools','BDN टुल्स');
	var w=m.querySelector('li.bdn-g-wp');
	if(w){
		var n=m.querySelectorAll('li.bdn-g-wp').length;
		var li=document.createElement('li');li.className='bdn-wp-toggle';
		li.innerHTML='<button type="button" aria-expanded="false"><span class="dashicons dashicons-wordpress-alt"></span><span class="bdn-wp-toggle__t">WordPress टुल्स</span><em>'+n+'</em><i class="bdn-wp-toggle__c">▾</i></button><a href="<?php echo esc_url( admin_url( 'admin.php?page=bdn-wp' ) ); ?>" title="सबै एकै पेजमा">सबै</a>';
		w.parentNode.insertBefore(li,w);
		var cur=m.querySelector('li.bdn-g-wp.wp-has-current-submenu, li.bdn-g-wp.current');
		var root=document.documentElement;
		if(cur){root.classList.remove('bdn-wp-closed');}
		var b=li.querySelector('button');
		var sync=function(){b.setAttribute('aria-expanded',root.classList.contains('bdn-wp-closed')?'false':'true');};sync();
		b.addEventListener('click',function(){var open=root.classList.toggle('bdn-wp-closed')===false;try{localStorage.setItem('bdn-wpgrp',open?'1':'0')}catch(e){}sync();});
	}
	<?php endif; ?>
})();
</script>
	<?php
}, 20 );

/* ---------- ब्रान्डिङ ---------- */

add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! bdn_brand_on( 'skin_brand' ) ) { return; }
	$bar->add_node( array( 'id' => 'bdn-logo', 'title' => '<span class="bdn-ab-logo">B</span>', 'href' => admin_url( 'admin.php?page=bdn-hub' ), 'meta' => array( 'title' => 'BDN Theme — थिम सेटअप' ) ) );
}, 0 );
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( bdn_brand_on( 'skin_brand' ) ) { $bar->remove_node( 'wp-logo' ); }
}, 999 );

add_filter( 'admin_title', function ( $t ) {
	return bdn_brand_on( 'skin_brand' ) ? str_replace( array( ' &#8212; WordPress', ' — WordPress' ), ' — BDN', $t ) : $t;
} );

add_filter( 'update_footer', function ( $t ) {
	return bdn_brand_on( 'skin_brand' ) && current_user_can( 'manage_options' ) ? 'BDN Theme ' . esc_html( NOVA_VERSION ) . ' · WP ' . esc_html( get_bloginfo( 'version' ) ) : ( bdn_brand_on( 'skin_brand' ) ? '' : $t );
}, 20 );

/* लगइन पेज */
add_action( 'login_head', function () {
	if ( ! bdn_brand_on( 'skin_login' ) ) { return; }
	$logo = nova_opt( 'logo' ) ? nova_opt( 'logo' ) : get_site_icon_url( 160 );
	$c1   = nova_opt( 'c_brand' ) ? nova_opt( 'c_brand' ) : '#E5352B';
	?>
<style>
body.login{background:radial-gradient(900px 500px at 85% -10%,rgba(20,184,166,.28),transparent 60%),radial-gradient(800px 500px at -10% 110%,<?php echo esc_html( $c1 ); ?>33,transparent 60%),#0B1220;font-family:"Mukta","Noto Sans Devanagari",system-ui,sans-serif}
.login h1 a{<?php if ( $logo ) : ?>background-image:url(<?php echo esc_url( $logo ); ?>)!important;background-size:contain!important;background-position:center!important;width:220px!important;height:84px!important;<?php else : ?>background:none!important;text-indent:0!important;width:auto!important;height:auto!important;font-size:32px!important;font-weight:800;line-height:1.2!important;color:#fff!important;overflow:visible!important<?php endif; ?>}
.login form{border:0;border-radius:18px;box-shadow:0 30px 80px -20px rgba(0,0,0,.6);padding:28px 26px}
.login label{font-weight:600;color:#334155}
.login input[type=text],.login input[type=password]{border-radius:12px;border-color:#CBD5E1;padding:6px 12px;font-size:17px}
.login .button-primary{background:linear-gradient(135deg,#14B8A6,#0D9488)!important;border:0!important;border-radius:12px!important;padding:4px 22px!important;height:auto!important;font-weight:700;box-shadow:0 10px 22px -10px rgba(20,184,166,.8)}
.login #nav a,.login #backtoblog a{color:#CBD5E1!important}.login #nav a:hover,.login #backtoblog a:hover{color:#2DD4BF!important}
.login .message,.login .notice,.login .success{border-radius:12px;border-left-color:#14B8A6}
.bdn-login-foot{text-align:center;color:#64748B;font-size:12px;margin-top:18px}
.language-switcher{display:none}
</style>
	<?php
}, 30 );
add_filter( 'login_headerurl', function ( $u ) { return bdn_brand_on( 'skin_login' ) ? home_url( '/' ) : $u; } );
add_filter( 'login_headertext', function ( $t ) { return bdn_brand_on( 'skin_login' ) ? get_bloginfo( 'name' ) : $t; } );
add_action( 'login_footer', function () {
	if ( bdn_identity('enabled') ) { echo '<p class="bdn-login-foot">'.esc_html(bdn_identity('footer',bdn_identity_name())).' · '.bdn_identity_credit().'</p>'; }
	elseif ( bdn_brand_on( 'skin_login' ) ) { echo '<p class="bdn-login-foot">BDN न्यूज · Best Design Nepal</p>'; }
} );
