<?php

namespace App\Http\Requests\Quotation;

use Illuminate\Foundation\Http\FormRequest;

class StoreQuotationRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'client_id'   => 'required|string',
            'branch_id'   => 'nullable|string',
            'date'        => 'nullable|date',
            'valid_until' => 'nullable|date|after_or_equal:date',
            'with_gst'    => 'boolean',
            'terms'       => 'nullable|string',
            'notes'       => 'nullable|string',
            'items'                  => 'required|array|min:1',
            'items.*.name'           => 'required|string|max:200',
            'items.*.qty'            => 'required|numeric|min:0.001',
            'items.*.unit'           => 'required|string|max:10',
            'items.*.price'          => 'required|numeric|min:0',
            'items.*.discount'       => 'nullable|numeric|min:0',
            'items.*.gst_rate'       => 'required_if:with_gst,true|numeric|in:0,0.1,0.25,1,3,5,12,18,28',
            'items.*.hsn'            => 'nullable|string|max:8',
            'items.*.product_id'     => 'nullable|string',
        ];
    }
}
