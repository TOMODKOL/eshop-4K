<?php /** @var string $s */ ?>
<!doctype html>
<html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Připravuji soubor · 4K Admin</title>
<link rel="stylesheet" href="<?= asset('app.css') ?>">
<style>body{display:grid;place-items:center;min-height:100vh;margin:0;background:#f2f2f2;font-family:"Good Sans Admin","Good Sans",sans-serif}
.b{background:#fff;border-radius:12px;padding:28px 30px;max-width:440px;text-align:center;display:flex;flex-direction:column;gap:12px}
.sp{width:34px;height:34px;border:4px solid #ececea;border-top-color:#ffc524;border-radius:50%;margin:0 auto;animation:r 1s linear infinite}
@keyframes r{to{transform:rotate(360deg)}}
.m{color:#777;font-size:14px;line-height:1.5}</style></head>
<body><div class="b" role="status" aria-live="polite">
<div class="sp" aria-hidden="true"></div>
<strong style="font-size:18px">Připravuji soubor…</strong>
<span class="m" id="m">Tento návod je zatím jen v OneDrivu. Pomocník na KANCL ho teď nahraje na web, obvykle do minuty. Stránka se pak sama otevře.</span>
<span class="m" style="word-break:break-all"><?= e(basename($s)) ?></span>
</div>
<script>
(function(){var n=0,url=<?= json_encode(url('/admin/ke-stazeni/soubor/stav') . '?s=' . rawurlencode($s)) ?>;
function t(){n++;fetch(url,{credentials:'same-origin',cache:'no-store'}).then(function(r){return r.json()}).then(function(d){if(d&&d.url){location.replace(d.url);return}
if(n===60)document.getElementById('m').textContent='Trvá to déle než obvykle – nejspíš je vypnutý počítač KANCL. Zkuste to později, požadavek zůstává ve frontě.';setTimeout(t,n<60?3000:15000)}).catch(function(){setTimeout(t,10000)})}
setTimeout(t,2000)})();
</script></body></html>
