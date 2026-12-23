<?php

function createEnvFile(): bool
{
    if (!file_exists(PROJECT_ROOT . DS . '.env.testing')) {
        copy(
            PROJECT_ROOT . DS . '.env.example',
            PROJECT_ROOT . DS . '.env.testing'
        );
        return true;
    }

    return false;
}

function removeEnvFile(): void
{
    if (file_exists(PROJECT_ROOT . DS . '.env.testing')) {
        unlink(PROJECT_ROOT . DS . '.env.testing');
    }
}

if (!function_exists('nav_ref_decode')) {
    /**
     * Stands in for the starter project's helper, which the demo module templates call
     */
    function nav_ref_decode(?string $ref): string
    {
        return '/' . $ref;
    }
}
