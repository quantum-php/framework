<?php

namespace Quantum\Tests\Unit\Encryption\Adapters;

use Quantum\Encryption\Adapters\SymmetricEncryptionAdapter;
use Quantum\Encryption\Exceptions\CryptorException;
use Quantum\Tests\Unit\AppTestCase;
use ErrorException;

class SymmetricEncryptionAdapterTest extends AppTestCase
{
    protected $adapter;
    protected $plainText = 'The early bird gets the worm, but the second mouse gets the cheese.';

    public function setUp(): void
    {
        parent::setUp();

        $this->adapter = new SymmetricEncryptionAdapter();
    }

    public function testSymmetricEncryptionAdapterGetInstance(): void
    {
        $this->assertInstanceOf(SymmetricEncryptionAdapter::class, $this->adapter);
    }

    public function testSymmetricEncryptionAdapterEncryptAndDecrypt(): void
    {
        $encrypted = $this->adapter->encrypt($this->plainText);

        $this->assertNotEquals($this->plainText, $encrypted);

        $this->assertIsString($encrypted);

        $decrypted = $this->adapter->decrypt($encrypted);

        $this->assertEquals($this->plainText, $decrypted);
    }

    public function testSymmetricEncryptionDecryptThrowsExceptionOnInvalidData(): void
    {
        $this->expectException(CryptorException::class);

        $this->adapter->decrypt('invalidEncryptedData');
    }

    public function testSymmetricEncryptionDecryptRejectsAnIvOfTheWrongLength(): void
    {
        $encrypted = base64_encode(base64_encode('eA==') . '::' . base64_encode('short'));

        $errorReporting = error_reporting(E_ALL);
        set_error_handler(static function (int $severity, string $message): bool {
            throw new ErrorException($message, 0, $severity);
        });

        try {
            $this->expectException(CryptorException::class);

            $this->adapter->decrypt($encrypted);
        } finally {
            restore_error_handler();
            error_reporting($errorReporting);
        }
    }
}
