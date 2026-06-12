<?php

namespace Devdojo\Accounts\Tests\Fixtures;

use Devdojo\Accounts\Traits\HasProfile;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasProfile;

    protected $table = 'users';

    protected $guarded = [];
}
