<?php
namespace App\Core;

final class Lang
{
    public const SUPPORTED = [
        'fa' => ['name' => 'دری', 'dir' => 'rtl'],
        'en' => ['name' => 'English', 'dir' => 'ltr'],
    ];
    private static string $code = 'fa';
    private static array $dict = [];
    private static array $fallback = [];

    public static function init(): void
    {
        $c = $_COOKIE['lang'] ?? null;
        if (!is_string($c) || !isset(self::SUPPORTED[$c])) {
            $c = (string)Settings::get('default_lang', 'fa');
        }
        self::$code = isset(self::SUPPORTED[$c]) ? $c : 'fa';
        self::$dict = require APP_PATH . '/lang/' . self::$code . '.php';
        self::$fallback = self::$code === 'en' ? [] : require APP_PATH . '/lang/en.php';
    }

    public static function code(): string
    {
        return self::$code;
    }

    public static function dir(): string
    {
        return self::SUPPORTED[self::$code]['dir'];
    }

    public static function isFa(): bool
    {
        return self::$code === 'fa';
    }

    public static function get(string $key, array $r = []): string
    {
        $s = self::$dict[$key] ?? self::$fallback[$key] ?? $key;
        foreach ($r as $k => $v) {
            $s = str_replace(':' . $k, (string)$v, $s);
        }
        return $s;
    }

    /** Convert Latin digits to Persian digits when the UI language is Dari. */
    public static function digits(string $s): string
    {
        if (self::$code !== 'fa') {
            return $s;
        }
        return strtr($s, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
            ',' => '٬',
        ]);
    }
}
