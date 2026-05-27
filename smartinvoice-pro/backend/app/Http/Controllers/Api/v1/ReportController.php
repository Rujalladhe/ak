<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function invoices(Request $r): JsonResponse
    {
        return response()->json(Invoice::query()
            ->when($r->date('from'), fn ($q, $d) => $q->where('date', '>=', $d))
            ->when($r->date('to'),   fn ($q, $d) => $q->where('date', '<=', $d))
            ->orderByDesc('date')->paginate(50));
    }

    public function payments(Request $r): JsonResponse
    {
        return response()->json(Payment::query()
            ->when($r->date('from'), fn ($q, $d) => $q->where('paid_at', '>=', $d))
            ->when($r->date('to'),   fn ($q, $d) => $q->where('paid_at', '<=', $d))
            ->orderByDesc('paid_at')->paginate(50));
    }

    public function gst(Request $r): JsonResponse
    {
        $from = $r->date('from', now()->startOfMonth());
        $to   = $r->date('to',   now()->endOfMonth());

        $b2b = Invoice::query()->where('type', Invoice::TYPE_B2B)
            ->where('date', '>=', $from)->where('date', '<=', $to)->get();
        $b2c = Invoice::query()->where('type', Invoice::TYPE_B2C)
            ->where('date', '>=', $from)->where('date', '<=', $to)->get();

        $sum = fn ($coll, $k) => round($coll->sum(fn ($i) => (float) ($i->totals[$k] ?? 0)), 2);

        return response()->json([
            'period' => ['from' => $from, 'to' => $to],
            'b2b' => [
                'count'    => $b2b->count(),
                'taxable'  => $sum($b2b, 'taxable'),
                'cgst'     => $sum($b2b, 'cgst'),
                'sgst'     => $sum($b2b, 'sgst'),
                'igst'     => $sum($b2b, 'igst'),
                'total'    => $sum($b2b, 'grand_total'),
            ],
            'b2c' => [
                'count'    => $b2c->count(),
                'taxable'  => $sum($b2c, 'taxable'),
                'cgst'     => $sum($b2c, 'cgst'),
                'sgst'     => $sum($b2c, 'sgst'),
                'igst'     => $sum($b2c, 'igst'),
                'total'    => $sum($b2c, 'grand_total'),
            ],
        ]);
    }
}
