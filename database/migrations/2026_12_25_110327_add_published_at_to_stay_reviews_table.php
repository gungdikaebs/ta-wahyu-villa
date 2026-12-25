<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stay_reviews', function (Blueprint $table) {
            $table->timestamp('published_at')->nullable()->index();
        });

        DB::table('stay_reviews')->where('status', 'approved')->update([
            'published_at' => DB::raw('COALESCE(moderated_at, created_at)'),
        ]);
    }

    public function down(): void
    {
        DB::table('stay_reviews')->where('status', 'published')->update(['status' => 'approved']);
        Schema::table('stay_reviews', function (Blueprint $table) {
            $table->dropIndex(['published_at']);
            $table->dropColumn('published_at');
        });
    }
};
