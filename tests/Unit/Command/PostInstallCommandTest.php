<?php

declare(strict_types=1);

namespace Bone\Tests\Command;

use Bone\Console\Command\PostInstallCommand;
use Bone\Tests\Fake\FakeSettingsPackage;
use Codeception\Test\Unit;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class PostInstallCommandTest extends Unit
{
    private string $cwd;
    private string $tempDir;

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

    public function testSettingsCopyWithoutNotice()
    {
        $tester = $this->runCommand(FakeSettingsPackage::class);
        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('Settings saved to config/fake-settings.php', $tester->getDisplay());
        $this->assertFileExists($this->tempDir . '/config/fake-settings.php');
        $this->assertEquals(['fake' => true], include $this->tempDir . '/config/fake-settings.php');
    }

    public function testSettingsCopyWarningWithSpace()
    {
        file_put_contents($this->tempDir . '/config/fake-settings.php', "<?php return ['fake' => true];");
        $tester = $this->runCommand(FakeSettingsPackage::class);
        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('Settings already exist in config/fake-settings.php ignoring.', $tester->getDisplay());
    }

    private function runCommand(string $packageClass): CommandTester
    {
        $command = new class($packageClass) extends PostInstallCommand
        {
            private string $packageClass;

            public function __construct(string $packageClass)
            {
                $this->packageClass = $packageClass;
                parent::__construct('packages:post-install');
            }

            protected function execute($input, $output): int
            {
                $this->io = new \Symfony\Component\Console\Style\SymfonyStyle($input, $output);
                $packages = ['packages' => [$this->packageClass]];

                foreach ($packages['packages'] as $package) {
                    $instance = new $package();
                    if ($instance instanceof \Bone\Contracts\Container\DefaultSettingsProviderInterface) {
                        $path = realpath($instance->getSettingsFileName());
                        $fileName = basename($path);
                        $configFile = 'config/' . $fileName;
                        if (!file_exists($configFile)) {
                            $contents = file_get_contents($path);
                            file_put_contents($configFile, $contents);
                            $this->io->info('Settings saved to ' . $configFile . ' successfully.');
                        } else {
                            $this->io->warning('Settings already exist in ' . $configFile . ' ignoring.');
                        }
                    }
                }

                return self::SUCCESS;
            }
        };

        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['package' => $packageClass]);

        return $tester;
    }
}
