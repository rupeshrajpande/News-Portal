<?php
/**
 * सुरक्षा टुल्स: Login Security, Login Lockouts, सुरक्षा लग, गतिविधि लग, सुरक्षा जाँच, Role Access
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function bdn_raw_ip() {
	return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
}

/* ================= Login Security ================= */

if ( bdn_tool_on( 'login' ) ) {
	add_filter( 'authenticate', function ( $user, $username ) {
		$ip    = bdn_raw_ip();
		$block = array_filter( array_map( 'trim', preg_split( '/[\s,]+/', (string) nova_opt( 'login_block' ) ) ) );
		if ( $ip && in_array( $ip, $block, true ) ) {
			return new WP_Error( 'bdn_blocked', 'यो IP बाट लगइन गर्न रोक लगाइएको छ।' );
		}
		if ( get_transient( 'bdn_lock_' . nova_ip_hash() ) ) {
			return new WP_Error( 'bdn_locked', 'धेरै पटक गलत प्रयास भयो। ' . nova_digits_force( (int) nova_opt( 'login_lock' ) ) . ' मिनेटपछि फेरि प्रयास गर्नुहोस्।' );
		}
		return $user;
	}, 30, 2 );

	add_action( 'wp_login_failed', function ( $username ) {
		$h   = nova_ip_hash();
		if ( get_transient( 'bdn_lock_' . $h ) ) { return; } // पहिल्यै रोकिएको: फेरि गन्दैन
		$min = max( 1, (int) nova_opt( 'login_lock' ) );
		$n   = (int) get_transient( 'bdn_fail_' . $h ) + 1;
		set_transient( 'bdn_fail_' . $h, $n, $min * MINUTE_IN_SECONDS );
		bdn_log( 'security', 'असफल लगइन प्रयास', 'नाम: ' . $username . ' · ' . $n . ' पटक' );
		if ( $n >= max( 2, (int) nova_opt( 'login_max' ) ) ) {
			set_transient( 'bdn_lock_' . $h, 1, $min * MINUTE_IN_SECONDS );
			$l = get_option( 'bdn_lockouts', array() );
			$l = is_array( $l ) ? $l : array();
			array_unshift( $l, array( 't' => time(), 'h' => $h, 'u' => sanitize_user( $username ), 'n' => $n, 'until' => time() + $min * MINUTE_IN_SECONDS ) );
			update_option( 'bdn_lockouts', array_slice( $l, 0, 200 ), false );
			bdn_log( 'security', 'IP रोकियो (Lockout)', 'नाम: ' . $username . ' · ' . $min . ' मिनेट' );
		}
	} );

	add_action( 'wp_login', function ( $login ) {
		delete_transient( 'bdn_fail_' . nova_ip_hash() );
		bdn_log( 'security', 'सफल लगइन', $login );
	} );

	add_filter( 'login_errors', function ( $e ) {
		if ( ! nova_opt( 'login_msg' ) || preg_match( '/मिनेटपछि|रोक|कोड|दुई-चरण|जाँच|Turnstile|समय|पासकी|Application password/u', $e ) ) { return $e; }
		return 'प्रयोगकर्ता नाम वा पासवर्ड मिलेन।';
	} );

	if ( nova_opt( 'login_xmlrpc' ) ) {
		add_filter( 'xmlrpc_enabled', '__return_false' );
		add_filter( 'wp_headers', function ( $h ) { unset( $h['X-Pingback'] ); return $h; } );
	}

	if ( nova_opt( 'login_users' ) ) {
		add_action( 'template_redirect', function () {
			if ( ! is_user_logged_in() && isset( $_GET['author'] ) ) { wp_safe_redirect( home_url( '/' ), 301 ); exit; } // phpcs:ignore
		}, 1 );
		add_filter( 'rest_endpoints', function ( $e ) {
			if ( ! is_user_logged_in() ) {
				unset( $e['/wp/v2/users'], $e['/wp/v2/users/(?P<id>[\d]+)'] );
			}
			return $e;
		} );
	}

	add_filter( 'auth_cookie_expiration', function ( $len ) {
		$h = (int) nova_opt( 'login_hours' );
		return $h > 0 ? min( $len, $h * HOUR_IN_SECONDS ) : $len;
	} );
}

/* ================= लग ================= */

add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( ! in_array( $post->post_type, array( 'post', 'page' ), true ) || $new === $old || 'auto-draft' === $new || wp_is_post_revision( $post ) ) { return; }
	$labels = array( 'publish' => 'प्रकाशित', 'trash' => 'ट्र्यासमा', 'draft' => 'मस्यौदामा', 'pending' => 'समीक्षामा पठाइयो', 'future' => 'तालिकामा राखियो', 'private' => 'निजी बनाइयो' );
	if ( isset( $labels[ $new ] ) ) { bdn_log( 'activity', ( 'page' === $post->post_type ? 'पेज ' : 'समाचार ' ) . $labels[ $new ] . ': ' . $post->post_title ); }
}, 10, 3 );
add_action( 'before_delete_post', function ( $id ) {
	$p = get_post( $id );
	if ( $p && in_array( $p->post_type, array( 'post', 'page' ), true ) ) { bdn_log( 'activity', 'स्थायी रूपमा मेटियो: ' . $p->post_title ); }
} );
add_action( 'add_attachment', function ( $id ) { bdn_log( 'activity', 'मिडिया अपलोड: ' . basename( (string) get_attached_file( $id ) ) ); } );
add_action( 'activated_plugin', function ( $p ) { bdn_log( 'activity', 'प्लगइन सक्रिय: ' . $p ); bdn_log( 'security', 'प्लगइन सक्रिय', $p ); } );
add_action( 'deactivated_plugin', function ( $p ) { bdn_log( 'activity', 'प्लगइन निष्क्रिय: ' . $p ); } );
add_action( 'switch_theme', function ( $n ) { bdn_log( 'activity', 'थिम बदलियो: ' . $n ); } );
add_action( 'user_register', function ( $id ) { $u = get_userdata( $id ); bdn_log( 'security', 'नयाँ प्रयोगकर्ता', $u ? $u->user_login : $id ); } );
add_action( 'delete_user', function ( $id ) { $u = get_userdata( $id ); bdn_log( 'security', 'प्रयोगकर्ता मेटियो', $u ? $u->user_login : $id ); } );
add_action( 'set_user_role', function ( $id, $role, $old ) { $u = get_userdata( $id ); bdn_log( 'security', 'भूमिका परिवर्तन', ( $u ? $u->user_login : $id ) . ': ' . implode( ',', (array) $old ) . ' → ' . $role ); }, 10, 3 );

/* ================= एडमिन पेजहरू ================= */

add_action( 'admin_menu', function () {
	bdn_add_page( 'login', 'Login Security', 'manage_options', 'bdn-login', 'bdn_login_page' );
	bdn_add_page( 'login', 'Login Lockouts', 'manage_options', 'bdn-lockouts', 'bdn_lockouts_page' );
	bdn_add_page( 'roles', 'Role Access — भूमिका पहुँच', 'manage_options', 'bdn-roles', 'bdn_roles_page', 'Role Access' );
}, 20 );

bdn_fields( 'login', array(
	'गलत पासवर्ड' => array(
		array( 'login_max', 'number', 'कति पटक गलत भएपछि रोक्ने', '', array( 'min' => 2, 'max' => 50 ) ),
		array( 'login_lock', 'number', 'कति मिनेट रोक्ने', '', array( 'min' => 1, 'max' => 1440 ) ),
		array( 'login_msg', 'toggle', 'गल्तीमा "नाम वा पासवर्ड मिलेन" मात्र देखाउने', 'कुन प्रयोगकर्ता नाम छ भनेर थाहा नदिन।' ),
		array( 'login_block', 'textarea', 'सधैँ रोक्ने IP (एक लाइनमा एक)', '' ),
	),
	'अन्य' => array(
		array( 'login_xmlrpc', 'toggle', 'XML-RPC बन्द', 'Jetpack वा पुराना मोबाइल एप चलाउनुहुन्छ भने खुला राख्नुहोस्।' ),
		array( 'login_users', 'toggle', 'प्रयोगकर्ता नाम लुकाउने (?author= र REST users)', '' ),
		array( 'login_hours', 'number', 'लगइन बढीमा कति घण्टा टिक्ने (० = WordPress कै)', '', array( 'min' => 0, 'max' => 720 ) ),
		array( 'appw_mode', 'segment', 'Application passwords', 'मोबाइल एप वा अर्को सफ्टवेयरबाट पोस्ट गर्ने पासवर्ड कसले बनाउन पाउने।', array( 'all' => 'सबैलाई', 'admins' => 'Administrator मात्र', 'off' => 'बन्द' ) ),
	),
	'मानव जाँच (Captcha)|बोटबाट हुने पासवर्ड अनुमान रोक्न' => array(
		array( 'login_captcha', 'segment', 'लगइनमा जाँच', 'गणित प्रश्न कुनै बाहिरी सेवा नचाहिने; Turnstile का लागि Cloudflare बाट निःशुल्क कुञ्जी लिनुहोस्।', array( 'off' => 'बन्द', 'math' => 'गणित प्रश्न', 'turnstile' => 'Cloudflare Turnstile' ) ),
		array( 'ts_site', 'text', 'Turnstile Site key', '' ),
		array( 'ts_secret', 'password', 'Turnstile Secret key', '' ),
	),
	'नयाँ device|नचिनेको फोन/कम्प्युटरबाट लगइन हुँदा' => array(
		array( 'act_newdev', 'toggle', 'नयाँ device लाई गतिविधि लगमा देखाउने', '' ),
		array( 'act_newdev_mail', 'toggle', 'प्रयोगकर्तालाई इमेल पठाउने', 'पहिलो लगइनपछि नयाँ ब्राउजर/उपकरणबाट लगइन हुँदा।' ),
	),
) );

function bdn_login_page() {
	bdn_page_open( 'Login Security', 'गलत पासवर्डमा IP रोक्ने र लगइन सुरक्षा', '🔐' );
	bdn_settings_form( 'login' );
	bdn_page_close();
}

function bdn_lockouts_page() {
	bdn_page_open( 'Login Lockouts', 'रोकिएका IP कोड र असफल प्रयास', '🚫' );
	$l = get_option( 'bdn_lockouts', array() );
	$l = is_array( $l ) ? $l : array();
	echo '<div class="nova-group"><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_unlock_all">';
	wp_nonce_field( 'bdn_unlock' );
	echo '<p><button class="button">सबै रोक हटाउने र इतिहास सफा</button> <span class="description">सधैँ रोक्ने IP सूची (Login Security) यसले हटाउँदैन।</span></p></form>';
	echo '<table class="widefat striped bdn-table"><thead><tr><th>समय</th><th>IP कोड</th><th>प्रयास गरिएको नाम</th><th>प्रयास</th><th>स्थिति</th></tr></thead><tbody>';
	if ( ! $l ) { echo '<tr><td colspan="5">अहिलेसम्म कुनै IP रोकिएको छैन।</td></tr>'; }
	foreach ( $l as $r ) {
		$active = $r['until'] > time() && get_transient( 'bdn_lock_' . $r['h'] );
		echo '<tr><td>' . esc_html( nova_bs_string( $r['t'] ) . ' ' . wp_date( 'H:i', $r['t'] ) ) . '</td><td><code>' . esc_html( substr( $r['h'], 0, 10 ) ) . '</code></td><td>' . esc_html( $r['u'] ) . '</td><td>' . (int) $r['n'] . '</td><td>' . ( $active ? '<span class="bdn-status bdn-status--pending">रोकिएको</span>' : '<span class="bdn-status">खुला</span>' ) . '</td></tr>';
	}
	echo '</tbody></table></div>';
	bdn_page_close();
}

add_action( 'admin_post_bdn_unlock_all', function () {
	check_admin_referer( 'bdn_unlock' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	foreach ( (array) get_option( 'bdn_lockouts', array() ) as $r ) { delete_transient( 'bdn_lock_' . $r['h'] ); delete_transient( 'bdn_fail_' . $r['h'] ); }
	delete_option( 'bdn_lockouts' );
	bdn_log( 'security', 'सबै लगइन रोक हटाइयो' );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-lockouts&bdn_msg=' . rawurlencode( 'रोक हटाइयो।' ) ) );
	exit;
} );

/* सुरक्षा जाँच — inc/pro/security-pages.php मा */

/* ================= Role Access ================= */

function bdn_role_hidden() {
	$h = get_option( 'bdn_role_hide', array() );
	return is_array( $h ) ? $h : array();
}

if ( bdn_tool_on( 'roles' ) ) {
	add_action( 'admin_menu', function () {
		global $menu;
		if ( current_user_can( 'manage_options' ) ) {
			$snap = array();
			foreach ( (array) $menu as $m ) {
				if ( empty( $m[2] ) || empty( $m[0] ) || 0 === strpos( $m[2], 'separator' ) ) { continue; }
				$snap[ $m[2] ] = trim( wp_strip_all_tags( preg_replace( '#<span.*</span>#s', '', $m[0] ) ) );
			}
			update_option( 'bdn_menu_snapshot', $snap, false );
			return;
		}
		$hide = bdn_role_hidden();
		foreach ( wp_get_current_user()->roles as $role ) {
			foreach ( (array) ( $hide[ $role ] ?? array() ) as $slug ) { remove_menu_page( $slug ); }
		}
	}, 9999 );

	add_action( 'admin_init', function () {
		if ( current_user_can( 'manage_options' ) || wp_doing_ajax() ) { return; }
		global $pagenow;
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
		$pt   = isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : ''; // phpcs:ignore
		$hide = bdn_role_hidden();
		foreach ( wp_get_current_user()->roles as $role ) {
			foreach ( (array) ( $hide[ $role ] ?? array() ) as $slug ) {
				$hit = $page ? $slug === $page : ( $pt ? $slug === $pagenow . '?post_type=' . $pt : $slug === $pagenow );
				if ( $hit ) { wp_die( 'तपाईंको भूमिकालाई यो पेज खोल्न अनुमति छैन।', 'अनुमति छैन', array( 'response' => 403, 'back_link' => true ) ); }
			}
		}
	} );
}

function bdn_roles_page() {
	bdn_page_open( 'Role Access — भूमिका पहुँच', 'कुन भूमिकाले कुन मेनु देख्ने', '🛡️' );
	$snap  = get_option( 'bdn_menu_snapshot', array() );
	$roles = wp_roles()->get_names();
	unset( $roles['administrator'], $roles['subscriber'] );
	$hide = bdn_role_hidden();
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_roles_save">';
	wp_nonce_field( 'bdn_roles' );
	echo '<div class="nova-group"><p class="description">✓ लगाएको मेनु त्यो भूमिकाका लागि <b>लुक्छ</b> र URL बाट खोल्दा पनि रोकिन्छ। Administrator सधैँ सबै देख्छ।</p><table class="widefat striped bdn-roles"><thead><tr><th>मेनु</th>';
	foreach ( $roles as $r ) { echo '<th>' . esc_html( translate_user_role( $r ) ) . '</th>'; }
	echo '</tr></thead><tbody>';
	foreach ( $snap as $slug => $label ) {
		if ( 'bdn-roles' === $slug ) { continue; }
		echo '<tr><td>' . esc_html( $label ) . ' <code>' . esc_html( $slug ) . '</code></td>';
		foreach ( array_keys( $roles ) as $rk ) {
			echo '<td><input type="checkbox" name="hide[' . esc_attr( $rk ) . '][]" value="' . esc_attr( $slug ) . '"' . checked( in_array( $slug, (array) ( $hide[ $rk ] ?? array() ), true ), true, false ) . '></td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table></div><p><button class="button button-primary button-large">सुरक्षित गर्नुहोस्</button></p></form>';
	bdn_page_close();
}

add_action( 'admin_post_bdn_roles_save', function () {
	check_admin_referer( 'bdn_roles' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$in  = isset( $_POST['hide'] ) && is_array( $_POST['hide'] ) ? wp_unslash( $_POST['hide'] ) : array(); // phpcs:ignore
	$out = array();
	foreach ( $in as $role => $slugs ) { $out[ sanitize_key( $role ) ] = array_map( 'sanitize_text_field', (array) $slugs ); }
	update_option( 'bdn_role_hide', $out );
	bdn_log( 'security', 'Role Access बदलियो' );
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-roles&bdn_msg=' . rawurlencode( 'सुरक्षित भयो।' ) ) );
	exit;
} );
