<?php

namespace App\Support;

/**
 * The version comes from CHANGELOG.md (latest "## [X.Y.Z] - date" entry), so
 * the changelog and the git tag vX.Y.Z are the single source. The commit is
 * passed to the Docker image at build time (APP_COMMIT, set by docker/deploy.sh).
 */
final class AppVersion
{
    /** @var list<array{version: string, date: string, notes: string}>|null */
    private static ?array $releases = null;

    /** @return list<array{version: string, date: string, notes: string}> newest first */
    public static function releases(): array
    {
        $path = base_path('CHANGELOG.md');

        return self::$releases ??= is_file($path) ? self::parse((string) file_get_contents($path)) : [];
    }

    /** @return list<array{version: string, date: string, notes: string}> */
    public static function parse(string $markdown): array
    {
        preg_match_all('/^## \[(\d+\.\d+\.\d+)\] - (\d{4}-\d{2}-\d{2})\s*$(.*?)(?=^## \[|\z)/ms', $markdown, $matches, PREG_SET_ORDER);

        return array_map(fn (array $m) => ['version' => $m[1], 'date' => $m[2], 'notes' => trim($m[3])], $matches);
    }

    public static function current(): ?string
    {
        return self::releases()[0]['version'] ?? null;
    }

    public static function commit(): ?string
    {
        return config('app.commit') ?: null;
    }

    /** "v1.6.0 · 746e10d" */
    public static function label(): string
    {
        return collect(['v'.(self::current() ?? '0.0.0'), self::commit()])->filter()->implode(' · ');
    }
}
