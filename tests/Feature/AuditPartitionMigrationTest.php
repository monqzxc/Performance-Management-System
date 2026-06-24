<?php

use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->conn = config('audit.drivers.database.connection', config('database.default'));
    if (DB::connection($this->conn)->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Partitioning is only supported on MySQL.');
    }
    $this->table = config('audit.drivers.database.table', 'audits');
});

it('partitions the audits table after migrating', function () {
    $partitions = DB::connection($this->conn)
        ->table('information_schema.partitions')
        ->where('table_schema', DB::connection($this->conn)->getDatabaseName())
        ->where('table_name', $this->table)
        ->whereNotNull('partition_name')
        ->selectRaw('PARTITION_NAME AS partition_name')
        ->pluck('partition_name')
        ->all();

    expect($partitions)->toContain('p_future');
    expect(count($partitions))->toBeGreaterThanOrEqual(29);
});
