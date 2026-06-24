<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Pure helper for MySQL monthly range-partitioning of the activity_log table.
 * Contains no database access so it is fully unit-testable.
 */
class MonthlyTablePartitioner
{
    public const RETENTION_MONTHS = 24;

    public const MONTHS_AHEAD = 3;

    public static function partitionName(CarbonInterface $month): string
    {
        return 'p_'.$month->format('Ym');
    }

    /** UNIX_TIMESTAMP literal for the first day of the month AFTER $month. */
    public static function boundLiteral(CarbonInterface $month): string
    {
        $next = CarbonImmutable::parse($month->format('Y-m-d'))
            ->startOfMonth()
            ->addMonthNoOverflow();

        return "UNIX_TIMESTAMP('".$next->format('Y-m-d')." 00:00:00')";
    }

    /** Month-start for a p_YYYYMM name, or null for anything else (e.g. p_future). */
    public static function monthFromName(string $name): ?CarbonImmutable
    {
        if (! preg_match('/^p_(\d{4})(\d{2})$/', $name, $m)) {
            return null;
        }

        return CarbonImmutable::create((int) $m[1], (int) $m[2], 1, 0, 0, 0);
    }

    /** [name => boundLiteral] for each month in [now-RETENTION .. now+AHEAD]. */
    public static function initialPartitions(CarbonInterface $now): array
    {
        $start = CarbonImmutable::parse($now->format('Y-m-d'))
            ->startOfMonth()
            ->subMonthsNoOverflow(self::RETENTION_MONTHS);
        $end = CarbonImmutable::parse($now->format('Y-m-d'))
            ->startOfMonth()
            ->addMonthsNoOverflow(self::MONTHS_AHEAD);

        $partitions = [];
        for ($m = $start; $m <= $end; $m = $m->addMonthNoOverflow()) {
            $partitions[self::partitionName($m)] = self::boundLiteral($m);
        }

        return $partitions;
    }

    public static function initialPartitioningSql(string $table, CarbonInterface $now): string
    {
        $defs = [];
        foreach (self::initialPartitions($now) as $name => $bound) {
            $defs[] = "  PARTITION `{$name}` VALUES LESS THAN ({$bound})";
        }
        $defs[] = '  PARTITION `p_future` VALUES LESS THAN (MAXVALUE)';

        return "ALTER TABLE `{$table}`\n"
            ."PARTITION BY RANGE (UNIX_TIMESTAMP(`created_at`)) (\n"
            .implode(",\n", $defs)."\n)";
    }

    /** [name => boundLiteral] for months in [now .. now+AHEAD] not already present. */
    public static function partitionsToAdd(array $existingNames, CarbonInterface $now): array
    {
        $existing = array_flip($existingNames);
        $month = CarbonImmutable::parse($now->format('Y-m-d'))->startOfMonth();
        $end = $month->addMonthsNoOverflow(self::MONTHS_AHEAD);

        $toAdd = [];
        for ($m = $month; $m <= $end; $m = $m->addMonthNoOverflow()) {
            $name = self::partitionName($m);
            if (! isset($existing[$name])) {
                $toAdd[$name] = self::boundLiteral($m);
            }
        }

        return $toAdd;
    }

    public static function reorganizeFutureSql(string $table, array $toAdd): string
    {
        $defs = [];
        foreach ($toAdd as $name => $bound) {
            $defs[] = "  PARTITION `{$name}` VALUES LESS THAN ({$bound})";
        }
        $defs[] = '  PARTITION `p_future` VALUES LESS THAN (MAXVALUE)';

        return "ALTER TABLE `{$table}` REORGANIZE PARTITION `p_future` INTO (\n"
            .implode(",\n", $defs)."\n)";
    }

    /** Names of p_YYYYMM partitions whose month is entirely older than retention. */
    public static function partitionsToDrop(array $existingNames, CarbonInterface $now): array
    {
        $cutoff = CarbonImmutable::parse($now->format('Y-m-d'))
            ->startOfMonth()
            ->subMonthsNoOverflow(self::RETENTION_MONTHS);

        $toDrop = [];
        foreach ($existingNames as $name) {
            $month = self::monthFromName($name);
            if ($month !== null && $month < $cutoff) {
                $toDrop[] = $name;
            }
        }

        return $toDrop;
    }

    public static function dropPartitionSql(string $table, string $name): string
    {
        return "ALTER TABLE `{$table}` DROP PARTITION `{$name}`";
    }
}
