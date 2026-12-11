<?php /** Přehled rozhovorů. @var array $list @var array $stats @var string $f @var bool $ready */
$tab = 'list'; ?>
<div class="col wide" id="cb">
  <?php require __DIR__ . '/head.php'; ?>
  <nav class="stat" aria-label="Filtr rozhovorů">
    <a href="<?= url('/admin/chatbot') ?>" class="<?= $f === '' ? 'on' : '' ?>"><b><?= (int) $stats['dnes'] ?></b><span>dnes · <?= (int) $stats['tyden'] ?> za 7 dní</span></a>
    <div><b><?= (int) $stats['mesic'] ?></b><span>rozhovorů za 30 dní</span></div>
    <a href="<?= url('/admin/chatbot?f=predano') ?>" class="<?= $f === 'predano' ? 'on' : '' ?>"><b><?= (int) $stats['predano'] ?></b><span>předáno kolegům (30 dní)</span></a>
    <a href="<?= url('/admin/chatbot?f=palec') ?>" class="<?= $f === 'palec' ? 'on' : '' ?>"><b><?= (int) $stats['palec'] ?></b><span>nepomohlo (hodnocení)</span></a>
  </nav>
  <?php $tin = (int) $stats['tokens']['tin']; $tout = (int) $stats['tokens']['tout']; if ($tin + $tout > 0): ?>
  <div class="hint">Spotřeba tento měsíc: <?= number_format($tin, 0, ',', ' ') ?> tokenů na vstupu, <?= number_format($tout, 0, ',', ' ') ?> na výstupu. Přesnou cenu ukazuje console.anthropic.com.</div>
  <?php endif; ?>
  <div class="list">
    <?php if (!$list): ?><div class="card"><span class="hint">Zatím žádné rozhovory.</span></div><?php endif; ?>
    <?php foreach ($list as $c): ?>
    <a class="it" href="<?= url('/admin/chatbot/' . (int) $c['id']) ?>">
      <span class="q"><?= e(mb_strimwidth((string) $c['first_q'], 0, 140, '…')) ?></span>
      <span class="m">
        <span><?= e(date_cz((string) $c['updated_at'], true)) ?></span>
        <?php $n = (int) $c['msg_count']; ?><span><?= $n === 0 ? 'jen formulář pro kolegy' : $n . ' ' . ($n === 1 ? 'dotaz' : ($n < 5 ? 'dotazy' : 'dotazů')) ?></span>
        <?php if ($c['handover']): ?><span><span class="b y">Předáno</span> <?= e($c['handover_email']) ?></span><?php endif; ?>
        <?php if ($c['rating'] !== null): ?><span class="b <?= (int) $c['rating'] > 0 ? 'g' : 'r' ?>"><?= (int) $c['rating'] > 0 ? 'Pomohlo' : 'Nepomohlo' ?></span><?php endif; ?>
        <?php if ($c['page_url'] !== ''): ?><span><?= e(mb_strimwidth((string) preg_replace('~^https://(www\.)?~', '', (string) $c['page_url']), 0, 60, '…')) ?></span><?php endif; ?>
      </span>
    </a>
    <?php endforeach; ?>
  </div>
</div>
