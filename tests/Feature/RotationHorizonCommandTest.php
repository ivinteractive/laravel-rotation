<?php

namespace IvInteractive\Rotation\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Bus;
use IvInteractive\Rotation\RotationServiceProvider;
use IvInteractive\Rotation\Tests\Resources\TestingServiceProvider;
use IvInteractive\Rotation\Tests\Resources\User;
use IvInteractive\Rotation\Tests\TestCase;
use Laravel\Horizon\HorizonApplicationServiceProvider;
use Laravel\Horizon\HorizonServiceProvider;

class RotationHorizonCommandTest extends TestCase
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

    public function test_restart_horizon()
    {
        Bus::fake();

        $this->artisan('rotation:run', ['--force' => true, '--horizon' => true])
            ->assertExitCode(0);
    }

    protected function getPackageProviders($app)
    {
        return [
            HorizonServiceProvider::class,
            HorizonApplicationServiceProvider::class,
            TestingServiceProvider::class,
            RotationServiceProvider::class,
        ];
    }
}
