<?php
/**
 * विजेटहरू
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** सामान्य फारम फिल्ड */
function nova_wfield( $w, $inst, $key, $label, $type = 'text', $def = '' ) {
	$v  = isset( $inst[ $key ] ) ? $inst[ $key ] : $def;
	$id = $w->get_field_id( $key );
	$nm = $w->get_field_name( $key );
	if ( 'category' === $type ) {
		echo '<p><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
		wp_dropdown_categories( array( 'name' => $nm, 'id' => $id, 'selected' => (int) $v, 'show_option_all' => 'सबै', 'class' => 'widefat', 'hide_empty' => false ) );
		echo '</p>';
		return;
	}
	echo '<p><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><input class="widefat" id="' . esc_attr( $id ) . '" name="' . esc_attr( $nm ) . '" type="' . esc_attr( $type ) . '" value="' . esc_attr( $v ) . '"></p>';
}

/* धेरै पढिएका / ताजा (ट्याब) */
class Nova_Tabs_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct( 'nova_tabs', 'Nova: धेरै पढिएका / ताजा', array( 'description' => 'दुई ट्याब: यो हप्ता धेरै पढिएका र ताजा समाचार।' ) );
	}
	public function widget( $args, $inst ) {
		$n       = max( 3, (int) ( $inst['count'] ?? 6 ) );
		$popular = nova_posts( array( 'count' => $n, 'popular' => 7, 'dupes' => false ) );
		$latest  = get_posts( array( 'posts_per_page' => $n, 'no_found_rows' => true, 'ignore_sticky_posts' => true ) );
		$uid     = wp_unique_id( 'nvt' );
		echo $args['before_widget']; // phpcs:ignore
		echo '<div class="nv-tabs" data-tabs><div class="nv-tabs__nav" role="tablist"><button type="button" role="tab" aria-selected="true" aria-controls="' . esc_attr( $uid ) . 'a">' . nova_icon( 'flame', 15 ) . 'धेरै पढिएका</button><button type="button" role="tab" aria-selected="false" aria-controls="' . esc_attr( $uid ) . 'b">' . nova_icon( 'clock', 15 ) . 'ताजा</button></div>';
		echo '<ol class="nv-tabs__p nv-ranks" id="' . esc_attr( $uid ) . 'a" role="tabpanel">';
		foreach ( $popular as $i => $p ) { echo '<li>' . nova_card( $p, 'num', array( 'num' => $i + 1, 'chip' => false, 'h' => 'h3' ) ) . '</li>'; } // phpcs:ignore
		echo '</ol><div class="nv-tabs__p" id="' . esc_attr( $uid ) . 'b" role="tabpanel" hidden>';
		foreach ( $latest as $p ) { echo nova_card( $p, 'row', array( 'size' => 'nova-sm', 'chip' => false ) ); } // phpcs:ignore
		echo '</div></div>';
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $inst ) { nova_wfield( $this, $inst, 'count', 'संख्या', 'number', 6 ); }
	public function update( $n, $o ) { return array( 'count' => absint( $n['count'] ) ); }
}

/* श्रेणीका समाचार */
class Nova_Cat_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct( 'nova_cat', 'Nova: श्रेणीका समाचार', array( 'description' => 'एउटा श्रेणीका ताजा समाचार फोटोसहित।' ) );
	}
	public function widget( $args, $inst ) {
		$cat   = (int) ( $inst['cat'] ?? 0 );
		$posts = get_posts( array( 'cat' => $cat, 'posts_per_page' => max( 2, (int) ( $inst['count'] ?? 4 ) ), 'no_found_rows' => true, 'ignore_sticky_posts' => true ) );
		if ( ! $posts ) { return; }
		$title = ! empty( $inst['title'] ) ? $inst['title'] : ( $cat ? get_cat_name( $cat ) : 'ताजा समाचार' );
		echo $args['before_widget'] . $args['before_title'] . esc_html( $title ) . $args['after_title']; // phpcs:ignore
		foreach ( $posts as $i => $p ) { echo 0 === $i ? nova_card( $p, 'std', array( 'chip' => false ) ) : nova_card( $p, 'row', array( 'size' => 'nova-sm', 'chip' => false ) ); } // phpcs:ignore
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $inst ) {
		nova_wfield( $this, $inst, 'title', 'शीर्षक' );
		nova_wfield( $this, $inst, 'cat', 'श्रेणी', 'category' );
		nova_wfield( $this, $inst, 'count', 'संख्या', 'number', 4 );
	}
	public function update( $n, $o ) { return array( 'title' => sanitize_text_field( $n['title'] ), 'cat' => absint( $n['cat'] ), 'count' => absint( $n['count'] ) ); }
}

/* विनिमय दर */
class Nova_Forex_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct( 'nova_forex', 'Nova: विनिमय दर', array( 'description' => 'नेपाल राष्ट्र बैंकको आजको विनिमय दर।' ) );
	}
	public function widget( $args, $inst ) {
		echo $args['before_widget'] . $args['before_title'] . esc_html( ! empty( $inst['title'] ) ? $inst['title'] : 'विनिमय दर' ) . $args['after_title']; // phpcs:ignore
		echo nova_forex_table( max( 3, (int) ( $inst['limit'] ?? 6 ) ), true ); // phpcs:ignore
		echo $args['after_widget']; // phpcs:ignore
	}
	public function form( $inst ) {
		nova_wfield( $this, $inst, 'title', 'शीर्षक', 'text', 'विनिमय दर' );
		nova_wfield( $this, $inst, 'limit', 'मुद्रा संख्या', 'number', 6 );
	}
	public function update( $n, $o ) { return array( 'title' => sanitize_text_field( $n['title'] ), 'limit' => absint( $n['limit'] ) ); }
}

/* सामाजिक सञ्जाल */
class Nova_Social_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct( 'nova_social', 'Nova: हामीलाई पछ्याउनुहोस्', array( 'description' => 'BDN Theme → सामाजिक मा राखेका लिंक।' ) );
	}
	public function widget( $args, $inst ) {
		$s = nova_socials();
		if ( ! $s ) { return; }
		echo $args['before_widget'] . $args['before_title'] . esc_html( ! empty( $inst['title'] ) ? $inst['title'] : 'हामीलाई पछ्याउनुहोस्' ) . $args['after_title'] . '<div class="nv-follow">'; // phpcs:ignore
		$names = array( 'facebook' => 'Facebook', 'x' => 'X', 'youtube' => 'YouTube', 'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'linkedin' => 'LinkedIn', 'telegram' => 'Telegram', 'whatsapp' => 'WhatsApp' );
		foreach ( $s as $n => $u ) { echo '<a class="nv-follow--' . esc_attr( $n ) . '" href="' . esc_url( $u ) . '" target="_blank" rel="noopener">' . nova_icon( $n, 18 ) . '<span>' . esc_html( $names[ $n ] ?? $n ) . '</span></a>'; } // phpcs:ignore
		echo '</div>' . $args['after_widget']; // phpcs:ignore
	}
	public function form( $inst ) { nova_wfield( $this, $inst, 'title', 'शीर्षक', 'text', 'हामीलाई पछ्याउनुहोस्' ); }
	public function update( $n, $o ) { return array( 'title' => sanitize_text_field( $n['title'] ) ); }
}

/* न्यूजलेटर */
class Nova_Newsletter_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct( 'nova_newsletter', 'Nova: न्यूजलेटर', array( 'description' => 'इमेल सदस्यता फारम।' ) );
	}
	public function widget( $args, $inst ) {
		echo $args['before_widget'] . '<div class="nv-wnl"><span class="nv-ai-orb">' . nova_icon( 'mail', 18 ) . '</span><h2>' . esc_html( ! empty( $inst['title'] ) ? $inst['title'] : 'बिहानको ब्रिफिङ' ) . '</h2><p>' . esc_html( ! empty( $inst['text'] ) ? $inst['text'] : 'हरेक बिहान मुख्य समाचार इमेलमा।' ) . '</p>' . nova_newsletter_form() . '</div>' . $args['after_widget']; // phpcs:ignore
	}
	public function form( $inst ) {
		nova_wfield( $this, $inst, 'title', 'शीर्षक', 'text', 'बिहानको ब्रिफिङ' );
		nova_wfield( $this, $inst, 'text', 'विवरण', 'text', 'हरेक बिहान मुख्य समाचार इमेलमा।' );
	}
	public function update( $n, $o ) { return array( 'title' => sanitize_text_field( $n['title'] ), 'text' => sanitize_text_field( $n['text'] ) ); }
}

/* मतदान */
class Nova_Poll_Widget extends WP_Widget {
	public function __construct() {
		parent::__construct( 'nova_poll', 'Nova: जनमत (मतदान)', array( 'description' => 'BDN Theme → डाटा मा राखेको मतदान।' ) );
	}
	public function widget( $args, $inst ) {
		if ( ! nova_opt( 'poll_on' ) ) { return; }
		$h = nova_poll_html();
		if ( ! $h ) { return; }
		echo $args['before_widget'] . '<div class="nv-dcard nv-dcard--w">' . $h . '</div>' . $args['after_widget']; // phpcs:ignore
	}
	public function form( $inst ) { echo '<p>प्रश्न र विकल्प BDN Theme → डाटा मा राख्नुहोस्।</p>'; }
}

add_action( 'widgets_init', function () {
	foreach ( array( 'Nova_Tabs_Widget', 'Nova_Cat_Widget', 'Nova_Forex_Widget', 'Nova_Social_Widget', 'Nova_Newsletter_Widget', 'Nova_Poll_Widget' ) as $w ) {
		register_widget( $w );
	}
} );
