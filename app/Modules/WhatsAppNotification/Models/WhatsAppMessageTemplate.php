<?php

namespace App\Modules\WhatsAppNotification\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsAppMessageTemplate extends Model
{
    protected $table = 'whatsapp_message_templates';

    protected $fillable = [
        'name',
        'category',
        'subject',
        'body',
        'allowed_placeholders',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'allowed_placeholders' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function logs(): HasMany
    {
        return $this->hasMany(WhatsAppNotificationLog::class, 'template_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('name', 'ilike', "%{$term}%")
                ->orWhere('subject', 'ilike', "%{$term}%")
                ->orWhere('body', 'ilike', "%{$term}%");
        });
    }

    /**
     * @return list<string>
     */
    public function placeholderKeys(): array
    {
        $keys = $this->allowed_placeholders;

        if (! is_array($keys)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            static fn ($key): string => ltrim(trim((string) $key), '{}'),
            $keys,
        ))));
    }
}
