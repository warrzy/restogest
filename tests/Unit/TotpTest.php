<?php

declare(strict_types=1);

use App\Support\Security\Totp;

// Vecteurs de test officiels RFC 6238 (annexe B), secret ASCII « 12345678901234567890 », SHA-1, 8 chiffres
// tronqués aux 6 derniers chiffres pour notre configuration.
it('respecte les vecteurs de la RFC 6238', function (int $time, string $expected): void {
    $secret = Totp::base32Encode('12345678901234567890');
    expect(Totp::code($secret, $time))->toBe(substr($expected, -6));
})->with([
    [59, '94287082'],
    [1111111109, '07081804'],
    [1111111111, '14050471'],
    [1234567890, '89005924'],
    [2000000000, '69279037'],
]);

it('accepte une dérive d\'un pas et refuse au-delà', function (): void {
    $secret = Totp::generateSecret();
    $now = 1_800_000_000;
    expect(Totp::verify($secret, Totp::code($secret, $now - 30), $now))->not->toBeNull()
        ->and(Totp::verify($secret, Totp::code($secret, $now - 90), $now))->toBeNull()
        ->and(Totp::verify($secret, 'abcdef', $now))->toBeNull();
});

it('encode et décode le base32 sans perte', function (): void {
    $raw = random_bytes(20);
    expect(Totp::base32Decode(Totp::base32Encode($raw)))->toBe($raw);
});
