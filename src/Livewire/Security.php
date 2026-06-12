<?php

namespace Devdojo\Accounts\Livewire;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Carbon\Carbon;
use Devdojo\Auth\Actions\TwoFactorAuth\DisableTwoFactorAuthentication;
use Devdojo\Auth\Actions\TwoFactorAuth\GenerateNewRecoveryCodes;
use Devdojo\Accounts\Events\AccountDeleted;
use Devdojo\Accounts\Events\PasswordUpdated;
use Devdojo\Accounts\Events\RecoveryCodesRegenerated;
use Devdojo\Accounts\Events\SessionRevoked;
use Devdojo\Accounts\Events\TwoFactorEnabled;
use Devdojo\Accounts\Accounts;
use Devdojo\Accounts\Support\Device;
use Devdojo\Accounts\Support\PasswordRules;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session as SessionFacade;
use Illuminate\Support\Str;
use Livewire\Component;
use PragmaRX\Google2FA\Google2FA;

class Security extends Component
{
    /** Which inline form is currently expanded. */
    public ?string $open = null;

    /** Per-section success messages. */
    public array $status = [];

    // — Password form
    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $signOutOtherDevices = true;

    // — Two-factor setup
    public string $twoFactorCode = '';

    public array $recoveryCodes = [];

    // — Delete account form
    public string $confirmPhrase = '';

    public string $deletePassword = '';

    protected function user()
    {
        return auth()->user();
    }

    public function openForm(string $key): void
    {
        $this->resetForms();
        $this->open = $key;
    }

    public function closeForm(): void
    {
        // Abandoning an unconfirmed two-factor setup discards the secret.
        if ($this->open === 'two-factor-setup' && is_null($this->user()->two_factor_confirmed_at)) {
            $this->user()->forceFill(['two_factor_secret' => null])->save();
        }

        $this->resetForms();
    }

    protected function resetForms(): void
    {
        $this->resetErrorBag();
        $this->resetValidation();
        $this->reset(
            'open', 'current_password', 'password', 'password_confirmation',
            'twoFactorCode', 'recoveryCodes', 'confirmPhrase', 'deletePassword',
        );
        $this->signOutOtherDevices = true;
        $this->status = [];
    }

    /*
    |----------------------------------------------------------------------
    | Password
    |----------------------------------------------------------------------
    */

    public function savePassword(): void
    {
        abort_unless(Accounts::feature('password'), 403);

        $user = $this->user();

        $rules = ['password' => PasswordRules::rules(confirmed: true)];

        if (filled($user->password)) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        $messages = [
            'current_password.current_password' => __('accounts::ui.security.password.current_invalid'),
        ];

        $this->validate($rules, $messages);

        $newPassword = $this->password;
        $signOutOthers = $this->signOutOtherDevices;

        $user->forceFill(['password' => Hash::make($newPassword)])->save();

        if ($signOutOthers) {
            Auth::logoutOtherDevices($newPassword);
            $this->deleteOtherSessionRecords();
        }

        event(new PasswordUpdated($user->fresh()));

        $this->resetForms();
        $this->status['password'] = __('accounts::ui.security.password.updated');
    }

    /*
    |----------------------------------------------------------------------
    | Two-factor authentication (TOTP)
    |----------------------------------------------------------------------
    */

    public function enableTwoFactor(): void
    {
        abort_unless(Accounts::twoFactorAvailable(), 403);

        $google2fa = new Google2FA;

        $this->user()->forceFill([
            'two_factor_secret' => encrypt($google2fa->generateSecretKey()),
            'two_factor_confirmed_at' => null,
        ])->save();

        $this->openForm('two-factor-setup');
    }

    public function confirmTwoFactor(): void
    {
        abort_unless(Accounts::twoFactorAvailable(), 403);

        $this->validate(['twoFactorCode' => ['required', 'digits:6']]);

        $user = $this->user();
        $secret = decrypt($user->two_factor_secret);

        $google2fa = new Google2FA;

        if (! $google2fa->verifyKey($secret, $this->twoFactorCode)) {
            $this->addError('twoFactorCode', __('accounts::ui.security.two_factor.invalid_code'));

            return;
        }

        $codes = $this->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_confirmed_at' => now(),
            'two_factor_recovery_codes' => encrypt($codes->toJson()),
        ])->save();

        event(new TwoFactorEnabled($user->fresh()));

        $this->recoveryCodes = $codes->all();
        $this->open = 'two-factor-codes';
        $this->status['two-factor'] = __('accounts::ui.security.two_factor.enabled');
    }

    public function regenerateRecoveryCodes(): void
    {
        abort_unless(Accounts::twoFactorAvailable() && $this->twoFactorEnabled(), 403);

        $codes = $this->generateRecoveryCodes();

        $this->user()->forceFill([
            'two_factor_recovery_codes' => encrypt($codes->toJson()),
        ])->save();

        event(new RecoveryCodesRegenerated($this->user()->fresh()));

        $this->recoveryCodes = $codes->all();
        $this->open = 'two-factor-codes';
    }

    public function disableTwoFactor(): void
    {
        abort_unless(Accounts::twoFactorAvailable(), 403);

        $user = $this->user();

        if (class_exists(DisableTwoFactorAuthentication::class)) {
            app(DisableTwoFactorAuthentication::class)($user);
        } else {
            $user->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
            ])->save();
        }

        $this->resetForms();
        $this->status['two-factor'] = __('accounts::ui.security.two_factor.removed');
    }

    public function twoFactorEnabled(): bool
    {
        return ! is_null($this->user()->two_factor_confirmed_at ?? null);
    }

    protected function generateRecoveryCodes(): Collection
    {
        if (class_exists(GenerateNewRecoveryCodes::class)) {
            return app(GenerateNewRecoveryCodes::class)($this->user());
        }

        return Collection::times(8, fn () => Str::random(10).'-'.Str::random(10));
    }

    public function twoFactorQrCodeSvg(): ?string
    {
        $user = $this->user();

        if (blank($user->two_factor_secret ?? null)) {
            return null;
        }

        $secret = decrypt($user->two_factor_secret);

        $url = (new Google2FA)->getQRCodeUrl(
            is_string(config('app.name')) ? config('app.name') : 'Laravel',
            (string) $user->email,
            $secret,
        );

        $writer = new Writer(
            new ImageRenderer(
                new RendererStyle(400, 1),
                new SvgImageBackEnd,
            ),
        );

        $svg = $writer->writeString($url);

        // Strip the XML declaration so the SVG can be inlined.
        return trim(substr($svg, (int) strpos($svg, "\n") + 1));
    }

    public function twoFactorSecret(): ?string
    {
        $secret = $this->user()->two_factor_secret ?? null;

        return $secret ? decrypt($secret) : null;
    }

    /*
    |----------------------------------------------------------------------
    | Active devices
    |----------------------------------------------------------------------
    */

    public function sessions(): Collection
    {
        if (! Accounts::sessionsAvailable()) {
            return collect();
        }

        $currentId = SessionFacade::getId();

        return DB::table(config('session.table', 'sessions'))
            ->where('user_id', $this->user()->getAuthIdentifier())
            ->orderByDesc('last_activity')
            ->get()
            ->map(fn ($session) => (object) [
                'id' => $session->id,
                'device' => Device::parse($session->user_agent),
                'ip_address' => $session->ip_address,
                'last_active' => Carbon::createFromTimestamp($session->last_activity),
                'is_current' => $session->id === $currentId,
            ]);
    }

    public function revokeSession(string $sessionId): void
    {
        abort_unless(Accounts::sessionsAvailable(), 403);

        if ($sessionId === SessionFacade::getId()) {
            return;
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $this->user()->getAuthIdentifier())
            ->where('id', $sessionId)
            ->delete();

        event(new SessionRevoked($this->user(), ['session_id' => $sessionId]));

        $this->resetForms();
        $this->status['sessions'] = __('accounts::ui.security.sessions.signed_out');
    }

    protected function deleteOtherSessionRecords(): void
    {
        if (config('session.driver') !== 'database') {
            return;
        }

        DB::table(config('session.table', 'sessions'))
            ->where('user_id', $this->user()->getAuthIdentifier())
            ->where('id', '!=', SessionFacade::getId())
            ->delete();
    }

    /*
    |----------------------------------------------------------------------
    | Delete account
    |----------------------------------------------------------------------
    */

    public function deleteAccount()
    {
        abort_unless(Accounts::feature('delete_account'), 403);

        $user = $this->user();
        $phrase = __('accounts::ui.security.delete.phrase');

        if (trim($this->confirmPhrase) !== $phrase) {
            $this->addError('confirmPhrase', __('accounts::ui.security.delete.phrase_mismatch'));

            return;
        }

        if (filled($user->password)) {
            $this->validate(['deletePassword' => ['required', 'current_password']], [
                'deletePassword.current_password' => __('accounts::ui.security.password.current_invalid'),
            ]);
        }

        event(new AccountDeleted($user));

        if (method_exists($user, 'removeProfileAvatar')) {
            $user->removeProfileAvatar();
        }

        Auth::logout();

        $user->delete();

        SessionFacade::invalidate();
        SessionFacade::regenerateToken();

        return redirect(config('devdojo.accounts.delete_account.redirect', '/'));
    }

    /*
    |----------------------------------------------------------------------
    | Render
    |----------------------------------------------------------------------
    */

    public function render()
    {
        return view('accounts::livewire.security', [
            'user' => $this->user(),
            'twoFactorAvailable' => Accounts::twoFactorAvailable(),
            'twoFactorEnabled' => $this->twoFactorEnabled(),
            'sessionsAvailable' => Accounts::sessionsAvailable(),
            'sessions' => $this->sessions(),
            'qrCodeSvg' => $this->open === 'two-factor-setup' ? $this->twoFactorQrCodeSvg() : null,
            'manualKey' => $this->open === 'two-factor-setup' ? $this->twoFactorSecret() : null,
        ]);
    }
}
