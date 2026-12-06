<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('achievements', function (Blueprint $table) {
            $table->string('outcome', 20)->nullable();
            $table->boolean('requires_lecturer_review')->default(true);
        });

        Schema::table('participations', function (Blueprint $table) {
            $table->string('outcome', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('participations', function (Blueprint $table) {
            $table->dropColumn('outcome');
        });

        Schema::table('achievements', function (Blueprint $table) {
            $table->dropColumn(['outcome', 'requires_lecturer_review']);
        });
    }
};
