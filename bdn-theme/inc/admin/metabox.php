<?php
/**
 * पोस्ट लेख्दा: समाचार विवरण + AI सम्पादक सहायक; श्रेणीको रंग; लेखकको पद
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function nova_post_fields() {
	return array(
		'shoulder' => array( 'text', 'उपशीर्षक (शीर्षकमाथि)', 'जस्तै: बजेट २०८३/८४' ),
		'subtitle' => array( 'textarea', 'सह-शीर्षक (शीर्षकमुनि)', 'एक-दुई वाक्यको सार' ),
		'reporter' => array( 'text', 'संवाददाता / लेखक', 'खाली राखे WordPress लेखकको नाम' ),
		'location' => array( 'text', 'स्थान (डेटलाइन)', 'जस्तै: काठमाडौं' ),
		'credit'   => array( 'text', 'फोटो श्रेय', '' ),
		'video'    => array( 'url', 'भिडियो लिंक', 'YouTube, Facebook वा MP4 — मुख्य फोटोको ठाउँमा भिडियो' ),
		'seo_desc' => array( 'textarea', 'SEO विवरण', '१५०–१६० अक्षर; Google र सेयरमा देखिन्छ' ),
	);
}

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'nova_post', '✦ BDN Theme — समाचार विवरण र AI सहायक', 'nova_post_box', 'post', 'normal', 'high' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) || 'post' !== get_post_type() ) { return; }
	$screen = get_current_screen();
	$deps   = ( $screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) ? array( 'wp-plugins', 'wp-element', 'wp-data', 'wp-blocks', 'wp-api-fetch', 'wp-editor' ) : array();
	wp_enqueue_script( 'nova-editor', NOVA_URI . '/assets/js/editor.js', $deps, nova_asset_ver( 'assets/js/editor.js' ), true );
	$tools = array();
	foreach ( nova_ai_tools() as $k => $t ) { if ( 'rashifal' !== $k ) { $tools[ $k ] = $t[0]; } }
	wp_localize_script( 'nova-editor', 'NOVA_ED', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'nova_ai_tool' ), 'ready' => nova_ai_ready() && nova_opt( 'ai_editor' ) ? 1 : 0, 'tools' => $tools, 'model' => nova_ai_provider() . ' · ' . nova_ai_model(), 'settings' => admin_url( 'admin.php?page=nova#ai' ) ) );
} );

function nova_post_box( $post ) {
	wp_nonce_field( 'nova_post_save', 'nova_post_nonce' );
	echo '<div class="nova-mb"><div class="nova-mb__f">';
	foreach ( nova_post_fields() as $k => $f ) {
		$v = get_post_meta( $post->ID, 'nova_' . $k, true );
		echo '<p class="nova-mb__row"><label for="nova_' . esc_attr( $k ) . '"><b>' . esc_html( $f[1] ) . '</b></label>';
		if ( 'textarea' === $f[0] ) {
			echo '<textarea id="nova_' . esc_attr( $k ) . '" name="nova_meta[' . esc_attr( $k ) . ']" rows="2" placeholder="' . esc_attr( $f[2] ) . '">' . esc_textarea( $v ) . '</textarea>';
		} else {
			echo '<input type="' . esc_attr( $f[0] ) . '" id="nova_' . esc_attr( $k ) . '" name="nova_meta[' . esc_attr( $k ) . ']" value="' . esc_attr( $v ) . '" placeholder="' . esc_attr( $f[2] ) . '">';
		}
		echo '</p>';
	}
	$layout = get_post_meta( $post->ID, 'nova_layout', true );
	echo '<p class="nova-mb__row"><label for="nova_layout"><b>यो समाचारको लेआउट</b></label><select id="nova_layout" name="nova_meta[layout]"><option value="">पूर्वनिर्धारित (सेटिङअनुसार)</option>';
	foreach ( array( 'classic' => 'क्लासिक', 'hero' => 'ठूलो फोटो', 'centered' => 'बीचमा', 'split' => 'दुई भाग' ) as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( $layout, $k, false ) . '>' . esc_html( $l ) . '</option>'; }
	echo '</select></p><div class="nova-mb__flags">';
	foreach ( array( 'breaking' => 'ब्रेकिङ', 'featured' => 'मुख्य समाचार (गृहपृष्ठ माथि)', 'live' => 'LIVE अपडेट' ) as $k => $l ) {
		echo '<label><input type="checkbox" name="nova_meta[' . esc_attr( $k ) . ']" value="1"' . checked( get_post_meta( $post->ID, 'nova_' . $k, true ), '1', false ) . '> ' . esc_html( $l ) . '</label>';
	}
	echo '</div><p class="nova-mb__row"><label for="nova_ai_summary"><b>मुख्य बुँदा / AI सारांश</b> <small>(एक लाइनमा एक बुँदा)</small></label><textarea id="nova_ai_summary" name="nova_meta[ai_summary]" rows="4" placeholder="खाली राखे प्रकाशित हुँदा AI ले आफैँ बनाउँछ">' . esc_textarea( get_post_meta( $post->ID, 'nova_ai_summary', true ) ) . '</textarea>';
	echo '<label class="nova-mini"><input type="checkbox" name="nova_meta[hide_summary]" value="1"' . checked( get_post_meta( $post->ID, 'nova_hide_summary', true ), '1', false ) . '> यो समाचारमा सारांश नदेखाउने</label></p>';
	echo '</div>';

	/* AI सहायक */
	echo '<div class="nova-mb__ai"><div class="nova-mb__aih"><span class="nova-orb">✦</span><div><b>AI सम्पादक सहायक</b><small>' . ( nova_ai_ready() && nova_opt( 'ai_editor' ) ? esc_html( nova_ai_provider() . ' · ' . nova_ai_model() ) : 'AI जोडिएको छैन — BDN Theme → AI' ) . '</small></div></div>';
	if ( nova_ai_ready() && nova_opt( 'ai_editor' ) ) {
		echo '<div class="nova-mb__tools">';
		foreach ( nova_ai_tools() as $k => $t ) {
			if ( 'rashifal' === $k ) { continue; }
			echo '<button type="button" class="button" data-ai-tool="' . esc_attr( $k ) . '">' . esc_html( $t[0] ) . '</button>';
		}
		echo '</div><textarea class="nova-mb__in" data-ai-text rows="3" placeholder="अनुवाद वा प्रेस विज्ञप्ति → समाचारका लागि पाठ यहाँ टाँस्नुहोस् (अरू टुलले समाचार आफैँ पढ्छन्)"></textarea>';
		echo '<div class="nova-mb__out" data-ai-out hidden></div>';
		echo '<p class="nova-mb__note">AI को सुझाव प्रकाशित गर्नुअघि जाँच्नुहोस्। तथ्य मूल स्रोतबाट पुष्टि गर्नुहोस्।</p>';
	} else {
		echo '<p>शीर्षक सुझाव, SEO विवरण, ट्याग, सारांश, Facebook/X पोस्ट, शुद्धाशुद्धि, अनुवाद र प्रेस विज्ञप्तिबाट समाचार बनाउन <a href="' . esc_url( admin_url( 'admin.php?page=nova#ai' ) ) . '">AI कुञ्जी राख्नुहोस्</a>।</p>';
	}
	echo '</div></div>';
}

add_action( 'save_post_post', function ( $id ) {
	if ( ! isset( $_POST['nova_post_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nova_post_nonce'] ) ), 'nova_post_save' ) ) { return; }
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) { return; }
	if ( ! current_user_can( 'edit_post', $id ) ) { return; }
	$in = isset( $_POST['nova_meta'] ) && is_array( $_POST['nova_meta'] ) ? wp_unslash( $_POST['nova_meta'] ) : array(); // phpcs:ignore
	foreach ( nova_post_fields() as $k => $f ) {
		$v = $in[ $k ] ?? '';
		$v = 'url' === $f[0] ? esc_url_raw( $v ) : ( 'textarea' === $f[0] ? sanitize_textarea_field( $v ) : sanitize_text_field( $v ) );
		$v ? update_post_meta( $id, 'nova_' . $k, $v ) : delete_post_meta( $id, 'nova_' . $k );
	}
	$layout = sanitize_key( $in['layout'] ?? '' );
	in_array( $layout, array( 'classic', 'hero', 'centered', 'split' ), true ) ? update_post_meta( $id, 'nova_layout', $layout ) : delete_post_meta( $id, 'nova_layout' );
	foreach ( array( 'breaking', 'featured', 'live', 'hide_summary' ) as $k ) {
		empty( $in[ $k ] ) ? delete_post_meta( $id, 'nova_' . $k ) : update_post_meta( $id, 'nova_' . $k, '1' );
	}
	$sum = sanitize_textarea_field( $in['ai_summary'] ?? '' );
	$old = (string) get_post_meta( $id, 'nova_ai_summary', true );
	if ( $sum !== $old ) {
		if ( $sum ) {
			update_post_meta( $id, 'nova_ai_summary', $sum );
			update_post_meta( $id, 'nova_ai_summary_auto', 0 ); // सम्पादकले लेखेको — AI ले नबदल्ने
		} else {
			delete_post_meta( $id, 'nova_ai_summary' );
			delete_post_meta( $id, 'nova_ai_summary_auto' );
		}
	}
	delete_transient( 'nova_ticker' );
}, 5 );

/* ---------- श्रेणीको रंग ---------- */

add_action( 'category_add_form_fields', function () {
	echo '<div class="form-field"><label for="nova_color">श्रेणीको रंग</label><input type="color" id="nova_color" name="nova_color" value="#E5352B"><p>कार्ड, चिप र श्रेणी पेजमा देखिन्छ।</p></div>';
} );
add_action( 'category_edit_form_fields', function ( $t ) {
	$c = get_term_meta( $t->term_id, 'nova_color', true );
	echo '<tr class="form-field"><th><label for="nova_color">श्रेणीको रंग</label></th><td><input type="color" id="nova_color" name="nova_color" value="' . esc_attr( $c ? $c : nova_cat_color( $t ) ) . '"><p class="description">कार्ड, चिप र श्रेणी पेजमा देखिन्छ।</p></td></tr>';
} );
add_action( 'created_category', 'nova_save_cat_color' );
add_action( 'edited_category', 'nova_save_cat_color' );
function nova_save_cat_color( $id ) {
	if ( ! current_user_can( 'manage_categories' ) || ! isset( $_POST['nova_color'] ) ) { return; } // phpcs:ignore
	$c = sanitize_hex_color( wp_unslash( $_POST['nova_color'] ) ); // phpcs:ignore
	if ( $c ) { update_term_meta( $id, 'nova_color', $c ); }
	nova_flush_mega();
}

/* ---------- लेखकको पद ---------- */

add_action( 'show_user_profile', 'nova_user_fields' );
add_action( 'edit_user_profile', 'nova_user_fields' );
function nova_user_fields( $u ) {
	echo '<h2>BDN Theme</h2><table class="form-table"><tr><th><label for="nova_designation">पद</label></th><td><input type="text" class="regular-text" id="nova_designation" name="nova_designation" value="' . esc_attr( get_user_meta( $u->ID, 'nova_designation', true ) ) . '" placeholder="जस्तै: वरिष्ठ संवाददाता"></td></tr></table>';
}
add_action( 'personal_options_update', 'nova_user_save' );
add_action( 'edit_user_profile_update', 'nova_user_save' );
function nova_user_save( $id ) {
	if ( ! current_user_can( 'edit_user', $id ) ) { return; }
	check_admin_referer( 'update-user_' . $id );
	update_user_meta( $id, 'nova_designation', sanitize_text_field( wp_unslash( $_POST['nova_designation'] ?? '' ) ) ); // phpcs:ignore
}
