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
        Schema::create('stripe_cards', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->uuid('account_uuid'); //From stripe account's table (the table's uuid)
            $table->uuid('customer_profile_uuid');  //From square customer profile's table (the table's uuid) 

            $table->string('stripe_customer_id');  // Customers's Square ID 
            $table->string('stripe_payment_method_id')->unique();
            $table->string('card_brand')->nullable();
            $table->string('card_last_four', 4)->nullable();
            $table->unsignedTinyInteger('card_exp_month')->nullable();
            $table->unsignedSmallInteger('card_exp_year')->nullable();
            $table->boolean('is_default')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index('company_uuid');
            $table->index('created_by_uuid');
        });

        Schema::table('stripe_cards', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'customer_profile_uuid', 'stripe_payment_method_id'],
                'stripe_cards_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stripe_cards');
    }
};
