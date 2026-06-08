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
        Schema::create('wallet_ledgers', function (Blueprint $table) {
            $table->id();
            $table->uuid('transaction_uuid')->unique();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['WALLET_TOPUP', 'ORDER_PAYMENT', 'WITHDRAWAL_REQUEST', 'WITHDRAWAL_PROCESSED', 'WITHDRAWAL_REVERSED', 'REFUND']);
            $table->enum('direction', ['credit', 'debit']);
            $table->decimal('amount',15,2);
            $table->decimal('opening_balance',15,2);
            $table->decimal('closing_balance',15,2);
            $table->string('reference_type');
            $table->unsignedBigInteger('reference_id');
            $table->enum('status',['pending', 'success', 'failed', 'reversed']);
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['reference_type', 'reference_id']);
            $table->index('user_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallet_ledgers');
    }
};
