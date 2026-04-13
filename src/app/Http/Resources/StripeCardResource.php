<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StripeCardResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'                      => $this->uuid,
            'company_uuid'              => $this->company_uuid,
            'created_by_uuid'           => $this->created_by_uuid,
            'account_uuid'              => $this->account_uuid,
            'customer_profile_uuid'     => $this->customer_profile_uuid,
            'stripe_customer_id'        => $this->stripe_customer_id,
            'stripe_payment_method_id'  => $this->stripe_payment_method_id,
            'card_brand'                => $this->card_brand,
            'card_last_four'            => $this->card_last_four,
            'card_exp_month'            => $this->card_exp_month,
            'card_exp_year'             => $this->card_exp_year,
            'is_default'                => $this->is_default,
            'created_at'                => $this->created_at->toDateTimeString(),
        ];
    }
}
