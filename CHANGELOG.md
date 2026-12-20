# Changelog

## Unreleased

- Add `release-manifest.json` for `hijri.dataset.umm_al_qura.saudi.v1` revision 1
  with the live digest, span, source, named owner and a signed GitHub Release
  attestation; `previous_revision: null` records the rollback identity.
- Add `tools/verify_manifest.php` to CI (required fields, digest canonicalization
  and inert-`src/` assertions), a CycloneDX `sbom.json`, and a `v*` release
  workflow that publishes both. `composer regenerate` now refuses to drift the
  table away from the manifest. No dataset value, digest, span or NOTICE text
  changed.

## 0.1.0

- Initial Hijri data package for the official KACST Umm al-Qura month starts,
  1446–1450 AH, under CC BY 4.0 with DOI-pinned provenance.
- `SaudiMonthStartTable` implements the core `MonthStartTable` port with an
  official-table manifest (`hijri.dataset.umm_al_qura.saudi.v1`), effective date
  and integrity digest.
- Pinned regeneration command, update cadence, validation/rejection, range,
  sunset-frame, offset-precedence, outcome-wire-shape and documented one-day
  disagreement examples. No core files or golden rows changed.
