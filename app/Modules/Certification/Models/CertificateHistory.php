<?php

namespace App\Modules\Certification\Models;

use App\Enums\CertificateStatus;
use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Riwayat siklus hidup sertifikat bersifat append-only dan immutable.
 */
class CertificateHistory extends ModuleModel
{
    protected $fillable = [
        'certificate_id',
        'action',
        'from_status',
        'to_status',
        'reason',
        'actor_id',
        'metadata',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'from_status' => CertificateStatus::class,
            'to_status' => CertificateStatus::class,
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new LogicException('Riwayat sertifikat bersifat immutable dan tidak boleh diubah.');
        });

        static::deleting(static function (): void {
            throw new LogicException('Riwayat sertifikat tidak boleh dihapus.');
        });
    }

    public function certificate(): BelongsTo
    {
        return $this->belongsTo(Certificate::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
