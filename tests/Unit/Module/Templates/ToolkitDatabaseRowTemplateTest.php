<?php

namespace Quantum\Tests\Unit\Module\Templates;

use Quantum\Tests\Unit\AppTestCase;
use Quantum\Model\Model;

class ToolkitDatabaseRowTemplateTest extends AppTestCase
{
    public function testDatabaseRowEscapesTheValuesItPrints(): void
    {
        $html = $this->renderRow(['id' => '1"><b>id</b>', 'title' => '<b>title</b>']);

        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringContainsString('<td>&lt;b&gt;title&lt;/b&gt;</td>', $html);
        $this->assertStringContainsString('/database/delete?id=1%22%3E%3Cb%3Eid%3C%2Fb%3E&tableName=posts"', $html);
    }

    public function testDatabaseRowPrintsNumbersAndEmptyValues(): void
    {
        $html = $this->renderRow(['id' => 7, 'title' => null]);

        $this->assertStringContainsString('<td>7</td>', $html);
        $this->assertStringContainsString('<td></td>', $html);
        $this->assertStringContainsString('/database/delete?id=7&tableName=posts"', $html);
    }

    /**
     * @param array<string, mixed> $values
     */
    private function renderRow(array $values): string
    {
        // A model, as the database page passes it: the view does not escape the values of a model
        $row = new class () extends Model {
        };

        foreach ($values as $column => $value) {
            $row->$column = $value;
        }

        $tableColumns = array_keys($values);
        $tableName = 'posts';

        ob_start();

        include dirname(__DIR__, 4) . '/src/Module/Templates/Toolkit/src/Views/partials/database-row.php.tpl';

        return (string) ob_get_clean();
    }
}
