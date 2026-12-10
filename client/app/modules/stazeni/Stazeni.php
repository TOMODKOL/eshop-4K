<?php
declare(strict_types=1);

namespace App\Modules\Stazeni;

/** Ke stažení: rejstřík návodů a prohlášení o shodě (posílá pomocník na KANCL), obchodní podmínky k tisku. */
final class Stazeni
{
    private static function dir(): string
    {
        $d = APP_ROOT . '/storage/stazeni';
        if (!is_dir($d)) @mkdir($d, 0775, true);
        return $d;
    }

    /** Rejstřík návodů jako surový JSON (pro prohlížeč), nebo null. */
    public static function navodyJson(): ?string
    {
        $f = self::dir() . '/navody.json';
        return is_file($f) ? (string) file_get_contents($f) : null;
    }

    /** Uloží rejstřík z KANCL (navody-index.ps1). */
    public static function saveNavody(array $d): array
    {
        if (!isset($d['vytvoreno'], $d['polozky'], $d['dok']) || !is_array($d['polozky'])) return ['ok' => false, 'error' => 'chybí vytvoreno/polozky/dok'];
        $d['prijato'] = date('c');
        $f = self::dir() . '/navody.json';
        $tmp = $f . '.tmp';
        file_put_contents($tmp, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        rename($tmp, $f);
        return ['ok' => true, 'polozek' => count($d['polozky'])];
    }

    public const PDF_WEB = 'https://cdn.4kluciodkol.cz/data/user-content/Obr%C3%A1zky/Eshop/Navody/pdf/';

    private static function readJson(string $name): array
    {
        $f = self::dir() . '/' . $name;
        $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        return is_array($d) ? $d : [];
    }
    private static function writeJson(string $name, array $d): void
    {
        $f = self::dir() . '/' . $name;
        file_put_contents($f . '.tmp', json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        rename($f . '.tmp', $f);
    }

    /** Veřejná adresa PDF na FTP e-shopu. */
    public static function pdfUrl(string $soubor): string
    {
        return self::PDF_WEB . implode('/', array_map('rawurlencode', explode('/', $soubor)));
    }

    /** Je soubor v rejstříku jako „zatím jen v OneDrivu“ (ftp:…)? */
    public static function jeVRejstriku(string $soubor): bool
    {
        $d = json_decode((string) self::navodyJson(), true);
        return is_array($d) && in_array('ftp:' . $soubor, (array) ($d['dok'] ?? []), true);
    }

    /** Adresa, když už je soubor na webu (nahrál ho pomocník), jinak null. */
    public static function hotovo(string $soubor): ?string
    {
        return isset(self::readJson('hotove.json')[$soubor]) ? self::pdfUrl($soubor) : null;
    }

    /** Požadavek pro pomocníka: nahrát soubor z OneDrivu na web. */
    public static function vyzadat(string $soubor): void
    {
        $q = self::readJson('fronta.json');
        $q[$soubor] ??= date('c');
        self::writeJson('fronta.json', $q);
    }

    public static function fronta(): array
    {
        return array_keys(self::readJson('fronta.json'));
    }

    /** Pomocník hlásí nahrané soubory. */
    public static function nahrano(array $soubory): int
    {
        $h = self::readJson('hotove.json'); $q = self::readJson('fronta.json'); $n = 0;
        foreach ($soubory as $s) { $s = (string) $s; if ($s === '') continue; $h[$s] = date('c'); unset($q[$s]); $n++; }
        self::writeJson('hotove.json', $h); self::writeJson('fronta.json', $q);
        return $n;
    }

    /** Ceník servisu z e-shopu (CSV, které každou hodinu obnovuje pomocník z Pohody). [skupiny, cas] nebo null. */
    public static function cenikServisu(): ?array
    {
        $f = self::dir() . '/servis-cenik.csv';
        if (!is_file($f) || filemtime($f) < time() - 1800) {
            $ch = curl_init('https://www.4kluciodkol.cz/data/user-content/Obr%C3%A1zky/Eshop/Servis/servis-cenik.csv?t=' . time());
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 20, CURLOPT_USERAGENT => '4K Admin']);
            $csv = curl_exec($ch);
            $ok = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200;
            curl_close($ch);
            if ($ok && is_string($csv) && str_contains($csv, 'Skupina')) file_put_contents($f, $csv);
        }
        if (!is_file($f)) return null;
        $fp = fopen($f, 'r');
        $h = fgetcsv($fp, 0, ';', '"', '');
        if (!$h) return null;
        $h[0] = trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h[0]), '"');
        $ix = array_flip($h);
        $sk = [];
        while (($r = fgetcsv($fp, 0, ';', '"', '')) !== false) {
            $c = (float) str_replace(',', '.', (string) ($r[$ix['Cena']] ?? ''));
            $n = trim((string) ($r[$ix['Nazev']] ?? ''));
            if ($n === '' || $c <= 0) continue;
            $s = (string) ($r[$ix['Skupina']] ?? '');
            $sk[$s] ??= ['n' => $s, 'p' => (string) ($r[$ix['Popis']] ?? ''), 'i' => []];
            $sk[$s]['i'][] = ['n' => $n, 'c' => $c, 'j' => (string) ($r[$ix['Jednotka']] ?? '')];
        }
        fclose($fp);
        return $sk ? [array_values($sk), filemtime($f)] : null;
    }

    /** Obchodní podmínky z e-shopu (blok .k4-op i se stylem), hodinu v mezipaměti. Vrací [html, cas] nebo null. */
    public static function obchodniPodminky(bool $znovu = false): ?array
    {
        $f = self::dir() . '/op.html';
        if (!$znovu && is_file($f) && filemtime($f) > time() - 3600) return [(string) file_get_contents($f), filemtime($f)];
        $ch = curl_init('https://www.4kluciodkol.cz/obchodni-podminky/');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 20, CURLOPT_USERAGENT => '4K Admin']);
        $h = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $blok = null;
        if (is_string($h) && $code === 200) {
            $i = strpos($h, '<div class="k4-op">');
            $e = $i !== false ? strpos($h, '</article>', $i) : false;
            if ($i !== false && $e !== false) {
                $s = strrpos(substr($h, 0, $i), '<style>');
                $blok = ($s !== false && $i - $s < 20000 ? substr($h, $s, $i - $s) : '') . substr($h, $i, $e - $i);
                // odkazy na e-shop ponechat absolutní
                $blok = str_replace(['href="//', 'src="//'], ['href="https://', 'src="https://'], $blok);
            }
        }
        if ($blok !== null) { file_put_contents($f, $blok); return [$blok, time()]; }
        return is_file($f) ? [(string) file_get_contents($f), filemtime($f)] : null;
    }
}
