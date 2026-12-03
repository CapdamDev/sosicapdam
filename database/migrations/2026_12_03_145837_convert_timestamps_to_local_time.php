<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The app used to run in UTC; it now runs in America/Mexico_City (UTC-6,
 * no daylight saving since 2022). Laravel stores datetimes in the app
 * timezone, so existing values are shifted once to local time.
 */
return new class extends Migration
{
    private const HOURS = 6;

    public function up(): void
    {
        $this->shift('DATE_SUB');
    }

    public function down(): void
    {
        $this->shift('DATE_ADD');
    }

    private function shift(string $function): void
    {
        $columns = DB::select(
            "SELECT table_name AS t, column_name AS c FROM information_schema.columns
             WHERE table_schema = DATABASE() AND data_type IN ('timestamp', 'datetime')"
        );

        foreach ($columns as $column) {
            $table = str_replace('`', '', $column->t);
            $name = str_replace('`', '', $column->c);

            DB::statement("UPDATE `{$table}` SET `{$name}` = {$function}(`{$name}`, INTERVAL ".self::HOURS." HOUR) WHERE `{$name}` IS NOT NULL");
        }
    }
};
