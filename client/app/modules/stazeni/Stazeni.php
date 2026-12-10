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
