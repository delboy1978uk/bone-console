<?php

declare(strict_types=1);

namespace Bone\Tests\Command;

use Bone\Console\Command\PackagesCommand;
use Bone\Tests\Fake\RecordsProcesses;
use Codeception\Test\Unit;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class PackagesCommandTest extends Unit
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

    public function testListPackages()
    {
        $command = new class(['Bone\\BoneDoctrine\\BoneDoctrinePackage']) extends PackagesCommand
        {
            use RecordsProcesses;
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute([]);
        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('Installed packages:', $tester->getDisplay());
        $this->assertStringContainsString('Available packages:', $tester->getDisplay());
        $this->assertStringContainsString('boneframework/debug-bar', $tester->getDisplay());
        $this->assertStringContainsString('delboy1978uk/bone-doctrine', $tester->getDisplay());
    public function testInstallAvailablePackage()
    {
        $command = new class(['Bone\\BoneDoctrine\\BoneDoctrinePackage']) extends PackagesCommand
        {
            use RecordsProcesses;
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => 'boneframework/debug-bar']);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('Installing package: boneframework/debug-bar', $tester->getDisplay());
        $this->assertStringContainsString('Successfully installed package: boneframework/debug-bar', $tester->getDisplay());
        $this->assertStringContainsString('Successfully installed and configured package: Bone\DebugBar\DebugBarPackage', $tester->getDisplay());

        $this->assertContains(['composer', 'require', 'boneframework/debug-bar'], $this->commandInstance->processes);
        $this->assertContains(['vendor/bin/bone', 'packages:post-install', 'Bone\\DebugBar\\DebugBarPackage'], $this->commandInstance->processes);
    }

    public function testInstallFailedPackage()
    {
        $command = new class(['Bone\\BoneDoctrine\\BoneDoctrinePackage']) extends PackagesCommand
        {
            use RecordsProcesses;
        };

        $this->commandInstance = $command;
        $this->commandInstance->setSucceeds(false);

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => 'boneframework/debug-bar']);

        $this->assertEquals(1, $tester->getStatusCode());
        $this->assertStringContainsString('Failed installing package: boneframework/debug-bar', $tester->getDisplay());

        $this->assertContains(['composer', 'require', 'boneframework/debug-bar'], $this->commandInstance->processes);
        $this->assertNotContains(['vendor/bin/bone', 'packages:post-install', 'Bone\\DebugBar\\DebugBarPackage'], $this->commandInstance->processes);
    }

    public function testAlreadyInstalledPackage()
    {
        $command = new class(['Bone\\BoneDoctrine\\BoneDoctrinePackage']) extends PackagesCommand
        {
            use RecordsProcesses;
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => 'delboy1978uk/bone-doctrine']);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('Package delboy1978uk/bone-doctrine is already in', $tester->getDisplay());
        $this->assertStringContainsString('config/packages.php', $tester->getDisplay());

        $this->assertEmpty($this->commandInstance->processes);
    }
        $this->assertStringContainsString('Failed installing package: boneframework/debug-bar', $tester->getDisplay());

        $this->assertContains(['composer', 'require', 'boneframework/debug-bar'], $this->commandInstance->processes);
        $this->assertNotContains(['vendor/bin/bone', 'packages:post-install', 'Bone\\DebugBar\\DebugBarPackage'], $this->commandInstance->processes);
    }

    public function testAlreadyInstalledPackage()
    {
        $command = new class(['Bone\\BoneDoctrine\\BoneDoctrinePackage']) extends PackagesCommand
        {
            use RecordsProcesses;
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => 'delboy1978uk/bone-doctrine']);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('Package delboy1978uk/bone-doctrine is already in `config/packages.php`', $tester->getDisplay());

        $this->assertEmpty($this->commandInstance->processes);
    }

    public function testRemovePackage()
    {
        $command = new class(['Bone\\BoneDoctrine\\BoneDoctrinePackage']) extends PackagesCommand
        {
            use RecordsProcesses;
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => 'delboy1978uk/bone-doctrine', '--remove' => true]);

        $this->assertEquals(0, $tester->getStatusCode());

        $this->assertContains(['composer', 'remove', 'delboy1978uk/bone-doctrine'], $this->commandInstance->processes);

        $packages = include 'config/packages.php';
        $this->assertNotContains('Bone\\BoneDoctrine\\BoneDoctrinePackage', $packages['packages']);
    }

    public function testDisablePackage()
    {
        $command = new class(['Bone\\BoneDoctrine\\BoneDoctrinePackage']) extends PackagesCommand
        {
            use RecordsProcesses;
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => 'delboy1978uk/bone-doctrine', '--disable' => true]);

        $this->assertEquals(0, $tester->getStatusCode());

        $this->assertEmpty($this->commandInstance->processes);

        $packages = include 'config/packages.php';
        $this->assertNotContains('Bone\\BoneDoctrine\\BoneDoctrinePackage', $packages['packages']);
    }

    public function testEnablePackage()
    {
        $command = new class(['Bone\\BoneDoctrine\\BoneDoctrinePackage']) extends PackagesCommand
        {
            use RecordsProcesses;
        };

        $this->commandInstance = $command;

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => 'boneframework/debug-bar', '--enable' => true]);

        $this->assertEquals(0, $tester->getStatusCode());

        $this->assertContains(['vendor/bin/bone', 'packages:post-install', 'Bone\\DebugBar\\DebugBarPackage', '--enable-only'], $this->commandInstance->processes);
    }
}
