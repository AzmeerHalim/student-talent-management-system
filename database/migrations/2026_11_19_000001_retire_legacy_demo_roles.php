<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $demoAccounts = [
            'committee' => ['username' => 'committee', 'email' => 'committee@strms.test'],
            'student_affairs' => ['username' => 'affairs', 'email' => 'affairs@strms.test'],
        ];

        DB::transaction(function () use ($demoAccounts): void {
            // Read the stored values directly because these roles are no longer valid enum cases.
            $accounts = DB::table('users')->whereIn('role', array_keys($demoAccounts))
                ->lockForUpdate()->get(['id', 'role', 'username', 'email']);

            if ($accounts->isEmpty()) {
                return;
            }

            foreach ($accounts as $account) {
                $demo = $demoAccounts[$account->role] ?? null;

                if (! $demo || $account->username !== $demo['username'] || $account->email !== $demo['email']) {
                    throw new RuntimeException("User ID {$account->id} has a retired role and needs manual review before migration.");
                }
            }

            $ids = $accounts->pluck('id')->all();
            $this->ensureAccountsHaveNoLinkedRecords($ids);

            DB::table('users')->whereIn('id', $ids)->delete();
        });
    }

    private function ensureAccountsHaveNoLinkedRecords(array $ids): void
    {
        $schema = DB::connection()->getSchemaBuilder();

        foreach ($schema->getTableListing($schema->getCurrentSchemaName(), schemaQualified: false) as $table) {
            foreach ($schema->getForeignKeys($table) as $key) {
                if ($key['foreign_table'] !== 'users') {
                    continue;
                }

                $index = array_search('id', $key['foreign_columns'], true);

                if ($index !== false && DB::table($table)->whereIn($key['columns'][$index], $ids)->exists()) {
                    throw new RuntimeException("The retired demo accounts have linked records in {$table} and need manual review before migration.");
                }
            }
        }
    }

    public function down(): void
    {
        // Rolling back the migration leaves the removed demo credentials deleted.
    }
};
