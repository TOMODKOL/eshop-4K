<?php /** @var array $tiles */ $u = \App\Core\Auth::user(); ?>
<div class="col wide">
  <div style="display:flex;flex-direction:column;gap:6px;padding:0 2px">
    <?= claim('ADMIN') ?>
    <span style="color:var(--muted);font-size:14px">Přihlášen: <?= e($u['name']) ?></span>
  </div>
  <?php if (!$tiles): ?>
    <div class="card"><strong>Zatím nemáte přístup do žádné části.</strong><span style="color:var(--text);font-size:14px">Požádejte správce, ať vám ho přidá v části Kolegové.</span></div>
  <?php else: ?>
  <div class="tiles">
    <?php foreach ($tiles as $t): ?>
    <a class="card tile" href="<?= url($t['path']) ?>">
      <span class="tt"><?= e($t['label']) ?><span aria-hidden="true">→</span></span>
      <span class="d"><?= e($t['desc']) ?></span>
      <?php if ($t['badge']): ?><span class="tb <?= e($t['tone']) ?>"><?= e($t['badge']) ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
