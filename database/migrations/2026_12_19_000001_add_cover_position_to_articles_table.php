<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            // Titik fokus cover dalam persen (0-100), dipakai sebagai CSS object-position.
            // Default 50/50 = tengah, sama dengan tampilan sebelum fitur ini ada.
            $table->unsignedTinyInteger('cover_position_x')->default(50)->after('cover_image_public_id');
            $table->unsignedTinyInteger('cover_position_y')->default(50)->after('cover_position_x');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['cover_position_x', 'cover_position_y']);
        });
    }
};
