/*! Online pomocník 4 KLUCI OD KOL – widget pro www.4kluciodkol.cz
 * Vložení (BSADMIN → Zápatí): <script src="https://client.4kluciodkol.cz/assets/chat/widget.js" defer></script>
 * Vše běží ve Shadow DOM, styly e-shopu ho neovlivní. API: client.4kluciodkol.cz/chat/…
 * Košík: e-shop hlídá tlačítko „Koupit“ zabezpečeným požadavkem vázaným na stránku produktu, proto widget otevře produkt
 * s vybranou velikostí (?vid=…#k4koupit) a na něm klikne na „Koupit“ sám (.PDAddToCart a.buy).
 */
(function () {
  'use strict';
  if (window.__k4chat) return;
  window.__k4chat = true;

  var me = document.currentScript || document.querySelector('script[src*="chat/widget.js"]');
  var BASE = me ? new URL(me.src, location.href).origin : 'https://client.4kluciodkol.cz';
  var ESHOP = /(^|\.)4kluciodkol\.cz$/.test(location.hostname) && location.hostname !== 'client.4kluciodkol.cz';
  var KEY = 'k4chat';
  var store = {};
  try { store = JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { store = {}; }
  function save() { try { localStorage.setItem(KEY, JSON.stringify(store)); } catch (e) {} }

  // ---------- jazyk okna (odpovědi píše model v jazyce zákazníka) ----------
  var LANG = (function () {
    var l = String((navigator.languages && navigator.languages[0]) || navigator.language || 'cs').slice(0, 2).toLowerCase();
    return { cs: 'cs', sk: 'sk', en: 'en', de: 'de' }[l] || (l === 'pl' ? 'cs' : 'en');
  })();
  var T = {
    cs: { open: 'Zeptejte se', status: 'Online pomocník', ph: 'Napište dotaz…', ai: 'AI pomocník, může se splést.', team: 'Napsat kolegům',
      greet: '', quick: null, src: 'Zdroj', cart: 'Do košíku', pick: 'Vybrat velikost', size: 'vel.', helpful: 'Pomohla odpověď?', thanks: 'Děkujeme!',
      sorry: 'Díky. Kolegům můžete napsat', here: 'tady', added: 'Vloženo do košíku', goCart: 'Přejít do košíku', cartFail: 'Zboží se nepodařilo vložit samo. Vyberte prosím velikost a klikněte na „Koupit“.',
      err: 'Omlouvám se, něco se pokazilo. Zkuste to prosím znovu, nebo volejte', offline: 'Nejde se připojit. Zkontrolujte prosím internet, nebo volejte',
      handed: 'Dotaz jsme předali kolegům. Ozvou se vám e-mailem.', fTitle: 'Napište kolegům z prodejny.', fText: 'Odpoví vám e-mailem, obvykle v pracovní den do 24 hodin. Spěcháte? Volejte',
      hours: 'Po–Pá 9–17, So 9–13', name: 'Jméno', email: 'E-mail', phone: 'Telefon', msg: 'S čím potřebujete pomoct?', note: 'Pošleme kolegům i dosavadní rozhovor s pomocníkem.',
      send: 'Odeslat kolegům', sending: 'Odesílám…', back: 'Zpět do chatu', badEmail: 'Zadejte prosím platný e-mail.', noText: 'Napište prosím, s čím potřebujete pomoct.',
      sent: 'Odesláno.', sentTo: 'Kolegové se vám ozvou na', failSend: 'Odeslání se nepovedlo. Zkuste to prosím znovu.', close: 'Zavřít', sendBtn: 'Odeslat', dialog: 'Online pomocník 4 KLUCI OD KOL' },
    sk: { open: 'Opýtajte sa', status: 'Online pomocník', ph: 'Napíšte otázku…', ai: 'AI pomocník, môže sa pomýliť.', team: 'Napísať kolegom',
      greet: 'Dobrý deň, som online pomocník 4 KLUCI OD KOL. Poradím s výberom tovaru, veľkosťou, dopravou na Slovensko, vrátením alebo servisom. Na čo sa chcete opýtať?',
      quick: ['Koľko stojí doprava na Slovensko?', 'Kde je moja objednávka?', 'Ako vrátiť alebo vymeniť tovar?', 'Poradíte mi s veľkosťou?'],
      src: 'Zdroj', cart: 'Do košíka', pick: 'Vybrať veľkosť', size: 'veľ.', helpful: 'Pomohla odpoveď?', thanks: 'Ďakujeme!', sorry: 'Vďaka. Kolegom môžete napísať', here: 'tu',
      added: 'Vložené do košíka', goCart: 'Prejsť do košíka', cartFail: 'Tovar sa nepodarilo vložiť automaticky. Vyberte prosím veľkosť a kliknite na „Koupit“.',
      err: 'Prepáčte, niečo sa pokazilo. Skúste to znova alebo volajte', offline: 'Nedá sa pripojiť. Skontrolujte internet alebo volajte',
      handed: 'Otázku sme odovzdali kolegom. Ozvú sa vám e-mailom.', fTitle: 'Napíšte kolegom z predajne.', fText: 'Odpovedia vám e-mailom, zvyčajne v pracovný deň do 24 hodín. Ponáhľate sa? Volajte',
      hours: 'Po–Pi 9–17, So 9–13', name: 'Meno', email: 'E-mail', phone: 'Telefón', msg: 'S čím potrebujete pomôcť?', note: 'Pošleme kolegom aj doterajší rozhovor s pomocníkom.',
      send: 'Odoslať kolegom', sending: 'Odosielam…', back: 'Späť do chatu', badEmail: 'Zadajte prosím platný e-mail.', noText: 'Napíšte prosím, s čím potrebujete pomôcť.',
      sent: 'Odoslané.', sentTo: 'Kolegovia sa vám ozvú na', failSend: 'Odoslanie sa nepodarilo. Skúste to znova.', close: 'Zavrieť', sendBtn: 'Odoslať', dialog: 'Online pomocník 4 KLUCI OD KOL' },
    en: { open: 'Ask us', status: 'Online assistant', ph: 'Type your question…', ai: 'AI assistant, may make mistakes.', team: 'Message our team',
      greet: 'Hello, I am the online assistant of 4 KLUCI OD KOL, a bike shop in Brno. I can help with choosing products, sizes, shipping, returns or bike service. What would you like to know?',
      quick: ['How much is shipping?', 'Where is my order?', 'How do I return or exchange an item?', 'Can you help me with sizing?'],
      src: 'Source', cart: 'Add to cart', pick: 'Choose size', size: 'size', helpful: 'Was this helpful?', thanks: 'Thank you!', sorry: 'Thanks. You can message our team', here: 'here',
      added: 'Added to cart', goCart: 'Go to cart', cartFail: 'Could not add it automatically. Please choose a size and click “Koupit”.',
      err: 'Sorry, something went wrong. Please try again or call', offline: 'Cannot connect. Please check your internet or call',
      handed: 'We passed your question to our team. They will reply by e-mail.', fTitle: 'Message our shop team.', fText: 'They reply by e-mail, usually within 24 hours on working days. In a hurry? Call',
      hours: 'Mon–Fri 9–17, Sat 9–13', name: 'Name', email: 'E-mail', phone: 'Phone', msg: 'How can we help?', note: 'We will include your conversation with the assistant.',
      send: 'Send to our team', sending: 'Sending…', back: 'Back to chat', badEmail: 'Please enter a valid e-mail.', noText: 'Please tell us what you need help with.',
      sent: 'Sent.', sentTo: 'Our team will reply to', failSend: 'Sending failed. Please try again.', close: 'Close', sendBtn: 'Send', dialog: 'Online assistant 4 KLUCI OD KOL' },
    de: { open: 'Fragen Sie uns', status: 'Online-Assistent', ph: 'Ihre Frage…', ai: 'KI-Assistent, kann sich irren.', team: 'Team kontaktieren',
      greet: 'Guten Tag, ich bin der Online-Assistent von 4 KLUCI OD KOL, einem Fahrradgeschäft in Brünn. Ich helfe bei Produktwahl, Größen, Versand, Rückgabe oder Service. Was möchten Sie wissen?',
      quick: ['Was kostet der Versand?', 'Wo ist meine Bestellung?', 'Wie kann ich etwas zurückgeben?', 'Hilfe bei der Größe?'],
      src: 'Quelle', cart: 'In den Warenkorb', pick: 'Größe wählen', size: 'Gr.', helpful: 'War das hilfreich?', thanks: 'Danke!', sorry: 'Danke. Sie können unserem Team schreiben', here: 'hier',
      added: 'In den Warenkorb gelegt', goCart: 'Zum Warenkorb', cartFail: 'Automatisch nicht möglich. Bitte Größe wählen und auf „Koupit“ klicken.',
      err: 'Entschuldigung, etwas ist schiefgelaufen. Bitte erneut versuchen oder anrufen:', offline: 'Keine Verbindung. Bitte Internet prüfen oder anrufen:',
      handed: 'Wir haben Ihre Frage an unser Team weitergeleitet. Antwort per E-Mail.', fTitle: 'Schreiben Sie unserem Team.', fText: 'Antwort per E-Mail, meist innerhalb von 24 Stunden an Werktagen. Eilig? Rufen Sie an:',
      hours: 'Mo–Fr 9–17, Sa 9–13', name: 'Name', email: 'E-Mail', phone: 'Telefon', msg: 'Wobei können wir helfen?', note: 'Wir senden auch das bisherige Gespräch mit.',
      send: 'An das Team senden', sending: 'Senden…', back: 'Zurück zum Chat', badEmail: 'Bitte gültige E-Mail eingeben.', noText: 'Bitte schreiben Sie, wobei wir helfen können.',
      sent: 'Gesendet.', sentTo: 'Unser Team antwortet an', failSend: 'Senden fehlgeschlagen. Bitte erneut versuchen.', close: 'Schließen', sendBtn: 'Senden', dialog: 'Online-Assistent 4 KLUCI OD KOL' }
  }[LANG];

  // písma 4K (deklarace musí být v dokumentu, ne ve Shadow DOM)
  var ff = document.createElement('style');
  ff.textContent =
    '@font-face{font-family:"K4C Good Sans";src:url("' + BASE + '/assets/fonts/GoodSans-Regular.ttf") format("truetype");font-weight:400;font-display:swap}' +
    '@font-face{font-family:"K4C Good Sans";src:url("' + BASE + '/assets/fonts/GoodSans-Bold.ttf") format("truetype");font-weight:700;font-display:swap}' +
    '@font-face{font-family:"K4C Screamer";src:url("' + BASE + '/assets/fonts/FKScreamer-Upright.ttf") format("truetype");font-weight:400;font-display:swap}' +
    '@font-face{font-family:"K4C Screamer Slanted";src:url("' + BASE + '/assets/fonts/FKScreamer-Slanted.ttf") format("truetype");font-weight:400;font-display:swap}';
  document.head.appendChild(ff);

  var CSS = '' +
    ':host{all:initial}' +
    '*{box-sizing:border-box}' +
    '.k{--ink:#231F20;--yel:#ffc524;--bg:#f2f2f2;--line:#dcdcd8;--muted:#777;--text:#444;--green:#1f7a3a;font-family:"K4C Good Sans","Good Sans",Arial,Helvetica,sans-serif;color:var(--ink);font-size:15px;line-height:1.45;-webkit-font-smoothing:antialiased}' +
    'button,input,textarea{font-family:inherit;color:inherit}' +
    /* spouštěč */
    '.go{position:fixed;right:20px;bottom:20px;z-index:2147483000;height:56px;border:0;border-radius:28px;background:var(--ink);color:#fff;display:flex;align-items:center;gap:10px;padding:0 22px 0 18px;font-size:15px;font-weight:700;cursor:pointer;box-shadow:0 6px 20px rgba(0,0,0,.22);transition:transform .15s}' +
    '.go:hover{transform:translateY(-2px)}' +
    '.go svg{flex-shrink:0}' +
    '.go .dot{width:8px;height:8px;border-radius:4px;background:var(--yel)}' +
    '.k.open .go{display:none}' +
    /* okno */
    '.win{position:fixed;right:20px;bottom:20px;z-index:2147483001;width:390px;height:min(640px,calc(100vh - 40px));background:var(--bg);border-radius:12px;box-shadow:0 12px 40px rgba(0,0,0,.28);display:none;flex-direction:column;overflow:hidden}' +
    '.k.open .win{display:flex}' +
    '.hd{background:var(--ink);color:#fff;padding:12px 10px 12px 18px;display:flex;align-items:center;gap:12px;flex-shrink:0}' +
    '.hd .t{flex:1;min-width:0;display:flex;flex-direction:column;gap:3px}' +
    '.claim{font-family:"K4C Screamer",Impact,sans-serif;font-weight:400;font-size:30px;line-height:.95;letter-spacing:.2px;white-space:nowrap;margin:0}' +
    '.claim .o{font-family:"K4C Screamer Slanted","K4C Screamer",Impact,sans-serif;color:transparent;-webkit-text-stroke:1px #fff}' +
    '.hd .s{font-size:12px;color:#bdbdb8;display:flex;align-items:center;gap:6px;white-space:nowrap}' +
    '.hd .s i{width:7px;height:7px;border-radius:4px;background:var(--yel);display:inline-block}' +
    '.x{width:40px;height:40px;border:0;background:transparent;color:#fff;border-radius:6px;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0}' +
    '.x:hover{background:rgba(255,255,255,.1)}' +
    /* zprávy */
    '.ms{flex:1;overflow-y:auto;padding:16px 14px 8px;display:flex;flex-direction:column;gap:10px;overscroll-behavior:contain}' +
    '.ms>*{flex-shrink:0}' +
    '.m{max-width:86%;padding:10px 13px;border-radius:12px;white-space:normal;word-wrap:break-word}' +
    '.m.bot{background:#fff;align-self:flex-start;border-top-left-radius:4px;color:var(--text)}' +
    '.m.bot strong{color:var(--ink)}' +
    '.m.user{background:var(--yel);align-self:flex-end;border-top-right-radius:4px;font-weight:700}' +
    '.m.info{align-self:center;background:transparent;font-size:12px;color:var(--muted);text-align:center;padding:2px 8px}' +
    '.m p{margin:0}.m p+p,.m ul+p,.m p+ul{margin-top:8px}' +
    '.m ul{margin:6px 0 0;padding-left:18px}.m li{margin:2px 0}' +
    '.m a{color:var(--ink);font-weight:700}' +
    '.first{background:#fff;border-radius:12px;padding:16px 16px 14px;display:flex;flex-direction:column;gap:10px}' +
    '.first p{margin:0;color:var(--text)}' +
    '.qs{display:flex;flex-wrap:wrap;gap:6px}' +
    '.q{min-height:36px;padding:6px 13px;border:1px solid var(--line);border-radius:999px;background:#fff;font-size:13px;font-weight:700;cursor:pointer;text-align:left}' +
    '.q:hover{border-color:var(--ink)}' +
    /* zdroj a palce pod odpovědí */
    '.meta{align-self:flex-start;display:flex;flex-wrap:wrap;align-items:center;gap:6px;margin-top:-4px;max-width:86%}' +
    '.src{display:inline-flex;align-items:center;gap:5px;height:26px;padding:0 10px;border:1px solid var(--line);border-radius:999px;background:#fff;font-size:12px;font-weight:700;color:var(--ink);text-decoration:none}' +
    '.src:hover{border-color:var(--ink)}' +
    '.src span{color:var(--muted);font-weight:400}' +
    '.th{display:inline-flex;gap:2px}' +
    '.th button{width:28px;height:26px;border:0;background:transparent;border-radius:6px;color:#9a9a96;cursor:pointer;display:flex;align-items:center;justify-content:center}' +
    '.th button:hover{color:var(--ink);background:#e6e6e2}' +
    '.th button.on{color:var(--ink)}' +
    '.th button.on svg{fill:var(--yel)}' +
    '.tk{font-size:12px;color:var(--muted)}' +
    '.tk .lnk{font-size:12px}' +
    /* karty zboží */
    '.ps{display:flex;gap:8px;overflow-x:auto;align-self:stretch;padding:2px 0 4px;scroll-snap-type:x mandatory}' +
    '.p{flex:0 0 156px;scroll-snap-align:start;background:#fff;border-radius:10px;padding:10px;display:flex;flex-direction:column;gap:6px;border:1px solid #fff}' +
    '.p:hover{border-color:var(--ink)}' +
    '.p a.ln{text-decoration:none;color:var(--ink);display:flex;flex-direction:column;gap:6px;flex:1}' +
    '.p .im{height:110px;display:flex;align-items:center;justify-content:center;background:#fff}' +
    '.p img{max-width:100%;max-height:110px;object-fit:contain;display:block}' +
    '.p .n{font-size:13px;font-weight:700;line-height:1.3;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}' +
    '.p .pr{font-size:15px;font-weight:700;margin-top:auto}' +
    '.p .av{font-size:12px;color:var(--green);font-weight:700}' +
    '.p .buy{height:36px;border:0;border-radius:6px;background:var(--yel);font-size:13px;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:4px;text-decoration:none;color:var(--ink);padding:0 8px;text-align:center}' +
    '.p .buy.alt{background:#fff;border:1px solid var(--line)}' +
    '.p .buy:hover{filter:brightness(.96)}' +
    '.cartok{align-self:stretch;background:#fff;border-radius:12px;padding:12px 14px;display:flex;flex-direction:column;gap:10px;border:2px solid var(--yel)}' +
    '.cartok .btn{display:flex;align-items:center;justify-content:center;text-decoration:none;color:var(--ink)}' +
    /* psaní */
    '.typing{align-self:flex-start;background:#fff;border-radius:12px;border-top-left-radius:4px;padding:13px 14px;display:flex;gap:4px}' +
    '.typing i{width:7px;height:7px;border-radius:4px;background:#bdbdb8;animation:k4b 1.2s infinite}' +
    '.typing i:nth-child(2){animation-delay:.15s}.typing i:nth-child(3){animation-delay:.3s}' +
    '@keyframes k4b{0%,60%,100%{opacity:.35;transform:none}30%{opacity:1;transform:translateY(-3px)}}' +
    '.in{flex-shrink:0;padding:10px 12px 8px;background:var(--bg);border-top:1px solid #e3e3df}' +
    '.row{display:flex;gap:8px;align-items:flex-end;background:#fff;border:1px solid var(--line);border-radius:10px;padding:6px 6px 6px 12px}' +
    '.row:focus-within{border-color:var(--ink)}' +
    'textarea{flex:1;border:0;outline:0;resize:none;font-size:16px;line-height:1.4;max-height:120px;min-height:24px;padding:6px 0;background:transparent}' +
    '.send{width:40px;height:40px;border:0;border-radius:6px;background:var(--yel);cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0}' +
    '.send:disabled{background:#e6e6e2;cursor:default}' +
    '.ft{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:6px 2px 0;font-size:11px;color:var(--muted)}' +
    '.lnk{border:0;background:transparent;padding:4px 0;font-size:12px;font-weight:700;color:var(--ink);text-decoration:underline;cursor:pointer}' +
    /* formulář pro kolegy */
    '.form{flex:1;overflow-y:auto;padding:18px 16px;display:none;flex-direction:column;gap:12px}' +
    '.k.form-on .form{display:flex}.k.form-on .ms,.k.form-on .in{display:none}' +
    '.form p{margin:0;color:var(--text);font-size:14px}' +
    '.f{display:flex;flex-direction:column;gap:5px}' +
    '.f label{font-size:13px;font-weight:700}' +
    '.f input,.f textarea{width:100%;height:46px;border:1px solid var(--line);border-radius:6px;padding:0 12px;font-size:16px;background:#fff;outline:0}' +
    '.f textarea{height:auto;min-height:96px;padding:10px 12px;max-height:none}' +
    '.f input:focus,.f textarea:focus{border-color:var(--ink)}' +
    '.btn{height:48px;border:0;border-radius:6px;background:var(--yel);font-size:15px;font-weight:700;cursor:pointer}' +
    '.btn.dark{background:var(--ink);color:#fff}' +
    '.err{color:#c0392b;font-size:13px;font-weight:700}' +
    '.ok{background:#fff;border-radius:10px;padding:16px;color:var(--text)}' +
    '@media (max-width:520px){.go{right:14px;bottom:14px;height:56px;width:56px;padding:0;justify-content:center}.go span,.go .dot{display:none}' +
    '.win{right:0;bottom:0;width:100%;height:100%;border-radius:0}.hd{padding-top:max(12px,env(safe-area-inset-top))}.in{padding-bottom:max(8px,env(safe-area-inset-bottom))}}';

  var ICON_CHAT = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg>';
  var ICON_X = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
  var ICON_SEND = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#231F20" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6"/></svg>';
  var THUMB = '<path d="M7 10v11H3V10zM7 10l4-8c1.7 0 3 1.3 3 3v4h5.5a2 2 0 0 1 2 2.3l-1.4 8A2 2 0 0 1 18.1 21H7"/>';
  var ICON_UP = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true">' + THUMB + '</svg>';
  var ICON_DOWN = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true" style="transform:scaleY(-1)">' + THUMB + '</svg>';

  var host = document.createElement('div');
  host.id = 'k4-chat';
  var root = host.attachShadow ? host.attachShadow({ mode: 'open' }) : host;
  root.innerHTML = '<style>' + CSS + '</style>' +
    '<div class="k">' +
    '<button class="go" type="button" aria-label="' + T.open + '">' + ICON_CHAT + '<span>' + T.open + '</span><i class="dot"></i></button>' +
    '<section class="win" role="dialog" aria-label="' + T.dialog + '">' +
    '<div class="hd"><div class="t"><p class="claim">4 KLUCI → <span class="o">RADÍ</span></p><span class="s"><i></i><span>' + T.status + '</span></span></div>' +
    '<button class="x" type="button" aria-label="' + T.close + '">' + ICON_X + '</button></div>' +
    '<div class="ms" aria-live="polite"></div>' +
    '<div class="form"></div>' +
    '<div class="in"><div class="row"><textarea rows="1" placeholder="' + T.ph + '" aria-label="' + T.ph + '" maxlength="1000"></textarea>' +
    '<button class="send" type="button" aria-label="' + T.sendBtn + '" disabled>' + ICON_SEND + '</button></div>' +
    '<div class="ft"><span>' + T.ai + '</span><button class="lnk to-form" type="button">' + T.team + '</button></div></div>' +
    '</section></div>';

  function $(s) { return root.querySelector(s); }
  var K = $('.k'), MS = $('.ms'), TA = $('textarea'), SEND = $('.send'), FORM = $('.form');
  var cfg = null, busy = false, loaded = null;
  function phone() { return (cfg && cfg.phone) || '604 998 800'; }

  function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  // jednoduchý markdown: **tučně**, odrážky „- “, odkazy https://…
  function md(t) {
    var lines = String(t).split(/\n/), out = '', list = false, para = [];
    function inline(s) {
      s = esc(s);
      s = s.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
      s = s.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, function (m, label, u) { return link(u, label); });
      s = s.replace(/(^|[\s(])(https?:\/\/[^\s<)]+[^\s<).,;:!?])/g, function (m, pre, u) { return pre + link(u, u.replace(/^https?:\/\/(www\.)?/, '').replace(/\/$/, '')); });
      return s;
    }
    function link(u, label) {
      var own = /^https:\/\/(www\.|client\.)?4kluciodkol\.cz/.test(u.replace(/&amp;/g, '&'));
      return '<a href="' + u + '"' + (own ? '' : ' target="_blank" rel="noopener"') + '>' + label + '</a>';
    }
    function flush() { if (para.length) { out += '<p>' + para.join('<br>') + '</p>'; para = []; } }
    lines.forEach(function (l) {
      var m = l.match(/^\s*[-•*]\s+(.*)$/);
      if (m) { flush(); if (!list) { out += '<ul>'; list = true; } out += '<li>' + inline(m[1]) + '</li>'; return; }
      if (list) { out += '</ul>'; list = false; }
      if (l.trim() === '') { flush(); return; }
      para.push(inline(l));
    });
    flush();
    if (list) out += '</ul>';
    return out;
  }

  function scroll() { MS.scrollTop = MS.scrollHeight; }

  function post(path, data) {
    return fetch(BASE + path, { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=UTF-8' }, body: JSON.stringify(data), credentials: 'omit' })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); });
  }
  function beacon(path, data) {
    var s = JSON.stringify(data);
    try { if (navigator.sendBeacon && navigator.sendBeacon(BASE + path, new Blob([s], { type: 'text/plain' }))) return; } catch (e) {}
    post(path, data).catch(function () {});
  }

  function productUrl(u, vid) {
    u = u.split('#')[0].replace(/([?&])vid=\d+&?/, '$1').replace(/[?&]$/, '');
    return u + (vid ? (u.indexOf('?') >= 0 ? '&' : '?') + 'vid=' + vid : '');
  }

  // ---------- košík ----------
  function addToCart(x) {
    beacon('/chat/klik', { token: store.token || '', url: x.url, name: x.name, size: x.size || '', cart: 1 });
    var u = productUrl(x.url, x.vid);
    if (!ESHOP) { window.open(u, '_blank', 'noopener'); return; }   // zkušební stránka mimo e-shop: jen otevřít zboží
    store.buy = { vid: x.vid, name: x.name, size: x.size || '', ts: Date.now() };
    store.open = 1; save();
    location.href = u + '#k4koupit';
  }

  function waitFor(sel, ms) {
    return new Promise(function (res) {
      var t0 = Date.now();
      (function tick() {
        var el = document.querySelector(sel);
        if (el) return res(el);
        if (Date.now() - t0 > ms) return res(null);
        setTimeout(tick, 200);
      })();
    });
  }

  function finishBuy() {
    var b = store.buy;
    delete store.buy; save();
    try { history.replaceState(null, '', location.pathname + location.search); } catch (e) {}
    if (!b || Date.now() - b.ts > 120000) return open();
    waitFor('.PDAddToCart a.buy.xta_addToCart_' + b.vid + ', .PDAddToCart a.buy', 10000).then(function (btn) {
      if (btn) btn.click();
      setTimeout(function () {
        open().then(function () {
          var box = document.createElement('div');
          box.className = 'cartok';
          box.innerHTML = btn
            ? '<div><strong>✓ ' + esc(T.added) + '</strong><br><span style="color:#444">' + esc(b.name) + (b.size ? ' · ' + T.size + ' ' + esc(b.size) : '') + '</span></div>' +
              '<a class="btn" href="/objednat-krok1/">' + esc(T.goCart) + '</a>'
            : '<div>' + esc(T.cartFail) + '</div>';
          MS.appendChild(box);
          scroll();
        });
      }, btn ? 1800 : 0);
    });
  }

  // ---------- vykreslení ----------
  function card(x) {
    var c = document.createElement('div');
    c.className = 'p';
    c.innerHTML = '<a class="ln" href="' + esc(productUrl(x.url, x.vid)) + '"><span class="im">' + (x.image ? '<img src="' + esc(x.image) + '" alt="" loading="lazy">' : '') + '</span>' +
      '<span class="n">' + esc(x.name) + '</span>' + (x.price ? '<span class="pr">' + esc(x.price) + '</span>' : '') +
      (x.avail ? '<span class="av">' + esc(x.avail) + '</span>' : '') + '</a>';
    c.querySelector('a.ln').addEventListener('click', function () { beacon('/chat/klik', { token: store.token || '', url: x.url, name: x.name }); });
    if (x.vid) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'buy';
      b.textContent = T.cart + (x.size ? ' · ' + x.size : '');
      b.addEventListener('click', function () { addToCart(x); });
      c.appendChild(b);
    } else if (x.sizes) {
      var a = document.createElement('a');
      a.className = 'buy alt'; a.href = x.url; a.textContent = T.pick;
      a.addEventListener('click', function () { beacon('/chat/klik', { token: store.token || '', url: x.url, name: x.name }); });
      c.appendChild(a);
    }
    return c;
  }

  function rateRow(id, rating) {
    var r = document.createElement('span');
    r.className = 'th';
    r.innerHTML = '<button type="button" data-v="1" title="' + esc(T.helpful) + '" aria-label="' + esc(T.helpful) + ' +">' + ICON_UP + '</button>' +
      '<button type="button" data-v="-1" title="' + esc(T.helpful) + '" aria-label="' + esc(T.helpful) + ' −">' + ICON_DOWN + '</button>';
    function mark(v) { [].forEach.call(r.querySelectorAll('button'), function (b) { b.classList.toggle('on', b.getAttribute('data-v') === String(v)); }); }
    if (rating) mark(rating);
    r.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('button');
      if (!b) return;
      var v = parseInt(b.getAttribute('data-v'), 10);
      var cur = b.classList.contains('on');
      mark(cur ? 0 : v);
      post('/chat/hodnoceni', { token: store.token, msg: id, rating: cur ? 0 : v });
      var tk = r.parentNode.querySelector('.tk');
      if (tk) tk.remove();
      if (cur) return;
      var t = document.createElement('span');
      t.className = 'tk';
      if (v > 0) t.textContent = T.thanks;
      else { t.innerHTML = esc(T.sorry) + ' <button type="button" class="lnk">' + esc(T.here) + '</button>.'; t.querySelector('.lnk').addEventListener('click', showForm); }
      r.parentNode.appendChild(t);
    });
    return r;
  }

  function addParts(role, parts, id, rating) {
    var sources = [];
    (parts || []).forEach(function (p) {
      if (p.t === 'source') { sources.push(p); return; }
      if (p.t === 'products') {
        var row = document.createElement('div');
        row.className = 'ps';
        p.v.forEach(function (x) { row.appendChild(card(x)); });
        MS.appendChild(row);
        return;
      }
      var d = document.createElement('div');
      d.className = 'm ' + role;
      d.innerHTML = role === 'user' ? esc(p.v).replace(/\n/g, '<br>') : md(p.v);
      MS.appendChild(d);
    });
    if (role === 'bot' && (id || sources.length)) {
      var meta = document.createElement('div');
      meta.className = 'meta';
      sources.forEach(function (s) {
        var a = document.createElement('a');
        a.className = 'src'; a.href = s.url;
        a.innerHTML = '<span>' + esc(T.src) + ':</span>' + esc(s.label);
        meta.appendChild(a);
      });
      if (id) meta.appendChild(rateRow(id, rating));
      MS.appendChild(meta);
    }
    scroll();
  }

  function welcome() {
    var w = document.createElement('div');
    w.className = 'first';
    var greet = LANG === 'cs' ? ((cfg && cfg.greeting) || '') : T.greet;
    var quick = LANG === 'cs' ? ((cfg && cfg.quick) || []) : T.quick;
    w.innerHTML = '<p>' + esc(greet) + '</p><div class="qs"></div>';
    quick.forEach(function (q) {
      var b = document.createElement('button');
      b.className = 'q'; b.type = 'button'; b.textContent = q;
      b.addEventListener('click', function () { send(q); });
      w.querySelector('.qs').appendChild(b);
    });
    MS.appendChild(w);
  }

  function load() {
    if (loaded) return loaded;
    loaded = (cfg ? Promise.resolve(cfg) : fetch(BASE + '/chat/nastaveni', { credentials: 'omit' }).then(function (r) { return r.json(); }).catch(function () { return {}; }))
      .then(function (c) {
        cfg = c || {};
        welcome();
        if (!store.token) return;
        return post('/chat/historie', { token: store.token }).then(function (h) {
          if (!h || !h.messages || !h.messages.length) { delete store.token; save(); return; }
          h.messages.forEach(function (m) { addParts(m.role, m.parts, m.id, m.rating); });
        });
      });
    return loaded;
  }

  function typing(on) {
    var t = root.querySelector('.typing');
    if (on && !t) { t = document.createElement('div'); t.className = 'typing'; t.innerHTML = '<i></i><i></i><i></i>'; MS.appendChild(t); scroll(); }
    if (!on && t) t.remove();
  }

  function send(text) {
    text = (text || '').trim();
    if (!text || busy) return;
    busy = true;
    addParts('user', [{ t: 'text', v: text }]);
    TA.value = ''; grow(); SEND.disabled = true;
    typing(true);
    post('/chat/zprava', { token: store.token || '', text: text, lang: LANG, page: { url: location.href, title: document.title } })
      .then(function (r) {
        typing(false);
        if (r && r.token) { store.token = r.token; save(); }
        if (r && r.parts) addParts('bot', r.parts, r.id || null, null);
        else addParts('bot', [{ t: 'text', v: T.err + ' ' + phone() + '.' }]);
        if (r && r.handover) addParts('info', [{ t: 'text', v: T.handed }]);
      })
      .catch(function () { typing(false); addParts('bot', [{ t: 'text', v: T.offline + ' ' + phone() + '.' }]); })
      .then(function () { busy = false; SEND.disabled = !TA.value.trim(); });
  }

  function showForm() {
    K.classList.add('form-on');
    FORM.innerHTML = '<p><strong>' + esc(T.fTitle) + '</strong> ' + esc(T.fText) + ' ' + esc(phone()) + ' (' + esc(T.hours) + ').</p>' +
      '<div class="f"><label for="k4n">' + esc(T.name) + '</label><input id="k4n" autocomplete="name"></div>' +
      '<div class="f"><label for="k4e">' + esc(T.email) + ' *</label><input id="k4e" type="email" autocomplete="email" required></div>' +
      '<div class="f"><label for="k4p">' + esc(T.phone) + '</label><input id="k4p" type="tel" autocomplete="tel"></div>' +
      '<div class="f"><label for="k4t">' + esc(T.msg) + ' *</label><textarea id="k4t"></textarea></div>' +
      '<p style="font-size:12px;color:#777">' + esc(T.note) + '</p>' +
      '<div class="err" hidden></div>' +
      '<button class="btn dark" type="button" data-a="send">' + esc(T.send) + '</button>' +
      '<button class="lnk" type="button" data-a="back" style="align-self:center">' + esc(T.back) + '</button>';
    FORM.querySelector('[data-a="back"]').addEventListener('click', hideForm);
    FORM.querySelector('[data-a="send"]').addEventListener('click', function () {
      var b = this, err = FORM.querySelector('.err');
      var data = { token: store.token || '', name: root.querySelector('#k4n').value, email: root.querySelector('#k4e').value,
        phone: root.querySelector('#k4p').value, text: root.querySelector('#k4t').value, page: { url: location.href, title: document.title } };
      err.hidden = true;
      if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(data.email.trim())) { err.textContent = T.badEmail; err.hidden = false; return; }
      if (!data.text.trim()) { err.textContent = T.noText; err.hidden = false; return; }
      b.disabled = true; b.textContent = T.sending;
      post('/chat/kolegum', data).then(function (r) {
        if (r && r.ok) {
          if (r.token) { store.token = r.token; save(); }
          FORM.innerHTML = '<div class="ok"><strong style="color:#231F20">' + esc(T.sent) + '</strong><br>' + esc(T.sentTo) + ' ' + esc(data.email) + '.</div>' +
            '<button class="btn" type="button" data-a="back">' + esc(T.back) + '</button>';
          FORM.querySelector('[data-a="back"]').addEventListener('click', hideForm);
          addParts('user', [{ t: 'text', v: data.text }]);
          addParts('info', [{ t: 'text', v: T.handed }]);
        } else {
          err.textContent = (r && r.error) || T.failSend; err.hidden = false;
          b.disabled = false; b.textContent = T.send;
        }
      }).catch(function () { err.textContent = T.failSend; err.hidden = false; b.disabled = false; b.textContent = T.send; });
    });
    var first = root.querySelector('#k4e'); if (first) first.focus();
  }
  function hideForm() { K.classList.remove('form-on'); scroll(); TA.focus(); }

  function grow() { TA.style.height = 'auto'; TA.style.height = Math.min(TA.scrollHeight, 120) + 'px'; }

  function open() {
    K.classList.add('open');
    store.open = 1; save();
    return load().then(function () { scroll(); if (window.innerWidth > 520) TA.focus(); });
  }
  function close() { K.classList.remove('open'); store.open = 0; save(); }

  $('.go').addEventListener('click', open);
  $('.x').addEventListener('click', close);
  $('.to-form').addEventListener('click', showForm);
  TA.addEventListener('input', function () { grow(); SEND.disabled = !TA.value.trim() || busy; });
  TA.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(TA.value); } });
  SEND.addEventListener('click', function () { send(TA.value); });
  root.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

  // kontrola, že je pomocník zapnutý; dokončení košíku; otevření, pokud byl otevřený na předchozí stránce (jen na počítači)
  fetch(BASE + '/chat/nastaveni', { credentials: 'omit' }).then(function (r) { return r.json(); }).then(function (c) {
    if (!c || !c.enabled) return;
    cfg = c;
    document.body.appendChild(host);
    if (location.hash === '#k4koupit') finishBuy();
    else if (store.open && window.innerWidth > 520) open();
  }).catch(function () {});
  window.K4Chat = { open: function () { if (host.isConnected) open(); }, close: close };
})();
