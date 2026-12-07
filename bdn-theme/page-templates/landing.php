<?php
/**
 * Template Name: खाली क्यानभास (शीर्षक बिना)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	echo '<div class="nv-canvas entry-content">';
	the_content();
	echo '</div>';
endwhile;
get_footer();
