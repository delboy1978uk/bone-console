<?php

declare(strict_types=1);

namespace Bone\Tests;

use Bone\Console\Command;
use Codeception\Test\Unit;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class CommandTest extends Unit
{
    public function testRunProcessWritesTheOutput()
    {
        $command = new Command('test');
        $output = new BufferedOutput();
        $io = $command->getIo(new ArrayInput([]), $output);

        // a harmless real process: the package commands' tests record theirs instead
        $process = $command->runProcess($io, [PHP_BINARY, '-r', 'echo "hello from a process";']);

        $this->assertTrue($process->isSuccessful());
        $this->assertSame($io, $command->getIo(new ArrayInput([]), new BufferedOutput()));
        $this->assertStringContainsString('hello from a process', $output->fetch());
    }
}
