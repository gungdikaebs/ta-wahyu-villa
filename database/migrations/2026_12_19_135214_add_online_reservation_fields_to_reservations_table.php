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
            $table->string('status', 20)->default('confirmed');
            $table->unsignedSmallInteger('guests')->nullable();
            $table->string('guest_name', 255)->change();
        });
    }

    public function down(): void
    {
        if (DB::table('reservations')->where('source', 'online')
            ->orWhere('status', '!=', 'confirmed')
            ->orWhereNotNull('guests')
            ->exists()) {
            throw new RuntimeException('Reservasi online atau data status sudah tersimpan; rollback akan menghilangkan informasi reservasi.');
        }

        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn(['status', 'guests']);
        });
    }
};
