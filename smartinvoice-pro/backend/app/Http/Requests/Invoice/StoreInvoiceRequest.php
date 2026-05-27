<?php

namespace App\Http\Requests\Invoice;

use Illuminate\Foundation\Http\FormRequest;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'client_id'   => 'required|string',
            'type'        => 'nullable|in:b2b,b2c,export,without_gst',
            'with_gst'    => 'nullable|boolean',
            'date'        => 'nullable|date',
            'due_date'    => 'nullable|date|after_or_equal:date',
            'place_of_supply_state' => 'nullable|string|size:2',
            'reverse_charge'        => 'nullable|boolean',
            'template_id'           => 'nullable|string',
            'items'                 => 'required|array|min:1',
            'items.*.name'          => 'required|string',
            'items.*.qty'           => 'required|numeric|min:0.001',
            'items.*.unit'          => 'required|string',
            'items.*.price'         => 'required|numeric|min:0',
            'items.*.gst_rate'      => 'nullable|numeric',
            'items.*.hsn'           => 'nullable|string|max:8',
        ];
    }
}
