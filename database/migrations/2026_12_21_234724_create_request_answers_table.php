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
        Schema::create('request_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_field_id')->nullable()->constrained()->nullOnDelete();
            $table->string('field_key_snapshot', 50);
            $table->string('field_label_snapshot', 150);
            $table->json('value')->nullable();
            $table->timestamps();

            $table->unique(['service_request_id', 'category_field_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('request_answers');
    }
};
