<?php

namespace Quantum\Tests\Unit\App;

use PHPUnit\Framework\TestCase;

class HelpersAutoloadTest extends TestCase
{
    private string $rootDir;

    public function setUp(): void
    {
        $this->rootDir = dirname(__DIR__, 3);
    }

    public function testEveryHelperFileIsListedInComposerAutoloadFiles(): void
    {
        $helperFiles = array_map(
            fn (string $file): string => substr($file, strlen($this->rootDir) + 1),
            glob($this->rootDir . '/src/*/Helpers/*.php') ?: []
        );

        $this->assertNotEmpty($helperFiles);
        $this->assertSame([], array_values(array_diff($helperFiles, $this->autoloadFiles())), 'Helper files missing from autoload.files in composer.json');
    }

    public function testEveryFileInComposerAutoloadFilesExists(): void
    {
        $this->assertNotEmpty($this->autoloadFiles());

        foreach ($this->autoloadFiles() as $file) {
            $this->assertFileExists($this->rootDir . '/' . $file);
        }
    }

    public function testHelpersAreLoadedByTheComposerAutoloaderAlone(): void
    {
        $script = tempnam(sys_get_temp_dir(), 'helpers_autoload_');

        file_put_contents($script, '<?php require ' . var_export($this->rootDir . '/vendor/autoload.php', true) . ';'
            . ' echo json_encode(array_map("realpath", get_included_files()));');

        try {
            // stderr too, so a failing child process shows its error in the assertion message
            $output = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script) . ' 2>&1');
        } finally {
            unlink($script);
        }

        $includedFiles = json_decode($output, true);

        $this->assertIsArray($includedFiles, $output);

        foreach (glob($this->rootDir . '/src/*/Helpers/*.php') ?: [] as $helperFile) {
            $this->assertContains(realpath($helperFile), $includedFiles);
        }
    }

    /**
     * @return array<int, string>
     */
    private function autoloadFiles(): array
    {
        $composer = json_decode((string) file_get_contents($this->rootDir . '/composer.json'), true);

        return $composer['autoload']['files'] ?? [];
    }
}
