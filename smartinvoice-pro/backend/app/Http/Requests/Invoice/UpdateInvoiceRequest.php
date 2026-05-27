<?php

namespace App\Http\Requests\Invoice;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'due_date'        => 'nullable|date',
            'notes'           => 'nullable|string',
            'reminders_paused'=> 'nullable|boolean',
            'template_id'     => 'nullable|string',
        ];
    }
}
