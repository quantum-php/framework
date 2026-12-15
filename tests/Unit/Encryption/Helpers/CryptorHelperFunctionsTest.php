<?php

namespace Quantum\Tests\Unit\Encryption\Helpers;

use Quantum\Encryption\Factories\CryptorFactory;
use Quantum\Encryption\Enums\CryptorType;
use Quantum\Tests\Unit\AppTestCase;
use __PHP_Incomplete_Class;
use stdClass;

class CryptorHelperFunctionsTest extends AppTestCase
{
    public function testCryptoEncodeAndDecodeWithSymmetricEncryption(): void
    {
        $stringValue = 'simple string';

        $encryptedString = crypto_encode($stringValue);

        $this->assertIsString($encryptedString);
        $this->assertNotEmpty($encryptedString);

        $decryptedString = crypto_decode($encryptedString);

        $this->assertIsString($decryptedString);
        $this->assertEquals($stringValue, $decryptedString);

        $data = ['key' => 'value'];

        $encryptedData = crypto_encode($data);

        $this->assertIsString($encryptedData);
        $this->assertNotEmpty($encryptedData);

        $decryptedData = crypto_decode($encryptedData);

        $this->assertIsArray($decryptedData);
        $this->assertEquals($data, $decryptedData);

        $objectValue = new stdClass();
        $objectValue->key = 'value';

        $encryptedObject = crypto_encode($objectValue);

        $this->assertIsString($encryptedObject);
        $this->assertNotEmpty($encryptedObject);

        $decryptedObject = crypto_decode($encryptedObject);

        $this->assertInstanceOf(stdClass::class, $decryptedObject);
        $this->assertEquals($objectValue, $decryptedObject);

    }

    public function testCryptoDecodeReturnsAnUnencryptedSerializedObjectAsText(): void
    {
        $objectValue = new stdClass();
        $objectValue->key = 'value';

        $serializedObject = serialize($objectValue);

        $this->assertSame($serializedObject, crypto_decode($serializedObject));
    }

    public function testCryptoDecodeReturnsAnUnencryptedSerializedArrayAsText(): void
    {
        $serializedArray = serialize(['key' => 'value']);

        $this->assertSame($serializedArray, crypto_decode($serializedArray));
    }

    public function testCryptoEncodeAndDecodeWithAsymmetricEncryption(): void
    {
        $stringValue = 'simple string';

        $encryptedString = crypto_encode($stringValue, CryptorType::ASYMMETRIC);

        $this->assertIsString($encryptedString);
        $this->assertNotEmpty($encryptedString);

        $decryptedString = crypto_decode($encryptedString, CryptorType::ASYMMETRIC);

        $this->assertIsString($decryptedString);
        $this->assertEquals($stringValue, $decryptedString);

        $data = ['key' => 'value'];

        $encryptedData = crypto_encode($data, CryptorType::ASYMMETRIC);

        $this->assertIsString($encryptedData);
        $this->assertNotEmpty($encryptedData);

        $decryptedData = crypto_decode($encryptedData, CryptorType::ASYMMETRIC);

        $this->assertIsArray($decryptedData);
        $this->assertEquals($data, $decryptedData);
    }

    public function testCryptoDecodeWithAsymmetricEncryptionDoesNotBuildObjects(): void
    {
        $objectValue = new stdClass();
        $objectValue->key = 'value';

        $encryptedObject = CryptorFactory::get(CryptorType::ASYMMETRIC)->encrypt(serialize($objectValue));

        $decryptedObject = crypto_decode($encryptedObject, CryptorType::ASYMMETRIC);

        $this->assertNotInstanceOf(stdClass::class, $decryptedObject);
        $this->assertInstanceOf(__PHP_Incomplete_Class::class, $decryptedObject);
    }

    public function testCryptoEncodeAndDecodeTakeTheTypeAsCaseOrText(): void
    {
        $encryptedString = crypto_encode('simple string', CryptorType::ASYMMETRIC);

        $this->assertSame('simple string', crypto_decode($encryptedString, 'asymmetric'));
    }

    public function testCryptoDecodeWithAsymmetricTypeAsTextDoesNotBuildObjects(): void
    {
        $objectValue = new stdClass();
        $objectValue->key = 'value';

        $encryptedObject = CryptorFactory::get('asymmetric')->encrypt(serialize($objectValue));

        $decryptedObject = crypto_decode($encryptedObject, 'asymmetric');

        $this->assertInstanceOf(__PHP_Incomplete_Class::class, $decryptedObject);
    }

    public function testCryptoDecodeWithSymmetricTypeAsTextBuildsObjects(): void
    {
        $objectValue = new stdClass();
        $objectValue->key = 'value';

        $decryptedObject = crypto_decode(crypto_encode($objectValue, 'symmetric'), 'symmetric');

        $this->assertInstanceOf(stdClass::class, $decryptedObject);
        $this->assertSame('value', $decryptedObject->key);
    }
}
