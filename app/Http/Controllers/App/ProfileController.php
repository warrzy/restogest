<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use App\Domain\Audit\Actions\RecordAudit;
use App\Domain\Identity\Models\Membership;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\InternationalPhone;
use App\Support\Media\PrivateMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('app/profile/Edit', [
            'profile' => [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'phone' => $user->phone,
                'email_verified' => $user->hasVerifiedEmail(),
            ],
        ]);
    }

    public function update(Request $request, RecordAudit $audit): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
            'phone' => InternationalPhone::normalize($request->string('phone')->value()),
        ]);
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                if (User::query()->whereRaw('lower(email) = ?', [$value])->whereKeyNot($user->id)->exists()) {
                    $fail('Cette adresse e-mail est déjà utilisée par un autre compte.');
                }
            }],
            'phone' => ['required', new InternationalPhone],
        ]);

        $user->fill($validated);
        $emailChanged = $user->isDirty('email');
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }
        $audit->handle('profile.updated', $user, $user->current_organization_id, $user, ['email_changed' => $emailChanged]);

        return back()->with('success', $emailChanged
            ? 'Profil mis à jour. Confirmez votre nouvelle adresse e-mail grâce au lien envoyé.'
            : 'Profil mis à jour.');
    }

    public function password(Request $request, RecordAudit $audit): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->forceFill(['password' => $request->string('password')->value(), 'remember_token' => Str::random(60)])->save();
        // Les autres sessions ouvertes sont invalidées.
        auth()->guard('web')->logoutOtherDevices($request->string('password')->value());
        $audit->handle('profile.password_changed', $user, $user->current_organization_id, $user);

        return back()->with('success', 'Mot de passe modifié.');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $request->validate(['avatar' => ['required', ...PrivateMedia::IMAGE_RULES]]);

        $file = $request->file('avatar');
        abort_unless($file instanceof UploadedFile, 422);
        $user->forceFill(['avatar_path' => PrivateMedia::store($file, "users/{$user->ulid}", $user->avatar_path)])->save();

        return back()->with('success', 'Photo de profil mise à jour.');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        PrivateMedia::delete($user->avatar_path);
        $user->forceFill(['avatar_path' => null])->save();

        return back()->with('success', 'Photo de profil supprimée.');
    }

    /**
     * Avatar visible par son propriétaire et par les membres actifs d'une
     * organisation commune.
     */
    public function avatar(Request $request, User $user): StreamedResponse
    {
        /** @var User $viewer */
        $viewer = $request->user();
        $sharesOrganization = $viewer->is($user) || Membership::query()
            ->active()
            ->where('user_id', $viewer->id)
            ->whereIn('organization_id', Membership::query()->active()->where('user_id', $user->id)->select('organization_id'))
            ->exists();
        abort_unless($sharesOrganization, 404);

        return PrivateMedia::response($user->avatar_path);
    }
}
