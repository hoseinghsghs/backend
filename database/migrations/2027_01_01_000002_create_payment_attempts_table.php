<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('payment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('gateway', 32)->default('mellat');
            $table->string('status', 32)->default('requesting');
            $table->unsignedBigInteger('amount_toman');
            $table->unsignedBigInteger('amount_rial');
            $table->unsignedBigInteger('merchant_order_id')->nullable()->unique();
            $table->string('gateway_token', 512)->nullable();
            $table->unsignedBigInteger('sale_order_id')->nullable();
            $table->string('sale_reference_id', 100)->nullable();
            $table->string('response_code', 30)->nullable();
            $table->string('gateway_message', 500)->nullable();
            $table->json('callback_payload')->nullable();
            $table->string('idempotency_key', 100);
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'idempotency_key']);
            $table->index(['gateway', 'status']);
            $table->index(['order_id', 'created_at']);
        });
    }
    public function down(): void { Schema::dropIfExists('payment_attempts'); }
};
