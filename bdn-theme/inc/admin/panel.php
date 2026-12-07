<?php
/**
 * BDN Theme सेटिङ प्यानल (wp-admin → BDN Theme)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* ---------- मेनु ---------- */

add_action( 'admin_menu', function () {
	add_submenu_page( 'bdn', 'BDN Theme सेटिङ', 'सेटिङ', 'manage_options', 'nova', 'nova_settings_page' );
}, 10 );

add_action( 'admin_init', function () {
	register_setting( 'nova_group', 'nova_opts', array( 'type' => 'array', 'sanitize_callback' => 'nova_sanitize_opts' ) );
} );

/* ---------- CSS / JS ---------- */

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$pg   = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
	$ours = 0 === strpos( $pg, 'bdn' ) || 0 === strpos( $pg, 'nova' );
	wp_enqueue_style( 'nova-admin', NOVA_URI . '/assets/css/admin.css', array(), nova_asset_ver( 'assets/css/admin.css' ) );
	if ( ! $ours ) { return; }
	wp_enqueue_media();
	wp_enqueue_style( 'wp-color-picker' );
	wp_enqueue_script( 'nova-admin', NOVA_URI . '/assets/js/admin.js', array( 'jquery', 'wp-color-picker' ), nova_asset_ver( 'assets/js/admin.js' ), true );
	$cats = array( '' => '— सबै श्रेणी —' );
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $c ) { $cats[ $c->slug ] = $c->name; }
	$slots = array();
	foreach ( nova_ad_slots() as $k => $s ) { $slots[ $k ] = $s[0]; }
	wp_localize_script( 'nova-admin', 'NOVA_ADMIN', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'nova_admin' ),
		'tool'  => wp_create_nonce( 'nova_ai_tool' ),
		'cats'  => $cats,
		'types' => nova_section_types(),
		'slots' => $slots,
		'defsec' => nova_default_sections(),
	) );
} );

/* ---------- सुरक्षित गर्दा सफा गर्ने ---------- */

function nova_schema_fields() {
	$out = array();
	foreach ( nova_schema() as $tab ) {
		foreach ( $tab['groups'] as $fields ) {
			foreach ( $fields as $f ) { $out[ $f[0] ] = $f; }
		}
	}
	return $out;
}

function nova_sanitize_section( $s ) {
	$types = nova_section_types();
	if ( ! is_array( $s ) || empty( $s['type'] ) || ! isset( $types[ $s['type'] ] ) ) { return null; }
	$html = isset( $s['html'] ) ? (string) $s['html'] : '';
	return array(
		'type'     => $s['type'],
		'title'    => sanitize_text_field( $s['title'] ?? '' ),
		'cat'      => sanitize_title( $s['cat'] ?? '' ),
		'cats'     => implode( ',', array_filter( array_map( 'sanitize_title', explode( ',', (string) ( $s['cats'] ?? '' ) ) ) ) ),
		'count'    => max( 1, min( 24, (int) ( $s['count'] ?? 6 ) ) ),
		'cols'     => max( 2, min( 4, (int) ( $s['cols'] ?? 4 ) ) ),
		'style'    => in_array( $s['style'] ?? '', array( 'light', 'tint', 'dark' ), true ) ? $s['style'] : 'light',
		'more'     => empty( $s['more'] ) ? 0 : 1,
		'featured' => empty( $s['featured'] ) ? 0 : 1,
		'off'      => empty( $s['off'] ) ? 0 : 1,
		'slot'     => isset( nova_ad_slots()[ $s['slot'] ?? '' ] ) ? $s['slot'] : 'home_1',
		'html'     => current_user_can( 'unfiltered_html' ) ? $html : wp_kses_post( $html ),
	);
}

/** एउटा फिल्ड सफा गर्ने; null फर्काए पुरानै मान रहन्छ */
function nova_sanitize_field( $f, $in ) {
	$key  = $f[0];
	$type = $f[1];
	$v    = $in[ $key ] ?? null;
	$raw  = current_user_can( 'unfiltered_html' );
	switch ( $type ) {
		case 'toggle':
			return empty( $v ) ? 0 : 1;
		case 'number':
			$min = $f[4]['min'] ?? -999999; $max = $f[4]['max'] ?? 999999;
			return max( $min, min( $max, (int) $v ) );
		case 'color':
			$c = sanitize_hex_color( (string) $v );
			return $c ? $c : null;
		case 'select':
		case 'cards':
		case 'segment':
			return ( null !== $v && ! is_array( $v ) && isset( $f[4][ $v ] ) && 'wide' !== $v ) ? (string) $v : null;
		case 'range':
			$min = $f[4]['min'] ?? 0; $max = $f[4]['max'] ?? 100;
			return is_numeric( $v ) ? max( $min, min( $max, $v + 0 ) ) : null;
		case 'checks':
			if ( null === $v ) { return null; }
			$ok = array_filter( (array) $v, function ( $x ) use ( $f ) { return '' !== $x && 'wide' !== $x && isset( $f[4][ $x ] ); } );
			return implode( ',', array_map( 'sanitize_key', $ok ) );
		case 'url':
		case 'image':
			return esc_url_raw( trim( (string) $v ) );
		case 'email':
			return sanitize_email( (string) $v );
		case 'textarea':
			return sanitize_textarea_field( (string) $v );
		case 'code':
			$v = (string) $v;
			return 'custom_css' === $key ? wp_strip_all_tags( $v ) : ( $raw ? $v : wp_kses_post( $v ) );
		case 'category':
			return sanitize_title( (string) $v );
		case 'password':
		case 'secret':
			if ( ! empty( $in[ $key . '_clear' ] ) ) { return ''; }
			return '' !== trim( (string) $v ) ? trim( sanitize_text_field( (string) $v ) ) : null;
		case 'sections':
			$arr = json_decode( wp_unslash( (string) $v ), true );
			if ( ! is_array( $arr ) ) { $arr = json_decode( (string) $v, true ); }
			return is_array( $arr ) ? wp_json_encode( array_values( array_filter( array_map( 'nova_sanitize_section', $arr ) ) ) ) : null;
		case 'date':
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', (string) $v ) ? (string) $v : '';
		case 'time':
			return preg_match( '/^\d{2}:\d{2}$/', (string) $v ) ? (string) $v : '';
		case 'text':
			return sanitize_text_field( (string) $v );
	}
	return null;
}

function nova_sanitize_opts( $in ) {
	$old = get_option( 'nova_opts', array() );
	$old = is_array( $old ) ? $old : array();
	if ( ! is_array( $in ) ) { return $old; }
	if ( ! empty( $in['__raw'] ) ) { unset( $in['__raw'] ); return $in; } // थिम आफैँ (डेमो/ब्याकअप) ले राखेको
	$out = $old;
	foreach ( nova_schema_fields() as $key => $f ) {
		$v = nova_sanitize_field( $f, $in );
		if ( null !== $v ) { $out[ $key ] = $v; }
	}
	nova_opt( 'flush' );
	foreach ( array( 'nova_ticker', 'nova_trend_tags', 'nova_brief_v1' ) as $t ) { delete_transient( $t ); }
	nova_flush_mega();
	return $out;
}

function nova_flush_mega() {
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '\_transient\_nova\_mega\_%' OR option_name LIKE '\_transient\_timeout\_nova\_mega\_%'" ); // phpcs:ignore
}

/* ---------- फिल्ड देखाउने ---------- */

function nova_wire( $key ) {
	$w = array(
		'classic'   => '<rect x="6" y="6" width="34" height="10" rx="2"/><rect x="62" y="6" width="52" height="10" rx="2" opacity=".35"/><rect x="0" y="22" width="120" height="8" class="d"/><rect x="6" y="36" width="70" height="38" rx="3" opacity=".25"/><rect x="82" y="36" width="32" height="38" rx="3" opacity=".25"/>',
		'center'    => '<rect x="40" y="5" width="40" height="12" rx="2"/><rect x="6" y="8" width="20" height="5" rx="2" opacity=".35"/><rect x="96" y="8" width="18" height="5" rx="2" opacity=".35"/><rect x="0" y="22" width="120" height="8" class="d"/><rect x="6" y="36" width="108" height="38" rx="3" opacity=".25"/>',
		'compact'   => '<rect x="0" y="4" width="120" height="14" class="d"/><rect x="6" y="7" width="22" height="8" rx="2" fill="#fff"/><rect x="36" y="9" width="50" height="4" rx="2" fill="#fff" opacity=".6"/><rect x="6" y="26" width="108" height="48" rx="3" opacity=".25"/>',
		'bold'      => '<rect x="0" y="0" width="120" height="22" class="d"/><rect x="6" y="6" width="46" height="10" rx="2" fill="#fff"/><rect x="0" y="22" width="120" height="7" opacity=".5"/><rect x="6" y="36" width="108" height="38" rx="3" opacity=".25"/>',
		'hero'      => '<rect x="0" y="0" width="120" height="44" opacity=".45"/><rect x="8" y="24" width="70" height="6" rx="2" fill="#fff"/><rect x="8" y="33" width="50" height="4" rx="2" fill="#fff" opacity=".7"/><rect x="8" y="52" width="72" height="4" rx="2" opacity=".35"/><rect x="8" y="60" width="72" height="4" rx="2" opacity=".35"/><rect x="88" y="52" width="26" height="24" rx="2" opacity=".2"/>',
		'centered'  => '<rect x="25" y="6" width="70" height="7" rx="2"/><rect x="35" y="16" width="50" height="4" rx="2" opacity=".4"/><rect x="10" y="26" width="100" height="26" rx="3" opacity=".3"/><rect x="25" y="58" width="70" height="4" rx="2" opacity=".35"/><rect x="25" y="66" width="70" height="4" rx="2" opacity=".35"/>',
		'split'     => '<rect x="6" y="10" width="50" height="7" rx="2"/><rect x="6" y="21" width="40" height="4" rx="2" opacity=".4"/><rect x="62" y="6" width="52" height="34" rx="3" opacity=".3"/><rect x="6" y="50" width="72" height="4" rx="2" opacity=".35"/><rect x="6" y="58" width="72" height="4" rx="2" opacity=".35"/><rect x="88" y="48" width="26" height="26" rx="2" opacity=".2"/>',
		'magazine'  => '<rect x="6" y="6" width="64" height="32" rx="3" opacity=".35"/><rect x="76" y="10" width="38" height="6" rx="2"/><rect x="76" y="20" width="30" height="4" rx="2" opacity=".4"/><rect x="6" y="44" width="34" height="30" rx="3" opacity=".25"/><rect x="43" y="44" width="34" height="30" rx="3" opacity=".25"/><rect x="80" y="44" width="34" height="30" rx="3" opacity=".25"/>',
		'grid'      => '<rect x="6" y="6" width="34" height="32" rx="3" opacity=".3"/><rect x="43" y="6" width="34" height="32" rx="3" opacity=".3"/><rect x="80" y="6" width="34" height="32" rx="3" opacity=".3"/><rect x="6" y="42" width="34" height="32" rx="3" opacity=".3"/><rect x="43" y="42" width="34" height="32" rx="3" opacity=".3"/><rect x="80" y="42" width="34" height="32" rx="3" opacity=".3"/>',
		'list'      => '<rect x="6" y="6" width="34" height="20" rx="3" opacity=".3"/><rect x="46" y="9" width="66" height="5" rx="2"/><rect x="46" y="17" width="50" height="4" rx="2" opacity=".4"/><rect x="6" y="30" width="34" height="20" rx="3" opacity=".3"/><rect x="46" y="33" width="66" height="5" rx="2"/><rect x="6" y="54" width="34" height="20" rx="3" opacity=".3"/><rect x="46" y="57" width="66" height="5" rx="2"/>',
		'soft'      => '<rect x="10" y="8" width="100" height="64" rx="12" opacity=".12"/><rect x="18" y="16" width="84" height="30" rx="8" opacity=".35"/><rect x="18" y="52" width="70" height="6" rx="2"/>',
		'flat'      => '<rect x="18" y="12" width="84" height="34" opacity=".35"/><rect x="18" y="52" width="70" height="6"/><rect x="18" y="62" width="50" height="4" opacity=".4"/>',
		'bordered'  => '<rect x="10" y="8" width="100" height="64" rx="4" fill="none" stroke="currentColor" stroke-width="2" opacity=".5"/><rect x="18" y="16" width="84" height="30" rx="2" opacity=".35"/><rect x="18" y="52" width="70" height="6" rx="2"/>',
		'elevated'  => '<rect x="12" y="12" width="100" height="64" rx="8" opacity=".12"/><rect x="8" y="6" width="100" height="64" rx="8" fill="#fff" stroke="currentColor" stroke-opacity=".15"/><rect x="16" y="14" width="84" height="30" rx="6" opacity=".35"/><rect x="16" y="50" width="70" height="6" rx="2"/>',
		'bar'       => '<rect x="10" y="30" width="4" height="20"/><rect x="20" y="34" width="40" height="12" rx="2"/><rect x="66" y="39" width="44" height="2" opacity=".3"/>',
		'pill'      => '<rect x="10" y="30" width="54" height="20" rx="10"/><rect x="70" y="39" width="40" height="2" opacity=".3"/>',
		'underline' => '<rect x="10" y="30" width="50" height="12" rx="2"/><rect x="10" y="46" width="50" height="4"/><rect x="10" y="49" width="100" height="1" opacity=".3"/>',
		'minimal'   => '<rect x="10" y="26" width="24" height="4" rx="2" opacity=".5"/><rect x="10" y="34" width="70" height="14" rx="2"/>',
		'block'     => '<rect x="10" y="28" width="60" height="22"/><rect x="18" y="35" width="44" height="8" fill="#fff"/><rect x="10" y="50" width="100" height="3"/>',
	);
	return isset( $w[ $key ] ) ? '<svg viewBox="0 0 120 80" aria-hidden="true">' . $w[ $key ] . '</svg>' : '';
}

function nova_admin_field( $f, $value = null ) {
	list( $key, $type ) = $f;
	$label = $f[2] ?? '';
	$help  = $f[3] ?? '';
	$extra = $f[4] ?? array();
	$name  = 'nova_opts[' . $key . ']';
	$val   = null === $value ? nova_opt( $key ) : $value;
	$id    = 'nova-' . $key;
	$wide  = in_array( $type, array( 'presets', 'sections', 'cards', 'aitest', 'aiusage', 'backup', 'code' ), true ) || ! empty( $extra['wide'] );
	echo '<div class="nova-field nova-field--' . esc_attr( $type ) . ( $wide ? ' is-wide' : '' ) . '" data-k="' . esc_attr( $key ) . '">';
	echo '<div class="nova-field__l">';
	if ( $label ) { echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>'; }
	if ( $help ) { echo '<p class="description">' . esc_html( $help ) . '</p>'; }
	echo '</div><div class="nova-field__c">';
	switch ( $type ) {
		case 'toggle':
			echo '<label class="nova-switch"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . checked( (int) $val, 1, false ) . '><span></span></label>';
			break;
		case 'segment':
			echo '<div class="bu-seg">';
			foreach ( $extra as $k => $l ) {
				if ( 'wide' === $k ) { continue; }
				echo '<label><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $k ) . '"' . checked( (string) $val, (string) $k, false ) . '><span>' . esc_html( $l ) . '</span></label>';
			}
			echo '</div>';
			break;
		case 'range':
			$u = $extra['unit'] ?? '';
			echo '<div class="bu-range"><input type="range" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" min="' . esc_attr( $extra['min'] ?? 0 ) . '" max="' . esc_attr( $extra['max'] ?? 100 ) . '" step="' . esc_attr( $extra['step'] ?? 1 ) . '" data-unit="' . esc_attr( $u ) . '"><output>' . esc_html( $val . $u ) . '</output></div>';
			break;
		case 'checks':
			$cur = array_filter( array_map( 'trim', explode( ',', (string) $val ) ) );
			echo '<div class="bu-chips"><input type="hidden" name="' . esc_attr( $name ) . '[]" value="">';
			foreach ( $extra as $k => $l ) {
				if ( 'wide' === $k ) { continue; }
				echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $k ) . '"' . checked( in_array( (string) $k, $cur, true ), true, false ) . '><span>' . esc_html( $l ) . '</span></label>';
			}
			echo '</div>';
			break;
		case 'number':
			echo '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" min="' . esc_attr( $extra['min'] ?? '' ) . '" max="' . esc_attr( $extra['max'] ?? '' ) . '" class="small-text">';
			break;
		case 'textarea':
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="' . (int) ( $extra['rows'] ?? 3 ) . '" class="large-text">' . esc_textarea( (string) $val ) . '</textarea>';
			break;
		case 'code':
			echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" rows="6" class="large-text code" spellcheck="false">' . esc_textarea( (string) $val ) . '</textarea>';
			break;
		case 'color':
			echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="nova-color" data-default-color="' . esc_attr( nova_defaults()[ $key ] ?? '' ) . '">';
			break;
		case 'select':
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
			foreach ( $extra as $k => $l ) { echo '<option value="' . esc_attr( $k ) . '"' . selected( (string) $val, (string) $k, false ) . '>' . esc_html( $l ) . '</option>'; }
			echo '</select>';
			break;
		case 'cards':
			echo '<div class="nova-cards">';
			foreach ( $extra as $k => $l ) {
				echo '<label class="nova-card-opt"><input type="radio" name="' . esc_attr( $name ) . '" value="' . esc_attr( $k ) . '"' . checked( (string) $val, (string) $k, false ) . '><span class="nova-card-opt__box">' . nova_wire( $k ) . '<b>' . esc_html( $l ) . '</b></span></label>'; // phpcs:ignore
			}
			echo '</div>';
			break;
		case 'image':
			echo '<div class="nova-img"><input type="url" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="regular-text"><button type="button" class="button" data-media>छान्नुहोस्</button>' . ( $val ? '<img src="' . esc_url( $val ) . '" alt="">' : '<img alt="" hidden>' ) . '</div>';
			break;
		case 'category':
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">— छान्नुहोस् —</option>';
			foreach ( get_categories( array( 'hide_empty' => false ) ) as $c ) { echo '<option value="' . esc_attr( $c->slug ) . '"' . selected( $val, $c->slug, false ) . '>' . esc_html( $c->name ) . '</option>'; }
			echo '</select>';
			break;
		case 'password':
			echo '<input type="password" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="" autocomplete="new-password" class="regular-text" placeholder="' . esc_attr( $val ? 'सुरक्षित छ ••••' . substr( (string) $val, -4 ) . ' (बदल्न नयाँ राख्नुहोस्)' : 'टाँस्नुहोस्' ) . '">';
			if ( $val ) { echo ' <label class="nova-mini"><input type="checkbox" name="nova_opts[' . esc_attr( $key ) . '_clear]" value="1"> हटाउने</label>'; }
			break;
		case 'date':
			echo '<input type="date" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
			break;
		case 'time':
			echo '<input type="time" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '">';
			break;
		case 'secret':
			$k = nova_ai_key();
			echo '<input type="password" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="" autocomplete="new-password" class="regular-text" placeholder="' . esc_attr( defined( 'NOVA_AI_KEY' ) && NOVA_AI_KEY ? 'wp-config.php बाट लिइएको' : ( $k ? 'सुरक्षित छ ••••' . substr( $k, -4 ) . ' (बदल्न नयाँ राख्नुहोस्)' : 'कुञ्जी टाँस्नुहोस्' ) ) . '">';
			if ( $val ) { echo ' <label class="nova-mini"><input type="checkbox" name="nova_opts[' . esc_attr( $key ) . '_clear]" value="1"> हटाउने</label>'; }
			break;
		case 'presets':
			echo '<div class="nova-presets">';
			foreach ( nova_presets() as $k => $p ) {
				$cur = nova_opt( 'preset' ) === $k;
				echo '<div class="nova-preset' . ( $cur ? ' is-current' : '' ) . '"><div class="nova-preset__sw">';
				foreach ( $p['sw'] as $c ) { echo '<i style="background:' . esc_attr( $c ) . '"></i>'; }
				echo '</div><b>' . esc_html( $p['name'] ) . '</b><p>' . esc_html( $p['desc'] ) . '</p><button type="button" class="button' . ( $cur ? '' : ' button-primary' ) . '" data-preset="' . esc_attr( $k ) . '">' . ( $cur ? 'लागू छ ✓' : 'लागू गर्नुहोस्' ) . '</button></div>';
			}
			echo '</div><p class="description">प्रिसेटले रंग, अक्षर, हेडर, कार्ड र लेआउट मात्र बदल्छ। समाचार र गृहपृष्ठका खण्ड जस्ताको तस्तै रहन्छन्।</p>';
			break;
		case 'sections':
			echo '<textarea name="' . esc_attr( $name ) . '" id="nova-sections" class="nova-hidden">' . esc_textarea( (string) $val ) . '</textarea><div class="nova-builder" data-builder></div>';
			echo '<div class="nova-builder__add"><button type="button" class="button button-primary" data-add-section>+ खण्ड थप्नुहोस्</button><button type="button" class="button" data-reset-sections>पूर्वनिर्धारित</button></div><div class="nova-types" data-types hidden></div>';
			break;
		case 'aitest':
			echo '<div class="nova-aitest"><button type="button" class="button button-secondary" data-ai-test>जडान जाँच्नुहोस्</button><span class="nova-aitest__out" data-ai-test-out>' . ( nova_ai_ready() ? '● AI सेवा राखिएको छ — ' . esc_html( nova_ai_provider() . ' / ' . nova_ai_model() ) : '○ अहिले AI जोडिएको छैन। कुञ्जी नभए पनि थिम चल्छ: सारांश र सहायक स्वचालित (AI बिना) तरिकाले काम गर्छन्।' ) . '</span></div><p class="description">पहिले कुञ्जी राखेर "परिवर्तन सुरक्षित गर्नुहोस्" थिच्नुहोस्, अनि जाँच्नुहोस्।</p>';
			break;
		case 'aiusage':
			$u = nova_ai_usage();
			echo '<div class="nova-usage"><div><b>' . esc_html( number_format_i18n( $u['n'] ) ) . '</b><span>आज</span></div><div><b>' . esc_html( number_format_i18n( $u['total'] ) ) . '</b><span>जम्मा</span></div><div><b>' . esc_html( number_format_i18n( $u['errors'] ) ) . '</b><span>त्रुटि</span></div></div>';
			if ( $u['last_error'] ) { echo '<p class="description">अन्तिम त्रुटि: ' . esc_html( $u['last_error'] ) . '</p>'; }
			break;
		case 'backup':
			wp_nonce_field( 'nova_backup', 'nova_backup_nonce' );
			echo '<p><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=nova_export' ), 'nova_export' ) ) . '">सेटिङ JSON डाउनलोड</a></p>';
			echo '<p><textarea name="nova_import_json" rows="4" class="large-text code" placeholder="निर्यात गरेको JSON यहाँ टाँस्नुहोस्"></textarea></p>';
			echo '<p><button type="submit" class="button" formaction="' . esc_url( admin_url( 'admin-post.php?action=nova_import' ) ) . '">आयात गर्नुहोस्</button> <button type="submit" class="button button-link-delete" formaction="' . esc_url( admin_url( 'admin-post.php?action=nova_reset' ) ) . '" data-confirm="सबै सेटिङ पूर्वनिर्धारितमा फर्काउने? (समाचार मेटिँदैन)">सबै सेटिङ रिसेट</button></p>';
			echo '<p class="description">API कुञ्जी निर्यातमा समावेश हुँदैन।</p>';
			break;
		default:
			$t = in_array( $type, array( 'url', 'email' ), true ) ? $type : 'text';
			echo '<input type="' . esc_attr( $t ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $val ) . '" class="regular-text">';
	}
	echo '</div></div>';
}

/* ---------- सुरुवात ट्याब ---------- */

function nova_start_tab() {
	$imported = (bool) get_option( 'nova_demo_ids' );
	$checks   = array(
		array( $imported, 'डेमो सामग्री', 'समाचार, पेज, मेनु र सेटिङ एक क्लिकमा', admin_url( 'admin.php?page=nova-demo' ) ),
		array( (bool) ( nova_opt( 'logo' ) || has_custom_logo() ), 'लोगो', 'सामान्य ट्याबमा लोगो राख्नुहोस्', '#general' ),
		array( has_nav_menu( 'primary' ), 'मुख्य मेनु', 'Appearance → Menus', admin_url( 'nav-menus.php' ) ),
		array( nova_ai_ready(), 'AI सेवा', 'AI ट्याबमा कुञ्जी राख्नुहोस्', '#ai' ),
		array( (bool) nova_opt( 'footer_email' ), 'सम्पर्क इमेल', 'फुटर र संस्था ट्याबमा', '#footer' ),
		array( (bool) nova_socials(), 'सामाजिक सञ्जाल', 'सामाजिक ट्याबमा', '#social' ),
	);
	$done = count( array_filter( wp_list_pluck( $checks, 0 ) ) );
	echo '<div class="nova-start"><div class="nova-hero"><div><span class="nova-badge">AI-सहितको न्युज थिम</span><h2>'.esc_html(bdn_identity_name()).' मा स्वागत छ</h2><p>सुरुमा डेमो इम्पोर्ट गर्नुहोस् — गृहपृष्ठ, समाचार, सबै आवश्यक पेज, मेनु, विजेट र सेटिङ एकैचोटि तयार हुन्छ। त्यसपछि आफ्नो लोगो, रंग र सामग्री बदल्नुहोस्।</p><p><a class="button button-primary button-hero" href="' . esc_url( admin_url( 'admin.php?page=nova-demo' ) ) . '">डेमो इम्पोर्ट</a> <a class="button button-hero" href="' . esc_url( home_url( '/' ) ) . '" target="_blank">साइट हेर्नुहोस्</a></p></div>';
	echo '<div class="nova-ring" style="--p:' . (int) round( $done * 100 / count( $checks ) ) . '"><b>' . (int) $done . '/' . count( $checks ) . '</b><span>तयारी</span></div></div>';
	echo '<div class="nova-checks">';
	foreach ( $checks as $c ) {
		echo '<a class="nova-check' . ( $c[0] ? ' is-done' : '' ) . '" href="' . esc_url( $c[3] ) . '"' . ( '#' === $c[3][0] ? ' data-goto="' . esc_attr( substr( $c[3], 1 ) ) . '"' : '' ) . '><i>' . ( $c[0] ? '✓' : '' ) . '</i><b>' . esc_html( $c[1] ) . '</b><span>' . esc_html( $c[2] ) . '</span></a>';
	}
	echo '</div><h3>Shortcode (पेजमा राख्न)</h3><div class="nova-codes">';
	$codes = array(
		'[nova_ai_chat]' => 'AI समाचार सहायक (च्याट)', '[nova_contact]' => 'सम्पर्क फारम', '[nova_contact type="ad"]' => 'विज्ञापन सोधपुछ फारम',
		'[nova_tip]' => 'समाचार पठाउनुहोस् (गोप्य)', '[nova_newsletter]' => 'न्यूजलेटर फारम', '[nova_team]' => 'हाम्रो टिम',
		'[nova_forex]' => 'विनिमय दर तालिका', '[nova_gold]' => 'सुन-चाँदी', '[nova_rashifal]' => 'राशिफल', '[nova_poll]' => 'मतदान',
		'[nova_date_converter]' => 'मिति रूपान्तरण', '[nova_saved]' => 'पछि पढ्न सेभ गरिएका',
	);
	foreach ( $codes as $c => $l ) { echo '<button type="button" class="nova-code" data-copy="' . esc_attr( $c ) . '"><code>' . esc_html( $c ) . '</code><span>' . esc_html( $l ) . '</span></button>'; }
	echo '</div></div>';
}

/* ---------- सेटिङ पेज ---------- */

function nova_settings_page() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$schema = nova_schema();
	$sections=bdn_desk_sections();
	// Keep the same option keys when presenting typography, style and backup separately.
	foreach(array('typeface'=>array('design','अक्षर (फन्ट)'),'style'=>array('design','आकार र शैली'),'backup'=>array('advanced','ब्याकअप')) as $tab=>$pair){
		list($from,$group)=$pair;
		$schema[$tab]=array('title'=>$group,'groups'=>array($group=>$schema[$from]['groups'][$group]));
		unset($schema[$from]['groups'][$group]);
	}
	$on_n   = count( array_filter( array_keys( bdn_tools() ), 'bdn_tool_on' ) );
	echo '<div class="wrap nova-wrap bdn-ui bdn-ui--cc" style="' . esc_attr( bdn_ui_style( 'admin' ) ) . '">';
	echo '<div class="bu-cc__top"><div class="bu-cc__brand"><i>'.bdn_identity_mark().'</i><div><b>'.esc_html(bdn_identity_name()).'</b><small>Control Center v' . esc_html( NOVA_VERSION ) . ' · ' . esc_html( bdn_license_plans()[ bdn_license_plan() ][0] ) . '</small></div></div>';
	echo '<label class="bu-cc__search"><span>⌕</span><input type="search" placeholder="सेटिङ खोज्नुहोस् / Search settings" data-cc-search data-no-dirty form="nova-none"><kbd>Ctrl K</kbd></label>';
	echo '<div class="bu-cc__acts"><button type="button" class="bu-cc__ib" data-cc-dark title="लाइट / डार्क">☀</button><button type="button" class="bu-cc__ib" data-cc-full title="पूरा स्क्रिन">⛶</button><a class="bu-cc__ib" href="' . esc_url( home_url( '/' ) ) . '" target="_blank" title="साइट हेर्नुहोस्">↗</a><a class="button" href="' . esc_url( admin_url( bdn_desk_path('studio') ) ) . '">👁 प्रिभ्यु</a><button type="submit" form="nova-form" class="button button-primary">✓ Save</button></div></div>';
	echo '<hr class="wp-header-end">';
	settings_errors();
	if ( isset( $_GET['nova_msg'] ) ) { // phpcs:ignore
		echo '<div class="bu-toast">✓ ' . esc_html( sanitize_text_field( wp_unslash( $_GET['nova_msg'] ) ) ) . '</div>'; // phpcs:ignore
	}
	if ( isset( $_GET['settings-updated'] ) ) { echo '<div class="bu-toast">✓ सेटिङ सुरक्षित भयो</div>'; } // phpcs:ignore
	echo '<form method="post" action="options.php" class="nova-form" id="nova-form" data-dirty-form>';
	settings_fields( 'nova_group' );
	echo '<div class="bu-cc"><aside class="bu-cc__nav"><div>';
	echo '<button type="button" class="nova-tab is-active" data-tab="start" data-ic="🏠" data-title="ड्यासबोर्ड / Dashboard" data-sub="तयारी, सर्टकट र छिटो काम"><i>🏠</i>ड्यासबोर्ड <small>Dashboard</small></button>';
	foreach ($sections as $name=>$rows) {
		echo '<h4>'.esc_html($name).'</h4>';
		foreach($rows as $row){
			list($key,$title,$icon,$en)=$row;
			$e=bdn_desk_entry($key,$title,$icon,$row[4]??'');
			$tab=wp_parse_url($e['url'],PHP_URL_FRAGMENT);
			$inner='<i><span class="dashicons dashicons-'.esc_attr($icon).'"></span></i>'.esc_html($title).' <small>'.esc_html($e['state']?:$en).'</small>';
			if ('!admin.php?page=bdn-tools'===$key){$inner.='<em>'.esc_html(bdn_n($on_n)).'</em>';}
			if ('home'===$tab){$inner.='<em>'.esc_html(bdn_n(count(nova_get_sections()))).'</em>';}
			if ($tab && isset($schema[$tab])) {
				echo '<button type="button" class="nova-tab" data-tab="'.esc_attr($tab).'" data-title="'.esc_attr($title.' / '.$en).'" data-ic="◆" data-sub="'.esc_attr($schema[$tab]['title']).'">'.$inner.'</button>';
			} else { echo '<a href="'.esc_url($e['url']).'">'.$inner.'</a>'; }
		}
	}
	echo '</div></aside><main class="bu-cc__main"><div class="bu-cc__head" data-cc-head><i>🏠</i><div><h2>ड्यासबोर्ड / Dashboard</h2><p></p></div><a class="button" href="' . esc_url( home_url( '/' ) ) . '" target="_blank">साइट हेर्नुहोस् ↗</a></div>';
	echo '<section class="nova-panel is-active" data-panel="start">';
	nova_start_tab();
	echo '</section>';
	foreach ( $schema as $k => $t ) {
		echo '<section class="nova-panel" data-panel="' . esc_attr( $k ) . '"><h2 class="nova-panel__t">' . esc_html( $t['title'] ) . '</h2>';
		foreach ( $t['groups'] as $gt => $fields ) {
			bdn_ui_card_open( $gt, bdn_n( count( $fields ) ) . ' सेटिङ' );
			foreach ( $fields as $f ) { nova_admin_field( $f ); }
			bdn_ui_card_close();
		}
		echo '</section>';
	}
	echo '<div class="bu-cc__nores">⌕ यो खोजमा कुनै सेटिङ भेटिएन।</div>';
	bdn_ui_savebar( 'परिवर्तन सुरक्षित गर्नुहोस्' );
	echo '</main></div></form></div>';
}

/* ---------- प्रिसेट, ब्याकअप ---------- */

add_action( 'wp_ajax_nova_preset', function () {
	check_ajax_referer( 'nova_admin', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_send_json_error(); }
	$ok = nova_apply_preset( sanitize_key( wp_unslash( $_POST['preset'] ?? '' ) ) );
	$ok ? wp_send_json_success() : wp_send_json_error();
} );

add_action( 'admin_post_nova_export', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	check_admin_referer( 'nova_export' );
	$o = get_option( 'nova_opts', array() );
	unset( $o['ai_key'], $o['soc_fb_token'], $o['soc_tg_token'], $o['__raw'] );
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename=bdn-theme-settings-' . gmdate( 'Y-m-d' ) . '.json' );
	echo wp_json_encode( array( 'theme' => 'bdn-theme', 'version' => NOVA_VERSION, 'opts' => $o ), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
	exit;
} );

add_action( 'admin_post_nova_import', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	check_admin_referer( 'nova_backup', 'nova_backup_nonce' );
	$j   = json_decode( wp_unslash( $_POST['nova_import_json'] ?? '' ), true ); // phpcs:ignore
	$msg = 'JSON मिलेन।';
	if ( is_array( $j ) && isset( $j['opts'] ) && is_array( $j['opts'] ) ) {
		$keep = get_option( 'nova_opts', array() );
		$new  = array_intersect_key( $j['opts'], nova_defaults() );
		foreach ( array( 'ai_key', 'soc_fb_token', 'soc_tg_token' ) as $sk ) { if ( ! empty( $keep[ $sk ] ) ) { $new[ $sk ] = $keep[ $sk ]; } }
		$new['__raw'] = 1;
		update_option( 'nova_opts', $new );
		$msg = 'सेटिङ आयात भयो।';
	}
	wp_safe_redirect( admin_url( 'admin.php?page=nova&nova_msg=' . rawurlencode( $msg ) ) );
	exit;
} );

add_action( 'admin_post_nova_reset', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	check_admin_referer( 'nova_backup', 'nova_backup_nonce' );
	$keep = get_option( 'nova_opts', array() );
	update_option( 'nova_opts', array( '__raw' => 1, 'ai_key' => $keep['ai_key'] ?? '' ) );
	wp_safe_redirect( admin_url( 'admin.php?page=nova&nova_msg=' . rawurlencode( 'सेटिङ पूर्वनिर्धारितमा फर्कियो।' ) ) );
	exit;
} );

/* ---------- सन्देश र सदस्य सूची ---------- */

add_action( 'manage_posts_extra_tablenav', function ( $which ) {
	if ( 'top' !== $which || 'nova_sub' !== get_current_screen()->post_type ) { return; }
	echo '<div class="alignleft actions"><a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=nova_sub_export' ), 'nova_sub_export' ) ) . '">CSV डाउनलोड</a></div>';
} );

add_filter( 'manage_nova_inbox_posts_columns', function ( $c ) {
	return array( 'cb' => $c['cb'], 'title' => 'विषय', 'nova_type' => 'प्रकार', 'date' => 'मिति' );
} );
add_action( 'manage_nova_inbox_posts_custom_column', function ( $col, $id ) {
	if ( 'nova_type' === $col ) {
		$l = array( 'contact' => 'सम्पर्क', 'tip' => 'समाचार सूचना', 'ad' => 'विज्ञापन' );
		$t = get_post_meta( $id, 'nova_type', true );
		echo esc_html( $l[ $t ] ?? $t );
	}
}, 10, 2 );

/* ---------- स्वागत सूचना ---------- */

add_action( 'admin_notices', function () {
	if ( ! current_user_can( 'manage_options' ) || ! get_transient( 'nova_welcome' ) ) { return; }
	$screen = get_current_screen();
	if ( $screen && ( 'toplevel_page_bdn' === $screen->id || false !== strpos( $screen->id, 'nova' ) ) ) { return; }
	echo '<div class="notice notice-info is-dismissible nova-welcome"><p><b>BDN न्यूज सक्रिय भयो!</b> एक क्लिकमा गृहपृष्ठ, समाचार, सबै पेज, मेनु र सेटिङ तयार गर्न <a class="button button-primary" href="' . esc_url( admin_url( 'admin.php?page=nova-demo' ) ) . '">डेमो इम्पोर्ट गर्नुहोस्</a></p></div>';
} );
