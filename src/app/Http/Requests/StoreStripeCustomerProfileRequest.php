<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreStripeCustomerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_uuid'   => 'required', //|exists:stripe_accounts,uuid
            'first_name'     => 'required|string|max:255',
            'last_name'      => 'required|string|max:255',
            'email'          => 'required|email',
            'phone'          => 'nullable|string|max:20',
            'address_line1'  => 'nullable|string',
            'address_line2'  => 'nullable|string',
            'city'           => 'nullable|string',
            'state'          => 'nullable|string',
            'postal_code'    => 'nullable|string',
            'country'        => 'nullable|string|size:2',
            'metadata'       => 'nullable|array',
        ];
    }
}
