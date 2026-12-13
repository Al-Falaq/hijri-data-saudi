<?php

declare(strict_types=1);

namespace AlFalaq\Data\Hijri\Saudi\Tests\Support;

use RuntimeException;

/**
 * Independent expectations derived from the pinned upstream snapshot.
 */
final class Snapshot
{
    /**
     * Month starts plus the sentinel one month past the last covered month.
     *
     * @return non-empty-list<string> ISO Gregorian days.
     */
    public static function starts(): array
    {
        $raw = file_get_contents(dirname(__DIR__, 2) . '/data/umm-al-qura-hijri-months-1446-1450.json');
        if ($raw === false) {
            throw new RuntimeException('Pinned dataset snapshot is unreadable.');
        }

        $rows = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($rows) || $rows === []) {
            throw new RuntimeException('Pinned dataset snapshot has no rows.');
        }

        $starts = [];
        $lastDay = null;
        foreach ($rows as $row) {
            if (! is_array($row)
                || ! isset($row['first_day'], $row['last_day'])
                || ! is_string($row['first_day'])
                || ! is_string($row['last_day'])) {
                throw new RuntimeException('Pinned dataset snapshot row is malformed.');
            }
            $starts[] = $row['first_day'];
            $lastDay = $row['last_day'];
        }

        $last = \DateTimeImmutable::createFromFormat('!Y-m-d', $lastDay, new \DateTimeZone('UTC'));
        if ($last === false) {
            throw new RuntimeException('Pinned dataset snapshot last day is invalid.');
        }
        $starts[] = $last->modify('+1 day')->format('Y-m-d');

        return $starts;
    }

    /**
     * Digest the adapter computes from the canonical starts.
     *
     * @return string Lowercase SHA-256.
     */
    public static function digest(): string
    {
        return hash('sha256', implode("\n", self::starts()));
    }
}
