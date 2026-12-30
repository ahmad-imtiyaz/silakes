<?php

namespace App\Actions\Lab\Quality;

use App\Exceptions\BusinessRuleException;
use App\Models\ControlledDocument;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Mencabut dokumen terkendali (wajib beralasan) atau memberlakukannya kembali.
 */
class SetControlledDocumentStatus
{
    public function handle(ControlledDocument $document, bool $withdraw, ?string $reason, User $by): ControlledDocument
    {
        Gate::forUser($by)->authorize('manage-lab-quality');

        $reason = trim((string) $reason);
        if ($withdraw && mb_strlen($reason) < 5) {
            throw new BusinessRuleException('Tulis alasan pencabutan dokumen (minimal 5 karakter).');
        }

        $document->update(['status' => $withdraw ? 'withdrawn' : 'active']);
        activity('app')->event($withdraw ? 'lab_document_withdrawn' : 'lab_document_restored')->causedBy($by)->performedOn($document)
            ->withProperties(['reason' => $reason ?: null])
            ->log(($withdraw ? 'Dokumen dicabut: ' : 'Dokumen diberlakukan kembali: ').$document->code);

        return $document;
    }
}
