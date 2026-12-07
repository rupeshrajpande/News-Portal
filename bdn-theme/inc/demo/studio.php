<?php
defined('ABSPATH') || exit;

add_action('admin_enqueue_scripts',function(){
	$page=sanitize_key(wp_unslash($_GET['page'] ?? ''));
	if (in_array($page,array('bdn','nova-demo'),true)) {
		wp_enqueue_style('bdn-editions',NOVA_URI.'/assets/css/editions.css',array('nova-admin'),NOVA_VERSION);
	}
	if ('nova-demo'===$page) { wp_enqueue_script('bdn-editions',NOVA_URI.'/assets/js/editions.js',array('nova-admin'),NOVA_VERSION,true); }
},40);

function bdn_import_selection($key,$parts,$rename=false){
	$p=nova_presets()[$key]??null;
	if(!$p || !is_array($parts)) return false;
	$groups=bdn_import_groups();
	$vals=array();
	foreach($groups as $id=>$group){
		if(in_array($id,$parts,true)) $vals+=array_intersect_key($p['set'],array_flip(explode(' ',$group[1])));
	}
	if(!array_diff(array_keys($groups),$parts)) $vals['preset']=$key;
	if(in_array('home',$parts,true)) $vals['home_sections']=wp_json_encode(bdn_demo_resolve($p['sections']));
	if(!$vals) return false;
	$backup=array('key'=>$key,'time'=>time(),'before'=>array(),'parts'=>array_values(array_intersect(array_merge(array_keys($groups),array('home')),$parts)));
	foreach($vals as $field=>$value) $backup['before'][$field]=nova_opt($field);
	if($rename) $backup['blogname']=get_option('blogname');
	update_option('bdn_last_design',$backup,false);
	nova_update_opts($vals);
	if($rename) update_option('blogname','बीडीएन समाचार');
	if(function_exists('bdn_cache_purge_all')) bdn_cache_purge_all();
	delete_transient('nova_ticker');
	return true;
}
function bdn_import_controls($sample=false){ ?>
	<div class="ed-choices">
	<div class="ed-box"><label><input type="checkbox" checked data-all-design> <b>डिजाइन / Design</b></label>
	<div class="ed-fields"><?php foreach(bdn_import_groups() as $id=>$group): ?>
	<label><input type="checkbox" data-part name="parts[]" checked value="<?php echo esc_attr($id); ?>"> <?php echo esc_html($group[0]); ?></label>
	<?php endforeach; ?></div></div>
	<label class="ed-box"><input type="checkbox" data-part name="parts[]" value="home" checked> <b>गृहपृष्ठका खण्ड / Homepage sections</b><small>तपाईंका श्रेणीबाट डेमोको क्रममा खण्डहरू बनाउँछ।</small></label>
	<label><input type="checkbox" name="rename" value="1" <?php checked($sample); ?>> साइटको नाम पनि <b>बीडीएन समाचार</b> राख्नुहोस्</label>
	</div>
<?php }
function bdn_design_links(){
	echo '<div class="ed-links">';
	foreach(array_slice(bdn_desk_sections(),0,2) as $rows) foreach($rows as $r){
		$e=bdn_desk_entry($r[0],$r[1],$r[2]);
		echo '<a href="'.esc_url($e['url']).'"><span class="dashicons dashicons-'.esc_attr($r[2]).'"></span>'.esc_html($r[1]).'</a>';
	}
	echo '<a href="'.esc_url(admin_url('admin.php?page=bdn-white-label')).'">ह्वाइट लेबल</a><a href="'.esc_url(admin_url('customize.php')).'">Live Customizer</a></div>';
}

add_action('admin_post_bdn_news_change',function(){
	if (!current_user_can('manage_options')) { wp_die('अनुमति छैन।'); }
	check_admin_referer('bdn_news_change');
	$key=sanitize_key(wp_unslash($_POST['edition'] ?? ''));
	$status='error';
	if (isset($_POST['revert'])) {
		$backup=get_option('bdn_last_design');
		if (!empty($backup['before']) && is_array($backup['before'])) {
			nova_update_opts($backup['before']);
			if(isset($backup['blogname'])) update_option('blogname',$backup['blogname']);
			delete_option('bdn_last_design');
			delete_transient('nova_ticker');
			if(function_exists('bdn_cache_purge_all')) bdn_cache_purge_all();
			if (function_exists('bdn_purge_all')) { bdn_purge_all(); }
			$status='restored';
		}
	} elseif (isset(nova_presets()[$key])) {
		$parts=array_map('sanitize_key',(array)wp_unslash($_POST['parts']??array()));
		if (bdn_import_selection($key,$parts,!empty($_POST['rename']))) { $status='applied'; bdn_log('activity','डेमो डिजाइन: '.$key); }
	}
	wp_safe_redirect(admin_url('admin.php?page=nova-demo&edition_status='.$status));
	exit;
});

function bdn_news_studio() {
	$all=nova_presets();
	$cur=nova_opt('preset');
	$counts=array_count_values(wp_list_pluck($all,'cat'));
	$fonts=nova_fonts();
	$keywords=array_flip(array_map(static function($group){return $group[0];},bdn_news_groups()));
	$sections=nova_section_types();
	$messages=array('restored'=>'अघिल्लो डिजाइन फर्काइयो।','applied'=>'बीडीएन समाचारका छानिएका सेटिङ लागू भए।','error'=>'डिजाइन फेरिएन। फेरि प्रयास गर्नुहोस्।');
	$status=sanitize_key(wp_unslash($_GET['edition_status'] ?? ''));
	?>
	<div class="wrap nova-wrap"><hr class="wp-header-end"><div class="nova-demo ed" data-demo>
	<header class="ed-top"><button type="button" id="ed-menu" aria-expanded="false" aria-controls="ed-nav" aria-label="डिजाइन मेनु खोल्नुहोस्"><span aria-hidden="true">☰</span></button><strong><i><?php echo bdn_identity_mark("BDN"); ?></i> <?php echo esc_html(bdn_identity_name()); ?></strong><input type="search" id="ed-nav-search" aria-label="सेटिङ खोज्नुहोस्" placeholder="सेटिङ वा पेज खोज्नुहोस्…"><button type="button" id="ed-night" aria-label="उज्यालो वा गाढा">◐</button><button type="button" id="ed-expand" aria-label="पूरा स्क्रिन">⛶</button><a href="<?php echo esc_url(home_url('/')); ?>" target="_blank" rel="noopener">साइट हेर्नुहोस्</a></header>
	<div class="ed-scrim" hidden></div><div class="ed-shell"><nav id="ed-nav" aria-label="डिजाइन सेटिङ"><?php bdn_studio_nav(); ?></nav>
	<main>
	<div class="ed-intro"><div><small>✦　<?php echo esc_html(nova_digits_force(count($all))); ?> तयारी डिजाइन</small><h1>डेमो / Demo import</h1><p>आफ्नै समाचारमा डिजाइन हेर्नुहोस्। मन परेको हेडर, रङ, फन्ट र गृहपृष्ठ एकैपटक लागू गर्नुहोस्।</p></div>
	<ul class="ed-stats"><li><b><?php echo esc_html(nova_digits_force(count($all))); ?></b>डिजाइन</li><li><b><?php echo esc_html(nova_digits_force(count(bdn_news_groups()))); ?></b>किसिम</li><li><b>३</b>स्क्रिन</li><li><b>१</b>क्लिक Undo</li></ul>
	<ol><li>प्रिभ्यु हेर्नुहोस्</li><li>डिजाइन छान्नुहोस्</li><li>इम्पोर्ट गर्नुहोस्</li></ol>
	<footer>✓　डिजाइन मात्र लागू गर्दा समाचार, लोगो, मेनु, विज्ञापन र लेखकको विवरण सुरक्षित रहन्छ।</footer></div>
	<div class="ed-info"><b>इम्पोर्टपछि पनि हरेक सेटिङ बदल्न मिल्छ।</b><?php bdn_design_links(); ?></div>
	<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" id="ed-form">
	<input type="hidden" name="action" value="bdn_news_change"><?php wp_nonce_field('bdn_news_change'); ?>
	<div class="ed-current" role="status"><div><?php if(isset($messages[$status])){echo esc_html($messages[$status]).' ';} ?><?php $last=get_option('bdn_last_design'); echo $last?'पछिल्लो इम्पोर्ट':'हालको प्रिसेट'; ?> <strong><?php echo esc_html($all[$last['key']??$cur]['name'] ?? 'निजी डिजाइन'); if(isset($last['time'])) echo ' · '.esc_html(human_time_diff($last['time'],time())).' अघि'; ?></strong></div>
	<?php if (get_option('bdn_last_design')) : ?><button name="revert" value="1">↶ अघिल्लो डिजाइन फर्काउनुहोस्</button><?php endif; ?></div>
	<div class="ed-tools">
	<div class="ed-pills">
	<?php foreach(array_merge(array(''=>'सबै'),array_column(bdn_news_groups(),0)) as $n=>$label) : $cat='सबै'===$label?'':$label; ?>
	<button type="button" data-group="<?php echo esc_attr($cat); ?>" aria-pressed="<?php echo $cat?'false':'true'; ?>"><?php echo esc_html($label); ?> <small><?php echo esc_html(nova_digits_force($cat?($counts[$cat]??0):count($all))); ?></small></button>
	<?php endforeach; ?></div>
	<div class="ed-search"><input type="search" aria-label="डेमो खोज्नुहोस्" placeholder="डेमो खोज्नुहोस् / Search demos" id="ed-find"><output aria-live="polite"></output><button type="button" id="ed-sample">नमुना सामग्री ↓</button><span class="ed-view" role="group" aria-label="देखाउने तरिका"><button type="button" data-view="grid" aria-pressed="true" aria-label="ग्रिड" title="ग्रिड"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="1.5"/><rect x="13" y="4" width="7" height="7" rx="1.5"/><rect x="4" y="13" width="7" height="7" rx="1.5"/><rect x="13" y="13" width="7" height="7" rx="1.5"/></svg></button><button type="button" data-view="list" aria-pressed="false" aria-label="पूरा विवरण" title="पूरा विवरण"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="4" y="4" width="16" height="7" rx="1.5"/><path d="M4 16h16M4 20h10"/></svg></button></span></div>
	</div>
	<div class="ed-grid">
	<?php foreach($all as $k=>$p) :
	$s=$p['set']; $first=$p['sections'][0]['type'] ?? '';
	$live=add_query_arg(array('bdn_demo'=>$k,'bdn_frame'=>1),home_url('/'));
	$labels=array('classic'=>'क्लासिक','compact'=>'छरितो','center'=>'बीचमा लोगो','bold'=>'ठूलो हेडर','hero'=>'ठूलो मुख्य फोटो','centered'=>'बीचमा शीर्षक','split'=>'फोटो र शीर्षक सँगै','magazine'=>'प्रमुख समाचार र ग्रिड','grid'=>'ग्रिड','list'=>'सूची');
	$spec=array('हेडर / Header'=>$labels[$s['header_layout']],'समाचार / Article'=>$labels[$s['single_layout']],'श्रेणी / Category'=>$labels[$s['archive_layout']],'फुटर / Footer'=>bdn_footer_styles()[$s['footer_layout']],'मोबाइल / Phone'=>bdn_phone_styles()[$s['mobile_layout']],'फन्ट / Font'=>trim($fonts[$s['font_head']][1] ?? $s['font_head'],'"'));
	?>
	<article data-edition="<?php echo esc_attr($k); ?>" data-keywords="<?php echo esc_attr($keywords[$p['cat']] ?? ''); ?>" data-topic="<?php echo esc_attr($p['cat']); ?>" data-title="<?php echo esc_attr($p['name']); ?>">
	<a class="ed-picture" target="_blank" rel="noopener" title="नमुना ठूलो हेर्नुहोस्" href="<?php echo esc_url(NOVA_URI.'/assets/editions/'.$k.'.webp'); ?>"><img loading="lazy" width="1300" height="850" src="<?php echo esc_url(NOVA_URI.'/assets/editions/'.$k.'.webp'); ?>" alt="<?php echo esc_attr($p['name']); ?>"></a>
	<div class="ed-body"><div class="ed-label"><?php echo esc_html($p['cat']); ?><?php if($k===$cur){echo '　✓ हालको';} ?><span><?php foreach($p['sw'] as $color){echo '<i style="background:'.esc_attr($color).'"></i>';} ?></span></div>
	<h2><?php echo esc_html($p['name']); ?></h2><p><?php echo esc_html($p['desc']); ?></p>
	<dl><?php foreach($spec as $label=>$value) : ?><div><dt><?php echo esc_html($label); ?></dt><dd><?php echo esc_html($value); ?></dd></div><?php endforeach; ?></dl>
	<div class="ed-act"><a href="<?php echo esc_url($live); ?>" target="_blank" rel="noopener">लाइभ प्रिभ्यु</a><button type="button" data-open-import value="<?php echo esc_attr($k); ?>">इम्पोर्ट</button></div>
	<button class="ed-pick" type="button">नमुना सामग्रीसहित छान्नुहोस् ↓</button></div></article>
	<?php endforeach; ?>
	</div><p id="ed-zero" hidden>मिल्ने डेमो भेटिएन। अर्को शब्द वा विधा छान्नुहोस्।</p>	<dialog id="ed-import" aria-labelledby="ed-heading">
	<div class="ed-head"><img alt="" width="92"><div><small>इम्पोर्ट गर्ने डेमो</small><h2 id="ed-heading">बीडीएन समाचार</h2><span></span></div><button type="button" data-close aria-label="बन्द">×</button></div>
	<h3>के–के ल्याउने? / What to import</h3>
	<input type="hidden" name="edition" id="ed-key">
	<?php bdn_import_controls(); ?>
	<p class="ed-safe">✓ समाचार, लोगो, मेनु, विज्ञापन र लेखक सुरक्षित रहन्छन्।<br>✓ पछिल्लो इम्पोर्टको डिजाइन र साइटको नाम फर्काउन सकिन्छ।</p>
	<div class="ed-actions"><button type="button" data-close>रद्द / Cancel</button><button type="submit" class="ed-red">इम्पोर्ट गर्नुहोस्</button></div>
	</dialog>
	<?php $recent=get_posts(array('numberposts'=>1,'post_status'=>'publish','has_password'=>false));
	$cats=$recent?get_the_category($recent[0]->ID):array();
	$pages=array('गृहपृष्ठ'=>home_url('/'),'समाचार'=>$recent?get_permalink($recent[0]):'','श्रेणी'=>$cats?get_category_link($cats[0]):''); ?>
	<dialog id="ed-live" aria-label="लाइभ प्रिभ्यु">
	<div class="ed-bar"><div><small>LIVE PREVIEW</small><strong></strong></div>
	<div><?php foreach($pages as $label=>$href): ?><button type="button" data-url="<?php echo esc_url($href); ?>" <?php disabled(!$href); ?>><?php echo esc_html($label); ?></button><?php endforeach; ?></div>
	<div><button type="button" data-size="1300">Desktop</button><button type="button" data-size="768">Tablet</button><button type="button" data-size="390">Mobile</button></div>
	<div><a target="_blank" rel="noopener" aria-label="नयाँ ट्याबमा खोल्नुहोस्">↗</a><button type="button" class="ed-red">Import</button><button type="button" data-close aria-label="बन्द">×</button></div></div>
	<?php if(!$recent || !$cats) echo '<div class="ed-empty">समाचार र श्रेणी हेर्न श्रेणीसहितको सार्वजनिक पोस्ट चाहिन्छ।</div>'; ?>
	<div class="ed-canvas"><iframe title="डेमोको लाइभ रूप"></iframe></div></dialog>
</form>
	<details id="ed-full"><summary>नमुना समाचारसहित पूरा इम्पोर्ट</summary>
	<p>नयाँ वा परीक्षण साइटका लागि मात्र। यसले मेनु, विजेट, विज्ञापन, सम्पर्क विवरण र अन्य सेटिङ बदल्न सक्छ। पहिले ब्याकअप लिनुहोस्। अघिल्लो डिजाइन फर्काउँदा यी परिवर्तन वा सामग्री फर्किँदैनन्।</p>
	<label>डिजाइन <select name="nova_demo_preset"><?php foreach($all as $k=>$p){echo '<option value="'.esc_attr($k).'" '.selected($cur,$k,false).'>'.esc_html($p['name']).'</option>';} ?></select></label><?php bdn_import_controls(true); ?>
	<?php
}
