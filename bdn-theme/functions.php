<?php
/**
 * BDN Theme — AI-सहितको प्रिमियम नेपाली समाचार थिम र न्यूजरूम टुल्स
 * सबै सेटिङ: wp-admin → BDN Theme
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

define( 'NOVA_VERSION', '3.5.1' );
define( 'NOVA_DIR', get_template_directory() );
define( 'NOVA_URI', get_template_directory_uri() );

$nova_files = array(
	'inc/options.php',
	'inc/tools/registry.php',
	'inc/ui/ui.php',
	'inc/nepali-date.php',
	'inc/helpers.php',
	'inc/setup.php',
	'inc/template-tags.php',
	'inc/home.php',
	'inc/ads.php',
	'inc/ai.php',
	'inc/features.php',
	'inc/rest.php',
	'inc/seo.php',
	'inc/widgets.php',
	'inc/tools/security.php',
	'inc/tools/admin-tools.php',
	'inc/tools/content.php',
	'inc/tools/marketing.php',
	'inc/hub/license.php',
	'inc/hub/notify.php',
	'inc/hub/payment.php',
	'inc/hub/astro.php',
	'inc/hub/media.php',
	'inc/hub/cache.php',
	'inc/hub/push.php',
	'inc/hub/site.php',
	'inc/hub/customizer.php',
	'inc/hub/hub.php',
	'inc/hub/extras.php',
	'inc/pro/security-pro.php',
	'inc/pro/security-pages.php',
	'inc/pro/reader-pro.php',
	'inc/pro/sync-pro.php',
	'inc/pro/seo-pro.php',
	'inc/pro/modules.php',
	'inc/admin/identity.php',
	'inc/admin/skin.php',
	'inc/admin/brand.php',
	'inc/demo/demos.php',
	'inc/demo/news.php',
);
foreach ( $nova_files as $nova_f ) {
	require_once NOVA_DIR . '/' . $nova_f;
}
if ( is_admin() ) {
	require_once NOVA_DIR . '/inc/admin/navigation.php';
	require_once NOVA_DIR . '/inc/admin/report.php';
	require_once NOVA_DIR . '/inc/admin/panel.php';
	require_once NOVA_DIR . '/inc/admin/dashboard.php';
	require_once NOVA_DIR . '/inc/admin/metabox.php';
	require_once NOVA_DIR . '/inc/demo/importer.php';
}
unset( $nova_files, $nova_f );
