<?php

namespace Quantum\Tests\Unit\Module\Templates;

use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use PHPUnit\Framework\TestCase;
use RecursiveIteratorIterator;

class PostRoutesTemplatesTest extends TestCase
{
    /**
     * @param array<int, string> $paths
     */
    #[DataProvider('postRoutesProvider')]
    public function testTemplatesRegisterDeletesAndSignOutAsPost(string $template, array $paths): void
    {
        $routes = (string) file_get_contents($this->templateDir($template) . '/src/routes/routes.php.tpl');

        foreach ($paths as $path) {
            $quoted = preg_quote($path, '/');

            $this->assertMatchesRegularExpression('/->post\(\'[^\']*' . $quoted . '/', $routes, $path);
            $this->assertDoesNotMatchRegularExpression('/->get\(\'[^\']*' . $quoted . '/', $routes, $path);
        }
    }

    /**
     * @param array<int, string> $paths
     */
    #[DataProvider('postRoutesProvider')]
    public function testTemplateViewsDoNotLinkToDeletesOrSignOut(string $template, array $paths): void
    {
        foreach ($this->templateFiles($template, '/src/Views') as $file) {
            $content = (string) file_get_contents($file);

            foreach ($paths as $path) {
                $this->assertDoesNotMatchRegularExpression(
                    '/href="[^"]*' . preg_quote($path, '/') . '/',
                    $content,
                    $file
                );
            }
        }
    }

    /**
     * @param array<int, string> $paths
     */
    #[DataProvider('postRoutesProvider')]
    public function testTemplatePostFormsCarryTheCsrfToken(string $template, array $paths): void
    {
        foreach ($this->templateFiles($template, '/src/Views') as $file) {
            $content = (string) file_get_contents($file);

            if (preg_match('/method="post"/i', $content)) {
                $this->assertStringContainsString('name="csrf-token"', $content, $file);
            }
        }
    }

    public function testDemoWebEditorValidatesOnlyThePostForm(): void
    {
        $editor = (string) file_get_contents($this->templateDir('DemoWebMulti') . '/src/Middlewares/Editor.php.tpl');

        // The delete routes are POST too, and send no post form to validate
        $this->assertStringContainsString("in_array(current_action(), ['create', 'amend'], true)", $editor);
        $this->assertStringNotContainsString("isMethod('post')", $editor);
    }

    /**
     * @return array<string, array{0: string, 1: array<int, string>}>
     */
    public static function postRoutesProvider(): array
    {
        return [
            'demo-web-single' => ['DemoWebSingle', ['my-posts/delete/', 'my-posts/delete-image/', 'comments/delete/', 'signout']],
            'demo-web' => ['DemoWebMulti', ['my-posts/delete/', 'my-posts/delete-image/', 'comments/delete/', 'signout']],
            'toolkit' => ['Toolkit', ['email/delete/', 'database/delete']],
        ];
    }

    private function templateDir(string $template): string
    {
        return dirname(__DIR__, 4) . '/src/Module/Templates/' . $template;
    }

    /**
     * @return array<int, string>
     */
    private function templateFiles(string $template, string $subDir): array
    {
        $files = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->templateDir($template) . $subDir)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.php.tpl')) {
                $files[] = $file->getPathname();
            }
        }

        return $files;
    }
}
