<?php

declare(strict_types=1);

namespace AlFalaq\Data\Hijri\Saudi\Tests;

use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriDataException;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarProvenance;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\Data\Hijri\Saudi\Tests\Support\MutableMonthStartTable;
use AlFalaq\Data\Hijri\Saudi\Tests\Support\Snapshot;
use PHPUnit\Framework\TestCase;

final class InvalidTableTest extends TestCase
{
    public function testTooShortTableIsRejected(): void
    {
        $starts = Snapshot::starts();

        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar($this->table([$starts[0]]));
    }

    public function testPartialHijriYearIsRejected(): void
    {
        $starts = Snapshot::starts();

        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar($this->table(array_slice($starts, 0, 12)));
    }

    public function testNonAscendingStartsAreRejected(): void
    {
        $starts = Snapshot::starts();
        [$starts[1], $starts[2]] = [$starts[2], $starts[1]];

        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar($this->table($starts));
    }

    public function testInvalidMonthLengthIsRejected(): void
    {
        $starts = Snapshot::starts();
        $starts[1] = '2024-07-08';

        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar($this->table($starts));
    }

    public function testDigestMismatchIsRejected(): void
    {
        $starts = Snapshot::starts();

        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar($this->table($starts, str_repeat('0', 64)));
    }

    public function testInvalidHijriAnchorIsRejected(): void
    {
        $starts = Snapshot::starts();

        $this->expectException(HijriDataException::class);
        new MonthStartTableCalendar($this->table($starts, null, new HijriDate(1446, 2, 1)));
    }

    public function testOfficialManifestRequiresAnEffectiveDate(): void
    {
        $this->expectException(\AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException::class);
        new CalendarManifest(
            'hijri.dataset.umm_al_qura.saudi.v1',
            new CalendarProvenance(
                'uqu_saudi',
                CalendarFamily::UMM_AL_QURA,
                CalendarCoverage::OFFICIAL_TABLE,
                authority: 'saudi',
                range: '1446-01..1450-12 AH',
                digest: Snapshot::digest(),
                source: 'test',
                license: 'CC BY 4.0',
            ),
        );
    }

    public function testDatasetIdCannotCarryAnotherAuthority(): void
    {
        $this->expectException(\AlFalaq\AlFalaq\SharedKernel\Exceptions\ValidationException::class);
        new CalendarManifest(
            'hijri.dataset.umm_al_qura.none.v1',
            new CalendarProvenance(
                'uqu_saudi',
                CalendarFamily::UMM_AL_QURA,
                CalendarCoverage::OFFICIAL_TABLE,
                authority: 'saudi',
                range: '1446-01..1450-12 AH',
                digest: Snapshot::digest(),
                source: 'Pinned KACST snapshot',
                license: 'CC BY 4.0',
            ),
            CivilDate::fromYmd(2024, 7, 7),
        );
    }

    /**
     * @param non-empty-list<string> $starts
     */
    private function table(
        array $starts,
        ?string $digest = null,
        ?HijriDate $anchor = null,
    ): MutableMonthStartTable {
        $manifest = new CalendarManifest(
            'hijri.dataset.umm_al_qura.saudi.v1',
            new CalendarProvenance(
                'uqu_saudi',
                CalendarFamily::UMM_AL_QURA,
                CalendarCoverage::OFFICIAL_TABLE,
                authority: 'saudi',
                range: '1446-01..1450-12 AH',
                digest: $digest ?? Snapshot::digest(),
                source: 'Pinned KACST snapshot',
                license: 'CC BY 4.0',
            ),
            CivilDate::fromYmd(2024, 7, 7),
        );

        return new MutableMonthStartTable($manifest, $anchor ?? new HijriDate(1446, 1, 1), $starts);
    }
}
