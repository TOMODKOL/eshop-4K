<?php
declare(strict_types=1);

namespace App\Modules\Chatbot;

use App\Core\Config;
use App\Core\Db;
use App\Core\Mailer;
use App\Core\View;
use App\Modules\Vratky\Eshop;
use App\Modules\Vratky\Service;

/**
 * Online pomocník na e-shopu 4kluciodkol.cz (jako chetty.ai): odpovídá z naší znalostní báze, hledá zboží na e-shopu,
 * zjistí velikosti a dostupnost, stav objednávky (číslo + e-mail) a když neví, předá dotaz kolegům e-mailem na eshop@.
 * Mozek je Claude API s nástroji (tool use). Historie se bere z databáze, ne od prohlížeče – zákazník nemůže podstrčit odpovědi.
 */
final class Bot
{
    private const HISTORY = 20;       // kolik posledních zpráv jde do API
    private const TOOL_ROUNDS = 5;    // nejvýš tolik kol s nástroji na jednu odpověď
    private const MAX_TOKENS = 1200;

    /** Karty zboží z nástrojů v tomto kole: url → {name, url, image, price, avail}. */
    private array $products = [];
    /** Stránky webu, ze kterých pomocník v tomto kole četl: url → název (odkaz „Zdroj“). */
    private array $sources = [];
    private array $conv;
    private array $page;
    /** Co se v kole dělo (pro administraci). */
    private array $log = [];
    private bool $handedOver = false;
    private int $tin = 0;
    private int $tout = 0;
    /** Cena odpovědi v USD podle usage (vstup, zápis a čtení cache, výstup). */
    private float $usd = 0.0;

    public function __construct(array $conv, array $page = [])
    {
        $this->conv = $conv;
        $this->page = $page;
    }

    public static function ready(): bool
    {
        return trim((string) Config::get('chatbot.api_key', '')) !== '';
    }

    /**
     * Odpověď na zprávu zákazníka (zpráva už je uložená v chat_messages).
     * @return array{parts: list<array>, text: string, handover: bool, error?: string}
     */
    public function reply(): array
    {
        if (!self::ready()) return $this->fallback('Chatbot zatím nemá nastavený API klíč.');
        $messages = $this->history();
        $sys = $this->system();
        $tools = self::tools();
        $text = '';
        for ($round = 0; $round <= self::TOOL_ROUNDS; $round++) {
            $payload = [
                'model' => (string) Config::get('chatbot.model', 'claude-sonnet-5-5'),
                'max_tokens' => self::MAX_TOKENS,
                'system' => $sys,
                'messages' => $messages,
            ];
            // v posledním kole už bez nástrojů → model musí odpovědět textem
            if ($round < self::TOOL_ROUNDS) $payload['tools'] = $tools;
            $res = self::api($payload);
            if (!$res['ok']) return $this->fallback($res['error']);
            $r = $res['data'];
            $u = $r['usage'] ?? [];
            $this->tin += (int) ($u['input_tokens'] ?? 0) + (int) ($u['cache_read_input_tokens'] ?? 0) + (int) ($u['cache_creation_input_tokens'] ?? 0);
            $this->tout += (int) ($u['output_tokens'] ?? 0);
            $this->usd += self::usd($u);
            $content = is_array($r['content'] ?? null) ? $r['content'] : [];
            $uses = array_values(array_filter($content, fn($b) => ($b['type'] ?? '') === 'tool_use'));
            $text = trim(implode("\n\n", array_map(fn($b) => (string) $b['text'], array_filter($content, fn($b) => ($b['type'] ?? '') === 'text'))));
            if (!$uses || ($r['stop_reason'] ?? '') !== 'tool_use') break;
            $messages[] = ['role' => 'assistant', 'content' => $content];
            $results = [];
            foreach ($uses as $b) {
                $out = $this->runTool((string) $b['name'], is_array($b['input'] ?? null) ? $b['input'] : []);
                $results[] = ['type' => 'tool_result', 'tool_use_id' => (string) $b['id'],
                    'content' => json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
            }
            $messages[] = ['role' => 'user', 'content' => $results];
        }
        if ($text === '') return $this->fallback('Prázdná odpověď modelu.');
        return ['parts' => $this->parts($text), 'text' => $text, 'handover' => $this->handedOver,
            'meta' => ['tools' => $this->log, 'tin' => $this->tin, 'tout' => $this->tout, 'czk' => self::czk($this->usd)]];
    }

    private function fallback(string $why): array
    {
        $t = 'Omlouvám se, teď vám neumím odpovědět. Napište prosím kolegům tlačítkem „Napsat kolegům“ dole, nebo volejte na prodejnu '
            . Config::get('shop.phone', '604 998 800') . ' (Po–Pá 9–17, So 9–13).';
        return ['parts' => [['t' => 'text', 'v' => $t]], 'text' => $t, 'handover' => false, 'error' => $why,
            'meta' => ['tools' => $this->log, 'error' => $why, 'tin' => $this->tin, 'tout' => $this->tout, 'czk' => self::czk($this->usd)]];
    }

    // ---------------------------------------------------------------- prompt

    private function history(): array
    {
        $rows = Db::all('SELECT role, content FROM chat_messages WHERE conversation_id = ? AND role IN (\'user\',\'bot\') ORDER BY id DESC LIMIT ' . self::HISTORY,
            [$this->conv['id']]);
        $rows = array_reverse($rows);
        $out = [];
        foreach ($rows as $m) {
            $role = $m['role'] === 'user' ? 'user' : 'assistant';
            if (!$out && $role === 'assistant') continue;            // API chce začít zprávou zákazníka
            if ($out && end($out)['role'] === $role) {               // dvě po sobě (např. výpadek) → sloučit
                $out[count($out) - 1]['content'] .= "\n\n" . $m['content'];
                continue;
            }
            $out[] = ['role' => $role, 'content' => (string) $m['content']];
        }
        return $out;
    }

    /** Systémový prompt: pevná část + znalosti (cache), proměnná část (datum, stránka, na které zákazník je). */
    private function system(): array
    {
        $static = View::render('chatbot:prompt', ['knowledge' => Settings::knowledge(), 'phone' => (string) Config::get('shop.phone', '604 998 800')]);
        $dyn = 'Dnes je ' . self::dayCz() . ' ' . date('j. n. Y') . ', ' . date('G:i') . ' (čas v Brně).';
        $open = self::openNow();
        $dyn .= $open ? ' Prodejna je teď otevřená.' : ' Prodejna je teď zavřená.';
        $lang = (string) ($this->page['lang'] ?? 'cs');
        $langs = ['cs' => 'češtině', 'sk' => 'slovenštině', 'en' => 'angličtině', 'de' => 'němčině'];
        if ($lang !== 'cs' && isset($langs[$lang])) $dyn .= "\nProhlížeč zákazníka je v {$langs[$lang]}. Odpovídej v jazyce, kterým zákazník píše; když nevíš, tak v {$langs[$lang]}.";
        $url = (string) ($this->page['url'] ?? '');
        if ($url !== '') {
            $dyn .= "\nZákazník právě prohlíží stránku: " . mb_substr((string) ($this->page['title'] ?? ''), 0, 160) . ' (' . mb_substr($url, 0, 300) . ').';
            if (Eshop::productUrl($url)) {
                $p = Eshop::product($url);
                if ($p) {
                    $this->remember($p);
                    $dyn .= "\nJe to stránka zboží. Když se ptá na „tohle“, „ten dres“ apod., myslí toto zboží: " . json_encode(self::productForModel($p), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }
            }
        }
        return [
            ['type' => 'text', 'text' => $static, 'cache_control' => ['type' => 'ephemeral']],
            ['type' => 'text', 'text' => $dyn],
        ];
    }

    public static function dayCz(?int $t = null): string
    {
        return ['neděle', 'pondělí', 'úterý', 'středa', 'čtvrtek', 'pátek', 'sobota'][(int) date('w', $t ?? time())];
    }

    /** Otevírací doba Po–Pá 9–17, So 9–13 (svátky nezná). */
    public static function openNow(?int $t = null): bool
    {
        $t ??= time();
        $w = (int) date('N', $t);
        $m = (int) date('G', $t) * 60 + (int) date('i', $t);
        if ($w <= 5) return $m >= 540 && $m < 1020;
        if ($w === 6) return $m >= 540 && $m < 780;
        return false;
    }

    // ---------------------------------------------------------------- nástroje

    public static function tools(): array
    {
        return [
            ['name' => 'hledat_zbozi',
             'description' => 'Hledá zboží na e-shopu 4kluciodkol.cz (stejně jako vyhledávání na webu). Vrací jen zboží skladem nebo skladem u dodavatele: název, adresu, cenu, dostupnost. Hledej krátce a konkrétně (značka, typ, model), např. „Isadore dres“, „Cannondale Topstone“, „tretry Lake gravel“. Když nic nenajde, zkus jiná slova.',
             'input_schema' => ['type' => 'object', 'properties' => ['dotaz' => ['type' => 'string', 'description' => 'Hledaný text, 2–6 slov']], 'required' => ['dotaz']]],
            ['name' => 'prochazet_kategorii',
             'description' => 'Projde celou kategorii e-shopu a vrátí zboží s cenou, původní cenou, dostupností a krátkým popisem, seřazené podle ceny. Použij pro obecné výběry („kolo pro tatínka do 100 000“, „gravel do 60 tisíc“, „zimní rukavice“, „helma na silnici“), protože hledat_zbozi hledá jen podle slov v názvu a na obecné dotazy vrací nesmysly. Kategorie: ' . implode(', ', array_keys(Catalog::CATEGORIES)) . '. Jde zadat i adresa kategorie …-c123/. Slova zúží výběr podle názvu a popisu (např. „zimní rukavice“ v Oblečení, „Topstone“, „dámské“).',
             'input_schema' => ['type' => 'object', 'properties' => [
                 'kategorie' => ['type' => 'string', 'description' => 'Název kategorie ze seznamu nebo adresa …-c123/'],
                 'cena_od' => ['type' => 'number'], 'cena_do' => ['type' => 'number'],
                 'slova' => ['type' => 'string', 'description' => 'Volitelné zúžení podle slov v názvu nebo popisu'],
                 'jen_dostupne' => ['type' => 'boolean', 'description' => 'Jen skladem nebo skladem u dodavatele (výchozí ano)'],
                 'razeni' => ['type' => 'string', 'enum' => ['cena', 'cena_sestupne'], 'description' => 'cena = od nejlevnějšího, cena_sestupne = od nejdražšího (u „do X Kč“ obvykle nejlepší výbava za rozpočet)']],
                 'required' => ['kategorie']]],
            ['name' => 'detail_zbozi',
             'description' => 'Detail zboží podle adresy z e-shopu: velikosti a varianty s dostupností a cenou, celý popis ze stránky včetně specifikace a tabulky velikostí (rozměry výrobce). Použij, když se zákazník ptá na velikosti, rozměry, materiál, hmotnost, kompatibilitu, dostupnost konkrétní velikosti nebo jiné podrobnosti.',
             'input_schema' => ['type' => 'object', 'properties' => ['url' => ['type' => 'string', 'description' => 'Adresa zboží na www.4kluciodkol.cz (…-p12345/)']], 'required' => ['url']]],
            ['name' => 'nacist_stranku',
             'description' => 'Načte aktuální text stránky z www.4kluciodkol.cz (živý web). Použij, když potřebuješ přesné znění pravidel nebo ceny služeb, které ve znalostech nejsou nebo si jimi nejsi jistý: obchodní podmínky (doprava, platba, vrácení, reklamace), ceník servisu, kontakt, nákup na splátky. Známé stránky: ' . implode(', ', array_map(fn($u, $n) => $n . ' ' . $u, array_keys(Web::PAGES), Web::PAGES)) . '.',
             'input_schema' => ['type' => 'object', 'properties' => ['url' => ['type' => 'string', 'description' => 'Adresa stránky na www.4kluciodkol.cz']], 'required' => ['url']]],
            ['name' => 'dostupnost_u_dodavatele',
             'description' => 'Hledá zboží ve skladech našich dodavatelů (feedy). Použij, když hledat_zbozi nic nenajde nebo zákazník chce velikost či model, který na e-shopu skladem není. Vrací název, kolik kusů má dodavatel a za kolik dní obvykle dorazí. Cenu dodavatele neříkej, cenu a objednání potvrdí kolegové (nabídni predat_kolegum).',
             'input_schema' => ['type' => 'object', 'properties' => ['dotaz' => ['type' => 'string', 'description' => 'Výrobce a model, případně velikost, kód nebo EAN']], 'required' => ['dotaz']]],
            ['name' => 'stav_objednavky',
             'description' => 'Stav objednávky z e-shopu. Potřebuje číslo objednávky (8810…) nebo faktury A e-mail, na který byla objednávka vytvořena. Vrací, jestli je vyfakturovaná a odeslaná, dopravce, číslo zásilky s odkazem na sledování a případné vratky. Nikdy nehádej e-mail ani číslo, zeptej se zákazníka.',
             'input_schema' => ['type' => 'object', 'properties' => [
                 'cislo' => ['type' => 'string', 'description' => 'Číslo objednávky nebo faktury'],
                 'email' => ['type' => 'string', 'description' => 'E-mail z objednávky']], 'required' => ['cislo', 'email']]],
            ['name' => 'predat_kolegum',
             'description' => 'Pošle dotaz kolegům z prodejny e-mailem (s celým rozhovorem). Použij, když na otázku neznáš jistou odpověď, zákazník chce mluvit s člověkem, chce cenovou nabídku, termín servisu, objednat zboží, které na e-shopu není, nebo řeší reklamaci či problém s objednávkou. Nejdřív se zeptej na e-mail (případně jméno a telefon) a na souhlas s předáním.',
             'input_schema' => ['type' => 'object', 'properties' => [
                 'email' => ['type' => 'string', 'description' => 'E-mail zákazníka pro odpověď'],
                 'jmeno' => ['type' => 'string'],
                 'telefon' => ['type' => 'string'],
                 'shrnuti' => ['type' => 'string', 'description' => 'Krátké shrnutí, co zákazník potřebuje (2–4 věty)']], 'required' => ['email', 'shrnuti']]],
        ];
    }

    public function runTool(string $name, array $in): array
    {
        try {
            $out = match ($name) {
                'hledat_zbozi' => $this->toolSearch((string) ($in['dotaz'] ?? '')),
                'prochazet_kategorii' => $this->toolCategory($in),
                'detail_zbozi' => $this->toolDetail((string) ($in['url'] ?? '')),
                'nacist_stranku' => $this->toolPage((string) ($in['url'] ?? '')),
                'dostupnost_u_dodavatele' => $this->toolSupplier((string) ($in['dotaz'] ?? '')),
                'stav_objednavky' => $this->toolOrder((string) ($in['cislo'] ?? ''), (string) ($in['email'] ?? '')),
                'predat_kolegum' => $this->toolHandover($in),
                default => ['chyba' => 'Neznámý nástroj.'],
            };
        } catch (\Throwable $e) {
            \App\Core\App::logError($e);
            $out = ['chyba' => 'Nástroj teď nefunguje.'];
        }
        $this->log[] = ['tool' => $name, 'in' => self::redact($name, $in), 'ok' => !isset($out['chyba']), 'n' => $out['pocet'] ?? null];
        return $out;
    }

    /** Do administrace neukládat e-mail z dotazu na objednávku celý. */
    private static function redact(string $name, array $in): array
    {
        if ($name === 'stav_objednavky' && isset($in['email'])) $in['email'] = preg_replace('/^(.).*(@.*)$/', '$1…$2', (string) $in['email']);
        if ($name === 'predat_kolegum') $in = ['shrnuti' => mb_substr((string) ($in['shrnuti'] ?? ''), 0, 200)];
        return $in;
    }

    private function toolSearch(string $q): array
    {
        $q = trim($q);
        if (mb_strlen($q) < 2) return ['chyba' => 'Příliš krátký dotaz.'];
        $res = Eshop::search($q);
        if ($res === null) return ['chyba' => 'E-shop se teď nepodařilo načíst.'];
        $res = array_slice($res, 0, 8);
        foreach ($res as $p) $this->remember($p);
        return ['pocet' => count($res), 'zbozi' => array_map(fn($p) => [
            'nazev' => $p['name'], 'url' => $p['url'], 'cena' => $p['price'] !== null ? money($p['price']) : null, 'dostupnost' => $p['avail'],
        ], $res), 'poznamka' => count($res) ? 'Zobrazeno jen zboží skladem nebo skladem u dodavatele.' : 'Nic skladem nenalezeno. Zkus jiná slova, nebo nabídni předání kolegům (zboží lze často objednat).'];
    }

    private function toolCategory(array $in): array
    {
        $url = Catalog::resolve((string) ($in['kategorie'] ?? ''));
        if (!$url) return ['chyba' => 'Neznámá kategorie. Použij název ze seznamu v popisu nástroje.'];
        $c = Catalog::items($url);
        if (!$c) return ['chyba' => 'Kategorii se nepodařilo načíst.'];
        $od = isset($in['cena_od']) && is_numeric($in['cena_od']) ? (float) $in['cena_od'] : null;
        $do = isset($in['cena_do']) && is_numeric($in['cena_do']) ? (float) $in['cena_do'] : null;
        $list = Catalog::filter($c['items'], $od, $do, ($in['jen_dostupne'] ?? true) !== false, (string) ($in['slova'] ?? ''), (string) ($in['razeni'] ?? 'cena'));
        $show = array_slice($list, 0, 15);
        foreach ($show as $i) $this->remember(['name' => $i['name'], 'url' => $i['url'], 'image' => $i['image'], 'price' => $i['price'], 'avail' => $i['avail']]);
        return ['kategorie' => $url, 'v_kategorii_celkem' => $c['celkem'], 'vyhovuje' => count($list), 'zobrazeno' => count($show),
            'pocet' => count($list),
            'zbozi' => array_map(fn($i) => array_filter(['nazev' => $i['name'], 'url' => $i['url'], 'cena' => $i['price'] ? money($i['price']) : null,
                'puvodni_cena' => $i['old'] && $i['old'] > ($i['price'] ?? 0) ? money($i['old']) : null, 'dostupnost' => $i['avail'],
                'popis' => mb_strimwidth($i['desc'], 0, 170, '…')]), $show),
            'poznamka' => count($list) > 15 ? 'Zobrazeno prvních 15. Zužuj cenou nebo slovy, nebo otoč řazení.' : null];
    }

    private function toolDetail(string $url): array
    {
        if (!Eshop::productUrl($url)) return ['chyba' => 'To není adresa zboží na www.4kluciodkol.cz.'];
        $p = Eshop::product($url);
        if (!$p) return ['chyba' => 'Zboží se nepodařilo načíst (možná už není v nabídce).'];
        $this->remember($p);
        $out = self::productForModel($p);
        // celý popis, specifikace a tabulka velikostí ze stránky (krátké shrnutí z JSON-LD jen jako záloha)
        $full = Web::productText($url);
        if ($full) $out['popis'] = $full;
        return $out;
    }

    /** Zboží pro model: název, adresa, velikosti s dostupností a cenou, kousek popisu. */
    public static function productForModel(array $p): array
    {
        $opts = [];
        foreach ($p['options'] ?? [] as $o) {
            $opts[] = array_filter(['velikost' => $o['value'] !== '' ? $o['value'] : null, 'dostupnost' => $o['avail'] ?: null,
                'cena' => isset($o['price']) && $o['price'] ? money($o['price']) : null]);
        }
        return array_filter(['nazev' => $p['name'] ?? '', 'url' => $p['url'] ?? '', 'varianty' => $opts,
            'popis' => isset($p['desc']) ? mb_substr((string) $p['desc'], 0, 1200) : null]);
    }

    private function remember(array $p): void
    {
        $url = Eshop::productUrl((string) ($p['url'] ?? ''));
        if (!$url) return;
        $price = $p['price'] ?? null;
        $avail = $p['avail'] ?? '';
        if ($price === null && !empty($p['options'])) {
            $prices = array_values(array_filter(array_map(fn($o) => $o['price'] ?? null, $p['options'])));
            $price = $prices ? min($prices) : null;
            $okAny = array_filter($p['options'], fn($o) => !empty($o['ok']));
            $avail = $okAny ? (string) reset($okAny)['avail'] : (string) ($p['options'][0]['avail'] ?? '');
        }
        $img = (string) ($p['image'] ?? '');
        $img = (string) preg_replace('~(/images/\d+/[0-9a-f]+/)\d+/~', '${1}0/', $img);
        $prev = $this->products[$url] ?? [];
        $opts = [];
        foreach ($p['options'] ?? [] as $o) if (!empty($o['id'])) $opts[] = ['v' => (string) $o['value'], 'id' => (int) $o['id'], 'ok' => !empty($o['ok'])];
        $this->products[$url] = ['name' => (string) ($p['name'] ?? ''), 'url' => $url, 'image' => str_starts_with($img, 'https://') ? $img : ($prev['image'] ?? ''),
            'price' => $price !== null ? money($price) : '', 'avail' => $avail, 'opts' => $opts ?: ($prev['opts'] ?? [])];
    }

    private function toolPage(string $url): array
    {
        $u = Web::allowed($url);
        if (!$u) return ['chyba' => 'Číst jde jen stránky www.4kluciodkol.cz (ne zboží, košík ani účet).'];
        $p = Web::page($u);
        if (!$p) return ['chyba' => 'Stránku se nepodařilo načíst.'];
        $this->sources[$p['url']] = $p['nazev'];
        return ['url' => $p['url'], 'nazev' => $p['nazev'], 'text' => $p['text'], 'poznamka' => 'Když z toho odpovídáš, dej na konec odpovědi [[zdroj:' . $p['url'] . ']].'];
    }

    private function toolSupplier(string $q): array
    {
        if (mb_strlen(trim($q)) < 2) return ['chyba' => 'Příliš krátký dotaz.'];
        if (Suppliers::count() === 0) return ['chyba' => 'Data dodavatelů teď nejsou k dispozici. Nabídni předání kolegům.'];
        $r = Suppliers::search($q, 10);
        return ['pocet' => count($r), 'zbozi' => array_map(fn($i) => array_filter([
            'nazev' => trim(($i['vyrobce'] && stripos($i['nazev'], $i['vyrobce']) === false ? $i['vyrobce'] . ' ' : '') . $i['nazev']),
            'u_dodavatele' => (int) $i['sklad'] > 0 ? ((int) $i['sklad'] > 5 ? 'víc než 5 ks' : (int) $i['sklad'] . ' ks') : 'není skladem',
            // dodání k zákazníkovi podle obchodních podmínek: skladem u dodavatele = obvykle 3–6 prac. dní; delší lhůta, když ji feed uvádí
            'doruceni' => (int) ($i['dny'] ?? 0) > 3 ? 'obvykle ' . ((int) $i['dny'] + 2) . '–' . ((int) $i['dny'] + 4) . ' prac. dní' : 'obvykle 3–6 prac. dní',
        ]), $r), 'poznamka' => count($r) ? 'Zboží lze objednat přes kolegy (predat_kolegum). Doba je odhad dodání k zákazníkovi, přesný termín potvrdí kolegové.' : 'U dodavatelů nenalezeno. Nabídni předání kolegům, zjistí to.'];
    }

    private function toolOrder(string $no, string $email): array
    {
        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || trim($no) === '') return ['chyba' => 'Chybí platné číslo objednávky nebo e-mail.'];
        $o = class_exists(Service::class) ? Service::findOrder($email, $no) : null;
        if (!$o) {
            return ['nalezeno' => false, 'vysvetleni' => 'Objednávka s tímto číslem a e-mailem zatím není vyfakturovaná. Buď se teprve připravuje (zboží skladem u dodavatele, čeká na platbu), nebo nesedí číslo či e-mail. Zeptej se, jestli číslo a e-mail sedí; když ano a čeká déle, než slibují obchodní podmínky, nabídni předání kolegům.'];
        }
        $carrier = ['zas' => 'Zásilkovna', 'gls' => 'GLS', 'ppl' => 'PPL'][$o['parcel_carrier'] ?? ''] ?? '';
        $track = '';
        if (($o['parcel_no'] ?? '') !== '') {
            $track = match ($o['parcel_carrier']) {
                'zas' => 'https://tracking.packeta.com/cs/?id=' . rawurlencode((string) $o['parcel_no']),
                'gls' => 'https://gls-group.com/CZ/cs/sledovani-zasilek/?match=' . rawurlencode((string) $o['parcel_no']),
                default => '',
            };
        }
        $items = Db::all('SELECT * FROM order_items WHERE order_id = ? ORDER BY line_no', [$o['id']]);
        $items = array_values(array_filter($items, fn($i) => !Service::isShippingLine($i) && !Service::isServiceLine($i)));
        $rets = Db::all('SELECT no, pohoda_no, status, created_at FROM returns WHERE order_id = ? ORDER BY id', [$o['id']]);
        return array_filter([
            'nalezeno' => true,
            'objednavka' => $o['order_no'] ?: null,
            'faktura' => $o['invoice_no'],
            'vyfakturovano' => date_cz((string) $o['invoice_date']),
            'doprava' => $o['shipping_name'] ?: null,
            'dopravce' => $carrier ?: null,
            'cislo_zasilky' => $o['parcel_no'] ?: null,
            'sledovani' => $track ?: null,
            'doruceno' => $o['delivered_date'] ? date_cz((string) $o['delivered_date']) : null,
            'polozky' => array_map(fn($i) => $i['name'] . ((float) $i['qty'] != 1.0 ? ' (' . (float) $i['qty'] . ' ks)' : ''), $items),
            'vratky_a_reklamace' => array_map(fn($r) => ['cislo' => Service::displayNo($r), 'stav' => Service::STATUS[$r['status']] ?? $r['status']], $rets) ?: null,
            'poznamka' => 'Faktura se vystavuje při expedici, takže vyfakturovaná objednávka je odeslaná nebo připravená k odběru. Bez čísla zásilky (osobní odběr, PPL) stav zásilky neznáme.',
        ], fn($v) => $v !== null);
    }

    private function toolHandover(array $in): array
    {
        $email = trim((string) ($in['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['chyba' => 'Neplatný e-mail. Zeptej se zákazníka na e-mail znovu.'];
        $ok = self::sendHandover($this->conv, $email, (string) ($in['jmeno'] ?? ''), (string) ($in['telefon'] ?? ''), (string) ($in['shrnuti'] ?? ''), 'bot');
        if (!$ok) return ['chyba' => 'E-mail se nepodařilo odeslat. Nabídni telefon 604 998 800.'];
        $this->handedOver = true;
        return ['odeslano' => true, 'zprava' => 'Kolegové dostali dotaz i s rozhovorem a odpoví e-mailem, obvykle v pracovní den do 24 hodin.'];
    }

    /** E-mail kolegům s dotazem a celým rozhovorem; odpovědět jde rovnou zákazníkovi (Reply-To). */
    public static function sendHandover(array $conv, string $email, string $name, string $phone, string $summary, string $via): bool
    {
        $msgs = Db::all('SELECT role, content, created_at FROM chat_messages WHERE conversation_id = ? AND role IN (\'user\',\'bot\') ORDER BY id', [$conv['id']]);
        $html = View::render('chatbot:email_handover', ['conv' => $conv, 'email' => $email, 'cname' => trim($name), 'phone' => trim($phone),
            'summary' => trim($summary), 'msgs' => $msgs, 'via' => $via]);
        $to = (string) Config::get('chatbot.handover_to', 'eshop@4kluciodkol.cz');
        $subj = 'Dotaz z chatu na e-shopu' . (trim($name) !== '' ? ' – ' . trim($name) : '') . ' (' . $email . ')';
        $ok = Mailer::send($to, $subj, $html, null, [], [], $email);
        if ($ok) {
            Db::exec('UPDATE chat_conversations SET handover = 1, handover_email = ?, updated_at = ? WHERE id = ?', [mb_substr($email, 0, 190), Db::now(), $conv['id']]);
            Db::insert('chat_messages', ['conversation_id' => $conv['id'], 'role' => 'system',
                'content' => 'Předáno kolegům na ' . $to . ' (' . ($via === 'form' ? 'formulář' : 'chatbot') . '), odpověď na ' . $email,
                'meta' => null, 'created_at' => Db::now()]);
        }
        return $ok;
    }

    // ---------------------------------------------------------------- výstup

    /**
     * Rozdělí odpověď na text a karty zboží. Model píše kartu jako [[p:URL]] na samostatném řádku.
     * Karta se ukáže jen pro zboží, které v tomto kole opravdu viděl (z nástroje nebo stránky) – žádné vymyšlené odkazy.
     */
    public function parts(string $text): array
    {
        $parts = [];
        $cards = [];
        $srcs = [];
        foreach (preg_split('/(\[\[(?:p|zdroj):[^\]]+\]\])/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $chunk) {
            if (preg_match('/^\[\[zdroj:\s*([^\]\s]+)\s*\]\]$/u', $chunk, $m)) {
                $u = Web::allowed($m[1]) ?? (str_starts_with($m[1], 'https://client.4kluciodkol.cz/') ? $m[1] : null);
                if ($u) $srcs[$u] = Web::PAGES[$u] ?? Web::PAGES[rtrim($u, '/')]
                    ?? (isset($this->sources[$u]) ? (trim((string) preg_replace('/\s*[|–-]\s*4 KLUCI OD KOL.*$/iu', '', $this->sources[$u])) ?: 'Web 4 KLUCI OD KOL') : 'Web 4 KLUCI OD KOL');
                continue;
            }
            if (preg_match('/^\[\[p:([^\]|\s]+)(?:\|([^\]]*))?\]\]$/u', $chunk, $m)) {
                $u = Eshop::productUrl($m[1]);
                if ($u && isset($this->products[$u])) $cards[$u . '|' . trim($m[2] ?? '')] = self::card($this->products[$u], trim($m[2] ?? ''));
                continue;
            }
            $chunk = (string) preg_replace('/\[\[[^\]]*\]\]/u', '', $chunk);   // rozbitá značka se zákazníkovi nikdy neukáže
            if (trim($chunk) === '') continue;
            if ($cards) { $parts[] = ['t' => 'products', 'v' => array_values($cards)]; $cards = []; }
            $parts[] = ['t' => 'text', 'v' => trim($chunk)];
        }
        if ($cards) $parts[] = ['t' => 'products', 'v' => array_values($cards)];
        foreach ($srcs as $u => $n) $parts[] = ['t' => 'source', 'url' => $u, 'label' => $n];
        return $parts;
    }

    // ---------------------------------------------------------------- náklady

    /** Ceník za milion tokenů v USD a kurz – config chatbot.price (výchozí Sonnet 5.5, prosinec 2026). */
    public static function price(): array
    {
        return (array) Config::get('chatbot.price', []) + ['in' => 2.0, 'cache_write' => 2.5, 'cache_read' => 0.10, 'out' => 10.0, 'czk' => 23.0];
    }

    public static function usd(array $u): float
    {
        $p = self::price();
        return ((int) ($u['input_tokens'] ?? 0) * (float) $p['in'] + (int) ($u['cache_creation_input_tokens'] ?? 0) * (float) $p['cache_write']
            + (int) ($u['cache_read_input_tokens'] ?? 0) * (float) $p['cache_read'] + (int) ($u['output_tokens'] ?? 0) * (float) $p['out']) / 1_000_000;
    }

    public static function czk(float $usd): float { return round($usd * (float) self::price()['czk'], 4); }

    /**
     * Karta zboží pro widget. vid = ID zásoby pro košík: u zboží s velikostmi jen se zvolenou velikostí, která jde koupit.
     * Bez vid widget ukáže „Vybrat velikost“ (odkaz na zboží).
     */
    public static function card(array $p, string $size = ''): array
    {
        $vid = null; $sz = '';
        $opts = $p['opts'] ?? [];
        if (count($opts) === 1 && $opts[0]['v'] === '' && $opts[0]['ok']) $vid = $opts[0]['id'];
        elseif ($size !== '') {
            $n = fn(string $x) => mb_strtolower(str_replace([' ', '.'], ['', ','], (string) preg_replace('/^vel\.?\s*/iu', '', $x)));
            foreach ($opts as $o) if ($n($o['v']) === $n($size) && $o['ok']) { $vid = $o['id']; $sz = $o['v']; break; }
        }
        $c = ['name' => $p['name'], 'url' => $p['url'], 'image' => $p['image'], 'price' => $p['price'], 'avail' => $p['avail']];
        if ($vid) { $c['vid'] = $vid; if ($sz !== '') $c['size'] = $sz; }
        elseif (count($opts) > 1) $c['sizes'] = true;
        return $c;
    }

    // ---------------------------------------------------------------- API

    /** @return array{ok:bool, data?:array, error?:string} */
    public static function api(array $payload): array
    {
        $ch = curl_init((string) Config::get('chatbot.api_url', 'https://api.anthropic.com/v1/messages'));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => ['content-type: application/json', 'anthropic-version: 2023-06-01',
                'x-api-key: ' . trim((string) Config::get('chatbot.api_key', ''))],
            CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_TIMEOUT => 45,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if (!is_string($body)) return ['ok' => false, 'error' => 'Spojení s Claude API selhalo: ' . $err];
        $d = json_decode($body, true);
        if ($code !== 200 || !is_array($d)) return ['ok' => false, 'error' => 'Claude API ' . $code . ': ' . mb_substr($body, 0, 300)];
        return ['ok' => true, 'data' => $d];
    }
}
