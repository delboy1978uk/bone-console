<?php

declare(strict_types=1);

namespace Bone\Tests\Fake;

use Bone\Contracts\Container\DependentPackagesProviderInterface;

class FakeDependentPackage implements DependentPackagesProviderInterface
{
    public function getRequiredPackages(): array
    {
        return [FakePackage::class, FakeDependentPackage::class];
    }
}
