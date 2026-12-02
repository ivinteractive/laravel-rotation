<?php

namespace IvInteractive\Rotation\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use IvInteractive\Rotation\Jobs\ReencryptionJob;
use IvInteractive\Rotation\Tests\Resources\User;
use IvInteractive\Rotation\Tests\TestCase;

class ReencryptionTest extends TestCase
{
    use DatabaseMigrations;

    protected $rotater;

    protected $user;

    protected $userObj;

    protected $dob;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dob = '1980-03-04';

        $this->rotater = $this->makeRotater();

        $oldEncrypter = $this->makeEncrypter(($this->rotater->getOldEncrypter())->getKey());

        $this->user = User::factory()->create();
        $this->user->update(['dob' => $oldEncrypter->encrypt($this->dob)]);

        $this->userObj = app('db')->table('users')->where('id', $this->user->id)->first();
    }

    public function test_reencryption_database_record()
    {
        $this->rotater->rotateRecord($this->userObj);
        $encrypter = $this->makeEncrypter(($this->rotater->getNewEncrypter())->getKey());

        $user = $this->user->fresh();

        $this->assertSame($this->dob, $encrypter->decrypt($user->dob));
    }

    public function test_reencryption_through_job()
    {
        $oldKey = $this->rotater->getOldEncrypter()->getKey();
        $newKey = $this->rotater->getNewEncrypter()->getKey();

        config([
            'rotation.old_key' => 'base64:'.base64_encode($oldKey),
            'app.key' => 'base64:'.base64_encode($newKey),
        ]);

        $encrypter = $this->makeEncrypter(($this->rotater->getNewEncrypter())->getKey());

        dispatch(new ReencryptionJob('users.id.dob', [$this->user->id]));

        $user = $this->user->fresh();

        $this->assertSame($this->dob, $encrypter->decrypt($user->dob));
    }
}
