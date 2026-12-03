(function(){
  var ES=document.documentElement.lang==='es',EN=document.documentElement.lang==='en',LOC=ES?'es-ES':EN?'en-US':'fr-FR';
  var RM = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function(s,r){return (r||document).querySelector(s)}, $$ = function(s,r){return [].slice.call((r||document).querySelectorAll(s))};

  // Mobile menu
  var burger=$('#burger'), menu=$('#menu');
  burger.addEventListener('click',function(){var o=menu.classList.toggle('open');burger.setAttribute('aria-expanded',o)});
  $$('#menu a').forEach(function(a){a.addEventListener('click',function(){menu.classList.remove('open');burger.setAttribute('aria-expanded','false')})});

  // Tabs
  var tabs=$$('.tab');
  function openTab(key){
    tabs.forEach(function(t){var on=t.id==='t-'+key;t.setAttribute('aria-selected',on)});
    $$('.panel').forEach(function(p){var on=p.id==='p-'+key;p.classList.toggle('active',on);p.hidden=!on});
  }
  tabs.forEach(function(t){t.addEventListener('click',function(){openTab(t.id.slice(2))})});
  $$('[data-tab]').forEach(function(a){a.addEventListener('click',function(){openTab(a.getAttribute('data-tab'))})});

  // Reveal on scroll
  var io = 'IntersectionObserver' in window ? new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('in');io.unobserve(e.target)}})},{threshold:.12}) : null;
  $$('.reveal').forEach(function(el){io?io.observe(el):el.classList.add('in')});

  // Hero score animation
  function animateHero(){
    var ring=$('#heroRing'), num=$('#heroNum'), to=+ring.dataset.to, t0=null, dur=RM?1:1400;
    function tick(ts){t0=t0||ts;var k=Math.min((ts-t0)/dur,1),e=1-Math.pow(1-k,3),v=Math.round(to*e);ring.style.setProperty('--p',v);num.textContent=v;if(k<1)requestAnimationFrame(tick)}
    requestAnimationFrame(tick);
    $$('#heroMock .bar').forEach(function(b){var i=$('i',b),n=$('b',b),to=+n.dataset.n,s=null;
      i.style.width=to+'%';
      function t(ts){s=s||ts;var k=Math.min((ts-s)/dur,1);n.textContent=Math.round(to*(1-Math.pow(1-k,3)))+'%';if(k<1)requestAnimationFrame(t)}requestAnimationFrame(t)});
  }
  setTimeout(animateHero,250);

  // Counters
  var cio='IntersectionObserver' in window ? new IntersectionObserver(function(es){es.forEach(function(e){
    if(!e.isIntersecting)return;cio.unobserve(e.target);var el=e.target,to=+el.dataset.count,suf=el.dataset.suffix||'',s=null,dur=RM?1:1600;
    function t(ts){s=s||ts;var k=Math.min((ts-s)/dur,1),v=Math.round(to*(1-Math.pow(1-k,3)));el.textContent=v.toLocaleString(LOC)+suf;if(k<1)requestAnimationFrame(t)}requestAnimationFrame(t)})},{threshold:.4}) : null;
  $$('[data-count]').forEach(function(el){cio?cio.observe(el):el.textContent=(+el.dataset.count).toLocaleString(LOC)+(el.dataset.suffix||'')});

  // Form validation (client-side only, as before)
  var form=$('#accountForm'), btn=$('#submitBtn'), note=$('#submitNote');
  var req=$$('[required]',form);
  function valid(f){var v=f.value.trim(),ok=!!v;if(ok&&f.type==='email')ok=/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);if(ok&&f.type==='tel')ok=v.replace(/\D/g,'').length>=7;f.closest('.field').classList.toggle('bad',!ok);return ok}
  req.forEach(function(f){f.addEventListener('blur',function(){valid(f)});f.addEventListener('input',function(){if(f.closest('.field').classList.contains('bad'))valid(f)})});
  form.addEventListener('submit',function(e){
    e.preventDefault();if(btn.classList.contains('sending')||btn.classList.contains('sent'))return;
    var first=null;req.forEach(function(f){if(!valid(f)&&!first)first=f});
    if(first){first.focus();return}
    btn.classList.add('sending');btn.textContent=EN?'Sending…':ES?'Enviando…':'Envoi en cours…';
    setTimeout(function(){btn.classList.remove('sending');btn.classList.add('sent');btn.textContent=EN?'✓ Sent':ES?'✓ Enviada':'✓ Envoyée';note.classList.add('show')},RM?0:1100);
  });
})();

/* Minuteur : décompte animé de 60 à 20 minutes */
(function(){
  var box=document.querySelector('.timer'); if(!box) return;
  var num=box.querySelector('[data-timer]'), ring=box.querySelector('.fg');
  var C=119.4, FROM=60, TO=20, DUR=2800;
  function paint(v){num.textContent=Math.round(v);ring.style.strokeDashoffset=(C*(1-v/FROM)).toFixed(2)}
  if(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches){paint(TO);box.classList.add('run','done');return}
  paint(FROM);ring.style.transition='none';
  setTimeout(function(){
    box.classList.add('run');var t0=null;
    function step(ts){if(!t0)t0=ts;var k=Math.min((ts-t0)/DUR,1),e=1-Math.pow(1-k,3);paint(FROM-(FROM-TO)*e);
      if(k<1)requestAnimationFrame(step);else{ring.style.transition='';box.classList.add('done')}}
    requestAnimationFrame(step);
  },700);
})();

/* Carte couverture : survol / focus / clic d'un pôle ↔ étiquette sur la carte */
(function(){
  var chips=document.querySelectorAll('.cv-chip'); if(!chips.length) return;
  function set(i,on){var h=document.getElementById('cv-h'+i); if(h) h.classList.toggle('on',on)}
  chips.forEach(function(c){var i=c.getAttribute('data-h');
    c.addEventListener('mouseenter',function(){set(i,true)});
    c.addEventListener('mouseleave',function(){if(!c.classList.contains('on'))set(i,false)});
    c.addEventListener('focus',function(){set(i,true)});
    c.addEventListener('blur',function(){if(!c.classList.contains('on'))set(i,false)});
    c.addEventListener('click',function(){var on=!c.classList.contains('on');c.classList.toggle('on',on);set(i,on)});
  });
  document.querySelectorAll('.cv-map .hub').forEach(function(h){
    h.addEventListener('mouseenter',function(){h.classList.add('on')});
    h.addEventListener('mouseleave',function(){var c=document.querySelector('.cv-chip[data-h="'+h.id.slice(4)+'"]');if(!c||!c.classList.contains('on'))h.classList.remove('on')});
  });
})();
