<?php

use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Statamic\Facades\Role;
use Statamic\Facades\User;
use Tv2regionerne\StatamicCuratedCollection\Events\CuratedCollectionUpdatedEvent;
use Tv2regionerne\StatamicCuratedCollection\Http\Controllers\Api\CuratedCollectionEntriesController;
use Tv2regionerne\StatamicCuratedCollection\Models\CuratedCollection;
use Tv2regionerne\StatamicCuratedCollection\Models\CuratedCollectionEntry;

beforeEach(function () {
    Route::setRoutes(new RouteCollection);
    Route::controller(CuratedCollectionEntriesController::class)->prefix('lists/{id}/entries')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::post('reorder', 'reorder');
        Route::patch('{entry}', 'update');
        Route::delete('{entry}', 'destroy');
        Route::delete('/', 'destroyAll');
    });

    $this->collection = CuratedCollection::factory()->create(['handle' => 'front']);
    $this->entry = CuratedCollectionEntry::factory()->create([
        'curated_collection_id' => $this->collection->id,
        'entry_id' => Str::uuid()->toString(),
    ]);
    $this->user = User::make()->save();
    $this->actingAs($this->user);
});

it('returns 403 without the collection entry permission', function (string $method, string $suffix) {
    $url = '/lists/front/entries'.str_replace('{entry}', $this->entry->id, $suffix);
    $this->json($method, $url)->assertForbidden();
    $this->assertModelExists($this->entry);
})->with([
    ['GET', ''], ['POST', ''], ['POST', '/reorder'],
    ['PATCH', '/{entry}'], ['DELETE', '/{entry}'], ['DELETE', ''],
]);

it('logs a denied delete and allows it only while observing permissions', function () {
    config(['curated-collections.observe_entry_permissions' => true]);
    Event::fake([CuratedCollectionUpdatedEvent::class]);
    Log::spy();

    $this->deleteJson('/lists/front/entries')->assertOk();
    $this->assertModelMissing($this->entry);
    Log::shouldHaveReceived('warning')->once()->with(
        'Curated collection entry permission denied in observation mode',
        [
            'user_id' => $this->user->getAuthIdentifier(),
            'collection' => 'front',
            'action' => 'delete',
            'method' => 'DELETE',
            'route' => 'lists/{id}/entries',
        ]
    );

    config(['curated-collections.observe_entry_permissions' => false]);
    $this->deleteJson('/lists/front/entries')->assertForbidden();
});

it('also sends observed denials to Sentry Logs when enabled', function () {
    config(['curated-collections.observe_entry_permissions' => true, 'sentry.enable_logs' => true]);
    app()->instance('sentry', new stdClass);
    $sentryLogs = Mockery::spy(LoggerInterface::class);
    Log::spy();
    Log::shouldReceive('channel')->with('sentry_logs')->andReturn($sentryLogs);

    $this->getJson('/lists/front/entries?status=draft')->assertOk();

    $message = 'Curated collection entry permission denied in observation mode';
    $context = [
        'user_id' => $this->user->getAuthIdentifier(),
        'collection' => 'front',
        'action' => 'view',
        'method' => 'GET',
        'route' => 'lists/{id}/entries',
    ];
    Log::shouldHaveReceived('warning')->once()->with($message, $context);
    $sentryLogs->shouldHaveReceived('warning')->once()->with($message, $context);
});

it('continues when the Sentry Logs channel fails', function () {
    config(['curated-collections.observe_entry_permissions' => true, 'sentry.enable_logs' => true]);
    app()->instance('sentry', new stdClass);
    Log::spy();
    Log::shouldReceive('channel')->once()->with('sentry_logs')->andThrow(new RuntimeException);

    $this->getJson('/lists/front/entries?status=draft')->assertOk();
    Log::shouldHaveReceived('warning')->once();
});

it('keeps entry scoping, validation and authentication active while observing', function () {
    config(['curated-collections.observe_entry_permissions' => true]);
    CuratedCollection::factory()->create(['handle' => 'other']);

    $this->deleteJson('/lists/other/entries/'.$this->entry->id)->assertNotFound();
    $this->postJson('/lists/other/entries/reorder', ['ids' => [$this->entry->id]])
        ->assertUnprocessable()->assertJsonValidationErrors('ids.0');

    auth()->forgetGuards();
    $this->deleteJson('/lists/front/entries')->assertForbidden();
    $this->assertModelExists($this->entry);
});

it('respects general and collection-specific read permissions', function (string $permission, int $frontStatus) {
    CuratedCollection::factory()->create(['handle' => 'other']);
    $role = Role::make()->handle('reader')->permissions([$permission]);
    $role->save();
    $this->user->assignRole($role);

    $this->getJson('/lists/other/entries')->assertOk();
    $this->getJson('/lists/front/entries?status=draft')->assertStatus($frontStatus);
    $this->postJson('/lists/other/entries')->assertForbidden();
    $this->postJson('/lists/other/entries/reorder')->assertForbidden();
    $this->deleteJson('/lists/other/entries')->assertForbidden();
})->with([
    ['view curated-collections', 200],
    ['view curated-collection other entries', 403],
]);

it('limits deletion to the permitted collection', function () {
    $other = CuratedCollection::factory()->create(['handle' => 'other']);
    $allowed = CuratedCollectionEntry::factory()->create([
        'curated_collection_id' => $other->id,
        'entry_id' => Str::uuid()->toString(),
    ]);
    $role = Role::make()->handle('editor')->permissions(['delete curated-collection other entries']);
    $role->save();
    $this->user->assignRole($role);

    $this->deleteJson('/lists/front/entries')->assertForbidden();
    $this->deleteJson('/lists/other/entries/'.$this->entry->id)->assertNotFound();
    $this->assertModelExists($this->entry);
    Event::fake([CuratedCollectionUpdatedEvent::class]);
    $this->deleteJson('/lists/other/entries')->assertOk();
    $this->assertModelMissing($allowed);
    $this->assertModelExists($this->entry);
});

it('rejects reorder ids outside the authorized collection', function () {
    CuratedCollection::factory()->create(['handle' => 'other']);
    $role = Role::make()->handle('editor')->permissions(['edit curated-collection other entries']);
    $role->save();
    $this->user->assignRole($role);

    $this->postJson('/lists/other/entries/reorder', ['ids' => [$this->entry->id]])
        ->assertUnprocessable()->assertJsonValidationErrors('ids.0');
    $this->deleteJson('/lists/other/entries')->assertForbidden();
});
