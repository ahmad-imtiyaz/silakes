<?php

namespace App\Simulation\Finance;

/**
 * Hasil satu pemeriksaan keuangan Tahap 3 (PG-1–PG-4 daftar gaji, LK-1–LK-8 laporan keuangan). Sifatnya:
 * blok (harus lolos sebelum diajukan), peringatan (boleh diajukan bila diberi catatan), atau info.
 */
final readonly class FinanceCheck
{
    public const BLOCK = 'block';

    public const WARNING = 'warning';

    public const INFO = 'info';

    /**
     * @param  list<string>  $details  temuan; kosong = lolos
     */
    public function __construct(
        public string $code,
        public string $title,
        public string $severity,
        public array $details = [],
        public ?string $note = null,
    ) {}

    public function passed(): bool
    {
        return $this->details === [];
    }

    /** Gagal dan memblokir pengajuan. */
    public function blocks(): bool
    {
        return $this->severity === self::BLOCK && ! $this->passed();
    }

    /** Peringatan yang muncul (wajib catatan saat diajukan). */
    public function warns(): bool
    {
        return $this->severity === self::WARNING && ! $this->passed();
    }

    public function withNote(?string $note): self
    {
        return new self($this->code, $this->title, $this->severity, $this->details, $note);
    }

    /**
     * @return array{code: string, title: string, severity: string, details: list<string>, note: ?string}
     */
    public function toArray(): array
    {
        return ['code' => $this->code, 'title' => $this->title, 'severity' => $this->severity, 'details' => $this->details, 'note' => $this->note];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var list<string> $details */
        $details = array_values(array_map('strval', (array) ($data['details'] ?? [])));

        return new self((string) ($data['code'] ?? ''), (string) ($data['title'] ?? ''), (string) ($data['severity'] ?? self::INFO), $details,
            isset($data['note']) ? (string) $data['note'] : null);
    }

    /**
     * @param  list<self>  $checks
     * @return list<array<string, mixed>>
     */
    public static function toList(array $checks): array
    {
        return array_map(fn (self $check) => $check->toArray(), $checks);
    }

    /**
     * @param  mixed  $data  isi kolom json
     * @return list<self>
     */
    public static function listFrom(mixed $data): array
    {
        return array_values(array_map(fn ($row) => self::fromArray((array) $row), (array) ($data ?? [])));
    }
}
