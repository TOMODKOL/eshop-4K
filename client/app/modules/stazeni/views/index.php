<?php /** Ke stažení – rozcestník. */ ?>
<style>
#ks{gap:16px}
#ks .pan{background:#fff;border:1px solid var(--line);border-radius:var(--r-card);overflow:hidden}
#ks .pan>h2{display:flex;justify-content:space-between;align-items:baseline;gap:10px;margin:0;padding:12px 16px;border-bottom:1px solid var(--line2);font-family:"FK Screamer",Impact,sans-serif;font-weight:400;font-size:22px;line-height:1;letter-spacing:.01em}
#ks .pan>h2 small{font:12px/1.2 "Good Sans Admin","Good Sans",sans-serif;color:var(--muted);letter-spacing:0}
#ks .hl{padding:12px 16px;border-bottom:1px solid var(--line2);display:flex;gap:10px;flex-wrap:wrap;align-items:center}
#ks .hl input{flex:1 1 260px;height:46px;border:1px solid var(--line);border-radius:var(--r-ctl);padding:0 14px;font:inherit;font-size:16px}
#ks .hl input:focus{outline:3px solid var(--yel);outline-offset:0;border-color:var(--ink)}
#ks .hl .f{display:flex;gap:6px;flex-wrap:wrap}
#ks .hl .f button{border:1px solid var(--line);background:#fff;border-radius:999px;padding:7px 12px;font:inherit;font-size:13px;cursor:pointer}
#ks .hl .f button.on{background:var(--ink);color:#fff;border-color:var(--ink)}
#ks .cnt{font-size:13px;color:var(--muted);padding:8px 16px;border-bottom:1px solid var(--line2)}
#ks .it{padding:11px 16px;border-bottom:1px solid var(--line2);display:grid;grid-template-columns:minmax(0,1fr);gap:4px}
#ks .it:last-child{border-bottom:0}
#ks .it b{font-size:15px}
#ks .it .k{font-size:12px;color:var(--muted)}
#ks .it .d{display:flex;flex-wrap:wrap;gap:6px 8px;margin-top:3px}
#ks .it .d a{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--line);border-radius:8px;padding:6px 10px;font-size:13px;color:var(--ink);text-decoration:none;background:var(--soft)}
#ks .it .d a:hover{border-color:var(--ink)}
#ks .it .d a::before{content:'PDF';font-size:10px;font-weight:700;background:var(--ink);color:#fff;border-radius:4px;padding:1px 4px}
#ks .chyb{display:inline-block;font-size:11px;font-weight:700;background:var(--yel-soft);color:var(--yel-ink);border:1px solid var(--yel);border-radius:999px;padding:2px 8px;margin-left:6px;vertical-align:1px}
#ks .empty{padding:14px 16px;color:var(--muted);margin:0;font-size:14px}
#ks .more{display:block;width:100%;border:0;border-top:1px solid var(--line2);background:var(--soft);padding:12px;font:inherit;font-size:14px;cursor:pointer}
#ks .tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px;padding:16px}
#ks .tile{display:flex;flex-direction:column;gap:6px;border:1px solid var(--line);border-radius:var(--r-card);padding:16px;text-decoration:none;color:var(--ink);background:#fff}
#ks .tile:hover{border-color:var(--ink)}
#ks .tile b{font-size:16px}
#ks .tile span{font-size:13px;color:var(--text);line-height:1.45}
#ks .tile i{font-style:normal;font-size:12px;color:var(--muted);margin-top:auto}
#ks a:focus-visible,#ks button:focus-visible{outline:3px solid var(--yel);outline-offset:2px}
</style>
<div class="col wide" id="ks">
  <?= claim('KE STAŽENÍ') ?>

  <section class="pan">
    <h2>Pro zákazníky k tisku <small>vždy aktuální podle webu</small></h2>
    <div class="tiles">
      <a class="tile" href="<?= url('/admin/ke-stazeni/obchodni-podminky') ?>" target="_blank" rel="noopener"><b>Obchodní podmínky</b><span>Celé obchodní podmínky tak, jak jsou teď na e-shopu, připravené k tisku nebo uložení do PDF.</span><i>Tisk / PDF ↗</i></a>
      <a class="tile" href="<?= url('/admin/ke-stazeni/cenik-servisu') ?>" target="_blank" rel="noopener"><b>Ceník servisu</b><span>Aktuální ceník práce v dílně (z Pohody, stejný jako na webu), na jednu stránku A4 – na nástěnku nebo pro zákazníka.</span><i>Tisk / PDF ↗</i></a>
      <a class="tile" href="<?= url('/admin/ke-stazeni/odstoupeni') ?>" target="_blank" rel="noopener"><b>Odstoupení od smlouvy</b><span>Vzorový formulář z obchodních podmínek. Jde vyplnit na obrazovce, nebo vytisknout prázdný.</span><i>Tisk / PDF ↗</i></a>
      <a class="tile" href="<?= url('/admin/ke-stazeni/reklamace') ?>" target="_blank" rel="noopener"><b>Reklamační protokol</b><span>Potvrzení o uplatnění reklamace pro zákazníka: zboží, vada, požadované vyřízení, lhůta 30 dnů.</span><i>Tisk / PDF ↗</i></a>
    </div>
  </section>

  <section class="pan">
    <h2>Pro nás <small>firemní věci pro kolegy</small></h2>
    <div class="tiles">
      <a class="tile" href="<?= url('/admin/ke-stazeni/podpisy') ?>" target="_blank" rel="noopener"><b>E-mailové podpisy</b><span>Hotový firemní podpis pro každého a návod, jak ho vložit do eM Clientu, Outlooku a telefonu.</span><i>Otevřít ↗</i></a>
    </div>
  </section>

  <section class="pan">
    <h2>Návody a prohlášení o shodě <small id="ks-cas"></small></h2>
    <div class="hl">
      <input type="search" id="ks-q" placeholder="Značka, model, kód nebo EAN…" autocomplete="off" aria-label="Hledat návod">
      <div class="f" role="group" aria-label="Filtr">
        <button type="button" class="on" data-f="">Vše</button>
        <button type="button" data-f="chybi">Chybí návod nebo prohlášení</button>
      </div>
    </div>
    <div class="cnt" id="ks-cnt" aria-live="polite">Načítám…</div>
    <div id="ks-list"></div>
  </section>
</div>
<script>
(function () {
  'use strict';
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var norm = function (s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, ''); };
  var SOUBOR = <?= json_encode(url('/admin/ke-stazeni/soubor') . '?s=') ?>;
  var data = null, items = [], flt = '', limit = 60;
  var q = document.getElementById('ks-q'), list = document.getElementById('ks-list'), cnt = document.getElementById('ks-cnt');
  function chybi(it) {
    var n = it.d.some(function (x) { return /návod/i.test(x[0]); }), p = it.d.some(function (x) { return /prohlášení/i.test(x[0]); });
    return it.typ === 'osobni' ? (!n || !p) : false;
  }
  function render() {
    var t = norm(q.value).trim().split(/\s+/).filter(Boolean);
    var res = items.filter(function (it) {
      if (flt === 'chybi' && !it.chybi) return false;
      return t.every(function (w) { return it.s.indexOf(w) >= 0; });
    });
    cnt.textContent = !items.length ? 'Rejstřík zatím nepřišel – pomocník na KANCL ho posílá jednou denně.' :
      (t.length || flt ? 'Nalezeno ' + res.length : 'Celkem ' + items.length + ' výrobků s dokumenty') + (res.length > limit ? ' · zobrazeno prvních ' + limit : '');
    list.innerHTML = res.slice(0, limit).map(function (it) {
      return '<div class="it"><div><b>' + esc(it.n) + '</b>' + (it.chybi ? '<span class="chyb">' + (it.d.some(function (x) { return /návod/i.test(x[0]); }) ? 'chybí prohlášení o shodě' : 'chybí návod') + '</span>' : '') + '</div>' +
        (it.k.length ? '<div class="k">Kód ' + esc(it.k.slice(0, 6).join(', ')) + (it.k.length > 6 ? ' a dalších ' + (it.k.length - 6) : '') + '</div>' : '') +
        '<div class="d">' + it.d.map(function (x) { var u = data.dok[x[1]] || x[1]; if (u.indexOf('ftp:') === 0) u = SOUBOR + encodeURIComponent(u.slice(4)); return '<a href="' + esc(u) + '" target="_blank" rel="noopener">' + esc(x[0]) + '</a>'; }).join('') + '</div></div>';
    }).join('') + (res.length > limit ? '<button type="button" class="more" id="ks-more">Zobrazit dalších ' + Math.min(60, res.length - limit) + '</button>' : '');
    var m = document.getElementById('ks-more'); if (m) m.onclick = function () { limit += 60; render(); };
  }
  q.addEventListener('input', function () { limit = 60; render(); });
  document.querySelectorAll('#ks .f button').forEach(function (b) {
    b.addEventListener('click', function () {
      flt = b.getAttribute('data-f'); limit = 60;
      document.querySelectorAll('#ks .f button').forEach(function (x) { x.classList.toggle('on', x === b); });
      render();
    });
  });
  fetch(<?= json_encode(url('/admin/ke-stazeni/navody.json')) ?>, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
    data = d; d.dok = d.dok || {};
    items = (d.polozky || []).map(function (it) {
      it.k = it.k || []; it.e = it.e || []; it.d = it.d || [];
      it.s = norm([it.n, it.z].concat(it.k, it.e).join(' '));
      it.chybi = chybi(it);
      return it;
    });
    if (d.vytvoreno) { var x = d.vytvoreno; document.getElementById('ks-cas').textContent = 'aktualizováno ' + (+x.slice(8, 10)) + '. ' + (+x.slice(5, 7)) + '. ' + x.slice(11, 16); }
    render();
  }).catch(function () { cnt.textContent = 'Rejstřík se nepodařilo načíst.'; });
})();
</script>
