<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('banners', fn (Blueprint $table) => $table->string('phone_image')->nullable());
        Schema::table('home_sections', function (Blueprint $table) {
            $table->boolean('on_phone')->default(true);
            $table->boolean('on_computer')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('banners', fn (Blueprint $table) => $table->dropColumn('phone_image'));
        Schema::table('home_sections', fn (Blueprint $table) => $table->dropColumn(['on_phone', 'on_computer']));
    }
};
