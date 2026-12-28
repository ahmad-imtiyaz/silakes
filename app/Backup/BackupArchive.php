<?php

namespace App\Backup;

use App\Exceptions\BusinessRuleException;
use Generator;
use RuntimeException;
use ZipArchive;

/**
 * Membaca berkas cadangan: manifest, baris tabel (dibaca bertahap), checksum isi, dan dokumen.
 */
final class BackupArchive
{
    /** @var array<string, mixed> */
    private array $manifest;

    private function __construct(private ZipArchive $zip, private string $path)
    {
        $json = $zip->getFromName('manifest.json');
        if ($json === false) {
            throw new BusinessRuleException('Berkas ini bukan cadangan SILAKES (manifest.json tidak ada).');
        }

        $manifest = json_decode($json, true);
        if (! is_array($manifest) || ($manifest['label'] ?? null) !== BackupFormat::LABEL || ! is_array($manifest['tables'] ?? null)) {
            throw new BusinessRuleException('Manifest cadangan rusak atau bukan buatan SILAKES.');
        }

        if ((int) ($manifest['format'] ?? 0) > BackupFormat::VERSION) {
            throw new BusinessRuleException('Cadangan dibuat oleh versi SILAKES yang lebih baru. Perbarui aplikasi lebih dulu.');
        }

        /** @var array<string, mixed> $manifest */
        $this->manifest = $manifest;
    }

    public static function open(string $absolutePath): self
    {
        if (! is_file($absolutePath)) {
            throw new BusinessRuleException('Berkas cadangan tidak ditemukan di penyimpanan.');
        }

        $zip = new ZipArchive;
        if ($zip->open($absolutePath, ZipArchive::RDONLY) !== true) {
            throw new BusinessRuleException('Berkas cadangan tidak bisa dibuka (bukan zip atau rusak).');
        }

        return new self($zip, $absolutePath);
    }

    public function path(): string
    {
        return $this->path;
    }

    /**
     * @return array<string, mixed>
     */
    public function manifest(): array
    {
        return $this->manifest;
    }

    /**
     * @return array<string, array{rows: int, sha256: string, file: string}>
     */
    public function tables(): array
    {
        /** @var array<string, array{rows: int, sha256: string, file: string}> $tables */
        $tables = $this->manifest['tables'];

        return $tables;
    }

    /**
     * @return list<array{disk: string, path: string, size: int, sha256: string}>
     */
    public function files(): array
    {
        /** @var list<array{disk: string, path: string, size: int, sha256: string}> $files */
        $files = array_values((array) ($this->manifest['files'] ?? []));

        return $files;
    }

    /**
     * @return list<string>
     */
    public function migrations(): array
    {
        return array_values(array_map('strval', (array) ($this->manifest['migrations'] ?? [])));
    }

    public function has(string $entry): bool
    {
        return $this->zip->locateName($entry) !== false;
    }

    /**
     * SHA-256 isi satu berkas di dalam zip, atau null bila tidak ada.
     */
    public function hash(string $entry): ?string
    {
        $stream = $this->zip->getStream($entry);
        if ($stream === false) {
            return null;
        }

        $context = hash_init('sha256');
        hash_update_stream($context, $stream);
        fclose($stream);

        return hash_final($context);
    }

    /**
     * Baris satu tabel, dibaca bertahap.
     *
     * @return Generator<int, array<string, mixed>>
     */
    public function rows(string $table): Generator
    {
        $stream = $this->zip->getStream(BackupFormat::tableEntry($table));
        if ($stream === false) {
            return;
        }

        try {
            while (($line = fgets($stream)) !== false) {
                $line = rtrim($line, "\r\n");
                if ($line !== '') {
                    yield RowCodec::decode($line);
                }
            }
        } finally {
            fclose($stream);
        }
    }

    /**
     * Salin satu berkas dari zip ke jalur tujuan.
     */
    public function extract(string $entry, string $target): bool
    {
        $stream = $this->zip->getStream($entry);
        if ($stream === false) {
            return false;
        }

        $directory = dirname($target);
        if (! is_dir($directory) && ! mkdir($directory, 0775, true) && ! is_dir($directory)) {
            fclose($stream);

            throw new RuntimeException("Folder {$directory} tidak bisa dibuat.");
        }

        $out = fopen($target, 'wb');
        if ($out === false) {
            fclose($stream);

            return false;
        }

        stream_copy_to_stream($stream, $out);
        fclose($out);
        fclose($stream);

        return true;
    }

    public function close(): void
    {
        $this->zip->close();
    }
}
