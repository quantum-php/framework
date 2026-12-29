<?php

namespace Quantum\Tests\Unit\Module\Templates;

use PHPUnit\Framework\Attributes\DataProvider;
use Modules\Toolkit\Middlewares\CreateTable;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Http\Response;
use Quantum\Http\Request;

class ToolkitCreateTableTemplateTest extends AppTestCase
{
    /**
     * A table already in the store, with a name a new table may not have
     */
    private string $existingTable = 'toolkit-template.test';

    public function setUp(): void
    {
        parent::setUp();

        $middlewares = dirname(__DIR__, 4) . '/src/Module/Templates/Toolkit/src/Middlewares/';

        require_once dirname(__DIR__, 4) . '/src/Module/Templates/Toolkit/src/Services/DatabaseService.php.tpl';
        require_once $middlewares . 'BaseMiddleware.php.tpl';
        require_once $middlewares . 'CreateTable.php.tpl';

        if (!is_dir($this->existingTablePath())) {
            mkdir($this->existingTablePath());
        }
    }

    public function tearDown(): void
    {
        rmdir($this->existingTablePath());

        parent::tearDown();
    }

    #[DataProvider('invalidTableNameProvider')]
    public function testCreateTableRefusesANameThatIsNotLettersDigitsAndUnderscores(string $tableName): void
    {
        $this->assertFalse($this->passes($tableName));
    }

    #[DataProvider('validTableNameProvider')]
    public function testCreateTableAcceptsANameOfLettersDigitsAndUnderscores(string $tableName): void
    {
        $this->assertTrue($this->passes($tableName));
    }

    public function testCreateTableAcceptsARowForATableInTheStoreWithAnyName(): void
    {
        $this->assertTrue($this->passes($this->existingTable, $this->existingTable));
    }

    public function testCreateTableRefusesARowForATableNamedLikeAStoreFolderWithoutItsDot(): void
    {
        $this->assertFalse($this->passes('toolkit-template', 'toolkit-template'));
    }

    #[DataProvider('handBuiltRowProvider')]
    public function testCreateTableRefusesARowForATableNotInTheStore(string $tableName): void
    {
        $this->assertFalse($this->passes($tableName, $tableName));
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function handBuiltRowProvider(): array
    {
        return [
            'new table' => ['a#b'],
            'parent of the store' => ['..'],
        ];
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function invalidTableNameProvider(): array
    {
        return [
            'hyphen' => ['user-logs'],
            'ampersand' => ['a&b'],
            'hash' => ['a#b'],
            'space' => ['a b'],
            'parent folder' => ['../x'],
            'newline at the end' => ["posts\n"],
        ];
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function validTableNameProvider(): array
    {
        return [
            'letters' => ['posts'],
            'underscore and digit' => ['user_logs2'],
        ];
    }

    private function passes(string $tableName, ?string $originalName = null): bool
    {
        $params = [
            'table' => $tableName,
            'data' => '{"title":"Hello"}',
        ];

        // Add row sends the table it adds to as originalName, Create table does not
        if ($originalName !== null) {
            $params['originalName'] = $originalName;
        }

        request()->create('POST', '/toolkit/database/create', $params);

        $passed = false;

        (new CreateTable(request()))->apply(request(), function (Request $request) use (&$passed): Response {
            $passed = true;

            return response();
        });

        return $passed;
    }

    private function existingTablePath(): string
    {
        return base_dir() . DS . 'shared' . DS . 'store' . DS . $this->existingTable;
    }
}
