<?php

namespace Syntadox\Docs\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Collection;
use Syntadox\Docs\Models\DocArea;
use Syntadox\Docs\Models\DocProduct;
use Syntadox\Docs\Models\DocVersion;

/**
 * Syntadox has no role system: published documentation is public, and every
 * signed-in user may edit, publish, restructure and manage users.
 */
class DocumentationAccess
{
    public function canEdit(?Authenticatable $user): bool
    {
        return $user !== null;
    }

    public function canViewDraftVersion(?Authenticatable $user, DocVersion $version): bool
    {
        return $this->canEdit($user) && $this->versionHasDrafts($version);
    }

    public function versionHasDrafts(DocVersion $version): bool
    {
        return $version->pages()
            ->whereHas('translations', function ($query) {
                $query->where(function ($draft) {
                    $draft->whereNotNull('draft_content')
                        ->orWhereNotNull('draft_title');
                });
            })
            ->exists();
    }

    /**
     * @return Collection<int, DocArea>
     */
    public function areas(): Collection
    {
        return DocArea::query()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, DocProduct>
     */
    public function productsForArea(DocArea $area): Collection
    {
        return $area->products()->orderBy('name')->get();
    }
}
