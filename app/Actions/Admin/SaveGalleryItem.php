<?php

namespace App\Actions\Admin;

use App\Enums\GalleryKind;
use App\Models\GalleryItem;
use App\Models\User;
use App\Support\GalleryFiles;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Kepala Lab menambah foto/video ke galeri kegiatan, atau mengubah judul, unit, urutan, tampil di beranda, dan
 * tampil/sembunyi (Langkah 25b). Berkas hanya wajib saat menambah; sampul video boleh diganti kapan saja.
 */
class SaveGalleryItem
{
    /**
     * @param  array{kind?: string, title: string, unit_id?: int|string|null, position?: int|string|null, is_featured?: bool, is_published?: bool}  $data
     */
    public function handle(?GalleryItem $item, array $data, ?UploadedFile $file, ?UploadedFile $poster, User $by): GalleryItem
    {
        Gate::forUser($by)->authorize('manage-site-images');

        $kind = $item?->kind ?? GalleryKind::tryFrom((string) ($data['kind'] ?? '')) ?? GalleryKind::Photo;

        Validator::make(
            ['title' => trim($data['title'] ?? ''), 'unit_id' => $data['unit_id'] ?? null, 'position' => $data['position'] ?? null, 'file' => $file, 'poster' => $poster],
            [
                'title' => ['required', 'string', 'min:5', 'max:150'],
                'unit_id' => ['nullable', Rule::exists('units', 'id')],
                'position' => ['nullable', 'integer', 'min:0', 'max:9999'],
                'file' => [$item === null ? 'required' : 'nullable', ...($kind === GalleryKind::Video ? GalleryFiles::VIDEO_RULES : GalleryFiles::PHOTO_RULES)],
                'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            ],
            [
                'file.required' => $kind === GalleryKind::Video ? 'Pilih berkas video MP4 terlebih dahulu.' : 'Pilih berkas foto terlebih dahulu.',
                'file.mimes' => 'Foto harus berformat JPG, PNG, atau WebP.',
                'file.mimetypes' => 'Video harus berformat MP4.',
                'file.max' => $kind === GalleryKind::Video ? 'Ukuran video paling besar 20 MB.' : 'Ukuran foto paling besar 8 MB.',
                'title.required' => 'Tulis judul singkat kegiatan.',
                'title.min' => 'Judul minimal 5 karakter.',
            ],
            ['title' => 'judul', 'unit_id' => 'unit', 'position' => 'urutan', 'file' => 'berkas', 'poster' => 'sampul'],
        )->validate();

        $attributes = [
            'title' => trim($data['title']),
            'unit_id' => filled($data['unit_id'] ?? null) ? (int) $data['unit_id'] : null,
            'position' => filled($data['position'] ?? null) ? (int) $data['position'] : ($item->position ?? ((int) GalleryItem::query()->max('position') + 10)),
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'is_published' => (bool) ($data['is_published'] ?? true),
        ];

        $old = [];
        if ($file !== null) {
            $old = [$item?->path, $item?->thumb_path];
            if ($kind === GalleryKind::Video) {
                $attributes += ['path' => GalleryFiles::storeVideo($file), 'thumb_path' => null];
            } else {
                $attributes += GalleryFiles::storePhoto($file);
            }
            $attributes['source'] = GalleryItem::UPLOADED;
        }

        if ($poster !== null && $kind === GalleryKind::Video) {
            $old[] = $item?->poster_path;
            $attributes['poster_path'] = GalleryFiles::storePoster($poster);
        }

        if ($item === null) {
            $item = GalleryItem::query()->create([...$attributes, 'kind' => $kind, 'created_by' => $by->id]);
            $event = "Galeri: menambah {$kind->label()} \"{$item->title}\"";
        } else {
            $wasUploaded = $item->source === GalleryItem::UPLOADED;
            $item->update($attributes);
            if ($wasUploaded) {
                foreach ($old as $path) {
                    GalleryFiles::delete($path);
                }
            }
            $event = "Galeri: mengubah \"{$item->title}\"";
        }

        activity('app')->event('gallery_item_saved')->causedBy($by)->performedOn($item)->log($event);

        return $item;
    }
}
