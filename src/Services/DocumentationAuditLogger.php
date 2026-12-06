<?php

namespace Syntadox\Docs\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Syntadox\Docs\Models\DocPageLog;
use Syntadox\Docs\Models\DocPageTranslation;

class DocumentationAuditLogger
{
    public function log(
        ?Authenticatable $user,
        DocPageTranslation $translation,
        string $action,
        array $meta = [],
        ?string $titleSnapshot = null,
        ?string $contentSnapshot = null,
    ): void {
        $level = (string) config('syntadox.logging.level', 'actions');

        if ($level === 'off') {
            return;
        }

        $entry = [
            'page_id' => $translation->page_id,
            'translation_id' => $translation->id,
            'locale' => $translation->locale,
            'action' => $action,
            'user_type' => $user ? get_class($user) : null,
            'user_id' => $user?->getAuthIdentifier() !== null
                ? (string) $user->getAuthIdentifier()
                : null,
            'user_name' => $this->userName($user),
            'meta' => $meta ?: null,
            'created_at' => now(),
        ];

        if ($level === 'full') {
            $entry['title_snapshot'] = $titleSnapshot;
            $entry['content_snapshot'] = $contentSnapshot;
        }

        $log = DocPageLog::create($entry);

        if ($level === 'last') {
            DocPageLog::query()
                ->where('translation_id', $translation->id)
                ->where('id', '<>', $log->id)
                ->delete();
        }
    }

    private function userName(?Authenticatable $user): ?string
    {
        if (! $user) {
            return null;
        }

        foreach ((array) config(
            'syntadox.logging.user_name_fields',
            ['name', 'email']
        ) as $field) {
            $value = data_get($user, $field);

            if (is_scalar($value) && trim((string) $value) !== '') {
                return (string) $value;
            }
        }

        return (string) $user->getAuthIdentifier();
    }
}
