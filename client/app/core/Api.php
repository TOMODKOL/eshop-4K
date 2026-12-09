<?php
declare(strict_types=1);

namespace App\Core;

/** API pro pomocníka na KANCL: klíč sync_token z config.php (hlavička Authorization: Bearer … nebo X-Sync-Token). */
final class Api
{
    public static function auth(): array
    {
        $token = (string) Config::get('sync_token', '');
        $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        $given = str_starts_with($auth, 'Bearer ') ? substr($auth, 7) : (string) ($_SERVER['HTTP_X_SYNC_TOKEN'] ?? '');
        if ($token === '' || !hash_equals($token, trim($given))) Http::json(['ok' => false, 'error' => 'unauthorized'], 401);
        if (Http::method() !== 'POST') return [];
        $raw = (string) file_get_contents('php://input');
        if (strlen($raw) > 20 * 1024 * 1024) Http::json(['ok' => false, 'error' => 'too large'], 413);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        $data = json_decode($raw, true);
        if (!is_array($data)) Http::json(['ok' => false, 'error' => 'invalid json'], 400);
        return $data;
    }
}
