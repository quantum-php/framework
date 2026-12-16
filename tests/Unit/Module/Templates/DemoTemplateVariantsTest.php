<?php

namespace Quantum\Tests\Unit\Module\Templates;

use PHPUnit\Framework\Attributes\DataProvider;
use RecursiveDirectoryIterator;
use PHPUnit\Framework\TestCase;
use RecursiveIteratorIterator;

class DemoTemplateVariantsTest extends TestCase
{
    /**
     * @param array<int, string> $signupFiles
     */
    #[DataProvider('signupProvider')]
    public function testSingleAuthorTemplateHasNoSignupOrActivationFiles(string $template, array $signupFiles): void
    {
        foreach ($signupFiles as $file) {
            $this->assertFileExists($this->templateDir(str_replace('Single', 'Multi', $template)) . '/' . $file);
            $this->assertFileDoesNotExist($this->templateDir($template) . '/' . $file);
        }
    }

    #[DataProvider('signupProvider')]
    public function testSingleAuthorTemplateHasNoSignupOrActivationRoutesOrLinks(string $template): void
    {
        foreach ($this->templateFiles($template) as $file) {
            $content = (string) file_get_contents($this->templateDir($template) . '/' . $file);

            $this->assertStringNotContainsString('/signup', $content, $file);
            $this->assertStringNotContainsString('auth.signup', $content, $file);
            $this->assertStringNotContainsString('->signup(', $content, $file);
            $this->assertStringNotContainsString('function signup(', $content, $file);
            $this->assertStringNotContainsString('/activate', $content, $file);
            $this->assertStringNotContainsString('->activate(', $content, $file);
            $this->assertStringNotContainsString('function activate(', $content, $file);
        }
    }

    /**
     * @return array<string, array{0: string, 1: array<int, string>}>
     */
    public static function signupProvider(): array
    {
        return [
            'web' => ['DemoWebSingle', [
                'src/Middlewares/Signup.php.tpl',
                'src/Middlewares/Activate.php.tpl',
                'src/Views/auth/signup.php.tpl',
                'src/DTOs/UserDTO.php.tpl',
                'src/Enums/Role.php.tpl',
            ]],
            'api' => ['DemoApiSingle', [
                'src/Middlewares/Signup.php.tpl',
                'src/Middlewares/Activate.php.tpl',
                'src/DTOs/UserDTO.php.tpl',
                'src/Enums/Role.php.tpl',
            ]],
        ];
    }

    /**
     * @param array<int, string> $commentFiles
     */
    #[DataProvider('commentProvider')]
    public function testSingleAuthorTemplateHasNoCommentFiles(string $template, array $commentFiles): void
    {
        foreach ($commentFiles as $file) {
            $this->assertFileExists($this->templateDir(str_replace('Single', 'Multi', $template)) . '/' . $file);
            $this->assertFileDoesNotExist($this->templateDir($template) . '/' . $file);
        }
    }

    #[DataProvider('commentProvider')]
    public function testSingleAuthorTemplateHasNoCommentRoutesOrUses(string $template): void
    {
        foreach ($this->templateFiles($template) as $file) {
            $content = (string) file_get_contents($this->templateDir($template) . '/' . $file);

            $this->assertStringNotContainsString('/comments/', $content, $file);
            $this->assertStringNotContainsString('CommentController', $content, $file);
            $this->assertStringNotContainsString("'Comment'", $content, $file);
            $this->assertStringNotContainsString("'CommentOwner'", $content, $file);
            $this->assertStringNotContainsString('CommentService', $content, $file);
            $this->assertStringNotContainsString("partial('post/comments'", $content, $file);
            $this->assertStringNotContainsString("'comments'", $content, $file);
        }
    }

    /**
     * @return array<string, array{0: string, 1: array<int, string>}>
     */
    public static function commentProvider(): array
    {
        $commentFiles = [
            'src/Controllers/CommentController.php.tpl',
            'src/Middlewares/Comment.php.tpl',
            'src/Middlewares/CommentOwner.php.tpl',
            'src/Models/Comment.php.tpl',
            'src/DTOs/CommentDTO.php.tpl',
            'src/Services/CommentService.php.tpl',
            'src/Transformers/CommentTransformer.php.tpl',
        ];

        return [
            'web' => ['DemoWebSingle', array_merge($commentFiles, [
                'src/Views/post/comments.php.tpl',
                'src/Views/post/partials/comment-form.php.tpl',
                'src/Views/post/partials/comment-item.php.tpl',
            ])],
            'api' => ['DemoApiSingle', array_merge($commentFiles, [
                'src/Controllers/OpenApi/OpenApiCommentController.php.tpl',
            ])],
        ];
    }

    /**
     * @param array<int, string> $meantToDiffer
     */
    #[DataProvider('variantProvider')]
    public function testFilesOfBothVariantsAreTheSameUnlessMeantToDiffer(string $single, string $multi, array $meantToDiffer): void
    {
        $shared = array_intersect($this->templateFiles($single), $this->templateFiles($multi));

        $this->assertNotEmpty($shared);

        foreach (array_diff($shared, $meantToDiffer) as $file) {
            $this->assertFileEquals($this->templateDir($multi) . '/' . $file, $this->templateDir($single) . '/' . $file, $file);
        }
    }

    /**
     * @return array<string, array{0: string, 1: string, 2: array<int, string>}>
     */
    public static function variantProvider(): array
    {
        return [
            'web' => ['DemoWebSingle', 'DemoWebMulti', [
                'src/routes/routes.php.tpl',
                'src/Controllers/AuthController.php.tpl',
                'src/Controllers/PostController.php.tpl',
                'src/Views/auth/signin.php.tpl',
                'src/Views/post/single.php.tpl',
                'src/Views/partials/navbar.php.tpl',
                'src/Views/partials/sidebar.php.tpl',
            ]],
            'api' => ['DemoApiSingle', 'DemoApiMulti', [
                'src/routes/routes.php.tpl',
                'src/Controllers/AuthController.php.tpl',
                'src/Controllers/PostController.php.tpl',
                'src/Controllers/OpenApi/OpenApiAuthController.php.tpl',
                'src/Controllers/OpenApi/OpenApiPostController.php.tpl',
            ]],
        ];
    }

    private function templateDir(string $template): string
    {
        return dirname(__DIR__, 4) . '/src/Module/Templates/' . $template;
    }

    /**
     * The files of a template, as paths relative to its folder
     * @return array<int, string>
     */
    private function templateFiles(string $template): array
    {
        $files = [];

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->templateDir($template), RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            $files[] = str_replace('\\', '/', substr($file->getPathname(), strlen($this->templateDir($template)) + 1));
        }

        return $files;
    }
}
