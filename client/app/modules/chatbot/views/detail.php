<?php /** Detail rozhovoru. @var array $c @var array $msgs */
$toolName = ['hledat_zbozi' => 'hledal zboží', 'detail_zbozi' => 'načetl detail zboží', 'nacist_stranku' => 'četl web', 'prochazet_kategorii' => 'procházel kategorii', 'dostupnost_u_dodavatele' => 'hledal u dodavatelů', 'stav_objednavky' => 'ověřil objednávku', 'predat_kolegum' => 'předal kolegům']; ?>
<?php require __DIR__ . '/style.php'; ?>
<div class="col" id="cb" style="max-width:760px">
  <a href="<?= url('/admin/chatbot') ?>" class="hint" style="font-weight:700;color:var(--ink)">← Zpět na rozhovory</a>
  <div class="card" style="gap:6px">
    <strong style="font-size:17px">Rozhovor z <?= e(date_cz((string) $c['created_at'], true)) ?></strong>
    <span class="hint">
      <?= (int) $c['msg_count'] ?> <?= (int) $c['msg_count'] === 1 ? 'dotaz' : ((int) $c['msg_count'] > 1 && (int) $c['msg_count'] < 5 ? 'dotazy' : 'dotazů') ?> pomocníkovi
      <?php if ($c['page_url'] !== ''): ?> · stránka <a href="<?= e($c['page_url']) ?>" target="_blank" rel="noopener"><?= e(mb_strimwidth((string) preg_replace('~^https://(www\.)?~', '', (string) $c['page_url']), 0, 70, '…')) ?></a><?php endif; ?>
      <?php if ($c['handover']): ?> · <span class="b y">Předáno kolegům</span><?= $c['handover_email'] !== '' ? ' ' . e($c['handover_email']) : '' ?><?php endif; ?>
      <?php if ($c['rating'] !== null): ?> · <span class="b <?= (int) $c['rating'] > 0 ? 'g' : 'r' ?>"><?= (int) $c['rating'] > 0 ? 'Pomohlo' : 'Nepomohlo' ?></span><?php endif; ?>
    </span>
  </div>
  <div class="talk">
    <?php foreach ($msgs as $m): $meta = $m['meta'] ? (json_decode((string) $m['meta'], true) ?: []) : []; ?>
      <?php if ($m['role'] === 'system'): ?>
        <div class="msg system"><?= e($m['content']) ?></div>
      <?php elseif ($m['role'] === 'click'): ?>
        <div class="msg system"><?= !empty($meta['cart']) ? 'Zákazník vložil do košíku' : 'Zákazník otevřel' ?> <a href="<?= e($m['content']) ?>" target="_blank" rel="noopener"><?= e($meta['name'] ?? $m['content']) ?></a><?= !empty($meta['size']) ? ' (vel. ' . e($meta['size']) . ')' : '' ?> · <?= e(date('G:i', strtotime((string) $m['created_at']))) ?></div>
      <?php else: ?>
        <div class="msg <?= $m['role'] === 'user' ? 'user' : 'bot' ?>"><?= preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', e(trim((string) preg_replace('/\[\[p:[^\]\s]+\]\]\s*/u', '', (string) $m['content'])))) ?><?php
          if (!empty($meta['form'])): ?><span class="tm">přes formulář „Napsat kolegům“</span><?php endif;
          $cards = [];
          foreach ($meta['parts'] ?? [] as $p) if (($p['t'] ?? '') === 'products') foreach ($p['v'] as $x) $cards[] = $x;
          if ($cards): ?><span class="cards"><?php foreach ($cards as $x): ?><a href="<?= e($x['url']) ?>" target="_blank" rel="noopener"><?= e(mb_strimwidth((string) $x['name'], 0, 50, '…')) ?><?= $x['price'] ? ' · ' . e($x['price']) : '' ?></a><?php endforeach; ?></span><?php endif;
          if (!empty($meta['tools'])): ?><span class="tools">Pomocník <?= e(implode(', ', array_map(fn($t) => ($toolName[$t['tool']] ?? $t['tool']) . (isset($t['in']['dotaz']) ? ' „' . $t['in']['dotaz'] . '“' : '') . (isset($t['in']['kategorie']) ? ' ' . $t['in']['kategorie'] . (isset($t['in']['cena_do']) ? ' do ' . money($t['in']['cena_do']) : '') . (!empty($t['in']['slova']) ? ' „' . $t['in']['slova'] . '“' : '') : '') . ($t['tool'] === 'nacist_stranku' && isset($t['in']['url']) ? ' ' . preg_replace('~^https://(www\.)?~', '', (string) $t['in']['url']) : '') . (empty($t['ok']) ? ' (chyba)' : ''), $meta['tools']))) ?></span><?php endif;
          if (!empty($meta['error'])): ?><span class="tools" style="color:var(--red)">Chyba: <?= e(mb_strimwidth((string) $meta['error'], 0, 200, '…')) ?></span><?php endif; ?>
          <span class="tm"><?= e(date('G:i', strtotime((string) $m['created_at']))) ?><?= ($m['rating'] ?? null) !== null ? ((int) $m['rating'] > 0 ? ' · 👍 pomohlo' : ' · 👎 nepomohlo') : '' ?></span></div>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
</div>
