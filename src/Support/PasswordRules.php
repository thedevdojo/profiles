<?php

namespace Devdojo\Profiles\Support;

use Devdojo\Auth\Rules\PasswordStrength;
use Illuminate\Validation\Rules\Password;

/**
 * Password validation that defers to the devdojo/auth password policy when
 * that package is installed, so the rules a user signed up under are the
 * same rules they update their password under.
 */
class PasswordRules
{
    public static function rules(bool $confirmed = true): array
    {
        if (class_exists(PasswordStrength::class)) {
            return PasswordStrength::rules($confirmed);
        }

        $rules = ['required', Password::min(8)];

        if ($confirmed) {
            $rules[] = 'confirmed';
        }

        return $rules;
    }
}
