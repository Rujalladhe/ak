<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $role = Role::query()->where('slug', 'super_admin')->first();
        User::query()->allTenants()->updateOrCreate(
            ['email' => 'root@smartinvoice.app'],
            [
                'tenant_id'    => null,
                'name'         => 'Root',
                'password_hash'=> Hash::make('ChangeMe@2025'),
                'role_ids'     => $role ? [$role->getKey()] : [],
                'status'       => 'active',
                'email_verified_at' => now(),
            ]
        );
    }
}
