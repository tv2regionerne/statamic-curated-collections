<?php

use Statamic\Facades\User;
use Tv2regionerne\StatamicCuratedCollection\Models\CuratedCollection;

test('can edit blueprints when the user has general edit permissions', function () {
    $curated = CuratedCollection::factory()->make();
    $curated->handle = 'test';
    $curated->fallback_collection = 'articles';
    $curated->save();

    $user = User::make()->save();
    assignCuratedPermissions($user, 'access cp', 'edit curated-collections');

    $this
        ->actingAs($user)
        ->get(cp_route('curated-collections.blueprint.edit', [$curated->handle]))
        ->assertOk()
        ->assertViewIs('statamic-curated-collections::curated-collections.blueprints.edit')
        ->assertSee([
            'blueprint-builder',
        ]);
});

test('can edit blueprints when the user has collection edit permissions', function () {
    $curated = CuratedCollection::factory()->make();
    $curated->handle = 'test';
    $curated->fallback_collection = 'articles';
    $curated->save();

    $user = User::make()->save();
    assignCuratedPermissions($user, 'access cp', 'edit curated-collection test');

    $this
        ->actingAs($user)
        ->get(cp_route('curated-collections.blueprint.edit', [$curated->handle]))
        ->assertOk()
        ->assertViewIs('statamic-curated-collections::curated-collections.blueprints.edit')
        ->assertSee([
            'blueprint-builder',
        ]);
});

test('can edit blueprints when the user is a super', function () {
    $curated = CuratedCollection::factory()->make();
    $curated->handle = 'test';
    $curated->fallback_collection = 'articles';
    $curated->save();

    $user = User::make()->makeSuper()->save();

    $this
        ->actingAs($user)
        ->get(cp_route('curated-collections.blueprint.edit', [$curated->handle]))
        ->assertOk()
        ->assertViewIs('statamic-curated-collections::curated-collections.blueprints.edit')
        ->assertSee([
            'blueprint-builder',
        ]);
});

test('doesn\'t get gets curated collection blueprint edit page when the user has no permissions', function () {
    $curated = CuratedCollection::factory()->make();
    $curated->handle = 'test';
    $curated->fallback_collection = 'articles';
    $curated->save();

    $user = User::make()->save();
    assignCuratedPermissions($user, 'access cp');

    $this
        ->actingAs($user)
        ->get(cp_route('curated-collections.blueprint.edit', [$curated->handle]))
        ->assertRedirect();
});

test('doesn\'t get gets curated collection blueprint edit page when the user can edit other curated collection blueprints', function () {
    $curated = CuratedCollection::factory()->make();
    $curated->handle = 'test';
    $curated->fallback_collection = 'articles';
    $curated->save();

    $user = User::make()->save();
    assignCuratedPermissions($user, 'access cp', 'edit curated-collection not_test');

    $this
        ->actingAs($user)
        ->get(cp_route('curated-collections.blueprint.edit', [$curated->handle]))
        ->assertRedirect();
});
