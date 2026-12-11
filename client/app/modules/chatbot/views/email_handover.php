<?php
/** E-mail kolegům: dotaz z chatu na e-shopu. @var array $conv @var string $email @var string $cname @var string $phone @var string $summary @var array $msgs @var string $via */
$noHelp = true;
$row = fn(string $k, string $v) => '<tr><td style="padding:6px 12px 6px 0;color:#777;white-space:nowrap;vertical-align:top">' . e($k) . '</td><td style="padding:6px 0;font-weight:700">' . $v . '</td></tr>';
$admin = rtrim((string) cfg('app_url'), '/') . '/admin/chatbot/' . (int) $conv['id'];
require APP_ROOT . '/app/modules/vratky/views/email_head.php'; ?>
<tr><td style="padding:28px 28px 6px">
  <p style="margin:0 0 8px;font-size:12px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#2e9d4f">Dotaz z chatu na e-shopu</p>
  <p style="margin:0;font-size:22px;font-weight:700;color:#231F20"><?= e($cname !== '' ? $cname : $email) ?></p>
</td></tr>
<tr><td style="padding:12px 28px 0">
  <table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.45">
    <?= $row('E-mail', '<a href="mailto:' . e($email) . '" style="color:#231F20">' . e($email) . '</a>') ?>
    <?php if ($phone !== ''): ?><?= $row('Telefon', e($phone)) ?><?php endif; ?>
    <?php if (($conv['page_url'] ?? '') !== ''): ?><?= $row('Stránka', '<a href="' . e($conv['page_url']) . '" style="color:#231F20;font-weight:400">' . e(mb_strimwidth((string) $conv['page_url'], 0, 70, '…')) . '</a>') ?><?php endif; ?>
  </table>
</td></tr>
<?php if ($summary !== ''): ?>
<tr><td style="padding:16px 28px 0">
  <div style="background:#fff8e6;border-radius:10px;padding:12px 14px;font-size:14px;line-height:1.55;color:#231F20"><strong><?= $via === 'form' ? 'Zpráva zákazníka' : 'Shrnutí od chatbota' ?>:</strong><br><?= nl2br(e($summary)) ?></div>
</td></tr>
<?php endif; ?>
<?php $talk = array_values(array_filter($msgs, fn($m) => $m['role'] === 'user' || $m['role'] === 'bot')); if ($talk): ?>
<tr><td style="padding:18px 28px 0">
  <p style="margin:0 0 8px;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:#777">Rozhovor</p>
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;line-height:1.5">
  <?php foreach ($talk as $m): $txt = trim((string) preg_replace('/\[\[p:([^\]\s]+)\]\]/u', '$1', (string) $m['content'])); ?>
    <tr><td style="padding:8px 0;border-top:1px solid #ececea;vertical-align:top;width:86px;color:#777;font-size:12px;white-space:nowrap"><?= $m['role'] === 'user' ? 'Zákazník' : 'Chatbot' ?><br><?= e(date('G:i', strtotime((string) $m['created_at']))) ?></td>
        <td style="padding:8px 0;border-top:1px solid #ececea;color:<?= $m['role'] === 'user' ? '#231F20;font-weight:700' : '#444' ?>"><?= preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', nl2br(e(mb_strimwidth($txt, 0, 1500, '…')))) ?></td></tr>
  <?php endforeach; ?>
  </table>
</td></tr>
<?php endif; ?>
<tr><td style="padding:18px 28px 0;font-size:13px;color:#777;line-height:1.55">
  Odpovězte prostě na tento e-mail, odpověď půjde rovnou zákazníkovi. Rozhovor je i v <a href="<?= e($admin) ?>" style="color:#231F20">4K Admin → Chatbot</a>.
</td></tr>
<?php require APP_ROOT . '/app/modules/vratky/views/email_foot.php'; ?>
