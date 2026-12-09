<?php
declare(strict_types=1);

namespace App\Core;

/** Přihlášení kolegů do administrace. Každý má vlastní účet. */
final class Auth
{
    public static function user(): ?array
    {
        $id = Session::get('uid');
        if (!$id) return null;
        static $cache = null;
        if ($cache && (int) $cache['id'] === (int) $id) return $cache;
        $cache = Db::one('SELECT id, name, email, role, modules FROM users WHERE id = ? AND active = 1', [$id]);
        return $cache;
    }

    public static function attempt(string $email, string $pass): bool
    {
        $u = Db::one('SELECT * FROM users WHERE email = ? AND active = 1', [mb_strtolower(trim($email))]);
        if (!$u || !password_verify($pass, $u['pass_hash'])) return false;
        session_regenerate_id(true);
        Session::set('uid', (int) $u['id']);
        Db::exec('UPDATE users SET last_login = ? WHERE id = ?', [Db::now(), $u['id']]);
        return true;
    }

    public static function logout(): void
    {
        Session::forget('uid');
        session_regenerate_id(true);
    }

    /**
     * Přihlášení povinné. $what: null = jakýkoli kolega, 'admin' = jen správce,
     * název modulu (vratky, hlidac…) = kolega s přístupem k modulu.
     */
    public static function require(?string $what = null): array
    {
        $u = self::user();
        if (!$u) {
            Session::set('after_login', Http::path());
            Http::redirect('/admin/prihlaseni');
        }
        if ($what === 'admin' && $u['role'] !== 'admin') {
            http_response_code(403);
            View::page('layout/message', ['title' => 'Nemáte oprávnění', 'text' => 'Tuto část může upravovat jen správce.'], 'admin');
            exit;
        }
        if ($what !== null && $what !== 'admin' && !self::canUser($u, $what)) {
            http_response_code(403);
            View::page('layout/message', ['title' => 'Nemáte přístup', 'text' => 'Do části „' . App::moduleLabel($what) . '“ zatím nemáte přístup. Požádejte správce, ať vám ho přidá v části Kolegové.'], 'admin');
            exit;
        }
        return $u;
    }

    /** Moduly uložené u kolegy (jen ty, které aplikace zná). */
    public static function grantedModules(array $u): array
    {
        $list = array_filter(array_map('trim', explode(',', (string) ($u['modules'] ?? ''))));
        return array_values(array_intersect(array_keys(App::MODULES), $list));
    }

    /** Smí kolega do modulu? Modul musí být zapnutý; správce smí do všech zapnutých. */
    public static function canUser(array $u, string $module): bool
    {
        if (!isset(App::MODULES[$module]) || !Config::module($module)) return false;
        if (($u['role'] ?? '') === 'admin') return true;
        if (!empty(App::MODULES[$module]['admin'])) return false;   // modul jen pro správce
        return in_array($module, self::grantedModules($u), true);
    }

    public static function can(string $module): bool
    {
        $u = self::user();
        return $u !== null && self::canUser($u, $module);
    }

    /** Zapnuté moduly, do kterých kolega smí – v pořadí menu. */
    public static function modulesFor(array $u): array
    {
        return array_values(array_filter(array_keys(App::MODULES), fn($m) => self::canUser($u, $m)));
    }

    public static function normalizeModules(array $mods): string
    {
        return implode(',', array_values(array_intersect(array_keys(App::MODULES), array_map('strval', $mods))));
    }

    public static function createUser(string $name, string $email, string $pass, string $role = 'staff', array $modules = ['vratky']): int
    {
        return Db::insert('users', [
            'name' => $name,
            'email' => mb_strtolower(trim($email)),
            'pass_hash' => password_hash($pass, PASSWORD_DEFAULT),
            'role' => $role,
            'modules' => self::normalizeModules($modules),
            'active' => 1,
            'created_at' => Db::now(),
        ]);
    }
}
