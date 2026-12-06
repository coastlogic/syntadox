<?php

namespace Syntadox\Docs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocPage extends Model
{
    protected $table = 'doc_pages';

    protected $fillable = ['version_id', 'parent_id', 'key', 'sort_order', 'is_listed'];

    protected $casts = ['is_listed' => 'boolean'];

    protected static function booted(): void
    {
        static::deleting(function (self $page): void {
            $page->translations()->get()->each(function (DocPageTranslation $translation): void {
                $translation->delete();
            });
        });
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(DocVersion::class, 'version_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(DocPageTranslation::class, 'page_id');
    }
}
