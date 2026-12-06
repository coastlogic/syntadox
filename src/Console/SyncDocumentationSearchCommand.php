<?php

namespace Syntadox\Docs\Console;

use Illuminate\Console\Command;
use Syntadox\Docs\Models\DocPageTranslation;
use Syntadox\Docs\Services\DocumentationSearch;

class SyncDocumentationSearchCommand extends Command
{
    protected $signature = 'syntadox:search-sync';

    protected $description =
        'Push published translation snapshots to the configured search index.';

    public function handle(DocumentationSearch $search): int
    {
        $driver = (string) config('syntadox.search.driver', 'sql');

        if ($driver === 'sql') {
            $this->info('SQL search does not use an external index. Nothing to sync.');

            return self::SUCCESS;
        }

        $synced = 0;
        $removed = 0;

        DocPageTranslation::query()
            ->with([
                'page.version.areaProduct.area',
                'page.version.areaProduct.product',
            ])
            ->orderBy('id')
            ->chunkById(100, function ($translations) use ($search, &$synced, &$removed) {
                foreach ($translations as $translation) {
                    if ($translation->content === null) {
                        $search->remove($translation);
                        $removed++;

                        continue;
                    }

                    $search->sync($translation);

                    if ($translation->content !== null) {
                        $synced++;
                    }
                }
            });

        $this->info("Indexed {$synced} published translation(s). Removed {$removed} unpublished record(s).");

        return self::SUCCESS;
    }
}
