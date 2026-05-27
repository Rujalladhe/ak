<?php

namespace Database\Seeders;

use App\Models\Template;
use Illuminate\Database\Seeder;

class TemplateSeeder extends Seeder
{
    public function run(): void
    {
        $invoices = [
            ['key'=>'minimal_white','label'=>'Minimal White','blade_view'=>'invoices.templates.minimal_white'],
            ['key'=>'corporate_blue','label'=>'Corporate Blue','blade_view'=>'invoices.templates.corporate_blue'],
            ['key'=>'professional_grey','label'=>'Professional Grey','blade_view'=>'invoices.templates.professional_grey'],
            ['key'=>'modern_gradient','label'=>'Modern Gradient','blade_view'=>'invoices.templates.modern_gradient'],
            ['key'=>'gst_premium','label'=>'GST Premium','blade_view'=>'invoices.templates.gst_premium'],
            ['key'=>'retail','label'=>'Retail','blade_view'=>'invoices.templates.retail'],
            ['key'=>'luxury_black','label'=>'Luxury Black','blade_view'=>'invoices.templates.luxury_black'],
            ['key'=>'clean_business','label'=>'Clean Business','blade_view'=>'invoices.templates.clean_business'],
            ['key'=>'compact','label'=>'Compact','blade_view'=>'invoices.templates.compact'],
            ['key'=>'executive','label'=>'Executive','blade_view'=>'invoices.templates.executive'],
        ];
        foreach ($invoices as $i) {
            Template::query()->updateOrCreate(
                ['tenant_id' => null, 'kind' => Template::KIND_INVOICE, 'key' => $i['key']],
                array_merge($i, ['variables' => ['company_logo','client_name','invoice_no','amount','pdf','payment_link']])
            );
        }

        $emails = [
            ['key'=>'invoice_generated','label'=>'Invoice Generated','subject'=>'Invoice {{invoice_no}} from {{tenant.name}}'],
            ['key'=>'invoice_due_reminder','label'=>'Invoice Due Reminder','subject'=>'Payment reminder for invoice {{invoice_no}}'],
            ['key'=>'invoice_overdue','label'=>'Invoice Overdue','subject'=>'OVERDUE: invoice {{invoice_no}}'],
            ['key'=>'payment_received','label'=>'Payment Received','subject'=>'Receipt for invoice {{invoice_no}}'],
            ['key'=>'quotation_generated','label'=>'Quotation Generated','subject'=>'Quotation {{quotation_no}} from {{tenant.name}}'],
            ['key'=>'welcome','label'=>'Welcome','subject'=>'Welcome to {{tenant.name}}'],
        ];
        foreach ($emails as $e) {
            Template::query()->updateOrCreate(
                ['tenant_id' => null, 'kind' => Template::KIND_EMAIL, 'key' => $e['key']],
                array_merge($e, [
                    'body' => view("emails.{$e['key']}")->render(),
                    'variables' => ['company_logo','client_name','invoice_no','amount','pdf','payment_link'],
                ])
            );
        }
    }
}
