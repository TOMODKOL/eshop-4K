<?php /** Nastavení chatbota. @var array $s @var string $knowledge @var ?array $kinfo @var bool $ready */
$tab = 'set'; ?>
<div class="col wide" id="cb">
  <?php require __DIR__ . '/head.php'; ?>
  <form method="post" action="<?= url('/admin/chatbot/nastaveni') ?>" class="col wide" style="gap:14px">
    <?= csrf_field() ?>
    <div class="card">
      <label style="display:flex;gap:10px;align-items:center;font-weight:700"><input type="checkbox" name="enabled" value="1" <?= $s['enabled'] === '1' ? 'checked' : '' ?> style="width:20px;height:20px"> Chatbot je na e-shopu zapnutý</label>
      <span class="hint">Po vypnutí bublina z e-shopu zmizí (do 5 minut).</span>
    </div>
    <div class="card">
      <div class="field"><label class="l" for="title">Nadpis v okně</label><input class="f" id="title" name="title" value="<?= e($s['title']) ?>" maxlength="60"><span class="hint">Zobrazí se jako „4 KLUCI → <?= e(mb_strtoupper($s['title'])) ?>“.</span></div>
      <div class="field"><label class="l" for="greeting">Pozdrav</label><textarea class="f" id="greeting" name="greeting" rows="3" maxlength="600"><?= e($s['greeting']) ?></textarea></div>
      <div class="field"><label class="l" for="quick">Rychlé dotazy</label><textarea class="f" id="quick" name="quick" rows="5" maxlength="600"><?= e($s['quick']) ?></textarea><span class="hint">Jeden na řádek. Zákazník je uvidí jako tlačítka pod pozdravem.</span></div>
    </div>
    <div class="card">
      <div class="field">
        <label class="l" for="knowledge">Znalosti</label>
        <span class="hint">Z tohoto textu chatbot odpovídá: pravidla, doprava, servis, služby prodejny. Pište obyčejně, jako byste to vysvětlovali novému kolegovi. Co tu není, chatbot neví a předá kolegům.
          Ceny a dostupnost zboží sem nepište, ty si bere živě z e-shopu.<?php if ($kinfo): ?> Naposledy upravil(a) <?= e($kinfo['updated_by']) ?> <?= e(date_cz((string) $kinfo['updated_at'], true)) ?>.<?php endif; ?></span>
        <textarea class="f kn" id="knowledge" name="knowledge"><?= e($knowledge) ?></textarea>
      </div>
    </div>
    <button class="btn dark" style="align-self:flex-start">Uložit</button>
  </form>
</div>
