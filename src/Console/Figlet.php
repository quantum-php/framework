<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Console;

use Quantum\Storage\Exceptions\FileSystemException;

/**
 * Class Figlet
 * Renders text with a FIGlet font file
 * @package Quantum\Console
 */
class Figlet
{
    private string $fontDir = '';

    private string $font = 'big';

    public function setFontDir(string $fontDir): self
    {
        $this->fontDir = $fontDir;

        return $this;
    }

    public function setFont(string $font): self
    {
        $this->font = $font;

        return $this;
    }

    /**
     * @throws FileSystemException
     */
    public function render(string $text): string
    {
        $fontFile = $this->fontDir . $this->font . '.flf';

        if (!is_file($fontFile)) {
            throw FileSystemException::fileNotFound($fontFile);
        }

        $lines = (array) file($fontFile);

        // Header: "flf2a" + hard blank, height, baseline, max length, old layout, comment lines, ...
        preg_match_all('/\S+/', (string) $lines[0], $matches);
        $header = $matches[0];

        $hardBlank = substr($header[0], 5, 1);
        $height = (int) $header[1];
        $commentLines = (int) $header[5];

        $output = '';

        for ($row = 0; $row < $height; $row++) {
            $line = '';

            foreach (str_split($text) as $character) {
                // The font has glyphs only for printable ASCII
                if (ord($character) < 32 || ord($character) > 126) {
                    continue;
                }

                $position = (ord($character) - 32) * $height + 1 + $commentLines + $row;

                // The last character of a row is its end mark, repeated on the glyph's last row
                $glyphRow = rtrim((string) $lines[$position], "\r\n");

                $line .= str_replace($hardBlank, ' ', rtrim($glyphRow, substr($glyphRow, -1)));
            }

            $output .= $line . "\n";
        }

        return $output;
    }
}
