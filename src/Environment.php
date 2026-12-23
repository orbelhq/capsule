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
    private const array FOLLOWED = ['PHP_VERSION', 'DATABASE_URL', 'REDIS_HOST'];

    /**
     * @param list<string> $services
     * @param string $password the one of the database, which its container reads in DB_PASSWORD
     *
     * @return array<string, string>
     */
    public static function keys(string $php, array $services, string $password): array
    {
        $keys = ['PHP_VERSION' => $php];
        $database = array_values(array_intersect($services, InstallCommand::DATABASES))[0] ?? null;

        if ($database !== null) {
            // The service, its host and the scheme of its address have one name.
            $url = sprintf('%1$s://orbel:%2$s@%1$s/orbel', $database, rawurlencode($password));
            $keys += ['DB_PASSWORD' => $password, 'DATABASE_URL' => $url];
        }

        return in_array('redis', $services, true) ? $keys + ['REDIS_HOST' => 'redis'] : $keys;
    }

    /**
     * The password that the file already gives to the database, or a new random one.
     */
    public static function password(string $file): string
    {
        $given = is_file($file) ? Env::parse((string) file_get_contents($file))['DB_PASSWORD'] ?? '' : '';

        return $given === '' ? bin2hex(random_bytes(16)) : $given;
    }

    /**
     * Appends the missing keys to the file. Existing keys keep the project's value, except an empty one and those that
     * name what the containers run (FOLLOWED). A missing file is left alone.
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
            $content = self::withKey($content, $key, $value);
        }

        file_put_contents($file, $content);
    }

    /**
     * The content with the key: appended when it is missing; its value replaced when it is empty or follows the run.
     */
    private static function withKey(string $content, string $key, string $value): string
    {
        $line = "{$key}={$value}";
        $any = in_array($key, self::FOLLOWED, true) ? '.*' : '';
        $content = (string) preg_replace('/^' . $key . '=' . $any . '$/m', $line, $content);

        return preg_match('/^' . $key . '=/m', $content) === 1 ? $content : rtrim($content, "\n") . "\n" . $line . "\n";
    }
}
