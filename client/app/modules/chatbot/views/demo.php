<?php /* Zkušební stránka: widget chatbota tak, jak bude na e-shopu. Ne pro zákazníky (noindex). */ ?>
<!doctype html>
<html lang="cs">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex">
<title>Zkouška chatbota · 4 KLUCI OD KOL</title>
<link rel="stylesheet" href="<?= asset('app.css') ?>">
<link rel="icon" href="<?= asset('favicon.ico') ?>" sizes="any">
</head>
<body>
<header class="top"><div class="in"><a class="logo" href="https://www.4kluciodkol.cz/"><img src="<?= asset('logo-white.png') ?>" alt="4 KLUCI OD KOL" width="187" height="28"></a><span class="staff">Zkušební stránka</span></div></header>
<div class="wrap">
  <div class="col">
    <?= claim('RADÍ') ?>
    <div class="card">
      <strong>Takhle bude chatbot vypadat na e-shopu.</strong>
      <span style="color:var(--text)">Bublina je vpravo dole. Zkuste se zeptat na dopravu, vrácení, servis, nebo ať vám poradí zboží („hledám gravel tretry do 4 000 Kč“). Rozhovory se ukládají do 4K Admin → Chatbot.</span>
      <span class="hint">Na e-shop se widget vloží jedním řádkem do zápatí v BSADMIN:</span>
      <code style="font-size:13px;background:var(--soft);padding:10px 12px;border-radius:6px;word-break:break-all">&lt;script src="<?= e(rtrim((string) cfg('app_url'), '/')) ?>/assets/chat/widget.js" defer&gt;&lt;/script&gt;</code>
    </div>
  </div>
</div>
<script src="<?= asset('chat/widget.js') ?>" defer></script>
</body>
</html>
