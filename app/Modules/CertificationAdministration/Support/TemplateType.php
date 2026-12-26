<?php

namespace App\Modules\CertificationAdministration\Support;

enum TemplateType: string
{
    case Attendance = 'attendance';
    case AssignmentLetter = 'assignment_letter';
    case Minutes = 'minutes';
    case AssessmentForm = 'assessment_form';
    case AssessmentResult = 'assessment_result';
    case AssessorRecommendation = 'assessor_recommendation';
    case CertificationDecision = 'certification_decision';

    public function label(): string
    {
        return match ($this) {
            self::Attendance => 'Daftar Hadir',
            self::AssignmentLetter => 'Surat Tugas',
            self::Minutes => 'Berita Acara',
            self::AssessmentForm => 'Formulir Asesmen',
            self::AssessmentResult => 'Hasil Asesmen',
            self::AssessorRecommendation => 'Rekomendasi Asesor',
            self::CertificationDecision => 'Keputusan Sertifikasi',
        };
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
