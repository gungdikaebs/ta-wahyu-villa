<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 20);
            $table->string('guest_name', 120);
            $table->date('check_in');
            $table->date('check_out');
            $table->timestamps();

            $table->index(['check_out', 'check_in']);
        });

        Schema::create('reservation_villa_unit', function (Blueprint $table): void {
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('villa_unit_id')->constrained()->restrictOnDelete();
            $table->primary(['reservation_id', 'villa_unit_id']);
            $table->index(['villa_unit_id', 'reservation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_villa_unit');
        Schema::dropIfExists('reservations');
    }
};
