<?php
declare(strict_types=1);

namespace App\Core;

/** Vytvoření tabulek. MySQL schéma, pro SQLite (zkoušení na počítači) se převede. */
final class Installer
{
    public static function schema(string $driver): string
    {
        $sql = (string) file_get_contents(APP_ROOT . '/sql/mysql.sql');
        return $driver === 'sqlite' ? self::toSqlite($sql) : $sql;
    }

    private static function toSqlite(string $sql): string
    {
        $sql = preg_replace('/^--.*$/m', '', $sql);
        $sql = preg_replace('/UNIQUE KEY \w+ \(/', 'UNIQUE (', $sql);
        $sql = preg_replace('/INT UNSIGNED AUTO_INCREMENT PRIMARY KEY/', 'INTEGER PRIMARY KEY AUTOINCREMENT', $sql);
        $sql = preg_replace('/\) ENGINE=InnoDB[^;]*;/', ');', $sql);
        $sql = preg_replace('/,\s*KEY \w+ \([^)]*\)/', '', $sql);
        $sql = preg_replace('/CONSTRAINT \w+ FOREIGN KEY/', 'FOREIGN KEY', $sql);
        return str_replace(['INT UNSIGNED', 'TINYINT(1)'], ['INTEGER', 'INTEGER'], $sql);
    }

    public static function run(): void
    {
        $pdo = Db::pdo();
        $pdo->exec(self::schema((string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME)));
    }

    /** Doplnění sloupců do už nainstalované databáze (na Forpsi). Značka v storage/ zajistí, že se to spustí jen jednou. */
    public const SCHEMA = 23;

    /** Tabulka plateb kartou (GP webpay) z sql/mysql.sql – pro doplnění do už nainstalované databáze. */
    public static function cardPaymentsSql(): string
    {
        return self::tableSql('card_payments');
    }

    /** CREATE TABLE jedné tabulky z sql/mysql.sql – pro doplnění do už nainstalované databáze. */
    public static function tableSql(string $table): string
    {
        $sql = (string) file_get_contents(APP_ROOT . '/sql/mysql.sql');
        if (!preg_match('/CREATE TABLE IF NOT EXISTS ' . preg_quote($table, '/') . ' \(.*?\) ENGINE=InnoDB[^;]*;/s', $sql, $m)) throw new \RuntimeException('Chybí ' . $table . ' v mysql.sql');
        return (string) Db::pdo()->getAttribute(\PDO::ATTR_DRIVER_NAME) === 'sqlite' ? self::toSqlite($m[0]) : $m[0];
    }
    public static function migrate(): void
    {
        $mark = APP_ROOT . '/storage/schema_v' . self::SCHEMA;
        if (is_file($mark) || !self::installed()) return;
        $cols = [
            "ALTER TABLE returns ADD COLUMN pohoda_state VARCHAR(20) NOT NULL DEFAULT ''",
            'ALTER TABLE returns ADD COLUMN pohoda_no VARCHAR(120) NULL',
            'ALTER TABLE return_lines ADD COLUMN pohoda_no VARCHAR(20) NULL',
            "ALTER TABLE return_lines ADD COLUMN pohoda_status VARCHAR(60) NOT NULL DEFAULT ''",
            "ALTER TABLE returns ADD COLUMN pohoda_status VARCHAR(60) NOT NULL DEFAULT ''",
            'ALTER TABLE returns ADD COLUMN pohoda_error TEXT NULL',
            'ALTER TABLE returns ADD COLUMN notify_pending TINYINT(1) NOT NULL DEFAULT 0',
            // v3: doklady k vratkám v Pohodě (opravný daňový doklad / faktura), vrácení dopravy
            'ALTER TABLE returns ADD COLUMN ship_refund DECIMAL(12,2) NOT NULL DEFAULT 0',
            "ALTER TABLE returns ADD COLUMN doc_state VARCHAR(20) NOT NULL DEFAULT ''",
            "ALTER TABLE returns ADD COLUMN doc_type VARCHAR(20) NOT NULL DEFAULT ''",
            'ALTER TABLE returns ADD COLUMN doc_no VARCHAR(30) NULL',
            'ALTER TABLE returns ADD COLUMN doc_error TEXT NULL',
            "ALTER TABLE return_lines ADD COLUMN new_code VARCHAR(60) NOT NULL DEFAULT ''",
            // v4: doprava, když zbytek objednávky po vrácení klesne pod hranici dopravy zdarma
            'ALTER TABLE returns ADD COLUMN ship_charge DECIMAL(12,2) NOT NULL DEFAULT 0',
            // v5: ID zásoby z Pohody → výběr velikosti stejný jako na e-shopu
            'ALTER TABLE order_items ADD COLUMN stock_id INT UNSIGNED NULL',
            // v6: výměna za jiné zboží (rozdíl v ceně, doplatek převodem / na dobírku)
            'ALTER TABLE returns ADD COLUMN swap_diff DECIMAL(12,2) NOT NULL DEFAULT 0',
            "ALTER TABLE returns ADD COLUMN pay_method VARCHAR(20) NOT NULL DEFAULT ''",
            'ALTER TABLE returns ADD COLUMN cod_fee DECIMAL(12,2) NOT NULL DEFAULT 0',
            "ALTER TABLE return_lines ADD COLUMN new_name VARCHAR(255) NOT NULL DEFAULT ''",
            'ALTER TABLE return_lines ADD COLUMN new_price DECIMAL(12,2) NULL',
            "ALTER TABLE return_lines ADD COLUMN new_url VARCHAR(500) NOT NULL DEFAULT ''",
            // v7: počet kusů nového zboží (0 = stejně jako vracené)
            'ALTER TABLE return_lines ADD COLUMN new_qty INT NOT NULL DEFAULT 0',
            // v8: číslo balíku z poznámky faktury a datum převzetí (lhůta 14 dní od převzetí)
            "ALTER TABLE orders ADD COLUMN parcel_carrier VARCHAR(10) NOT NULL DEFAULT ''",
            "ALTER TABLE orders ADD COLUMN parcel_no VARCHAR(40) NOT NULL DEFAULT ''",
            'ALTER TABLE orders ADD COLUMN delivered_date DATE NULL',
            'ALTER TABLE orders ADD COLUMN tracking_checked_at DATETIME NULL',
            // v9: výměna → přijatá objednávka 991… v Pohodě (číslo dává Client), doplatek převodem → zálohová faktura 2608…
            'ALTER TABLE returns ADD COLUMN xorder_no VARCHAR(20) NULL',
            "ALTER TABLE returns ADD COLUMN xorder_state VARCHAR(10) NOT NULL DEFAULT ''",
            'ALTER TABLE returns ADD COLUMN xorder_error TEXT NULL',
            'ALTER TABLE returns ADD COLUMN zf_no VARCHAR(20) NULL',
            'ALTER TABLE returns ADD COLUMN zf_paid TINYINT(1) NOT NULL DEFAULT 0',
            // v10: připomínky – zboží neodesláno (7 dní zákazníkovi, 14 dní prodejně), doplatek po splatnosti (3 dny)
            'ALTER TABLE returns ADD COLUMN zf_at DATETIME NULL',
            'ALTER TABLE returns ADD COLUMN reminded_at DATETIME NULL',
            'ALTER TABLE returns ADD COLUMN stale_alerted_at DATETIME NULL',
            'ALTER TABLE returns ADD COLUMN pay_reminded_at DATETIME NULL',
            // v11: automatizace – sledování zpětné zásilky Zásilkovny, opakované vytvoření kódu, kontrola zboží jedním klikem
            'ALTER TABLE returns ADD COLUMN packeta_checked_at DATETIME NULL',
            'ALTER TABLE returns ADD COLUMN packeta_tries INT NOT NULL DEFAULT 0',
            'ALTER TABLE returns ADD COLUMN checked_at DATETIME NULL',
            'ALTER TABLE returns ADD COLUMN check_mail_at DATETIME NULL',
            // v12: doplatek kartou přes GP webpay
            self::cardPaymentsSql(),
            // v15: e-mail zákazníkovi s dobropisem (PDF z Pohody)
            'ALTER TABLE returns ADD COLUMN doc_mailed_at DATETIME NULL',
            // v16: datum přijaté objednávky z Pohody (Vánoce 2026: vrácení do 15. 1. podle data objednávky)
            'ALTER TABLE orders ADD COLUMN order_date DATE NULL',
            // v17: doprava k zákazníkovi z faktury (vrácení dopravy při odstoupení od celé objednávky)
            "ALTER TABLE orders ADD COLUMN shipping_name VARCHAR(190) NOT NULL DEFAULT ''",
            'ALTER TABLE orders ADD COLUMN shipping_paid DECIMAL(12,2) NOT NULL DEFAULT 0',
            // v18: 4K Admin – přístup kolegů po modulech (stávající kolegové mají Vratky)
            "ALTER TABLE users ADD COLUMN modules VARCHAR(255) NOT NULL DEFAULT 'vratky'",
            // v19: modul Hlídač novinek a cen
            self::tableSql('hlidac_volby'),
            self::tableSql('hlidac_preceneno'),
            self::tableSql('hlidac_zpracovani'),
            // v20: modul Cenovky
            self::tableSql('cenovky_sady'),
            self::tableSql('cenovky_schemata'),
            // v21: pozvánka e-mailem – kolega si heslo nastaví sám
            'ALTER TABLE users ADD COLUMN invite_hash VARCHAR(64) NULL',
            'ALTER TABLE users ADD COLUMN invite_expires DATETIME NULL',
            // v22: zpětná zásilka leží na pobočce Zásilkovny (dlaždice „Na pobočce – vyzvednout“)
            'ALTER TABLE returns ADD COLUMN packeta_branch_at DATETIME NULL',
            'ALTER TABLE returns ADD COLUMN packeta_branch VARCHAR(160) NULL',
            // v23: modul Chatbot (rozhovory na e-shopu, nastavení a znalosti, hodnocení odpovědí, zboží u dodavatelů)
            self::tableSql('chat_conversations'),
            self::tableSql('chat_messages'),
            self::tableSql('chat_settings'),
            'ALTER TABLE chat_messages ADD COLUMN rating TINYINT NULL',
            self::tableSql('supplier_items'),
        ];
        foreach ($cols as $sql) {
            try { Db::exec($sql); } catch (\Throwable $e) {
                if (!preg_match('/duplicate|already exists/i', $e->getMessage())) throw $e;
            }
        }
        // v13/v14 (v14 = znovu, na serveru chyběla pravidla dopravy kvůli chybě v nasad-client.ps1): poštovné za vrácení se neodečítá, když si zákazník nechá zboží aspoň za hranici dopravy zdarma
        if (class_exists(\App\Modules\Vratky\Service::class)) \App\Modules\Vratky\Service::recheckPostage();
        // v15: starší dobropisy (do 26. 11. 2026 15:40) posílala prodejna ručně z Pohody → znovu neposílat
        Db::exec("UPDATE returns SET doc_mailed_at = ? WHERE doc_type = 'odd' AND doc_state = 'hotovo' AND doc_mailed_at IS NULL
            AND id NOT IN (SELECT return_id FROM return_events WHERE note LIKE '%vystaven v Pohodě.%' AND created_at >= '2026-11-26 15:40:00')", [Db::now()]);
        @file_put_contents($mark, date('c'));
    }

    public static function installed(): bool
    {
        try { Db::value('SELECT COUNT(*) FROM users'); return true; } catch (\Throwable) { return false; }
    }

    public static function hasUsers(): bool
    {
        return self::installed() && (int) Db::value('SELECT COUNT(*) FROM users') > 0;
    }
}
