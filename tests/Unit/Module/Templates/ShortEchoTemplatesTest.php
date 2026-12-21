<?php

namespace Quantum\Tests\Unit\Module\Templates;

use Quantum\Tests\Unit\AppTestCase;
use PhpToken;

class ShortEchoTemplatesTest extends AppTestCase
{
    /**
     * Reads the PHP tokens, so an `echo` on its own line is found too and one in a comment is not
     */
    public function testTemplatesPrintValuesWithTheShortEchoTag(): void
    {
        $longEchoes = [];
        $shortEchoes = 0;

        foreach ($this->templateFiles(dirname(__DIR__, 4) . DS . 'src' . DS . 'Module' . DS . 'Templates') as $file) {
            foreach (PhpToken::tokenize($this->fs->get($file)) as $token) {
                if ($token->is(T_ECHO)) {
                    $longEchoes[] = $file . ':' . $token->line;
                }

                if ($token->is(T_OPEN_TAG_WITH_ECHO)) {
                    $shortEchoes++;
                }
            }
        }

        $this->assertSame([], $longEchoes);
        $this->assertGreaterThan(0, $shortEchoes);
    }

    /**
     * @return array<string>
     */
    private function templateFiles(string $dir): array
    {
        $files = [];

        foreach ($this->fs->listDirectory($dir) as $path) {
            if ($this->fs->isDirectory($path)) {
                $files = array_merge($files, $this->templateFiles($path));
            } elseif (str_ends_with($path, '.php.tpl')) {
                $files[] = $path;
            }
        }

        return $files;
    }
}
