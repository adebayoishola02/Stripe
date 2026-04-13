<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StripePaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'                  => $this->uuid,
            'company_uuid'          => $this->company_uuid,
            'created_by_uuid'       => $this->created_by_uuid,
            'stripe_account_uuid'   => $this->stripe_account_uuid,
            'customer_profile_uuid' => $this->customer_profile_uuid,
            'card_uuid'             => $this->card_uuid,
            'amount'                => $this->amount,
            'currency'              => $this->currency,
            'status'                => $this->status,
            'transaction_id'        => $this->transaction_id,
            'idempotency_key'       => $this->idempotency_key,
            'source_id'             => $this->source_id,
            'note'                  => $this->note,
            'receipt_url'           => $this->receipt_url,
            'raw_response'          => $this->when($request->user()?->isAdmin(), $this->raw_response),
            'created_at'            => $this->created_at?->toIso8601String(),
        ];
    }
}
