<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StripeAccountResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid'                  => $this->uuid,
            'company_uuid'          => $this->company_uuid,
            'created_by_uuid'       => $this->created_by_uuid,
            'status'                => $this->status,

            // Stripe specific fields
            'environment'           => $this->environment,
            'stripe_secret_key'     => $this->stripe_secret_key,
            'stripe_publishable_key'     => $this->stripe_publishable_key,
            'created_at'            => $this->created_at?->toIso8601String(),
        ];
    }
}
