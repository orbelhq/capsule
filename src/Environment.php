<?php

declare(strict_types=1);

namespace Orbel\Capsule;

/**
 * The .env keys the containers read, and how they are added to an existing .env file.
 */
final class Environment
{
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
     * Appends the missing keys to the file. Existing keys keep the project's value, except
     * PHP_VERSION, which follows the version just chosen. A missing file is left alone.
     *
     * @param array<string, string> $keys
     */
    public static function merge(string $file, array $keys): void
    {
        if (!is_file($file)) {
            return;
        }

        $content = (string) file_get_contents($file);

        foreach ($keys as $key => $value) {
            $line = "{$key}={$value}";
            $pattern = '/^' . preg_quote($key, '/') . '=.*$/m';
            $exists = preg_match($pattern, $content) === 1;

            if (!$exists) {
                $content = rtrim($content, "\n") . "\n" . $line . "\n";
            } elseif ($key === 'PHP_VERSION') {
                $content = (string) preg_replace($pattern, $line, $content);
            }
        }

        file_put_contents($file, $content);
    }
}
