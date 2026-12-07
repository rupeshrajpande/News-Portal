<?php
defined( 'ABSPATH' ) || exit;

/** Each row specifies an edition, palette, typography, masthead and ordered news desks. */
function bdn_news_groups() {
	return array(
		'news' => array('समाचार पोर्टल','samachar','nova himal valley gorkha janata breakinglive aqua mono shiksha swasthya krishi pradesh pravas tvlive fm'),
		'business' => array('अर्थ / बिजनेस','artha','bazaar'),
		'magazine' => array('म्यागजिन','feature','editorial chhapa vichar dharma yatra jiwanshaili'),
		'viral' => array('भाइरल','', 'sandhya'),
		'entertainment' => array('मनोरञ्जन','manoranjan','glam'),
		'sports' => array('खेलकुद','khelkud','khelkud'),
		'tech' => array('टेक / प्रविधि','prabidhi','techpulse midnight'),
	);
}
add_filter( 'nova_presets', function( $presets ) {
	$groups = bdn_news_groups();
	$rows = array(
		'prime'=>'news|प्रधान संस्करण|bd1039|102649|mukta|classic|headlines bento columns opinion video trending',
		'desh'=>'news|देश संवाद|1046a3|122048|anek|center|lead_list columns trending grid opinion gallery',
		'metro'=>'news|महानगर|006863|063437|hind|compact|bento list_side columns video trending',
		'madhesh'=>'news|मधेश आवाज|a32912|502137|mukta|classic|headlines lead_list grid columns gallery opinion',
		'bulletin'=>'news|ताजा बुलेटिन|b0072d|161b27|khand|bold|list_side trending bento columns video',
		'drishti'=>'news|समाचार दृष्टि|2449a4|182337|noto-serif|center|feature grid lead_list opinion trending',
		'capital'=>'business|पुँजी बजार|005da0|102643|mukta|classic|lead_list data grid trending columns opinion',
		'bank'=>'business|बैंकिङ खबर|005f51|103932|anek|compact|headlines data bento list_side opinion',
		'udyam'=>'business|उद्यम कथा|8c3e10|392519|martel|center|feature lead_list data columns gallery',
		'invest'=>'business|लगानी दर्पण|284eb4|141e4c|hind|bold|bento trending data opinion grid',
		'trade'=>'business|व्यापार दैनिक|016a75|0a374b|noto-serif|classic|list_side data columns feature trending',
		'artha'=>'business|अर्थ समीक्षा|912044|3c152b|mukta|compact|slider grid opinion data lead_list',
		'cover'=>'magazine|आवरण कथा|93324f|391b2d|martel|center|feature gallery opinion grid newsletter',
		'journey'=>'magazine|घुमफिर|01665b|103632|laila|classic|slider feature grid gallery columns',
		'culture'=>'magazine|कला र संस्कृति|914414|34221a|noto-serif|center|gallery opinion feature lead_list newsletter',
		'weekend'=>'magazine|सप्ताहान्त|6242a1|231834|anek|compact|bento feature gallery opinion trending',
		'buzz'=>'viral|आजको चर्चा|b31356|391842|baloo|bold|trending bento video grid gallery',
		'trends'=>'viral|ट्रेन्ड नेपाल|6433c4|24134e|anek|compact|slider trending grid video lead_list',
		'share'=>'viral|साझा पोस्ट|bd3614|392115|mukta|classic|grid trending gallery bento video',
		'flash'=>'viral|भाइरल फ्ल्यास|aa0048|201531|khand|bold|bento video trending slider grid',
		'cinema'=>'entertainment|सिने संसार|b11356|31142f|mukta|center|feature video trending grid gallery',
		'stage'=>'entertainment|रङ्गमञ्च|682fa0|28143a|laila|bold|gallery lead_list video feature trending',
		'melody'=>'entertainment|सुर र सङ्गीत|164bbe|131e4c|baloo|compact|slider video gallery grid opinion',
		'stars'=>'entertainment|कलाकार विशेष|973523|361d29|anek|classic|lead_list gallery feature video trending',
		'cricket'=>'sports|क्रिकेट नेपाल|07693e|0a3526|khand|bold|headlines bento trending video grid',
		'goal'=>'sports|गोलपोस्ट|004fa6|0a2348|mukta|compact|bento video lead_list gallery trending',
		'arena'=>'sports|खेल अरेना|bf3112|271f28|anek|classic|lead_list trending grid video columns',
		'league'=>'sports|लिग डायरी|5432b0|21153f|hind|center|slider list_side gallery trending video',
		'podium'=>'sports|विजयी यात्रा|006174|102839|khand|bold|feature grid video gallery opinion',
		'digital'=>'tech|डिजिटल नेपाल|154ac2|121f44|anek|compact|bento grid feature trending video',
		'gadget'=>'tech|ग्याजेट समीक्षा|6738b5|21153d|mukta|bold|slider lead_list gallery grid trending',
		'startup'=>'tech|स्टार्टअप कथा|006557|103435|noto-sans|classic|feature columns grid opinion newsletter',
		'future'=>'tech|भोलिको प्रविधि|075a95|0c2645|hind|center|lead_list video grid trending feature',
	);
	$out = array();
	$i = 0;
	$titles = array('bento'=>'मुख्य समाचार','lead_list'=>'विशेष रिपोर्ट','grid'=>'नयाँ समाचार','opinion'=>'दृष्टिकोण','video'=>'भिडियो','list_side'=>'ताजा अपडेट','feature'=>'विशेष कथा','trending'=>'धेरै पढिएका','gallery'=>'तस्बिरमा','data'=>'बजार सूचक','slider'=>'सम्पादकको रोजाइ','newsletter'=>'इमेलमा समाचार');
	foreach ( $rows as $slug => $row ) {
		list($group,$name,$brand,$ink,$font,$header,$order) = explode('|',$row);
		list($cat,$topic) = $groups[$group];
		$brand = '#'.$brand; $ink = '#'.$ink;
		$blocks = explode(' ',$order);
		$sections = array();
		foreach ( $blocks as $j => $type ) {
			if ( 2 === $j ) { $sections[] = array('type'=>'ad','slot'=>'home_1'); }
			$s = array('type'=>$type,'title'=>$titles[$type] ?? '', 'count'=>'headlines' === $type ? 1 : ( 'grid' === $type ? 6 : 5 ),'cols'=>3,'more'=>1);
			if ( 0 === $j && $topic && 'news' !== $group ) { $s['cat'] = '{'.$topic.'|1}'; }
			if ( 'columns' === $type ) { $s['cats'] = '{pradesh|2},{artha|3},{prabidhi|4}'; }
			if ( 'opinion' === $type ) { $s['cat'] = '{bichar|5}'; $s['count']=3; }
			if ( 'gallery' === $type ) { $s['style']='dark'; $s['count']=4; }
			elseif ( 2 === $j ) { $s['style']='tint'; }
			$sections[] = $s;
		}
		$bold = 'bold' === $header;
		$nav = 'compact' === $header ? $brand : $ink;
		$palette = array($brand,$ink,'#151c2c',array('#f5f7fb','#ffffff','#f8f7f4')[$i%3],'#ffffff','#566175','#dee4eb',$bold ? $ink : '#ffffff',$nav,'#ffffff',$ink,'#dee6f5');
		$layout = array($header,'compact' === $header ? 'brand' : 'dark',array('bordered','flat','soft','elevated')[$i%4],array(8,2,14,10)[$i%4],array('bar','underline','pill','block')[$i%4],array('classic','centered','split','hero')[$i%4],array('magazine','list','grid')[$i%3],'toggle',in_array($font,array('hind','khand','noto-sans','laila'),true)?700:800,array('16/9','3/2','4/3','16/10')[$i%4]);
		$desc = implode(' · ', array_map(function($b) use($titles){return $titles[$b] ?? ('columns'===$b?'श्रेणी स्तम्भ':'प्रमुख शीर्षक');},array_slice($blocks,0,3)));
		$out['bdn-'.$slug] = bdn_demo_make($name,$desc,$cat,$palette,array($font,$font,'noto-sans'),$layout,$sections);
		$i++;
	}
	foreach ( $groups as $group => $info ) {
		foreach ( explode(' ',$info[2]) as $key ) {
			if ( isset($presets[$key]) ) { $presets[$key]['cat']=$info[0]; }
		}
	}
	$legacy = array(
		'nova'=>'headlines bento trending grid newsletter',
		'midnight'=>'bento slider video trending newsletter',
		'himal'=>'headlines lead_list columns list_side trending',
		'editorial'=>'feature opinion gallery grid newsletter',
		'valley'=>'lead_list grid columns gallery newsletter',
	);
	foreach ( $legacy as $key => $order ) {
		if ( !isset($presets[$key]) ) { continue; }
		foreach ( explode(' ',$order) as $type ) {
			$presets[$key]['sections'][] = array('type'=>$type,'title'=>$titles[$type] ?? '', 'count'=>'headlines'===$type?2:4,'cats'=>'{pradesh|1},{artha|2},{khelkud|3}','featured'=>'headlines'===$type);
		}
	}
	$idx=0;
	foreach ( $out + $presets as $key => $p ) {
		$p['edition']=$p['name'];
		$p['name'] = 'बीडीएन समाचार · '.$p['edition'];
		$foot=array('center','columns','panel','slim')[$idx%4];
		$mobile=array('brand','clean','stack','compact')[($idx+intdiv($idx,4))%4];
		$p['set']+=array(
			'footer_layout'=>$foot,'footer_newsletter'=>in_array($foot,array('columns','panel'),true)?1:0,
			'mobile_layout'=>$mobile,'bottom_bar'=>$mobile==='compact'?0:1,
			'archive_cols'=>$idx%3+2,'archive_sidebar'=>'list'===$p['set']['archive_layout']?1:0,
			's_sidebar'=>in_array($p['set']['single_layout'],array('classic','split'),true)?1:0,
			's_progress'=>1,'s_share_top'=>1,'s_dropcap'=>'centered'===$p['set']['single_layout']?1:0,
			'nav_sticky'=>1,'topbar'=>$mobile==='compact'?0:1,'ticker'=>1,'trending_tags'=>$idx%4===2?0:1,
			'breaking_banner'=>1,'wrap'=>array(1240,1200,1280)[$idx%3],
		);
		$idx++;
		$p['sections'] = $p['sections'] ?? nova_default_sections();
		$p['set'] += array('ratio'=>'16/10','d_paper'=>'#0B0D12','d_card'=>'#141821','d_line'=>'#252B38');
		$out[$key]=$p;
	}
	return $out;
}, 20 );

function bdn_phone_styles(){
	return array('standard'=>'थिमको सामान्य रूप','brand'=>'रङ्गीन पट्टी र बीचमा लोगो','clean'=>'सेतो हेडर र बायाँ लोगो','stack'=>'बीचमा लोगो र तल बटन','compact'=>'सानो हेडर र एक स्तम्भ');
}
function bdn_footer_styles(){
	return array('center'=>'बीचमा लोगो र सम्पर्क बटन','columns'=>'लोगो, न्यूजलेटर र स्तम्भ','panel'=>'कार्ड र सम्पर्क विवरण','slim'=>'छोटो फुटर र मेनु');
}
function bdn_import_groups(){
	return array(
		'colors'=>array('रङ / Colors','c_brand c_accent c_ink c_paper c_card c_muted c_line c_head c_nav c_nav_text c_foot c_foot_text d_paper d_card d_line dark_mode'),
		'fonts'=>array('फन्ट / Fonts','font_display font_head font_body title_weight'),
		'style'=>array('डिजाइन शैली / Style','card_style radius sec_style ratio wrap'),
		'header'=>array('हेडर र मेनु / Header','header_layout nav_style nav_sticky topbar ticker trending_tags breaking_banner'),
		'footer'=>array('फुटर / Footer','footer_layout footer_newsletter'),
		'article'=>array('समाचार पेज / Article','single_layout s_sidebar s_progress s_share_top s_dropcap'),
		'category'=>array('श्रेणी पेज / Category','archive_layout archive_cols archive_sidebar'),
		'phone'=>array('मोबाइलको रूप / Phone','mobile_layout bottom_bar')
	);
}

/* Two featured editions keep their existing keys so older installations can upgrade. */
add_filter('nova_presets',function($all){
	foreach(array('bdn-prime','bdn-desh') as $id){
		$green='bdn-prime'===$id;
		$p=$all[$id];
		$p['edition']=$green?'हरित प्रधान':'डाँफे शैली';
		$p['name']='बीडीएन समाचार · '.$p['edition'];
		$p['desc']=$green?'ठूला फोटो र दुई रङका शीर्षक। तल ताजा र धेरै पढिएका समाचार।':'प्रदेश, ताजा समाचार, धेरै पढिएका, विचार र मल्टिमिडियासहितको पोर्टल।';
		$p['set']=array_merge($p['set'],array('header_layout'=>'classic','nav_style'=>'dark','c_head'=>$green?'#072e26':'#ffffff','c_brand'=>$green?'#108451':'#a3002b','c_accent'=>$green?'#ffc928':'#01ada1','c_nav'=>$green?'#0b4b3f':'#92142d','c_foot'=>$green?'#072e26':'#0f1c3f','c_paper'=>$green?'#eff5f2':'#fafafa','font_display'=>'mukta','font_head'=>'mukta','nav_sticky'=>1,'breaking_banner'=>0,'trending_tags'=>0,'archive_layout'=>'magazine','archive_cols'=>3,'single_layout'=>'classic','s_sidebar'=>1,'sec_style'=>'block'));
		$p['sw']=array_values(array_intersect_key($p['set'],array_flip(array('c_brand','c_accent','c_nav','c_paper'))));
		$sections=array(array('type'=>$green?'picture_leads':'headlines','count'=>$green?4:1,'featured'=>1));
		if(!$green){$sections[]=array('type'=>'province_desk','title'=>'प्रदेश समाचार','count'=>4);}
		$sections[]=array('type'=>'latest_popular','title'=>'ताजा समाचार','count'=>6);
		$sections[]=array('type'=>'ad','slot'=>'home_1');
		$sections[]=array('type'=>'grid','cat'=>'{pradesh|1}','cols'=>4,'count'=>4,'more'=>1);
		$sections[]=array('type'=>'lead_list','cat'=>'{rajniti|2}','count'=>4,'more'=>1);
		$sections[]=array('type'=>'opinion','title'=>'विचार / स्तम्भ','cat'=>'{bichar|3}','count'=>3);
		$sections[]=array('type'=>'bento','title'=>'विशेष रिपोर्ट');
		$sections[]=array('type'=>'gallery','title'=>'फोटो फिचर','style'=>'dark','count'=>4);
		$sections[]=array('type'=>'columns','cats'=>'{artha|4},{khelkud|5},{manoranjan|6}','count'=>4);
		$sections[]=array('type'=>'video','title'=>'भिडियो','count'=>4);
		$p['sections']=$sections;$all[$id]=$p;
	}
	return $all;
},25);

add_filter('nova_section_types',function($a){
	$a['picture_leads']=array('फोटो र शीर्षक','ठूलो फोटो बायाँ, शीर्षक दायाँ','cat,count,featured');
	$a['latest_popular']=array('ताजा र धेरै पढिएका','ताजा ग्रिड र लोकप्रिय सूची','title,count,cat');
	$a['province_desk']=array('सात प्रदेश','प्रदेशको श्रेणी वा खोजबाट समाचार','title,count');
	return $a;
});
function nova_sec_picture_leads($s){
	$posts=nova_posts(array('cat'=>$s['cat'],'count'=>min(8,$s['count']),'featured'=>!empty($s['featured'])));
	if(!$posts){return '';}
	$h='<div class="bd-leads">';
	foreach($posts as $i=>$p){
		$t=preg_split('/\s+/u',trim(get_the_title($p)));
		$a=implode(' ',array_splice($t,0,(int)ceil(count($t)*0.45)));
		$h.='<article><a href="'.esc_url(get_permalink($p)).'"><div class="bd-lead-photo">'.nova_thumb($p,'nova-lg',0===$i).'</div><div><h2><span>'.esc_html($a).'</span> '.esc_html(implode(' ',$t)).'</h2><small>'.esc_html(nova_byline($p).'　·　'.nova_when($p)).'</small></div></a></article>';
	}
	return $h.'</div>';
}
function nova_sec_latest_popular($s){
	$s['cols']=3;$grid=nova_sec_grid($s);
	$popular=nova_sec_trending(array('count'=>5,'title'=>'धेरै पढिएका'));
	return $grid||$popular?'<div class="bd-twin"><div>'.$grid.'</div><aside>'.$popular.'</aside></div>':'';
}
function nova_sec_province_desk($s){
	$h='<div class="bd-provinces"><b>'.esc_html($s['title']?:'प्रदेश समाचार').'</b>';
	foreach(array('koshi'=>'कोशी','madhesh'=>'मधेश','bagmati'=>'बागमती','gandaki'=>'गण्डकी','lumbini'=>'लुम्बिनी','karnali'=>'कर्णाली','sudurpashchim'=>'सुदूरपश्चिम') as $slug=>$name){
		$term=get_category_by_slug($slug)?:get_term_by('name',$name.' प्रदेश','category')?:get_term_by('name',$name,'category');
		$link=$term?get_category_link($term):get_search_link($name);
		$h.='<a href="'.esc_url($link).'">'.esc_html($name).'</a>';
	}
	return $h.'</div>';
}
