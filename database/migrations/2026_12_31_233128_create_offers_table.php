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
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('merchant_id')->constrained('users')->restrictOnDelete();
            $table->unsignedSmallInteger('cycle')->comment('Offers cycle of the request when the offer was submitted');
            $table->decimal('amount', 15, 2)->comment('New Syrian pounds');
            $table->unsignedSmallInteger('execution_days');
            $table->text('description');
            $table->text('terms')->nullable();
            $table->string('status', 30)->default('pending');
            $table->unsignedInteger('fee_points')->default(0)->comment('Offer fee actually charged');
            $table->foreignId('fee_transaction_id')->nullable()->constrained('wallet_transactions')->nullOnDelete();
            $table->timestamp('withdrawn_at')->nullable();
            $table->timestamps();

            $table->unique(['service_request_id', 'merchant_id', 'cycle']);
            $table->index(['service_request_id', 'cycle', 'status']);
            $table->index(['merchant_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('offers');
    }
};
