<?php
/**
 * समाचार पेज — ४ लेआउट: classic, hero, centered, split
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

while ( have_posts() ) :
	the_post();
	$nova_post   = get_post();
	$nova_layout = nova_single_layout( $nova_post->ID );
	$nova_side   = nova_opt( 's_sidebar' ) && 'centered' !== $nova_layout;
	$nova_cat    = nova_primary_cat( $nova_post );
	$nova_color  = $nova_cat ? nova_cat_color( $nova_cat ) : nova_opt( 'c_brand' );

	if ( 'hero' === $nova_layout ) :
		$nova_bg = has_post_thumbnail() ? get_the_post_thumbnail_url( $nova_post, 'nova-xl' ) : '';
		?>
		<section class="nv-shero<?php echo $nova_bg ? '' : ' nv-shero--plain'; ?>" style="--c:<?php echo esc_attr( $nova_color ); ?>">
			<?php if ( $nova_bg ) : ?><img class="nv-shero__bg" src="<?php echo esc_url( $nova_bg ); ?>" alt="" fetchpriority="high"><?php endif; ?>
			<div class="nv-wrap nv-shero__in"><?php echo nova_single_head( $nova_post, false ); // phpcs:ignore ?></div>
		</section>
	<?php elseif ( 'split' === $nova_layout ) : ?>
		<section class="nv-wrap nv-ssplit" style="--c:<?php echo esc_attr( $nova_color ); ?>">
			<?php echo nova_single_head( $nova_post, false ); // phpcs:ignore ?>
			<?php echo nova_single_media( $nova_post, 'nova-lg' ); // phpcs:ignore ?>
		</section>
	<?php endif; ?>

	<div class="nv-wrap nv-single nv-single--<?php echo esc_attr( $nova_layout ); ?><?php echo $nova_side ? ' has-side' : ''; ?><?php echo nova_opt( 's_share_rail' ) && 'centered' !== $nova_layout ? ' has-rail' : ''; ?>">
		<?php if ( nova_opt( 's_share_rail' ) && 'centered' !== $nova_layout ) : ?>
			<div class="nv-rail" aria-hidden="false"><div class="nv-rail__in"><?php echo nova_share( $nova_post, 'nv-share--rail' ); // phpcs:ignore ?></div></div>
		<?php endif; ?>

		<article id="post-<?php the_ID(); ?>" <?php post_class( 'nv-article' ); ?> data-post="<?php the_ID(); ?>">
			<?php
			if ( in_array( $nova_layout, array( 'classic', 'centered' ), true ) ) {
				echo nova_single_head( $nova_post, true ); // phpcs:ignore
				echo nova_single_media( $nova_post, 'centered' === $nova_layout ? 'nova-xl' : 'nova-lg' ); // phpcs:ignore
			} else {
				echo nova_article_tools( $nova_post ); // phpcs:ignore
				if ( 'hero' === $nova_layout && nova_meta( $nova_post->ID, 'video' ) ) { echo nova_single_media( $nova_post ); } // phpcs:ignore
			}
			echo nova_summary_box( $nova_post ); // phpcs:ignore
			echo '<div class="nv-tr" data-tr-box hidden></div>';
			echo nova_ad( 'article_top' ); // phpcs:ignore
			?>
			<div class="nv-content entry-content<?php echo nova_opt( 's_dropcap' ) ? ' has-dropcap' : ''; ?>" data-content>
				<?php
				the_content();
				wp_link_pages( array( 'before' => '<nav class="nv-pages">', 'after' => '</nav>' ) );
				?>
			</div>
			<?php
			if ( nova_opt( 's_tags' ) ) {
				$nova_tags = get_the_tags();
				if ( $nova_tags ) {
					echo '<div class="nv-tags">';
					foreach ( $nova_tags as $nova_t ) { echo '<a href="' . esc_url( get_tag_link( $nova_t ) ) . '">#' . esc_html( $nova_t->name ) . '</a>'; }
					echo '</div>';
				}
			}
			echo '<div class="nv-endshare"><span>यो समाचार सेयर गर्नुहोस्</span>' . nova_share( $nova_post ) . '</div>'; // phpcs:ignore
			echo nova_ad( 'article_bottom' ); // phpcs:ignore
			echo nova_reactions( $nova_post ); // phpcs:ignore
			echo nova_ask_box( $nova_post ); // phpcs:ignore
			echo nova_author_box( $nova_post ); // phpcs:ignore
			echo nova_prev_next(); // phpcs:ignore
			if ( nova_opt( 's_comments' ) && ( comments_open() || get_comments_number() ) ) {
				comments_template();
			}
			?>
		</article>

		<?php if ( $nova_side ) { nova_sidebar(); } ?>
	</div>

	<div class="nv-wrap nv-after">
		<?php
		echo nova_related( $nova_post ); // phpcs:ignore
		echo nova_more_from_cat( $nova_post ); // phpcs:ignore
		?>
	</div>
	<?php
endwhile;

get_footer();
