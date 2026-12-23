<?php

namespace Tv2regionerne\StatamicCuratedCollection\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class CuratedCollectionEntryReorderRequest extends CuratedCollectionEntryRequest
{
    protected function action(): string
    {
        return 'edit';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'ids' => [
                'required',
                'array',
            ],
            'ids.*' => [
                'string',
                'distinct',
                Rule::exists('curated_collection_entries', 'id')
                    ->where('curated_collection_id', $this->collection->id)
                    ->where('status', 'published'),
            ],
        ];
    }
}
