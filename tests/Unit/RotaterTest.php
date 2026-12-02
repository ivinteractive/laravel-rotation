<?php

namespace IvInteractive\Rotation\Tests\Unit;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use IvInteractive\Rotation\Tests\Resources\User;
use IvInteractive\Rotation\Tests\TestCase;

class RotaterTest extends TestCase
{
    use DatabaseMigrations;

    private $rotater;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rotater = $this->makeRotater();
    }

    public function test_rotater_table()
    {
        $this->assertSame('users', $this->rotater->getTable());
    }

    public function test_rotater_primary_key()
    {
        $this->assertSame('id', $this->rotater->getPrimaryKey());
    }

    public function test_rotater_column()
    {
        $this->assertSame('dob', $this->rotater->getColumn());
    }

    public function test_does_not_reencrypt_twice()
    {
        $oldEncrypter = $this->rotater->getOldEncrypter();

        $user = User::factory()->create([
            'dob' => $oldEncrypter->encrypt('2000-01-01'),
        ]);

        $reencrypted = $this->rotater->reencrypt($user->dob);
        $rereencrypted = $this->rotater->reencrypt($reencrypted);

        $this->assertSame($reencrypted, $rereencrypted);
    }

    public function test_throws_decrypt_exception()
    {
        $this->expectException(DecryptException::class);

        $user = User::factory()->create([
            'dob' => '2000-01-01',
        ]);

        $this->rotater->reencrypt($user->dob);
    }

    public function test_batch_connection_configuration()
    {
        $connection = 'other-connection';

        config(['rotation.connection' => $connection]);

        $batch = $this->rotater->makeBatch();

        $this->assertSame($connection, $batch->options['connection']);
    }

    public function test_batch_queue_configuration()
    {
        $queue = 'other-queue';

        config(['rotation.queue' => $queue]);

        $batch = $this->rotater->makeBatch();

        $this->assertSame($queue, $batch->options['queue']);
    }
}
