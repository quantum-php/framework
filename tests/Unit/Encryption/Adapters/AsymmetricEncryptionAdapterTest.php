<?php

namespace Quantum\Tests\Unit\Encryption\Adapters;

use Quantum\Encryption\Adapters\AsymmetricEncryptionAdapter;
use Quantum\Encryption\Exceptions\CryptorException;
use Quantum\Encryption\Enums\ExceptionMessages;
use Quantum\Tests\Unit\AppTestCase;
use ReflectionClass;

class AsymmetricEncryptionAdapterTest extends AppTestCase
{
    protected $adapter;
    protected $plainText = 'The early bird gets the worm, but the second mouse gets the cheese.';

    public function setUp(): void
    {
        parent::setUp();

        $this->adapter = new AsymmetricEncryptionAdapter();
    }

    public function testAsymmetricEncryptionAdapterGetInstance(): void
    {
        $this->assertInstanceOf(AsymmetricEncryptionAdapter::class, $this->adapter);
    }

    public function testAsymmetricEncryptionAdapterEncryptAndDecrypt(): void
    {
        $encrypted = $this->adapter->encrypt($this->plainText);

        $this->assertNotEquals($this->plainText, $encrypted);

        $this->assertIsString($encrypted);

        $decrypted = $this->adapter->decrypt($encrypted);

        $this->assertEquals($this->plainText, $decrypted);
    }

    public function testAsymmetricEncryptionAdapterWithoutPublicKey(): void
    {
        $reflection = new ReflectionClass(AsymmetricEncryptionAdapter::class);
        $instanceProperty = $reflection->getProperty('publicKey');
        $instanceProperty->setAccessible(true);

        $adapterInstance = $reflection->newInstanceWithoutConstructor();
        $instanceProperty->setValue($adapterInstance, null);

        $this->expectException(CryptorException::class);
        $this->expectExceptionMessage(ExceptionMessages::PUBLIC_KEY_MISSING);

        $adapterInstance->encrypt('Some text');
    }

    public function testAsymmetricEncryptionAdapterDecryptWithoutPrivateKey(): void
    {
        $reflection = new ReflectionClass(AsymmetricEncryptionAdapter::class);
        $instanceProperty = $reflection->getProperty('privateKey');
        $instanceProperty->setAccessible(true);

        $adapterInstance = $reflection->newInstanceWithoutConstructor();
        $instanceProperty->setValue($adapterInstance, null);

        $this->expectException(CryptorException::class);
        $this->expectExceptionMessage(ExceptionMessages::PRIVATE_KEY_MISSING);

        $adapterInstance->decrypt('Some encrypted text');
    }

    public function testAsymmetricEncryptionAdapterDecryptThrowsOnInvalidCipher(): void
    {
        $this->expectException(CryptorException::class);
        $this->expectExceptionMessage(ExceptionMessages::INVALID_CIPHER);

        $this->adapter->decrypt(base64_encode(str_repeat("\xFF", 128)));
    }

    public function testAsymmetricEncryptionAdapterEncryptThrowsOnTooLongPlainText(): void
    {
        $this->expectException(CryptorException::class);
        $this->expectExceptionMessage(ExceptionMessages::PLAIN_TEXT_TOO_LONG);

        $this->adapter->encrypt(str_repeat('a', 118));
    }
}
