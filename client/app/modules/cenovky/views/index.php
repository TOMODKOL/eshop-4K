<?php
/** @var array $sady @var array $schemata */
use App\Modules\Cenovky\Cenovky;
?>
<style>
#cvi .new{display:flex;flex-wrap:wrap;gap:10px;align-items:flex-end}
#cvi .new label{display:flex;flex-direction:column;gap:4px;font-size:13px;color:var(--muted);flex:1 1 200px}
#cvi .new input,#cvi .new select{min-height:46px;border:1px solid var(--line);border-radius:var(--r-ctl);padding:0 12px;font:inherit;font-size:16px;color:var(--ink);background:#fff}
#cvi .new .btn{height:46px}
#cvi .typy{display:flex;gap:8px;flex-wrap:wrap}
#cvi .typy label{flex:0 0 auto;flex-direction:row;align-items:center;gap:8px;border:1px solid var(--line);border-radius:var(--r-ctl);padding:10px 14px;cursor:pointer;color:var(--ink);font-size:15px;background:#fff}
#cvi .typy label:has(input:checked){border-color:var(--ink);box-shadow:inset 0 0 0 1px var(--ink)}
#cvi .typy small{color:var(--muted);font-size:12px}
#cvi .typy input{accent-color:var(--ink);min-height:0}
#cvi table{width:100%;border-collapse:collapse;font-size:14px}
#cvi th,#cvi td{padding:10px 12px;text-align:left;border-top:1px solid var(--line2);vertical-align:middle}
#cvi thead th{font-size:11px;letter-spacing:1px;text-transform:uppercase;color:var(--muted);background:var(--soft)}
#cvi td a.nm{font-weight:700;color:var(--ink)}
#cvi .mut{color:var(--muted);font-size:13px}
#cvi .sch{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:6px 14px;padding:12px 0;border-top:1px solid var(--line2);align-items:center}
#cvi .sch .dl{display:flex;flex-wrap:wrap;gap:4px;margin-top:4px}
#cvi .sch .dl span{background:var(--chip);border-radius:6px;padding:2px 8px;font-size:13px}
#cvi .sch form{display:inline-flex;gap:6px;align-items:center}
#cvi .sch select{min-height:40px;border:1px solid var(--line);border-radius:var(--r-ctl);padding:0 8px;font:inherit;font-size:14px;background:#fff}
#cvi .sch button{min-height:40px;border:1px solid var(--line);background:#fff;border-radius:var(--r-ctl);padding:0 12px;font:inherit;font-size:14px;cursor:pointer}
#cvi .sch button.del{color:var(--red)}
@media(max-width:640px){#cvi .sch{grid-template-columns:minmax(0,1fr)}#cvi td.hide{display:none}}
</style>
<div class="col wide" id="cvi">
  <?= claim('TISKNOU') ?>

  <form class="card" method="post" action="<?= url('/admin/cenovky/nova') ?>">
    <?= csrf_field() ?>
    <h2 style="margin:0;font-size:18px">Nová sada cenovek</h2>
    <div class="typy" role="radiogroup" aria-label="Druh cenovek">
      <?php $first = true; foreach (Cenovky::TYPY as $k => $t): ?>
      <label><input type="radio" name="typ" value="<?= e($k) ?>"<?= $first ? ' checked' : '' ?>> <span><b><?= e($t['nazev']) ?></b><br><small><?= e($t['popis']) ?></small></span></label>
      <?php $first = false; endforeach; ?>
    </div>
    <div class="new">
      <label>Název sady <input name="nazev" placeholder="např. Gravely do výlohy, POC přilby…"></label>
      <button class="btn">Založit a přidat zboží</button>
    </div>
  </form>

  <div class="card" style="padding:0;overflow:hidden">
    <?php if (!$sady): ?>
      <p style="padding:18px;margin:0;color:var(--muted)">Zatím tu není žádná sada. Založte první nahoře.</p>
    <?php else: ?>
    <table>
      <thead><tr><th>Sada</th><th>Druh</th><th>Cenovek</th><th class="hide">Naposledy upravil</th></tr></thead>
      <tbody>
      <?php foreach ($sady as $s): $p = json_decode((string) $s['polozky'], true) ?: []; $n = array_sum(array_map(fn($x) => max(1, (int) ($x['ks'] ?? 1)), $p)); ?>
        <tr>
          <td><a class="nm" href="<?= url('/admin/cenovky/' . $s['id']) ?>"><?= e($s['nazev']) ?></a></td>
          <td><?= e(Cenovky::TYPY[$s['typ']]['nazev'] ?? $s['typ']) ?></td>
          <td><?= $n ?></td>
          <td class="hide mut"><?= e($s['upravil']) ?>, <?= e(date_cz($s['upraveno'], true)) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>

  <div class="card" id="schemata">
    <h2 style="margin:0;font-size:18px">Schémata dlaždic na cenovkách kol</h2>
    <p class="mut" style="margin:0">Schéma je uložené pořadí 4 údajů. Ukládá se v editoru sady tlačítkem „Uložit jako schéma“. Schéma nastavené jako výchozí pro kategorii dostane každé nově načtené kolo z té kategorie.</p>
    <?php if (!$schemata): ?>
      <p class="mut" style="margin:0">Zatím žádné schéma – všechna kola mají dlaždice podle původních pravidel.</p>
    <?php endif; ?>
    <?php foreach ($schemata as $s): ?>
    <div class="sch">
      <div>
        <b><?= e($s['nazev']) ?></b>
        <span class="mut"> · <?= e($s['upravil']) ?>, <?= e(date_cz($s['upraveno'], true)) ?></span>
        <div class="dl"><?php foreach ($s['dlazdice'] as $d): ?><span><?= e($d) ?></span><?php endforeach; ?></div>
      </div>
      <div style="display:flex;gap:6px;flex-wrap:wrap">
        <form method="post" action="<?= url('/admin/cenovky/schema/vychozi') ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
          <select name="kategorie" aria-label="Výchozí pro kategorii" onchange="this.form.submit()">
            <option value="">Není výchozí</option>
            <?php foreach (array_keys(Cenovky::DLAZDICE) as $k): ?><option<?= $k === $s['kategorie'] ? ' selected' : '' ?>><?= e($k) ?></option><?php endforeach; ?>
          </select>
        </form>
        <form method="post" action="<?= url('/admin/cenovky/schema/smazat') ?>" onsubmit="return confirm('Smazat schéma „<?= e($s['nazev']) ?>“?')">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><button class="del">Smazat</button>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
    <details>
      <summary class="mut" style="cursor:pointer">Původní pravidla (platí, když kategorie nemá výchozí schéma)</summary>
      <?php foreach (Cenovky::DLAZDICE as $k => $d): ?>
        <div class="sch" style="grid-template-columns:12em 1fr"><b><?= e($k) ?></b><div class="dl"><?php foreach ($d as $x): ?><span><?= e($x) ?></span><?php endforeach; ?></div></div>
      <?php endforeach; ?>
    </details>
  </div>
</div>
