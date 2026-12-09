<?php
declare(strict_types=1);

namespace App\Modules\Cenovky;

use App\Core\Db;

/**
 * Cenovky na prodejnu: kola (A6, 4 ks na A4), přilby (10 × 5 cm, 10 ks na A4) a tretry (10 × 7 cm, 8 ks na A4).
 * Údaje se načtou z detailu zboží na e-shopu 4kluciodkol.cz, kolegové je v editoru upraví a vytisknou.
 * Vzhled cenovek je v assets/cenovky.css a assets/cenovky.js (stejný v náhledu i při tisku).
 */
final class Cenovky
{
    public const ESHOP = 'https://www.4kluciodkol.cz';
    public const ZNACKY = 'Shimano|SRAM|Campagnolo|microSHIFT|SunRace|Box|TRP|L-TWOO|Bosch|Shimano Steps';

    public const TYPY = [
        'kola'   => ['nazev' => 'Kola',   'popis' => 'A6 na šířku, 4 ks na A4, kraftový papír'],
        'prilby' => ['nazev' => 'Přilby', 'popis' => '10 × 5 cm, 10 ks na A4, kraftový papír'],
        'tretry' => ['nazev' => 'Tretry', 'popis' => '10 × 7 cm, 8 ks na A4, kraftový papír'],
    ];

    /** Výchozí dlaždice podle kategorie kola (INSTRUKCE.md v repozitáři cenovky-4k). */
    public const DLAZDICE = [
        'Silniční'                          => ['Rám', 'Sada', 'Převody', 'Ráfky'],
        'Gravel'                            => ['Rám', 'Sada', 'Převody', 'Ráfky'],
        'Horská celoodpružená'              => ['Rám', 'Vidlice', 'Přehazovačka', 'Ráfky'],
        'Horská s pevným rámem'             => ['Rám', 'Vidlice', 'Přehazovačka', 'Ráfky'],
        'Elektrokola – celoodpružená'       => ['Rám', 'Vidlice', 'Motor', 'Baterie'],
        'Elektrokola – s pevným rámem'      => ['Rám', 'Vidlice', 'Motor', 'Baterie'],
        'Elektrokola – gravel'              => ['Rám', 'Motor', 'Baterie', 'Sada'],
        'Dětská'                            => ['Velikost', 'Věk', 'Výška', 'Převody'],
        'Odrážedla'                         => ['Velikost', 'Věk', 'Výška', 'Brzdy'],
        'Ostatní'                           => ['Rám', 'Sada', 'Převody', 'Brzdy'],
    ];

    /** Kde hledat hodnotu dlaždice ve výbavě na e-shopu (první nalezený údaj). */
    public const ZDROJE = [
        'Rám'          => ['Rám'],
        'Sada'         => ['Sada', 'Řazení', 'Skupina', 'Přehazovačka'],
        'Převody'      => ['Převody', 'Převod', 'Počet převodů'],
        'Ráfky'        => ['Ráfky', 'Zapletená kola', 'Kola'],
        'Vidlice'      => ['Vidlice'],
        'Přehazovačka' => ['Přehazovačka', 'Řazení'],
        'Motor'        => ['Motor'],
        'Baterie'      => ['Baterie', 'Akumulátor'],
        'Velikost'     => ['Kola', 'Velikost kol', 'Velikost'],
        'Věk'          => ['Věk'],
        'Výška'        => ['Výška dítěte', 'Výška'],
        'Brzdy'        => ['Brzdy'],
    ];

    // ---------------- sady ----------------

    public static function sady(): array
    {
        return Db::all('SELECT id, nazev, typ, polozky, vytvoril, vytvoreno, upravil, upraveno FROM cenovky_sady ORDER BY upraveno DESC');
    }

    public static function sada(int $id): ?array
    {
        $s = Db::one('SELECT * FROM cenovky_sady WHERE id = ?', [$id]);
        if (!$s) return null;
        $s['polozky'] = json_decode((string) $s['polozky'], true) ?: [];
        return $s;
    }

    public static function novaSada(string $nazev, string $typ, string $kdo): int
    {
        if (!isset(self::TYPY[$typ])) $typ = 'kola';
        $now = Db::now();
        return (int) Db::insert('cenovky_sady', ['nazev' => $nazev, 'typ' => $typ, 'polozky' => '[]',
            'vytvoril' => $kdo, 'vytvoreno' => $now, 'upravil' => $kdo, 'upraveno' => $now]);
    }

    public static function ulozSadu(int $id, string $nazev, array $polozky, string $kdo): void
    {
        Db::exec('UPDATE cenovky_sady SET nazev = ?, polozky = ?, upravil = ?, upraveno = ? WHERE id = ?',
            [mb_substr($nazev, 0, 190), json_encode(array_values($polozky), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $kdo, Db::now(), $id]);
    }

    public static function smazSadu(int $id): void { Db::exec('DELETE FROM cenovky_sady WHERE id = ?', [$id]); }

    // ---------------- schémata dlaždic ----------------

    public static function schemata(): array
    {
        $out = [];
        foreach (Db::all('SELECT * FROM cenovky_schemata ORDER BY nazev') as $r) {
            $r['dlazdice'] = json_decode((string) $r['dlazdice'], true) ?: [];
            $out[] = $r;
        }
        return $out;
    }

    /** Uloží schéma (nové nebo podle id). Kategorie = výchozí pro tuto kategorii – jiné schéma ji ztratí. */
    public static function ulozSchema(?int $id, string $nazev, array $dlazdice, string $kategorie, string $kdo): int
    {
        $dl = array_values(array_slice(array_map(fn($x) => mb_substr(trim((string) $x), 0, 40), $dlazdice), 0, 4));
        $kategorie = isset(self::DLAZDICE[$kategorie]) ? $kategorie : '';
        if ($kategorie !== '') Db::exec("UPDATE cenovky_schemata SET kategorie = '' WHERE kategorie = ?", [$kategorie]);
        $row = ['nazev' => mb_substr($nazev, 0, 120), 'kategorie' => $kategorie, 'dlazdice' => json_encode($dl, JSON_UNESCAPED_UNICODE), 'upravil' => $kdo, 'upraveno' => Db::now()];
        if ($id && Db::one('SELECT id FROM cenovky_schemata WHERE id = ?', [$id])) {
            Db::exec('UPDATE cenovky_schemata SET nazev = ?, kategorie = ?, dlazdice = ?, upravil = ?, upraveno = ? WHERE id = ?', [...array_values($row), $id]);
            return $id;
        }
        return (int) Db::insert('cenovky_schemata', $row);
    }

    public static function smazSchema(int $id): void { Db::exec('DELETE FROM cenovky_schemata WHERE id = ?', [$id]); }

    /** Dlaždice pro kategorii: uložené výchozí schéma, jinak pravidla. */
    public static function dlazdiceKategorie(string $kat): array
    {
        $r = Db::one('SELECT dlazdice FROM cenovky_schemata WHERE kategorie = ?', [$kat]);
        $d = $r ? json_decode((string) $r['dlazdice'], true) : null;
        return is_array($d) && $d ? $d : (self::DLAZDICE[$kat] ?? self::DLAZDICE['Ostatní']);
    }

    // ---------------- načtení z e-shopu ----------------

    /** Odkaz, cesta nebo kód zboží → plná adresa detailu na e-shopu. */
    public static function adresa(string $s): ?string
    {
        $s = trim($s);
        if ($s === '') return null;
        if (preg_match('#^https?://(www\.)?4kluciodkol\.cz(/[^\s]*)$#i', $s, $m)) return self::ESHOP . $m[2];
        if (str_starts_with($s, '/')) return self::ESHOP . $s;
        // kód zboží → vyhledávání na e-shopu, první produkt
        $h = self::stahni(self::ESHOP . '/hledat/?q=' . rawurlencode($s));
        if ($h && preg_match('#href="(/[^"?]+-p\d+/)#', $h, $m)) return self::ESHOP . $m[1];
        return null;
    }

    /**
     * Hromadný výběr: výsledky vyhledávání na e-shopu nebo obsah kategorie (dlaždice s obrázkem, cenou a dostupností).
     * q = hledaný text, nebo odkaz / cesta na kategorii e-shopu (…-c123/).
     */
    public static function hledej(string $q, int $max = 192): array
    {
        $q = trim($q);
        if ($q === '') return [];
        $path = null;
        if (preg_match('#^(?:https?://(?:www\.)?4kluciodkol\.cz)?(/[^?\s]*-c\d+/)#i', $q, $m)) $path = $m[1];
        $out = []; $seen = [];
        for ($f = 0; $f < $max; $f += 24) {
            $url = $path ? self::ESHOP . $path . ($f ? '?f=' . $f : '') : self::ESHOP . '/hledat/?q=' . rawurlencode($q) . ($f ? '&f=' . $f : '');
            $h = self::stahni($url);
            if (!$h) break;
            $parts = explode('<div class="productHolder', $h);
            array_shift($parts);
            $n = 0;
            foreach ($parts as $p) {
                if (!preg_match('#<h2><a href="(/[^"?]+)[^"]*"><span>(.*?)</span>#s', $p, $m)) continue;
                $u = $m[1];
                if (isset($seen[$u])) continue;
                $seen[$u] = 1; $n++;
                $cena = fn(string $cls) => preg_match('#class="price bs-priceLayout[^"]*\b' . $cls . '"><span class="value">([^<]+)</span>#', $p, $c) ? (int) preg_replace('/\D/', '', html_entity_decode($c[1], ENT_QUOTES, 'UTF-8')) : 0;
                $out[] = [
                    'url' => $u,
                    'nazev' => html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8'),
                    'img' => preg_match('#data-src="([^"]+)"#', $p, $i) ? html_entity_decode($i[1], ENT_QUOTES, 'UTF-8') : '',
                    'kod' => preg_match('#data-clipboard="([^"]*)"#', $p, $k) ? html_entity_decode($k[1], ENT_QUOTES, 'UTF-8') : '',
                    'price' => $cena('user'),
                    'old' => $cena('retail'),
                    'dost' => preg_match('#AvailabilityInfo"[^>]*>\s*<span[^>]*>([^<]+)</span>#', $p, $d) ? html_entity_decode($d[1], ENT_QUOTES, 'UTF-8') : '',
                ];
            }
            if ($n < 24 || !str_contains($h, '?f=' . ($f + 24)) && !str_contains($h, 'f=' . ($f + 24) . '&amp;')) break;
        }
        return $out;
    }

    public static function stahni(string $url): ?string
    {
        if (function_exists('curl_init')) {
            $c = curl_init($url);
            curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 20,
                CURLOPT_USERAGENT => '4K Admin Cenovky', CURLOPT_ENCODING => '']);
            $h = curl_exec($c);
            $code = (int) curl_getinfo($c, CURLINFO_HTTP_CODE);
            curl_close($c);
            return is_string($h) && $code === 200 ? $h : null;
        }
        $h = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 20, 'header' => "User-Agent: 4K Admin Cenovky\r\n"]]));
        return is_string($h) ? $h : null;
    }

    /** Načte zboží z e-shopu a připraví cenovku. Vrací položku nebo ['chyba' => …]. */
    public static function nacti(string $vstup, string $typ): array
    {
        $url = self::adresa($vstup);
        if (!$url) return ['vstup' => $vstup, 'chyba' => 'Zboží jsem na e-shopu nenašel.'];
        $h = self::stahni($url);
        if (!$h) return ['vstup' => $vstup, 'chyba' => 'E-shop stránku nevrátil.'];
        return self::rozeber($h, $url, $typ) + ['vstup' => $vstup];
    }

    public static function rozeber(string $h, string $url, string $typ): array
    {
        $prod = null; $crumbs = [];
        if (preg_match_all("#<script type=['\"]application/ld\+json['\"]>(.*?)</script>#s", $h, $mm)) {
            foreach ($mm[1] as $js) {
                $d = json_decode(trim($js), true);
                if (!is_array($d)) continue;
                if (($d['@type'] ?? '') === 'Product') $prod = $d;
                if (($d['@type'] ?? '') === 'ProductGroup') {
                    // zboží s velikostmi: cena a dostupnost z variant
                    $ceny = []; $sk = false;
                    $vars = $d['hasVariant'] ?? [];
                    if (isset($vars['@type'])) $vars = [$vars];   // jediná varianta = objekt, ne seznam
                    $d['hasVariant'] = $vars;
                    foreach ($vars as $v) {
                        if (isset($v['offers']['price'])) $ceny[] = (float) $v['offers']['price'];
                        if (str_contains((string) ($v['offers']['availability'] ?? ''), 'InStock')) $sk = true;
                    }
                    $prod = $d + ['offers' => ['price' => $ceny ? min($ceny) : 0, 'availability' => $sk ? 'InStock' : '']];
                    $prod['cenaOd'] = $ceny && max($ceny) > min($ceny);
                    $prod['sku'] = (string) ($d['hasVariant'][0]['sku'] ?? '');
                }
                if (($d['@type'] ?? '') === 'BreadcrumbList') {
                    foreach ($d['itemListElement'] ?? [] as $li) $crumbs[] = ['nazev' => (string) ($li['item']['name'] ?? ''), 'url' => (string) ($li['item']['@id'] ?? '')];
                }
            }
        }
        if (!$prod) return ['chyba' => 'Na stránce nejsou údaje o zboží (není to detail produktu?).', 'url' => $url];
        $nazev = html_entity_decode((string) ($prod['name'] ?? ''), ENT_QUOTES, 'UTF-8');
        $brand = (string) ($prod['brand']['name'] ?? '');
        $price = (int) round((float) ($prod['offers']['price'] ?? 0));
        if ($price <= 0 && preg_match_all('#class="price bs-priceLayout[^"]*\\buser"[^>]*><span class="value">([^<]+)</span>#', $h, $pm)) {
            foreach ($pm[1] as $x) { $x = (int) preg_replace('/\\D/', '', html_entity_decode($x, ENT_QUOTES, 'UTF-8')); if ($x > 0) { $price = $x; break; } }
        }
        $old = 0;
        if (preg_match('#class="price bs-priceLayout[^"]*\bretail"[^>]*>(.{0,400})#s', $h, $m)) {
            $t = html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8');
            if (preg_match('#(\d[\d\s\x{00a0}]*)\s*Kč#u', $t, $mp)) $old = (int) preg_replace('/\D/', '', $mp[1]);
        }
        if ($old <= $price) $old = 0;
        $skladem = str_contains((string) ($prod['offers']['availability'] ?? ''), 'InStock');

        $vybava = self::vybava($h);
        // velikosti a jejich dostupnost (výběr velikosti na detailu)
        $vel = [];
        if (preg_match_all('#data-value="([^"]{1,12})"[^>]*>\s*<span class="labelValue">[^<]*</span>\s*<span class="availabilityInfo[^"]*">([^<]+)</span>#u', $h, $mv, PREG_SET_ORDER)) {
            foreach ($mv as $x) $vel[] = [html_entity_decode($x[1], ENT_QUOTES, 'UTF-8'), html_entity_decode($x[2], ENT_QUOTES, 'UTF-8')];
            if (array_filter($vel, fn($x) => $x[1] === 'Skladem')) $skladem = true;
        }
        $path = (string) parse_url($url, PHP_URL_PATH);
        $brandHezky = self::hezkaZnacka($brand, $nazev);
        $it = [
            'id' => bin2hex(random_bytes(6)),
            'url' => $path,
            'nazev' => $nazev,
            'kod' => (string) ($prod['sku'] ?? ''),
            'brand' => $brandHezky,
            'model' => self::model($nazev, $brandHezky, $typ),
            'price' => $price,
            'old' => $old,
            'skladem' => $skladem,
            'cenaOd' => !empty($prod['cenaOd']),
            'velikosti' => $vel,
            'ks' => 1,
            'vybava' => $vybava,
        ];
        if ($typ === 'kola') {
            $kat = self::kategorieKola($crumbs);
            $it['kategorie'] = $kat;
            $it['dlazdice'] = self::vyplnDlazdice(self::dlazdiceKategorie($kat), $vybava, $kat);
            $it['navrhy'] = self::navrhy($vybava, $kat);
            $it['qr'] = $path;
            $it['barvy'] = 1;
        } else {
            // přilby a tretry: QR na kategorii modelové řady (předposlední článek drobečkové navigace)
            $cat = count($crumbs) >= 2 ? $crumbs[count($crumbs) - 2]['url'] : '';
            $it['qr'] = $cat !== '' ? (string) parse_url($cat, PHP_URL_PATH) : $path;
            if (stripos($nazev, 'dětsk') !== false) $it['qr'] = '';  // dětské přilby zatím bez QR
            // tretry: model = modelová řada z navigace (např. „CX 238“), bez barvy a šířky
            if ($typ === 'tretry' && count($crumbs) >= 2) {
                $rada = trim((string) preg_replace('/^' . preg_quote($brandHezky, '/') . '\s+/iu', '', $crumbs[count($crumbs) - 2]['nazev']));
                if ($rada !== '' && mb_strlen($rada) <= 30 && !preg_match('/tretry|boty/iu', $rada)) $it['model'] = $rada;
            }
        }
        return $it;
    }

    /** Dvojice popisek → hodnota z popisu a specifikace (Výbava, rychlé údaje, tabulky). První výskyt vyhrává. */
    public static function vybava(string $h): array
    {
        $out = [];
        $add = function (string $l, string $v) use (&$out) {
            $l = trim(html_entity_decode(strip_tags($l), ENT_QUOTES, 'UTF-8'));
            $v = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', $v)), ENT_QUOTES, 'UTF-8')));
            $l = rtrim($l, ': ');
            if ($l === '' || $v === '' || mb_strlen($l) > 40 || mb_strlen($v) > 160 || isset($out[$l])) return;
            if (preg_match('/^(Model|Kód|Výrobce|SKU|EAN|Poznámka|Platforma|\*|GPSR.*)$/u', $l) || preg_match('/\d{3}/', $l)) return;
            $out[$l] = $v;
        };
        if (preg_match_all('#<span[^>]*>([^<]{1,40})</span>\s*<strong[^>]*>(.*?)</strong>#su', $h, $m, PREG_SET_ORDER)) foreach ($m as $x) $add($x[1], $x[2]);
        if (preg_match_all('#<tr[^>]*>\s*<t[hd][^>]*>(.*?)</t[hd]>\s*<td[^>]*>(.*?)</td>\s*</tr>#su', $h, $m, PREG_SET_ORDER)) foreach ($m as $x) $add($x[1], $x[2]);
        if (preg_match_all('#<dt[^>]*>(.*?)</dt>\s*<dd[^>]*>(.*?)</dd>#su', $h, $m, PREG_SET_ORDER)) foreach ($m as $x) $add($x[1], $x[2]);
        // převody, když je e-shop nemá jako jeden údaj: převodník z klik + rozsah kazety → „46/30 × 11–36“
        if (!isset($out['Převody']) && ($p = self::prevody($out)) !== '') $out['Převody'] = $p;
        return $out;
    }

    public static function prevody(array $v): string
    {
        $kl = (string) ($v['Převodník'] ?? $v['Kliky'] ?? '');
        $ka = (string) ($v['Kazeta'] ?? $v['Pastorky'] ?? '');
        if (!preg_match('#(\d{1,2})\s*[-–]\s*(\d{2})#u', $ka, $mz)) return '';
        // převodník: „46/30“ nebo „40T“, jinak samostatné číslo 26–58 (ne délka klik v mm ani velikost v cm)
        if (preg_match('#\b(\d{2}(?:/\d{2}){1,2})\b|\b(\d{2})\s*T\b#u', $kl, $m)) $zub = ($m[1] ?? '') !== '' ? $m[1] : $m[2];
        elseif (preg_match('#\b(2[6-9]|[3-5]\d)\b(?!\s*(?:mm|cm|°|\.))#u', $kl, $m)) $zub = $m[1];
        else return '';
        return $zub . ' × ' . $mz[1] . '–' . $mz[2];
    }

    public static function vyplnDlazdice(array $labels, array $vybava, string $kat = ''): array
    {
        $n = self::navrhy($vybava, $kat);
        return array_map(fn($l) => [$l, $n[$l] ?? self::zkrat($l, self::najdi($l, $vybava))], $labels);
    }

    private static function najdi(string $l, array $v): string
    {
        foreach (self::ZDROJE[$l] ?? [$l] as $src) if (isset($v[$src]) && $v[$src] !== '') return (string) $v[$src];
        return '';
    }

    /** Hodnoty dlaždic podle pravidel cenovek (krátce, se značkou, zdvih za tečkou). Kolega je může přepsat. */
    public static function navrhy(array $v, string $kat = ''): array
    {
        $n = [];
        $odpr = str_contains($kat, 'celoodpružen');
        $zdvih = self::najdi('Zdvih', $v);                       // „120/120 mm“ = vpředu / vzadu
        $zz = preg_match('#(\d{2,3})\s*/\s*(\d{2,3})#', $zdvih, $m) ? [(int) $m[1], (int) $m[2]] : (preg_match('#(\d{2,3})#', $zdvih, $m) ? [(int) $m[1], (int) $m[1]] : [0, 0]);
        // rám: materiál, u celoodpružených i zadní zdvih
        $ram = self::zkrat('Rám', self::najdi('Rám', $v));
        if ($ram !== '' && $odpr && $zz[1]) $ram .= ' · ' . $zz[1] . ' mm';
        if ($ram !== '') $n['Rám'] = $ram;
        // vidlice: model + zdvih
        $vr = self::najdi('Vidlice', $v);
        if ($vr !== '') {
            $nm = self::zkrat('Vidlice', $vr);
            $t = 0;
            if (preg_match('#\s(\d{2,3})$#', $nm, $m)) {   // „Lefty Ocho Alloy 120“
                $t = (int) $m[1];
                $nm = trim((string) preg_replace('#\s+(Alloy|Carbon)$#i', '', trim(substr($nm, 0, -strlen($m[0])))));
            } elseif (preg_match('#\b(\d{2,3})\s*mm\b(?!\s*(?:offset|steerer|axle))#i', $vr, $m) && (int) $m[1] >= 60) {
                $t = (int) $m[1];
            }
            $nm = trim((string) preg_replace('#\s*\b\d{2,3}\s*mm\b#', '', $nm));
            if (!$t && $zz[0] && !preg_match('#carbon|rigid|pevn#i', $nm)) $t = $zz[0];
            $n['Vidlice'] = $nm . ($t && $t >= 40 ? ' · ' . $t . ' mm' : '');
        }
        // sada / přehazovačka: značka + skupina, bez doplňků
        foreach (['Sada' => ['Řazení', 'Sada', 'Skupina', 'Přehazovačka'], 'Přehazovačka' => ['Přehazovačka', 'Řazení']] as $l => $src) {
            foreach ($src as $k) if (!empty($v[$k])) { $n[$l] = self::cistitSkupinu(self::zkrat($l, (string) $v[$k])); break; }
            // bez značky („GRX Di2“) → doplnit značku z přehazovačky, klik, kazety nebo brzd
            if (!empty($n[$l]) && !preg_match('#^(' . self::ZNACKY . ')\\b#iu', $n[$l])) {
                foreach (['Přehazovačka', 'Řazení', 'Řadicí páky', 'Kliky', 'Kazeta', 'Brzdy', 'Brzdové páky'] as $k) {
                    if (!empty($v[$k]) && preg_match('#\\b(' . self::ZNACKY . ')\\b#iu', (string) $v[$k], $mb)) { $n[$l] = self::cistitSkupinu($mb[1] . ' ' . $n[$l]); break; }
                }
            }
        }
        $mot = self::najdi('Motor', $v);
        if ($mot !== '') $n['Motor'] = self::zkrat('Motor', $mot);
        $bat = self::najdi('Baterie', $v);
        if ($bat !== '') $n['Baterie'] = preg_match('#(\d{3,4})\s*Wh#i', $bat, $m) ? $m[1] . ' Wh' : self::zkrat('Baterie', $bat);
        $raf = self::najdi('Ráfky', $v);
        if ($raf !== '') {
            $r = trim((string) preg_replace('#,.*$#u', '', $raf));
            $r = trim((string) preg_replace('#\\b(Spline|One|Carbon|Alloy|Lightweight|Hi-Impact|tubeless|ready|rims?|double-wall|disc)\\b#iu', '', $r));
            $w = preg_split('#\\s+#u', trim((string) preg_replace('#\\s+#u', ' ', $r)));
            $n['Ráfky'] = str_replace('|', '/', implode(' ', array_slice($w, 0, 4)));
        }
        $p = (string) ($v['Převody'] ?? '');
        if ($p === '') $p = self::prevody($v);
        if ($p === '' && in_array($kat, ['Dětská', 'Odrážedla'], true)) $p = 'Bez převodů';
        if ($p !== '') $n['Převody'] = $p;
        return $n;
    }

    private static function cistitSkupinu(string $s): string
    {
        $s = (string) preg_replace('#\b(GS|SGS|SS|LinkGlide|T-Type|Shadow RD\+|wireless|electronic|Di2 electronic|\d{1,2}-speed|\d{1,2}s)\b#iu', '', $s);
        $s = (string) preg_replace('#\bSram\b#iu', 'SRAM', $s);
        return trim((string) preg_replace('#\s+#u', ' ', $s), " ,");
    }

    /** Hrubé zkrácení hodnoty pro dlaždici – kolega ji pak doladí. */
    public static function zkrat(string $l, string $v): string
    {
        $v = trim($v);
        if (in_array($l, ['Velikost'], true)) $v = str_replace('″', '"', $v);
        if (in_array($l, ['Věk', 'Výška'], true)) return $v;
        // „Shimano GRX 610, 12 rychlostí“ → část před první čárkou
        $c = mb_strpos($v, ',');
        if ($c !== false && $c > 2) $v = mb_substr($v, 0, $c);
        return $v;
    }

    public static function kategorieKola(array $crumbs): string
    {
        $n = array_map(fn($c) => mb_strtolower($c['nazev']), $crumbs);
        $has = fn(string $s) => (bool) array_filter($n, fn($x) => str_contains($x, $s));
        if ($has('odrážedl')) return 'Odrážedla';
        if ($has('dětsk')) return 'Dětská';
        if ($has('elektro')) {
            if ($has('gravel')) return 'Elektrokola – gravel';
            if ($has('celoodpruž')) return 'Elektrokola – celoodpružená';
            return 'Elektrokola – s pevným rámem';
        }
        if ($has('gravel')) return 'Gravel';
        if ($has('silnič')) return 'Silniční';
        if ($has('celoodpruž')) return 'Horská celoodpružená';
        if ($has('pevným')) return 'Horská s pevným rámem';
        return 'Ostatní';
    }

    public static function hezkaZnacka(string $brand, string $nazev): string
    {
        // v názvu je značka obvykle zapsaná hezky (Cannondale, Woom); jinak z velkých písmen jen první velké
        if ($brand !== '' && preg_match('/\b(' . preg_quote($brand, '/') . ')\b/iu', $nazev, $m) && $m[1] !== mb_strtolower($m[1])) {
            return mb_strlen($m[1]) <= 3 ? mb_strtoupper($m[1]) : $m[1];
        }
        return mb_strlen($brand) <= 3 ? $brand : mb_convert_case(mb_strtolower($brand), MB_CASE_TITLE);
    }

    /** Model z názvu: bez druhu zboží, značky, roku a kódu barvy. Kolega ho může přepsat. */
    public static function model(string $nazev, string $brand, string $typ): string
    {
        $s = ' ' . $nazev . ' ';
        $s = preg_replace('/^\s*(dětské\s+|dětská\s+)?(elektrokolo|kolo|odrážedlo|cyklistická\s+|helma|přilba|tretry|boty)(\s+\d{2}(,\d)?["″])?\s+/iu', ' ', $s);
        if ($brand !== '') $s = preg_replace('/\s' . preg_quote($brand, '/') . '\s/iu', ' ', $s, 1);
        $s = preg_replace('/\s(20[2-3]\d)\s/u', ' ', $s);
        if ($typ === 'kola' && strcasecmp($brand, 'Cannondale') === 0) $s = preg_replace('/\s[A-Z]{3}\s*$/u', ' ', $s);  // kód barvy (IBL, SBK…)
        return trim(preg_replace('/\s+/u', ' ', (string) $s));
    }
}
