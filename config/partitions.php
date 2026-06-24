<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Partitioned tables
    |--------------------------------------------------------------------------
    |
    | Tables maintained by the `partitions:maintain` command. Each entry's
    | `connection` may be null to use the default database connection. Each
    | connection is resolved from the owning package's own config so it stays
    | in sync with the migration that partitions the table.
    |
    */

    'tables' => [
        ['connection' => config('activitylog.database_connection'), 'table' => 'activity_log'],
        ['connection' => config('audit.drivers.database.connection'), 'table' => 'audits'],
    ],

];
