<?php

namespace Quantum\Tests\Unit\Environment;

use Quantum\Environment\Contracts\EnvironmentInterface;
use Quantum\Environment\Exceptions\EnvException;
use PHPUnit\Framework\Attributes\DataProvider;
use Quantum\Environment\Traits\AppEnvTrait;
use Quantum\Environment\Traits\WriteTrait;
use Quantum\Environment\Traits\ReadTrait;
use Quantum\Environment\Environment;
use Quantum\Tests\Unit\AppTestCase;
use Quantum\App\AppContext;
use ReflectionClass;
use Quantum\App\App;

class EnvironmentTest extends AppTestCase
{
    private Environment $env;

    private string|false $appEnv;

    private ?string $serverAppEnv;

    public function setUp(): void
    {
        parent::setUp();

        $this->env = environment();

        $this->appEnv = getenv('APP_ENV');
        $this->serverAppEnv = $_SERVER['APP_ENV'] ?? null;

        putenv('APP_ENV');
        unset($_SERVER['APP_ENV']);
    }

    public function tearDown(): void
    {
        if ($this->appEnv === false) {
            putenv('APP_ENV');
        } else {
            putenv('APP_ENV=' . $this->appEnv);
        }

        if ($this->serverAppEnv === null) {
            unset($_SERVER['APP_ENV']);
        } else {
            $_SERVER['APP_ENV'] = $this->serverAppEnv;
        }

        parent::tearDown();
    }

    public function testEnvironmentImplementsEnvironmentInterface(): void
    {
        $this->assertInstanceOf(EnvironmentInterface::class, $this->env);
    }

    public function testEnvironmentKeepsLoadingReadingAndWritingApart(): void
    {
        $this->assertSame(
            [AppEnvTrait::class, ReadTrait::class, WriteTrait::class],
            array_values(class_uses(Environment::class))
        );

        $class = new ReflectionClass(Environment::class);

        foreach (['load', 'resolveEnvironmentFile', 'loadDotenvFile', 'getEnvFilePath', 'getEnvFileName'] as $method) {
            $this->assertSame(Environment::class, $class->getMethod($method)->getDeclaringClass()->getName(), $method);
        }

        $writeTrait = new ReflectionClass(WriteTrait::class);

        $this->assertTrue($writeTrait->hasMethod('updateRow'));
        $this->assertTrue($writeTrait->getMethod('getEnvFilePath')->isAbstract());
        $this->assertTrue($writeTrait->getMethod('getEnvFileName')->isAbstract());
        $this->assertFalse((new ReflectionClass(ReadTrait::class))->hasMethod('updateRow'));
    }

    public function testEnvironmentGetAppEnv(): void
    {
        $this->assertEquals('testing', $this->env->getAppEnv());
    }

    public function testLoadUsesProductionWithoutEnvConfig(): void
    {
        $context = App::getContext();
        $baseDir = PROJECT_ROOT . DS . 'env-without-config';

        try {
            $this->fs->makeDirectory($baseDir);
            $this->createFile($baseDir . DS . '.env', 'APP_KEY=production-key' . PHP_EOL);

            App::setContext(new AppContext($baseDir, $context->getContainer(), $context->getType()));

            $environment = new Environment();
            $environment->load();

            $this->assertSame('production', $environment->getAppEnv());
        } finally {
            App::setContext($context);

            $this->removeFile($baseDir . DS . '.env');
            $this->fs->removeDirectory($baseDir);
        }
    }

    public function testLoadUsesAppEnvWithoutEnvConfig(): void
    {
        $context = App::getContext();
        $baseDir = PROJECT_ROOT . DS . 'env-without-config';

        putenv('APP_ENV=staging');

        try {
            $this->fs->makeDirectory($baseDir);
            $this->createFile($baseDir . DS . '.env.staging', 'APP_KEY=staging-key' . PHP_EOL);

            App::setContext(new AppContext($baseDir, $context->getContainer(), $context->getType()));

            $environment = new Environment();
            $environment->load();

            $this->assertSame('staging', $environment->getAppEnv());
        } finally {
            App::setContext($context);

            $this->removeFile($baseDir . DS . '.env.staging');
            $this->fs->removeDirectory($baseDir);
        }
    }

    public function testLoadUsesEnvConfigWithoutAppEnv(): void
    {
        $envConfig = PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'env.php';

        try {
            $this->createFile($envConfig, "<?php\n\nreturn ['app_env' => 'testing'];\n");

            $environment = new Environment();
            $environment->load();

            $this->assertSame('testing', $environment->getAppEnv());
        } finally {
            $this->removeFile($envConfig);
        }
    }

    public function testLoadIgnoresEmptyAppEnv(): void
    {
        $envConfig = PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'env.php';

        putenv('APP_ENV=');
        $_SERVER['APP_ENV'] = '';

        try {
            $this->createFile($envConfig, "<?php\n\nreturn ['app_env' => 'testing'];\n");

            $environment = new Environment();
            $environment->load();

            $this->assertSame('testing', $environment->getAppEnv());
        } finally {
            $this->removeFile($envConfig);
        }
    }

    public function testLoadPrefersAppEnvOverEnvConfig(): void
    {
        putenv('APP_ENV=staging');

        try {
            $this->createFile(PROJECT_ROOT . DS . '.env.staging', 'APP_KEY=staging-key' . PHP_EOL);

            $environment = new Environment();
            $environment->load();

            $this->assertSame('staging', $environment->getAppEnv());
            $this->assertSame('staging-key', $environment->getValue('APP_KEY'));
        } finally {
            $this->removeFile(PROJECT_ROOT . DS . '.env.staging');
        }
    }

    public function testLoadReadsAppEnvFromServer(): void
    {
        $_SERVER['APP_ENV'] = 'staging';

        try {
            $this->createFile(PROJECT_ROOT . DS . '.env.staging', 'APP_KEY=staging-key' . PHP_EOL);

            $environment = new Environment();
            $environment->load();

            $this->assertSame('staging', $environment->getAppEnv());
        } finally {
            $this->removeFile(PROJECT_ROOT . DS . '.env.staging');
        }
    }

    public function testLoadPrefersAppEnvOverServer(): void
    {
        putenv('APP_ENV=staging');
        $_SERVER['APP_ENV'] = 'local';

        try {
            $this->createFile(PROJECT_ROOT . DS . '.env.staging', 'APP_KEY=staging-key' . PHP_EOL);

            $environment = new Environment();
            $environment->load();

            $this->assertSame('staging', $environment->getAppEnv());
        } finally {
            $this->removeFile(PROJECT_ROOT . DS . '.env.staging');
        }
    }

    public function testLoadPrefersSetAppEnvOverAppEnv(): void
    {
        putenv('APP_ENV=staging');

        try {
            $this->createFile(PROJECT_ROOT . DS . '.env.local', 'APP_KEY=local-key' . PHP_EOL);

            $environment = new Environment();
            $environment->setAppEnv('local')->load();

            $this->assertSame('local', $environment->getAppEnv());
        } finally {
            $this->removeFile(PROJECT_ROOT . DS . '.env.local');
        }
    }

    public function testLoadPrefersSetAppEnvProductionOverAppEnv(): void
    {
        putenv('APP_ENV=staging');

        try {
            $this->createFile(PROJECT_ROOT . DS . '.env', 'APP_KEY=production-key' . PHP_EOL);

            $environment = new Environment();
            $environment->setAppEnv('production')->load();

            $this->assertSame('production', $environment->getAppEnv());
            $this->assertSame('production-key', $environment->getValue('APP_KEY'));
        } finally {
            $this->removeFile(PROJECT_ROOT . DS . '.env');
        }
    }

    public function testLoadPrefersSetAppEnvProductionOverEnvConfig(): void
    {
        $envConfig = PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'env.php';

        try {
            $this->createFile($envConfig, "<?php\n\nreturn ['app_env' => 'staging'];\n");
            $this->createFile(PROJECT_ROOT . DS . '.env', 'APP_KEY=production-key' . PHP_EOL);

            $environment = new Environment();
            $environment->setAppEnv('production')->load();

            $this->assertSame('production', $environment->getAppEnv());
            $this->assertSame('production-key', $environment->getValue('APP_KEY'));
        } finally {
            $this->removeFile($envConfig);
            $this->removeFile(PROJECT_ROOT . DS . '.env');
        }
    }

    public function testLoadUsesProductionForEmptyEnvConfig(): void
    {
        $envConfig = PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'env.php';

        try {
            $this->createFile($envConfig, "<?php\n\nreturn ['app_env' => ''];\n");
            $this->createFile(PROJECT_ROOT . DS . '.env', 'APP_KEY=production-key' . PHP_EOL);

            $environment = new Environment();
            $environment->load();

            $this->assertSame('production', $environment->getAppEnv());
        } finally {
            $this->removeFile($envConfig);
            $this->removeFile(PROJECT_ROOT . DS . '.env');
        }
    }

    public function testLoadUsesProductionForEnvConfigThatIsNotText(): void
    {
        $envConfig = PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'env.php';

        try {
            $this->createFile($envConfig, "<?php\n\nreturn ['app_env' => false];\n");
            $this->createFile(PROJECT_ROOT . DS . '.env', 'APP_KEY=production-key' . PHP_EOL);

            $environment = new Environment();
            $environment->load();

            $this->assertSame('production', $environment->getAppEnv());
        } finally {
            $this->removeFile($envConfig);
            $this->removeFile(PROJECT_ROOT . DS . '.env');
        }
    }

    public function testLoadThrowsForInvalidEnvConfig(): void
    {
        $envConfig = PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'env.php';

        $this->expectException(EnvException::class);
        $this->expectExceptionMessage('The environment name `../staging` is not valid.');

        try {
            $this->createFile($envConfig, "<?php\n\nreturn ['app_env' => '../staging'];\n");

            (new Environment())->load();
        } finally {
            $this->removeFile($envConfig);
        }
    }

    public function testEnvironmentIsProductionBeforeLoad(): void
    {
        $environment = new Environment();

        $this->assertSame('production', $environment->getAppEnv());
        $this->assertTrue($environment->isProduction());
        $this->assertFalse($environment->isTesting());
    }

    public function testLoadAcceptsAppEnvWithDot(): void
    {
        try {
            $this->createFile(PROJECT_ROOT . DS . '.env.dev.local', 'APP_KEY=dev-key' . PHP_EOL);

            $environment = new Environment();
            $environment->setAppEnv('dev.local')->load();

            $this->assertSame('dev.local', $environment->getAppEnv());
        } finally {
            $this->removeFile(PROJECT_ROOT . DS . '.env.dev.local');
        }
    }

    public function testSetAppEnvThrowsWhenLoaded(): void
    {
        $this->expectException(EnvException::class);
        $this->expectExceptionMessage('Environment already loaded');

        $this->env->setAppEnv('local');
    }

    #[DataProvider('invalidAppEnvProvider')]
    public function testLoadThrowsForInvalidAppEnv(string $appEnv): void
    {
        $this->expectException(EnvException::class);
        $this->expectExceptionMessage('The environment name `' . $appEnv . '` is not valid.');

        (new Environment())->setAppEnv($appEnv)->load();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidAppEnvProvider(): array
    {
        return [
            'parent folder' => ['../staging'],
            'two dots' => ['..'],
            'slash' => ['config/staging'],
            'backslash' => ['config\\staging'],
            'null byte' => ["staging\0"],
        ];
    }

    public function testLoadThrowsForInvalidAppEnvVariable(): void
    {
        putenv('APP_ENV=../staging');

        $this->expectException(EnvException::class);
        $this->expectExceptionMessage('The environment name `../staging` is not valid.');

        (new Environment())->load();
    }

    public function testLoadIgnoresModuleBootstrapConfig(): void
    {
        $envConfig = PROJECT_ROOT . DS . 'shared' . DS . 'config' . DS . 'env.php';
        $moduleConfig = PROJECT_ROOT . DS . 'modules' . DS . 'Test' . DS . 'config' . DS . 'env.php';
        $this->assertFileDoesNotExist($moduleConfig);

        try {
            $this->createFile($envConfig, "<?php\n\nreturn ['app_env' => 'testing'];\n");
            $this->createFile($moduleConfig, "<?php\n\nreturn ['app_env' => 'staging'];\n");
            $this->testRequest('/');

            $environment = new Environment();
            $environment->load();

            $this->assertSame('testing', $environment->getAppEnv());
        } finally {
            $this->removeFile($moduleConfig);
            $this->removeFile($envConfig);
        }
    }

    public function testLoadDoesNotReadBootstrapAgain(): void
    {
        putenv('APP_ENV=testing');

        $environment = new Environment();
        $environment->load();
        $context = App::getContext();

        try {
            App::setContext(new AppContext(PROJECT_ROOT . DS . 'cron-command-tests-empty', $context->getContainer(), $context->getType()));

            $environment->load();

            $this->assertSame('testing', $environment->getAppEnv());
        } finally {
            App::setContext($context);
        }
    }

    public function testEnvironmentGetValue(): void
    {
        $this->assertNull($this->env->getValue('NON_EXISTING_KEY'));

        $this->assertNotNull($this->env->getValue('APP_KEY'));

        $this->assertEquals('TRUE', $this->env->getValue('DEBUG'));

        $this->assertEquals('XYZ1234567890ABCDEFG123456789HIGKLMNOPQRSTUVWXYZ0123456789abcdefgh', $this->env->getValue('APP_KEY'));
    }

    public function testEnvironmentGetBool(): void
    {
        $this->setEnvValues([
            'FLAG_TRUE' => 'true',
            'FLAG_UPPER' => 'TRUE',
            'FLAG_ONE' => '1',
            'FLAG_ON' => 'on',
            'FLAG_YES' => 'yes',
            'FLAG_FALSE' => 'false',
            'FLAG_ZERO' => '0',
            'FLAG_OFF' => 'off',
            'FLAG_NO' => 'no',
            'FLAG_UNKNOWN' => 'maybe',
        ]);

        foreach (['FLAG_TRUE', 'FLAG_UPPER', 'FLAG_ONE', 'FLAG_ON', 'FLAG_YES'] as $key) {
            $this->assertTrue($this->env->getBool($key), $key);
        }

        foreach (['FLAG_FALSE', 'FLAG_ZERO', 'FLAG_OFF', 'FLAG_NO', 'FLAG_UNKNOWN'] as $key) {
            $this->assertFalse($this->env->getBool($key, true), $key);
        }
    }

    public function testEnvironmentGetBoolUsesDefaultForEmptyValue(): void
    {
        $this->setEnvValues(['FLAG_EMPTY' => '']);

        $this->assertTrue($this->env->getBool('FLAG_EMPTY', true));
        $this->assertFalse($this->env->getBool('FLAG_EMPTY'));
    }

    public function testEnvironmentGetBoolUsesDefaultForMissingKey(): void
    {
        $this->assertFalse($this->env->getBool('NON_EXISTING_KEY'));
        $this->assertTrue($this->env->getBool('NON_EXISTING_KEY', true));
    }

    public function testEnvironmentGetBoolReadsTheTestEnvFile(): void
    {
        $this->assertTrue($this->env->getBool('DEBUG'));
    }

    public function testEnvironmentGetInt(): void
    {
        $this->setEnvValues(['MAIL_PORT' => '587', 'NEGATIVE' => '-5', 'ZERO' => '0']);

        $this->assertSame(587, $this->env->getInt('MAIL_PORT'));
        $this->assertSame(-5, $this->env->getInt('NEGATIVE'));
        $this->assertSame(0, $this->env->getInt('ZERO', 9));
    }

    public function testEnvironmentGetIntUsesDefaultForMissingKey(): void
    {
        $this->assertSame(0, $this->env->getInt('NON_EXISTING_KEY'));
        $this->assertSame(25, $this->env->getInt('NON_EXISTING_KEY', 25));
    }

    public function testEnvironmentGetIntUsesDefaultForEmptyValue(): void
    {
        $this->setEnvValues(['REDIS_PORT' => '']);

        $this->assertSame(6379, $this->env->getInt('REDIS_PORT', 6379));
        $this->assertSame(0, $this->env->getInt('REDIS_PORT'));
    }

    public function testEnvironmentGetBoolAndGetIntUseDefaultForNullValue(): void
    {
        $this->setEnvValues(['REDIS_PORT' => null, 'TWO_FA' => null]);

        $this->assertSame(6379, $this->env->getInt('REDIS_PORT', 6379));
        $this->assertSame(0, $this->env->getInt('REDIS_PORT'));
        $this->assertTrue($this->env->getBool('TWO_FA', true));
        $this->assertFalse($this->env->getBool('TWO_FA'));
    }

    public function testEnvironmentGetIntUsesDefaultForKeyWithoutValueInEnvFile(): void
    {
        $envFilePath = App::getBaseDir() . DS . '.env.testing';
        $originalContent = $this->fs->get($envFilePath);

        try {
            $this->fs->append($envFilePath, PHP_EOL . 'REDIS_PORT' . PHP_EOL);

            $this->setPrivateProperty($this->env, 'loaded', false);
            $this->env->load();

            $this->assertNull($this->env->getValue('REDIS_PORT'));
            $this->assertSame(6379, $this->env->getInt('REDIS_PORT', 6379));
        } finally {
            $this->fs->put($envFilePath, $originalContent);
        }
    }

    public function testEnvironmentGetValueKeepsTheEmptyValue(): void
    {
        $this->setEnvValues(['REDIS_PORT' => '']);

        $this->assertSame('', $this->env->getValue('REDIS_PORT', 'default'));
    }

    #[DataProvider('invalidIntProvider')]
    public function testEnvironmentGetIntThrowsForInvalidNumber(string $value): void
    {
        $this->setEnvValues(['MAIL_PORT' => $value]);

        $this->expectException(EnvException::class);
        $this->expectExceptionMessage('The environment variable `MAIL_PORT` has the value `' . $value . '`, which is not a whole number.');

        $this->env->getInt('MAIL_PORT');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidIntProvider(): array
    {
        return [
            'text' => ['abc'],
            'decimal' => ['1.5'],
        ];
    }

    public function testEnvironmentGetBoolAndGetIntThrowWhenNotLoaded(): void
    {
        $environment = new Environment();

        try {
            $environment->getBool('DEBUG');
            $this->fail('Expected EnvException');
        } catch (EnvException $e) {
            $this->assertStringContainsString('Environment not loaded', $e->getMessage());
        }

        $this->expectException(EnvException::class);
        $this->expectExceptionMessage('Environment not loaded');

        $environment->getInt('MAIL_PORT');
    }

    public function testEnvironmentHasKey(): void
    {
        $this->assertTrue($this->env->hasKey('APP_KEY'));

        $this->assertFalse($this->env->hasKey('NON_EXISTING_KEY'));
    }

    public function testEnvironmentGetRow(): void
    {
        $this->assertNull($this->env->getRow('NON_EXISTING_KEY'));

        $this->assertEquals('APP_KEY=XYZ1234567890ABCDEFG123456789HIGKLMNOPQRSTUVWXYZ0123456789abcdefgh', $this->env->getRow('APP_KEY'));
    }

    public function testEnvironmentIsTestingInTestEnv(): void
    {
        $this->assertTrue($this->env->isTesting());
        $this->assertFalse($this->env->isProduction());
        $this->assertFalse($this->env->isStaging());
        $this->assertFalse($this->env->isDevelopment());
        $this->assertFalse($this->env->isLocal());
    }

    public function testEnvironmentCheckMethodsWithDifferentEnvs(): void
    {
        $this->setPrivateProperty($this->env, 'appEnv', 'production');
        $this->assertTrue($this->env->isProduction());
        $this->assertFalse($this->env->isTesting());

        $this->setPrivateProperty($this->env, 'appEnv', 'staging');
        $this->assertTrue($this->env->isStaging());
        $this->assertFalse($this->env->isProduction());

        $this->setPrivateProperty($this->env, 'appEnv', 'development');
        $this->assertTrue($this->env->isDevelopment());
        $this->assertFalse($this->env->isProduction());

        $this->setPrivateProperty($this->env, 'appEnv', 'local');
        $this->assertTrue($this->env->isLocal());
        $this->assertFalse($this->env->isProduction());

        $this->setPrivateProperty($this->env, 'appEnv', 'testing');
    }

    public function testEnvironmentAddAndUpdateRow(): void
    {
        $envFilePath = App::getBaseDir() . DS . '.env.testing';
        $originalContent = $this->fs->get($envFilePath);

        $this->assertNull($this->env->getValue('SOMETHING'));

        $this->env->updateRow('SOMETHING', 'Something');

        $this->assertEquals('Something', $this->env->getValue('SOMETHING'));

        $this->env->updateRow('SOMETHING', 'Something_else');

        $this->assertEquals('Something_else', $this->env->getValue('SOMETHING'));

        $this->fs->put($envFilePath, $originalContent);
    }

    public function testEnvironmentGetValueThrowsWhenNotLoaded(): void
    {
        $this->expectException(EnvException::class);
        $this->expectExceptionMessage('Environment not loaded');

        (new Environment())->getValue('APP_KEY');
    }

    public function testEnvironmentUpdateRowThrowsWhenImmutable(): void
    {
        $this->expectException(EnvException::class);
        $this->expectExceptionMessage('The environment is immutable');

        (new Environment())->updateRow('SOMETHING', 'Something');
    }

    public function testEnvironmentUpdateRowThrowsWhenNotLoaded(): void
    {
        $this->expectException(EnvException::class);
        $this->expectExceptionMessage('Environment not loaded');

        (new Environment())->setMutable(true)->updateRow('SOMETHING', 'Something');
    }

    /**
     * @param array<int, string> $expectedRows
     */
    #[DataProvider('updateRowProvider')]
    public function testEnvironmentUpdateRowUpdatesTheRow(string $row, string $key, string $value, array $expectedRows, string $valueAfterReload): void
    {
        $envFilePath = App::getBaseDir() . DS . '.env.testing';
        $originalContent = $this->fs->get($envFilePath);

        try {
            $this->fs->append($envFilePath, PHP_EOL . $row . PHP_EOL . 'OTHER_KEY=other' . PHP_EOL);

            $this->setPrivateProperty($this->env, 'loaded', false);
            $this->env->load();

            $this->env->updateRow($key, $value);

            $this->assertSame($value, $this->env->getValue($key));

            $lines = preg_split('/\R/', (string) $this->fs->get($envFilePath));

            foreach ($expectedRows as $expected) {
                $this->assertContains($expected, $lines);
            }

            $this->assertContains('OTHER_KEY=other', $lines);
            $this->assertCount(1, preg_grep('/^' . preg_quote($key, '/') . '\b/', $lines));

            $this->setPrivateProperty($this->env, 'loaded', false);
            $this->env->load();

            $this->assertSame($valueAfterReload, $this->env->getValue($key));
            $this->assertSame('other', $this->env->getValue('OTHER_KEY'));
        } finally {
            $this->fs->put($envFilePath, $originalContent);
        }
    }

    /**
     * @return array<string, array{string, string, string, array<int, string>, string}>
     */
    public static function updateRowProvider(): array
    {
        return [
            'plain value' => ['MAIL_HOST=localhost', 'MAIL_HOST', 'smtp.test', ['MAIL_HOST=smtp.test'], 'smtp.test'],
            'value with comment' => ['MAIL_HOST=localhost # local only', 'MAIL_HOST', 'smtp.test', ['MAIL_HOST=smtp.test # local only'], 'smtp.test'],
            'value with hash' => ['MAIL_HOST=localhost#local', 'MAIL_HOST', 'smtp.test', ['MAIL_HOST=smtp.test#local'], 'smtp.test'],
            'empty value' => ['APP_NAME=', 'APP_NAME', 'Quantum', ['APP_NAME=Quantum'], 'Quantum'],
            'quoted value' => ['APP_NAME="My App"', 'APP_NAME', 'Quantum', ['APP_NAME=Quantum'], 'Quantum'],
            'single quoted value' => ["APP_NAME='My App'", 'APP_NAME', 'Quantum', ['APP_NAME=Quantum'], 'Quantum'],
            'empty quoted value' => ['APP_NAME=""', 'APP_NAME', 'Quantum', ['APP_NAME=Quantum'], 'Quantum'],
            'key without value' => ['FEATURE_X', 'FEATURE_X', 'on', ['FEATURE_X=on'], 'on'],
            'multi-line value' => ["PRIVATE_KEY=\"-----BEGIN\nabc\n-----END\"", 'PRIVATE_KEY', 'x', ['PRIVATE_KEY=x'], 'x'],            'value with dollar and backslash' => ['BASIC_AUTH_PWD=old', 'BASIC_AUTH_PWD', 'pa$1ss\0', ['BASIC_AUTH_PWD=pa$1ss\0'], 'pa$1ss\0'],
            'escaped quote is left as it is' => ['APP_NAME="Say \"hi\""', 'APP_NAME', 'Quantum', ['APP_NAME="Say \"hi\""'], 'Say "hi"'],
        ];
    }

    public function testEnvironmentUpdateRowUpdatesARowItWroteWithoutAValue(): void
    {
        $envFilePath = App::getBaseDir() . DS . '.env.testing';
        $originalContent = $this->fs->get($envFilePath);

        try {
            $this->env->updateRow('FEATURE_X', null);
            $this->env->updateRow('FEATURE_X', 'on');

            $lines = preg_split('/\R/', (string) $this->fs->get($envFilePath));

            $this->assertContains('FEATURE_X=on', $lines);
            $this->assertCount(1, preg_grep('/^FEATURE_X\b/', $lines));

            $this->setPrivateProperty($this->env, 'loaded', false);
            $this->env->load();

            $this->assertSame('on', $this->env->getValue('FEATURE_X'));
        } finally {
            $this->fs->put($envFilePath, $originalContent);
        }
    }

    public function testEnvironmentUpdateRowKeepsTheFileWhenTheRowCannotBeReplaced(): void
    {
        $envFilePath = App::getBaseDir() . DS . '.env.testing';
        $originalContent = $this->fs->get($envFilePath);
        $jit = ini_get('pcre.jit');
        $backtrackLimit = ini_get('pcre.backtrack_limit');

        try {
            ini_set('pcre.jit', '0');
            ini_set('pcre.backtrack_limit', '1');

            $this->expectException(EnvException::class);

            $this->env->updateRow('APP_KEY', 'Something');
        } finally {
            ini_set('pcre.jit', (string) $jit);
            ini_set('pcre.backtrack_limit', (string) $backtrackLimit);

            $contentAfter = $this->fs->get($envFilePath);
            $this->fs->put($envFilePath, $originalContent);

            $this->assertSame($originalContent, $contentAfter);
        }
    }

    public function testEnvironmentUpdateRowThrowsWhenEnvFileCannotBeRead(): void
    {
        $this->setPrivateProperty($this->env, 'appEnv', 'missing');

        set_error_handler(static fn (): bool => true, E_WARNING);

        try {
            $this->expectException(EnvException::class);
            $this->expectExceptionMessage('.env.missing');

            $this->env->updateRow('APP_KEY', 'Something');
        } finally {
            restore_error_handler();
            $this->setPrivateProperty($this->env, 'appEnv', 'testing');
        }
    }

    /**
     * @param array<string, string|null> $values
     */
    private function setEnvValues(array $values): void
    {
        $content = $this->getPrivateProperty($this->env, 'envContent');

        $this->setPrivateProperty($this->env, 'envContent', array_merge($content, $values));
    }
}
