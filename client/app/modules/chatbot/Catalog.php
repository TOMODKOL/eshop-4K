<?php
declare(strict_types=1);

namespace App\Modules\Chatbot;

use App\Modules\Vratky\Eshop;

/**
 * Procházení kategorií e-shopu pro chatbota („gravel do 100 000 Kč“). Vyhledávání BSSHOP hledá podle slov v názvu,
 * takže na „gravel kolo“ vrací bundy a zapletená kola – kategorie jsou spolehlivé.
 * Výpis má 24 kusů na stránku (?f=24, ?f=48…); stránky se stahují paralelně a celá kategorie se drží hodinu v cache.
 */
final class Catalog
{
    private const TTL = 3600;
    private const MAX_PAGES = 20;   // nejvýš 480 kusů z jedné kategorie

    /** Známé kategorie (název pro model → adresa). Další kategorie jdou zadat adresou …-c123/. */
    public const CATEGORIES = [
        'Jízdní kola (všechna)' => '/jizdni-kola-c276/',
        'Gravel kola' => '/gravel-c49/',
        'Silniční kola' => '/silnicni-c41/',
        'Horská kola celoodpružená' => '/horska-celoodpruzena-c387/',
        'Horská kola s pevným rámem' => '/horska-s-pevnym-ramem-c48/',
        'Městská a fitness kola' => '/mestska-a-fitness-c2967/',
        'Elektrokola (všechna)' => '/elektrokola-c277/',
        'Elektrokola horská celoodpružená' => '/horska-celoodpruzena-c278/',
        'Elektrokola horská s pevným rámem' => '/horska-s-pevnym-ramem-c119/',
        'Elektrokola městská' => '/mestska-c2807/',
        'Elektrokola silniční a gravel' => '/silnicni-gravel-c388/',
        'Dětská kola' => '/detska-c126/',
        'Odrážedla' => '/odrazedla-c1030/',
        'Oblečení' => '/obleceni-c296/',
        'Helmy' => '/helmy-c242/',
        'Brýle' => '/bryle-c240/',
        'Tretry' => '/tretry-c306/',
        'Komponenty' => '/komponenty-c279/',
        'Příslušenství' => '/prislusenstvi-c303/',
        'Výživa' => '/vyziva-c260/',
        'Bikepacking' => '/bikepacking-c2139/',
        'Dárkové poukazy' => '/darkove-poukazy-c1065/',
    ];

    /** Adresa kategorie z názvu nebo z adresy; null = neznámá. */
    public static function resolve(string $k): ?string
    {
        $k = trim($k);
        if (preg_match('~(/[a-z0-9-]+-c\d+/?)~i', $k, $m)) return 'https://www.4kluciodkol.cz' . rtrim(strtolower($m[1]), '/') . '/';
        $n = Suppliers::norm($k);
        foreach (self::CATEGORIES as $name => $path) if (Suppliers::norm($name) === $n) return 'https://www.4kluciodkol.cz' . $path;
        foreach (self::CATEGORIES as $name => $path) if ($n !== '' && str_contains(Suppliers::norm($name), $n)) return 'https://www.4kluciodkol.cz' . $path;
        return null;
    }

    /**
     * Zboží z kategorie s filtrem.
     * @return array{url:string, celkem:int, items:list<array{name:string,url:string,image:string,price:?float,old:?float,avail:string,ok:bool,desc:string}>}|null
     */
    public static function items(string $url): ?array
    {
        $dir = APP_ROOT . '/storage/cache';
        $file = $dir . '/cat_' . md5($url) . '.json';
        if (is_file($file) && filemtime($file) > time() - self::TTL) {
            $c = json_decode((string) file_get_contents($file), true);
            if (is_array($c) && isset($c['items'])) return $c;
        }
        $first = self::fetchMany([$url])[$url] ?? null;
        if ($first === null) return null;
        $items = self::parse($first);
        $max = 0;
        if (preg_match_all('~[?&]f=(\d+)~', $first, $m)) $max = max(array_map('intval', $m[1]));
        $urls = [];
        for ($f = 24; $f <= $max && count($urls) < self::MAX_PAGES - 1; $f += 24) $urls[] = $url . '?f=' . $f;
        foreach (self::fetchMany($urls) as $html) if ($html !== null) $items = array_merge($items, self::parse($html));
        $seen = [];
        $items = array_values(array_filter($items, function ($i) use (&$seen) { if (isset($seen[$i['url']])) return false; $seen[$i['url']] = 1; return true; }));
        $res = ['url' => $url, 'celkem' => count($items), 'items' => $items];
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        @file_put_contents($file, json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $res;
    }

    /** Filtr: cena od–do, jen dostupné (skladem / u dodavatele), slova v názvu nebo krátkém popisu; řazení podle ceny. */
    public static function filter(array $items, ?float $od, ?float $do, bool $jenDostupne, string $slova, string $razeni = 'cena'): array
    {
        $w = array_values(array_filter(preg_split('/\s+/', Suppliers::norm($slova)) ?: [], fn($x) => mb_strlen($x) >= 2));
        $out = array_values(array_filter($items, function ($i) use ($od, $do, $jenDostupne, $w) {
            if ($jenDostupne && !$i['ok']) return false;
            if ($od !== null && ($i['price'] ?? 0) < $od) return false;
            if ($do !== null && ($i['price'] === null || $i['price'] > $do)) return false;
            $hay = Suppliers::norm($i['name'] . ' ' . $i['desc']);
            foreach ($w as $x) if (!str_contains($hay, $x)) return false;
            return true;
        }));
        usort($out, fn($a, $b) => $razeni === 'cena_sestupne' ? ($b['price'] ?? 0) <=> ($a['price'] ?? 0) : ($a['price'] ?? PHP_INT_MAX) <=> ($b['price'] ?? PHP_INT_MAX));
        return $out;
    }

    /** Dlaždice zboží z výpisu kategorie. Veřejné kvůli testům. */
    public static function parse(string $html): array
    {
        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        $xp = new \DOMXPath($dom);
        $has = fn(string $c) => "contains(concat(' ', normalize-space(@class), ' '), ' $c ')";
        $num = function (?\DOMNode $n): ?float {
            if (!$n) return null;
            $t = preg_replace('/[^\d,]/u', '', str_replace(["\u{a0}", ' '], '', $n->textContent));
            return $t !== '' ? (float) str_replace(',', '.', (string) $t) : null;
        };
        $out = [];
        foreach ($xp->query("//*[{$has('ProductsView')}]//*[{$has('ProductView')}]") as $it) {
            $a = $xp->query(".//h2//a[@href]", $it)->item(0);
            if (!$a instanceof \DOMElement) continue;
            $u = Eshop::productUrl('https://www.4kluciodkol.cz' . preg_replace('~\?.*$~', '', $a->getAttribute('href')));
            if (!$u) continue;
            $av = $xp->query(".//*[{$has('AvailabilityInfo')}]", $it)->item(0);
            $cls = ($av instanceof \DOMElement && preg_match('/\bcs_([a-z0-9_-]+)/i', $av->getAttribute('class'), $m)) ? $m[1] : '';
            $img = $xp->query(".//img", $it)->item(0);
            $src = $img instanceof \DOMElement ? ($img->getAttribute('data-src') ?: $img->getAttribute('src')) : '';
            $desc = $xp->query(".//*[{$has('description')}]", $it)->item(0);
            $out[] = [
                'name' => trim($a->textContent),
                'url' => $u,
                'image' => str_starts_with($src, 'https://') ? $src : '',
                'price' => $num($xp->query(".//*[{$has('price')} and {$has('user')}]//*[{$has('value')}]", $it)->item(0)),
                'old' => $num($xp->query(".//*[{$has('price')} and {$has('retail')}]//*[{$has('value')}]", $it)->item(0)),
                'avail' => trim((string) $av?->textContent),
                'ok' => $cls === 'zelena',
                'desc' => trim((string) preg_replace('/\s+/u', ' ', (string) $desc?->textContent)),
            ];
        }
        return $out;
    }

    /** Paralelní stažení stránek. @return array<string, ?string> */
    private static function fetchMany(array $urls): array
    {
        $res = [];
        if (!$urls) return $res;
        $mh = curl_multi_init();
        $hs = [];
        foreach ($urls as $u) {
            $ch = curl_init($u);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
                CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15, CURLOPT_ENCODING => '', CURLOPT_USERAGENT => 'client.4kluciodkol.cz (chatbot)']);
            curl_multi_add_handle($mh, $ch);
            $hs[$u] = $ch;
        }
        do { $st = curl_multi_exec($mh, $run); if ($run) curl_multi_select($mh, 1.0); } while ($run && $st === CURLM_OK);
        foreach ($hs as $u => $ch) {
            $body = curl_multi_getcontent($ch);
            $res[$u] = is_string($body) && (int) curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200 ? $body : null;
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        return $res;
    }
}
