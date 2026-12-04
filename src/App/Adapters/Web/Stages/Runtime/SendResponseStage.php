<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\App\Adapters\Web\Stages\Runtime;

use Quantum\Config\Exceptions\ConfigException;
use Quantum\Cors\Exceptions\CorsException;
use Quantum\App\Contracts\StageInterface;
use Quantum\App\Adapters\Web\WebContext;
use Quantum\Di\Exceptions\DiException;
use Quantum\App\AppContext;
use Quantum\Http\Request;
use Quantum\Cors\Cors;
use ReflectionException;
use RuntimeException;
use Exception;

/**
 * Class SendResponseStage
 *
 * Sends the response of the request and always clears the request state afterwards,
 * even when sending fails. It is the closing stage of the web runtime, so it also runs after a stop.
 *
 * @implements StageInterface<WebContext>
 * @package Quantum\App
 */
class SendResponseStage implements StageInterface
{
    public const BEFORE = 'web.send.before';

    public const AFTER = 'web.send.after';

    /**
     * @param WebContext $context
     * @throws ConfigException|CorsException|DiException|ReflectionException|Exception
     */
    public function process(AppContext $context): void
    {
        try {
            $response = $context->getResponse();

            if ($response === null) {
                throw new RuntimeException('The request has no response to send.');
            }

            (new Cors())->apply($context->getRequest(), $response, $context->getConfig());
            $response->send();
        } finally {
            $this->cleanupRequestState($context->getRequest());
        }
    }

    /**
     * Clears request-scoped state after the response has been sent.
     */
    private function cleanupRequestState(Request $request): void
    {
        $request->setMatchedRoute(null);
        $request->flush();
    }
}
