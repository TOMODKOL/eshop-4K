<?php
declare(strict_types=1);

use App\Core\Auth;
use App\Core\Config;
use App\Core\Db;
use App\Core\Http;
use App\Core\RateLimit;
use App\Core\Session;
use App\Core\View;
use App\Modules\Chatbot\Bot;
use App\Modules\Chatbot\Settings;
use App\Modules\Chatbot\Stats;
use App\Modules\Chatbot\Suppliers;
use App\Core\Api;

// ================= veřejné API pro widget na e-shopu =================
// Widget posílá POST s Content-Type text/plain (JSON v těle) → prohlížeč nedělá preflight (OPTIONS) a stačí hlavička CORS.

$cors = function (): void {
    $origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
    if ($origin === '') return;   // stejný web nebo server → bez CORS
    $allowed = (array) Config::get('chatbot.origins', []);
    if (!in_array(rtrim($origin, '/'), $allowed, true)) Http::json(['ok' => false, 'error' => 'origin'], 403);
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
};

$body = function (): array {
    $raw = (string) file_get_contents('php://input', false, null, 0, 20000);
    $d = json_decode($raw, true);
    return is_array($d) ? $d : [];
};

$conv = function (string $token): ?array {
    if (!preg_match('/^[a-f0-9]{48}$/', $token)) return null;
    return Db::one('SELECT * FROM chat_conversations WHERE token = ?', [$token]);
};

// nastavení widgetu (pozdrav, rychlé dotazy)
Http::get('/chat/nastaveni', function () use ($cors) {
    $cors();
    header('Cache-Control: public, max-age=300');
    Http::json(['ok' => true, 'enabled' => Settings::enabled(), 'title' => Settings::get('title'), 'greeting' => Settings::get('greeting'),
        'quick' => Settings::quick(), 'phone' => (string) Config::get('shop.phone'), 'open' => Bot::openNow()]);
});

// zpráva zákazníka → odpověď
Http::post('/chat/zprava', function () use ($cors, $body, $conv) {
    $cors();
    @set_time_limit(120);
    $d = $body();
    $text = trim(mb_substr((string) ($d['text'] ?? ''), 0, 1000));
    if ($text === '') Http::json(['ok' => false, 'error' => 'empty'], 400);
    if (!Settings::enabled()) Http::json(['ok' => false, 'error' => 'off'], 503);
    if (!RateLimit::hit('chat', (int) Config::get('chatbot.per_ip', 30), 600)) {
        Http::json(['ok' => true, 'parts' => [['t' => 'text', 'v' => 'Posíláte zprávy moc rychle za sebou. Zkuste to prosím za pár minut, nebo volejte ' . Config::get('shop.phone') . '.']]]);
    }
    $page = ['url' => mb_substr((string) ($d['page']['url'] ?? ''), 0, 500), 'title' => mb_substr((string) ($d['page']['title'] ?? ''), 0, 200),
        'lang' => in_array($d['lang'] ?? '', ['cs', 'sk', 'en', 'de'], true) ? $d['lang'] : 'cs'];
    if ($page['url'] !== '' && !preg_match('~^https://(www\.)?4kluciodkol\.cz/|^https://client\.4kluciodkol\.cz/~', $page['url'])) $page['url'] = '';

    $c = $conv((string) ($d['token'] ?? ''));
    if (!$c) {
        $token = bin2hex(random_bytes(24));
        $id = Db::insert('chat_conversations', ['token' => $token, 'ip_hash' => hash('sha256', Http::ip() . '|' . Config::get('app_key')),
            'page_url' => $page['url'], 'first_q' => mb_substr($text, 0, 255), 'msg_count' => 0, 'handover' => 0,
            'created_at' => Db::now(), 'updated_at' => Db::now()]);
        $c = Db::one('SELECT * FROM chat_conversations WHERE id = ?', [$id]);
    }
    Db::insert('chat_messages', ['conversation_id' => $c['id'], 'role' => 'user', 'content' => $text, 'meta' => null, 'created_at' => Db::now()]);

    // strop nákladů: zprávy zákazníků za dnešek
    $today = (int) Db::value("SELECT COUNT(*) FROM chat_messages WHERE role = 'user' AND created_at >= ?", [date('Y-m-d 00:00:00')]);
    if ($today > (int) Config::get('chatbot.daily_limit', 600)) {
        $r = ['parts' => [['t' => 'text', 'v' => 'Dnes už je pomocník přetížený. Napište prosím kolegům tlačítkem „Napsat kolegům“, nebo volejte ' . Config::get('shop.phone') . '.']],
            'text' => '', 'handover' => false, 'meta' => ['error' => 'denní limit']];
        $r['text'] = $r['parts'][0]['v'];
    } else {
        $r = (new Bot($c, $page))->reply();
    }
    $meta = ($r['meta'] ?? []) + ['parts' => $r['parts']];
    $botId = Db::insert('chat_messages', ['conversation_id' => $c['id'], 'role' => 'bot', 'content' => $r['text'],
        'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'created_at' => Db::now()]);
    Db::exec('UPDATE chat_conversations SET msg_count = msg_count + 1, tokens_in = tokens_in + ?, tokens_out = tokens_out + ?, updated_at = ?'
        . ($page['url'] !== '' ? ', page_url = ?' : '') . ' WHERE id = ?',
        array_merge([(int) ($meta['tin'] ?? 0), (int) ($meta['tout'] ?? 0), Db::now()], $page['url'] !== '' ? [$page['url']] : [], [$c['id']]));
    Http::json(['ok' => true, 'token' => $c['token'], 'id' => $botId, 'parts' => $r['parts'], 'handover' => (bool) ($r['handover'] ?? false)]);
});

// obnovení rozhovoru po přechodu na jinou stránku e-shopu
Http::post('/chat/historie', function () use ($cors, $body, $conv) {
    $cors();
    $c = $conv((string) ($body()['token'] ?? ''));
    if (!$c || strtotime((string) $c['updated_at']) < time() - 86400 * 2) Http::json(['ok' => true, 'messages' => []]);
    $out = [];
    foreach (Db::all("SELECT id, role, content, meta, rating FROM chat_messages WHERE conversation_id = ? AND role IN ('user','bot','system') ORDER BY id DESC LIMIT 40", [$c['id']]) as $m) {
        if ($m['role'] === 'system') { $out[] = ['role' => 'info', 'parts' => [['t' => 'text', 'v' => 'Dotaz jsme předali kolegům. Ozvou se vám e-mailem.']]]; continue; }
        $meta = $m['meta'] ? json_decode((string) $m['meta'], true) : null;
        $out[] = ['role' => $m['role'], 'id' => $m['role'] === 'bot' ? (int) $m['id'] : null, 'rating' => $m['rating'] !== null ? (int) $m['rating'] : null,
            'parts' => $m['role'] === 'bot' && !empty($meta['parts']) ? $meta['parts'] : [['t' => 'text', 'v' => (string) $m['content']]]];
    }
    Http::json(['ok' => true, 'messages' => array_reverse($out), 'rating' => $c['rating'] !== null ? (int) $c['rating'] : null]);
});

// formulář „Napsat kolegům“
Http::post('/chat/kolegum', function () use ($cors, $body, $conv) {
    $cors();
    $d = $body();
    if (!RateLimit::hit('chat-kolegum', 5, 3600)) Http::json(['ok' => false, 'error' => 'Příliš mnoho zpráv. Zavolejte nám prosím na ' . Config::get('shop.phone') . '.'], 429);
    $email = trim((string) ($d['email'] ?? ''));
    $text = trim(mb_substr((string) ($d['text'] ?? ''), 0, 3000));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) Http::json(['ok' => false, 'error' => 'Zadejte prosím platný e-mail.'], 400);
    if ($text === '' && !$conv((string) ($d['token'] ?? ''))) Http::json(['ok' => false, 'error' => 'Napište prosím, s čím potřebujete pomoct.'], 400);
    $c = $conv((string) ($d['token'] ?? ''));
    if (!$c) {
        $id = Db::insert('chat_conversations', ['token' => bin2hex(random_bytes(24)), 'ip_hash' => hash('sha256', Http::ip() . '|' . Config::get('app_key')),
            'page_url' => mb_substr((string) ($d['page']['url'] ?? ''), 0, 500), 'first_q' => mb_substr($text, 0, 255), 'msg_count' => 0, 'handover' => 0,
            'created_at' => Db::now(), 'updated_at' => Db::now()]);
        $c = Db::one('SELECT * FROM chat_conversations WHERE id = ?', [$id]);
    }
    if ($text !== '') Db::insert('chat_messages', ['conversation_id' => $c['id'], 'role' => 'user', 'content' => $text, 'meta' => json_encode(['form' => true]), 'created_at' => Db::now()]);
    $ok = Bot::sendHandover($c, $email, mb_substr((string) ($d['name'] ?? ''), 0, 120), mb_substr((string) ($d['phone'] ?? ''), 0, 40), $text, 'form');
    if (!$ok) Http::json(['ok' => false, 'error' => 'Zprávu se nepodařilo odeslat. Zavolejte nám prosím na ' . Config::get('shop.phone') . '.'], 500);
    Http::json(['ok' => true, 'token' => $c['token']]);
});

// klik na kartu zboží v chatu (sendBeacon) → statistika, ke kterému zboží chat zákazníky dovedl
Http::post('/chat/klik', function () use ($cors, $body, $conv) {
    $cors();
    $d = $body();
    $c = $conv((string) ($d['token'] ?? ''));
    $u = \App\Modules\Vratky\Eshop::productUrl((string) ($d['url'] ?? ''));
    if ($c && $u && RateLimit::hit('chat-klik', 60, 600)) {
        Db::insert('chat_messages', ['conversation_id' => $c['id'], 'role' => 'click', 'content' => $u,
            'meta' => json_encode(array_filter(['name' => mb_substr((string) ($d['name'] ?? ''), 0, 200), 'cart' => !empty($d['cart']),
                'size' => mb_substr((string) ($d['size'] ?? ''), 0, 20)]), JSON_UNESCAPED_UNICODE), 'created_at' => Db::now()]);
    }
    http_response_code(204);
    exit;
});

// palec nahoru / dolů
Http::post('/chat/hodnoceni', function () use ($cors, $body, $conv) {
    $cors();
    $d = $body();
    $c = $conv((string) ($d['token'] ?? ''));
    $v = (int) ($d['rating'] ?? 0);
    if ($c && in_array($v, [1, -1, 0], true)) {
        // hodnocení jedné odpovědi (palec u zprávy); rozhovor má hodnocení poslední ohodnocené odpovědi
        $mid = (int) ($d['msg'] ?? 0);
        if ($mid) Db::exec("UPDATE chat_messages SET rating = ? WHERE id = ? AND conversation_id = ? AND role = 'bot'", [$v ?: null, $mid, $c['id']]);
        $last = Db::value("SELECT rating FROM chat_messages WHERE conversation_id = ? AND role = 'bot' AND rating IS NOT NULL ORDER BY id DESC LIMIT 1", [$c['id']]);
        Db::exec('UPDATE chat_conversations SET rating = ? WHERE id = ?', [$mid ? $last : ($v ?: null), $c['id']]);
    }
    Http::json(['ok' => true]);
});

// zkušební stránka s widgetem (než se vloží na e-shop)
Http::get('/chat/ukazka', function () {
    header('X-Robots-Tag: noindex');
    echo View::render('chatbot:demo', []);
});

// ================= API pro pomocníka na KANCL =================

// zboží ve feedech dodavatelů (každé ráno po Hlídači): {"items":[{zdroj, kod, ean, nazev, vyrobce, sklad, dny}]}
Http::post('/api/sync/dodavatele', function () {
    $d = Api::auth();
    if (!isset($d['items']) || !is_array($d['items'])) Http::json(['ok' => false, 'error' => 'chybí items'], 400);
    @set_time_limit(300);
    Http::json(['ok' => true, 'polozek' => Suppliers::replace($d['items'])]);
});

// ================= administrace =================

Http::get('/admin/chatbot', function () {
    Auth::require('chatbot');
    $f = Http::input('f');
    $where = $f === 'predano' ? 'WHERE handover = 1' : ($f === 'palec' ? 'WHERE rating = -1' : '');
    $list = Db::all("SELECT * FROM chat_conversations $where ORDER BY updated_at DESC LIMIT 200");
    $since = fn(string $d) => (int) Db::value('SELECT COUNT(*) FROM chat_conversations WHERE created_at >= ?', [$d]);
    $stats = [
        'dnes' => $since(date('Y-m-d 00:00:00')),
        'tyden' => $since(date('Y-m-d 00:00:00', strtotime('-6 days'))),
        'predano' => (int) Db::value('SELECT COUNT(*) FROM chat_conversations WHERE handover = 1 AND created_at >= ?', [date('Y-m-d 00:00:00', strtotime('-29 days'))]),
        'mesic' => $since(date('Y-m-d 00:00:00', strtotime('-29 days'))),
        'tokens' => Db::one('SELECT COALESCE(SUM(tokens_in),0) AS tin, COALESCE(SUM(tokens_out),0) AS tout FROM chat_conversations WHERE created_at >= ?', [date('Y-m-01 00:00:00')]),
        'palec' => (int) Db::value('SELECT COUNT(*) FROM chat_conversations WHERE rating = -1'),
    ];
    View::page('chatbot:admin', ['title' => 'Chatbot', 'active' => 'chatbot', 'list' => $list, 'stats' => $stats, 'f' => $f, 'ready' => Bot::ready()], 'admin');
});

Http::get('/admin/chatbot/statistiky', function () {
    Auth::require('chatbot');
    $days = in_array((int) Http::input('d'), [7, 30, 90], true) ? (int) Http::input('d') : 30;
    View::page('chatbot:stats', ['title' => 'Chatbot – statistiky', 'active' => 'chatbot', 's' => Stats::data($days), 'ready' => Bot::ready()], 'admin');
});

Http::get('/admin/chatbot/nastaveni', function () {
    Auth::require('chatbot');
    View::page('chatbot:settings', ['title' => 'Chatbot – nastavení', 'active' => 'chatbot', 's' => Settings::all(),
        'knowledge' => Settings::knowledge(), 'kinfo' => Settings::knowledgeInfo(), 'ready' => Bot::ready()], 'admin');
});

Http::post('/admin/chatbot/nastaveni', function () {
    $u = Auth::require('chatbot');
    Session::checkCsrf();
    $by = (string) $u['name'];
    Settings::set('enabled', Http::input('enabled') === '1' ? '1' : '0', $by);
    foreach (['greeting' => 600, 'quick' => 600] as $k => $max) Settings::set($k, mb_substr((string) ($_POST[$k] ?? ''), 0, $max), $by);
    $kn = str_replace("\r\n", "\n", trim((string) ($_POST['knowledge'] ?? '')));
    // beze změny proti výchozímu souboru → neukládat (další úpravy souboru v kódu se pak projeví)
    Settings::set('knowledge', $kn === trim(str_replace("\r\n", "\n", Settings::defaultKnowledge())) ? '' : mb_substr($kn, 0, 60000), $by);
    Session::flash('Nastavení chatbota je uložené. Platí hned od další zprávy.');
    Http::redirect('/admin/chatbot/nastaveni');
});

Http::get('/admin/chatbot/{id}', function (string $id) {
    Auth::require('chatbot');
    $c = Db::one('SELECT * FROM chat_conversations WHERE id = ?', [(int) $id]);
    if (!$c) { http_response_code(404); View::page('layout/message', ['title' => 'Rozhovor nenalezen', 'text' => 'Tento rozhovor neexistuje.'], 'admin'); return; }
    $msgs = Db::all('SELECT * FROM chat_messages WHERE conversation_id = ? ORDER BY id', [$c['id']]);
    View::page('chatbot:detail', ['title' => 'Chatbot – rozhovor', 'active' => 'chatbot', 'c' => $c, 'msgs' => $msgs], 'admin');
});
