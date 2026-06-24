<?php

namespace App\Console\Commands;

use App\Support\MonthlyTablePartitioner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MaintainPartitions extends Command
{
    protected $signature = 'partitions:maintain';

    protected $description = 'Roll forward upcoming monthly partitions and drop partitions older than the retention window for all configured tables.';

    public function handle(): int
    {
        foreach (config('partitions.tables', []) as $entry) {
            $this->maintainTable($entry['connection'] ?? null, $entry['table']);
        }

        return self::SUCCESS;
    }

    protected function maintainTable(?string $conn, string $table): void
    {
        $connection = DB::connection($conn);

        if ($connection->getDriverName() !== 'mysql') {
            $this->warn("[{$table}] skipped: connection is not MySQL.");

            return;
        }

        // MySQL returns information_schema column names UPPERCASE; alias before plucking.
        $existing = $connection->table('information_schema.partitions')
            ->where('table_schema', $connection->getDatabaseName())
            ->where('table_name', $table)
            ->whereNotNull('partition_name')
            ->selectRaw('PARTITION_NAME AS partition_name')
            ->pluck('partition_name')
            ->all();

        if ($existing === []) {
            $this->warn("[{$table}] not partitioned; run migrations first.");

            return;
        }

        $now = now();

        $toAdd = MonthlyTablePartitioner::partitionsToAdd($existing, $now);
        if ($toAdd !== []) {
            $connection->statement(MonthlyTablePartitioner::reorganizeFutureSql($table, $toAdd));
            $this->info("[{$table}] added: ".implode(', ', array_keys($toAdd)));
        } else {
            $this->info("[{$table}] no new partitions to add.");
        }

        $toDrop = MonthlyTablePartitioner::partitionsToDrop($existing, $now);
        foreach ($toDrop as $name) {
            $connection->statement(MonthlyTablePartitioner::dropPartitionSql($table, $name));
        }
        $this->info($toDrop === []
            ? "[{$table}] no expired partitions to drop."
            : "[{$table}] dropped: ".implode(', ', $toDrop));
    }
}
