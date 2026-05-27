<?php

namespace App\Services\Invoice;

use App\Events\InvoiceGenerated;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\Tenant;
use App\Services\Gst\GstService;
use App\Services\Payment\PaymentQrService;
use App\Services\Pdf\PdfService;
use Illuminate\Support\Str;

class InvoiceService
{
    public function __construct(
        private GstService $gst,
        private NumberingService $numbering,
        private PdfService $pdf,
        private PaymentQrService $qr,
    ) {}

    /** Create an Invoice from a fully-populated payload. */
    public function create(array $data, Tenant $tenant): Invoice
    {
        $client = Client::query()->findOrFail($data['client_id']);
        $withGst = ($data['type'] ?? Invoice::TYPE_B2B) !== Invoice::TYPE_WITHOUT_GST && ($data['with_gst'] ?? true);

        $computed = $this->gst->compute(
            items: $data['items'] ?? [],
            seller: $tenant,
            buyer: $client,
            withGst: $withGst,
            placeOfSupplyState: $data['place_of_supply_state'] ?? null,
        );

        $number = $this->numbering->nextInvoiceNumber($tenant);

        $invoice = new Invoice([
            'tenant_id'    => $tenant->getKey(),
            'client_id'    => $client->getKey(),
            'quotation_id' => $data['quotation_id'] ?? null,
            'branch_id'    => $data['branch_id'] ?? null,
            'number'       => $number,
            'type'         => $data['type'] ?? Invoice::TYPE_B2B,
            'with_gst'     => $withGst,
            'date'         => $data['date'] ?? now(),
            'due_date'     => $data['due_date'] ?? now()->addDays(15),
            'place_of_supply' => ($computed['buyer_state'] ?? null) . ($computed['buyer_state'] ? '-' . $this->gst->stateName($computed['buyer_state']) : ''),
            'reverse_charge' => $data['reverse_charge'] ?? false,
            'items'        => $computed['items'],
            'totals'       => $computed['totals'],
            'tax_summary'  => $computed['tax_summary'],
            'status'       => Invoice::STATUS_PENDING,
            'paid_amount'  => 0,
            'balance'      => $computed['totals']['grand_total'],
            'currency'     => $tenant->currency ?? 'INR',
            'share_token'  => bin2hex(random_bytes(32)),
            'template_id'  => $data['template_id'] ?? null,
            'audit'        => [],
        ]);
        $invoice->pushAudit('invoice.created', request()->attributes->get('user_id'));
        $invoice->save();

        AuditLog::record('invoice', $invoice->getKey(), 'created', [
            'number' => $number, 'total' => $computed['totals']['grand_total'],
        ]);

        // Generate PDF + payment QR (async via job in real prod; sync here for testability)
        $invoice->pdf_url = $this->pdf->renderInvoice($invoice);
        $invoice->qr_url  = $this->qr->generateForInvoice($invoice);
        $invoice->payment_link = url("/pay/" . $invoice->share_token);
        $invoice->save();

        event(new InvoiceGenerated($invoice));

        return $invoice->fresh();
    }

    /** Convert an approved quotation to an invoice. */
    public function createFromQuotation(Quotation $q, Tenant $tenant): Invoice
    {
        if (!in_array($q->status, [Quotation::STATUS_APPROVED], true)) {
            throw new \DomainException('Quotation must be approved before conversion.');
        }
        if ($q->invoice_id) {
            return Invoice::query()->findOrFail($q->invoice_id);
        }

        $invoice = $this->create([
            'client_id'    => $q->client_id,
            'quotation_id' => $q->getKey(),
            'branch_id'    => $q->branch_id,
            'type'         => $q->with_gst ? Invoice::TYPE_B2B : Invoice::TYPE_WITHOUT_GST,
            'with_gst'     => $q->with_gst,
            'items'        => collect($q->items)->map(fn ($i) => [
                'product_id' => $i['product_id'] ?? null,
                'name'       => $i['name'],
                'description' => $i['description'] ?? null,
                'hsn'        => $i['hsn'] ?? null,
                'qty'        => $i['qty'],
                'unit'       => $i['unit'] ?? 'PCS',
                'price'      => $i['price'],
                'discount'   => $i['discount'] ?? 0,
                'gst_rate'   => $i['gst_rate'] ?? 0,
            ])->all(),
            'date'         => now(),
            'due_date'     => now()->addDays((int) $tenant->setting('default_due_days', 15)),
        ], $tenant);

        $q->invoice_id = $invoice->getKey();
        $q->save();

        AuditLog::record('quotation', $q->getKey(), 'converted_to_invoice', [
            'invoice_id' => $invoice->getKey(), 'invoice_number' => $invoice->number,
        ]);

        return $invoice;
    }

    public function markPaid(Invoice $invoice, float $amount): Invoice
    {
        $invoice->paid_amount = round(($invoice->paid_amount ?? 0) + $amount, 2);
        $invoice->balance     = max(0, round(($invoice->totals['grand_total'] ?? 0) - $invoice->paid_amount, 2));
        $invoice->status      = $invoice->balance <= 0 ? Invoice::STATUS_PAID : Invoice::STATUS_PARTIAL;
        $invoice->pushAudit('invoice.payment', request()->attributes->get('user_id'), ['amount' => $amount]);
        $invoice->save();
        return $invoice;
    }
}
