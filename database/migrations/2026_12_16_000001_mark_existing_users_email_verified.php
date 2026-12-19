<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Student registration now requires email verification. Accounts that already
 * existed (demo, seeded, or created by a Coordinator) have no mailbox to verify,
 * so they are treated as verified. Only registrations made after this migration
 * go through the verification email.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        // The previous verification state cannot be recovered, so this is intentionally a no-op.
    }
};
