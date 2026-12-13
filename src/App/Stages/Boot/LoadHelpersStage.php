<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\App\Stages\Boot;

use Quantum\App\Contracts\StageInterface;
use Quantum\App\AppContext;
use Quantum\App\App;

/**
 * Class LoadHelpersStage
 * @implements StageInterface<AppContext>
 * @package Quantum\App
 */
class LoadHelpersStage implements StageInterface
{
    public function process(AppContext $context): void
    {
        $this->loadAppHelpers();
        $this->loadModuleHelpers();
    }

    private function loadAppHelpers(): void
    {
        $this->loadHelperFiles(App::getBaseDir() . DS . 'helpers');
    }

    private function loadModuleHelpers(): void
    {
        $this->loadHelperFiles(modules_dir() . DS . '*' . DS . 'helpers');
    }

    private function loadHelperFiles(string $dir): void
    {
        $files = glob($dir . DS . '*.php');

        if (!is_array($files)) {
            return;
        }

        foreach ($files as $filename) {
            require_once $filename;
        }
    }
}
