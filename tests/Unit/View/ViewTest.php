<?php

namespace Quantum\Tests\Unit\View;

use Quantum\View\Exceptions\ViewException;
use Quantum\View\Factories\ViewFactory;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Router\MatchedRoute;
use Quantum\View\RawParam;
use Quantum\Router\Route;
use Quantum\View\View;
use Quantum\Di\Di;

enum ViewTestStatus: string
{
    case Draft = 'draft';
}

class ViewTest extends AppTestCase
{
    private View $view;

    public function setUp(): void
    {
        parent::setUp();

        $route = new Route(
            ['GET'],
            '/test',
            'SomeController',
            'test'
        );
        $route->module('Test');

        $matchedRoute = new MatchedRoute($route, []);

        request()->create('GET', '/test');
        request()->setMatchedRoute($matchedRoute);

        $this->view = ViewFactory::get();
    }

    public function tearDown(): void
    {
        $this->view->setLayout(null);

        $this->view->flushParams();

        parent::tearDown();
    }

    public function testSetGetLayout(): void
    {
        $this->assertNull($this->view->getLayout());

        $this->view->setLayout('layout');

        $this->assertNotNull($this->view->getLayout());

        $this->assertIsString($this->view->getLayout());
    }

    public function testSetGetParams(): void
    {
        $this->assertEmpty($this->view->getParams());

        $this->assertNull($this->view->getParam('firstname'));

        $this->view->setParam('firstname', 'John');

        $this->assertEquals('John', $this->view->getParam('firstname'));

        $this->view->setParams(['lastname' => 'Doe', 'age' => 35]);

        $this->assertEquals('Doe', $this->view->getParam('lastname'));

        $this->assertEquals(35, $this->view->getParam('age'));

        $this->assertNotEmpty($this->view->getParams());
    }

    public function testSetGetRawParams(): void
    {
        $this->assertEmpty($this->view->getParams());

        $this->view->setParam('title', 'Jungle book');

        $this->view->setParam('summery', new RawParam('<summery>do not judge a book by its cover<summery>'));

        $this->view->setRawParam('header', '<header>Mowgli in jungle</header>');

        $this->view->setParams([
            'chapter_one' => new RawParam('<p>Mowglis brothers</p>'),
            'chapter_two' => new RawParam('<p>Monkey people</p>'),
        ]);

        $this->assertIsArray($this->view->getParams());

        $this->assertEquals('Jungle book', $this->view->getParam('title'));

        $this->assertEquals('<summery>do not judge a book by its cover<summery>', $this->view->getParam('summery'));

        $this->assertEquals('<header>Mowgli in jungle</header>', $this->view->getParam('header'));

        $this->assertEquals('<p>Mowglis brothers</p>', $this->view->getParam('chapter_one'));

        $this->assertEquals('<p>Monkey people</p>', $this->view->getParam('chapter_two'));
    }

    public function testGetViewFileIsNullBeforeAViewIsRendered(): void
    {
        $this->assertNull($this->view->getViewFile());
    }

    public function testGetViewFileReturnsTheLastRenderedView(): void
    {
        $this->view->setLayout('layout');

        $this->view->render('index');

        $this->assertSame('index', $this->view->getViewFile());
    }

    public function testRenderWithoutLayout(): void
    {
        $this->expectException(ViewException::class);

        $this->expectExceptionMessage('Layout is not set');

        $this->view->render('index');
    }

    public function testRenderWithLayout(): void
    {
        $this->view->setLayout('layout');

        $renderedView = $this->view->render('index');

        $this->assertIsString($renderedView);

        $renderedView = str_replace("\n", PHP_EOL, $renderedView);

        $this->assertEquals('<html>' . PHP_EOL . '<head></head>' . PHP_EOL . '<body>' . PHP_EOL . '<p>Hello World, this is rendered html view</p></body>' . PHP_EOL . '</html>' . PHP_EOL, $renderedView);
    }

    public function testRenderWithData(): void
    {
        $this->view->setLayout('layout');

        $this->view->render('index', ['name' => 'Lorem Ipsum']);

        $this->assertEquals('<p>Hello Lorem Ipsum, this is rendered html view</p>', $this->view->getContent());

        $this->view->setParam('name', 'dolor sit amet');

        $this->view->render('index');

        $this->assertEquals('<p>Hello dolor sit amet, this is rendered html view</p>', $this->view->getContent());
    }

    public function testRenderWithEscapedHtmlData(): void
    {
        $this->view->setLayout('layout');

        $this->view->setParam('content', '<h1>Hello</h1>');

        $this->view->render('post');

        $this->assertEquals('&lt;h1&gt;Hello&lt;/h1&gt;', $this->view->getContent());
    }

    public function testRenderWithUnEscapedHtmlData(): void
    {
        $this->view->setLayout('layout');

        $this->view->setParam('content', new RawParam('<h1>Hello</h1>'));

        $this->view->render('post');

        $this->assertEquals('<h1>Hello</h1>', $this->view->getContent());
    }

    public function testRenderPartial(): void
    {
        $this->assertIsString($this->view->renderPartial('partial'));

        $this->assertEquals('<p>Hello World, this is rendered partial html view</p>', $this->view->renderPartial('partial'));

        $this->assertEquals('<p>Hello Tester, this is rendered partial html view</p>', $this->view->renderPartial('partial', ['name' => 'Tester']));
    }

    public function testRenderPartialDoesNotEscapeAgainAStringTheViewEscaped(): void
    {
        $this->view->setLayout('layout');

        $this->view->render('index', ['name' => "I'm"]);

        $this->assertEquals('<p>Hello I&#039;m, this is rendered html view</p>', $this->view->getContent());

        $this->assertEquals(
            '<p>Hello I&#039;m, this is rendered partial html view</p>',
            $this->view->renderPartial('partial', ['name' => 'I&#039;m'])
        );
    }

    public function testRenderEscapesAnObjectParamOnceInEveryRender(): void
    {
        $this->view->setLayout('layout');

        $this->view->render('index', ['name' => $this->stringable("I'm")]);

        $this->assertEquals('<p>Hello I&#039;m, this is rendered html view</p>', $this->view->getContent());

        $this->assertEquals('<p>Hello I&#039;m, this is rendered partial html view</p>', $this->view->renderPartial('partial'));
    }

    public function testRenderEscapesAPropertyHoldingAReferenceOnceInEveryRender(): void
    {
        $text = "I'm";

        $param = $this->stringable('');
        $param->name = &$text;

        $this->view->setParam('name', $param);

        $this->view->renderPartial('partial');

        $this->assertEquals('<p>Hello I&#039;m, this is rendered partial html view</p>', $this->view->renderPartial('partial'));
    }

    public function testRenderPartialEscapesRawTextPutIntoAnObjectAfterARender(): void
    {
        $param = $this->stringable("I'm");

        $this->view->setParam('name', $param);

        $this->view->renderPartial('partial');

        $param->name = '<b>';

        $this->assertEquals('<p>Hello &lt;b&gt;, this is rendered partial html view</p>', $this->view->renderPartial('partial'));
    }

    public function testRenderPartialAcceptsAnObjectWithAReadonlyPropertyThatNeedsNoEscaping(): void
    {
        $param = new class ("I'm", 7) {
            public string $name;

            public readonly int $id;

            public function __construct(string $name, int $id)
            {
                $this->name = $name;
                $this->id = $id;
            }

            public function __toString(): string
            {
                return $this->name . ' #' . $this->id;
            }
        };

        $this->assertEquals(
            '<p>Hello I&#039;m #7, this is rendered partial html view</p>',
            $this->view->renderPartial('partial', ['name' => $param])
        );
    }

    public function testRenderPartialAcceptsAnEnumCaseThatNeedsNoEscaping(): void
    {
        $this->assertEquals(
            '<p>Hello World, this is rendered partial html view</p>',
            $this->view->renderPartial('partial', ['status' => ViewTestStatus::Draft])
        );
    }

    public function testRenderPartialEscapesAnObjectThatRefersToItself(): void
    {
        $param = $this->stringable("I'm");
        $param->self = $param;

        $this->assertEquals(
            '<p>Hello I&#039;m, this is rendered partial html view</p>',
            $this->view->renderPartial('partial', ['name' => $param])
        );
    }

    public function testRenderPartialEscapesTextReachedThroughAMethodOfAnObjectParam(): void
    {
        $author = $this->stringable('<b>');

        $post = new class ($author) {
            private object $author;

            public function __construct(object $author)
            {
                $this->author = $author;
            }

            public function __toString(): string
            {
                return $this->author->name;
            }
        };

        $this->assertEquals(
            '<p>Hello &lt;b&gt;, this is rendered partial html view</p>',
            $this->view->renderPartial('partial', ['author' => $author, 'name' => $post])
        );
    }

    public function testRenderPartialEscapesAnObjectParamOnceAfterFlushParams(): void
    {
        $param = $this->stringable("I'm");

        $this->view->renderPartial('partial', ['name' => $param]);

        $this->view->flushParams();

        $this->assertEquals(
            '<p>Hello I&#039;m, this is rendered partial html view</p>',
            $this->view->renderPartial('partial', ['name' => $param])
        );
    }

    public function testRenderViewWithTwig(): void
    {
        $factory = Di::get(ViewFactory::class);
        $this->setPrivateProperty($factory, 'instance', null);

        config()->set('view.default', 'twig');
        config()->set('view.twig', ['autoescape' => false]);

        $view = ViewFactory::get();

        $view->setLayout('layout.twig');

        $renderedView = $view->render('index.twig', ['name' => 'Tester']);

        $this->assertIsString($renderedView);

        $renderedView = str_replace("\n", PHP_EOL, $renderedView);

        $this->assertEquals('<html>' . PHP_EOL . '<head></head>' . PHP_EOL . '<body>' . PHP_EOL . '<p>Hello Tester, this is rendered twig view</p>' . PHP_EOL . '</body>' . PHP_EOL . '</html>' . PHP_EOL, $renderedView);
    }

    private function stringable(string $name): object
    {
        return new class ($name) {
            public string $name;

            public ?object $self = null;

            public function __construct(string $name)
            {
                $this->name = $name;
            }

            public function __toString(): string
            {
                return $this->name;
            }
        };
    }
}
