<?php

namespace Syntadox\Docs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocProduct extends Model
{
    protected $table = 'doc_products';

    protected $fillable = ['name', 'slug'];

    public function areaProducts(): HasMany
    {
        return $this->hasMany(DocAreaProduct::class, 'product_id');
    }

    public function areas(): BelongsToMany
    {
        return $this->belongsToMany(
            DocArea::class,
            'doc_area_products',
            'product_id',
            'area_id'
        )->withPivot(['id', 'sort_order'])->orderBy('doc_areas.sort_order');
    }
}
