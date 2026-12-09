<?php
declare(strict_types=1);

namespace App\Modules\Ukoly;

/**
 * Nástěnka úkolů Otíka (jen pro správce). Data posílá každých 5 minut skript D:\Pomocnik\stav-ukoly.ps1 na KANCL
 * (POST /api/sync/ukoly): otevřené úkoly v Todoistu, faktury dnes, stav bank, úlohy pomocníka.
 */
final class Ukoly
{
    public static function file(): string { return APP_ROOT . '/storage/ukoly/data.json'; }

    public static function data(): ?array
    {
        $f = self::file();
        if (!is_file($f)) return null;
        $d = json_decode((string) file_get_contents($f), true);
        return is_array($d) ? $d : null;
    }

    public static function save(array $d): array
    {
        if (!isset($d['vytvoreno'], $d['faktury'], $d['banky'])) return ['ok' => false, 'error' => 'chybí vytvoreno, faktury nebo banky'];
        $d['prijato'] = date('c');
        $dir = dirname(self::file());
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $tmp = self::file() . '.tmp';
        file_put_contents($tmp, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        rename($tmp, self::file());
        return ['ok' => true, 'ukolu' => count($d['todoist'] ?? [])];
    }

    /** Kolik věcí čeká na Tomáše (úkoly s termínem dnes nebo dřív a bez termínu) – pro dlaždici na rozcestníku. */
    public static function cekaNaVas(?array $d): int
    {
        if (!$d) return 0;
        $dnes = date('Y-m-d');
        return count(array_filter($d['todoist'] ?? [], fn($t) => ($t['termin'] ?? '') === '' || $t['termin'] <= $dnes));
    }
}
