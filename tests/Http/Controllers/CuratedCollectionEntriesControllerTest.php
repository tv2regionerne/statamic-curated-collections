<?php

use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use Statamic\Facades\Entry;
use Statamic\Facades\User;
use Tv2regionerne\StatamicCuratedCollection\Events\CuratedCollectionUpdatedEvent;
use Tv2regionerne\StatamicCuratedCollection\Http\Controllers\Api\CuratedCollectionEntriesController;
use Tv2regionerne\StatamicCuratedCollection\Models\CuratedCollection;
use Tv2regionerne\StatamicCuratedCollection\Models\CuratedCollectionEntry;

beforeEach(function () {
    // Register the test endpoints before Statamic's catch-all while keeping its named CP routes.
    $routes = Route::getRoutes();
    Route::setRoutes(new RouteCollection);
    Route::controller(CuratedCollectionEntriesController::class)->prefix('lists/{id}/entries')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::post('reorder', 'reorder');
        Route::patch('{entry}', 'update');
        Route::delete('{entry}', 'destroy');
        Route::delete('/', 'destroyAll');
    });
    foreach ($routes as $route) {
        Route::getRoutes()->add($route);
    }

    $this->collection = CuratedCollection::factory()->create(['handle' => 'front', 'update_expiration_on_publish' => false]);
    $this->entry = CuratedCollectionEntry::factory()->create([
        'curated_collection_id' => $this->collection->id,
        'entry_id' => Str::uuid()->toString(),
    ]);
    $this->user = User::make()->save();
    $this->actingAs($this->user);
});

it('returns 403 without the collection entry permission', function (string $method, string $suffix) {
    config(['curated-collections.observe_entry_permissions' => false]);
    $url = '/lists/front/entries'.str_replace('{entry}', $this->entry->id, $suffix);
    $this->json($method, $url)->assertForbidden();
    $this->assertModelExists($this->entry);
})->with([
    ['GET', ''], ['POST', ''], ['POST', '/reorder'],
    ['PATCH', '/{entry}'], ['DELETE', '/{entry}'], ['DELETE', ''],
]);

it('logs and allows a denied delete by default until observation is disabled', function () {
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
    config(['logging.channels.sentry_logs.driver' => 'sentry_logs']);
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

it('keeps logging locally when the Sentry SDK has no structured log channel', function () {
    app()->instance('sentry', new stdClass);
    Log::spy();

    $this->getJson('/lists/front/entries?status=draft')->assertOk();
    Log::shouldHaveReceived('warning')->once();
    Log::shouldNotHaveReceived('channel');
});

it('continues when the Sentry Logs channel fails', function () {
    config(['logging.channels.sentry_logs.driver' => 'sentry_logs']);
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

it('allows authorized users to create, update and reorder entries', function (array $permissions) {
    config(['curated-collections.observe_entry_permissions' => false]);
    assignCuratedPermissions($this->user, ...$permissions);
    setupDummyCollectionAndEntries();
    Event::fake([CuratedCollectionUpdatedEvent::class]);
    $article = Entry::all()->first();
    $url = '/lists/front/entries';

    $this->postJson($url, ['curated_collection' => 'front', 'entry' => [$article->id()], 'order' => 1])
        ->assertCreated();
    $created = $this->collection->entries()->where('entry_id', $article->id())->sole();
    expect($created->order_column)->toBe(1);

    $this->patchJson($url.'/'.$created->id, ['order' => 2])->assertOk();
    expect($created->refresh()->order_column)->toBe(2);

    $this->postJson($url.'/reorder', ['ids' => [$created->id, $this->entry->id]])->assertOk();
    expect($created->refresh()->order_column)->toBe(1)
        ->and($this->entry->refresh()->order_column)->toBe(2);
})->with([
    'manager' => [['manage curated-collections']],
    'editor' => [['create curated-collection front entries', 'edit curated-collection front entries']],
]);

it('respects general and collection-specific read permissions', function (string $permission, int $frontStatus) {
    config(['curated-collections.observe_entry_permissions' => false]);
    CuratedCollection::factory()->create(['handle' => 'other']);
    assignCuratedPermissions($this->user, $permission);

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
    config(['curated-collections.observe_entry_permissions' => false]);
    $other = CuratedCollection::factory()->create(['handle' => 'other']);
    $allowed = CuratedCollectionEntry::factory()->create([
        'curated_collection_id' => $other->id,
        'entry_id' => Str::uuid()->toString(),
    ]);
    assignCuratedPermissions($this->user, 'delete curated-collection other entries');

    $this->deleteJson('/lists/front/entries')->assertForbidden();
    $this->deleteJson('/lists/other/entries/'.$this->entry->id)->assertNotFound();
    $this->assertModelExists($this->entry);
    Event::fake([CuratedCollectionUpdatedEvent::class]);
    $this->deleteJson('/lists/other/entries')->assertOk();
    $this->assertModelMissing($allowed);
    $this->assertModelExists($this->entry);
});

it('rejects reorder ids outside the authorized collection', function () {
    config(['curated-collections.observe_entry_permissions' => false]);
    CuratedCollection::factory()->create(['handle' => 'other']);
    assignCuratedPermissions($this->user, 'edit curated-collection other entries');

    $this->postJson('/lists/other/entries/reorder', ['ids' => [$this->entry->id]])
        ->assertUnprocessable()->assertJsonValidationErrors('ids.0');
    $this->deleteJson('/lists/other/entries')->assertForbidden();
});
