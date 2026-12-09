<?php
declare(strict_types=1);

use App\Core\Api;
use App\Core\Auth;
use App\Core\Http;
use App\Core\View;
use App\Modules\Ukoly\Ukoly;

// nástěnka (jen správce)
Http::get('/admin/ukoly', function () {
    Auth::require('ukoly');
    View::page('ukoly:admin', ['title' => 'Úkoly Otíka', 'active' => 'ukoly', 'data' => Ukoly::data()], 'admin');
});

// data pro obnovení stránky bez načítání
Http::get('/admin/ukoly/data', function () {
    Auth::require('ukoly');
    Http::json(['ok' => true, 'data' => Ukoly::data()]);
});

// pomocník na KANCL každých 5 minut (stav-ukoly.ps1)
Http::post('/api/sync/ukoly', function () {
    $d = Api::auth();
    $r = Ukoly::save($d);
    Http::json($r, $r['ok'] ? 200 : 400);
});
