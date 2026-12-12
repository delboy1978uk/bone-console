<?php

declare(strict_types=1);

namespace Bone\Tests\Command;

use Bone\Console\Command\PostInstallCommand;
use Bone\Tests\Fake\FakeDependentPackage;
use Bone\Tests\Fake\FakeFullPackage;
use Bone\Tests\Fake\FakePackage;
use Bone\Tests\Fake\RecordsProcesses;
use Codeception\Test\Unit;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class PostInstallCommandTest extends Unit
{
    use RecordsProcesses;

    private string $cwd;
    private string $tempDir;
    private object $commandInstance;
    protected function _before()
    {
        $this->cwd = getcwd();
        $this->tempDir = sys_get_temp_dir() . '/bone-console-test-' . uniqid();
        mkdir($this->tempDir, 0777, true);
        mkdir($this->tempDir . '/config', 0777, true);
        file_put_contents(
            $this->tempDir . '/config/packages.php',
            "<?php\n\nreturn [\n    'packages' => ['App\\AppPackage']\n];"
        );
        chdir($this->tempDir);
    }

    protected function _after()
    {
        chdir($this->cwd);
        array_map('unlink', glob($this->tempDir . '/config/*'));
        rmdir($this->tempDir . '/config');
        rmdir($this->tempDir);
    }

    public function testEnablePackage()
    {
        $command = new class extends PostInstallCommand
        {
            use RecordsProcesses;

            protected function hasDoctrine(): bool
            {
                return false;
            }

            public function __construct()
            {
                parent::__construct('packages:post-install');
            }
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => FakePackage::class]);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('Post package setup', $tester->getDisplay());

        $packages = include 'config/packages.php';
        $this->assertContains(FakePackage::class, $packages['packages']);
        $this->assertContains('App\\AppPackage', $packages['packages']);
    }

    public function testDependentPackage()
    {
        $command = new class extends PostInstallCommand
        {
            use RecordsProcesses;

            protected function hasDoctrine(): bool
            {
                return false;
            }

            public function __construct()
            {
                parent::__construct('packages:post-install');
            }
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => FakeDependentPackage::class]);

        $this->assertEquals(0, $tester->getStatusCode());

        $packages = include 'config/packages.php';
        $this->assertContains(FakePackage::class, $packages['packages']);
        $this->assertContains(FakeDependentPackage::class, $packages['packages']);
        $this->assertContains('App\\AppPackage', $packages['packages']);
    }
    public function testSettingsCopy()
    {
        $command = new class extends PostInstallCommand
        {
            use RecordsProcesses;

            protected function hasDoctrine(): bool
            {
                return false;
            }

            public function __construct()
            {
                parent::__construct('packages:post-install');
            }
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => FakeFullPackage::class]);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('Settings saved to config/fake-settings.php', $tester->getDisplay());
        $this->assertFileExists($this->tempDir . '/config/fake-settings.php');
    }

    public function testSettingsCopyWarning()
    {
        file_put_contents($this->tempDir . '/config/fake-settings.php', "<?php return ['fake' => true];");

        $command = new class extends PostInstallCommand
        {
            use RecordsProcesses;

            protected function hasDoctrine(): bool
            {
                return false;
            }

            public function __construct()
            {
                parent::__construct('packages:post-install');
            }
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => FakeFullPackage::class]);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('Settings already exist in config/fake-settings.php', $tester->getDisplay());
    }

    public function testPostInstallAndPostFixtures()
    {
        $command = new class extends PostInstallCommand
        {
            use RecordsProcesses;

            protected function hasDoctrine(): bool
            {
                return false;
            }

            public function __construct()
            {
                parent::__construct('packages:post-install');
            }
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        FakeFullPackage::reset();
        $tester = new CommandTester($command);
        $tester->execute(['package' => FakeFullPackage::class]);

        $this->assertEquals(0, $tester->getStatusCode());

        $this->assertNotEmpty(FakeFullPackage::$postInstallCalls);
        $this->assertNotEmpty(FakeFullPackage::$postFixturesCalls);
    }

    public function testDoctrineMigrations()
    {
        $command = new class extends PostInstallCommand
        {
            use RecordsProcesses;

            protected function hasDoctrine(): bool
            {
                return true;
            }

            public function __construct()
            {
                parent::__construct('packages:post-install');
            }
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => FakePackage::class]);

        $this->assertEquals(0, $tester->getStatusCode());

        $this->assertContains(['vendor/bin/bone', 'm:diff'], $this->commandInstance->processes);
        $this->assertContains(['vendor/bin/bone', 'm:migrate'], $this->commandInstance->processes);
        $this->assertContains(['vendor/bin/bone', 'm:generate-proxies'], $this->commandInstance->processes);
    }

    public function testNoDoctrineMigrations()
    {
        $command = new class extends PostInstallCommand
        {
            use RecordsProcesses;

            protected function hasDoctrine(): bool
            {
                return false;
            }

            public function __construct()
            {
                parent::__construct('packages:post-install');
            }
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => FakePackage::class]);

        $this->assertEquals(0, $tester->getStatusCode());

        $this->assertNotContains(['vendor/bin/bone', 'm:diff'], $this->commandInstance->processes);
        $this->assertNotContains(['vendor/bin/bone', 'm:migrate'], $this->commandInstance->processes);
        $this->assertNotContains(['vendor/bin/bone', 'm:generate-proxies'], $this->commandInstance->processes);
    }

    public function testEnableOnly()
    {
        $command = new class extends PostInstallCommand
        {
            use RecordsProcesses;

            protected function hasDoctrine(): bool
            {
                return false;
            }

            public function __construct()
            {
                parent::__construct('packages:post-install');
            }
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => FakePackage::class, '--enable-only' => true]);

        $this->assertEquals(0, $tester->getStatusCode());

        $this->assertEmpty($this->commandInstance->processes);

        $packages = include 'config/packages.php';
        $this->assertContains(FakePackage::class, $packages['packages']);
    }

    public function testNonExistentPackage()
    {
        $command = new class extends PostInstallCommand
        {
            use RecordsProcesses;

            protected function hasDoctrine(): bool
            {
                return false;
            }

            public function __construct()
            {
                parent::__construct('packages:post-install');
            }
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => 'NonExistent\\Package']);

        $this->assertEquals(1, $tester->getStatusCode());
    }

    public function testDoctrineIsDetectedFromItsPackageClass()
    {
        // hasDoctrine() not overridden: bone-doctrine isn't installed in bone-console itself
        $command = new class extends PostInstallCommand
        {
            use RecordsProcesses;

            public function __construct()
            {
                parent::__construct('packages:post-install');
            }
        };

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => FakePackage::class]);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertNotContains(['vendor/bin/bone', 'm:diff'], $command->processes);
        $this->assertContains(['vendor/bin/bone', 'assets:deploy'], $command->processes);
    }
}
