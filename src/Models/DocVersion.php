<?php

namespace Syntadox\Docs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocVersion extends Model
{
    protected $table = 'doc_versions';

    protected $fillable = [
        'area_product_id',
        'name',
        'slug',
        'is_current',
        'is_public',
    ];

    protected $casts = [
        'is_current' => 'boolean',
        'is_public' => 'boolean',
    ];

    public function areaProduct(): BelongsTo
    {
        return $this->belongsTo(DocAreaProduct::class, 'area_product_id');
    }

    public function pages(): HasMany
    {
        return $this->hasMany(DocPage::class, 'version_id');
    }
}
