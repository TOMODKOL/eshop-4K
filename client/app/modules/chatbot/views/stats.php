<?php use App\Modules\Chatbot\Bot;
/** Statistiky chatbota. @var array $s @var bool $ready */
$tab = 'stats';
$pct = fn(int $a, int $b) => $b > 0 ? round($a * 100 / $b) . ' %' : '–';
$max = fn(array $a) => max(1, ...array_values($a) ?: [1]);
?>
<style>
#cb .grid2{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,440px),1fr));gap:12px}
#cb .ttl{font-size:17px;font-weight:700;margin:0}
#cb .sub{font-size:13px;color:var(--muted);margin:-6px 0 0}
#cb .cols{display:flex;align-items:flex-end;gap:2px;height:140px;border-bottom:1px solid var(--line);padding-top:18px}
#cb .cols .c{flex:1;height:100%;display:flex;align-items:flex-end;position:relative;cursor:default}
#cb .cols .c i{display:block;width:100%;background:var(--ink);border-radius:4px 4px 0 0;min-height:0}
#cb .cols .c.closed i{background:#9a9a96}
#cb .cols .c:hover i{background:var(--yel)}
#cb .cols .c .tip{display:none;position:absolute;bottom:calc(100% + 6px);left:50%;transform:translateX(-50%);background:var(--ink);color:#fff;font-size:12px;padding:4px 8px;border-radius:6px;white-space:nowrap;z-index:2;pointer-events:none}
#cb .cols .c:hover .tip{display:block}
#cb .axis{display:flex;justify-content:space-between;font-size:11px;color:var(--muted);margin-top:4px}
#cb .hb{display:flex;flex-direction:column;gap:8px}
#cb .hb .r{display:grid;grid-template-columns:minmax(120px,190px) 1fr 84px;gap:10px;align-items:center;font-size:14px}
#cb .hb .r .bar{height:12px;background:var(--chip);border-radius:0 4px 4px 0;overflow:hidden}
#cb .hb .r .bar i{display:block;height:100%;background:var(--ink);border-radius:0 4px 4px 0}
#cb .hb .r .v{text-align:right;font-weight:700;font-variant-numeric:tabular-nums;white-space:nowrap}
#cb .hb .r .v small{font-weight:400;color:var(--muted)}
#cb table.t{width:100%;border-collapse:collapse;font-size:14px}
#cb table.t td{padding:7px 0;border-top:1px solid var(--line2);vertical-align:top}
#cb table.t td.n{text-align:right;font-weight:700;width:60px;font-variant-numeric:tabular-nums}
#cb table.t a{color:var(--ink)}
#cb .lgd{display:flex;gap:14px;font-size:12px;color:var(--muted)}
#cb .lgd span{display:inline-flex;align-items:center;gap:6px}
#cb .lgd i{width:10px;height:10px;border-radius:2px;background:var(--ink);display:inline-block}
@media (max-width:600px){#cb .hb .r{grid-template-columns:110px 1fr 76px}}
</style>
<div class="col wide" id="cb">
  <?php require __DIR__ . '/head.php'; ?>
  <div class="pills" role="group" aria-label="Období">
    <?php foreach ([7 => '7 dní', 30 => '30 dní', 90 => '90 dní'] as $d => $lab): ?>
      <a class="pill<?= $s['days'] === $d ? ' on' : '' ?>" href="<?= url('/admin/chatbot/statistiky?d=' . $d) ?>" style="display:inline-flex;align-items:center;text-decoration:none;color:inherit"><?= $lab ?></a>
    <?php endforeach; ?>
  </div>

  <div class="stat">
    <div><b><?= (int) $s['conv'] ?></b><span>rozhovorů · <?= e((string) $s['perConv']) ?> dotazu na rozhovor</span></div>
    <div><b><?= $pct((int) $s['handover'], (int) $s['conv']) ?></b><span>předáno kolegům (<?= (int) $s['handover'] ?>)</span></div>
    <div><b><?= ($s['msgGood'] + $s['msgBad']) ? $pct((int) $s['msgGood'], (int) ($s['msgGood'] + $s['msgBad'])) : '–' ?></b><span>odpovědí pomohlo (hodnoceno <?= (int) ($s['msgGood'] + $s['msgBad']) ?>)</span></div>
    <div><b><?= $pct((int) $s['closed'], (int) $s['userMsgs']) ?></b><span>dotazů mimo otevírací dobu</span></div>
    <div><b><?= $pct((int) $s['convWithClick'], (int) $s['conv']) ?></b><span>rozhovorů skončilo klikem na zboží</span></div>
    <div><b><?= (int) $s['carts'] ?></b><span>vloženo do košíku z chatu</span></div>
    <div><b><?= e(number_format((float) $s['costCzk'], 0, ',', ' ')) ?>&nbsp;Kč</b><span>náklady · <?= e(number_format((float) $s['costPerMsg'], 2, ',', ' ')) ?> Kč na dotaz</span></div>
  </div>

  <div class="card">
    <p class="ttl">Rozhovory po dnech</p>
    <?php $m = $max(array_column($s['perDay'], 'conv')); ?>
    <div class="cols" role="img" aria-label="Počet rozhovorů po dnech">
      <?php foreach ($s['perDay'] as $d => $v): $t = strtotime($d); ?>
        <div class="c"><i style="height:<?= round($v['conv'] / $m * 100, 1) ?>%"></i><span class="tip"><?= e(Bot::dayCz($t)) ?> <?= date('j. n.', $t) ?> · <?= (int) $v['conv'] ?> rozhovorů</span></div>
      <?php endforeach; ?>
    </div>
    <?php $keys = array_keys($s['perDay']); ?>
    <div class="axis"><span><?= date('j. n.', strtotime($keys[0])) ?></span><span>nejvíc <?= $m ?> za den</span><span><?= date('j. n.', strtotime(end($keys))) ?></span></div>
  </div>

  <div class="grid2">
    <div class="card">
      <p class="ttl">Na co se zákazníci ptají</p>
      <p class="sub">Podle slov v dotazech. Jeden dotaz může patřit do víc témat.</p>
      <?php $all = array_merge($s['topics'], ['Ostatní' => $s['other']]); $m = $max($all); ?>
      <div class="hb">
        <?php foreach ($all as $topic => $n): ?>
          <div class="r"><span><?= e($topic) ?></span><span class="bar"><i style="width:<?= round($n / $m * 100, 1) ?>%"></i></span><span class="v"><?= (int) $n ?> <small><?= $pct((int) $n, (int) $s['userMsgs']) ?></small></span></div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card">
      <p class="ttl">Kdy zákazníci píšou</p>
      <p class="sub">Dotazy podle hodiny. Šedě jsou dotazy mimo otevírací dobu prodejny.</p>
      <?php $m = $max($s['hours']); ?>
      <div class="cols" role="img" aria-label="Dotazy podle hodiny">
        <?php foreach ($s['hours'] as $h => $n): $open = $h >= 9 && $h < 17; ?>
          <div class="c<?= $open ? '' : ' closed' ?>"><i style="height:<?= round($n / $m * 100, 1) ?>%"></i><span class="tip"><?= $h ?>:00–<?= $h ?>:59 · <?= (int) $n ?> dotazů</span></div>
        <?php endforeach; ?>
      </div>
      <div class="axis"><span>0</span><span>6</span><span>12</span><span>18</span><span>23 h</span></div>
      <div class="lgd"><span><i></i>po–pá 9–17</span><span><i style="background:#9a9a96"></i>mimo tuto dobu</span></div>
    </div>
  </div>

  <div class="grid2">
    <div class="card">
      <p class="ttl">Hledali a nemáme skladem</p>
      <p class="sub">Hledání, která na e-shopu nenašla nic skladem ani u dodavatele. Námět na sortiment a naskladnění.</p>
      <?php if (!$s['missing']): ?><span class="hint">Zatím nic.</span><?php else: ?>
      <table class="t"><?php foreach ($s['missing'] as $q => $v): ?><tr><td><?= e($q) ?></td><td class="n"><?= (int) $v['n'] ?>×</td></tr><?php endforeach; ?></table>
      <?php endif; ?>
    </div>
    <div class="card">
      <p class="ttl">Co hledali nejčastěji</p>
      <p class="sub">Co pomocník hledal na e-shopu podle přání zákazníků.</p>
      <?php if (!$s['searches']): ?><span class="hint">Zatím nic.</span><?php else: ?>
      <table class="t"><?php foreach ($s['searches'] as $q => $v): ?><tr><td><?= e($q) ?><?= $v['empty'] ? ' <span class="hint">(' . (int) $v['empty'] . '× nic skladem)</span>' : '' ?></td><td class="n"><?= (int) $v['n'] ?>×</td></tr><?php endforeach; ?></table>
      <?php endif; ?>
    </div>
  </div>

  <div class="card">
    <p class="ttl">Odpovědi, které zákazníkům nepomohly</p>
    <p class="sub">Palec dolů u odpovědi. Podle nich doplňte znalosti v Nastavení, ať se chyba neopakuje.</p>
    <?php if (!$s['bad']): ?><span class="hint">Zatím nic.</span><?php else: ?>
    <table class="t"><?php foreach ($s['bad'] as $b): ?><tr><td><strong><?= e(mb_strimwidth((string) $b['q'], 0, 120, '…')) ?></strong><br>
      <span class="hint"><?= e(mb_strimwidth(trim((string) preg_replace('/\[\[[^\]]+\]\]/u', '', (string) $b['content'])), 0, 200, '…')) ?></span></td>
      <td class="n" style="width:90px"><a href="<?= url('/admin/chatbot/' . (int) $b['conversation_id']) ?>">Rozhovor</a></td></tr><?php endforeach; ?></table>
    <?php endif; ?>
  </div>

  <div class="card">
    <p class="ttl">Zboží, na které zákazníci z chatu klikli</p>
    <p class="sub">Ke kterému zboží chat zákazníky dovedl, v závorce kolikrát rovnou do košíku. Za <?= (int) $s['days'] ?> dní dále <?= (int) $s['orders'] ?>× ověřený stav objednávky, <?= (int) $s['pageReads'] ?>× čtení živého webu, <?= (int) $s['supplier'] ?>× dotaz na sklad dodavatele<?= $s['errors'] ? ', ' . (int) $s['errors'] . '× chyba spojení s AI' : '' ?>.</p>
    <?php if (!$s['clicks']): ?><span class="hint">Zatím nic.</span><?php else: ?>
    <table class="t"><?php foreach ($s['clicks'] as $u => $v): ?><tr><td><a href="<?= e($u) ?>" target="_blank" rel="noopener"><?= e($v['name']) ?></a></td><td class="n" style="width:90px"><?= (int) $v['n'] ?>×<?= !empty($v['cart']) ? ' <span class="hint">(' . (int) $v['cart'] . ')</span>' : '' ?></td></tr><?php endforeach; ?></table>
    <?php endif; ?>
  </div>
</div>
