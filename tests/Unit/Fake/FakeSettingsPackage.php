<?php

declare(strict_types=1);

namespace Bone\Tests\Fake;

use Bone\Contracts\Container\DefaultSettingsProviderInterface;

class FakeSettingsPackage implements DefaultSettingsProviderInterface
{
    public function getSettingsFileName(): string
    {
        return __DIR__ . '/fake-settings.php';
    }
}
