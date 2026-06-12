<?php

namespace Devdojo\Profiles\Traits;

use Devdojo\Profiles\Events\AvatarRemoved;
use Devdojo\Profiles\Events\AvatarUpdated;
use Devdojo\Profiles\Models\PendingEmailChange;
use Devdojo\Profiles\Support\InitialsAvatar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

trait HasProfile
{
    public function pendingEmailChange()
    {
        return $this->hasOne(PendingEmailChange::class, 'user_id');
    }

    /**
     * The URL to display for this user's avatar. Falls back to the avatar
     * from a connected social account, then to a generated initials avatar.
     */
    public function profileAvatarUrl(): string
    {
        $avatar = $this->getRawOriginal('avatar') ?? $this->attributes['avatar'] ?? null;

        if ($avatar) {
            if (str_starts_with($avatar, 'http') || str_starts_with($avatar, 'data:')) {
                return $avatar;
            }

            return Storage::disk(config('devdojo.profiles.avatar.disk', 'public'))->url($avatar);
        }

        if (method_exists($this, 'socialProviders')) {
            $social = $this->socialProviders()->whereNotNull('avatar')->first();

            if ($social?->avatar) {
                return $social->avatar;
            }
        }

        return InitialsAvatar::generate($this->profileDisplayName());
    }

    /**
     * The user's initials, used by avatar placeholders.
     */
    public function profileInitials(): string
    {
        return InitialsAvatar::initials($this->profileDisplayName());
    }

    /**
     * The best human-readable name we have for this user.
     */
    public function profileDisplayName(): string
    {
        return $this->name ?: ($this->username ?? null) ?: (string) str($this->email ?? '')->before('@');
    }

    /**
     * Whether the avatar column holds an uploaded file (as opposed to being
     * empty or pointing at an external image).
     */
    public function hasUploadedAvatar(): bool
    {
        $avatar = $this->getRawOriginal('avatar') ?? $this->attributes['avatar'] ?? null;

        return filled($avatar) && ! str_starts_with($avatar, 'http') && ! str_starts_with($avatar, 'data:');
    }

    /**
     * Store a newly uploaded avatar and remove the previous one.
     */
    public function updateProfileAvatar(UploadedFile $file): void
    {
        $disk = config('devdojo.profiles.avatar.disk', 'public');
        $directory = config('devdojo.profiles.avatar.directory', 'avatars');

        $previous = $this->hasUploadedAvatar()
            ? ($this->getRawOriginal('avatar') ?? $this->attributes['avatar'])
            : null;

        $path = $file->storePublicly($directory, ['disk' => $disk]);

        $this->forceFill(['avatar' => $path])->save();

        if ($previous && $previous !== $path) {
            Storage::disk($disk)->delete($previous);
        }

        event(new AvatarUpdated($this));
    }

    /**
     * Remove the user's avatar, deleting the uploaded file when present.
     */
    public function removeProfileAvatar(): void
    {
        if ($this->hasUploadedAvatar()) {
            Storage::disk(config('devdojo.profiles.avatar.disk', 'public'))
                ->delete($this->getRawOriginal('avatar') ?? $this->attributes['avatar']);
        }

        $this->forceFill(['avatar' => null])->save();

        event(new AvatarRemoved($this));
    }
}
