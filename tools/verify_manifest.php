<?php

declare(strict_types=1);

/**
 * Package-local release manifest verifier.
 *
 * Verifies the required fields, the SHA-256 digest over newline-JOINED values
 * (no trailing newline — the exact canonicalization in tools/regenerate.php),
 * and that src/ stays inert: only the generated table and its adapter may
 * declare classes, and nothing on autoload may read a file or reach the network.
 *
 * Usage: php tools/verify_manifest.php [release-manifest.json]
 */

/**
 * Tokens that carry meaning for the inert-source scan (comments/whitespace dropped).
 *
 * @return list<array{0: int, 1: string, 2: int}|string>
 */
function significantTokens(string $code): array
{
    $tokens = token_get_all($code);
    $significant = [];
    foreach ($tokens as $token) {
        if (is_array($token) && in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        $significant[] = $token;
    }

    return $significant;
}

/**
 * Collect every class-like declaration in src/ and flag I/O side effects.
 *
 * @return list<string> Error messages; empty when the source tree is inert.
 */
function checkInertSource(string $src): array
{
    $expected = ['SaudiMonthStartTable', 'SaudiStarts'];
    $forbiddenCalls = [
        'file_get_contents', 'fopen', 'fread', 'readfile', 'file',
        'readdir', 'scandir', 'glob', 'splfileobject',
    ];
    $errors = [];
    $declared = [];
    $files = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS),
    );
    foreach ($iterator as $entry) {
        if (! $entry instanceof SplFileInfo || ! $entry->isFile() || $entry->getExtension() !== 'php') {
            continue;
        }
        $files[] = $entry->getPathname();
    }
    sort($files);

    foreach ($files as $file) {
        $code = file_get_contents($file);
        if ($code === false) {
            $errors[] = sprintf('Unreadable source file: %s', $file);
            continue;
        }

        $tokens = significantTokens($code);
        foreach ($tokens as $index => $token) {
            if (! is_array($token)) {
                continue;
            }
            $id = $token[0];

            if (in_array($id, [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true)) {
                $previous = $tokens[$index - 1] ?? null;
                if (is_array($previous) && $previous[0] === T_DOUBLE_COLON) {
                    continue; // Foo::class constant, not a declaration.
                }
                $next = $tokens[$index + 1] ?? null;
                if (is_array($next) && $next[0] === T_STRING) {
                    $declared[] = $next[1];
                } else {
                    $errors[] = sprintf('Unnamed class-like declaration in %s', $file);
                }
            }

            if (in_array($id, [T_INCLUDE, T_INCLUDE_ONCE, T_REQUIRE, T_REQUIRE_ONCE], true)) {
                $errors[] = sprintf('Autoload side effect (include/require) in %s', $file);
            }

            if ($id !== T_STRING) {
                continue;
            }
            $name = strtolower($token[1]);
            $next = $tokens[$index + 1] ?? null;
            if ($next !== '(') {
                continue;
            }
            if (in_array($name, $forbiddenCalls, true)
                || str_starts_with($name, 'curl_')
                || str_starts_with($name, 'stream_socket_')
            ) {
                $errors[] = sprintf('Autoload side effect (%s) in %s', $token[1], $file);
            }
        }
    }

    sort($declared);
    sort($expected);
    if ($declared !== $expected) {
        $errors[] = sprintf(
            'Unexpected src/ declarations: found [%s], expected [%s]',
            implode(', ', $declared),
            implode(', ', $expected),
        );
    }

    return $errors;
}

$args = $_SERVER['argv'] ?? [];
if (! is_array($args)) {
    $args = [];
}
$path = $args[1] ?? 'release-manifest.json';
if (! is_string($path)) {
    fwrite(STDERR, "Manifest path must be a string.\n");
    exit(1);
}

$raw = file_get_contents($path);
if ($raw === false) {
    fwrite(STDERR, sprintf("Unreadable manifest: %s\n", $path));
    exit(1);
}

try {
    $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $exception) {
    fwrite(STDERR, sprintf("Invalid manifest JSON: %s\n", $exception->getMessage()));
    exit(1);
}
if (! is_array($decoded)) {
    fwrite(STDERR, "Manifest must be a JSON object.\n");
    exit(1);
}
$manifest = $decoded;

foreach (['dataset_id', 'revision', 'source', 'license', 'effective_date', 'span', 'generator', 'digest', 'values', 'attestation'] as $field) {
    if (! array_key_exists($field, $manifest)) {
        fwrite(STDERR, sprintf("Missing manifest field: %s\n", $field));
        exit(1);
    }
}

$values = $manifest['values'];
if (! is_array($values)) {
    fwrite(STDERR, "Manifest field values must be an array.\n");
    exit(1);
}
$starts = [];
foreach ($values as $value) {
    if (! is_string($value)) {
        fwrite(STDERR, "Manifest values must all be ISO date strings.\n");
        exit(1);
    }
    $starts[] = $value;
}

// Match tools/regenerate.php exactly: newline-joined values, no trailing newline.
$actual = hash('sha256', implode("\n", $starts));
$digest = $manifest['digest'];
if (! is_string($digest)) {
    fwrite(STDERR, "Manifest field digest must be a string.\n");
    exit(1);
}
if (! hash_equals($digest, $actual)) {
    fwrite(STDERR, sprintf("manifest digest mismatch: expected %s, computed %s\n", $digest, $actual));
    exit(1);
}

foreach (checkInertSource(dirname(__DIR__) . '/src') as $error) {
    fwrite(STDERR, sprintf("Inert-source violation: %s\n", $error));
    exit(1);
}

echo "manifest OK\n";
