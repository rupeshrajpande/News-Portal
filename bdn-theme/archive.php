<?php
/**
 * श्रेणी, ट्याग, लेखक र मिति पेज
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
get_header();

$nova_obj   = get_queried_object();
$nova_color = '';
$nova_extra = '';
$nova_kick  = 'आर्काइभ';
if ( is_category() ) {
	$nova_kick  = 'श्रेणी';
	$nova_color = nova_cat_color( $nova_obj );
	if ( function_exists( 'bdn_cat_image' ) && bdn_tool_on( 'catimg' ) && bdn_cat_image( $nova_obj->term_id ) ) {
		$nova_extra .= '<style>.nv-ahero{background:linear-gradient(90deg,rgba(10,15,30,.82),rgba(10,15,30,.35)),url(' . esc_url( bdn_cat_image( $nova_obj->term_id ) ) . ') center/cover!important}.nv-ahero,.nv-ahero *{color:#fff}</style>';
	}
	if ( nova_opt( 'archive_subcats' ) ) {
		$nova_kids = get_categories( array( 'parent' => $nova_obj->term_id, 'hide_empty' => true ) );
		if ( $nova_kids ) {
			$nova_extra .= '<div class="nv-subcats">';
			foreach ( $nova_kids as $nova_k ) { $nova_extra .= '<a href="' . esc_url( get_category_link( $nova_k ) ) . '">' . esc_html( $nova_k->name ) . '</a>'; }
			$nova_extra .= '</div>';
		}
	}
	$nova_extra .= '<span class="nv-ahero__n">' . esc_html( nova_digits( (int) $nova_obj->count ) ) . ' समाचार</span>';
} elseif ( is_tag() ) {
	$nova_kick = 'ट्याग';
} elseif ( is_author() ) {
	$nova_kick  = get_the_author_meta( 'nova_designation', $nova_obj->ID ) ?: 'लेखक';
	$nova_extra = (string) apply_filters( 'nova_author_hero_extra', '<div class="nv-ahero__ava">' . get_avatar( $nova_obj->ID, 72 ) . '</div>', $nova_obj );
} elseif ( is_date() ) {
	$nova_kick = 'मिति';
}

echo nova_archive_hero( wp_strip_all_tags( get_the_archive_title() ), $nova_kick, is_author() ? get_the_author_meta( 'description', $nova_obj->ID ) : get_the_archive_description(), $nova_color, $nova_extra ); // phpcs:ignore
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
