<?php

namespace App\Actions\Academic;

use App\Exceptions\BusinessRuleException;
use App\Models\AcademicTerm;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Menambah atau mengubah semester. Rentang tanggal semester tidak boleh tumpang tindih.
 */
class SaveAcademicTerm
{
    /**
     * @param  array<string, mixed>  $input  name, startsOn (Y-m-d), endsOn (Y-m-d)
     */
    public function handle(array $input, ?AcademicTerm $term, User $by): AcademicTerm
    {
        Gate::forUser($by)->authorize('manage-academic-data');

        $input['name'] = trim((string) ($input['name'] ?? ''));

        /** @var array{name: string, startsOn: string, endsOn: string} $data */
        $data = Validator::make($input, [
            'name' => ['required', 'string', 'max:60', Rule::unique('academic_terms', 'name')->ignore($term?->id)],
            'startsOn' => ['required', 'date_format:Y-m-d'],
            'endsOn' => ['required', 'date_format:Y-m-d', 'after:startsOn'],
        ], [
            'name.unique' => 'Nama semester ini sudah ada.',
            'endsOn.after' => 'Tanggal selesai harus setelah tanggal mulai.',
        ], ['name' => 'nama semester', 'startsOn' => 'tanggal mulai', 'endsOn' => 'tanggal selesai'])->validate();

        $overlap = AcademicTerm::query()
            ->where('starts_on', '<=', $data['endsOn'])->where('ends_on', '>=', $data['startsOn'])
            ->when($term !== null, fn ($q) => $q->whereKeyNot($term->id))
            ->first();

        if ($overlap !== null) {
            throw new BusinessRuleException("Tanggalnya tumpang tindih dengan {$overlap->name} ({$overlap->starts_on->translatedFormat('d M Y')} – {$overlap->ends_on->translatedFormat('d M Y')}).");
        }

        return DB::transaction(function () use ($data, $term, $by): AcademicTerm {
            $attributes = ['name' => $data['name'], 'starts_on' => Carbon::parse($data['startsOn']), 'ends_on' => Carbon::parse($data['endsOn'])];
            $created = $term === null;

            // Semester pertama otomatis aktif agar halaman lain selalu punya semester berjalan.
            $term = $created
                ? AcademicTerm::query()->create([...$attributes, 'is_active' => ! AcademicTerm::query()->where('is_active', true)->exists()])
                : tap($term)->update($attributes);

            activity('app')->event($created ? 'term_created' : 'term_updated')->causedBy($by)->performedOn($term)
                ->log(($created ? 'Semester ditambahkan: ' : 'Semester diubah: ').$term->name);

            return $term;
        });
    }
}
