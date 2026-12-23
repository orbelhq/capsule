<?php

declare(strict_types=1);

namespace Orbel\Capsule;

use InvalidArgumentException;
use Orbel\Console\Arguments;
use Orbel\Console\Command;
use Orbel\Console\Output;
use Override;

/**
 * `orbel capsule install --php=8.4 --with=postgres` writes compose.yaml and the matching .env keys.
 */
final readonly class InstallCommand implements Command
{
    private const array PHP_VERSIONS = ['8.4', '8.5'];

    /** The database servers. A project has one: `DATABASE_URL` names a single server. */
    private const array DATABASES = ['postgres', 'mysql'];

    public function __construct(private string $basePath) {}

    #[Override]
    public function name(): string
    {
        return 'capsule install';
    }

    #[Override]
    public function description(): string
    {
        return 'Write compose.yaml: --php=8.4|8.5, --with=postgres|mysql';
    }

    #[Override]
    public function run(Arguments $arguments, Output $output): int
    {
        $php = $this->option($arguments, 'php', '8.4');
        $database = $this->option($arguments, 'with', '');
        $this->validate($php, $database);

        file_put_contents($this->basePath . '/compose.yaml', Compose::render($database));

        $file = $this->basePath . '/.env';
        Environment::merge($file, Environment::keys($php, $database, Environment::password($file)));
        // .env.example is committed: it names the password without giving it.
        Environment::merge($file . '.example', Environment::keys($php, $database, ''));

        $with = $database === '' ? '' : ' with ' . $database;
        $text = sprintf('compose.yaml written for PHP %s%s. Start it with: orbel up', $php, $with);
        $answer = ['php' => $php, 'database' => $database === '' ? null : $database, 'file' => 'compose.yaml'];
        $output->result($arguments, $answer, $text);

        return 0;
    }

    private function option(Arguments $arguments, string $name, string $default): string
    {
        $value = $arguments->options[$name] ?? $default;

        return is_string($value) ? $value : $default;
    }

    private function validate(string $php, string $database): void
    {
        if (!in_array($php, self::PHP_VERSIONS, true)) {
            $supported = implode(', ', self::PHP_VERSIONS);

            throw new InvalidArgumentException(sprintf('PHP %s is not supported; use %s.', $php, $supported));
        }

        if ($database !== '' && !in_array($database, self::DATABASES, true)) {
            $known = implode(' or ', self::DATABASES);

            throw new InvalidArgumentException(sprintf('Unknown database "%s"; use one, %s.', $database, $known));
        }
    }
}
