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
        Schema::create('stripe_customer_profiles', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->string('account_uuid'); //From stripe account's table   
            $table->string('stripe_customer_id')->unique()->nullable(); // cus_xxxx from Stripe

            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address_line1')->nullable();
            $table->string('address_line2')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('postal_code')->nullable();
            $table->string('country')->nullable()->default('US');
            $table->string('note')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->index('company_uuid');
            $table->index('created_by_uuid');
            $table->index(['first_name', 'last_name']);
        });

        Schema::table('stripe_customer_profiles', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'account_uuid', 'stripe_customer_id'],
                'stripe_profile_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stripe_customer_profiles');
    }
};
