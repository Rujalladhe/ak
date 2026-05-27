<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Quotation\StoreQuotationRequest;
use App\Http\Requests\Quotation\UpdateQuotationRequest;
use App\Models\Client;
use App\Models\Quotation;
use App\Services\Gst\GstService;
use App\Services\Invoice\NumberingService;
use App\Services\Pdf\PdfService;
use App\Services\Quotation\QuotationApprovalService;
use App\Services\Tenant\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuotationController extends Controller
{
    public function __construct(
        private TenantContext $ctx,
        private GstService $gst,
        private NumberingService $numbering,
        private PdfService $pdf,
        private QuotationApprovalService $approval,
    ) {}

    public function index(Request $r): JsonResponse
    {
        $q = Quotation::query();
        if ($s = $r->string('search')) $q->whereRaw(['$or' => [
            ['number' => ['$regex' => preg_quote($s, '/'), '$options' => 'i']],
        ]]);
        if ($status = $r->string('status')) $q->where('status', $status);
        if ($cid = $r->string('client_id')) $q->where('client_id', $cid);
        $q->orderByDesc('created_at');
        return response()->json($q->paginate((int) $r->input('per_page', 20)));
    }

    public function store(StoreQuotationRequest $r): JsonResponse
    {
        $tenant = $this->ctx->require();
        $data   = $r->validated();
        $client = Client::query()->findOrFail($data['client_id']);

        $computed = $this->gst->compute($data['items'], $tenant, $client, (bool) ($data['with_gst'] ?? true));
        $number   = $this->numbering->nextQuotationNumber($tenant);

        $quotation = Quotation::create([
            'tenant_id'   => $tenant->getKey(),
            'client_id'   => $client->getKey(),
            'branch_id'   => $data['branch_id'] ?? null,
            'number'      => $number,
            'date'        => $data['date'] ?? now(),
            'valid_until' => $data['valid_until'] ?? now()->addDays(30),
            'status'      => Quotation::STATUS_DRAFT,
            'with_gst'    => (bool) ($data['with_gst'] ?? true),
            'place_of_supply' => $computed['buyer_state'],
            'items'       => $computed['items'],
            'totals'      => $computed['totals'],
            'terms'       => $data['terms'] ?? null,
            'notes'       => $data['notes'] ?? null,
            'version'     => 1,
            'history'     => [],
            'view_count'  => 0,
            'share_token' => bin2hex(random_bytes(32)),
        ]);

        $quotation->pdf_url = $this->pdf->renderQuotation($quotation);
        $quotation->save();

        return response()->json($quotation->fresh(), 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Quotation::query()->findOrFail($id));
    }

    public function update(UpdateQuotationRequest $r, string $id): JsonResponse
    {
        $q = Quotation::query()->findOrFail($id);
        $tenant = $this->ctx->require();
        $data = $r->validated();

        // version-history snapshot
        $history = $q->history ?? [];
        $history[] = ['version' => $q->version, 'snapshot' => $q->toArray(), 'ts' => now()->toIso8601String()];

        if (isset($data['items'])) {
            $client = Client::query()->findOrFail($q->client_id);
            $computed = $this->gst->compute($data['items'], $tenant, $client, (bool) ($data['with_gst'] ?? $q->with_gst));
            $q->items  = $computed['items'];
            $q->totals = $computed['totals'];
        }

        $q->fill($data);
        $q->version += 1;
        $q->history  = $history;
        $q->save();
        return response()->json($q);
    }

    public function destroy(string $id): JsonResponse
    {
        $q = Quotation::query()->findOrFail($id);
        $q->delete();
        return response()->json(['ok' => true]);
    }

    public function duplicate(string $id): JsonResponse
    {
        $tenant = $this->ctx->require();
        $src = Quotation::query()->findOrFail($id);
        $copy = $src->replicate(['number', 'status', 'pdf_url', 'share_token', 'approval', 'invoice_id', 'history', 'view_count']);
        $copy->number      = $this->numbering->nextQuotationNumber($tenant);
        $copy->status      = Quotation::STATUS_DRAFT;
        $copy->share_token = bin2hex(random_bytes(32));
        $copy->save();
        return response()->json($copy, 201);
    }

    public function approve(Request $r, string $id): JsonResponse
    {
        $q = Quotation::query()->findOrFail($id);
        $this->approval->approve($q, [
            'method' => $r->input('method', 'portal'),
            'signature_url' => $r->input('signature_url'),
            'by'     => $r->attributes->get('user_id'),
        ]);
        return response()->json($q->fresh());
    }

    public function reject(Request $r, string $id): JsonResponse
    {
        $q = Quotation::query()->findOrFail($id);
        return response()->json($this->approval->reject($q, (string) $r->input('reason', '')));
    }
}
