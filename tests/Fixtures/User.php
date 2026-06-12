<?php

namespace Devdojo\Profiles\Tests\Fixtures;

use Devdojo\Profiles\Traits\HasProfile;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasProfile;

    protected $table = 'users';

    protected $guarded = [];
}
