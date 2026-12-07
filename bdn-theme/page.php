<?php
/**
 * साधारण पेज
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
while ( have_posts() ) :
	the_post();
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'nv-page' ); ?>>
		<header class="nv-phead">
			<div class="nv-wrap nv-phead__in">
				<?php echo nova_breadcrumb(); // phpcs:ignore ?>
				<h1 class="nv-phead__t"><?php the_title(); ?></h1>
				<?php if ( has_excerpt() ) : ?><p class="nv-phead__d"><?php echo esc_html( get_the_excerpt() ); ?></p><?php endif; ?>
			</div>
		</header>
		<div class="nv-wrap nv-page__body">
			<?php if ( has_post_thumbnail() ) : ?><figure class="nv-page__img"><?php the_post_thumbnail( 'nova-xl' ); ?></figure><?php endif; ?>
			<div class="nv-content entry-content"><?php the_content(); wp_link_pages(); ?></div>
			<?php if ( comments_open() || get_comments_number() ) { comments_template(); } ?>
		</div>
	</article>
	<?php
endwhile;
get_footer();
