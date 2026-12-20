<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reservation_id')->unique()->constrained()->restrictOnDelete();
            $table->string('order_id', 50)->unique();
            $table->unsignedBigInteger('amount');
            $table->string('status', 24)->default('unpaid');
            $table->timestamp('expires_at');
            $table->text('snap_token')->nullable();
            $table->text('redirect_url')->nullable();
            $table->string('transaction_id', 128)->nullable()->unique();
            $table->string('payment_type', 50)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refund_requested_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->string('refund_method', 20)->nullable();
            $table->string('refund_reference')->nullable();
            $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });
    }

    public function down(): void
    {
        if (DB::table('payments')->exists()) {
            throw new RuntimeException('Data pembayaran telah tersimpan dan tidak boleh dihilangkan.');
        }

        Schema::dropIfExists('payments');
    }
};
