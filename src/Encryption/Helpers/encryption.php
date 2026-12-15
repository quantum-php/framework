<?php

declare(strict_types=1);

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

use Quantum\Encryption\Factories\CryptorFactory;
use Quantum\Encryption\Enums\CryptorType;
use Quantum\App\Exceptions\BaseException;

/**
 * Encodes the data cryptographically
 * @param mixed $data
 * @throws BaseException|ReflectionException
 */
function crypto_encode($data, CryptorType|string $type = CryptorType::SYMMETRIC): string
{
    $serializedData = serialize($data);

    return CryptorFactory::get($type)->encrypt($serializedData);
}

/**
 * Decodes the data cryptographically
 * A value that is not base64 is not encrypted: it is returned as it is, never unserialized.
 * Objects are rebuilt only for symmetric data with $allowObjects; data that may come from outside,
 * such as cookies, must pass false. Asymmetric data never rebuilds objects: anyone with the public key can encrypt it.
 * @return mixed|string
 * @throws BaseException|ReflectionException
 */
function crypto_decode(string $encryptedData, CryptorType|string $type = CryptorType::SYMMETRIC, bool $allowObjects = true)
{
    if (!valid_base64($encryptedData)) {
        return $encryptedData;
    }

    $cryptor = CryptorFactory::get($type);

    $decryptedData = $cryptor->decrypt($encryptedData);

    $unSerializedData = @unserialize($decryptedData, ['allowed_classes' => $allowObjects && !$cryptor->isAsymmetric()]);

    if ($unSerializedData !== false) {
        return $unSerializedData;
    }

    return $decryptedData;
}
