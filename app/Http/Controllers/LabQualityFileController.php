<?php

namespace App\Http\Controllers;

use App\Models\ControlledDocument;
use App\Models\ControlledDocumentRevision;
use App\Models\LabActionPlan;
use App\Models\LabAuditItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Membuka berkas mutu lab dari disk privat: dokumen terkendali & revisinya (Kepala Lab, laboran; laboran hanya
 * dokumen yang tidak dicabut), bukti audit (Kepala Lab), bukti RTL (Kepala Lab atau PIC-nya).
 */
class LabQualityFileController extends Controller
{
    public function document(ControlledDocument $document): StreamedResponse
    {
        Gate::authorize('view-lab-documents');
        abort_if($document->isWithdrawn() && ! Gate::allows('manage-lab-quality'), 404);

        return $this->stream($document->file_path, (string) $document->file_name);
    }

    public function revision(ControlledDocumentRevision $revision): StreamedResponse
    {
        Gate::authorize('view-lab-documents');
        abort_if($revision->document->isWithdrawn() && ! Gate::allows('manage-lab-quality'), 404);

        return $this->stream($revision->file_path, $revision->file_name);
    }

    public function auditItem(LabAuditItem $item): StreamedResponse
    {
        Gate::authorize('manage-lab-quality');

        return $this->stream($item->file_path, (string) $item->file_name);
    }

    public function action(Request $request, LabActionPlan $plan): StreamedResponse
    {
        abort_unless(Gate::allows('manage-lab-quality') || ($plan->pic_id !== null && $plan->pic_id === $request->user()?->id), 403);

        return $this->stream($plan->evidence_file_path, (string) $plan->evidence_file_name);
    }

    private function stream(?string $path, string $name): StreamedResponse
    {
        $disk = Storage::disk(ControlledDocument::DISK);
        abort_unless($path !== null && $disk->exists($path), 404);

        return $disk->response($path, $name, ['X-Content-Type-Options' => 'nosniff']);
    }
}
