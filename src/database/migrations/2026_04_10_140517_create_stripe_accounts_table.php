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
        Schema::create('stripe_accounts', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();

            $table->uuid('company_uuid');
            $table->uuid('created_by_uuid');
            $table->string('stripe_secret_key', 1024);
            $table->string('stripe_publishable_key', 1024);
            $table->string('environment')->default('sandbox');
            $table->string('status')->default('active');
            $table->timestamps();

            $table->index('company_uuid');
            $table->index('created_by_uuid');
        });

        Schema::table('stripe_accounts', function (Blueprint $table) {
            $table->unique(
                ['company_uuid', 'environment'], //, 'stripe_secret_key', 'stripe_publishable_key' (too long)
                'stripe_accounts_unique_credential'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stripe_accounts', function (Blueprint $table) {
            $table->dropUnique('stripe_accounts_unique_credential');
        });

        Schema::dropIfExists('stripe_accounts');
    }
};
