<?php

use Illuminate\Support\Facades\DB;

beforeEach(function () {
    if (DB::connection(config('activitylog.database_connection'))->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Partitioning is only supported on MySQL.');
    }
});

it('partitions the activity_log table after migrating', function () {
    $table = config('activitylog.table_name');

    $partitions = DB::connection(config('activitylog.database_connection'))
        ->table('information_schema.partitions')
        ->where('table_schema', DB::connection(config('activitylog.database_connection'))->getDatabaseName())
        ->where('table_name', $table)
        ->whereNotNull('partition_name')
        ->selectRaw('PARTITION_NAME AS partition_name')
        ->pluck('partition_name')
        ->all();

    expect($partitions)->toContain('p_future');
    // at least the -24..+3 seed window (28 monthly partitions) + p_future
    expect(count($partitions))->toBeGreaterThanOrEqual(29);
});
