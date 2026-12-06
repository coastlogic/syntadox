<?php

namespace Syntadox\Docs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocAreaProduct extends Model
{
    protected $table = 'doc_area_products';

    protected $fillable = [
        'area_id',
        'product_id',
        'sort_order',
    ];

    public function area(): BelongsTo
    {
        return $this->belongsTo(DocArea::class, 'area_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(DocProduct::class, 'product_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocVersion::class, 'area_product_id');
    }
}
