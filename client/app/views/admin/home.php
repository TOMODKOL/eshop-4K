<?php /** @var array $tiles */ $u = \App\Core\Auth::user(); ?>
<div class="col wide">
  <div style="display:flex;flex-direction:column;gap:6px;padding:0 4px">
    <span class="kicker">4K Admin</span>
    <h1 class="h2">AHOJ, <?= e(mb_strtoupper(explode(' ', (string) $u['name'])[0])) ?></h1>
  </div>
  <?php if (!$tiles): ?>
    <div class="card"><strong>Zatím nemáte přístup do žádné části.</strong><span style="color:var(--text);font-size:14px">Požádejte správce, ať vám ho přidá v části Kolegové.</span></div>
  <?php else: ?>
  <div class="tiles">
    <?php foreach ($tiles as $t): ?>
    <a class="card tile" href="<?= url($t['path']) ?>">
      <strong><?= e($t['label']) ?></strong>
      <span class="d"><?= e($t['desc']) ?></span>
      <?php if ($t['badge']): ?><span class="b"><?= e($t['badge']) ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
