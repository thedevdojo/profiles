<?php

namespace Devdojo\Profiles\Livewire;

use Devdojo\Profiles\Events\ConnectedAccountDisconnected;
use Devdojo\Profiles\Events\EmailChanged;
use Devdojo\Profiles\Events\EmailChangeRequested;
use Devdojo\Profiles\Events\ProfileUpdated;
use Devdojo\Profiles\Models\PendingEmailChange;
use Devdojo\Profiles\Notifications\EmailChangeVerification;
use Devdojo\Profiles\Profiles;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class ProfileDetails extends Component
{
    use WithFileUploads;

    /** Which inline form is currently expanded. */
    public ?string $open = null;

    /** Per-section success messages. */
    public array $status = [];

    // — Update profile form
    public string $name = '';

    public $avatar = null;

    // — Username form
    public string $username = '';

    // — Email change flow
    public string $newEmail = '';

    public string $code = '';

    public function mount(): void
    {
        $this->name = (string) ($this->user()->name ?? '');
        $this->username = (string) ($this->user()->username ?? '');
    }

    protected function user()
    {
        return auth()->user();
    }

    /*
    |----------------------------------------------------------------------
    | Inline form state
    |----------------------------------------------------------------------
    */

    public function openForm(string $key): void
    {
        $this->resetForms();
        $this->open = $key;
    }

    public function closeForm(): void
    {
        $this->resetForms();
    }

    protected function resetForms(): void
    {
        $this->resetErrorBag();
        $this->resetValidation();
        $this->reset('open', 'newEmail', 'code', 'avatar');
        $this->name = (string) ($this->user()->name ?? '');
        $this->username = (string) ($this->user()->username ?? '');
        $this->status = [];
    }

    /*
    |----------------------------------------------------------------------
    | Profile (name + avatar)
    |----------------------------------------------------------------------
    */

    public function saveProfile(): void
    {
        $rules = [];

        if (Profiles::feature('name')) {
            $rules['name'] = ['required', 'string', 'max:255'];
        }

        if (Profiles::feature('avatar')) {
            $rules['avatar'] = [
                'nullable',
                'image',
                'max:'.(int) config('devdojo.profiles.avatar.max_kilobytes', 10240),
            ];
        }

        $this->validate($rules);

        $user = $this->user();

        if (Profiles::feature('name')) {
            $user->name = $this->name;
            $user->save();
        }

        if (Profiles::feature('avatar') && $this->avatar) {
            $user->updateProfileAvatar($this->avatar);
        }

        event(new ProfileUpdated($user->fresh()));

        $this->resetForms();
        $this->status['profile'] = __('profiles::ui.profile.updated');
    }

    public function removeAvatar(): void
    {
        $this->user()->removeProfileAvatar();

        $this->reset('avatar');
        $this->status['profile'] = __('profiles::ui.profile.updated');
    }

    /*
    |----------------------------------------------------------------------
    | Username
    |----------------------------------------------------------------------
    */

    public function saveUsername(): void
    {
        abort_unless($this->usernameEnabled(), 403);

        $user = $this->user();

        $this->validate([
            'username' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9_\-.]+$/',
                Rule::unique($user->getTable(), 'username')->ignore($user->getKey()),
            ],
        ]);

        $user->username = $this->username;
        $user->save();

        event(new ProfileUpdated($user->fresh()));

        $this->resetForms();
        $this->status['username'] = __('profiles::ui.profile.username.updated');
    }

    public function usernameEnabled(): bool
    {
        return Profiles::feature('username')
            && Schema::hasColumn($this->user()->getTable(), 'username');
    }

    /*
    |----------------------------------------------------------------------
    | Email change (verify-then-swap)
    |----------------------------------------------------------------------
    */

    public function requestEmailChange(): void
    {
        abort_unless(Profiles::feature('email'), 403);

        $user = $this->user();

        $this->validate([
            'newEmail' => [
                'required',
                'email',
                Rule::unique($user->getTable(), 'email')->ignore($user->getKey()),
            ],
        ]);

        [$pending, $code] = PendingEmailChange::start($user, $this->newEmail);

        Notification::route('mail', $this->newEmail)
            ->notify(new EmailChangeVerification($code));

        event(new EmailChangeRequested($user, ['email' => $this->newEmail]));

        $this->reset('code');
        $this->open = 'email-verify';
    }

    public function confirmEmailChange(): void
    {
        $user = $this->user();
        $pending = $user->pendingEmailChange;

        $this->validate(['code' => ['required', 'digits:6']]);

        if (! $pending || $pending->hasExpired() || $pending->attempts >= 5) {
            $pending?->delete();
            $this->addError('code', __('profiles::ui.profile.email.invalid_code'));

            return;
        }

        if (! $pending->codeMatches($this->code)) {
            $pending->increment('attempts');
            $this->addError('code', __('profiles::ui.profile.email.invalid_code'));

            return;
        }

        $previous = $user->email;
        $user->email = $pending->email;

        if (Schema::hasColumn($user->getTable(), 'email_verified_at')) {
            $user->email_verified_at = now();
        }

        $user->save();
        $pending->delete();

        event(new EmailChanged($user->fresh(), ['previous' => $previous]));

        $email = $user->email;
        $this->resetForms();
        $this->status['email'] = __('profiles::ui.profile.email.changed', ['email' => $email]);
    }

    public function resendEmailCode(): void
    {
        $pending = $this->user()->pendingEmailChange;

        if (! $pending || $this->resendAvailableIn() > 0) {
            return;
        }

        [$pending, $code] = PendingEmailChange::start($this->user(), $pending->email);

        Notification::route('mail', $pending->email)
            ->notify(new EmailChangeVerification($code));

        $this->status['email-verify'] = __('profiles::ui.profile.email.code_sent', ['email' => $pending->email]);
    }

    public function cancelEmailChange(): void
    {
        $this->user()->pendingEmailChange?->delete();
        $this->resetForms();
    }

    public function resendAvailableIn(): int
    {
        $pending = $this->user()->pendingEmailChange;

        if (! $pending) {
            return 0;
        }

        $throttle = (int) config('devdojo.profiles.email_change.resend_throttle_seconds', 60);

        return max(0, $throttle - (int) $pending->updated_at->diffInSeconds(now()));
    }

    /*
    |----------------------------------------------------------------------
    | Connected accounts
    |----------------------------------------------------------------------
    */

    public function disconnect(string $provider): void
    {
        abort_unless(Profiles::connectedAccountsAvailable(), 403);

        $user = $this->user();
        $account = $user->socialProviders()->where('provider_slug', $provider)->first();

        if (! $account) {
            return;
        }

        // Never let a user remove their only way of signing in.
        if (blank($user->password) && $user->socialProviders()->count() <= 1) {
            $this->addError('connected', __('profiles::ui.profile.connected.last_method'));
            $this->open = null;

            return;
        }

        $account->delete();

        event(new ConnectedAccountDisconnected($user, ['provider' => $provider]));

        $this->resetForms();
        $this->status['connected'] = __('profiles::ui.profile.connected.removed', [
            'provider' => str($provider)->headline()->toString(),
        ]);
    }

    /*
    |----------------------------------------------------------------------
    | Render
    |----------------------------------------------------------------------
    */

    public function render()
    {
        $user = $this->user();
        $connected = collect();
        $available = collect();

        if (Profiles::connectedAccountsAvailable()) {
            $linkedSlugs = $user->socialProviders()->pluck('provider_slug');
            $providers = collect(Profiles::socialProviders());

            $connected = $user->socialProviders()->get()->map(function ($account) use ($providers) {
                $account->provider = $providers->firstWhere('slug', $account->provider_slug);

                return $account;
            });

            $available = $providers->reject(fn ($p) => $linkedSlugs->contains($p->slug))->values();
        }

        return view('profiles::livewire.profile-details', [
            'user' => $user,
            'pending' => $user->pendingEmailChange,
            'connectedAccounts' => $connected,
            'availableProviders' => $available,
            'usernameEnabled' => $this->usernameEnabled(),
            'connectedEnabled' => Profiles::connectedAccountsAvailable(),
        ]);
    }
}
