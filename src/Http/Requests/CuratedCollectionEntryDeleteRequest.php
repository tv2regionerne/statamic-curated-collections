<?php

namespace Tv2regionerne\StatamicCuratedCollection\Http\Requests;

class CuratedCollectionEntryDeleteRequest extends CuratedCollectionEntryRequest
{
    protected function action(): string
    {
        return 'delete';
    }
}
