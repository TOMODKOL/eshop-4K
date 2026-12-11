/*! Online pomocník 4 KLUCI OD KOL – widget pro www.4kluciodkol.cz
 * Vložení (BSADMIN → Zápatí): <script src="https://client.4kluciodkol.cz/assets/chat/widget.js" defer></script>
 * Vše běží ve Shadow DOM, styly e-shopu ho neovlivní. API: client.4kluciodkol.cz/chat/…
 */
(function () {
  'use strict';
  if (window.__k4chat) return;
  window.__k4chat = true;

  var me = document.currentScript || document.querySelector('script[src*="chat/widget.js"]');
  var BASE = me ? new URL(me.src, location.href).origin : 'https://client.4kluciodkol.cz';
  var KEY = 'k4chat';
  var store = {};
  try { store = JSON.parse(localStorage.getItem(KEY) || '{}') || {}; } catch (e) { store = {}; }
  function save() { try { localStorage.setItem(KEY, JSON.stringify(store)); } catch (e) {} }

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
    '.hd{background:var(--ink);color:#fff;padding:14px 12px 14px 18px;display:flex;align-items:center;gap:12px;flex-shrink:0}' +
    '.hd img{height:24px;width:auto;display:block}' +
    '.hd .t{flex:1;min-width:0;display:flex;flex-direction:column;gap:2px}' +
    '.hd .s{font-size:12px;color:#bdbdb8;display:flex;align-items:center;gap:6px;white-space:nowrap}' +
    '.hd .s i{width:7px;height:7px;border-radius:4px;background:var(--yel);display:inline-block}' +
    '.x{width:40px;height:40px;border:0;background:transparent;color:#fff;border-radius:6px;cursor:pointer;display:flex;align-items:center;justify-content:center}' +
    '.x:hover{background:rgba(255,255,255,.1)}' +
    '.claim{font-family:"K4C Screamer",Impact,sans-serif;font-weight:400;font-size:30px;line-height:.95;margin:4px 0 2px;letter-spacing:.2px}' +
    '.claim .o{font-family:"K4C Screamer Slanted","K4C Screamer",Impact,sans-serif;color:transparent;-webkit-text-stroke:1px var(--ink)}' +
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
    '.first{background:#fff;border-radius:12px;padding:16px 16px 14px;display:flex;flex-direction:column;gap:6px}' +
    '.first p{margin:0;color:var(--text)}' +
    '.qs{display:flex;flex-wrap:wrap;gap:6px;margin-top:2px}' +
    '.q{min-height:36px;padding:6px 13px;border:1px solid var(--line);border-radius:999px;background:#fff;font-size:13px;font-weight:700;cursor:pointer;text-align:left}' +
    '.q:hover{border-color:var(--ink)}' +
    /* karty zboží */
    '.ps{display:flex;gap:8px;overflow-x:auto;align-self:stretch;padding:2px 0 4px;scroll-snap-type:x mandatory}' +
    '.p{flex:0 0 150px;scroll-snap-align:start;background:#fff;border-radius:10px;padding:10px;text-decoration:none;color:var(--ink);display:flex;flex-direction:column;gap:6px;border:1px solid #fff}' +
    '.p:hover{border-color:var(--ink)}' +
    '.p .im{height:110px;display:flex;align-items:center;justify-content:center;background:#fff}' +
    '.p img{max-width:100%;max-height:110px;object-fit:contain;display:block}' +
    '.p .n{font-size:13px;font-weight:700;line-height:1.3;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}' +
    '.p .pr{font-size:15px;font-weight:700;margin-top:auto}' +
    '.p .av{font-size:12px;color:var(--green);font-weight:700}' +
    /* psaní */
    '.typing{align-self:flex-start;background:#fff;border-radius:12px;border-top-left-radius:4px;padding:13px 14px;display:flex;gap:4px}' +
    '.typing i{width:7px;height:7px;border-radius:4px;background:#bdbdb8;animation:k4b 1.2s infinite}' +
    '.typing i:nth-child(2){animation-delay:.15s}.typing i:nth-child(3){animation-delay:.3s}' +
    '@keyframes k4b{0%,60%,100%{opacity:.35;transform:none}30%{opacity:1;transform:translateY(-3px)}}' +
    '.rate{align-self:flex-start;font-size:12px;color:var(--muted);display:flex;align-items:center;gap:6px}' +
    '.rate button{height:28px;padding:0 10px;border:1px solid var(--line);border-radius:6px;background:#fff;font-size:12px;font-weight:700;cursor:pointer}' +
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
    '.win{right:0;bottom:0;width:100%;height:100%;border-radius:0}.hd{padding-top:max(14px,env(safe-area-inset-top))}.in{padding-bottom:max(8px,env(safe-area-inset-bottom))}}';

  var ICON_CHAT = '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg>';
  var ICON_X = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';
  var ICON_SEND = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#231F20" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h13M13 6l6 6-6 6"/></svg>';

  var host = document.createElement('div');
  host.id = 'k4-chat';
  var root = host.attachShadow ? host.attachShadow({ mode: 'open' }) : host;
  root.innerHTML = '<style>' + CSS + '</style>' +
    '<div class="k">' +
    '<button class="go" type="button" aria-label="Otevřít chat s pomocníkem">' + ICON_CHAT + '<span>Zeptejte se</span><i class="dot"></i></button>' +
    '<section class="win" role="dialog" aria-label="Online pomocník 4 KLUCI OD KOL">' +
    '<div class="hd"><img src="' + BASE + '/assets/logo-white.png" alt="4 KLUCI OD KOL"><div class="t"><span class="s"><i></i><span class="st">Online pomocník</span></span></div>' +
    '<button class="x" type="button" aria-label="Zavřít">' + ICON_X + '</button></div>' +
    '<div class="ms" aria-live="polite"></div>' +
    '<div class="form"></div>' +
    '<div class="in"><div class="row"><textarea rows="1" placeholder="Napište dotaz…" aria-label="Váš dotaz" maxlength="1000"></textarea>' +
    '<button class="send" type="button" aria-label="Odeslat" disabled>' + ICON_SEND + '</button></div>' +
    '<div class="ft"><span>AI pomocník, může se splést.</span><button class="lnk to-form" type="button">Napsat kolegům</button></div></div>' +
    '</section></div>';

  function $(s) { return root.querySelector(s); }
  var K = $('.k'), MS = $('.ms'), TA = $('textarea'), SEND = $('.send'), FORM = $('.form');
  var cfg = null, busy = false, loaded = false, botCount = 0, rated = false;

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

  function addParts(role, parts) {
    (parts || []).forEach(function (p) {
      if (p.t === 'products') {
        var row = document.createElement('div');
        row.className = 'ps';
        p.v.forEach(function (x) {
          var a = document.createElement('a');
          a.className = 'p';
          a.href = x.url;
          a.addEventListener('click', function () {
            var data = JSON.stringify({ token: store.token || '', url: x.url, name: x.name });
            try { if (!navigator.sendBeacon(BASE + '/chat/klik', new Blob([data], { type: 'text/plain' }))) throw 0; }
            catch (e) { post('/chat/klik', JSON.parse(data)).catch(function () {}); }
          });
          a.innerHTML = '<span class="im">' + (x.image ? '<img src="' + esc(x.image) + '" alt="" loading="lazy">' : '') + '</span>' +
            '<span class="n">' + esc(x.name) + '</span>' + (x.price ? '<span class="pr">' + esc(x.price) + '</span>' : '') +
            (x.avail ? '<span class="av">' + esc(x.avail) + '</span>' : '');
          row.appendChild(a);
        });
        MS.appendChild(row);
      } else {
        var d = document.createElement('div');
        d.className = 'm ' + role;
        d.innerHTML = role === 'user' ? esc(p.v).replace(/\n/g, '<br>') : md(p.v);
        MS.appendChild(d);
      }
    });
    scroll();
  }

  function welcome() {
    var w = document.createElement('div');
    w.className = 'first';
    var title = (cfg && cfg.title) || 'Poradíme vám';
    w.innerHTML = '<div class="claim">4 KLUCI → <span class="o">' + esc(title.toUpperCase()) + '</span></div><p>' + esc((cfg && cfg.greeting) || '') + '</p><div class="qs"></div>';
    ((cfg && cfg.quick) || []).forEach(function (q) {
      var b = document.createElement('button');
      b.className = 'q'; b.type = 'button'; b.textContent = q;
      b.addEventListener('click', function () { send(q); });
      w.querySelector('.qs').appendChild(b);
    });
    MS.appendChild(w);
  }

  function post(path, data) {
    return fetch(BASE + path, { method: 'POST', headers: { 'Content-Type': 'text/plain;charset=UTF-8' }, body: JSON.stringify(data), credentials: 'omit' })
      .then(function (r) { return r.json().catch(function () { return { ok: false }; }); });
  }

  function load() {
    if (loaded) return Promise.resolve();
    loaded = true;
    return (cfg ? Promise.resolve(cfg) : fetch(BASE + '/chat/nastaveni', { credentials: 'omit' }).then(function (r) { return r.json(); }).catch(function () { return {}; }))
      .then(function (c) {
        cfg = c || {};
        $('.st').textContent = 'Online pomocník';
        welcome();
        if (!store.token) return;
        return post('/chat/historie', { token: store.token }).then(function (h) {
          if (!h || !h.messages || !h.messages.length) { delete store.token; save(); return; }
          h.messages.forEach(function (m) { addParts(m.role, m.parts); if (m.role === 'bot') botCount++; });
          rated = h.rating !== null && h.rating !== undefined;
        });
      });
  }

  function typing(on) {
    var t = root.querySelector('.typing');
    if (on && !t) { t = document.createElement('div'); t.className = 'typing'; t.innerHTML = '<i></i><i></i><i></i>'; MS.appendChild(t); scroll(); }
    if (!on && t) t.remove();
  }

  function askRating() {
    if (rated || botCount < 2 || root.querySelector('.rate')) return;
    var r = document.createElement('div');
    r.className = 'rate';
    r.innerHTML = 'Pomohl vám pomocník? <button type="button" data-v="1">Ano</button><button type="button" data-v="-1">Ne</button>';
    r.addEventListener('click', function (e) {
      var v = e.target && e.target.getAttribute('data-v');
      if (!v) return;
      rated = true;
      post('/chat/hodnoceni', { token: store.token, rating: parseInt(v, 10) });
      r.innerHTML = v === '1' ? 'Děkujeme!' : 'Díky za zpětnou vazbu. Kolegům můžete napsat <button type="button" class="lnk">tady</button>.';
      var l = r.querySelector('.lnk');
      if (l) l.addEventListener('click', showForm);
    });
    MS.appendChild(r);
    scroll();
  }

  function send(text) {
    text = (text || '').trim();
    if (!text || busy) return;
    busy = true;
    var old = root.querySelector('.rate'); if (old && !rated) old.remove();
    addParts('user', [{ t: 'text', v: text }]);
    TA.value = ''; grow(); SEND.disabled = true;
    typing(true);
    post('/chat/zprava', { token: store.token || '', text: text, page: { url: location.href, title: document.title } })
      .then(function (r) {
        typing(false);
        if (r && r.token) { store.token = r.token; save(); }
        if (r && r.parts) { addParts('bot', r.parts); botCount++; }
        else addParts('bot', [{ t: 'text', v: 'Omlouvám se, něco se pokazilo. Zkuste to prosím znovu, nebo volejte ' + ((cfg && cfg.phone) || '604 998 800') + '.' }]);
        if (r && r.handover) addParts('info', [{ t: 'text', v: 'Dotaz jsme předali kolegům. Ozvou se vám e-mailem.' }]);
        askRating();
      })
      .catch(function () { typing(false); addParts('bot', [{ t: 'text', v: 'Nejde se připojit. Zkontrolujte prosím internet, nebo volejte ' + ((cfg && cfg.phone) || '604 998 800') + '.' }]); })
      .then(function () { busy = false; SEND.disabled = !TA.value.trim(); });
  }

  function showForm() {
    K.classList.add('form-on');
    FORM.innerHTML = '<p><strong>Napište kolegům z prodejny.</strong> Odpoví vám e-mailem, obvykle v pracovní den do 24 hodin. Spěcháte? Volejte ' + esc((cfg && cfg.phone) || '604 998 800') + ' (Po–Pá 9–17, So 9–13).</p>' +
      '<div class="f"><label for="k4n">Jméno</label><input id="k4n" autocomplete="name"></div>' +
      '<div class="f"><label for="k4e">E-mail *</label><input id="k4e" type="email" autocomplete="email" required></div>' +
      '<div class="f"><label for="k4p">Telefon</label><input id="k4p" type="tel" autocomplete="tel"></div>' +
      '<div class="f"><label for="k4t">S čím potřebujete pomoct? *</label><textarea id="k4t"></textarea></div>' +
      '<p style="font-size:12px;color:#777">Pošleme kolegům i dosavadní rozhovor s pomocníkem.</p>' +
      '<div class="err" hidden></div>' +
      '<button class="btn dark" type="button" data-a="send">Odeslat kolegům</button>' +
      '<button class="lnk" type="button" data-a="back" style="align-self:center">Zpět do chatu</button>';
    FORM.querySelector('[data-a="back"]').addEventListener('click', hideForm);
    FORM.querySelector('[data-a="send"]').addEventListener('click', function () {
      var b = this, err = FORM.querySelector('.err');
      var data = { token: store.token || '', name: root.querySelector('#k4n').value, email: root.querySelector('#k4e').value,
        phone: root.querySelector('#k4p').value, text: root.querySelector('#k4t').value, page: { url: location.href, title: document.title } };
      err.hidden = true;
      if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(data.email.trim())) { err.textContent = 'Zadejte prosím platný e-mail.'; err.hidden = false; return; }
      if (!data.text.trim()) { err.textContent = 'Napište prosím, s čím potřebujete pomoct.'; err.hidden = false; return; }
      b.disabled = true; b.textContent = 'Odesílám…';
      post('/chat/kolegum', data).then(function (r) {
        if (r && r.ok) {
          if (r.token) { store.token = r.token; save(); }
          FORM.innerHTML = '<div class="ok"><strong style="color:#231F20">Odesláno.</strong><br>Kolegové se vám ozvou na ' + esc(data.email) + '.</div>' +
            '<button class="btn" type="button" data-a="back">Zpět do chatu</button>';
          FORM.querySelector('[data-a="back"]').addEventListener('click', hideForm);
          addParts('user', [{ t: 'text', v: data.text }]);
          addParts('info', [{ t: 'text', v: 'Dotaz jsme předali kolegům. Ozvou se vám e-mailem.' }]);
        } else {
          err.textContent = (r && r.error) || 'Odeslání se nepovedlo. Zkuste to prosím znovu.'; err.hidden = false;
          b.disabled = false; b.textContent = 'Odeslat kolegům';
        }
      }).catch(function () { err.textContent = 'Odeslání se nepovedlo. Zkuste to prosím znovu.'; err.hidden = false; b.disabled = false; b.textContent = 'Odeslat kolegům'; });
    });
    var first = root.querySelector('#k4e'); if (first) first.focus();
  }
  function hideForm() { K.classList.remove('form-on'); scroll(); TA.focus(); }

  function grow() { TA.style.height = 'auto'; TA.style.height = Math.min(TA.scrollHeight, 120) + 'px'; }

  function open() {
    K.classList.add('open');
    store.open = 1; save();
    load().then(function () { scroll(); if (window.innerWidth > 520) TA.focus(); });
  }
  function close() { K.classList.remove('open'); store.open = 0; save(); }

  $('.go').addEventListener('click', open);
  $('.x').addEventListener('click', close);
  $('.to-form').addEventListener('click', showForm);
  TA.addEventListener('input', function () { grow(); SEND.disabled = !TA.value.trim() || busy; });
  TA.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(TA.value); } });
  SEND.addEventListener('click', function () { send(TA.value); });
  root.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });

  // kontrola, že je pomocník zapnutý, a otevření, pokud byl otevřený na předchozí stránce (jen na počítači)
  fetch(BASE + '/chat/nastaveni', { credentials: 'omit' }).then(function (r) { return r.json(); }).then(function (c) {
    if (!c || !c.enabled) return;
    cfg = c;
    document.body.appendChild(host);
    if (store.open && window.innerWidth > 520) open();
  }).catch(function () {});
  window.K4Chat = { open: function () { if (host.isConnected) open(); }, close: close };
})();
