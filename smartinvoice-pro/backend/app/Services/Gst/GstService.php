<?php

namespace App\Services\Gst;

use App\Models\Tenant;
use App\Models\Client;
use InvalidArgumentException;

/**
 * GstService — India GST compliance.
 *
 * Responsibilities:
 *  - Validate GSTIN / PAN strings.
 *  - Decide CGST+SGST (intra-state) vs IGST (inter-state) based on
 *    the seller's state code and the place-of-supply state code.
 *  - Compute tax per line, totals, HSN-wise tax summary,
 *    rounding adjustments to nearest paisa / rupee.
 */
class GstService
{
    /** Compute taxes & totals for an invoice/quotation. */
    public function compute(array $items, Tenant $seller, Client $buyer, bool $withGst = true, ?string $placeOfSupplyState = null): array
    {
        $sellerState = $this->stateCode($seller->gstin ?? '') ?: ($seller->address['state_code'] ?? null);
        $buyerState  = $placeOfSupplyState ?: $this->stateCode($buyer->gstin ?? '') ?: ($buyer->billing_address['state_code'] ?? null);

        $isInter = $sellerState && $buyerState && $sellerState !== $buyerState;

        $computed   = [];
        $subtotal   = 0.0;
        $discountT  = 0.0;
        $taxableT   = 0.0;
        $cgstT      = 0.0;
        $sgstT      = 0.0;
        $igstT      = 0.0;
        $hsnSummary = [];

        foreach ($items as $i) {
            $qty       = (float) ($i['qty'] ?? 1);
            $price     = (float) ($i['price'] ?? 0);
            $discount  = (float) ($i['discount'] ?? 0);
            $gstRate   = $withGst ? (float) ($i['gst_rate'] ?? 0) : 0.0;

            $line     = $qty * $price;
            $taxable  = round($line - $discount, 2);
            if ($taxable < 0) { throw new InvalidArgumentException('Line taxable cannot be negative.'); }

            $cgst = $sgst = $igst = 0.0;
            if ($withGst && $gstRate > 0) {
                if ($isInter) {
                    $igst = $this->money($taxable * $gstRate / 100);
                } else {
                    $cgst = $this->money($taxable * ($gstRate / 2) / 100);
                    $sgst = $cgst;
                }
            }

            $total = $this->money($taxable + $cgst + $sgst + $igst);

            $line = [
                'product_id' => $i['product_id'] ?? null,
                'name'       => $i['name'] ?? '',
                'description' => $i['description'] ?? null,
                'hsn'        => $i['hsn'] ?? null,
                'qty'        => $qty,
                'unit'       => $i['unit'] ?? 'PCS',
                'price'      => $price,
                'discount'   => $discount,
                'gst_rate'   => $gstRate,
                'taxable'    => $taxable,
                'cgst'       => $cgst,
                'sgst'       => $sgst,
                'igst'       => $igst,
                'total'      => $total,
            ];
            $computed[] = $line;

            $subtotal  += $line['qty'] * $line['price'];
            $discountT += $line['discount'];
            $taxableT  += $line['taxable'];
            $cgstT     += $cgst;
            $sgstT     += $sgst;
            $igstT     += $igst;

            if ($withGst && $line['hsn']) {
                $hsn = $line['hsn'];
                if (!isset($hsnSummary[$hsn])) {
                    $hsnSummary[$hsn] = ['hsn' => $hsn, 'rate' => $gstRate, 'taxable' => 0, 'cgst' => 0, 'sgst' => 0, 'igst' => 0];
                }
                $hsnSummary[$hsn]['taxable'] += $taxable;
                $hsnSummary[$hsn]['cgst']    += $cgst;
                $hsnSummary[$hsn]['sgst']    += $sgst;
                $hsnSummary[$hsn]['igst']    += $igst;
            }
        }

        $grand    = $this->money($taxableT + $cgstT + $sgstT + $igstT);
        $rounded  = round($grand);
        $roundOff = $this->money($rounded - $grand);

        return [
            'items'   => $computed,
            'is_inter_state' => $isInter,
            'seller_state'   => $sellerState,
            'buyer_state'    => $buyerState,
            'totals' => [
                'subtotal'     => $this->money($subtotal),
                'discount'     => $this->money($discountT),
                'taxable'      => $this->money($taxableT),
                'cgst'         => $this->money($cgstT),
                'sgst'         => $this->money($sgstT),
                'igst'         => $this->money($igstT),
                'round_off'    => $roundOff,
                'grand_total'  => $rounded,
            ],
            'tax_summary' => array_values(array_map(fn ($r) => array_map(fn ($v) => is_float($v) ? $this->money($v) : $v, $r), $hsnSummary)),
        ];
    }

    public function validateGstin(string $gstin): bool
    {
        return (bool) preg_match(config('gst.gstin_regex'), strtoupper(trim($gstin)));
    }

    public function validatePan(string $pan): bool
    {
        return (bool) preg_match(config('gst.pan_regex'), strtoupper(trim($pan)));
    }

    public function stateCode(?string $gstin): ?string
    {
        if (!$gstin || strlen($gstin) < 2) return null;
        return substr($gstin, 0, 2);
    }

    public function stateName(?string $code): ?string
    {
        return $code ? (config('gst.states')[$code] ?? null) : null;
    }

    private function money(float $v): float
    {
        return round($v + 1e-9, 2);
    }
}
