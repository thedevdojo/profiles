<?php

namespace Devdojo\Accounts\Events;

use Illuminate\Foundation\Events\Dispatchable;

class EmailChanged
{
    use Dispatchable;

    public function __construct(
        public $user,
        public array $payload = [],
    ) {}
}
