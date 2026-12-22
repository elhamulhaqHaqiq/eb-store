<?php
namespace App\Controllers\Admin;

use App\Core\{Db, Request, Settings};
use App\Services\Currency;

final class SettingsController extends Base
{
    private const KEYS = [
        'store_name', 'store_tagline_fa', 'store_tagline_en', 'contact_phone', 'contact_whatsapp', 'contact_email',
        'address_fa', 'address_en', 'default_lang', 'default_currency', 'free_shipping_usd', 'shipping_default_usd',
        'max_qty_per_item', 'bank_instructions_fa', 'bank_instructions_en', 'facebook_url', 'instagram_url', 'telegram_url',
    ];

    public function settings(): void
    {
        $this->guard('settings');
        $this->page('settings', ['title' => t('admin.settings'), 's' => Settings::all()]);
    }

    public function settingsSave(): void
    {
        $this->guard('settings');
        foreach (self::KEYS as $k) {
            $v = Request::str($k);
            if ($k === 'default_lang' && !in_array($v, ['fa', 'en'], true)) {
                continue;
            }
            Settings::set($k, mb_substr($v, 0, 2000));
        }
        $this->audit('settings.save', 'settings');
        $this->done('admin.saved', 'settings');
    }

    // ---------- Exchange rates ----------
    public function rates(): void
    {
        $this->guard('rates');
        $this->page('rates', [
            'title' => t('admin.rates'), 's' => Settings::all(),
            'rows' => Db::all('SELECT * FROM currency_rates ORDER BY sort_order, code'),
        ]);
    }

    public function ratesRefresh(): void
    {
        $this->guard('rates');
        $r = Currency::refresh();
        $this->audit('rates.refresh', 'rates', null, ['ok' => $r['ok'], 'source' => $r['source']]);
        if ($r['ok']) {
            \App\Core\Session::flash('success', t('rates.refreshed', ['src' => strtoupper((string)$r['source']), 'n' => $r['updated']]));
        } else {
            \App\Core\Session::flash('error', t('rates.refresh_failed') . ' ' . implode(' | ', $r['errors']));
        }
        \App\Core\Response::redirect(aurl('rates'));
    }

    public function ratesSave(): void
    {
        $this->guard('rates');
        foreach (['rates_sources', 'rates_aib_url', 'rates_dab_url'] as $k) {
            Settings::set($k, Request::str($k));
        }
        Settings::set('rates_interval_min', (string)max(5, Request::int('rates_interval_min', 60)));
        foreach (Request::arr('rate') as $code => $r) {
            $code = strtoupper((string)$code);
            if (!isset(Currency::META[$code]) || $code === 'AFN') {
                continue;
            }
            $sell = (float)($r['sell'] ?? 0);
            $buy = (float)($r['buy'] ?? 0) ?: $sell;
            $upd = [
                'is_enabled' => isset($r['enabled']) ? 1 : 0,
                'show_in_ticker' => isset($r['ticker']) ? 1 : 0,
                'is_locked' => isset($r['locked']) ? 1 : 0,
            ];
            if ($sell > 0) {
                $cur = Db::one('SELECT afn_sell FROM currency_rates WHERE code=?', [$code]);
                if ($cur && abs((float)$cur['afn_sell'] - $sell) > 0.0000001) {
                    $upd += ['prev_sell' => $cur['afn_sell'], 'afn_sell' => $sell, 'afn_buy' => $buy, 'source' => 'manual', 'fetched_at' => date('Y-m-d H:i:s')];
                }
            }
            Db::update('currency_rates', $upd, 'code=?', [$code]);
        }
        $this->audit('rates.save', 'rates');
        $this->done('admin.saved', 'rates');
    }

    // ---------- Shipping ----------
    public function shipping(): void
    {
        $this->guard('shipping');
        $zones = [];
        foreach (Db::all('SELECT * FROM shipping_zones') as $z) {
            $zones[$z['province']] = $z;
        }
        $this->page('shipping', [
            'title' => t('admin.shipping'), 'zones' => $zones, 's' => Settings::all(),
        ]);
    }

    public function shippingSave(): void
    {
        $this->guard('shipping');
        foreach (Request::arr('zone') as $prov => $z) {
            if (!isset(afghan_provinces()[$prov])) {
                continue;
            }
            Db::run(
                'INSERT INTO shipping_zones(province, fee_usd, eta_days, is_active) VALUES(?,?,?,?)
                 ON DUPLICATE KEY UPDATE fee_usd=VALUES(fee_usd), eta_days=VALUES(eta_days), is_active=VALUES(is_active)',
                [$prov, max(0, (float)($z['fee'] ?? 0)), max(1, (int)($z['eta'] ?? 3)), isset($z['active']) ? 1 : 0]
            );
        }
        Settings::set('free_shipping_usd', (string)max(0, Request::float('free_shipping_usd')));
        Settings::set('shipping_default_usd', (string)max(0, Request::float('shipping_default_usd')));
        $this->audit('shipping.save', 'shipping');
        $this->done('admin.saved', 'shipping');
    }
}
