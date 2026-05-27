<?php

use App\Http\Controllers\Api\v1\ClientController;
use App\Http\Controllers\Api\v1\DashboardController;
use App\Http\Controllers\Api\v1\InvoiceController;
use App\Http\Controllers\Api\v1\PaymentController;
use App\Http\Controllers\Api\v1\PortalController;
use App\Http\Controllers\Api\v1\ProductController;
use App\Http\Controllers\Api\v1\QuotationController;
use App\Http\Controllers\Api\v1\ReportController;
use App\Http\Controllers\Api\v1\WebhookController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    /* ---------- Auth ---------- */
    Route::prefix('auth')->group(function () {
        Route::post('register',         [AuthController::class, 'register']);
        Route::post('login',            [AuthController::class, 'login']);
        Route::post('otp/send',         [AuthController::class, 'sendOtp']);
        Route::post('otp/verify',       [AuthController::class, 'loginWithOtp']);
        Route::post('refresh',          [AuthController::class, 'refresh']);
        Route::post('forgot-password',  [AuthController::class, 'forgotPassword']);
        Route::post('reset-password',   [AuthController::class, 'resetPassword']);
    });

    /* ---------- Public client portal ---------- */
    Route::prefix('portal')->group(function () {
        Route::get ('quotations/{token}',           [PortalController::class, 'viewQuotation']);
        Route::post('quotations/{token}/otp',       [PortalController::class, 'requestApprovalOtp']);
        Route::post('quotations/{token}/approve',   [PortalController::class, 'approveQuotation']);
        Route::get ('invoices/{token}',             [PortalController::class, 'viewInvoice']);
    });

    /* ---------- Webhooks (no auth, signed) ---------- */
    Route::post('webhooks/razorpay', [WebhookController::class, 'razorpay']);
    Route::post('webhooks/whatsapp', [WebhookController::class, 'whatsapp']);

    /* ---------- Authenticated ---------- */
    Route::middleware(['tenant', 'rate_limit_tenant:120'])->group(function () {
        Route::get ('me',            [AuthController::class, 'me']);
        Route::post('logout',        [AuthController::class, 'logout']);

        Route::get('dashboard',                      [DashboardController::class, 'index']);

        Route::apiResource('clients',    ClientController::class);
        Route::apiResource('products',   ProductController::class);
        Route::apiResource('quotations', QuotationController::class);
        Route::post('quotations/{id}/duplicate', [QuotationController::class, 'duplicate']);
        Route::post('quotations/{id}/approve',   [QuotationController::class, 'approve'])->middleware('permission:quotation.approve');
        Route::post('quotations/{id}/reject',    [QuotationController::class, 'reject']);

        Route::apiResource('invoices', InvoiceController::class);
        Route::get('invoices/{id}/pdf', [InvoiceController::class, 'pdf']);

        Route::get ('payments',           [PaymentController::class, 'index']);
        Route::post('payments',           [PaymentController::class, 'record'])->middleware('permission:payment.record');

        Route::get('reports/invoices', [ReportController::class, 'invoices']);
        Route::get('reports/payments', [ReportController::class, 'payments']);
        Route::get('reports/gst',      [ReportController::class, 'gst']);
    });
});
