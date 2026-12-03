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
        // The fixtures hold what povils/figlet 0.1.0 rendered for this text
        $expected = (string) file_get_contents(__DIR__ . DS . 'fixtures' . DS . $font . '.txt');

        $actual = (new Figlet())
            ->setFontDir($this->fontDir())
            ->setFont($font)
            ->render('QUANTUM PHP 3.2.0');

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
        $content = (string) file_get_contents($this->fontDir() . 'slant.flf');
        $content = str_replace('flf2a$ 6 5 16 15 10', "flf2a\$  6\t5 16  15 10", $content);

        $expected = (new Figlet())->setFontDir($this->fontDir())->setFont('slant')->render('QUANTUM');

        $this->assertSame($expected, $this->renderWithTempFont($content, 'QUANTUM'));
    }

    public function testRenderRemovesOnlyTheEndMarks(): void
    {
        // Height 2, no comment lines; every glyph is a hard blank, "A" has "@" in its art and "#" as end mark
        $font = "flf2a\$ 2 1 4 0 0\n";

        for ($code = 32; $code <= 126; $code++) {
            $font .= chr($code) === 'A' ? "@A#\nA@##\n" : "\$#\n\$##\n";
        }

        $this->assertSame("@A \nA@ \n", $this->renderWithTempFont($font, 'A '));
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

    private function renderWithTempFont(string $content, string $text): string
    {
        $font = uniqid('figlet_');
        $fontFile = sys_get_temp_dir() . DS . $font . '.flf';

        file_put_contents($fontFile, $content);

        try {
            return (new Figlet())->setFontDir(sys_get_temp_dir() . DS)->setFont($font)->render($text);
        } finally {
            unlink($fontFile);
        }
    }

    private function fontDir(): string
    {
        return assets_dir() . DS . 'shared' . DS . 'fonts' . DS . 'figlet' . DS;
    }
}
