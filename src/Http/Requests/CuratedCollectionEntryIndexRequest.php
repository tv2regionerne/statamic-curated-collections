<?php

namespace Tv2regionerne\StatamicCuratedCollection\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class CuratedCollectionEntryIndexRequest extends CuratedCollectionEntryRequest
{
    protected function action(): string
    {
        return 'view';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            //
        ];
    }
}
