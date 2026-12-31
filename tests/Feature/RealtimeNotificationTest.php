<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RealtimeNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::set('broadcasting.default', 'pusher');
        Config::set('broadcasting.connections.pusher.key', 'test-key');
        Config::set('broadcasting.connections.pusher.secret', 'test-secret');
        Config::set('broadcasting.connections.pusher.app_id', 'test-app');
        require base_path('routes/channels.php');
    }

    public function test_user_can_authorize_only_their_own_private_notification_channel(): void
    {
        $user = new User;
        $user->id = 10;
        $user->uuid = (string) Str::uuid();
        Sanctum::actingAs($user, ['guard:user']);

        $callback = Broadcast::connection()->getChannels()->get('App.Models.User.{id}');
        $this->assertTrue($callback($user, $user->uuid));

        $this->postJson('/broadcasting/auth', [
            'socket_id' => '123.456',
            'channel_name' => 'private-App.Models.User.'.$user->uuid,
        ])->assertOk()->assertJsonStructure(['auth']);

        $this->postJson('/broadcasting/auth', [
            'socket_id' => '123.456',
            'channel_name' => 'private-App.Models.User.'.Str::uuid(),
        ])->assertForbidden();
    }

    public function test_guest_cannot_authorize_a_private_notification_channel(): void
    {
        $this->postJson('/broadcasting/auth', [
            'socket_id' => '123.456',
            'channel_name' => 'private-App.Models.User.'.Str::uuid(),
        ])->assertUnauthorized();
    }

    public function test_existing_system_notification_broadcasts_the_same_business_payload(): void
    {
        $notification = new SystemNotification(
            'Task status changed',
            'The task is now completed.',
            '/tasks/example',
            'task_status_changed',
            ['task_id' => 25]
        );

        $this->assertSame(['database', 'broadcast', 'mail'], $notification->via(new User));
        $this->assertSame('notifications', $notification->queue);
        $this->assertTrue($notification->afterCommit);
        $payload = $notification->toBroadcast(new User)->data;
        $this->assertSame('Task status changed', $payload['title']);
        $this->assertSame('task_status_changed', $payload['type']);
        $this->assertSame(['task_id' => 25], $payload['extra']);
    }

    public function test_reverb_is_installed_and_origins_are_not_wildcarded(): void
    {
        $this->assertTrue(class_exists(\Laravel\Reverb\Reverb::class));
        $this->assertContains('reverb', array_keys(config('broadcasting.connections')));
        $this->assertNotContains('*', config('reverb.apps.apps.0.allowed_origins'));
    }
}
