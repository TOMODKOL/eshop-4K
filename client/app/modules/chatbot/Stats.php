<?php
declare(strict_types=1);

namespace App\Modules\Chatbot;

use App\Core\Config;
use App\Core\Db;

/**
 * Statistiky chatbota pro 4K Admin: co zákazníci chtějí, co hledají a nemáme, kdy píšou, co klikají a kolik to stojí.
 * Počítá se z chat_conversations a chat_messages (meta.tools = použité nástroje, role 'click' = klik na kartu zboží).
 */
final class Stats
{
    /** Témata podle slov v dotazech zákazníků (bez AI, zdarma). Jeden dotaz může patřit do víc témat. */
    public const TOPICS = [
        'Výběr a dostupnost zboží' => ['hledám', 'máte', 'skladem', 'doporuč', 'poradit', 'poraďte', 'chci koupit', 'jaký', 'jakou', 'jaké', 'který', 'kterou', 'cena', 'kolik stojí', 'dostupn'],
        'Velikosti'                => ['velikost', 'veliko', 'číslo bot', 'sedí', 'malé', 'velké', 'tabulk', 'rám', 'cm'],
        'Stav objednávky'          => ['objednávk', 'objednal', 'kdy přijde', 'kdy dorazí', 'zásilk', 'balík', 'sledování', 'odeslan', 'dorazil'],
        'Doprava a platba'         => ['doprav', 'poštovn', 'zásilkovn', 'gls', 'ppl', 'osobní odběr', 'platb', 'dobírk', 'splátk', 'essox', 'zdarma'],
        'Vrácení a výměna'         => ['vrát', 'vrác', 'výměn', 'vyměn', 'odstoup', 'peníze zpět'],
        'Reklamace'                => ['reklamac', 'reklamov', 'vada', 'vadn', 'rozbit', 'záruk', 'nefunguj', 'prasklý', 'praskl'],
        'Servis'                   => ['servis', 'oprav', 'seříz', 'výplet', 'centrov', 'vidlic', 'tlumič', 'brzd', 'odvzduš', 'prohlídk'],
        'Prodejna a otevírací doba' => ['otevř', 'otevír', 'zavř', 'prodejn', 'adres', 'kde jste', 'parkov', 'sobot'],
        'Poukazy a slevy'          => ['poukaz', 'sleva', 'slev', 'akce', 'kupón', 'kupon', 'black friday'],
    ];

    public static function data(int $days = 30): array
    {
        $from = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));
        $convs = Db::all('SELECT id, created_at, msg_count, handover, rating, tokens_in, tokens_out, page_url FROM chat_conversations WHERE created_at >= ?', [$from]);
        $msgs = Db::all("SELECT m.conversation_id, m.role, m.content, m.meta, m.created_at FROM chat_messages m
            JOIN chat_conversations c ON c.id = m.conversation_id WHERE c.created_at >= ? AND m.role IN ('user','bot','click') ORDER BY m.id", [$from]);

        // po dnech
        $perDay = [];
        for ($i = $days - 1; $i >= 0; $i--) $perDay[date('Y-m-d', strtotime("-$i days"))] = ['conv' => 0, 'msg' => 0];
        foreach ($convs as $c) { $d = substr((string) $c['created_at'], 0, 10); if (isset($perDay[$d])) $perDay[$d]['conv']++; }

        // po hodinách (zprávy zákazníků) + mimo otevírací dobu
        $hours = array_fill(0, 24, 0);
        $closed = 0; $userMsgs = 0;
        $topics = array_fill_keys(array_keys(self::TOPICS), 0);
        $other = 0;
        $searches = [];   // dotaz → [n, nenalezeno]
        $viewed = [];     // url → počet otevření detailu
        $clicks = [];     // url → [name, n]
        $orders = 0; $errors = 0; $converted = []; $czk = 0.0; $carts = 0; $pageReads = 0; $supplier = 0;

        foreach ($msgs as $m) {
            if ($m['role'] === 'user') {
                $userMsgs++;
                $t = strtotime((string) $m['created_at']);
                $hours[(int) date('G', $t)]++;
                if (!Bot::openNow($t)) $closed++;
                $txt = mb_strtolower((string) $m['content']);
                $hit = false;
                foreach (self::TOPICS as $topic => $words) {
                    foreach ($words as $w) if (str_contains($txt, $w)) { $topics[$topic]++; $hit = true; break; }
                }
                if (!$hit) $other++;
                continue;
            }
            $meta = $m['meta'] ? (json_decode((string) $m['meta'], true) ?: []) : [];
            if ($m['role'] === 'click') {
                $u = (string) $m['content'];
                $clicks[$u] ??= ['name' => (string) ($meta['name'] ?? $u), 'n' => 0, 'cart' => 0];
                $clicks[$u]['n']++;
                if (!empty($meta['cart'])) { $carts++; $clicks[$u]['cart']++; }
                $converted[$m['conversation_id']] = true;
                continue;
            }
            if (!empty($meta['error'])) $errors++;
            $czk += (float) ($meta['czk'] ?? 0);
            foreach ($meta['tools'] ?? [] as $t) {
                if ($t['tool'] === 'hledat_zbozi' && !empty($t['in']['dotaz'])) {
                    $q = mb_strtolower(trim((string) $t['in']['dotaz']));
                    $searches[$q] ??= ['n' => 0, 'empty' => 0];
                    $searches[$q]['n']++;
                    if (($t['n'] ?? null) === 0) $searches[$q]['empty']++;
                }
                if ($t['tool'] === 'detail_zbozi' && !empty($t['in']['url'])) {
                    $viewed[(string) $t['in']['url']] = ($viewed[(string) $t['in']['url']] ?? 0) + 1;
                }
                if ($t['tool'] === 'stav_objednavky') $orders++;
                if ($t['tool'] === 'nacist_stranku') $pageReads++;
                if ($t['tool'] === 'dostupnost_u_dodavatele') $supplier++;
            }
        }
        arsort($topics);
        uasort($searches, fn($a, $b) => $b['n'] <=> $a['n']);
        $missing = array_filter($searches, fn($s) => $s['empty'] > 0 && $s['empty'] === $s['n']);
        uasort($clicks, fn($a, $b) => $b['n'] <=> $a['n']);

        $n = count($convs);
        $rated = array_filter($convs, fn($c) => $c['rating'] !== null);
        return [
            'days' => $days,
            'conv' => $n,
            'userMsgs' => $userMsgs,
            'perConv' => $n ? round($userMsgs / $n, 1) : 0,
            'handover' => count(array_filter($convs, fn($c) => (int) $c['handover'] === 1)),
            'rated' => count($rated),
            'good' => count(array_filter($rated, fn($c) => (int) $c['rating'] > 0)),
            'closed' => $closed,
            'perDay' => $perDay,
            'hours' => $hours,
            'topics' => $topics,
            'other' => $other,
            'searches' => array_slice($searches, 0, 25, true),
            'missing' => array_slice($missing, 0, 25, true),
            'viewed' => $viewed,
            'clicks' => array_slice($clicks, 0, 15, true),
            'convWithClick' => count($converted),
            'orders' => $orders,
            'errors' => $errors,
            'carts' => $carts,
            'pageReads' => $pageReads,
            'supplier' => $supplier,
            'bad' => Db::all("SELECT b.id, b.conversation_id, b.content, b.created_at,
                (SELECT u.content FROM chat_messages u WHERE u.conversation_id = b.conversation_id AND u.role = 'user' AND u.id < b.id ORDER BY u.id DESC LIMIT 1) AS q
                FROM chat_messages b JOIN chat_conversations c ON c.id = b.conversation_id
                WHERE b.role = 'bot' AND b.rating = -1 AND c.created_at >= ? ORDER BY b.id DESC LIMIT 20", [$from]),
            'msgGood' => (int) Db::value("SELECT COUNT(*) FROM chat_messages m JOIN chat_conversations c ON c.id = m.conversation_id WHERE m.role = 'bot' AND m.rating = 1 AND c.created_at >= ?", [$from]),
            'msgBad' => (int) Db::value("SELECT COUNT(*) FROM chat_messages m JOIN chat_conversations c ON c.id = m.conversation_id WHERE m.role = 'bot' AND m.rating = -1 AND c.created_at >= ?", [$from]),
            'costCzk' => round($czk, 2),
            'costPerMsg' => $userMsgs ? round($czk / $userMsgs, 2) : 0,
        ];
    }
}
