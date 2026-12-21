{
const WA='917010850889';
const $=s=>document.querySelector(s);
const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const inr=n=>'₹'+Number(n).toLocaleString('en-IN',{maximumFractionDigits:2});

const menu=$('#menu'),links=$('#links');
if(menu&&links){
menu.addEventListener('click',()=>{const o=links.classList.toggle('open');menu.setAttribute('aria-expanded',o)});
links.addEventListener('click',e=>{if(e.target.tagName==='A'){links.classList.remove('open');menu.setAttribute('aria-expanded','false')}});}
const JP=window.JP||{};
if($('#caps')){

const CAPS=[
 {t:'Industrial safety signage',img:'31269668',p:'Boards and posters for hazards, PPE, fire safety, exits and shop-floor culture.',l:['Hazard and prohibition boards','Night-glow exit signs','5S and Kaizen posters'],c:['Industrial safety boards','Safety posters']},
 {t:'Corporate identity',img:'32520161',p:'Stationery and identification that make every employee and letter look the part.',l:['Visiting cards in 15 finishes','Letterheads and certificates','ID cards, lanyards, stamps'],c:['Visiting cards','Letterheads','ID cards & lanyards','Pre-ink stamps','Certificates']},
 {t:'Labels and packaging',img:'32528449',p:'Product, packaging and industrial labels in paper, vinyl, metal and dome finishes.',l:['Waterproof and transparent labels','QR code and custom-shape stickers','Alphabet and number labels'],c:['Packaging labels','Industry labels']},
 {t:'Large format and branding',img:'31093634',p:'Indoor and outdoor graphics for storefronts, offices, vehicles and venues.',l:['Star flex, cloth and fabric banners','Wall, window and floor decals','Roll-up standees and cutouts'],c:['Banners','Branding stickers','Standees','Cutouts']},
 {t:'Events and recognition',img:'31093063',p:'Everything an event or ceremony needs, printed to the same standard.',l:['Name badges and button badges','Offset-printed flyers','Framed certificates'],c:['Event essentials']},
 {t:'Frames and personalised gifts',img:'31107732',p:'Corporate gifting and keepsakes, personalised with your photos and logo.',l:['Photo and LED photo frames','Mugs and photo calendars','Collages and mosaics'],c:['Photo frames','LED photo frames','Personalised gifts']}
];

let all=[],cat='All',shown=24;
const chips=$('#chips'),list=$('#list'),count=$('#count'),more=$('#moreBtn'),q=$('#q');

$('#caps').innerHTML=CAPS.map((c,i)=>`<article class="cap"><img src="${JP.img}p/${c.img}.webp" alt="" loading="lazy" width="520" height="292"><div><h3>${c.t}</h3><p>${c.p}</p><ul>${c.l.map(x=>`<li>${x}</li>`).join('')}</ul><a class="more-link" href="${esc((JP.cats||{})[c.c[0]]||'#catalogue')}">View products <svg width="16" height="16"><use href="#ar"/></svg></a></div></article>`).join('');

function counts(){const m={};all.forEach(p=>m[p.c]=(m[p.c]||0)+1);return Object.entries(m).sort((a,b)=>b[1]-a[1])}
function setCat(c){cat=c;shown=24;chips.querySelectorAll('.chip').forEach(b=>b.setAttribute('aria-pressed',b.dataset.c===c));render()}
function filtered(){const t=q.value.trim().toLowerCase();return all.filter(p=>(cat==='All'||p.c===cat)&&(!t||(p.n+' '+p.c+' '+p.sm).toLowerCase().includes(t)))}
function render(){
 const f=filtered();
 list.innerHTML=f.slice(0,shown).map(p=>`<a class="item" href="${esc(p.u)}"><img src="${esc(p.i)}" alt="" loading="lazy" width="520" height="520"><div><small>${esc(p.c)}</small><b>${esc(p.n)}</b><span>From <strong>${esc(inr(p.f))}</strong></span></div></a>`).join('');
 count.textContent=f.length?`Showing ${Math.min(shown,f.length)} of ${f.length} products`:'No products match. Try another word, or ask us for a custom job.';
 more.hidden=f.length<=shown;
}
chips.addEventListener('click',e=>{const b=e.target.closest('.chip');if(b)setCat(b.dataset.c)});
q.addEventListener('input',render);
more.addEventListener('click',()=>{shown+=24;render()});


(d=>{
 all=d;const cs=counts();
 chips.innerHTML=[['All',all.length],...cs].map(([c,n])=>`<button class="chip" type="button" data-c="${esc(c)}" aria-pressed="${c==='All'}">${esc(c)}<em>${n}</em></button>`).join('');
 const top=cs.slice(0,6),rest=all.length-top.reduce((a,b)=>a+b[1],0),mx=cs[0][1];
 $('#bars').innerHTML=[...top,['All other lines',rest]].map(([c,n])=>`<div class="bar${/afety/.test(c)?' hi':''}"><span>${esc(c)}</span><i><s style="width:${Math.min(100,n/Math.max(mx,rest)*100)}%"></s></i><b>${n}</b></div>`).join('');
 $('#f-cat').insertAdjacentHTML('beforeend',cs.map(([c])=>`<option>${esc(c)}</option>`).join('')+'<option>Something else</option>');
 
 render();
})(JP.products||[]);

const qf=$('#qf'),err=$('#ferr'),sent=$('#sent');
qf.addEventListener('submit',e=>{
 e.preventDefault();
 const v=id=>$(id).value.trim();
 const miss=[];if(!v('#f-name'))miss.push('your name');if(!/\d{7,}/.test(v('#f-ph').replace(/\D/g,'')))miss.push('a phone number');
 $('#f-name').setAttribute('aria-invalid',!v('#f-name'));$('#f-ph').setAttribute('aria-invalid',miss.includes('a phone number'));
 if(miss.length){err.textContent='Please add '+miss.join(' and ')+'.';sent.classList.remove('on');return}
 err.textContent='';
 const t=['Quote request for Jeevaa Process','Name: '+v('#f-name'),v('#f-co')&&'Company: '+v('#f-co'),'Phone: '+v('#f-ph'),v('#f-em')&&'Email: '+v('#f-em'),v('#f-cat')&&'Product line: '+v('#f-cat'),v('#f-qty')&&'Quantity: '+v('#f-qty'),v('#f-msg')&&'Details: '+v('#f-msg')].filter(Boolean).join('\n');
 $('#sumtxt').textContent=t;
 $('#waLink').href=`https://wa.me/${WA}?text=`+encodeURIComponent(t);
 $('#mailLink').href='mailto:jeevaprocess@gmail.com?subject='+encodeURIComponent('Quote request')+'&body='+encodeURIComponent(t);
 sent.classList.add('on');sent.focus();
});
$('#copyBtn').addEventListener('click',async e=>{try{await navigator.clipboard.writeText($('#sumtxt').textContent);e.target.textContent='Copied'}catch{e.target.textContent='Select the text above to copy'}});
}
}
