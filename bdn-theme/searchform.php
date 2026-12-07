<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
?>
<form role="search" method="get" class="nv-sform" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="nv-s-<?php echo esc_attr( wp_unique_id() ); ?>">खोज</label>
	<input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="समाचार खोज्नुहोस्…">
	<button type="submit" aria-label="खोज्नुहोस्"><?php echo nova_icon( 'search', 18 ); // phpcs:ignore ?></button>
</form>
