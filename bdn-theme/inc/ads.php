<?php
/**
 * विज्ञापन व्यवस्थापक
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** एउटा विज्ञापन स्थानको HTML (बन्द भए खाली) */
function nova_ad( $slot, $class = '' ) {
	return (string) apply_filters( 'nova_ad_html', nova_ad_basic( $slot, $class ), $slot, $class );
}

/** सेटिङबाट राखिएको विज्ञापन */
function nova_ad_basic( $slot, $class = '' ) {
	if ( ! nova_opt( 'ad_' . $slot . '_on' ) ) { return ''; }
	$code = (string) nova_opt( 'ad_' . $slot . '_code' );
	$img  = (string) nova_opt( 'ad_' . $slot . '_img' );
	$link = (string) nova_opt( 'ad_' . $slot . '_link' );
	if ( ! $code && ! $img ) { return ''; }
	$dev = nova_opt( 'ad_' . $slot . '_device' );
	$cls = 'nv-ad nv-ad--' . sanitize_html_class( $slot ) . ( in_array( $dev, array( 'desktop', 'mobile' ), true ) ? ' nv-only-' . $dev : '' ) . ( $class ? ' ' . $class : '' );
	$h   = '<div class="' . esc_attr( $cls ) . '">';
	if ( nova_opt( 'ad_label' ) && 'mobile_sticky' !== $slot ) { $h .= '<span class="nv-ad__l">' . esc_html( nova_opt( 'ad_label' ) ) . '</span>'; }
	if ( $code ) {
		$h .= '<div class="nv-ad__code">' . $code . '</div>'; // प्रशासकले राखेको कोड
	} else {
		$img_tag = '<img src="' . esc_url( $img ) . '" alt="' . esc_attr( nova_opt( 'ad_label' ) ? nova_opt( 'ad_label' ) : 'विज्ञापन' ) . '" loading="lazy" decoding="async">';
		$h      .= $link ? '<a href="' . esc_url( $link ) . '" target="_blank" rel="noopener sponsored">' . $img_tag . '</a>' : $img_tag;
	}
	if ( 'mobile_sticky' === $slot ) { $h .= '<button type="button" class="nv-ad__x" data-ad-close aria-label="बन्द">' . nova_icon( 'close', 14 ) . '</button>'; }
	return $h . '</div>';
}

/** समाचारभित्र N अनुच्छेदपछि विज्ञापन */
add_filter( 'the_content', function ( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) { return $content; }
	$ad = nova_ad( 'article_inline' );
	if ( ! $ad ) { return $content; }
	$after = max( 1, (int) nova_opt( 'inline_ad_after' ) );
	$parts = explode( '</p>', $content );
	if ( count( $parts ) <= $after + 1 ) { return $content . $ad; }
	$out  = '';
	$last = count( $parts ) - 1;
	foreach ( $parts as $i => $p ) {
		$out .= $p . ( $i < $last ? '</p>' : '' );
		if ( $i + 1 === $after ) { $out .= $ad; }
	}
	return $out;
}, 20 );
