<?php

declare(strict_types=1);

namespace Orbel\Capsule\Tests;

use InvalidArgumentException;
use Orbel\Capsule\InstallCommand;
use Orbel\Console\Arguments;
use Orbel\Console\Output;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class InstallCommandTest extends TestCase
{
    private string $project;

    #[Override]
    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir() . '/orbel-capsule-' . bin2hex(random_bytes(4));
        mkdir($this->project);
        file_put_contents($this->project . '/.env', "APP_ENV=local\nPHP_VERSION=8.4\nDB_PASSWORD=mine\n");
    }

    #[Override]
    protected function tearDown(): void
    {
        foreach (['compose.yaml', '.env', '.env.example'] as $file) {
            if (is_file($this->project . '/' . $file)) {
                unlink($this->project . '/' . $file);
            }
        }

        rmdir($this->project);
    }

    public function testItWritesTheApiAndTheChosenServices(): void
    {
        $exitCode = $this->install('--php=8.5', '--with=postgres,redis');

        $compose = (string) file_get_contents($this->project . '/compose.yaml');
        self::assertSame(0, $exitCode);
        self::assertStringContainsString('PHP_VERSION: ${PHP_VERSION:-8.4}', $compose);
        self::assertStringContainsString('image: postgres:', $compose);
        self::assertStringContainsString('image: redis:', $compose);
        self::assertStringNotContainsString('mysql', $compose);
        self::assertStringEndsWith("volumes:\n  postgres:\n  redis:\n", $compose);
        self::assertStringContainsString('"127.0.0.1:${DB_PORT:-5432}:5432"', $compose);
        self::assertStringNotContainsString('- "${', $compose);
    }

    #[TestWith(['postgres'])]
    #[TestWith(['mysql'])]
    public function testADatabaseServerCreatesTheDatabaseOfTheTests(string $service): void
    {
        $this->install('--with=' . $service);

        $script = sprintf('runtime/%s.sql', $service);
        self::assertFileExists(dirname(__DIR__) . '/' . $script);
        self::assertStringContainsString(
            sprintf("- ./vendor/orbel/capsule/%s:/docker-entrypoint-initdb.d/tests.sql:ro\n", $script),
            (string) file_get_contents($this->project . '/compose.yaml'),
        );
    }

    public function testItSetsThePhpVersionAndKeepsTheProjectValues(): void
    {
        $this->install('--php=8.5', '--with=postgres');

        $env = (string) file_get_contents($this->project . '/.env');
        self::assertStringContainsString("PHP_VERSION=8.5\n", $env);
        self::assertStringContainsString("DB_PASSWORD=mine\n", $env);
        self::assertStringContainsString("DATABASE_URL=postgres://orbel:mine@postgres/orbel\n", $env);
        self::assertStringNotContainsString('PHP_VERSION=8.4', $env);
    }

    public function testAnotherDatabaseReplacesTheConnectionAndKeepsTheProjectValues(): void
    {
        file_put_contents($this->project . '/.env.example', "APP_ENV=local\n");
        $this->install('--with=postgres');
        $this->install('--with=mysql');

        $env = (string) file_get_contents($this->project . '/.env');
        $example = (string) file_get_contents($this->project . '/.env.example');
        self::assertStringContainsString("DATABASE_URL=mysql://orbel:mine@mysql/orbel\n", $env);
        self::assertStringContainsString("DB_PASSWORD=mine\n", $env);
        self::assertStringNotContainsString('postgres', $env . $example);
        self::assertStringContainsString("DATABASE_URL=mysql://orbel:@mysql/orbel\n", $example);
        self::assertMatchesRegularExpression('/^DB_PASSWORD=$/m', $example);
    }

    public function testTheHostOfRedisFollowsTheRun(): void
    {
        file_put_contents($this->project . '/.env', "REDIS_HOST=10.0.0.5\n");
        $this->install('--with=redis');

        self::assertStringStartsWith("REDIS_HOST=redis\n", (string) file_get_contents($this->project . '/.env'));
    }

    public function testADatabaseServerTakesThePlaceOfTheSqliteFile(): void
    {
        file_put_contents($this->project . '/.env', "DATABASE_URL=sqlite:storage/app.sqlite\nDB_PASSWORD=a@b/c\n");
        $this->install('--with=postgres');

        self::assertStringStartsWith(
            "DATABASE_URL=postgres://orbel:a%40b%2Fc@postgres/orbel\nDB_PASSWORD=a@b/c\n",
            (string) file_get_contents($this->project . '/.env'),
        );
    }

    public function testAnEmptyPasswordIsReplaced(): void
    {
        file_put_contents($this->project . '/.env', "DB_PASSWORD=\n");
        $this->install('--with=postgres');

        $env = (string) file_get_contents($this->project . '/.env');
        self::assertMatchesRegularExpression('/^DB_PASSWORD=[0-9a-f]{32}$/m', $env);
    }

    public function testANewDatabaseGetsARandomPassword(): void
    {
        file_put_contents($this->project . '/.env', "APP_ENV=local\n");
        $this->install('--with=mysql');

        $env = (string) file_get_contents($this->project . '/.env');
        self::assertMatchesRegularExpression(
            '~^DB_PASSWORD=([0-9a-f]{32})\nDATABASE_URL=mysql://orbel:\1@mysql/orbel$~m',
            $env,
        );
    }

    public function testTheExampleFileNamesThePasswordWithoutGivingIt(): void
    {
        file_put_contents($this->project . '/.env.example', "APP_ENV=local\n");
        $this->install('--with=postgres');

        $example = (string) file_get_contents($this->project . '/.env.example');
        self::assertStringContainsString("DATABASE_URL=postgres://orbel:@postgres/orbel\n", $example);
        self::assertMatchesRegularExpression('/^DB_PASSWORD=$/m', $example);
    }

    public function testWithoutServicesOnlyTheApiIsWritten(): void
    {
        $this->install();

        $compose = (string) file_get_contents($this->project . '/compose.yaml');

        self::assertStringNotContainsString("\nvolumes:\n", $compose);
    }

    public function testAnUnsupportedPhpVersionIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->install('--php=7.4');
    }

    public function testAServiceGivenTwiceIsWrittenOnce(): void
    {
        $this->install('--with=redis,redis');

        $compose = (string) file_get_contents($this->project . '/compose.yaml');
        self::assertSame(1, substr_count($compose, 'image: redis:'));
        self::assertStringEndsWith("volumes:\n  redis:\n", $compose);
    }

    public function testTwoDatabasesAreRejectedBeforeAnyFileIsWritten(): void
    {
        try {
            $this->install('--with=mysql,postgres');
            self::fail('Two databases were accepted.');
        } catch (InvalidArgumentException $error) {
            self::assertSame('A project has one database: choose postgres or mysql.', $error->getMessage());
        }

        self::assertFileDoesNotExist($this->project . '/compose.yaml');
    }

    public function testAnUnknownServiceIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown service "mongo"');

        $this->install('--with=mongo');
    }

    private function install(string ...$argv): int
    {
        $stream = fopen('php://memory', 'w+');
        self::assertNotFalse($stream);

        return new InstallCommand($this->project)->run(Arguments::parse(array_values($argv)), new Output($stream));
    }
}
