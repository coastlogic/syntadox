<?php

namespace Syntadox\Docs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocArea extends Model
{
    protected $table = 'doc_areas';

    protected $fillable = [
        'name',
        'slug',
        'sort_order',
    ];

    public function areaProducts(): HasMany
    {
        return $this->hasMany(DocAreaProduct::class, 'area_id')->orderBy('sort_order');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            DocProduct::class,
            'doc_area_products',
            'area_id',
            'product_id'
        )->withPivot(['id', 'sort_order'])->orderBy('doc_area_products.sort_order');
    }
}
