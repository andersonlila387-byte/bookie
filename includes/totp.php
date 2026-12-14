<?php
/* Six-digit authenticator codes (RFC 6238, 30 seconds), as used by Google Authenticator and similar apps. */

const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function totp_secret(): string
{
    $out = '';
    for ($i = 0; $i < 32; $i++) $out .= BASE32[random_int(0, 31)];
    return $out;
}

function totp_code(string $secret, int $time): string
{
    $bits = '';
    foreach (str_split($secret) as $c) $bits .= str_pad(decbin((int)strpos(BASE32, $c)), 5, '0', STR_PAD_LEFT);
    $key = '';
    foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $key .= chr(bindec($byte));
    $hash = hash_hmac('sha1', pack('N*', 0, intdiv($time, 30)), $key, true);
    $at = ord($hash[19]) & 15;
    $number = (unpack('N', substr($hash, $at, 4))[1] & 0x7fffffff) % 1000000;
    return str_pad((string)$number, 6, '0', STR_PAD_LEFT);
}

/** Accepts the current code and the ones just before and after it, for clocks that drift. */
function totp_ok(string $secret, string $code): bool
{
    $code = preg_replace('/\s/', '', $code);
    foreach ([0, -30, 30] as $drift) if (hash_equals(totp_code($secret, time() + $drift), $code)) return true;
    return false;
}
