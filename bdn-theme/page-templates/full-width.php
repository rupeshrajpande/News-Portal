<?php
/**
 * Template Name: पूरा चौडाइ
 * Template Post Type: page, post
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'nv-page nv-page--wide' ); ?>>
		<header class="nv-phead">
			<div class="nv-wrap nv-phead__in">
				<?php echo nova_breadcrumb(); // phpcs:ignore ?>
				<h1 class="nv-phead__t"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?><p class="nv-phead__d"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
			</div>
		</header>
		<div class="nv-wrap"><div class="nv-content nv-content--wide entry-content"><?php the_content(); ?></div></div>
	</article>
	<?php
endwhile;
get_footer();
