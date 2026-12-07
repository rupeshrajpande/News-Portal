<?php
/**
 * हेडर
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$nova_hl = nova_opt( 'header_layout' );
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="nv-skip" href="#main">मुख्य सामग्रीमा जानुहोस्</a>
<?php if ( is_singular( 'post' ) && nova_opt( 's_progress' ) ) : ?>
<div class="nv-progress" aria-hidden="true"><span data-progress></span></div>
<?php endif; ?>
<header class="nv-header">
	<?php nova_topbar(); ?>
	<?php if ( 'compact' !== $nova_hl ) : ?>
	<div class="nv-mast">
		<div class="nv-wrap nv-mast__in">
			<?php if ( 'center' === $nova_hl ) : ?>
				<div class="nv-mast__side">
					<span class="nv-mast__day"><?php echo esc_html( nova_bs_string( time(), true ) ?: nova_ad_string( time() ) ); ?></span>
					<?php echo nova_social_links( 'nv-social nv-social--mast', 16 ); // phpcs:ignore ?>
				</div>
				<?php echo nova_logo( is_front_page() ? 'h1' : 'div' ); // phpcs:ignore ?>
				<?php nova_actions(); ?>
			<?php else : ?>
				<?php echo nova_logo( is_front_page() ? 'h1' : 'div' ); // phpcs:ignore ?>
				<?php if ( 'classic' === $nova_hl ) : ?>
					<div class="nv-mast__ad"><?php echo nova_ad( 'header' ); // phpcs:ignore ?></div>
				<?php endif; ?>
				<?php nova_actions(); ?>
			<?php endif; ?>
		</div>
	</div>
	<?php endif; ?>
</header>
<?php nova_nav(); ?>
<?php nova_ticker(); ?>
<?php if ( is_front_page() ) { nova_trending_tags(); } ?>
<?php echo nova_ad( 'below_nav', 'nv-wrap nv-ad--below' ); // phpcs:ignore ?>
<main id="main" class="nv-main" tabindex="-1">
