<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use MongoDB\Laravel\Eloquent\Model;

class Role extends Model
{
    use BelongsToTenant;

    protected $connection = 'mongodb';
    protected $collection = 'roles';
    protected $guarded   = ['_id'];
    protected $casts = ['permissions' => 'array'];

    public const SUPER_ADMIN    = 'super_admin';
    public const COMPANY_ADMIN  = 'company_admin';
    public const MANAGER        = 'manager';
    public const STAFF          = 'staff';
    public const ACCOUNTANT     = 'accountant';
}
