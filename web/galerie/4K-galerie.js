/* 4K - galerie pres celou obrazovku (8. 12. 2026)
   Nacita ho web/skripty/zapati-galerie-loader.html (Zapati -> 2. obsah).
   1) pripoji styl 4K-galerie.css (vzhled galerie podle navrhu "Detail produktu 4K"),
   2) listovani prstem na mobilu: tah doleva = dalsi fotka, doprava = predchozi.
      Vlastni ovladac bezi v capture fazi a dotyky v oblasti fotky dal nepousti,
      aby se nesetkal s puvodnim chovanim BSSHOP (to listovalo nespolehlive). */
(function () {
  if (window.k4Galerie) return; window.k4Galerie = 1;
  var BASE = 'https://cdn.jsdelivr.net/gh/TOMODKOL/eshop-4K@main/web/galerie/';
  var h = Math.floor(Date.now() / 36e5);
  var l = document.createElement('link');
  l.rel = 'stylesheet'; l.href = BASE + '4K-galerie.css?h=' + h;
  document.head.appendChild(l);

  var sx = 0, sy = 0, aktivni = false;
  function vGalerii(e) { return e.target && e.target.closest && e.target.closest('#PDGallery .content1'); }
  function zoom() { var z = document.querySelector('#PDGallery img.zoom'); return z && z.offsetWidth > 0; }
  document.addEventListener('touchstart', function (e) {
    if (!vGalerii(e) || e.touches.length > 1 || zoom()) { aktivni = false; return; }
    e.stopPropagation(); aktivni = true;
    sx = e.touches[0].clientX; sy = e.touches[0].clientY;
  }, { capture: true, passive: true });
  document.addEventListener('touchmove', function (e) {
    if (!aktivni) return;
    if (e.touches.length > 1) { aktivni = false; return; }
    e.stopPropagation();
  }, { capture: true, passive: true });
  document.addEventListener('touchend', function (e) {
    if (!aktivni) return; aktivni = false; e.stopPropagation();
    var t = e.changedTouches[0], dx = t.clientX - sx, dy = t.clientY - sy;
    if (Math.abs(dx) > 40 && Math.abs(dx) > Math.abs(dy) * 1.3) {
      var b = document.querySelector('#PDGallery ' + (dx < 0 ? '.galleryButtonNext' : '.galleryButtonPrev'));
      if (b) b.click();
    }
  }, { capture: true });
  /* aktivni nahled drzet ve viditelne casti sloupce (u produktu s mnoha fotkami) */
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
  /* nadpis galerie: BSSHOP pise nazev fotky s poradim "(13)" - nechat jen nazev produktu */
  function nadpis() {
    var h = document.querySelector('#PDGallery .galleryName');
    if (!h) return;
    var t = h.textContent, n = t.replace(/\s*\(\d+\)\s*$/, '');
    if (n !== t) h.textContent = n;
  }
  new MutationObserver(function () { nadpis(); }).observe(document.documentElement, { childList: true, subtree: true, characterData: true });
})();
