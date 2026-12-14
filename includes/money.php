<?php
/** Plan prices are set, and platform income is reported, in this currency. */
const PLATFORM_CURRENCY = 'NGN';

/** Countries: name, currency, symbol, default time zone, units per US dollar (used to convert plan prices). */
function bookie_countries(): array
{
    $countries = [
        'NG' => ['Nigeria', 'NGN', '₦', 'Africa/Lagos', 1550],
        'GH' => ['Ghana', 'GHS', 'GH₵', 'Africa/Accra', 15.5],
        'KE' => ['Kenya', 'KES', 'KSh', 'Africa/Nairobi', 129],
        'ZA' => ['South Africa', 'ZAR', 'R', 'Africa/Johannesburg', 18],
        'US' => ['United States', 'USD', '$', 'America/New_York', 1],
        'GB' => ['United Kingdom', 'GBP', '£', 'Europe/London', 0.79],
        'DE' => ['Germany', 'EUR', '€', 'Europe/Berlin', 0.92],
    ];
    // rates saved under Admin > Plans & Pricing replace the ones above
    $saved = saved_rates();
    foreach ($countries as $code => $c) if (($saved[$c[1]] ?? 0) > 0) $countries[$code][4] = $saved[$c[1]];
    return $countries;
}
function saved_rates(bool $refresh = false): array
{
    static $rates = null;
    if ($rates === null || $refresh) {
        try { $rates = function_exists('val') ? json_decode((string)val("SELECT value FROM platform_settings WHERE name = 'rates'"), true) ?: [] : []; }
        catch (PDOException $ex) { $rates = []; }   // before setup has made the table
    }
    return $rates;
}
function bookie_currencies(): array
{
    $out = [];
    foreach (bookie_countries() as $c) $out[$c[1]] = [$c[2], $c[4]];
    return $out;
}
function money(float $amount, string $currency, int $decimals = 2): string
{
    return (bookie_currencies()[$currency][0] ?? $currency . ' ') . number_format($amount, $decimals);
}
/** Converts between currencies using the rates above. */
function convert_money(float $amount, string $from, string $to): float
{
    $rates = bookie_currencies();
    return $from === $to ? $amount : $amount / ($rates[$from][1] ?? 1) * ($rates[$to][1] ?? 1);
}
/** A plan price (set in naira) as charged in another currency, in whole units. */
function plan_price(float $naira, string $currency): float
{
    return round(convert_money($naira, PLATFORM_CURRENCY, $currency), 0);
}
/** Currency and symbol used by one business. */
function bookie_tenant_money(PDO $pdo, int $tenantId): array
{
    $st = $pdo->prepare('SELECT currency FROM tenants WHERE id = ?');
    $st->execute([$tenantId]);
    $cur = $st->fetchColumn() ?: 'NGN';
    return ['currency' => $cur, 'symbol' => bookie_currencies()[$cur][0] ?? $cur];
}
