<?php

namespace Quantum\Tests\Unit\Renderer\Adapters;

use Quantum\Session\Factories\SessionFactory;
use Quantum\Renderer\Adapters\TwigAdapter;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Config\ConfigSection;
use Quantum\Router\MatchedRoute;
use Twig\Error\RuntimeError;
use Quantum\Router\Route;

class TwigAdapterTestStringable
{
    public function __toString(): string
    {
        return '<script>alert(1)</script>';
    }
}

class TwigAdapterTest extends AppTestCase
{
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
    }

    public function testTwigAdapterRenderView(): void
    {
        $adapter = new TwigAdapter();

        $output = $adapter->render('index.twig', ['name' => 'Tester']);

        $this->assertIsString($output);

        $this->assertSame('<p>Hello Tester, this is rendered twig view</p>', $output);
    }

    public function testTwigAdapterPrintsPartialAsHtml(): void
    {
        $template = PROJECT_ROOT . DS . 'modules' . DS . 'Test' . DS . 'Views' . DS . 'partial_probe.twig.php';
        $this->assertFileDoesNotExist($template);

        try {
            $this->createFile($template, "{{ partial('partial') }}|{{ partial('partial')|raw }}");

            $html = '<p>Hello World, this is rendered partial html view</p>';

            $this->assertSame($html . '|' . $html, (new TwigAdapter())->render('partial_probe.twig'));
        } finally {
            $this->removeFile($template);
        }
    }

    public function testTwigAdapterPrintsOldInputEscapedOnce(): void
    {
        $template = PROJECT_ROOT . DS . 'modules' . DS . 'Test' . DS . 'Views' . DS . 'old_probe.twig.php';
        $this->assertFileDoesNotExist($template);

        try {
            $this->createFile($template, "{{ old('name') }}|{{ old('nickname')|raw }}|{{ old('object') }}");

            redirectWith('/signup', ['name' => 'Tom & Jerry', 'nickname' => 'Tom & Jerry', 'object' => new TwigAdapterTestStringable()]);

            $this->assertSame(
                'Tom &amp; Jerry|Tom &amp; Jerry|&lt;script&gt;alert(1)&lt;/script&gt;',
                (new TwigAdapter())->render('old_probe.twig')
            );
        } finally {
            $this->removeFile($template);

            SessionFactory::get()->flush();
        }
    }

    public function testTwigAdapterPassesItsConfigToTwig(): void
    {
        $template = PROJECT_ROOT . DS . 'modules' . DS . 'Test' . DS . 'Views' . DS . 'strict_probe.twig.php';
        $this->assertFileDoesNotExist($template);

        try {
            $this->createFile($template, '<p>{{ missing }}</p>');

            $this->assertSame('<p></p>', (new TwigAdapter())->render('strict_probe.twig'));

            $this->expectException(RuntimeError::class);

            (new TwigAdapter(new ConfigSection(['strict_variables' => true])))->render('strict_probe.twig');
        } finally {
            $this->removeFile($template);
        }
    }
}
