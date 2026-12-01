<?php

use App\Models\User;
use App\Notifications\SchoolWorkflowNotification;
use App\Notifications\StaffInternalAccountCreatedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('users can view only their notifications and opening one marks it read', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $user->notify(new SchoolWorkflowNotification('Fee update', 'A fee update is available.', '/fees'));
    $otherUser->notify(new SchoolWorkflowNotification('Private update', 'Not for this user.', '/dashboard'));
    $userNotification = $user->notifications()->firstOrFail();
    $otherNotification = $otherUser->notifications()->firstOrFail();

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Notifications/Index')
            ->where('unreadCount', 1)
            ->has('notifications.data', 1)
            ->where('notifications.data.0.title', 'Fee update')
            ->where('notifications.data.0.url', '/fees'));

    $this->actingAs($user)->post(route('notifications.open', $otherNotification->id))
        ->assertNotFound();

    $this->actingAs($user)->post(route('notifications.open', $userNotification->id))
        ->assertRedirect('/fees');

    expect($userNotification->fresh()->read_at)->not->toBeNull()
        ->and($otherNotification->fresh()->read_at)->toBeNull();
});

test('marking notifications as read affects only the authenticated user', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $user->notify(new SchoolWorkflowNotification('First update', 'First.', '/dashboard'));
    $user->notify(new SchoolWorkflowNotification('Second update', 'Second.', '/dashboard'));
    $otherUser->notify(new SchoolWorkflowNotification('Other update', 'Other.', '/dashboard'));

    $this->actingAs($user)->post(route('notifications.read-all'))
        ->assertRedirect()
        ->assertSessionHas('status', 'All notifications marked as read.');

    expect($user->unreadNotifications()->count())->toBe(0)
        ->and($otherUser->unreadNotifications()->count())->toBe(1);
});

test('the notification center includes staff identity details without exposing credentials', function () {
    $user = User::factory()->create();
    $user->notify(new StaffInternalAccountCreatedNotification('alex.teacher@school.test'));

    $this->actingAs($user)->get(route('notifications.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('notifications.data.0.title', 'Your school sign-in is ready')
            ->where('notifications.data.0.body', 'Use this internal address to sign in. Set a new password the first time you sign in. Internal address: alex.teacher@school.test'));
});
