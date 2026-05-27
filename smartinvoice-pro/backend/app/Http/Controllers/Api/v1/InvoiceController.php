<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\StoreInvoiceRequest;
use App\Http\Requests\Invoice\UpdateInvoiceRequest;
use App\Models\Invoice;
use App\Services\Invoice\InvoiceService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function __construct(private InvoiceService $svc, private TenantContext $ctx) {}

    public function index(Request $r): JsonResponse
    {
        $q = Invoice::query();
        if ($s = $r->string('search'))     $q->where('number', 'like', "%$s%");
        if ($status = $r->string('status')) $q->where('status', $status);
        if ($cid = $r->string('client_id')) $q->where('client_id', $cid);
        if ($from = $r->date('from'))      $q->where('date', '>=', $from);
        if ($to   = $r->date('to'))        $q->where('date', '<=', $to);
        $q->orderByDesc('date');
        return response()->json($q->paginate((int) $r->input('per_page', 20)));
    }

    public function store(StoreInvoiceRequest $r): JsonResponse
    {
        $invoice = $this->svc->create($r->validated(), $this->ctx->require());
        return response()->json($invoice, 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Invoice::query()->with(['payments', 'receipts'])->findOrFail($id));
    }

    public function update(UpdateInvoiceRequest $r, string $id): JsonResponse
    {
        $inv = Invoice::query()->findOrFail($id);
        if (in_array($inv->status, [Invoice::STATUS_PAID, Invoice::STATUS_CANCELLED], true)) {
            abort(422, "Cannot edit invoice in status: {$inv->status}");
        }
        $inv->fill($r->validated());
        $inv->pushAudit('invoice.updated', $r->attributes->get('user_id'));
        $inv->save();
        return response()->json($inv);
    }

    public function destroy(string $id): JsonResponse
    {
        $inv = Invoice::query()->findOrFail($id);
        $inv->status = Invoice::STATUS_CANCELLED;
        $inv->pushAudit('invoice.cancelled', request()->attributes->get('user_id'));
        $inv->save();
        return response()->json(['ok' => true]);
    }

    public function pdf(string $id)
    {
        $inv = Invoice::query()->findOrFail($id);
        $path = storage_path('app/' . parse_url($inv->pdf_url, PHP_URL_PATH));
        abort_unless(file_exists($path), 404);
        return response()->file($path);
    }
}
