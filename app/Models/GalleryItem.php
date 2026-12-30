<?php

namespace App\Models;

use App\Enums\GalleryKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu foto atau video di galeri kegiatan lab (Langkah 25b). Berkas bawaan ada di public/ (images/galeri,
 * videos/galeri); unggahan Kepala Lab disimpan di disk privat "gallery/" dan disajikan lewat route galeri.berkas.
 */
#[Fillable(['kind', 'source', 'path', 'thumb_path', 'poster_path', 'title', 'unit_id', 'position', 'is_featured', 'is_published', 'created_by'])]
class GalleryItem extends Model
{
    public const BUNDLED = 'bundled';

    public const UPLOADED = 'uploaded';

    protected function casts(): array
    {
        return [
            'kind' => GalleryKind::class,
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('position')->orderBy('id');
    }

    public function isVideo(): bool
    {
        return $this->kind === GalleryKind::Video;
    }

    public function url(): string
    {
        return $this->fileUrl($this->path);
    }

    /** Gambar kecil untuk kisi galeri: foto versi kecil, atau sampul video. */
    public function thumbUrl(): string
    {
        return $this->fileUrl($this->isVideo() ? ($this->poster_path ?? $this->path) : ($this->thumb_path ?? $this->path));
    }

    public function posterUrl(): ?string
    {
        return $this->poster_path !== null ? $this->fileUrl($this->poster_path) : null;
    }

    /**
     * Data satu butir untuk lightbox (Alpine).
     *
     * @return array{id: int, kind: string, src: string, thumb: string, poster: ?string, title: string, unit: ?string}
     */
    public function toLightbox(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'src' => $this->url(),
            'thumb' => $this->thumbUrl(),
            'poster' => $this->posterUrl(),
            'title' => $this->title,
            'unit' => $this->unit?->code,
        ];
    }

    private function fileUrl(string $path): string
    {
        return $this->source === self::UPLOADED
            ? route('gallery.file', ['file' => basename($path)])
            : asset($path);
    }
}
