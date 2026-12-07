(() => {
 const form=document.querySelector('#ed-form');
 if(!form)return;
 const cards=[...form.querySelectorAll('[data-edition]')], filters=[...form.querySelectorAll('[data-group]')];
 const query=form.querySelector('#ed-find'), full=document.querySelector('#ed-full'), select=full.querySelector('select');
 let group='';
 const update=()=>{
  const words=query.value.trim().normalize().toLowerCase().split(/\s+/);
  let n=0;
  for(const card of cards){
   const copy=(card.dataset.keywords+' '+card.dataset.edition+' '+card.dataset.topic+' '+card.textContent).normalize().toLowerCase();
   card.hidden=Boolean(group && card.dataset.topic!==group)||!words.every(word=>copy.includes(word));
   if(!card.hidden)n++;
  }
  form.querySelector('output').textContent=n.toLocaleString('ne-NP-u-nu-deva')+' डिजाइन';
  form.querySelector('#ed-zero').hidden=!!n;
 };
 filters.forEach(btn=>btn.onclick=()=>{
  group=btn.dataset.group;
  filters.forEach(item=>item.setAttribute('aria-pressed',String(item===btn)));update();
 });
 query.addEventListener('input',update); update();
 function show(key){
  if(key)select.value=key;
  full.open=true;full.scrollIntoView({block:'start'});select.focus({preventScroll:true});
 }
 form.querySelector('#ed-sample').onclick=()=>show();
 cards.forEach(card=>card.querySelector('.ed-pick').onclick=()=>show(card.dataset.edition));
 const $=s=>document.querySelector(s),popup=$('#ed-import'),live=$('#ed-live'),frame=live.querySelector('iframe'),canvas=$('.ed-canvas');
 let current, width=1300;
 document.querySelectorAll('.ed-choices').forEach(box=>{
  const master=box.querySelector('[data-all-design]'), children=[...box.querySelectorAll('.ed-fields input')];
  const sync=()=>{
   const n=children.filter(c=>c.checked).length;
   master.checked=n===children.length;master.indeterminate=n>0&&!master.checked;
   const none=!box.querySelector('[data-part]:checked');
   box.querySelector('[name=rename]').disabled=none;
   if(popup.contains(box))popup.querySelector('[type=submit]').disabled=none;
  };
  master.onchange=()=>{children.forEach(c=>c.checked=master.checked);sync()};
  box.addEventListener('change',sync);sync();
 });
 function choose(card){
  $('#ed-key').value=card.dataset.edition;
  popup.querySelector('img').src=card.querySelector('img').src;
  popup.querySelector('.ed-head span').textContent=card.dataset.title.split(' · ').pop();
  popup.showModal();
 }
 const sizes=[...live.querySelectorAll('[data-size]')], tabs=[...live.querySelectorAll('[data-url]')];
 function fit(){
  if(!live.open)return;
  const w=canvas.clientWidth,h=canvas.clientHeight,scale=Math.min(1,w/width);
  Object.assign(frame.style,{width:width+'px',height:Math.ceil(h/scale)+'px',transform:'scale('+scale+')',left:Math.max(0,(w-width)/2)+'px'});
 }
 new ResizeObserver(fit).observe(canvas);
 const press=(list,b)=>list.forEach(t=>t.setAttribute('aria-pressed',String(t===b)));
 sizes.forEach(b=>b.onclick=()=>{width=Number(b.dataset.size);press(sizes,b);fit()});
 tabs.forEach(b=>b.onclick=()=>{
  press(tabs,b);
  const u=new URL(b.dataset.url);u.searchParams.set('bdn_demo',current.dataset.edition);u.searchParams.set('bdn_frame','1');
  frame.src=u.href;live.querySelector('a').href=u.href;
 });
 cards.forEach(card=>{
  card.querySelector('[data-open-import]').onclick=()=>choose(card);
  card.querySelector('.ed-act a').onclick=e=>{
   if(e.ctrlKey||e.metaKey)return;
   e.preventDefault();current=card;
   live.querySelector('strong').textContent=card.dataset.title;
   live.showModal(); sizes[innerWidth<600?2:0].click();tabs[0].click();
  };
  const photo=card.querySelector('.ed-picture'),btn=document.createElement('button');
  btn.type='button';btn.className='ed-switch';btn.textContent='मोबाइल हेर्नुहोस्';
  const img=photo.querySelector('img'),original=img.src;
  btn.onclick=()=>{const phone=photo.classList.toggle('phone');img.src=photo.href=phone?original.replace('.webp','-phone.webp'):original;btn.textContent=phone?'डेस्कटप हेर्नुहोस्':'मोबाइल हेर्नुहोस्'};
  photo.after(btn);
 });
 live.querySelector('.ed-red').onclick=()=>choose(current);
 live.onclose=()=>frame.removeAttribute('src');
 document.querySelectorAll('.ed [data-close]').forEach(b=>b.onclick=()=>b.closest('dialog').close());
 form.onsubmit=e=>{
  if(e.submitter?.name==='revert')return confirm('अघिल्लो डिजाइन फर्काउने हो? इम्पोर्टपछि बदलिएका ती सेटिङ पनि फर्किनेछन्।');
  return popup.open&&!!popup.querySelector('[data-part]:checked');
 };
 query.onkeydown=e=>{if(e.key==='Enter')e.preventDefault()};

 /* 3.5.1: मेनु दराज, ग्रिड/पूरा विवरण, टाँसिने टुलबार */
 const root=form.closest('.ed'), menu=$('#ed-menu'), scrim=document.querySelector('.ed-scrim'), grid=form.querySelector('.ed-grid');
 const setMenu=open=>{root.classList.toggle('ed-navopen',open);menu.setAttribute('aria-expanded',String(open));scrim.hidden=!open;if(open)document.querySelector('#ed-nav a')?.focus()};
 menu.onclick=()=>setMenu(!root.classList.contains('ed-navopen'));
 scrim.onclick=()=>setMenu(false);
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&root.classList.contains('ed-navopen')){setMenu(false);menu.focus()}});
 matchMedia('(min-width:1131px)').addEventListener('change',e=>{if(e.matches)setMenu(false)});
 const views=[...form.querySelectorAll('[data-view]')];
 const setView=v=>{grid.classList.toggle('is-compact',v==='grid');views.forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.view===v)));try{localStorage.setItem('bdn-demo-view',v)}catch(e){}};
 views.forEach(b=>b.onclick=()=>setView(b.dataset.view));
 let saved=null;try{saved=localStorage.getItem('bdn-demo-view')}catch(e){}
 setView(saved||'grid');
 const tools=form.querySelector('.ed-tools');
 if(tools&&'IntersectionObserver' in window){const mark=document.createElement('div');tools.before(mark);new IntersectionObserver(([en])=>tools.classList.toggle('is-stuck',!en.isIntersecting),{rootMargin:'-60px 0px 0px 0px'}).observe(mark)}
 $('#ed-night').onclick=()=>{const d=document.body.classList.toggle('bdn-dark');localStorage.setItem('bdn-admin-dark',d?'1':'0')};
 $('#ed-expand').onclick=()=>document.fullscreenElement?document.exitFullscreen():document.documentElement.requestFullscreen?.();
 const nav=$('#ed-nav-search'),links=[...document.querySelectorAll('.ed-shell nav a')];
 nav.oninput=()=>links.forEach(a=>a.hidden=!a.textContent.toLowerCase().includes(nav.value.trim().toLowerCase()));
 nav.onkeydown=e=>{if(e.key==='Enter')links.find(a=>!a.hidden)?.click();if(e.key==='Escape'){nav.value='';nav.oninput()}};
})();
