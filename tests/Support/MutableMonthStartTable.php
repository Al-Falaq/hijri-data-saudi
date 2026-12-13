<?php

declare(strict_types=1);

namespace AlFalaq\Data\Hijri\Saudi\Tests\Support;

use AlFalaq\AlFalaq\Hijri\Contracts\MonthStartTable;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use RuntimeException;

/**
 * Test double for feeding invalid data to the shipped adapter.
 */
final class MutableMonthStartTable implements MonthStartTable
{
    /**
     * @param non-empty-list<string> $starts ISO Gregorian days.
     */
    public function __construct(
        private readonly CalendarManifest $manifest,
        private readonly HijriDate $hijriStart,
        private readonly array $starts,
        private readonly string $key = 'uqu_saudi',
    ) {}

    public function key(): string
    {
        return $this->key;
    }

    public function manifest(): CalendarManifest
    {
        return $this->manifest;
    }

    public function hijriStart(): HijriDate
    {
        return $this->hijriStart;
    }

    /**
     * @return non-empty-list<CivilDate> Parsed starts in input order.
     */
    public function starts(): array
    {
        return array_map(static function (string $iso): CivilDate {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $iso, new \DateTimeZone('UTC'));
            if ($date === false || $date->format('Y-m-d') !== $iso) {
                throw new RuntimeException('Invalid fixture date: ' . $iso);
            }

            return CivilDate::fromDateTime($date);
        }, $this->starts);
    }
}
