<?php
/** @var ?array $data */
$J = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
?>
<style>
#uk{gap:16px}
#uk #uk-obsah{display:flex;flex-direction:column;gap:14px}
#uk .hd{display:flex;flex-wrap:wrap;gap:6px 16px;align-items:flex-end;justify-content:space-between}
#uk .meta{color:var(--muted);font-size:13px}
#uk .meta.stare{color:var(--red);font-weight:700}
#uk h2{margin:0;font-family:"FK Screamer",Impact,sans-serif;font-weight:400;font-size:26px;line-height:1;letter-spacing:.01em}
#uk .sec{display:flex;flex-direction:column;gap:10px}
#uk .sec>.sh{display:flex;align-items:baseline;gap:10px;flex-wrap:wrap}
#uk .sec>.sh .cnt{color:var(--muted);font-size:13px}
#uk .ukol{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:4px 12px;align-items:start;padding:12px 0;border-top:1px solid var(--line2)}
#uk .ukol:first-of-type{border-top:0}
#uk .ukol .p{width:10px;height:10px;border-radius:50%;margin-top:6px;background:var(--line)}
#uk .ukol .p.p4{background:var(--red)}#uk .ukol .p.p3{background:#e8a33d}#uk .ukol .p.p2{background:#4a7fd1}
#uk .ukol a.n{font-weight:700;color:var(--ink);text-decoration:none}
#uk .ukol a.n:hover{text-decoration:underline}
#uk .ukol .d{color:var(--text);font-size:13px;line-height:1.45;grid-column:2;margin-top:2px}
#uk .ukol .t{font-size:12px;font-weight:700;white-space:nowrap;color:var(--muted)}
#uk .ukol .t.po{color:var(--red)}#uk .ukol .t.dnes{color:var(--ink)}
#uk details>summary{cursor:pointer;color:var(--muted);font-size:14px;padding:6px 0;list-style:none}
#uk details>summary::-webkit-details-marker{display:none}
#uk details>summary::before{content:'▸ '}#uk details[open]>summary::before{content:'▾ '}
#uk .grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:12px}
#uk .num{display:flex;flex-direction:column;gap:2px;background:var(--soft);border-radius:var(--r-ctl);padding:12px 14px}
#uk .num b{font-family:"FK Screamer",Impact,sans-serif;font-weight:400;font-size:40px;line-height:1}
#uk .num span{font-size:13px;color:var(--muted)}
#uk .num.todo{background:var(--yel-soft)}
#uk .banka{display:flex;flex-direction:column;gap:6px;border:1px solid var(--line);border-radius:var(--r-card);padding:14px;background:#fff}
#uk .banka .bh{display:flex;justify-content:space-between;gap:8px;align-items:center}
#uk .banka .bh b{font-size:16px}
#uk .banka .bt{font-size:13px;color:var(--text);line-height:1.45}
#uk .banka .bs{font-size:12px;color:var(--muted)}
#uk .banka.todo{border-color:var(--yel);box-shadow:inset 0 0 0 1px var(--yel)}
#uk .banka.bad{border-color:var(--red);box-shadow:inset 0 0 0 1px var(--red)}
#uk .tb.bad{background:#fdecea;color:var(--red)}
#uk .row{padding:10px 0;border-top:1px solid var(--line2);font-size:14px;line-height:1.45}
#uk .row:first-of-type{border-top:0}
#uk .row .mut{color:var(--muted);font-size:12px}
#uk .empty{color:var(--muted);font-size:14px;margin:0}
#uk .ok-all{display:flex;gap:10px;align-items:center;font-weight:700;color:var(--green)}
#uk a:focus-visible,#uk summary:focus-visible{outline:3px solid var(--yel);outline-offset:2px}
@media(max-width:640px){#uk .ukol{grid-template-columns:auto minmax(0,1fr)}#uk .ukol .t{grid-column:2}}
</style>
<div class="col wide" id="uk">
  <div class="hd">
    <?= claim('ŘEŠÍ') ?>
    <span class="meta" id="uk-cas" aria-live="polite"></span>
  </div>
  <div id="uk-obsah"></div>
</div>
<script type="application/json" id="uk-data"><?= json_encode($data, $J) ?></script>
<script>
(function () {
  'use strict';
  var URL_DATA = <?= json_encode(url('/admin/ukoly/data')) ?>;
  var data = JSON.parse(document.getElementById('uk-data').textContent);
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var pad = function (n) { return (n < 10 ? '0' : '') + n; };
  var dnesD = function () { var d = new Date(); return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
  var dm = function (iso) { if (!iso) return ''; var p = iso.slice(0, 10).split('-'); return (+p[2]) + '. ' + (+p[1]) + '.'; };
  var cas = function (iso) { return iso && iso.length > 15 ? iso.slice(11, 16) : ''; };
  var kdy = function (iso) { if (!iso) return '—'; return (iso.slice(0, 10) === dnesD() ? 'dnes' : dm(iso)) + (cas(iso) ? ' ' + cas(iso) : ''); };
  var pracDnyZpet = function (iso) { // kolik pracovních dnů od data do dneška
    if (!iso) return 99; var d = new Date(iso.slice(0, 10) + 'T12:00:00'), t = new Date(dnesD() + 'T12:00:00'), n = 0;
    while (d < t) { d.setDate(d.getDate() + 1); if (d.getDay() % 6) n++; } return n;
  };
  function ukoly(d) { return (d && d.todoist) || []; }
  function najdi(re) { return ukoly(data).filter(function (t) { return re.test(t.nazev); }); }
  function ukol(t) {
    var dn = dnesD(), tc = !t.termin ? '' : t.termin < dn ? 'po' : t.termin === dn ? 'dnes' : '';
    var tt = !t.termin ? 'bez termínu' : t.termin < dn ? 'po termínu (' + dm(t.termin) + ')' : t.termin === dn ? 'dnes' : dm(t.termin);
    return '<div class="ukol"><span class="p p' + (t.priorita || 1) + '" title="Priorita ' + (5 - (t.priorita || 1)) + '"></span>' +
      '<a class="n" href="https://app.todoist.com/app/task/' + encodeURIComponent(t.id) + '" target="_blank" rel="noopener">' + esc(t.nazev) + '</a>' +
      '<span class="t ' + tc + '">' + tt + (t.komentare ? ' · 💬 ' + t.komentare : '') + '</span>' +
      (t.popis ? '<div class="d">' + esc(t.popis) + '</div>' : '') + '</div>';
  }
  // „2026-12-08 06:43 – výpisy v Pohodě…“ → „Výpisy v Pohodě… (ověřeno 8. 12. 6:43)“
  function hezky(t) {
    var m = /^(\d{4}-\d{2}-\d{2})(?: (\d{2}:\d{2}))? [–-] (.*)$/.exec(t || '');
    if (!m) return esc(t);
    var x = m[3].charAt(0).toUpperCase() + m[3].slice(1);
    return esc(x) + ' <span class="bs">(ověřeno ' + (m[1] === dnesD() ? 'dnes' : dm(m[1])) + (m[2] ? ' ' + m[2] : '') + ')</span>';
  }
  function banky() {
    var b = (data && data.banky) || {}, dn = dnesD(), h = new Date().getHours(), out = [];
    function karta(nazev, o, stav, txt, ceka) {
      var tone = ceka.length ? 'todo' : stav;
      var badge = ceka.length ? '<span class="tb todo">čeká na vás</span>' : stav === 'bad' ? '<span class="tb bad">pozor</span>' : stav === 'ok' ? '<span class="tb ok">v Pohodě</span>' : '<span class="tb">čeká</span>';
      out.push('<div class="banka ' + tone + '"><div class="bh"><b>' + nazev + '</b>' + badge + '</div>' +
        '<div class="bt">' + hezky(txt) + '</div>' + (ceka.length ? ceka.map(function (t) { return '<div class="bt">→ <a href="https://app.todoist.com/app/task/' + encodeURIComponent(t.id) + '" target="_blank" rel="noopener">' + esc(t.nazev) + '</a></div>'; }).join('') : '') +
        (o && o.soubor ? '<div class="bs">Poslední soubor: ' + kdy(o.soubor) + '</div>' : '') + '</div>');
    }
    var fio = b.fio || {};
    karta('Fio', fio, fio.datum === dn ? 'ok' : (pracDnyZpet(fio.datum) <= 1 && h < 8 ? 'ok' : (fio.datum ? 'todo-x' : '')),
      fio.text || 'Načítá se ráno a večer v pracovní dny (6:53 a 18:53).', najdi(/fio/i));
    var ob = b.oberbank || {};
    karta('Oberbank', ob, ob.datum === dn || pracDnyZpet(ob.datum) <= 1 ? 'ok' : 'bad', ob.text || 'Zatím žádná kontrola.', najdi(/oberbank/i));
    var gp = b.gp || {};
    karta('Global Payments', gp, gp.datum === dn || (h < 7 && pracDnyZpet(gp.datum) <= 1) ? 'ok' : 'todo-x', gp.text || 'Avíza se načítají v 6:47 a 17:47.', najdi(/uzavřít prodejky|global|GP\b/i));
    var zs = b.zasilkovna || {};
    karta('Zásilkovna', zs, zs.datum && pracDnyZpet(zs.datum) <= 6 ? 'ok' : 'todo-x', zs.text || 'Týdenní faktura s dobírkami (út–so v 9:27).', najdi(/zásilkovn/i));
    var rv = b.revolut || {};
    karta('Revolut', rv, rv.datum && rv.datum.slice(0, 7) === dn.slice(0, 7) ? 'ok' : '', rv.text || 'Výpis jednou měsíčně (kontrola 2.–6. den v měsíci).', najdi(/revolut/i));
    return out.join('');
  }
  function render() {
    var el = document.getElementById('uk-obsah');
    if (!data) { el.innerHTML = '<div class="card"><p class="empty">Zatím žádná data. Pomocník na KANCL je posílá každých 5 minut (D:\\Pomocnik\\stav-ukoly.ps1).</p></div>'; return; }
    var dn = dnesD(), vse = ukoly(data).slice().sort(function (a, b) {
      var ka = a.termin || '9', kb = b.termin || '9'; return ka < kb ? -1 : ka > kb ? 1 : (b.priorita || 1) - (a.priorita || 1);
    });
    var hned = vse.filter(function (t) { return t.termin && t.termin <= dn; }), bez = vse.filter(function (t) { return !t.termin; }), pozdeji = vse.filter(function (t) { return t.termin && t.termin > dn; });
    var f = data.faktury || {}, html = '';
    // 1) čeká na vás
    html += '<section class="card sec"><div class="sh"><h2>Čeká na vás</h2><span class="cnt">' + (hned.length + bez.length) + ' úkolů v Todoistu · projekt Otík</span></div>';
    if (!hned.length && !bez.length) html += '<div class="ok-all">✓ Nic nečeká – Otík zvládá vše sám.</div>';
    else html += hned.map(ukol).join('') + (bez.length ? '<details' + (hned.length ? '' : ' open') + '><summary>Bez termínu (' + bez.length + ')</summary>' + bez.map(ukol).join('') + '</details>' : '');
    if (pozdeji.length) html += '<details><summary>Později (' + pozdeji.length + ')</summary>' + pozdeji.map(ukol).join('') + '</details>';
    if ((f.odlozene || []).length) html += '<div class="row"><b>Faktury čekají na odpověď: ' + f.odlozene.length + '</b> <span class="mut">– seznam níže v části Faktury</span></div>';
    html += '</section>';
    // 2) faktury
    html += '<section class="card sec"><div class="sh"><h2>Faktury dnes</h2><span class="cnt">' + esc(f.bezi && f.bezi !== 'hotovo' ? 'Otík právě zpracovává (od ' + f.bezi + ')' : 'Zpracování nových faktur běží každou hodinu po–so') + '</span></div>' +
      '<div class="grid"><div class="num"><b>' + (f.navedeno || 0) + '</b><span>navedeno do Pohody</span></div>' +
      '<div class="num' + ((f.odlozene || []).length ? ' todo' : '') + '"><b>' + (f.odlozene || []).length + '</b><span>čeká na odpověď (celkem)</span></div>' +
      '<div class="num"><b>' + (f.fronta || 0) + '</b><span>nových ve frontě</span></div>' +
      '<div class="num"><b>' + ((f.nefaktura || 0) + (f.uz || 0)) + '</b><span>dnes ne-faktury / už v Pohodě</span></div></div>';
    if ((f.odlozene || []).length) html += '<details open><summary>Odložené – Otík potřebuje odpověď (' + f.odlozene.length + ')</summary>' + f.odlozene.map(function (o) {
      return '<div class="row">' + esc(o.text) + (o.od ? ' <span class="mut">od ' + dm(o.od) + '</span>' : '') + '</div>'; }).join('') + '</details>';
    if ((f.polozky || []).length) html += '<details><summary>Navedeno dnes (' + f.polozky.length + ')</summary>' + f.polozky.map(function (p) {
      return '<div class="row">' + esc(p.text) + '</div>'; }).join('') + '</details>';
    html += '</section>';
    // 3) banky
    html += '<section class="card sec"><div class="sh"><h2>Banky a platby</h2></div><div class="grid">' + banky() + '</div></section>';
    // 4) pomocník
    var ul = (data.ulohy || []), spatne = ul.filter(function (u) { return u.vysledek && u.vysledek !== 267009 && u.vysledek !== 267011 && u.vysledek !== 267014; });
    var ms = data.mserver || {}, ch = data.chyby || [];
    html += '<section class="card sec"><div class="sh"><h2>Pomocník na KANCL</h2><span class="cnt">' + ul.length + ' úloh v Plánovači · poslední odpověď mServeru ' + kdy(ms.posledni_odpoved) + '</span></div>';
    if (!spatne.length && !ms.chyby_dnes && !ch.length) html += '<div class="ok-all">✓ Všechny úlohy doběhly bez chyby.</div>';
    spatne.forEach(function (u) { html += '<div class="row"><span class="tb bad">chyba</span> <b>' + esc(u.nazev) + '</b> – poslední běh ' + kdy(u.posledni) + ', kód ' + u.vysledek + '</div>'; });
    if (ms.chyby_dnes) html += '<div class="row"><span class="tb bad">mServer</span> dnes ' + ms.chyby_dnes + ' chybových odpovědí (složka mServer\\chyby)</div>';
    ch.forEach(function (c) { html += '<div class="row"><span class="tb bad">chyba</span> ' + esc(c) + '</div>'; });
    html += '<details><summary>Všechny úlohy</summary>' + ul.map(function (u) { return '<div class="row"><b>' + esc(u.nazev) + '</b> <span class="mut">poslední ' + kdy(u.posledni) + ' · další ' + kdy(u.dalsi) + ' · ' + esc(u.stav) + '</span></div>'; }).join('') + '</details></section>';
    el.innerHTML = html;
    stari();
  }
  function stari() {
    var c = document.getElementById('uk-cas'); if (!data) { c.textContent = ''; return; }
    var t = new Date(data.vytvoreno), min = Math.round((Date.now() - t.getTime()) / 60000);
    c.textContent = 'Aktualizováno ' + kdy(data.vytvoreno) + (min >= 1 ? ' (před ' + min + ' min)' : '') + (min > 15 ? ' – pomocník data neposílá, je KANCL zapnutý?' : '');
    c.className = 'meta' + (min > 15 ? ' stare' : '');
  }
  function obnov() {
    fetch(URL_DATA, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.json(); })
      .then(function (r) { if (r && r.ok && r.data && (!data || r.data.vytvoreno !== data.vytvoreno)) { data = r.data; render(); } else stari(); })
      .catch(stari);
  }
  render();
  setInterval(obnov, 60000);
  document.addEventListener('visibilitychange', function () { if (!document.hidden) obnov(); });
})();
</script>
