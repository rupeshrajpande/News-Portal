<?php
/**
 * खोज पेज — AI जवाफसहित
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
global $wp_query;
$nova_q     = get_search_query();
$nova_extra = '<form class="nv-bigsearch" role="search" action="' . esc_url( home_url( '/' ) ) . '">' . nova_icon( 'search', 22 ) . '<input type="search" name="s" value="' . esc_attr( $nova_q ) . '" placeholder="समाचार खोज्नुहोस्…" aria-label="खोज"><button type="submit" class="nv-btn">खोज्नुहोस्</button></form>';
$nova_extra .= '<span class="nv-ahero__n">' . esc_html( nova_digits( (int) $wp_query->found_posts ) ) . ' नतिजा</span>';
echo nova_archive_hero( $nova_q ? '"' . $nova_q . '"' : 'खोज', 'खोज नतिजा', '', '', $nova_extra ); // phpcs:ignore
$nova_side = nova_opt( 'archive_sidebar' );
?>
<div class="nv-wrap nv-archive<?php echo $nova_side ? ' has-side' : ''; ?>">
	<div class="nv-archive__main">
		<?php if ( $nova_q && nova_opt( 'ai_search' ) && nova_ai_ready() && have_posts() && ! is_paged() ) : ?>
			<section class="nv-aians" data-ai-search="<?php echo esc_attr( $nova_q ); ?>">
				<div class="nv-aians__h"><span class="nv-ai-badge"><?php echo nova_icon( 'spark', 14 ); // phpcs:ignore ?>AI जवाफ</span><span>खोजिएका समाचारका आधारमा</span></div>
				<div class="nv-aians__b" data-ai-search-out><span class="nv-shimmer"></span><span class="nv-shimmer"></span><span class="nv-shimmer nv-shimmer--s"></span></div>
			</section>
		<?php endif; ?>
		<?php nova_archive_items( 'list' ); ?>
		<?php nova_pagination(); ?>
	</div>
	<?php if ( $nova_side ) { nova_sidebar(); } ?>
</div>
<?php
get_footer();
