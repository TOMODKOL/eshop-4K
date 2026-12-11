/* 4K - nedostupne zbozi na detailu produktu (11. 12. 2026)
   Nacita ho 4K-galerie.js (stejna verze z GitHubu), Zapati se nemeni.
   Zakaznici volali, jestli zbozi "Neni skladem" nemame na prodejne - BSSHOP u nej psal
   "Osobne v prodejne: na dotaz", "Prepravni spolecnosti: na dotaz", "Vraceni do ..." a aktivni "Koupit".
   Kdyz u vybrane varianty BSSHOP ukazuje obe "na dotaz" (neni u nas ani u dodavatele):
   - pod "Neni skladem" veta "Momentalne neni na prodejne ani u dodavatele.",
   - radek prodejny: "Na prodejne: neni"; radek dopravy, radek vraceni a vanocni pruh pryc,
   - misto [- 1 ks +][Koupit] jedno tlacitko "Hlidat dostupnost" (otevre Hlidaciho psa BSSHOP).
   "Skladem u dodavatele" (BSSHOP ukazuje terminy) a "Skladem" zustavaji beze zmeny.
   Rezim vymeny z portalu vratek (#vx-box) se nemeni. */
(function () {
  if (window.k4Dostupnost) return; window.k4Dostupnost = 1;
  var H = document.documentElement;

  var css =
    /* veta pod "Neni skladem" */
    'html.k4-nedost #PDMaster .PDAvailabilityInfo::after{content:"Momentálně není na prodejně ani u dodavatele.";display:block;margin-top:2px;font:400 14px/1.4 "GoodSans-Regular",Arial,sans-serif;color:#5a5a5a}' +
    /* radek prodejny: "Na prodejne: neni" */
    'html.k4-nedost #PDAvailabilityPanel .personalTakingCaption,html.k4-nedost #PDAvailabilityPanel .personalTaking{font-size:0!important}' +
    'html.k4-nedost #PDAvailabilityPanel .personalTakingCaption::after{content:"Na prodejně:";font-size:15px}' +
    'html.k4-nedost #PDAvailabilityPanel .personalTaking::after{content:"není";font-size:15px}' +
    /* doprava "na dotaz", vraceni a vanocni pruh u nedostupneho zbozi nedavaji smysl */
    'html.k4-nedost #PDAvailabilityPanel>dc-con:has(.delivery){display:none!important}' +
    'html.k4-nedost #PDAvailabilityPanel>dc-con:has(.personalTaking){border-bottom:0!important}' +
    'html.k4-nedost body #PDAvailabilityPanel::after{display:none!important;content:none!important}' +
    'html.k4-nedost #am4k-xp{display:none!important}' +
    /* tlacitko "Hlidat dostupnost" pres celou sirku misto poctu kusu a "Koupit" */
    'html.k4-nedost.k4-pes #PDMaster .PDAddToCart::before,html.k4-nedost.k4-pes #PDMaster .PDAddToCart .button.decrease,html.k4-nedost.k4-pes #PDMaster .PDAddToCart .quantity,html.k4-nedost.k4-pes #PDMaster .PDAddToCart .button.increase{display:none!important}' +
    'html.k4-nedost.k4-pes #PDMaster .PDAddToCart .button.buy{grid-column:1 / -1!important;margin-left:0!important}' +
    'html.k4-nedost.k4-pes #PDMaster .PDAddToCart .button.buy span{font-size:0!important}' +
    'html.k4-nedost.k4-pes #PDMaster .PDAddToCart .button.buy span::after{content:"Hlídat dostupnost";font-size:18px}';
  var st = document.createElement('style');
  st.id = 'k4-dostupnost-css'; st.textContent = css;
  document.head.appendChild(st);

  function text(e) { return e ? e.textContent.replace(/\s+/g, ' ').trim().toLowerCase() : ''; }
  function pes() { return document.querySelector('.PDActionPanel .button.watchdog'); }

  function nedostupne() {
    if (document.getElementById('vx-box')) return false;              /* vymena z portalu vratek */
    var info = document.querySelector('#PDMaster .PDAvailabilityInfo');
    var p = document.getElementById('PDAvailabilityPanel');
    if (!info || !p || /\bcs_zelena\b/.test(info.className)) return false;
    var a = p.querySelector('.personalTaking'), d = p.querySelector('.delivery');
    return text(a) === 'na dotaz' && (!d || text(d) === 'na dotaz');
  }

  function obnov() {
    var n = nedostupne();
    H.classList.toggle('k4-nedost', n);
    H.classList.toggle('k4-pes', n && !!pes());
    var b = document.querySelector('#PDMaster .PDAddToCart .button.buy');
    if (b) {
      if (n && pes()) { if (!b.hasAttribute('data-k4-label')) b.setAttribute('data-k4-label', b.getAttribute('aria-label') || ''); b.setAttribute('aria-label', 'Hlídat dostupnost'); }
      else if (b.hasAttribute('data-k4-label')) { b.setAttribute('aria-label', b.getAttribute('data-k4-label')); b.removeAttribute('data-k4-label'); }
    }
  }

  /* klik na "Hlidat dostupnost" = klik na Hlidaciho psa; do kosiku nic nejde */
  function zachyt(e) {
    if (!H.classList.contains('k4-nedost') || !H.classList.contains('k4-pes')) return;
    if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
    var b = e.target && e.target.closest && e.target.closest('#PDMaster .PDAddToCart .button.buy');
    if (!b) return;
    e.preventDefault(); e.stopImmediatePropagation();
    if (e.type === 'click' || e.type === 'keydown') { var w = pes(); if (w) w.click(); }
  }
  ['pointerdown', 'mousedown', 'touchstart', 'click', 'keydown'].forEach(function (t) {
    document.addEventListener(t, function (e) {
      if (t === 'pointerdown' || t === 'mousedown' || t === 'touchstart') {
        if (!H.classList.contains('k4-nedost') || !H.classList.contains('k4-pes')) return;
        if (e.target && e.target.closest && e.target.closest('#PDMaster .PDAddToCart .button.buy')) e.stopImmediatePropagation();
        return;
      }
      zachyt(e);
    }, true);
  });

  function start() {
    if (!document.getElementById('PDMaster')) return;                 /* jen detail produktu */
    obnov();
    var t;
    new MutationObserver(function () { clearTimeout(t); t = setTimeout(obnov, 60); })
      .observe(document.body, { childList: true, subtree: true, characterData: true });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
