<?php

declare(strict_types=1);

namespace Orbel\Capsule;

use Orbel\Config\Env;

/**
 * The .env keys the containers read, and how they are added to an existing .env file.
 */
final class Environment
{
    /** The keys that name what the containers run: they follow the choice just made, over the project's value. */
    private const array FOLLOWED = ['PHP_VERSION', 'DB_CONNECTION', 'DB_HOST', 'REDIS_HOST'];

    /**
     * @param list<string> $services
     *
     * @return array<string, string>
     */
    public static function keys(string $php, array $services): array
    {
        $keys = ['PHP_VERSION' => $php];
        $database = match (true) {
            in_array('postgres', $services, true) => 'postgres',
            in_array('mysql', $services, true) => 'mysql',
            default => null,
        };

        if ($database !== null) {
            $keys += [
                'DB_CONNECTION' => $database,
                'DB_HOST' => $database,
                'DB_DATABASE' => 'orbel',
                'DB_USERNAME' => 'orbel',
                'DB_PASSWORD' => bin2hex(random_bytes(16)),
            ];
        }

        if (in_array('redis', $services, true)) {
            $keys += ['REDIS_HOST' => 'redis'];
        }

        return $keys;
    }

    /**
     * Appends the missing keys to the file. Existing keys keep the project's value, except those that name what the
     * containers run (FOLLOWED), and DB_DATABASE when the file names no database server (DB_CONNECTION absent or
     * sqlite): a SQLite file is no database of the server. A missing file is left alone.
     *
     * @param array<string, string> $keys
     */
    public static function merge(string $file, array $keys): void
    {
        if (!is_file($file)) {
            return;
        }

        $content = (string) file_get_contents($file);
        $followed = [...self::FOLLOWED, ...(self::namesServer($content) ? [] : ['DB_DATABASE'])];

        foreach ($keys as $key => $value) {
            $content = self::withKey($content, $key, $value, in_array($key, $followed, true));
        }

        file_put_contents($file, $content);
    }

    /**
     * Whether the file connects to a database server, not to a SQLite file or to nothing.
     */
    private static function namesServer(string $content): bool
    {
        return !in_array(Env::parse($content)['DB_CONNECTION'] ?? '', ['', 'sqlite'], true);
    }

    /**
     * The content with the key: appended when it is missing; its value replaced when the key follows the run.
     */
    private static function withKey(string $content, string $key, string $value, bool $follows): string
    {
        $line = "{$key}={$value}";
        $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';

        if (preg_match($pattern, $content) !== 1) {
            return rtrim($content, "\n") . "\n" . $line . "\n";
        }

        return $follows ? (string) preg_replace($pattern, $line, $content) : $content;
    }
}
