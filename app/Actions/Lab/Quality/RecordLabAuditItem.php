<?php

namespace App\Actions\Lab\Quality;

use App\Enums\LabAuditItemStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\LabAuditItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Mencatat penilaian satu butir audit (Lampiran 1): status Sesuai/Belum/N/A + bukti objektif (wajib), risiko dan
 * rekomendasi (wajib untuk Belum), berkas bukti opsional (PDF/JPG/PNG maks. 5 MB, disk privat).
 */
class RecordLabAuditItem
{
    public const DISK = 'local';

    public const MAX_KB = 5120;

    /**
     * @param  array<string, mixed>  $input  status, evidence, risk, recommendation
     */
    public function handle(LabAuditItem $item, array $input, ?UploadedFile $file, User $by): LabAuditItem
    {
        Gate::forUser($by)->authorize('manage-lab-quality');
        if ($item->audit->isFinal()) {
            throw new BusinessRuleException('Audit sudah final; butir tidak bisa diubah.');
        }

        $belum = ($input['status'] ?? null) === LabAuditItemStatus::Nonconforming->value;
        $data = Validator::make([...$input, 'file' => $file], [
            'status' => ['required', Rule::enum(LabAuditItemStatus::class)],
            'evidence' => ['required', 'string', 'min:3', 'max:1000'],
            'risk' => [$belum ? 'required' : 'nullable', 'string', 'max:1000'],
            'recommendation' => [$belum ? 'required' : 'nullable', 'string', 'max:1000'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:'.self::MAX_KB],
        ], [
            'evidence.required' => 'Tulis bukti objektif atau temuan (untuk N/A: alasannya).',
            'risk.required' => 'Butir Belum wajib diisi risiko/dampaknya.',
            'recommendation.required' => 'Butir Belum wajib diisi rekomendasi.',
            'file.mimes' => 'Berkas bukti harus PDF, JPG, atau PNG.',
            'file.max' => 'Ukuran berkas bukti paling besar 5 MB.',
        ], ['status' => 'status', 'evidence' => 'bukti', 'risk' => 'risiko', 'recommendation' => 'rekomendasi'])->validate();

        $fields = [
            'status' => $data['status'],
            'evidence' => trim((string) $data['evidence']),
            'risk' => filled($data['risk'] ?? null) ? trim((string) $data['risk']) : null,
            'recommendation' => filled($data['recommendation'] ?? null) ? trim((string) $data['recommendation']) : null,
        ];
        if ($file !== null) {
            $path = $file->store('lab/audit/'.$item->lab_audit_id, self::DISK);
            if ($path === false) {
                throw new RuntimeException('Berkas bukti gagal disimpan. Coba unggah sekali lagi.');
            }
            $fields['file_path'] = $path;
            $fields['file_name'] = mb_substr($file->getClientOriginalName(), 0, 255);
        }
        $item->update($fields);

        return $item;
    }
}
