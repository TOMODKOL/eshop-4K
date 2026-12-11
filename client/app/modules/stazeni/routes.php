<?php
declare(strict_types=1);

use App\Core\Api;
use App\Core\Auth;
use App\Core\Http;
use App\Core\View;
use App\Modules\Stazeni\Stazeni;

Http::get('/admin/ke-stazeni', function () {
    Auth::require('stazeni');
    View::page('stazeni:index', ['title' => 'Ke stažení', 'active' => 'stazeni'], 'admin');
});

// rejstřík návodů pro hledání v prohlížeči
Http::get('/admin/ke-stazeni/navody.json', function () {
    Auth::require('stazeni');
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, max-age=300');
    echo Stazeni::navodyJson() ?? '{"polozky":[],"dok":{}}';
});

// návod, který je zatím jen v OneDrivu: požádá pomocníka o nahrání a počká na něj
Http::get('/admin/ke-stazeni/soubor', function () {
    Auth::require('stazeni');
    $s = (string) ($_GET['s'] ?? '');
    if ($s === '' || str_contains($s, '..')) Http::redirect('/admin/ke-stazeni');
    if ($u = Stazeni::hotovo($s)) { header('Location: ' . $u, true, 302); exit; }
    if (!Stazeni::jeVRejstriku($s)) Http::redirect('/admin/ke-stazeni');
    Stazeni::vyzadat($s);
    header('Content-Type: text/html; charset=utf-8');
    echo View::render('stazeni:cekani', ['s' => $s]);
});
Http::get('/admin/ke-stazeni/soubor/stav', function () {
    Auth::require('stazeni');
    Http::json(['url' => Stazeni::hotovo((string) ($_GET['s'] ?? ''))]);
});

// e-mailové podpisy (stránka převzatá z Claude artefaktu)
Http::get('/admin/ke-stazeni/podpisy', function () {
    Auth::require('stazeni');
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/podpisy.html');
});

// tiskové stránky
Http::get('/admin/ke-stazeni/obchodni-podminky', function () {
    Auth::require('stazeni');
    $op = Stazeni::obchodniPodminky(isset($_GET['znovu']));
    header('Content-Type: text/html; charset=utf-8');
    echo View::render('stazeni:tisk', ['title' => 'Obchodní podmínky', 'co' => 'op', 'op' => $op]);
});
Http::get('/admin/ke-stazeni/cenik-servisu', function () {
    Auth::require('stazeni');
    header('Content-Type: text/html; charset=utf-8');
    echo View::render('stazeni:tisk', ['title' => 'Ceník servisu', 'co' => 'servis', 'cenik' => Stazeni::cenikServisu()]);
});
Http::get('/admin/ke-stazeni/odstoupeni', function () {
    Auth::require('stazeni');
    header('Content-Type: text/html; charset=utf-8');
    echo View::render('stazeni:tisk', ['title' => 'Odstoupení od smlouvy', 'co' => 'odstoupeni']);
});
Http::get('/admin/ke-stazeni/reklamace', function () {
    Auth::require('stazeni');
    header('Content-Type: text/html; charset=utf-8');
    echo View::render('stazeni:tisk', ['title' => 'Reklamační protokol', 'co' => 'reklamace']);
});

// pomocník na KANCL každou minutu (navody\navody-fronta.ps1): co nahrát a co už je nahrané
Http::get('/api/sync/navody-fronta', function () {
    Api::auth();
    Http::json(['ok' => true, 'soubory' => Stazeni::fronta()]);
});
Http::post('/api/sync/navody-hotovo', function () {
    $d = Api::auth();
    Http::json(['ok' => true, 'n' => Stazeni::nahrano((array) ($d['soubory'] ?? []))]);
});

// pomocník na KANCL jednou denně (navody\navody-index.ps1)
Http::post('/api/sync/navody', function () {
    $d = Api::auth();
    $r = Stazeni::saveNavody($d);
    Http::json($r, $r['ok'] ? 200 : 400);
});
