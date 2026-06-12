<?php

namespace Devdojo\Accounts\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class PendingEmailChange extends Model
{
    protected $table = 'profile_email_changes';

    protected $fillable = ['user_id', 'email', 'code', 'attempts', 'expires_at'];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }

    public function hasExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function codeMatches(string $code): bool
    {
        return ! $this->hasExpired() && Hash::check($code, $this->code);
    }

    /**
     * Start (or restart) an email change for the user, returning the plain
     * verification code so it can be mailed to the new address.
     */
    public static function start($user, string $email): array
    {
        $code = (string) random_int(100000, 999999);

        $pending = static::updateOrCreate(
            ['user_id' => $user->getKey()],
            [
                'email' => $email,
                'code' => Hash::make($code),
                'expires_at' => now()->addMinutes((int) config('devdojo.accounts.email_change.code_expires_in', 10)),
            ],
        );

        return [$pending, $code];
    }
}
