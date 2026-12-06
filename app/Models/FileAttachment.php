<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FileAttachment extends Model
{
    protected $fillable = [
        'attachable_type',
        'attachable_id',
        'category',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
        'checksum',
        'is_private',
        'uploaded_by',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'is_private' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
