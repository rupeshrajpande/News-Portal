<?php
/**
 * सुरक्षा पेजहरू: सुरक्षा जाँच (स्कोर), फाइल जाँच, गतिविधि/सुरक्षा लग, 2FA, पासकी, लगइन लुकाउने, Editor lock, Protection लग
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	bdn_add_page( 'seccheck', 'सुरक्षा जाँच', 'manage_options', 'bdn-seccheck', 'bdn_seccheck_page' );
	bdn_add_page( 'seccheck', 'फाइल जाँच', 'manage_options', 'bdn-files', 'bdn_files_page' );
	bdn_add_page( 'seclog', 'सुरक्षा लग', 'manage_options', 'bdn-seclog', function () { bdn_log_page( 'security', 'सुरक्षा लग / Security log', 'लगइन, असफल प्रयास, रोक, पासकी र भूमिका परिवर्तन', '🛡️' ); } );
	bdn_add_page( 'activity', 'गतिविधि लग', 'manage_options', 'bdn-activity', function () { bdn_log_page( 'both', 'गतिविधि लग / Activity log', 'यो साइटमा को, कहिले, कहाँबाट के गर्‍यो (पछिल्ला १००० वटा)', '📜' ); } );
	bdn_add_page( 'twofa', 'दुई-चरण लगइन', 'manage_options', 'bdn-twofa', 'bdn_twofa_page' );
	bdn_add_page( 'passkeys', 'पासकी', 'manage_options', 'bdn-passkeys', 'bdn_passkeys_page' );
	bdn_add_page( 'hidelogin', 'लगइन पेज लुकाउने', 'manage_options', 'bdn-hidelogin', 'bdn_hidelogin_page' );
	bdn_add_page( 'editorlock', 'Editor lock', 'manage_options', 'bdn-editorlock', function () { bdn_simple_tool_page( 'editorlock', 'Theme / Plugin editor lock', 'wp-admin बाट कोड बदल्ने र प्लगइन इन्स्टल गर्ने बाटो बन्द', '🔏' ); } );
	bdn_add_page( 'protect', 'Protection लग', 'manage_options', 'bdn-protect', 'bdn_protect_page' );
}, 21 );

bdn_fields( 'twofa', array(
	'अनिवार्य|यी भूमिकाले लगइनपछि सेटअप नगरेसम्म ड्यासबोर्ड खुल्दैन' => array(
		array( 'tf_force', 'checks', 'कसलाई अनिवार्य', 'Administrator लाई अनिवार्य राख्नु राम्रो।', array( 'administrator' => 'Administrator', 'editor' => 'Editor', 'author' => 'Author', 'contributor' => 'Contributor' ) ),
	),
) );
bdn_fields( 'passkeys', array(
	'लगइन पेज|पासवर्डबिना लगइन' => array(
		array( 'pk_button', 'toggle', '"पासकीबाट लगइन" बटन देखाउने', '' ),
		array( 'pk_autofill', 'toggle', 'ब्राउजर autofill मा पासकी देखाउने', 'प्रयोगकर्ता नाम बाकसमा थिच्दा सेभ भएका पासकी सुझाव आउँछन् (Chrome, Safari, Edge)।' ),
		array( 'pk_email', 'toggle', 'पासकी थप्दा/हटाउँदा प्रयोगकर्तालाई इमेल', '' ),
	),
) );
bdn_fields( 'hidelogin', array(
	'गोप्य लगइन ठेगाना|wp-login.php र wp-admin बाहिरकाले भेट्दैनन्' => array(
		array( 'hl_slug', 'text', 'लगइन ठेगाना (slug)', 'अंग्रेजी अक्षर, अंक र - मात्र। जस्तै: best-login, newsroom-door' ),
		array( 'hl_block', 'segment', 'पुरानो ठेगाना खोल्नेलाई', '', array( '404' => '404 पेज देखाउने', 'home' => 'गृहपृष्ठमा पठाउने' ) ),
	),
) );
bdn_fields( 'editorlock', array(
	'रोक|ह्याकरले admin पासवर्ड पाए पनि कोड बदल्न नसकोस्' => array(
		array( 'el_edit', 'toggle', 'थिम/प्लगइन फाइल सम्पादक बन्द', 'Appearance → Theme File Editor र Plugins → Plugin File Editor लुकिन्छ।' ),
		array( 'el_install', 'toggle', 'प्लगइन/थिम इन्स्टल, अपलोड र मेटाउन पनि रोक्ने', 'अपडेट चलिरहन्छ। नयाँ प्लगइन चाहिँदा यो क्षणभर बन्द गर्नुहोस्।' ),
		array( 'el_users', 'text', 'छुट पाउने प्रयोगकर्ता नाम (comma)', 'यी username लाई रोक लाग्दैन (जस्तै: तपाईंको डेभलपर)।' ),
	),
) );
bdn_fields( 'protect', array(
	'Protection|ड्यासबोर्डको जानकारी चोरी हुनबाट जोगाउन' => array(
		array( 'dash_watermark', 'toggle', 'ड्यासबोर्डमा वाटरमार्क', 'प्रयोगकर्ता नाम, साइट र समय पृष्ठभूमिमा; screenshot लीक भए कसले लियो थाहा हुन्छ।' ),
		array( 'pr_log', 'toggle', 'Screenshot / Print प्रयास लग गर्ने', 'PrintScreen, Win+Shift+S, Cmd+Shift+3/4/5 र Ctrl+P थिच्दा अभिलेख राखिन्छ।' ),
		array( 'pr_blur', 'toggle', 'Screenshot थिच्दा पेज केही बेर धमिलो बनाउने', '' ),
	),
) );

/* ======================================================================
 * सुरक्षा जाँच
 * ==================================================================== */

/** [स्थिति(ok|warn|bad|info), शीर्षक, विवरण, सच्याउने लिंक] */
function bdn_security_checks() {
	global $wp_version, $wpdb;
	$c   = array();
	$add = function ( $st, $t, $d, $fix = '' ) use ( &$c ) { $c[] = array( $st, $t, $d, $fix ); };

	$admins = get_users( array( 'role' => 'administrator', 'fields' => array( 'ID' ) ) );
	$with   = 0;
	foreach ( $admins as $a ) { if ( bdn_2fa_on( $a->ID ) || bdn_pk_list( $a->ID ) ) { $with++; } }
	$add( $with >= count( $admins ) && $with ? 'ok' : 'bad', 'दुई-चरण लगइन / Two-step login: ' . $with . ' / ' . count( $admins ), $with >= count( $admins ) && $with ? 'सबै Administrator को खातामा 2FA वा पासकी छ।' : 'पासवर्ड चोरी भए पनि account जोगाउँछ। हरेक Administrator ले Profile मा Authenticator (TOTP) वा पासकी जोड्नुहोस्।', admin_url( 'profile.php#bdn-2fa' ) );
	$reg = (bool) get_option( 'users_can_register' );
	$add( $reg ? 'info' : 'ok', $reg ? 'दर्ता खुला / Sign-ups open (' . get_option( 'default_role' ) . ')' : 'दर्ता बन्द / Sign-ups closed', $reg ? 'पाठक दर्ता चाहिँदैन भने Settings → General मा बन्द गर्नुहोस्।' : 'अनजान व्यक्ति आफैँ खाता बनाउन सक्दैनन्।', admin_url( 'options-general.php' ) );
	$ap = bdn_tool_on( 'login' ) ? nova_opt( 'appw_mode' ) : 'all';
	$add( 'all' === $ap ? 'info' : 'ok', 'Application passwords: ' . array( 'all' => 'सबैलाई / everyone', 'admins' => 'Administrator मात्र', 'off' => 'बन्द / off' )[ $ap ], 'all' === $ap ? 'कोही पनि मोबाइल एप वा अर्को सफ्टवेयरबाट पोस्ट गर्दैन भने "Administrator मात्र" छान्नुहोस्।' : 'सीमित छ।', admin_url( 'admin.php?page=bdn-login' ) );
	$shield = array( bdn_tool_on( 'login' ), bdn_tool_on( 'login' ) && nova_opt( 'login_xmlrpc' ), bdn_tool_on( 'login' ) && nova_opt( 'login_users' ), bdn_file_edit_off(), bdn_hl_active() );
	$sn     = count( array_filter( $shield ) );
	$add( $sn >= 4 ? 'ok' : 'info', 'सुरक्षा कवच / Security shield ' . $sn . ' / ५', 'लगइन रोक, XML-RPC बन्द, username लुकाउने, editor lock र लुकेको लगइन पेज।' . ( $sn < 5 ? ' बाँकी पनि खोल्नुहोस्।' : '' ), admin_url( 'admin.php?page=bdn-tools#mg-security' ) );
	$core = get_site_transient( 'update_core' );
	$cu   = $core && ! empty( $core->updates[0]->response ) && 'upgrade' === $core->updates[0]->response;
	$pu   = get_site_transient( 'update_plugins' );
	$tu   = get_site_transient( 'update_themes' );
	$pending = ( $cu ? 1 : 0 ) + ( $pu && ! empty( $pu->response ) ? count( $pu->response ) : 0 ) + ( $tu && ! empty( $tu->response ) ? count( $tu->response ) : 0 );
	$add( $pending ? 'warn' : 'ok', $pending ? 'अपडेट बाँकी / Updates pending: ' . $pending : 'सबै update भएका / Everything up to date', $pending ? 'WordPress, प्लगइन वा थिम पुराना छन्।' : 'WordPress, प्लगइन र थिम नयाँ छन्।', admin_url( 'update-core.php' ) );
	$cc = get_option( 'bdn_core_check' );
	if ( ! is_array( $cc ) ) { $add( 'info', 'WordPress फाइल जाँच भएको छैन', 'मूल फाइल wordpress.org सँग मिल्छ कि हेर्न "फाइल जाँच्नुहोस्" थिच्नुहोस्।', admin_url( 'admin.php?page=bdn-files' ) ); }
	elseif ( $cc['err'] ) { $add( 'info', 'WordPress फाइल जाँच पूरा भएन', $cc['err'], admin_url( 'admin.php?page=bdn-files' ) ); }
	else { $bad = count( $cc['mod'] ) + count( $cc['miss'] ) + count( $cc['extra'] ); $add( $bad ? 'bad' : 'ok', $bad ? 'WordPress फाइल बदलिएका / Core files changed: ' . $bad : 'WordPress फाइल सुरक्षित / Core files intact', $bad ? 'मूल फाइल परिवर्तन वा अनौठो PHP फाइल भेटियो — तुरुन्त हेर्नुहोस्।' : 'wordpress.org को ' . $cc['v'] . ' सँग मिल्छ (' . wp_date( 'Y-m-d H:i', $cc['t'] ) . ')।', admin_url( 'admin.php?page=bdn-files' ) ); }
	$up = bdn_uploads_scan();
	$add( $up['bad'] ? 'bad' : 'ok', $up['bad'] ? 'Uploads मा PHP फाइल: ' . count( $up['bad'] ) : 'Uploads सफा / Uploads clean', $up['bad'] ? 'फोटो राख्ने ठाउँमा कोड फाइल हुनुहुँदैन: ' . implode( ', ', array_slice( $up['bad'], 0, 3 ) ) : 'फोटो राख्ने ठाउँमा PHP फाइल छैन।', admin_url( 'admin.php?page=bdn-files' ) );
	$https = 0 === strpos( home_url(), 'https://' );
	$add( $https ? 'ok' : 'bad', 'HTTPS', $https ? 'सबै कुरा encrypt भएर जान्छ।' : 'SSL छैन। होस्टिङमा SSL खोलेर Settings → General मा https राख्नुहोस्।', admin_url( 'options-general.php' ) );
	$add( bdn_hl_active() ? 'ok' : 'warn', bdn_hl_active() ? 'लगइन पेज लुकेको / Login page hidden' : 'लगइन पेज सबैले भेट्ने', bdn_hl_active() ? 'wp-login.php बन्द, आफ्नै ठेगाना: /' . bdn_hl_slug() . '/' : 'बोटहरूले wp-login.php मा पासवर्ड अनुमान गर्छन्; गोप्य ठेगाना राख्नुहोस्।', admin_url( 'admin.php?page=bdn-hidelogin' ) );
	$admin = username_exists( 'admin' );
	$add( $admin ? 'warn' : 'ok', $admin ? 'Username "admin" छ' : 'Username "admin" छैन', $admin ? 'अनुमान गर्न सजिलो नाम छ; अर्को Administrator बनाएर यसलाई हटाउनुहोस्।' : 'अनुमान गर्न सजिलो नाम छैन।', admin_url( 'users.php' ) );
	$an = count( $admins );
	$add( $an > 3 ? 'warn' : 'ok', 'Administrator ' . $an . ' जना', $an > 3 ? 'धेरै छन्; चाहिनेलाई मात्र Administrator दिनुहोस्।' : 'ठीक छ।', admin_url( 'users.php?role=administrator' ) );
	$fe = bdn_file_edit_off();
	$add( $fe ? 'ok' : 'warn', $fe ? 'File editor बन्द / File editor off' : 'File editor खुला', $fe ? 'wp-admin बाट plugin को code बदल्न मिल्दैन।' : 'Editor lock खोल्नुहोस्।', admin_url( 'admin.php?page=bdn-editorlock' ) );
	$x = bdn_tool_on( 'login' ) && nova_opt( 'login_xmlrpc' );
	$add( $x ? 'ok' : 'warn', $x ? 'XML-RPC बन्द / XML-RPC off' : 'XML-RPC खुला', $x ? 'पासवर्ड अनुमान गर्ने पुरानो बाटो बन्द।' : 'Jetpack नचलाउने भए Login Security बाट बन्द गर्नुहोस्।', admin_url( 'admin.php?page=bdn-login' ) );
	$dbg = defined( 'WP_DEBUG_DISPLAY' ) ? WP_DEBUG_DISPLAY : ( defined( 'WP_DEBUG' ) && WP_DEBUG );
	$add( $dbg ? 'bad' : 'ok', $dbg ? 'Error देखिन्छ' : 'Error लुकेका / Errors hidden', $dbg ? 'WP_DEBUG_DISPLAY खुला छ; पाठकले सर्भरको जानकारी देख्छन्।' : 'PHP error पाठकलाई देखिँदैन।' );
	if ( ! function_exists( 'get_plugins' ) ) { require_once ABSPATH . 'wp-admin/includes/plugin.php'; }
	$ip = max( 0, count( get_plugins() ) - count( (array) get_option( 'active_plugins', array() ) ) );
	$it = max( 0, count( wp_get_themes() ) - 2 );
	$add( $ip + $it ? 'warn' : 'ok', $ip + $it ? 'नचाहिने plugin/theme: ' . ( $ip + $it ) : 'नचाहिने plugin/theme छैनन्', $ip + $it ? 'निष्क्रिय ' . $ip . ' प्लगइन र ' . $it . ' थिम मेटाउनुहोस् (पुराना फाइलमा कमजोरी हुन्छ)।' : 'राम्रो।', admin_url( 'plugins.php?plugin_status=inactive' ) );
	$pok = version_compare( PHP_VERSION, '8.1', '>=' );
	$add( $pok ? 'ok' : 'warn', 'PHP ' . PHP_VERSION, $pok ? 'Security update पाउने version।' : 'PHP 8.1+ मा लैजान होस्टिङलाई भन्नुहोस्।' );
	$dp = nova_opt( 'dash_watermark' ) && bdn_tool_on( 'protect' ) && nova_opt( 'pr_log' );
	$add( $dp ? 'ok' : 'info', 'ड्यासबोर्ड सुरक्षा / Dashboard protection', $dp ? 'Watermark र screenshot लग खुला।' : 'Watermark र screenshot लग खोल्नुहोस्।', admin_url( 'admin.php?page=bdn-protect' ) );
	$tc = get_option( 'bdn_theme_check' );
	if ( is_array( $tc ) && ! $tc['err'] ) {
		$tb = count( $tc['mod'] ) + count( $tc['miss'] ) + count( $tc['extra'] );
		$add( $tb ? 'bad' : 'ok', $tb ? 'BDN Theme फाइल बदलिएका: ' . $tb : 'BDN Theme फाइल सुरक्षित', $tb ? 'थिमका फाइल मूल प्रतिसँग मिलेनन्।' : 'मूल प्रतिसँग मिल्छ (' . wp_date( 'Y-m-d H:i', $tc['t'] ) . ')।', admin_url( 'admin.php?page=bdn-files' ) );
	}
	return $c;
}

function bdn_security_score( $c = null ) {
	$c = null === $c ? bdn_security_checks() : $c;
	$w = array( 'ok' => 1, 'info' => .8, 'warn' => .45, 'bad' => 0 );
	$s = 0;
	foreach ( $c as $x ) { $s += $w[ $x[0] ] ?? 0; }
	return $c ? (int) round( $s * 100 / count( $c ) ) : 0;
}

function bdn_seccheck_page() {
	$c   = bdn_security_checks();
	$ord = array( 'bad' => 0, 'warn' => 1, 'info' => 2, 'ok' => 3 );
	usort( $c, function ( $a, $b ) use ( $ord ) { return $ord[ $a[0] ] <=> $ord[ $b[0] ]; } );
	$sc  = bdn_security_score( $c );
	$ok  = count( array_filter( $c, function ( $x ) { return 'ok' === $x[0]; } ) );
	$fix = count( array_filter( $c, function ( $x ) { return in_array( $x[0], array( 'bad', 'warn' ), true ); } ) );
	update_option( 'bdn_sec_score', array( $sc, time() ), false );
	bdn_page_open( 'सुरक्षा जाँच / Security check', 'यो साइटको server, फाइल र प्रयोगकर्ताको जाँच। हरेक कार्ड थिचेर सच्याउनुहोस्।', '🩺' );
	$col = $sc >= 85 ? 'var(--u-ok)' : ( $sc >= 60 ? '#F59E0B' : 'var(--u-bad)' );
	echo '<section class="bu-card"><div class="bu-sec-head"><div class="bu-gauge" style="--p:' . (int) $sc . ';--c:' . esc_attr( $col ) . '"><b>' . esc_html( bdn_n( $sc ) ) . '<small>/ १००</small></b></div><div><h2>' . ( $fix ? esc_html( bdn_n( $fix ) ) . ' कुरा सुधार्न बाँकी / to fix first' : '✅ सबै ठीक छ / All good' ) . '</h2><p>' . esc_html( bdn_n( $ok ) . ' / ' . bdn_n( count( $c ) ) . ' ठीक' ) . ' · रातो = तुरुन्त, सुन्तला = सुधार्दा राम्रो, निलो = जानकारी।</p></div></div></section>';
	echo '<div class="bu-secgrid">';
	foreach ( $c as $x ) {
		$i = array( 'ok' => '✓', 'warn' => '!', 'bad' => '!', 'info' => 'i' )[ $x[0] ];
		echo '<div class="bu-sc is-' . esc_attr( $x[0] ) . '"><i>' . esc_html( $i ) . '</i><div><b>' . esc_html( $x[1] ) . '</b><p>' . esc_html( $x[2] ) . ( $x[3] && 'ok' !== $x[0] ? ' <a href="' . esc_url( $x[3] ) . '">सच्याउनुहोस् →</a>' : '' ) . '</p></div></div>';
	}
	echo '</div><p style="margin-top:18px;display:flex;gap:8px;flex-wrap:wrap"><a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_filecheck&what=all' ), 'bdn_filecheck' ) ) . '">🔍 फाइल जाँच्नुहोस् / Check files</a><a class="button" href="' . esc_url( admin_url( 'admin.php?page=bdn-activity' ) ) . '">गतिविधि लग / Activity log</a><a class="button" href="' . esc_url( admin_url( 'admin.php?page=bdn-protect' ) ) . '">Screenshot लग / Protection log</a><a class="button" href="' . esc_url( admin_url( 'admin.php?page=bdn-login' ) ) . '">Login Security</a></p>';
	bdn_page_close();
}

function bdn_files_page() {
	$cc = get_option( 'bdn_core_check' );
	$tc = get_option( 'bdn_theme_check' );
	$up = bdn_uploads_scan();
	bdn_page_open( 'फाइल जाँच / File integrity', 'WordPress र BDN Theme का फाइल मूल प्रतिसँग मिल्छन् कि र uploads मा कोड फाइल छ कि', '🔍', '<a class="button button-primary" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_filecheck&what=all' ), 'bdn_filecheck' ) ) . '">अहिले जाँच्नुहोस्</a>', array( 'tool' => 'seccheck' ) );
	$blocks = array(
		array( '🧱', 'WordPress core', $cc, 'हप्तामा एक पटक आफैँ जाँचिन्छ।' ),
		array( '🎨', 'BDN Theme', $tc, 'थिमको manifest.json सँग दाँजिन्छ।' ),
	);
	echo '<div class="bu-grid2">';
	foreach ( $blocks as $b ) {
		bdn_ui_card_open( $b[1], $b[3], $b[0] );
		echo '<div class="bu-pad">';
		if ( ! is_array( $b[2] ) ) { echo '<p>अहिलेसम्म जाँच भएको छैन।</p>'; }
		elseif ( $b[2]['err'] ) { echo '<p><span class="bu-pillx is-warn">जाँच पूरा भएन</span></p><p class="description">' . esc_html( $b[2]['err'] ) . '</p>'; }
		else {
			$n = count( $b[2]['mod'] ) + count( $b[2]['miss'] ) + count( $b[2]['extra'] );
			echo '<p>' . ( $n ? '<span class="bu-pillx is-bad"><i></i>' . esc_html( bdn_n( $n ) ) . ' समस्या</span>' : '<span class="bu-pillx"><i></i>सुरक्षित / intact</span>' ) . ' <small class="description">' . esc_html( wp_date( 'Y-m-d H:i', $b[2]['t'] ) ) . '</small></p>';
			foreach ( array( 'mod' => 'परिवर्तन भएका', 'miss' => 'हराएका', 'extra' => 'अनौठा थप फाइल' ) as $k => $l ) {
				if ( ! empty( $b[2][ $k ] ) ) { echo '<p><b>' . esc_html( $l ) . ':</b></p><ul style="margin:0 0 10px 18px;list-style:disc">'; foreach ( $b[2][ $k ] as $f ) { echo '<li><code>' . esc_html( $f ) . '</code></li>'; } echo '</ul>'; }
			}
		}
		echo '</div>';
		bdn_ui_card_close();
	}
	echo '</div>';
	bdn_ui_card_open( 'Uploads फोल्डर', bdn_n( $up['n'] ) . ' फाइल हेरियो · ' . wp_date( 'Y-m-d H:i', $up['t'] ), '🖼️' );
	echo '<div class="bu-pad">' . ( $up['bad'] ? '<p><span class="bu-pillx is-bad"><i></i>' . esc_html( bdn_n( count( $up['bad'] ) ) ) . ' कोड फाइल भेटियो</span></p><ul style="margin-left:18px;list-style:disc">' . implode( '', array_map( function ( $f ) { return '<li><code>' . esc_html( $f ) . '</code></li>'; }, $up['bad'] ) ) . '</ul><p class="description">यी फाइल होस्टिङको File Manager बाट जाँचेर मेटाउनुहोस्। चिन्नुहुन्न भने होस्टिङ सपोर्टलाई देखाउनुहोस्।</p>' : '<p><span class="bu-pillx"><i></i>सफा / clean</span> फोटो राख्ने ठाउँमा PHP वा script फाइल छैन।</p>' ) . '</div>';
	bdn_ui_card_close();
	bdn_page_close();
}

/* ======================================================================
 * लग पेजहरू
 * ==================================================================== */

function bdn_log_page( $type, $title, $sub, $icon ) {
	$q = sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ); // phpcs:ignore
	$types = 'both' === $type ? array( 'security', 'activity' ) : array( $type );
	$all   = array();
	foreach ( $types as $t ) { $l = get_option( 'bdn_log_' . $t, array() ); $all = array_merge( $all, is_array( $l ) ? $l : array() ); }
	$day   = time() - DAY_IN_SECONDS;
	$today = count( array_filter( $all, function ( $r ) use ( $day ) { return $r['t'] > $day; } ) );
	$users = count( array_unique( array_filter( wp_list_pluck( $all, 'u' ) ) ) );
	$fails = count( array_filter( $all, function ( $r ) use ( $day ) { return $r['t'] > $day && 'fail' === ( $r['k'] ?? '' ); } ) );
	bdn_page_open( $title, $sub, $icon, '', array( 'stats' => array( array( bdn_n( count( $all ) ), 'जम्मा अभिलेख' ), array( bdn_n( $today ), 'पछिल्लो २४ घण्टा' ), array( bdn_n( $users ), 'प्रयोगकर्ता' ), array( bdn_n( $fails ), 'आज असफल प्रयास' ) ) ) );
	bdn_log_table( $type, $q );
	bdn_page_close();
}

/* ======================================================================
 * 2FA, पासकी, लगइन लुकाउने, Protection पेज
 * ==================================================================== */

function bdn_users_sec_table() {
	$users = get_users( array( 'role__in' => array( 'administrator', 'editor', 'author', 'contributor' ), 'number' => 200 ) );
	echo '<div class="bdn-tablewrap"><table class="widefat bdn-table"><thead><tr><th>प्रयोगकर्ता</th><th>भूमिका</th><th>दुई-चरण</th><th>पासकी</th><th></th></tr></thead><tbody>';
	foreach ( $users as $u ) {
		$on  = bdn_2fa_on( $u->ID );
		$pk  = count( bdn_pk_list( $u->ID ) );
		$req = bdn_2fa_required( $u );
		echo '<tr><td><b>' . esc_html( $u->display_name ) . '</b><br><small>' . esc_html( $u->user_login ) . '</small></td><td>' . esc_html( implode( ', ', array_map( 'translate_user_role', array_map( function ( $r ) { return wp_roles()->roles[ $r ]['name'] ?? $r; }, $u->roles ) ) ) ) . '</td><td>' . ( $on ? '<span class="bu-pillx"><i></i>सक्रिय</span>' : ( $req ? '<span class="bu-pillx is-bad"><i></i>अनिवार्य, बाँकी</span>' : '<span class="bu-pillx is-off">बन्द</span>' ) ) . '</td><td>' . ( $pk ? '<span class="bu-pillx is-acc">🔑 ' . esc_html( bdn_n( $pk ) ) . '</span>' : '—' ) . '</td><td><a class="button button-small" href="' . esc_url( get_edit_user_link( $u->ID ) . '#bdn-2fa' ) . '">प्रोफाइल →</a></td></tr>';
	}
	echo '</tbody></table></div>';
}

function bdn_twofa_page() {
	$me = wp_get_current_user();
	bdn_page_open( 'दुई-चरण लगइन / Two-step login', 'पासवर्ड चोरी भए पनि फोनको ६ अंकको कोड बिना कोही भित्र पस्न सक्दैन (TOTP — Google/Microsoft Authenticator, Authy)', '🔐', '<a class="button button-primary" href="' . esc_url( admin_url( 'profile.php#bdn-2fa' ) ) . '">' . ( bdn_2fa_on( $me->ID ) ? '✓ मेरो 2FA सक्रिय छ' : 'मेरो खातामा सक्रिय गर्नुहोस्' ) . '</a>' );
	bdn_settings_form( 'twofa' );
	bdn_ui_card_open( 'प्रयोगकर्ताहरू', 'कसको खातामा 2FA र पासकी छ', '👥' );
	bdn_users_sec_table();
	bdn_ui_card_close();
	bdn_page_close();
}

function bdn_passkeys_page() {
	$n = 0;
	foreach ( bdn_pk_index() as $uid ) { $n++; }
	bdn_page_open( 'पासकी / Passkeys', 'फिंगरप्रिन्ट, अनुहार वा PIN (Windows Hello, Touch ID / Face ID, Android, फोनको QR) बाट पासवर्डबिना सुरक्षित लगइन', '🔑', '<a class="button button-primary" href="' . esc_url( admin_url( 'profile.php#bdn-passkeys' ) ) . '">+ मेरो पासकी थप्नुहोस्</a>', array( 'stats' => array( array( bdn_n( $n ), 'दर्ता भएका पासकी' ), array( is_ssl() || 'localhost' === bdn_rp_id() ? 'HTTPS ✓' : 'HTTPS ✕', 'पासकीलाई HTTPS चाहिन्छ' ) ) ) );
	bdn_settings_form( 'passkeys' );
	bdn_ui_card_open( 'प्रयोगकर्ताहरू', 'हराएको फोन/कम्प्युटरको पासकी प्रोफाइलबाट हटाउनुहोस्', '👥' );
	bdn_users_sec_table();
	bdn_ui_card_close();
	bdn_page_close();
}

function bdn_hidelogin_page() {
	$act = bdn_hl_active();
	$url = bdn_hl_url();
	bdn_page_open( 'लगइन पेज लुकाउने / Hide login', 'wp-login.php र wp-admin बाहिरकाले भेट्दैनन्; तपाईंको गोप्य ठेगानाबाट मात्र लगइन', '🚪', '', array( 'stats' => array( array( $act ? 'खुला ✓' : 'बन्द', 'अवस्था' ), array( '/' . bdn_hl_slug() . '/', 'लगइन ठेगाना' ) ) ) );
	echo '<section class="bu-card"><div class="bu-pad"><p style="font-size:15px">तपाईंको लगइन ठेगाना: <a href="' . esc_url( $url ) . '" target="_blank"><b>' . esc_html( $url ) . '</b></a> <button type="button" class="button button-small" data-copy="' . esc_attr( $url ) . '">कपी</button></p>';
	if ( ! get_option( 'permalink_structure' ) ) { echo '<p><span class="bu-pillx is-bad">Permalink "Plain" छ — यो सुविधा चल्न Settings → Permalinks मा "Post name" छान्नुहोस्।</span></p>'; }
	echo '<p class="description">⚠️ यो ठेगाना bookmark गर्नुहोस् र टिमलाई भन्नुहोस्। बिर्सनुभयो भने wp-config.php मा <code>define( \'BDN_HIDE_LOGIN_OFF\', true );</code> राखेर पुरानो wp-login.php खोल्न सकिन्छ।</p></div></section>';
	bdn_settings_form( 'hidelogin' );
	bdn_page_close();
}

add_action( 'bdn_saved_hidelogin', function () {
	$s = bdn_hl_slug();
	if ( get_page_by_path( $s ) ) { nova_update_opts( array( 'hl_slug' => $s . '-' . wp_rand( 10, 99 ) ) ); }
	bdn_log( 'security', 'लगइन ठेगाना बदलियो', '/' . bdn_hl_slug() . '/' );
} );

function bdn_protect_page() {
	$l = get_option( 'bdn_log_protect', array() );
	$l = is_array( $l ) ? $l : array();
	bdn_page_open( 'ड्यासबोर्ड सुरक्षा / Protection log', 'वाटरमार्क र Screenshot / Print प्रयासको अभिलेख', '📸', '', array( 'stats' => array( array( bdn_n( count( $l ) ), 'जम्मा प्रयास' ), array( bdn_n( count( array_filter( $l, function ( $r ) { return $r['t'] > time() - WEEK_IN_SECONDS; } ) ) ), 'यो हप्ता' ) ) ) );
	bdn_settings_form( 'protect' );
	bdn_ui_card_open( 'Screenshot लग', 'कसले कुन पेजमा screenshot/print थिच्यो', '🧾' );
	echo '<div class="bdn-tablewrap"><table class="widefat bdn-table"><thead><tr><th>कहिले</th><th>को</th><th>के</th><th>पेज</th><th>IP / उपकरण</th></tr></thead><tbody>';
	if ( ! $l ) { echo '<tr><td colspan="5">अहिलेसम्म कुनै प्रयास छैन।</td></tr>'; }
	foreach ( array_slice( $l, 0, 300 ) as $r ) {
		echo '<tr><td>' . esc_html( wp_date( 'Y-m-d H:i:s', $r['t'] ) ) . '</td><td>' . esc_html( $r['u'] ) . '</td><td><span class="bu-pillx is-warn">' . esc_html( $r['k'] ) . '</span></td><td>' . esc_html( $r['p'] ) . '</td><td><code>' . esc_html( $r['ip'] ) . '</code><br><small>' . esc_html( $r['ua'] ) . '</small></td></tr>';
	}
	echo '</tbody></table></div>';
	bdn_ui_card_close();
	bdn_page_close();
}
