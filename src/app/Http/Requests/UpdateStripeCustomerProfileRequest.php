<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStripeCustomerProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name'     => 'nullable|string|max:255',
            'last_name'      => 'nullable|string|max:255',
            'email'          => 'nullable|email',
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
