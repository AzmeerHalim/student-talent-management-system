<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Rejection reasons can be up to 1,000 characters, which does not fit the
     * original 255-character column.
     */
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table) {
            $table->text('notification_message')->change();
        });
    }

    public function down(): void
    {
        DB::table('notifications')->update(['notification_message' => DB::raw('substr(notification_message, 1, 255)')]);

        Schema::table('notifications', function (Blueprint $table) {
            $table->string('notification_message')->change();
        });
    }
};
