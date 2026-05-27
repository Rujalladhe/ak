<?php

namespace App\Services\Invoice;

use App\Models\Tenant;
use Illuminate\Support\Facades\Redis;

/**
 * Generates monotonically increasing invoice/quotation/receipt numbers per tenant
 * using Redis INCR (atomic) — safe under concurrent writers.
 *
 * Format: "{prefix}{year}-{yy}/{padded_counter}"
 *  e.g. "ACME/2025-26/00045"
 */
class NumberingService
{
    public function nextInvoiceNumber(Tenant $t): string
    {
        return $this->next($t, 'invoice', $t->invoice_prefix ?? 'INV/', $t->financial_year ?? $this->currentFY());
    }

    public function nextQuotationNumber(Tenant $t): string
    {
        return $this->next($t, 'quotation', $t->quotation_prefix ?? 'QTN/', $t->financial_year ?? $this->currentFY());
    }

    public function nextReceiptNumber(Tenant $t): string
    {
        return $this->next($t, 'receipt', $t->receipt_prefix ?? 'RCPT/', $t->financial_year ?? $this->currentFY());
    }

    private function next(Tenant $t, string $type, string $prefix, string $fy): string
    {
        $key = sprintf('seq:%s:%s:%s', $t->getKey(), $type, $fy);
        $n   = Redis::incr($key);
        return $prefix . $fy . '/' . str_pad((string) $n, 5, '0', STR_PAD_LEFT);
    }

    public function currentFY(): string
    {
        $y = (int) date('Y');
        $m = (int) date('n');
        if ($m < 4) return ($y - 1) . '-' . str_pad((string) ($y % 100), 2, '0', STR_PAD_LEFT);
        return $y . '-' . str_pad((string) (($y + 1) % 100), 2, '0', STR_PAD_LEFT);
    }
}
