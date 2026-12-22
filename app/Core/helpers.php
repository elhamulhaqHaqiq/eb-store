<?php
use App\Core\{Lang, Request, Settings, Session, Csrf};
use App\Services\Currency;

function env(string $key, $default = null)
{
    $v = $_ENV[$key] ?? (getenv($key) !== false ? getenv($key) : null);
    return ($v === null || $v === '') ? $default : $v;
}

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return Request::base() . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . $path) . '?v=' . ASSET_VERSION;
}

function upload_url(?string $path): string
{
    return $path ? url('uploads/' . $path) : asset('img/placeholder.svg');
}

function t(string $key, array $r = []): string
{
    return Lang::get($key, $r);
}

/** Pick a localised column: loc($row,'name') reads name_fa / name_en with fallback. */
function loc(?array $row, string $field): string
{
    if (!$row) {
        return '';
    }
    $primary = $row[$field . '_' . Lang::code()] ?? '';
    if ($primary !== '' && $primary !== null) {
        return (string)$primary;
    }
    return (string)($row[$field . '_fa'] ?? $row[$field . '_en'] ?? '');
}

function csrf_field(): string
{
    return Csrf::field();
}

function old(string $key, $default = '')
{
    return e(Session::old($key, $default));
}

function store_name(): string
{
    return (string)Settings::get('store_name', 'EB Sales Center');
}

function money(float $usd): string
{
    return Currency::format($usd);
}

function num($n, int $decimals = 0): string
{
    return Lang::digits(number_format((float)$n, $decimals, '.', ','));
}

function icon(string $name, string $class = 'ic'): string
{
    return '<svg class="' . e($class) . '" aria-hidden="true"><use href="#i-' . e($name) . '"/></svg>';
}

function g2j(int $gy, int $gm, int $gd): array
{
    $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $gdm[$gm - 1];
    $jy = -1595 + (33 * intdiv($days, 12053));
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + intdiv($days, 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + intdiv($days - 186, 30);
        $jd = 1 + (($days - 186) % 30);
    }
    return [$jy, $jm, $jd];
}

/** Format a date: Afghan solar-hijri (شمسی) in Dari, ISO-like in English. */
function fdate($dt, bool $time = false): string
{
    if (!$dt) {
        return '—';
    }
    $ts = is_numeric($dt) ? (int)$dt : strtotime((string)$dt);
    if (!$ts) {
        return '—';
    }
    if (Lang::isFa()) {
        static $months = ['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'];
        [$jy, $jm, $jd] = g2j((int)date('Y', $ts), (int)date('n', $ts), (int)date('j', $ts));
        $s = "$jd {$months[$jm - 1]} $jy" . ($time ? ' — ' . date('H:i', $ts) : '');
        return Lang::digits($s);
    }
    return date($time ? 'M j, Y · H:i' : 'M j, Y', $ts);
}

function status_badge(string $status): string
{
    return '<span class="badge st-' . e($status) . '">' . e(t('status.' . $status)) . '</span>';
}

function paginate_links(int $page, int $pages, string $baseQuery = ''): string
{
    if ($pages <= 1) {
        return '';
    }
    $out = '<nav class="pager" aria-label="pagination">';
    $mk = function (int $p, string $label, bool $active = false, bool $disabled = false) use ($baseQuery): string {
        if ($disabled) {
            return '<span class="pg disabled">' . $label . '</span>';
        }
        $q = $baseQuery . ($baseQuery === '' ? '' : '&') . 'page=' . $p;
        return '<a class="pg' . ($active ? ' active' : '') . '" href="?' . e($q) . '">' . $label . '</a>';
    };
    $out .= $mk($page - 1, icon(Lang::isFa() ? 'chevron-right' : 'chevron-left'), false, $page <= 1);
    $start = max(1, $page - 2);
    $end = min($pages, $page + 2);
    if ($start > 1) {
        $out .= $mk(1, Lang::digits('1'));
        if ($start > 2) {
            $out .= '<span class="pg gap">…</span>';
        }
    }
    for ($i = $start; $i <= $end; $i++) {
        $out .= $mk($i, Lang::digits((string)$i), $i === $page);
    }
    if ($end < $pages) {
        if ($end < $pages - 1) {
            $out .= '<span class="pg gap">…</span>';
        }
        $out .= $mk($pages, Lang::digits((string)$pages));
    }
    $out .= $mk($page + 1, icon(Lang::isFa() ? 'chevron-left' : 'chevron-right'), false, $page >= $pages);
    return $out . '</nav>';
}

function afghan_provinces(): array
{
    return [
        'kabul' => ['کابل', 'Kabul'], 'herat' => ['هرات', 'Herat'], 'balkh' => ['بلخ', 'Balkh'],
        'kandahar' => ['کندهار', 'Kandahar'], 'nangarhar' => ['ننگرهار', 'Nangarhar'], 'kunduz' => ['کندز', 'Kunduz'],
        'parwan' => ['پروان', 'Parwan'], 'bamyan' => ['بامیان', 'Bamyan'], 'ghazni' => ['غزنی', 'Ghazni'],
        'helmand' => ['هلمند', 'Helmand'], 'badakhshan' => ['بدخشان', 'Badakhshan'], 'takhar' => ['تخار', 'Takhar'],
        'baghlan' => ['بغلان', 'Baghlan'], 'samangan' => ['سمنگان', 'Samangan'], 'jawzjan' => ['جوزجان', 'Jawzjan'],
        'faryab' => ['فاریاب', 'Faryab'], 'sar-e-pol' => ['سرپل', 'Sar-e Pol'], 'badghis' => ['بادغیس', 'Badghis'],
        'ghor' => ['غور', 'Ghor'], 'daykundi' => ['دایکندی', 'Daykundi'], 'uruzgan' => ['ارزگان', 'Uruzgan'],
        'zabul' => ['زابل', 'Zabul'], 'paktia' => ['پکتیا', 'Paktia'], 'paktika' => ['پکتیکا', 'Paktika'],
        'khost' => ['خوست', 'Khost'], 'logar' => ['لوگر', 'Logar'], 'wardak' => ['میدان وردک', 'Maidan Wardak'],
        'kapisa' => ['کاپیسا', 'Kapisa'], 'panjshir' => ['پنجشیر', 'Panjshir'], 'laghman' => ['لغمان', 'Laghman'],
        'kunar' => ['کنر', 'Kunar'], 'nuristan' => ['نورستان', 'Nuristan'], 'nimroz' => ['نیمروز', 'Nimroz'],
        'farah' => ['فراه', 'Farah'],
    ];
}

function province_name(string $key): string
{
    $p = afghan_provinces()[$key] ?? null;
    return $p ? $p[Lang::isFa() ? 0 : 1] : $key;
}

function absolute_upload(?string $path): string
{
    $base = rtrim((string)env('APP_URL', ''), '/');
    if ($base === '') {
        $base = (\App\Core\Request::isHttps() ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . \App\Core\Request::base();
    }
    return $base . '/' . ltrim(substr(upload_url($path), strlen(\App\Core\Request::base())), '/');
}

function aurl(string $path = ''): string
{
    return \App\Core\AdminAuth::url($path);
}

function can(string $perm): bool
{
    return \App\Core\AdminAuth::can($perm);
}

function rate_fmt(float $v): string
{
    return Lang::digits(number_format($v, $v >= 1 ? 2 : 4, '.', ','));
}

function rate_trend(array $r): string
{
    if ($r['prev_sell'] === null || (float)$r['prev_sell'] == (float)$r['afn_sell']) {
        return 'flat';
    }
    return (float)$r['afn_sell'] > (float)$r['prev_sell'] ? 'up' : 'down';
}

function rating_stars(float $avg): string
{
    $out = '<span class="stars" role="img" aria-label="' . e(number_format($avg, 1)) . '/5">';
    for ($i = 1; $i <= 5; $i++) {
        $out .= '<span class="star' . ($avg >= $i - 0.25 ? ' on' : '') . '">' . icon('star') . '</span>';
    }
    return $out . '</span>';
}
