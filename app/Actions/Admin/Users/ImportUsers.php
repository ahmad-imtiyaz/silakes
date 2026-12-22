<?php

namespace App\Actions\Admin\Users;

use App\Enums\AppRole;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

/**
 * Impor banyak akun sekaligus dari Excel (.xlsx) atau CSV.
 * Langkah 1 preview(): baca berkas dan periksa setiap baris tanpa menyimpan apa pun.
 * Langkah 2 import(): simpan baris yang lolos, masing-masing dengan kata sandi sementara.
 *
 * @phpstan-type ImportRow array{row: int, name: string, email: string, nim: string|null, nidn: string|null, roles: list<string>, errors: list<string>}
 * @phpstan-type Credential array{name: string, login: string, email: string, roles: string, password: string}
 */
class ImportUsers
{
    public const MAX_ROWS = 500;

    public const COLUMNS = ['nama', 'email', 'nim', 'nidn', 'peran'];

    private const HEADER_ALIASES = [
        'nama' => 'name', 'namalengkap' => 'name', 'name' => 'name',
        'email' => 'email', 'surel' => 'email', 'emailkampus' => 'email',
        'nim' => 'nim',
        'nidn' => 'nidn', 'nidnnidk' => 'nidn',
        'peran' => 'roles', 'role' => 'roles', 'roles' => 'roles',
    ];

    /**
     * @return list<ImportRow>
     */
    public function preview(string $path, string $extension, User $actor): array
    {
        Gate::forUser($actor)->authorize('create', User::class);

        $rows = $this->read($path, mb_strtolower($extension));

        return $this->check($rows);
    }

    /**
     * @param  list<ImportRow>  $rows  hasil preview(); hanya baris tanpa kesalahan yang disimpan
     * @return list<Credential>
     */
    public function import(array $rows, User $actor): array
    {
        Gate::forUser($actor)->authorize('create', User::class);

        // Periksa ulang di server: data bisa berubah sejak preview dibuat.
        $valid = array_values(array_filter($this->check($rows), fn (array $row) => $row['errors'] === []));

        if ($valid === []) {
            throw new BusinessRuleException('Tidak ada baris yang siap diimpor.');
        }

        return DB::transaction(function () use ($valid, $actor): array {
            $credentials = [];

            foreach ($valid as $row) {
                $password = TemporaryPassword::make();
                $user = User::query()->create([
                    'name' => $row['name'], 'email' => $row['email'], 'nim' => $row['nim'], 'nidn' => $row['nidn'],
                    'password' => $password, 'is_active' => true,
                ]);
                $user->syncRoles($row['roles']);

                $credentials[] = [
                    'name' => $user->name,
                    'login' => $user->nim ?? $user->nidn ?? $user->email,
                    'email' => $user->email,
                    'roles' => implode(', ', array_map(fn (string $role) => AppRole::from($role)->label(), $row['roles'])),
                    'password' => $password,
                ];
            }

            activity('app')->event('users_imported')->causedBy($actor)
                ->withProperties(['count' => count($credentials)])
                ->log(count($credentials).' akun diimpor dari berkas');

            return $credentials;
        });
    }

    /**
     * @param  list<array{row: int, name: string, email: string, nim: string|null, nidn: string|null, roles: list<string>}>  $rows
     * @return list<ImportRow>
     */
    private function check(array $rows): array
    {
        $seen = ['email' => [], 'nim' => [], 'nidn' => []];
        $checked = [];

        foreach ($rows as $row) {
            $data = UserRules::normalize($row);
            $errors = [];

            $validator = Validator::make($data, UserRules::rules(), UserRules::messages(), UserRules::attributes())
                ->after(fn ($validator) => UserRules::after($validator));

            foreach ($validator->errors()->all() as $message) {
                $errors[] = $message;
            }

            foreach (['email', 'nim', 'nidn'] as $field) {
                $value = $data[$field];

                if ($value === null || $value === '') {
                    continue;
                }

                $key = mb_strtolower($value);

                if (isset($seen[$field][$key])) {
                    $errors[] = ['email' => 'Email', 'nim' => 'NIM', 'nidn' => 'NIDN'][$field].' sama dengan baris '.$seen[$field][$key].'.';
                } else {
                    $seen[$field][$key] = $row['row'];
                }
            }

            $checked[] = [...$data, 'row' => $row['row'], 'errors' => array_values(array_unique($errors))];
        }

        return $checked;
    }

    /**
     * @return list<array{row: int, name: string, email: string, nim: string|null, nidn: string|null, roles: list<string>}>
     */
    private function read(string $path, string $extension): array
    {
        $reader = match ($extension) {
            'xlsx' => new XlsxReader,
            'csv', 'txt' => new CsvReader(new CsvOptions(FIELD_DELIMITER: $this->detectDelimiter($path))),
            default => throw new BusinessRuleException('Format berkas harus .xlsx atau .csv.'),
        };

        try {
            $reader->open($path);
            $rows = $this->collect($reader);
        } catch (BusinessRuleException $e) {
            throw $e;
        } catch (Throwable) {
            throw new BusinessRuleException('Berkas tidak bisa dibaca. Pastikan memakai template impor dan disimpan sebagai .xlsx atau .csv.');
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /**
     * @return list<array{row: int, name: string, email: string, nim: string|null, nidn: string|null, roles: list<string>}>
     */
    private function collect(XlsxReader|CsvReader $reader): array
    {
        $map = null;
        $rows = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            $number = 0;

            foreach ($sheet->getRowIterator() as $row) {
                $number++;
                $cells = array_values(array_map(fn (mixed $value) => $this->cellText($value), $row->toArray()));

                if (implode('', $cells) === '') {
                    continue;
                }

                if ($map === null) {
                    $map = $this->headerMap($cells);

                    continue;
                }

                if (count($rows) >= self::MAX_ROWS) {
                    throw new BusinessRuleException('Maksimal '.self::MAX_ROWS.' baris per impor. Pecah berkas menjadi beberapa bagian.');
                }

                $value = fn (string $field): string => $cells[$map[$field] ?? -1] ?? '';
                $rows[] = [
                    'row' => $number,
                    'name' => $value('name'),
                    'email' => $value('email'),
                    'nim' => $value('nim'),
                    'nidn' => $value('nidn'),
                    'roles' => $this->parseRoles($value('roles'), $value('nim')),
                ];
            }

            break; // Hanya lembar pertama; lembar "Petunjuk" di template diabaikan.
        }

        if ($map === null) {
            throw new BusinessRuleException('Berkas kosong. Isi data mulai baris kedua di bawah judul kolom.');
        }

        return $rows;
    }

    /**
     * @param  list<string>  $cells
     * @return array<string, int>
     */
    private function headerMap(array $cells): array
    {
        $map = [];

        foreach ($cells as $index => $cell) {
            $key = preg_replace('/[^a-z]/', '', mb_strtolower($cell)) ?? '';

            if (isset(self::HEADER_ALIASES[$key]) && ! isset($map[self::HEADER_ALIASES[$key]])) {
                $map[self::HEADER_ALIASES[$key]] = $index;
            }
        }

        $missing = array_diff(['name', 'email', 'roles'], array_keys($map));

        if ($missing !== []) {
            $labels = ['name' => 'nama', 'email' => 'email', 'roles' => 'peran'];
            throw new BusinessRuleException('Kolom wajib tidak ditemukan di baris judul: '.implode(', ', array_map(fn ($field) => $labels[$field], $missing)).'. Gunakan template impor.');
        }

        return $map;
    }

    /**
     * "Mahasiswa", "dosen, kepala lab", "Laboran/Dosen" → slug peran. Kosong + ada NIM → mahasiswa.
     *
     * @return list<string>
     */
    private function parseRoles(string $text, string $nim): array
    {
        $labels = [];

        foreach (AppRole::cases() as $role) {
            $labels[str_replace([' ', '_'], '', mb_strtolower($role->label()))] = $role->value;
            $labels[str_replace('_', '', $role->value)] = $role->value;
        }

        $roles = [];

        foreach (preg_split('/[,;\/|+]/', $text) ?: [] as $part) {
            $key = preg_replace('/[^a-z]/', '', mb_strtolower($part)) ?? '';

            if ($key !== '') {
                $roles[] = $labels[$key] ?? $part;
            }
        }

        if ($roles === [] && trim($nim) !== '') {
            $roles[] = AppRole::Mahasiswa->value;
        }

        return array_values(array_unique(array_map('trim', $roles)));
    }

    private function cellText(mixed $value): string
    {
        return match (true) {
            $value === null => '',
            is_int($value) => (string) $value,
            is_float($value) => floor($value) === $value ? sprintf('%.0f', $value) : (string) $value,
            is_bool($value) => $value ? '1' : '0',
            $value instanceof DateTimeInterface => $value->format('Y-m-d'),
            is_scalar($value) => trim((string) $value),
            default => '',
        };
    }

    /**
     * Excel berbahasa Indonesia sering menyimpan CSV dengan pemisah titik koma.
     */
    private function detectDelimiter(string $path): string
    {
        $handle = @fopen($path, 'r');
        $line = $handle ? (string) fgets($handle) : '';

        if ($handle) {
            fclose($handle);
        }

        return substr_count($line, ';') > substr_count($line, ',') ? ';' : ',';
    }
}
