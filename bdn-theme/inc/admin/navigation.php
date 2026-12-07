<?php
defined('ABSPATH') || exit;

/** A disabled module always opens its own row, never an unregistered admin page. */
function bdn_desk_path($key,$custom=''){
	if('!'===substr($key,0,1)){ return substr($key,1); }
	if(!bdn_tool_on($key)){ return 'admin.php?page=bdn-tools#module-'.$key; }
	if($custom){return $custom;}
	if('skin'===$key){return 'admin.php?page=bdn-wp';}
	if('cache'===$key){return 'admin.php?page=bdn-hub-speed';}
	$p=bdn_tools()[$key][4]??'';
	return false!==strpos($p,'.php')?$p:'admin.php?page='.$p;
}
function bdn_desk_entry($key,$title,$icon,$path=''){
	$state='';
	if('!'!==substr($key,0,1) && !bdn_tool_on($key)){
		$state=bdn_tool_licensed($key)?'बन्द':strtok(bdn_license_min_plan_label($key),' ');
	}
	return array('title'=>$title,'url'=>admin_url(bdn_desk_path($key,$path)),'icon'=>$icon,'state'=>$state);
}
function bdn_desk_sections(){
	return array(
		'डिजाइन / Design'=>array(
			array('!admin.php?page=nova-demo','डेमो इम्पोर्ट','images-alt2','Demo import'),
			array('!admin.php?page=nova#design','रङ','art','Colors'),
			array('!admin.php?page=nova#typeface','फन्ट','editor-textcolor','Typography'),
			array('!admin.php?page=nova#style','डिजाइन शैली','layout','Style')),
		'पेजहरू / Pages'=>array(
			array('!admin.php?page=nova#home','गृहपृष्ठ','admin-home','Homepage'),
			array('!admin.php?page=nova#header','हेडर','align-wide','Header'),
			array('!admin.php?page=nova#single','समाचार पेज','media-document','Article'),
			array('!admin.php?page=nova#archive','श्रेणी पेज','screenoptions','Archive'),
			array('!admin.php?page=nova#mobile','मोबाइलको रूप','smartphone','Phone'),
			array('!admin.php?page=nova#footer','फुटर','align-full','Footer')),
		'साइट / Site'=>array(
			array('!admin.php?page=nova#general','सामान्य','admin-generic','General'),
			array('!admin.php?page=nova#social','सामाजिक','share','Social'),
			array('push','पुस सूचना','bell','Push'),
			array('broadcast','रेडियो','microphone','Radio','edit.php?post_type=bdn_broadcast&bdn_radio=1'),
			array('translate','भाषा','translation','Language'),
			array('!admin.php?page=nova#ads','विज्ञापन स्थान','megaphone','Ad slots'),
			array('!admin.php?page=nova#data','डाटा','chart-bar','Data')),
		'उन्नत / Advanced'=>array(
			array('!admin.php?page=bdn-tools','फिचरहरू','admin-plugins','Modules'),
			array('!admin.php?page=bdn-hub-speed','गति','performance','Speed'),
			array('seccheck','सुरक्षा','shield','Security'),
			array('!admin.php?page=bdn-white-label','ह्वाइट लेबल','tag','White Label'),
			array('!admin.php?page=nova#advanced','कोड','editor-code','Custom code'),
			array('!admin.php?page=nova#backup','ब्याकअप','backup','Tools'),
			array('!admin.php?page=bdn-hub-connection','प्रिमियम','star-filled','Premium'),
			array('!admin.php?page=nova#ai','AI सहायक','lightbulb','AI writer')),
		'अन्य ठाउँ / Elsewhere'=>array(
			array('design_lib','डिजाइन लाइब्रेरी','images-alt','Library'),
			array('breaking','ब्रेकिङ न्युज','megaphone','Breaking'),
			array('ads','विज्ञापन','money-alt','Ad Manager'),
			array('!admin.php?page=bdn-ad-report','विज्ञापन रिपोर्ट','chart-line','Ad Report'),
			array('!nav-menus.php','मेनु','menu','Menus'),
			array('setup','सेटअप','admin-tools','Setup Wizard'),
			array('!customize.php','Live Customizer','admin-customizer',''),
			array('!admin.php?page=bdn-directory','सबै टुल्स','grid-view','Tools'))
	);
}
function bdn_studio_nav(){
	echo '<a href="'.esc_url(admin_url('admin.php?page=bdn')).'"><span class="dashicons dashicons-dashboard"></span>ड्यासबोर्ड</a>';
	foreach(bdn_desk_sections() as $head=>$rows){
		echo '<b>'.esc_html($head).'</b>';
		foreach($rows as $row){
			$e=bdn_desk_entry($row[0],$row[1],$row[2],$row[4]??'');
			echo '<a class="'.('!admin.php?page=nova-demo'===$row[0]?'selected':'').'" href="'.esc_url($e['url']).'"><span class="dashicons dashicons-'.esc_attr($row[2]).'"></span><span>'.esc_html($row[1]).' <small>'.esc_html($e['state']?:$row[3]).'</small></span></a>';
		}
	}
}
function bdn_desk_map(){
	$sub=array(
		array('feature_img','Feature Image Setting'),array('design_lib','डिजाइन लाइब्रेरी'),array('slug','Nepali Slug'),array('reactions','Reaction'),array('comments','Comment Manager'),array('simple_comment','Simple Comment'),array('title_color','Title Color'),array('payment','Payment Notice'),array('login','Login Lockouts','admin.php?page=bdn-lockouts'),array('login','Login Security'),array('social','स्वतः शेयर'),array('daily','दैनिक पोस्ट'),array('watermark','शेयर वाटरमार्क'),array('control','Control Center'),array('seclog','सुरक्षा लग'),array('seccheck','सुरक्षा जाँच'),array('activity','गतिविधि लग'),array('!admin.php?page=bdn-white-label','White Label'),array('!admin.php?page=bdn-directory','सबै टुल्स'),array('!admin.php?page=bdn-tools','फिचरहरू / Modules'),array('!admin.php?page=bdn-hub',bdn_identity('agency','Best Design Nepal'))
	);
	$links=array();
	foreach($sub as $r){$links[]=bdn_desk_entry($r[0],$r[1],'',$r[2]??'');}
	$main=array(
		array('roles','Role Access','shield'),array('!admin.php?page=nova','डिजाइन / Design','art'),'toplevel_page_bdn',
		array('broadcast','ब्रोडकास्ट','video-alt3'),'menu-posts',
		array('team','Team Members','groups'),array('broadcast','रेडियो','microphone','edit.php?post_type=bdn_broadcast&bdn_radio=1'),'menu-media','menu-pages',
		array('stories','Stories & Reels','format-video'),array('live','Live Updates','rss'),array('breaking','Breaking News','megaphone'),
		array('epaper','ई-पेपर / Flip Books','book'),array('patro','Nepali Calendar','calendar-alt'),array('videos','News Video','video-alt2'),
		array('social','Auto Social','share'),array('poster','पोस्टर स्टुडियो','format-image'),array('ads','Advertisements','megaphone'),
		array('!admin.php?page=bdn-ad-report','विज्ञापन रिपोर्ट','chart-bar'),array('polls','Polls / मतदान','chart-line'),
		array('horoscope','Nepali Horoscopes','star-filled'),array('horoscope','राशिफल · साप्ताहिक','calendar','admin.php?page=nova-rashifal&period=week'),array('horoscope','राशिफल · मासिक','calendar-alt','admin.php?page=nova-rashifal&period=month'),
		array('sync','Auto Post Sync','update'),array('studio','Design Studio','admin-customizer'),array('reader','News Reader','controls-volumeon'),array('seo','News SEO','chart-area'),
		'menu-comments','menu-appearance','menu-plugins','menu-users',array('!admin.php?page=bdn-hub-connection','खाता / License','admin-network'),'menu-tools','menu-settings',array('pwa','Ultra PWA','smartphone'),'toplevel_page_bdn-hub',array('!admin.php?page=bdn-hub-speed','गति / Cache','performance')
	);
	$list=array();
	foreach($main as $r){
		if(is_string($r)){$list[]=$r;continue;}
		$e=bdn_desk_entry($r[0],$r[1],$r[2],$r[3]??'');
		if(empty($r[3]) && bdn_tool_on($r[0]) && preg_match('/post_type=(bdn_[a-z_]+)/',$e['url'],$match)){$e['native']='menu-posts-'.$match[1];}
		$list[]=$e;
	}
	return array('sub'=>$links,'main'=>$list);
}
add_action('admin_enqueue_scripts',function(){
	$expanded=current_user_can('manage_options') && 'expanded'===bdn_identity('layout');
	$page=sanitize_key(wp_unslash($_GET['page']??''));
	wp_enqueue_style('bdn-desk',NOVA_URI.'/assets/css/desk.css',array('nova-admin'),NOVA_VERSION);
	$color=sanitize_hex_color(bdn_identity('accent','#c71038'))?:'#c71038';
	wp_add_inline_style('bdn-desk','body{--desk-accent:'.$color.'}');
	if(!$expanded && !in_array($page,array('bdn-white-label','bdn-directory','bdn-tools','nova-demo'),true)){return;}
	wp_enqueue_script('bdn-desk',NOVA_URI.'/assets/js/desk.js',array(),NOVA_VERSION,true);
	wp_localize_script('bdn-desk','BDN_DESK',$expanded?bdn_desk_map():array('main'=>array()));
},100);
add_action('admin_menu',function(){
	add_submenu_page('bdn','सबै टुल्स','सबै टुल्स','manage_options','bdn-directory','bdn_directory_page');
},18);
add_action('pre_get_posts',function($q){
	if(is_admin() && $q->is_main_query() && 'bdn_broadcast'===$q->get('post_type') && !empty($_GET['bdn_radio'])){
		$q->set('meta_key','bdn_kind');$q->set('meta_value','radio');
	}
});
function bdn_directory_page(){
	if(!current_user_can('manage_options')){return;}
	$tools=bdn_tools();
	bdn_page_open('सबै टुल्स / Tools','नाम वा कामबाट खोज्नुहोस्। बन्द टुलको बटनले त्यसको सेटिङ देखाउँछ।','🧰');
	echo '<div class="desk-search"><input type="search" id="desk-search" placeholder="टुल खोज्नुहोस्…" aria-label="टुल खोज्नुहोस्"><output aria-live="polite"></output></div><div class="desk-quick">';
	foreach(array('bdn-white-label'=>'ह्वाइट लेबल','bdn-ad-report'=>'विज्ञापन रिपोर्ट','nova-demo'=>'डेमो इम्पोर्ट','bdn-hub-connection'=>'खाता / लाइसेन्स','bdn-tools'=>'फिचरहरू') as $slug=>$title){
		echo '<a class="button" href="'.esc_url(admin_url('admin.php?page='.$slug)).'">'.esc_html($title).'</a>';
	}
	echo '</div>';
	$icons=array('admin'=>'admin-generic','design'=>'art','content'=>'media-document','engage'=>'format-chat','marketing'=>'chart-line','security'=>'shield');
	foreach(bdn_tool_groups() as $group=>$title){
		echo '<section class="desk-cat"><h2>'.esc_html($title).'</h2><div>';
		foreach($tools as $key=>$t){
			if($t[2]!==$group){continue;}
			$e=bdn_desk_entry($key,$t[0],$icons[$group]);
			echo '<a data-find="'.esc_attr($key).'" href="'.esc_url($e['url']).'"><span class="dashicons dashicons-'.esc_attr($e['icon']).'"></span><b>'.esc_html($t[0]).'</b><small>'.esc_html($e['state']?:'खोल्नुहोस् →').'</small><p>'.esc_html($t[1]).'</p></a>';
		}
		echo '</div></section>';
	}
	bdn_page_close();
}
