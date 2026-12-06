<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedTinyInteger('official_code')->nullable()->unique();
        });

        $categories = [
            1 => 'Kebudayaan',
            2 => 'Keusahawanan',
            3 => 'Sukan & Rekreasi',
            4 => 'Pengucapan Awam',
            5 => 'Latihan & Kepimpinan',
            6 => 'Wacana Intelek',
            7 => 'Sains, Teknologi, Kejuruteraan & Matematik',
            8 => 'Etika & Kerohanian',
            9 => 'Kesukarelawan (Kesejahteraan Komuniti)',
            10 => 'Kesukarelawan (Alam Sekitar)',
            11 => 'Kesukarelawan (Kemanusiaan)',
            12 => 'Media Kreatif',
            13 => 'Penyelidikan dan Inovasi',
            14 => 'Kelestarian Kampus',
            15 => 'Patriotisme',
            16 => 'Perpaduan',
        ];

        foreach ($categories as $code => $name) {
            $existingId = DB::table('categories')->where('name', $name)->orderBy('id')->value('id');

            if ($existingId) {
                DB::table('categories')->where('id', $existingId)->update(['official_code' => $code, 'name' => $name]);
            } else {
                DB::table('categories')->insert([
                    'official_code' => $code,
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        Schema::table('activities', function (Blueprint $table) {
            $table->date('activity_end_date')->nullable();
            $table->string('gritt_outcome')->nullable();
            $table->string('paperwork_path')->nullable();
            $table->boolean('paperwork_required')->default(false);
        });

        Schema::create('programme_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('activity_id')->unique()->constrained()->restrictOnDelete();
            $table->json('details')->nullable();
            $table->json('snapshot')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('finalised_at')->nullable();
            $table->foreignId('finalised_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('faculty_submitted_on')->nullable();
            $table->date('hepa_submitted_on')->nullable();
            $table->timestamps();
        });

        Schema::create('programme_attendees', function (Blueprint $table) {
            $table->foreignId('activity_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_profile_id')->constrained()->cascadeOnDelete();
            $table->boolean('present');
            $table->string('committee_role')->nullable();
            $table->primary(['activity_id', 'student_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programme_attendees');
        Schema::dropIfExists('programme_reports');
        Schema::table('activities', function (Blueprint $table) {
            $table->dropColumn(['activity_end_date', 'gritt_outcome', 'paperwork_path', 'paperwork_required']);
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['official_code']);
            $table->dropColumn('official_code');
        });
    }
};
