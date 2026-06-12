<?php

namespace Devdojo\Profiles\Events;

use Illuminate\Foundation\Events\Dispatchable;

class TwoFactorEnabled
{
    use Dispatchable;

    public function __construct(
        public $user,
        public array $payload = [],
    ) {}
}
