<?php

namespace Syntadox\Docs\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocPageLog extends Model
{
    public $timestamps = false;

    protected $table = 'doc_page_logs';

    protected $fillable = [
        'page_id',
        'translation_id',
        'locale',
        'action',
        'user_type',
        'user_id',
        'user_name',
        'meta',
        'title_snapshot',
        'content_snapshot',
        'created_at',
    ];

    protected $casts = [
        'meta' => 'array',
        'created_at' => 'datetime',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(DocPage::class, 'page_id');
    }

    public function translation(): BelongsTo
    {
        return $this->belongsTo(DocPageTranslation::class, 'translation_id');
    }
}
