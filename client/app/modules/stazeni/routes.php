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

// pomocník na KANCL jednou denně (navody\navody-index.ps1)
Http::post('/api/sync/navody', function () {
    $d = Api::auth();
    $r = Stazeni::saveNavody($d);
    Http::json($r, $r['ok'] ? 200 : 400);
});
