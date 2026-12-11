<?php /** Hlavička modulu Chatbot. @var string $tab @var bool $ready */ ?>
<?php require __DIR__ . '/style.php'; ?>
<div class="row">
  <div style="display:flex;flex-direction:column;gap:4px"><?= claim('RADÍ') ?><span class="hint">Online pomocník na e-shopu</span></div>
  <a class="pill" href="<?= url('/chat/ukazka') ?>" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;text-decoration:none;color:inherit">Vyzkoušet chatbota ↗</a>
</div>
<nav class="tabs" aria-label="Chatbot">
  <a href="<?= url('/admin/chatbot') ?>" class="<?= $tab === 'list' ? 'on' : '' ?>">Rozhovory</a>
  <a href="<?= url('/admin/chatbot/statistiky') ?>" class="<?= $tab === 'stats' ? 'on' : '' ?>">Statistiky</a>
  <a href="<?= url('/admin/chatbot/nastaveni') ?>" class="<?= $tab === 'set' ? 'on' : '' ?>">Nastavení a znalosti</a>
</nav>
<?php if (!$ready): ?><div class="note"><strong>Chatbot zatím nemá API klíč</strong>, takže zákazníkům jen nabízí formulář pro kolegy a telefon. Klíč se doplní při nasazení (nastav-udaj.ps1 claude_api).</div><?php endif; ?>
