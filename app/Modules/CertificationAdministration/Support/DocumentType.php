<?php

namespace App\Modules\CertificationAdministration\Support;

/**
 * Jenis dokumen administrasi asesmen.
 *
 * Kode yang sama dipakai sebagai kunci registri dokumen, konfigurasi
 * penomoran, dan metadata riwayat cetak. Template bersifat opsional; bila
 * belum ada template aktif, dokumen memakai header internal bawaan.
 */
enum DocumentType: string
{
    case AttendanceApplicant = 'attendance_applicant';
    case AttendanceAssessor = 'attendance_assessor';
    case AssignmentLetter = 'assignment_letter';
    case Preparation = 'preparation';
    case Forms = 'forms';
    case Minutes = 'minutes';
    case Results = 'results';
    case Recommendation = 'recommendation';
    case Decisions = 'decisions';

    public function label(): string
    {
        return match ($this) {
            self::AttendanceApplicant => 'Daftar Hadir Asesi',
            self::AttendanceAssessor => 'Daftar Hadir Asesor',
            self::AssignmentLetter => 'Surat Tugas Asesor',
            self::Preparation => 'Dokumen Persiapan Asesmen',
            self::Forms => 'Formulir Pelaksanaan Asesmen',
            self::Minutes => 'Berita Acara Asesmen',
            self::Results => 'Hasil Asesmen',
            self::Recommendation => 'Rekomendasi Asesor',
            self::Decisions => 'Keputusan Sertifikasi',
        };
    }

    /**
     * Jenis template yang dapat dipilih untuk dokumen ini.
     */
    public function templateType(): ?TemplateType
    {
        return match ($this) {
            self::AttendanceApplicant, self::AttendanceAssessor => TemplateType::Attendance,
            self::AssignmentLetter => TemplateType::AssignmentLetter,
            self::Forms => TemplateType::AssessmentForm,
            self::Minutes => TemplateType::Minutes,
            self::Results => TemplateType::AssessmentResult,
            self::Recommendation => TemplateType::AssessorRecommendation,
            self::Decisions => TemplateType::CertificationDecision,
            self::Preparation => null,
        };
    }

    public function defaultPrefix(): string
    {
        return (string) config("sim_serti.assessment_admin.numbering_defaults.{$this->value}.prefix", 'DOK');
    }

    public function defaultFormat(): string
    {
        return (string) config(
            "sim_serti.assessment_admin.numbering_defaults.{$this->value}.format",
            config('sim_serti.assessment_admin.numbering.format', '{prefix}/{org}/{year}/{sequence}'),
        );
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
