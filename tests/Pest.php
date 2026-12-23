<?php

use Statamic\Contracts\Auth\User;
use Statamic\Facades;
use Tv2regionerne\StatamicCuratedCollection\Tests\TestCase;

uses(TestCase::class)->in('*');

function assignCuratedPermissions(User $user, string ...$permissions): void
{
    $role = Facades\Role::make()->handle('curated-test')->permissions($permissions);
    $role->save();
    $user->assignRole($role);
}

function tag($tag, $data = [])
{
    return (string) Facades\Parse::template($tag, $data, trusted: true);
}

function setupDummyCollectionAndEntries()
{
    $collection = Facades\Collection::make()
        ->handle('articles')
        ->save();

    $entry1 = Facades\Entry::make()
        ->collection('articles')
        ->data([
            'title' => 'Entry 1',
            'sort_field' => 99,
        ])
        ->save();

    $entry3 = Facades\Entry::make()
        ->collection('articles')
        ->data([
            'title' => 'Entry 2',
            'sort_field' => 66,
        ])
        ->save();

    $entry3 = Facades\Entry::make()
        ->collection('articles')
        ->data([
            'title' => 'Entry 3',
            'sort_field' => 33,
        ])
        ->save();
}
