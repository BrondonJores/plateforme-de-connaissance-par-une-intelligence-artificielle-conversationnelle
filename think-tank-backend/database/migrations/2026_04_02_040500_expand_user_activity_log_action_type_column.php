<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            $constraints = DB::select(
                <<<'SQL'
                SELECT conname
                FROM pg_constraint
                WHERE conrelid = 'user_activity_logs'::regclass
                  AND contype = 'c'
                  AND pg_get_constraintdef(oid) LIKE '%action_type%'
                SQL
            );

            foreach ($constraints as $constraint) {
                $name = $constraint->conname ?? null;
                if (is_string($name) && $name !== '') {
                    DB::statement(sprintf(
                        'ALTER TABLE user_activity_logs DROP CONSTRAINT IF EXISTS "%s"',
                        str_replace('"', '""', $name),
                    ));
                }
            }

            DB::statement('ALTER TABLE user_activity_logs ALTER COLUMN action_type TYPE VARCHAR(32)');

            return;
        }

        DB::statement('ALTER TABLE user_activity_logs MODIFY action_type VARCHAR(32) NULL');
    }

    public function down(): void
    {
        // Left intentionally empty: reverting may fail once newer action types exist in data.
    }
};
