<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StripeCard extends Model
{
    /** @use HasFactory<\Database\Factories\StripeCardFactory> */
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'account_uuid',
        'customer_profile_uuid',
        'stripe_customer_id',
        'stripe_payment_method_id',   // This is the "card id" like pm_1...
        'card_brand',
        'card_last_four',
        'card_exp_month',
        'card_exp_year',
        'is_default',
        'metadata',                   // JSON column for extra data
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'card_exp_month' => 'integer',
        'card_exp_year' => 'integer',
        'metadata' => 'array',
    ];
}
