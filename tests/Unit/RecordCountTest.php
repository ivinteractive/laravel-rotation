<?php

namespace IvInteractive\Rotation\Tests\Unit;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use IvInteractive\Rotation\Exceptions\CouldNotParseIdentifierException;
use IvInteractive\Rotation\Tests\Resources\User;
use IvInteractive\Rotation\Tests\TestCase;

class RecordCountTest extends TestCase
{
    use DatabaseMigrations;

    private $rotater;

    public const COUNT = 10;

    protected function setUp(): void
    {
        parent::setUp();
        $this->rotater = $this->makeRotater();

        User::factory()->count(static::COUNT)->create();
    }

    public function test_record_count()
    {
        $this->assertSame(static::COUNT, $this->rotater->getCount());
    }

    public function test_record_count_after_change()
    {
        $this->rotater->setColumnIdentifier('users.id.name');
        $this->rotater->setColumnIdentifier('users.id.dob');

        $this->assertSame(static::COUNT, $this->rotater->getCount());
    }

    public function test_record_count_non_null()
    {
        $toEncrypt = 5;

        app('db')->table('users')
            ->take($toEncrypt)
            ->update([
                'dob' => null,
            ]);

        $this->assertSame((static::COUNT - $toEncrypt), $this->rotater->getCount());
    }

    public function test_record_count_not_set()
    {
        $this->expectException(CouldNotParseIdentifierException::class);

        $rotater = $this->makeRotater(false);
        $rotater->getCount();
    }

    public function test_record_count_not_parseable()
    {
        $this->expectException(CouldNotParseIdentifierException::class);

        $this->rotater->setColumnIdentifier('users..name');
        $this->rotater->setColumnIdentifier('.id.dob');

        $rotater = $this->makeRotater(false);
        $rotater->getCount();
    }
}
