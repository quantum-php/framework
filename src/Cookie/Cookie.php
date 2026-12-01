<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace Quantum\Cookie;

use Quantum\Cookie\Contracts\CookieStorageInterface;
use Quantum\Encryption\Enums\CryptorType;
use Quantum\App\Exceptions\BaseException;
use Quantum\App\Exceptions\AppException;

/**
 * Class Cookie
 * @package Quantum\Cookie
 */
class Cookie implements CookieStorageInterface
{
    private const SIGNATURE_SEPARATOR = '.';

    /**
     * Cookie storage
     * @var array<string, mixed>
     */
    private array $storage;

    /**
     * @param array<string, mixed> $storage
     */
    public function __construct(array &$storage)
    {
        $this->storage = &$storage;
    }

    /**
     * @inheritDoc
     * @throws BaseException
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $allCookies = [];

        foreach ($this->storage as $key => $value) {
            $allCookies[$key] = $this->decode($value);
        }

        return $allCookies;
    }

    /**
     * @inheritDoc
     */
    public function has(string $key): bool
    {
        return isset($this->storage[$key]) && !empty($this->storage[$key]);
    }

    /**
     * @inheritDoc
     * @throws BaseException
     */
    public function get(string $key)
    {
        return $this->has($key) ? $this->decode($this->storage[$key]) : null;
    }

    /**
     * @inheritDoc
     * @throws BaseException
     */
    public function set(string $key, $value = '', int $time = 0, string $path = '/', string $domain = '', bool $secure = false, bool $httponly = false): void
    {
        $encrypted = crypto_encode($value);
        $signedValue = $encrypted . self::SIGNATURE_SEPARATOR . $this->signature($encrypted);

        $this->storage[$key] = $signedValue;
        setcookie($key, $signedValue, ['expires' => $time !== 0 ? time() + $time : $time, 'path' => $path, 'domain' => $domain, 'secure' => $secure, 'httponly' => $httponly]);
    }

    /**
     * @inheritDoc
     */
    public function delete(string $key, string $path = '/'): void
    {
        if ($this->has($key)) {
            unset($this->storage[$key]);
            setcookie($key, '', ['expires' => time() - 3600, 'path' => $path]);
        }
    }

    /**
     * @inheritDoc
     */
    public function flush(): void
    {
        if (count($this->storage)) {
            foreach (array_keys($this->storage) as $key) {
                $this->delete($key, '/');
            }
        }
    }

    /**
     * Decrypts a value only when its signature is valid;
     * any other value is returned as the text the browser sent
     * @param mixed $value
     * @return mixed
     * @throws BaseException
     */
    private function decode($value)
    {
        if (!is_string($value)) {
            return $value;
        }

        $separatorPosition = strrpos($value, self::SIGNATURE_SEPARATOR);

        if ($separatorPosition === false) {
            return $value;
        }

        $encrypted = substr($value, 0, $separatorPosition);
        $signature = substr($value, $separatorPosition + 1);

        if (!hash_equals($this->signature($encrypted), $signature)) {
            return $value;
        }

        return crypto_decode($encrypted, CryptorType::SYMMETRIC, false);
    }

    /**
     * Signs an encrypted value with a key derived from the app key
     * @throws BaseException
     */
    private function signature(string $encrypted): string
    {
        $appKey = config()->get('app.key');

        if (!$appKey) {
            throw AppException::missingAppKey();
        }

        return hash_hmac('sha256', $encrypted, hash_hmac('sha256', 'cookie-signature', (string) $appKey));
    }
}
