/* 4K - galerie pres celou obrazovku (8. 12. 2026)
   Nacita ho web/skripty/zapati-galerie-loader.html (Zapati -> 2. obsah).
   1) pripoji styl 4K-galerie.css (vzhled galerie podle navrhu "Detail produktu 4K"),
   2) na mobilu (na vysku i na sirku) plynule listovani prstem jako v galerii telefonu:
      fotka jde za prstem, vedle se vysouva dalsi; po pusteni dojede na misto.
      Pocitadlo, carky a nadpis dal ridi BSSHOP (skript po prejeti klikne na jeho sipku).
   3) aktivni nahled drzi ve viditelne casti sloupce, nadpis bez "(13)". */
(function () {
  if (window.k4Galerie) return; window.k4Galerie = 1;
  /* styl ze stejne verze (commitu) jako tento skript - loader v Zapati si zjisti posledni commit pres GitHub API */
  var ja = document.currentScript && document.currentScript.src || '';
  var m = /eshop-4K@([^/]+)\//.exec(ja), verze = m ? m[1] : 'main';
  var l = document.createElement('link');
  l.rel = 'stylesheet'; l.href = 'https://cdn.jsdelivr.net/gh/TOMODKOL/eshop-4K@' + verze + '/web/galerie/4K-galerie.css';
  document.head.appendChild(l);
  /* 11. 12. 2026: nedostupne zbozi na detailu (Hlidat dostupnost) - viz 4K-dostupnost.js */
  var sd = document.createElement('script');
  sd.src = 'https://cdn.jsdelivr.net/gh/TOMODKOL/eshop-4K@' + verze + '/web/galerie/4K-dostupnost.js';
  document.head.appendChild(sd);
  /* 11. 12. 2026: vyraznejsi zapnuty filtr ve vypisu kategorie - viz 4K-filtr-aktivni.css */
  var lf = document.createElement('link');
  lf.rel = 'stylesheet'; lf.href = 'https://cdn.jsdelivr.net/gh/TOMODKOL/eshop-4K@' + verze + '/web/galerie/4K-filtr-aktivni.css';
  document.head.appendChild(lf);

  function $(s) { return document.querySelector('#PDGallery ' + s); }
  function mobil() {
    return window.matchMedia('(max-width: 767px), (pointer: coarse) and (max-height: 500px)').matches;
  }

  /* ---------- pas se tremi fotkami (predchozi, aktualni, dalsi) ---------- */
  var pas = null, vnitrek = null, fotky = [], index = 0, sirka = 0, animace = false;

  function adresy() {
    var a = document.querySelectorAll('#PDGallery .galleryOtherImagesHorizontalContainer img');
    var main = $('img.galleryMainImg');
    var hash = main && /hash=(\d+)/.exec(main.src); hash = hash ? hash[1] : '';
    return Array.prototype.map.call(a, function (i) {
      var u = i.getAttribute('src') || i.getAttribute('data-src') || '';
      u = u.replace(/(\/images\/\d+\/[0-9a-f]+\/)\d+(\/)/, '$12$2');
      if (hash) u = u.replace(/hash=\d+/, 'hash=' + hash);
      return u;
    });
  }
  function aktivni() {
    var a = document.querySelectorAll('#PDGallery .galleryOtherImagesHorizontalContainer img');
    for (var i = 0; i < a.length; i++) if (a[i].classList.contains('active')) return i;
    return 0;
  }
  function posun(x, plynule) {
    vnitrek.style.transition = plynule ? 'transform .28s cubic-bezier(.2,.8,.2,1)' : 'none';
    vnitrek.style.transform = 'translate3d(' + x + 'px,0,0)';
  }
  function vykresli() {
    if (!pas) return;
    var n = fotky.length, imgs = vnitrek.children;
    for (var k = -1; k <= 1; k++) {
      var img = imgs[k + 1], i = ((index + k) % n + n) % n;
      if (img.getAttribute('src') !== fotky[i]) img.setAttribute('src', fotky[i]);
      img.style.left = 'calc(' + (k * 100) + '% + ' + (k * 16) + 'px)';
      img.style.display = (n < 2 && k !== 0) ? 'none' : '';
    }
    posun(0, false);
  }
  function priprav() {
    var g = document.getElementById('PDGallery');
    var obal = $('.galleryMainImgWrap');
    if (!g || !obal || !mobil()) {
      if (g) { g.classList.remove('k4-svajp'); var m = $('img.galleryMainImg'); if (m) m.style.visibility = ''; }
      if (pas && pas.parentNode) pas.parentNode.removeChild(pas); pas = null; return;
    }
    fotky = adresy();
    if (fotky.length < 1) return;
    if (!pas || !obal.contains(pas)) {
      /* zakladni styly primo zde, at pas funguje i se starsi verzi CSS v mezipameti */
      pas = document.createElement('div'); pas.className = 'k4-pas';
      pas.style.cssText = 'position:absolute;top:0;right:0;bottom:0;left:0;overflow:hidden;z-index:1;touch-action:pan-y pinch-zoom';
      vnitrek = document.createElement('div'); vnitrek.className = 'k4-pas-in';
      vnitrek.style.cssText = 'position:absolute;top:0;right:0;bottom:0;left:0;will-change:transform';
      for (var k = 0; k < 3; k++) {
        var im = document.createElement('img'); im.alt = ''; im.draggable = false;
        im.style.cssText = 'position:absolute;top:0;width:100%;height:100%;object-fit:contain;background:#fff;-webkit-user-drag:none;user-select:none';
        vnitrek.appendChild(im);
      }
      pas.appendChild(vnitrek); obal.appendChild(pas);
    }
    g.classList.add('k4-svajp');
    var hl = $('img.galleryMainImg'); if (hl) hl.style.visibility = 'hidden';
    if (!animace) { index = aktivni(); vykresli(); }
  }

  /* ---------- dotyky ---------- */
  var sx = 0, sy = 0, dx = 0, t0 = 0, stav = 0; /* 0 nic, 1 zacatek, 2 vodorovne, 3 svisle */
  function vGalerii(e) { return e.target && e.target.closest && e.target.closest('#PDGallery .content1'); }
  document.addEventListener('touchstart', function (e) {
    if (!vGalerii(e) || e.touches.length > 1 || animace) { stav = 0; return; }
    priprav();
    if (!pas) { stav = 0; return; }
    e.stopPropagation();
    sx = e.touches[0].clientX; sy = e.touches[0].clientY; dx = 0; t0 = Date.now(); stav = 1;
    sirka = pas.offsetWidth || window.innerWidth;
  }, { capture: true, passive: true });
  document.addEventListener('touchmove', function (e) {
    if (!stav) return;
    if (e.touches.length > 1) { stav = 0; posun(0, true); return; }
    e.stopPropagation();
    var x = e.touches[0].clientX - sx, y = e.touches[0].clientY - sy;
    if (stav === 1 && (Math.abs(x) > 8 || Math.abs(y) > 8)) stav = Math.abs(x) > Math.abs(y) ? 2 : 3;
    if (stav === 2) {
      if (e.cancelable) e.preventDefault();
      dx = x; if (fotky.length < 2) dx = x / 3;
      posun(dx, false);
    }
  }, { capture: true, passive: false });
  document.addEventListener('touchend', function (e) {
    if (!stav) return;
    var byl = stav; stav = 0; e.stopPropagation();
    if (byl !== 2) return;
    var rychle = Math.abs(dx) / Math.max(1, Date.now() - t0) > 0.45 && Math.abs(dx) > 30;
    if (fotky.length > 1 && (Math.abs(dx) > sirka * 0.22 || rychle)) {
      var smer = dx < 0 ? 1 : -1;
      animace = true;
      posun(-smer * (sirka + 16), true);
      setTimeout(function () {
        index = ((index + smer) % fotky.length + fotky.length) % fotky.length;
        vykresli();
        animace = false;
        var b = $(smer > 0 ? '.galleryButtonNext' : '.galleryButtonPrev');
        if (b) b.click();
      }, 290);
    } else {
      posun(0, true);
    }
  }, { capture: true });
  document.addEventListener('touchcancel', function () { if (stav) { stav = 0; posun(0, true); } }, true);

  /* ---------- aktivni nahled ve viditelne casti sloupce (pocitac) ---------- */
  function doZoru() {
    var a = document.querySelector('#PDGallery .galleryOtherImagesVerticalContainer img.active');
    var sl = document.querySelector('#PDGallery .contentRight');
    if (!a || !sl) return;
    var ra = a.getBoundingClientRect(), rs = sl.getBoundingClientRect();
    if (ra.top < rs.top + 110 || ra.bottom > rs.bottom - 16) sl.scrollTop += ra.top - rs.top - rs.height / 2 + ra.height / 2;
  }
  document.addEventListener('click', function (e) {
    if (e.target && e.target.closest && e.target.closest('#PDGallery')) setTimeout(doZoru, 250);
  }, true);
  document.addEventListener('keyup', function () { if (document.getElementById('PDGallery')) setTimeout(doZoru, 250); }, true);

  /* ---------- nadpis bez "(13)" + srovnani pasu po zmenach BSSHOP (tuknuti, otevreni, otoceni) ---------- */
  function nadpis() {
    var t = $('.galleryName');
    if (!t) return;
    var s = t.textContent, n = s.replace(/\s*\(\d+\)\s*$/, '');
    if (n !== s) t.textContent = n;
  }
  var cekani = null;
  new MutationObserver(function () {
    nadpis();
    if (cekani) return;
    cekani = setTimeout(function () {
      cekani = null;
      if (!document.getElementById('PDGallery')) { pas = null; return; }
      if (!animace && pas && aktivni() !== index) { index = aktivni(); vykresli(); }
      else if (!pas || !document.contains(pas)) priprav();
    }, 60);
  }).observe(document.documentElement, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: ['class'] });
  window.addEventListener('resize', function () { setTimeout(priprav, 200); });
})();
