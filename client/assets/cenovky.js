/* Cenovky 4 KLUCI OD KOL – vykreslení cenovek (náhled i tisk) a editor sady. Potřebuje vendor/qrcode.js. */
(function () {
  'use strict';
  var ESHOP = 'https://www.4kluciodkol.cz';
  var esc = function (s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  function kc(n, tecka) {
    var s = String(Math.round(+n || 0)).replace(/\B(?=(\d{3})+(?!\d))/g, tecka ? '.' : ' ');
    return s + ' Kč';
  }
  function qrUrl(it) {
    var q = (it.qr || '').trim();
    if (!q || it.bez_qr) return '';
    return /^https?:/.test(q) ? q : ESHOP + (q.charAt(0) === '/' ? '' : '/') + q;
  }
  function qrSvg(url) {
    var q = qrcode(0, 'M'); q.addData(url); q.make();
    var n = q.getModuleCount(), d = '';
    for (var r = 0; r < n; r++) for (var c = 0; c < n; c++) if (q.isDark(r, c)) d += 'M' + c + ' ' + r + 'h1v1h-1z';
    return '<svg class="cv-qr" viewBox="-1 -1 ' + (n + 2) + ' ' + (n + 2) + '" shape-rendering="crispEdges"><path d="' + d + '"/></svg>';
  }

  /** HTML jedné cenovky. typ = kola | prilby | tretry; loga = seznam značek s logem (velkými písmeny). */
  function tag(it, typ, loga, base) {
    var u = qrUrl(it), qr = u ? qrSvg(u) : '';
    if (typ === 'kola') {
      var sale = '<div class="cv-sale" style="visibility:hidden"><span class="cv-badge">0</span></div>';
      if (+it.old > +it.price) {
        var pct = Math.round((it.old - it.price) / it.old * 100);
        sale = '<div class="cv-sale"><span class="cv-badge">−' + pct + ' %</span><span class="cv-old">' + kc(it.old) + '</span></div>';
      }
      var qt = (+it.barvy > 1) ? 'Všechny barvy<br>na e-shopu →' : 'Detail, geometrie<br>a velikosti<br>na e-shopu →';
      var specs = (it.dlazdice || []).slice(0, 4).map(function (d) {
        var t = String(d[1] == null ? '' : d[1]).replace(/\\n/g, '\n');
        return '<div class="cv-sp"><div class="cv-l">' + esc(d[0]) + '</div><div class="cv-v" data-t="' + esc(t) + '">' + esc(t).replace(/\n/g, '<br>') + '</div></div>';
      }).join('');
      return '<div class="cv-tag cv-kola"><div class="cv-in"><div class="cv-top"><div class="cv-brand">' + esc(it.brand) + '</div></div>' +
        '<div class="cv-model"><span>' + esc(it.model) + '</span></div><div class="cv-specs">' + specs + '</div><div class="cv-grow"></div>' +
        '<div class="cv-bottom"><div class="cv-pr">' + sale + '<div class="cv-price">' + kc(it.price) + '</div></div>' +
        (qr ? '<div class="cv-q"><div class="cv-qt">' + qt + '</div>' + qr + '</div>' : '') + '</div></div></div>';
    }
    var B = String(it.brand || '').toUpperCase();
    var brand = (loga || []).indexOf(B) >= 0 ? '<img class="cv-logo" alt="' + esc(it.brand) + '" src="' + base + 'cenovky/loga/' + encodeURIComponent(B) + '.png">' : '<div class="cv-bt">' + esc(it.brand) + '</div>';
    var old = (+it.old > +it.price) ? '<span class="cv-old">' + kc(it.old, true) + '</span>' : '';
    return '<div class="cv-tag cv-' + typ + '"><div class="cv-top">' + brand + (it.popisek ? '<div class="cv-cat">' + esc(it.popisek) + '</div>' : '') + '</div>' +
      '<div class="cv-model"><span>' + esc(it.model) + '</span></div>' +
      '<div class="cv-bot"><div class="cv-pr"><span class="cv-price">' + kc(it.price, true) + '</span>' + old + '</div>' + qr + '</div></div>';
  }

  /** Doladění po vykreslení: dlouhé hodnoty na 2 řádky, zmenšení modelu a ceny, aby nic nepřeteklo. */
  function fit(root) {
    var lines = function (e) { var r = document.createRange(); r.selectNodeContents(e); var s = {}; [].forEach.call(r.getClientRects(), function (x) { s[Math.round(x.top)] = 1; }); return Object.keys(s).length; };
    // dlaždice kol: šířka sloupců podle obsahu, hodnota na 1–2 vyrovnané řádky, dlouhá se zmenší
    var cx = document.createElement('canvas').getContext('2d');
    var meas = function (el, t) { var c = getComputedStyle(el); cx.font = c.fontWeight + ' ' + c.fontSize + ' ' + c.fontFamily; return cx.measureText(t).width; };
    // nejlepší zlom na 2 řádky: přednostně u „ · “ nebo „ + “, jinak u mezery, aby byly řádky co nejvyrovnanější
    var best = function (el, t) {
      if (t.indexOf('\n') >= 0) { var p = t.split('\n'); return { a: p[0], b: p.slice(1).join(' '), w: Math.max(meas(el, p[0]), meas(el, p.slice(1).join(' '))) }; }
      var one = { a: t, b: '', w: meas(el, t) }, r = null;
      t.replace(/ · | \+ | /g, function (m, i) {
        if (t.charAt(i - 1) === '×' || t.charAt(i + m.length) === '×') return m;   // „50/34 × 11–34“ nedělit
        var a = t.slice(0, i), b = (m === ' + ' ? '+ ' : '') + t.slice(i + m.length), w = Math.max(meas(el, a), meas(el, b)) * (m === ' ' ? 1 : 0.85);
        if (!r || w < r.w) r = { a: a, b: b, w: Math.max(meas(el, a), meas(el, b)), k: w };
        return m;
      });
      return { one: one, two: r };
    };
    [].forEach.call(root.querySelectorAll('.cv-kola .cv-specs'), function (g) {
      var sps = [].slice.call(g.querySelectorAll('.cv-sp'));
      var data = sps.map(function (sp) {
        var v = sp.querySelector('.cv-v'), l = sp.querySelector('.cv-l');
        v.style.fontSize = '';
        var t = v.dataset.t || v.textContent.replace(/\s+/g, ' ').trim();
        if (!v.dataset.t) v.dataset.t = (v.innerHTML.indexOf('<br') >= 0 ? v.innerHTML.split(/<br\s*\/?>/i).map(function (x) { var d = document.createElement('div'); d.innerHTML = x; return d.textContent; }).join('\n') : t);
        t = v.dataset.t;
        var b = best(v, t);
        return { v: v, t: t, lw: meas(l, l.textContent), b: b };
      });
      // potřebná šířka sloupce: jednořádková hodnota, nebo vyrovnané 2 řádky
      var total = g.clientWidth - 6 * 4;  // mezery a čáry mezi dlaždicemi (cca)
      var need = data.map(function (d) { var w1 = d.b.one ? d.b.one.w : d.b.w; return Math.max(d.lw, w1) + 2; });
      var sum = need.reduce(function (a, b) { return a + b; }, 0);
      // nevejde-li se vše na jeden řádek: krátké hodnoty (Bosch CX, WTB ST i25 TCS) nechat vcelku, dlouhé zalomit
      if (sum > total) need = data.map(function (d, i) {
        var w1 = d.b.one ? d.b.one.w : d.b.w, w2 = d.b.two ? d.b.two.w : w1;
        return Math.max(d.lw, w1 <= total * 0.24 ? w1 : Math.min(w1, w2)) + 2;
      });
      sum = need.reduce(function (a, b) { return a + b; }, 0);
      var fr = need.map(function (w) { return Math.max(0.55, Math.min(2.2, w / (sum / 4))); });
      g.style.gridTemplateColumns = fr.map(function (f) { return 'minmax(0,' + f.toFixed(3) + 'fr)'; }).join(' ');
      data.forEach(function (d) {
        var v = d.v, cw = v.clientWidth, f = parseFloat(getComputedStyle(v).fontSize), min = f * 0.72;
        var put = function () {
          var b = best(v, d.t), useOne = b.one && b.one.w <= cw, x = useOne ? b.one : (b.two || b.one || b);
          v.textContent = '';
          if (x.b) v.append(x.a, document.createElement('br'), x.b); else v.append(x.a);
          return x.w;
        };
        var w = put();
        while (w > cw + 0.5 && f > min) { f -= 0.5; v.style.fontSize = f + 'px'; w = put(); }
      });
    });
    // QR kód kol: na všech cenovkách stejně velký (23 mm před zvětšením na A6 = asi 26 mm na papíře); menší jen když se nevejde
    [].forEach.call(root.querySelectorAll('.cv-kola .cv-in'), function (inn) {
      var q = inn.querySelector('.cv-qr'), sp = inn.querySelector('.cv-specs'); if (!q || !sp) return;
      var mm = inn.offsetWidth / 130, pad = parseFloat(getComputedStyle(inn).paddingBottom);
      var free = inn.offsetHeight - pad - (sp.offsetTop + sp.offsetHeight) - 1.5 * mm;
      var h = Math.max(18 * mm, Math.min(23 * mm, free));
      q.style.height = q.style.width = h + 'px';
    });
    [].forEach.call(root.querySelectorAll('.cv-model'), function (m) {
      var s = m.firstElementChild, w = m.clientWidth, f = parseFloat(getComputedStyle(m).fontSize), min = f * 0.5;
      m.style.fontSize = '';
      f = parseFloat(getComputedStyle(m).fontSize);
      while (s.offsetWidth > w && f > min) { f -= 0.5; m.style.fontSize = f + 'px'; }
      m.classList.toggle('cv-maly', f <= min + 0.5 && s.offsetWidth > w);
    });
    [].forEach.call(root.querySelectorAll('.cv-prilby .cv-bot, .cv-tretry .cv-bot'), function (b) {
      var p = b.querySelector('.cv-pr'), q = b.querySelector('.cv-qr'), pr = b.querySelector('.cv-price');
      if (!q) return;
      var f = parseFloat(getComputedStyle(pr).fontSize);
      while (p.scrollWidth > q.getBoundingClientRect().left - p.getBoundingClientRect().left - 4 && f > 20) { f -= 2; pr.style.fontSize = f + 'px'; }
    });
  }

  /** Archy A4 se všemi cenovkami (každá položka tolikrát, kolik je ks). */
  function sheets(items, typ, loga, base) {
    var per = { kola: 4, prilby: 10, tretry: 8 }[typ], all = [];
    items.forEach(function (it) { for (var k = 0; k < Math.max(1, +it.ks || 1); k++) all.push(it); });
    var out = '';
    for (var i = 0; i < all.length; i += per) {
      var cells = all.slice(i, i + per).map(function (it) { return '<div class="cv-cell">' + tag(it, typ, loga, base) + '</div>'; }).join('');
      var cuts = typ === 'kola' ? '<div class="cv-cut" style="left:148.45mm;top:0;width:.1mm;height:210mm"></div><div class="cv-cut" style="top:104.95mm;left:0;height:.1mm;width:297mm"></div>' : '';
      out += '<div class="cv-page ' + typ + '">' + cuts + '<div class="cv-grid">' + cells + '</div></div>';
    }
    return { html: out, pocet: all.length, archu: Math.ceil(all.length / per) };
  }

  window.Cenovky = { tag: tag, fit: fit, sheets: sheets, kc: kc };

  // =================== editor sady ===================
  var root = document.getElementById('cv-ed');
  if (!root) return;
  var D = JSON.parse(document.getElementById('cv-data').textContent);
  var S = D.sada, typ = S.typ, items = S.polozky, schemata = D.schemata, base = D.base;
  var $ = function (s, el) { return (el || root).querySelector(s); };
  var post = function (url, data) {
    var fd = new FormData(); fd.append('_csrf', D.csrf);
    Object.keys(data).forEach(function (k) { fd.append(k, typeof data[k] === 'string' ? data[k] : JSON.stringify(data[k])); });
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
  };

  // ---- ukládání (automaticky, chvilku po poslední změně)
  var tmr = null, stav = $('#cv-stav');
  function ulozit() {
    clearTimeout(tmr); stav.textContent = 'Neuloženo…';
    tmr = setTimeout(function () {
      stav.textContent = 'Ukládám…';
      post(D.url + '/ulozit', { nazev: $('#cv-nazev').value, polozky: items })
        .then(function (r) { stav.textContent = r.ok ? 'Uloženo ' + new Date().toLocaleTimeString('cs-CZ', { hour: '2-digit', minute: '2-digit' }) : 'Chyba ukládání'; })
        .catch(function () { stav.textContent = 'Chyba ukládání – zkuste to znovu'; });
    }, 700);
  }
  $('#cv-nazev').addEventListener('input', ulozit);

  // ---- přidání zboží z e-shopu: vyhledávání / kategorie s obrázky, hromadný výběr
  var res = [], vybrane = {}, hq = $('#cv-q'), htm = null, hseq = 0;
  function produktOdkazy(t) { return t.split(/[\s]+/).filter(function (x) { return /-p\d+\/?/.test(x); }); }
  function hledat() {
    var q = hq.value.trim(), my = ++hseq;
    if (produktOdkazy(q).length) { res = []; vybrane = {}; kresli(); $('#cv-hinfo').textContent = 'Odkaz na produkt – klikněte na Přidat vybrané.'; $('.cv-resbar').hidden = false; return; }
    if (q.length < 2) { res = []; kresli(); $('#cv-hinfo').textContent = ''; return; }
    $('#cv-hinfo').textContent = 'Hledám na e-shopu…';
    fetch(D.base_url + '/hledat?q=' + encodeURIComponent(q), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (r) {
      if (my !== hseq) return;
      res = r.vysledky || []; vybrane = {}; kresli();
    }).catch(function () { if (my === hseq) $('#cv-hinfo').textContent = 'Hledání se nepovedlo.'; });
  }
  function filtr() {
    var sk = $('#cv-f-sklad').checked, sl = $('#cv-f-sleva').checked;
    // jen zboží, pro které je sada: kola (i dětská, elektro a odrážedla), přilby, tretry – podle názvu na e-shopu
    var druh = { kola: /^(dětské\s+)?(elektro)?kolo\b|^odrážedlo\b/i, prilby: /^(dětská\s+)?(helma|přilba)\b/i, tretry: /^(zimní\s+)?tretry\b/i }[typ];
    return res.filter(function (x) { return (!druh || druh.test(x.nazev)) && (!sk || x.dost === 'Skladem') && (!sl || x.old > x.price); });
  }
  function kresli() {
    var f = filtr(), uz = {};
    items.forEach(function (it) { uz[it.url] = 1; });
    $('#cv-res').innerHTML = f.map(function (x) {
      var on = !!vybrane[x.url];
      return '<button type="button" class="cv-r" data-u="' + esc(x.url) + '" aria-pressed="' + on + '">' +
        '<span class="ck" aria-hidden="true">' + (on ? '✓' : '') + '</span>' + (uz[x.url] ? '<span class="in tb ok">v sadě</span>' : '') +
        (x.img ? '<img loading="lazy" alt="" src="' + esc(x.img) + '">' : '') +
        '<span class="n">' + esc(x.nazev) + '</span><span class="k">' + esc(x.kod) + '</span>' +
        '<span class="p">' + kc(x.price) + (x.old > x.price ? '<s>' + kc(x.old) + '</s>' : '') + '</span>' +
        '<span class="d' + (x.dost === 'Skladem' ? ' ok' : '') + '">' + esc(x.dost) + '</span></button>';
    }).join('');
    var n = Object.keys(vybrane).length;
    var nazvy = { kola: 'kol', prilby: 'přileb', tretry: 'tretr' }[typ];
    if (res.length) $('#cv-hinfo').textContent = f.length ? 'Nalezeno ' + f.length + ' ' + nazvy + ' · vybráno ' + n : 'Žádné ' + ({ kola: 'kolo', prilby: 'přilba', tretry: 'tretry' }[typ]) + ' (nalezeno jiné zboží: ' + res.length + ')';
    else if (hq.value.trim().length >= 2 && !produktOdkazy(hq.value).length) $('#cv-hinfo').textContent = 'Nic nenalezeno.';
    $('.cv-resbar').hidden = !f.length && !produktOdkazy(hq.value).length;
    $('#cv-pridat').textContent = n ? 'Přidat vybrané (' + n + ')' : 'Přidat vybrané';
  }
  hq.addEventListener('input', function () { clearTimeout(htm); htm = setTimeout(hledat, 450); });
  hq.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(htm); hledat(); } });
  ['#cv-f-sklad', '#cv-f-sleva'].forEach(function (s) { var el = $(s); if (el) el.addEventListener('change', kresli); });
  $('#cv-res').addEventListener('click', function (e) {
    var b = e.target.closest('.cv-r'); if (!b) return;
    var u = b.dataset.u; if (vybrane[u]) delete vybrane[u]; else vybrane[u] = 1;
    kresli();
  });
  $('#cv-vse').addEventListener('click', function () {
    var f = filtr(), all = f.every(function (x) { return vybrane[x.url]; });
    f.forEach(function (x) { if (all) delete vybrane[x.url]; else vybrane[x.url] = 1; });
    kresli();
  });
  $('#cv-pridat').addEventListener('click', function () {
    var t = Object.keys(vybrane).concat(produktOdkazy(hq.value));
    if (!t.length) { hq.focus(); return; }
    var btn = this; btn.disabled = true; var msg = $('#cv-nacitam'); msg.textContent = 'Načítám ' + t.length + ' ' + (t.length === 1 ? 'položku' : 'položek') + ' z e-shopu…';
    var davky = []; for (var k = 0; k < t.length; k += 8) davky.push(t.slice(k, k + 8));
    var chyby = [], hotovo = 0, slouceno = 0;
    (function dalsi() {
      if (!davky.length) {
        btn.disabled = false; vybrane = {}; kresli(); draw(); ulozit();
        msg.innerHTML = chyby.length ? chyby.map(function (x) { return '<div class="tb bad">' + esc(x.vstup) + ': ' + esc(x.chyba) + '</div>'; }).join('') : 'Přidáno ' + hotovo + '.' + (slouceno ? ' Stejných modelů v jiné barvě za stejnou cenu: ' + slouceno + ' – mají společnou cenovku.' : '');
        return;
      }
      post(D.url + '/nacist', { odkazy: davky.shift().join('\n') }).then(function (r) {
        (r.polozky || []).forEach(function (x) {
          if (x.chyba) { chyby.push(x); return; }
          // přilby a tretry: stejný model za stejnou cenu v jiné barvě = jedna cenovka
          var klic = function (y) { return [String(y.brand).toUpperCase(), String(y.model).toUpperCase(), +y.price, +y.old].join('|'); };
          if (typ !== 'kola' && items.some(function (y) { return klic(y) === klic(x); })) { slouceno++; return; }
          items.push(x); hotovo++;
        });
        msg.textContent = 'Načítám… ' + hotovo + ' / ' + t.length;
        dalsi();
      }).catch(function () { btn.disabled = false; msg.textContent = 'Načtení se nepovedlo. Zkuste to znovu.'; });
    })();
  });

  // ---- vykreslení seznamu
  var popisky = ['Rám', 'Sada', 'Převody', 'Ráfky', 'Vidlice', 'Přehazovačka', 'Motor', 'Baterie', 'Velikost', 'Věk', 'Výška', 'Brzdy'];
  function schemaOpts() {
    return '<option value="">Použít schéma…</option>' + schemata.map(function (s) {
      return '<option value="' + s.id + '">' + esc(s.nazev) + (s.kategorie ? ' (výchozí: ' + esc(s.kategorie) + ')' : '') + '</option>';
    }).join('') + '<option value="pravidla">Původní pravidla kategorie</option>';
  }
  function tileRows(it, i) {
    var opts = popisky.concat(Object.keys(it.vybava || {})).filter(function (v, k, a) { return a.indexOf(v) === k; });
    return (it.dlazdice || []).map(function (d, j) {
      var o = opts.indexOf(d[0]) < 0 ? [d[0]].concat(opts) : opts;
      return '<div class="cv-dl" draggable="true" data-i="' + i + '" data-j="' + j + '">' +
        '<span class="cv-grip" title="Přetáhněte na jiné místo" aria-hidden="true">⋮⋮</span>' +
        '<select data-f="dl" aria-label="Údaj ' + (j + 1) + '">' + o.map(function (x) { return '<option' + (x === d[0] ? ' selected' : '') + '>' + esc(x) + '</option>'; }).join('') + '</select>' +
        '<input data-f="dv" value="' + esc(d[1]) + '" aria-label="Hodnota ' + (j + 1) + '">' +
        '<span class="cv-arr"><button type="button" data-a="vlevo" title="Posunout doleva" aria-label="Posunout doleva"' + (j ? '' : ' disabled') + '>←</button>' +
        '<button type="button" data-a="vpravo" title="Posunout doprava" aria-label="Posunout doprava"' + (j < 3 ? '' : ' disabled') + '>→</button></span></div>';
    }).join('');
  }
  function card(it, i) {
    var warn = [];
    if (it.skladem === false) warn.push('<span class="tb bad">Není skladem na prodejně</span>');
    if (it.cenaOd) warn.push('<span class="tb todo">Cena se liší podle velikosti – zkontrolujte cenu</span>');
    var vel = (it.velikosti || []).length ? '<div class="cv-vel">' + it.velikosti.map(function (v) {
      return '<span class="' + (v[1] === 'Skladem' ? 'ok' : '') + '" title="' + esc(v[1]) + '">' + esc(v[0]) + '</span>';
    }).join('') + '</div>' : '';
    var f = function (lbl, key, attrs) { return '<label><span>' + lbl + '</span><input data-f="' + key + '" value="' + esc(it[key] == null || (key === 'old' && !+it[key]) ? '' : it[key]) + '"' + (attrs || '') + '></label>'; };
    var kola = typ === 'kola' ? '<div class="cv-dls"><div class="cv-dlh"><b>Dlaždice</b>' +
        '<select data-a="schema" aria-label="Použít schéma">' + schemaOpts() + '</select>' +
        '<button type="button" class="lnk" data-a="ulozschema">Uložit jako schéma</button></div>' + tileRows(it, i) +
        '<div class="cv-sf" hidden><input data-f="sn" placeholder="Název schématu, např. Gravel – s plášti">' +
        '<label class="ck"><input type="checkbox" data-f="sk"> Výchozí pro ' + esc(it.kategorie || 'tuto kategorii') + '</label>' +
        '<button type="button" class="btn" data-a="ulozsch">Uložit</button></div></div>' : '';
    return '<article class="cv-it card" data-i="' + i + '">' +
      '<div class="cv-ih"><div><b>' + esc(it.nazev || it.model) + '</b> <span class="mut">' + esc(it.kod || '') + '</span>' +
      (it.url ? ' · <a href="' + ESHOP + esc(it.url) + '" target="_blank" rel="noopener">e-shop ↗</a>' : '') + '<div class="cv-w">' + warn.join('') + '</div>' + vel + '</div>' +
      '<div class="cv-ia"><button type="button" data-a="nahoru" aria-label="Posunout výš" title="Výš"' + (i ? '' : ' disabled') + '>↑</button><button type="button" data-a="dolu" aria-label="Posunout níž" title="Níž"' + (i < items.length - 1 ? '' : ' disabled') + '>↓</button>' +
      '<button type="button" data-a="kopie" title="Přidat kopii">Kopie</button><button type="button" data-a="pryc" class="del" title="Odebrat ze sady">Odebrat</button></div></div>' +
      '<div class="cv-ib"><div class="cv-prev cv-prev-' + typ + '"><div class="cv-sc">' + tag(it, typ, D.loga, base) + '</div></div>' +
      '<div class="cv-form"><div class="cv-g g2">' + f('Značka', 'brand') + f('Model', 'model') + '</div>' +
      '<div class="cv-g g3">' + f('Cena Kč', 'price', ' inputmode="numeric"') + f('Původní cena Kč', 'old', ' inputmode="numeric" placeholder="bez slevy"') + f('Kusů', 'ks', ' inputmode="numeric"') + '</div>' +
      '<div class="cv-g g1">' + f('QR kód vede na', 'qr', ' placeholder="/cesta-na-e-shopu/"' + (it.bez_qr ? ' disabled' : '')) + '</div>' +
      '<div class="cv-g gq">' + (typ === 'kola' ? '<label><span>Text u QR</span><select data-f="barvy"' + (it.bez_qr ? ' disabled' : '') + '><option value="1"' + (+it.barvy > 1 ? '' : ' selected') + '>Detail, geometrie a velikosti</option><option value="2"' + (+it.barvy > 1 ? ' selected' : '') + '>Všechny barvy</option></select></label>' : '') +
      '<label class="ck"><input type="checkbox" data-f="bez_qr"' + (it.bez_qr ? ' checked' : '') + '> Bez QR kódu</label></div>' + kola + '</div></div></article>';
  }
  function draw() {
    var l = $('#cv-list');
    l.innerHTML = items.length ? items.map(card).join('') : '<p class="cv-empty">Sada je prázdná. Vložte nahoře odkazy z e-shopu a klikněte na Načíst.</p>';
    $('#cv-pocet').textContent = pocet();
    requestAnimationFrame(function () { scaleAll(); fit(l); });
  }
  function pocet() { var n = items.reduce(function (s, it) { return s + Math.max(1, +it.ks || 1); }, 0), per = { kola: 4, prilby: 10, tretry: 8 }[typ]; return n + ' ks · ' + Math.ceil(n / per) + ' ' + (Math.ceil(n / per) === 1 ? 'arch' : 'archy') + ' A4'; }
  function scaleAll() {
    [].forEach.call(root.querySelectorAll('.cv-prev'), function (p) {
      var t = p.querySelector('.cv-tag'), sc = p.querySelector('.cv-sc');
      var k = Math.min(1, p.clientWidth / t.offsetWidth);
      sc.style.transform = 'scale(' + k + ')'; p.style.height = (t.offsetHeight * k) + 'px';
    });
  }
  window.addEventListener('resize', scaleAll);
  function redrawOne(i) {
    var c = root.querySelector('.cv-it[data-i="' + i + '"] .cv-sc');
    c.innerHTML = tag(items[i], typ, D.loga, base); fit(c); scaleAll();
    $('#cv-pocet').textContent = pocet();
  }

  // ---- úpravy polí
  root.addEventListener('input', function (e) {
    var el = e.target, c = el.closest('.cv-it'); if (!c || !el.dataset.f) return;
    var i = +c.dataset.i, it = items[i], f = el.dataset.f;
    if (f === 'sn' || f === 'sk') return;
    if (f === 'dv') { it.dlazdice[+el.closest('.cv-dl').dataset.j][1] = el.value; }
    else if (f === 'dl') {
      var j = +el.closest('.cv-dl').dataset.j, lab = el.value;
      it.dlazdice[j] = [lab, hodnota(it, lab)];
      el.closest('.cv-dl').querySelector('[data-f=dv]').value = it.dlazdice[j][1];
    }
    else if (f === 'bez_qr') { it.bez_qr = el.checked; c.querySelectorAll('[data-f=qr],[data-f=barvy]').forEach(function (x) { x.disabled = el.checked; }); }
    else if (['price', 'old', 'ks', 'barvy'].indexOf(f) >= 0) it[f] = parseInt(String(el.value).replace(/\D/g, ''), 10) || 0;
    else it[f] = el.value;
    redrawOne(i); ulozit();
  });
  function hodnota(it, lab) {
    if (it.navrhy && it.navrhy[lab]) return it.navrhy[lab];
    var z = D.zdroje[lab] || [lab], v = it.vybava || {};
    for (var k = 0; k < z.length; k++) if (v[z[k]]) { var s = v[z[k]]; var c = s.indexOf(','); return (c > 2 && ['Věk', 'Výška'].indexOf(lab) < 0) ? s.slice(0, c) : s; }
    if (lab === 'Převody') return prevody(v);
    return '';
  }
  function prevody(v) {
    var kl = v['Převodník'] || v['Kliky'] || '', ka = v['Kazeta'] || v['Pastorky'] || '';
    var m = ka.match(/(\d{1,2})\s*[-–]\s*(\d{2})/), z;
    if (!m) return '';
    var t = kl.match(/\b(\d{2}(?:\/\d{2}){1,2})\b|\b(\d{2})\s*T\b/);
    if (t) z = t[1] || t[2];
    else { var b = kl.match(/\b(2[6-9]|[3-5]\d)\b(?!\s*(?:mm|cm|°|\.))/); if (!b) return ''; z = b[1]; }
    return z + ' × ' + m[1] + '–' + m[2];
  }

  // ---- tlačítka
  root.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b || !b.dataset.a) return;
    var c = b.closest('.cv-it'), i = c ? +c.dataset.i : -1, it = items[i], a = b.dataset.a;
    if (a === 'nahoru' || a === 'dolu') { var k = a === 'nahoru' ? i - 1 : i + 1; items.splice(k, 0, items.splice(i, 1)[0]); draw(); ulozit(); }
    else if (a === 'kopie') { var x = JSON.parse(JSON.stringify(it)); x.id = Math.random().toString(16).slice(2, 14); items.splice(i + 1, 0, x); draw(); ulozit(); }
    else if (a === 'pryc') { items.splice(i, 1); draw(); ulozit(); }
    else if (a === 'vlevo' || a === 'vpravo') { var j = +b.closest('.cv-dl').dataset.j, t = a === 'vlevo' ? j - 1 : j + 1; presun(i, j, t); }
    else if (a === 'ulozschema') { var sf = $('.cv-sf', c); sf.hidden = !sf.hidden; if (!sf.hidden) $('[data-f=sn]', sf).focus(); }
    else if (a === 'ulozsch') {
      var nm = $('[data-f=sn]', c).value.trim(); if (!nm) { $('[data-f=sn]', c).focus(); return; }
      post(D.base_url + '/schema', { nazev: nm, dlazdice: it.dlazdice.map(function (d) { return d[0]; }), kategorie: $('[data-f=sk]', c).checked ? (it.kategorie || '') : '' })
        .then(function (r) { if (r.ok) { schemata = r.schemata; draw(); stav.textContent = 'Schéma „' + nm + '“ uloženo'; } });
    }
  });
  root.addEventListener('change', function (e) {
    var el = e.target; if (el.dataset.a !== 'schema' || !el.value) return;
    var i = +el.closest('.cv-it').dataset.i, it = items[i], labels;
    if (el.value === 'pravidla') labels = D.pravidla[it.kategorie] || D.pravidla['Ostatní'];
    else labels = (schemata.filter(function (s) { return String(s.id) === el.value; })[0] || {}).dlazdice;
    if (!labels) return;
    it.dlazdice = labels.map(function (l) { return [l, hodnota(it, l) || (l === 'Převody' && it.kategorie === 'Dětská' ? 'Bez převodů' : '')]; });
    draw(); ulozit();
  });
  function presun(i, j, t) { var d = items[i].dlazdice; if (t < 0 || t > 3) return; d.splice(t, 0, d.splice(j, 1)[0]); draw(); ulozit(); }

  // ---- přetahování dlaždic (myš) a dotyk
  var drag = null;
  root.addEventListener('dragstart', function (e) { var d = e.target.closest && e.target.closest('.cv-dl'); if (!d) return; drag = { i: +d.dataset.i, j: +d.dataset.j }; d.classList.add('drag'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', ''); } catch (x) {} });
  root.addEventListener('dragover', function (e) { var d = e.target.closest && e.target.closest('.cv-dl'); if (drag && d && +d.dataset.i === drag.i) { e.preventDefault(); d.classList.add('over'); } });
  root.addEventListener('dragleave', function (e) { var d = e.target.closest && e.target.closest('.cv-dl'); if (d) d.classList.remove('over'); });
  root.addEventListener('drop', function (e) { var d = e.target.closest && e.target.closest('.cv-dl'); if (!drag || !d) return; e.preventDefault(); var t = +d.dataset.j; if (+d.dataset.i === drag.i && t !== drag.j) presun(drag.i, drag.j, t); drag = null; });
  root.addEventListener('dragend', function () { drag = null; [].forEach.call(root.querySelectorAll('.cv-dl'), function (x) { x.classList.remove('drag', 'over'); }); });
  var touch = null;
  root.addEventListener('touchstart', function (e) { var g = e.target.closest('.cv-grip'); if (!g) return; var d = g.closest('.cv-dl'); touch = { i: +d.dataset.i, j: +d.dataset.j, el: d }; d.classList.add('drag'); }, { passive: true });
  root.addEventListener('touchmove', function (e) { if (!touch) return; e.preventDefault(); }, { passive: false });
  root.addEventListener('touchend', function (e) {
    if (!touch) return; var p = e.changedTouches[0], el = document.elementFromPoint(p.clientX, p.clientY), d = el && el.closest('.cv-dl');
    touch.el.classList.remove('drag');
    if (d && +d.dataset.i === touch.i && +d.dataset.j !== touch.j) presun(touch.i, touch.j, +d.dataset.j);
    touch = null;
  });

  // prázdné dlaždice doplnit, pokud už jde hodnotu dopočítat (např. převody z klik a kazety)
  items.forEach(function (it) { (it.dlazdice || []).forEach(function (d) { if (!d[1]) d[1] = hodnota(it, d[0]); }); });
  draw();
  if (document.fonts) Promise.all(['10px CvS', '10px CvSS', '10px CvG', '500 10px CvG'].map(function (f) { return document.fonts.load(f); })).then(draw);
})();
