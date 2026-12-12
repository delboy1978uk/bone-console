<?php

declare(strict_types=1);

namespace Bone\Console\Command;


use Barnacle\Container;
use Bone\Console\Command;
use Bone\Contracts\Container\DefaultSettingsProviderInterface;
use Bone\Contracts\Container\DependentPackagesProviderInterface;
use Bone\Contracts\Container\EntityRegistrationInterface;
use Bone\Contracts\Container\FixtureProviderInterface;
use Bone\Contracts\Container\PostFixturesProviderInterface;
use Bone\Contracts\Container\PostInstallProviderInterface;
use Composer\Autoload\ClassLoader;
use Psr\Container\ContainerInterface;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Process\Process;

class PostInstallCommand extends AbstractPackageCommand
{
    protected function configure(): void
    {
        $this->setDescription('Bone Framework package setup for post install.');
        $this->setHelp('Bone Framework package setup for post install.');
        $this->addArgument('package', InputArgument::REQUIRED, 'Package name.');
        $this->addOption('enable-only', 'e', InputOption::VALUE_NONE, 'Enable the package.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $io = $this->getIo($input, $output);
            $io->title('💀 Post package setup');
            $package = $input->getArgument('package');
            $enableOnly = $input->getOption('enable-only');

            if ($enableOnly) {
                $this->enablePackage($package);

                return self::SUCCESS;
            }

            $packages = $this->enablePackage($package);

            foreach ($packages as $package) {
                $io->info($package);
                $instance = new $package();

                if ($instance instanceof DefaultSettingsProviderInterface) {
                    $path = realpath($instance->getSettingsFileName());
                    $fileName = basename($path);
                    $configFile = 'config/' . $fileName;

                    if (!file_exists($configFile)) {
                        $contents = file_get_contents($path);
                        file_put_contents($configFile, $contents);

                        $io->info('Settings saved to ' . $configFile . ' successfully.');
                    } else {
                        $io->warning('Settings already exist in ' . $configFile . ' ignoring.');
                    }
                }

                if ($instance instanceof PostInstallProviderInterface) {
                    $instance->postInstall($this, $io);
                }
            }

            if ($this->hasDoctrine()) {
                $io->writeln('Generating database migrations.');
                $this->runProcess($io, ['vendor/bin/bone', 'm:diff']);

                $io->writeln('Running migrations...');
                $this->runProcess($io, ['vendor/bin/bone', 'm:migrate']);

                $io->writeln('Generating Proxies...');
                $this->runProcess($io, ['vendor/bin/bone', 'm:generate-proxies']);
            }

            foreach ($packages as $package) {
                $instance = new $package();

                if ($instance instanceof FixtureProviderInterface) {
                    $io->writeln('Loading fixtures...');
                    $this->runProcess($io, ['vendor/bin/bone', 'm:vendor-fixtures', '--package=' . $package]);
                }
            }

            foreach ($packages as $package) {
                $instance = new $package();

                if ($instance instanceof PostFixturesProviderInterface) {
                    $io->writeln('Performing post fixture tasks');
                    $instance->postFixtures($this, $io);
                }
            }

            $io->writeln('Deploying assets...');
            $this->runProcess($io, ['vendor/bin/bone', 'assets:deploy']);

            return self::SUCCESS;
        } catch (\Throwable $e) {
            $io->error([$e->getMessage(), $e->getFile() . ':' . $e->getLine()]);

            return self::FAILURE;
        }
    }


    protected function hasDoctrine(): bool
    {
        return class_exists('Bone\BoneDoctrine\BoneDoctrinePackage');
    }

    private function enablePackage(string $package): array
    {
        $packages = include 'config/packages.php';
        $appPackage = array_pop($packages['packages']);
        $instance = new $package();
        $added = [];

        if ($instance instanceof DependentPackagesProviderInterface) {
            $dependencies = $instance->getRequiredPackages();

            foreach ($dependencies as $dependency) {
                if (!in_array($dependency, $packages['packages'])) {
                    $packages['packages'][] = $dependency;
                    $added[] = $dependency;
                }
            }
        } else if (!in_array($package, $packages['packages'])) {
            $packages['packages'][] = $package;
            $added[] = $package;
        }

        $packages['packages'][] = $appPackage;
        $this->exportArray($packages);

        return $added;
    }
}
