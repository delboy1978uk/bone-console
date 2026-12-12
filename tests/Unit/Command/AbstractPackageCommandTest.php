<?php

declare(strict_types=1);

namespace Bone\Tests\Command;

use Bone\Console\Command\AbstractPackageCommand;
use Codeception\Test\Unit;

class AbstractPackageCommandTest extends Unit
{
    private string $cwd;
    private string $tempDir;

    protected function _before()
    {
        $this->cwd = getcwd();
        $this->tempDir = sys_get_temp_dir() . '/bone-console-test-' . uniqid();
        mkdir($this->tempDir, 0777, true);
        mkdir($this->tempDir . '/config', 0777, true);
        chdir($this->tempDir);
    }

    protected function _after()
    {
        chdir($this->cwd);
        array_map('unlink', glob($this->tempDir . '/config/*'));
        rmdir($this->tempDir . '/config');
        rmdir($this->tempDir);
    }

    public function testExportArray()
    {
        $command = new class extends AbstractPackageCommand
        {
            public function testExportArray(array $packages): void
            {
                $this->exportArray($packages);
            }
        };

        $packages = [
            'packages' => [
                'App\\AppPackage',
                'Bone\\BoneDoctrine\\BoneDoctrinePackage',
            ],
        ];

        $command->testExportArray($packages);

        $contents = file_get_contents('config/packages.php');
        $this->assertStringContainsString('<?php', $contents);
        $this->assertStringContainsString("'packages' =>", $contents);
        $this->assertStringContainsString('App\\AppPackage::class', $contents);
        $this->assertStringContainsString('Bone\\BoneDoctrine\\BoneDoctrinePackage::class', $contents);

        $reloaded = include 'config/packages.php';
        $this->assertEquals($packages['packages'], $reloaded['packages']);
    }

    public function testExportArrayWithSinglePackage()
    {
        $command = new class extends AbstractPackageCommand
        {
            public function testExportArray(array $packages): void
            {
                $this->exportArray($packages);
            }
        };

        $packages = [
            'packages' => ['App\\AppPackage'],
        ];

        $command->testExportArray($packages);

        $contents = file_get_contents('config/packages.php');
        $this->assertStringContainsString('App\\AppPackage::class', $contents);

        $reloaded = include 'config/packages.php';
        $this->assertEquals($packages['packages'], $reloaded['packages']);
    }
}
