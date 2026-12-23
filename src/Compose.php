<?php

declare(strict_types=1);

namespace Orbel\Capsule;

/**
 * Builds compose.yaml from the stubs: the API, then the chosen database and its volume.
 */
final class Compose
{
    /**
     * @param string $database the name of a stub, or nothing for the API alone
     */
    public static function render(string $database): string
    {
        $api = "services:\n" . self::stub('api');

        return $database === ''
            ? $api
            : $api . "\n" . self::stub($database) . "\nvolumes:\n  {$database}:\n";
    }

    private static function stub(string $name): string
    {
        return (string) file_get_contents(dirname(__DIR__) . "/stubs/{$name}.yaml");
    }
}
