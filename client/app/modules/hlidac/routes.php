<?php
declare(strict_types=1);

use App\Core\Api;
use App\Core\Auth;
use App\Core\Http;
use App\Core\Session;
use App\Core\View;
use App\Modules\Hlidac\Hlidac;

// ================= administrace =================

Http::get('/admin/hlidac', function () {
    Auth::require('hlidac');
    View::page('hlidac:admin', ['title' => 'Hlídač novinek', 'active' => 'hlidac', 'data' => Hlidac::data(),
        'volby' => Hlidac::volby(), 'prec' => Hlidac::preceneno(), 'zpr' => Hlidac::zpracovani(), 'poz' => Hlidac::pozadavek()], 'admin');
});

// volba u novinky: k = klíč (Zdroj|kód) nebo ks[] = víc najednou (celá značka), v = web | opravit | nechat | '' (zrušit)
Http::post('/admin/hlidac/volba', function () {
    $u = Auth::require('hlidac');
    Session::checkCsrf();
    $data = Hlidac::data();
    $byK = [];
    foreach ($data['novinky'] ?? [] as $x) $byK[(string) $x['k']] = $x;
    $ks = isset($_POST['ks']) && is_array($_POST['ks']) ? $_POST['ks'] : [Http::input('k')];
    $v = Http::input('v');
    $n = 0;
    foreach ($ks as $k) {
        $k = trim((string) $k);
        if ($k === '' || !isset($byK[$k])) continue;
        Hlidac::setVolba($k, $v, $byK[$k], (string) $u['name']);
        $n++;
    }
    Http::json(['ok' => true, 'saved' => $n]);
});

// přeceněno: ids[] = d_id (datum změny + ID karty), ok = 1 | 0
Http::post('/admin/hlidac/preceneno', function () {
    $u = Auth::require('hlidac');
    Session::checkCsrf();
    $ids = isset($_POST['ids']) && is_array($_POST['ids']) ? $_POST['ids'] : [];
    foreach ($ids as $id) Hlidac::setPreceneno((string) $id, Http::input('ok') === '1', (string) $u['name']);
    Http::json(['ok' => true, 'saved' => count($ids)]);
});

// stav požadavku pro obnovování stránky (průběh zpracování)
Http::get('/admin/hlidac/pozadavek', function () {
    Auth::require('hlidac');
    Http::json(['ok' => true, 'pozadavek' => Hlidac::pozadavek(), 'zpr' => Hlidac::zpracovani()]);
});

// tlačítko „Zpracovat výběr“: požadavek pro Otíka (+ poznámka se zvláštními pokyny)
Http::post('/admin/hlidac/zpracovat', function () {
    $u = Auth::require('hlidac');
    Session::checkCsrf();
    $pozn = mb_substr(trim((string) Http::input('pozn')), 0, 2000);
    $old = Hlidac::pozadavek();
    // když už jeden čeká a ještě ho pomocník nevyzvedl, poznámky se spojí
    if ($old && empty($old['prevzato']) && $old['pozn'] !== '' && $pozn !== '' && $old['pozn'] !== $pozn) $pozn = $old['pozn'] . "\n" . $pozn;
    elseif ($old && empty($old['prevzato']) && $pozn === '') $pozn = (string) ($old['pozn'] ?? '');
    $d = ['kdo' => (string) $u['name'], 'kdy' => date('Y-m-d H:i:s'), 'pozn' => $pozn, 'prevzato' => null];
    Hlidac::setPozadavek($d);
    Http::json(['ok' => true, 'pozadavek' => $d]);
});

// ================= API pro pomocníka a Otíka =================

// pomocník na KANCL: čeká požadavek na zpracování? (GET) / převzal jsem ho a spustil Otíka (POST {"prevzato":true})
Http::get('/api/hlidac/pozadavek', function () {
    Api::auth();
    $p = Hlidac::pozadavek();
    Http::json(['ok' => true, 'pozadavek' => ($p && empty($p['prevzato'])) ? $p : null, 'posledni' => $p]);
});
Http::post('/api/hlidac/pozadavek', function () {
    $d = Api::auth();
    $p = Hlidac::pozadavek();
    if ($p && !empty($d['prevzato'])) { $p['prevzato'] = date('Y-m-d H:i:s'); $p['relace'] = (string) ($d['relace'] ?? ''); $p['konec'] = null; $p['vysledek'] = ''; $p['prubeh'] = []; $p['chat'] = []; Hlidac::setPozadavek($p); }
    // co Otík na KANCL neumí (potřebuje obrazovku): hotové zadání ke zkopírování do chatu {"chat":"…"}
    if ($p && isset($d['chat']) && trim((string) $d['chat']) !== '') {
        $p['chat'] = array_slice(array_merge((array) ($p['chat'] ?? []), [['kdy' => date('Y-m-d H:i:s'), 'text' => mb_substr(trim((string) $d['chat']), 0, 3000)]]), -20);
        Hlidac::setPozadavek($p);
    }
    // průběh: {"krok":"Načítám výběr – 6 kol Cannondale"}
    if ($p && isset($d['krok']) && trim((string) $d['krok']) !== '') {
        $p['prubeh'] = array_slice(array_merge((array) ($p['prubeh'] ?? []), [['kdy' => date('Y-m-d H:i:s'), 'text' => mb_substr(trim((string) $d['krok']), 0, 400)]]), -80);
        Hlidac::setPozadavek($p);
    }
    if ($p && !empty($d['konec'])) { $p['konec'] = date('Y-m-d H:i:s'); $p['vysledek'] = mb_substr((string) ($d['vysledek'] ?? ''), 0, 300); Hlidac::setPozadavek($p); }
    Http::json(['ok' => true]);
});

// ranní data z hlídače na KANCL (obsah data.json)
Http::post('/api/sync/hlidac', function () {
    $d = Api::auth();
    $r = Hlidac::saveData($d);
    Http::json($r, $r['ok'] ? 200 : 400);
});

// výběr ke zpracování („zpracuj výběr z hlídače“)
Http::get('/api/hlidac/vyber', function () {
    Api::auth();
    $d = Hlidac::data();
    Http::json(['ok' => true, 'vytvoreno' => $d['vytvoreno'] ?? null, 'vyber' => Hlidac::vyber()]);
});

// stav zpracování: {"items":[{"id":"Aspire_00082139","stav":"hotovo","kdo":"Tomáš","pozn":"…","karta":"30748","url":""}]}
// jednorázový převod ze stránky v Claudovi: navíc "volby":[{k,v,z,zn,n,kdo,kdy}] a "preceneno":[{id,kdy}]
Http::post('/api/hlidac/zpracovani', function () {
    $d = Api::auth();
    $n = ['zpracovani' => 0, 'volby' => 0, 'preceneno' => 0];
    foreach ($d['items'] ?? [] as $z) if (is_array($z) && Hlidac::setZpracovani($z)) $n['zpracovani']++;
    foreach ($d['volby'] ?? [] as $v) {
        if (!is_array($v) || empty($v['k'])) continue;
        Hlidac::setVolba((string) $v['k'], (string) ($v['v'] ?? ''), $v, (string) ($v['kdo'] ?? 'převod'), Hlidac::dt($v['kdy'] ?? null));
        $n['volby']++;
    }
    foreach ($d['preceneno'] ?? [] as $p) {
        if (!is_array($p) || empty($p['id'])) continue;
        Hlidac::setPreceneno((string) $p['id'], true, (string) ($p['kdo'] ?? 'převod'), Hlidac::dt($p['kdy'] ?? null));
        $n['preceneno']++;
    }
    Http::json(['ok' => true] + $n);
});
