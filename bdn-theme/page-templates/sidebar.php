<?php
/**
 * Template Name: साइडबारसहित
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<header class="nv-phead">
		<div class="nv-wrap nv-phead__in">
			<?php echo nova_breadcrumb(); // phpcs:ignore ?>
			<h1 class="nv-phead__t"><?php the_title(); ?></h1>
		</div>
	</header>
	<div class="nv-wrap nv-archive has-side">
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'nv-archive__main' ); ?>>
			<div class="nv-content entry-content"><?php the_content(); ?></div>
		</article>
		<?php nova_sidebar(); ?>
	</div>
	<?php
endwhile;
get_footer();
