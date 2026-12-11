<?php
declare(strict_types=1);

namespace App\Modules\Chatbot;

use App\Core\Db;

/**
 * Zboží ve feedech dodavatelů (Aspire, BikeBrothers, Schindler, Levelsport…) pro chatbota: „u dodavatele je, dorazí za X dní“.
 * Data posílá každé ráno pomocník na KANCL (deploy/dodavatele-client.ps1 → POST /api/sync/dodavatele). Ceny dodavatelů se zákazníkům neříkají.
 */
final class Suppliers
{
    /** Nahradí celý seznam. $items = [{zdroj, kod, ean, nazev, vyrobce, sklad, dny}] */
    public static function replace(array $items): int
    {
        $rows = [];
        foreach ($items as $i) {
            if (!is_array($i)) continue;
            $nazev = trim((string) ($i['nazev'] ?? ''));
            if ($nazev === '') continue;
            $vyr = trim((string) ($i['vyrobce'] ?? ''));
            $kod = trim((string) ($i['kod'] ?? ''));
            $ean = preg_replace('/\D/', '', (string) ($i['ean'] ?? '')) ?? '';
            $rows[] = ['zdroj' => mb_substr(trim((string) ($i['zdroj'] ?? '')), 0, 40), 'kod' => mb_substr($kod, 0, 80), 'ean' => substr($ean, 0, 20),
                'nazev' => mb_substr($nazev, 0, 255), 'vyrobce' => mb_substr($vyr, 0, 120), 'sklad' => max(0, (int) ($i['sklad'] ?? 0)),
                'dny' => isset($i['dny']) && $i['dny'] !== '' && $i['dny'] !== null ? (int) $i['dny'] : null,
                'hledat' => mb_substr(self::norm($vyr . ' ' . $nazev . ' ' . $kod . ' ' . $ean), 0, 600)];
        }
        Db::tx(function () use ($rows) {
            Db::exec('DELETE FROM supplier_items');
            // po 300 řádcích v jednom INSERT – desítky tisíc položek musí na Forpsi projít rychle
            $cols = ['zdroj', 'kod', 'ean', 'nazev', 'vyrobce', 'sklad', 'dny', 'hledat'];
            foreach (array_chunk($rows, 300) as $chunk) {
                $sql = 'INSERT INTO supplier_items (' . implode(',', $cols) . ') VALUES '
                    . implode(',', array_fill(0, count($chunk), '(' . implode(',', array_fill(0, count($cols), '?')) . ')'));
                $p = [];
                foreach ($chunk as $r) foreach ($cols as $c) $p[] = $r[$c];
                Db::exec($sql, $p);
            }
        });
        return count($rows);
    }

    /** Hledání: všechna slova dotazu musí být v názvu, výrobci, kódu nebo EAN. Skladem u dodavatele napřed. */
    public static function search(string $q, int $max = 10): array
    {
        $words = array_values(array_filter(preg_split('/\s+/', self::norm($q)) ?: [], fn($w) => mb_strlen($w) >= 2));
        if (!$words) return [];
        $words = array_slice($words, 0, 6);
        $where = implode(' AND ', array_fill(0, count($words), 'hledat LIKE ?'));
        return Db::all("SELECT zdroj, nazev, vyrobce, kod, ean, sklad, dny FROM supplier_items WHERE $where ORDER BY (sklad > 0) DESC, nazev LIMIT " . (int) $max,
            array_map(fn($w) => '%' . $w . '%', $words));
    }

    public static function count(): int
    {
        try { return (int) Db::value('SELECT COUNT(*) FROM supplier_items'); } catch (\Throwable) { return 0; }
    }

    /** Malá písmena bez diakritiky – hledání „pláště“ najde i „plaste“. */
    public static function norm(string $s): string
    {
        $s = mb_strtolower($s);
        $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $t === false ? $s : $t));
    }
}
