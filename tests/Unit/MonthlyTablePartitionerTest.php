<?php

use App\Support\MonthlyTablePartitioner as P;
use Carbon\CarbonImmutable;

it('builds partition names and bound literals', function () {
    $june = CarbonImmutable::parse('2026-06-15');
    expect(P::partitionName($june))->toBe('p_202606');
    // bound = first day of the month AFTER june = 2026-07-01
    expect(P::boundLiteral($june))->toBe("UNIX_TIMESTAMP('2026-07-01 00:00:00')");
});

it('builds bound across a year boundary without overflow', function () {
    $dec = CarbonImmutable::parse('2026-12-31');
    expect(P::partitionName($dec))->toBe('p_202612');
    expect(P::boundLiteral($dec))->toBe("UNIX_TIMESTAMP('2027-01-01 00:00:00')");
});

it('parses month from a partition name and ignores p_future', function () {
    expect(P::monthFromName('p_202606')->format('Y-m-d'))->toBe('2026-06-01');
    expect(P::monthFromName('p_future'))->toBeNull();
});

it('generates initial partitioning SQL spanning -24 to +3 months plus p_future', function () {
    $now = CarbonImmutable::parse('2026-06-15');
    $sql = P::initialPartitioningSql('activity_log', $now);

    expect($sql)
        ->toContain('ALTER TABLE `activity_log`')
        ->toContain('PARTITION BY RANGE (UNIX_TIMESTAMP(`created_at`))')
        ->toContain('PARTITION `p_202406` VALUES LESS THAN (UNIX_TIMESTAMP(\'2024-07-01 00:00:00\'))') // now-24
        ->toContain('PARTITION `p_202609` VALUES LESS THAN (UNIX_TIMESTAMP(\'2026-10-01 00:00:00\'))') // now+3
        ->toContain('PARTITION `p_future` VALUES LESS THAN (MAXVALUE)');
});

it('computes partitions to add for the buffer window, skipping existing ones', function () {
    $now = CarbonImmutable::parse('2026-06-15');
    // current month already present; expect july, aug, sept to be added
    $existing = ['p_202406', 'p_202606', 'p_future'];
    $toAdd = P::partitionsToAdd($existing, $now);

    expect(array_keys($toAdd))->toBe(['p_202607', 'p_202608', 'p_202609']);
    expect($toAdd['p_202607'])->toBe("UNIX_TIMESTAMP('2026-08-01 00:00:00')");
});

it('returns no partitions to add when the window is already covered', function () {
    $now = CarbonImmutable::parse('2026-06-15');
    $existing = ['p_202606', 'p_202607', 'p_202608', 'p_202609', 'p_future'];
    expect(P::partitionsToAdd($existing, $now))->toBe([]);
});

it('builds reorganize SQL that splits p_future and re-appends MAXVALUE', function () {
    $sql = P::reorganizeFutureSql('activity_log', [
        'p_202607' => "UNIX_TIMESTAMP('2026-08-01 00:00:00')",
    ]);
    expect($sql)
        ->toContain('ALTER TABLE `activity_log` REORGANIZE PARTITION `p_future` INTO (')
        ->toContain('PARTITION `p_202607` VALUES LESS THAN (UNIX_TIMESTAMP(\'2026-08-01 00:00:00\'))')
        ->toContain('PARTITION `p_future` VALUES LESS THAN (MAXVALUE)');
});

it('computes partitions to drop older than the retention window', function () {
    $now = CarbonImmutable::parse('2026-06-15');
    // cutoff = 2026-06-01 minus 24 months = 2024-06-01; drop months strictly before that
    $existing = ['p_202404', 'p_202405', 'p_202406', 'p_202606', 'p_future'];
    expect(P::partitionsToDrop($existing, $now))->toBe(['p_202404', 'p_202405']);
});

it('never drops p_future', function () {
    $now = CarbonImmutable::parse('2030-01-15');
    expect(P::partitionsToDrop(['p_future'], $now))->toBe([]);
});

it('builds drop partition SQL', function () {
    expect(P::dropPartitionSql('activity_log', 'p_202404'))
        ->toBe('ALTER TABLE `activity_log` DROP PARTITION `p_202404`');
});
