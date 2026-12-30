<?php

namespace App\Modules\BackupRestore\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BackupStorageLocation extends Model
{
    protected $fillable = [
        'name',
        'driver',
        'configuration',
        'enabled',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'configuration' => 'array',
            'enabled' => 'boolean',
            'is_default' => 'boolean',
        ];
    }

    public function backups(): HasMany
    {
        return $this->hasMany(BackupRecord::class, 'storage_location_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(BackupSchedule::class, 'storage_location_id');
    }
}
