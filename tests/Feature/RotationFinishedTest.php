<?php

namespace IvInteractive\Rotation\Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use IvInteractive\Rotation\Events\ReencryptionFinished;
use IvInteractive\Rotation\Listeners\SendFinishedNotification;
use IvInteractive\Rotation\Notifications\Notifiable;
use IvInteractive\Rotation\Notifications\ReencryptionFinishedNotification;
use IvInteractive\Rotation\Tests\Resources\User;
use IvInteractive\Rotation\Tests\TestCase;

class RotationFinishedTest extends TestCase
{
    use DatabaseMigrations;

    public const EMAIL_ADDRESS = 'jane.doe@example.org';

    public const SLACK_WEBHOOK_URL = 'https://hooks.slack.com/services/01234/4567/890';

    protected $rotater;

    protected $batch;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
        config(['rotation.columns' => ['users.id.dob']]);
        config(['rotation.notification.recipient.mail' => static::EMAIL_ADDRESS]);
        config(['rotation.notification.recipient.slack' => static::SLACK_WEBHOOK_URL]);
        touch(app()->environmentFilePath());

        User::factory()->count(5)->create();

        $this->rotater = $this->makeRotater();
        $this->rotater->setColumnIdentifier('users.id.dob');
        $this->batch = $this->rotater->makeBatch();
        $this->rotater->rotate($this->batch);
    }

    public function test_notification_sent_via_mail()
    {
        Notification::fake();

        config(['rotation.notification.channels' => ['mail']]);

        $this->handleEvent();

        Notification::assertSentTo(
            new Notifiable,
            ReencryptionFinishedNotification::class,
            function ($notification, $channels, $notifiable) {
                return $notifiable->routeNotificationForMail() === static::EMAIL_ADDRESS;
            }
        );
    }

    public function test_notification_sent_via_slack()
    {
        Notification::fake();

        config(['rotation.notification.channels' => ['slack']]);

        $this->handleEvent();

        Notification::assertSentTo(
            new Notifiable,
            ReencryptionFinishedNotification::class,
            function ($notification, $channels, $notifiable) {
                return $notifiable->routeNotificationForSlack() === static::SLACK_WEBHOOK_URL;
            }
        );
    }

    public function test_event_dispatched()
    {
        Event::fake();

        config(['rotation.notification.channels' => ['slack']]);

        $batch = $this->batch->dispatch();
        $this->rotater::finish($batch);

        Event::assertDispatched(ReencryptionFinished::class);
    }

    public function test_does_not_remove_old_key()
    {
        file_put_contents(app()->environmentFilePath(), 'OLD_KEY=base64:testing');

        $batch = $this->batch->dispatch();
        $this->rotater::finish($batch);
        $this->assertStringContainsString('OLD_KEY=', file_get_contents(app()->environmentFilePath()));
    }

    public function test_does_remove_old_key()
    {
        config(['rotation.remove_old_key' => true]);
        file_put_contents(app()->environmentFilePath(), 'OLD_KEY=base64:testing');

        $batch = $this->batch->dispatch();
        $this->rotater::finish($batch);
        $this->assertStringNotContainsString('OLD_KEY=', file_get_contents(app()->environmentFilePath()));
    }

    public function test_does_update_cipher()
    {
        config([
            'rotation.remove_old_key' => true,
            'app.cipher' => 'AES-128-CBC',
            'rotation.cipher' => [
                'old' => 'AES-128-CBC',
                'new' => 'AES-256-GCM',
            ],
        ]);
        file_put_contents(app()->environmentFilePath(), 'OLD_KEY=base64:testing');

        $batch = $this->batch->dispatch();
        $this->rotater::finish($batch);
        $this->assertStringContainsString("'cipher' => 'AES-256-GCM'", file_get_contents(app()->configPath('app.php')));
    }

    public function handleEvent()
    {
        $batch = $this->batch->dispatch();
        $this->rotater::finish($batch);

        $event = new ReencryptionFinished($batch->toArray());
        (new SendFinishedNotification)->handle($event);
    }
}
