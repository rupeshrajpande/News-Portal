<?php
/**
 * नयाँ मोड्युलहरू: लेखक प्रोफाइल, प्रिमियम/Paywall, सम्पादकीय कार्यप्रवाह, बोलेर लेख्ने, मितिअनुसार समाचार,
 * श्रेणी/मेनु फोटो, अपलोडमा वाटरमार्क, भाषा अनुवाद, पाठक च्याट, AI च्याटबोट, दैनिक समाचार इमेल
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'admin_menu', function () {
	bdn_add_page( 'writers', 'लेखक / Writers', 'manage_options', 'bdn-writers', 'bdn_writers_page' );
	bdn_add_page( 'paywall', 'प्रिमियम / Paywall', 'manage_options', 'bdn-paywall', 'bdn_paywall_page' );
	bdn_add_page( 'workflow', 'सम्पादकीय कार्यप्रवाह', 'edit_others_posts', 'bdn-workflow', 'bdn_workflow_page' );
	bdn_add_page( 'voicetype', 'बोलेर लेख्ने', 'manage_options', 'bdn-voicetype', function () { bdn_simple_tool_page( 'voicetype', 'बोलेर लेख्ने / Voice typing', 'समाचार लेख्दा माइक थिचेर बोल्नुहोस् — अक्षर आफैँ लेखिन्छ', '🎤', '<section class="bu-card"><div class="bu-pad"><p><b>कसरी:</b> नयाँ समाचार खोल्नुहोस् → शीर्षक वा समाचारको जुनसुकै ठाउँमा कर्सर राख्नुहोस् → तलको <b>🎤 बोलेर लेख्नुहोस्</b> थिच्नुहोस् र बोल्नुहोस्।</p><p><b>आदेश:</b> "पूर्णविराम" → । · "अल्पविराम" → , · "प्रश्नचिन्ह" → ? · "नयाँ अनुच्छेद" → नयाँ लाइन · "मेटाउनुहोस्" → अन्तिम वाक्य हटाउने।</p><p class="description">Chrome वा Edge मा, https साइटमा चल्छ। आवाज Google/Microsoft को सर्भरमा पठाइन्छ।</p></div></section>' ); } );
	bdn_add_page( 'datearchive', 'मितिअनुसार समाचार', 'manage_options', 'bdn-datearchive', function () { bdn_simple_tool_page( 'datearchive', 'मितिअनुसार समाचार', 'वि.सं. मितिबाट समाचार खोज्ने पेज र पात्रो', '🗓️', '<section class="bu-card"><div class="bu-pad"><p>ठेगाना: <code>' . esc_html( home_url( '/' . bdn_da_slug() . '/२०८३/०८/१९/' ) ) . '</code> (नेपाली वा अंग्रेजी अंक दुवै चल्छ)।</p><p>कुनै पेजमा <code>[bdn_date_archive]</code> राख्नुहोस् — मिति छान्ने बाकस र महिनाको पात्रो देखिन्छ।</p></div></section>' ); } );
	bdn_add_page( 'catimg', 'श्रेणी र मेनु फोटो', 'manage_options', 'bdn-catimg', function () { bdn_simple_tool_page( 'catimg', 'श्रेणी फोटो र मेनु फोटो', 'Posts → Categories मा फोटो/आइकन; Appearance → Menus मा हरेक आइटमको फोटो वा इमोजी', '🖼️' ); } );
	bdn_add_page( 'uploadwm', 'अपलोड वाटरमार्क', 'manage_options', 'bdn-uploadwm', function () { bdn_simple_tool_page( 'uploadwm', 'अपलोडमा वाटरमार्क', 'नयाँ फोटो अपलोड हुँदा लोगो आफैँ (मूल फाइलमै)', '💧', '<div class="notice notice-warning inline" style="margin:0 0 14px;border-radius:12px"><p>वाटरमार्क मूल फोटोमै लाग्छ र फर्काउन मिल्दैन। पहिले परीक्षण गर्नुहोस्। PHP GD चाहिन्छ' . ( function_exists( 'imagecreatefromstring' ) ? ' (✓ छ)।' : ' (✕ छैन)।' ) . '</p></div>' ); } );
	bdn_add_page( 'translate', 'भाषा अनुवाद', 'manage_options', 'bdn-translate', function () { bdn_simple_tool_page( 'translate', 'भाषा अनुवाद / Translate', 'पाठकले नेपाली, English वा हिन्दी छानेर साइट पढ्ने', '🌐' ); } );
	bdn_add_page( 'readerchat', 'पाठक च्याट', 'edit_others_posts', 'bdn-readerchat', 'bdn_rc_page' );
	bdn_add_page( 'chatbot', 'AI च्याटबोट', 'manage_options', 'bdn-chatbot', function () { bdn_simple_tool_page( 'chatbot', 'AI च्याटबोट', 'पाठकका प्रश्नको उत्तर साइटकै समाचारबाट (AI कुञ्जी नभए खोजमा आधारित)', '🤖', '<div class="notice notice-info inline" style="margin:0 0 14px;border-radius:12px"><p>AI सेवा: ' . ( function_exists( 'nova_ai_ready' ) && nova_ai_ready() ? '✅ जोडिएको (' . esc_html( nova_ai_provider() ) . ')' : '○ जोडिएको छैन — खोजमा आधारित उत्तर। <a href="' . esc_url( admin_url( 'admin.php?page=nova#ai' ) ) . '">AI सहायक खोल्नुहोस्</a>' ) . '</p></div>' ); } );
	bdn_add_page( 'newsletter', 'दैनिक समाचार इमेल', 'manage_options', 'bdn-newsletter', 'bdn_nl_page' );
}, 22 );

/* ======================================================================
 * लेखक / Writers
 * ==================================================================== */

bdn_fields( 'writers', array(
	'लेखक|' => array(
		array( 'wr_box', 'toggle', 'समाचारमा लेखक बक्स (फोटो, परिचय, सामाजिक)', '' ),
		array( 'wr_coauth', 'toggle', 'सह-लेखक (एकभन्दा बढी लेखक)', 'सम्पादकमा "सह-लेखक" बाकस आउँछ।' ),
		array( 'wr_pages', 'toggle', 'लेखक पेजमा कभर फोटो र सामाजिक लिंक', '' ),
	),
) );

function bdn_wr_socials() { return array( 'facebook' => 'Facebook', 'x' => 'X', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok', 'website' => 'Website' ); }
function bdn_wr_photo( $uid, $size = 96 ) {
	$p = get_user_meta( $uid, 'bdn_w_photo', true );
	return $p ? '<img class="bdn-wr-ph" src="' . esc_url( $p ) . '" alt="" width="' . (int) $size . '" height="' . (int) $size . '" loading="lazy">' : get_avatar( $uid, $size );
}
function bdn_wr_verified( $uid ) { return (bool) get_user_meta( $uid, 'bdn_w_verified', true ); }
function bdn_wr_badge( $uid ) { return bdn_wr_verified( $uid ) ? ' <span class="bdn-vbadge" title="प्रमाणित">✔</span>' : ''; }
function bdn_wr_social_html( $uid ) {
	$s = (array) get_user_meta( $uid, 'bdn_social', true );
	$h = '';
	foreach ( bdn_wr_socials() as $k => $l ) { if ( ! empty( $s[ $k ] ) ) { $h .= '<a href="' . esc_url( $s[ $k ] ) . '" target="_blank" rel="noopener me">' . esc_html( $l ) . '</a>'; } }
	return $h ? '<div class="bdn-wr-soc">' . $h . '</div>' : '';
}
function bdn_wr_coauthors( $post_id ) { return array_filter( array_map( 'absint', (array) get_post_meta( $post_id, 'bdn_coauthors', true ) ) ); }

if ( bdn_tool_on( 'writers' ) ) {
	add_action( 'show_user_profile', 'bdn_wr_fields', 20 );
	add_action( 'edit_user_profile', 'bdn_wr_fields', 20 );
	add_action( 'personal_options_update', 'bdn_wr_save' );
	add_action( 'edit_user_profile_update', 'bdn_wr_save' );

	add_filter( 'nova_byline', function ( $name, $post ) {
		if ( ! nova_opt( 'wr_coauth' ) || ! $post || nova_meta( $post->ID, 'reporter' ) ) { return $name; }
		$names = array( $name );
		foreach ( bdn_wr_coauthors( $post->ID ) as $u ) { $d = get_the_author_meta( 'display_name', $u ); if ( $d ) { $names[] = $d; } }
		return count( $names ) > 1 ? implode( ', ', array_slice( $names, 0, -1 ) ) . ' र ' . end( $names ) : $name;
	}, 10, 2 );

	add_filter( 'nova_author_box_html', function ( $h, $post ) {
		if ( ! nova_opt( 'wr_box' ) || nova_meta( $post->ID, 'reporter' ) ) { return $h; }
		$ids = array_unique( array_merge( array( (int) $post->post_author ), nova_opt( 'wr_coauth' ) ? bdn_wr_coauthors( $post->ID ) : array() ) );
		$o   = '';
		foreach ( $ids as $a ) {
			$des = get_the_author_meta( 'nova_designation', $a );
			$bio = get_the_author_meta( 'description', $a );
			$o  .= '<section class="nv-abox bdn-wr-box">' . bdn_wr_photo( $a, 72 ) . '<div><span class="nv-abox__k">' . esc_html( $des ? $des : 'लेखक' ) . '</span><h2 class="nv-abox__n"><a href="' . esc_url( get_author_posts_url( $a ) ) . '">' . esc_html( get_the_author_meta( 'display_name', $a ) ) . '</a>' . bdn_wr_badge( $a ) . '</h2>' . ( $bio ? '<p>' . esc_html( wp_trim_words( $bio, 40 ) ) . '</p>' : '' ) . bdn_wr_social_html( $a ) . '</div></section>';
		}
		return $o;
	}, 10, 2 );

	add_filter( 'nova_author_hero_extra', function ( $h, $u ) {
		if ( ! nova_opt( 'wr_pages' ) ) { return $h; }
		$cover = get_user_meta( $u->ID, 'bdn_w_cover', true );
		$n     = count_user_posts( $u->ID, 'post', true );
		return ( $cover ? '<style>.nv-ahero{background:linear-gradient(rgba(10,15,30,.55),rgba(10,15,30,.75)),url(' . esc_url( $cover ) . ') center/cover!important;color:#fff}.nv-ahero *{color:#fff}</style>' : '' ) . '<div class="nv-ahero__ava">' . bdn_wr_photo( $u->ID, 84 ) . '</div><p class="bdn-wr-meta">' . ( bdn_wr_verified( $u->ID ) ? '<span class="bdn-vbadge">✔</span> प्रमाणित लेखक · ' : '' ) . esc_html( nova_digits( $n ) ) . ' समाचार</p>' . bdn_wr_social_html( $u->ID );
	}, 10, 2 );

	add_action( 'add_meta_boxes_post', function () {
		if ( ! nova_opt( 'wr_coauth' ) ) { return; }
		add_meta_box( 'bdn-coauth', '👥 सह-लेखक', function ( $post ) {
			wp_nonce_field( 'bdn_coauth', 'bdn_coauth_n' );
			$cur = bdn_wr_coauthors( $post->ID );
			echo '<select name="bdn_coauthors[]" multiple size="5" style="width:100%">';
			foreach ( bdn_reporters() as $u ) { if ( (int) $u->ID !== (int) $post->post_author ) { echo '<option value="' . (int) $u->ID . '"' . selected( in_array( (int) $u->ID, $cur, true ), true, false ) . '>' . esc_html( $u->display_name ) . '</option>'; } }
			echo '</select><p class="description">Ctrl/⌘ थिचेर धेरै छान्नुहोस्।</p>';
		}, 'post', 'side' );
	} );
	add_action( 'save_post_post', function ( $id ) {
		if ( ! isset( $_POST['bdn_coauth_n'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bdn_coauth_n'] ) ), 'bdn_coauth' ) || ! current_user_can( 'edit_post', $id ) ) { return; }
		update_post_meta( $id, 'bdn_coauthors', array_map( 'absint', (array) wp_unslash( $_POST['bdn_coauthors'] ?? array() ) ) ); // phpcs:ignore
	} );

	add_shortcode( 'bdn_writers', function ( $a ) {
		$a     = shortcode_atts( array( 'role' => '', 'count' => 60 ), $a );
		$users = get_users( array( 'capability' => 'edit_posts', 'number' => (int) $a['count'], 'orderby' => 'post_count', 'order' => 'DESC', 'has_published_posts' => array( 'post' ) ) );
		$h     = '<div class="bdn-writers">';
		foreach ( $users as $u ) {
			$h .= '<a class="bdn-writer" href="' . esc_url( get_author_posts_url( $u->ID ) ) . '">' . bdn_wr_photo( $u->ID, 88 ) . '<b>' . esc_html( $u->display_name ) . bdn_wr_badge( $u->ID ) . '</b><small>' . esc_html( get_user_meta( $u->ID, 'nova_designation', true ) ?: 'लेखक' ) . '</small><span>' . esc_html( nova_digits( count_user_posts( $u->ID, 'post', true ) ) ) . ' समाचार</span></a>';
		}
		return $h . '</div>';
	} );
}

function bdn_wr_fields( $u ) {
	$s = (array) get_user_meta( $u->ID, 'bdn_social', true );
	wp_enqueue_media();
	echo '<h2 id="bdn-writer">✍️ लेखक प्रोफाइल / Writer profile</h2><table class="form-table">';
	foreach ( array( 'bdn_w_photo' => 'प्रोफाइल फोटो', 'bdn_w_cover' => 'कभर फोटो (लेखक पेजमा)' ) as $k => $l ) {
		$v = get_user_meta( $u->ID, $k, true );
		echo '<tr><th>' . esc_html( $l ) . '</th><td><input type="url" class="regular-text" name="' . esc_attr( $k ) . '" value="' . esc_attr( $v ) . '" placeholder="https://…"> <button type="button" class="button" onclick="var i=this.previousElementSibling,f=wp.media({multiple:false,library:{type:\'image\'}});f.on(\'select\',function(){i.value=f.state().get(\'selection\').first().toJSON().url});f.open()">छान्नुहोस्</button></td></tr>';
	}
	foreach ( bdn_wr_socials() as $k => $l ) { echo '<tr><th>' . esc_html( $l ) . '</th><td><input type="url" class="regular-text" name="bdn_social[' . esc_attr( $k ) . ']" value="' . esc_attr( $s[ $k ] ?? '' ) . '"></td></tr>'; }
	if ( current_user_can( 'manage_options' ) ) { echo '<tr><th>प्रमाणित ✔</th><td><label><input type="checkbox" name="bdn_w_verified" value="1"' . checked( bdn_wr_verified( $u->ID ), true, false ) . '> यो लेखकलाई प्रमाणित ब्याज दिने</label></td></tr>'; }
	echo '</table>';
}
function bdn_wr_save( $id ) {
	if ( ! current_user_can( 'edit_user', $id ) || ! isset( $_POST['bdn_social'] ) ) { return; } // phpcs:ignore
	foreach ( array( 'bdn_w_photo', 'bdn_w_cover' ) as $k ) { update_user_meta( $id, $k, esc_url_raw( wp_unslash( $_POST[ $k ] ?? '' ) ) ); } // phpcs:ignore
	$s = array();
	foreach ( array_keys( bdn_wr_socials() ) as $k ) { $v = esc_url_raw( wp_unslash( $_POST['bdn_social'][ $k ] ?? '' ) ); if ( $v ) { $s[ $k ] = $v; } } // phpcs:ignore
	update_user_meta( $id, 'bdn_social', $s );
	if ( current_user_can( 'manage_options' ) ) { update_user_meta( $id, 'bdn_w_verified', empty( $_POST['bdn_w_verified'] ) ? 0 : 1 ); } // phpcs:ignore
}

function bdn_writers_page() {
	$users = bdn_reporters();
	bdn_page_open( 'लेखक / Writers', 'लेखक प्रोफाइल, सह-लेखक, लेखक बक्स र लेखक सूची', '✍️', '', array( 'stats' => array( array( bdn_n( count( $users ) ), 'लेखक' ), array( bdn_n( count( array_filter( $users, function ( $u ) { return bdn_wr_verified( $u->ID ); } ) ) ), 'प्रमाणित' ) ) ) );
	bdn_settings_form( 'writers' );
	bdn_ui_card_open( 'लेखकहरू', 'प्रोफाइल थिचेर फोटो, कभर, सामाजिक लिंक र प्रमाणित ब्याज मिलाउनुहोस्। लेखक सूची: [bdn_writers]', '👥' );
	echo '<div class="bdn-tablewrap"><table class="widefat bdn-table"><thead><tr><th>लेखक</th><th>पद</th><th>समाचार</th><th>प्रमाणित</th><th></th></tr></thead><tbody>';
	foreach ( $users as $u ) { echo '<tr><td style="display:flex;gap:10px;align-items:center">' . bdn_wr_photo( $u->ID, 36 ) . '<b>' . esc_html( $u->display_name ) . '</b></td><td>' . esc_html( get_user_meta( $u->ID, 'nova_designation', true ) ) . '</td><td>' . esc_html( bdn_n( count_user_posts( $u->ID ) ) ) . '</td><td>' . ( bdn_wr_verified( $u->ID ) ? '<span class="bu-pillx is-acc">✔ प्रमाणित</span>' : '—' ) . '</td><td><a class="button button-small" href="' . esc_url( get_edit_user_link( $u->ID ) . '#bdn-writer' ) . '">प्रोफाइल →</a></td></tr>'; } // phpcs:ignore
	echo '</tbody></table></div>';
	bdn_ui_card_close();
	bdn_page_close();
}

/* ======================================================================
 * प्रिमियम समाचार / Paywall
 * ==================================================================== */

bdn_fields( 'paywall', array(
	'Paywall|प्रिमियम चिन्ह लगाएका समाचारमा मात्र' => array(
		array( 'pw_free', 'number', 'निःशुल्क देखिने अनुच्छेद', '', array( 'min' => 0, 'max' => 20 ) ),
		array( 'pw_msg', 'text', 'ताला सन्देश', '' ),
		array( 'pw_plans', 'textarea', 'योजना (एक लाइनमा: नाम | मूल्य | दिन)', 'जस्तै: मासिक | रु. १५० | 30', array( 'rows' => 3 ) ),
		array( 'pw_pay', 'textarea', 'भुक्तानी तरिका', 'eSewa/Khalti नम्बर, बैंक खाता, QR लिंक — तिरेपछि सम्पर्क गर्न भन्नुहोस्।', array( 'rows' => 3 ) ),
		array( 'pw_contact', 'text', 'सम्पर्क (फोन/WhatsApp/इमेल)', '' ),
		array( 'pw_noads', 'toggle', 'सदस्यलाई विज्ञापन नदेखाउने', '' ),
	),
) );

function bdn_pw_is_premium( $id ) { return bdn_tool_on( 'paywall' ) && (bool) get_post_meta( $id, 'bdn_premium', true ); }
function bdn_pw_member( $uid = null ) {
	$uid = null === $uid ? get_current_user_id() : $uid;
	if ( ! $uid ) { return false; }
	if ( user_can( $uid, 'edit_others_posts' ) ) { return true; }
	return (int) get_user_meta( $uid, 'bdn_member_until', true ) > time();
}
function bdn_pw_plans() {
	$o = array();
	foreach ( preg_split( '/\r\n|\n/', (string) nova_opt( 'pw_plans' ) ) as $l ) { $p = array_map( 'trim', explode( '|', $l ) ); if ( count( $p ) >= 3 && $p[0] ) { $o[] = $p; } }
	return $o;
}
function bdn_pw_plans_html() {
	$h = '<div class="bdn-pw-plans">';
	foreach ( bdn_pw_plans() as $p ) { $h .= '<div class="bdn-pw-plan"><b>' . esc_html( $p[0] ) . '</b><strong>' . esc_html( $p[1] ) . '</strong><small>' . esc_html( nova_digits( (int) $p[2] ) ) . ' दिन</small></div>'; }
	$h .= '</div>';
	if ( nova_opt( 'pw_pay' ) ) { $h .= '<div class="bdn-pw-pay">' . wp_kses_post( wpautop( nova_opt( 'pw_pay' ) ) ) . '</div>'; }
	if ( nova_opt( 'pw_contact' ) ) { $h .= '<p class="bdn-pw-c">सम्पर्क: <b>' . esc_html( nova_opt( 'pw_contact' ) ) . '</b></p>'; }
	return $h;
}

if ( bdn_tool_on( 'paywall' ) ) {
	add_filter( 'the_content', function ( $c ) {
		if ( is_admin() || ! is_singular() || ! in_the_loop() || ! bdn_pw_is_premium( get_the_ID() ) || bdn_pw_member() ) { return $c; }
		$parts = preg_split( '#(</p>)#i', $c, -1, PREG_SPLIT_DELIM_CAPTURE );
		$keep  = '';
		$n     = 0;
		$max   = max( 0, (int) nova_opt( 'pw_free' ) );
		for ( $i = 0; $i < count( $parts ) && $n < $max; $i++ ) { $keep .= $parts[ $i ]; if ( 0 === strcasecmp( $parts[ $i ], '</p>' ) ) { $n++; } }
		$login = is_user_logged_in() ? '' : ' <a href="' . esc_url( wp_login_url( get_permalink() ) ) . '">पहिल्यै सदस्य? लगइन गर्नुहोस्</a>';
		return $keep . '<div class="bdn-pw bdn-no-read"><div class="bdn-pw__fade"></div><div class="bdn-pw__box"><span>👑 प्रिमियम</span><h3>' . esc_html( nova_opt( 'pw_msg' ) ) . '</h3>' . bdn_pw_plans_html() . '<p class="bdn-pw__l">' . $login . '</p></div></div>';
	}, 20 );
	add_filter( 'the_title', function ( $t, $id = 0 ) {
		if ( is_admin() || ! $id || ! in_the_loop() || ! bdn_pw_is_premium( $id ) ) { return $t; }
		return '<span class="bdn-crown" title="प्रिमियम">👑</span> ' . $t;
	}, 10, 2 );
	add_filter( 'nova_ad_html', function ( $h ) { return nova_opt( 'pw_noads' ) && is_user_logged_in() && bdn_pw_member() && ! current_user_can( 'edit_others_posts' ) ? '' : $h; }, 99 );
	add_filter( 'nova_schema_graph', function ( $g ) {
		if ( ! is_singular() || ! bdn_pw_is_premium( get_queried_object_id() ) ) { return $g; }
		foreach ( $g as $i => $n ) { if ( 'NewsArticle' === ( $n['@type'] ?? '' ) ) { $g[ $i ]['isAccessibleForFree'] = false; $g[ $i ]['hasPart'] = array( '@type' => 'WebPageElement', 'isAccessibleForFree' => false, 'cssSelector' => '.bdn-pw' ); } }
		return $g;
	}, 20 );
	add_shortcode( 'bdn_plans', function () { return '<div class="bdn-pw__box bdn-pw__box--page">' . bdn_pw_plans_html() . '</div>'; } );
	add_action( 'post_submitbox_misc_actions', function ( $post ) {
		if ( 'post' !== $post->post_type ) { return; }
		wp_nonce_field( 'bdn_pw', 'bdn_pw_n' );
		echo '<div class="misc-pub-section"><label><input type="checkbox" name="bdn_premium" value="1"' . checked( (bool) get_post_meta( $post->ID, 'bdn_premium', true ), true, false ) . '> 👑 <b>प्रिमियम समाचार</b></label></div>';
	} );
	add_action( 'add_meta_boxes_post', function () {
		add_meta_box( 'bdn-premium', '👑 प्रिमियम', function ( $post ) {
			wp_nonce_field( 'bdn_pw', 'bdn_pw_n2' );
			echo '<label><input type="checkbox" name="bdn_premium" value="1"' . checked( (bool) get_post_meta( $post->ID, 'bdn_premium', true ), true, false ) . '> सदस्यलाई मात्र पूरा देखाउने</label>';
		}, 'post', 'side', 'high', array( '__back_compat_meta_box' => true ) );
	} );
	add_action( 'save_post_post', function ( $id ) {
		$ok = ( isset( $_POST['bdn_pw_n'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bdn_pw_n'] ) ), 'bdn_pw' ) ) || ( isset( $_POST['bdn_pw_n2'] ) && wp_verify_nonce( sanitize_key( wp_unslash( $_POST['bdn_pw_n2'] ) ), 'bdn_pw' ) );
		if ( ! $ok || ! current_user_can( 'edit_post', $id ) ) { return; }
		if ( empty( $_POST['bdn_premium'] ) ) { delete_post_meta( $id, 'bdn_premium' ); } else { update_post_meta( $id, 'bdn_premium', 1 ); }
	} );
	add_filter( 'post_class', function ( $c, $cls, $id ) { if ( bdn_pw_is_premium( $id ) ) { $c[] = 'is-premium'; } return $c; }, 10, 3 );
}

add_action( 'admin_post_bdn_pw_member', function () {
	check_admin_referer( 'bdn_pw_member' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$who  = sanitize_text_field( wp_unslash( $_POST['who'] ?? '' ) );
	$days = absint( $_POST['days'] ?? 0 );
	$u    = is_email( $who ) ? get_user_by( 'email', $who ) : get_user_by( 'login', $who );
	if ( ! $u && is_email( $who ) ) {
		$uid = wp_insert_user( array( 'user_login' => sanitize_user( strtok( $who, '@' ) . wp_rand( 10, 99 ) ), 'user_email' => $who, 'user_pass' => wp_generate_password( 14 ), 'role' => 'subscriber' ) );
		if ( ! is_wp_error( $uid ) ) { $u = get_userdata( $uid ); wp_new_user_notification( $uid, null, 'user' ); }
	}
	$msg = 'प्रयोगकर्ता भेटिएन।';
	if ( $u ) {
		$cur = max( time(), (int) get_user_meta( $u->ID, 'bdn_member_until', true ) );
		update_user_meta( $u->ID, 'bdn_member_until', 0 === $days ? 0 : $cur + $days * DAY_IN_SECONDS );
		bdn_log( 'activity', 'प्रिमियम सदस्यता', $u->user_login . ' · ' . $days . ' दिन' );
		$msg = 0 === $days ? $u->display_name . ' को सदस्यता हटाइयो।' : $u->display_name . ' को सदस्यता ' . wp_date( 'Y-m-d', $cur + $days * DAY_IN_SECONDS ) . ' सम्म।';
	}
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-paywall&bdn_msg=' . rawurlencode( $msg ) ) );
	exit;
} );

function bdn_paywall_page() {
	$mem = get_users( array( 'meta_key' => 'bdn_member_until', 'meta_value' => time(), 'meta_compare' => '>', 'meta_type' => 'NUMERIC', 'number' => 300 ) );
	$pp  = get_posts( array( 'meta_key' => 'bdn_premium', 'meta_value' => '1', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	bdn_page_open( 'प्रिमियम समाचार / Paywall', 'प्रिमियम समाचारमा सुरुका केही अनुच्छेद निःशुल्क; बाँकी सदस्यलाई', '👑', '', array( 'stats' => array( array( bdn_n( count( $mem ) ), 'सक्रिय सदस्य' ), array( bdn_n( count( $pp ) ), 'प्रिमियम समाचार' ) ) ) );
	bdn_settings_form( 'paywall' );
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_pw_member">';
	wp_nonce_field( 'bdn_pw_member' );
	bdn_ui_card_open( 'सदस्य थप्नुहोस् / म्याद थप्नुहोस्', 'भुक्तानी पुष्टि भएपछि। नयाँ इमेल भए खाता आफैँ बन्छ र पासवर्ड इमेल जान्छ।', '➕' );
	$opts = '';
	foreach ( bdn_pw_plans() as $p ) { $opts .= '<option value="' . (int) $p[2] . '">' . esc_html( $p[0] . ' — ' . $p[2] . ' दिन' ) . '</option>'; }
	bdn_ui_row( 'इमेल वा username', '', '<input type="text" name="who" required placeholder="reader@example.com">' );
	bdn_ui_row( 'योजना', '०: सदस्यता हटाउने', '<select name="days">' . $opts . '<option value="0">— हटाउने —</option></select> <button class="button button-primary">लागू गर्नुहोस्</button>' );
	bdn_ui_card_close();
	echo '</form>';
	bdn_ui_card_open( 'सक्रिय सदस्य', '', '👥' );
	echo '<div class="bdn-tablewrap"><table class="widefat bdn-table"><thead><tr><th>सदस्य</th><th>इमेल</th><th>म्याद</th></tr></thead><tbody>';
	if ( ! $mem ) { echo '<tr><td colspan="3">अहिलेसम्म सदस्य छैनन्।</td></tr>'; }
	foreach ( $mem as $u ) { $t = (int) get_user_meta( $u->ID, 'bdn_member_until', true ); echo '<tr><td>' . esc_html( $u->display_name ) . '</td><td>' . esc_html( $u->user_email ) . '</td><td>' . esc_html( wp_date( 'Y-m-d', $t ) . ' (' . bdn_n( (int) ceil( ( $t - time() ) / DAY_IN_SECONDS ) ) . ' दिन)' ) . '</td></tr>'; }
	echo '</tbody></table></div>';
	bdn_ui_card_close();
	bdn_page_close();
}

/* ======================================================================
 * सम्पादकीय कार्यप्रवाह
 * ==================================================================== */

bdn_fields( 'workflow', array(
	'प्रकाशनअघि जाँच|' => array(
		array( 'wf_check', 'toggle', 'सम्पादकमा जाँचसूची देखाउने', 'शीर्षक, फोटो, श्रेणी, उपशीर्षक, स्रोत, लम्बाइ र SEO अंक।' ),
		array( 'wf_minwords', 'number', 'न्यूनतम शब्द', '', array( 'min' => 0, 'max' => 3000 ) ),
		array( 'wf_need_sub', 'toggle', 'सह-शीर्षक अनिवार्य', '' ),
		array( 'wf_need_src', 'toggle', 'स्रोत/संवाददाता अनिवार्य', '' ),
		array( 'wf_block', 'toggle', 'जाँच पूरा नभए रिपोर्टरले प्रकाशित गर्न नपाउने', 'सम्पादक र प्रशासकलाई लागू हुँदैन; समाचार "समीक्षामा" जान्छ।' ),
	),
) );

function bdn_wf_checks( $post ) {
	$post  = get_post( $post );
	$text  = trim( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) );
	$words = $text ? count( preg_split( '/\s+/u', $text ) ) : 0;
	$cats  = wp_get_post_categories( $post->ID );
	$c     = array(
		array( mb_strlen( $post->post_title ) >= 10, 'शीर्षक', true ),
		array( has_post_thumbnail( $post ), 'फिचर फोटो', true ),
		array( $cats && ! ( 1 === count( $cats ) && (int) get_option( 'default_category' ) === (int) $cats[0] ), 'श्रेणी', true ),
		array( (bool) nova_meta( $post->ID, 'subtitle' ), 'सह-शीर्षक', (bool) nova_opt( 'wf_need_sub' ) ),
		array( (bool) ( nova_meta( $post->ID, 'reporter' ) || nova_meta( $post->ID, 'location' ) || preg_match( '/स्रोत|अनुसार/u', $text ) ), 'स्रोत / संवाददाता', (bool) nova_opt( 'wf_need_src' ) ),
		array( $words >= (int) nova_opt( 'wf_minwords' ), 'लम्बाइ (' . nova_digits( $words ) . ' शब्द)', true ),
	);
	if ( function_exists( 'bdn_seo_post_scores' ) && bdn_tool_on( 'seo' ) ) { $s = bdn_seo_post_scores( $post ); $c[] = array( $s['seo'] >= 60, 'SEO अंक ' . nova_digits( $s['seo'] ), false ); }
	return $c;
}
function bdn_wf_state( $id ) { return (string) get_post_meta( $id, 'bdn_wf', true ); }
function bdn_wf_note( $id, $msg, $type = 'note' ) {
	$n = (array) get_post_meta( $id, 'bdn_wf_notes', true );
	$n = array_filter( $n );
	$u = wp_get_current_user();
	$n[] = array( 't' => time(), 'u' => $u->display_name, 'k' => $type, 'm' => mb_substr( sanitize_textarea_field( $msg ), 0, 1000 ) );
	update_post_meta( $id, 'bdn_wf_notes', array_slice( $n, -50 ) );
}

if ( bdn_tool_on( 'workflow' ) ) {
	add_action( 'add_meta_boxes_post', function () {
		add_meta_box( 'bdn-wf', '📝 सम्पादकीय कार्यप्रवाह', 'bdn_wf_box', 'post', 'side', 'high' );
	} );
	add_action( 'wp_ajax_bdn_wf', function () {
		check_ajax_referer( 'bdn_wf', 'nonce' );
		$id = absint( $_POST['id'] ?? 0 ); // phpcs:ignore
		$do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) ); // phpcs:ignore
		$m  = wp_unslash( $_POST['msg'] ?? '' ); // phpcs:ignore
		if ( ! current_user_can( 'edit_post', $id ) ) { wp_send_json_error( 'अनुमति छैन।' ); }
		$ed = current_user_can( 'edit_others_posts' );
		if ( 'note' === $do && trim( $m ) ) { bdn_wf_note( $id, $m ); }
		elseif ( 'back' === $do && $ed ) {
			bdn_wf_note( $id, $m ? $m : 'सुधारका लागि फिर्ता पठाइयो।', 'back' );
			update_post_meta( $id, 'bdn_wf', 'back' );
			if ( 'publish' !== get_post_status( $id ) ) { wp_update_post( array( 'ID' => $id, 'post_status' => 'draft' ) ); }
			$au = get_userdata( (int) get_post_field( 'post_author', $id ) );
			if ( $au && $au->user_email && $au->ID !== get_current_user_id() ) { wp_mail( $au->user_email, 'समाचार फिर्ता: ' . get_the_title( $id ), "सम्पादकको टिप्पणी:\n\n" . ( $m ? $m : 'सुधारका लागि फिर्ता पठाइयो।' ) . "\n\n" . get_edit_post_link( $id, 'raw' ) ); }
			bdn_log( 'activity', 'समाचार फिर्ता पठाइयो', get_the_title( $id ) );
		} elseif ( 'ok' === $do && $ed ) {
			bdn_wf_note( $id, $m ? $m : 'स्वीकृत ✓', 'ok' );
			update_post_meta( $id, 'bdn_wf', 'ok' );
			bdn_log( 'activity', 'समाचार स्वीकृत', get_the_title( $id ) );
		} elseif ( 'review' === $do ) {
			bdn_wf_note( $id, $m ? $m : 'समीक्षाका लागि पठाइयो।', 'review' );
			update_post_meta( $id, 'bdn_wf', 'review' );
			if ( 'publish' !== get_post_status( $id ) ) { wp_update_post( array( 'ID' => $id, 'post_status' => 'pending' ) ); }
		} else { wp_send_json_error( 'मिलेन।' ); }
		wp_send_json_success();
	} );
	if ( nova_opt( 'wf_block' ) ) {
		add_filter( 'wp_insert_post_data', function ( $data, $arr ) {
			if ( 'post' !== $data['post_type'] || 'publish' !== $data['post_status'] || current_user_can( 'edit_others_posts' ) || empty( $arr['ID'] ) ) { return $data; }
			$p = get_post( $arr['ID'] );
			if ( ! $p ) { return $data; }
			$tmp = clone $p; $tmp->post_title = $data['post_title']; $tmp->post_content = $data['post_content'];
			foreach ( bdn_wf_checks( $tmp ) as $c ) { if ( $c[2] && ! $c[0] ) { $data['post_status'] = 'pending'; set_transient( 'bdn_wf_blocked_' . get_current_user_id(), $c[1], 120 ); break; } }
			return $data;
		}, 20, 2 );
		add_action( 'admin_notices', function () {
			$b = get_transient( 'bdn_wf_blocked_' . get_current_user_id() );
			if ( $b ) { delete_transient( 'bdn_wf_blocked_' . get_current_user_id() ); echo '<div class="notice notice-warning"><p>📝 जाँचसूची पूरा नभएकाले समाचार <b>समीक्षामा</b> पठाइयो (बाँकी: ' . esc_html( $b ) . ')।</p></div>'; }
		} );
	}
}

function bdn_wf_box( $post ) {
	$st  = bdn_wf_state( $post->ID );
	$lab = array( 'back' => array( '↩ फिर्ता पठाइएको', '#B45309' ), 'ok' => array( '✓ स्वीकृत', '#15803D' ), 'review' => array( '⏳ समीक्षामा', '#2563EB' ) );
	echo '<div class="bdn-wf" data-id="' . (int) $post->ID . '" data-nonce="' . esc_attr( wp_create_nonce( 'bdn_wf' ) ) . '">';
	if ( isset( $lab[ $st ] ) ) { echo '<p><b style="color:' . esc_attr( $lab[ $st ][1] ) . '">' . esc_html( $lab[ $st ][0] ) . '</b></p>'; }
	if ( nova_opt( 'wf_check' ) ) {
		echo '<ul class="bdn-wf-check" style="margin:0 0 10px">';
		foreach ( bdn_wf_checks( $post ) as $c ) { echo '<li style="margin:3px 0">' . ( $c[0] ? '✅' : ( $c[2] ? '❌' : '⚠️' ) ) . ' ' . esc_html( $c[1] ) . ( $c[2] ? '' : ' <small style="color:#64748b">(सल्लाह)</small>' ) . '</li>'; }
		echo '</ul><p class="description" style="margin-top:-4px">सुरक्षित गरेपछि अद्यावधिक हुन्छ।</p>';
	}
	$notes = array_filter( (array) get_post_meta( $post->ID, 'bdn_wf_notes', true ) );
	if ( $notes ) {
		echo '<div style="max-height:180px;overflow:auto;border:1px solid #e5e7eb;border-radius:8px;padding:6px 8px;margin-bottom:8px">';
		foreach ( array_reverse( $notes ) as $n ) { echo '<p style="margin:4px 0;font-size:12.5px"><b>' . esc_html( $n['u'] ) . '</b> <small style="color:#64748b">' . esc_html( human_time_diff( $n['t'] ) ) . ' अघि</small><br>' . esc_html( $n['m'] ) . '</p>'; }
		echo '</div>';
	}
	echo '<textarea rows="2" style="width:100%" placeholder="नोट लेख्नुहोस्…" data-wf-msg></textarea><p style="display:flex;gap:4px;flex-wrap:wrap"><button type="button" class="button button-small" data-wf="note">💬 नोट</button>';
	if ( current_user_can( 'edit_others_posts' ) ) { echo '<button type="button" class="button button-small" data-wf="back">↩ फिर्ता पठाउने</button><button type="button" class="button button-small button-primary" data-wf="ok">✓ स्वीकृत</button>'; }
	else { echo '<button type="button" class="button button-small button-primary" data-wf="review">⏳ समीक्षामा पठाउने</button>'; }
	echo '</p></div><script>document.addEventListener("click",function(e){var b=e.target.closest("[data-wf]");if(!b)return;var w=b.closest(".bdn-wf"),f=new FormData();f.append("action","bdn_wf");f.append("do",b.getAttribute("data-wf"));f.append("id",w.getAttribute("data-id"));f.append("nonce",w.getAttribute("data-nonce"));f.append("msg",w.querySelector("[data-wf-msg]").value);b.disabled=true;fetch(ajaxurl,{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(r){b.disabled=false;if(r.success){b.textContent="✓";setTimeout(function(){location.reload()},500)}else{alert(r.data||"मिलेन")}})});</script>';
}

function bdn_workflow_page() {
	$q = get_posts( array( 'post_status' => array( 'draft', 'pending', 'publish' ), 'meta_key' => 'bdn_wf', 'posts_per_page' => 80, 'orderby' => 'modified' ) );
	$pending = get_posts( array( 'post_status' => 'pending', 'posts_per_page' => 50 ) );
	bdn_page_open( 'सम्पादकीय कार्यप्रवाह', 'रिपोर्टर र सम्पादकबीच नोट, फिर्ता पठाउने, स्वीकृत र प्रकाशनअघि जाँच', '📝', '', array( 'stats' => array( array( bdn_n( count( $pending ) ), 'समीक्षामा' ), array( bdn_n( count( array_filter( $q, function ( $p ) { return 'back' === bdn_wf_state( $p->ID ); } ) ) ), 'फिर्ता पठाइएका' ), array( bdn_n( count( array_filter( $q, function ( $p ) { return 'ok' === bdn_wf_state( $p->ID ); } ) ) ), 'स्वीकृत' ) ) ) );
	bdn_ui_card_open( 'समीक्षामा रहेका समाचार', '', '⏳' );
	echo '<div class="bdn-tablewrap"><table class="widefat bdn-table"><thead><tr><th>समाचार</th><th>लेखक</th><th>जाँच</th><th>अवस्था</th><th></th></tr></thead><tbody>';
	$all = array_merge( $pending, array_filter( $q, function ( $p ) { return 'pending' !== $p->post_status; } ) );
	if ( ! $all ) { echo '<tr><td colspan="5">समीक्षामा कुनै समाचार छैन।</td></tr>'; }
	$seen = array();
	foreach ( $all as $p ) {
		if ( isset( $seen[ $p->ID ] ) ) { continue; }
		$seen[ $p->ID ] = 1;
		$ch = bdn_wf_checks( $p );
		$ok = count( array_filter( $ch, function ( $c ) { return $c[0]; } ) );
		$st = bdn_wf_state( $p->ID );
		echo '<tr><td><b>' . esc_html( get_the_title( $p ) ) . '</b><br><small>' . esc_html( bdn_ago( strtotime( $p->post_modified_gmt . ' UTC' ) ) ) . '</small></td><td>' . esc_html( get_the_author_meta( 'display_name', $p->post_author ) ) . '</td><td><span class="bu-score ' . ( $ok === count( $ch ) ? 'is-ok' : 'is-warn' ) . '">' . esc_html( $ok . '/' . count( $ch ) ) . '</span></td><td>' . ( 'ok' === $st ? '<span class="bu-pillx">✓ स्वीकृत</span>' : ( 'back' === $st ? '<span class="bu-pillx is-warn">↩ फिर्ता</span>' : '<span class="bu-pillx is-acc">⏳ ' . esc_html( 'pending' === $p->post_status ? 'समीक्षामा' : $p->post_status ) . '</span>' ) ) . '</td><td><a class="button button-small" href="' . esc_url( get_edit_post_link( $p->ID ) ) . '">खोल्नुहोस् →</a></td></tr>';
	}
	echo '</tbody></table></div>';
	bdn_ui_card_close();
	bdn_settings_form( 'workflow' );
	bdn_page_close();
}

/* ======================================================================
 * बोलेर लेख्ने
 * ==================================================================== */

bdn_fields( 'voicetype', array(
	'आवाज|' => array(
		array( 'vt_lang', 'segment', 'भाषा', 'प्यानलबाट पनि बदल्न सकिन्छ।', array( 'ne-NP' => 'नेपाली', 'en-US' => 'English', 'hi-IN' => 'हिन्दी' ) ),
		array( 'vt_live', 'toggle', 'बोल्दै गर्दा अक्षर देखाउने', '' ),
	),
) );
if ( bdn_tool_on( 'voicetype' ) ) {
	add_action( 'admin_enqueue_scripts', function ( $hook ) {
		$pg = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) && 'bdn-live' !== $pg ) { return; }
		wp_enqueue_script( 'bdn-voicetype', NOVA_URI . '/assets/js/bdn-voicetype.js', array(), nova_asset_ver( 'assets/js/bdn-voicetype.js' ), true );
		wp_localize_script( 'bdn-voicetype', 'BDN_VT', array( 'lang' => nova_opt( 'vt_lang' ), 'live' => (int) nova_opt( 'vt_live' ) ) );
	} );
}

/* ======================================================================
 * मितिअनुसार समाचार
 * ==================================================================== */

function bdn_da_slug() { $s = sanitize_title( (string) nova_opt( 'da_slug' ) ); return $s ? $s : 'samachar'; }
bdn_fields( 'datearchive', array( 'ठेगाना|' => array( array( 'da_slug', 'text', 'URL को भाग', 'जस्तै samachar → /samachar/२०८३/०८/१९/ (बदलेपछि Settings → Permalinks एक पटक Save)।' ) ) ) );

if ( bdn_tool_on( 'datearchive' ) ) {
	add_action( 'init', function () {
		add_rewrite_rule( '^' . bdn_da_slug() . '/([0-9०-९]{4})/([0-9०-९]{1,2})/([0-9०-९]{1,2})/?$', 'index.php?bdn_bs=$matches[1]-$matches[2]-$matches[3]', 'top' );
		add_rewrite_rule( '^' . rawurlencode( bdn_da_slug() ) . '/([^/]+)/([^/]+)/([^/]+)/?$', 'index.php?bdn_bs=$matches[1]-$matches[2]-$matches[3]', 'top' );
	} );
	add_filter( 'query_vars', function ( $v ) { $v[] = 'bdn_bs'; return $v; } );
	add_filter( 'request', function ( $q ) {
		if ( empty( $q['bdn_bs'] ) ) { return $q; }
		$p = array_map( 'intval', explode( '-', nova_ascii_digits( rawurldecode( $q['bdn_bs'] ) ) ) );
		$ad = count( $p ) === 3 ? nova_bs_to_ad( $p[0], $p[1], $p[2] ) : null;
		if ( ! $ad ) { return array( 'error' => '404' ); }
		$GLOBALS['bdn_bs_date'] = $p;
		return array( 'year' => $ad[0], 'monthnum' => $ad[1], 'day' => $ad[2] );
	} );
	add_filter( 'get_the_archive_title', function ( $t ) {
		if ( empty( $GLOBALS['bdn_bs_date'] ) ) { return $t; }
		$p = $GLOBALS['bdn_bs_date'];
		return nova_digits_force( $p[2] ) . ' ' . nova_bs_months()[ $p[1] ] . ' ' . nova_digits_force( $p[0] ) . ' का समाचार';
	}, 20 );
	add_shortcode( 'bdn_date_archive', 'bdn_da_widget' );
}

function bdn_da_url( $y, $m, $d ) { return home_url( '/' . bdn_da_slug() . '/' . $y . '/' . str_pad( $m, 2, '0', STR_PAD_LEFT ) . '/' . str_pad( $d, 2, '0', STR_PAD_LEFT ) . '/' ); }

function bdn_da_widget() {
	$now = nova_ad_to_bs( (int) wp_date( 'Y' ), (int) wp_date( 'n' ), (int) wp_date( 'j' ) );
	$y   = isset( $_GET['bsy'] ) ? absint( $_GET['bsy'] ) : $now[0]; // phpcs:ignore
	$m   = isset( $_GET['bsm'] ) ? max( 1, min( 12, absint( $_GET['bsm'] ) ) ) : $now[1]; // phpcs:ignore
	$t   = nova_bs_table();
	if ( ! isset( $t[ $y ] ) ) { $y = $now[0]; }
	$days = $t[ $y ][ $m - 1 ];
	$ad1  = nova_bs_to_ad( $y, $m, 1 );
	$ad2  = nova_bs_to_ad( $y, $m, $days );
	$cnt  = array();
	if ( $ad1 && $ad2 ) {
		$ps = get_posts( array( 'posts_per_page' => 2000, 'fields' => 'ids', 'no_found_rows' => true, 'date_query' => array( array( 'after' => sprintf( '%04d-%02d-%02d 00:00:00', $ad1[0], $ad1[1], $ad1[2] ), 'before' => sprintf( '%04d-%02d-%02d 23:59:59', $ad2[0], $ad2[1], $ad2[2] ), 'inclusive' => true ) ) ) );
		foreach ( $ps as $pid ) { $bs = nova_ad_to_bs( (int) get_the_date( 'Y', $pid ), (int) get_the_date( 'n', $pid ), (int) get_the_date( 'j', $pid ) ); if ( $bs ) { $cnt[ $bs[2] ] = ( $cnt[ $bs[2] ] ?? 0 ) + 1; } }
	}
	$wd  = (int) gmdate( 'w', gmmktime( 0, 0, 0, $ad1[1], $ad1[2], $ad1[0] ) );
	$h   = '<div class="bdn-da"><form class="bdn-da__f" method="get"><select name="bsy">';
	foreach ( array_keys( $t ) as $yy ) { if ( $yy >= $now[0] - 15 && $yy <= $now[0] ) { $h .= '<option value="' . (int) $yy . '"' . selected( $yy, $y, false ) . '>' . esc_html( nova_digits_force( $yy ) ) . '</option>'; } }
	$h  .= '</select><select name="bsm">';
	foreach ( nova_bs_months() as $i => $mn ) { $h .= '<option value="' . (int) $i . '"' . selected( $i, $m, false ) . '>' . esc_html( $mn ) . '</option>'; }
	$h  .= '</select><button type="submit">हेर्नुहोस्</button></form><div class="bdn-da__g">';
	foreach ( nova_ne_weekdays() as $w ) { $h .= '<b>' . esc_html( mb_substr( $w, 0, 3 ) ) . '</b>'; }
	for ( $i = 0; $i < $wd; $i++ ) { $h .= '<span></span>'; }
	for ( $d = 1; $d <= $days; $d++ ) {
		$n  = $cnt[ $d ] ?? 0;
		$h .= $n ? '<a href="' . esc_url( bdn_da_url( $y, $m, $d ) ) . '" class="has"><i>' . esc_html( nova_digits_force( $d ) ) . '</i><small>' . esc_html( nova_digits_force( $n ) ) . '</small></a>' : '<span class="no"><i>' . esc_html( nova_digits_force( $d ) ) . '</i></span>';
	}
	return $h . '</div></div>';
}

/* ======================================================================
 * श्रेणी फोटो र मेनु फोटो
 * ==================================================================== */

bdn_fields( 'catimg', array( 'देखाउने|' => array( array( 'mi_on', 'toggle', 'मेनुमा फोटो/आइकन देखाउने', '' ) ) ) );
function bdn_cat_image( $term_id ) { return (string) get_term_meta( $term_id, 'bdn_cat_img', true ); }
if ( bdn_tool_on( 'catimg' ) ) {
	$cat_field = function ( $t = null ) {
		$v = is_object( $t ) ? bdn_cat_image( $t->term_id ) : '';
		$i = is_object( $t ) ? (string) get_term_meta( $t->term_id, 'bdn_cat_icon', true ) : '';
		wp_enqueue_media();
		$btn = '<button type="button" class="button" onclick="var i=this.previousElementSibling,f=wp.media({multiple:false,library:{type:\'image\'}});f.on(\'select\',function(){i.value=f.state().get(\'selection\').first().toJSON().url});f.open()">छान्नुहोस्</button>';
		if ( is_object( $t ) ) { echo '<tr class="form-field"><th>श्रेणी फोटो</th><td><input type="url" name="bdn_cat_img" value="' . esc_attr( $v ) . '"> ' . $btn . '<p class="description">ट्रेन्डिङ पट्टी र श्रेणी पेजमा।</p></td></tr><tr class="form-field"><th>आइकन / इमोजी</th><td><input type="text" name="bdn_cat_icon" value="' . esc_attr( $i ) . '" style="width:80px" placeholder="⚽"></td></tr>'; } // phpcs:ignore
		else { echo '<div class="form-field"><label>श्रेणी फोटो</label><input type="url" name="bdn_cat_img"> ' . $btn . '</div><div class="form-field"><label>आइकन / इमोजी</label><input type="text" name="bdn_cat_icon" style="width:80px" placeholder="⚽"></div>'; } // phpcs:ignore
	};
	add_action( 'category_add_form_fields', $cat_field );
	add_action( 'category_edit_form_fields', $cat_field );
	$cat_save = function ( $id ) {
		if ( ! current_user_can( 'manage_categories' ) || ! isset( $_POST['bdn_cat_img'] ) ) { return; } // phpcs:ignore
		update_term_meta( $id, 'bdn_cat_img', esc_url_raw( wp_unslash( $_POST['bdn_cat_img'] ) ) ); // phpcs:ignore
		update_term_meta( $id, 'bdn_cat_icon', mb_substr( sanitize_text_field( wp_unslash( $_POST['bdn_cat_icon'] ?? '' ) ), 0, 4 ) ); // phpcs:ignore
	};
	add_action( 'created_category', $cat_save );
	add_action( 'edited_category', $cat_save );
	add_filter( 'manage_edit-category_columns', function ( $c ) { return array_slice( $c, 0, 1, true ) + array( 'bdn_img' => '🖼️' ) + array_slice( $c, 1, null, true ); } );
	add_filter( 'manage_category_custom_column', function ( $o, $col, $id ) { if ( 'bdn_img' === $col ) { $u = bdn_cat_image( $id ); $i = get_term_meta( $id, 'bdn_cat_icon', true ); return $u ? '<img src="' . esc_url( $u ) . '" style="width:36px;height:36px;object-fit:cover;border-radius:8px">' : esc_html( $i ); } return $o; }, 10, 3 );
	add_filter( 'nova_cat_image', function ( $u, $t ) { $m = bdn_cat_image( is_object( $t ) ? $t->term_id : (int) $t ); return $m ? $m : $u; }, 10, 2 );

	/* मेनु आइटम */
	add_action( 'wp_nav_menu_item_custom_fields', function ( $id, $item ) {
		$img = get_post_meta( $id, 'bdn_mi_img', true );
		$ico = get_post_meta( $id, 'bdn_mi_icon', true );
		echo '<p class="description description-wide"><label>मेनु फोटो (URL) वा इमोजी आइकन<br><input type="url" class="widefat" name="bdn_mi_img[' . (int) $id . ']" value="' . esc_attr( $img ) . '" placeholder="https://…/icon.png"> <input type="text" name="bdn_mi_icon[' . (int) $id . ']" value="' . esc_attr( $ico ) . '" placeholder="🏠" style="width:60px;margin-top:4px"></label></p>';
	}, 10, 2 );
	add_action( 'wp_update_nav_menu_item', function ( $menu_id, $id ) {
		if ( ! current_user_can( 'edit_theme_options' ) || ! isset( $_POST['bdn_mi_img'] ) ) { return; } // phpcs:ignore
		update_post_meta( $id, 'bdn_mi_img', esc_url_raw( wp_unslash( $_POST['bdn_mi_img'][ $id ] ?? '' ) ) ); // phpcs:ignore
		update_post_meta( $id, 'bdn_mi_icon', mb_substr( sanitize_text_field( wp_unslash( $_POST['bdn_mi_icon'][ $id ] ?? '' ) ), 0, 4 ) ); // phpcs:ignore
	}, 10, 2 );
	add_filter( 'nav_menu_item_title', function ( $title, $item ) {
		if ( ! nova_opt( 'mi_on' ) || is_admin() ) { return $title; }
		$img = get_post_meta( $item->ID, 'bdn_mi_img', true );
		$ico = get_post_meta( $item->ID, 'bdn_mi_icon', true );
		if ( ! $img && ! $ico && 'category' === $item->object ) { $ico = (string) get_term_meta( $item->object_id, 'bdn_cat_icon', true ); }
		if ( $img ) { return '<img class="bdn-mi" src="' . esc_url( $img ) . '" alt="" width="18" height="18">' . $title; }
		return $ico ? '<span class="bdn-mi bdn-mi--e" aria-hidden="true">' . esc_html( $ico ) . '</span>' . $title : $title;
	}, 10, 2 );
}

/* ======================================================================
 * अपलोडमा वाटरमार्क
 * ==================================================================== */

bdn_fields( 'uploadwm', array(
	'वाटरमार्क|' => array(
		array( 'uw_logo', 'image', 'लोगो (PNG, पारदर्शी)', 'खाली = साइटको लोगो।' ),
		array( 'uw_pos', 'segment', 'स्थान', '', array( 'tl' => '↖', 'tr' => '↗', 'c' => '●', 'bl' => '↙', 'br' => '↘' ) ),
		array( 'uw_size', 'range', 'आकार (फोटोको चौडाइको %)', '', array( 'min' => 5, 'max' => 50, 'unit' => '%' ) ),
		array( 'uw_opacity', 'range', 'पारदर्शिता', '', array( 'min' => 10, 'max' => 100, 'unit' => '%' ) ),
		array( 'uw_min', 'number', 'यो भन्दा सानो फोटोमा नलगाउने (px)', '', array( 'min' => 0, 'max' => 3000 ) ),
	),
) );
if ( bdn_tool_on( 'uploadwm' ) && function_exists( 'imagecreatefromstring' ) ) {
	add_filter( 'wp_handle_upload', function ( $up ) {
		if ( empty( $up['file'] ) || ! preg_match( '#image/(jpeg|png|webp)#', $up['type'] ?? '' ) || ! empty( $GLOBALS['bdn_sync_receiving'] ) ) { return $up; }
		bdn_uw_apply( $up['file'], $up['type'] );
		return $up;
	} );
}
function bdn_uw_apply( $file, $type ) {
	$logo = nova_opt( 'uw_logo' ) ? nova_opt( 'uw_logo' ) : nova_opt( 'logo' );
	if ( ! $logo ) { return false; }
	$lp = str_replace( wp_upload_dir()['baseurl'], wp_upload_dir()['basedir'], $logo );
	$lb = file_exists( $lp ) ? file_get_contents( $lp ) : wp_remote_retrieve_body( wp_safe_remote_get( $logo, array( 'timeout' => 10 ) ) ); // phpcs:ignore
	$im = @imagecreatefromstring( (string) file_get_contents( $file ) ); // phpcs:ignore
	$lg = $lb ? @imagecreatefromstring( $lb ) : false; // phpcs:ignore
	if ( ! $im || ! $lg ) { return false; }
	$w = imagesx( $im ); $h = imagesy( $im );
	if ( max( $w, $h ) < (int) nova_opt( 'uw_min' ) ) { return false; }
	$lw = (int) round( $w * max( 5, min( 50, (int) nova_opt( 'uw_size' ) ) ) / 100 );
	$lh = (int) round( imagesy( $lg ) * $lw / max( 1, imagesx( $lg ) ) );
	$m  = (int) round( $w * 0.025 );
	$pos = array( 'tl' => array( $m, $m ), 'tr' => array( $w - $lw - $m, $m ), 'c' => array( ( $w - $lw ) / 2, ( $h - $lh ) / 2 ), 'bl' => array( $m, $h - $lh - $m ), 'br' => array( $w - $lw - $m, $h - $lh - $m ) )[ nova_opt( 'uw_pos' ) ] ?? array( $w - $lw - $m, $h - $lh - $m );
	$tmp = imagecreatetruecolor( $lw, $lh );
	imagealphablending( $tmp, false ); imagesavealpha( $tmp, true );
	imagecopyresampled( $tmp, $lg, 0, 0, 0, 0, $lw, $lh, imagesx( $lg ), imagesy( $lg ) );
	$op = max( 10, min( 100, (int) nova_opt( 'uw_opacity' ) ) );
	if ( $op < 100 ) { imagefilter( $tmp, IMG_FILTER_COLORIZE, 0, 0, 0, (int) round( 127 * ( 100 - $op ) / 100 ) ); }
	imagealphablending( $im, true );
	imagecopy( $im, $tmp, (int) $pos[0], (int) $pos[1], 0, 0, $lw, $lh );
	$ok = false !== strpos( $type, 'png' ) ? imagepng( $im, $file ) : ( false !== strpos( $type, 'webp' ) && function_exists( 'imagewebp' ) ? imagewebp( $im, $file, 85 ) : imagejpeg( $im, $file, 88 ) );
	imagedestroy( $im ); imagedestroy( $lg ); imagedestroy( $tmp );
	return $ok;
}

/* ======================================================================
 * भाषा अनुवाद
 * ==================================================================== */

bdn_fields( 'translate', array(
	'अनुवाद बटन|Google Translate बाट पाठकको ब्राउजरमै (खर्च नलाग्ने)' => array(
		array( 'tr_langs', 'checks', 'भाषाहरू', '', array( 'ne' => 'नेपाली', 'en' => 'English', 'hi' => 'हिन्दी', 'mai' => 'मैथिली', 'bho' => 'भोजपुरी', 'new' => 'नेपाल भाषा' ) ),
		array( 'tr_pos', 'segment', 'कहाँ', '', array( 'header' => 'तैरने बटन (दायाँ तल)', 'left' => 'तैरने बटन (बायाँ तल)' ) ),
	),
) );
if ( bdn_tool_on( 'translate' ) ) {
	add_action( 'wp_footer', function () {
		$names = array( 'ne' => 'नेपाली', 'en' => 'English', 'hi' => 'हिन्दी', 'mai' => 'मैथिली', 'bho' => 'भोजपुरी', 'new' => 'नेपाल भाषा' );
		$langs = array_filter( explode( ',', (string) nova_opt( 'tr_langs' ) ) );
		echo '<div class="bdn-tr bdn-tr--' . esc_attr( nova_opt( 'tr_pos' ) ) . ' bdn-no-read" data-bdn-tr><button type="button" class="bdn-tr__b" aria-label="भाषा">🌐</button><div class="bdn-tr__m" hidden>';
		foreach ( $langs as $l ) { if ( isset( $names[ $l ] ) ) { echo '<button type="button" data-l="' . esc_attr( $l ) . '">' . esc_html( $names[ $l ] ) . '</button>'; } }
		echo '</div></div><div id="google_translate_element" hidden></div>';
		echo "<script>(function(){var w=document.querySelector('[data-bdn-tr]');if(!w)return;var m=w.querySelector('.bdn-tr__m');w.querySelector('.bdn-tr__b').onclick=function(){m.hidden=!m.hidden};function go(l){var base=(document.documentElement.lang||'ne').slice(0,2);document.cookie='googtrans=/'+base+'/'+l+';path=/';document.cookie='googtrans=/'+base+'/'+l+';path=/;domain='+location.hostname;if(l===base){document.cookie='googtrans=;path=/;expires=Thu, 01 Jan 1970 00:00:00 GMT';document.cookie='googtrans=;path=/;domain='+location.hostname+';expires=Thu, 01 Jan 1970 00:00:00 GMT';}location.reload()}m.addEventListener('click',function(e){var b=e.target.closest('[data-l]');if(b)go(b.getAttribute('data-l'))});if(/googtrans=\\/[a-z]+\\/[a-z]+/.test(document.cookie)){window.googleTranslateElementInit=function(){new google.translate.TranslateElement({pageLanguage:(document.documentElement.lang||'ne').slice(0,2),autoDisplay:false},'google_translate_element')};var s=document.createElement('script');s.src='https://translate.google.com/translate_a/element.js?cb=googleTranslateElementInit';s.async=1;document.body.appendChild(s);}})();</script>"; // phpcs:ignore
	}, 50 );
}

/* ======================================================================
 * पाठक च्याट (लाइभ)
 * ==================================================================== */

bdn_fields( 'readerchat', array(
	'च्याट बाकस|' => array(
		array( 'rc_title', 'text', 'शीर्षक', '' ),
		array( 'rc_hello', 'text', 'स्वागत सन्देश', '' ),
		array( 'rc_email', 'toggle', 'नयाँ सन्देशमा प्रशासकलाई इमेल', '' ),
	),
) );

function bdn_rc_threads() { $t = get_option( 'bdn_rc', array() ); return is_array( $t ) ? $t : array(); }

if ( bdn_tool_on( 'readerchat' ) ) {
	add_action( 'rest_api_init', function () {
		register_rest_route( 'bdn/v1', '/rc', array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => function ( $r ) {
				$tok = preg_replace( '/[^a-zA-Z0-9]/', '', (string) $r['t'] );
				if ( strlen( $tok ) < 16 ) { return new WP_Error( 'tok', 'x', array( 'status' => 400 ) ); }
				$all = bdn_rc_threads();
				$msg = trim( sanitize_textarea_field( (string) $r['m'] ) );
				if ( $msg ) {
					if ( ! nova_rate_ok( 'rc', 30, HOUR_IN_SECONDS ) ) { return new WP_Error( 'rate', 'धेरै सन्देश भयो, केही बेरपछि।', array( 'status' => 429 ) ); }
					if ( ! isset( $all[ $tok ] ) ) { $all[ $tok ] = array( 'n' => mb_substr( sanitize_text_field( (string) $r['n'] ), 0, 40 ), 'p' => esc_url_raw( (string) $r['p'] ), 'm' => array(), 'u' => 0, 't' => time() ); }
					$all[ $tok ]['m'][] = array( 'f' => 'r', 'x' => mb_substr( $msg, 0, 1000 ), 't' => time() );
					$all[ $tok ]['m']   = array_slice( $all[ $tok ]['m'], -60 );
					$all[ $tok ]['u']   = 1;
					$all[ $tok ]['t']   = time();
					if ( count( $all ) > 300 ) { uasort( $all, function ( $a, $b ) { return $b['t'] <=> $a['t']; } ); $all = array_slice( $all, 0, 300, true ); }
					update_option( 'bdn_rc', $all, false );
					if ( nova_opt( 'rc_email' ) && ! get_transient( 'bdn_rc_mail' ) ) { set_transient( 'bdn_rc_mail', 1, 10 * MINUTE_IN_SECONDS ); wp_mail( get_option( 'admin_email' ), 'पाठक च्याटमा नयाँ सन्देश', $msg . "\n\n" . admin_url( 'admin.php?page=bdn-readerchat' ) ); }
				}
				return array( 'm' => isset( $all[ $tok ] ) ? $all[ $tok ]['m'] : array() );
			},
		) );
	} );
	add_action( 'wp_footer', function () {
		echo '<div class="bdn-rc bdn-no-read" data-bdn-rc data-rest="' . esc_attr( esc_url_raw( rest_url( 'bdn/v1/rc' ) ) ) . '"><button type="button" class="bdn-rc__b" aria-label="च्याट">💬</button><div class="bdn-rc__p" hidden><div class="bdn-rc__h"><b>' . esc_html( nova_opt( 'rc_title' ) ) . '</b><button type="button" data-x>✕</button></div><div class="bdn-rc__l"><p class="r">' . esc_html( nova_opt( 'rc_hello' ) ) . '</p></div><form><input name="n" placeholder="तपाईंको नाम" maxlength="40"><textarea name="m" rows="2" placeholder="सन्देश लेख्नुहोस्…" maxlength="1000" required></textarea><button>पठाउनुहोस्</button></form></div></div>';
		echo "<script>(function(){var w=document.querySelector('[data-bdn-rc]');if(!w)return;var p=w.querySelector('.bdn-rc__p'),l=w.querySelector('.bdn-rc__l'),f=w.querySelector('form'),tk;try{tk=localStorage.getItem('bdn-rc');if(!tk){tk=Array.from(crypto.getRandomValues(new Uint8Array(16))).map(function(b){return b.toString(16).padStart(2,'0')}).join('');localStorage.setItem('bdn-rc',tk)}}catch(e){tk=String(Math.random()).slice(2)+Date.now()}var hello=l.innerHTML,timer;function draw(m){l.innerHTML=hello+m.map(function(x){var d=document.createElement('p');d.className=x.f==='r'?'me':'r';d.textContent=x.x;return d.outerHTML}).join('');l.scrollTop=l.scrollHeight}function call(d){d=d||{};d.t=tk;d.p=location.href;return fetch(w.getAttribute('data-rest'),{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(d)}).then(function(r){return r.json()}).then(function(r){if(r.m)draw(r.m)})}w.querySelector('.bdn-rc__b').onclick=function(){p.hidden=!p.hidden;if(!p.hidden){call();clearInterval(timer);timer=setInterval(call,15000)}else clearInterval(timer)};w.querySelector('[data-x]').onclick=function(){p.hidden=true;clearInterval(timer)};f.onsubmit=function(e){e.preventDefault();var m=f.m.value.trim();if(!m)return;f.m.value='';call({m:m,n:f.n.value})}})();</script>"; // phpcs:ignore
	}, 60 );
}

add_action( 'admin_post_bdn_rc_reply', function () {
	check_admin_referer( 'bdn_rc_reply' );
	if ( ! current_user_can( 'edit_others_posts' ) ) { wp_die( 'अनुमति छैन।' ); }
	$t   = preg_replace( '/[^a-zA-Z0-9]/', '', (string) wp_unslash( $_POST['t'] ?? '' ) ); // phpcs:ignore
	$all = bdn_rc_threads();
	if ( isset( $all[ $t ] ) ) {
		if ( ! empty( $_POST['del'] ) ) { unset( $all[ $t ] ); }
		else {
			$m = trim( sanitize_textarea_field( wp_unslash( $_POST['m'] ?? '' ) ) ); // phpcs:ignore
			if ( $m ) { $all[ $t ]['m'][] = array( 'f' => 'a', 'x' => $m, 't' => time() ); }
			$all[ $t ]['u'] = 0;
		}
		update_option( 'bdn_rc', $all, false );
	}
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-readerchat&t=' . rawurlencode( $t ) ) );
	exit;
} );

function bdn_rc_page() {
	$all = bdn_rc_threads();
	uasort( $all, function ( $a, $b ) { return $b['t'] <=> $a['t']; } );
	$cur = preg_replace( '/[^a-zA-Z0-9]/', '', (string) ( $_GET['t'] ?? '' ) ); // phpcs:ignore
	if ( ! $cur && $all ) { $cur = array_key_first( $all ); }
	bdn_page_open( 'पाठक च्याट', 'पाठकले साइटबाट पठाएका सन्देश र जवाफ', '💬', '', array( 'stats' => array( array( bdn_n( count( $all ) ), 'कुराकानी' ), array( bdn_n( count( array_filter( $all, function ( $x ) { return $x['u']; } ) ) ), 'जवाफ बाँकी' ) ) ) );
	echo '<div class="bu-grid2" style="grid-template-columns:320px 1fr">';
	bdn_ui_card_open( 'कुराकानी', '', '🗂️' );
	if ( ! $all ) { bdn_ui_empty( '💬', 'अहिलेसम्म सन्देश छैन' ); }
	echo '<div style="max-height:520px;overflow:auto">';
	foreach ( $all as $t => $x ) { $last = end( $x['m'] ); echo '<a href="' . esc_url( admin_url( 'admin.php?page=bdn-readerchat&t=' . $t ) ) . '" style="display:block;padding:12px 18px;border-top:1px solid var(--u-line);text-decoration:none;' . ( $t === $cur ? 'background:var(--u-accs)' : '' ) . '"><b style="color:var(--u-ink)">' . esc_html( $x['n'] ? $x['n'] : 'पाठक' ) . '</b>' . ( $x['u'] ? ' <span class="bu-pillx is-bad">नयाँ</span>' : '' ) . '<br><small class="description">' . esc_html( mb_substr( $last['x'] ?? '', 0, 60 ) . ' · ' . bdn_ago( $x['t'] ) ) . '</small></a>'; }
	echo '</div>';
	bdn_ui_card_close();
	bdn_ui_card_open( isset( $all[ $cur ] ) ? ( $all[ $cur ]['n'] ? $all[ $cur ]['n'] : 'पाठक' ) : 'सन्देश', isset( $all[ $cur ] ) ? $all[ $cur ]['p'] : '', '💬' );
	if ( isset( $all[ $cur ] ) ) {
		echo '<div class="bu-pad" style="max-height:420px;overflow:auto;display:flex;flex-direction:column;gap:8px">';
		foreach ( $all[ $cur ]['m'] as $m ) { echo '<p style="margin:0;max-width:75%;padding:9px 13px;border-radius:14px;' . ( 'a' === $m['f'] ? 'align-self:flex-end;background:var(--u-acc);color:#fff' : 'background:var(--u-soft);border:1px solid var(--u-line)' ) . '">' . esc_html( $m['x'] ) . '<br><small style="opacity:.7">' . esc_html( wp_date( 'H:i, M j', $m['t'] ) ) . '</small></p>'; }
		echo '</div><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="bu-pad" style="display:flex;gap:8px"><input type="hidden" name="action" value="bdn_rc_reply"><input type="hidden" name="t" value="' . esc_attr( $cur ) . '">';
		wp_nonce_field( 'bdn_rc_reply' );
		echo '<textarea name="m" rows="2" style="flex:1" placeholder="जवाफ लेख्नुहोस्… (पाठकले १५ सेकेन्डभित्र देख्छन्)"></textarea><span style="display:flex;flex-direction:column;gap:6px"><button class="button button-primary">पठाउनुहोस्</button><button class="button is-danger" name="del" value="1" onclick="return confirm(\'मेटाउने?\')">मेटाउने</button></span></form>';
	}
	bdn_ui_card_close();
	echo '</div>';
	bdn_settings_form( 'readerchat' );
	bdn_page_close();
}

/* ======================================================================
 * AI च्याटबोट (तैरने)
 * ==================================================================== */

bdn_fields( 'chatbot', array(
	'च्याटबोट|' => array(
		array( 'cb_title', 'text', 'शीर्षक', '' ),
		array( 'cb_pos', 'segment', 'स्थान', '', array( 'right' => 'दायाँ तल', 'left' => 'बायाँ तल' ) ),
	),
) );
if ( bdn_tool_on( 'chatbot' ) ) {
	add_filter( 'nova_opts_loaded', function ( $o ) { $o['ai_assistant'] = 1; return $o; }, 50 );
	nova_opt( 'flush' );
	add_action( 'wp_footer', function () {
		if ( is_page() && has_shortcode( (string) get_post_field( 'post_content', get_the_ID() ), 'nova_ai_chat' ) ) { return; }
		echo '<div class="bdn-cb bdn-cb--' . esc_attr( nova_opt( 'cb_pos' ) ) . ' bdn-no-read"><button type="button" class="bdn-cb__b" onclick="var p=this.nextElementSibling;p.hidden=!p.hidden" aria-label="' . esc_attr( nova_opt( 'cb_title' ) ) . '">✨ <span>' . esc_html( nova_opt( 'cb_title' ) ) . '</span></button><div class="bdn-cb__p" hidden><button type="button" class="bdn-cb__x" onclick="this.parentNode.hidden=true">✕</button>' . do_shortcode( '[nova_ai_chat]' ) . '</div></div>'; // phpcs:ignore
	}, 55 );
}

/* ======================================================================
 * दैनिक समाचार इमेल / Newsletter
 * ==================================================================== */

bdn_fields( 'newsletter', array(
	'पठाउने|' => array(
		array( 'nl_time', 'time', 'हरेक दिन पठाउने समय', 'नेपाल समयअनुसार।' ),
		array( 'nl_count', 'number', 'कति समाचार', '', array( 'min' => 3, 'max' => 30 ) ),
		array( 'nl_subject', 'text', 'विषय', '{site} {date} राख्न मिल्छ।' ),
		array( 'nl_from', 'email', 'पठाउने इमेल', 'खाली = WordPress को पूर्वनिर्धारित।' ),
		array( 'nl_confirm', 'toggle', 'दर्ता हुँदा इमेल पुष्टि (double opt-in)', '' ),
	),
) );

function bdn_nl_subs( $confirmed = true ) {
	$ids = get_posts( array( 'post_type' => 'nova_sub', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	if ( ! $confirmed ) { return $ids; }
	return array_values( array_filter( $ids, function ( $id ) { return '0' !== (string) get_post_meta( $id, 'bdn_nl_ok', true ); } ) );
}
function bdn_nl_token( $id ) { $t = get_post_meta( $id, 'bdn_nl_tok', true ); if ( ! $t ) { $t = wp_generate_password( 24, false ); update_post_meta( $id, 'bdn_nl_tok', $t ); } return $t; }

if ( bdn_tool_on( 'newsletter' ) ) {
	add_shortcode( 'bdn_newsletter', function () { return function_exists( 'nova_newsletter_form' ) ? nova_newsletter_form( 'nv-nl--page' ) : ''; } );
	/* नयाँ दर्तामा पुष्टि इमेल */
	add_action( 'wp_insert_post', function ( $id, $p, $update ) {
		if ( $update || 'nova_sub' !== $p->post_type || ! nova_opt( 'nl_confirm' ) ) { return; }
		update_post_meta( $id, 'bdn_nl_ok', '0' );
		$u    = add_query_arg( array( 'bdn_nl' => 'ok', 'i' => $id, 'k' => bdn_nl_token( $id ) ), home_url( '/' ) );
		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		wp_mail( $p->post_title, '[' . $site . '] इमेल सदस्यता पुष्टि गर्नुहोस्', "नमस्ते,\n\n{$site} को दैनिक समाचार इमेल पाउन तलको लिंक थिच्नुहोस्:\n{$u}\n\nतपाईंले दर्ता गर्नुभएको होइन भने यो इमेल बेवास्ता गर्नुहोस्।" );
	}, 10, 3 );
	add_action( 'template_redirect', function () {
		if ( empty( $_GET['bdn_nl'] ) ) { return; } // phpcs:ignore
		$id = absint( $_GET['i'] ?? 0 ); // phpcs:ignore
		$k  = sanitize_text_field( wp_unslash( $_GET['k'] ?? '' ) ); // phpcs:ignore
		if ( ! $id || 'nova_sub' !== get_post_type( $id ) || ! hash_equals( (string) get_post_meta( $id, 'bdn_nl_tok', true ), $k ) ) { wp_die( 'लिंक मिलेन वा म्याद सकियो।', 'Newsletter', array( 'response' => 400 ) ); }
		if ( 'ok' === $_GET['bdn_nl'] ) { update_post_meta( $id, 'bdn_nl_ok', '1' ); wp_die( '✅ सदस्यता पुष्टि भयो। अब हरेक दिन समाचार इमेलमा आउनेछ।', 'धन्यवाद', array( 'response' => 200, 'link_url' => home_url( '/' ), 'link_text' => 'गृहपृष्ठ' ) ); } // phpcs:ignore
		if ( 'off' === $_GET['bdn_nl'] ) { wp_delete_post( $id, true ); wp_die( 'तपाईंको इमेल सदस्यता हटाइयो।', 'Unsubscribe', array( 'response' => 200, 'link_url' => home_url( '/' ), 'link_text' => 'गृहपृष्ठ' ) ); } // phpcs:ignore
	}, 1 );
	add_action( 'init', function () {
		if ( ! wp_next_scheduled( 'bdn_nl_cron' ) ) { wp_schedule_event( time() + 300, 'hourly', 'bdn_nl_cron' ); }
	} );
	add_action( 'bdn_nl_cron', function () {
		$hh = (int) substr( (string) nova_opt( 'nl_time' ), 0, 2 );
		if ( (int) wp_date( 'G' ) !== $hh || get_option( 'bdn_nl_last' ) === wp_date( 'Y-m-d' ) ) { return; }
		bdn_nl_send();
	} );
}

function bdn_nl_html( $posts ) {
	$site = get_bloginfo( 'name' );
	$h    = '<div style="max-width:620px;margin:0 auto;font-family:Arial,sans-serif;color:#0f172a"><h1 style="font-size:22px;margin:0 0 4px">' . esc_html( $site ) . '</h1><p style="color:#64748b;margin:0 0 18px">' . esc_html( nova_bs_string( time(), true ) ) . ' — आजका मुख्य समाचार</p>';
	foreach ( $posts as $p ) {
		$img = get_the_post_thumbnail_url( $p, 'medium' );
		$h  .= '<table width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #e2e8f0;padding:12px 0"><tr>' . ( $img ? '<td width="120" valign="top"><img src="' . esc_url( $img ) . '" width="110" style="border-radius:8px;display:block"></td>' : '' ) . '<td valign="top"><a href="' . esc_url( get_permalink( $p ) ) . '" style="font-size:16px;font-weight:bold;color:#0f172a;text-decoration:none">' . esc_html( get_the_title( $p ) ) . '</a><p style="margin:6px 0 0;color:#475569;font-size:14px">' . esc_html( nova_excerpt( $p, 22 ) ) . '</p></td></tr></table>';
	}
	return $h . '<p style="margin-top:24px;color:#94a3b8;font-size:12px">यो इमेल ' . esc_html( $site ) . ' को दैनिक समाचार सदस्यताका कारण आएको हो। {unsub}</p></div>';
}

function bdn_nl_send( $only = null ) {
	$posts = get_posts( array( 'posts_per_page' => max( 3, (int) nova_opt( 'nl_count' ) ), 'no_found_rows' => true, 'date_query' => array( array( 'after' => '1 day ago' ) ) ) );
	if ( ! $posts ) { $posts = get_posts( array( 'posts_per_page' => 5, 'no_found_rows' => true ) ); }
	$subj = strtr( (string) nova_opt( 'nl_subject' ), array( '{site}' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), '{date}' => nova_bs_string( time() ) ) );
	$html = bdn_nl_html( $posts );
	$hdr  = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( nova_opt( 'nl_from' ) ) { $hdr[] = 'From: ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . ' <' . nova_opt( 'nl_from' ) . '>'; }
	$n = 0;
	foreach ( null === $only ? bdn_nl_subs() : array( $only ) as $id ) {
		$to = is_numeric( $id ) ? get_the_title( $id ) : $id;
		if ( ! is_email( $to ) ) { continue; }
		$un = is_numeric( $id ) ? '<a href="' . esc_url( add_query_arg( array( 'bdn_nl' => 'off', 'i' => $id, 'k' => bdn_nl_token( $id ) ), home_url( '/' ) ) ) . '">सदस्यता हटाउनुहोस्</a>' : '';
		if ( wp_mail( $to, $subj, str_replace( '{unsub}', $un, $html ), $hdr ) ) { $n++; }
	}
	if ( null === $only ) { update_option( 'bdn_nl_last', wp_date( 'Y-m-d' ), false ); update_option( 'bdn_nl_lastn', $n, false ); }
	return $n;
}

add_action( 'admin_post_bdn_nl', function () {
	check_admin_referer( 'bdn_nl' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	$do = sanitize_key( wp_unslash( $_POST['do'] ?? '' ) ); // phpcs:ignore
	if ( 'test' === $do ) { $n = bdn_nl_send( wp_get_current_user()->user_email ); $msg = $n ? 'परीक्षण इमेल पठाइयो।' : 'पठाउन सकिएन (होस्टिङको इमेल जाँच्नुहोस्)।'; }
	else { $n = bdn_nl_send(); $msg = bdn_n( $n ) . ' जनालाई पठाइयो।'; }
	wp_safe_redirect( admin_url( 'admin.php?page=bdn-newsletter&bdn_msg=' . rawurlencode( $msg ) ) );
	exit;
} );

function bdn_nl_page() {
	$all = bdn_nl_subs( false );
	$ok  = bdn_nl_subs();
	bdn_page_open( 'दैनिक समाचार इमेल / Newsletter', 'पाठक दर्ता (इमेल पुष्टिसहित); हरेक दिन तोकिएको समयमा दिनभरका समाचार एउटै इमेलमा', '📧', '', array( 'stats' => array( array( bdn_n( count( $ok ) ), 'पुष्टि भएका सदस्य' ), array( bdn_n( count( $all ) - count( $ok ) ), 'पुष्टि बाँकी' ), array( get_option( 'bdn_nl_last' ) ? bdn_n( (int) get_option( 'bdn_nl_lastn' ) ) : '—', 'अन्तिम पटक पठाइएको' ) ) ) );
	bdn_settings_form( 'newsletter' );
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="bdn_nl">';
	wp_nonce_field( 'bdn_nl' );
	bdn_ui_card_open( 'अहिले नै', 'दर्ता फारम: [bdn_newsletter] वा फुटरको न्यूजलेटर बाकस', '🚀' );
	bdn_ui_row( 'परीक्षण', 'आफ्नै इमेलमा (' . wp_get_current_user()->user_email . ')', '<button class="button" name="do" value="test">✉ परीक्षण इमेल</button>' );
	bdn_ui_row( 'सबैलाई अहिले पठाउने', 'आजका समाचार पुष्टि भएका सबै सदस्यलाई', '<button class="button button-primary" name="do" value="all" onclick="return confirm(\'सबैलाई पठाउने?\')">पठाउनुहोस्</button> <a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=nova_sub_export' ), 'nova_sub_export' ) ) . '">⬇ सदस्य CSV</a>' );
	bdn_ui_card_close();
	echo '</form>';
	bdn_ui_card_open( 'नमुना / Preview', '', '👁️' );
	echo '<div class="bu-pad"><div style="border:1px solid var(--u-line);border-radius:14px;padding:18px;background:#fff">' . str_replace( '{unsub}', '<u>सदस्यता हटाउनुहोस्</u>', bdn_nl_html( get_posts( array( 'posts_per_page' => 4 ) ) ) ) . '</div></div>'; // phpcs:ignore
	bdn_ui_card_close();
	bdn_page_close();
}

/* ======================================================================
 * फ्रन्टको CSS (साना मोड्युल)
 * ==================================================================== */

add_action( 'wp_enqueue_scripts', function () {
	foreach ( array( 'writers', 'paywall', 'datearchive', 'catimg', 'translate', 'readerchat', 'chatbot' ) as $t ) {
		if ( bdn_tool_on( $t ) ) { wp_enqueue_style( 'bdn-modules', NOVA_URI . '/assets/css/bdn-modules.css', array(), nova_asset_ver( 'assets/css/bdn-modules.css' ) ); return; }
	}
} );
