<?php /** @var array $tiles */ $u = \App\Core\Auth::user(); ?>
<div class="col wide">
  <div style="display:flex;flex-direction:column;gap:6px;padding:0 2px">
    <?= claim('ADMIN') ?>
    <span style="color:var(--muted);font-size:14px">Přihlášen: <?= e($u['name']) ?></span>
  </div>
  <?php if (!empty($pobocka)):
    $n = count($pobocka); $vr = \App\Modules\Vratky\Service::class;
    $do = strtotime((string) $pobocka[0]['packeta_branch_at']) + $vr::BRANCH_DAYS * 86400;
    $mista = array_values(array_unique(array_filter(array_column($pobocka, 'packeta_branch')))); ?>
  <div class="card alarm-card" role="alert">
    <strong style="font-size:18px">Na pobočce Zásilkovny <?= $n === 1 ? 'čeká 1 zásilka' : ($n < 5 ? 'čekají ' . $n . ' zásilky' : 'čeká ' . $n . ' zásilek') ?> k vyzvednutí</strong>
    <div style="font-size:15px;line-height:1.6"><?= e($mista ? implode(', ', $mista) : 'Pobočka Zásilkovny') ?><br>
      Heslo pro převzetí: <strong style="user-select:all;font-size:18px;letter-spacing:.06em"><?= e($vr::pickupPassword()) ?></strong> · zdarma do <strong class="<?= $do - time() < 2 * 86400 ? 'warn' : '' ?>"><?= e(date_cz(date('Y-m-d', $do))) ?></strong>, pak 15 Kč/den za zásilku</div>
    <div style="font-size:14px">Vratky: <?php foreach ($pobocka as $i => $p): ?><?= $i ? ', ' : '' ?><a href="<?= url('/admin/vratky/' . $p['no']) ?>"><?= e($p['no']) ?></a><?php endforeach; ?></div>
  </div>
  <?php endif; ?>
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
