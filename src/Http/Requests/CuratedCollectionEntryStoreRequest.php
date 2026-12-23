<?php

namespace Tv2regionerne\StatamicCuratedCollection\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Statamic\Facades\Entry;

class CuratedCollectionEntryStoreRequest extends CuratedCollectionEntryRequest
{
    protected function action(): string
    {
        return 'create';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {

        $curatedCollection = $this->collection;

        // validation rules for both draft and published entries
        $basicValidation = [
            'curated_collection' => [
                'required',
                Rule::in([$curatedCollection->handle]),
            ],
            'entry.0' => [
                'required',
                Rule::unique('curated_collection_entries', 'entry_id')
                    ->where('curated_collection_id', $curatedCollection->id),
            ],
        ];

        // validations for draft entries
        $draftvalidations = [
            'publish_order' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'expiration_time' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];

        // validations for published entries
        $publishedValidations = [
            'order' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ];

        // resolve the entry to know if it's a draft or published entry
        $entry = Entry::find($this->input('entry.0'));

        // no resolution. Basic validation will handle this
        if (! $entry) {
            return $basicValidation;
        }

        // Published validation rules
        if ($entry->status() === 'published') {
            return array_merge($basicValidation, $publishedValidations);
        }

        // Draft validation rules
        return array_merge($basicValidation, $draftvalidations);
    }
}
