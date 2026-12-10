<?php /** @var string $content @var string $title @var array $flash */
$u = \App\Core\Auth::user(); $active = $active ?? ''; ?>
<!doctype html>
<html lang="cs">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex">
<title><?= e($title ?? 'Administrace') ?> · Client 4K</title>
<link rel="stylesheet" href="<?= asset('app.css') ?>">
<link rel="icon" href="<?= asset('favicon-admin.ico') ?>" sizes="any">
<link rel="shortcut icon" href="<?= asset('favicon-admin.ico') ?>">
</head>
<body class="adm">
<header class="top adm" id="adm-top">
<div class="in">
  <div class="brand"><a class="logo" href="<?= url('/admin') ?>" aria-label="4K Admin – přehled"><img src="<?= asset('logo-white.png') ?>" alt="4 KLUCI OD KOL" width="187" height="28"></a><span class="adm-badge">ADMIN</span></div>
  <?php if ($u): $isAdmin = $u['role'] === 'admin'; ?>
  <button type="button" class="burger" aria-label="Účet" aria-expanded="false" aria-controls="adm-acc" onclick="var t=document.getElementById('adm-top');var o=t.classList.toggle('open');this.setAttribute('aria-expanded',o?'true':'false')"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
  <div class="adm-acc" id="adm-acc">
    <?php if (\App\Core\Auth::canUser($u, 'vratky')): ?><a href="<?= url('/admin/napoveda') ?>" class="<?= $active === 'napoveda' ? 'on' : '' ?>">Nápověda</a><?php endif; ?>
    <?php if ($isAdmin): ?><a href="<?= url('/admin/uzivatele') ?>" class="<?= $active === 'users' ? 'on' : '' ?>">Kolegové</a><a href="<?= url('/admin/emaily') ?>" class="<?= $active === 'emaily' ? 'on' : '' ?>">E-maily</a><?php endif; ?>
    <a href="<?= url('/admin/uzivatele/ja') ?>" class="me"><?= e($u['name']) ?></a>
    <form method="post" action="<?= url('/admin/odhlaseni') ?>" style="margin:0"><?= csrf_field() ?><button>Odhlásit</button></form>
  </div>
  <?php else: ?><span class="staff">4K Admin</span><?php endif; ?>
</div>
<?php if ($u): ?>
<nav class="adm-bar" aria-label="Moduly"><div class="adm-mods">
  <a href="<?= url('/admin') ?>" class="<?= $active === 'home' ? 'on' : '' ?>">Přehled</a>
  <?php foreach (\App\Core\Auth::modulesFor($u) as $m): $mm = \App\Core\App::MODULES[$m]; ?>
    <a href="<?= url($mm['path']) ?>" class="<?= $active === $m ? 'on' : '' ?>"><?= e($mm['label']) ?></a>
  <?php endforeach; ?>
</div></nav>
<?php endif; ?>
</header>
<?php if (trim((string) cfg('mail.redirect_to', '')) !== ''): ?><div style="background:#ffc524;color:#231F20;font-weight:700;font-size:13px;text-align:center;padding:8px max(16px, env(safe-area-inset-left, 0px))">Testovací režim: všechny e-maily (i zákazníkům) chodí jen na <?= e((string) cfg('mail.redirect_to')) ?></div><?php endif; ?>
<div class="wrap">
<?php if (!empty($flash)): ?><div class="toast-wrap" data-toast role="status" aria-live="polite"><?php foreach ($flash as [$t, $m]): ?><div class="toast <?= e($t) ?>"><span class="ic"><?= $t === 'err' ? '!' : '✓' ?></span><span class="tx"><?= e($m) ?></span><button type="button" class="x" aria-label="Zavřít" data-toast-close>×</button></div><?php endforeach; ?></div><?php endif; ?>
<?= $content ?>
</div>
<script src="<?= asset('app.js') ?>" defer></script>
</body>
</html>
