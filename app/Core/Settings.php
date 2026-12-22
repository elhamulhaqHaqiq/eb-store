<?php
namespace App\Core;

final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                foreach (Db::all('SELECT `key`, `value` FROM settings') as $r) {
                    self::$cache[$r['key']] = $r['value'];
                }
            } catch (\Throwable $e) {
                // database not ready (installer)
            }
        }
        return self::$cache;
    }

    public static function get(string $key, $default = null)
    {
        $all = self::all();
        return (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') ? $all[$key] : $default;
    }

    public static function set(string $key, string $value): void
    {
        Db::run(
            'INSERT INTO settings(`key`,`value`) VALUES(?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)',
            [$key, $value]
        );
        self::$cache = null;
    }
}
