<?php
/**
 * मुख्य टेम्प्लेट (ताजा समाचार पेज र अन्य)
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();
$nova_title = is_home() && get_option( 'page_for_posts' ) ? get_the_title( get_option( 'page_for_posts' ) ) : 'ताजा समाचार';
echo nova_archive_hero( $nova_title, 'सबै समाचार' ); // phpcs:ignore
$nova_side = nova_opt( 'archive_sidebar' );
?>
<div class="nv-wrap nv-archive<?php echo $nova_side ? ' has-side' : ''; ?>">
	<div class="nv-archive__main">
		<?php nova_archive_items(); ?>
		<?php nova_pagination(); ?>
	</div>
	<?php if ( $nova_side ) { nova_sidebar(); } ?>
</div>
<?php
get_footer();
