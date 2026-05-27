<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['key'=>'starter','label'=>'Starter','price_inr_mo'=>499,
             'limits'=>['users'=>3,'invoices_mo'=>100,'clients'=>500,'branches'=>1,'whatsapp_mo'=>250]],
            ['key'=>'professional','label'=>'Professional','price_inr_mo'=>1499,
             'limits'=>['users'=>10,'invoices_mo'=>1000,'clients'=>5000,'branches'=>3,'whatsapp_mo'=>2000]],
            ['key'=>'enterprise','label'=>'Enterprise','price_inr_mo'=>4999,
             'limits'=>['users'=>100,'invoices_mo'=>50000,'clients'=>100000,'branches'=>20,'whatsapp_mo'=>20000]],
        ];
        foreach ($plans as $p) Plan::query()->updateOrCreate(['key'=>$p['key']], $p);
    }
}
