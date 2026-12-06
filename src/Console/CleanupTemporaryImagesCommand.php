<?php

namespace Syntadox\Docs\Console;

use Illuminate\Console\Command;
use Syntadox\Docs\Services\DocumentationImages;

class CleanupTemporaryImagesCommand extends Command
{
    protected $signature = 'syntadox:cleanup-images
        {--hours= : Delete temporary image uploads older than this many hours}';

    protected $description =
        'Delete abandoned temporary Syntadox editor image uploads.';

    public function handle(DocumentationImages $images): int
    {
        $disk = $images->disk();
        $temporaryRoot = $images->rootPath().'/_tmp';

        $hours = $this->option('hours');

        $retentionHours = max(
            1,
            $hours !== null
                ? (int) $hours
                : (int) config(
                    'syntadox.images.temporary_retention_hours',
                    24
                )
        );

        $cutoff = now()
            ->subHours($retentionHours)
            ->getTimestamp();

        $deleted = 0;

        if ($disk->directoryExists($temporaryRoot) || $disk->exists($temporaryRoot)) {
            foreach ($disk->allFiles($temporaryRoot) as $file) {
                try {
                    if ($disk->lastModified($file) >= $cutoff) {
                        continue;
                    }

                    if ($disk->delete($file)) {
                        $deleted++;
                    }
                } catch (\Throwable $exception) {
                    report($exception);
                }
            }
        }

        $images->removeEmptyDirectories($temporaryRoot, $temporaryRoot);

        $this->info(
            "Deleted {$deleted} abandoned temporary documentation image(s)."
        );

        return self::SUCCESS;
    }
}
