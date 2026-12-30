<?php

namespace Tests\Feature\PhysicalCertificationAdministration;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use Tests\Feature\Reports\ReportsTestCase;

abstract class PhysicalAdminTestCase extends ReportsTestCase
{
    protected function createDraft(DocumentType $type, ?AssessmentSchedule $schedule = null, ?User $actor = null): PhysicalDocumentRecord
    {
        $schedule ??= $this->schedule1;
        $actor ??= $this->superadmin;

        $response = $this->actingAs($actor)->post(route('admin.physical-admin.documents.create', $schedule->id), [
            'document_type' => $type->value,
        ]);
        $response->assertRedirect();

        /** @var PhysicalDocumentRecord $record */
        $record = PhysicalDocumentRecord::query()
            ->where('assessment_schedule_id', $schedule->id)
            ->where('document_type', $type->value)
            ->firstOrFail();

        return $record;
    }

    protected function finalizeDocument(DocumentType $type, ?AssessmentSchedule $schedule = null, ?User $actor = null): PhysicalDocumentRecord
    {
        $actor ??= $this->superadmin;
        $record = $this->createDraft($type, $schedule, $actor);

        $this->actingAs($actor)->post(route('admin.physical-admin.documents.submit', $record->id))->assertRedirect();
        $this->actingAs($actor)->post(route('admin.physical-admin.documents.approve', $record->id))->assertRedirect();
        $response = $this->actingAs($actor)->post(route('admin.physical-admin.documents.finalize', $record->id));
        $response->assertSessionHasNoErrors();

        return $record->refresh();
    }
}
