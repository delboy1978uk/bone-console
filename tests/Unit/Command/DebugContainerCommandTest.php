<?php

declare(strict_types=1);

namespace Bone\Tests\Command;

use Barnacle\Container;
use Bone\Console\Command\DebugContainerCommand;
use Codeception\Test\Unit;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

class DebugContainerCommandTest extends Unit
{
    public function testSingleKey()
    {
        $container = new Container();
        $container['test_key'] = 'test_value';

        $command = new DebugContainerCommand($container);
        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['key' => 'test_key']);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('test_key', $tester->getDisplay());
        $this->assertStringContainsString('test_value', $tester->getDisplay());
    }

    public function testMissingKey()
    {
        $container = new Container();

        $command = new DebugContainerCommand($container);
        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['key' => 'missing_key']);

        $this->assertEquals(1, $tester->getStatusCode());
        $this->assertStringContainsString('Key "missing_key" does not exist.', $tester->getDisplay());
    }

    public function testAllKeys()
    {
        $container = new Container();
        $container['zebra'] = 'z';
        $container['alpha'] = 'a';
        $container['middle'] = 'm';

        $command = new DebugContainerCommand($container);
        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute([]);

        $this->assertEquals(0, $tester->getStatusCode());
        $display = $tester->getDisplay();

        $this->assertStringContainsString('alpha', $display);
        $this->assertStringContainsString('middle', $display);
        $this->assertStringContainsString('zebra', $display);

        $alphaPos = strpos($display, 'alpha');
        $middlePos = strpos($display, 'middle');
        $zebraPos = strpos($display, 'zebra');

        $this->assertLessThan($middlePos, $alphaPos);
        $this->assertLessThan($zebraPos, $middlePos);
    }

    public function testFloatValue()
    {
        $container = new Container();
        $container['float_key'] = 3.14;

        $command = new DebugContainerCommand($container);
        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['key' => 'float_key']);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('float_key', $tester->getDisplay());
        $this->assertStringContainsString('3.14', $tester->getDisplay());
    }

    public function testNullValue()
    {
        $container = new Container();
        $container['null_key'] = null;

        $command = new DebugContainerCommand($container);
        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['key' => 'null_key']);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('null_key', $tester->getDisplay());
        $this->assertStringContainsString('null', $tester->getDisplay());
    }

    public function testBooleanValue()
    {
        $container = new Container();
        $container['bool_true'] = true;
        $container['bool_false'] = false;

        $command = new DebugContainerCommand($container);
        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['key' => 'bool_true']);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('bool_true', $tester->getDisplay());
        $this->assertStringContainsString('true', $tester->getDisplay());

        $command2 = new DebugContainerCommand($container);
        $application2 = new Application();
        $application2->addCommand($command2);

        $tester2 = new CommandTester($command2);
        $tester2->execute(['key' => 'bool_false']);

        $this->assertStringContainsString('false', $tester2->getDisplay());
    }

    public function testArrayValue()
    {
        $container = new Container();
        $container['array_key'] = ['key1' => 'value1', 'key2' => 'value2'];

        $command = new DebugContainerCommand($container);
        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['key' => 'array_key']);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('array_key', $tester->getDisplay());
        $this->assertStringContainsString('key1', $tester->getDisplay());
        $this->assertStringContainsString('value1', $tester->getDisplay());
    }

    public function testObjectValue()
    {
        $container = new Container();
        $container['object_key'] = new \stdClass();

        $command = new DebugContainerCommand($container);
        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['key' => 'object_key']);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('object_key', $tester->getDisplay());
        $this->assertStringContainsString('Object of class', $tester->getDisplay());
    }

    public function testOtherTypeShowsTheTypeName()
    {
        $container = new Container();
        $container['handle'] = fopen('php://memory', 'r');

        $command = new DebugContainerCommand($container);
        $application = new Application();
        $application->addCommand($command);

        $tester = new CommandTester($command);
        $tester->execute(['key' => 'handle']);

        $this->assertEquals(0, $tester->getStatusCode());
        $this->assertStringContainsString('resource', $tester->getDisplay());
    }
}
