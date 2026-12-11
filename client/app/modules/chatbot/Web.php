<?php
declare(strict_types=1);

namespace App\Modules\Chatbot;

/**
 * Čtení živých stránek www.4kluciodkol.cz pro chatbota (obchodní podmínky, servis, kontakt…), jako „vyhledávání v živé verzi webu“ u Chetty.
 * Bere jen obsah stránky (bloky .userContent), bez stylů, skriptů a menu. Drží se hodinu v storage/cache.
 */
final class Web
{
    private const TTL = 3600;
    private const MAX = 30000;

    /** Stránky, které chatbot zná jménem (zdroj pod odpovědí). */
    public const PAGES = [
        'https://www.4kluciodkol.cz/obchodni-podminky/' => 'Obchodní podmínky',
        'https://www.4kluciodkol.cz/servis/' => 'Servis a ceník',
        'https://www.4kluciodkol.cz/kontakt/' => 'Kontakt',
        'https://www.4kluciodkol.cz/kdo-jsme/' => 'Kdo jsme',
        'https://www.4kluciodkol.cz/essox/' => 'Nákup na splátky',
        'https://www.4kluciodkol.cz/gdpr/' => 'Ochrana osobních údajů',
        'https://client.4kluciodkol.cz/vratky' => 'Vrácení, výměna a reklamace',
    ];

    /** Smí se stránka číst? Jen www.4kluciodkol.cz, ne zboží (to má detail_zbozi), košík ani účet. Vrací čistou adresu. */
    public static function allowed(string $url): ?string
    {
        $p = parse_url(trim($url));
        $host = strtolower((string) ($p['host'] ?? ''));
        if (!in_array($host, ['www.4kluciodkol.cz', '4kluciodkol.cz'], true)) return null;
        $path = '/' . trim((string) ($p['path'] ?? '/'), '/');
        if (preg_match('~-p\d+$|^/(objednat|ucet|muj-ucet|kosik|prihlaseni|registrace|hledat|services)~i', $path)) return null;
        return 'https://www.4kluciodkol.cz' . ($path === '/' ? '/' : $path . '/');
    }

    /** @return array{url:string, nazev:string, text:string}|null */
    public static function page(string $url): ?array
    {
        $u = self::allowed($url);
        if (!$u) return null;
        $dir = APP_ROOT . '/storage/cache';
        $file = $dir . '/web_' . md5($u) . '.json';
        if (is_file($file) && filemtime($file) > time() - self::TTL) {
            $c = json_decode((string) file_get_contents($file), true);
            if (is_array($c)) return $c ?: null;
        }
        $html = self::fetch($u);
        $res = $html === null ? null : ['url' => $u, 'nazev' => self::title($html), 'text' => self::text($html)];
        if ($res && $res['text'] === '') $res = null;
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        @file_put_contents($file, json_encode($res ?? [], JSON_UNESCAPED_UNICODE));
        return $res;
    }

    public static function title(string $html): string
    {
        return preg_match('~<title>(.*?)</title>~is', $html, $m) ? trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
    }

    /**
     * Celý popis zboží ze stránky produktu: záložky Popis, Specifikace, Tabulka velikostí (#PDTabsMaster).
     * Drží se 30 minut. null = stránka nejde načíst.
     */
    public static function productText(string $url): ?string
    {
        $u = \App\Modules\Vratky\Eshop::productUrl($url);
        if (!$u) return null;
        $dir = APP_ROOT . '/storage/cache';
        $file = $dir . '/web_pd_' . md5($u) . '.json';
        if (is_file($file) && filemtime($file) > time() - 1800) {
            $c = json_decode((string) file_get_contents($file), true);
            if (is_array($c)) return $c['t'] ?? null;
        }
        $html = self::fetch($u);
        $t = $html === null ? null : self::text($html, "//*[@id='PDTabsMaster']", 12000);
        if ($t === '') $t = null;
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        @file_put_contents($file, json_encode(['t' => $t], JSON_UNESCAPED_UNICODE));
        return $t;
    }

    /** Čistý text obsahu stránky s odstavci ($root = XPath části stránky, jinak bloky .userContent). Veřejné kvůli testům. */
    public static function text(string $html, ?string $root = null, int $max = self::MAX): string
    {
        $d = new \DOMDocument();
        libxml_use_internal_errors(true);
        $d->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOWARNING | LIBXML_NOERROR);
        libxml_clear_errors();
        $x = new \DOMXPath($d);
        foreach (iterator_to_array($x->query('//script|//style|//noscript|//svg|//iframe|//video')) as $n) $n->parentNode?->removeChild($n);
        $nodes = $root !== null ? $x->query($root) : null;
        if (!$nodes || $nodes->length === 0) $nodes = $x->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' userContent ')]");
        $parts = [];
        foreach ($nodes as $n) {
            $h = $d->saveHTML($n);
            $h = (string) preg_replace('~<(br|/p|/li|/h[1-6]|/tr|/div|/section|/dt|/dd)[^>]*>~i', "\n", $h);
            $h = (string) preg_replace('~<li[^>]*>~i', '- ', $h);
            $h = (string) preg_replace('~</(span|td|th|strong|b|em|a|label|button)>~i', '$0 ', $h);   // „kontrola 1 650 Kč“, ne „kontrola1 650 Kč“
            $t = html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $lines = array_filter(array_map(fn($l) => trim((string) preg_replace('/[ \t\x{a0}]+/u', ' ', $l)), explode("\n", $t)), fn($l) => $l !== '');
            $t = implode("\n", $lines);
            if (mb_strlen($t) > 80) $parts[] = $t;
        }
        return mb_substr(implode("\n\n", $parts), 0, $max);
    }

    private static function fetch(string $url): ?string
    {
        if (!function_exists('curl_init')) return null;
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 3,
            CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 10, CURLOPT_ENCODING => '', CURLOPT_USERAGENT => 'client.4kluciodkol.cz (chatbot)']);
        $b = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return is_string($b) && $code === 200 ? $b : null;
    }
}
