<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStripeCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Add proper authorization logic if needed
    }

    public function rules(): array
    {
        return [
            'account_uuid'             => 'required|string',
            'customer_profile_uuid'    => 'required|string',
            'stripe_payment_method_id' => 'required|string', //|unique:stripe_cards,stripe_payment_method_id 
            'is_default'               => 'boolean',
        ];
    }
}
