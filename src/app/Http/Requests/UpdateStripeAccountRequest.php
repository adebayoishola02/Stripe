<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStripeAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'stripe_secret_key'         => ['required', 'string'],
            'stripe_publishable_key'    => ['required', 'string'],
            'environment'               => ['nullable', 'string'],
        ];
    }
}
