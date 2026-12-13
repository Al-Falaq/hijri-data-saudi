<?php

declare(strict_types=1);

namespace AlFalaq\Data\Hijri\Saudi\Tests;

use AlFalaq\AlFalaq\Hijri\Contracts\HijriCalendar;
use AlFalaq\AlFalaq\Hijri\Contracts\OffsetStore;
use AlFalaq\AlFalaq\Hijri\Data\MabimsMonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\MabimsCountry;
use AlFalaq\AlFalaq\Hijri\Exceptions\HijriOutOfRangeException;
use AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry;
use AlFalaq\AlFalaq\Hijri\Services\GregorianToHijriConverter;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\AlFalaq\Hijri\Strategies\UmmAlQuraCalendar;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\Prayer\Enums\CalculationMethod;
use AlFalaq\AlFalaq\Prayer\Services\PrayerTimesCalculator;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\Coordinates;
use AlFalaq\Data\Hijri\Saudi\SaudiMonthStartTable;
use AlFalaq\Data\Hijri\Saudi\Tests\Support\Snapshot;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SaudiMonthStartTableTest extends TestCase
{
    public function testAdapterAcceptsThePinnedDatasetAndReportsOfficialIdentity(): void
    {
        $calendar = new MonthStartTableCalendar(new SaudiMonthStartTable());
        $manifest = $calendar->manifest();

        self::assertSame('hijri.dataset.umm_al_qura.saudi.v1', $manifest->datasetId);
        self::assertSame(CalendarCoverage::OFFICIAL_TABLE, $manifest->provenance->coverage);
        self::assertSame('saudi', $manifest->provenance->authority);
        self::assertSame('CC BY 4.0', $manifest->provenance->license);
        self::assertSame('2024-07-07', $manifest->effectiveDate?->isoformat());
        self::assertSame(Snapshot::digest(), $manifest->provenance->digest);
    }

    public function testForwardAndReverseConversion(): void
    {
        $calendar = new MonthStartTableCalendar(new SaudiMonthStartTable());

        self::assertSame(
            '1446-01-01',
            $calendar->fromGregorian(CivilDate::fromYmd(2024, 7, 7))->isoformat(),
        );
        self::assertSame(
            '2027-02-08',
            $calendar->toGregorian(new HijriDate(1448, 9, 1))->isoformat(),
        );
    }

    public function testRangeBoundariesThrowInsteadOfExtrapolating(): void
    {
        $calendar = new MonthStartTableCalendar(new SaudiMonthStartTable());

        foreach (['2024-07-06', '2029-05-14'] as $iso) {
            try {
                $calendar->fromGregorian(CivilDate::fromYmd(
                    (int) substr($iso, 0, 4),
                    (int) substr($iso, 5, 2),
                    (int) substr($iso, 8, 2),
                ));
                self::fail('Out-of-range date must throw: ' . $iso);
            } catch (HijriOutOfRangeException) {
                self::assertNotSame('', $iso);
            }
        }
    }

    public function testOfficialDatasetNeverImpliesTheShippedUquIsOfficial(): void
    {
        $official = new MonthStartTableCalendar(new SaudiMonthStartTable());
        $shipped = new UmmAlQuraCalendar();

        self::assertSame('uqu_saudi', $official->name());
        self::assertSame(CalendarCoverage::OFFICIAL_TABLE, $official->calendarProvenance()->coverage);
        self::assertSame('uqu', $shipped->name());
        self::assertSame(CalendarCoverage::GENERATED_TABLE, $shipped->calendarProvenance()->coverage);
    }

    public function testOfficialCalendarIsSelectedExplicitlyOnly(): void
    {
        $registry = CalendarRegistry::default();
        $id = 'hijri.dataset.umm_al_qura.saudi.v1';

        self::assertNotContains($id, $registry->keys());
        $wired = $registry->with($id, new MonthStartTableCalendar(new SaudiMonthStartTable()));
        $resolved = $wired->get($id);
        if (! $resolved instanceof MonthStartTableCalendar) {
            self::fail('Registry must return the table-backed calendar.');
        }
        self::assertSame($id, $resolved->manifest()->datasetId);
    }

    public function testManifestKeysStayOffTheOutcomeWireShape(): void
    {
        $calendar = new MonthStartTableCalendar(new SaudiMonthStartTable());
        $outcome = GregorianToHijriConverter::default()->convertWithMetadata(
            new \DateTimeImmutable('2027-02-08 12:00:00', new \DateTimeZone('UTC')),
            $calendar,
        );
        $payload = $outcome->toArray();

        self::assertSame(['result', 'metadata'], array_keys($payload));
        self::assertArrayNotHasKey('dataset_id', $payload);
        self::assertArrayNotHasKey('effective_date', $payload);
        self::assertArrayNotHasKey('revision', $payload);
    }

    /**
     * @return array<int, array{int, string, string}>
     */
    public static function disagreementCases(): array
    {
        return [
            '1446' => [1446, '2025-03-01', '2025-03-02'],
            '1447' => [1447, '2026-02-18', '2026-02-19'],
        ];
    }

    #[DataProvider('disagreementCases')]
    public function testOneDayDisagreementWithAnotherAuthorityIsAPolicyFact(
        int $year,
        string $saudiIso,
        string $mabimsIso,
    ): void {
        $saudi = new MonthStartTableCalendar(new SaudiMonthStartTable());
        $mabims = new MonthStartTableCalendar(new MabimsMonthStartTable(MabimsCountry::MY));

        $saudiDate = $saudi->toGregorian(new HijriDate($year, 9, 1))->isoformat();
        $mabimsDate = $mabims->toGregorian(new HijriDate($year, 9, 1))->isoformat();

        self::assertSame($saudiIso, $saudiDate);
        self::assertSame($mabimsIso, $mabimsDate);
        self::assertSame(1, (int) (new \DateTimeImmutable($saudiDate))
            ->diff(new \DateTimeImmutable($mabimsDate))->days);
    }

    public function testSunsetFrameMovesTheEffectiveCivilDate(): void
    {
        $coordinates = Coordinates::fromDegrees(21.4225, 39.8262);
        $parameters = CalculationMethod::UMM_AL_QURA->defaultParameters();
        $schedule = PrayerTimesCalculator::default()->calculate(
            $coordinates,
            CivilDate::fromYmd(2027, 2, 7),
            $parameters,
        );
        $converter = GregorianToHijriConverter::default();
        $calendar = new MonthStartTableCalendar(new SaudiMonthStartTable());

        $before = $converter->convert(
            $schedule->maghrib->modify('-1 minute'),
            $calendar,
            $coordinates,
            $parameters,
            true,
        );
        $after = $converter->convert(
            $schedule->maghrib->modify('+1 minute'),
            $calendar,
            $coordinates,
            $parameters,
            true,
        );

        self::assertNotSame($before->isoformat(), $after->isoformat());
    }

    public function testCallerOffsetsTakePrecedenceOverTheTableDate(): void
    {
        $calendar = new MonthStartTableCalendar(new SaudiMonthStartTable());
        $converter = GregorianToHijriConverter::default();
        $instant = new \DateTimeImmutable('2027-02-08 12:00:00', new \DateTimeZone('UTC'));
        $base = $converter->convert($instant, $calendar);

        $offsets = new class implements OffsetStore {
            public function offsetDaysFor(HijriDate $date, HijriCalendar $calendar): int
            {
                return 1;
            }
        };
        $corrected = $converter->convert($instant, $calendar, offsets: $offsets);

        self::assertSame($calendar->shift($base, 1)->isoformat(), $corrected->isoformat());
    }
}
