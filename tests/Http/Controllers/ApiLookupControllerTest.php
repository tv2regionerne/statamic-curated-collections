<?php

use Illuminate\Support\Str;
use Statamic\Facades\Entry;
use Statamic\Facades\User;

beforeEach(function () {
    setupDummyCollectionAndEntries();

    $this->actingAs(User::make()->makeSuper()->save());
});

test('looks up entries with a large exclusions array in the JSON body', function () {
    $entries = Entry::query()->where('collection', 'articles')->orderBy('title')->get();
    $exclusions = array_merge(
        [$entries[0]->id()],
        array_map(fn () => (string) Str::uuid(), range(1, 2000))
    );

    $this->postJson(cp_route('curated-collections.api.lookup'), [
        'config' => base64_encode(json_encode(['type' => 'entries', 'collections' => ['articles']])),
        'collections' => ['articles'],
        'exclusions' => $exclusions,
    ])
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.total', 2)
        ->assertJsonMissing(['id' => $entries[0]->id()])
        ->assertJsonFragment(['id' => $entries[1]->id()])
        ->assertJsonFragment(['id' => $entries[2]->id()]);
});

test('preserves lookup sorting and pagination with exclusions in the JSON body', function () {
    // Statamic's relationship picker paginates 15 entries at a time.
    foreach (range(4, 17) as $number) {
        Entry::make()->collection('articles')->data(['title' => "Entry {$number}"])->save();
    }

    $entries = Entry::query()->where('collection', 'articles')->orderBy('title')->get();
    $url = cp_route('curated-collections.api.lookup').'?'.http_build_query([
        'sort' => 'title',
        'order' => 'desc',
        'page' => 2,
    ]);

    $this->postJson($url, [
        'config' => base64_encode(json_encode(['type' => 'entries', 'collections' => ['articles']])),
        'collections' => ['articles'],
        'exclusions' => [$entries[0]->id()],
    ])
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $entries[1]->id())
        ->assertJsonPath('meta.total', 16)
        ->assertJsonPath('meta.current_page', 2);
});

test('looks up entries without exclusions', function () {
    $this->postJson(cp_route('curated-collections.api.lookup'), [
        'config' => base64_encode(json_encode(['type' => 'entries', 'collections' => ['articles']])),
        'collections' => ['articles'],
    ])
        ->assertOk()
        ->assertJsonCount(3, 'data');
});
