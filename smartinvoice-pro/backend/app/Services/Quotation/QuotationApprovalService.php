<?php

namespace App\Services\Quotation;

use App\Events\QuotationApproved;
use App\Models\AuditLog;
use App\Models\Quotation;

class QuotationApprovalService
{
    /**
     * Approve a quotation through one of: portal | whatsapp | email | otp.
     * Records the approval source, IP, device, signature.
     */
    public function approve(Quotation $q, array $meta): Quotation
    {
        if (!$q->isApprovable()) {
            throw new \DomainException('Quotation cannot be approved in status ' . $q->status);
        }

        $q->approval = [
            'method'        => $meta['method']   ?? 'portal',
            'approved_at'   => now()->toIso8601String(),
            'ip'            => $meta['ip']       ?? request()?->ip(),
            'device'        => $meta['device']   ?? request()?->userAgent(),
            'user_agent'    => request()?->userAgent(),
            'signature_url' => $meta['signature_url'] ?? null,
            'otp_verified'  => (bool) ($meta['otp_verified'] ?? false),
            'by'            => $meta['by']       ?? null,
        ];
        $q->status = Quotation::STATUS_APPROVED;
        $q->save();

        AuditLog::record('quotation', $q->getKey(), 'approved', $q->approval);
        event(new QuotationApproved($q));

        return $q;
    }

    public function reject(Quotation $q, string $reason): Quotation
    {
        $q->status = Quotation::STATUS_REJECTED;
        $q->approval = ['method' => 'reject', 'reason' => $reason, 'at' => now()->toIso8601String()];
        $q->save();
        AuditLog::record('quotation', $q->getKey(), 'rejected', ['reason' => $reason]);
        return $q;
    }
}
