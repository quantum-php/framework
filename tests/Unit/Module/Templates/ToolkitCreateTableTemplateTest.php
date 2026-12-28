<?php

namespace Quantum\Tests\Unit\Module\Templates;

use PHPUnit\Framework\Attributes\DataProvider;
use Modules\Toolkit\Middlewares\CreateTable;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Http\Response;
use Quantum\Http\Request;

class ToolkitCreateTableTemplateTest extends AppTestCase
{
    public function setUp(): void
    {
        parent::setUp();

        $middlewares = dirname(__DIR__, 4) . '/src/Module/Templates/Toolkit/src/Middlewares/';

        require_once dirname(__DIR__, 4) . '/src/Module/Templates/Toolkit/src/Services/DatabaseService.php.tpl';
        require_once $middlewares . 'BaseMiddleware.php.tpl';
        require_once $middlewares . 'CreateTable.php.tpl';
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

    public function testCreateTableAcceptsARowForATableWithAnyName(): void
    {
        $this->assertTrue($this->passes('user-logs', 'user-logs'));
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
}
