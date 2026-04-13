<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class StripePayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'company_uuid',
        'created_by_uuid',
        'account_uuid',
        'customer_profile_uuid',
        'card_uuid',
        'idempotency_key',
        'amount',
        'currency',
        'status',
        'payment_method_id',
        'stripe_payment_intent_id',
        'stripe_charge_id',
        'note',
        'raw_response',
        'receipt_url',
        'receipt_number',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'raw_response' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = Uuid::uuid4()->toString();
            }
        });
    }

    public function getRouteKeyName()
    {
        return 'uuid';
    }
}
