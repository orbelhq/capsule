<?php

declare(strict_types=1);

namespace Orbel\Capsule;

/**
 * Builds compose.yaml from the stubs: the API, then each chosen service and its volume.
 */
final class Compose
{
    /**
     * @param list<string> $services
     */
    public static function render(array $services): string
    {
        $yaml = "services:\n" . self::stub('api');

        foreach ($services as $service) {
            $yaml .= "\n" . self::stub($service);
        }

        if ($services === []) {
            return $yaml;
        }

        $volumes = array_map(static fn(string $service): string => "  {$service}:\n", $services);

        return $yaml . "\nvolumes:\n" . implode('', $volumes);
    }

    private static function stub(string $name): string
    {
        return (string) file_get_contents(dirname(__DIR__) . "/stubs/{$name}.yaml");
    }
}
