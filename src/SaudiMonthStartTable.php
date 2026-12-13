<?php

declare(strict_types=1);

namespace AlFalaq\Data\Hijri\Saudi;

use AlFalaq\AlFalaq\Hijri\Contracts\MonthStartTable;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarCoverage;
use AlFalaq\AlFalaq\Hijri\Enums\CalendarFamily;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarManifest;
use AlFalaq\AlFalaq\Hijri\ValueObjects\CalendarProvenance;
use AlFalaq\AlFalaq\Hijri\ValueObjects\HijriDate;
use AlFalaq\AlFalaq\SharedKernel\ValueObjects\CivilDate;
use AlFalaq\Data\Hijri\Saudi\Internal\SaudiStarts;
use RuntimeException;

/**
 * Inert month-start table for the official KACST Umm al-Qura calendar.
 *
 * Covers 1446-01..1450-12 AH (2024-07-07..2029-05-13). Data comes from the
 * KACST Umm al-Qura service, read 2026-11-20, via the pinned HijriLive snapshot
 * (DOI 10.5281/zenodo.24380406, CC BY 4.0). No I/O, network or executable data
 * author code: this class only returns readonly core value objects. The digest
 * is an integrity check against the same package's data, not authenticity.
 */
final readonly class SaudiMonthStartTable implements MonthStartTable
{
    /**
     * Calendar key, deliberately distinct from the core's generated `uqu`.
     *
     * @return string Stable key for this authority-backed tradition.
     */
    public function key(): string
    {
        return 'uqu_saudi';
    }

    /**
     * Dataset descriptor for this immutable revision.
     *
     * @return CalendarManifest Official-table identity with effective date and digest.
     */
    public function manifest(): CalendarManifest
    {
        return new CalendarManifest(
            'hijri.dataset.umm_al_qura.saudi.v1',
            new CalendarProvenance(
                'uqu_saudi',
                CalendarFamily::UMM_AL_QURA,
                CalendarCoverage::OFFICIAL_TABLE,
                authority: 'saudi',
                range: '1446-01..1450-12 AH (2024-07-07..2029-05-13)',
                digest: SaudiStarts::DIGEST,
                source: 'KACST Umm al-Qura service (umqserv.kacst.gov.sa), read 2026-11-20; '
                    . 'snapshot DOI 10.5281/zenodo.24380406, commit e508b5fe8df3ec49b06add215530abc93db21233',
                license: 'CC BY 4.0',
            ),
            CivilDate::fromYmd(2024, 7, 7),
        );
    }

    /**
     * First Hijri month represented by the first start.
     *
     * @return HijriDate Hijri year 1446, month 1, day 1.
     */
    public function hijriStart(): HijriDate
    {
        return new HijriDate(1446, 1, 1);
    }

    /**
     * Month starts plus the sentinel one month past the last supported month.
     *
     * @return non-empty-list<CivilDate> Whole Hijri years plus one sentinel.
     */
    public function starts(): array
    {
        return array_map(self::parse(...), SaudiStarts::STARTS);
    }

    /**
     * Parse one stored ISO day without PHP date normalisation.
     *
     * @param string $iso Stored YYYY-MM-DD day.
     * @return CivilDate Parsed Gregorian day.
     */
    private static function parse(string $iso): CivilDate
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $iso, new \DateTimeZone('UTC'));
        if ($date === false || $date->format('Y-m-d') !== $iso) {
            throw new RuntimeException('Invalid pinned month start: ' . $iso);
        }

        return CivilDate::fromDateTime($date);
    }
}
