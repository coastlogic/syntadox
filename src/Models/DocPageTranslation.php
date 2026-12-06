<?php

namespace Syntadox\Docs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Syntadox\Docs\Services\DocumentationSearch;

class DocPageTranslation extends Model
{
    protected $table = 'doc_page_translations';

    protected $fillable = [
        'page_id',
        'locale',
        'title',
        'draft_title',
        'content',
        'draft_content',
        'status',
    ];

    protected static function booted(): void
    {
        static::deleted(function (self $translation): void {
            app(DocumentationSearch::class)->remove($translation);
        });
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(DocPage::class, 'page_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(DocPageLog::class, 'translation_id')
            ->latest('created_at');
    }
}
