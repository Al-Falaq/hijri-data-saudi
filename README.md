# al-falaq/hijri-data-saudi

[![CI](https://github.com/Al-Falaq/hijri-data-saudi/actions/workflows/test.yml/badge.svg)](https://github.com/Al-Falaq/hijri-data-saudi/actions/workflows/test.yml)
[![Latest Version](https://img.shields.io/packagist/v/al-falaq/hijri-data-saudi.svg)](https://packagist.org/packages/al-falaq/hijri-data-saudi)
[![Total Downloads](https://img.shields.io/packagist/dt/al-falaq/hijri-data-saudi.svg)](https://packagist.org/packages/al-falaq/hijri-data-saudi)
[![PHP Version](https://img.shields.io/packagist/php-v/al-falaq/hijri-data-saudi.svg)](https://www.php.net/)
[![DOI](https://img.shields.io/badge/DOI-10.5281%2Fzenodo.24380406-blue.svg)](https://doi.org/10.5281/zenodo.24380406)
[![License](https://img.shields.io/github/license/Al-Falaq/hijri-data-saudi.svg)](LICENSE)

Official Umm al-Qura Hijri month starts for `al-falaq/al-falaq`, 1446–1450 AH
(2024-07-07 to 2029-05-13). This is a separately licensed data package: the
core's shipped `uqu` calendar stays a **generated table** and is never renamed
or silently replaced by this dataset.

## Source, identity and licence

| Fact | Value |
|---|---|
| Authority | King Abdulaziz City for Science and Technology (KACST), Saudi Arabia |
| Primary source | `umqserv.kacst.gov.sa`, read 2026-11-20 |
| Dataset snapshot | [DOI 10.5281/zenodo.24380406](https://doi.org/10.5281/zenodo.24380406), upstream commit `e508b5fe8df3ec49b06add215530abc93db21233` |
| Publisher/owner | HijriLive (hijrilive.com); data package maintained by the Al-Falaq maintainers |
| Licence | [CC BY 4.0](LICENSE) — attribution required; see [NOTICE](NOTICE) |
| Dataset id | `hijri.dataset.umm_al_qura.saudi.v1` (revision 1) |
| Calendar key | `uqu_saudi` — deliberately not `uqu` |
| Coverage | `OFFICIAL_TABLE` (authority `saudi`) |
| Effective date | 1446-01-01 AH / 2024-07-07 |
| Span | 1446-01..1450-12 AH (2024-07-07..2029-05-13) |
| Digest | `6503427365a108c823d3c024d2e5c7baf68d3ebf1432984b7543365dca58050b` |
| Update cadence | Review on each authority revision and at least annually before Ramadan; regenerate from a fresh KACST read and a new snapshot commit. No automatic updates or silent extrapolation. |
| Release manifest | [`release-manifest.json`](release-manifest.json) — revision 1, `previous_revision: null` |
| Dataset owner | Al-Falaq maintainers (al-falaq core team); KACST/HijriLive remain the cited authority and publisher |

The digest is `sha256` of the newline-joined ISO month starts (60 starts plus a
sentinel, `12n + 1` entries). It proves the array matches **this package's own**
data — it is an integrity check, **not authenticity**. Authenticity comes from
the signed GitHub Release tag referenced by the manifest's `attestation` field;
core adapters never read a signature, a file or the network.

## Usage

Selection is explicit. The core registry does not contain this dataset until
the caller registers it:

```php
use AlFalaq\AlFalaq\Hijri\Services\CalendarRegistry;
use AlFalaq\AlFalaq\Hijri\Strategies\MonthStartTableCalendar;
use AlFalaq\Data\Hijri\Saudi\SaudiMonthStartTable;

$id = 'hijri.dataset.umm_al_qura.saudi.v1';
$registry = CalendarRegistry::default()
    ->with($id, new MonthStartTableCalendar(new SaudiMonthStartTable()));
$calendar = $registry->get($id);
```

There is no silent fallback from the generated `uqu` table, and dates outside
the stated span raise `HijriOutOfRangeException` rather than extrapolating.
Caller `OffsetStore` corrections still take precedence over the table date.

## Accuracy and policy facts

This is KACST's **calculated civil calendar**. Religious dates announced after
moon sighting (Ramadan, Shawwal, Dhu al-Hijjah) can differ by one day; such a
disagreement is an authority policy fact, not a tolerance failure or a bug.

Concrete examples against the core's shipped MABIMS Malaysia generated table,
both for 1 Ramadan:

| Hijri year | KACST civil (this package) | MABIMS Malaysia | Difference |
|---|---|---|---|
| 1446 | 2025-03-01 | 2025-03-02 | 1 day |
| 1447 | 2026-02-18 | 2026-02-19 | 1 day |

These are cross-authority policy differences, not a numeric drift to be
"fixed". A Hijri day begins at sunset — this table counts Gregorian
midnight-to-midnight days, as the core converter does.

## Development

```sh
composer install
composer ci
composer regenerate   # rebuild src/Internal/SaudiStarts.php from the pinned snapshot
```

`composer regenerate` reads `data/umm-al-qura-hijri-months-1446-1450.json`,
appends the sentinel, validates whole Hijri years and 29/30-day months, and
recomputes the digest. It also refuses to rewrite the table if the release
manifest's values or digest have drifted: a changed authority read requires a
new dataset revision, never a silent edit under the old identity. No network
access is needed to regenerate. This repo does not change core files:
`AlFalaq\Data\Hijri\*` and `manifest_key.*` stay `reserved` in the core
inventory until the PR 9 integration step.

## Supply chain

`php tools/verify_manifest.php release-manifest.json` checks every required
manifest field, recomputes `sha256(implode("\n", values))` with no trailing
newline, and asserts `src/` remains inert (only the generated table and its
adapter declare classes; nothing on autoload reads a file or reaches the
network). CI runs it on the static job and every matrix leg. The checked-in
[`sbom.json`](sbom.json) is a CycloneDX 1.5 inventory of this package and its
core dependency; the `v*` release workflow verifies both artifacts and uploads
them to the signed GitHub Release named by the manifest's `attestation`. A
corrected dataset is a new revision with this one recorded as its predecessor;
revision 1 remains resolvable for reproducible historical results. The package
is not tagged in this PR; release tagging is release-prep work.
