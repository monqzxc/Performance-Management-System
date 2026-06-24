<?php

use App\Support\MonthlyTablePartitioner;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $conn = config('audit.drivers.database.connection', config('database.default'));
        $table = config('audit.drivers.database.table', 'audits');
        $connection = DB::connection($conn);

        if ($connection->getDriverName() !== 'mysql') {
            return; // Partitioning is MySQL-only; no-op elsewhere (e.g. SQLite tests).
        }

        // created_at must be NOT NULL to participate in the partition key / PK.
        $connection->statement("ALTER TABLE `{$table}` MODIFY `created_at` TIMESTAMP NOT NULL");

        // Every unique key must contain the partition column, so widen the PK to (id, created_at).
        // Done in one statement because `id` is AUTO_INCREMENT and must remain part of a key.
        $connection->statement("ALTER TABLE `{$table}` DROP PRIMARY KEY, ADD PRIMARY KEY (`id`, `created_at`)");

        $connection->statement(MonthlyTablePartitioner::initialPartitioningSql($table, now()));
    }

    public function down(): void
    {
        $conn = config('audit.drivers.database.connection', config('database.default'));
        $table = config('audit.drivers.database.table', 'audits');
        $connection = DB::connection($conn);

        if ($connection->getDriverName() !== 'mysql') {
            return;
        }

        $connection->statement("ALTER TABLE `{$table}` REMOVE PARTITIONING");
        $connection->statement("ALTER TABLE `{$table}` DROP PRIMARY KEY, ADD PRIMARY KEY (`id`)");
        $connection->statement("ALTER TABLE `{$table}` MODIFY `created_at` TIMESTAMP NULL");
    }
};
