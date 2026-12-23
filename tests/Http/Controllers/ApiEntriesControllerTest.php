<?php

use Illuminate\Support\Facades\Log;
use Statamic\Facades\Entry;
use Statamic\Facades\User;
use Tv2regionerne\StatamicCuratedCollection\Models\CuratedCollection;
use Tv2regionerne\StatamicCuratedCollection\Models\CuratedCollectionEntry;

beforeEach(function () {
    config(['curated-collections.observe_entry_permissions' => false]);
    $this->collection = CuratedCollection::factory()->create(['handle' => 'front']);
    $this->user = User::make()->save();
    $this->actingAs($this->user);
});

it('allows general viewers to list entries without granting write access', function () {
    assignCuratedPermissions($this->user, 'access cp', 'view curated-collections');

    $url = cp_route('curated-collections.api.entries.entries.index', ['front']);
    $this->getJson($url)->assertOk()->assertJsonCount(0, 'data');
    $this->postJson($url)->assertForbidden();
});

it('denies viewers access to the edit and creation forms', function () {
    assignCuratedPermissions($this->user, 'access cp', 'view curated-collections');
    $entry = CuratedCollectionEntry::factory()->create([
        'curated_collection_id' => $this->collection->id,
        'entry_id' => fake()->uuid(),
    ]);
    $url = cp_route('curated-collections.api.entries.entries.edit', ['front', $entry->id]);

    $this->getJson($url)->assertForbidden();
    $this->patchJson($url)->assertForbidden();
    $this->getJson(cp_route('curated-collections.api.entries.entries.create', ['front']))->assertForbidden();
});

it('allows collection editors to open the edit form', function () {
    assignCuratedPermissions($this->user, 'access cp', 'edit curated-collection front entries');
    setupDummyCollectionAndEntries();
    $entry = CuratedCollectionEntry::factory()->create([
        'curated_collection_id' => $this->collection->id,
        'entry_id' => Entry::all()->first()->id(),
    ]);
    $url = cp_route('curated-collections.api.entries.entries.edit', ['front', $entry->id]);

    $this->getJson($url)->assertOk()->assertJsonPath('data.values.id', $entry->id);
});

it('rejects control panel actions on an entry from another collection', function () {
    assignCuratedPermissions($this->user, 'access cp', 'manage curated-collections');
    $entry = CuratedCollectionEntry::factory()->create([
        'curated_collection_id' => CuratedCollection::factory()->create(['handle' => 'other'])->id,
        'entry_id' => fake()->uuid(),
    ]);
    $url = cp_route('curated-collections.api.entries.entries.edit', ['front', $entry->id]);

    $this->getJson($url)->assertNotFound();
    $this->patchJson($url)->assertNotFound();
    $this->deleteJson($url)->assertNotFound();
    $this->assertModelExists($entry);
});

it('only warns about missing control panel permissions while observing', function () {
    config(['curated-collections.observe_entry_permissions' => true]);
    assignCuratedPermissions($this->user, 'access cp', 'view curated-collections');
    $url = cp_route('curated-collections.api.entries.entries.index', ['front']);
    Log::spy();

    $this->getJson($url)->assertOk();
    Log::shouldNotHaveReceived('warning');
    $this->postJson($url)->assertUnprocessable()->assertJsonValidationErrors('entry.0');
    Log::shouldHaveReceived('warning')->once();
});

it('checks entry permissions before validating a control panel submission', function () {
    assignCuratedPermissions($this->user, 'access cp', 'view curated-collection front entries');
    $url = cp_route('curated-collections.api.entries.entries.store', ['front']);

    $this->postJson($url)->assertForbidden();
    $this->user->makeSuper();
    $this->postJson($url)
        ->assertUnprocessable()->assertJsonValidationErrors('entry.0');
});
