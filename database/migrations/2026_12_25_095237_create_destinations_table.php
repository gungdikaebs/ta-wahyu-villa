<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->string('name_id');
            $table->string('name_en');
            $table->text('description_id');
            $table->text('description_en');
            $table->string('photo_path');
            $table->unsignedInteger('distance_m')->nullable();
            $table->unsignedInteger('position');
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
        });

        DB::table('destinations')->insert([
            [
                'name_id' => 'Pantai Berawa',
                'name_en' => 'Berawa Beach',
                'description_id' => 'Hamparan pasir panjang untuk jalan sore dan menikmati warna senja di cakrawala.',
                'description_en' => 'A long stretch of sand for evening walks and sunset views.',
                'photo_path' => 'images/berawa-preview.jpg',
                'position' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name_id' => 'Pantai Canggu',
                'name_en' => 'Canggu Beach',
                'description_id' => 'Suasana pesisir yang hidup dengan ombak yang ramai dinikmati para peselancar.',
                'description_en' => 'A lively beach with waves popular among surfers.',
                'photo_path' => 'images/canggu-beach-preview.jpg',
                'position' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name_id' => 'Pantai Batu Mejan',
                'name_en' => 'Batu Mejan Beach',
                'description_id' => 'Dikenal sebagai Echo Beach, dengan karang gelap dan deburan ombak kuat.',
                'description_en' => 'Also known as Echo Beach, with dark rocks and powerful surf.',
                'photo_path' => 'images/batu-mejan-preview.jpg',
                'position' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('destinations');
    }
};
