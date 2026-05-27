<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['slug'=>'super_admin',   'label'=>'Super Admin',   'permissions'=>['*']],
            ['slug'=>'company_admin', 'label'=>'Company Admin', 'permissions'=>['*']],
            ['slug'=>'manager',       'label'=>'Manager',       'permissions'=>[
                'client.*','product.*','quotation.*','invoice.*','payment.*','report.view',
            ]],
            ['slug'=>'staff',         'label'=>'Staff',         'permissions'=>[
                'client.view','client.create','quotation.create','quotation.view','invoice.view',
            ]],
            ['slug'=>'accountant',    'label'=>'Accountant',    'permissions'=>[
                'invoice.*','payment.*','report.*','client.view',
            ]],
        ];
        foreach ($roles as $r) Role::query()->updateOrCreate(['tenant_id'=>null,'slug'=>$r['slug']], $r);
    }
}
