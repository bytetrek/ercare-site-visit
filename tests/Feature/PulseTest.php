<?php

use App\Models\Inspection;
use App\Models\Location;
use App\Models\User;
use App\Notifications\ReportSubmitted;

test('a pulse URL without a signature is refused', function () {
    $user = User::factory()->create();

    $this->get('/pulse?user='.$user->id)->assertForbidden();
});

test('a pulse URL stops working after 15 minutes', function () {
    $user = User::factory()->create();
    $url = $user->pulseUrl();

    $this->get($url)->assertOk();

    $this->travel(16)->minutes();

    $this->get($url)->assertForbidden();
});

test('an inactive user gets a 404', function () {
    $user = User::factory()->inactive()->create();

    $this->get($user->pulseUrl())->assertNotFound();
});

test('the answer has only the facilities the user can see, and the unread count', function () {
    $manager = User::factory()->create();
    $visibleLocation = Location::factory()->create();
    $hiddenLocation = Location::factory()->create();
    $manager->setFacilityAccess($visibleLocation, true, false);

    $manager->notify(new ReportSubmitted(Inspection::factory()->closed()->create()));

    $response = $this->get($manager->pulseUrl());

    $response->assertOk();
    $response->assertJsonCount(1, 'facilities');
    $response->assertJsonPath('facilities.'.$visibleLocation->id, $visibleLocation->refresh()->updated_at->getTimestampMs());
    $response->assertJsonMissingPath('facilities.'.$hiddenLocation->id);
    $response->assertJsonPath('unread', 1);
});

test('the pulse sets no cookie and is never cached', function () {
    $user = User::factory()->create();

    $response = $this->get($user->pulseUrl());

    expect($response->headers->getCookies())->toBeEmpty();
    expect($response->headers->get('Cache-Control'))->toContain('no-store');
});
