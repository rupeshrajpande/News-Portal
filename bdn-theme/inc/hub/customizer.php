<?php
/**
 * Customizer: थिमका सबै सेटिङ लाइभ पूर्वावलोकनसहित (Appearance → Customize → BDN Theme)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'customize_register', function ( WP_Customize_Manager $wpc ) {
	bdn_need_panel(); // पूर्वावलोकन (फ्रन्ट) अनुरोधमा पनि चाहिन्छ
	$wpc->add_panel( 'bdn_theme', array( 'title' => 'BDN Theme — थिम विकल्प', 'priority' => 1, 'description' => 'यहाँ बदलेको कुरा दायाँ तुरुन्त देखिन्छ; "Publish" थिचेपछि मात्र पाठकले देख्छन्।' ) );
	$skip = array( 'sections', 'presets', 'aitest', 'aiusage', 'backup', 'secret', 'password' );
	$prio = 10;
	foreach ( nova_schema() as $tab => $t ) {
		$sec = 'bdn_' . $tab;
		$wpc->add_section( $sec, array( 'title' => $t['title'], 'panel' => 'bdn_theme', 'priority' => $prio += 5 ) );
		foreach ( $t['groups'] as $gname => $fields ) {
			foreach ( $fields as $f ) {
				list( $key, $type ) = $f;
				if ( in_array( $type, $skip, true ) ) { continue; }
				$id = 'bdn_opt[' . $key . ']';
				$wpc->add_setting( $id, array(
					'type'              => 'bdn_opt',
					'default'           => nova_defaults()[ $key ] ?? '',
					'transport'         => 'refresh',
					'capability'        => 'manage_options',
					'sanitize_callback' => function ( $v ) use ( $f ) {
						$r = nova_sanitize_field( $f, array( $f[0] => $v ) );
						return null === $r ? nova_opt( $f[0] ) : $r;
					},
				) );
				$label = $f[2] ? $f[2] : $key;
				$args  = array( 'label' => $label, 'description' => $f[3] ?? '', 'section' => $sec, 'settings' => $id );
				switch ( $type ) {
					case 'color':
						$wpc->add_control( new WP_Customize_Color_Control( $wpc, $id, $args ) );
						break;
					case 'image':
						$wpc->add_control( new WP_Customize_Image_Control( $wpc, $id, $args ) );
						break;
					case 'toggle':
						$wpc->add_control( $id, $args + array( 'type' => 'checkbox' ) );
						break;
					case 'select':
					case 'cards':
						$ch = array();
						foreach ( (array) ( $f[4] ?? array() ) as $ck => $cv ) { $ch[ $ck ] = is_array( $cv ) ? ( $cv[0] ?? $ck ) : $cv; }
						$wpc->add_control( $id, $args + array( 'type' => 'select', 'choices' => $ch ) );
						break;
					case 'category':
						$ch = array( '' => '— छान्नुहोस् —' );
						foreach ( get_categories( array( 'hide_empty' => false ) ) as $c ) { $ch[ $c->slug ] = $c->name; }
						$wpc->add_control( $id, $args + array( 'type' => 'select', 'choices' => $ch ) );
						break;
					case 'number':
						$wpc->add_control( $id, $args + array( 'type' => 'number', 'input_attrs' => (array) ( $f[4] ?? array() ) ) );
						break;
					case 'textarea':
					case 'code':
						$wpc->add_control( $id, $args + array( 'type' => 'textarea' ) );
						break;
					case 'url':
						$wpc->add_control( $id, $args + array( 'type' => 'url' ) );
						break;
					case 'email':
						$wpc->add_control( $id, $args + array( 'type' => 'email' ) );
						break;
					default:
						$wpc->add_control( $id, $args + array( 'type' => 'text' ) );
				}
			}
		}
	}
	$wpc->add_section( 'bdn_more', array( 'title' => 'थप: गृहपृष्ठ खण्ड, टुल्स', 'panel' => 'bdn_theme', 'priority' => 200, 'description' => 'गृहपृष्ठका खण्ड तानेर मिलाउन र ४६ टुल्सका लागि BDN Theme → सेटिङ / थिम सेटअप प्रयोग गर्नुहोस्।' ) );
	$wpc->add_setting( 'bdn_more_link', array( 'type' => 'bdn_opt_none', 'sanitize_callback' => '__return_empty_string' ) );
	$wpc->add_control( 'bdn_more_link', array( 'section' => 'bdn_more', 'type' => 'hidden', 'description' => '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=nova#home' ) ) . '">गृहपृष्ठ बिल्डर खोल्नुहोस्</a>' ) );
}, 20 );

/* मान पढ्ने र सुरक्षित गर्ने (nova_opts भित्र) */
function bdn_customize_key( $setting ) {
	return preg_match( '/^bdn_opt\[([a-z0-9_]+)\]$/', $setting->id, $m ) ? $m[1] : '';
}
add_filter( 'customize_value_bdn_opt', function ( $v, $setting ) {
	$k = bdn_customize_key( $setting );
	return $k ? nova_opt( $k ) : $v;
}, 10, 2 );
add_action( 'customize_update_bdn_opt', function ( $value, $setting ) {
	$k = bdn_customize_key( $setting );
	if ( $k ) { nova_update_opts( array( $k => $value ) ); }
}, 10, 2 );

/* पूर्वावलोकन: बदलिएका मान तुरुन्त लागू */
add_action( 'customize_preview_init', function ( WP_Customize_Manager $wpc ) {
	$over = array();
	foreach ( $wpc->settings() as $s ) {
		if ( 'bdn_opt' !== $s->type ) { continue; }
		$v = $s->post_value( null );
		if ( null !== $v ) { $over[ bdn_customize_key( $s ) ] = $v; }
	}
	if ( ! $over ) { return; }
	add_filter( 'nova_opts_loaded', function ( $o ) use ( $over ) { return array_merge( $o, $over ); }, 99 );
	nova_opt( 'flush' );
} );
add_action( 'customize_preview_bdn_opt', '__return_true' );
