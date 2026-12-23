<?php

namespace Tv2regionerne\StatamicCuratedCollection\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\Gate;
use Statamic\Facades\User;
use Tv2regionerne\StatamicCuratedCollection\Models\CuratedCollection;
use Tv2regionerne\StatamicCuratedCollection\Models\CuratedCollectionEntry;

class CuratedCollectionEntryPolicy
{
    use HandlesAuthorization;

    public function accessEntries(object $user, CuratedCollection $collection, string $action): bool
    {
        if ($action === 'view') {
            return Gate::forUser($user)->allows('view', $collection);
        }

        return User::fromUser($user)->hasPermission("{$action} curated-collection {$collection->handle} entries");
    }

    public function before($user, $ability)
    {
        $user = User::fromUser($user);

        if ($user->hasPermission('manage curated-collections')) {
            return true;
        }
    }

    /**
     * Determine whether the user can view any models.
     *
     * @return Response|bool
     */
    public function viewAny($user)
    {
        $user = User::fromUser($user);

        if ($user->hasPermission('view all curated-collection entries')) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can view the model.
     *
     * @return Response|bool
     */
    public function view($user, CuratedCollectionEntry $curatedCollectionEntry)
    {
        $user = User::fromUser($user);

        if ($user->hasPermission('view all curated-collection entries') || $user->hasPermission("view curated-collection {$curatedCollectionEntry->handle} entries")) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     *
     * @return Response|bool
     */
    public function create($user, CuratedCollectionEntry $curatedCollectionEntry)
    {
        $user = User::fromUser($user);

        if ($user->hasPermission('create all curated-collections entries') || $user->hasPermission("create curated-collection {$curatedCollectionEntry->handle} entries")) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can update the model.
     *
     * @return Response|bool
     */
    public function update($user, CuratedCollectionEntry $curatedCollectionEntry)
    {
        $user = User::fromUser($user);

        if ($user->hasPermission('edit all curated-collections entries') || $user->hasPermission("edit curated-collection {$curatedCollectionEntry->handle} entries")) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     *
     * @return Response|bool
     */
    public function delete($user, CuratedCollectionEntry $curatedCollectionEntry)
    {
        $user = User::fromUser($user);

        if ($user->hasPermission('edit curated-collections')) {
            return true;
        }

        return false;
    }
}
