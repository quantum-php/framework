<?php

namespace Quantum\Tests\Unit\Console;

use Quantum\Storage\Exceptions\FileSystemException;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\Console\Figlet;

class FigletTest extends AppTestCase
{
    #[DataProvider('fontProvider')]
    public function testRenderMatchesPovilsFiglet(string $font): void
    {
        $fontDir = $this->fontDir();
        $text = 'QUANTUM PHP 3.2.0';

        $expected = (new \Povils\Figlet\Figlet())
            ->setFontDir($fontDir)
            ->setFont($font)
            ->render($text);

        $actual = (new Figlet())
            ->setFontDir($fontDir)
            ->setFont($font)
            ->render($text);

        $this->assertSame($expected, $actual);
    }

    public function testRenderSkipsCharactersTheFontDoesNotHave(): void
    {
        $figlet = (new Figlet())
            ->setFontDir($this->fontDir())
            ->setFont('slant');

        $this->assertSame($figlet->render('3.2.0'), $figlet->render("3.2.0\u{03B2}\t"));
    }

    public function testRenderReadsAHeaderWithRepeatedSpaces(): void
    {
        $tempDir = sys_get_temp_dir() . DS;
        $content = (string) file_get_contents($this->fontDir() . 'slant.flf');

        file_put_contents($tempDir . 'slant-spaces.flf', str_replace('flf2a$ 6 5 16 15 10', "flf2a\$  6\t5 16  15 10", $content));

        $expected = (new Figlet())->setFontDir($this->fontDir())->setFont('slant')->render('QUANTUM');
        $actual = (new Figlet())->setFontDir($tempDir)->setFont('slant-spaces')->render('QUANTUM');

        unlink($tempDir . 'slant-spaces.flf');

        $this->assertSame($expected, $actual);
    }

    public function testRenderThrowsWhenTheFontIsMissing(): void
    {
        $this->expectException(FileSystemException::class);
        $this->expectExceptionMessage('missing.flf');

        (new Figlet())
            ->setFontDir($this->fontDir())
            ->setFont('missing')
            ->render('QUANTUM');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function fontProvider(): array
    {
        return [
            'big' => ['big'],
            'slant' => ['slant'],
            'small' => ['small'],
            'standard' => ['standard'],
        ];
    }

    private function fontDir(): string
    {
        return assets_dir() . DS . 'shared' . DS . 'fonts' . DS . 'figlet' . DS;
    }
}
