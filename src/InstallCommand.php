<?php

declare(strict_types=1);

namespace Orbel\Capsule;

use InvalidArgumentException;
use Orbel\Console\Arguments;
use Orbel\Console\Command;
use Orbel\Console\Output;
use Override;

/**
 * `orbel capsule:install --php=8.4 --with=postgres,redis` writes compose.yaml and the matching .env keys.
 */
final readonly class InstallCommand implements Command
{
    private const array PHP_VERSIONS = ['8.4', '8.5'];

    private const array SERVICES = ['postgres', 'mysql', 'redis'];

    /** A project has one database: `DB_CONNECTION` and `DB_HOST` name a single server. */
    private const array DATABASES = ['postgres', 'mysql'];

    public function __construct(private string $basePath) {}

    #[Override]
    public function name(): string
    {
        return 'capsule:install';
    }

    #[Override]
    public function description(): string
    {
        return 'Write compose.yaml: --php=8.4|8.5, --with=postgres|mysql,redis';
    }

    #[Override]
    public function run(Arguments $arguments, Output $output): int
    {
        $php = $this->option($arguments, 'php', '8.4');
        $with = explode(',', $this->option($arguments, 'with', ''));
        $services = array_values(array_unique(array_filter($with, static fn(string $name): bool => $name !== '')));
        $this->validate($php, $services);

        file_put_contents($this->basePath . '/compose.yaml', Compose::render($services));
        $env = Environment::keys($php, $services);

        Environment::merge($this->basePath . '/.env', $env);
        // .env.example is committed: it names the password without giving it.
        Environment::merge($this->basePath . '/.env.example', array_intersect_key(['DB_PASSWORD' => ''], $env) + $env);

        $text = sprintf(
            'compose.yaml written for PHP %s%s. Start it with: orbel up',
            $php,
            $services === [] ? '' : ' with ' . implode(', ', $services),
        );
        $output->result($arguments, ['php' => $php, 'services' => $services, 'file' => 'compose.yaml'], $text);

        return 0;
    }

    private function option(Arguments $arguments, string $name, string $default): string
    {
        $value = $arguments->options[$name] ?? $default;

        return is_string($value) ? $value : $default;
    }

    /**
     * @param list<string> $services
     */
    private function validate(string $php, array $services): void
    {
        if (!in_array($php, self::PHP_VERSIONS, true)) {
            $supported = implode(', ', self::PHP_VERSIONS);

            throw new InvalidArgumentException(sprintf('PHP %s is not supported; use %s.', $php, $supported));
        }

        $unknown = array_diff($services, self::SERVICES);

        if ($unknown !== []) {
            $names = implode('", "', $unknown);
            $known = implode(', ', self::SERVICES);

            throw new InvalidArgumentException(sprintf('Unknown service "%s"; use %s.', $names, $known));
        }

        if (count(array_intersect($services, self::DATABASES)) > 1) {
            throw new InvalidArgumentException('A project has one database: choose postgres or mysql.');
        }
    }
}
