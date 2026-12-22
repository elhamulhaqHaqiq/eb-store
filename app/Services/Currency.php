<?php
namespace App\Services;

use App\Core\{Db, Lang, Settings};

/**
 * Exchange rates are stored as "AFN per 1 unit of currency".
 * Product prices are stored in USD (base currency) and converted for display.
 */
final class Currency
{
    public const META = [
        'AFN' => ['sym' => '؋', 'dec' => 0, 'before' => false, 'fa' => 'افغانی', 'en' => 'AFN'],
        'USD' => ['sym' => '$', 'dec' => 2, 'before' => true],
        'EUR' => ['sym' => '€', 'dec' => 2, 'before' => true],
        'GBP' => ['sym' => '£', 'dec' => 2, 'before' => true],
        'PKR' => ['dec' => 0, 'before' => false, 'fa' => 'روپیه پاکستانی', 'en' => 'PKR'],
        'INR' => ['dec' => 0, 'before' => false, 'fa' => 'روپیه هند', 'en' => 'INR'],
        'IRR' => ['dec' => 0, 'before' => false, 'fa' => 'ریال ایران', 'en' => 'IRR'],
        'AED' => ['dec' => 2, 'before' => false, 'fa' => 'درهم امارات', 'en' => 'AED'],
        'SAR' => ['dec' => 2, 'before' => false, 'fa' => 'ریال سعودی', 'en' => 'SAR'],
        'CNY' => ['dec' => 2, 'before' => false, 'fa' => 'یوان چین', 'en' => 'CNY'],
        'TRY' => ['dec' => 2, 'before' => false, 'fa' => 'لیر ترکیه', 'en' => 'TRY'],
    ];

    private static ?array $rates = null;

    /** @return array<string,array> keyed by code */
    public static function rates(): array
    {
        if (self::$rates === null) {
            self::$rates = [];
            try {
                foreach (Db::all('SELECT * FROM currency_rates ORDER BY sort_order, code') as $r) {
                    self::$rates[$r['code']] = $r;
                }
            } catch (\Throwable $e) {
            }
        }
        return self::$rates;
    }

    /** Currencies customers may pick (enabled rows). */
    public static function enabled(): array
    {
        return array_filter(self::rates(), fn($r) => (int)$r['is_enabled'] === 1);
    }

    public static function ticker(): array
    {
        return array_values(array_filter(self::rates(), fn($r) => (int)$r['show_in_ticker'] === 1 && $r['code'] !== 'AFN'));
    }

    public static function current(): string
    {
        $c = $_COOKIE['cur'] ?? '';
        $enabled = self::enabled();
        if (is_string($c) && isset($enabled[$c])) {
            return $c;
        }
        $d = (string)Settings::get('default_currency', 'AFN');
        return isset($enabled[$d]) ? $d : 'AFN';
    }

    public static function afnPer(string $code): float
    {
        if ($code === 'AFN') {
            return 1.0;
        }
        $r = self::rates()[$code]['afn_sell'] ?? 0;
        return (float)$r > 0 ? (float)$r : ($code === 'USD' ? 67.0 : 1.0);
    }

    public static function convert(float $usd, ?string $code = null): float
    {
        $code = $code ?: self::current();
        if ($code === 'USD') {
            return $usd;
        }
        return $usd * self::afnPer('USD') / self::afnPer($code);
    }

    public static function toUsd(float $amount, ?string $code = null): float
    {
        $code = $code ?: self::current();
        return $code === 'USD' ? $amount : $amount * self::afnPer($code) / self::afnPer('USD');
    }

    public static function format(float $usd, ?string $code = null): string
    {
        $code = $code ?: self::current();
        return self::fmt(self::convert($usd, $code), $code);
    }

    /** Format an amount that is already expressed in $code. */
    public static function fmt(float $amount, string $code): string
    {
        $m = self::META[$code] ?? ['dec' => 2, 'before' => false, 'en' => $code, 'fa' => $code];
        $dec = $m['dec'];
        if ($code === 'AFN') {
            $amount = round($amount);
        }
        $n = Lang::digits(number_format($amount, $dec, '.', ','));
        if (!empty($m['before'])) {
            return $m['sym'] . $n;
        }
        $label = Lang::isFa() ? ($m['fa'] ?? $code) : ($m['en'] ?? $code);
        return $n . ' ' . $label;
    }

    /** Format a stored order total using the rates frozen at purchase time. */
    public static function fmtOrder(float $usd, array $order): string
    {
        $code = $order['currency'] ?: 'AFN';
        $usdAfn = (float)$order['rate_usd_afn'] ?: self::afnPer('USD');
        $curAfn = (float)$order['rate_cur_afn'] ?: self::afnPer($code);
        $amount = $code === 'USD' ? $usd : $usd * $usdAfn / ($curAfn ?: 1);
        return self::fmt($amount, $code);
    }

    public static function lastUpdated(): ?string
    {
        $v = null;
        foreach (self::rates() as $r) {
            if (!empty($r['fetched_at']) && ($v === null || $r['fetched_at'] > $v)) {
                $v = $r['fetched_at'];
            }
        }
        return $v;
    }

    public static function sourceKey(): string
    {
        $usd = self::rates()['USD'] ?? null;
        return $usd['source'] ?? 'manual';
    }

    public static function stale(): bool
    {
        $mins = max(5, (int)Settings::get('rates_interval_min', 60));
        $last = (int)Settings::get('rates_last_attempt', 0);
        return (time() - $last) > $mins * 60;
    }

    /**
     * Pull fresh rates from the configured sources (in order) and store them.
     * @return array{ok:bool,source:?string,updated:int,errors:string[]}
     */
    public static function refresh(): array
    {
        Settings::set('rates_last_attempt', (string)time());
        $sources = array_filter(array_map('trim', explode(',', (string)Settings::get('rates_sources', 'aib,dab'))), fn($x) => in_array($x, ['aib', 'dab'], true));
        $errors = [];
        if (!$sources) {
            return ['ok' => false, 'source' => null, 'updated' => 0, 'errors' => ['Manual mode: automatic sync is disabled']];
        }
        foreach ($sources as $src) {
            try {
                $url = (string)Settings::get('rates_' . $src . '_url', '');
                if ($url === '') {
                    throw new \RuntimeException('URL not configured');
                }
                $rows = self::parse(self::http($url));
                $usd = $rows['USD'] ?? null;
                if (!$usd || $usd[1] < 20 || $usd[1] > 500) {
                    throw new \RuntimeException('USD rate not found or out of range');
                }
                $n = 0;
                foreach ($rows as $code => [$buy, $sell]) {
                    $n += Db::run(
                        'UPDATE currency_rates SET prev_sell=IF(afn_sell<>?,afn_sell,prev_sell), afn_buy=?, afn_sell=?, source=?, fetched_at=NOW()
                         WHERE code=? AND is_locked=0',
                        [$sell, $buy, $sell, $src, $code]
                    )->rowCount();
                }
                Settings::set('rates_last_ok', date('c'));
                Settings::set('rates_last_error', '');
                self::$rates = null;
                return ['ok' => true, 'source' => $src, 'updated' => $n, 'errors' => $errors];
            } catch (\Throwable $e) {
                $errors[] = strtoupper($src) . ': ' . $e->getMessage();
            }
        }
        Settings::set('rates_last_error', date('c') . ' — ' . implode(' | ', $errors));
        return ['ok' => false, 'source' => null, 'updated' => 0, 'errors' => $errors];
    }

    private static function http(string $url): string
    {
        if (!preg_match('#^https?://#i', $url)) {
            throw new \RuntimeException('Invalid URL');
        }
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_USERAGENT => 'Mozilla/5.0 (compatible; EBStoreRates/1.0)',
                CURLOPT_HTTPHEADER => ['Accept: text/html,application/json;q=0.9,*/*;q=0.8', 'Accept-Language: fa,en;q=0.8'],
            ]);
            $body = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($body === false || $status >= 400) {
                throw new \RuntimeException("HTTP $status $err");
            }
            return (string)$body;
        }
        $ctx = stream_context_create(['http' => ['timeout' => 8, 'header' => "User-Agent: Mozilla/5.0\r\n"]]);
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            throw new \RuntimeException('Request failed');
        }
        return $body;
    }

    /** @return array<string,array{0:float,1:float}> code => [buy, sell] */
    private static function parse(string $body): array
    {
        $trim = ltrim($body);
        if ($trim !== '' && ($trim[0] === '{' || $trim[0] === '[')) {
            $data = json_decode($trim, true);
            $out = [];
            if (is_array($data)) {
                self::walkJson($data, $out);
            }
            return $out;
        }
        return self::parseHtml($body);
    }

    private static function walkJson(array $node, array &$out): void
    {
        $code = $node['code'] ?? $node['currency'] ?? $node['symbol'] ?? null;
        if (is_string($code) && preg_match('/^[A-Za-z]{3}$/', $code)) {
            $buy = $node['buy'] ?? $node['buying'] ?? $node['bid'] ?? null;
            $sell = $node['sell'] ?? $node['selling'] ?? $node['ask'] ?? $node['rate'] ?? null;
            if (is_numeric($sell) || is_numeric($buy)) {
                $b = (float)($buy ?? $sell);
                $s = (float)($sell ?? $buy);
                $out[strtoupper($code)] = [min($b, $s), max($b, $s)];
            }
        }
        foreach ($node as $child) {
            if (is_array($child)) {
                self::walkJson($child, $out);
            }
        }
    }

    private static function parseHtml(string $html): array
    {
        $out = [];
        libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        $xp = new \DOMXPath($doc);
        $digits = ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', '٬' => ','];
        foreach ($xp->query('//tr') as $tr) {
            $code = null;
            $nums = [];
            foreach ($xp->query('./td|./th', $tr) as $cell) {
                $text = trim(preg_replace('/\s+/u', ' ', strtr($cell->textContent, $digits)));
                if ($code === null && preg_match('/\b(USD|EUR|GBP|PKR|INR|IRR|AED|SAR|CNY|TRY)\b/i', $text, $m)) {
                    $code = strtoupper($m[1]);
                    continue;
                }
                $n = str_replace(',', '', $text);
                if (preg_match('/^\d+(\.\d+)?$/', $n)) {
                    $nums[] = (float)$n;
                }
            }
            if ($code !== null && $nums) {
                $a = $nums[0];
                $b = $nums[1] ?? $nums[0];
                $out[$code] = [min($a, $b), max($a, $b)];
            }
        }
        return $out;
    }
}
