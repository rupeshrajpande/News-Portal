<?php
defined('ABSPATH') || exit;
function bdn_campaign_rows($period){
	$from=current_datetime()->modify('-'.max(0,$period-1).' days')->format('Y-m-d');
	$today=current_time('Y-m-d');
	$rows=array();$slots=nova_ad_slots();
	$ids=get_posts(array('post_type'=>'bdn_ad','post_status'=>array('publish','draft','future','private','pending'),'fields'=>'ids','posts_per_page'=>-1));
	foreach($ids as $id){
		$stats=bdn_ad_stats($id);$slot=get_post_meta($id,'bdn_slot',true);
		$v=(int)$stats['v'];$c=(int)$stats['c'];
		if($period){
			$v=$c=0;
			foreach((array)$stats['d'] as $day=>$data){
				if($day<$from || $day>$today){continue;}
				$v+=(int)($data['v']??0);$c+=(int)($data['c']??0);
			}
		}
		$rows[]=array(get_the_title($id),$slots[$slot][0]??$slot,$v,$c,$v?round(100*$c/$v,2).'%':'—');
	}
	return $rows;
}
function bdn_report_period(){
	$n=absint($_GET['days']??30);
	return in_array($n,array(0,1,7,30,60),true)?$n:30;
}
add_action('admin_post_bdn_ad_csv',function(){
	if(!current_user_can('manage_options')||!bdn_tool_on('ads')){wp_die('अनुमति छैन।');}
	check_admin_referer('bdn_ad_csv');
	$rows=bdn_campaign_rows(bdn_report_period());
	header('Content-Type: text/csv; charset=UTF-8');
	header('Content-Disposition: attachment; filename="campaign-report.csv"');
	$fp=fopen('php://output','w');fwrite($fp,"\xef\xbb\xbf");
	array_unshift($rows,array('विज्ञापन','स्थान','देखिएको','क्लिक','CTR'));
	foreach($rows as $row){
		foreach($row as $i=>$value){if(preg_match('/^\s*[=+@-]/u',(string)$value)){$row[$i]="'".$value;}}
		fputcsv($fp,$row,',','"','');
	}
	fclose($fp);exit;
});
function bdn_campaign_report(){
	if(!current_user_can('manage_options')){return;}
	bdn_page_open('विज्ञापन रिपोर्ट / Ad Report','क्याम्पेनअनुसार देखिएको संख्या, क्लिक र क्लिक दर (CTR)।','📊');
	if(!bdn_tool_on('ads')){
		echo '<div class="nova-group"><h2>Advertisements</h2><p>'.esc_html(bdn_tool_licensed('ads')?'विज्ञापन टुल बन्द छ।':'क्याम्पेन रिपोर्टका लागि '.bdn_license_min_plan_label('ads').' वा माथिको प्लान चाहिन्छ।').'</p><a class="button" href="'.esc_url(admin_url('admin.php?page=bdn-tools#module-ads')).'">फिचर हेर्नुहोस्</a> <a class="button" href="'.esc_url(admin_url('admin.php?page=nova#ads')).'">विज्ञापन स्थान मिलाउनुहोस्</a></div>';
		bdn_page_close();return;
	}
	$n=bdn_report_period();$rows=bdn_campaign_rows($n);
	$v=array_sum(array_column($rows,2));$c=array_sum(array_column($rows,3));
	echo '<div class="nova-group"><div class="desk-quick">';
	foreach(array(1=>'आज',7=>'७ दिन',30=>'३० दिन',60=>'६० दिन',0=>'सबै समय') as $days=>$label){
		echo '<a class="button '.($n===$days?'button-primary':'').'" href="'.esc_url(admin_url('admin.php?page=bdn-ad-report&days='.$days)).'">'.$label.'</a>';
	}
	echo '<a class="button" href="'.esc_url(wp_nonce_url(admin_url('admin-post.php?action=bdn_ad_csv&days='.$n),'bdn_ad_csv')).'">CSV डाउनलोड</a></div>';
	echo '<h2>'.esc_html('देखिएको '.bdn_n($v).'　·　क्लिक '.bdn_n($c).'　·　CTR '.($v?round(100*$c/$v,2).'%':'—')).'</h2>';
	echo '<div style="overflow:auto"><table class="widefat striped"><thead><tr><th>क्याम्पेन</th><th>स्थान</th><th>देखिएको</th><th>क्लिक</th><th>CTR</th></tr></thead><tbody>';
	foreach($rows as $row){echo '<tr>';foreach($row as $value){echo '<td>'.esc_html($value).'</td>';}echo '</tr>';}
	if(!$rows){echo '<tr><td colspan="5">क्याम्पेन छैन।</td></tr>';}
	echo '</tbody></table></div><p>यो रिपोर्ट थिमले ट्र्याक गरेका क्याम्पेनको हो। छुट्टै राखिएका विज्ञापन कोड समावेश हुँदैनन्।</p></div>';
	bdn_page_close();
}
