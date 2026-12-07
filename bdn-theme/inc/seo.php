<?php
/**
 * SEO: मेटा विवरण, Open Graph, Twitter Card, Schema (NewsArticle, BreadcrumbList, WebSite) र Google News sitemap
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function nova_seo_plugin_active() {
	return defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' );
}

function nova_meta_desc() {
	if ( is_singular() ) {
		$id = get_queried_object_id();
		$d  = nova_meta( $id, 'seo_desc' );
		if ( ! $d ) { $d = nova_excerpt( $id, 30 ); }
		return $d;
	}
	if ( is_category() || is_tag() ) {
		$d = term_description();
		return $d ? wp_strip_all_tags( $d ) : single_term_title( '', false ) . ' — ' . get_bloginfo( 'name' ) . 'का ताजा समाचार।';
	}
	return get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : nova_opt( 'footer_about' );
}

add_action( 'wp_head', function () {
	if ( ! nova_opt( 'seo_meta' ) || nova_seo_plugin_active() ) { return; }
	$desc  = trim( wp_strip_all_tags( (string) nova_meta_desc() ) );
	$title = wp_get_document_title();
	$url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
	$img   = '';
	if ( is_singular() && has_post_thumbnail() ) { $img = get_the_post_thumbnail_url( null, 'nova-xl' ); }
	$img = (string) apply_filters( 'nova_og_image', $img );
	if ( ! $img && nova_opt( 'logo' ) ) { $img = nova_opt( 'logo' ); }
	if ( $desc ) { echo '<meta name="description" content="' . esc_attr( mb_substr( $desc, 0, 300 ) ) . '">' . "\n"; }
	echo '<meta property="og:site_name" content="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . "\n";
	echo '<meta property="og:locale" content="ne_NP">' . "\n";
	echo '<meta property="og:type" content="' . ( is_singular( 'post' ) ? 'article' : 'website' ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( is_singular() ? get_the_title() : $title ) . '">' . "\n";
	if ( $desc ) { echo '<meta property="og:description" content="' . esc_attr( mb_substr( $desc, 0, 300 ) ) . '">' . "\n"; }
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	if ( $img ) {
		echo '<meta property="og:image" content="' . esc_url( $img ) . '">' . "\n";
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	}
	if ( is_singular( 'post' ) ) {
		echo '<meta property="article:published_time" content="' . esc_attr( get_post_time( 'c', true ) ) . '">' . "\n";
		echo '<meta property="article:modified_time" content="' . esc_attr( get_post_modified_time( 'c', true ) ) . '">' . "\n";
		$c = nova_primary_cat();
		if ( $c ) { echo '<meta property="article:section" content="' . esc_attr( $c->name ) . '">' . "\n"; }
	}

	/* Schema */
	$graph = array();
	$org   = array( '@type' => 'NewsMediaOrganization', '@id' => home_url( '/#org' ), 'name' => get_bloginfo( 'name' ), 'url' => home_url( '/' ) );
	if ( nova_opt( 'logo' ) ) { $org['logo'] = array( '@type' => 'ImageObject', 'url' => nova_opt( 'logo' ) ); }
	$same = array_values( nova_socials() );
	if ( $same ) { $org['sameAs'] = $same; }
	$graph[] = $org;
	if ( is_front_page() ) {
		$graph[] = array( '@type' => 'WebSite', '@id' => home_url( '/#site' ), 'url' => home_url( '/' ), 'name' => get_bloginfo( 'name' ), 'inLanguage' => 'ne-NP', 'publisher' => array( '@id' => home_url( '/#org' ) ),
			'potentialAction' => array( '@type' => 'SearchAction', 'target' => home_url( '/?s={search_term_string}' ), 'query-input' => 'required name=search_term_string' ) );
	}
	if ( is_singular( 'post' ) ) {
		$p       = get_post();
		$art     = array(
			'@type' => 'NewsArticle', 'headline' => mb_substr( get_the_title( $p ), 0, 110 ), 'description' => $desc,
			'datePublished' => get_post_time( 'c', true, $p ), 'dateModified' => get_post_modified_time( 'c', true, $p ),
			'mainEntityOfPage' => get_permalink( $p ), 'inLanguage' => 'ne-NP', 'publisher' => array( '@id' => home_url( '/#org' ) ),
			'author' => array( '@type' => 'Person', 'name' => nova_byline( $p ) ),
		);
		if ( $img ) { $art['image'] = array( $img ); }
		$c = nova_primary_cat( $p );
		if ( $c ) { $art['articleSection'] = $c->name; }
		$graph[] = $art;
		$crumbs  = array( array( '@type' => 'ListItem', 'position' => 1, 'name' => 'गृहपृष्ठ', 'item' => home_url( '/' ) ) );
		if ( $c ) { $crumbs[] = array( '@type' => 'ListItem', 'position' => 2, 'name' => $c->name, 'item' => get_category_link( $c ) ); }
		$crumbs[] = array( '@type' => 'ListItem', 'position' => count( $crumbs ) + 1, 'name' => get_the_title( $p ) );
		$graph[]  = array( '@type' => 'BreadcrumbList', 'itemListElement' => $crumbs );
	}
	$graph = (array) apply_filters( 'nova_schema_graph', $graph, $desc, $img );
	echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => array_values( $graph ) ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}, 5 );

/* ---------- Google News sitemap ---------- */

add_action( 'init', function () {
	add_rewrite_rule( '^news-sitemap\.xml$', 'index.php?nova_news_sitemap=1', 'top' );
} );
add_filter( 'query_vars', function ( $v ) { $v[] = 'nova_news_sitemap'; return $v; } );

add_action( 'template_redirect', function () {
	if ( ! get_query_var( 'nova_news_sitemap' ) ) { return; }
	if ( ! nova_opt( 'news_sitemap' ) ) { status_header( 404 ); exit; }
	$posts = get_posts( array( 'posts_per_page' => 1000, 'no_found_rows' => true, 'date_query' => array( array( 'after' => '2 days ago' ) ) ) );
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex' );
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";
	foreach ( $posts as $p ) {
		echo '<url><loc>' . esc_url( get_permalink( $p ) ) . '</loc><news:news><news:publication><news:name>' . esc_html( nova_opt( 'gnews_name' ) ? nova_opt( 'gnews_name' ) : get_bloginfo( 'name' ) ) . '</news:name><news:language>' . esc_html( nova_opt( 'gnews_lang' ) ? nova_opt( 'gnews_lang' ) : 'ne' ) . '</news:language></news:publication><news:publication_date>' . esc_html( get_post_time( 'c', true, $p ) ) . '</news:publication_date><news:title>' . esc_html( get_the_title( $p ) ) . '</news:title></news:news></url>' . "\n";
	}
	echo '</urlset>';
	exit;
}, 1 );

add_filter( 'robots_txt', function ( $out, $public ) {
	if ( $public && nova_opt( 'news_sitemap' ) ) { $out .= "\nSitemap: " . home_url( '/news-sitemap.xml' ) . "\n"; }
	return $out;
}, 10, 2 );
