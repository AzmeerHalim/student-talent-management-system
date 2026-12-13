<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['achievements', 'participations'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->json('event_photo_paths')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['achievements', 'participations'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn('event_photo_paths');
            });
        }
    }
};
