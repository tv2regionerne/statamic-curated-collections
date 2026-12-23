<?php

use Illuminate\Support\Facades\Log;
use Statamic\Facades\Role;
use Statamic\Facades\User;
use Tv2regionerne\StatamicCuratedCollection\Models\CuratedCollection;

it('allows general viewers to list entries without granting write access', function () {
    CuratedCollection::factory()->create(['handle' => 'front']);
    $role = Role::make()->handle('reader')->permissions(['access cp', 'view curated-collections']);
    $role->save();
    $user = User::make()->save();
    $user->assignRole($role);

    $url = cp_route('curated-collections.api.entries.entries.index', ['front']);
    $this->actingAs($user)->getJson($url)->assertOk()->assertJsonCount(0, 'data');
    $this->postJson($url)->assertForbidden();
});

it('only warns about missing control panel permissions while observing', function () {
    config(['curated-collections.observe_entry_permissions' => true]);
    CuratedCollection::factory()->create(['handle' => 'front']);
    $role = Role::make()->handle('reader')->permissions(['access cp', 'view curated-collections']);
    $role->save();
    $user = User::make()->save();
    $user->assignRole($role);
    $url = cp_route('curated-collections.api.entries.entries.index', ['front']);
    Log::spy();

    $this->actingAs($user)->getJson($url)->assertOk();
    Log::shouldNotHaveReceived('warning');
    $this->postJson($url)->assertUnprocessable()->assertJsonValidationErrors('entry.0');
    Log::shouldHaveReceived('warning')->once();
});

it('checks entry permissions before validating a control panel submission', function () {
    $collection = CuratedCollection::factory()->create(['handle' => 'front']);
    $role = Role::make()->handle('reader')->permissions(['access cp', 'view curated-collection front entries']);
    $role->save();
    $user = User::make()->save();
    $user->assignRole($role);
    $url = cp_route('curated-collections.api.entries.entries.store', [$collection->handle]);

    $this->actingAs($user)->postJson($url)->assertForbidden();
    $user->makeSuper();
    $this->postJson($url)
        ->assertUnprocessable()->assertJsonValidationErrors('entry.0');
});
