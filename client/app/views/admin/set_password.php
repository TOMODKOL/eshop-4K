<?php /** @var ?array $u @var string $token */ ?>
<div class="col">
  <?= claim('ADMIN') ?>
  <?php if (!$u): ?>
  <div class="card">
    <strong style="font-size:18px">Odkaz už neplatí</strong>
    <p style="margin:0;color:var(--text);line-height:1.5">Odkaz pro nastavení hesla platí <?= \App\Core\Auth::INVITE_DAYS ?> dní a dá se použít jen jednou. Nový si pošlete přes „Zapomenuté heslo“, nebo požádejte Tomáše o novou pozvánku.</p>
    <a class="btn" href="<?= url('/admin/zapomenute-heslo') ?>" style="align-self:flex-start">Poslat nový odkaz</a>
  </div>
  <?php else: ?>
  <span style="color:var(--muted);font-size:14px;margin-top:-6px"><?= $u['last_login'] ? 'Nové heslo' : 'Vítejte' ?>, <?= e($u['name']) ?>. Nastavte si heslo do 4K Admin.</span>
  <form class="card" method="post" action="<?= url('/admin/heslo/' . $token) ?>">
    <?= csrf_field() ?>
    <input type="email" name="email" value="<?= e($u['email']) ?>" autocomplete="username" readonly hidden>
    <div class="field"><span class="l">E-mail pro přihlášení</span><strong><?= e($u['email']) ?></strong></div>
    <div class="field"><label class="l" for="pass">Heslo (aspoň 10 znaků)</label><input class="f" id="pass" name="pass" type="password" minlength="10" autocomplete="new-password" required autofocus></div>
    <div class="field"><label class="l" for="pass2">Heslo znovu</label><input class="f" id="pass2" name="pass2" type="password" minlength="10" autocomplete="new-password" required></div>
    <button class="btn">Nastavit heslo a přihlásit</button>
  </form>
  <?php endif; ?>
</div>
