<?php
/** @var array $users */
$MODS = array_filter(\App\Core\App::MODULES, fn($v, $k) => cfg('modules.' . $k) && empty($v['admin']), ARRAY_FILTER_USE_BOTH);
$me = \App\Core\Auth::user();
?>
<style>
.ulist{display:flex;flex-direction:column;gap:10px}
.urow{background:#fff;border-radius:var(--r-card)}
.urow>summary{list-style:none;cursor:pointer;display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,2fr) auto;gap:6px 16px;align-items:center;padding:14px 18px}
.urow>summary::-webkit-details-marker{display:none}
.urow .nm{display:flex;flex-direction:column;gap:2px;font-size:13px;color:var(--muted)}
.urow .nm strong{font-size:16px;color:var(--ink)}
.urow .acc{display:flex;flex-wrap:wrap;gap:6px}
.urow .ed{font-size:13px;font-weight:700;text-decoration:underline;white-space:nowrap}
.urow[open] .ed::after{content:" ▴"}.urow:not([open]) .ed::after{content:" ▾"}
.urow.off{opacity:.6}
.urow .body{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px;padding:0 18px 18px;border-top:1px solid var(--line2);padding-top:14px}
.urow .box{display:flex;flex-direction:column;gap:10px}
.urow .box h3{margin:0;font-size:13px;letter-spacing:1px;text-transform:uppercase;color:var(--muted)}
.urow .row{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
.urow .row .f{flex:1 1 180px;height:44px}
@media (max-width:700px){.urow>summary{grid-template-columns:minmax(0,1fr) auto}.urow .acc{grid-column:1/-1;order:3}.urow .body{grid-template-columns:minmax(0,1fr)}}
</style>
<div class="col wide">
  <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap">
    <?= claim('TÝM') ?>
    <a href="<?= url('/admin/uzivatele/ja') ?>" class="link" style="padding:0">Změnit své heslo</a>
  </div>

  <div class="ulist">
    <?php foreach ($users as $u): $has = \App\Core\Auth::grantedModules($u); $adm = $u['role'] === 'admin'; ?>
    <details class="urow<?= $u['active'] ? '' : ' off' ?>">
      <summary>
        <span class="nm"><strong><?= e($u['name']) ?><?= $u['active'] ? '' : ' (vypnutý)' ?></strong><?= e($u['email']) ?></span>
        <span class="acc">
          <?php if ($adm): ?><span class="tb todo">správce · vše</span>
          <?php else: foreach ($MODS as $k => $m): if (in_array($k, $has, true)): ?><span class="tb"><?= e($m['short'] ?? $m['label']) ?></span><?php endif; endforeach; ?>
            <?php if (!array_intersect(array_keys($MODS), $has)): ?><span class="tb bad">bez přístupu</span><?php endif; endif; ?>
          <span style="font-size:12px;color:var(--muted);align-self:center"><?= $u['last_login'] ? 'naposledy ' . e(date_cz($u['last_login'], true)) : ($u['invite_expires'] ? (strtotime($u['invite_expires']) > time() ? 'pozvánka odeslána, čeká na nastavení hesla' : 'pozvánka vypršela – pošlete znovu') : 'zatím nepřihlášen') ?></span>
        </span>
        <span class="ed">Upravit</span>
      </summary>
      <div class="body">
        <form class="box" method="post" action="<?= url('/admin/uzivatele') ?>" style="margin:0">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>"><input type="hidden" name="act" value="access">
          <h3>Přístup</h3>
          <div class="mods">
            <label><input type="checkbox" name="role" value="admin" <?= $adm ? 'checked' : '' ?>> <strong>správce (vidí vše)</strong></label>
            <?php foreach ($MODS as $k => $m): ?><label><input type="checkbox" name="mods[]" value="<?= e($k) ?>" <?= in_array($k, $has, true) ? 'checked' : '' ?>> <?= e($m['label']) ?></label><?php endforeach; ?>
          </div>
          <button class="btn" style="height:44px;align-self:flex-start">Uložit přístup</button>
        </form>
        <div class="box">
          <h3>Heslo a účet</h3>
          <?php if ($u['active']): ?>
          <form method="post" action="<?= url('/admin/uzivatele') ?>" style="margin:0">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <button class="btn" name="act" value="invite" style="height:44px"><?= $u['last_login'] ? 'Poslat odkaz na nové heslo' : 'Poslat pozvánku znovu' ?></button>
          </form>
          <?php endif; ?>
          <details><summary style="cursor:pointer;font-size:13px;color:var(--muted)">Nastavit heslo ručně</summary>
          <form class="row" method="post" action="<?= url('/admin/uzivatele') ?>" style="margin:0">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <input class="f" name="pass" type="password" placeholder="nové heslo (aspoň 10 znaků)" minlength="10" autocomplete="new-password" aria-label="Nové heslo pro <?= e($u['name']) ?>">
            <button class="pill" name="act" value="pass" style="min-height:44px">Nastavit heslo</button>
          </form></details>
          <?php if ((int) $u['id'] !== (int) $me['id']): ?>
          <form method="post" action="<?= url('/admin/uzivatele') ?>" style="margin:0">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
            <button class="pill" name="act" value="toggle" style="min-height:44px"><?= $u['active'] ? 'Vypnout účet' : 'Zapnout účet' ?></button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    </details>
    <?php endforeach; ?>
  </div>

  <form class="card" method="post" action="<?= url('/admin/uzivatele') ?>">
    <?= csrf_field() ?><input type="hidden" name="act" value="add">
    <strong style="font-size:16px">Přidat kolegu</strong>
    <div class="grid2">
      <div class="field"><label class="l" for="n">Jméno</label><input class="f" id="n" name="name" required></div>
      <div class="field"><label class="l" for="m">E-mail</label><input class="f" id="m" name="email" type="email" required></div>
      <div class="field"><label class="l" for="r">Role</label><select class="f" id="r" name="role"><option value="staff">kolega</option><option value="admin">správce (vidí vše)</option></select></div>
    </div>
    <div class="field"><span class="l">Přístup do částí</span>
      <div class="mods"><?php foreach ($MODS as $k => $m): ?><label><input type="checkbox" name="mods[]" value="<?= e($k) ?>" <?= $k === 'vratky' ? 'checked' : '' ?>> <?= e($m['label']) ?></label><?php endforeach; ?></div>
    </div>
    <p style="margin:0;font-size:14px;color:var(--muted)">Kolegovi přijde e-mail s pozvánkou a heslo si nastaví sám (odkaz platí <?= \App\Core\Auth::INVITE_DAYS ?> dní).</p>
    <button class="btn" style="align-self:flex-start">Přidat kolegu a poslat pozvánku</button>
  </form>
</div>
