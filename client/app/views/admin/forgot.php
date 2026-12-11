<div class="col">
  <?= claim('ADMIN') ?><span style="color:var(--muted);font-size:14px;margin-top:-6px">Zapomenuté heslo – pošleme vám odkaz pro nastavení nového</span>
  <form class="card" method="post" action="<?= url('/admin/zapomenute-heslo') ?>">
    <?= csrf_field() ?>
    <div class="field"><label class="l" for="email">Váš e-mail</label><input class="f" id="email" name="email" type="email" autocomplete="username" required autofocus></div>
    <button class="btn">Poslat odkaz</button>
    <a href="<?= url('/admin/prihlaseni') ?>" class="link" style="padding:0;align-self:flex-start">Zpět na přihlášení</a>
  </form>
</div>
