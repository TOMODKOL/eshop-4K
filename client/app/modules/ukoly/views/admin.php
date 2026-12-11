<?php
/** @var ?array $data */
$J = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
?>
<style>
#uk{gap:14px}
#uk .hd{display:flex;flex-wrap:wrap;gap:6px 16px;align-items:flex-end;justify-content:space-between}
#uk .live{display:inline-flex;align-items:center;gap:8px;font-size:13px;color:var(--muted);background:#fff;border:1px solid var(--line);border-radius:999px;padding:5px 12px}
#uk .live i{width:8px;height:8px;border-radius:50%;background:var(--green)}
#uk .live.stare{color:var(--red);border-color:var(--red)}#uk .live.stare i{background:var(--red)}
#uk-obsah{display:flex;flex-direction:column;gap:14px}
#uk .kpi{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));background:#fff;border:1px solid var(--line);border-radius:var(--r-card);overflow:hidden}
#uk .kpi>div{padding:14px 16px;border-left:1px solid var(--line2);display:flex;flex-direction:column;gap:2px;min-width:0}
#uk .kpi>div:first-child{border-left:0}
#uk .kpi .l{font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--muted)}
#uk .kpi b{font-family:"FK Screamer",Impact,sans-serif;font-weight:400;font-size:44px;line-height:1.05;color:var(--ink)}
#uk .kpi .s{font-size:12px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#uk .kpi .todo{background:var(--yel-soft);box-shadow:inset 0 3px 0 var(--yel)}
#uk .kpi .bad{background:var(--red-soft);box-shadow:inset 0 3px 0 var(--red)}#uk .kpi .bad b{color:var(--red)}
#uk .kpi .ok{box-shadow:inset 0 3px 0 var(--green)}
#uk .two{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px;align-items:start}
#uk .stk{display:flex;flex-direction:column;gap:14px;min-width:0}
#uk .pan{background:#fff;border:1px solid var(--line);border-radius:var(--r-card);overflow:hidden}
#uk .pan>h2{display:flex;justify-content:space-between;align-items:baseline;gap:10px;margin:0;padding:12px 16px;border-bottom:1px solid var(--line2);font-family:"FK Screamer",Impact,sans-serif;font-weight:400;font-size:22px;line-height:1;letter-spacing:.01em}
#uk .pan>h2 small{font-family:inherit;font:12px/1.2 "Good Sans",sans-serif;color:var(--muted);letter-spacing:0}
#uk table{width:100%;border-collapse:collapse;font-size:14px;table-layout:fixed}
#uk th.n,#uk td.n{width:104px}
#uk table.bk th:first-child{width:40%}
#uk td{overflow-wrap:anywhere}
#uk td .sub.cl{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
#uk th{text-align:left;font-size:11px;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--muted);padding:8px 16px;background:var(--soft);border-bottom:1px solid var(--line2)}
#uk td{padding:9px 16px;border-bottom:1px solid var(--line2);vertical-align:top;line-height:1.4}
#uk tr:last-child td{border-bottom:0}
#uk td.n{white-space:nowrap;text-align:right}
#uk td.c{white-space:nowrap;color:var(--muted);font-size:13px;letter-spacing:0}
#uk td a{color:var(--ink);font-weight:700;text-decoration:none}#uk td a:hover{text-decoration:underline}
#uk td .sub{display:block;color:var(--muted);font-size:12px;font-weight:400;margin-top:2px}
#uk .dot{display:inline-block;width:9px;height:9px;border-radius:50%;background:var(--off);margin-right:8px;vertical-align:1px}
#uk .dot.ok{background:var(--green)}#uk .dot.wait{background:#4a7fd1}#uk .dot.todo{background:var(--yel)}#uk .dot.bad{background:var(--red)}
#uk .po{color:var(--red);font-weight:700}#uk .dnes{color:var(--ink);font-weight:700}
#uk tr.hl td{background:var(--yel-soft)}
#uk tbody.bkr{cursor:pointer}#uk tbody.bkr:hover>tr:first-child td{background:var(--soft)}#uk tbody.bkr:hover>tr.hl td{background:var(--yel-soft)}
#uk tbody.bkr .more{display:block;font-size:12px;color:var(--muted);margin-top:3px;text-decoration:underline}
#uk tbody.bkr tr.dr{display:none}#uk tbody.bkr.open tr.dr{display:table-row}
#uk tbody.bkr tr.dr td{background:var(--soft);padding-top:4px}
#uk .det{display:flex;flex-direction:column;gap:6px;font-size:13px;line-height:1.45}
#uk .det .k{display:inline-block;min-width:150px;color:var(--muted);font-weight:700}
#uk .det ol.kroky{margin:4px 0 0;padding-left:20px}#uk .det ol.kroky li{margin:3px 0}#uk .det p{margin:2px 0}#uk .det .pozn{color:var(--muted);font-size:12px;margin-top:6px}
#uk .det code.logx{display:block;font:12px/1.5 ui-monospace,Menlo,Consolas,monospace;background:#fff;border:1px solid var(--line,#e4e4e0);border-radius:6px;padding:6px 8px;margin-top:4px;white-space:normal;word-break:break-word}
#uk tbody.bkr .det>div>.k{display:block;margin-bottom:2px}
#uk .leg{display:flex;flex-wrap:wrap;gap:6px 14px;margin:0;padding:10px 16px;border-top:1px solid var(--line2);font-size:12px;color:var(--muted)}
#uk .leg .dot{margin-right:5px}
#uk .empty{padding:14px 16px;color:var(--muted);font-size:14px;margin:0}
#uk .empty.ok{color:var(--green);font-weight:700}
#uk details>summary{cursor:pointer;color:var(--muted);font-size:13px;padding:9px 16px;list-style:none;border-top:1px solid var(--line2)}
#uk details>summary::-webkit-details-marker{display:none}
#uk details>summary::before{content:'▸ '}#uk details[open]>summary::before{content:'▾ '}
#uk a:focus-visible,#uk summary:focus-visible{outline:3px solid var(--yel);outline-offset:2px}
@media(max-width:900px){#uk .two{grid-template-columns:1fr}#uk .kpi{grid-template-columns:repeat(2,minmax(0,1fr))}#uk .kpi>div{border-top:1px solid var(--line2)}}
@media(max-width:560px){#uk td,#uk th{padding-left:12px;padding-right:12px}#uk .hide-s{display:none}}
</style>
<div class="col wide" id="uk">
  <div class="hd">
    <?= claim('ŘEŠÍ') ?>
    <span class="live" id="uk-cas" aria-live="polite"><i></i><span></span></span>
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
  var TD = function (t) { return 'https://app.todoist.com/app/task/' + encodeURIComponent(t.id); };
  function termin(t) {
    var dn = dnesD();
    if (!t.termin) return '<span class="c">bez data</span>';
    if (t.termin < dn) return '<span class="po">' + dm(t.termin) + '</span>';
    if (t.termin === dn) return '<span class="dnes">dnes</span>';
    return dm(t.termin);
  }
  function radekUkol(t) {
    var pd = t.priorita >= 4 ? 'bad' : t.priorita === 3 ? 'todo' : '';
    return '<tr><td><span class="dot ' + pd + '"></span><a href="' + TD(t) + '" target="_blank" rel="noopener">' + esc(t.nazev) + '</a>' +
      (t.popis ? '<span class="sub cl">' + esc(t.popis) + '</span>' : '') + '</td>' +
      '<td class="n">' + termin(t) + (t.komentare ? '<span class="sub">💬 ' + t.komentare + '</span>' : '') + '</td></tr>';
  }
  function hezky(t) { // „2026-12-08 06:43 – výpisy…“ → [text, „8. 12. 6:43“]
    var m = /^(\d{4}-\d{2}-\d{2})(?: (\d{2}:\d{2}))? [–-] (.*)$/.exec(t || '');
    if (!m) return [t || '', ''];
    return [m[3].charAt(0).toUpperCase() + m[3].slice(1), (m[1] === dnesD() ? 'dnes' : dm(m[1])) + (m[2] ? ' ' + m[2] : '')];
  }
  var otevrene = {};
  function banky() {
    var b = (data && data.banky) || {}, dn = dnesD(), h = new Date().getHours();
    var def = [
      ['fio', 'Fio', b.fio, /fio/i, function (o) { return o.datum === dn || (h < 8 && pracDnyZpet(o.datum) <= 1); }, 'po–pá v 6:53 a 18:53 (stažení z Fio API 6:41 a 18:11)', 'Nové pohyby z Fio (CZK i EUR) načte do Pohody a spáruje s fakturami.', 'stažení dat z Fio'],
      ['oberbank', 'Oberbank', b.oberbank, /oberbank/i, function (o) { return o.datum === dn || pracDnyZpet(o.datum) <= 1; }, 'po–pá v 6:37 a 16:37', 'Výpisy, které uložíte do Pomocnik\\Oberbank, načte do Pohody a spáruje; chybějící výpis vám připomene úkolem.', 'výpis uložen do složky Oberbank'],
      ['gp', 'Global Payments', b.gp, /uzavřít prodejky|global payments/i, function (o) { return o.datum === dn || (h < 7 && pracDnyZpet(o.datum) <= 1); }, 'denně v 6:47 a 17:47', 'Denní avízo plateb kartou načte na účet GP a spáruje s prodejkami a fakturami.', 'avízo GP v poště'],
      ['zas', 'Zásilkovna', b.zasilkovna, /zásilkovn/i, function (o) { return o.datum && pracDnyZpet(o.datum) <= 6; }, 'út–so v 9:27', 'Týdenní fakturu Zásilkovny zúčtuje s dobírkami na účtu ZAS a spáruje výplatu na Oberbank.', 'faktura Zásilkovny'],
      ['rev', 'Revolut', b.revolut, /revolut/i, function (o) { return o.datum && o.datum.slice(0, 7) === dn.slice(0, 7); }, '2.–6. den v měsíci v 7:41', 'Měsíční výpis Revolut načte do Pohody; když chybí, připomene vám ho úkolem.', 'výpis Revolut']
    ];
    var POPIS = { ok: 'v pořádku', todo: 'čeká na vás', wait: 'čeká na další běh Otíka', bad: 'pozor – kontrola delší dobu neprošla', '': 'zatím bez záznamu' };
    var ok = 0, rows = def.map(function (d) {
      var o = d[2] || {}, ceka = najdi(d[3]), x = hezky(o.text), st, stav;
      var novy = o.soubor && (!o.zmeneno || o.soubor > o.zmeneno) && !(o.datum === dn);
      if (ceka.length) { st = 'todo'; stav = ceka.map(function (t) { return '<a href="' + TD(t) + '" target="_blank" rel="noopener">' + esc(t.nazev) + '</a>'; }).join('<br>'); }
      else if (d[4](o)) { st = 'ok'; stav = esc(x[0]); }
      else if (!o.datum) { st = ''; stav = 'Otík zatím stav nezapsal – zapisuje ho po každém úspěšném běhu (' + esc(d[5]) + ').'; }
      else if (novy) { st = 'wait'; stav = 'Nový podklad (' + esc(d[7]) + ' ' + kdy(o.soubor) + ') – Otík ho zpracuje při dalším běhu.'; }
      else { st = 'bad'; stav = 'Od ' + esc(x[1]) + ' se kontrola nepodařila dokončit a nový podklad nepřišel. Napište Otíkovi, ať se podívá.'; }
      if (st === 'ok') ok++;
      var det = '<div class="det"><div><span class="k">Stav</span>' + POPIS[st] + '</div>' +
        '<div><span class="k">Poslední úspěšný běh</span>' + (x[1] ? esc(x[1]) + ' – ' + esc(x[0]) : 'zatím žádný záznam') + '</div>' +
        '<div><span class="k">Poslední podklad</span>' + (o.soubor ? esc(d[7].charAt(0).toUpperCase() + d[7].slice(1)) + ' ' + kdy(o.soubor) : '—') + '</div>' +
        '<div><span class="k">Kdy Otík běží</span>' + esc(d[5]) + '</div>' +
        '<div><span class="k">Co dělá</span>' + esc(d[6]) + '</div></div>';
      return '<tbody class="bkr' + (otevrene[d[0]] ? ' open' : '') + '" data-k="' + d[0] + '"><tr' + (st === 'todo' ? ' class="hl"' : '') + '><td><span class="dot ' + st + '"></span><b>' + d[1] + '</b><span class="sub" style="margin-left:17px">' + (x[1] ? 'ověřeno ' + x[1] : 'zatím bez záznamu') + '</span></td><td>' + stav + '<span class="more">' + (otevrene[d[0]] ? 'méně ▴' : 'podrobnosti ▾') + '</span></td></tr>' +
        '<tr class="dr"><td colspan="2">' + det + '</td></tr></tbody>';
    });
    return { ok: ok, html: '<table class="bk"><thead><tr><th>Banka</th><th>Stav</th></tr></thead>' + rows.join('') + '</table>' +
      '<p class="leg"><span><i class="dot ok"></i>v pořádku</span><span><i class="dot todo"></i>čeká na vás</span><span><i class="dot wait"></i>čeká na další běh</span><span><i class="dot bad"></i>pozor</span><span><i class="dot"></i>bez záznamu</span></p>' };
  }
  document.addEventListener('click', function (e) {
    var tb = e.target.closest && e.target.closest('#uk tbody.bkr');
    if (!tb || e.target.closest('a')) return;
    var k = tb.getAttribute('data-k'); otevrene[k] = !otevrene[k]; render();
  });
  var MS_OPRAVA = '<ol class="kroky"><li>Na KANCL otevřete okno <b>Připojení ke vzdálené ploše 4KLOK.ipodnik.com</b> (server iPodniku s Pohodou).</li>' +
    '<li>Podívejte se, jestli Pohoda neukazuje chybová okna (např. ztráta spojení s databází). Odklikněte je všechna – může jich být hodně za sebou.</li>' +
    '<li>Pohodu zavřete a znovu spusťte.</li>' +
    '<li>Když chybová okna nejsou nebo to nepomůže: spusťte na serveru iPodniku <b>STOP</b> a potom <b>START</b> mServeru.</li>' +
    '<li>Během pár minut by se tu mServer měl ukázat zeleně a ostatní úlohy se rozběhnou samy. Nic dalšího není potřeba.</li></ol>' +
    '<p class="pozn">V noci (0:45–5:00) je mServer vypnutý schválně a při aktualizaci Pohody také – tehdy stačí počkat. Když si nevíte rady, napište Otíkovi.</p>';
  var KODY = {
    2147946720: ['předchozí běh ještě visí', 'Plánovač úlohu tentokrát nespustil, protože její předchozí běh ještě neskončil – visí a na něco čeká.'],
    267014: ['běh byl přerušen', 'Běh úlohy byl ukončen dřív, než doběhl (např. restartem počítače nebo ručně).'],
    1: ['skript skončil chybou', 'Skript úlohy skončil chybou. Co přesně se stalo, je v posledním záznamu níže.'],
    2147942402: ['chybí soubor skriptu', 'Plánovač nenašel soubor skriptu, který má úloha spouštět.'],
    2147942667: ['chybí složka', 'Plánovač nenašel pracovní složku úlohy.'],
    2147943645: ['počítač nebyl připraven', 'Úloha se nespustila, protože uživatel User nebyl přihlášený (např. po restartu).']
  };
  function vysvetli(u, msDole) {
    var k = KODY[u.vysledek] || ['kód ' + u.vysledek, 'Úloha skončila neobvyklým kódem ' + u.vysledek + '.'];
    var log = (u.log || []).join(' '), pohoda = /vypršela|nelze připojit|nedostupn|mServer/i.test(log);
    if (msDole && (pohoda || u.vysledek === 2147946720))
      return { kratce: k[0] + ' · čeká na mServer', co: k[1] + ' Příčinou je, že neodpovídá mServer (Pohoda).', oprava: '<p>Samostatně nic neopravujte – stačí rozchodit mServer (první řádek tohoto seznamu). Úloha se pak rozběhne sama.</p>' };
    if (pohoda)
      return { kratce: k[0] + ' · spojení s Pohodou', co: k[1] + ' Podle záznamu se nepodařilo spojit s Pohodou (mServer), teď už ale odpovídá.', oprava: '<p>Nejspíš šlo o krátký výpadek. Když chyba při dalších bězích zmizí, není co řešit. Když zůstane, napište Otíkovi.</p>' };
    if (u.vysledek === 2147943645) return { kratce: k[0], co: k[1], oprava: '<p>Zkontrolujte, že je KANCL zapnutý a přihlášený (účet User). Úloha se spustí při dalším plánovaném běhu.</p>' };
    return { kratce: k[0], co: k[1], oprava: '<p>Když chyba při dalším běhu zmizí, není co řešit. Když tu zůstane, napište Otíkovi – podívá se do záznamu níže a opraví to.</p>' };
  }
  function behText(u) {
    var b = u.beh;
    if (!b) return u.vysledek === 2147946720 ? 'Teď už žádný běh této úlohy nevisí – předchozí mezitím skončil. Při dalším spuštění by chyba měla zmizet.' : '';
    var sk = String(b.skript || '').split(/[\\\/]/).pop();
    return '<b>' + esc(sk) + '</b> – spuštěno ' + esc(kdy(b.od)) + ', běží už <b>' + b.minut + ' min</b> (proces PID ' + b.pid + ').' +
      '<p class="pozn">Ověříte to na KANCL: <b>Správce úloh → Podrobnosti</b> → powershell.exe s PID ' + b.pid + ', nebo <b>Plánovač úloh → složka Pomocnik → ' + esc(u.nazev) + '</b> (stav „Spuštěno“). ' +
      (b.minut >= 15 ? 'Běžné běhy trvají jednotky minut, takže tenhle nejspíš opravdu visí.' : 'Krátce běžící úloha může ještě normálně pracovat – počkejte pár minut.') + '</p>';
  }
  function chybaRadek(key, nazev, kratce, kdyTxt, co, oprava, log, beh) {
    var o = otevrene[key];
    var det = '<div class="det"><div><span class="k">Co se stalo</span>' + esc(co) + '</div>' +
      (beh ? '<div><span class="k">Který běh visí</span>' + beh + '</div>' : '') +
      '<div><span class="k">Co s tím</span>' + oprava + '</div>' +
      ((log && log.length) ? '<div><span class="k">Poslední záznam</span><code class="logx">' + log.map(esc).join('<br>') + '</code></div>' : '') + '</div>';
    return '<tbody class="bkr' + (o ? ' open' : '') + '" data-k="' + esc(key) + '"><tr class="hl"><td><span class="dot bad"></span><b>' + esc(nazev) + '</b>' +
      (kratce ? '<span class="sub">' + esc(kratce) + '</span>' : '') + '<span class="more">' + (o ? 'méně ▴' : 'co s tím ▾') + '</span></td><td class="c n">' + esc(kdyTxt) + '</td></tr>' +
      '<tr class="dr"><td colspan="2">' + det + '</td></tr></tbody>';
  }
  function render() {
    var el = document.getElementById('uk-obsah');
    if (!data) { el.innerHTML = '<div class="pan"><p class="empty">Zatím žádná data. Pomocník na KANCL je posílá každých 5 minut.</p></div>'; return; }
    var dn = dnesD(), vse = ukoly(data).slice().sort(function (a, b) {
      var ka = a.termin || '9', kb = b.termin || '9'; return ka < kb ? -1 : ka > kb ? 1 : (b.priorita || 1) - (a.priorita || 1);
    });
    var hned = vse.filter(function (t) { return !t.termin || t.termin <= dn; }), pozdeji = vse.filter(function (t) { return t.termin && t.termin > dn; });
    var po = vse.filter(function (t) { return t.termin && t.termin < dn; }).length;
    var f = data.faktury || {}, odl = f.odlozene || [], bk = banky();
    var ul = data.ulohy || [], spatne = ul.filter(function (u) { return u.vysledek && [267009, 267011, 267014].indexOf(u.vysledek) < 0; });
    var ms = data.mserver || {}, ch = data.chyby || [], chyb = spatne.length + (ms.chyby_dnes ? 1 : 0) + ch.length + (ms.stav === 'neodpovida' ? 1 : 0);
    var h = '';
    // KPI
    h += '<div class="kpi">' +
      '<div class="' + (hned.length ? 'todo' : 'ok') + '"><span class="l">Čeká na vás</span><b>' + hned.length + '</b><span class="s">' + (po ? po + ' po termínu' : hned.length ? 'úkolů v Todoistu' : 'nic nečeká') + '</span></div>' +
      '<div class="ok"><span class="l">Faktury dnes</span><b>' + (f.navedeno || 0) + '</b><span class="s">navedeno do Pohody</span></div>' +
      '<div class="' + (odl.length ? 'todo' : 'ok') + '"><span class="l">Faktury k odpovědi</span><b>' + odl.length + '</b><span class="s">' + (f.fronta ? f.fronta + ' nových ve frontě' : 'fronta prázdná') + '</span></div>' +
      '<div class="' + (bk.ok === 5 ? 'ok' : 'todo') + '"><span class="l">Banky v pořádku</span><b>' + bk.ok + ' / 5</b><span class="s">Fio · Oberbank · GP · ZAS · Revolut</span></div>' +
      '<div class="' + (chyb ? 'bad' : 'ok') + '"><span class="l">Pomocník KANCL</span><b>' + (chyb ? chyb : 'OK') + '</b><span class="s">' + (chyb ? 'chyb k řešení' : ul.length + ' úloh bez chyby') + '</span></div></div>';
    // úkoly + banky
    var L = '<section class="pan"><h2>Čeká na vás <small>Todoist · projekt Otík</small></h2>';
    L += hned.length ? '<table><thead><tr><th>Úkol</th><th class="n">Termín</th></tr></thead><tbody>' + hned.map(radekUkol).join('') + '</tbody></table>' : '<p class="empty ok">✓ Nic nečeká – Otík zvládá vše sám.</p>';
    if (pozdeji.length) L += '<details><summary>Později (' + pozdeji.length + ')</summary><table><tbody>' + pozdeji.map(radekUkol).join('') + '</tbody></table></details>';
    L += '</section>';
    var B = '<section class="pan"><h2>Banky a platby</h2>' + bk.html + '</section>';
    // faktury + pomocník
    var F = '<section class="pan"><h2>Faktury <small>' + esc(f.bezi && f.bezi !== 'hotovo' ? 'Otík právě zpracovává (od ' + f.bezi + ')' : 'zpracování každou hodinu po–so') + '</small></h2>';
    if (odl.length) F += '<table><thead><tr><th>Čeká na vaši odpověď</th><th class="n">Od</th></tr></thead><tbody>' + odl.map(function (o) {
      return '<tr class="hl"><td><span class="dot todo"></span>' + esc(o.text) + '</td><td class="c n">' + (o.od ? dm(o.od) : '') + '</td></tr>'; }).join('') + '</tbody></table>';
    var pol = f.polozky || [];
    F += pol.length ? '<table><thead><tr><th>Navedeno dnes (' + pol.length + ')</th></tr></thead><tbody>' + pol.map(function (p) { return '<tr><td><span class="dot ok"></span>' + esc(p.text) + '</td></tr>'; }).join('') + '</tbody></table>'
      : '<p class="empty">Dnes zatím nic navedeno.</p>';
    if ((f.nefaktura || 0) + (f.uz || 0)) F += '<p class="empty">Další dokumenty dnes: ' + (f.nefaktura || 0) + '× není faktura, ' + (f.uz || 0) + '× už v Pohodě.</p>';
    F += '</section>';
    var P = '<section class="pan"><h2>Pomocník na KANCL <small>' + (ms.stav === 'neodpovida' ? '<span style="color:#c0392b">mServer neodpovídá</span>' : 'mServer ' + (ms.stav ? 'běží' : 'odpověděl') + ' · poslední odpověď ' + kdy(ms.posledni_odpoved)) + '</small></h2>';
    var msDole = ms.stav === 'neodpovida', rows = [];
    if (msDole) rows.push(chybaRadek('ms', 'mServer neodpovídá', 'spojení s Pohodou', ms.posledni_odpoved ? 'naposledy ' + kdy(ms.posledni_odpoved) : '',
      'Pomocník se nemůže spojit s Pohodou (mServer na serveru iPodniku). Proto teď padají i úlohy, které z Pohody čtou nebo do ní zapisují – stačí opravit tohle a ostatní se rozběhnou samy.', MS_OPRAVA, ms.posledni_log));
    spatne.forEach(function (u) {
      var v = vysvetli(u, msDole);
      rows.push(chybaRadek('u-' + u.nazev, u.nazev, v.kratce, kdy(u.posledni), v.co, v.oprava, u.log, behText(u)));
    });
    if (ms.chyby_dnes) rows.push(chybaRadek('ms-chyby', 'mServer', ms.chyby_dnes + ' chybových odpovědí dnes', '',
      'Pohoda dnes vrátila na některé požadavky chybu (např. doklad nešel uložit). Chybové odpovědi jsou ve složce Pomocnik\\mServer\\chyby.',
      'Nic dělat nemusíte – Otík chybné doklady při dalším zpracování opraví nebo vám pošle úkol do Todoistu. Když se to opakuje, napište Otíkovi.', []));
    ch.forEach(function (c, i) { rows.push(chybaRadek('ch-' + i, c, '', '', 'Pomocník při sběru stavu narazil na chybu.', 'Většinou jde o krátký výpadek spojení a při dalším běhu (do 5 minut) zmizí. Když tu zůstane, napište Otíkovi.', [])); });
    P += rows.length ? '<table class="bk"><thead><tr><th>Chyba <small style="font-weight:400;text-transform:none;letter-spacing:0">– klikněte pro vysvětlení</small></th><th class="n">Kdy</th></tr></thead>' + rows.join('') + '</table>' : '<p class="empty ok">✓ Všechny úlohy doběhly bez chyby.</p>';
    P += '<details><summary>Všechny úlohy (' + ul.length + ')</summary><table><thead><tr><th>Úloha</th><th class="n hide-s">Poslední</th><th class="n">Další</th></tr></thead><tbody>' + ul.map(function (u) {
      var st = u.stav === 'Running' ? 'todo' : (u.vysledek && [267009, 267011, 267014].indexOf(u.vysledek) < 0) ? 'bad' : 'ok';
      return '<tr><td><span class="dot ' + st + '"></span>' + esc(u.nazev) + '</td><td class="c n hide-s">' + kdy(u.posledni) + '</td><td class="c n">' + kdy(u.dalsi) + '</td></tr>'; }).join('') + '</tbody></table></details></section>';
    h += '<div class="two"><div class="stk">' + L + '</div><div class="stk">' + F + B + P + '</div></div>';
    el.innerHTML = h;
    stari();
  }
  function stari() {
    var c = document.getElementById('uk-cas'); if (!data) return;
    var t = new Date(data.vytvoreno), min = Math.round((Date.now() - t.getTime()) / 60000);
    c.querySelector('span').textContent = min > 15 ? 'Data z ' + kdy(data.vytvoreno) + ' – pomocník neposílá, je KANCL zapnutý?' : 'Aktualizováno ' + kdy(data.vytvoreno) + ' · obnovuje se samo';
    c.className = 'live' + (min > 15 ? ' stare' : '');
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
