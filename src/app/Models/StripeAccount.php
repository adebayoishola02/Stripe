<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Ramsey\Uuid\Uuid;

class StripeAccount extends Model
{
    /** @use HasFactory<\Database\Factories\SquareupAccountFactory> */
    use HasFactory;

    protected $fillable = [
        'company_uuid',
        'created_by_uuid',
        'stripe_secret_key',
        'stripe_publishable_key',
        'environment',            // 'sandbox' or 'production' / 'test' or 'live'
        'status',                 // active, disconnected, pending, etc. 
    ];

    protected $casts = [
        'stripe_secret_key'   => 'encrypted',
        'stripe_publishable_key'   => 'encrypted',
    ];

    public static function boot()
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
