<?php

namespace Devdojo\Profiles\Events;

use Illuminate\Foundation\Events\Dispatchable;

class EmailChangeRequested
{
    use Dispatchable;

    public function __construct(
        public $user,
        public array $payload = [],
    ) {}
}
