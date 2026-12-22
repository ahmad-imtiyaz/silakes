<?php

namespace App\Livewire\Admin\Users;

use App\Actions\Admin\Users\ImportUsers;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Impor akun dari Excel: unggah → periksa (preview per baris) → simpan → unduh kata sandi sementara.
 *
 * @phpstan-import-type ImportRow from ImportUsers
 * @phpstan-import-type Credential from ImportUsers
 */
#[Title('Impor Pengguna')]
class UserImport extends Component
{
    use WithFileUploads;

    #[Validate(['required', 'file', 'max:2048', 'extensions:xlsx,csv,txt'], message: [
        'file.required' => 'Pilih berkas Excel (.xlsx) atau CSV.',
        'file.max' => 'Ukuran berkas maksimal 2 MB.',
        'file.extensions' => 'Format berkas harus .xlsx atau .csv.',
    ])]
    public ?TemporaryUploadedFile $file = null;

    public string $fileName = '';

    /** @var list<ImportRow> */
    #[Locked]
    public array $rows = [];

    /** @var list<Credential> */
    #[Locked]
    public array $credentials = [];

    public function mount(): void
    {
        Gate::authorize('create', User::class);
    }

    public function updatedFile(ImportUsers $import): void
    {
        $this->rows = [];
        $this->credentials = [];
        $this->validateOnly('file');

        $file = $this->file;

        if ($file === null) {
            return;
        }

        try {
            $this->rows = $import->preview((string) $file->getRealPath(), $file->getClientOriginalExtension(), $this->actor());
            $this->fileName = $file->getClientOriginalName();
        } catch (BusinessRuleException $e) {
            $this->addError('file', $e->getMessage());
        }
    }

    public function import(ImportUsers $import): void
    {
        try {
            $this->credentials = $import->import($this->rows, $this->actor());
            $this->rows = [];
            $this->file = null;
            Flux::toast(count($this->credentials).' akun berhasil dibuat.', variant: 'success');
        } catch (BusinessRuleException $e) {
            Flux::toast($e->getMessage(), variant: 'danger');
        }
    }

    public function startOver(): void
    {
        $this->reset('file', 'fileName', 'rows', 'credentials');
        $this->resetValidation();
    }

    public function downloadCredentials(): StreamedResponse
    {
        $rows = $this->credentials;

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, ['Nama', 'Masuk dengan', 'Email', 'Peran', 'Kata sandi sementara'], ';', '"', '');

            foreach ($rows as $row) {
                fputcsv($out, [$row['name'], $row['login'], $row['email'], $row['roles'], $row['password']], ';', '"', '');
            }

            fclose($out);
        }, 'kata-sandi-sementara-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function render(): View
    {
        $valid = count(array_filter($this->rows, fn (array $row) => $row['errors'] === []));

        return view('livewire.admin.users.user-import', [
            'validCount' => $valid,
            'errorCount' => count($this->rows) - $valid,
        ]);
    }

    private function actor(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
