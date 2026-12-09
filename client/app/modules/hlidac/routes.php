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
        'volby' => Hlidac::volby(), 'prec' => Hlidac::preceneno(), 'zpr' => Hlidac::zpracovani()], 'admin');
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

// ================= API pro pomocníka a Otíka =================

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
