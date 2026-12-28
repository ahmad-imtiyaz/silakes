<?php

namespace App\Simulation\Puskesmas;

/**
 * Hasil satu pemeriksaan V-1–V-5 sebelum laporan bulanan difinalkan. Pemeriksaan yang memblokir (V-1, V-2)
 * harus lolos; peringatan (V-3–V-5) boleh tetap difinalkan bila laporan diberi catatan.
 */
final readonly class ProgramCheck
{
    /**
     * @param  list<string>  $details  temuan; kosong = lolos
     */
    public function __construct(
        public string $code,
        public string $title,
        public bool $blocking,
        public array $details,
    ) {}

    public function passed(): bool
    {
        return $this->details === [];
    }

    /**
     * @return array{code: string, title: string, blocking: bool, details: list<string>}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'title' => $this->title, 'blocking' => $this->blocking, 'details' => $this->details];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var list<string> $details */
        $details = array_values(array_map('strval', (array) ($data['details'] ?? [])));

        return new self((string) ($data['code'] ?? ''), (string) ($data['title'] ?? ''), (bool) ($data['blocking'] ?? false), $details);
    }
}
