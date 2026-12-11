<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Db;
use App\Core\Http;
use App\Core\Installer;
use App\Core\RateLimit;
use App\Core\Session;
use App\Core\View;

// ---- první spuštění: tabulky + první správce (chráněno instalačním klíčem = sync_token z config.php)
Http::get('/admin/instalace', function () {
    if (Installer::hasUsers()) Http::redirect('/admin');
    View::page('admin/install', ['title' => 'Instalace'], 'admin');
});
Http::post('/admin/instalace', function () {
    Session::checkCsrf();
    if (Installer::hasUsers()) Http::redirect('/admin');
    if (!RateLimit::hit('install', 10, 3600)) { http_response_code(429); exit('Příliš mnoho pokusů.'); }
    $key = (string) Config::get('sync_token', '');
    $err = null;
    if ($key === '' || !hash_equals($key, Http::input('key'))) $err = 'Instalační klíč nesouhlasí s sync_token v config.php.';
    elseif (Http::input('name') === '' || !filter_var(Http::input('email'), FILTER_VALIDATE_EMAIL)) $err = 'Vyplňte jméno a platný e-mail.';
    elseif (mb_strlen($_POST['pass'] ?? '') < 10) $err = 'Heslo musí mít aspoň 10 znaků.';
    if ($err) { Session::flash($err, 'err'); Http::redirect('/admin/instalace'); }
    Installer::run();
    Auth::createUser(Http::input('name'), Http::input('email'), (string) $_POST['pass'], 'admin');
    Session::flash('Hotovo. Teď se přihlaste.');
    Http::redirect('/admin/prihlaseni');
});

// ---- přihlášení
Http::get('/admin/prihlaseni', function () {
    if (!Installer::hasUsers()) Http::redirect('/admin/instalace');
    if (Auth::user()) Http::redirect('/admin');
    View::page('admin/login', ['title' => 'Přihlášení'], 'admin');
});
Http::post('/admin/prihlaseni', function () {
    Session::checkCsrf();
    if (!RateLimit::hit('login', 10, 900)) {
        Session::flash('Příliš mnoho pokusů. Zkuste to za 15 minut.', 'err');
        Http::redirect('/admin/prihlaseni');
    }
    if (!Auth::attempt(Http::input('email'), (string) ($_POST['pass'] ?? ''))) {
        Session::flash('Nesprávný e-mail nebo heslo.', 'err');
        Http::redirect('/admin/prihlaseni');
    }
    $to = (string) Session::get('after_login', '/admin');
    Session::forget('after_login');
    Http::redirect(str_starts_with($to, '/admin') ? $to : '/admin');
});
Http::post('/admin/odhlaseni', function () {
    Session::checkCsrf();
    Auth::logout();
    Http::redirect('/admin/prihlaseni');
});

// ---- rozcestník 4K Admin: dlaždice modulů, do kterých kolega smí
Http::get('/admin', function () {
    $u = Auth::require();
    $tiles = [];
    $pobocka = [];
    if (in_array('vratky', Auth::modulesFor($u), true)) {
        try { $pobocka = Db::all("SELECT no, packeta_branch, packeta_branch_at FROM returns WHERE packeta_branch_at IS NOT NULL AND status IN ('novy','na_ceste') ORDER BY packeta_branch_at"); } catch (\Throwable) {}
    }
    foreach (Auth::modulesFor($u) as $m) {
        $t = App::MODULES[$m] + ['key' => $m, 'badge' => null, 'tone' => ''];
        try {
            if ($m === 'vratky') {
                $mine = 0;
                foreach (Db::all("SELECT * FROM returns WHERE status NOT IN ('vyrizeno','zamitnuto')") as $r) {
                    $r['lines'] = \App\Modules\Vratky\Service::lines((int) $r['id']);
                    $td = \App\Modules\Vratky\Service::todo($r);
                    if ($td && in_array($td['who'], ['vy', 'tomas'], true)) $mine++;
                }
                [$t['badge'], $t['tone']] = $mine ? [$mine . ' čeká na vás', 'todo'] : ['nic na vás nečeká', 'ok'];
            } elseif ($m === 'hlidac') {
                $d = \App\Modules\Hlidac\Hlidac::data();
                $vol = \App\Modules\Hlidac\Hlidac::volby(); $pr = \App\Modules\Hlidac\Hlidac::preceneno();
                $sid = fn($k) => \App\Modules\Hlidac\Hlidac::sid((string) $k);
                $nov = count(array_filter($d['novinky'] ?? [], fn($x) => !empty($x['zaj']) && !isset($vol[$sid($x['k'])])));
                $cen = count(array_filter($d['zmeny'] ?? [], fn($x) => !isset($pr[$sid($x['d'] . '_' . $x['id'])])));
                $parts = array_filter([$nov ? $nov . ' k rozhodnutí' : '', $cen ? $cen . ' k přecenění' : '']);
                [$t['badge'], $t['tone']] = $parts ? [implode(' · ', $parts), 'todo'] : ['vše vyřízeno', 'ok'];
            } elseif ($m === 'ukoly') {
                $n = \App\Modules\Ukoly\Ukoly::cekaNaVas(\App\Modules\Ukoly\Ukoly::data());
                [$t['badge'], $t['tone']] = $n ? [$n . ' čeká na vás', 'todo'] : ['nic na vás nečeká', 'ok'];
            }
        } catch (\Throwable) {}
        $tiles[] = $t;
    }
    View::page('admin/home', ['title' => 'Přehled', 'tiles' => $tiles, 'pobocka' => $pobocka, 'active' => 'home'], 'admin');
});

// ---- kolegové (jen správce)
// ---- odeslané e-maily (Client posílá přes SMTP, do schránky se kopie neukládá) – záznam z storage/log/mail.log
Http::get('/admin/emaily', function () {
    Auth::require('admin');
    $f = APP_ROOT . '/storage/log/mail.log';
    $rows = [];
    if (is_file($f)) {
        $fh = fopen($f, 'r'); $size = filesize($f);
        if ($size > 400000) fseek($fh, $size - 400000);
        $data = (string) stream_get_contents($fh); fclose($fh);
        foreach (explode("\n", $data) as $ln) {
            // [2026-11-24 10:25:01] odesláno → x@y.cz | předmět    /  2026-11-24T10:25:01+01:00  NEODESLÁNO (…) V-… → x@y.cz: předmět
            if (preg_match('/^\[(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d)\] (odesláno|CHYBA|NEODESLÁNO[^→]*?)\s*→ ([^|]*)\| (.*)$/u', $ln, $m)) {
                $rows[] = ['at' => $m[1], 'state' => trim($m[2]), 'to' => trim($m[3]), 'subject' => trim(preg_replace('/ \| .*$/u', '', $m[4]))];
            } elseif (preg_match('/^(\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d)\S*\s+(NEODESLÁNO \([^)]*\))\s*(\S*) → ([^:]*): (.*)$/u', $ln, $m)) {
                $rows[] = ['at' => str_replace('T', ' ', $m[1]), 'state' => $m[2] . ($m[3] !== '' ? ' ' . $m[3] : ''), 'to' => trim($m[4]), 'subject' => trim($m[5])];
            }
        }
    }
    $rows = array_reverse(array_slice($rows, -500));
    View::page('admin/emails', ['title' => 'Odeslané e-maily', 'rows' => $rows, 'active' => 'emaily'], 'admin');
});

Http::get('/admin/uzivatele', function () {
    Auth::require('admin');
    $users = Db::all('SELECT id, name, email, role, modules, active, last_login, invite_expires FROM users ORDER BY active DESC, name');
    View::page('admin/users', ['title' => 'Kolegové', 'users' => $users, 'active' => 'users'], 'admin');
});
Http::post('/admin/uzivatele', function () {
    $me = Auth::require('admin');
    Session::checkCsrf();
    $act = Http::input('act');
    if ($act === 'add') {
        $email = mb_strtolower(Http::input('email'));
        if (Http::input('name') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('Vyplňte jméno a platný e-mail.', 'err');
        } elseif (Db::one('SELECT id FROM users WHERE email = ?', [$email])) {
            Session::flash('Kolega s tímto e-mailem už existuje.', 'err');
        } else {
            // heslo si kolega nastaví sám z pozvánky; do té doby náhodné, které nikdo nezná
            $id = Auth::createUser(Http::input('name'), $email, bin2hex(random_bytes(24)), Http::input('role') === 'admin' ? 'admin' : 'staff', (array) ($_POST['mods'] ?? []));
            Session::flash(Auth::sendInvite($id, true, (string) $me['name'])
                ? 'Kolega přidán. Na ' . $email . ' jsme poslali pozvánku – heslo si nastaví sám (odkaz platí ' . Auth::INVITE_DAYS . ' dní).'
                : 'Kolega přidán, ale pozvánku se nepodařilo odeslat. Zkuste u něj „Poslat pozvánku znovu“.');
        }
    } elseif ($act === 'invite') {
        $id = (int) Http::input('id');
        $u = Db::one('SELECT email, last_login FROM users WHERE id = ? AND active = 1', [$id]);
        if (!$u) Session::flash('Účet je vypnutý – nejdřív ho zapněte.', 'err');
        elseif (Auth::sendInvite($id, $u['last_login'] === null, (string) $me['name'])) Session::flash('Odkaz pro nastavení hesla odeslán na ' . $u['email'] . '.');
        else Session::flash('E-mail se nepodařilo odeslat.', 'err');
    } elseif ($act === 'toggle') {
        $id = (int) Http::input('id');
        if ($id === (int) $me['id']) Session::flash('Sám sebe vypnout nemůžete.', 'err');
        else { Db::exec('UPDATE users SET active = 1 - active WHERE id = ?', [$id]); Session::flash('Uloženo.'); }
    } elseif ($act === 'access') {
        $id = (int) Http::input('id');
        $role = Http::input('role') === 'admin' ? 'admin' : 'staff';
        if ($id === (int) $me['id'] && $role !== 'admin') Session::flash('Sám sebe správcem odebrat nemůžete.', 'err');
        else {
            Db::exec('UPDATE users SET role = ? WHERE id = ?', [$role, $id]);
            Session::flash('Přístup uložen.');
        }
    } elseif ($act === 'pass') {
        $id = (int) Http::input('id');
        if (mb_strlen($_POST['pass'] ?? '') < 10) Session::flash('Heslo musí mít aspoň 10 znaků.', 'err');
        else { Db::exec('UPDATE users SET pass_hash = ? WHERE id = ?', [password_hash((string) $_POST['pass'], PASSWORD_DEFAULT), $id]); Session::flash('Heslo změněno.'); }
    }
    Http::redirect('/admin/uzivatele');
});

// ---- nastavení hesla z odkazu v e-mailu (pozvánka / zapomenuté heslo)
Http::get('/admin/heslo/{token}', function (string $token) {
    $u = Auth::byInvite($token);
    View::page('admin/set_password', ['title' => 'Nastavení hesla', 'u' => $u, 'token' => $token], 'admin');
});
Http::post('/admin/heslo/{token}', function (string $token) {
    Session::checkCsrf();
    if (!RateLimit::hit('invite', 20, 900)) { http_response_code(429); exit('Příliš mnoho pokusů.'); }
    $u = Auth::byInvite($token);
    if (!$u) Http::redirect('/admin/heslo/' . rawurlencode($token));
    $p = (string) ($_POST['pass'] ?? '');
    if (mb_strlen($p) < 10) { Session::flash('Heslo musí mít aspoň 10 znaků.', 'err'); Http::redirect('/admin/heslo/' . $token); }
    if ($p !== (string) ($_POST['pass2'] ?? '')) { Session::flash('Hesla se neshodují.', 'err'); Http::redirect('/admin/heslo/' . $token); }
    Db::exec('UPDATE users SET pass_hash = ?, invite_hash = NULL, invite_expires = NULL WHERE id = ?', [password_hash($p, PASSWORD_DEFAULT), $u['id']]);
    Auth::login((int) $u['id']);
    Session::flash('Heslo nastaveno. Vítejte v 4K Admin!');
    Http::redirect('/admin');
});
// ---- pozvat kolegu z pomocníka (klíč pomocníka): založí účet úrovně Prodejna a pošle pozvánku; existující účet jen dostane novou pozvánku
Http::post('/api/sync/pozvat', function () {
    $d = \App\Core\Api::auth();
    $email = mb_strtolower(trim((string) ($d['email'] ?? '')));
    $name = trim((string) ($d['name'] ?? ''));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) Http::json(['ok' => false, 'error' => 'jméno a e-mail'], 400);
    $u = Db::one('SELECT id FROM users WHERE email = ?', [$email]);
    $id = $u ? (int) $u['id'] : Auth::createUser($name, $email, bin2hex(random_bytes(24)), 'staff', []);
    $ok = Auth::sendInvite($id, true, 'Tomáš');
    Http::json(['ok' => $ok, 'id' => $id, 'novy' => !$u]);
});

// ---- zkušební pozvánka (jen s klíčem pomocníka, vždy na adresu odesílatele pozvánek – ověření, že Forpsi pustí odesílatele tomas@)
Http::post('/api/sync/test-pozvanka', function () {
    \App\Core\Api::auth();
    $as = Auth::inviteFrom();
    $u = ['name' => 'Tomáš', 'email' => $as['from']];
    $html = View::render('admin/email_invite', ['u' => $u, 'url' => rtrim((string) Config::get('app_url'), '/') . '/admin/prihlaseni', 'nove' => true, 'odKoho' => 'Tomáš (ZKOUŠKA)', 'dni' => Auth::INVITE_DAYS]);
    $ok = \App\Core\Mailer::send($as['from'], '[ZKOUŠKA] Pozvánka do 4K Admin – nastavte si heslo', $html, null, [], $as);
    header('Content-Type: application/json'); echo json_encode(['ok' => $ok]);
});

// ---- zapomenuté heslo
Http::get('/admin/zapomenute-heslo', function () {
    View::page('admin/forgot', ['title' => 'Zapomenuté heslo'], 'admin');
});
Http::post('/admin/zapomenute-heslo', function () {
    Session::checkCsrf();
    if (RateLimit::hit('forgot', 5, 3600)) {
        $u = Db::one('SELECT id, last_login FROM users WHERE email = ? AND active = 1', [mb_strtolower(trim(Http::input('email')))]);
        if ($u) Auth::sendInvite((int) $u['id'], $u['last_login'] === null);
    }
    Session::flash('Pokud u nás takový účet je, poslali jsme na něj odkaz pro nastavení hesla. Podívejte se do pošty (i do spamu).');
    Http::redirect('/admin/prihlaseni');
});

// ---- vlastní heslo
Http::post('/admin/heslo', function () {
    $me = Auth::require();
    Session::checkCsrf();
    $u = Db::one('SELECT pass_hash FROM users WHERE id = ?', [$me['id']]);
    if (!password_verify((string) ($_POST['old'] ?? ''), $u['pass_hash'])) Session::flash('Současné heslo nesouhlasí.', 'err');
    elseif (mb_strlen($_POST['pass'] ?? '') < 10) Session::flash('Nové heslo musí mít aspoň 10 znaků.', 'err');
    else { Db::exec('UPDATE users SET pass_hash = ? WHERE id = ?', [password_hash((string) $_POST['pass'], PASSWORD_DEFAULT), $me['id']]); Session::flash('Heslo změněno.'); }
    Http::redirect('/admin/uzivatele/ja');
});
Http::get('/admin/uzivatele/ja', function () {
    Auth::require();
    View::page('admin/me', ['title' => 'Můj účet'], 'admin');
});
