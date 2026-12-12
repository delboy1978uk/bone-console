<?php

declare(strict_types=1);

namespace Bone\Tests\Fake;

use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Process\Process;

trait RecordsProcesses
{
    public array $processes = [];
    private bool $succeeds = true;

    public function runProcess(SymfonyStyle $io, array $args): Process
    {
        $this->processes[] = $args;
        $process = new Process($args);
        $process->enableOutput();
        $process->run(function ($type, $buffer) use ($io): void {
            $io->write($buffer);
        });

        // Override isSuccessful to use our flag
        $reflection = new \ReflectionClass($process);
        $property = $reflection->getProperty('status');
        $property->setAccessible(true);
        $property->setValue($process, $this->succeeds ? Process::STATUS_OK : Process::STATUS_ERROR);

        return $process;
    }

    public function setSucceeds(bool $succeeds): void
    {
        $this->succeeds = $succeeds;
    }
}
