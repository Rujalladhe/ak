<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Auth\Authenticatable;
use Illuminate\Notifications\Notifiable;
use MongoDB\Laravel\Eloquent\Model;
use MongoDB\Laravel\Eloquent\SoftDeletes;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Model implements AuthenticatableContract, JWTSubject
{
    use Authenticatable, Notifiable, SoftDeletes, BelongsToTenant;

    protected $connection = 'mongodb';
    protected $collection = 'users';
    protected $guarded   = ['_id'];
    protected $hidden    = ['password_hash', 'two_factor'];
    protected $casts = [
        'email_verified_at'  => 'datetime',
        'mobile_verified_at' => 'datetime',
        'last_login_at'      => 'datetime',
        'two_factor'         => 'array',
        'role_ids'           => 'array',
        'permissions'        => 'array',
        'preferences'        => 'array',
    ];

    public function getAuthPassword(): string
    {
        return $this->password_hash ?? '';
    }

    /* JWT contract */
    public function getJWTIdentifier()
    {
        return (string) $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'tenant_id'   => $this->tenant_id,
            'roles'       => $this->roles()->pluck('slug')->all(),
            'permissions' => $this->resolvedPermissions(),
            'email'       => $this->email,
            'name'        => $this->name,
        ];
    }

    public function tenant() { return $this->belongsTo(Tenant::class, 'tenant_id'); }
    public function roles()  { return $this->belongsToMany(Role::class, null, 'user_ids', 'role_ids'); }

    public function hasRole(string $slug): bool
    {
        return $this->roles()->where('slug', $slug)->exists();
    }

    public function hasPermission(string $perm): bool
    {
        $perms = $this->resolvedPermissions();
        if (in_array('*', $perms, true) || in_array($perm, $perms, true)) return true;
        [$domain] = explode('.', $perm, 2);
        return in_array("$domain.*", $perms, true);
    }

    public function resolvedPermissions(): array
    {
        if (!empty($this->permissions)) return $this->permissions;
        return $this->roles()->get()->flatMap(fn ($r) => $r->permissions ?? [])->unique()->values()->all();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('super_admin');
    }
}
