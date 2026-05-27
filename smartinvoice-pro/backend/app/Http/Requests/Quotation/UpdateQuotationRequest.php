<?php

namespace App\Http\Requests\Quotation;

use Illuminate\Foundation\Http\FormRequest;

class UpdateQuotationRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'date'        => 'nullable|date',
            'valid_until' => 'nullable|date',
            'with_gst'    => 'nullable|boolean',
            'terms'       => 'nullable|string',
            'notes'       => 'nullable|string',
            'items'       => 'nullable|array|min:1',
            'items.*.name'  => 'required_with:items|string',
            'items.*.qty'   => 'required_with:items|numeric|min:0.001',
            'items.*.price' => 'required_with:items|numeric|min:0',
            'items.*.unit'  => 'required_with:items|string',
            'items.*.gst_rate' => 'nullable|numeric',
        ];
    }
}
