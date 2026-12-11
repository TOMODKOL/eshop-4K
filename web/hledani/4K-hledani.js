/* 4K – vlastní vyhledávání na 4kluciodkol.cz (zkušební verze 23. 11. 2026).
   Našeptávač pod polem „Zadejte hledaný výraz…“ a vlastní stránka výsledků /hledat/?q=…
   Index produktů (index.json vedle tohoto souboru) vzniká z výpisů kategorií e-shopu.
   Zapíná se jen pro toho, kdo otevře web s #hledani=1 (vypnutí #hledani=0; web otazník v adrese zahodí) – zákazníci zatím vidí původní hledání. */
(function () {
  'use strict';
  if (window.K4H) return;
  var ME = document.currentScript && document.currentScript.src || '';
  var BASE = ME.replace(/[^\/]*$/, '');
  // index přímo z GitHubu: obnoví se do 5 minut po nočním sestavení (jsDelivr si větev @main drží i půl dne)
  var INDEX = /cdn\.jsdelivr\.net\/gh\/TOMODKOL\/eshop-4K@main\//.test(BASE) ? 'https://raw.githubusercontent.com/TOMODKOL/eshop-4K/main/web/hledani/index.json' : BASE + 'index.json';
  var CDN = 'https://cdn.4kluciodkol.cz/images/0/';
  var K4H = window.K4H = { ready: null };
  var ROZ = {}, DELKA = /\s(\d+(?:[,.]\d+)?)\s?mm\b/i;

  /* ---------- text ---------- */
  function norm(s) { return String(s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, ' ').trim(); }
  function stem(t) {
    if (t.length < 5 || /\d/.test(t)) return t;
    return t.replace(/(ami|ach|ech|ich|ych|emi|ovy|ove|ovi|ou|em|y|a|e|i|o|u)$/, '');
  }
  var BIG = Object.create(null), PREDP = { bez: 1, pod: 1, nad: 1, pre: 1, pri: 1, roz: 1, pro: 1, vy: 1, za: 1, do: 1, od: 1, ne: 1, sou: 1, mezi: 1, proti: 1, celo: 1, dvou: 1, jedno: 1, polo: 1 };
  var STOP = { a: 1, na: 1, do: 1, pro: 1, s: 1, se: 1, v: 1, ve: 1, z: 1, k: 1, i: 1, the: 1, and: 1 };
  // slova, která lidé píšou jinak než my (klíč i hodnota už normalizované, hodnoty se hledají místo klíče)
  var SYN = {
    fyzik: 'fizik', fizyk: 'fizik', casteli: 'castelli', kastelli: 'castelli', kasteli: 'castelli', canondale: 'cannondale', kanondale: 'cannondale',
    asos: 'assos', sportfull: 'sportful', maxis: 'maxxis', schimano: 'shimano', simano: 'shimano', sram: 'sram', poc: 'poc', vait: 'whyte', wajt: 'whyte',
    prilba: 'helma', prilby: 'helma', boty: 'tretry', obuv: 'tretry', tretra: 'tretry', jersey: 'dres', brejle: 'bryle', plast: 'plast', pneumatika: 'plast', pneu: 'plast', galuska: 'plast',
    bidon: 'lahev', flasa: 'lahev', flaska: 'lahev', kosik: 'kosik', drzak: 'kosik', ekolo: 'elektrokolo', ebike: 'elektrokolo', elektrokola: 'elektrokolo',
    kalhotky: 'kalhoty', bibshort: 'kratasy', bibshorts: 'kratasy', vlozka: 'kratasy', navlek: 'navleky', retez: 'retez', kazeta: 'kazeta', svetlo: 'svetlo', svetla: 'svetlo',
    hustilka: 'pumpa', pumpicka: 'pumpa', zamek: 'zamek', satky: 'satek', nakrcnik: 'satek', cepice: 'cepice', kulich: 'cepice',
    // ze statistik BSADMIN „bez výsledků“ (1. 1.–24. 11. 2026)
    majola: 'maloja', maloya: 'maloja', sedacka: 'sedlo', sedacky: 'sedlo', gabba: 'perfetto', gabra: 'perfetto', lahve: 'lahev', lahvicka: 'lahev', lahvi: 'lahev',
    triko: 'tricko', tricko: 'triko', kompresor: 'pumpa', manometr: 'pumpa', plastenka: 'nepromokava', plastenky: 'nepromokava', lady: 'w', zenske: 'damske', zensky: 'damsky',
    // české barvy → názvy barev výrobců (anglicky)
    zluta: 'yellow', zluty: 'yellow', zlute: 'yellow', ruzova: 'pink', ruzovy: 'pink', ruzove: 'pink', cerna: 'black', cerny: 'black', cerne: 'black',
    bila: 'white', bily: 'white', bile: 'white', modra: 'blue', modry: 'blue', modre: 'blue', cervena: 'red', cerveny: 'red', cervene: 'red',
    zelena: 'green', zeleny: 'green', zelene: 'green', seda: 'gray', sedy: 'gray', sede: 'gray', oranzova: 'orange', oranzovy: 'orange', oranzove: 'orange',
    silva: 'silca', cyklocomputer: 'navigace', cyklopocitac: 'navigace', pocitac: 'navigace', computer: 'navigace', gps: 'navigace', tachometr: 'tachometry', tachacek: 'tachometry',
    fialova: 'purple', fialovy: 'purple', fialove: 'purple', hneda: 'brown', hnedy: 'brown', hnede: 'brown'
  };
  // dotazy, které nejsou zboží: místo „nic jsme nenašli“ nabídnout stránku
  var STRANKY = [
    { k: /reklam|vrac|vrat|vymen|odstoup|formular/, t: 'Vrácení, výměna a reklamace', u: 'https://client.4kluciodkol.cz/vratky' },
    { k: /reklam/, t: 'Reklamační podmínky', u: '/reklamacni-podminky/' },
    { k: /servis|cenik|oprav/, t: 'Servis a ceník', u: '/servis/' },
    { k: /kontakt|telefon|adresa|oteviraci|prodejn|kde jste/, t: 'Kontakt a otevírací doba', u: '/kontakt/' },
    { k: /obchodni podminky|doprav|postovn|platb/, t: 'Obchodní podmínky, doprava a platba', u: '/obchodni-podminky/' }
  ];
  function stranky(q) { var n = norm(q); return STRANKY.filter(function (x) { return x.k.test(n); }); }
  K4H.stranky = stranky;

  /* ---------- index ---------- */
  var D = null, VOC = null, VKEYS = null, KOLA = {}, EKOLA = {}, GRP = {}, LAB = {};
  function load() {
    if (K4H.ready) return K4H.ready;
    return (K4H.ready = fetch(INDEX, { cache: 'no-cache' }).then(function (r) { return r.json(); }).then(function (d) {
      D = d; VOC = Object.create(null);
      function add(t, i, w) {
        if (!t || STOP[t]) return;
        var a = VOC[t] || (VOC[t] = {});
        if (!(a[i] >= w)) a[i] = w;
      }
      d.p.forEach(function (p, i) {
        var nm = norm(p[1]).split(' '), cat = d.c[p[6]] || ['', ''], br = norm(d.b[p[5]] || '');
        nm.forEach(function (t, k) {
          add(stem(t), i, k === 0 ? 3.4 : 3);   // první slovo = druh zboží (helma, dres, kolo…)
          if (k && nm[k - 1]) { add(nm[k - 1] + t, i, 3); BIG[nm[k - 1] + t] = 1; }   // „super six“ i „supersix“
        });
        br.split(' ').forEach(function (t) { add(stem(t), i, 3); });
        if (br) add(br.replace(/ /g, ''), i, 3);
        var segs = cat[0].split(' > ').slice(1), kolo = /^Eshop > Jízdní kola/.test(cat[0]);
        // u kol plná váha i pro nadřazené kategorie („gravel“ → Jízdní kola > Gravel > …, 1. 12. 2026)
        segs.forEach(function (s, k) { norm(s).split(' ').forEach(function (t) { add(stem(t), i, k === segs.length - 1 || kolo ? 3 : 1.5); }); });
        if (p[7]) add(norm(p[7]).replace(/ /g, ''), i, 4);
        if (p[8]) add(String(p[8]), i, 4);
      });
      VKEYS = Object.keys(VOC);
      if (!d.p || d.p.length < 1000) throw new Error('málo produktů');
      // barevné varianty téhož modelu (p[9] = skupina) a jejich popisek = to, čím se názvy liší
      d.p.forEach(function (p, i) { if (p[9] != null) (GRP[p[9]] || (GRP[p[9]] = [])).push(i); });
      // rozměr v názvu („42 mm“): skupina může mít víc rozměrů (délky ventilků, šířky sedel) → popisky a dlaždice barev
      // se počítají zvlášť pro každý rozměr, rozměr se vybírá tlačítky (1. 12. 2026)
      d.p.forEach(function (p, i) { var m = DELKA.exec(p[1]); if (m) ROZ[i] = m[1].replace('.', ',') + ' mm'; });
      var POD = {};
      Object.keys(GRP).forEach(function (g) { GRP[g].forEach(function (i) { var k = g + '|' + (ROZ[i] || ''); (POD[k] || (POD[k] = [])).push(i); }); });
      Object.keys(POD).forEach(function (g) {
        var ids = POD[g]; if (ids.length < 2) { LAB[ids[0]] = (ROZ[ids[0]] ? d.p[ids[0]][1].replace(DELKA, '') : d.p[ids[0]][1]).split(' ').pop(); return; }
        var t = ids.map(function (i) { return d.p[i][1].split(' '); }), n = 0;
        while (t.every(function (x) { return x[n] !== undefined && x[n].toLowerCase() === t[0][n].toLowerCase(); })) n++;
        // „iPhone 18 Pro - Ocean“ × „iPhone 18 Pro Max - Ocean“: když se některé liší modelem a jiné jen barvou, ukázat i model
        var dash = t.map(function (x) { return /^[-–]$/.test(x[n] || ''); });
        if (n > 0 && dash.some(Boolean) && !dash.every(Boolean)) n--;
        ids.forEach(function (i, k) { LAB[i] = t[k].slice(n).join(' ').replace(/^[-–\s]+/, '').replace(/\s+[-–]\s+/g, ' · ') || d.p[i][1]; });
      });
      d.c.forEach(function (c, ci) { if (/^Eshop > (Jízdní kola|Elektrokola)/.test(c[0])) KOLA[ci] = 1; if (/Elektrokola/.test(c[0])) EKOLA[ci] = 1; });
      return d;
    })['catch'](function (e) { K4H.off = true; throw e; }));   // data nejdou načíst → vrátí se původní hledání BSSHOP
  }

  // Damerau–Levenshtein s ořezem → { d: vzdálenost, cele: true = celé slovo, false = jen začátek slova b (pref) }
  function lev(a, b, max, pref) {
    var NE = { d: max + 1, cele: true };
    var delka = b.length;
    if (pref) b = b.slice(0, a.length + max); else if (Math.abs(a.length - b.length) > max) return NE;
    var p2 = null, p = [], c, i, j;
    for (j = 0; j <= b.length; j++) p[j] = j;
    for (i = 1; i <= a.length; i++) {
      c = [i]; var lo = i;
      for (j = 1; j <= b.length; j++) {
        var x = Math.min(p[j] + 1, c[j - 1] + 1, p[j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
        if (p2 && i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) x = Math.min(x, p2[j - 2] + 1);
        c[j] = x; if (x < lo) lo = x;
      }
      if (lo > max) return NE;
      p2 = p; p = c;
    }
    var d = p[b.length], cele = b.length === delka;
    // začátek delšího slova: nejlepší shoda s prvními a.length ± max znaky
    if (pref) for (j = Math.max(1, a.length - max); j < b.length; j++) if (p[j] < d) { d = p[j]; cele = false; }
    return d <= max ? { d: d, cele: cele } : NE;
  }

  // pro jedno slovo dotazu: { index produktu: skóre }
  function matchTerm(q, last) {
    // slovo s číslicí = kód / označení (61801, 12x21x5): jen přesně nebo jako začátek kódu, podobné kódy (61803, 6801)
    // jen jako záchrana při překlepu, když přesná shoda není vůbec (8. 12. 2026)
    var out = {}, s = stem(q), cis = /\d/.test(q);
    function take(t, qual) {
      var a = VOC[t]; if (!a) return;
      for (var i in a) { var v = a[i] * qual; if (!(out[i] >= v)) out[i] = v; }
    }
    take(s, 1); if (s !== q) take(q, 1);
    if (SYN[q]) take(stem(SYN[q]), 0.95);
    var minPref = last ? 1 : 3;
    if (s.length >= minPref) {
      for (var k = 0; k < VKEYS.length; k++) {
        var t = VKEYS[k];
        if (t.length > s.length && t.lastIndexOf(s, 0) === 0) take(t, s.length >= 3 ? 0.9 : 0.6);
      }
    }
    // část slova uvnitř jiného slova („duše“ → bezdušové ventilky, Bezduše; „sada“ → „opravnasada“), jen když od začátku slova skoro nic nenajdeme (4. 12. 2026)
    if (!cis && s.length >= 4 && Object.keys(out).length < 3) {
      var sz = s.replace(/[aeiouy]$/, '');   // slova v indexu jsou zkrácená („bezdušové“ → „bezdusov“), proto bez koncové samohlásky
      // jen za českou předponou („bez|duš“, „celo|odpruž“), jinak by „duše“ našlo „Dusk“ nebo „Industrial“
      for (var z = 0; z < VKEYS.length; z++) {
        var w = VKEYS[z], at = w.indexOf(sz, 2);
        if (at > 0 && w.length > sz.length && PREDP[w.slice(0, at)] && !BIG[w]) take(w, 0.75);   // ne spojená dvě slova („Pro Dusk“)
      }
    }
    // překlepy (11. 12. 2026): „ellektrok“ → elektrokolo, „sedo“ → sedla, „cannodale“ → Cannondale.
    // Běží vždy, když slovo samo v indexu není (dřív jen při méně než 3 výsledcích, a nedopsané slovo s překlepem nenašlo nic).
    // Porovnává se i se začátkem delšího slova (dotaz bývá nedopsaný). Bere se jen nejbližší vzdálenost,
    // krátká slova (4–5 znaků) jen na častá slova; jiné první písmeno jen u slov od 8 znaků nebo při prohození prvních dvou (druh zboží, ne náhodný model).
    var presne = VOC[s] || VOC[q] || SYN[q];
    if (cis ? !Object.keys(out).length && s.length >= 5 : !presne && s.length >= 4) {
      var max = s.length >= 8 ? 2 : 1, kratke = s.length < 6, kand = [], best = max + 1;
      for (var m = 0; m < VKEYS.length; m++) {
        var u = VKEYS[m];
        // jiné první písmeno jen u delších slov nebo když jsou prohozená první dvě („rbyle“ → brýle, „elzyne“ → Lezyne)
        if (u === s || u.length < s.length - max || (u[0] !== s[0] && (kratke || max === 1) && !(u[0] === s[1] && u[1] === s[0]))) continue;
        var dd = lev(s, u, max, s.length >= 5 && !cis), cele = dd.cele;
        dd = dd.d;
        if (dd > max || dd > best) continue;
        if (kratke && Object.keys(VOC[u]).length < (s.length < 5 ? 15 : 5)) continue;
        if (dd < best) { best = dd; kand = []; }
        kand.push([u, cele]);
      }
      kand.forEach(function (x) { take(x[0], (best === 1 ? 0.8 : 0.55) * (x[1] ? 1 : 0.9)); });
    }
    return out;
  }

  function search(query) {
    // text v uvozovkách ("61801 LLB", „…“) musí být v názvu nebo kódu přesně v tomto pořadí (8. 12. 2026)
    var fraze = [];
    String(query).replace(/["„“”]([^"„“”]+)["„“”]?/g, function (x, f) { var n = norm(f); if (n) fraze.push(' ' + n + ' '); return ' '; });
    var raw = norm(query).split(' ').filter(function (t) { return t && !STOP[t]; });
    if (!raw.length) return { items: [], ignored: [] };
    // spojit sousední slova, když spojení existuje („super six“ → „supersix“)
    var terms = [];
    for (var i = 0; i < raw.length; i++) {
      if (i + 1 < raw.length && VOC[stem(raw[i] + raw[i + 1])]) { terms.push(raw[i] + raw[i + 1]); i++; }
      else terms.push(raw[i]);
    }
    var sets = [], ignored = [];
    terms.forEach(function (t, k) {
      var m = matchTerm(t, k === terms.length - 1);
      if (Object.keys(m).length) sets.push(m); else ignored.push(t);
    });
    if (!sets.length) return { items: [], ignored: ignored };
    // dotaz na druh kola bez „elektro“ (horská kola, gravel…) → klasická kola před elektrokoly (1. 12. 2026)
    var bezEl = raw.some(function (t) { return /^(kol|horsk|silnic|gravel|mtb|celoodpr|pevn|krosov|trek|mestsk|cyklokros)/.test(t); }) &&
      !raw.some(function (t) { return /^(elektr|ebike|ekol|bosch|motor|baterie)/.test(t); });
    var res = [], all = {}, relaxed = false;
    sets.forEach(function (m) { for (var x in m) all[x] = 1; });
    // všechna slova musí sedět; když nesedí nic, stačí všechna kromě jednoho („dámský dres krátký rukáv“)
    for (var pass = 0; pass < 2 && !res.length; pass++) {
    if (pass === 1) { if (sets.length < 2) break; relaxed = true; }
    for (var id in all) {
      var sc = 0, miss = 0;
      for (var j = 0; j < sets.length; j++) { var v = sets[j][id]; if (v == null) miss++; else sc += v; }
      if (miss > pass) continue;
      var p = D.p[id];
      sc *= p[4] === 1 ? 1.15 : p[4] === 2 ? 1.05 : 0.8;
      if (KOLA[p[6]]) sc *= 1.25;   // kola jsou hlavní sortiment – při shodě dopředu
      if (bezEl && EKOLA[p[6]]) sc *= 0.6;
      res.push([+id, sc]);
    }
    }
    if (fraze.length) res = res.filter(function (r) {
      var p = D.p[r[0]], t = ' ' + norm(p[1] + ' ' + (p[7] || '') + ' ' + (p[8] || '')) + ' ';
      return fraze.every(function (f) { return t.indexOf(f) >= 0; });
    });
    res.sort(function (a, b) { return b[1] - a[1] || (D.p[b[0]][4] === 1) - (D.p[a[0]][4] === 1) || D.p[b[0]][3] - D.p[a[0]][3]; });
    var seen = {}, items = [];
    res.forEach(function (r) { var g = D.p[r[0]][9]; if (g == null || GRP[g].length < 2) items.push(r[0]); else if (!seen[g]) { seen[g] = 1; items.push(r[0]); } });
    return { items: items, ignored: ignored, terms: terms, relaxed: relaxed };
  }
  K4H.search = function (q) { return load().then(function () { return search(q); }); };

  /* ---------- pomocné pro zobrazení ---------- */
  function pid(i) { var m = /-p(\d+)\/?$/.exec(D.p[i][0]); return m ? +m[1] : 0; }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function cena(n) { return n ? String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, ' ') + ' Kč' : ''; }
  function img(p, size) { return p[2] ? CDN + p[2].replace('|', '/' + size + '/') : ''; }
  var DOST = ['', 'Skladem', 'Skladem u dodavatele'];   // 0 = není skladem: nic nepsat („Na objednávku“ neuvádíme, 26. 11. 2026); 2 = u dodavatele (ze štítku výpisu, crawl.py od 10. 12. 2026)
  function dost(p) { return DOST[p[4]] ? '<span class="k4h-s k4h-s' + p[4] + '">' + DOST[p[4]] + '</span>' : ''; }
  function skupina(i) {   // barvy téhož výrobku ve stejném rozměru
    var g = D.p[i][9]; if (g == null || !GRP[g]) return [];
    var ids = GRP[g].filter(function (j) { return (ROZ[j] || '') === (ROZ[i] || ''); });
    // dvě karty se stejným popiskem (starší ročník, zdvojená karta) → jen jedna dlaždice: aktuální stránka, jinak ta skladem (1. 12. 2026),
    // při stejné dostupnosti novější karta (vyšší ID), ať se z jiné barvy nevrací na starou kartu (6. 12. 2026)
    var naj = {}, R = { 1: 0, 2: 1, 0: 2 };
    ids.forEach(function (j) { var l = (LAB[j] || '').toLowerCase(), k = naj[l], rj = R[D.p[j][4]], rk = k == null ? 0 : R[D.p[k][4]];
      if (k == null || j === i || (k !== i && (rj < rk || (rj === rk && pid(j) > pid(k))))) naj[l] = j; });
    ids = ids.filter(function (j) { return naj[(LAB[j] || '').toLowerCase()] === j; });
    return ids.length > 1 ? ids.sort(function (a, b) { return (LAB[a] || '').localeCompare(LAB[b] || '', 'cs'); }) : [];
  }
  function rozmery(i) {   // [[rozměr, produkt]] – ke každému rozměru stejná barva, když existuje
    var g = D.p[i][9], by = {}; if (g == null || !GRP[g] || !ROZ[i]) return [];
    GRP[g].forEach(function (j) { var r = ROZ[j]; if (!r) return; if (!by[r] || LAB[j] === LAB[i]) by[r] = j; });
    var r = Object.keys(by); if (r.length < 2) return [];
    return r.sort(function (a, b) { return parseFloat(a.replace(',', '.')) - parseFloat(b.replace(',', '.')); }).map(function (x) { return [x, x === ROZ[i] ? i : by[x]]; });
  }
  function varianty(i) { return skupina(i).filter(function (j) { return j !== i; }); }
  // všechny karty skupiny (barvy i rozměry) – pro počty a pro rozbalení malých výsledků (4. 12. 2026)
  function clen(i) { var g = D.p[i][9], m = g != null && GRP[g] && GRP[g].length > 1 ? GRP[g] : null; return m ? [i].concat(m.filter(function (j) { return j !== i; })) : [i]; }
  function pocet(items) { return items.reduce(function (s, i) { return s + clen(i).length; }, 0); }
  function nProd(n) { return n + ' ' + (n === 1 ? 'produkt' : n >= 2 && n <= 4 ? 'produkty' : 'produktů'); }
  // málo výsledků → každá barva jako samostatná karta (jako ve výpisu kategorie), jinak jedna karta za model + „další varianty“
  function rozbal(items, max, ok) {
    if (pocet(items) > max) return null;
    var out = []; items.forEach(function (i) { clen(i).forEach(function (j) { if (j === i || !ok || ok(j)) out.push(j); }); });
    return out;
  }
  function nVar(n) { return n + ' ' + (n === 1 ? 'další varianta' : n < 5 ? 'další varianty' : 'dalších variant'); }
  // dlaždice variant: malá fotka + to, čím se varianta liší (barva, model); aktuální zvýrazněná
  function dlazdice(ids, cur) {
    return '<div class="k4h-vt">' + ids.map(function (j) {
      var p = D.p[j];
      // tečka dostupnosti (10. 12. 2026): zelená = skladem u nás i u dodavatele, červená = není skladem; slovy jen v popisku po najetí
      return '<a href="' + esc(p[0]) + '" title="' + (DOST[p[4]] || 'Není skladem') + '"' + (j === cur ? ' class="k4h-cur"' : '') + '><span class="k4h-dot k4h-dot' + (p[4] ? 1 : 0) + '"></span><span class="k4h-vi" style="background-image:url(\'' + esc(img(p, 0)) + '\')"></span><span class="k4h-vl">' + esc(LAB[j] || p[1]).replace(/\//g, '/<wbr>') + '</span></a>';
    }).join('') + '</div>';
  }
  function vKat(i, path) { var c = D.c[D.p[i][6]]; return !!c && (c[0] === path || c[0].lastIndexOf(path + ' > ', 0) === 0); }
  function catName(ci) { var c = D.c[ci]; return c ? c[0].split(' > ').slice(1).join(' › ') : ''; }

  function categories(items, q) {
    var cnt = {}, nq = norm(q).split(' ').map(stem);
    items.slice(0, 400).forEach(function (i) { var c = D.p[i][6]; cnt[c] = (cnt[c] || 0) + 1; });
    // kategorie, jejichž název odpovídá dotazu (např. „gravel“ → Jízdní kola › Gravel)
    D.c.forEach(function (c, ci) {
      if (!c[1]) return;
      var last = norm(c[0].split(' > ').pop()).split(' ').map(stem);
      if (nq.every(function (t) { return last.some(function (x) { return x.lastIndexOf(t, 0) === 0; }); })) cnt[ci] = (cnt[ci] || 0) + 1000;
    });
    return Object.keys(cnt).filter(function (c) { return D.c[c] && D.c[c][1]; })
      .sort(function (a, b) { return cnt[b] - cnt[a] || D.c[a][0].length - D.c[b][0].length; }).slice(0, 5);
  }
  function brands(items) {
    var cnt = {};
    items.slice(0, 300).forEach(function (i) { var b = D.p[i][5]; if (D.b[b]) cnt[b] = (cnt[b] || 0) + 1; });
    return Object.keys(cnt).sort(function (a, b) { return cnt[b] - cnt[a]; });
  }

  /* ---------- styl ---------- */
  var css = [
    '.k4h-drop{position:absolute;z-index:10000;background:#fff;color:#231F20;border:1px solid #e6e6e3;border-top:3px solid #ffc524;box-shadow:0 18px 40px rgba(0,0,0,.18);font-family:"GoodSans-Regular",Arial,sans-serif;font-size:15px;line-height:1.4;display:grid;grid-template-columns:240px 1fr;max-height:calc(100vh - 160px);overflow:auto;box-sizing:border-box}',
    '.k4h-drop[hidden]{display:none}',
    '.k4h-side{background:#f4f4f2;padding:18px 18px 20px}',
    '.k4h-main{padding:18px 20px 20px;min-width:0}',
    '.k4h-h{font-size:12px;font-weight:bold;letter-spacing:1.5px;text-transform:uppercase;color:#6a6a66;margin:0 0 8px}',
    '.k4h-side .k4h-h+*{margin-bottom:18px}',
    '.k4h-cats a{display:block;padding:5px 0;color:#231F20;text-decoration:none}',
    '.k4h-cats a:hover,.k4h-cats a.k4h-on{text-decoration:underline}',
    '.k4h-cats small{display:block;color:#6a6a66;font-size:12px}',
    '.k4h-brands{display:flex;flex-wrap:wrap;gap:6px}',
    '.k4h-brands a{border:1px solid #d6d6d2;border-radius:3px;padding:3px 9px;font-size:13px;color:#231F20;text-decoration:none;background:#fff}',
    '.k4h-brands a:hover{border-color:#231F20}',
    '.k4h-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 16px}',
    '.k4h-it{display:grid;grid-template-columns:64px 1fr;gap:12px;align-items:center;padding:6px;border-radius:3px;color:#231F20;text-decoration:none}',
    '.k4h-it:hover,.k4h-it.k4h-on{background:#f4f4f2}',
    '.k4h-img{width:64px;height:64px;background:#fff center/contain no-repeat;border-radius:3px}',
    '.k4h-n{display:block;font-size:14px;line-height:1.3;overflow:hidden;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical}',
    '.k4h-p{display:block;margin-top:3px;font-family:"FKScreamer-Upright",Impact,sans-serif;font-size:19px;letter-spacing:.3px}',
    '.k4h-s{font-family:"GoodSans-Regular",Arial,sans-serif;font-size:12px;margin-left:8px;letter-spacing:0}',
    '.k4h-s1{color:#1f8a3b}.k4h-s2{color:#6a6a66}.k4h-s0{color:#6a6a66}',
    '.k4h-all{display:inline-block;margin-top:14px;background:#231F20;color:#fff!important;text-decoration:none;padding:10px 18px;border-radius:3px;font-size:14px}',
    '.k4h-all:hover{background:#000}',
    '.k4h-none{padding:6px 0;color:#6a6a66}',
    '@media (max-width:767px){.k4h-drop{grid-template-columns:1fr;max-height:calc(100vh - 120px)}.k4h-side{order:2}.k4h-list{grid-template-columns:1fr}}',
    /* stránka výsledků */
    '.k4h-page{font-family:"GoodSans-Regular",Arial,sans-serif;color:#231F20;margin:8px 0 40px}',
    '.k4h-bar{display:flex;flex-wrap:wrap;gap:10px 18px;align-items:center;margin:0 0 18px}',
    '.k4h-count{font-size:15px;color:#6a6a66;margin-right:auto}',
    '.k4h-count b{color:#231F20}',
    '.k4h-bar select,.k4h-bar label{font:inherit;font-size:14px}',
    '.k4h-bar select{padding:7px 10px;border:1px solid #d6d6d2;border-radius:3px;background:#fff}',
    '.k4h-facets{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 22px}',
    '.k4h-chip{border:1px solid #d6d6d2;border-radius:20px;padding:6px 14px;font-size:14px;background:#fff;color:#231F20;cursor:pointer}',
    '.k4h-chip.k4h-on{background:#231F20;border-color:#231F20;color:#fff}',
    '.k4h-chip small{color:inherit;opacity:.6;margin-left:4px}',
    '.k4h-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:24px 20px}',
    '.k4h-card{display:flex;flex-direction:column;color:#231F20}',
    '.k4h-card>a{display:flex;flex-direction:column;color:#231F20;text-decoration:none}',
    '.k4h-vars{display:flex;flex-wrap:wrap;gap:4px;margin-top:8px}',
    '.k4h-vars a,.k4h-vars span{font-size:12px;line-height:1.3;border:1px solid #d6d6d2;border-radius:3px;padding:2px 7px;color:#444;text-decoration:none;background:#fff}',
    '.k4h-vars a:hover{border-color:#231F20;color:#231F20}',
    '.k4h-var{display:block;font-size:12px;color:#6a6a66;margin-top:2px}',
    '.k4h-card .k4h-img{width:100%;height:auto;aspect-ratio:1/1;margin-bottom:10px}',
    '.k4h-card:hover .k4h-n{text-decoration:underline}',
    '.k4h-card .k4h-p{font-size:24px;margin-top:6px}',
    '.k4h-card .k4h-s{display:block;margin:2px 0 0}',
    '.k4h-more{display:block;margin:28px auto 0;background:#231F20;color:#fff;border:0;padding:12px 26px;border-radius:3px;font:inherit;cursor:pointer}',
    '.k4h-kat{display:flex;flex-wrap:wrap;gap:6px 18px;align-items:baseline;margin:0 0 20px;font-size:15px}',
    '.k4h-kat a{color:#231F20}',
    '.k4h-dalsi{text-align:center;margin-top:28px}',
    '.k4h-vt{display:grid;grid-template-columns:repeat(auto-fill,minmax(96px,1fr));gap:8px}',
    '.k4h-vt a{display:flex;flex-direction:column;align-items:center;text-align:center;gap:4px;padding:6px 4px;border:1px solid #e6e6e3;border-radius:3px;color:#231F20;text-decoration:none;background:#fff;font-size:12px;line-height:1.25}',
    '.k4h-vt a:hover{border-color:#231F20}',
    // dlouhé barvy (POC „Grey Translucent/Clarity Road/Sunny Silver“): zalomit za lomítkem, celý název (2. 12. 2026)
    '.k4h-vt a{min-width:0}.k4h-vl{max-width:100%;overflow-wrap:anywhere}',
    '.k4h-vt a.k4h-cur{border:2px solid #231F20;padding:5px 3px}',
    '.k4h-vi{width:64px;height:64px;background:#fff center/contain no-repeat}',
    '.k4h-vn{color:#6a6a66;font-size:11px}',
    '.k4h-vt a{position:relative}.k4h-dot{position:absolute;top:6px;right:6px;width:8px;height:8px;border-radius:50%}.k4h-dot1{background:#1F7A3A}.k4h-dot0{background:#C4122F}',
    '.k4h-vbtn{display:inline-block;margin:0 0 4px 82px;padding:2px 0;border:0;background:none;font:inherit;font-size:12px;color:#231F20;text-decoration:underline;cursor:pointer}',
    '.k4h-itw .k4h-vt{margin:4px 6px 10px 82px;grid-template-columns:repeat(auto-fill,minmax(84px,1fr))}',
    '.k4h-card .k4h-vbtn{margin:8px 0 0;text-align:left}',
    '.k4h-card .k4h-vt{margin-top:8px;grid-template-columns:repeat(auto-fill,minmax(80px,1fr))}',
    '.k4h-detail{margin:10px 0 18px}',
    '.k4h-detail .k4h-vt{grid-template-columns:repeat(auto-fill,minmax(92px,1fr))}',
    '.k4h-roz{display:flex;flex-wrap:wrap;gap:8px;margin:6px 0 14px}.k4h-roz a{min-width:64px;padding:9px 12px;border:1px solid #d6d6d2;text-align:center;color:#111;text-decoration:none;font-size:14px}.k4h-roz a:hover{border-color:#111}.k4h-roz a.k4h-cur{border-color:#111;box-shadow:inset 0 0 0 1px #111;font-weight:700}',
    '.k4h-tip{background:#f4f4f2;padding:14px 18px;margin:0 0 20px;font-size:14px}',
    '#SearchMaster.k4h-vlastni>:not(h1):not(.k4h-page){display:none!important}'
  ].join('\n');
  var st = document.createElement('style'); st.textContent = css; document.head.appendChild(st);

  /* ---------- našeptávač ---------- */
  var inp = document.querySelector('#SimpleSearch input.query');
  var drop = document.createElement('div'); drop.className = 'k4h-drop'; drop.hidden = true; drop.setAttribute('role', 'listbox');
  document.body.appendChild(drop);
  var seq = 0, sel = -1, timer = null;

  function place() {
    var bar = inp.closest('.dcHeader') || inp.parentNode, r = inp.getBoundingClientRect(), b = bar.getBoundingClientRect();
    var w = Math.min(980, window.innerWidth - 24);
    var left = Math.max(12, Math.min(r.right - w, window.innerWidth - w - 12));
    if (window.innerWidth < 768) left = 12;
    drop.style.width = w + 'px';
    drop.style.left = (left + window.scrollX) + 'px';
    drop.style.top = (Math.max(r.bottom, b.bottom) + window.scrollY) + 'px';
  }
  function close() { drop.hidden = true; sel = -1; }
  function goSearch(q) { location.href = '/hledat/?q=' + encodeURIComponent(q); }

  function renderDrop(q, r) {
    var it = r.items, html = '';
    var cs = categories(it, q), bs = brands(it).slice(0, 8);
    html += '<div class="k4h-side">';
    var st = stranky(q);
    if (st.length) html += '<div class="k4h-h">Stránky</div><div class="k4h-cats">' + st.map(function (x) { return '<a href="' + esc(x.u) + '">' + esc(x.t) + ' →</a>'; }).join('') + '</div>';
    if (cs.length) html += '<div class="k4h-h">Kategorie</div><div class="k4h-cats">' + cs.map(function (c) {
      var parts = D.c[c][0].split(' > ').slice(1);
      // kategorie s nalezeným zbožím → výsledky hledání jen v ní; kategorie nalezená jen podle názvu → rovnou kategorie
      var n = it.filter(function (i) { return vKat(i, D.c[c][0]); }).length;
      var href = n ? '/hledat/?q=' + encodeURIComponent(q) + '#kat=' + encodeURIComponent(D.c[c][1]) : D.c[c][1];
      return '<a href="' + esc(href) + '">' + esc(parts[parts.length - 1]) + (parts.length > 1 ? '<small>' + esc(parts.slice(0, -1).join(' › ')) + '</small>' : '') + '</a>';
    }).join('') + '</div>';
    if (bs.length) html += '<div class="k4h-h">Značky</div><div class="k4h-brands">' + bs.map(function (b) {
      return '<a href="/hledat/?q=' + encodeURIComponent(q) + '#znacka=' + encodeURIComponent(D.b[b]) + '">' + esc(D.b[b]) + '</a>';
    }).join('') + '</div>';
    if (!cs.length && !bs.length && !st.length) html += '<div class="k4h-none">Nic dalšího k dotazu.</div>';
    var nAll = pocet(it), rz = rozbal(it, 8);
    html += '</div><div class="k4h-main"><div class="k4h-h">Produkty' + (it.length ? ' (' + nAll + ')' : '') + '</div>';
    if (it.length) {
      html += '<div class="k4h-list">' + (rz || it.slice(0, 8)).map(function (i) {
        var p = D.p[i], v = rz ? [] : varianty(i);
        return '<div class="k4h-itw"><a class="k4h-it" href="' + esc(p[0]) + '"><span class="k4h-img" style="background-image:url(\'' + esc(img(p, 0)) + '\')"></span><span><span class="k4h-n">' + esc(p[1]) + '</span><span class="k4h-p">' + cena(p[3]) +
          dost(p) + '</span></span></a>' +
          (v.length ? '<button type="button" class="k4h-vbtn" data-i="' + i + '">+ ' + nVar(v.length) + '</button>' : '') + '</div>';
      }).join('') + '</div><a class="k4h-all" href="/hledat/?q=' + encodeURIComponent(q) + '">Zobrazit všechny výsledky (' + nAll + ')</a>';
    } else html += '<div class="k4h-none">K „' + esc(q) + '“ jsme nic nenašli. Zkuste jiné slovo, nebo nám zavolejte na 604 998 800.</div>';
    html += '</div>';
    drop.innerHTML = html; sel = -1; place(); drop.hidden = false;
    // „+ N dalších variant“ rozbalí všechny varianty přímo v nabídce
    [].forEach.call(drop.querySelectorAll('.k4h-vbtn'), function (b) {
      b.onmousedown = function (e) { e.preventDefault(); };   // pole hledání nesmí ztratit fokus
      b.onclick = function (e) {
        e.preventDefault(); e.stopPropagation();
        var w = b.parentNode, open = w.querySelector('.k4h-vt'), i = +b.getAttribute('data-i');
        if (open) { open.remove(); w.style.gridColumn = ''; b.textContent = '+ ' + nVar(varianty(i).length); return; }
        w.style.gridColumn = '1 / -1';
        w.insertAdjacentHTML('beforeend', dlazdice(skupina(i), i));
        b.textContent = 'Skrýt varianty';
      };
    });
  }

  function onInput() {
    var q = inp.value.trim(), my = ++seq;
    clearTimeout(timer);
    if (q.length < 2) { close(); return; }
    timer = setTimeout(function () {
      K4H.search(q).then(function (r) { if (my === seq && inp.value.trim() === q) renderDrop(q, r); });
    }, 90);
  }
  function move(d) {
    var a = drop.querySelectorAll('.k4h-it'); if (!a.length) return;
    if (sel >= 0 && a[sel]) a[sel].classList.remove('k4h-on');
    sel = (sel + d + a.length + 1) % (a.length + 1) - 1;
    if (sel >= 0) { a[sel].classList.add('k4h-on'); a[sel].scrollIntoView({ block: 'nearest' }); }
  }
  if (inp) {
    // BSSHOP má na poli vlastní obsluhu – naši spustíme dřív a jeho vypneme
    inp.addEventListener('input', function (e) { if (K4H.off) return; e.stopImmediatePropagation(); onInput(); }, true);
    inp.addEventListener('keyup', function (e) { if (K4H.off) return; e.stopImmediatePropagation(); }, true);
    inp.addEventListener('keydown', function (e) {
      if (K4H.off) return;
      if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); e.stopImmediatePropagation(); if (drop.hidden) onInput(); else move(e.key === 'ArrowDown' ? 1 : -1); return; }
      if (e.key === 'Escape') { close(); return; }
      if (e.key === 'Enter') {
        e.preventDefault(); e.stopImmediatePropagation();
        var a = drop.querySelectorAll('.k4h-it');
        if (sel >= 0 && a[sel]) location.href = a[sel].href; else if (inp.value.trim()) goSearch(inp.value.trim());
      }
    }, true);
    inp.addEventListener('focus', function () { load(); if (inp.value.trim().length >= 2) onInput(); });
    var btn = inp.parentNode.querySelector('a.search');
    if (btn) btn.addEventListener('click', function (e) { if (!K4H.off && inp.value.trim()) { e.preventDefault(); e.stopImmediatePropagation(); goSearch(inp.value.trim()); } }, true);
    document.addEventListener('mousedown', function (e) { if (!drop.hidden && !drop.contains(e.target) && e.target !== inp) close(); });
    window.addEventListener('resize', function () { if (!drop.hidden) place(); });
  }

  /* ---------- stránka výsledků /hledat/ ---------- */
  var SM = document.getElementById('SearchMaster');
  if (SM && /^\/hledat\//.test(location.pathname)) {
    // web zahodí neznámé parametry za otazníkem → filtry jdou za mřížkou (#kat=…, #znacka=…)
    var P = new URLSearchParams(location.search), H = new URLSearchParams(location.hash.replace(/^#/, '')), Q = (P.get('q') || '').trim();
    H.forEach(function (v, k) { if (!P.has(k)) P.set(k, v); });
    if (inp && Q) inp.value = Q;
    if (Q) {
      var page = document.createElement('div'); page.className = 'k4h-page';
      page.innerHTML = '<div class="k4h-bar"><span class="k4h-count">Hledám…</span></div>';
      var h1 = SM.querySelector('h1'); h1.textContent = 'Hledáte „' + Q + '“';
      h1.parentNode.insertBefore(page, h1.nextSibling);
      SM.classList.add('k4h-vlastni');
      var KAT = null, kurl = P.get('kat') || '';
      var state = { kat: kurl, cat: P.get('kategorie') || '', brand: P.get('znacka') || '', stock: P.get('skladem') === '1', sort: 'rel', shown: 48 };
      K4H.search(Q).then(function (r) {
        function top(ci) { var s = D.c[ci] ? D.c[ci][0].split(' > ') : []; return s[1] || ''; }
        if (state.kat) D.c.forEach(function (c) { if (c[1] === state.kat) KAT = c; });
        if (!KAT) state.kat = '';
        function draw() {
          var all = r.items;
          if (state.kat) all = all.filter(function (i) { return vKat(i, KAT[0]); });
          var base = all.filter(function (i) { var p = D.p[i]; return (!state.brand || D.b[p[5]] === state.brand) && (!state.stock || p[4] === 1); });
          var list = base.filter(function (i) { return !state.cat || top(D.p[i][6]) === state.cat; });
          if (state.sort === 'asc') list = list.slice().sort(function (a, b) { return D.p[a][3] - D.p[b][3]; });
          // nejnovější = nejvyšší ID karty z adresy (-p123456/), 1. 12. 2026
          if (state.sort === 'new') list = list.slice().sort(function (a, b) { return pid(b) - pid(a); });
          if (state.sort === 'desc') list = list.slice().sort(function (a, b) { return D.p[b][3] - D.p[a][3]; });
          var cc = {}; base.forEach(function (i) { var t = top(D.p[i][6]); if (t) cc[t] = (cc[t] || 0) + clen(i).length; });
          var bc = {}; all.forEach(function (i) { var b = D.b[D.p[i][5]]; if (b) bc[b] = (bc[b] || 0) + clen(i).length; });
          var rz = rozbal(list, 12, function (j) { var p = D.p[j]; return (!state.brand || D.b[p[5]] === state.brand) && (!state.stock || p[4] === 1); });
          var nL = rz ? rz.length : pocet(list);
          var h = '<div class="k4h-bar"><span class="k4h-count"><b>' + nL + '</b> ' + nProd(nL).replace(/^\d+ /, '') +
            (r.ignored.length ? ' · slovo „' + esc(r.ignored.join(', ')) + '“ jsme v názvech nenašli, hledáme bez něj' : '') + '</span>' +
            '<label><input type="checkbox" id="k4h-sk"' + (state.stock ? ' checked' : '') + '> Jen skladem</label>' +
            '<select id="k4h-sort" aria-label="Řazení"><option value="rel">Nejvíc odpovídá</option><option value="asc">Od nejlevnějšího</option><option value="desc">Od nejdražšího</option><option value="new">Nejnovější</option></select></div>';
          var stp = stranky(Q);
          if (stp.length) h += '<div class="k4h-kat">Hledáte stránku? ' + stp.map(function (x) { return '<a href="' + esc(x.u) + '">' + esc(x.t) + ' →</a>'; }).join(' ') + '</div>';
          if (r.relaxed && list.length) h += '<div class="k4h-kat">Přesnou shodu se všemi slovy jsme nenašli, ukazujeme nejbližší.</div>';
          if (state.kat) {
            var kn = KAT[0].split(' > ').pop();
            h += '<div class="k4h-kat">Jen v kategorii <b>' + esc(kn) + '</b> <a href="#" id="k4h-kat-x">hledat všude (' + pocet(r.items) + ')</a> <a href="' + esc(KAT[1]) + '">celá kategorie ' + esc(kn) + ' →</a></div>';
          }
          var ck = Object.keys(cc).sort(function (a, b) { return cc[b] - cc[a]; });
          if (!state.kat && (ck.length > 1 || state.cat)) h += '<div class="k4h-facets"><button class="k4h-chip' + (state.cat ? '' : ' k4h-on') + '" data-cat="">Vše<small>' + pocet(base) + '</small></button>' +
            ck.map(function (c) { return '<button class="k4h-chip' + (state.cat === c ? ' k4h-on' : '') + '" data-cat="' + esc(c) + '">' + esc(c) + '<small>' + cc[c] + '</small></button>'; }).join('') + '</div>';
          var bk = Object.keys(bc).sort(function (a, b) { return bc[b] - bc[a]; });
          if (bk.length > 1 || state.brand) h += '<div class="k4h-facets">' + bk.slice(0, 14).map(function (b) { return '<button class="k4h-chip' + (state.brand === b ? ' k4h-on' : '') + '" data-brand="' + esc(b) + '">' + esc(b) + '<small>' + bc[b] + '</small></button>'; }).join('') + '</div>';
          if (!list.length) h += '<p class="k4h-none">Nic jsme nenašli. Zkuste jiné slovo, nebo nám zavolejte na 604 998 800 – poradíme.</p>';
          h += '<div class="k4h-grid">' + (rz || list.slice(0, state.shown)).map(function (i) {
            var p = D.p[i], v = rz ? [] : varianty(i);
            return '<div class="k4h-card"><a href="' + esc(p[0]) + '"><span class="k4h-img" style="background-image:url(\'' + esc(img(p, 1)) + '\')"></span><span class="k4h-n">' + esc(p[1]) + '</span><span class="k4h-p">' + cena(p[3]) + '</span>' + dost(p) + '</a>' +
              (v.length ? '<button type="button" class="k4h-vbtn" data-i="' + i + '">+ ' + nVar(v.length) + '</button>' : '') + '</div>';
          }).join('') + '</div>';
          if (!rz && list.length > state.shown) h += '<button class="k4h-more" id="k4h-more">Zobrazit další (' + (list.length - state.shown) + ')</button>';
          if (state.kat) h += '<div class="k4h-dalsi"><a class="k4h-all" href="' + esc(KAT[1]) + '">Další zboží z kategorie ' + esc(KAT[0].split(' > ').pop()) + ' →</a></div>';
          page.innerHTML = h;
          page.querySelector('#k4h-sort').value = state.sort;
          page.querySelector('#k4h-sort').onchange = function () { state.sort = this.value; draw(); };
          page.querySelector('#k4h-sk').onchange = function () { state.stock = this.checked; draw(); };
          [].forEach.call(page.querySelectorAll('.k4h-vbtn'), function (b) {
            b.onclick = function () {
              var c = b.parentNode, open = c.querySelector('.k4h-vt'), i = +b.getAttribute('data-i');
              if (open) { open.remove(); b.textContent = '+ ' + nVar(varianty(i).length); return; }
              b.insertAdjacentHTML('afterend', dlazdice(skupina(i), i)); b.textContent = 'Skrýt varianty';
            };
          });
          var kx = page.querySelector('#k4h-kat-x');
          if (kx) kx.onclick = function (e) { e.preventDefault(); state.kat = ''; state.shown = 48; try { history.replaceState(null, '', location.pathname + location.search); } catch (er) {} draw(); };
          var more = page.querySelector('#k4h-more'); if (more) more.onclick = function () { state.shown += 48; draw(); };
          [].forEach.call(page.querySelectorAll('[data-cat]'), function (b) { b.onclick = function () { state.cat = b.getAttribute('data-cat'); state.shown = 48; draw(); }; });
          [].forEach.call(page.querySelectorAll('[data-brand]'), function (b) { b.onclick = function () { var v = b.getAttribute('data-brand'); state.brand = state.brand === v ? '' : v; state.cat = ''; state.shown = 48; draw(); }; });
        }
        draw();
      })['catch'](function () { SM.classList.remove('k4h-vlastni'); page.remove(); h1.textContent = 'Hledat'; });
    }
  }
  /* ---------- detail produktu: ostatní varianty téhož modelu (samostatné karty) ---------- */
  // 6. 12. 2026: výběr velikosti přepíše v BSSHOP pravý panel (bez načtení stránky, adresa ?vid=…) a blok s ním mizel –
  // teď ho hlídač vrátí zpět. Když je velikost vybraná, dlaždice barvy vede na stejnou velikost té barvy (?vid= z JSON-LD cílové stránky).
  if (/-p\d+\/?$/.test(location.pathname)) {
    load().then(function () {
      // podle ID produktu (-p123/), ne celé adresy: po přejmenování karty se adresa změní, ID zůstane (audit 1. 12. 2026)
      var m = /-p(\d+)\/?$/.exec(location.pathname), id = m ? +m[1] : 0, me = -1;
      for (var i = 0; i < D.p.length; i++) if (pid(i) === id) { me = i; break; }
      var ids = me >= 0 ? skupina(me) : [], roz = me >= 0 ? rozmery(me) : [];
      if ((ids.length < 2 && !roz.length) || !document.querySelector('h1') || document.querySelector('.k4h-detail')) return;
      var box = document.createElement('div'); box.className = 'k4h-detail';
      var cat = (D.c[D.p[me][6]] || [''])[0], co = /ventil/i.test(cat) ? 'Délka' : /Sedl|pásk|Ráfkov/i.test(cat) ? 'Šířka' : 'Rozměr';
      box.innerHTML = (roz.length ? '<div class="k4h-h">' + co + '</div><div class="k4h-roz">' + roz.map(function (x) {
          return '<a href="' + esc(D.p[x[1]][0]) + '"' + (x[1] === me ? ' class="k4h-cur"' : '') + '>' + esc(x[0]) + '</a>'; }).join('') + '</div>' : '') +
        (ids.length > 1 ? '<div class="k4h-h">Varianty (' + ids.length + ')</div>' + dlazdice(ids, me) : '');
      // detail BSSHOP je mřížka s pevnými řádky → blok dáme do panelu s cenou (pravý sloupec pod názvem)
      function umisti() {
        var r = box.parentNode;
        if (box.isConnected && r && r.classList && r.classList.contains('ProductDetailTableView')) return;   // je na místě
        var t = [].filter.call(document.querySelectorAll('.ProductDetailTableView'), function (e) { return e.querySelector('.price') && getComputedStyle(e).display === 'flex'; })[0];
        if (t) { box.style.cssText = 'flex:0 0 100%;width:100%;margin:14px 0 4px'; t.style.flexWrap = 'wrap'; t.appendChild(box); return; }
        var h1 = document.querySelector('h1');
        if (!box.isConnected && h1) { box.style.cssText = ''; h1.insertAdjacentElement('afterend', box); }
      }
      umisti();
      new MutationObserver(umisti).observe(document.body, { childList: true, subtree: true });

      // vybraná velikost (jen když ji adresa obsahuje, tj. zákazník ji zvolil nebo přišel na konkrétní velikost)
      function vybrane() {
        if (!/[?&]vid=\d+/.test(location.search)) return [];
        return [].map.call(document.querySelectorAll('#PDVariantSelector .buttons .value.selected[data-value]'), function (e) { return e.getAttribute('data-value'); });
      }
      var CIL = {};
      function cil(url, vals) {   // → Promise s adresou stejné velikosti na stránce jiné barvy (jinak adresa barvy)
        var k = url + '|' + vals.join('|');
        return CIL[k] || (CIL[k] = fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (h) {
          var re = /<script[^>]*application\/ld\+json[^>]*>([\s\S]*?)<\/script>/g, x, vs = [];
          while ((x = re.exec(h))) { try { var j = JSON.parse(x[1]); if (j && j.hasVariant && j.hasVariant.length) { vs = j.hasVariant; break; } } catch (e) {} }
          var w = vals.map(function (v) { return ' ' + String(v).toLowerCase() + ' '; }), last = w[w.length - 1];
          var ok = vs.filter(function (v) { var n = ' ' + String(v.name || '').toLowerCase().replace(/\s+/g, ' ').trim() + ' '; v._n = n; return v.url && w.every(function (s) { return n.indexOf(s) >= 0; }); });
          var hit = ok.filter(function (v) { return v._n.slice(-last.length) === last; })[0] || ok[0];
          return hit ? hit.url : url;
        })['catch'](function () { return url; }));
      }
      function dlazdiceBarvy(e) {
        var a = e.target && e.target.closest ? e.target.closest('.k4h-vt a') : null;
        if (!a || !box.contains(a) || a.classList.contains('k4h-cur')) return null;
        if (!a.getAttribute('data-k4u')) a.setAttribute('data-k4u', a.href);
        return a;
      }
      // předem při najetí / dotyku, aby klik nečekal; adresu dlaždice přepíšeme (funguje i otevření v novém panelu)
      ['mouseover', 'touchstart', 'focusin'].forEach(function (ev) {
        box.addEventListener(ev, function (e) {
          var a = dlazdiceBarvy(e); if (!a) return;
          var v = vybrane(), u = a.getAttribute('data-k4u');
          if (!v.length) { a.href = u; return; }
          cil(u, v).then(function (x) { if (vybrane().join('|') === v.join('|')) a.href = x; });
        }, { passive: true });
      });
      box.addEventListener('click', function (e) {
        var a = dlazdiceBarvy(e), v = vybrane();
        if (!a || !v.length || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        var jdi = function (x) { if (jdi.ok) return; jdi.ok = 1; location.href = x; };
        setTimeout(function () { jdi(a.getAttribute('data-k4u')); }, 2500);
        cil(a.getAttribute('data-k4u'), v).then(jdi);
      });
    })['catch'](function () {});
  }
})();
