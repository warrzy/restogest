<?php

declare(strict_types=1);

namespace App\Domain\Platform;

use App\Domain\Audit\Actions\RecordAudit;
use App\Models\User;
use App\Support\Security\Totp;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Double authentification TOTP des administrateurs de plateforme.
 * Secret chiffré en base, codes de secours à usage unique stockés hachés.
 */
final readonly class TwoFactorAuthentication
{
    public const string SESSION_PASSED = 'platform.2fa_at';

    private const string SESSION_LAST_STEP = 'platform.2fa_last_step';

    public function __construct(private RecordAudit $audit) {}

    /** Prépare un secret non confirmé (remplace un secret en attente). */
    public function begin(User $user): string
    {
        $secret = Totp::generateSecret();
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();

        return $secret;
    }

    /** @return list<string>|null codes de secours en clair (affichés une seule fois) */
    public function confirm(User $user, string $code, Request $request): ?array
    {
        if ($user->two_factor_secret === null || Totp::verify($user->two_factor_secret, $code) === null) {
            return null;
        }
        $codes = $this->newRecoveryCodes();
        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => array_map(fn (string $c): string => hash('sha256', $c), $codes),
        ])->save();
        $this->markPassed($request);
        $this->audit->handle('platform.2fa.enabled', $user, null, $user);

        return $codes;
    }

    public function challenge(User $user, string $code, Request $request): bool
    {
        if (! $user->hasTwoFactorEnabled()) {
            return false;
        }
        $code = trim($code);
        $step = Totp::verify((string) $user->two_factor_secret, $code);
        // Un même code n'est pas rejouable dans la session.
        if ($step !== null && $step !== $request->session()->get(self::SESSION_LAST_STEP)) {
            $request->session()->put(self::SESSION_LAST_STEP, $step);
            $this->markPassed($request);
            $this->audit->handle('platform.2fa.passed', $user, null, $user);

            return true;
        }

        $hash = hash('sha256', strtoupper(str_replace(' ', '', $code)));
        $remaining = $user->two_factor_recovery_codes ?? [];
        $index = array_search($hash, $remaining, true);
        if ($index !== false) {
            unset($remaining[$index]);
            $user->forceFill(['two_factor_recovery_codes' => array_values($remaining)])->save();
            $this->markPassed($request);
            $this->audit->handle('platform.2fa.recovery_code_used', $user, null, $user, ['remaining' => count($remaining)]);

            return true;
        }
        $this->audit->handle('platform.2fa.failed', $user, null, $user);

        return false;
    }

    /** @return list<string> */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => array_map(fn (string $c): string => hash('sha256', $c), $codes)])->save();
        $this->audit->handle('platform.2fa.recovery_codes_regenerated', $user, null, $user);

        return $codes;
    }

    public function passed(Request $request): bool
    {
        return $request->session()->has(self::SESSION_PASSED);
    }

    private function markPassed(Request $request): void
    {
        $request->session()->put(self::SESSION_PASSED, now()->getTimestamp());
    }

    /** @return list<string> */
    private function newRecoveryCodes(): array
    {
        return array_map(fn (): string => strtoupper(Str::random(5).'-'.Str::random(5)), range(1, 8));
    }
}
