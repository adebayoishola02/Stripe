<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('stripe_payments', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');

            $table->string('account_uuid'); //Internal stripe account uuid
            $table->string('customer_profile_uuid')->nullable(); //Internal stripe customer profile uuid
            $table->string('card_uuid')->nullable(); //Internal stripe card uuid

            $table->decimal('amount', 15, 2); // smallest unit (cents)
            $table->string('currency')->default('USD');
            $table->string('status')->default('pending');
            $table->string('idempotency_key')->unique();   // Prevents duplicate charges  

            // Payment Method
            $table->string('payment_method_id')->nullable();        // pm_xxx or card_xxx  
            $table->string('stripe_payment_intent_id')->nullable(); // Primary Stripe object: pi_xxxxxxxxxxxxxxxx
            $table->string('stripe_charge_id')->nullable();         // ch_xxxxxxxxxxxxxxxx (for direct charges)  

            // Additional info
            $table->text('note')->nullable();
            $table->json('raw_response')->nullable();               // Full Stripe response for debugging
            $table->string('receipt_url')->nullable();
            $table->string('receipt_number')->nullable();           // Human readable receipt #

            $table->timestamps();

            // Indexes for better performance
            $table->index(['company_uuid', 'account_uuid']);
            $table->index(['company_uuid', 'customer_profile_uuid']);
            $table->index('stripe_payment_intent_id');
            $table->index('stripe_charge_id');
            $table->index('idempotency_key');                        // Important for lookups 

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stripe_payments');
    }
};
