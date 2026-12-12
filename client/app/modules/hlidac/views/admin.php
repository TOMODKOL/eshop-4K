<?php
/** @var ?array $data @var array $volby @var array $prec @var array $zpr */
$J = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
$pick = fn(array $rows, array $keys) => array_map(fn($r) => array_intersect_key($r, array_flip($keys)), $rows);
?>
<style>

#hl .hd{display:flex;flex-wrap:wrap;gap:6px 16px;align-items:flex-end;justify-content:space-between}
#hl .meta{color:var(--muted);font-size:13px}
#hl .bar{display:flex;flex-wrap:wrap;gap:8px;align-items:center}
#hl .seg{display:inline-flex;background:var(--chip);border-radius:999px;padding:3px}
#hl .seg button{border:0;background:none;padding:8px 16px;border-radius:999px;min-height:40px;cursor:pointer;font:inherit;font-size:14px}
#hl .seg button[aria-pressed=true]{background:#fff;box-shadow:0 1px 2px #0002;font-weight:700}
#hl .bar select,#hl .bar input[type=search]{min-height:44px;border:1px solid var(--line);background:#fff;border-radius:var(--r-ctl);padding:0 12px;font:inherit;font-size:16px}
#hl .bar input[type=search]{flex:1 1 200px}
#hl .bar label{display:inline-flex;gap:8px;align-items:center;min-height:44px;cursor:pointer;font-size:14px}
#hl .go{margin-left:auto;border:0;background:var(--yel);color:var(--ink);border-radius:var(--r-ctl);padding:0 16px;min-height:44px;font:inherit;font-weight:700;cursor:pointer;white-space:nowrap}
#hl .go:disabled{background:var(--off);color:var(--muted);cursor:default}
#hl .note{background:var(--yel-soft);border-left:4px solid var(--yel);padding:12px 14px;border-radius:var(--r-ctl);font-size:14px}
#hl .note button{border:1px solid var(--ink);background:#fff;border-radius:8px;padding:4px 10px;font:inherit;font-size:13px;cursor:pointer;margin-left:6px}
#hl .empty{background:#fff;border:1px dashed var(--line);border-radius:var(--r-card);padding:26px;text-align:center;color:var(--muted)}
#hl .grp{background:#fff;border-radius:var(--r-card);overflow:hidden}
#hl .grp>summary{list-style:none;cursor:pointer;display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center;padding:14px 16px}
#hl .grp>summary::-webkit-details-marker{display:none}
#hl .grp h2{margin:0;font-family:"FK Screamer",Impact,sans-serif;font-weight:400;font-size:28px;line-height:1;flex:1 1 200px}
#hl .cnt{color:var(--muted);font-size:13px}
#hl .bulk{display:flex;gap:6px;flex-wrap:wrap;padding:0 16px 12px;align-items:center}
#hl .bulk span{color:var(--muted);font-size:13px}
#hl .it{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px 16px;padding:12px 16px;border-top:1px solid var(--line2);align-items:center}
#hl .it .nm{font-weight:700}
#hl .it .nm a{color:inherit}
#hl .it .sub{color:var(--muted);font-size:13px;display:flex;flex-wrap:wrap;gap:4px 14px;margin-top:2px}
#hl .it .sub b{color:var(--ink);white-space:nowrap}
#hl .it .sub a.wl{color:var(--green);font-weight:700;white-space:nowrap}
#hl .it.done .nm{color:var(--muted)}
#hl .ch{display:inline-flex;gap:4px;flex-wrap:wrap;justify-content:flex-end}
#hl .ch button{border:1px solid var(--line);background:#fff;border-radius:var(--r-ctl);padding:7px 12px;min-height:40px;cursor:pointer;font:inherit;font-size:14px;white-space:nowrap}
#hl .ch button:hover{border-color:var(--ink)}
#hl .ch button[aria-pressed=true][data-v=web]{background:var(--green);color:#fff;border-color:var(--green)}
#hl .ch button[aria-pressed=true][data-v=opravit]{background:var(--yel);border-color:var(--yel)}
#hl .ch button[aria-pressed=true][data-v=nechat]{background:var(--red);color:#fff;border-color:var(--red)}
#hl .ch button[data-bulk=web]{border-color:var(--green);color:var(--green)}
#hl .ch button[data-bulk=nechat]{border-color:var(--red);color:var(--red)}
#hl .day{background:#fff;border-radius:var(--r-card);overflow:hidden}
#hl .day .dh{display:flex;flex-wrap:wrap;gap:8px 12px;align-items:center;padding:14px 16px}
#hl .day h2{margin:0;font-family:"FK Screamer",Impact,sans-serif;font-weight:400;font-size:26px;line-height:1;flex:1 1 auto}
#hl .day .dh button{border:1px solid var(--line);background:#fff;border-radius:var(--r-ctl);padding:7px 12px;min-height:40px;cursor:pointer;font:inherit;font-size:14px}
#hl table{width:100%;border-collapse:collapse;font-size:14px}
#hl th,#hl td{padding:10px 12px;text-align:left;border-top:1px solid var(--line2);vertical-align:middle}
#hl thead th{font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--muted);background:var(--soft)}
#hl td.num,#hl th.num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
#hl td .kod{color:var(--muted);font-size:12px}
#hl .up{color:var(--red);font-weight:700}#hl .down{color:var(--green);font-weight:700}
#hl .pr{font-family:"FK Screamer",Impact,sans-serif;font-weight:400;font-size:20px;letter-spacing:.01em}
#hl .sub b.m{font-family:"FK Screamer",Impact,sans-serif;font-weight:400;font-size:17px;letter-spacing:.01em}
#hl td.ck input{width:24px;height:24px;accent-color:var(--ink);cursor:pointer}
#hl tr.done td{color:var(--muted)}
#hl button:focus-visible,#hl a:focus-visible,#hl input:focus-visible,#hl select:focus-visible,#hl summary:focus-visible{outline:3px solid var(--yel);outline-offset:2px}
@media(max-width:640px){#hl .it{grid-template-columns:minmax(0,1fr)}#hl .ch{justify-content:flex-start}#hl .go{margin-left:0}
 #hl .stack thead{display:none}#hl .stack tr{display:grid;padding-block:8px;border-top:1px solid var(--line2)}#hl .stack td{display:flow-root;border:0;padding:3px 12px 3px 8.5em;text-align:start}#hl .stack td::before{content:attr(data-l);float:left;width:7.5em;margin-left:-7.8em;color:var(--muted);font-size:12px}}
</style>
<div class="col wide" id="hl">
  <div class="hd">
    <?= claim('HLÍDAJÍ') ?>
    <span class="meta" id="meta"><?= $data ? 'Data z ' . e(date_cz((string) ($data['vytvoreno'] ?? ''), true)) : 'Zatím žádná data z hlídače.' ?></span>
  </div>
  <div class="tabs" role="navigation" aria-label="Části">
    <a href="#novinky" id="t-novinky">Novinky ve feedech<span class="n" id="n-novinky">–</span></a>
    <a href="#ceny" id="t-ceny">Změny cen<span class="n" id="n-ceny">–</span></a>
  </div>

  <section id="v-novinky" style="display:flex;flex-direction:column;gap:12px">
    <div class="bar">
      <div class="seg" role="group" aria-label="Které značky">
        <button type="button" data-f="zaj" aria-pressed="true">Značky na webu</button>
        <button type="button" data-f="vse" aria-pressed="false">Všechny značky</button>
      </div>
      <select id="f-zdroj" aria-label="Dodavatel"><option value="">Všichni dodavatelé</option></select>
      <input type="search" id="f-hledat" placeholder="Hledat značku nebo název…" aria-label="Hledat">
      <select id="f-stav" aria-label="Stav"><option value="nove">K rozhodnutí</option><option value="ceka">Vybrané, nehotové</option><option value="hotovo">Hotové</option><option value="vse">Vše</option></select>
      <button type="button" class="go" id="b-zprac" disabled>Zpracovat výběr</button>
    </div>
    <div class="card" id="zprac-box" style="gap:8px;padding:14px 16px">
      <label for="zprac-pozn" style="font-weight:700;font-size:14px">Poznámka pro Otíka <span style="font-weight:400;color:var(--muted)">(nepovinné – zvláštní pokyny ke zpracování)</span></label>
      <textarea id="zprac-pozn" rows="2" maxlength="2000" placeholder="Např. „Cannondale kola dej do kategorie Silniční, fotky z webu výrobce“" style="width:100%;font:inherit;font-size:14px;padding:8px 10px;border:1px solid var(--line,#ddd);border-radius:8px;resize:vertical"></textarea>
      <span class="hint" id="zprac-stav" style="font-size:13px">Tlačítkem „Zpracovat výběr“ pošlete výběr Otíkovi. Do 5 minut začne a stav se u výrobků bude průběžně měnit.</span>
      <div id="zprac-chat" style="display:none"></div>
      <ol id="zprac-prubeh" style="margin:2px 0 0;padding-left:0;list-style:none;font-size:13px;line-height:1.5;max-height:260px;overflow:auto;display:none"></ol>
    </div>
    <div id="nov-info"></div>
    <div id="nov-seznam" style="display:flex;flex-direction:column;gap:12px"></div>
  </section>

  <section id="v-ceny" hidden style="flex-direction:column;gap:12px">
    <div class="bar">
      <div class="seg" role="group" aria-label="Které karty">
        <button type="button" data-c="vse" aria-pressed="true">Všechny změny</button>
        <button type="button" data-c="sklad" aria-pressed="false">Jen skladem</button>
      </div>
      <input type="search" id="c-hledat" placeholder="Hledat kód nebo název…" aria-label="Hledat">
      <label><input type="checkbox" id="c-preceneno"> Ukázat i přeceněné</label>
    </div>
    <div id="cen-info"></div>
    <div id="cen-seznam" style="display:flex;flex-direction:column;gap:12px"></div>
  </section>

  <p class="hint">Data připravuje každé ráno Otík z feedů dodavatelů a z Pohody. Volby se ukládají hned a vidí je všichni kolegové s přístupem k Hlídači.</p>
</div>
<script type="application/json" id="hl-data"><?= json_encode($data, $J) ?></script>
<script type="application/json" id="hl-volby"><?= json_encode((object) $pick($volby, ['v', 'kdo', 'kdy']), $J) ?></script>
<script type="application/json" id="hl-prec"><?= json_encode((object) $pick($prec, ['kdo', 'kdy']), $J) ?></script>
<script type="application/json" id="hl-poz"><?= json_encode($poz ?? null, $J) ?></script>
<script type="application/json" id="hl-zpr"><?= json_encode((object) $pick($zpr, ['stav', 'kdo', 'pozn', 'karta', 'url', 'kdy']), $J) ?></script>
<script>
{
const $=s=>document.querySelector(s);
const J=id=>{try{return JSON.parse(document.getElementById(id).textContent)||{}}catch(e){return {}}};
const D=J('hl-data');D.novinky=D.novinky||[];D.zmeny=D.zmeny||[];
let volby=J('hl-volby'),prec=J('hl-prec'),zpr=J('hl-zpr'),poz=J('hl-poz');
const CSRF=<?= json_encode(\App\Core\Session::csrf()) ?>;
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const kc=n=>Math.round(Number(n)||0).toLocaleString('cs-CZ')+' Kč';
function pozStav(){const el=document.getElementById('zprac-stav'),ol=document.getElementById('zprac-prubeh');if(!el||!poz||!poz.kdo)return;
  const t=x=>esc(String(x||'').slice(11,16)),pz=poz.pozn?' Poznámka: „'+esc(poz.pozn)+'“':'';
  if(!poz.prevzato)el.innerHTML=`<b>Čeká na Otíka</b> – poslal ${esc(poz.kdo)} v ${t(poz.kdy)}, začne do 5 minut.${pz}`;
  else if(!poz.konec)el.innerHTML=`<b>Otík pracuje</b> od ${t(poz.prevzato)} (poslal ${esc(poz.kdo)}).${pz}`;
  else el.innerHTML=`<b>Otík dokončil</b> v ${t(poz.konec)} (poslal ${esc(poz.kdo)} v ${t(poz.kdy)})${poz.vysledek?': '+esc(poz.vysledek):'.'} Co nezvládl (např. fotky z robota), dokončí plánovaný běh v 10:52 nebo 14:52.${pz}`;
  const pr=Array.isArray(poz.prubeh)?poz.prubeh:[];
  ol.style.display=pr.length?'block':'none';
  ol.innerHTML=pr.map(x=>`<li style="display:flex;gap:10px;padding:3px 0;border-top:1px solid var(--line,#eee)"><span style="color:var(--muted);font-variant-numeric:tabular-nums;flex:none">${t(x.kdy)}</span><span>${esc(x.text)}</span></li>`).join('');
  ol.scrollTop=ol.scrollHeight;
  const ch=Array.isArray(poz.chat)?poz.chat:[],cb=document.getElementById('zprac-chat');
  cb.style.display=ch.length?'block':'none';
  cb.innerHTML=ch.length?`<div style="border:2px solid #ffc524;border-radius:10px;padding:10px 12px;margin-top:4px;background:#fffbea">
    <b style="font-size:14px">Tohle Otík na KANCL neudělá – potřebuje obrazovku</b>
    <div class="hint" style="font-size:12px;margin:2px 0 6px">Zkopírujte zadání do chatu s Claudem, který má přístup ke KANCL (nebo počkejte na plánovaný běh v 10:52 / 14:52).</div>
    ${ch.map((x,i)=>`<div style="display:flex;gap:8px;align-items:flex-start;margin-top:6px"><pre style="flex:1;margin:0;white-space:pre-wrap;font-family:inherit;font-size:13px;line-height:1.45;background:#fff;border:1px solid var(--line,#e4e4e0);border-radius:6px;padding:6px 8px">${esc(x.text)}</pre><button type="button" class="go" data-chat="${i}" style="flex:none">Kopírovat</button></div>`).join('')}</div>`:''}
document.addEventListener('click',async e=>{const b=e.target.closest&&e.target.closest('[data-chat]');if(!b)return;
  const x=(poz.chat||[])[+b.dataset.chat];if(!x)return;try{await navigator.clipboard.writeText(x.text);b.textContent='Zkopírováno'}catch(err){b.textContent='Označte text'}
  setTimeout(()=>{b.textContent='Kopírovat'},2500)});
// během zpracování obnovovat průběh i stavy výrobků každých 15 s
setInterval(async()=>{if((poz&&poz.konec&&Date.now()-new Date(String(poz.konec).replace(' ','T')).getTime()>120000)||document.hidden)return;
  try{const r=await fetch('<?= url('/admin/hlidac/pozadavek') ?>',{credentials:'same-origin',cache:'no-store'});const j=await r.json();
    if(j.ok){poz=j.pozadavek||{};zpr=j.zpr||zpr;pozStav();rNov()}}catch(e){}},15000);
setTimeout(pozStav,0);
const dt=s=>{if(!s)return '';const [y,m,d]=String(s).slice(0,10).split('-');return `${+d}. ${+m}. ${y}`};
const sid=k=>String(k).replace(/[^A-Za-z0-9_-]/g,'_').slice(0,140);
const VOL=[['web','Na web'],['opravit','Jen opravit'],['nechat','Nechat']];
const VT={web:'Na web',opravit:'Jen opravit'};
const ZS={rozpracovano:['Rozpracováno','todo'],hotovo:['Hotovo','ok'],problem:['Problém','bad']};
const st={f:'zaj',zdroj:'',q:'',vs:'nove',c:'vse',cq:'',cp:false};
const info=(sel,h)=>{$(sel).innerHTML=h?`<div class="note">${h}</div>`:''};

async function post(url,body){
  const f=new URLSearchParams();f.append('_csrf',CSRF);
  for(const [k,v] of Object.entries(body)){if(Array.isArray(v))v.forEach(x=>f.append(k+'[]',x));else f.append(k,v)}
  const r=await fetch(url,{method:'POST',body:f,credentials:'same-origin',headers:{'Accept':'application/json'}});
  if(!r.ok)throw new Error(r.status);return r.json();
}
const stTag=id=>{const z=zpr[id];if(!z||!ZS[z.stav])return '<span class="tb">Čeká na zpracování</span>';const [t,c]=ZS[z.stav];return `<span class="tb ${c}">${t}${z.kdo?' · '+esc(z.kdo):''}</span>`};
const zs=x=>{const o=volby[sid(x.k)];if(!o)return 'nove';if(!VT[o.v])return 'nechat';return zpr[sid(x.k)]?.stav==='hotovo'?'hotovo':'ceka'};
const odkaz=x=>/^https:\/\//.test(x.u||'')?x.u:(x.z==='Aspire'&&String(x.k).includes('|')?'https://cyklo.aspire.cz/Katalog/Hledat?hledatText='+encodeURIComponent(x.k.split('|')[1]):x.z==='BikeBrothers'&&/\|BB0*\d+$/.test(x.k)?'https://b2b.bikebrothers.cz/produkt-p'+parseInt(x.k.split('|')[1].replace(/\D/g,''),10)+'/':'');
const plural=(n,a,b,c)=>n===1?a:n>1&&n<5?b:c;

function rNov(){
  const vse=D.novinky,ot=vse.filter(x=>!volby[sid(x.k)]);
  $('#n-novinky').textContent=ot.filter(x=>x.zaj).length+' / '+ot.length;
  const nc=vse.filter(x=>zs(x)==='ceka').length;
  $('#f-stav').options[1].textContent='Vybrané, nehotové ('+nc+')';
  const bz=$('#b-zprac');bz.textContent=nc?'Zpracovat výběr ('+nc+')':'Nic ke zpracování';bz.disabled=!nc;
  if(!vse.length){$('#nov-seznam').innerHTML=`<div class="empty">${D.zakladFeedu?.length?'Základ feedů je uložený ('+esc(D.zakladFeedu.join(', '))+'). Nové výrobky se tu ukážou od dalšího ranního porovnání.':'Zatím žádná data z feedů.'}</div>`;return}
  const L=vse.filter(x=>(st.f==='vse'||x.zaj||st.vs!=='nove')&&(!st.zdroj||x.z===st.zdroj)&&(!st.q||(x.zn+' '+x.n+' '+x.t).toLowerCase().includes(st.q))&&(st.vs==='vse'||zs(x)===st.vs));
  if(!L.length){$('#nov-seznam').innerHTML=`<div class="empty">${st.vs==='ceka'?'Vše vybrané je zpracované.':st.vs==='hotovo'?'Zatím nic hotového.':st.f==='zaj'&&ot.length?'U značek, které máte na webu, není nic k rozhodnutí. Ostatní značky najdete pod „Všechny značky“.':'Nic k rozhodnutí.'}</div>`;return}
  const g=new Map();for(const x of L){const k=x.zn||'Bez značky';if(!g.has(k))g.set(k,[]);g.get(k).push(x)}
  const gs=[...g.entries()].sort((a,b)=>(b[1][0].zaj-a[1][0].zaj)||(b[1].length-a[1].length)||a[0].localeCompare(b[0],'cs'));
  $('#nov-seznam').innerHTML=gs.map(([zn,a],gi)=>{
    const zdr=[...new Set(a.map(x=>x.z))].join(', ');
    return `<details class="grp" ${gi<8||a[0].zaj?'open':''}><summary><h2>${esc(zn)}</h2>${a[0].zaj?'<span class="tb ink">značka na webu</span>':''}<span class="cnt">${a.length} ${plural(a.length,'výrobek','výrobky','výrobků')} · ${esc(zdr)}</span></summary>
    <div class="bulk"><span>Celá značka:</span>${VOL.map(([v,t])=>`<div class="ch"><button type="button" data-bulk="${v}">${t}</button></div>`).join('')}</div>
    ${a.map(x=>{const id=sid(x.k),o=volby[id],v=o?.v||'',url=odkaz(x),z=zpr[id]||{};
      const wu=/^https:\/\/www\.4kluciodkol\.cz\//.test(z.url||'')?z.url:(/^\d+$/.test(String(z.karta||''))?'https://www.4kluciodkol.cz/x-p'+z.karta:'');
      return `<div class="it${v?' done':''}" data-k="${esc(x.k)}"><div><div class="nm">${url?`<a href="${esc(url)}" target="_blank" rel="noopener">${esc(x.n)}</a>`:esc(x.n)}</div>
      <div class="sub">${x.t?`<span>${esc(x.t)}</span>`:''}${x.m?`<span>MOC <b>${kc(x.m)}</b></span>`:''}<span>u dodavatele <b>${esc(x.s)} ks</b></span>${x.v>1?`<span>${esc(x.v)} variant</span>`:''}<span>${esc(x.z)} · od ${dt(x.d)}</span>${x.mame?`<span class="tb ok">${x.web?'máme kartu na webu':'máme kartu (ID '+esc(x.mame)+')'}</span>`:''}${v?`<span>volba: ${esc(o.kdo||'')}</span>`:''}${v&&v!=='nechat'?stTag(id):''}</div>
      ${v&&(z.pozn||wu)?`<div class="sub">${z.pozn?`<span>${esc(z.pozn)}</span>`:''}${wu?`<a class="wl" href="${esc(wu)}" target="_blank" rel="noopener">Zobrazit na webu →</a>`:''}</div>`:''}</div>
      <div class="ch">${VOL.map(([vv,t])=>`<button type="button" data-v="${vv}" aria-pressed="${v===vv}">${t}</button>`).join('')}</div></div>`}).join('')}</details>`}).join('');
}
function rCen(){
  const ot=D.zmeny.filter(x=>!prec[sid(x.d+'_'+x.id)]);
  $('#n-ceny').textContent=ot.length;
  if(!D.zmeny.length){$('#cen-seznam').innerHTML='<div class="empty">Zatím žádná změna Prodejní ceny. Porovnává se každé ráno s předchozím dnem.</div>';return}
  const L=D.zmeny.filter(x=>(st.c==='vse'||x.st>0)&&(!st.cq||(x.kod+' '+x.n).toLowerCase().includes(st.cq))&&(st.cp||!prec[sid(x.d+'_'+x.id)]));
  if(!L.length){$('#cen-seznam').innerHTML='<div class="empty">Vše přeceněno.</div>';return}
  const g=new Map();for(const x of L){if(!g.has(x.d))g.set(x.d,[]);g.get(x.d).push(x)}
  $('#cen-seznam').innerHTML=[...g.entries()].sort((a,b)=>b[0].localeCompare(a[0])).map(([d,a])=>`<div class="day"><div class="dh"><h2>${dt(d)}</h2><span class="cnt">${a.length} ${plural(a.length,'karta','karty','karet')}, skladem ${a.filter(x=>x.st>0).length}</span><button type="button" data-all="${esc(d)}">Vše za den přeceněno</button></div>
  <div class="scroll"><table class="stack"><thead><tr><th>Karta</th><th>Sklad</th><th class="num">Kusů</th><th class="num">Prodejní dřív</th><th class="num">Prodejní teď</th><th class="num">Běžná</th><th>Přeceněno</th></tr></thead><tbody>
  ${a.sort((p,q)=>(q.st>0)-(p.st>0)||String(p.n).localeCompare(String(q.n),'cs')).map(x=>{const k=sid(x.d+'_'+x.id),ok=!!prec[k],r=x.p1-x.p0,pc=x.p0?Math.round(r/x.p0*100):0;
    return `<tr class="${ok?'done':''}"><td data-l="Karta">${esc(x.n)}<div class="kod">${esc(x.kod)} · ID ${esc(x.id)}</div></td><td data-l="Sklad">${esc(x.sk)}</td><td class="num" data-l="Kusů">${esc(x.st)}</td><td class="num" data-l="Prodejní dřív">${kc(x.p0)}</td><td class="num" data-l="Prodejní teď"><span class="pr ${r>0?'up':'down'}">${kc(x.p1)}</span> <small>(${r>0?'+':''}${pc} %)</small></td><td class="num" data-l="Běžná">${kc(x.b)}${x.b<x.p1-0.5?' <span class="tb bad" title="Běžná je nižší než nová Prodejní – po slevnění by se sleva neukázala">nižší</span>':''}</td><td class="ck" data-l="Přeceněno"><input type="checkbox" data-pk="${esc(k)}" ${ok?'checked':''} aria-label="Přeceněno ${esc(x.n)}">${ok&&prec[k].kdo?` <small>${esc(prec[k].kdo)}</small>`:''}</td></tr>`}).join('')}</tbody></table></div></div>`).join('');
}
function render(){const h=location.hash==='#ceny'?'ceny':'novinky';
  $('#v-novinky').hidden=h!=='novinky';$('#v-novinky').style.display=h==='novinky'?'flex':'none';
  $('#v-ceny').hidden=h!=='ceny';$('#v-ceny').style.display=h==='ceny'?'flex':'none';
  for(const k of ['novinky','ceny']){const t=$('#t-'+k);if(k===h)t.setAttribute('aria-current','page');else t.removeAttribute('aria-current')}
  rNov();rCen()}

const ME=<?= json_encode((string) (\App\Core\Auth::user()['name'] ?? '')) ?>;
async function uloz(ks,v){
  try{await post('<?= url('/admin/hlidac/volba') ?>',{ks,v});
    for(const k of ks){const id=sid(k);if(v)volby[id]={v,kdo:ME};else delete volby[id]}info('#nov-info','');
  }catch(e){info('#nov-info','Uložení se nepovedlo. Obnovte stránku a zkuste to znovu.')}
}
async function ulozC(ids,ok){
  try{await post('<?= url('/admin/hlidac/preceneno') ?>',{ids,ok:ok?'1':'0'});
    for(const id of ids){if(ok)prec[id]={kdo:ME};else delete prec[id]}info('#cen-info','');
  }catch(e){info('#cen-info','Uložení se nepovedlo. Obnovte stránku a zkuste to znovu.')}
}
$('#v-novinky').addEventListener('click',async e=>{
  const b=e.target.closest('button');if(!b)return;
  if(b.dataset.f){st.f=b.dataset.f;document.querySelectorAll('[data-f]').forEach(x=>x.setAttribute('aria-pressed',x===b));rNov();return}
  if(b.dataset.v){const k=b.closest('.it').dataset.k,cur=volby[sid(k)]?.v;await uloz([k],cur===b.dataset.v?'':b.dataset.v);rNov();return}
  if(b.dataset.bulk){const ks=[...b.closest('.grp').querySelectorAll('.it')].map(i=>i.dataset.k);await uloz(ks,b.dataset.bulk);rNov();return}
  if(b.id==='b-zprac'){
    b.disabled=true;
    try{const r=await post('<?= url('/admin/hlidac/zpracovat') ?>',{pozn:$('#zprac-pozn').value});poz=r.pozadavek;$('#zprac-pozn').value='';pozStav();
      info('#nov-info','Odesláno. Otík začne do 5 minut – stav se u výrobků bude průběžně měnit. Stránku můžete zavřít.')}
    catch(err){info('#nov-info','Odeslání se nepovedlo. Obnovte stránku a zkuste to znovu.')}
    rNov()}
});
$('#v-ceny').addEventListener('click',async e=>{
  const b=e.target.closest('button');if(!b)return;
  if(b.dataset.c){st.c=b.dataset.c;document.querySelectorAll('[data-c]').forEach(x=>x.setAttribute('aria-pressed',x===b));rCen();return}
  if(b.dataset.all){const ids=D.zmeny.filter(z=>z.d===b.dataset.all).map(x=>sid(x.d+'_'+x.id)).filter(k=>!prec[k]);if(ids.length)await ulozC(ids,true);rCen()}
});
$('#v-ceny').addEventListener('change',async e=>{const c=e.target.closest('input[data-pk]');if(c){await ulozC([c.dataset.pk],c.checked);rCen()}});
$('#f-zdroj').addEventListener('change',e=>{st.zdroj=e.target.value;rNov()});
$('#f-hledat').addEventListener('input',e=>{st.q=e.target.value.trim().toLowerCase();rNov()});
$('#f-stav').addEventListener('change',e=>{st.vs=e.target.value;rNov()});
$('#c-hledat').addEventListener('input',e=>{st.cq=e.target.value.trim().toLowerCase();rCen()});
$('#c-preceneno').addEventListener('change',e=>{st.cp=e.target.checked;rCen()});
addEventListener('hashchange',render);
const zd=[...new Set(D.novinky.map(x=>x.z))].sort();
$('#f-zdroj').insertAdjacentHTML('beforeend',zd.map(z=>`<option value="${esc(z)}">${esc(z)}</option>`).join(''));
render();
}
</script>
