<?php

namespace IvInteractive\Rotation\Tests\Feature;

use Illuminate\Bus\PendingBatch;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Str;
use IvInteractive\Rotation\Tests\Resources\User;
use IvInteractive\Rotation\Tests\TestCase;

class RotationCommandTest extends TestCase
{
    use DatabaseMigrations;

    public const COUNT = 5;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->count(static::COUNT)->create();

        config(['rotation.columns' => ['users.id.dob']]);
        touch(app()->environmentFilePath());
    }

    public function test_batch_dispatched()
    {
        Bus::fake();

        $this->artisan('rotation:run', ['--force' => true]);

        Bus::assertBatched(function (PendingBatch $batch) {
            return Str::startsWith($batch->name, 'reencryption_') &&
                   $batch->jobs->count() === ((int) ceil(static::COUNT / config('rotation.chunk_size')));
        });
    }

    public function test_batch_dispatched_separate_jobs()
    {
        config(['rotation.chunk_size' => 1]);

        Bus::fake();

        $this->artisan('rotation:run', ['--force' => true]);

        Bus::assertBatched(function (PendingBatch $batch) {
            return Str::startsWith($batch->name, 'reencryption_') &&
                   $batch->jobs->count() === static::COUNT;
        });
    }

    public function test_cancel_command()
    {
        $this->artisan('rotation:run')
            ->expectsConfirmation('Do you wish to continue?', 'no')
            ->assertExitCode(1);
    }

    public function test_fail_to_set_key()
    {
        unlink(app()->environmentFilePath());

        $this->artisan('rotation:run', ['--force' => true])
            ->assertExitCode(1);
    }

    public function test_sets_old_key()
    {
        $this->artisan('rotation:run', ['--force' => true]);
        $this->assertStringContainsString('OLD_KEY='.$this->environmentKey, file_get_contents(app()->environmentFilePath()));
    }

    public function test_sets_maintenance_mode_secret()
    {
        if ($this->laravelVersion() < 9) {
            $this->markTestSkipped(
                'The `expectsOutputToContain` method is not available.'
            );
        }
        config(['rotation.maintenance-secret' => true]);
        $this->artisan('rotation:run', ['--force' => true])
            ->expectsOutputToContain('to view the site while it is in maintenance mode.');
    }
}
