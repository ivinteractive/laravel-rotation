<?php

namespace IvInteractive\Rotation\Tests;

use Illuminate\Encryption\Encrypter;
use IvInteractive\Rotation\Rotater;
use IvInteractive\Rotation\RotationServiceProvider;
use IvInteractive\Rotation\Tests\Resources\TestingServiceProvider;

abstract class TestCase extends \Orchestra\Testbench\TestCase
{
    protected $environmentKey;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setEnvironmentKey(env('APP_KEY'));
    }

    protected function tearDown(): void
    {
        $this->artisan('config:clear');
        $this->resetCipher();
        parent::tearDown();
    }

    protected function setEnvironmentKey(string $applicationKey): void
    {
        $this->environmentKey = $applicationKey;
        file_put_contents(app()->environmentFilePath(), 'APP_KEY='.$this->environmentKey.PHP_EOL);
    }

    /**
     * @param int          $keyCount
     * @param bool         $quoted
     * @return list<string>
     */
    protected function setPreviousKeys(int $keyCount, bool $quoted=true): array
    {
        $path = app()->environmentFilePath();

        $keys = [];

        for ($i=0; $i<$keyCount; $i++) {
            $keys[] = 'base64:' . base64_encode(Encrypter::generateKey('AES-256-GCM'));
        }

        $contents = file_get_contents($path);
        $imploded = implode(',', $keys);

        $line = 'APP_PREVIOUS_KEYS=' . ($quoted ? '"'.$imploded.'"' : $imploded);

        file_put_contents($path, $contents . PHP_EOL . $line . PHP_EOL);

        return $keys;
    }

    protected function resetCipher()
    {
        $configPath = app()->configPath('app.php');
        $contents = file_get_contents($configPath);

        file_put_contents($configPath, preg_replace(
            '/\'cipher\'(\s*)\=\>(\s*)\'(.*)\'/',
            '\'cipher\' => \'AES-256-CBC\'',
            $contents,
        ));
    }

    protected function getPackageProviders($app)
    {
        return [
            TestingServiceProvider::class,
            RotationServiceProvider::class,
        ];
    }

    protected function makeRotater(bool $setColumnIdentifier = true): Rotater
    {
        $oldKey = Encrypter::generateKey(config('rotation.cipher.old', config('app.cipher')));
        $newKey = Encrypter::generateKey(config('rotation.cipher.new', config('app.cipher')));

        $rotater = new Rotater('base64:'.base64_encode($oldKey), 'base64:'.base64_encode($newKey));

        if ($setColumnIdentifier) {
            $rotater->setColumnIdentifier('users.id.dob');
        }

        return $rotater;
    }

    protected function makeEncrypter($key, string $config = 'app.cipher')
    {
        return new Encrypter($key, config($config));
    }

    protected function laravelVersion(): int
    {
        return (int) explode('.', app()->version())[0];
    }
}
