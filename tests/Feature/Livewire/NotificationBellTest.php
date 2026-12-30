<?php

use App\Livewire\NotificationBell;
use App\Models\Inspection;
use App\Models\User;
use App\Notifications\ReportSubmitted;
use Livewire\Livewire;

test('the bell shows the unread count and the notification', function () {
    $director = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->closed()->create();

    $director->notify(new ReportSubmitted($inspection));

    Livewire::actingAs($director)
        ->test(NotificationBell::class)
        ->assertViewHas('unreadCount', 1)
        ->assertSee($inspection->location->name);
});

test('opening a notification marks it as read and opens the report', function () {
    $director = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->closed()->create();

    $director->notify(new ReportSubmitted($inspection));
    $notification = $director->notifications()->sole();

    Livewire::actingAs($director)
        ->test(NotificationBell::class)
        ->call('openNotification', $notification->id)
        ->assertRedirect(route('inspections.show', $inspection));

    expect($director->unreadNotifications()->count())->toBe(0);
});

test("a user cannot open someone else's notification", function () {
    $director = User::factory()->regionalDirector()->create();
    $otherUser = User::factory()->regionalDirector()->create();
    $inspection = Inspection::factory()->closed()->create();

    $director->notify(new ReportSubmitted($inspection));
    $notification = $director->notifications()->sole();

    Livewire::actingAs($otherUser)
        ->test(NotificationBell::class)
        ->call('openNotification', $notification->id)
        ->assertNotFound();

    expect($director->unreadNotifications()->count())->toBe(1);
});

test('mark all as read clears the unread count', function () {
    $director = User::factory()->regionalDirector()->create();

    $director->notify(new ReportSubmitted(Inspection::factory()->closed()->create()));
    $director->notify(new ReportSubmitted(Inspection::factory()->closed()->create()));

    Livewire::actingAs($director)
        ->test(NotificationBell::class)
        ->assertViewHas('unreadCount', 2)
        ->call('markAllAsRead')
        ->assertViewHas('unreadCount', 0);

    expect($director->unreadNotifications()->count())->toBe(0);
});
