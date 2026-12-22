<?php

namespace App\Actions\Scenarios;

use App\Actions\Scenarios\Concerns\GuardsScenarioEdits;
use App\Exceptions\BusinessRuleException;
use App\Models\Scenario;
use App\Models\ScenarioAttachment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Lampiran briefing (SOP, lembar kasus, formulir). Disimpan privat; diunduh lewat rute berizin.
 */
class AddScenarioAttachment
{
    use GuardsScenarioEdits;

    public const MAX_FILES = 5;

    public const MAX_KB = 10240;

    public const MIMES = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png'];

    public function handle(Scenario $scenario, UploadedFile $upload, User $by): ScenarioAttachment
    {
        $this->ensureEditable($scenario, $by);

        Validator::make(['upload' => $upload], [
            'upload' => ['required', 'file', 'mimes:'.implode(',', self::MIMES), 'max:'.self::MAX_KB],
        ], [
            'upload.mimes' => 'Lampiran harus berupa PDF, Word, Excel, PowerPoint, JPG, atau PNG.',
            'upload.max' => 'Ukuran lampiran maksimal 10 MB.',
        ], ['upload' => 'lampiran'])->validate();

        if ($scenario->attachments()->count() >= self::MAX_FILES) {
            throw new BusinessRuleException('Lampiran maksimal '.self::MAX_FILES.' berkas. Hapus salah satu dulu.');
        }

        $name = Str::limit(basename(str_replace('\\', '/', $upload->getClientOriginalName())), 150, '');
        $path = $upload->store("scenario-attachments/{$scenario->id}", 'local');

        if ($path === false) {
            throw new BusinessRuleException('Lampiran gagal disimpan. Coba unggah lagi.');
        }

        $attachment = $scenario->attachments()->create(['file_path' => $path, 'original_name' => $name]);

        $this->logScenario($scenario, $by, 'scenario_attachment_added', "Lampiran \"{$name}\" ditambahkan", ['section' => 'briefing']);

        return $attachment;
    }
}
