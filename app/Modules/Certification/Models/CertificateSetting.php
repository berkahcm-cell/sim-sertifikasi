<?php

namespace App\Modules\Certification\Models;

use App\Enums\CertificateNumberResetPolicy;
use App\Models\User;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateSetting extends ModuleModel
{
    protected $fillable = [
        'organization_name',
        'organization_address',
        'organization_contact',
        'organization_website',
        'organization_code',
        'default_validity_years',
        'number_format',
        'number_sequence_length',
        'number_reset_policy',
        'verification_notice',
        'default_template_id',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'default_validity_years' => 'integer',
            'number_sequence_length' => 'integer',
            'number_reset_policy' => CertificateNumberResetPolicy::class,
        ];
    }

    public function defaultTemplate(): BelongsTo
    {
        return $this->belongsTo(CertificateTemplate::class, 'default_template_id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
