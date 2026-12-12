<?php

declare(strict_types=1);

namespace Bone\Tests\Fake;

use Bone\Console\Command;
use Bone\Contracts\Container\DefaultSettingsProviderInterface;
use Bone\Contracts\Container\FixtureProviderInterface;
use Bone\Contracts\Container\PostFixturesProviderInterface;
use Bone\Contracts\Container\PostInstallProviderInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class FakeFullPackage implements
    DefaultSettingsProviderInterface,
    PostInstallProviderInterface,
    FixtureProviderInterface,
    PostFixturesProviderInterface
{
    public static array $postInstallCalls = [];
    public static array $postFixturesCalls = [];

    /** The command creates a new instance per step, so the records are cleared by the test, not here. */
    public static function reset(): void
    {
        self::$postInstallCalls = [];
        self::$postFixturesCalls = [];
    }

    public function getSettingsFileName(): string
    {
        return __DIR__ . '/fake-settings.php';
    }

    public function postInstall(Command $command, SymfonyStyle $io): void
    {
        self::$postInstallCalls[] = true;
    }

    public function getFixtures(): array
    {
        return ['test-fixture'];
    }

    public function postFixtures(Command $command, SymfonyStyle $io): void
    {
        self::$postFixturesCalls[] = true;
    }
}
