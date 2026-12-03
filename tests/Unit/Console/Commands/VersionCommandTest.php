<?php

namespace Quantum\Tests\Unit\Console\Commands;

use Symfony\Component\Console\Tester\CommandTester;
use Quantum\Console\Commands\VersionCommand;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Console\Figlet;

class VersionCommandTest extends AppTestCase
{
    private VersionCommand $command;

    public function setUp(): void
    {
        parent::setUp();

        $this->command = new VersionCommand();
    }

    public function testCommandMetadata(): void
    {
        $this->assertSame('core:version', $this->command->getName());
        $this->assertSame('Core version', $this->command->getDescription());
        $this->assertSame('Printing the current version of the framework into the terminal', $this->command->getHelp());
    }

    public function testExecPrintsFrameworkVersion(): void
    {
        config()->set('app', ['version' => '3.0.0']);

        $tester = new CommandTester($this->command);

        $banner = (new Figlet())
            ->setFontDir(assets_dir() . DS . 'shared' . DS . 'fonts' . DS . 'figlet' . DS)
            ->setFont('slant')
            ->render('QUANTUM PHP 3.0.0');

        $tester->execute([]);
        $output = $tester->getDisplay();

        $this->assertStringContainsString($banner, $output);
        $this->assertStringContainsString('F R A M E W O R K  3.0.0  I N S T A L L E D', $output);
    }
}
