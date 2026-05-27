<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Quotation;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function index(): JsonResponse
    {
        $monthStart = now()->startOfMonth();
        $today      = now()->startOfDay();

        return response()->json([
            'kpis' => [
                'pending_approvals'    => Quotation::query()->whereIn('status', [Quotation::STATUS_SENT, Quotation::STATUS_VIEWED])->count(),
                'converted_today'      => Invoice::query()->where('created_at', '>=', $today)->whereNotNull('quotation_id')->count(),
                'invoices_this_month'  => Invoice::query()->where('date', '>=', $monthStart)->count(),
                'revenue_this_month'   => round((float) Payment::query()->where('status', Payment::STATUS_SUCCESS)
                    ->where('paid_at', '>=', $monthStart)->sum('amount'), 2),
                'outstanding'          => round((float) Invoice::query()
                    ->whereIn('status', [Invoice::STATUS_PENDING, Invoice::STATUS_PARTIAL, Invoice::STATUS_OVERDUE])
                    ->sum('balance'), 2),
                'clients_total'        => Client::query()->count(),
            ],
            'conversion_rate' => $this->conversionRate(),
            'recent_invoices' => Invoice::query()->orderByDesc('created_at')->limit(8)->get(),
            'recent_payments' => Payment::query()->orderByDesc('paid_at')->limit(8)->get(),
        ]);
    }

    private function conversionRate(): float
    {
        $month = now()->subDays(30);
        $sent  = Quotation::query()->where('date', '>=', $month)->count();
        if (!$sent) return 0.0;
        $approved = Quotation::query()->where('date', '>=', $month)->where('status', Quotation::STATUS_APPROVED)->count();
        return round($approved / $sent * 100, 2);
    }
}
