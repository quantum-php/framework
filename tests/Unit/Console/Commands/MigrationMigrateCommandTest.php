<?php

namespace Quantum\Tests\Unit\Console\Commands;

use Quantum\Console\Commands\MigrationMigrateCommand;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Console\Helper\HelperSet;
use Symfony\Component\Console\Command\Command;
use Quantum\Migration\Enums\ExceptionMessages;
use Quantum\Migration\MigrationTable;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Database\Database;
use Quantum\Config\Setup;
use Quantum\Di\Di;
use Mockery;

class MigrationMigrateCommandTest extends AppTestCase
{
    private MigrationMigrateCommand $command;

    private string $migrationDir;

    public function setUp(): void
    {
        parent::setUp();

        if (!config()->has('database')) {
            config()->import(new Setup('config', 'database'));
        }

        config()->set('database.default', 'sqlite');

        $this->migrationDir = base_dir() . DS . 'migrations';

        if (!is_dir($this->migrationDir)) {
            mkdir($this->migrationDir, 0777, true);
        }

        $this->command = new MigrationMigrateCommand();
        $this->command->setHelperSet(new HelperSet(['question' => new QuestionHelper()]));
    }

    public function tearDown(): void
    {
        @unlink($this->migrationDir . DS . 'create_table_gamma_table_1003.php');

        Database::execute('DROP TABLE IF EXISTS ' . MigrationTable::TABLE);

        parent::tearDown();
    }

    public function testCommandMetadata(): void
    {
        $this->assertSame('migration:migrate', $this->command->getName());
        $this->assertSame('Migrates the migrations', $this->command->getDescription());
    }

    public function testCommandArgumentsAndOptionsAreRegistered(): void
    {
        $definition = $this->command->getDefinition();

        $this->assertTrue($definition->hasArgument('direction'));
        $this->assertFalse($definition->getArgument('direction')->isRequired());

        $this->assertTrue($definition->hasOption('step'));
        $this->assertTrue($definition->hasOption('yes'));
        $this->assertSame('y', $definition->getOption('yes')->getShortcut());
    }

    public function testExecCancelsDownDirectionWhenNotConfirmed(): void
    {
        $tester = new CommandTester($this->command);

        $tester->setInputs(['n']);
        $tester->execute([
            'direction' => 'down',
        ]);

        $output = $tester->getDisplay();
        $this->assertStringContainsString('Operation was canceled!', $output);
        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
    }

    public function testExecSkipsTheDownConfirmationWithYes(): void
    {
        $tester = new CommandTester($this->command);
        $tester->execute([]);

        $tester->execute([
            'direction' => 'down',
            '--yes' => true,
        ]);

        $output = $tester->getDisplay();
        $this->assertStringNotContainsString('Operation was canceled!', $output);
        $this->assertStringContainsString(ExceptionMessages::NOTHING_TO_MIGRATE, $output);
        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
    }

    public function testExecWithInvalidDirectionShowsMigrationMessage(): void
    {
        $tester = new CommandTester($this->command);
        $tester->execute([
            'direction' => 'invalid',
        ]);

        $this->assertStringContainsString(
            ExceptionMessages::WRONG_MIGRATION_DIRECTION,
            $tester->getDisplay()
        );
        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
    }

    public function testExecSucceedsWhenThereIsNothingToMigrate(): void
    {
        $tester = new CommandTester($this->command);
        $tester->execute([]);

        $this->assertStringContainsString(ExceptionMessages::NOTHING_TO_MIGRATE, $tester->getDisplay());
        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
    }

    public function testExecFailsForAnInvalidMigrationClass(): void
    {
        file_put_contents($this->migrationDir . DS . 'create_table_gamma_table_1003.php', "<?php\nclass create_table_gamma_table_1003\n{\n}\n");

        $tester = new CommandTester($this->command);
        $tester->execute([]);

        $this->assertStringContainsString('must extend Migration', $tester->getDisplay());
        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
    }

    public function testExecFailsForAnUnsupportedDriver(): void
    {
        $ormClass = db()->getOrmClass();

        $this->createContext();

        $db = Mockery::mock(Database::class);
        $db->shouldReceive('getOrmClass')->andReturn($ormClass);
        $db->shouldReceive('getConfigs')->andReturn(['driver' => 'sqlserver']);
        Di::set(Database::class, $db);

        $tester = new CommandTester($this->command);
        $tester->execute([]);

        $this->assertStringContainsString('sqlserver', $tester->getDisplay());
        $this->assertSame(Command::FAILURE, $tester->getStatusCode());
    }
}
