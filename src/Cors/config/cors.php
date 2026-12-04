<?php

return [
    /**
     * ---------------------------------------------------------
     * Cross-Origin Resource Sharing (CORS) Configuration
     * ---------------------------------------------------------
     * Origins allowed to make cross-origin requests: exact origins
     * (scheme, host and port, e.g. https://app.example.com) or '*'
     */
    'allowed_origins' => ['*'],

    /**
     * Methods and request headers a preflight request may ask for ('*' allows any)
     */
    'allowed_methods' => ['*'],

    'allowed_headers' => ['*'],

    /**
     * Response headers the browser exposes to the calling script ('*' works only without credentials)
     */
    'exposed_headers' => [],

    /**
     * Seconds the browser may cache a preflight answer (null: not sent)
     */
    'max_age' => null,

    /**
     * Allows cookies and authorization headers; needs a list of origins, '*' never sends them
     */
    'supports_credentials' => false,
];
