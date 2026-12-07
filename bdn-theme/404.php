<?php
/**
 * पेज भेटिएन
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
?>
<section class="nv-404 nv-wrap">
	<div class="nv-404__n" aria-hidden="true">४०४</div>
	<h1>माफ गर्नुहोस्, यो पेज भेटिएन</h1>
	<p>लिंक पुरानो भएको वा हटाइएको हुन सक्छ। तल खोज्नुहोस् वा ताजा समाचार पढ्नुहोस्।</p>
	<?php get_search_form(); ?>
	<a class="nv-btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo nova_icon( 'home', 17 ); // phpcs:ignore ?>गृहपृष्ठ</a>
</section>
<div class="nv-wrap nv-after">
	<?php
	echo nova_sec_head( 'ताजा समाचार' ); // phpcs:ignore
	echo '<div class="nv-grid nv-grid--4">';
	foreach ( nova_posts( array( 'count' => 8, 'dupes' => false ) ) as $nova_p ) { echo nova_card( $nova_p ); } // phpcs:ignore
	echo '</div>';
	?>
</div>
<?php
get_footer();
