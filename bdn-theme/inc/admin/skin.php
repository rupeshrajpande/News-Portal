<?php
/**
 * एडमिन स्किन: साइडबार, अभिवादन, Site tools, क्यास सफा, समाचार सूचीका कोलम
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/* डार्क मोड झिलमिल रोक्न */
add_action( 'in_admin_header', function () {
	echo "<script>try{if(localStorage.getItem('bdn-admin-dark')==='1')document.body.classList.add('bdn-dark')}catch(e){}</script>";
} );

add_filter( 'admin_body_class', function ( $c ) {
	return bdn_tool_on( 'skin' ) ? $c . ' bdn-skin' : $c;
} );

/* एडमिन बार */
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! is_user_logged_in() ) { return; }
	$acc = $bar->get_node( 'my-account' );
	if ( $acc && bdn_tool_on( 'skin' ) ) {
		$u = wp_get_current_user();
		$bar->add_node( array( 'id' => 'my-account', 'title' => str_replace( $acc->title, 'नमस्ते, <span class="display-name">' . esc_html( $u->display_name ) . '</span>' . get_avatar( $u->ID, 26 ), $acc->title ) ) );
	}
	if ( ! current_user_can( 'edit_posts' ) ) { return; }
	$bar->add_node( array( 'id' => 'bdn-tools', 'title' => '<span class="ab-icon dashicons dashicons-admin-tools"></span><span class="ab-label">Site tools</span>', 'href' => admin_url( 'admin.php?page=bdn' ) ) );
	$items = array( 'bdn-d' => array( 'न्यूजरूम ड्यासबोर्ड', 'admin.php?page=bdn', 'edit_posts' ), 'bdn-s' => array( 'सेटिङ', 'admin.php?page=nova', 'manage_options' ), 'bdn-t' => array( 'सबै टुल्स', 'admin.php?page=bdn-tools', 'manage_options' ), 'bdn-c' => array( 'Control Center', 'admin.php?page=bdn-control', 'manage_options' ), 'bdn-i' => array( 'डेमो इम्पोर्ट', 'admin.php?page=nova-demo', 'manage_options' ) );
	foreach ( $items as $id => $it ) {
		if ( current_user_can( $it[2] ) ) { $bar->add_node( array( 'parent' => 'bdn-tools', 'id' => $id, 'title' => $it[0], 'href' => admin_url( $it[1] ) ) ); }
	}
	if ( current_user_can( 'manage_options' ) ) {
		$bar->add_node( array( 'parent' => 'bdn-tools', 'id' => 'bdn-purge', 'title' => '🧹 सबै क्यास सफा गर्नुहोस्', 'href' => wp_nonce_url( admin_url( 'admin-post.php?action=bdn_purge' ), 'bdn_purge' ) ) );
	}
	if ( is_admin() ) {
		$bar->add_node( array( 'id' => 'bdn-dark', 'parent' => 'top-secondary', 'title' => '<span class="bdn-ab-sun">☀</span>', 'href' => '#', 'meta' => array( 'title' => 'लाइट / डार्क' ) ) );
	}
}, 999 );

add_action( 'admin_footer', function () {
	?>
<script>
(function(){
	var t=document.querySelector('#wp-admin-bar-bdn-dark > a');
	if(t){t.addEventListener('click',function(e){e.preventDefault();var v=!document.body.classList.contains('bdn-dark');document.body.classList.toggle('bdn-dark',v);try{localStorage.setItem('bdn-admin-dark',v?'1':'0')}catch(x){}});}
	if(!document.body.classList.contains('bdn-skin'))return;
	var m=document.getElementById('adminmenu');if(!m)return;
	var lab=function(txt,before){if(!before)return;var li=document.createElement('li');li.className='bdn-menu-label';li.textContent=txt;before.parentNode.insertBefore(li,before);};
	<?php if ( nova_opt( 'skin_label' ) ) : ?>
	var card=document.createElement('li');card.className='bdn-site';
	card.innerHTML=<?php echo wp_json_encode( '<a href="' . esc_url( home_url( '/' ) ) . '" target="_blank">' . ( bdn_identity('logo',get_site_icon_url( 64 )) ? '<img src="' . esc_url( bdn_identity('logo',get_site_icon_url( 64 )) ) . '" alt="">' : '<span class="bdn-site__i">' . esc_html( mb_substr( get_bloginfo( 'name' ), 0, 1 ) ) . '</span>' ) . '<span><b>' . esc_html( bdn_identity('name',get_bloginfo( 'name' )) ) . '</b><small>साइट हेर्नुहोस् ↗</small></span></a>' ); ?>;
	m.insertBefore(card,m.firstChild);
	lab('सामग्री',document.getElementById('menu-dashboard'));
	lab('साइट व्यवस्थापन',document.getElementById('menu-appearance'));
	var s=document.getElementById('menu-settings');
	if(s){var n=s.nextElementSibling;while(n&&(n.classList.contains('wp-menu-separator')||n.id==='collapse-menu'))n=n.nextElementSibling;if(n&&n.id!=='collapse-menu')lab('थप सुविधा',n);}
	<?php endif; ?>
})();
</script>
	<?php
} );

/* क्यास सफा */
add_action( 'admin_post_bdn_purge', function () {
	check_admin_referer( 'bdn_purge' );
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( 'अनुमति छैन।' ); }
	bdn_purge_all();
	bdn_log( 'activity', 'सबै क्यास सफा गरियो' );
	$back = wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=bdn' );
	wp_safe_redirect( add_query_arg( 'bdn_purged', 1, $back ) );
	exit;
} );

add_action( 'admin_notices', function () {
	if ( isset( $_GET['bdn_purged'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-success is-dismissible"><p>✅ सबै क्यास सफा भयो (Purged all caches successfully)।</p></div>';
	}
} );

add_filter( 'admin_footer_text', function ( $t ) {
	return bdn_tool_on( 'skin' ) ? 'BDN Theme · Best Design Nepal · <a href="https://bestdesignnepal.com" target="_blank">bestdesignnepal.com</a>' : $t;
} );

/* समाचार सूचीमा: पढाइ कोलम, ब्रेकिङ र पोस्टर लिंक */
add_filter( 'manage_post_posts_columns', function ( $c ) {
	$c['bdn_views'] = 'पढाइ';
	return $c;
} );
add_action( 'manage_post_posts_custom_column', function ( $col, $id ) {
	if ( 'bdn_views' === $col ) {
		echo esc_html( nova_digits( number_format( nova_views( $id ) ) ) );
		if ( nova_meta( $id, 'breaking' ) ) { echo ' <span class="bdn-badge bdn-badge--red">ब्रेकिङ</span>'; }
		if ( nova_meta( $id, 'live' ) ) { echo ' <span class="bdn-badge">LIVE</span>'; }
	}
}, 10, 2 );
add_filter( 'manage_edit-post_sortable_columns', function ( $c ) { $c['bdn_views'] = 'bdn_views'; return $c; } );
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'bdn_views' === $q->get( 'orderby' ) ) {
		$q->set( 'meta_key', 'nova_views' );
		$q->set( 'orderby', 'meta_value_num' );
	}
} );
add_filter( 'post_row_actions', function ( $a, $p ) {
	if ( 'post' !== $p->post_type || ! current_user_can( 'edit_post', $p->ID ) ) { return $a; }
	$on = nova_meta( $p->ID, 'breaking' );
	$a['bdn_brk'] = '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=bdn_toggle_breaking&id=' . $p->ID ), 'bdn_brk_' . $p->ID ) ) . '">' . ( $on ? 'ब्रेकिङ हटाउने' : '🔥 ब्रेकिङ' ) . '</a>';
	if ( bdn_tool_on( 'poster' ) && 'publish' === $p->post_status ) {
		$a['bdn_poster'] = '<a href="' . esc_url( admin_url( 'admin.php?page=bdn-poster&post=' . $p->ID ) ) . '">🖼️ पोस्टर</a>';
	}
	return $a;
}, 10, 2 );
add_action( 'admin_post_bdn_toggle_breaking', function () {
	$id    = (int) ( $_GET['id'] ?? ( $_GET['post'] ?? 0 ) ); // phpcs:ignore
	$nonce = sanitize_key( wp_unslash( $_GET['_wpnonce'] ?? '' ) ); // phpcs:ignore
	if ( ! wp_verify_nonce( $nonce, 'bdn_brk_' . $id ) && ! wp_verify_nonce( $nonce, 'bdn_brk_any' ) ) { wp_die( 'लिंकको म्याद सकियो। फेरि प्रयास गर्नुहोस्।' ); }
	if ( ! current_user_can( 'edit_post', $id ) ) { wp_die( 'अनुमति छैन।' ); }
	if ( nova_meta( $id, 'breaking' ) ) { delete_post_meta( $id, 'nova_breaking' ); } else { update_post_meta( $id, 'nova_breaking', '1' ); bdn_log( 'activity', 'ब्रेकिङ बनाइयो: ' . get_the_title( $id ) ); do_action( 'bdn_made_breaking', $id ); }
	delete_transient( 'nova_ticker' );
	delete_transient( 'bdn_dash_data' );
	$back = sanitize_key( wp_unslash( $_GET['back'] ?? '' ) ); // phpcs:ignore
	if ( 'bdn-breaking' === $back ) {
		wp_safe_redirect( admin_url( 'admin.php?page=bdn-breaking&bdn_msg=' . rawurlencode( nova_meta( $id, 'breaking' ) ? 'ब्रेकिङ बनाइयो।' : 'ब्रेकिङबाट हटाइयो।' ) ) );
		exit;
	}
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php' ) );
	exit;
} );
