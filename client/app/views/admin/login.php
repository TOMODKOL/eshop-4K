<div class="col">
  <?= claim('ADMIN') ?><span style="color:var(--muted);font-size:14px;margin-top:-6px">Přihlášení pro kolegy 4 KLUCI OD KOL</span>
  <form class="card" method="post" action="<?= url('/admin/prihlaseni') ?>">
    <?= csrf_field() ?>
    <div class="field"><label class="l" for="email">E-mail</label><input class="f" id="email" name="email" type="email" autocomplete="username" required></div>
    <div class="field"><label class="l" for="pass">Heslo</label><input class="f" id="pass" name="pass" type="password" autocomplete="current-password" required></div>
    <button class="btn">Přihlásit</button>
    <a href="<?= url('/admin/zapomenute-heslo') ?>" class="link" style="padding:0;align-self:flex-start">Zapomenuté heslo?</a>
  </form>
</div>
