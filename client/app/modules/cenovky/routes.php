<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Http;
use App\Core\Session;
use App\Core\View;
use App\Modules\Cenovky\Cenovky;

// seznam sad
Http::get('/admin/cenovky', function () {
    Auth::require('cenovky');
    View::page('cenovky:index', ['title' => 'Cenovky', 'active' => 'cenovky', 'sady' => Cenovky::sady(), 'schemata' => Cenovky::schemata()], 'admin');
});

// nová sada
Http::post('/admin/cenovky/nova', function () {
    $u = Auth::require('cenovky');
    Session::checkCsrf();
    $typ = Http::input('typ');
    $nazev = trim(Http::input('nazev'));
    if ($nazev === '') $nazev = (Cenovky::TYPY[$typ]['nazev'] ?? 'Cenovky') . ' ' . date('j. n. Y');
    $id = Cenovky::novaSada($nazev, $typ, (string) $u['name']);
    Http::redirect('/admin/cenovky/' . $id);
});

// schémata dlaždic: uložit (nové / přepsat) a smazat
Http::post('/admin/cenovky/schema', function () {
    $u = Auth::require('cenovky');
    Session::checkCsrf();
    $dl = json_decode((string) ($_POST['dlazdice'] ?? '[]'), true);
    if (!is_array($dl) || count($dl) !== 4 || trim(Http::input('nazev')) === '') Http::json(['ok' => false, 'error' => 'Schéma potřebuje název a 4 dlaždice.'], 400);
    Cenovky::ulozSchema(((int) Http::input('id')) ?: null, trim(Http::input('nazev')), $dl, Http::input('kategorie'), (string) $u['name']);
    Http::json(['ok' => true, 'schemata' => Cenovky::schemata()]);
});

Http::post('/admin/cenovky/schema/smazat', function () {
    Auth::require('cenovky');
    Session::checkCsrf();
    Cenovky::smazSchema((int) Http::input('id'));
    Session::flash('Schéma smazáno.');
    Http::redirect('/admin/cenovky#schemata');
});

Http::post('/admin/cenovky/schema/vychozi', function () {
    $u = Auth::require('cenovky');
    Session::checkCsrf();
    foreach (Cenovky::schemata() as $s) {
        if ((int) $s['id'] === (int) Http::input('id')) {
            Cenovky::ulozSchema((int) $s['id'], (string) $s['nazev'], $s['dlazdice'], Http::input('kategorie'), (string) $u['name']);
        }
    }
    Session::flash('Uloženo.');
    Http::redirect('/admin/cenovky#schemata');
});

// hromadný výběr: vyhledávání nebo kategorie na e-shopu (s obrázky)
Http::get('/admin/cenovky/hledat', function () {
    Auth::require('cenovky');
    @set_time_limit(90);
    Http::json(['ok' => true, 'vysledky' => Cenovky::hledej(Http::input('q'))]);
});

// editor sady
Http::get('/admin/cenovky/{id}', function (string $id) {
    Auth::require('cenovky');
    $s = Cenovky::sada((int) $id);
    if (!$s) Http::redirect('/admin/cenovky');
    // kola načtená starší verzí: doplnit hodnoty dlaždic podle současných pravidel
    if ($s['typ'] === 'kola') {
        foreach ($s['polozky'] as &$it) {
            if (isset($it['navrhy']) || empty($it['vybava']) || !is_array($it['vybava'])) continue;
            $it['navrhy'] = Cenovky::navrhy($it['vybava'], (string) ($it['kategorie'] ?? ''));
            foreach ($it['dlazdice'] ?? [] as $k => $d) if (isset($it['navrhy'][$d[0]])) $it['dlazdice'][$k][1] = $it['navrhy'][$d[0]];
        }
        unset($it);
    }
    View::page('cenovky:editor', ['title' => $s['nazev'] . ' – Cenovky', 'active' => 'cenovky', 'sada' => $s, 'schemata' => Cenovky::schemata()], 'admin');
});

// načtení zboží z e-shopu (odkazy, cesty nebo kódy – každé na řádku)
Http::post('/admin/cenovky/{id}/nacist', function (string $id) {
    Auth::require('cenovky');
    Session::checkCsrf();
    $s = Cenovky::sada((int) $id);
    if (!$s) Http::json(['ok' => false], 404);
    @set_time_limit(120);
    $out = [];
    $radky = array_slice(array_filter(array_map('trim', preg_split('/\R/', (string) ($_POST['odkazy'] ?? '')) ?: [])), 0, 40);
    foreach ($radky as $r) $out[] = Cenovky::nacti($r, (string) $s['typ']);
    Http::json(['ok' => true, 'polozky' => $out]);
});

// uložení sady (název + položky)
Http::post('/admin/cenovky/{id}/ulozit', function (string $id) {
    $u = Auth::require('cenovky');
    Session::checkCsrf();
    if (!Cenovky::sada((int) $id)) Http::json(['ok' => false], 404);
    $p = json_decode((string) ($_POST['polozky'] ?? '[]'), true);
    if (!is_array($p)) Http::json(['ok' => false, 'error' => 'špatná data'], 400);
    Cenovky::ulozSadu((int) $id, trim(Http::input('nazev')) ?: 'Cenovky', $p, (string) $u['name']);
    Http::json(['ok' => true]);
});

Http::post('/admin/cenovky/{id}/smazat', function (string $id) {
    Auth::require('cenovky');
    Session::checkCsrf();
    Cenovky::smazSadu((int) $id);
    Session::flash('Sada cenovek smazána.');
    Http::redirect('/admin/cenovky');
});

// tisk: archy A4 v prohlížeči (Tisk → měřítko 100 %)
Http::get('/admin/cenovky/{id}/tisk', function (string $id) {
    Auth::require('cenovky');
    $s = Cenovky::sada((int) $id);
    if (!$s) Http::redirect('/admin/cenovky');
    header('Content-Type: text/html; charset=utf-8');
    echo View::render('cenovky:tisk', ['sada' => $s]);
});
