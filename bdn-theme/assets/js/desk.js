(() => {
 const doc=document, $=s=>doc.querySelector(s), make=(tag,cls,txt)=>{
  const el=doc.createElement(tag);el.className=cls||'';if(txt)el.textContent=txt;return el;
 };
 function menu(){
  const root=$('#adminmenu'),brand=$('#toplevel_page_bdn'),cfg=window.BDN_DESK;
  if(!root||!brand||!cfg?.main?.length)return;
  const sub=brand.querySelector('.wp-submenu');
  if(!sub)return;
  const current=new URL(location.href),page=current.searchParams.get('page');
  const active=e=>!e.state&&page&&new URL(e.url).searchParams.get('page')===page;
  const status=(a,e)=>{if(e.state){const label=make('span','desk-tag',e.state);a.append(label);a.title=e.title+' · '+e.state;}};
  let mark=false;
  const prior=[...sub.querySelectorAll(':scope > li:not(.wp-submenu-head)')];
  const first=prior.find(li=>li.querySelector('a')?.getAttribute('href')?.endsWith('page=bdn'));
  const seen=new Set();
  for(const e of cfg.sub){
   const li=make('li'),a=make('a','',e.title);a.href=e.url;status(a,e);
   if(active(e)){li.classList.add('current');a.classList.add('current');a.setAttribute('aria-current','page');mark=true;}
   li.append(a);sub.append(li);seen.add(a.href);
  }
  for(const li of prior){
   if(li===first)continue;
   const a=li.querySelector('a');if(!a)continue;
   if(seen.has(a.href)){li.remove();continue;}
   if(a.href.endsWith('page=nova-demo')){sub.insertBefore(li,first?.nextSibling||null);continue;}
   sub.append(li);
  }
  if(mark){
   brand.classList.remove('wp-not-current-submenu');brand.classList.add('wp-has-current-submenu','wp-menu-open');
   const a=brand.querySelector(':scope > a');a.classList.remove('wp-not-current-submenu');a.classList.add('wp-has-current-submenu');
  }
  root.querySelectorAll(':scope > .bdn-menu-label,:scope > .bdn-wp-toggle').forEach(n=>n.remove());
  doc.documentElement.classList.remove('bdn-wp-closed');
  const frag=doc.createDocumentFragment();
  const label=t=>frag.append(make('li','bdn-menu-label',t));
  label('सामग्री');
  cfg.main.forEach((e,i)=>{
   if(e==='menu-appearance')label('साइट व्यवस्थापन');
   if(e==='toplevel_page_bdn-hub')label('थप सुविधा');
   const native=doc.getElementById(typeof e==='string'?e:e.native||'desk-no-id');
   if(native&&native.parentNode===root){frag.append(native);return;}
   if(typeof e==='string')return;
   const li=make('li','menu-top desk-link'+(active(e)?' current':'')),a=make('a','menu-top'+(active(e)?' current':''));
   a.href=e.url;li.id='desk-link-'+i;
   const icon=make('div','wp-menu-image dashicons-before dashicons-'+e.icon);icon.setAttribute('aria-hidden','true');
   const name=make('div','wp-menu-name',e.title);status(name,e);a.append(icon,name);li.append(a);frag.append(li);
  });
  const spot=root.querySelector('.bdn-site');root.insertBefore(frag,spot?spot.nextSibling:root.firstChild);
  root.classList.add('desk-expanded');
  if(['nova-demo','nova'].includes(page)&&matchMedia('(min-width:961px)').matches){
   [brand,brand.querySelector(':scope > a')].forEach(el=>{
    el.classList.remove('wp-has-current-submenu','wp-menu-open');
    el.classList.add('wp-not-current-submenu');
   });
   const design=root.querySelector('.desk-link a[href$="page=nova"]');
   if(design)design.parentElement.classList.add('current');
  }
 }
 function boot(){
  menu();
  const f=$('.id-settings');
  if(f){
   const field=n=>f.elements.namedItem(n);
   const update=()=>{
    const box=$('.id-sample'),img=box.querySelector('img');
    box.style.background=field('accent').value;
    box.querySelector('strong').textContent=field('name').value||'BDN न्यूज';
    box.querySelector('span').textContent=field('agency').value||'Best Design Nepal';
    const value=field('logo').value.trim();
    img.hidden=!/^https?:\/\//i.test(value);
    if(!img.hidden&&img.getAttribute('src')!==value)img.src=value;
   };
   f.addEventListener('input',update);update();
   $('#id-media').onclick=()=>{if(!window.wp?.media)return;const modal=wp.media({title:'लोगो छान्नुहोस्',library:{type:'image'},multiple:false});modal.on('select',()=>{field('logo').value=modal.state().get('selection').first().get('url');update()});modal.open()};
   f.addEventListener('submit',e=>{if(e.submitter?.name==='reset_identity'&&!confirm('ब्रान्डको सेटिङ हटाएर मूल नाम र रङ फर्काउने हो?'))e.preventDefault()});
  }
  const input=$('#desk-search');
  if(input){
   const filter=()=>{let n=0;const q=input.value.toLowerCase().trim();
    doc.querySelectorAll('.desk-cat').forEach(sec=>{let visible=0;sec.querySelectorAll('[data-find]').forEach(a=>{a.hidden=!(a.dataset.find+' '+a.textContent).toLowerCase().includes(q);if(!a.hidden){visible++;n++}});sec.hidden=!visible;});
    $('.desk-search output').textContent=n.toLocaleString('ne-u-nu-deva')+' टुल्स';
   };input.oninput=filter;filter();
  }
  function reveal(){
   if(!location.hash.startsWith('#module-'))return;
   const row=doc.getElementById(location.hash.slice(1));if(!row)return;
   const search=$('[data-mods-search]');if(search){search.value='';search.dispatchEvent(new Event('input',{bubbles:true}));}
   const g=row.closest('.bu-mod-g');g?.classList.remove('is-closed','is-collapsed');
   setTimeout(()=>row.scrollIntoView({block:'center'}),120);
  }
  window.addEventListener('hashchange',reveal);reveal();
 }
 if(doc.readyState==='loading')doc.addEventListener('DOMContentLoaded',boot);else boot();
})();
