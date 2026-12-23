<?php

namespace Tv2regionerne\StatamicCuratedCollection\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class CuratedCollectionEntryEditRequest extends CuratedCollectionEntryRequest
{
    protected function action(): string
    {
        return $this->route('curatedCollectionEntry') ? 'edit' : 'create';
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
