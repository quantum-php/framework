<?php

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Modules\Toolkit\Middlewares;

use Modules\Toolkit\Services\DatabaseService;
use Quantum\Service\Factories\ServiceFactory;
use Quantum\Validation\Rule;
use Quantum\Http\Response;
use Quantum\Http\Request;
use Closure;

/**
 * Class CreateTable
 * @package Modules\Toolkit
 */
class CreateTable extends BaseMiddleware
{
    public function apply(Request $request, Closure $next): Response
    {
        if ($errorResponse = $this->validateRequest($request)) {
            return $errorResponse;
        }

        return $next($request);
    }

    /**
     * @inheritDoc
     */
    protected function defineValidationRules(Request $request): void
    {
        $this->registerCustomRules();

        $originalTableName = $request->get('originalName');

        $databaseService = ServiceFactory::get(DatabaseService::class);

        $tableRules = [Rule::required()];

        // A save into a table that is not in the store yet creates it: only then the name must be valid
        if (!in_array((string) $request->get('table'), $databaseService->getTables(), true)) {
            $tableRules[] = Rule::validTableName();
        }

        $tableRules[] = Rule::uniqueTableName($originalTableName);

        $this->validator->setRules([
            'table' => $tableRules,
            'data' => [
                Rule::required(),
                Rule::jsonString(),
                Rule::nonEmptyJson()
            ]
        ]);
    }

    /**
     * @inheritDoc
     */
    protected function respondWithError(Request $request, $message): Response
    {
        session()->setFlash('error', $message);
        return back();
    }

    /**
     * Registers custom validation rules
     */
    private function registerCustomRules(): void
    {
        $this->validator->addRule('validTableName', function ($value) {
            return preg_match('/^[A-Za-z0-9_]+\z/', (string) $value) === 1;
        });

        $this->validator->addRule('uniqueTableName', function ($value, $except = null) {
            $databaseService = ServiceFactory::get(DatabaseService::class);
            return !$databaseService->tableExists($value, $except);
        });

        $this->validator->addRule('nonEmptyJson', function ($value) {
            $decoded = json_decode($value, true);
            return is_array($decoded) && !empty($decoded);
        });
    }
}

