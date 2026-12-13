<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_award_decisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('official_code')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedBigInteger('points');
            $table->json('medals');
            $table->unsignedInteger('recipient_count');
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['category_id', 'start_date', 'end_date'], 'category_award_session_unique');
        });

        Schema::table('student_awards', function (Blueprint $table) {
            $table->foreignId('category_award_decision_id')->nullable()->constrained()->restrictOnDelete();
            $table->unique(['category_award_decision_id', 'student_id'], 'category_award_recipient_unique');
        });
    }

    public function down(): void
    {
        Schema::table('student_awards', function (Blueprint $table) {
            $table->dropUnique('category_award_recipient_unique');
            $table->dropConstrainedForeignId('category_award_decision_id');
        });

        Schema::dropIfExists('category_award_decisions');
    }
};
