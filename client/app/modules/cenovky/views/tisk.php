<?php
/** @var array $sada */
$J = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
$typ = (string) $sada['typ'];
$loga = array_map(fn($f) => basename($f, '.png'), glob(APP_ROOT . '/assets/cenovky/loga/*.png') ?: []);
$size = $typ === 'kola' ? '297mm 210mm' : '210mm 297mm';
$papir = $typ === 'kola' ? 'A4 na šířku, kraftový papír' : 'A4 na výšku, kraftový papír';
?><!doctype html>
<html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($sada['nazev']) ?> – tisk cenovek</title>
<link rel="icon" href="<?= asset('favicon-admin.ico') ?>">
<link rel="stylesheet" href="<?= asset('cenovky.css') ?>">
<style>
@page{size:<?= $size ?>;margin:0}
html,body{margin:0;background:#e9e9e6;font-family:CvG,Arial,sans-serif;color:#231F20;-webkit-font-smoothing:antialiased}
.bar{position:sticky;top:0;z-index:5;background:#231F20;color:#fff;display:flex;flex-wrap:wrap;gap:10px 18px;align-items:center;padding:12px 18px;font-size:14px}
.bar b{font-size:16px}
.bar button{height:44px;border:0;border-radius:6px;background:#ffc524;color:#231F20;font:inherit;font-weight:700;font-size:16px;padding:0 20px;cursor:pointer}
.bar a{color:#fff}
.bar .tip{opacity:.85}
#archy{display:flex;flex-direction:column;align-items:center;gap:16px;padding:20px}
#archy .cv-page{box-shadow:0 2px 10px #0003;background:#d8b98f;--cv-papir:#d8b98f}
#archy .cv-tag{background:transparent}
@media print{html,body{background:#fff}.bar{display:none}#archy{display:block;padding:0}#archy .cv-page{box-shadow:none;background:#fff;--cv-papir:#fff}}
</style></head>
<body>
<div class="bar">
  <b><?= e($sada['nazev']) ?></b>
  <span id="info"></span>
  <button type="button" onclick="window.print()">Tisknout</button>
  <span class="tip">Při tisku: <?= e($papir) ?>, měřítko <b>100 %</b> (ne „Přizpůsobit“), okraje <b>žádné</b>.</span>
  <a href="<?= url('/admin/cenovky/' . (int) $sada['id']) ?>">← zpět k úpravám</a>
</div>
<div id="archy"></div>
<script src="<?= asset('vendor/qrcode.js') ?>"></script>
<script src="<?= asset('cenovky.js') ?>"></script>
<script>
(function () {
  var items = <?= json_encode($sada['polozky'], $J) ?>, typ = <?= json_encode($typ) ?>, loga = <?= json_encode($loga) ?>;
  var base = <?= json_encode(rtrim(url('/assets/'), '/') . '/') ?>;
  function go() {
    var r = Cenovky.sheets(items, typ, loga, base), el = document.getElementById('archy');
    el.innerHTML = r.html || '<p>Sada je prázdná.</p>';
    Cenovky.fit(el);
    document.getElementById('info').textContent = r.pocet + ' cenovek · ' + r.archu + (r.archu === 1 ? ' arch' : ' archy');
  }
  go();
  if (document.fonts) Promise.all(['10px CvS', '10px CvSS', '10px CvG', '500 10px CvG'].map(function (f) { return document.fonts.load(f); })).then(go);
})();
</script>
</body></html>
