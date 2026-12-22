<?php
namespace App\Core;

final class Validator
{
    /** Normalise a phone number to +93XXXXXXXXX (Afghanistan) or +<intl>. Returns null if invalid. */
    public static function phone(string $raw): ?string
    {
        $s = strtr($raw, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        $s = preg_replace('/[\s\-().]/', '', $s);
        if (strpos($s, '00') === 0) {
            $s = '+' . substr($s, 2);
        }
        if (preg_match('/^\+93(7\d{8})$/', $s, $m)) {
            return '+93' . $m[1];
        }
        if (preg_match('/^0(7\d{8})$/', $s, $m)) {
            return '+93' . $m[1];
        }
        if (preg_match('/^(7\d{8})$/', $s, $m)) {
            return '+93' . $m[1];
        }
        if (preg_match('/^\+[1-9]\d{7,14}$/', $s)) {
            return $s;
        }
        return null;
    }

    public static function email(string $v): ?string
    {
        $v = strtolower(trim($v));
        return filter_var($v, FILTER_VALIDATE_EMAIL) ? $v : null;
    }

    /** @return string[] list of translation keys describing what is wrong */
    public static function passwordIssues(string $pw): array
    {
        $issues = [];
        if (mb_strlen($pw) < 8) {
            $issues[] = 'val.pw_len';
        }
        if (!preg_match('/[A-Za-z\p{L}]/u', $pw) || !preg_match('/\d/', $pw)) {
            $issues[] = 'val.pw_mix';
        }
        return $issues;
    }

    public static function slug(string $s): string
    {
        $s = mb_strtolower(trim($s));
        $s = preg_replace('/[^\p{L}\p{N}]+/u', '-', $s);
        return trim($s, '-') ?: 'item';
    }
}
