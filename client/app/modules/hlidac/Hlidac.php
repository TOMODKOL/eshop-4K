<?php
declare(strict_types=1);

namespace App\Modules\Hlidac;

use App\Core\Db;

/**
 * Hlídač novinek a cen. Data (novinky ve feedech a změny Prodejní) připravuje každé ráno
 * D:\Pomocnik\hlidac\hlidac.ps1 na KANCL a posílá je sem (POST /api/sync/hlidac).
 * Volby kolegů (Na web / Jen opravit / Nechat), přecenění a stav zpracování jsou v databázi Clientu.
 */
final class Hlidac
{
    public const VOLBY = ['web' => 'Na web', 'opravit' => 'Jen opravit', 'nechat' => 'Nechat'];
    public const STAVY = ['rozpracovano', 'hotovo', 'problem'];

    public static function file(): string { return APP_ROOT . '/storage/hlidac/data.json'; }

    // požadavek na zpracování výběru (tlačítko v Hlídači) – vyzvedne ho pomocník na KANCL a spustí Otíka
    public static function pozadavekFile(): string { return APP_ROOT . '/storage/hlidac/pozadavek.json'; }
    public static function pozadavek(): ?array
    {
        $f = self::pozadavekFile();
        if (!is_file($f)) return null;
        $d = json_decode((string) file_get_contents($f), true);
        return is_array($d) ? $d : null;
    }
    public static function setPozadavek(?array $d): void
    {
        $f = self::pozadavekFile();
        if ($d === null) { if (is_file($f)) @unlink($f); return; }
        if (!is_dir(dirname($f))) @mkdir(dirname($f), 0775, true);
        file_put_contents($f, json_encode($d, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    /** Id záznamu: stejné jako na dřívější stránce v Claudovi (nepísmenné znaky → _). */
    public static function sid(string $k): string
    {
        return substr((string) preg_replace('/[^A-Za-z0-9_-]/', '_', $k), 0, 140);
    }

    public static function data(): ?array
    {
        $f = self::file();
        if (!is_file($f)) return null;
        $d = json_decode((string) file_get_contents($f), true);
        return is_array($d) ? $d : null;
    }

    public static function saveData(array $d): array
    {
        if (!isset($d['novinky'], $d['zmeny']) || !is_array($d['novinky']) || !is_array($d['zmeny'])) {
            return ['ok' => false, 'error' => 'chybí novinky nebo zmeny'];
        }
        $dir = dirname(self::file());
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $tmp = self::file() . '.tmp';
        file_put_contents($tmp, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        rename($tmp, self::file());
        return ['ok' => true, 'novinky' => count($d['novinky']), 'zmeny' => count($d['zmeny'])];
    }

    private static function map(string $sql): array
    {
        $o = [];
        foreach (Db::all($sql) as $r) $o[$r['id']] = $r;
        return $o;
    }
    public static function volby(): array { return self::map('SELECT * FROM hlidac_volby'); }
    public static function preceneno(): array { return self::map('SELECT * FROM hlidac_preceneno'); }
    public static function zpracovani(): array { return self::map('SELECT * FROM hlidac_zpracovani'); }

    /** Uloží volbu ('' = zrušit). $x = novinka z dat (kvůli názvu a značce). */
    public static function setVolba(string $k, string $v, ?array $x, string $kdo, ?string $kdy = null): void
    {
        $id = self::sid($k);
        Db::exec('DELETE FROM hlidac_volby WHERE id = ?', [$id]);
        if (!isset(self::VOLBY[$v])) return;
        Db::insert('hlidac_volby', ['id' => $id, 'k' => $k, 'v' => $v, 'z' => (string) ($x['z'] ?? ''), 'zn' => (string) ($x['zn'] ?? ''),
            'n' => mb_substr((string) ($x['n'] ?? ''), 0, 500), 'kdo' => $kdo, 'kdy' => $kdy ?? Db::now()]);
    }

    public static function setPreceneno(string $id, bool $ok, string $kdo, ?string $kdy = null): void
    {
        $id = self::sid($id);
        Db::exec('DELETE FROM hlidac_preceneno WHERE id = ?', [$id]);
        if ($ok) Db::insert('hlidac_preceneno', ['id' => $id, 'kdo' => $kdo, 'kdy' => $kdy ?? Db::now()]);
    }

    /** Stav zpracování od Otíka: {id|k, stav, kdo, pozn, karta, url}. */
    public static function setZpracovani(array $z): bool
    {
        $id = self::sid((string) ($z['id'] ?? $z['k'] ?? ''));
        $stav = (string) ($z['stav'] ?? '');
        if ($id === '' || !in_array($stav, self::STAVY, true)) return false;
        Db::exec('DELETE FROM hlidac_zpracovani WHERE id = ?', [$id]);
        Db::insert('hlidac_zpracovani', ['id' => $id, 'stav' => $stav, 'kdo' => mb_substr((string) ($z['kdo'] ?? ''), 0, 100),
            'pozn' => mb_substr((string) ($z['pozn'] ?? ''), 0, 4000), 'karta' => mb_substr((string) ($z['karta'] ?? ''), 0, 20),
            'url' => mb_substr((string) ($z['url'] ?? ''), 0, 500), 'kdy' => self::dt($z['kdy'] ?? null)]);
        return true;
    }

    /** Výběr ke zpracování pro Otíka: volby Na web / Jen opravit, které ještě nejsou hotové, s údaji z feedu. */
    public static function vyber(): array
    {
        $data = self::data();
        $byId = [];
        foreach ($data['novinky'] ?? [] as $x) $byId[self::sid((string) $x['k'])] = $x;
        $zpr = self::zpracovani();
        $out = [];
        foreach (self::volby() as $id => $v) {
            if ($v['v'] === 'nechat') continue;
            $z = $zpr[$id] ?? null;
            if ($z && $z['stav'] === 'hotovo') continue;
            $out[] = ['id' => $id, 'k' => $v['k'], 'v' => $v['v'], 'kdo' => $v['kdo'], 'kdy' => $v['kdy'],
                'stav' => $z['stav'] ?? '', 'novinka' => $byId[$id] ?? ['k' => $v['k'], 'z' => $v['z'], 'zn' => $v['zn'], 'n' => $v['n']]];
        }
        return $out;
    }

    public static function dt(mixed $s): string
    {
        $t = is_string($s) && $s !== '' ? strtotime($s) : false;
        return date('Y-m-d H:i:s', $t ?: time());
    }
}
