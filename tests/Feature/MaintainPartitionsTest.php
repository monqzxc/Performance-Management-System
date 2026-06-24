<?php

use App\Support\MonthlyTablePartitioner;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    if (DB::connection()->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Partitioning is only supported on MySQL.');
    }
});

function partitionNames(?string $conn, string $table): array
{
    return DB::connection($conn)
        ->table('information_schema.partitions')
        ->where('table_schema', DB::connection($conn)->getDatabaseName())
        ->where('table_name', $table)
        ->whereNotNull('partition_name')
        ->selectRaw('PARTITION_NAME AS partition_name')
        ->pluck('partition_name')
        ->all();
}

it('maintains buffer partitions for every configured table and is idempotent', function () {
    $this->artisan('partitions:maintain')->assertOk();

    foreach (config('partitions.tables') as $entry) {
        $names = partitionNames($entry['connection'] ?? null, $entry['table']);
        foreach (range(0, MonthlyTablePartitioner::MONTHS_AHEAD) as $i) {
            expect($names)->toContain('p_'.now()->startOfMonth()->addMonthsNoOverflow($i)->format('Ym'));
        }
    }

    $this->artisan('partitions:maintain')->assertOk();
});

it('drops a synthetic partition older than the retention window', function () {
    $entry = config('partitions.tables')[0];
    $conn = $entry['connection'] ?? null;
    $table = $entry['table'];
    $old = 'p_201001';

    $first = DB::connection($conn)
        ->table('information_schema.partitions')
        ->where('table_schema', DB::connection($conn)->getDatabaseName())
        ->where('table_name', $table)
        ->whereNotNull('partition_name')
        ->orderBy('partition_ordinal_position')
        ->selectRaw('PARTITION_NAME AS partition_name, PARTITION_DESCRIPTION AS partition_description')
        ->first();

    DB::connection($conn)->statement(
        "ALTER TABLE `{$table}` REORGANIZE PARTITION `{$first->partition_name}` INTO ("
        ."PARTITION `{$old}` VALUES LESS THAN (UNIX_TIMESTAMP('2010-02-01 00:00:00')), "
        ."PARTITION `{$first->partition_name}` VALUES LESS THAN ({$first->partition_description}))"
    );
    expect(partitionNames($conn, $table))->toContain($old);

    $this->artisan('partitions:maintain')->assertOk();

    expect(partitionNames($conn, $table))->not->toContain($old);
});
