<?php
/** Tiskové stránky Ke stažení. @var string $co @var string $title @var ?array $op */
$dnes = date('Y-m-d');
$fld = fn(string $name, string $label, string $cls = '', string $val = '') =>
    '<label class="fl ' . $cls . '"><span>' . e($label) . '</span><input name="' . e($name) . '" value="' . e($val) . '" autocomplete="off"></label>';
?>
<!doctype html>
<html lang="cs">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title><?= e($title) ?> · 4 KLUCI OD KOL</title>
<style>
@font-face{font-family:"FK Screamer";src:url("<?= asset('fonts/FKScreamer-Upright.ttf') ?>") format("truetype")}
@font-face{font-family:"Good Sans";font-weight:400;src:url("<?= asset('fonts/GoodSans-Regular.ttf') ?>") format("truetype")}
@font-face{font-family:"Good Sans";font-weight:700;src:url("<?= asset('fonts/GoodSans-Medium.ttf') ?>") format("truetype")}
@page{size:A4;margin:11mm 13mm 11mm}
*{box-sizing:border-box}
html{background:#e9e9e6}
body{margin:0;font-family:"Good Sans",Arial,sans-serif;color:#231F20;font-size:10.5pt;line-height:1.45}
.bar{position:sticky;top:0;z-index:5;display:flex;gap:10px;align-items:center;justify-content:center;flex-wrap:wrap;padding:10px;background:#231F20;color:#fff;font-size:14px}
.bar button{font:inherit;font-weight:700;background:#ffc524;color:#231F20;border:0;border-radius:8px;padding:10px 18px;cursor:pointer}
.bar a{color:#fff}
.bar span{color:#bdbdb8}
.page{width:210mm;min-height:297mm;margin:16px auto;background:#fff;padding:14mm;box-shadow:0 2px 10px rgba(0,0,0,.12)}
.hd{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;border-bottom:3px solid #231F20;padding-bottom:8px;margin-bottom:10px}
.hd img{height:26px;display:block}
.hd .fi{font-size:8.5pt;color:#555;text-align:right;line-height:1.4}
h1{font-family:"FK Screamer",Impact,sans-serif;font-weight:400;font-size:26pt;line-height:1;margin:6px 0 4px;letter-spacing:.01em}
h2{font-size:10.5pt;margin:10px 0 4px;text-transform:uppercase;letter-spacing:.04em}
.lead{color:#555;margin:0 0 10px}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:3px 16px}
.g3{grid-template-columns:2fr 1fr 1fr}
.g4{grid-template-columns:1fr 1fr 1fr 1fr}
.fl{display:flex;flex-direction:column;gap:1px;min-width:0}
.fl.w{grid-column:1/-1}
.fl span{font-size:8pt;color:#666}
.fl input,textarea{font:inherit;color:#231F20;border:0;border-bottom:1px solid #9a9a96;padding:2px 2px;min-height:19px;background:transparent;width:100%}
textarea{border:1px solid #9a9a96;border-radius:4px;min-height:20mm;resize:vertical;padding:6px}
.fl input:focus,textarea:focus{outline:2px solid #ffc524;outline-offset:1px}
.ch{display:flex;flex-wrap:wrap;gap:6px 18px;margin:4px 0}
.ch label{display:flex;align-items:center;gap:6px}
.ch input{width:14px;height:14px;margin:0;accent-color:#231F20}
.box{border:1px solid #231F20;border-radius:6px;padding:6px 10px;margin:8px 0;font-size:9pt;line-height:1.45}
.sig{display:grid;grid-template-columns:1fr 1fr;gap:20mm;margin-top:11mm}
.sig div{border-top:1px solid #231F20;padding-top:3px;font-size:8.5pt;color:#555}
.cut{border-top:1px dashed #9a9a96;margin:12px 0 0;padding-top:4px}
.small{font-size:8.5pt;color:#555}
.cen{display:grid;grid-template-columns:1fr 1fr;column-gap:9mm;align-items:start;font-size:8.2pt;line-height:1.25}
.cen section{break-inside:avoid;margin:0 0 3mm}
.cen h3{font-family:"FK Screamer",Impact,sans-serif;font-weight:400;font-size:14pt;line-height:1;margin:0 0 1mm;letter-spacing:.01em}
.cen .ci{display:flex;justify-content:space-between;gap:3mm;padding:.6mm 0;border-bottom:1px solid #e3e3df}
.cen .ci b{white-space:nowrap}
/* obchodní podmínky z e-shopu */
.k4-op{padding-right:0!important;max-width:none!important;font-size:9.5pt!important}
.k4-op>.k4-obsah{position:static!important;width:auto!important}
.k4-op .k4-obsah-in{position:static!important;max-height:none!important}
.k4-op h2{font-size:12pt!important;text-transform:none;letter-spacing:0;break-after:avoid}
.k4-op .k4-akce,.k4-op .k4-formular,.k4-op table{break-inside:avoid}
@media print{
  body{font-size:10pt}
  html{background:#fff}
  .bar{display:none}
  .page{width:auto;min-height:0;margin:0;padding:0;box-shadow:none}
  .fl input,textarea{border-color:#777}
  textarea{resize:none}
  .k4-op .k4-obsah{display:none}
  a{color:inherit;text-decoration:none}
}
</style>
</head>
<body>
<div class="bar"><button type="button" onclick="window.print()">Vytisknout / uložit do PDF</button>
<?php if ($co === 'op'): ?><span>Obsah se načítá z www.4kluciodkol.cz/obchodni-podminky (nejvýš hodinu starý) · <a href="?znovu=1">načíst znovu</a></span>
<?php else: ?><span>Pole jde vyplnit přímo tady, nebo vytiskněte prázdný formulář.</span><?php endif; ?></div>
<div class="page">
  <div class="hd"><img src="<?= asset('logo-black.png') ?>" alt="4 KLUCI OD KOL"><div class="fi">4 KLUCI OD KOL s.r.o. · U Vlečky 726/5c, 617 00 Brno · IČO 08576726<br>604 998 800 · info@4kluciodkol.cz · www.4kluciodkol.cz</div></div>

<?php if ($co === 'op'): ?>
  <?php if (!$op): ?><p>Obchodní podmínky se nepodařilo načíst z e-shopu. Zkuste to za chvíli znovu.</p>
  <?php else: ?>
    <h1>OBCHODNÍ PODMÍNKY</h1>
    <p class="small">Vytištěno <?= date('j. n. Y') ?> z www.4kluciodkol.cz/obchodni-podminky (stav k <?= date('j. n. Y H:i', (int) $op[1]) ?>).</p>
    <?= $op[0] ?>
  <?php endif; ?>

<?php elseif ($co === 'servis'): ?>
  <h1>CENÍK SERVISU</h1>
  <p class="lead">Postaráme se o každé kolo, i když jste ho koupili jinde. Ceny jsou za práci včetně DPH. Náhradní díly a materiál účtujeme zvlášť podle ceníku prodejny.</p>
  <?php if (!$cenik): ?><p>Ceník se nepodařilo načíst z e-shopu. Zkuste to za chvíli znovu.</p>
  <?php else: ?>
  <?php $w = fn($g) => 2 + array_sum(array_map(fn($x) => mb_strlen($x['n']) > 40 ? 2 : 1, $g['i']));
    $tot = array_sum(array_map($w, $cenik[0])); $sl = [[], []]; $acc = 0; $c = 0;
    foreach ($cenik[0] as $g) { if ($c === 0 && $sl[0] && $acc + $w($g) / 2 > $tot / 2) $c = 1; $sl[$c][] = $g; if ($c === 0) $acc += $w($g); } ?>
  <div class="cen">
    <?php foreach ($sl as $col): ?><div>
    <?php foreach ($col as $g): ?>
    <section><h3><?= e(mb_strtoupper($g['n'])) ?></h3>
      <?php foreach ($g['i'] as $x): ?><div class="ci"><span><?= e($x['n']) ?></span><b><?= number_format($x['c'], 0, ',', "\u{00A0}") ?>&nbsp;Kč<?= $x['j'] !== '' ? '&nbsp;/&nbsp;' . e($x['j']) : '' ?></b></div><?php endforeach; ?>
    </section>
    <?php endforeach; ?>
    <?php if ($col === $sl[0]): ?>
    <div class="box" style="margin-top:4mm"><b style="font-size:10pt">Objednejte si servis: 604 998 800</b><br>U Vlečky 726/5c, Brno-Komárov<br>Po–Pá 9.00–17.00 · So 9.00–13.00</div>
    <p class="small" style="margin:0">Platné k <?= date('j. n. Y') ?> (ceník z Pohody, stav k <?= date('j. n. Y H:i', (int) $cenik[1]) ?>).</p>
    <?php endif; ?>
    </div><?php endforeach; ?>
  </div>
  <?php endif; ?>

<?php elseif ($co === 'odstoupeni'): ?>
  <h1>ODSTOUPENÍ OD SMLOUVY</h1>
  <p class="lead">Vzorový formulář (příloha obchodních podmínek, čl. 7). Vyplňte a pošlete jej jen tehdy, když chcete odstoupit od smlouvy. Jednodušší je online formulář na client.4kluciodkol.cz/vratky.</p>
  <div class="box"><b>Oznámení o odstoupení od smlouvy</b><br>Adresát: 4 KLUCI OD KOL s.r.o., U Vlečky 726/5c, 617 00 Brno, IČO 08576726, e-mail info@4kluciodkol.cz</div>
  <p>Oznamuji/oznamujeme (*), že tímto odstupuji/odstupujeme (*) od smlouvy o nákupu tohoto zboží:</p>
  <div class="grid">
    <?= $fld('zbozi', 'Zboží (název, kód, počet)', 'w') ?>
    <?= $fld('zbozi2', 'Zboží – další položky', 'w') ?>
    <?= $fld('obj', 'Číslo objednávky') ?>
    <?= $fld('datum', 'Datum objednání (*) / datum obdržení (*)') ?>
    <?= $fld('jmeno', 'Jméno a příjmení spotřebitele') ?>
    <?= $fld('email', 'E-mail / telefon') ?>
    <?= $fld('adresa', 'Adresa spotřebitele', 'w') ?>
    <?= $fld('ucet', 'Číslo bankovního účtu pro vrácení peněz (jen při platbě převodem nebo dobírkou)', 'w') ?>
    <?= $fld('dne', 'Datum') ?>
  </div>
  <div class="sig"><div>Podpis spotřebitele (jen pokud je formulář zasílán v listinné podobě)</div><div></div></div>
  <p class="small" style="margin-top:8mm">(*) Nehodící se škrtněte nebo údaje doplňte.</p>
  <div class="box">Lhůta pro odstoupení je 14 dnů od převzetí zboží (u nákupu v e-shopu, spotřebitel). Zboží nám pošlete nebo přineste nejpozději do 14 dnů od odstoupení, ne na dobírku. Peníze vrátíme do 14 dnů od odstoupení, ne však dřív, než nám zboží dorazí nebo nám prokážete, že jste ho odeslali. Podrobnosti v obchodních podmínkách, čl. 7.</div>

<?php else: ?>
  <h1>REKLAMAČNÍ PROTOKOL</h1>
  <p class="lead">Potvrzení o uplatnění reklamace (§ 2173 občanského zákoníku, obchodní podmínky čl. 8).</p>
  <div class="grid">
    <?= $fld('cislo', 'Číslo reklamace') ?>
    <?= $fld('uplatneno', 'Datum uplatnění reklamace', '', date('j. n. Y')) ?>
  </div>
  <h2>Zákazník</h2>
  <div class="grid">
    <?= $fld('jmeno', 'Jméno a příjmení / firma') ?>
    <?= $fld('tel', 'Telefon') ?>
    <?= $fld('email', 'E-mail') ?>
    <?= $fld('adresa', 'Adresa') ?>
  </div>
  <h2>Zboží</h2>
  <div class="grid g3">
    <?= $fld('zbozi', 'Název zboží') ?>
    <?= $fld('kod', 'Kód / velikost / barva') ?>
    <?= $fld('sn', 'Výrobní číslo') ?>
  </div>
  <div class="grid g3" style="margin-top:6px">
    <?= $fld('doklad', 'Doklad o koupi (číslo)') ?>
    <?= $fld('koupeno', 'Datum nákupu') ?>
    <?= $fld('kde', 'Nákup: prodejna / e-shop') ?>
  </div>
  <div class="grid" style="margin-top:6px">
    <?= $fld('prisl', 'Předané příslušenství') ?>
    <?= $fld('stav', 'Stav zboží při převzetí (znečištění, poškození)') ?>
  </div>
  <h2>Popis vady</h2>
  <textarea name="vada" aria-label="Popis vady"></textarea>
  <h2>Požadovaný způsob vyřízení</h2>
  <div class="ch">
    <label><input type="checkbox"> oprava</label>
    <label><input type="checkbox"> výměna za nové zboží</label>
    <label><input type="checkbox"> přiměřená sleva</label>
    <label><input type="checkbox"> odstoupení od smlouvy</label>
  </div>
  <p class="small" style="margin:2px 0 0">Slevu nebo odstoupení lze požadovat, když opravu ani výměnu neprovedeme nebo odmítneme, když se vada projeví opakovaně, je podstatná, nebo ji neodstraníme v přiměřené době (čl. 8).</p>
  <div class="ch" style="margin-top:8px">
    <span class="small">Po vyřízení:</span>
    <label><input type="checkbox"> vyzvednu na prodejně</label>
    <label><input type="checkbox"> poslat na adresu</label>
  </div>
  <div class="box">Reklamaci vyřídíme včetně odstranění vady bez zbytečného odkladu, <b>nejpozději do 30 dnů od uplatnění</b> (tj. do <input style="border:0;border-bottom:1px solid #9a9a96;width:28mm;font:inherit" value="<?= date('j. n. Y', strtotime($dnes . ' +30 days')) ?>" aria-label="Vyřídit do">), pokud se nedohodneme na delší lhůtě. O vyřízení vás budeme informovat a vydáme potvrzení. U oprávněné reklamace uhradíme účelně vynaložené náklady (např. poštovné).</div>
  <div class="sig"><div>Převzal za 4 KLUCI OD KOL (jméno, podpis)</div><div>Podpis zákazníka</div></div>
  <div class="cut">
    <h2 style="margin-top:6px">Vyřízení reklamace</h2>
    <div class="ch">
      <label><input type="checkbox"> uznána – oprava</label>
      <label><input type="checkbox"> uznána – výměna</label>
      <label><input type="checkbox"> uznána – sleva</label>
      <label><input type="checkbox"> uznána – vrácení peněz</label>
      <label><input type="checkbox"> zamítnuta</label>
    </div>
    <div class="grid" style="margin-top:4px">
      <?= $fld('popis', 'Popis opravy a doba jejího trvání / odůvodnění zamítnutí', 'w') ?>
    </div>
    <div class="grid g4" style="margin-top:3px">
      <?= $fld('vyrizeno', 'Datum vyřízení') ?>
      <?= $fld('za', 'Za 4 KLUCI OD KOL (podpis)') ?>
      <?= $fld('prevzal', 'Zboží převzal zákazník dne') ?>
      <?= $fld('podpis', 'Podpis zákazníka') ?>
    </div>
  </div>
<?php endif; ?>
</div>
</body>
</html>
