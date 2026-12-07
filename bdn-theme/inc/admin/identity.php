<?php
defined('ABSPATH') || exit;

function bdn_identity( $key, $fallback = '' ) {
	$o = get_option('bdn_identity',array());
	if ('layout' === $key) { return ($o['layout'] ?? 'expanded') === 'compact' ? 'compact' : 'expanded'; }
	if ('enabled' === $key) { return !empty($o['enabled']); }
	return !empty($o['enabled']) && isset($o[$key]) && '' !== $o[$key] ? $o[$key] : $fallback;
}
function bdn_identity_name() { return bdn_identity('name','BDN न्यूज'); }
function bdn_identity_mark( $fallback='B' ) {
	$url=bdn_identity('logo');
	return $url ? '<img class="bdn-id-logo" alt="" src="'.esc_url($url).'">' : esc_html($fallback);
}
function bdn_identity_credit() {
	$text = esc_html(bdn_identity('agency',bdn_identity_name()));
	$url = bdn_identity('url');
	return $url ? '<a href="'.esc_url($url).'" target="_blank" rel="noopener noreferrer">'.$text.'</a>' : $text;
}
add_action('admin_menu', function(){
	add_submenu_page('bdn','White Label','ह्वाइट लेबल','manage_options','bdn-white-label','bdn_identity_page');
	add_submenu_page('bdn','विज्ञापन रिपोर्ट','विज्ञापन रिपोर्ट','manage_options','bdn-ad-report','bdn_campaign_report');
},20);
add_action('admin_post_bdn_identity_save', function(){
	if(!current_user_can('manage_options')){wp_die('अनुमति छैन।');}
	check_admin_referer('bdn_identity_save');
	$in=wp_unslash($_POST);
	if(isset($in['reset_identity'])){
		delete_option('bdn_identity');
	} else {
		$o=array('enabled'=>!empty($in['enabled']), 'layout'=>($in['layout']??'')==='compact'?'compact':'expanded');
		foreach(array('name','agency','footer') as $key){ $o[$key]=sanitize_text_field($in[$key]??''); }
		foreach(array('url','logo') as $key){
			$v=trim((string)($in[$key]??''));
			$o[$key]=esc_url_raw($v,array('http','https'));
			if($v && (!$o[$key] || !wp_parse_url($o[$key],PHP_URL_HOST))){wp_die('कृपया पूरा र सही URL राख्नुहोस्।');}
		}
		$o['accent']=sanitize_hex_color($in['accent']??'') ?: '#c71038';
		$o['credit']=in_array($in['credit']??'',array('custom','hide'),true)?$in['credit']:'original';
		update_option('bdn_identity',$o,false);
	}
	if(function_exists('bdn_cache_purge_all')){bdn_cache_purge_all();}
	if(function_exists('rocket_clean_domain')){rocket_clean_domain();}
	do_action('litespeed_purge_all');
	bdn_log('activity','White Label सेटिङ परिवर्तन');
	wp_safe_redirect(admin_url('admin.php?page=bdn-white-label&saved=1'));exit;
});
function bdn_identity_page(){
	if(!current_user_can('manage_options')){return;}
	$o=wp_parse_args(get_option('bdn_identity',array()),array('enabled'=>false,'name'=>'','agency'=>'','logo'=>'','url'=>'','footer'=>'','accent'=>'#c71038','credit'=>'original','layout'=>'expanded'));
	bdn_page_open('ह्वाइट लेबल / White Label','आफ्नो संस्था, लोगो, रङ र साइडबार मिलाउनुहोस्।','🏷️');
	?>
	<form class="id-settings" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
	<?php wp_nonce_field('bdn_identity_save'); ?><input type="hidden" name="action" value="bdn_identity_save">
	<?php if(isset($_GET['saved'])){echo '<p role="status" class="id-ok">✓ सेटिङ सुरक्षित भयो।</p>';} ?>
	<div class="id-layout"><section><h2>ब्रान्ड र मेनु</h2>
	<label class="id-check"><input name="enabled" type="checkbox" value="1" <?php checked(!empty($o['enabled'])); ?>> आफ्नै ब्रान्ड प्रयोग गर्ने</label>
	<label>साइडबार शैली<select name="layout"><option value="expanded" <?php selected($o['layout'],'expanded'); ?>>विस्तृत मेनु / सबै सर्टकट</option><option value="compact" <?php selected($o['layout'],'compact'); ?>>समूहमा मिलाइएको पुरानो मेनु</option></select></label>
	<?php foreach(array('name'=>array('ड्यासबोर्डको नाम','BDN न्यूज'),'agency'=>array('संस्था / डिजाइन कम्पनी','Best Design Nepal'),'url'=>array('संस्थाको वेबसाइट','https://bestdesignnepal.com'),'logo'=>array('लोगोको URL','https://example.com/logo.png'),'footer'=>array('लगइन र एडमिन फुटर','सम्पादकीय कक्ष')) as $key=>$info): ?>
	<label><?php echo esc_html($info[0]); ?><input type="<?php echo in_array($key,array('url','logo'),true)?'url':'text'; ?>" name="<?php echo esc_attr($key); ?>" placeholder="<?php echo esc_attr($info[1]); ?>" value="<?php echo esc_attr($o[$key]); ?>" maxlength="<?php echo in_array($key,array('logo','url'),true)?2048:100; ?>"></label>
	<?php if('logo'===$key): ?><button type="button" class="button" id="id-media">मिडियाबाट लोगो छान्नुहोस्</button><?php endif; endforeach; ?>
	<label>मुख्य रङ <input type="color" name="accent" value="<?php echo esc_attr($o['accent']); ?>"></label>
	<label>वेबसाइटको डिजाइन क्रेडिट<select name="credit"><?php foreach(array('original'=>'थिमको पुरानो सेटिङ','custom'=>'आफ्नो संस्थाको नाम र लिंक','hide'=>'क्रेडिट लुकाउने') as $v=>$label){echo '<option value="'.$v.'" '.selected($o['credit'],$v,false).'>'.esc_html($label).'</option>';} ?></select></label>
	</section><aside><h2>ब्रान्डको पूर्वावलोकन</h2><div class="id-sample"><img alt="" hidden><strong></strong><span></span></div>
	<p>साइडबार शैली छुट्टै लागू हुन्छ। ब्रान्ड सक्रिय गर्दा मुख्य मेनु, माथिल्लो बार, डिजाइन प्यानल, सेटअप, लगइन र एडमिन फुटर बदलिन्छन्।</p>
	<p>सार्वजनिक साइटको नाम, समाचार, डेमोका नाम, लाइसेन्स र अपडेटको पहिचान उस्तै रहन्छ।</p>
	<a class="button" target="_blank" rel="noopener" href="<?php echo esc_url(wp_login_url()); ?>">लगइन पेज हेर्नुहोस् ↗</a>
	</aside></div>
	<div class="id-bottom"><button class="button button-primary" type="submit">सेटिङ सुरक्षित गर्नुहोस्</button><button class="button" type="submit" formnovalidate name="reset_identity" value="1">मूल ब्रान्ड फर्काउनुहोस्</button></div></form>
	<?php bdn_page_close();
}
add_filter('admin_footer_text',function($s){
	return bdn_identity('enabled') ? esc_html(bdn_identity('footer',bdn_identity_name())).' · '.bdn_identity_credit() : $s;
},100);
add_filter('update_footer',function($s){return bdn_identity('enabled') ? esc_html(bdn_identity_name().' · v'.NOVA_VERSION) : $s;},100);
add_filter('admin_title',function($s){
	if(!bdn_identity('enabled')){return $s;}
	return str_replace(array('BDN न्यूज','BDN Theme',' — BDN',' &#8212; WordPress'),array(esc_html(bdn_identity_name()),esc_html(bdn_identity_name()),' — '.esc_html(bdn_identity_name()),' &#8212; '.esc_html(bdn_identity_name())),$s);
},100);
add_action('admin_bar_menu',function($bar){
	if(!bdn_identity('enabled')||!current_user_can('edit_posts')){return;}
	$bar->remove_node('wp-logo');
	$bar->add_node(array('id'=>'bdn-logo','title'=>'<span class="bdn-ab-logo">'.bdn_identity_mark('◆').'</span> '.esc_html(bdn_identity_name()),'href'=>admin_url('admin.php?page=bdn'),'meta'=>array('title'=>bdn_identity_name())));
},1001);
add_filter('login_headertext',function($s){return bdn_identity('enabled')?esc_html(bdn_identity_name()):$s;},100);
add_filter('login_headerurl',function($s){return bdn_identity('enabled')?bdn_identity('url',home_url('/')):$s;},100);
add_action('login_head',function(){
	if(!bdn_identity('enabled')){return;}
	$c=sanitize_hex_color(bdn_identity('accent'))?:'#c71038';
	$url=bdn_identity('logo');
	echo '<style>body.login .button-primary{background:'.$c.'!important;border:0!important;box-shadow:none!important}body.login .bdn-login-foot{text-align:center;color:#8494ab}';
	if($url){echo 'body.login h1 a{background-image:url("'.esc_url($url).'")!important;width:220px!important;height:86px!important;background-size:contain!important;background-position:center!important;text-indent:-9999px!important;display:block!important}';}
	echo '</style>';
},90);
