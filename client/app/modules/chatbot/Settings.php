<?php
declare(strict_types=1);

namespace App\Modules\Chatbot;

use App\Core\Db;

/** Nastavení chatbota, které mění kolegové v 4K Admin (pozdrav, rychlé dotazy, znalosti). Výchozí hodnoty jsou tady a v znalosti.md. */
final class Settings
{
    public const DEFAULTS = [
        'enabled'  => '1',
        'title'    => 'Poradíme vám',
        'greeting' => "Dobrý den, jsem online pomocník 4 KLUCI OD KOL. Poradím s výběrem zboží, velikostí, dopravou, vrácením nebo servisem. Na co se chcete zeptat?",
        'quick'    => "Kde je moje objednávka?\nKolik stojí doprava?\nJak vrátit nebo vyměnit zboží?\nPoradíte mi s velikostí?\nChci objednat servis",
        'knowledge' => '',   // prázdné = app/modules/chatbot/znalosti.md
    ];

    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = self::DEFAULTS;
            try {
                foreach (Db::all('SELECT k, v FROM chat_settings') as $r) if (array_key_exists($r['k'], self::DEFAULTS)) self::$cache[$r['k']] = (string) $r['v'];
            } catch (\Throwable) { /* tabulka ještě není – výchozí hodnoty */ }
        }
        return self::$cache;
    }

    public static function get(string $k): string { return (string) (self::all()[$k] ?? ''); }

    public static function set(string $k, string $v, string $by): void
    {
        if (!array_key_exists($k, self::DEFAULTS)) return;
        $v = str_replace("\r\n", "\n", $v);
        if (Db::value('SELECT COUNT(*) FROM chat_settings WHERE k = ?', [$k])) {
            Db::exec('UPDATE chat_settings SET v = ?, updated_by = ?, updated_at = ? WHERE k = ?', [$v, $by, Db::now(), $k]);
        } else {
            Db::insert('chat_settings', ['k' => $k, 'v' => $v, 'updated_by' => $by, 'updated_at' => Db::now()]);
        }
        self::$cache = null;
    }

    public static function defaultKnowledge(): string
    {
        return (string) @file_get_contents(__DIR__ . '/znalosti.md');
    }

    public static function knowledge(): string
    {
        $k = trim(self::get('knowledge'));
        return $k !== '' ? $k : self::defaultKnowledge();
    }

    /** @return list<string> */
    public static function quick(): array
    {
        return array_values(array_filter(array_map('trim', explode("\n", self::get('quick'))), fn($q) => $q !== '' && mb_strlen($q) <= 80));
    }

    public static function enabled(): bool { return self::get('enabled') === '1'; }

    /** Kdo a kdy naposled měnil znalosti (pro administraci). */
    public static function knowledgeInfo(): ?array
    {
        try { return Db::one("SELECT updated_by, updated_at FROM chat_settings WHERE k = 'knowledge'"); } catch (\Throwable) { return null; }
    }
}
