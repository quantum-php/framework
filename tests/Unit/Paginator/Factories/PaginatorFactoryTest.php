<?php

namespace Quantum\Tests\Unit\Paginator\Factories;

use Quantum\Tests\_root\shared\Models\TestPostModel;
use Quantum\Paginator\Contracts\PaginatorInterface;
use Quantum\Tests\Unit\Paginator\PaginatorTestCase;
use Quantum\Paginator\Factories\PaginatorFactory;
use Quantum\Paginator\Adapters\ModelPaginator;
use Quantum\Paginator\Adapters\ArrayPaginator;
use Quantum\Paginator\Enums\PaginatorType;
use Quantum\Model\Factories\ModelFactory;
use Quantum\Paginator\Paginator;
use Quantum\Model\DbModel;
use TypeError;

class PaginatorFactoryTest extends PaginatorTestCase
{
    private DbModel $postModel;

    public function setUp(): void
    {
        parent::setUp();

        $this->postModel = ModelFactory::createDynamicModel('posts', TestPostModel::class);
    }

    public function testPaginatorFactoryInstance(): void
    {
        $paginator = PaginatorFactory::create(PaginatorType::ARRAY, [
            'items' => [],
            'perPage' => 2,
            'page' => 2,
        ]);

        $this->assertInstanceOf(Paginator::class, $paginator);
    }

    public function testPaginatorFactoryArrayAdapter(): void
    {
        $paginator = PaginatorFactory::create(PaginatorType::ARRAY, [
            'items' => [],
            'perPage' => 2,
            'page' => 2,
        ]);

        $this->assertInstanceOf(ArrayPaginator::class, $paginator->getAdapter());

        $this->assertInstanceOf(PaginatorInterface::class, $paginator->getAdapter());
    }

    public function testPaginatorFactoryModelAdapter(): void
    {
        $paginator = PaginatorFactory::create(PaginatorType::MODEL, [
            'model' => $this->postModel,
            'perPage' => 2,
            'page' => 2,
        ]);

        $this->assertInstanceOf(ModelPaginator::class, $paginator->getAdapter());

        $this->assertInstanceOf(PaginatorInterface::class, $paginator->getAdapter());
    }

    public function testPaginatorFactoryRejectsTheTypeAsText(): void
    {
        $this->expectException(TypeError::class);

        PaginatorFactory::create('array', [
            'items' => [],
            'perPage' => 2,
            'page' => 2,
        ]);
    }
}
