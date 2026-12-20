<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->unsignedBigInteger('total_amount')->nullable();
        });

        Schema::table('reservation_villa_unit', function (Blueprint $table): void {
            $table->unsignedBigInteger('nightly_rate')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('reservations')->whereNotNull('total_amount')->exists()) {
            throw new RuntimeException('Nominal reservasi telah tersimpan dan tidak boleh dihilangkan.');
        }

        Schema::table('reservation_villa_unit', function (Blueprint $table): void {
            $table->dropColumn('nightly_rate');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn('total_amount');
        });
    }
};
