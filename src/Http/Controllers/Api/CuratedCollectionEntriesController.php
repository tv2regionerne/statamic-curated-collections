<?php

namespace Tv2regionerne\StatamicCuratedCollection\Http\Controllers\Api;

use Statamic\Http\Controllers\API\ApiController;
use Tv2regionerne\StatamicCuratedCollection\Http\Controllers\CP\ApiEntriesController as CpController;
use Tv2regionerne\StatamicCuratedCollection\Http\Requests\CuratedCollectionEntryDeleteRequest;
use Tv2regionerne\StatamicCuratedCollection\Http\Requests\CuratedCollectionEntryIndexRequest;
use Tv2regionerne\StatamicCuratedCollection\Http\Requests\CuratedCollectionEntryReorderRequest;
use Tv2regionerne\StatamicCuratedCollection\Http\Requests\CuratedCollectionEntryStoreRequest;
use Tv2regionerne\StatamicCuratedCollection\Http\Requests\CuratedCollectionEntryUpdateRequest;
use Tv2regionerne\StatamicCuratedCollection\Http\Resources\CuratedCollectionEntryEditResource;

class CuratedCollectionEntriesController extends ApiController
{
    public function index(CuratedCollectionEntryIndexRequest $request, $id)
    {
        return (new CpController($request))->index($request, $request->collection());
    }

    public function reorder(CuratedCollectionEntryReorderRequest $request, $id)
    {
        return (new CpController($request))->reorder($request, $request->collection());
    }

    public function store(CuratedCollectionEntryStoreRequest $request, $id)
    {
        return (new CpController($request))->store($request, $request->collection());
    }

    public function update(CuratedCollectionEntryUpdateRequest $request, $id, $entry)
    {
        $curatedCollection = $request->collection();
        $curatedCollectionEntry = $request->targetEntry();

        $originalData = (new CuratedCollectionEntryEditResource($curatedCollectionEntry))
            ->blueprint($curatedCollection->addEntryBlueprint())
            ->toArray($request)['values'];
        $originalData = $originalData->merge($request->all());

        $request->merge($originalData->all());

        return (new CpController($request))->update($request, $curatedCollection, $curatedCollectionEntry);
    }

    public function destroy(CuratedCollectionEntryDeleteRequest $request, $id, $entry)
    {
        return (new CpController($request))->destroy($request, $request->collection(), $request->targetEntry());
    }

    public function destroyAll(CuratedCollectionEntryDeleteRequest $request, $id)
    {
        return (new CpController($request))->destroyAll($request, $request->collection());
    }
}
