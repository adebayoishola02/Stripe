<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStripePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'            => 'nullable|string',
            'transaction_id'    => 'nullable|string',
            'receipt_url'       => 'nullable|url',
            'raw_response'      => 'nullable|array',
            'note'              => 'nullable|string|max:500',
        ];
    }
}
