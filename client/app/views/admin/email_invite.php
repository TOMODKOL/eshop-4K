<?php
/** Pozvánka / nastavení hesla. @var array $u @var string $url @var bool $nove @var string $odKoho @var int $dni */
$noHelp = true;
require APP_ROOT . '/app/modules/vratky/views/email_head.php'; ?>
<tr><td style="padding:32px 28px 8px 28px">
  <div style="font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#2e9d4f">4K Admin</div>
  <div style="margin:8px 0 12px 0;font-size:26px;line-height:1.25;font-weight:bold;color:#111111"><?= $nove ? 'Dobrý den, ' . e(explode(' ', trim($u['name']))[0]) . ', máte přístup do 4K Admin' : 'Nastavení nového hesla' ?></div>
  <div style="font-size:15px;line-height:1.6;color:#444444">
    <?php if ($nove): ?>
      <?= $odKoho !== '' ? e($odKoho) . ' vám založil' : 'Byl vám založen' ?> účet v 4K Admin – našem firemním portálu (vratky, hlídač novinek, cenovky…).<br>
      Přihlašovací e-mail: <strong style="color:#111111"><?= e($u['email']) ?></strong><br><br>
      Heslo si nastavíte sami přes tlačítko níže.
    <?php else: ?>
      Někdo (nejspíš vy) požádal o nové heslo k účtu <strong style="color:#111111"><?= e($u['email']) ?></strong>. Nové heslo si nastavíte přes tlačítko níže. Pokud jste o to nežádali, e-mail klidně ignorujte – staré heslo dál platí.
    <?php endif; ?>
  </div>
</td></tr>
<tr><td style="padding:18px 28px 6px">
  <a href="<?= e($url) ?>" style="display:inline-block;background:#231F20;color:#ffffff;font-weight:bold;font-size:16px;text-decoration:none;padding:14px 26px;border-radius:8px"><?= $nove ? 'Nastavit heslo' : 'Nastavit nové heslo' ?></a>
</td></tr>
<tr><td style="padding:10px 28px 0;font-size:13px;line-height:1.6;color:#888888">
  Odkaz platí <?= (int) $dni ?> dní a dá se použít jen jednou. Když tlačítko nefunguje, zkopírujte si do prohlížeče:<br>
  <a href="<?= e($url) ?>" style="color:#444444;word-break:break-all"><?= e($url) ?></a>
</td></tr>
<?php require APP_ROOT . '/app/modules/vratky/views/email_foot.php';
