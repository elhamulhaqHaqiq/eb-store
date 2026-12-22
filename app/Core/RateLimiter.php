<?php
namespace App\Core;

final class RateLimiter
{
    public static function tooMany(string $scope, string $key, int $max = 5, int $minutes = 15): bool
    {
        $n = (int)Db::val(
            'SELECT COUNT(*) FROM login_attempts WHERE scope=? AND `key`=? AND created_at > (NOW() - INTERVAL ? MINUTE)',
            [$scope, $key, $minutes]
        );
        return $n >= $max;
    }

    public static function hit(string $scope, string $key): void
    {
        Db::insert('login_attempts', ['scope' => $scope, 'key' => $key, 'ip' => Request::ip()]);
        if (random_int(1, 50) === 1) {
            Db::run('DELETE FROM login_attempts WHERE created_at < (NOW() - INTERVAL 1 DAY)');
        }
    }

    public static function clear(string $scope, string $key): void
    {
        Db::run('DELETE FROM login_attempts WHERE scope=? AND `key`=?', [$scope, $key]);
    }
}
