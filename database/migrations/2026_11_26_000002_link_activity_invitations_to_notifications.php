<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->foreignId('invited_activity_id')->nullable()->constrained('activities')->nullOnDelete();
            $table->unique(['invited_activity_id', 'user_id']);
        });

        DB::transaction(function () {
            DB::table('notifications')
                ->where('type', 'activity_invitation')
                ->whereNotNull('link')
                ->eachById(function (object $notification) {
                    $path = parse_url($notification->link, PHP_URL_PATH);
                    if (! is_string($path) || ! preg_match('~/student/activities/([1-9][0-9]*)/?$~D', $path, $matches)) {
                        return;
                    }

                    $activityId = $matches[1];
                    if (! DB::table('activities')->where('id', $activityId)->exists()) {
                        return;
                    }

                    $existing = DB::table('notifications')
                        ->where('user_id', $notification->user_id)
                        ->where('invited_activity_id', $activityId)
                        ->first(['id', 'notification_date']);

                    // Keep the first actual invitation as the conversion timestamp and retain duplicate alerts.
                    if ($existing && $existing->notification_date <= $notification->notification_date) {
                        return;
                    }

                    if ($existing) {
                        DB::table('notifications')->where('id', $existing->id)->update(['invited_activity_id' => null]);
                    }

                    DB::table('notifications')->where('id', $notification->id)->update(['invited_activity_id' => $activityId]);
                });
        });
    }

    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropForeign(['invited_activity_id']);
            $table->dropUnique(['invited_activity_id', 'user_id']);
            $table->dropColumn('invited_activity_id');
        });
    }
};
