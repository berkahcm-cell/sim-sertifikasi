<?php

namespace App\Modules\Registration\Models;

use App\Enums\FormStatus;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Support\Models\ModuleModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Apl01Form extends ModuleModel
{
    protected $fillable = [
        'registration_id',
        'applicant_id',
        'form_number',
        'form_version',
        'purpose',
        'personal_data_snapshot',
        'employment_data',
        'statement_version',
        'statement_accepted_at',
        'statement_accepted_by',
        'status',
        'data',
        'signature_path',
        'signed_at',
        'submitted_at',
        'reviewed_at',
        'reviewed_by',
        'review_notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'status' => FormStatus::class,
            'data' => 'array',
            'personal_data_snapshot' => 'array',
            'employment_data' => 'array',
            'signed_at' => 'datetime',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'statement_accepted_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function statementAcceptor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'statement_accepted_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Apl01Document::class);
    }

    public function currentDocuments(): HasMany
    {
        return $this->hasMany(Apl01Document::class)->where('is_current', true);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(Apl01Verification::class)->latest('reviewed_at')->latest('id');
    }

    public function scopeWithStatus(Builder $query, FormStatus|string $status): Builder
    {
        return $query->where('status', $status instanceof FormStatus ? $status->value : $status);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('form_number', 'ilike', "%{$term}%")
                ->orWhereHas('registration', fn (Builder $q) => $q->where('registration_number', 'ilike', "%{$term}%"))
                ->orWhereHas('applicant', fn (Builder $q) => $q->where('name', 'ilike', "%{$term}%"));
        });
    }

    public function isEditableByApplicant(): bool
    {
        return $this->status->isEditableByApplicant();
    }

    public function canBeSubmitted(): bool
    {
        return $this->isEditableByApplicant();
    }

    public function displayNumber(): string
    {
        return $this->form_number ?: 'Belum bernomor';
    }

    public function personalData(): array
    {
        return (array) data_get($this->data, 'personal', $this->personal_data_snapshot ?? []);
    }

    public function employmentData(): array
    {
        return (array) data_get($this->data, 'employment', $this->employment_data ?? []);
    }

    public function purposeOptions(): array
    {
        return config('sim_serti.apl01_purposes', []);
    }

    public function purposeLabel(): string
    {
        return $this->purposeOptions()[$this->purpose] ?? ($this->purpose ?: '-');
    }
}
