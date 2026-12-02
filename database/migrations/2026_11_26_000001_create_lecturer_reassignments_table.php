<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lecturer_reassignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('achievement_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('participation_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('previous_lecturer_id')->nullable()->constrained('accompanying_lecturers')->nullOnDelete();
            $table->foreignId('new_lecturer_id')->nullable()->constrained('accompanying_lecturers')->nullOnDelete();
            $table->foreignId('coordinator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('previous_lecturer_name')->nullable();
            $table->string('new_lecturer_name');
            $table->string('coordinator_name');
            $table->text('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lecturer_reassignments');
    }
};
