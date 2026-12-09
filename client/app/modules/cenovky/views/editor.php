<?php
/** @var array $sada @var array $schemata */
use App\Core\Session;
use App\Modules\Cenovky\Cenovky;

$J = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP;
$loga = array_map(fn($f) => basename($f, '.png'), glob(APP_ROOT . '/assets/cenovky/loga/*.png') ?: []);
$typ = (string) $sada['typ'];
$data = [
    'sada' => ['id' => (int) $sada['id'], 'typ' => $typ, 'polozky' => $sada['polozky']],
    'schemata' => $schemata, 'pravidla' => Cenovky::DLAZDICE, 'zdroje' => Cenovky::ZDROJE,
    'loga' => $loga, 'csrf' => Session::csrf(),
    'url' => url('/admin/cenovky/' . (int) $sada['id']), 'base_url' => url('/admin/cenovky'),
    'base' => rtrim(url('/assets/'), '/') . '/',
];
?>
<link rel="stylesheet" href="<?= asset('cenovky.css') ?>">
<style>
#cv-ed [hidden]{display:none!important}
#cv-ed .hd{display:flex;flex-wrap:wrap;gap:10px 14px;align-items:center}
#cv-ed .hd .back{color:var(--muted);font-size:14px;text-decoration:none}
#cv-ed #cv-nazev{flex:1 1 260px;min-height:48px;border:1px solid var(--line);border-radius:var(--r-ctl);padding:0 12px;font:inherit;font-size:18px;font-weight:700;background:#fff;color:var(--ink)}
#cv-ed .bar{display:flex;flex-wrap:wrap;gap:8px 14px;align-items:center;font-size:14px;color:var(--muted)}
#cv-ed .bar .btn{height:48px;display:inline-flex;align-items:center;text-decoration:none;color:var(--ink)}
#cv-ed #cv-q{flex:1 1 300px;min-height:50px;border:1px solid var(--line);border-radius:var(--r-ctl);padding:0 14px;font:inherit;font-size:16px;background:#fff}
#cv-ed .cv-flt{gap:4px 16px}
#cv-ed .cv-res{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:10px;max-height:640px;overflow:auto}
#cv-ed .cv-res:empty{display:none}
#cv-ed .cv-r{position:relative;display:flex;flex-direction:column;gap:4px;border:1px solid var(--line);border-radius:var(--r-card);padding:8px;background:#fff;cursor:pointer;text-align:left;font:inherit;color:var(--ink)}
#cv-ed .cv-r[aria-pressed=true]{border-color:var(--ink);box-shadow:inset 0 0 0 2px var(--ink);background:var(--yel-soft)}
#cv-ed .cv-r img{width:100%;aspect-ratio:4/3;object-fit:contain;background:#fff;border-radius:6px}
#cv-ed .cv-r .n{font-size:13px;font-weight:700;line-height:1.25}
#cv-ed .cv-r .k{font-size:11px;color:var(--muted)}
#cv-ed .cv-r .p{font-size:14px;font-weight:700}
#cv-ed .cv-r .p s{font-weight:400;color:var(--muted);font-size:12px;margin-left:4px}
#cv-ed .cv-r .d{font-size:11px;font-weight:700;color:var(--muted)}
#cv-ed .cv-r .d.ok{color:var(--green)}
#cv-ed .cv-r .ck{position:absolute;top:8px;right:8px;width:26px;height:26px;border-radius:50%;border:2px solid var(--line);background:#fff;display:grid;place-items:center;font-size:15px;font-weight:700}
#cv-ed .cv-r[aria-pressed=true] .ck{background:var(--ink);border-color:var(--ink);color:#fff}
#cv-ed .cv-r .in{position:absolute;top:8px;left:8px}
#cv-ed .add textarea{width:100%;min-height:92px;border:1px solid var(--line);border-radius:var(--r-ctl);padding:10px 12px;font:inherit;font-size:15px;resize:vertical}
#cv-ed .add .row{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
#cv-ed .add .btn{height:46px}
#cv-ed .add .hint{font-size:13px;color:var(--muted)}
#cv-ed #cv-nacitam{display:flex;flex-direction:column;gap:4px;font-size:14px}
#cv-ed .tb.bad{background:#fdecea;color:var(--red)}
#cv-ed .cv-empty{background:#fff;border:1px dashed var(--line);border-radius:var(--r-card);padding:26px;text-align:center;color:var(--muted);margin:0}
#cv-ed .cv-it{gap:12px}
#cv-ed .cv-ih{display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap}
#cv-ed .cv-ih a{color:var(--green);font-weight:700;font-size:14px}
#cv-ed .mut{color:var(--muted);font-size:13px}
#cv-ed .cv-w{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
#cv-ed .cv-w:empty{display:none}
#cv-ed .cv-vel{display:flex;flex-wrap:wrap;gap:4px;margin-top:6px}
#cv-ed .cv-vel span{font-size:12px;border:1px solid var(--line);border-radius:6px;padding:1px 6px;color:var(--muted)}
#cv-ed .cv-vel span.ok{border-color:var(--green);color:var(--green);font-weight:700}
#cv-ed .cv-ia{display:flex;gap:4px;align-items:flex-start;flex-wrap:wrap}
#cv-ed .cv-ia button,#cv-ed .cv-arr button{min-height:40px;min-width:40px;border:1px solid var(--line);background:#fff;border-radius:var(--r-ctl);padding:0 10px;font:inherit;font-size:14px;cursor:pointer}
#cv-ed .cv-ia button:disabled,#cv-ed .cv-arr button:disabled{opacity:.35;cursor:default}
#cv-ed .cv-ia button.del{color:var(--red)}
#cv-ed .cv-ib{display:grid;grid-template-columns:minmax(0,1.05fr) minmax(0,1fr);gap:18px;align-items:start}
#cv-ed .cv-prev{position:relative;overflow:hidden;background:#c9a77c;border-radius:6px}
#cv-ed .cv-prev-prilby,#cv-ed .cv-prev-tretry{max-width:420px;background:none}
#cv-ed .cv-sc{transform-origin:top left;width:max-content}
#cv-ed .cv-prev .cv-tag{background:#d8b98f;--cv-papir:#d8b98f}
#cv-ed .cv-prev .cv-prilby,#cv-ed .cv-prev .cv-tretry{outline-color:#8a6d4a}
#cv-ed .cv-form{display:flex;flex-direction:column;gap:10px}
#cv-ed .cv-row{display:flex;gap:8px;flex-wrap:wrap}
#cv-ed .cv-g{display:grid;gap:8px;align-items:end}
#cv-ed .cv-g.g1{grid-template-columns:minmax(0,1fr)}
#cv-ed .cv-g.g2{grid-template-columns:minmax(0,1fr) minmax(0,1.6fr)}
#cv-ed .cv-g.g3{grid-template-columns:minmax(0,1fr) minmax(0,1fr) minmax(0,.55fr)}
#cv-ed .cv-g.gq{grid-template-columns:minmax(0,1fr) auto}
#cv-ed .cv-g>label{display:flex;flex-direction:column;gap:3px;font-size:12px;color:var(--muted);min-width:0}
#cv-ed .cv-g>label>span{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#cv-ed .cv-g input:not([type=checkbox]),#cv-ed .cv-g select{min-height:42px;border:1px solid var(--line);border-radius:var(--r-ctl);padding:0 10px;font-size:15px;background:#fff;width:100%;min-width:0}
#cv-ed .cv-g input:disabled,#cv-ed .cv-g select:disabled{background:var(--soft);color:var(--muted)}
#cv-ed .cv-row>label{display:flex;flex-direction:column;gap:3px;font-size:12px;color:var(--muted);flex:1 1 120px;min-width:0}
#cv-ed .cv-row>label small{font-size:11px}
#cv-ed input,#cv-ed select{font:inherit;color:var(--ink)}
#cv-ed .cv-row input,#cv-ed .cv-row select{min-height:42px;border:1px solid var(--line);border-radius:var(--r-ctl);padding:0 10px;font-size:15px;background:#fff;width:100%}
#cv-ed label.ck{flex-direction:row!important;align-items:center;gap:8px;font-size:14px!important;color:var(--ink)!important;flex:0 0 auto!important;min-height:42px;cursor:pointer}
#cv-ed label.ck input{width:20px;height:20px;accent-color:var(--ink)}
#cv-ed .cv-dls{display:flex;flex-direction:column;gap:6px;border-top:1px solid var(--line2);padding-top:10px}
#cv-ed .cv-dlh{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
#cv-ed .cv-dlh b{font-size:14px;margin-right:auto}
#cv-ed .cv-dlh select{min-height:40px;border:1px solid var(--line);border-radius:var(--r-ctl);padding:0 8px;font-size:14px;background:#fff;max-width:240px}
#cv-ed button.lnk{border:0;background:none;color:var(--green);font:inherit;font-size:14px;font-weight:700;cursor:pointer;min-height:40px;padding:0 4px}
#cv-ed .cv-dl{display:grid;grid-template-columns:auto minmax(0,8.5em) minmax(0,1fr) auto;gap:6px;align-items:center;background:var(--soft);border-radius:8px;padding:4px 6px}
#cv-ed .cv-dl.drag{opacity:.45}
#cv-ed .cv-dl.over{outline:2px dashed var(--ink)}
#cv-ed .cv-grip{cursor:grab;color:var(--muted);font-weight:700;letter-spacing:-2px;padding:6px 4px;touch-action:none;user-select:none}
#cv-ed .cv-dl select,#cv-ed .cv-dl input{min-height:40px;border:1px solid var(--line);border-radius:6px;padding:0 8px;font-size:14px;background:#fff;width:100%;min-width:0}
#cv-ed .cv-arr{display:flex;gap:3px}
#cv-ed .cv-sf{display:flex;gap:8px;flex-wrap:wrap;align-items:center}
#cv-ed .cv-sf input:not([type]){flex:1 1 200px;min-height:42px;border:1px solid var(--line);border-radius:var(--r-ctl);padding:0 10px;font-size:15px}
#cv-ed .cv-sf .btn{height:42px}
#cv-ed .del-set{border:0;background:none;color:var(--red);font:inherit;font-size:14px;cursor:pointer;min-height:40px}
#cv-ed button:focus-visible,#cv-ed a:focus-visible,#cv-ed input:focus-visible,#cv-ed select:focus-visible,#cv-ed textarea:focus-visible{outline:3px solid var(--yel);outline-offset:2px}
@media(max-width:760px){#cv-ed .cv-ib{grid-template-columns:minmax(0,1fr)}#cv-ed .cv-dl{grid-template-columns:auto minmax(0,1fr) auto;grid-template-areas:'g s a' 'i i i'}#cv-ed .cv-dl .cv-grip{grid-area:g}#cv-ed .cv-dl select{grid-area:s}#cv-ed .cv-dl input{grid-area:i}#cv-ed .cv-dl .cv-arr{grid-area:a}#cv-ed .cv-dlh select{flex:1 1 160px;max-width:100%;min-width:0}}
</style>
<div class="col wide" id="cv-ed">
  <div class="hd">
    <a class="back" href="<?= url('/admin/cenovky') ?>">← Všechny sady</a>
    <span class="tb"><?= e(Cenovky::TYPY[$typ]['nazev'] ?? $typ) ?> · <?= e(Cenovky::TYPY[$typ]['popis'] ?? '') ?></span>
  </div>
  <div class="hd"><input id="cv-nazev" value="<?= e($sada['nazev']) ?>" aria-label="Název sady"></div>
  <div class="bar">
    <a class="btn" href="<?= url('/admin/cenovky/' . (int) $sada['id'] . '/tisk') ?>" target="_blank" rel="noopener">Tisk ↗</a>
    <span id="cv-pocet"></span>
    <span id="cv-stav" aria-live="polite">Uloženo</span>
  </div>

  <div class="card add">
    <label for="cv-q"><b>Přidat zboží z e-shopu</b></label>
    <div class="row">
      <input id="cv-q" type="search" autocomplete="off" placeholder="<?= e(['kola' => 'Hledejte kola jako na e-shopu (např. topstone, woom)', 'prilby' => 'Hledejte přilby jako na e-shopu (např. poc, giro)', 'tretry' => 'Hledejte tretry jako na e-shopu (např. fizik, lake)'][$typ] ?? '') ?> nebo vložte odkaz na kategorii či produkt">
    </div>
    <div class="row cv-flt">
      <label class="ck"><input type="checkbox" id="cv-f-sklad"> Jen skladem na prodejně</label>
      <label class="ck"><input type="checkbox" id="cv-f-sleva"> Jen ve slevě</label>
      <span class="hint" id="cv-hinfo" aria-live="polite"></span>
    </div>
    <div id="cv-res" class="cv-res"></div>
    <div class="row cv-resbar" hidden>
      <button type="button" class="btn ghost" id="cv-vse">Vybrat vše</button>
      <button type="button" class="btn" id="cv-pridat">Přidat vybrané</button>
    </div>
    <div id="cv-nacitam" aria-live="polite"></div>
  </div>

  <div id="cv-list" style="display:flex;flex-direction:column;gap:14px"></div>

  <form method="post" action="<?= url('/admin/cenovky/' . (int) $sada['id'] . '/smazat') ?>" onsubmit="return confirm('Opravdu smazat celou sadu?')">
    <?= csrf_field() ?><button class="del-set">Smazat celou sadu</button>
  </form>
</div>
<script type="application/json" id="cv-data"><?= json_encode($data, $J) ?></script>
<script src="<?= asset('vendor/qrcode.js') ?>"></script>
<script src="<?= asset('cenovky.js') ?>"></script>
