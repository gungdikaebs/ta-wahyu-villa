<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([1, 2] as $number) {
            DB::table('villa_units')
                ->where('number', $number)
                ->where('name', "Unit {$number}")
                ->update(['name' => "Kamar {$number}"]);
        }
    }

    public function down(): void
    {
        // Keep the names on rollback because administrators can also set these labels.
    }
};
