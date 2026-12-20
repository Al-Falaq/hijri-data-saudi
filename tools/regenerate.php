<?php

declare(strict_types=1);

// Rebuild the inert PHP table from the pinned upstream snapshot.
// Usage: composer regenerate
$root = dirname(__DIR__);
$snapshot = $root . '/data/umm-al-qura-hijri-months-1446-1450.json';

$raw = file_get_contents($snapshot);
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
    if (! is_array($row) || ! isset($row['first_day'], $row['last_day'])
        || ! is_string($row['first_day']) || ! is_string($row['last_day'])) {
        throw new RuntimeException('Pinned dataset snapshot row is malformed.');
    }
    $starts[] = $row['first_day'];
    $lastDay = $row['last_day'];
}

$last = DateTimeImmutable::createFromFormat('!Y-m-d', $lastDay, new DateTimeZone('UTC'));
if ($last === false) {
    throw new RuntimeException('Pinned dataset snapshot last day is invalid.');
}
$starts[] = $last->modify('+1 day')->format('Y-m-d');

if (count($starts) % 12 !== 1) {
    throw new RuntimeException('Month starts must cover whole Hijri years plus one sentinel.');
}
for ($i = 1; $i < count($starts); $i++) {
    $gap = (int) (new DateTimeImmutable($starts[$i - 1]))->diff(new DateTimeImmutable($starts[$i]))->days;
    if ($gap < 29 || $gap > 30) {
        throw new RuntimeException(sprintf('Invalid month gap at index %d: %d days.', $i, $gap));
    }
}

$digest = hash('sha256', implode("\n", $starts));

// The signed manifest is the pinned identity of this table. If a fresh read
// changes any value, a new revision must be published rather than silently
// rewriting the table under the old digest.
$manifestPath = $root . '/release-manifest.json';
if (is_file($manifestPath)) {
    $manifestRaw = file_get_contents($manifestPath);
    if ($manifestRaw === false) {
        throw new RuntimeException('Release manifest is unreadable.');
    }
    $manifest = json_decode($manifestRaw, true, 512, JSON_THROW_ON_ERROR);
    if (! is_array($manifest)
        || ! isset($manifest['values'], $manifest['digest'])
        || ! is_array($manifest['values'])
        || ! is_string($manifest['digest'])
        || $manifest['values'] !== $starts
        || ! hash_equals($manifest['digest'], $digest)
    ) {
        throw new RuntimeException('Release manifest values/digest drifted from the regenerated table; publish a new dataset revision.');
    }
}

$lines = "<?php\n\ndeclare(strict_types=1);\n\nnamespace AlFalaq\\Data\\Hijri\\Saudi\\Internal;\n\n";
$lines .= "/**\n * @internal Generated from the pinned KACST snapshot; run `composer regenerate`.\n */\n";
$lines .= "final class SaudiStarts\n{\n    /** @var non-empty-list<string> */\n    public const STARTS = [\n";
foreach ($starts as $iso) {
    $lines .= "        '" . $iso . "',\n";
}
$lines .= "    ];\n\n";
$lines .= "    /** Lowercase SHA-256 over the newline-joined starts. */\n";
$lines .= "    public const DIGEST = '" . $digest . "';\n}\n";

$target = $root . '/src/Internal/SaudiStarts.php';
if (! is_dir(dirname($target))) {
    mkdir(dirname($target), 0777, true);
}
if (file_put_contents($target, $lines) === false) {
    throw new RuntimeException('Could not write generated table.');
}

echo sprintf("Regenerated %d starts, digest %s\n", count($starts), $digest);
