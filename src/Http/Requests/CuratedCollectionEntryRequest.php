<?php

namespace Tv2regionerne\StatamicCuratedCollection\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Tv2regionerne\StatamicCuratedCollection\Models\CuratedCollection;
use Tv2regionerne\StatamicCuratedCollection\Models\CuratedCollectionEntry;

abstract class CuratedCollectionEntryRequest extends FormRequest
{
    protected CuratedCollection $collection;

    protected ?CuratedCollectionEntry $targetEntry = null;

    abstract protected function action(): string;

    public function collection(): CuratedCollection
    {
        return $this->collection;
    }

    public function targetEntry(): CuratedCollectionEntry
    {
        return $this->targetEntry ?? abort(404);
    }

    public function authorize(): bool
    {
        $collection = $this->route('curatedCollection') ?? CuratedCollection::findByHandle($this->route('id'));
        abort_unless($collection instanceof CuratedCollection, 404);
        $this->collection = $collection;

        $this->checkEntryPermission();

        $entry = $this->route('curatedCollectionEntry') ?? $this->route('entry');
        if ($entry !== null) {
            $this->targetEntry = $collection->entries()->findOrFail(
                $entry instanceof CuratedCollectionEntry ? $entry->getKey() : $entry
            );
        }

        return true;
    }

    private function checkEntryPermission(): void
    {
        $user = $this->user() ?? abort(403);
        $action = $this->action();
        $decision = Gate::inspect('accessEntries', [CuratedCollectionEntry::class, $this->collection, $action]);

        if ($decision->allowed()) {
            return;
        }

        if (config('curated-collections.observe_entry_permissions') !== true) {
            $decision->authorize();
        }

        $message = 'Curated collection entry permission denied in observation mode';
        $context = [
            'user_id' => $user->getAuthIdentifier(),
            'collection' => $this->collection->handle,
            'action' => $action,
            'method' => $this->method(),
            'route' => $this->route()->uri(),
        ];

        rescue(fn () => Log::warning($message, $context), report: false);

        if (app()->bound('sentry') && config('logging.channels.sentry_logs.driver') === 'sentry_logs') {
            rescue(fn () => Log::channel('sentry_logs')->warning($message, $context), report: false);
        }
    }
}
